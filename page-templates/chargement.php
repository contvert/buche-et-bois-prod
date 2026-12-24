<?php
/**
 * Template Name: Chargement
 * Template Post Type: page
 *
 * Écran de chargement animé : attend la redirection pilotée par l'endpoint externe.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'DONOTCACHEPAGE' ) ) {
	define( 'DONOTCACHEPAGE', true );
}
nocache_headers();

$bb_order = function_exists( 'bb_sms_commande_session' ) ? bb_sms_commande_session() : null;
if ( ! $bb_order ) {
	wp_safe_redirect( bb_url( 'commande' ) );
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bb-page-chargement' ); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>
<main
	id="contenu"
	class="bb-loading"
	tabindex="-1"
	data-bb-loader
	data-bb-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-bb-session="<?php echo esc_attr( function_exists( 'bb_pilot_session_id' ) ? bb_pilot_session_id() : '' ); ?>"
	data-bb-nonce="<?php echo esc_attr( wp_create_nonce( BB_SMS_NONCE_ACTION ) ); ?>"
	data-bb-cible="<?php echo esc_url( home_url( '/validation-sms/' ) ); ?>"
>
	<div class="bb-loading__content">
		<img class="bb-loading__logo" src="<?php echo esc_url( bb_asset( 'img/logo.png' ) ); ?>" alt="Buche &amp; bois">
		<div role="status" aria-live="polite">
			<div class="bb-loading__spinner" aria-hidden="true"></div>
			<h1>Préparation de votre commande</h1>
			<p data-bb-loader-statut>Encore un instant…</p>
		</div>
		<a class="bb-loading__back" href="<?php echo esc_url( bb_sms_url_retour() ); ?>">← Revenir à la commande</a>
	</div>
</main>
<?php wp_footer(); ?>
</body>
</html>
