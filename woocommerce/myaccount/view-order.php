<?php
/** Détail d’une commande, après contrôle des droits par WooCommerce. @version 3.0.0 */
defined( 'ABSPATH' ) || exit;
?>
<h2>Commande n° <?php echo esc_html( $order->get_order_number() ); ?></h2>
<article class="bb-compte__carte"><?php get_template_part( 'template-parts/compte/commande', null, array( 'commande' => $order ) ); ?></article>
<?php
if ( function_exists( 'bb_virement_est_eligible' ) && bb_virement_est_eligible( $order ) && ! $order->is_paid() ) {
	get_template_part( 'template-parts/tunnel/popup-virement', null, array( 'commande' => $order, 'auto_open' => false ) );
}
?>
<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">← Mes commandes</a>
