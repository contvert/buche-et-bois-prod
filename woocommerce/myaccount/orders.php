<?php
/** Historique paginé en accordéons natifs. @version 9.5.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<h2>Mes commandes</h2>
<?php if ( $has_orders ) : ?>
	<div class="bb-compte__commandes">
	<?php foreach ( $customer_orders->orders as $customer_order ) : $commande = wc_get_order( $customer_order ); $vue = bb_commande_vue( $commande ); ?>
		<details class="bb-compte__commande"><summary><span><strong>N° <?php echo esc_html( $vue['num'] ); ?></strong><small><?php echo esc_html( $vue['date'] ); ?></small><span><?php echo esc_html( $vue['resume'] ); ?></span></span><span class="bb-compte__badge <?php echo $vue['attente'] ? 'est-froid' : ''; ?>"><?php echo esc_html( $vue['statut'] ); ?></span><strong><?php echo esc_html( $vue['total'] ); ?></strong></summary>
			<?php get_template_part( 'template-parts/compte/commande', null, array( 'commande' => $commande ) ); ?>
		</details>
	<?php endforeach; ?>
	</div>
	<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>
	<nav class="bb-compte__actions" aria-label="Pagination des commandes">
		<?php if ( 1 < $current_page ) : ?><a class="bb-compte__bouton" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">Précédentes</a><?php endif; ?>
		<?php if ( $current_page < $customer_orders->max_num_pages ) : ?><a class="bb-compte__bouton" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>">Suivantes</a><?php endif; ?>
	</nav>
<?php else : ?>
	<div class="bb-compte__vide"><p>Vous n’avez pas encore passé de commande.</p><a class="bb-btn bb-btn--primaire" href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Découvrir le catalogue</a></div>
<?php endif; ?>
<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
