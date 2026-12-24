<?php
/**
 * Protection anti-bot Cloudflare Turnstile sur les formulaires publics, compte client et wp-login.
 *
 * Activation : renseigner la clé du site et la clé secrète dans Réglages › Buche & bois,
 * ou définir BB_TURNSTILE_SITE_KEY et BB_TURNSTILE_SECRET_KEY dans wp-config.php.
 * Tant que l'une des deux clés est absente, le contrôle reste inactif et aucun script tiers n'est chargé.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_TURNSTILE_ENDPOINT    = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
const BB_TURNSTILE_SCRIPT      = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
const BB_TURNSTILE_TEST_SECRET = '1x0000000000000000000000000000000AA';

/**
 * Clé publique (Site Key) Cloudflare Turnstile.
 */
function bb_turnstile_cle_site(): string {
	if ( defined( 'BB_TURNSTILE_SITE_KEY' ) && '' !== trim( (string) BB_TURNSTILE_SITE_KEY ) ) {
		return trim( (string) BB_TURNSTILE_SITE_KEY );
	}
	return trim( (string) ( function_exists( 'bb_reglage' ) ? bb_reglage( 'turnstile_site_key' ) : '' ) );
}

/**
 * Clé secrète (Secret Key) Cloudflare Turnstile.
 */
function bb_turnstile_cle_secrete(): string {
	if ( defined( 'BB_TURNSTILE_SECRET_KEY' ) && '' !== trim( (string) BB_TURNSTILE_SECRET_KEY ) ) {
		return trim( (string) BB_TURNSTILE_SECRET_KEY );
	}
	return trim( (string) ( function_exists( 'bb_reglage' ) ? bb_reglage( 'turnstile_secret_key' ) : '' ) );
}

/**
 * Indique si les clés sont fournies par wp-config.php.
 */
function bb_turnstile_depuis_constantes(): bool {
	return defined( 'BB_TURNSTILE_SITE_KEY' ) && '' !== trim( (string) BB_TURNSTILE_SITE_KEY )
		&& defined( 'BB_TURNSTILE_SECRET_KEY' ) && '' !== trim( (string) BB_TURNSTILE_SECRET_KEY );
}

/**
 * Indique si Turnstile est actif (deux clés configurées).
 */
function bb_turnstile_actif(): bool {
	return '' !== bb_turnstile_cle_site() && '' !== bb_turnstile_cle_secrete();
}

/* ---------------------------------------------------------------------------
 * Script officiel Cloudflare (chargé uniquement si actif)
 * ------------------------------------------------------------------------- */

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! bb_turnstile_actif() ) {
			return;
		}
		wp_enqueue_script(
			'bb-cf-turnstile',
			BB_TURNSTILE_SCRIPT,
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- API Cloudflare sans query ver=.
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

add_action(
	'login_enqueue_scripts',
	static function () {
		if ( ! bb_turnstile_actif() ) {
			return;
		}
		wp_enqueue_script(
			'bb-cf-turnstile',
			BB_TURNSTILE_SCRIPT,
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_style( 'login', '.bb-turnstile--wplogin{margin:8px 0 16px;overflow:hidden}' );
	}
);

add_filter(
	'script_loader_tag',
	static function ( string $tag, string $handle ): string {
		if ( 'bb-cf-turnstile' !== $handle ) {
			return $tag;
		}
		if ( false === stripos( $tag, ' async' ) ) {
			$tag = str_replace( '<script ', '<script async ', $tag );
		}
		if ( false === stripos( $tag, ' defer' ) ) {
			$tag = str_replace( '<script ', '<script defer ', $tag );
		}
		return $tag;
	},
	10,
	2
);

/* ---------------------------------------------------------------------------
 * Rendu du widget
 * ------------------------------------------------------------------------- */

/**
 * Affiche le widget Cloudflare Turnstile si la protection est active.
 *
 * @param string $action Identifiant court d'action (ex. « contact », « connexion »).
 * @param array  $opts   classe (string), appearance (string), theme (string).
 */
function bb_turnstile_champ( string $action = 'formulaire', array $opts = array() ): void {
	if ( ! bb_turnstile_actif() ) {
		return;
	}
	$classe     = trim( 'bb-turnstile ' . (string) ( $opts['classe'] ?? '' ) );
	$appearance = isset( $opts['appearance'] ) ? (string) $opts['appearance'] : '';
	$theme      = isset( $opts['theme'] ) && '' !== (string) $opts['theme'] ? (string) $opts['theme'] : 'auto';
	?>
	<div class="<?php echo esc_attr( $classe ); ?>" data-bb-turnstile-wrap>
		<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( bb_turnstile_cle_site() ); ?>" data-action="<?php echo esc_attr( sanitize_key( $action ) ); ?>" data-theme="<?php echo esc_attr( $theme ); ?>" data-language="fr" data-response-field-name="cf-turnstile-response"<?php echo '' !== $appearance ? ' data-appearance="' . esc_attr( $appearance ) . '"' : ''; ?>></div>
	</div>
	<?php
}

/* ---------------------------------------------------------------------------
 * Vérification serveur (fail-closed + contrôle hostname/action)
 * ------------------------------------------------------------------------- */

/**
 * Jeton Turnstile posté en formulaire classique.
 */
function bb_turnstile_token_post(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- le jeton Turnstile complète le nonce vérifié par chaque formulaire.
	if ( ! isset( $_POST['cf-turnstile-response'] ) || ! is_scalar( $_POST['cf-turnstile-response'] ) ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	return sanitize_text_field( wp_unslash( (string) $_POST['cf-turnstile-response'] ) );
}

/**
 * Normalise un nom d'hôte (minuscules, sans www.).
 */
function bb_turnstile_normaliser_hote( string $hote ): string {
	$hote = strtolower( trim( $hote ) );
	return 0 === strpos( $hote, 'www.' ) ? substr( $hote, 4 ) : $hote;
}

/**
 * Vérifie le jeton auprès de l'API Cloudflare siteverify (fail-closed).
 *
 * @return array{ok:bool, codes:array<int,string>, message:string}
 */
function bb_turnstile_verifier( string $token, string $action_attendue = '' ): array {
	if ( ! bb_turnstile_actif() ) {
		return array( 'ok' => true, 'codes' => array(), 'message' => '' );
	}
	$token = trim( $token );
	if ( '' === $token || strlen( $token ) > 2048 ) {
		if ( function_exists( 'bb_sec_journaliser' ) ) {
			bb_sec_journaliser( 'turnstile_manquant', array( 'action' => sanitize_key( $action_attendue ) ) );
		}
		return array(
			'ok'      => false,
			'codes'   => array( 'missing-input-response' ),
			'message' => 'Vérification anti-robot requise. Patientez un instant ou rechargez la page.',
		);
	}

	$secret = bb_turnstile_cle_secrete();
	$corps  = array(
		'secret'   => $secret,
		'response' => $token,
	);
	$ip = function_exists( 'bb_ip' ) ? bb_ip() : sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	if ( '' !== $ip && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		$corps['remoteip'] = $ip;
	}

	$reponse = wp_remote_post(
		BB_TURNSTILE_ENDPOINT,
		array(
			'timeout'   => 8,
			'sslverify' => true,
			'body'      => $corps,
		)
	);
	$statut = is_wp_error( $reponse ) ? 0 : (int) wp_remote_retrieve_response_code( $reponse );
	$data   = is_wp_error( $reponse ) ? null : json_decode( (string) wp_remote_retrieve_body( $reponse ), true );
	$codes  = is_array( $data['error-codes'] ?? null ) ? array_map( 'sanitize_text_field', (array) $data['error-codes'] ) : array();

	if ( is_wp_error( $reponse ) || 200 !== $statut || ! is_array( $data ) || empty( $data['success'] ) ) {
		if ( function_exists( 'bb_sec_journaliser' ) ) {
			bb_sec_journaliser(
				'turnstile_echec',
				array(
					'action' => sanitize_key( $action_attendue ),
					'http'   => $statut,
					'codes'  => $codes,
				)
			);
		}
		return array(
			'ok'      => false,
			'codes'   => $codes,
			'message' => 'La vérification anti-robot a échoué. Rechargez le contrôle et réessayez.',
		);
	}

	if ( ! empty( $data['hostname'] ) ) {
		$attendu = bb_turnstile_normaliser_hote( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$recu    = bb_turnstile_normaliser_hote( (string) $data['hostname'] );
		$test_ok = 'example.com' === $recu && BB_TURNSTILE_TEST_SECRET === $secret;
		if ( '' !== $attendu && '' !== $recu && $recu !== $attendu && ! $test_ok ) {
			if ( function_exists( 'bb_sec_journaliser' ) ) {
				bb_sec_journaliser(
					'turnstile_hostname_mismatch',
					array(
						'action' => sanitize_key( $action_attendue ),
						'recu'   => $recu,
					)
				);
			}
			return array(
				'ok'      => false,
				'codes'   => array( 'hostname-mismatch' ),
				'message' => 'La vérification anti-robot a échoué. Rechargez la page et réessayez.',
			);
		}
	}

	if ( '' !== $action_attendue && ! empty( $data['action'] ) && sanitize_key( (string) $data['action'] ) !== sanitize_key( $action_attendue ) ) {
		if ( function_exists( 'bb_sec_journaliser' ) ) {
			bb_sec_journaliser(
				'turnstile_action_mismatch',
				array(
					'attendu' => sanitize_key( $action_attendue ),
					'recu'    => sanitize_key( (string) $data['action'] ),
				)
			);
		}
		return array(
			'ok'      => false,
			'codes'   => array( 'action-mismatch' ),
			'message' => 'La vérification anti-robot ne correspond pas à ce formulaire. Rechargez la page et réessayez.',
		);
	}

	return array( 'ok' => true, 'codes' => array(), 'message' => '' );
}

/* ---------------------------------------------------------------------------
 * Hooks WordPress (wp-login.php) & WooCommerce (Mon compte)
 * ------------------------------------------------------------------------- */

add_action( 'login_form', static fn() => bb_turnstile_champ( 'wp_login', array( 'classe' => 'bb-turnstile--wplogin' ) ) );
add_action( 'lostpassword_form', static fn() => bb_turnstile_champ( 'wp_lostpassword', array( 'classe' => 'bb-turnstile--wplogin' ) ) );

add_filter(
	'authenticate',
	static function ( $user, string $username ) {
		if ( ! bb_turnstile_actif() ) {
			return $user;
		}
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || '' === trim( $username ) ) {
			return $user;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $user;
		}
		$script = basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
		if ( 'wp-login.php' !== $script ) {
			return $user;
		}
		$verif = bb_turnstile_verifier( bb_turnstile_token_post(), 'wp_login' );
		if ( empty( $verif['ok'] ) ) {
			return new WP_Error( 'bb_turnstile', $verif['message'] );
		}
		return $user;
	},
	25,
	2
);

add_action(
	'lostpassword_post',
	static function ( WP_Error $errors ) {
		if ( ! bb_turnstile_actif() ) {
			return;
		}
		$script = basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ?? '' ) ) );
		if ( 'wp-login.php' !== $script ) {
			return;
		}
		$verif = bb_turnstile_verifier( bb_turnstile_token_post(), 'wp_lostpassword' );
		if ( empty( $verif['ok'] ) ) {
			$errors->add( 'bb_turnstile', $verif['message'] );
		}
	},
	10,
	1
);

add_action( 'woocommerce_login_form', static fn() => bb_turnstile_champ( 'connexion' ) );
add_action( 'woocommerce_register_form', static fn() => bb_turnstile_champ( 'inscription' ) );
add_action( 'woocommerce_lostpassword_form', static fn() => bb_turnstile_champ( 'mdp_oublie' ) );
add_action( 'bb_lien_connexion_form', static fn() => bb_turnstile_champ( 'lien_connexion' ) );

add_filter(
	'woocommerce_process_login_errors',
	static function ( WP_Error $validation_error ): WP_Error {
		if ( bb_turnstile_actif() ) {
			$verif = bb_turnstile_verifier( bb_turnstile_token_post(), 'connexion' );
			if ( empty( $verif['ok'] ) ) {
				$validation_error->add( 'bb_turnstile', $verif['message'] );
			}
		}
		return $validation_error;
	},
	10,
	1
);

add_filter(
	'woocommerce_process_registration_errors',
	static function ( WP_Error $validation_error ): WP_Error {
		if ( bb_turnstile_actif() ) {
			$verif = bb_turnstile_verifier( bb_turnstile_token_post(), 'inscription' );
			if ( empty( $verif['ok'] ) ) {
				$validation_error->add( 'bb_turnstile', $verif['message'] );
			}
		}
		return $validation_error;
	},
	10,
	1
);
