<?php
/**
 * Inscription aux alertes de saison (pied de page, Footer.dc.html).
 * Consentement explicite, double opt-in (e-mail de confirmation), désinscription signée : inc/formulaires/alertes.php.
 * Sans JavaScript : envoi classique vers admin-post.php, retour avec message.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_retour  = bb_formulaire_retour( 'alertes' );
$bb_message = $bb_retour ? (string) ( $bb_retour['corps']['message'] ?? '' ) : '';
$bb_ok      = $bb_retour && 200 === (int) $bb_retour['statut'];
?>
<form id="bb-alertes" class="ft-alertes fo-alertes" aria-label="Inscription aux alertes de saison" action="<?php echo esc_url( bb_formulaire_action_url( 'alertes' ) ); ?>" method="post" data-bb-formulaire="alertes">
	<?php bb_formulaire_champs_caches( 'alertes' ); ?>
	<label class="ft-alertes__champ" for="fo-alertes-email">
		<span class="bb-sr">Adresse e-mail</span>
		<input type="email" id="fo-alertes-email" name="email" autocomplete="email" maxlength="120" placeholder="Votre e-mail pour les alertes de saison" required value="<?php echo esc_attr( bb_formulaire_valeur( $bb_retour, 'email' ) ); ?>"<?php echo bb_formulaire_aria( $bb_retour, 'email', 'fo-alertes-email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	</label>
	<?php
	if ( function_exists( 'bb_turnstile_champ' ) ) {
		bb_turnstile_champ( 'alertes', array( 'appearance' => 'interaction-only', 'classe' => 'bb-turnstile--pied' ) );
	}
	?>
	<button type="submit" data-bb-envoyer><span class="fo-envoyer__texte">S'inscrire</span><span class="bb-cernes fo-envoyer__cernes" aria-hidden="true" hidden></span></button>
	<label class="fo-alertes__accord" for="fo-alertes-accord">
		<input type="checkbox" id="fo-alertes-accord" name="consentement" value="1" required<?php echo bb_formulaire_aria( $bb_retour, 'consentement', 'fo-alertes-accord' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php checked( $bb_retour && 400 === (int) $bb_retour['statut'] && ! bb_formulaire_erreur( $bb_retour, 'consentement' ) ); ?>>
		<span><?php echo esc_html( BB_ALERTES_CONSENTEMENT ); ?> <a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>">Confidentialité</a></span>
	</label>
	<span class="bb-sr" id="fo-alertes-email-err" data-bb-erreur="email"><?php echo esc_html( bb_formulaire_erreur( $bb_retour, 'email' ) ); ?></span>
	<span class="bb-sr" id="fo-alertes-accord-err" data-bb-erreur="consentement"><?php echo esc_html( bb_formulaire_erreur( $bb_retour, 'consentement' ) ); ?></span>
	<p class="fo-alertes__etat<?php echo ( $bb_retour && ! $bb_ok ) ? ' bb-givre' : ''; ?>" role="status" data-bb-etat<?php echo $bb_message ? '' : ' hidden'; ?>><?php echo esc_html( $bb_message ); ?></p>
</form>
