<?php
/**
 * Acceptation des CGV et de la politique de confidentialité (maquette ChantierCCommande, étape Paiement).
 * Le champ « terms » est vérifié par WooCommerce côté serveur.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

if ( ! apply_filters( 'woocommerce_checkout_show_terms', true ) || ! function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) ) {
	return;
}
?>
<div class="woocommerce-terms-and-conditions-wrapper tu-cgv">
	<label class="tu-case tu-case--cgv">
		<input type="checkbox" name="terms" id="terms" value="1" required <?php checked( apply_filters( 'woocommerce_terms_is_checked_default', isset( $_POST['terms'] ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>>
		<span>J'accepte les <a href="<?php echo esc_url( bb_url( 'legal', 'cgv' ) ); ?>" target="_blank" rel="noopener">conditions générales de vente</a> et la <a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>" target="_blank" rel="noopener">politique de confidentialité</a>.</span>
	</label>
	<input type="hidden" name="terms-field" value="1">
</div>
