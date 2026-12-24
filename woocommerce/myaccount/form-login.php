<?php
/** Connexion, inscription et lien par e-mail. @version 9.9.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_customer_login_form' );
$volet = isset( $_POST['register'] ) ? 'inscription' : sanitize_key( $_GET['acces'] ?? 'connexion' );
$inscription = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
if ( ! in_array( $volet, array( 'connexion', 'lien', 'inscription' ), true ) || ( 'inscription' === $volet && ! $inscription ) ) {
	$volet = 'connexion';
}
$titres = array( 'connexion' => 'Espace client', 'inscription' => 'Créer un compte', 'lien' => 'Lien de connexion' );
?>
<div class="bb-auth">
	<section class="bb-compte__carte bb-auth__formulaire" aria-labelledby="bb-auth-titre">
		<h2 class="bb-compte__bandeau" id="bb-auth-titre"><?php echo esc_html( $titres[ $volet ] ); ?></h2>
		<?php if ( 'connexion' === $volet ) : ?>
		<form class="bb-compte__corps woocommerce-form-login" method="post">
			<?php do_action( 'woocommerce_login_form_start' ); ?>
			<label class="bb-compte__champ">E-mail<input name="username" type="text" autocomplete="username" required value="<?php echo esc_attr( bb_compte_post( 'username' ) ); ?>"></label>
			<label class="bb-compte__champ">Mot de passe<input name="password" type="password" autocomplete="current-password" required></label>
			<?php do_action( 'woocommerce_login_form' ); wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
			<button class="bb-btn bb-btn--primaire" name="login" value="1">Se connecter</button>
			<a class="bb-compte__bouton" href="<?php echo esc_url( add_query_arg( 'acces', 'lien', bb_url( 'compte' ) ) ); ?>">Recevoir un lien de connexion par e-mail</a>
			<div class="bb-compte__actions"><a href="<?php echo esc_url( wc_lostpassword_url() ); ?>">Mot de passe oublié ?</a><?php if ( $inscription ) : ?><a href="<?php echo esc_url( add_query_arg( 'acces', 'inscription', bb_url( 'compte' ) ) ); ?>">Créer un compte</a><?php endif; ?></div>
			<?php do_action( 'woocommerce_login_form_end' ); ?>
		</form>
		<?php elseif ( 'lien' === $volet ) : ?>
		<form class="bb-compte__corps" method="post">
			<p>Recevez un lien valable 15 minutes pour accéder à votre espace client, sans mot de passe.</p>
			<label class="bb-compte__champ">E-mail<input name="bb_lien_email" type="email" autocomplete="email" required value="<?php echo esc_attr( bb_compte_post( 'bb_lien_email' ) ); ?>"></label>
			<?php do_action( 'bb_lien_connexion_form' ); wp_nonce_field( 'bb_lien_connexion', 'bb_lien_nonce' ); ?>
			<button class="bb-btn bb-btn--primaire" name="bb_lien_demande" value="1">Recevoir le lien</button>
			<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">← Retour à la connexion</a>
		</form>
		<?php else : ?>
		<form class="bb-compte__corps woocommerce-form-register" method="post" <?php do_action( 'woocommerce_register_form_tag' ); ?>>
			<?php do_action( 'woocommerce_register_form_start' ); ?>
			<div class="bb-compte__champs">
			<?php foreach ( array( 'bb_prenom' => array( 'Prénom', 'given-name' ), 'bb_nom' => array( 'Nom', 'family-name' ) ) as $cle => $champ ) : ?>
				<label class="bb-compte__champ"><?php echo esc_html( $champ[0] ); ?><input name="<?php echo esc_attr( $cle ); ?>" autocomplete="<?php echo esc_attr( $champ[1] ); ?>" required value="<?php echo esc_attr( bb_compte_post( $cle ) ); ?>"></label>
			<?php endforeach; ?>
			</div>
			<label class="bb-compte__champ">E-mail<input name="email" type="email" autocomplete="email" required value="<?php echo esc_attr( bb_compte_post( 'email' ) ); ?>"></label>
			<label class="bb-compte__champ">Téléphone<small>Pour vous appeler 48 h avant la livraison</small><input name="bb_tel" type="tel" autocomplete="tel" required value="<?php echo esc_attr( bb_compte_post( 'bb_tel' ) ); ?>"></label>
			<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
			<label class="bb-compte__champ">Mot de passe<small>8 caractères minimum</small><input name="password" type="password" autocomplete="new-password" minlength="8" required></label>
			<?php else : ?>
			<p>Un lien pour choisir votre mot de passe vous sera envoyé par e-mail.</p>
			<?php endif; ?>
			<label class="bb-compte__case"><input name="bb_cgv" type="checkbox" value="1" required <?php checked( bb_compte_post( 'bb_cgv' ), '1' ); ?>><span>J’accepte les <a href="<?php echo esc_url( bb_url( 'legal', 'cgv' ) ); ?>">conditions générales de vente</a> et la <a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>">politique de confidentialité</a>.</span></label>
			<label class="bb-compte__case"><input name="bb_offres" type="checkbox" value="1" <?php checked( bb_compte_post( 'bb_offres' ), '1' ); ?>><span>Je souhaite recevoir les offres de saison par e-mail (facultatif).</span></label>
			<?php do_action( 'woocommerce_register_form' ); wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
			<button class="bb-btn bb-btn--primaire" name="register" value="1">Créer mon compte</button>
			<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">Déjà client ? Se connecter</a>
			<?php do_action( 'woocommerce_register_form_end' ); ?>
		</form>
		<?php endif; ?>
	</section>
	<div class="bb-auth__intro"><h1>Votre commande,<br><span>en direct.</span></h1><p>Suivez chaque étape de votre livraison, retrouvez vos factures et recommandez en un clic.</p><div class="bb-auth__invite"><strong>Pas de compte ?</strong><p>Suivez une commande avec son numéro et votre e-mail.</p><a href="<?php echo esc_url( bb_url( 'aide', 'suivi' ) ); ?>">Suivi sans compte →</a></div></div>
</div>
<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
