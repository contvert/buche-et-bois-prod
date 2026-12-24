<?php
/**
 * Contact : bloc « Professionnels · collectivités · revendeurs ».
 * « Demander un devis » choisit le sujet « Devis professionnel » (avec JS sans recharger ; sans JS par ?sujet=).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ct-pros">
	<div class="ct-pros__in">
		<div class="ct-pros__texte bb-rv">
			<span class="ct-pros__kicker">PROFESSIONNELS · COLLECTIVITÉS · REVENDEURS</span>
			<h2 class="ct-h2">Un besoin régulier ?<br><span class="ct-orange">Parlons volume.</span></h2>
			<p>Accompagnement personnalisé : choix du produit adapté à vos appareils, organisation des livraisons, facture professionnelle.</p>
		</div>
		<a class="ct-pros__btn" href="<?php echo esc_url( add_query_arg( 'sujet', 'devis-professionnel', bb_url( 'contact' ) ) . '#formulaire' ); ?>" data-bb-choisir-sujet="devis-professionnel">Demander un devis →</a>
	</div>
</section>
