<?php
/**
 * « Recevoir un lien de connexion par e-mail » (maquette ChantierCCompte, README : « lien magique »).
 *
 * Sécurité :
 * - jeton aléatoire de 32 caractères, à usage unique, valable 15 minutes ; seule son empreinte (HMAC) est stockée ;
 * - réponse identique que l'adresse ait un compte ou non (pas de divulgation des comptes existants) ;
 * - 3 demandes par adresse et 10 par adresse IP sur 15 minutes ;
 * - refusé pour les comptes de l'équipe (droits d'administration, d'édition ou de gestion de la boutique) ;
 * - confirmation en deux temps (GET d'aperçu sans consommation + POST avec nonce) ;
 * - formulaires protégés par un nonce et retrait du gestionnaire natif WooCommerce sur mot de passe oublié.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_LIEN_DUREE = 15 * MINUTE_IN_SECONDS;

/**
 * Empreinte d'un jeton (seule celle-ci est enregistrée).
 */
function bb_lien_empreinte( string $jeton ): string {
	return hash_hmac( 'sha256', $jeton, wp_salt( 'auth' ) );
}

/**
 * Limite de débit simple (transients) ; true si l'action est permise.
 */
function bb_limite( string $cle, int $max, int $duree ): bool {
	$t = 'bb_lim_' . md5( $cle );
	$n = (int) get_transient( $t );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $t, $n + 1, $duree );
	return true;
}

/**
 * Adresse IP du visiteur (sans faire confiance aux en-têtes de proxy non configurés).
 */
function bb_ip(): string {
	return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders
}

/**
 * Indique si le compte est un compte client autorisé à recevoir et utiliser un lien de connexion.
 */
function bb_lien_utilisateur_autorise( $client ): bool {
	return $client instanceof WP_User
		&& ! user_can( $client, 'edit_posts' )
		&& ! user_can( $client, 'manage_woocommerce' )
		&& ! user_can( $client, 'manage_options' );
}

/**
 * Vérifie la validité d'un lien de connexion sans le consommer.
 *
 * @return array{client:WP_User, donnee:array}|null
 */
function bb_lien_verifier( int $uid, string $jeton ): ?array {
	if ( $uid <= 0 || '' === $jeton ) {
		return null;
	}
	$client = get_user_by( 'id', $uid );
	if ( ! bb_lien_utilisateur_autorise( $client ) ) {
		return null;
	}
	$donnee = get_user_meta( $client->ID, '_bb_lien', true );
	$valide = is_array( $donnee ) && ! empty( $donnee['h'] ) && (int) $donnee['exp'] >= time() && hash_equals( (string) $donnee['h'], bb_lien_empreinte( $jeton ) );
	return $valide ? array( 'client' => $client, 'donnee' => $donnee ) : null;
}

/* Neutraliser le gestionnaire natif WooCommerce pour empêcher le contournement du rate-limit et l'énumération des comptes. */
add_action(
	'wp_loaded',
	static function () {
		if ( class_exists( 'WC_Form_Handler' ) ) {
			remove_action( 'wp_loaded', array( 'WC_Form_Handler', 'process_lost_password' ), 20 );
		}
	},
	5
);

/* Demande de réinitialisation : le même retour pour une adresse connue ou inconnue. */
add_action( 'template_redirect', static function () {
	if ( empty( $_POST['bb_demande_mdp'] ) ) { return; }
	if ( ! wp_verify_nonce( bb_compte_post( 'bb_mdp_nonce' ), 'bb_demande_mdp' ) ) {
		wc_add_notice( 'La page a expiré. Rechargez-la et réessayez.', 'error' );
		return;
	}
	if ( function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif() ) {
		$ts = bb_turnstile_verifier( bb_turnstile_token_post(), 'mdp_oublie' );
		if ( empty( $ts['ok'] ) ) {
			wc_add_notice( $ts['message'], 'error' );
			return;
		}
	}
	$email = sanitize_email( bb_compte_post( 'user_login' ) );
	if ( ! is_email( $email ) ) {
		wc_add_notice( 'Adresse e-mail incomplète.', 'error' );
		return;
	}
	$permis = bb_limite( 'mdp:' . strtolower( $email ), 3, BB_LIEN_DUREE ) && bb_limite( 'mdp-ip:' . bb_ip(), 10, BB_LIEN_DUREE );
	if ( $permis && get_user_by( 'email', $email ) ) {
		WC_Shortcode_My_Account::retrieve_password();
		wc_clear_notices();
	}
	wp_safe_redirect( add_query_arg( 'reset-link-sent', 'true', wc_lostpassword_url() ) );
	exit;
}, 5 );

/* Demande d'un lien. */
add_action(
	'template_redirect',
	static function () {
		if ( empty( $_POST['bb_lien_demande'] ) ) {
			return;
		}
		WC()->session->set_customer_session_cookie( true );
		if ( ! isset( $_POST['bb_lien_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bb_lien_nonce'] ) ), 'bb_lien_connexion' ) ) {
			wc_add_notice( 'La page a expiré. Rechargez-la et réessayez.', 'error' );
			return;
		}
		if ( function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif() ) {
			$ts = bb_turnstile_verifier( bb_turnstile_token_post(), 'lien_connexion' );
			if ( empty( $ts['ok'] ) ) {
				wc_add_notice( $ts['message'], 'error' );
				return;
			}
		}
		$email = sanitize_email( wp_unslash( $_POST['bb_lien_email'] ?? '' ) );
		if ( ! is_email( $email ) ) {
			wc_add_notice( 'Adresse e-mail incomplète.', 'error' );
			return;
		}
		$permis = bb_limite( 'lien:' . strtolower( $email ), 3, BB_LIEN_DUREE ) && bb_limite( 'lien-ip:' . bb_ip(), 10, BB_LIEN_DUREE );
		$client = $permis ? get_user_by( 'email', $email ) : false;
		if ( bb_lien_utilisateur_autorise( $client ) ) {
			$jeton = wp_generate_password( 32, false, false );
			update_user_meta( $client->ID, '_bb_lien', array( 'h' => bb_lien_empreinte( $jeton ), 'exp' => time() + BB_LIEN_DUREE ) );
			$url = add_query_arg( array( 'bb_lien' => $jeton, 'bb_u' => $client->ID ), wc_get_page_permalink( 'myaccount' ) );
			if ( function_exists( 'bb_email_envoyer' ) ) {
				bb_email_envoyer(
					$client->user_email,
					'Votre lien de connexion Buche & bois',
					array(
						'titre'        => 'Votre lien de connexion',
						'surtitre'     => 'Espace client',
						'preheader'    => 'Lien personnel à usage unique valable 15 minutes.',
						'contenu_html' => '<p style="margin:0 0 16px;">Bonjour,</p>'
							. '<p style="margin:0 0 16px;">Utilisez le bouton ci-dessous pour accéder à votre espace client <strong>' . esc_html( bb_contact( 'raison_sociale' ) ) . '</strong>. Ce lien est valable <strong>15 minutes</strong> et ne peut servir qu’une seule fois.</p>'
							. '<p style="margin:0;color:#3B2418;font-size:13px;">Vous n’avez rien demandé ? Ignorez cet e-mail : personne ne peut se connecter sans ce lien.</p>',
						'cta'          => array(
							'label' => 'Accéder à mon espace client',
							'url'   => $url,
						),
						'cta_secours'  => $url,
					)
				);
			} else {
				wp_mail(
					$client->user_email,
					'Votre lien de connexion Buche & bois',
					"Bonjour,\n\nPour accéder à votre espace client, ouvrez ce lien (valable 15 minutes, une seule fois) :\n\n" . $url . "\n\nVous n'avez rien demandé ? Ignorez cet e-mail : personne ne peut se connecter sans ce lien.\n\nBuche & bois · " . bb_contact( 'telephone_affiche' )
				);
			}
		}
		// Même message dans tous les cas.
		wc_add_notice( 'Si un compte existe avec cette adresse, un lien de connexion vient de lui être envoyé. Il est valable 15 minutes. Pensez à vérifier vos courriers indésirables.', 'success' );
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	},
	5
);

/* Utilisation d'un lien : aperçu GET (sans consommation) puis validation POST protégée par nonce. */
add_action(
	'template_redirect',
	static function () {
		if ( ! empty( $_POST['bb_lien_confirmer'] ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
			WC()->session->set_customer_session_cookie( true );
			if ( ! wp_verify_nonce( bb_compte_post( 'bb_lien_confirm_nonce' ), 'bb_lien_confirmer' ) ) {
				wc_add_notice( 'La page a expiré. Rechargez-la et réessayez.', 'error' );
				wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
				exit;
			}
			$uid    = absint( $_POST['bb_u'] ?? 0 );
			$jeton  = sanitize_text_field( wp_unslash( $_POST['bb_lien'] ?? '' ) );
			$verif  = bb_lien_verifier( $uid, $jeton );
			if ( ! $verif || ! delete_user_meta( $verif['client']->ID, '_bb_lien', $verif['donnee'] ) ) {
				wc_add_notice( 'Ce lien de connexion a expiré ou a déjà servi. Demandez-en un nouveau.', 'error' );
				wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
				exit;
			}
			$client = $verif['client'];
			wp_set_current_user( $client->ID );
			wp_set_auth_cookie( $client->ID, false, is_ssl() );
			do_action( 'wp_login', $client->user_login, $client );
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}

		if ( empty( $_GET['bb_lien'] ) || empty( $_GET['bb_u'] ) ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		WC()->session->set_customer_session_cookie( true );
		$uid   = absint( $_GET['bb_u'] );
		$jeton = sanitize_text_field( wp_unslash( $_GET['bb_lien'] ) );
		$verif = bb_lien_verifier( $uid, $jeton );
		if ( ! $verif ) {
			wc_add_notice( 'Ce lien de connexion a expiré ou a déjà servi. Demandez-en un nouveau.', 'error' );
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		if ( function_exists( 'bb_style' ) ) {
			bb_style( 'compte', 'compte.css', array( 'bb-base' ) );
		}
		status_header( 200 );
		get_header();
		get_template_part(
			'template-parts/compte/confirmer-lien',
			null,
			array(
				'uid'   => $verif['client']->ID,
				'jeton' => $jeton,
			)
		);
		get_footer();
		exit;
	},
	5
);
