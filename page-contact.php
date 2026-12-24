<?php
/**
 * Page Contact (ChantierCContact.dc.html).
 * Avec ?alertes=… (liens des e-mails d'alertes de saison), affiche la page de confirmation / désinscription.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( bb_alertes_demande() ) {
	get_template_part( 'template-parts/formulaires/alertes-resultat' );
} else {
	echo '<div class="ct">';
	get_template_part( 'template-parts/contact/entete' );
	get_template_part( 'template-parts/contact/formulaire' );
	get_template_part( 'template-parts/contact/pros' );
	echo '</div>';
}

get_footer();
