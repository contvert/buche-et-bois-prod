<?php
/**
 * WP-CLI : vérification de la configuration e-mail et test d'envoi SMTP réel.
 *
 *   wp bb email statut
 *   wp bb email tester <destinataire>
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes e-mail / SMTP.
 */
class BB_CLI_Email {

	/**
	 * Affiche l'état de la configuration SMTP et de l'environnement d'envoi.
	 *
	 * @when after_wp_load
	 */
	public function statut(): void {
		$env       = wp_get_environment_type();
		$smtp      = function_exists( 'bb_smtp_est_configure' ) && bb_smtp_est_configure();
		$catchall  = ( 'production' !== $env && defined( 'BB_EMAIL_CATCHALL' ) && is_email( (string) BB_EMAIL_CATCHALL ) ) ? (string) BB_EMAIL_CATCHALL : 'aucun';
		$intercept = has_filter( 'pre_wp_mail' ) ? 'oui (filtre pre_wp_mail actif — ex. mode test local)' : 'non';

		WP_CLI::log( 'Environnement       : ' . $env );
		WP_CLI::log( 'SMTP configuré      : ' . ( $smtp ? 'oui (' . BB_SMTP_HOST . ':' . ( defined( 'BB_SMTP_PORT' ) ? (int) BB_SMTP_PORT : 465 ) . ')' : 'non (constantes BB_SMTP_* absentes de wp-config.php)' ) );
		WP_CLI::log( 'Redirection préprod : ' . $catchall );
		WP_CLI::log( 'Intercepteur local  : ' . $intercept );
		WP_CLI::log( 'Expéditeur          : ' . bb_contact( 'raison_sociale' ) . ' <' . bb_contact( 'email' ) . '>' );
	}

	/**
	 * Envoie un e-mail de test habillé avec le gabarit HTML Buche & bois et affiche l'erreur SMTP éventuelle.
	 *
	 * ## OPTIONS
	 *
	 * <destinataire>
	 * : Adresse e-mail qui recevra le message de test.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb email tester info@buche-et-bois.fr
	 *
	 * @when after_wp_load
	 */
	public function tester( array $args ): void {
		$dest = sanitize_email( (string) ( $args[0] ?? '' ) );
		if ( ! is_email( $dest ) ) {
			WP_CLI::error( 'Adresse e-mail invalide.' );
		}

		$erreur = '';
		add_action(
			'wp_mail_failed',
			static function ( $wp_error ) use ( &$erreur ) {
				if ( is_wp_error( $wp_error ) ) {
					$erreur = $wp_error->get_error_message();
				}
			}
		);

		$ok = bb_email_envoyer(
			$dest,
			'Test d’envoi e-mail — ' . bb_contact( 'raison_sociale' ),
			array(
				'titre'        => 'Test de configuration e-mail',
				'surtitre'     => 'Diagnostic · ' . strtoupper( wp_get_environment_type() ),
				'preheader'    => 'Vérification de la délivrabilité SMTP Buche & bois.',
				'contenu_html' => '<p style="margin:0 0 16px;">Cet e-mail confirme que l’envoi depuis <strong>' . esc_html( home_url() ) . '</strong> fonctionne correctement.</p>'
					. bb_email_texte_en_html(
						"Environnement : " . wp_get_environment_type() . "\n"
						. 'SMTP actif : ' . ( bb_smtp_est_configure() ? 'oui (' . BB_SMTP_HOST . ')' : 'non (mail PHP)' ) . "\n"
						. 'Date : ' . wp_date( 'd/m/Y à H:i:s' )
					),
			)
		);

		if ( ! $ok ) {
			WP_CLI::error( 'Échec de l’envoi : ' . ( $erreur ?: 'vérifiez les constantes BB_SMTP_* dans wp-config.php.' ) );
		}
		if ( has_filter( 'pre_wp_mail' ) ) {
			WP_CLI::warning( 'Un filtre pre_wp_mail est actif (environnement local de test) : l’e-mail a été intercepté sans partir sur Internet.' );
		}
		WP_CLI::success( 'E-mail de test envoyé vers ' . $dest . '.' );
	}
}

WP_CLI::add_command( 'bb email', 'BB_CLI_Email' );
