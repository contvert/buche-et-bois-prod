<?php
/**
 * Contact : « Écrivez-nous » (formulaire à sujets conditionnels) + coordonnées (plan, adresse, liens utiles).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_adresse = bb_contact_adresse_lignes();
$bb_tel     = bb_contact( 'telephone_affiche' );
$bb_mail    = bb_contact( 'email' );
?>
<section id="formulaire" class="ct-form">
	<div class="ct-form__in">
		<div class="ct-form__principal">
			<h2 class="ct-h2 bb-rv">Écrivez-<span class="ct-rouge">nous</span></h2>
			<?php get_template_part( 'template-parts/formulaires/contact' ); ?>
		</div>

		<aside class="ct-infos" aria-label="Nos coordonnées">
			<div class="ct-carte">
				<div class="ct-plan" role="img" aria-label="<?php echo esc_attr( 'Plan : ' . bb_contact( 'raison_sociale' ) . ', ' . bb_contact( 'adresse' ) ); ?>">
					<svg aria-hidden="true" focusable="false" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice"><path d="M-10 170 C80 150 140 190 220 140 S340 90 420 110" fill="none" stroke="#FFFFFF" stroke-width="14"></path><path d="M-10 170 C80 150 140 190 220 140 S340 90 420 110" fill="none" stroke="#1E0F08" stroke-width="2" stroke-dasharray="2 10"></path><path d="M150 -10 L200 280" stroke="#FFFFFF" stroke-width="10"></path><path d="M300 -10 C280 80 330 160 290 280" stroke="#FFFFFF" stroke-width="8" fill="none"></path><rect x="40" y="40" width="70" height="50" fill="#D7C9B6"></rect><rect x="250" y="170" width="90" height="60" fill="#D7C9B6"></rect></svg>
					<span class="ct-plan__onde" aria-hidden="true"></span>
					<span class="ct-plan__repere" aria-hidden="true"><svg width="44" height="56" viewBox="0 0 44 56"><path d="M22 54C22 54 4 32 4 20a18 18 0 0 1 36 0c0 12-18 34-18 34z" fill="#D2232A" stroke="#1E0F08" stroke-width="3"></path><circle cx="22" cy="20" r="7" fill="#F4EDE3" stroke="#1E0F08" stroke-width="2"></circle></svg></span>
					<span class="ct-plan__legende" aria-hidden="true">PLAN INDICATIF</span>
				</div>
				<div class="ct-carte__corps">
					<div>
						<span class="ct-mono">ADRESSE</span>
						<strong class="ct-adresse"><?php echo esc_html( $bb_adresse[0] ?? '' ); ?><br><?php echo esc_html( $bb_adresse[1] ?? '' ); ?></strong>
					</div>
					<a class="ct-itineraire" href="<?php echo esc_url( bb_contact( 'itineraire' ) ); ?>" target="_blank" rel="noopener">Itinéraire →<span class="bb-sr"> (nouvelle fenêtre)</span></a>
					<dl class="ct-coord">
						<dt class="ct-mono">HORAIRES</dt><dd class="ct-gras"><?php echo esc_html( bb_contact( 'horaires' ) ); ?></dd>
						<dt class="ct-mono">TÉL.</dt><dd><a class="ct-gras" href="<?php echo esc_url( 'tel:' . bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( $bb_tel ); ?></a></dd>
						<dt class="ct-mono">E-MAIL</dt><dd><a class="ct-gras ct-casse" href="<?php echo esc_url( 'mailto:' . $bb_mail ); ?>"><?php echo esc_html( $bb_mail ); ?></a></dd>
						<dt class="ct-mono">SIREN</dt><dd><?php echo esc_html( bb_contact_siren() ); ?></dd>
						<dt class="ct-mono">TVA</dt><dd><?php echo esc_html( bb_contact( 'tva' ) ); ?></dd>
					</dl>
				</div>
			</div>
			<nav class="ct-avant" aria-label="Avant de nous écrire">
				<span class="ct-mono">AVANT DE NOUS ÉCRIRE</span>
				<a href="<?php echo esc_url( bb_url( 'aide', 'suivi' ) ); ?>">Suivre ma commande <span aria-hidden="true">→</span></a>
				<a href="<?php echo esc_url( bb_url( 'aide', 'reclamation' ) ); ?>">Signaler un problème <span aria-hidden="true">→</span></a>
				<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Questions fréquentes <span aria-hidden="true">→</span></a>
			</nav>
		</aside>
	</div>
</section>
