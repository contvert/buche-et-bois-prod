<?php
/** Informations et préférences du client. @version 11.0.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_edit_account_form' );
?>
<h2>Mes informations</h2>
<form class="bb-compte__contenu woocommerce-EditAccountForm edit-account" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>
	<div class="bb-compte__panneau bb-compte__champs">
		<label class="bb-compte__champ">Prénom<input name="account_first_name" autocomplete="given-name" required value="<?php echo esc_attr( bb_compte_post( 'account_first_name', $user->first_name ) ); ?>"></label>
		<label class="bb-compte__champ">Nom<input name="account_last_name" autocomplete="family-name" required value="<?php echo esc_attr( bb_compte_post( 'account_last_name', $user->last_name ) ); ?>"></label>
		<label class="bb-compte__champ">E-mail<input type="email" name="account_email" autocomplete="email" required value="<?php echo esc_attr( bb_compte_post( 'account_email', $user->user_email ) ); ?>"></label>
		<label class="bb-compte__champ">Téléphone (créneaux de livraison)<input type="tel" name="billing_phone" autocomplete="tel" value="<?php echo esc_attr( bb_compte_post( 'billing_phone', get_user_meta( $user->ID, 'billing_phone', true ) ) ); ?>"></label>
		<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>
	</div>
	<fieldset class="bb-compte__panneau"><legend>Être prévenu</legend>
		<?php foreach ( BB_NOTIFICATIONS as $cle => $label ) :
			$valeur = get_user_meta( $user->ID, $cle, true );
			$coche = isset( $_POST['save_account_details'] ) ? '1' === bb_compte_post( $cle ) : ( '1' === (string) $valeur || ( 'bb_notif_email' === $cle && '' === $valeur ) );
			?>
			<label class="bb-compte__case"><input type="checkbox" name="<?php echo esc_attr( $cle ); ?>" value="1" <?php checked( $coche ); ?> <?php disabled( 'bb_notif_sms' === $cle ); ?>><span><?php echo esc_html( $label ); ?><?php if ( 'bb_notif_sms' === $cle ) : ?><small>Ce service n’est pas encore disponible.</small><?php endif; ?></span></label>
		<?php endforeach; ?>
	</fieldset>
	<details class="bb-compte__panneau"><summary>Changer mon mot de passe</summary><div class="bb-compte__corps">
		<label class="bb-compte__champ">Mot de passe actuel<input type="password" name="password_current" autocomplete="current-password"></label>
		<label class="bb-compte__champ">Nouveau mot de passe (8 caractères minimum)<input type="password" name="password_1" autocomplete="new-password" minlength="8"></label>
		<label class="bb-compte__champ">Confirmer le nouveau mot de passe<input type="password" name="password_2" autocomplete="new-password" minlength="8"></label>
	</div></details>
	<?php do_action( 'woocommerce_edit_account_form' ); wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
	<input type="hidden" name="action" value="save_account_details">
	<button class="bb-btn bb-btn--primaire" name="save_account_details" value="1">Enregistrer</button>
	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>
<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
