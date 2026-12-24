<?php
/**
 * Mesure d'audience conforme RGPD / CNIL (Plausible, Umami, Matomo ou Google Analytics 4).
 *
 * Aucune requête ni aucun script externe n'est chargé tant qu'aucun fournisseur n'est configuré,
 * ni avant consentement explicite pour les outils avec cookies (Matomo, GA4).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retourne la configuration nettoyée de mesure d'audience.
 *
 * @return array{fournisseur:string, id:string, url:string, actif:bool}
 */
function bb_analytics_config(): array {
	$fournisseur = (string) ( function_exists( 'bb_reglage' ) ? bb_reglage( 'analytics_fournisseur' ) : '' );
	$id          = trim( (string) ( function_exists( 'bb_reglage' ) ? bb_reglage( 'analytics_id' ) : '' ) );
	$url         = trim( (string) ( function_exists( 'bb_reglage' ) ? bb_reglage( 'analytics_url' ) : '' ) );
	$valides     = array( 'plausible', 'umami', 'matomo', 'ga4' );

	if ( ! in_array( $fournisseur, $valides, true ) || '' === $id ) {
		return array(
			'fournisseur' => '',
			'id'          => '',
			'url'         => '',
			'actif'       => false,
		);
	}

	if ( '' !== $url && 0 !== strpos( strtolower( $url ), 'https://' ) ) {
		$url = '';
	}

	$actif = true;
	if ( in_array( $fournisseur, array( 'umami', 'matomo' ), true ) && '' === $url ) {
		$actif = false;
	}

	return array(
		'fournisseur' => $fournisseur,
		'id'          => $id,
		'url'         => $url,
		'actif'       => $actif,
	);
}

/**
 * Origines HTTPS à autoriser dynamiquement dans la Content-Security-Policy si Analytics est actif.
 *
 * @return array{script:string[], connect:string[], img:string[]}
 */
function bb_analytics_csp_sources(): array {
	$vide = array(
		'script'  => array(),
		'connect' => array(),
		'img'     => array(),
	);
	$cfg  = bb_analytics_config();
	if ( empty( $cfg['actif'] ) ) {
		return $vide;
	}

	$extraire_origine = static function ( string $u ): string {
		$parts = wp_parse_url( $u );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ) ) {
			return '';
		}
		$port = ! empty( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		return 'https://' . $parts['host'] . $port;
	};

	if ( 'plausible' === $cfg['fournisseur'] ) {
		$orig = '' !== $cfg['url'] ? $extraire_origine( $cfg['url'] ) : 'https://plausible.io';
		return '' !== $orig
			? array( 'script' => array( $orig ), 'connect' => array( $orig ), 'img' => array() )
			: $vide;
	}

	if ( in_array( $cfg['fournisseur'], array( 'umami', 'matomo' ), true ) ) {
		$orig = $extraire_origine( $cfg['url'] );
		return '' !== $orig
			? array( 'script' => array( $orig ), 'connect' => array( $orig ), 'img' => array( $orig ) )
			: $vide;
	}

	if ( 'ga4' === $cfg['fournisseur'] ) {
		return array(
			'script'  => array( 'https://www.googletagmanager.com' ),
			'connect' => array( 'https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com' ),
			'img'     => array( 'https://www.googletagmanager.com', 'https://*.google-analytics.com' ),
		);
	}

	return $vide;
}

/**
 * Contexte e-commerce minimal (GA4 / GTM dataLayer) pour la page courante.
 *
 * @return array<string,mixed>
 */
function bb_analytics_contexte_page(): array {
	$ctx = array();
	if ( function_exists( 'is_product' ) && is_product() ) {
		$produit = wc_get_product( get_queried_object_id() );
		if ( $produit instanceof WC_Product ) {
			$cats = wp_get_post_terms( $produit->get_id(), 'product_cat', array( 'fields' => 'names' ) );
			$ctx['view_item'] = array(
				'currency' => get_woocommerce_currency(),
				'value'    => round( (float) wc_get_price_including_tax( $produit ), 2 ),
				'items'    => array(
					array(
						'item_id'       => (string) ( $produit->get_sku() ?: $produit->get_id() ),
						'item_name'     => (string) $produit->get_name(),
						'item_category' => ( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? (string) $cats[0] : '',
						'price'         => round( (float) wc_get_price_including_tax( $produit ), 2 ),
						'quantity'      => 1,
					),
				),
			);
		}
	} elseif ( function_exists( 'WC' ) && WC()->cart && ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) ) ) {
		$items = array();
		foreach ( WC()->cart->get_cart() as $ligne ) {
			if ( ! empty( $ligne['bb_offert'] ) || empty( $ligne['data'] ) || ! $ligne['data'] instanceof WC_Product ) {
				continue;
			}
			$p       = $ligne['data'];
			$qty     = max( 1, (int) ( $ligne['quantity'] ?? 1 ) );
			$items[] = array(
				'item_id'   => (string) ( $p->get_sku() ?: $p->get_id() ),
				'item_name' => (string) $p->get_name(),
				'price'     => round( (float) wc_get_price_including_tax( $p ), 2 ),
				'quantity'  => $qty,
			);
		}
		if ( ! empty( $items ) ) {
			$cle         = is_cart() ? 'view_cart' : 'begin_checkout';
			$ctx[ $cle ] = array(
				'currency' => get_woocommerce_currency(),
				'value'    => round( (float) WC()->cart->get_total( 'edit' ), 2 ),
				'items'    => $items,
			);
		}
	}
	return $ctx;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || ( function_exists( 'bb_est_robot' ) && bb_est_robot() ) ) {
			return;
		}
		$cfg = bb_analytics_config();
		if ( empty( $cfg['actif'] ) ) {
			return;
		}
		bb_module( 'analytics', 'analytics.js', array( 'bb-cookies' ) );
	}
);

add_action(
	'wp_footer',
	static function () {
		if ( is_admin() || ( function_exists( 'bb_est_robot' ) && bb_est_robot() ) ) {
			return;
		}
		$cfg = bb_analytics_config();
		if ( empty( $cfg['actif'] ) ) {
			return;
		}
		$ctx = bb_analytics_contexte_page();
		printf(
			'<script type="application/json" id="bb-analytics-cfg">%s</script>' . "\n",
			wp_json_encode(
				array(
					'fournisseur' => $cfg['fournisseur'],
					'id'          => $cfg['id'],
					'url'         => $cfg['url'],
					'ecommerce'   => $ctx,
				),
				JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE
			)
		);
	},
	30
);
