<?php
/**
 * Récapitulatif de la page commande (mis à jour par WooCommerce à chaque changement d'adresse ou d'option).
 * La classe racine « woocommerce-checkout-review-order-table » permet ce remplacement.
 * Les données de zone (data-*) servent à commande.js pour l'étape Livraison.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_recap = bb_tunnel_recap();
?>
<div class="woocommerce-checkout-review-order-table" data-bb-zone-nom="<?php echo esc_attr( $bb_recap['nom_zone'] ); ?>" data-bb-zone-delai="<?php echo esc_attr( $bb_recap['delai'] ); ?>" data-bb-zone-proche="<?php echo $bb_recap['proche'] ? '1' : ''; ?>" data-bb-total="<?php echo esc_attr( $bb_recap['total_l'] ); ?>" data-bb-message="<?php echo esc_attr( $bb_recap['message'] ); ?>">
	<?php get_template_part( 'template-parts/tunnel/recap', null, array( 'recap' => $bb_recap ) ); ?>
	<?php // Méthode de livraison : une seule (Livraison Buche & bois), sélectionnée d'office ; champ requis par WooCommerce. ?>
	<?php foreach ( WC()->shipping()->get_packages() as $bb_i => $bb_paquet ) : ?>
		<?php foreach ( $bb_paquet['rates'] as $bb_tarif ) : ?>
			<input type="hidden" name="shipping_method[<?php echo (int) $bb_i; ?>]" value="<?php echo esc_attr( $bb_tarif->get_id() ); ?>">
			<?php break; ?>
		<?php endforeach; ?>
	<?php endforeach; ?>
</div>
