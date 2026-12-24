<?php
/** Nouveau mot de passe. @version 9.2.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_reset_password_form' );
?>
<section class="bb-compte__carte bb-auth__seul">
	<h1 class="bb-compte__bandeau">Nouveau mot de passe</h1>
	<form method="post" class="bb-compte__corps woocommerce-ResetPassword lost_reset_password">
		<label class="bb-compte__champ">Nouveau mot de passe<small>8 caractères minimum</small><input type="password" name="password_1" autocomplete="new-password" minlength="8" required></label>
		<label class="bb-compte__champ">Confirmer le mot de passe<input type="password" name="password_2" autocomplete="new-password" minlength="8" required></label>
		<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>">
		<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>">
		<input type="hidden" name="wc_reset_password" value="true">
		<?php do_action( 'woocommerce_resetpassword_form' ); wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
		<button class="bb-btn bb-btn--primaire" type="submit">Enregistrer</button>
	</form>
</section>
<?php do_action( 'woocommerce_after_reset_password_form' ); ?>
