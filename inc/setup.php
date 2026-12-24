<?php
/**
 * Réglages du thème.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'buche-et-bois', BB_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1000,
			)
		);
		// La galerie produit est faite maison (vue 3D, gros plan, schéma) : pas de zoom ni de lightbox WooCommerce.
		remove_theme_support( 'wc-product-gallery-zoom' );
		remove_theme_support( 'wc-product-gallery-lightbox' );
		remove_theme_support( 'wc-product-gallery-slider' );
	}
);

/* Allègement de la tête de page : pas d'émojis, pas de liens inutiles. */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );

/* Pas de barre latérale dans le design (évite aussi l'appel obsolète à sidebar.php). */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/* Styles WooCommerce génériques désactivés : tout est restylé à partir des jetons. */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/* Traceur WooCommerce Order Attribution désactivé par défaut (aucun cookie sbjs_* sans consentement). */
add_filter( 'pre_option_woocommerce_feature_order_attribution_enabled', static fn() => 'no' );

/* Feuilles de style des blocs et scripts WooCommerce hérités inutiles hors commande / compte. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'wc-blocks-style' );

		if ( is_admin() || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			return;
		}
		foreach (
			array(
				'wc-order-attribution',
				'sourcebuster-js',
				'wc-add-to-cart',
				'wc-single-product',
				'woocommerce',
				'jquery-blockui',
				'js-cookie',
				'wc-cart-fragments',
				'jquery',
				'jquery-migrate',
			) as $handle
		) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
	},
	100
);

/* Pré-production / local : jamais indexé. */
add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		if ( 'production' !== wp_get_environment_type() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

/* Favicon Buche & bois (flamme), tant qu'aucune icône de site personnalisée n'est définie en administration. */
add_filter(
	'get_site_icon_url',
	static function ( string $url, int $size ): string {
		if ( '' !== $url ) {
			return $url;
		}
		if ( $size > 0 && $size <= 32 ) {
			return bb_asset( 'img/favicon-32.png' );
		}
		if ( 180 === $size ) {
			return bb_asset( 'img/apple-touch-icon.png' );
		}
		return bb_asset( 'img/favicon-192.png' );
	},
	10,
	2
);

function bb_favicon_ico(): void {
	if ( get_option( 'site_icon' ) ) {
		return;
	}
	printf(
		'<link rel="icon" href="%s" sizes="32x32">' . "\n",
		esc_url( bb_asset( 'img/favicon.ico' ) )
	);
}
add_action( 'wp_head', 'bb_favicon_ico', 5 );
add_action( 'admin_head', 'bb_favicon_ico', 5 );
add_action( 'login_head', 'bb_favicon_ico', 5 );
