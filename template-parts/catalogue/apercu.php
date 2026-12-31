<?php
/**
 * Aperçu rapide (modale) : <dialog> natif (piège du focus, Échap, arrière-plan inerte).
 * Rempli par catalogue.js à l'ouverture.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog class="cat-apercu" aria-labelledby="cat-apercu-nom" data-bb-dialogue>
	<div class="cat-apercu__boite">
		<div class="cat-apercu__visuel">
			<div aria-hidden="true" class="cat-apercu__points"></div>
			<div class="bb-tx-acc cat-apercu__acc" data-bb-apercu-acc>
				<img class="bb-photo" src="" alt="" decoding="async" data-bb-apercu-photo hidden>
				<svg aria-hidden="true" width="160" height="160" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="1.3"><path data-bb-apercu-ico d=""></path></svg>
			</div>
		</div>
		<div class="cat-apercu__corps">
			<div class="cat-apercu__tete"><span class="cat-apercu__cat" data-bb-apercu-cat></span><button type="button" class="cat-apercu__fermer" aria-label="Fermer l'aperçu" data-bb-apercu-fermer>×</button></div>
			<h2 id="cat-apercu-nom" class="cat-apercu__nom" data-bb-apercu-nom></h2>
			<p class="cat-apercu__desc" data-bb-apercu-desc></p>
			<div class="cat-apercu__fmts" data-bb-apercu-fmts></div>
			<div class="cat-apercu__prix-wrap"><del class="cat-apercu__prix-barre" data-bb-apercu-prix-barre hidden></del><span class="cat-apercu__prix" data-bb-apercu-prix></span></div>
			<div class="cat-apercu__actions">
				<button type="button" class="bb-hb cat-btn cat-btn--rouge cat-btn--56" data-bb-apercu-ajout>Ajouter au panier</button>
				<a href="#" class="cat-apercu__fiche" data-bb-apercu-lien>Fiche complète →</a>
			</div>
		</div>
	</div>
</dialog>
