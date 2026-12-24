<?php
/**
 * Page Livraison (ChantierCLivraison.dc.html) : chiffres clés, calculateur, tarifs par zone, options,
 * délais et vrac, déroulé, FAQ, offre 3 palettes.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="lv">
	<?php
	get_template_part( 'template-parts/livraison/entete' );
	get_template_part( 'template-parts/livraison/calculateur' );
	get_template_part( 'template-parts/livraison/tarifs' );
	get_template_part( 'template-parts/livraison/infos' );
	if ( function_exists( 'bb_zones_locales_bloc_maillage' ) ) {
		bb_zones_locales_bloc_maillage();
	}
	?>
</div>
<?php
get_footer();
