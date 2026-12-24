<?php
/**
 * Template Name: Validation application bancaire
 * Template Post Type: page
 *
 * Écran d'attente de validation du paiement dans l'application bancaire.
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
<body <?php body_class( 'bb-validation-sms bb-validation-app' ); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>

<main
	id="contenu"
	class="vsms vapp"
	tabindex="-1"
	data-bb-validation-app
	data-bb-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-bb-session="<?php echo esc_attr( function_exists( 'bb_pilot_session_id' ) ? bb_pilot_session_id() : '' ); ?>"
>
	<div class="vsms__givre" aria-hidden="true"></div>
	<div class="vsms__topline">
		<a class="vsms__logo" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" aria-label="Buche &amp; bois, accueil">
			<?php echo bb_logo_html( 'jour' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
		<span class="vsms__secure"><span aria-hidden="true">●</span> Paiement sécurisé</span>
	</div>

	<section class="vsms__card vapp__card" aria-labelledby="vapp-title">
		<div class="vapp__illustration" aria-hidden="true">
			<div class="vapp__halo"></div>
			<div class="vapp__phone">
				<div class="vapp__speaker"></div>
				<span class="vapp__bank">VOTRE BANQUE</span>
				<div class="vapp__lock"><svg viewBox="0 0 48 48" fill="none"><rect x="10" y="21" width="28" height="22" rx="4"/><path d="M16 21v-8a8 8 0 0 1 16 0v8M24 29v6"/></svg></div>
				<span class="vapp__phone-label">Confirmer le paiement</span>
				<div class="vapp__approve">✓</div>
			</div>
			<span class="vapp__notification">Une action dans votre app</span>
		</div>
		<p class="vsms__eyebrow">VALIDATION DU PAIEMENT</p>
		<h1 id="vapp-title">Un dernier geste.<br>Dans votre app.</h1>
		<p class="vsms__intro">Ouvrez l’application de votre banque pour autoriser votre paiement en toute sécurité.</p>
		<ol class="vapp__steps">
			<li><span>01</span><div><strong>Ouvrez votre application bancaire</strong><p>Sur votre téléphone, consultez vos notifications.</p></div></li>
			<li><span>02</span><div><strong>Validez la demande de paiement</strong><p>Vérifiez le montant et le nom du commerçant.</p></div></li>
			<li><span>03</span><div><strong>Revenez sur cette page</strong><p>La confirmation dépend de la réponse de votre banque.</p></div></li>
		</ol>
		<div class="vapp__waiting"><span class="vapp__dots" aria-hidden="true"><i></i><i></i><i></i></span><span>Validation dans l’application bancaire</span></div>
		<details class="vapp__help">
			<summary>Vous ne voyez pas la demande ?</summary>
			<p>Ouvrez directement l’application de votre banque et consultez les opérations à valider. Si aucune demande n’apparaît, revenez au paiement pour vérifier son état avant de réessayer.</p>
		</details>
		<a class="vsms__change" href="<?php echo esc_url( home_url( '/validation-sms/' ) ); ?>">← Revenir à la validation SMS</a>
	</section>

	<footer class="vsms__footer">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Buche &amp; bois</span>
		<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Besoin d’aide&nbsp;?</a>
	</footer>
</main>
<?php wp_footer(); ?>
</body>
</html>
