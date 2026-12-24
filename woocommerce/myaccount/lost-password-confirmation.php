<?php
/** Confirmation de demande de réinitialisation. @version 3.9.0 */
defined( 'ABSPATH' ) || exit;
?>
<section class="bb-compte__carte bb-auth__seul">
	<h1 class="bb-compte__bandeau">E-mail envoyé</h1>
	<div class="bb-compte__corps"><p role="status">Si un compte existe avec cette adresse, vous allez recevoir un e-mail avec un lien pour réinitialiser votre mot de passe. Pensez à vérifier vos courriers indésirables.</p><a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">← Retour à la connexion</a></div>
</section>
