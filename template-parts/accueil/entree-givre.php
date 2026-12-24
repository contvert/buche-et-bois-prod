<?php
/**
 * Calque d'entrée « vitre givrée » (EntreeGivre.dc.html) au-dessus de l'accueil.
 * Placé dans un <template> pour ne pas bloquer le rendu, le LCP ni le référencement.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_force = true === bb_entree_forcer() ? '1' : '0';
?>
<template id="bb-entree-tpl" data-force="<?php echo esc_attr( $bb_force ); ?>">
	<div id="bb-entree" class="eg" role="dialog" aria-modal="true" aria-label="Introduction Buche &amp; bois — La vitre givrée">
		<div class="eg-fire">
			<div class="eg-glow" aria-hidden="true"></div>
			<div class="eg-embers" aria-hidden="true" data-eg-embers></div>
			<div class="eg-campfire" data-eg-campfire></div>
		</div>

		<div class="eg-frost" aria-hidden="true" data-eg-frost></div>
		<div class="eg-edge" aria-hidden="true" data-eg-edge></div>
		<div class="eg-snow" aria-hidden="true" data-eg-snow></div>

		<div class="eg-bar">
			<span class="eg-brand">
				<?php
				echo bb_logo_html( 'jour', array( 'classe' => 'eg-logo eg-logo--froid', 'no_priority' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo bb_logo_html( 'clair', array( 'classe' => 'eg-logo eg-logo--chaud', 'alt' => '', 'aria_hidden' => true, 'no_priority' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</span>
			<button type="button" class="eg-skip" data-eg-fermer>Passer l’intro</button>
		</div>

		<div class="eg-cold" data-eg-cold>
			<span class="eg-mono eg-etiquette">Dehors, ce soir</span>
			<p class="eg-disp eg-temp" data-eg-temp>−3 °C</p>
			<p class="eg-texte">La vitre est gelée. Réchauffez-la : le feu est juste derrière.</p>
			<button type="button" class="eg-hold" data-eg-hold aria-pressed="false" aria-label="Maintenir pour réchauffer la vitre">
				<svg class="eg-ring" viewBox="0 0 100 100" aria-hidden="true">
					<circle cx="50" cy="50" r="46" fill="none" stroke="rgba(255,255,255,.6)" stroke-width="4"/>
					<circle cx="50" cy="50" r="46" fill="none" stroke="#D2232A" stroke-width="4" stroke-linecap="round" pathLength="100" stroke-dasharray="100" stroke-dashoffset="100" data-eg-ring/>
				</svg>
				<svg aria-hidden="true" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
					<path d="M12 22c4 0 7-3 7-7 0-4-3-6-4-10-2 2-3 4-3 6-1-1-2-2-2-4-2 2-5 5-5 8 0 4 3 7 7 7z"/>
				</svg>
				<span data-eg-hold-label>Maintenir</span>
			</button>
			<span class="eg-mono eg-indice">Maintenez le bouton (ou la barre espace)</span>
		</div>

		<div class="eg-warm" data-eg-warm hidden>
			<span class="eg-mono eg-badge-chaud">Chez vous : 21 °C</span>
			<h2 class="eg-disp eg-titre eg-up">Chez vous,<br><span>il fait bon.</span></h2>
			<p class="eg-texte eg-texte--chaud eg-up">Bois de chauffage, bûches compressées et granulés, livrés en France et en Belgique.</p>
			<div class="eg-actions eg-up">
				<button type="button" class="eg-enter" data-eg-fermer>Entrer dans la boutique</button>
				<img class="eg-stamp" src="<?php echo esc_url( bb_asset( 'img/identite/tampon-creme.svg' ) ); ?>" alt="" aria-hidden="true" width="120" height="120">
			</div>
		</div>

		<p class="bb-sr" role="status" aria-live="polite" data-eg-statut></p>
	</div>
</template>
