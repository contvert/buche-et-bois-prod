<?php
/**
 * Récapitulatif de commande (colonne de droite du tunnel), toujours visible.
 * Argument : 'recap' (bb_tunnel_recap() ou bb_recap_commande()), 'classe' (facultatif).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r = $args['recap'];
?>
<div class="tu-recap <?php echo esc_attr( $args['classe'] ?? '' ); ?>" data-bb-recap>
	<h2 class="tu-recap__titre">Récapitulatif</h2>
	<div class="tu-recap__lignes" data-bb-recap-lignes>
		<?php foreach ( $bb_r['lignes'] as $bb_l ) : ?>
			<div class="tu-recap__ligne"><span><?php echo esc_html( $bb_l['q'] . ' × ' . $bb_l['name'] ); ?><span class="tu-recap__fmt"><?php echo esc_html( $bb_l['fmt'] ); ?></span></span><strong><?php echo esc_html( $bb_l['total_l'] ); ?></strong></div>
		<?php endforeach; ?>
	</div>
	<div class="tu-recap__rows" data-bb-recap-rows>
		<?php foreach ( $bb_r['rows'] as $bb_row ) : ?>
			<div class="tu-recap__row"><span><?php echo esc_html( $bb_row['a'] ); ?></span><span class="<?php echo esc_attr( $bb_row['st'] ? 'est-' . $bb_row['st'] : '' ); ?>"><?php echo esc_html( $bb_row['b'] ); ?></span></div>
		<?php endforeach; ?>
	</div>
	<div class="tu-recap__total"><span>Total TTC</span><span class="tu-recap__montant" data-bb-recap-total><?php echo esc_html( $bb_r['total_l'] ); ?></span></div>
	<ul class="tu-recap__garanties">
		<li><strong>✓ Garantie Satisfait ou remboursé</strong></li>
		<li>✓ Livraison unique 20 € · 3 à 5 jours max</li>
		<li>✓ Prise de RDV téléphonique avant livraison</li>
		<li>✓ Paiement 3D Secure · <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a></li>
	</ul>
</div>
