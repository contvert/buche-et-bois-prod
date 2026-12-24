<?php
/**
 * Accueil (ChantierCAccueil.dc.html).
 * Le calque d'entrée « vitre givrée » s'ajoutera par-dessus en phase 8, sans bloquer cette page.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/accueil/carrousel' );
get_template_part( 'template-parts/accueil/quiz' );
get_template_part( 'template-parts/accueil/incontournables' );
get_template_part( 'template-parts/accueil/infos' );

get_footer();
