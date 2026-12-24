<?php
/**
 * Page intermédiaire de confirmation d'un lien de connexion par e-mail (GET aperçu -> POST connexion).
 * Évite la consommation par les scanners de liens et bloque toute connexion forcée (Login CSRF).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_uid   = (int) ( $args['uid'] ?? 0 );
$bb_jeton = (string) ( $args['jeton'] ?? '' );
$bb_courant = is_user_logged_in() ? wp_get_current_user() : null;
$bb_action = wc_get_page_permalink( 'myaccount' );
?>
<main id="contenu" class="bb-sec bb-compte">
	<div class="bb-sec__in bb-compte__page">
		<section class="bb-compte__carte bb-auth__seul" aria-labelledby="bb-confirmer-lien-titre">
			<h1 class="bb-compte__bandeau" id="bb-confirmer-lien-titre">Confirmer la connexion</h1>
			<form method="post" action="<?php echo esc_url( $bb_action ); ?>" class="bb-compte__corps">
				<?php if ( $bb_courant instanceof WP_User && $bb_courant->exists() ) : ?>
					<div class="bb-compte__encadre" role="alert">
						<strong>Attention : une session est déjà ouverte</strong>
						<p>Vous êtes actuellement connecté en tant que <strong><?php echo esc_html( $bb_courant->display_name ? $bb_courant->display_name : $bb_courant->user_login ); ?></strong>. Confirmer ce lien fermera cette session et ouvrira celle associée au lien reçu par e-mail.</p>
						<p><a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">Annuler et rester connecté</a></p>
					</div>
				<?php else : ?>
					<p>Cliquez sur le bouton ci-dessous pour ouvrir votre espace client avec ce lien à usage unique.</p>
				<?php endif; ?>

				<input type="hidden" name="bb_lien_confirmer" value="1">
				<input type="hidden" name="bb_u" value="<?php echo (int) $bb_uid; ?>">
				<input type="hidden" name="bb_lien" value="<?php echo esc_attr( $bb_jeton ); ?>">
				<?php wp_nonce_field( 'bb_lien_confirmer', 'bb_lien_confirm_nonce' ); ?>

				<button class="bb-btn bb-btn--primaire" type="submit">Confirmer ma connexion</button>
				<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">← Annuler et revenir à la connexion</a>
			</form>
		</section>
	</div>
</main>
