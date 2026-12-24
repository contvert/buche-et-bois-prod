<?php
/**
 * Envoi SMTP authentifié (Hostinger ou autre) via PHPMailer natif de WordPress, sans extension tierce.
 *
 * Les identifiants vivent exclusivement dans `wp-config.php` (voir `deploy/wp-config-sample.php`, jamais dans le dépôt Git) :
 * constantes `BB_SMTP_HOST`, `BB_SMTP_PORT` (465 ssl ou 587 tls), `BB_SMTP_SECURE`,
 * `BB_SMTP_USER`, `BB_SMTP_PASS`, `BB_SMTP_FROM` et `BB_SMTP_FROM_NAME`.
 *
 * En préproduction (`WP_ENVIRONMENT_TYPE = 'staging'`), définir optionnellement `BB_EMAIL_CATCHALL`
 * pour rediriger 100 % des e-mails sortants vers une boîte de contrôle interne.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indique si les constantes SMTP minimales sont configurées dans wp-config.php.
 */
function bb_smtp_est_configure(): bool {
	return defined( 'BB_SMTP_HOST' ) && '' !== trim( (string) BB_SMTP_HOST )
		&& defined( 'BB_SMTP_USER' ) && '' !== trim( (string) BB_SMTP_USER )
		&& defined( 'BB_SMTP_PASS' ) && '' !== (string) BB_SMTP_PASS;
}

/**
 * Configure PHPMailer avec les paramètres SMTP Hostinger si définis.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Instance PHPMailer de WordPress.
 */
function bb_smtp_configurer_phpmailer( $phpmailer ): void {
	if ( ! bb_smtp_est_configure() ) {
		return;
	}
	$port   = defined( 'BB_SMTP_PORT' ) ? (int) BB_SMTP_PORT : 465;
	$secure = defined( 'BB_SMTP_SECURE' ) ? strtolower( trim( (string) BB_SMTP_SECURE ) ) : ( 465 === $port ? 'ssl' : 'tls' );
	if ( ! in_array( $secure, array( 'ssl', 'tls', '' ), true ) ) {
		$secure = 'ssl';
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = trim( (string) BB_SMTP_HOST );
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Port       = $port;
	$phpmailer->Username   = trim( (string) BB_SMTP_USER );
	$phpmailer->Password   = (string) BB_SMTP_PASS;
	$phpmailer->SMTPSecure = $secure;
	$phpmailer->CharSet    = 'UTF-8';
	$phpmailer->Timeout    = 15;

	$from      = defined( 'BB_SMTP_FROM' ) && is_email( (string) BB_SMTP_FROM ) ? (string) BB_SMTP_FROM : ( is_email( (string) BB_SMTP_USER ) ? (string) BB_SMTP_USER : bb_contact( 'email' ) );
	$from_name = defined( 'BB_SMTP_FROM_NAME' ) && '' !== trim( (string) BB_SMTP_FROM_NAME ) ? trim( (string) BB_SMTP_FROM_NAME ) : bb_contact( 'raison_sociale' );

	if ( is_email( $from ) ) {
		$phpmailer->setFrom( $from, $from_name, false );
	}
}
add_action( 'phpmailer_init', 'bb_smtp_configurer_phpmailer', 20 );

/* En préproduction uniquement : redirection optionnelle de tous les e-mails vers BB_EMAIL_CATCHALL. */
add_filter(
	'wp_mail',
	static function ( array $args ): array {
		if ( 'production' === wp_get_environment_type() ) {
			return $args;
		}
		if ( ! defined( 'BB_EMAIL_CATCHALL' ) || ! is_email( (string) BB_EMAIL_CATCHALL ) ) {
			return $args;
		}
		$dest_orig       = is_array( $args['to'] ) ? implode( ', ', $args['to'] ) : (string) ( $args['to'] ?? '' );
		$args['to']      = (string) BB_EMAIL_CATCHALL;
		$args['subject'] = '[PRÉPROD → ' . $dest_orig . '] ' . (string) ( $args['subject'] ?? '' );
		return $args;
	},
	95
);
