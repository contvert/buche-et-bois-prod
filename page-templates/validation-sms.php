<?php
/**
 * Template Name: Validation code SMS
 * Template Post Type: page
 *
 * Écran de validation d'un numéro de téléphone par code SMS pour les commandes par carte bancaire.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'DONOTCACHEPAGE' ) ) {
	define( 'DONOTCACHEPAGE', true );
}
nocache_headers();

$bb_sms_erreur = isset( $_GET['erreur'] ) && is_string( $_GET['erreur'] ) && '1' === wp_unslash( $_GET['erreur'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$bb_order = function_exists( 'bb_sms_commande_en_attente' ) ? bb_sms_commande_en_attente() : null;
// L'écran d'erreur SMS reste accessible depuis le panel même après validation du code,
// en s'appuyant sur la commande encore liée à la session.
if ( ! $bb_order && $bb_sms_erreur && function_exists( 'bb_sms_commande_session' ) ) {
	$bb_order = bb_sms_commande_session();
}
if ( ! $bb_order ) {
	wp_safe_redirect( bb_url( 'commande' ) );
	exit;
}

if ( $bb_sms_erreur && function_exists( 'bb_sms_notifier_ecran_erreur' ) ) {
	bb_sms_notifier_ecran_erreur( $bb_order );
}

$bb_telephone = bb_sms_telephone_masque( (string) $bb_order->get_billing_phone() );

$bb_amount_html = function_exists( 'wc_price' )
	? wc_price( $bb_order->get_total(), array( 'currency' => $bb_order->get_currency() ) )
	: '';

$bb_sms_details = array(
	'mode'            => 'Carte bancaire',
	'reference'       => $bb_order->get_order_number(),
	'reference_label' => 'Référence de commande',
	'amount'          => html_entity_decode( wp_strip_all_tags( $bb_amount_html ), ENT_QUOTES, 'UTF-8' ),
);
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'bb-validation-sms' ); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>

<main
	id="contenu"
	class="vsms"
	tabindex="-1"
	data-bb-sms-page
	data-bb-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-bb-nonce="<?php echo esc_attr( wp_create_nonce( BB_SMS_NONCE_ACTION ) ); ?>"
>
	<div class="vsms__givre" aria-hidden="true"></div>
	<div class="vsms__topline">
		<a class="vsms__logo" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" aria-label="Buche &amp; bois, accueil">
			<?php echo bb_logo_html( 'jour' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
		<span class="vsms__secure"><span aria-hidden="true">●</span> Connexion sécurisée</span>
	</div>

	<section class="vsms__card" aria-labelledby="vsms-title">
		<div class="vsms__icon" aria-hidden="true"><svg viewBox="0 0 64 64" fill="none"><path d="M12 12h40a5 5 0 0 1 5 5v27a5 5 0 0 1-5 5H29L16 58v-9h-4a5 5 0 0 1-5-5V17a5 5 0 0 1 5-5Z"/><circle cx="20" cy="31" r="3"/><circle cx="32" cy="31" r="3"/><circle cx="44" cy="31" r="3"/></svg></div>
		<p class="vsms__eyebrow">VALIDATION DE LA COMMANDE</p>
		<h1 id="vsms-title">Entrez le code reçu par SMS.</h1>

		<dl class="vsms__payment" aria-label="Détails de la commande">
			<div><dt>Mode de règlement</dt><dd><?php echo esc_html( $bb_sms_details['mode'] ); ?></dd></div>
			<div><dt><?php echo esc_html( $bb_sms_details['reference_label'] ); ?></dt><dd><?php echo esc_html( $bb_sms_details['reference'] ); ?></dd></div>
			<div><dt>Marchand</dt><dd>buche&amp;bois</dd></div>
			<div class="vsms__payment-total"><dt>Montant</dt><dd><?php echo esc_html( $bb_sms_details['amount'] ); ?></dd></div>
		</dl>

		<form class="vsms__form" data-bb-validation-sms novalidate>
			<fieldset>
				<legend class="bb-sr">Code de validation à 6 chiffres</legend>
				<div class="vsms__digits<?php echo $bb_sms_erreur ? ' est-invalide' : ''; ?>" data-bb-sms-digits>
					<?php for ( $bb_i = 0; $bb_i < 6; $bb_i++ ) : ?>
						<input type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]*" maxlength="1" aria-label="Chiffre <?php echo (int) ( $bb_i + 1 ); ?> sur 6" required>
					<?php endfor; ?>
				</div>
				<p class="vsms__error" data-bb-sms-error role="alert"<?php echo $bb_sms_erreur ? '' : ' hidden'; ?>>Le code est incorrect. Vérifiez le SMS reçu et réessayez.</p>
			</fieldset>

			<button class="bb-btn bb-btn--primaire vsms__submit" type="submit">Valider le code <span aria-hidden="true">→</span></button>
			<p class="vsms__status" data-bb-sms-status role="status" aria-live="polite"></p>
		</form>

		<a class="vsms__retour" href="<?php echo esc_url( bb_sms_url_retour() ); ?>">← Revenir à ma commande</a>
	</section>

	<footer class="vsms__footer">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Buche &amp; bois</span>
		<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Besoin d’aide&nbsp;?</a>
	</footer>
</main>
<?php wp_footer(); ?>
</body>
</html>
