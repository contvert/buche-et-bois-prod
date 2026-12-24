<?php
/** Demande de réinitialisation. @version 9.2.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_lost_password_form' );
?>
<section class="bb-compte__carte bb-auth__seul">
	<h1 class="bb-compte__bandeau">Mot de passe oublié</h1>
	<form method="post" class="bb-compte__corps woocommerce-ResetPassword lost_reset_password">
		<p>Saisissez l’e-mail de votre compte : nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>
		<label class="bb-compte__champ">E-mail<input type="email" name="user_login" autocomplete="email" required></label>
		<?php do_action( 'woocommerce_lostpassword_form' ); wp_nonce_field( 'bb_demande_mdp', 'bb_mdp_nonce' ); ?>
		<input type="hidden" name="bb_demande_mdp" value="1">
		<button class="bb-btn bb-btn--primaire" type="submit">Recevoir le lien</button>
		<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">← Retour à la connexion</a>
	</form>
</section>
<?php do_action( 'woocommerce_after_lost_password_form' ); ?>
