<?php
/**
 * Durcissement OWASP Top 10, suppression des fuites `wp-admin` / auteurs et journalisation de sécurité.
 *
 * - A01 Contrôle d'accès & énumération : barre d'administration réservée aux admins, blocage de `/wp-admin/` pour
 *   les comptes clients, blocage de `/?author=N`, `/wp/v2/users`, sitemap utilisateurs, `speculationrules` et `robots.txt` wp-admin.
 * - A02/A05 Configuration & en-têtes : CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy,
 *   Permissions-Policy, COOP/CORP, retrait de `X-Powered-By`, XML-RPC et liens de découverte superflus.
 * - A07 Authentification : limitation anti brute-force sur `/wp-login.php` (5 échecs / 15 min par IP et identifiant)
 *   et message d'erreur neutre empêchant l'énumération des comptes.
 * - A09 Journalisation : trace structurée `[BB-SEC]` sans secret, mot de passe, cookie ni jeton.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_LOGIN_MAX_ESSAIS = 5;
const BB_LOGIN_FENETRE    = 15 * MINUTE_IN_SECONDS;

/**
 * Journalise un événement de sécurité sans aucune donnée sensible (OWASP A09).
 */
function bb_sec_journaliser( string $evenement, array $contexte = array() ): void {
	$ip     = function_exists( 'bb_ip' ) ? bb_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$charge = array_merge(
		array(
			'ip' => $ip,
			'ts' => gmdate( 'c' ),
		),
		$contexte
	);
	$ligne  = preg_replace( '/[\r\n]+/', ' ', '[BB-SEC] ' . sanitize_key( $evenement ) . ' ' . wp_json_encode( $charge, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	error_log( (string) $ligne ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
}

/* ---------------------------------------------------------------------------
 * 1. Masquer la barre d'admin et bloquer l'accès /wp-admin aux clients (A01)
 * ------------------------------------------------------------------------- */

add_filter(
	'show_admin_bar',
	static fn( $afficher ) => current_user_can( 'manage_options' ) ? $afficher : false,
	100
);

add_action(
	'admin_init',
	static function () {
		if ( ! is_user_logged_in() || current_user_can( 'edit_posts' ) || current_user_can( 'manage_woocommerce' ) || wp_doing_ajax() ) {
			return;
		}
		$script = basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
		if ( 'admin-post.php' === $script ) {
			return;
		}
		bb_sec_journaliser( 'client_wp_admin_bloque', array( 'uid' => get_current_user_id() ) );
		wp_safe_redirect( function_exists( 'bb_url' ) ? bb_url( 'compte' ) : home_url( '/' ) );
		exit;
	}
);

/* ---------------------------------------------------------------------------
 * 2. Bloquer l'énumération des auteurs, utilisateurs REST, sitemaps et liens admin (A01)
 * ------------------------------------------------------------------------- */

add_filter(
	'redirect_canonical',
	static function ( $redirect_url ) {
		if ( ! is_admin() && ( isset( $_GET['author'] ) || is_author() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		return $redirect_url;
	},
	10,
	1
);

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() ) {
			return;
		}
		if ( isset( $_GET['author'] ) || is_author() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			global $wp_query;
			bb_sec_journaliser( 'author_enum' );
			if ( $wp_query instanceof WP_Query ) {
				$wp_query->set_404();
			}
			status_header( 404 );
			nocache_headers();
			$tpl = get_404_template();
			if ( $tpl ) {
				include $tpl;
			}
			exit;
		}
	},
	1
);

add_filter(
	'rest_endpoints',
	static function ( array $endpoints ): array {
		if ( ! current_user_can( 'list_users' ) ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\\d]+)'] );
		}
		return $endpoints;
	}
);

add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, string $name ) => 'users' === $name ? false : $provider,
	10,
	2
);

add_filter(
	'robots_txt',
	static function ( string $output ): string {
		$lignes = preg_split( '/\r\n|\r|\n/', $output );
		if ( ! is_array( $lignes ) ) {
			return $output;
		}
		$propres = array_values(
			array_filter(
				$lignes,
				static fn( string $l ): bool => false === stripos( $l, '/wp-admin' )
			)
		);
		return implode( "\n", $propres ) . "\n";
	},
	99
);

add_filter( 'wp_speculation_rules_configuration', '__return_null' );

/* ---------------------------------------------------------------------------
 * 3. En-têtes de sécurité OWASP & réduction de surface (A02, A03, A05)
 * ------------------------------------------------------------------------- */

add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	nocache_headers();
	exit;
}
remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );

/**
 * Envoie les en-têtes de sécurité HTTP (front + pages d'erreur + cache LiteSpeed).
 */
function bb_securite_envoyer_entetes(): void {
	if ( headers_sent() ) {
		return;
	}
	header_remove( 'X-Powered-By' );
	header( 'X-Content-Type-Options: nosniff', true );
	header( 'X-Frame-Options: SAMEORIGIN', true );
	header( 'Referrer-Policy: strict-origin-when-cross-origin', true );
	header( 'Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(self "https://js.stripe.com" "https://pay.google.com" "https://applepay.cdn-apple.com" "https://www.paypal.com")', true );
	header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups', true );
	header( 'Cross-Origin-Resource-Policy: same-origin', true );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains', true );
	}
	$script = basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
	if ( ! is_admin() && 'wp-login.php' !== $script ) {
		$ana_sources = function_exists( 'bb_analytics_csp_sources' ) ? bb_analytics_csp_sources() : array();
		$script_src  = trim( "https://js.stripe.com https://*.js.stripe.com https://m.stripe.network https://pay.google.com https://applepay.cdn-apple.com https://www.paypal.com https://*.paypal.com https://www.paypalobjects.com https://*.klarna.com https://*.klarnacdn.net https://*.getalma.eu https://challenges.cloudflare.com https://www.googletagmanager.com https://*.googletagmanager.com https://www.googleadservices.com https://www.google.com https://www.google.fr https://www.google.be https://googleads.g.doubleclick.net https://*.doubleclick.net https://pagead2.googlesyndication.com https://*.googlesyndication.com https://www.google-analytics.com https://*.google-analytics.com https://cdn-reach.hostinger.com " . implode( ' ', $ana_sources['script'] ?? array() ) );
		$img_src     = trim( "data: blob: https: https://*.stripe.com https://*.gstatic.com https://www.paypalobjects.com https://*.paypal.com https://*.klarnacdn.net https://*.getalma.eu https://www.googletagmanager.com https://*.googletagmanager.com https://www.google-analytics.com https://*.google-analytics.com https://analytics.google.com https://*.analytics.google.com https://www.googleadservices.com https://googleads.g.doubleclick.net https://*.doubleclick.net https://pagead2.googlesyndication.com https://*.googlesyndication.com https://www.google.com https://www.google.fr https://www.google.be " . implode( ' ', $ana_sources['img'] ?? array() ) );
		$connect_src = trim( "https://api.stripe.com https://r.stripe.com https://errors.stripe.com https://m.stripe.network https://q.stripe.com https://checkout.stripe.com https://pay.google.com https://applepay.cdn-apple.com https://www.paypal.com https://*.paypal.com https://api-m.paypal.com https://*.klarna.com https://*.klarnacdn.net https://*.getalma.eu https://challenges.cloudflare.com https://www.googletagmanager.com https://*.googletagmanager.com https://www.google-analytics.com https://google-analytics.com https://*.google-analytics.com https://analytics.google.com https://*.analytics.google.com https://www.googleadservices.com https://googleads.g.doubleclick.net https://stats.g.doubleclick.net https://*.doubleclick.net https://pagead2.googlesyndication.com https://*.googlesyndication.com https://www.google.com https://www.google.fr https://www.google.be https://ad.doubleclick.net https://cdn-reach.hostinger.com " . implode( ' ', $ana_sources['connect'] ?? array() ) );
		$frame_src   = "https://js.stripe.com https://*.js.stripe.com https://hooks.stripe.com https://checkout.stripe.com https://m.stripe.network https://pay.google.com https://applepay.cdn-apple.com https://www.paypal.com https://*.paypal.com https://*.klarna.com https://*.klarnacdn.net https://*.getalma.eu https://challenges.cloudflare.com https://www.googletagmanager.com https://*.googletagmanager.com https://*.doubleclick.net https://www.googleadservices.com https://pagead2.googlesyndication.com https://www.google.com https://www.google.fr https://www.google.be";
		$csp         = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self' https://checkout.stripe.com https://www.paypal.com https://*.paypal.com https://*.klarna.com https://*.getalma.eu; script-src 'self' 'unsafe-inline' {$script_src}; style-src 'self' 'unsafe-inline'; img-src 'self' {$img_src}; font-src 'self' data:; connect-src 'self' {$connect_src}; frame-src 'self' {$frame_src}";
		if ( is_ssl() ) {
			$csp .= '; upgrade-insecure-requests';
		}
		header( 'Content-Security-Policy: ' . $csp, true );
	}
}
add_action( 'send_headers', 'bb_securite_envoyer_entetes', 2 );
add_action( 'template_redirect', 'bb_securite_envoyer_entetes', 2 );
add_action( 'template_redirect', 'bb_securite_envoyer_entetes', 999 );
add_action( 'get_header', 'bb_securite_envoyer_entetes', 1 );

/**
 * Autorise le cache public (LiteSpeed / CDN Hostinger) sur les pages vitrine anonymes uniquement.
 */
add_action(
	'template_redirect',
	static function () {
		if ( headers_sent() || is_admin() || is_user_logged_in() || is_404() || is_search() ) {
			return;
		}
		$methode = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
		if ( ! in_array( $methode, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		if ( function_exists( 'bb_pilot_besoin_session' ) && bb_pilot_besoin_session() ) {
			return;
		}
		if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			return;
		}
		foreach ( array_keys( $_COOKIE ) as $cookie_nom ) {
			$nom = (string) $cookie_nom;
			if ( in_array( $nom, array( 'woocommerce_items_in_cart', 'woocommerce_cart_hash' ), true )
				|| 0 === strpos( $nom, 'wordpress_logged_in_' )
				|| 0 === strpos( $nom, 'wp_woocommerce_session_' ) ) {
				return;
			}
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( array( 'intro', 'bb_reprise', 'bb_desabo', 'add-to-cart', 's', 'cp' ) as $param ) {
			if ( isset( $_GET[ $param ] ) ) {
				return;
			}
		}
		// phpcs:enable
		header( 'X-LiteSpeed-Cache-Control: public,max-age=3600', true );
		header( 'Cache-Control: public, max-age=180, s-maxage=3600', true );
	},
	20
);

add_filter(
	'wp_headers',
	static function ( array $headers ): array {
		unset( $headers['X-Pingback'], $headers['X-Powered-By'] );
		return $headers;
	}
);

add_filter(
	'rest_post_dispatch',
	static function ( WP_HTTP_Response $result ): WP_HTTP_Response {
		if ( ! headers_sent() ) {
			header_remove( 'X-Powered-By' );
		}
		$result->header( 'X-Content-Type-Options', 'nosniff' );
		$result->header( 'Referrer-Policy', 'strict-origin-when-cross-origin' );
		return $result;
	},
	20
);

/* ---------------------------------------------------------------------------
 * 4. Protection anti brute-force et anti-énumération sur wp-login.php (A04, A07)
 * ------------------------------------------------------------------------- */

/**
 * Clé de compteur d'échecs de connexion.
 */
function bb_login_cle_limite( string $prefixe, string $valeur ): string {
	return 'bb_logf_' . sanitize_key( $prefixe ) . '_' . md5( $valeur );
}

add_filter(
	'authenticate',
	static function ( $user, string $username, string $password ) {
		if ( '' === trim( $username ) && '' === $password ) {
			return $user;
		}
		$ip       = function_exists( 'bb_ip' ) ? bb_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$ip_nb    = (int) get_transient( bb_login_cle_limite( 'ip', $ip ) );
		$user_key = strtolower( trim( $username ) );
		$user_nb  = '' !== $user_key ? (int) get_transient( bb_login_cle_limite( 'u', $user_key ) ) : 0;

		if ( $ip_nb >= BB_LOGIN_MAX_ESSAIS || $user_nb >= BB_LOGIN_MAX_ESSAIS ) {
			bb_sec_journaliser(
				'login_rate_limit',
				array( 'user_hash' => substr( md5( $user_key ), 0, 8 ) )
			);
			return new WP_Error( 'bb_login_limite', 'Trop de tentatives de connexion. Réessayez dans 15 minutes.' );
		}
		return $user;
	},
	30,
	3
);

add_action(
	'wp_login_failed',
	static function ( string $username ) {
		$ip       = function_exists( 'bb_ip' ) ? bb_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$user_key = strtolower( trim( $username ) );

		$cle_ip = bb_login_cle_limite( 'ip', $ip );
		set_transient( $cle_ip, (int) get_transient( $cle_ip ) + 1, BB_LOGIN_FENETRE );

		if ( '' !== $user_key ) {
			$cle_u = bb_login_cle_limite( 'u', $user_key );
			set_transient( $cle_u, (int) get_transient( $cle_u ) + 1, BB_LOGIN_FENETRE );
		}
		bb_sec_journaliser( 'login_failed', array( 'user_hash' => substr( md5( $user_key ), 0, 8 ) ) );
	}
);

add_action(
	'wp_login',
	static function ( string $user_login ) {
		$ip       = function_exists( 'bb_ip' ) ? bb_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$user_key = strtolower( trim( $user_login ) );
		delete_transient( bb_login_cle_limite( 'ip', $ip ) );
		if ( '' !== $user_key ) {
			delete_transient( bb_login_cle_limite( 'u', $user_key ) );
		}
	},
	10,
	1
);

add_filter(
	'login_errors',
	static function ( string $error ): string {
		if ( '' === trim( $error ) ) {
			return $error;
		}
		if ( false !== strpos( $error, '15 minutes' ) ) {
			return $error;
		}
		return 'Identifiants incorrects.';
	}
);
