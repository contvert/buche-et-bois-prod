<?php
/**
 * Informations légales (ChantierCLegal.dc.html) : CGV, mentions légales, confidentialité, cookies.
 *
 * Sans JavaScript, les quatre documents s'affichent l'un sous l'autre et les onglets sont des liens
 * d'ancre. legal.js les transforme en onglets ARIA et ouvre l'onglet de l'adresse (#cgv, #mentions…).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bb_documents = bb_legal_documents();
?>
<div class="lg" data-bb-legal>
	<section class="lg-tete">
		<div class="lg-tete__in">
			<nav class="lg-ariane" aria-label="Fil d'Ariane">
				<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Informations légales</span>
			</nav>
			<h1 class="lg-titre">Informations<br><span>légales.</span></h1>
			<?php get_template_part( 'template-parts/legal/onglets', null, array( 'documents' => $bb_documents ) ); ?>
		</div>
	</section>

	<section class="lg-corps" aria-label="Documents légaux">
		<div class="lg-corps__in">
			<?php
			foreach ( $bb_documents as $bb_cle => $bb_doc ) {
				get_template_part(
					'template-parts/legal/document',
					null,
					array(
						'cle'      => $bb_cle,
						'document' => $bb_doc,
					)
				);
			}
			?>
		</div>
	</section>
</div>
<?php
get_footer();
