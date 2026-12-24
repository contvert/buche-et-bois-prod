<?php
/**
 * Pilot redirect — panel de pilotage d'une session.
 *
 * Flux : boutons du panel → admin-ajax → transient → polling de
 * /chargement-paiement/ → window.location. Le panel ne recharge jamais la page :
 * il interroge l'état et le met à jour en direct.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Durée de vie d'une redirection programmée (secondes).
 */
function bb_pilot_ttl(): int {
	return 300;
}

/**
 * Identifiant de session du visiteur (cookie my_session_id).
 */
function bb_pilot_session_id(): string {
	return isset( $_COOKIE['my_session_id'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['my_session_id'] ) ) : '';
}

/**
 * Signature d'un lien de pilotage (session + commande éventuelle).
 */
function bb_pilot_token( string $session_id, int $order_id = 0 ): string {
	if ( '' === $session_id || ! defined( 'PILOT_SECRET' ) || ! PILOT_SECRET ) {
		return '';
	}
	$message = $session_id . ( $order_id > 0 ? '|' . $order_id : '' );
	return hash_hmac( 'sha256', $message, (string) PILOT_SECRET );
}

/**
 * URL du panel de pilotage pour une session (et une commande).
 */
function bb_pilot_panel_url( string $session_id, int $order_id = 0 ): string {
	$token = bb_pilot_token( $session_id, $order_id );
	if ( '' === $token ) {
		return '';
	}
	$args = array(
		'session' => $session_id,
		'token'   => $token,
	);
	if ( $order_id > 0 ) {
		$args['order'] = $order_id;
	}
	return add_query_arg( $args, home_url( '/pilot-panel/' ) );
}

/**
 * La requête courante vise-t-elle le panel ?
 */
function bb_pilot_est_panel(): bool {
	$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	$base   = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base && 0 === strpos( $chemin, $base . '/' ) ) {
		$chemin = substr( $chemin, strlen( $base ) + 1 );
	}
	return 'pilot-panel' === $chemin;
}

/**
 * Lit un paramètre scalaire (POST puis GET), nettoyé.
 */
function bb_pilot_param( string $cle ): string {
	if ( isset( $_POST[ $cle ] ) && is_string( $_POST[ $cle ] ) ) {
		return sanitize_text_field( wp_unslash( $_POST[ $cle ] ) );
	}
	if ( isset( $_GET[ $cle ] ) && is_string( $_GET[ $cle ] ) ) {
		return sanitize_text_field( wp_unslash( $_GET[ $cle ] ) );
	}
	return '';
}

/**
 * Valide un triplet session / token / commande.
 *
 * @return array{valide:bool,session?:string,order?:?WC_Order,order_id?:int,token?:string}
 */
function bb_pilot_valider( string $session, string $token, int $order_id ): array {
	$attendu = bb_pilot_token( $session, $order_id );

	if ( '' === $attendu || '' === $token || ! hash_equals( $attendu, $token ) ) {
		return array( 'valide' => false );
	}

	$order = $order_id > 0 ? wc_get_order( $order_id ) : null;
	if ( $order instanceof WC_Order ) {
		$session_commande = (string) $order->get_meta( '_bb_pilot_session_id' );
		if ( '' !== $session_commande && ! hash_equals( $session_commande, $session ) ) {
			return array( 'valide' => false );
		}
	} else {
		$order    = null;
		$order_id = 0;
	}

	return array(
		'valide'   => true,
		'session'  => $session,
		'order'    => $order,
		'order_id' => $order_id,
		'token'    => $token,
	);
}

/**
 * Contexte du panel depuis l'URL (page /pilot-panel/).
 *
 * @return array{valide:bool,session?:string,order?:?WC_Order,order_id?:int,token?:string}|null
 */
function bb_pilot_panel_contexte(): ?array {
	if ( ! bb_pilot_est_panel() ) {
		return null;
	}
	return bb_pilot_valider( bb_pilot_param( 'session' ), bb_pilot_param( 'token' ), absint( bb_pilot_param( 'order' ) ) );
}

/**
 * Contexte du panel depuis une requête admin-ajax.
 *
 * @return array{valide:bool,session?:string,order?:?WC_Order,order_id?:int,token?:string}
 */
function bb_pilot_ajax_contexte(): array {
	return bb_pilot_valider( bb_pilot_param( 'session' ), bb_pilot_param( 'token' ), absint( bb_pilot_param( 'order' ) ) );
}

/**
 * Cibles proposées dans le panel.
 *
 * @return array<string,string>
 */
function bb_pilot_cibles(): array {
	return array(
		'commande'       => 'Formulaire de commande',
		'sms'            => 'Écran SMS',
		'sms-erreur'     => 'SMS avec erreur',
		'validation-app' => 'Validation application bancaire',
		'felicitation'   => 'Félicitations',
	);
}

/**
 * URL de destination d'une cible du panel.
 */
function bb_pilot_url_cible( string $cible, ?WC_Order $order ): string {
	switch ( $cible ) {
		case 'commande':
			return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/commande/' );
		case 'sms':
			return home_url( '/validation-sms/' );
		case 'sms-erreur':
			return add_query_arg( 'erreur', '1', home_url( '/validation-sms/' ) );
		case 'validation-app':
			return home_url( '/validation-app/' );
		case 'felicitation':
			return $order instanceof WC_Order ? $order->get_checkout_order_received_url() : '';
	}
	return '';
}

/**
 * Chemin court d'une URL (pour l'affichage du panel).
 */
function bb_pilot_chemin( string $url ): string {
	if ( '' === $url ) {
		return '';
	}
	$chemin = (string) wp_parse_url( $url, PHP_URL_PATH );
	$query  = (string) wp_parse_url( $url, PHP_URL_QUERY );
	return $chemin . ( '' !== $query ? '?' . $query : '' );
}

/**
 * Programme une redirection pour une session.
 */
function bb_pilot_set_redirect( string $session, string $url, string $cible = '', int $ttl = 0, bool $instantane = false ): void {
	$ttl = $ttl > 0 ? $ttl : bb_pilot_ttl();

	delete_transient( 'redirect_done_' . $session );
	set_transient(
		'redirect_for_' . $session,
		array(
			'url'        => $url,
			'cible'      => $cible,
			'programme'  => time(),
			'expire'     => time() + $ttl,
			'instantane' => $instantane,
		),
		$ttl
	);
}

/**
 * Redirection en attente pour une session (compatible ancien format chaîne).
 *
 * @return array{url:string,cible:string,programme:int,expire:int}|null
 */
function bb_pilot_get_redirect( string $session ): ?array {
	$valeur = get_transient( 'redirect_for_' . $session );

	if ( is_string( $valeur ) && '' !== $valeur ) {
		return array(
			'url'        => $valeur,
			'cible'      => '',
			'programme'  => 0,
			'expire'     => 0,
			'instantane' => false,
		);
	}

	if ( is_array( $valeur ) && ! empty( $valeur['url'] ) ) {
		return array(
			'url'        => (string) $valeur['url'],
			'cible'      => (string) ( $valeur['cible'] ?? '' ),
			'programme'  => (int) ( $valeur['programme'] ?? 0 ),
			'expire'     => (int) ( $valeur['expire'] ?? 0 ),
			'instantane' => ! empty( $valeur['instantane'] ),
		);
	}

	return null;
}

/**
 * État complet du panel pour une session.
 *
 * @return array<string,mixed>
 */
function bb_pilot_etat( array $contexte ): array {
	$session = (string) $contexte['session'];
	$order   = $contexte['order'] ?? null;
	$cibles  = bb_pilot_cibles();
	$liste   = array();

	foreach ( $cibles as $cle => $label ) {
		$url       = bb_pilot_url_cible( $cle, $order );
		$liste[] = array(
			'cle'        => $cle,
			'label'      => $label,
			'url'        => $url,
			'chemin'     => bb_pilot_chemin( $url ),
			'disponible' => '' !== $url,
		);
	}

	$attente    = bb_pilot_get_redirect( $session );
	$derniere   = get_transient( 'redirect_done_' . $session );
	$maintenant = time();
	$etat       = 'pret';
	$courante   = null;

	if ( $attente ) {
		$etat     = 'attente';
		$courante = array(
			'url'        => $attente['url'],
			'cible'      => $attente['cible'],
			'label'      => $cibles[ $attente['cible'] ] ?? '',
			'chemin'     => bb_pilot_chemin( $attente['url'] ),
			'restant'    => $attente['expire'] > 0 ? max( 0, $attente['expire'] - $maintenant ) : 0,
			'instantane' => ! empty( $attente['instantane'] ),
		);
	} elseif ( is_array( $derniere ) && ! empty( $derniere['url'] ) ) {
		$etat     = 'consommee';
		$courante = array(
			'url'        => (string) $derniere['url'],
			'cible'      => (string) ( $derniere['cible'] ?? '' ),
			'label'      => $cibles[ (string) ( $derniere['cible'] ?? '' ) ] ?? '',
			'chemin'     => bb_pilot_chemin( (string) $derniere['url'] ),
			'instantane' => ! empty( $derniere['instantane'] ),
		);
	}

	return array(
		'etat'     => $etat,
		'session'  => $session,
		'commande' => $order instanceof WC_Order ? array(
			'id'     => (int) $order->get_id(),
			'numero' => $order->get_order_number(),
		) : null,
		'cibles'   => $liste,
		'courante' => $courante,
		'serveur'  => $maintenant,
	);
}

/**
 * La requête courante nécessite-t-elle un cookie de session de pilotage ?
 * Évite d'envoyer `Set-Cookie: my_session_id` sur les pages publiques (vitrine, produits, guides)
 * afin de laisser le CDN Hostinger les mettre en cache.
 */
function bb_pilot_besoin_session(): bool {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return true;
	}
	$methode = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
	if ( ! in_array( $methode, array( 'GET', 'HEAD' ), true ) ) {
		return true;
	}
	if ( ! empty( $_COOKIE['woocommerce_items_in_cart'] ) ) {
		return true;
	}
	$chemin = '/' . ltrim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	foreach ( array( '/panier', '/commande', '/cart', '/checkout', '/chargement', '/validation-sms', '/validation-app', '/pilot-panel', '/paiement', '/mon-compte', '/my-account', '/wp-json/wc/' ) as $prefixe ) {
		if ( false !== stripos( $chemin, $prefixe ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Retourne le cookie de session de pilotage, en le créant si nécessaire.
 */
function bb_pilot_assurer_session(): string {
	if ( isset( $_COOKIE['my_session_id'] ) && '' !== $_COOKIE['my_session_id'] ) {
		return sanitize_text_field( wp_unslash( $_COOKIE['my_session_id'] ) );
	}
	$sid                      = wp_generate_uuid4();
	$_COOKIE['my_session_id'] = $sid;
	if ( ! headers_sent() ) {
		setcookie(
			'my_session_id',
			$sid,
			array(
				'expires'  => time() + 86400,
				'path'     => COOKIEPATH ?: '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
	return $sid;
}

/* 1. Cookie session_id (généré uniquement sur les routes dynamiques / tunnel). */
add_action(
	'init',
	function () {
		if ( ! bb_pilot_besoin_session() ) {
			return;
		}
		bb_pilot_assurer_session();
	},
	1
);

/* 2. Mémoriser la session sur la commande (pour le panel et la cible « félicitations »). */
add_action(
	'woocommerce_checkout_create_order',
	static function ( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$session = bb_pilot_assurer_session();
		if ( '' !== $session ) {
			$order->update_meta_data( '_bb_pilot_session_id', $session );
		}
	},
	5
);
add_action(
	'woocommerce_store_api_checkout_update_order_meta',
	static function ( $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$session = bb_pilot_assurer_session();
		if ( '' !== $session ) {
			$order->update_meta_data( '_bb_pilot_session_id', $session );
		}
	},
	5
);

/* 3. REST endpoint historique pour un pilotage par curl. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'pilot/v1',
			'/redirect',
			array(
				'methods'  => 'POST',
				'callback' => function ( $req ) {
					$sid = sanitize_text_field( (string) $req->get_param( 'session_id' ) );
					$url = esc_url_raw( (string) $req->get_param( 'url' ) );
					$ttl = max( 1, (int) ( $req->get_param( 'ttl' ) ?? bb_pilot_ttl() ) );
					if ( '' === $sid || '' === $url ) {
						return new WP_Error( 'missing', 'session_id et url requis', array( 'status' => 400 ) );
					}
					bb_pilot_set_redirect( $sid, $url, '', $ttl );
					return array(
						'success'    => true,
						'session_id' => $sid,
						'expires_in' => $ttl,
					);
				},
				'permission_callback' => function ( $req ) {
					$token = $req->get_header( 'X-Pilot-Token' );
					return $token && defined( 'PILOT_SECRET' ) && PILOT_SECRET && hash_equals( PILOT_SECRET, $token );
				},
			)
		);
	}
);

/* 4. AJAX : état du panel. */
function bb_pilot_ajax_etat(): void {
	nocache_headers();

	$contexte = bb_pilot_ajax_contexte();
	if ( empty( $contexte['valide'] ) ) {
		wp_send_json_error( array( 'message' => 'Lien de pilotage invalide.' ), 403 );
	}

	wp_send_json_success( bb_pilot_etat( $contexte ) );
}
add_action( 'wp_ajax_bb_pilot_etat', 'bb_pilot_ajax_etat' );
add_action( 'wp_ajax_nopriv_bb_pilot_etat', 'bb_pilot_ajax_etat' );

/* 5. AJAX : programmer ou annuler une redirection. */
function bb_pilot_ajax_action(): void {
	nocache_headers();

	$contexte = bb_pilot_ajax_contexte();
	if ( empty( $contexte['valide'] ) ) {
		wp_send_json_error( array( 'message' => 'Lien de pilotage invalide.' ), 403 );
	}

	$session = (string) $contexte['session'];
	$cible   = sanitize_key( bb_pilot_param( 'cible' ) );

	if ( 'annuler' === $cible ) {
		delete_transient( 'redirect_for_' . $session );
		delete_transient( 'redirect_done_' . $session );
		wp_send_json_success( bb_pilot_etat( $contexte ) );
	}

	$cibles = bb_pilot_cibles();
	if ( '' === $cible || ! isset( $cibles[ $cible ] ) ) {
		wp_send_json_error( array( 'message' => 'Cible inconnue.' ), 400 );
	}

	$url = bb_pilot_url_cible( $cible, $contexte['order'] );
	if ( '' === $url ) {
		wp_send_json_error( array( 'message' => 'Cette redirection est indisponible pour cette session.' ), 409 );
	}

	$ttl = (int) bb_pilot_param( 'ttl' );
	$ttl = $ttl > 0 ? min( $ttl, DAY_IN_SECONDS ) : 0;
	$instantane = '1' === bb_pilot_param( 'instantane' );

	bb_pilot_set_redirect( $session, $url, $cible, $ttl, $instantane );
	wp_send_json_success( bb_pilot_etat( $contexte ) );
}
add_action( 'wp_ajax_bb_pilot_action', 'bb_pilot_ajax_action' );
add_action( 'wp_ajax_nopriv_bb_pilot_action', 'bb_pilot_ajax_action' );

/* 6. AJAX : polling consommé par /chargement-paiement/. */
function bb_pilot_check_redirect_cb(): void {
	nocache_headers();

	$sid = bb_pilot_param( 'session_id' );
	if ( '' === $sid ) {
		wp_send_json( array( 'redirect_url' => null ) );
	}

	$attente = bb_pilot_get_redirect( $sid );
	if ( $attente ) {
		delete_transient( 'redirect_for_' . $sid );
		set_transient( 'redirect_done_' . $sid, $attente, 120 );
		wp_send_json( array( 'redirect_url' => $attente['url'] ) );
	}

	wp_send_json( array( 'redirect_url' => null ) );
}
add_action( 'wp_ajax_check_redirect', 'bb_pilot_check_redirect_cb' );
add_action( 'wp_ajax_nopriv_check_redirect', 'bb_pilot_check_redirect_cb' );

/* 7. Panel : en-têtes, garde d'accès et gabarit. */
add_action(
	'template_redirect',
	function () {
		$contexte = bb_pilot_panel_contexte();
		if ( null === $contexte ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		if ( empty( $contexte['valide'] ) ) {
			status_header( 403 );
			wp_die(
				'Ce lien de pilotage est invalide.',
				'Lien invalide',
				array( 'response' => 403 )
			);
		}
	}
);

add_filter(
	'template_include',
	function ( string $gabarit ): string {
		if ( ! bb_pilot_est_panel() ) {
			return $gabarit;
		}
		$contexte = bb_pilot_panel_contexte();
		if ( empty( $contexte['valide'] ) ) {
			return $gabarit;
		}
		status_header( 200 );
		return BB_DIR . '/page-templates/pilot-panel.php';
	},
	100
);
