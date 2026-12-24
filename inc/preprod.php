<?php
/**
 * Garde-fous préproduction (`noindex`) et compatibilité LiteSpeed Cache (Hostinger).
 *
 * - Hors production (`local`, `development`, `staging`) : ajoute l'en-tête HTTP `X-Robots-Tag: noindex, nofollow`
 *   en complément de la balise meta `wp_robots` (inc/setup.php).
 * - Exclut systématiquement du cache pleine page (LiteSpeed Cache et proxies) le panier, le tunnel de commande,
 *   la confirmation, l'espace client et les points d'accès transactionnels `/wp-json/bb/v1/`.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indique si la requête courante ne doit jamais être mise en cache pleine page.
 */
function bb_page_non_cachable(): bool {
	if ( is_admin() || is_user_logged_in() ) {
		return true;
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return true;
	}
	$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	$base   = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $chemin, $base . '/' ) ) {
		$chemin = substr( $chemin, strlen( $base ) + 1 );
	}
	if ( in_array( $chemin, array( 'validation-sms', 'validation-app', 'chargement-paiement' ), true ) ) {
		return true;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture de paramètres de requête sans action.
	if ( isset( $_GET['bb_retour'] ) || isset( $_GET['bb_err'] ) || isset( $_GET['bb_lien'] ) || isset( $_GET['alertes'] ) ) {
		return true;
	}
	return false;
}

/**
 * Envoie les en-têtes noindex (hors production) et no-cache LiteSpeed sur les pages dynamiques.
 * Appelé sur `send_headers` (précoce) et `template_redirect` priorité 1 (après résolution de is_cart/is_checkout/is_account_page, avant redirections WC).
 */
function bb_preprod_envoyer_entetes(): void {
	if ( headers_sent() ) {
		return;
	}
	if ( 'production' !== wp_get_environment_type() ) {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	}
	if ( bb_page_non_cachable() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! defined( 'LSCACHE_NO_CACHE' ) ) {
			define( 'LSCACHE_NO_CACHE', true );
		}
		header( 'X-LiteSpeed-Cache-Control: no-cache', true );
	}
}
add_action( 'send_headers', 'bb_preprod_envoyer_entetes', 1 );
add_action( 'template_redirect', 'bb_preprod_envoyer_entetes', 1 );

/* Exclure aussi les réponses REST sensibles (formulaires, suivi, justificatif virement, météo en erreur) du cache LiteSpeed. */
add_filter(
	'rest_post_dispatch',
	static function ( WP_HTTP_Response $result, WP_REST_Server $server, WP_REST_Request $request ): WP_HTTP_Response {
		$route = $request->get_route();
		if ( 0 === strpos( $route, '/bb/v1/meteo' ) ) {
			$data = $result->get_data();
			if ( 200 !== $result->get_status() || ! is_array( $data ) || empty( $data['ok'] ) ) {
				$result->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
			}
			return $result;
		}
		if ( 0 === strpos( $route, '/bb/v1/' ) && 0 !== strpos( $route, '/bb/v1/livraison' ) ) {
			$result->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		}
		return $result;
	},
	10,
	3
);
