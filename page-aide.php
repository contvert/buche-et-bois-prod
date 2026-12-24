<?php
/**
 * Page Aide (ChantierCAide.dc.html) : centre d'aide, FAQ, livraison, suivi, réclamation, contact, qui sommes-nous.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="ai" data-bb-page-aide>
	<?php
	get_template_part( 'template-parts/aide/hero' );
	get_template_part( 'template-parts/aide/faq' );
	get_template_part( 'template-parts/aide/livraison' );
	get_template_part( 'template-parts/aide/suivi' );
	get_template_part( 'template-parts/aide/contact' );
	get_template_part( 'template-parts/aide/qui' );
	?>
</div>
<?php
get_footer();
