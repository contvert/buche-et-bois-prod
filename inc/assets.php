<?php
/**
 * Chargement des styles, scripts (modules ES) et polices.
 *
 * Pas d'étape de build en développement : les fichiers sources sont servis tels quels.
 * En production, si assets/dist/ existe (build esbuild), il est utilisé à la place.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version d'un fichier pour le cache (date de modification).
 */
function bb_version_fichier( string $chemin ): string {
	$complet = BB_DIR . '/assets/' . $chemin;
	return file_exists( $complet ) ? (string) filemtime( $complet ) : BB_VERSION;
}

/**
 * Enregistre une feuille de style du thème et mémorise son chemin pour l'injection en ligne.
 */
function bb_style( string $id, string $fichier, array $deps = array() ): void {
	$handle                              = 'bb-' . $id;
	$GLOBALS['bb_style_files'][ $handle ] = $fichier;
	wp_enqueue_style( $handle, bb_asset( 'css/' . $fichier ), $deps, bb_version_fichier( 'css/' . $fichier ) );
}

/**
 * Enregistre un module JavaScript du thème (chargé en différé par nature).
 */
function bb_module( string $id, string $fichier, array $deps = array() ): void {
	wp_enqueue_script_module( 'bb-' . $id, bb_asset( 'js/' . $fichier ), $deps, bb_version_fichier( 'js/' . $fichier ) );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		bb_style( 'polices', 'fonts.css' );
		bb_style( 'jetons', 'tokens.css', array( 'bb-polices' ) );
		bb_style( 'base', 'base.css', array( 'bb-jetons' ) );
		bb_style( 'composants', 'composants.css', array( 'bb-base' ) );
		bb_style( 'entete', 'entete.css', array( 'bb-base' ) );
		bb_style( 'pied', 'pied.css', array( 'bb-base' ) );

		bb_module( 'entete', 'entete.js' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		bb_style( 'veillee', 'veillee.css', array( 'bb-base' ) );
	},
	99
);

/* CSS critique en ligne dans l'ordre exact de la cascade (0 requête CSS bloquante), pied/cookies différés. */
add_filter(
	'style_loader_tag',
	static function ( string $html, string $handle ): string {
		if ( in_array( $handle, array( 'bb-pied', 'bb-formulaire-alertes', 'bb-cookies' ), true ) ) {
			return str_replace(
				"media='all'",
				"media=\"print\" onload=\"this.media='all'\"",
				str_replace( 'media="all"', 'media="print" onload="this.media=\'all\'"', $html )
			) . '<noscript>' . $html . "</noscript>\n";
		}
		if ( 'bb-facture' !== $handle && ! empty( $GLOBALS['bb_style_files'][ $handle ] ) ) {
			$chemin = BB_DIR . '/assets/css/' . $GLOBALS['bb_style_files'][ $handle ];
			if ( is_readable( $chemin ) && filesize( $chemin ) <= 25600 ) {
				$css = (string) file_get_contents( $chemin ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$css = str_replace(
					array( '../fonts/', '../img/', '</style' ),
					array( esc_url( BB_URI . '/assets/fonts/' ), esc_url( BB_URI . '/assets/img/' ), '' ),
					$css
				);
				return '<style id="' . esc_attr( $handle ) . '-inline-css">' . "\n" . $css . "\n</style>\n";
			}
		}
		return $html;
	},
	10,
	2
);

/* Préchargement des polices critiques et de l'image LCP en <head>. */
add_action(
	'wp_head',
	static function () {
		foreach (
			array(
				'big-shoulders-display-latin-900-normal.woff2',
				'big-shoulders-display-latin-800-normal.woff2',
				'inter-latin-wght-normal.woff2',
			) as $police
		) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( bb_asset( 'fonts/' . $police ) )
			);
		}

		if ( is_front_page() ) {
			$lcp_hd    = bb_image_produit( 'bes', 'full' );
			$lcp_carte = bb_image_produit( 'bes', 'carte' );
			if ( $lcp_hd ) {
				$srcset = ( $lcp_carte && $lcp_carte !== $lcp_hd ) ? esc_url( $lcp_carte ) . ' 640w, ' . esc_url( $lcp_hd ) . ' 1200w' : '';
				printf(
					'<link rel="preload" as="image" href="%s"%s fetchpriority="high">' . "\n",
					esc_url( $lcp_hd ),
					$srcset ? ' imagesrcset="' . $srcset . '" imagesizes="(max-width: 900px) 92vw, 560px"' : ''
				);
			}
		} elseif ( function_exists( 'is_product' ) && is_product() && function_exists( 'bb_produit_cle' ) ) {
			$cle = bb_produit_cle( get_queried_object_id() );
			if ( $cle ) {
				$lcp_hd    = bb_image_produit( $cle, 'full' );
				$lcp_carte = bb_image_produit( $cle, 'carte' );
				if ( $lcp_hd ) {
					$srcset = ( $lcp_carte && $lcp_carte !== $lcp_hd ) ? esc_url( $lcp_carte ) . ' 640w, ' . esc_url( $lcp_hd ) . ' 1200w' : '';
					printf(
						'<link rel="preload" as="image" href="%s"%s fetchpriority="high">' . "\n",
						esc_url( $lcp_hd ),
						$srcset ? ' imagesrcset="' . $srcset . '" imagesizes="(max-width: 900px) 94vw, 680px"' : ''
					);
				}
			}
		}
	},
	1
);

/**
 * Configuration transmise aux modules JS (pas de wp_localize_script avec les modules ES).
 * Lue côté client par JSON.parse(document.getElementById('bb-config').textContent).
 */
function bb_config_js(): array {
	return array(
		'storeApi'   => esc_url_raw( rest_url( 'wc/store/v1/' ) ),
		'api'        => esc_url_raw( rest_url( 'bb/v1/' ) ),
		'nonce'      => wp_create_nonce( 'wp_rest' ),
		'formNonce'  => wp_create_nonce( 'bb_formulaire_public' ),
		'storeNonce' => wp_create_nonce( 'wc_store_api' ),
		'urls'       => array(
			'accueil'     => bb_url( 'accueil' ),
			'catalogue'   => bb_url( 'catalogue' ),
			'panier'      => bb_url( 'panier' ),
			'commande'    => bb_url( 'commande' ),
			'compte'      => bb_url( 'compte' ),
			'aide'        => bb_url( 'aide' ),
			'contact'     => bb_url( 'contact' ),
			'livraison'   => bb_url( 'livraison' ),
			'guides'      => bb_url( 'guides' ),
			'quiz'        => bb_url( 'accueil', 'quiz' ),
			'granules'    => bb_url_rayon( 'granule' ),
			'bes'         => bb_url_produit( 'bes' ),
			'bs'          => bb_url_produit( 'bs' ),
			'bc'          => bb_url_produit( 'bc' ),
			'guideStocker' => bb_url_guide( 'stocker' ),
		),
		// Recherche : « Les plus recherchés » (4 premiers de l'index NavC) + entrées hors catalogue.
		'recherche'  => array(
			'defaut' => array_values( array_filter( array_map( 'bb_produit_id', array( 'bes', 'bs', 'bc', 'bn' ) ) ) ),
			'extras' => array(
				array( 'name' => 'Guide : bien chauffer au bois', 'cat' => 'Guides', 'from' => 'Conseils', 'tx' => 'bb-tx-acc', 'image' => bb_image_guide( 'bien-chauffer', 'carte' ), 'href' => bb_url_guide( 'bien-chauffer' ) ),
				array( 'name' => 'Guide : stocker son bois', 'cat' => 'Guides', 'from' => 'Conseils', 'tx' => 'bb-tx-acc', 'image' => bb_image_guide( 'stocker', 'carte' ), 'href' => bb_url_guide( 'stocker' ) ),
				array( 'name' => 'Livraison et tarifs', 'cat' => 'Services', 'from' => 'Dès 10 €', 'tx' => 'bb-tx-acc', 'image' => bb_image_scene( 'livraison-camion', 'carte' ), 'href' => bb_url( 'livraison' ) ),
			),
		),
		// Règles de livraison pour le calcul instantané (assets/js/lib/livraison.js).
		'livraison'  => bb_donnees( 'livraison' ),
		'cp'         => function_exists( 'bb_client_cp' ) ? bb_client_cp() : '',
		'whatsapp'   => bb_whatsapp(),
		'telephone'  => bb_contact( 'telephone' ),
		'telAffiche' => bb_contact( 'telephone_affiche' ),
	);
}

add_action(
	'wp_footer',
	static function () {
		printf(
			'<script type="application/json" id="bb-config">%s</script>' . "\n",
			wp_json_encode( bb_config_js(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	},
	1
);
