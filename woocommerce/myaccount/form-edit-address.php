<?php
/** Adresse : champs et validation WooCommerce conservés. @version 9.3.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_edit_account_address_form' );
if ( ! $load_address ) {
	wc_get_template( 'myaccount/my-address.php' );
} else {
	?>
	<h2><?php echo 'nouvelle' === bb_adresse_edition() ? 'Nouvelle adresse' : 'Modifier l’adresse'; ?></h2>
	<p>L’adresse enregistrée sera proposée par défaut à la commande.</p>
	<form method="post" class="bb-compte__panneau">
		<?php do_action( "woocommerce_before_edit_address_form_{$load_address}" ); ?>
		<div class="bb-compte__champs woocommerce-address-fields__field-wrapper">
			<?php foreach ( $address as $key => $field ) { woocommerce_form_field( $key, $field, wc_get_post_data_by_key( $key, $field['value'] ) ); } ?>
		</div>
		<?php do_action( "woocommerce_after_edit_address_form_{$load_address}" ); wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
		<input type="hidden" name="action" value="edit_address">
		<div class="bb-compte__actions"><button class="bb-btn bb-btn--primaire" name="save_address" value="1">Enregistrer l’adresse</button><a class="bb-compte__bouton" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>">Annuler</a></div>
	</form>
	<?php
}
do_action( 'woocommerce_after_edit_account_address_form' );
