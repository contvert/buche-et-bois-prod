<?php
/**
 * Points d'accès REST du thème (espace « bb/v1 »).
 *
 * GET /wp-json/bb/v1/livraison?cp=71700&pays=FR&palettes=2&bois=2&colis=1&tonnes=0&confort=1&rangement=0&express=0
 *   Estimation instantanée (fiche produit, accueil, page Livraison, assistant).
 *   Lecture seule, sans donnée personnelle ni effet de bord : public, sans nonce, pour rester compatible
 *   avec le cache de page (un nonce figé dans une page en cache expire). Les points d'accès qui écrivent
 *   (contact, réclamation, alertes…) exigent un nonce et une limite de débit (phase 6).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		$booleen = array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
		);
		register_rest_route(
			'bb/v1',
			'/livraison',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'bb_rest_livraison',
				'permission_callback' => '__return_true',
				'args'                => array(
					'cp'        => array(
						'type'              => 'string',
						'default'           => '',
						'description'       => 'Code postal (France : 5 chiffres ; Belgique : 4).',
						'sanitize_callback' => static fn( $v ) => substr( (string) preg_replace( '/[^0-9A-Za-z ]/', '', (string) $v ), 0, 10 ),
					),
					'pays'      => array(
						'type'    => 'string',
						'enum'    => array( 'FR', 'BE' ),
						'default' => 'FR',
					),
					'palettes'  => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 99,
						'default' => 0,
					),
					'bois'      => array(
						'type'        => 'integer',
						'minimum'     => 0,
						'maximum'     => 99,
						'description' => 'Dont palettes de bois (option rangement). Par défaut : toutes.',
					),
					'colis'     => array(
						'type'    => 'integer',
						'minimum' => 0,
						'maximum' => 999,
						'default' => 0,
					),
					'tonnes'    => array(
						'type'    => 'number',
						'minimum' => 0,
						'maximum' => 99,
						'default' => 0,
					),
					'confort'   => $booleen,
					'rangement' => $booleen,
					'express'   => $booleen,
				),
			)
		);
	}
);

/**
 * Estimation de livraison.
 */
function bb_rest_livraison( WP_REST_Request $requete ): WP_REST_Response {
	$palettes = (int) $requete['palettes'];
	$bois     = null === $requete['bois'] ? $palettes : min( (int) $requete['bois'], $palettes );
	$lignes   = array();
	if ( $bois > 0 ) {
		$lignes[] = array( 'prix' => 0, 'quantite' => $bois, 'type' => 'bois' );
	}
	if ( $palettes - $bois > 0 ) {
		$lignes[] = array( 'prix' => 0, 'quantite' => $palettes - $bois, 'type' => 'pal' );
	}
	if ( (int) $requete['colis'] > 0 ) {
		$lignes[] = array( 'prix' => 0, 'quantite' => (int) $requete['colis'], 'type' => 'colis' );
	}
	if ( (float) $requete['tonnes'] > 0 ) {
		$lignes[] = array( 'prix' => 0, 'quantite' => (float) $requete['tonnes'], 'type' => 'vrac' );
	}

	$calcul = bb_livraison();
	$res    = $calcul->calculer(
		array(
			'codePostal' => (string) $requete['cp'],
			'belgique'   => 'BE' === $requete['pays'],
			'lignes'     => $lignes,
			'options'    => array(
				'confort'   => (bool) $requete['confort'],
				'rangement' => (bool) $requete['rangement'],
				'express'   => (bool) $requete['express'],
			),
		)
	);

	$zone   = null !== $res['zone'] ? $calcul->zone( (int) $res['zone'] ) : null;
	$sortie = array(
		'zone'       => $res['zone'],
		'nom'        => $res['nom'] ?? '',
		'delai'      => $res['delai'] ?? '',
		'delai_vrac' => $res['delai_vrac'] ?? '',
		'proche'     => (bool) ( $res['proche'] ?? false ),
		'palettes'   => $res['palettes'] ?? $palettes,
		'frais'      => $res['frais'],
		'detail'     => $res['detail'],
		'postes'     => $res['postes'] ?? null,
		'cadeaux'    => $res['cadeaux'],
		'erreurs'    => $res['erreurs'],
		'motif'      => $res['motif'] ?? '',
		'message'    => $res['message'] ?? '',
		'tarifs'     => $zone ? array(
			'une_palette'   => $zone['p1'],
			'deux_palettes' => $zone['p2'],
			'colis_seuls'   => $zone['colis'],
		) : null,
	);

	$reponse = new WP_REST_Response( $sortie );
	$reponse->header( 'Cache-Control', 'public, max-age=3600' );
	return $reponse;
}
