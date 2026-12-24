<?php
/**
 * Ligne du panier (étape 1). Sert aussi de modèle <template> pour panier.js.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_l = $args['ligne'];
?>
<div class="tu-ligne" data-bb-ligne="<?php echo esc_attr( $bb_l['cle'] ); ?>">
	<span aria-hidden="true" class="tu-ligne__img <?php echo esc_attr( $bb_l['tx'] ); ?>" data-bb-l-tx><img class="bb-photo" alt="" loading="lazy" decoding="async" data-bb-l-img<?php echo empty( $bb_l['image'] ) ? ' hidden' : ' src="' . esc_url( $bb_l['image'] ) . '"'; ?>></span>
	<div class="tu-ligne__txt">
		<strong data-bb-l-nom><?php echo esc_html( $bb_l['name'] ); ?></strong>
		<span data-bb-l-fmt><?php echo esc_html( trim( $bb_l['fmt'] . ' · ' . $bb_l['unit_l'] . ' l\'unité', ' ·' ) ); ?></span><span class="tu-ligne__pal" data-bb-l-pal<?php echo $bb_l['pal'] ? '' : ' hidden'; ?>>PALETTE</span>
	</div>
	<div class="tu-ligne__qte">
		<button type="button" data-bb-l-moins aria-label="<?php echo esc_attr( 'Retirer une unité de ' . $bb_l['name'] ); ?>">−</button>
		<span data-bb-l-q><?php echo (int) $bb_l['q']; ?></span>
		<button type="button" data-bb-l-plus aria-label="<?php echo esc_attr( 'Ajouter une unité de ' . $bb_l['name'] ); ?>">+</button>
	</div>
	<strong class="tu-ligne__total" data-bb-l-total><?php echo esc_html( $bb_l['total_l'] ); ?></strong>
	<button type="button" class="tu-ligne__suppr" data-bb-l-suppr aria-label="<?php echo esc_attr( 'Supprimer ' . $bb_l['name'] ); ?>"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"></path></svg></button>
</div>
