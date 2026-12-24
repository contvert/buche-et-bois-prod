<?php
/**
 * Gabarit du bandeau de consentement cookies (RGPD / CNIL).
 * Monté depuis <template> par cookies.js si aucun choix valide n'est encore enregistré ou sur clic.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_cookies_force = true === bb_cookies_forcer() ? '1' : '0';
?>
<template id="bb-cookies-tpl" data-force="<?php echo esc_attr( $bb_cookies_force ); ?>">
	<div id="bb-cookies" class="ck" role="dialog" aria-modal="false" aria-labelledby="bb-cookies-titre">
		<div class="ck-in">
			<div class="ck-tete">
				<div class="ck-texte">
					<h2 class="ck-titre" id="bb-cookies-titre">Votre choix sur les cookies</h2>
					<p>
						Buche &amp; bois utilise des cookies indispensables au panier, au compte et à la sécurité du paiement.
						Aucun traceur de mesure d’audience n’est déposé sans votre accord.
						<a href="<?php echo esc_url( bb_url( 'legal', 'cookies' ) ); ?>">En savoir plus</a>
					</p>
				</div>
				<div class="ck-actions">
					<button type="button" class="ck-btn ck-btn--choix" data-bb-ck="refuser">Tout refuser</button>
					<button type="button" class="ck-btn ck-btn--choix" data-bb-ck="accepter">Tout accepter</button>
					<button type="button" class="ck-btn ck-btn--lien" data-bb-ck="perso" aria-expanded="false" aria-controls="bb-ck-prefs">Personnaliser</button>
				</div>
			</div>

			<div id="bb-ck-prefs" class="ck-prefs" hidden>
				<div class="ck-opt">
					<label class="ck-opt__ligne">
						<input type="checkbox" checked disabled>
						<span>
							<strong>Cookies nécessaires</strong>
							<small>Panier, connexion à votre espace client, sécurité du paiement. Toujours actifs.</small>
						</span>
					</label>
				</div>
				<div class="ck-opt">
					<label class="ck-opt__ligne" for="bb-ck-audience">
						<input type="checkbox" id="bb-ck-audience" data-bb-ck-audience>
						<span>
							<strong>Mesure d’audience</strong>
							<small>Statistiques anonymisées de fréquentation pour améliorer nos fiches et guides (durée max. 13 mois).</small>
						</span>
					</label>
				</div>
				<div class="ck-prefs__pied">
					<button type="button" class="ck-btn ck-btn--valider" data-bb-ck="enregistrer">Enregistrer mes choix</button>
				</div>
			</div>
		</div>
	</div>
</template>
