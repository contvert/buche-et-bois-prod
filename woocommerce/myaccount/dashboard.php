<?php
/** Tableau de bord. @version 4.4.0 */
defined( 'ABSPATH' ) || exit;
$commande = bb_commande_en_cours( get_current_user_id() );
$derniere = bb_derniere_livree( get_current_user_id() );
?>
<?php if ( $commande ) : ?>
<article class="bb-compte__carte" aria-label="Commande en cours">
	<h2 class="bb-compte__bandeau">Commande en cours <small>N° <?php echo esc_html( $commande->get_order_number() ); ?></small></h2>
	<?php get_template_part( 'template-parts/compte/commande', null, array( 'commande' => $commande ) ); ?>
</article>
<?php else : ?>
<div class="bb-compte__vide"><h2>Aucune commande en cours</h2><p>Votre prochaine flambée commence ici.</p><a class="bb-btn bb-btn--primaire" href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Découvrir le catalogue</a></div>
<?php endif; ?>
<?php if ( $derniere ) : $vue = bb_commande_vue( $derniere ); ?>
<section class="bb-compte__rappel"><div><h2>On remet ça ?</h2><p>Votre dernière commande : <?php echo esc_html( $vue['resume'] ); ?></p></div><a class="bb-btn bb-btn--primaire" href="<?php echo esc_url( $vue['recommander'] ); ?>">Recommander</a></section>
<?php endif; ?>
<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">Voir toutes mes commandes →</a>
<?php do_action( 'woocommerce_account_dashboard' ); ?>
