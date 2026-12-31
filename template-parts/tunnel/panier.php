<?php
/**
 * Étape 1 — Panier. Rendu serveur, puis panier.js met à jour immédiatement par la Store API.
 *
 * - Tarif unique 20 € partout (France métropolitaine hors Corse & Belgique), livré en 3 à 5 jours max.
 * - Total TTC immédiatement à jour (produits + 20 €) dès le chargement, au changement de quantité ou de CP.
 * - Bouton « Passer commande → » débloqué par défaut (sans attendre la saisie du code postal).
 * - Compte à rebours de rapidité + garantie « Satisfait ou remboursé » & réassurance visibles.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

wc_print_notices();
$bb_recap = bb_tunnel_recap();
list( $bb_cp, $bb_be ) = bb_livraison_destination();
$bb_opts  = bb_livraison_options();
$bb_pret  = ! empty( $bb_recap['lignes'] ) && empty( $bb_recap['message'] );
?>
<div class="tu-grille" data-bb-tunnel-panier>
	<div class="tu-colonne tu-anim">
		<h1 class="tu-h1" tabindex="-1">Votre panier</h1>

		<div class="bb-givre tu-vide" data-bb-vide<?php echo $bb_recap['lignes'] ? ' hidden' : ''; ?>>
			<strong>Le bûcher est vide.</strong>Il fait froid ici. <a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Voir le catalogue →</a>
		</div>

		<div class="tu-boite tu-lignes" data-bb-lignes<?php echo $bb_recap['lignes'] ? '' : ' hidden'; ?>>
			<?php foreach ( $bb_recap['lignes'] as $bb_l ) : ?>
				<?php get_template_part( 'template-parts/tunnel/ligne', null, array( 'ligne' => $bb_l ) ); ?>
			<?php endforeach; ?>
		</div>
		<template data-bb-modele-ligne><?php get_template_part( 'template-parts/tunnel/ligne', null, array( 'ligne' => array( 'cle' => '', 'name' => '', 'fmt' => '', 'unit_l' => '', 'q' => 1, 'total_l' => '', 'pal' => false, 'tx' => '' ) ) ); ?></template>

		<?php get_template_part( 'template-parts/composants/compte-a-rebours' ); ?>

		<div class="tu-boite tu-ou">
			<h2 class="tu-h3">Livraison unique · 20 € partout</h2>
			<div aria-live="polite">
				<div class="tu-zone tu-anim-fade" data-bb-zone<?php echo $bb_recap['message'] ? ' hidden' : ''; ?>>
					<strong data-bb-zone-nom><?php echo esc_html( $bb_recap['nom_zone'] ? $bb_recap['nom_zone'] : 'France métropolitaine (hors Corse) & Belgique – tarif unique' ); ?></strong>
					<span>Livraison <strong>20 €</strong> · Délai garanti <span data-bb-zone-delai><?php echo esc_html( $bb_recap['delai'] ? $bb_recap['delai'] : BB_Livraison_Calcul::DELAI_UNIQUE ); ?></span></span>
				</div>
				<p class="bb-givre tu-refus" data-bb-refus<?php echo $bb_recap['message'] ? '' : ' hidden'; ?>><?php echo esc_html( $bb_recap['message'] ); ?></p>
			</div>
			<div class="tu-ou__saisie">
				<label class="tu-champ tu-champ--cp">Code postal <span class="optional">(facultatif)</span><input type="text" inputmode="text" autocomplete="postal-code" maxlength="5" placeholder="Ex. 75001" value="<?php echo esc_attr( $bb_cp ); ?>" data-bb-cp></label>
				<button type="button" class="tu-be" aria-pressed="<?php echo $bb_be ? 'true' : 'false'; ?>" data-bb-be>Livraison en Belgique</button>
			</div>
			<fieldset class="tu-options">
				<legend class="bb-sr">Options de livraison</legend>
				<?php foreach ( bb_livraison_options_textes() as $bb_k => list( $bb_t, $bb_d, $bb_p ) ) : ?>
					<label class="tu-option<?php echo ! empty( $bb_opts[ $bb_k ] ) ? ' est-choisie' : ''; ?>">
						<input type="checkbox" value="1" data-bb-option="<?php echo esc_attr( $bb_k ); ?>"<?php checked( ! empty( $bb_opts[ $bb_k ] ) ); ?>>
						<span class="tu-option__txt"><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></span><strong class="tu-option__p"><?php echo esc_html( $bb_p ); ?></strong>
					</label>
				<?php endforeach; ?>
			</fieldset>
		</div>

		<?php if ( ! empty( $bb_recap['coupons_actifs'] ) ) : ?>
			<details class="tu-boite tu-promo" data-bb-promo<?php echo ! empty( $bb_recap['coupons'] ) ? ' open' : ''; ?>>
				<summary class="tu-promo__resume">Vous avez un code promo ?</summary>
				<form class="tu-promo__form" data-bb-promo-form>
					<label class="bb-sr" for="bb-code-promo">Code promo</label>
					<input id="bb-code-promo" type="text" autocomplete="off" maxlength="48" placeholder="Ex. HIVER10" data-bb-promo-input>
					<button type="submit" class="tu-promo__btn">Appliquer</button>
				</form>
				<div class="tu-promo__tags" data-bb-promo-tags<?php echo empty( $bb_recap['coupons'] ) ? ' hidden' : ''; ?>>
					<?php foreach ( (array) $bb_recap['coupons'] as $bb_c ) : ?>
						<span class="tu-promo__tag"><span class="tu-mono"><?php echo esc_html( $bb_c['code'] ); ?></span> <span>(<?php echo esc_html( $bb_c['remise_l'] ); ?>)</span><button type="button" class="tu-promo__retirer" data-bb-promo-retirer="<?php echo esc_attr( $bb_c['code_brut'] ); ?>" aria-label="<?php echo esc_attr( 'Retirer le code promo ' . $bb_c['code'] ); ?>">×</button></span>
					<?php endforeach; ?>
				</div>
				<p class="tu-promo__msg" data-bb-promo-msg aria-live="polite" hidden></p>
			</details>
		<?php endif; ?>

		<div class="tu-nav">
			<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="tu-continuer">← Continuer mes achats</a>
			<a href="<?php echo esc_url( bb_url( 'commande' ) ); ?>" class="bb-hb tu-suivant" data-bb-passer<?php echo $bb_pret ? '' : ' aria-disabled="true"'; ?>>Passer commande →</a>
		</div>
		<p class="bb-givre tu-bloque" data-bb-bloque hidden></p>

		<div class="tu-reassurance" aria-label="Garanties et réassurance">
			<span>✓ <strong>Garantie Satisfait ou remboursé</strong></span>
			<span>✓ Livraison unique <strong>20 €</strong> · <strong>3 à 5 jours max</strong></span>
			<span>✓ Prise de RDV téléphonique avant livraison</span>
			<span>✓ Paiement 3D Secure · Conseiller : <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a></span>
		</div>
	</div>

	<aside aria-label="Récapitulatif de commande" class="tu-aside bb-stk">
		<?php get_template_part( 'template-parts/tunnel/recap', null, array( 'recap' => $bb_recap ) ); ?>
	</aside>
</div>
