<?php
/** Liste des factures appartenant au client connecté. */
defined( 'ABSPATH' ) || exit;
$factures = bb_factures_client( get_current_user_id() );
?>
<h2>Mes factures</h2>
<?php if ( $factures ) : ?>
<div class="bb-compte__liste">
	<?php foreach ( $factures as $commande ) : ?>
	<div class="bb-compte__facture"><div><strong><?php echo esc_html( $commande->get_meta( '_bb_facture_num' ) ); ?></strong><small><?php echo esc_html( wp_date( 'j F Y', (int) $commande->get_meta( '_bb_facture_date' ) ) ); ?></small></div><strong><?php echo esc_html( bb_eur( (float) $commande->get_total() ) ); ?></strong><a class="bb-compte__bouton" href="<?php echo esc_url( bb_facture_url( $commande ) ); ?>">Voir et télécharger<span class="screen-reader-text"> <?php echo esc_html( $commande->get_meta( '_bb_facture_num' ) ); ?></span></a></div>
	<?php endforeach; ?>
</div>
<?php else : ?><p class="bb-compte__vide">Vos factures apparaîtront ici après validation du paiement.</p><?php endif; ?>
<p>Besoin d’une facture professionnelle (SIRET, TVA) ? <a href="<?php echo esc_url( bb_url( 'contact' ) ); ?>">Demandez-la ici</a>.</p>
