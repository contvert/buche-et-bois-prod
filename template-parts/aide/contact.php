<?php
/**
 * Aide : coordonnées (data/contact.json) et petit formulaire de contact (chantier Formulaires, variante « aide »).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_formulaire = (bool) locate_template( 'template-parts/formulaires/contact.php' );
?>
<section id="contact" class="ai-sec ai-sec--papier" aria-labelledby="ai-contact-titre">
	<div class="ai-sec__in ai-duo">
		<div class="ai-contact">
			<h2 id="ai-contact-titre" class="ai-h2">Nous<br><span class="ai-rouge">contacter</span></h2>
			<a href="<?php echo esc_url( bb_url( 'contact' ) ); ?>" class="bb-lien-fort">Page contact complète (devis pro, plan, horaires) →</a>
			<a href="<?php echo esc_url( 'tel:' . bb_contact( 'telephone' ) ); ?>" class="ai-coord ai-coord--rouge bb-hb">
				<span class="ai-coord__k">TÉLÉPHONE</span>
				<strong class="ai-coord__tel"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></strong>
			</a>
			<a href="<?php echo esc_url( 'mailto:' . bb_contact( 'email' ) ); ?>" class="ai-coord bb-hb">
				<span class="ai-coord__k">E-MAIL</span>
				<strong class="ai-coord__mail"><?php echo esc_html( bb_contact( 'email' ) ); ?></strong>
			</a>
			<div class="ai-coord ai-coord--orange ai-coord--fixe">
				<span class="ai-coord__k">ADRESSE · HORAIRES</span>
				<strong class="ai-coord__adr"><?php echo esc_html( bb_contact( 'adresse' ) ); ?></strong>
				<span class="ai-coord__h">Horaires : <?php echo esc_html( bb_contact( 'horaires' ) ); ?></span>
			</div>
		</div>
		<?php if ( $bb_formulaire ) : ?>
			<div class="ai-contact__form">
				<?php get_template_part( 'template-parts/formulaires/contact', null, array( 'variante' => 'aide' ) ); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
