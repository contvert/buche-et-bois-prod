<?php
/**
 * Mini-panier latéral (NavC.dc.html). Rempli par assets/js/entete.js via la Store API.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_palettes = bb_panier_palettes();
?>
<div class="nc-voile" data-bb-fermer-panier hidden></div>
<aside id="bb-panier" class="nc-drawer" role="dialog" aria-modal="true" aria-labelledby="bb-panier-titre" inert>
	<div class="nc-drawer__tete">
		<h2 id="bb-panier-titre" class="nc-drawer__titre">Votre panier (<span data-bb-compteur-texte><?php echo (int) bb_panier_articles(); ?></span>)</h2>
		<button type="button" class="nc-drawer__fermer" data-bb-fermer-panier aria-label="Fermer le panier">×</button>
	</div>
	<div class="nc-drawer__ajout" data-bb-ajout-bandeau hidden>
		<?php echo bb_icone( 'coche', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span data-bb-ajout-texte></span>
	</div>
	<div class="nc-drawer__lignes" data-bb-lignes>
		<p class="nc-drawer__vide" data-bb-vide>Votre panier est vide. <a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Voir le catalogue →</a></p>
	</div>
	<div class="nc-drawer__pied">
		<div class="nc-drawer__pal"><span data-bb-pal-msg><?php echo esc_html( $bb_palettes >= 3 ? 'Livraison offerte + allume-feux offerts' : 'Encore ' . ( 3 - $bb_palettes ) . ' palette' . ( 3 - $bb_palettes > 1 ? 's' : '' ) . ' pour la livraison offerte' ); ?></span><span class="nc-drawer__paln"><span data-bb-pal-n><?php echo (int) min( $bb_palettes, 3 ); ?></span> / 3</span></div>
		<div class="nc-drawer__jauge"><div data-bb-pal-jauge style="width: <?php echo (int) min( 100, round( $bb_palettes / 3 * 100 ) ); ?>%"></div></div>
		<div class="nc-drawer__total"><span>Sous-total TTC</span><span class="nc-drawer__montant" data-bb-total><?php echo esc_html( bb_eur( ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax() : 0 ) ); ?></span></div>
		<span class="nc-drawer__note">Livraison calculée à l'étape suivante selon votre code postal (jamais plus de 35 €).</span>
		<a class="nc-drawer__commander bb-btn--primaire" href="<?php echo esc_url( bb_url( 'panier' ) ); ?>">Commander →</a>
		<button type="button" class="nc-drawer__continuer" data-bb-fermer-panier>Continuer mes achats</button>
	</div>
</aside>
