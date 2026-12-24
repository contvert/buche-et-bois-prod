<?php
/**
 * Bandeau de gestion des cookies conforme CNIL :
 * refus au même niveau et aussi simple que l'acceptation, aucun traceur avant accord,
 * modification possible à tout moment depuis le pied de page ou la page Cookies.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Paramètre de prévisualisation `?cookies=1` ou `?cookies=0`.
 */
function bb_cookies_forcer(): ?bool {
	if ( ! isset( $_GET['cookies'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}
	$val = sanitize_text_field( wp_unslash( $_GET['cookies'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '1' === $val ) {
		return true;
	}
	if ( '0' === $val ) {
		return false;
	}
	return null;
}

/**
 * Bouton réouvrant les préférences cookies (utilisable dans le pied de page ou l'onglet Cookies).
 */
function bb_cookies_bouton( string $classe = '', string $libelle = 'Gérer mes cookies' ): string {
	return sprintf(
		'<button type="button" class="%s" data-bb-ouvrir-cookies>%s</button>',
		esc_attr( trim( $classe ) ),
		esc_html( $libelle )
	);
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$force = bb_cookies_forcer();
		if ( false === $force ) {
			return;
		}
		if ( true !== $force && function_exists( 'bb_est_robot' ) && bb_est_robot() ) {
			return;
		}
		bb_style( 'cookies', 'cookies.css', array( 'bb-base' ) );
		bb_module( 'cookies', 'cookies.js' );
	}
);

add_action(
	'wp_footer',
	static function () {
		$force = bb_cookies_forcer();
		if ( false === $force ) {
			return;
		}
		if ( true !== $force && function_exists( 'bb_est_robot' ) && bb_est_robot() ) {
			return;
		}
		get_template_part( 'template-parts/cookies' );
	},
	25
);
