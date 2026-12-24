<?php
/**
 * Aide : résultat du suivi (rendu serveur du repli sans JavaScript ; aide.js produit le même balisage).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r = $args['res'] ?? array();
if ( empty( $bb_r['trouve'] ) ) : ?>
	<p class="bb-givre ai-suivi__neutre"><?php echo esc_html( (string) ( $bb_r['message'] ?? BB_AIDE_SUIVI_INCONNU ) ); ?></p>
	<?php
	return;
endif;
$bb_marques = array( 'faite' => '✓', 'actuelle' => '•', 'a-venir' => '' );
$bb_etats   = array( 'faite' => 'étape terminée', 'actuelle' => 'étape en cours', 'a-venir' => 'à venir' );
?>
<div class="ai-suivi__res ai-mo">
	<span class="ai-suivi__k">COMMANDE <?php echo esc_html( $bb_r['numero'] ); ?></span>
	<p class="ai-suivi__statut<?php echo ! empty( $bb_r['attente'] ) ? ' bb-givre' : ''; ?>"><strong><?php echo esc_html( $bb_r['statut'] ); ?></strong> <?php echo esc_html( $bb_r['texte'] ); ?></p>
	<ol class="ai-etapes" aria-label="Étapes du suivi">
		<?php foreach ( $bb_r['etapes'] as $bb_i => $bb_e ) : ?>
			<li class="ai-etape ai-etape--<?php echo esc_attr( $bb_e['etat'] ); ?>"<?php echo 'actuelle' === $bb_e['etat'] ? ' aria-current="step"' : ''; ?> style="--ai-dl: <?php echo esc_attr( number_format( $bb_i * 0.15, 2, '.', '' ) ); ?>s">
				<span class="ai-etape__rail" aria-hidden="true"><span class="ai-etape__m"><?php echo esc_html( $bb_marques[ $bb_e['etat'] ] ?? '' ); ?></span><span class="ai-etape__l"></span></span>
				<span class="ai-etape__txt"><strong><?php echo esc_html( $bb_e['t'] ); ?></strong><span><?php echo esc_html( $bb_e['d'] . ( '—' !== $bb_e['date'] ? ' · ' . $bb_e['date'] : '' ) ); ?></span><span class="bb-sr"> (<?php echo esc_html( $bb_etats[ $bb_e['etat'] ] ?? '' ); ?>)</span></span>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php if ( ! empty( $bb_r['creneau'] ) ) : ?>
		<p class="ai-suivi__creneau"><span class="ai-suivi__k">CRÉNEAU</span><strong><?php echo esc_html( $bb_r['creneau'] ); ?></strong></p>
	<?php endif; ?>
</div>
