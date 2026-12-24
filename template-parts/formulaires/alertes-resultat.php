<?php
/**
 * Alertes de saison : page d'arrivée des liens reçus par e-mail (confirmation, désinscription).
 * Affichée à la place du contenu de la page Contact quand l'URL porte ?alertes=…
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_d     = bb_alertes_demande();
$bb_etat  = $bb_d['etat'] ?? 'invalide';
$bb_textes = array(
	'confirmer'   => array( 'Confirmez votre inscription', 'Un clic, et vous recevrez nos alertes de saison par e-mail.', 'Confirmer mon inscription' ),
	'desinscrire' => array( 'Ne plus recevoir les alertes ?', 'Votre adresse sera supprimée de la liste des alertes de saison.', 'Me désinscrire' ),
);
$bb_t = $bb_textes[ $bb_d['action'] ?? 'confirmer' ];
?>
<section class="fo-alertes-page">
	<div class="fo-alertes-page__in">
		<span class="bb-label">Alertes de saison</span>
		<?php if ( 'question' === $bb_etat ) : ?>
			<h1 class="fo-alertes-page__titre"><?php echo esc_html( $bb_t[0] ); ?></h1>
			<p><?php echo esc_html( $bb_t[1] ); ?></p>
			<form method="post" action="<?php echo esc_url( add_query_arg( array( 'alertes' => $bb_d['action'], 'a' => $bb_d['id'], 'j' => $bb_d['jeton'] ), bb_url( 'contact' ) ) ); ?>">
				<button type="submit" class="bb-gros-btn bb-gros-btn--rouge bb-hb"><?php echo esc_html( $bb_t[2] ); ?></button>
			</form>
		<?php elseif ( 'confirme' === $bb_etat ) : ?>
			<div class="fo-succes" role="status">
				<h1 class="fo-succes__titre">Inscription confirmée</h1>
				<p>Vous recevrez nos alertes de saison. Chaque e-mail contient un lien de désinscription.</p>
			</div>
		<?php elseif ( 'desinscrit' === $bb_etat ) : ?>
			<div class="fo-succes" role="status">
				<h1 class="fo-succes__titre">C'est fait</h1>
				<p>Votre adresse a été supprimée de la liste des alertes de saison.</p>
			</div>
		<?php else : ?>
			<div class="fo-resume bb-givre fo-alertes-page__givre" role="alert">
				<h1 class="fo-alertes-page__titre">Ce lien n'est plus valable</h1>
				<p>Il a expiré ou a déjà servi. Vous pouvez vous inscrire de nouveau depuis le bas de chaque page.</p>
			</div>
		<?php endif; ?>
		<a class="bb-lien-fort" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Retour à l'accueil →</a>
	</div>
</section>
