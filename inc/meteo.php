<?php
/**
 * Service météo côté serveur (« Le bonjour météo » dans la barre d'infos).
 *
 * - Géocodage : api-adresse.data.gouv.fr (France métropolitaine, cache 7 jours par code postal).
 * - Météo : Open-Meteo sans clé (cache 1 heure par code postal).
 * - Aucun appel réseau tant qu'aucun code postal français valide n'est fourni.
 * - En cas d'indisponibilité, renvoie { ok: false } pour que la ligne disparaisse proprement.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Jours ouvrés minimaux avant livraison par zone (alignés sur livraison.json / FAQ). */
const BB_METEO_DELAI_JOURS = array(
	1 => 2,
	2 => 3,
	3 => 4,
	4 => 7,
);

/**
 * Calcule la prochaine date de livraison possible en français (« jeudi 10 décembre »).
 */
function bb_meteo_jour_livraison( string $cp ): string {
	$zone = bb_livraison()->zone_pour( $cp );
	if ( null === $zone ) {
		return '';
	}
	$jours_ouvres = BB_METEO_DELAI_JOURS[ $zone ] ?? 7;
	$date         = new DateTimeImmutable( 'now', new DateTimeZone( 'Europe/Paris' ) );
	$ajoutes      = 0;
	while ( $ajoutes < $jours_ouvres ) {
		$date = $date->modify( '+1 day' );
		if ( (int) $date->format( 'N' ) < 6 ) {
			++$ajoutes;
		}
	}
	$semaine = array(
		1 => 'lundi',
		2 => 'mardi',
		3 => 'mercredi',
		4 => 'jeudi',
		5 => 'vendredi',
		6 => 'samedi',
		7 => 'dimanche',
	);
	$mois = array(
		1  => 'janvier',
		2  => 'février',
		3  => 'mars',
		4  => 'avril',
		5  => 'mai',
		6  => 'juin',
		7  => 'juillet',
		8  => 'août',
		9  => 'septembre',
		10 => 'octobre',
		11 => 'novembre',
		12 => 'décembre',
	);
	return sprintf(
		'%s %d %s',
		$semaine[ (int) $date->format( 'N' ) ],
		(int) $date->format( 'j' ),
		$mois[ (int) $date->format( 'n' ) ]
	);
}

/**
 * Géocode un code postal français via l'API Adresse (cache 7 jours).
 *
 * @return array{ville:string, lat:float, lon:float}|null
 */
function bb_meteo_geocoder( string $cp ): ?array {
	$cle_cache = 'bb_geo_' . $cp;
	$cache     = get_transient( $cle_cache );
	if ( is_array( $cache ) && ! empty( $cache['ville'] ) && isset( $cache['lat'], $cache['lon'] ) ) {
		return $cache;
	}
	$url = add_query_arg(
		array(
			'q'        => $cp,
			'type'     => 'municipality',
			'postcode' => $cp,
			'limit'    => 1,
		),
		'https://api-adresse.data.gouv.fr/search/'
	);
	$rep = wp_remote_get( $url, array( 'timeout' => 3, 'redirection' => 0, 'reject_unsafe_urls' => true ) );
	if ( is_wp_error( $rep ) || 200 !== wp_remote_retrieve_response_code( $rep ) ) {
		return null;
	}
	$json  = json_decode( (string) wp_remote_retrieve_body( $rep ), true );
	$trait = $json['features'][0] ?? null;
	if ( ! is_array( $trait ) ) {
		return null;
	}
	$ville  = trim( (string) ( $trait['properties']['city'] ?? $trait['properties']['label'] ?? '' ) );
	$coords = $trait['geometry']['coordinates'] ?? null;
	if ( '' === $ville || ! is_array( $coords ) || count( $coords ) < 2 || ! is_numeric( $coords[0] ) || ! is_numeric( $coords[1] ) ) {
		return null;
	}
	$geo = array(
		'ville' => sanitize_text_field( $ville ),
		'lon'   => (float) $coords[0],
		'lat'   => (float) $coords[1],
	);
	set_transient( $cle_cache, $geo, WEEK_IN_SECONDS );
	return $geo;
}

/**
 * Température extérieure actuelle via Open-Meteo (sans clé).
 */
function bb_meteo_temperature( float $lat, float $lon ): ?float {
	$url = add_query_arg(
		array(
			'latitude'  => $lat,
			'longitude' => $lon,
			'current'   => 'temperature_2m',
			'timezone'  => 'Europe/Paris',
		),
		'https://api.open-meteo.com/v1/forecast'
	);
	$rep = wp_remote_get( $url, array( 'timeout' => 3, 'redirection' => 0, 'reject_unsafe_urls' => true ) );
	if ( is_wp_error( $rep ) || 200 !== wp_remote_retrieve_response_code( $rep ) ) {
		return null;
	}
	$json = json_decode( (string) wp_remote_retrieve_body( $rep ), true );
	$temp = $json['current']['temperature_2m'] ?? null;
	return is_numeric( $temp ) ? (float) $temp : null;
}

/**
 * Retourne le bonjour météo pour un code postal français desservi (cache 1 heure), ou null.
 *
 * @return array{ok:bool, cp:string, ville:string, temperature:int, temperature_affiche:string, jour:string, message:string}|null
 */
function bb_meteo_pour( string $cp, ?bool &$limite = null ): ?array {
	$cp   = (string) preg_replace( '/\D/', '', $cp );
	$dept = substr( $cp, 0, 2 );
	if ( 5 !== strlen( $cp ) || $dept < '01' || $dept > '95' || '20' === $dept || '' !== bb_livraison()->motif_refus( $cp ) ) {
		return null;
	}
	$jour = bb_meteo_jour_livraison( $cp );
	if ( '' === $jour ) {
		return null;
	}

	/**
	 * Permet aux tests ou à un fournisseur local de court-circuiter les appels externes.
	 * Retourner false pour simuler une panne, ou un tableau [ 'ville' => string, 'temperature' => float ].
	 */
	$pre = apply_filters( 'bb_meteo_pre_fetch', null, $cp );
	if ( false === $pre ) {
		return null;
	}

	$cle_cache = 'bb_meteo_' . $cp;
	if ( null === $pre ) {
		$cache = get_transient( $cle_cache );
		if ( is_array( $cache ) && ! empty( $cache['message'] ) ) {
			return $cache;
		}
		if ( get_transient( 'bb_meteo_err_' . $cp ) ) {
			return null;
		}
		if ( function_exists( 'bb_limite_debit' ) && ! bb_limite_debit( 'meteo_miss', 15, MINUTE_IN_SECONDS ) ) {
			$limite = true;
			return null;
		}
		$geo = bb_meteo_geocoder( $cp );
		if ( ! $geo ) {
			set_transient( 'bb_meteo_err_' . $cp, 1, 5 * MINUTE_IN_SECONDS );
			return null;
		}
		$temp = bb_meteo_temperature( $geo['lat'], $geo['lon'] );
		if ( null === $temp ) {
			set_transient( 'bb_meteo_err_' . $cp, 1, 5 * MINUTE_IN_SECONDS );
			return null;
		}
		$ville = $geo['ville'];
	} elseif ( is_array( $pre ) && ! empty( $pre['ville'] ) && isset( $pre['temperature'] ) && is_numeric( $pre['temperature'] ) ) {
		$ville = sanitize_text_field( (string) $pre['ville'] );
		$temp  = (float) $pre['temperature'];
	} else {
		return null;
	}

	$t            = (int) round( $temp );
	$temp_affiche = $t < 0 ? '−' . abs( $t ) : (string) $t;
	$donnees      = array(
		'ok'                  => true,
		'cp'                  => $cp,
		'ville'               => $ville,
		'temperature'         => $t,
		'temperature_affiche' => $temp_affiche,
		'jour'                => $jour,
		'message'             => sprintf( 'Il fait %s °C à %s ce soir. Livraison possible %s.', $temp_affiche, $ville, $jour ),
	);
	set_transient( $cle_cache, $donnees, HOUR_IN_SECONDS );
	return $donnees;
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bb/v1',
			'/meteo',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'bb_rest_meteo',
				'permission_callback' => '__return_true',
				'args'                => array(
					'cp' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static fn( $v ) => substr( (string) preg_replace( '/\D/', '', (string) $v ), 0, 5 ),
					),
				),
			)
		);
	}
);

/**
 * GET /wp-json/bb/v1/meteo?cp=71700
 */
function bb_rest_meteo( WP_REST_Request $requete ): WP_REST_Response {
	$limite  = false;
	$donnees = bb_meteo_pour( (string) $requete['cp'], $limite );
	if ( $limite ) {
		$reponse = new WP_REST_Response( array( 'ok' => false, 'code' => 'bb_limite' ), 429 );
		$reponse->header( 'Cache-Control', 'no-store, max-age=0' );
		return $reponse;
	}
	if ( ! $donnees ) {
		$reponse = new WP_REST_Response( array( 'ok' => false ), 200 );
		$reponse->header( 'Cache-Control', 'no-store, max-age=0' );
		return $reponse;
	}
	$reponse = new WP_REST_Response( $donnees, 200 );
	$reponse->header( 'Cache-Control', 'public, max-age=1800' );
	return $reponse;
}
