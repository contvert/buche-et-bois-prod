<?php
/**
 * Page d'entrée « vitre givrée » (EntreeGivre.dc.html) en calque au-dessus de l'accueil.
 * Exclue pour les robots et sans blocage du rendu, du référencement ni du LCP.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Détecte un robot d'indexation, un aperçu de lien ou un outil d'audit côté serveur.
 */
function bb_est_robot(): bool {
	$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
	if ( '' === $ua ) {
		return true;
	}
	return (bool) preg_match(
		'/bot|crawl|spider|slurp|mediapartners|bingpreview|facebookexternalhit|twitterbot|linkedinbot|whatsapp|telegrambot|applebot|duckduckbot|yandex|baiduspider|semrush|ahrefs|mj12bot|dotbot|petalbot|lighthouse|pagespeed|chrome-lighthouse|gtmetrix|pingdom|ptst|headlesschrome/i',
		$ua
	);
}

/**
 * Paramètre de prévisualisation `?intro=1` ou `?intro=0`.
 */
function bb_entree_forcer(): ?bool {
	if ( ! isset( $_GET['intro'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}
	$val = sanitize_text_field( wp_unslash( $_GET['intro'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '1' === $val ) {
		return true;
	}
	if ( '0' === $val ) {
		return false;
	}
	return null;
}

/**
 * Détecte un paramètre de campagne publicitaire (Google Ads, Meta, UTM…) : on évite de freiner ces visites.
 */
function bb_entree_est_campagne(): bool {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid', 'ttclid' ) as $param ) {
		if ( ! empty( $_GET[ $param ] ) ) {
			return true;
		}
	}
	// phpcs:enable
	return false;
}

/**
 * Faut-il préparer le calque d'entrée sur cette requête ?
 */
function bb_entree_active(): bool {
	if ( ! is_front_page() ) {
		return false;
	}
	$force = bb_entree_forcer();
	if ( null !== $force ) {
		return $force;
	}
	if ( bb_entree_est_campagne() ) {
		return false;
	}
	return (bool) bb_reglage( 'entree_active' ) && ! bb_est_robot();
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! bb_entree_active() ) {
			return;
		}
		bb_style( 'entree-givre', 'entree-givre.css', array( 'bb-base' ) );
		wp_enqueue_style(
			'bb-campfire',
			bb_asset( 'vendor/campfire/src/styles.css' ),
			array( 'bb-entree-givre' ),
			bb_version_fichier( 'vendor/campfire/src/styles.css' )
		);
		bb_module( 'entree-givre', 'entree-givre.js' );
	}
);

add_action(
	'wp_footer',
	static function () {
		if ( ! bb_entree_active() ) {
			return;
		}
		get_template_part( 'template-parts/accueil/entree-givre' );
	},
	20
);
