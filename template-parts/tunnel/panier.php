<?php
/**
 * Étape 1 — Panier (ChantierCCommande, « 1 PANIER »). Rendu serveur, puis panier.js met à jour par la Store API.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

wc_print_notices();
$bb_recap = bb_tunnel_recap();
$bb_pal   = (int) $bb_recap['palettes'];
list( $bb_cp, $bb_be ) = bb_livraison_destination();
$bb_opts  = bb_livraison_options();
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

		<div class="tu-upsell tu-anim-fade" data-bb-upsell<?php echo ( $bb_pal > 0 && $bb_pal < 3 ) ? '' : ' hidden'; ?>>
			<svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="2" stroke-linecap="square"><rect x="3" y="8" width="18" height="13"></rect><path d="M12 8v13M3 12h18M12 8c-2-4-6-4-6-1.5S9 8 12 8zM12 8c2-4 6-4 6-1.5S15 8 12 8z"></path></svg>
			<div class="tu-upsell__txt"><strong data-bb-upsell-t><?php echo esc_html( 'Plus que ' . ( 3 - $bb_pal ) . ' palette' . ( 3 - $bb_pal > 1 ? 's' : '' ) . ' pour la livraison offerte' ); ?></strong><span>Livraison offerte + 1 boîte d'allume-feux offerte dès 3 palettes.</span></div>
			<button type="button" class="bb-hb tu-upsell__btn" data-bb-upsell-ajout>+1 palette</button>
		</div>

		<div class="tu-boite tu-ou">
			<h2 class="tu-h3">Où livrer ?</h2>
			<div class="tu-ou__saisie">
				<label class="tu-champ tu-champ--cp">Code postal<input type="text" inputmode="numeric" autocomplete="postal-code" maxlength="5" placeholder="02870" value="<?php echo esc_attr( $bb_cp ); ?>" data-bb-cp></label>
				<button type="button" class="tu-be" aria-pressed="<?php echo $bb_be ? 'true' : 'false'; ?>" data-bb-be>Livraison en Belgique</button>
			</div>
			<div aria-live="polite">
				<div class="tu-zone tu-anim-fade" data-bb-zone<?php echo $bb_recap['zone'] ? '' : ' hidden'; ?>><strong data-bb-zone-nom><?php echo esc_html( $bb_recap['nom_zone'] ); ?></strong><span>Délai <span data-bb-zone-delai><?php echo esc_html( $bb_recap['delai'] ); ?></span></span></div>
				<p class="bb-givre tu-refus" data-bb-refus<?php echo $bb_recap['message'] ? '' : ' hidden'; ?>><?php echo esc_html( $bb_recap['message'] ); ?></p>
			</div>
			<fieldset class="tu-options">
				<legend class="bb-sr">Options de livraison</legend>
				<?php
				foreach ( bb_livraison_options_textes() as $bb_k => list( $bb_t, $bb_d, $bb_p ) ) :
					$bb_dis = 'confort' !== $bb_k && ! $bb_recap['proche'];
					?>
					<label class="tu-option<?php echo $bb_opts[ $bb_k ] && ! $bb_dis ? ' est-choisie' : ''; ?><?php echo $bb_dis ? ' est-indisponible' : ''; ?>">
						<input type="checkbox" value="1" data-bb-option="<?php echo esc_attr( $bb_k ); ?>"<?php checked( $bb_opts[ $bb_k ] && ! $bb_dis ); ?><?php disabled( $bb_dis ); ?>>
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
			<a href="<?php echo esc_url( bb_url( 'commande' ) ); ?>" class="bb-hb tu-suivant" data-bb-passer<?php echo ( $bb_recap['lignes'] && $bb_recap['zone'] ) ? '' : ' aria-disabled="true"'; ?>>Passer commande →</a>
		</div>
		<p class="bb-givre tu-bloque" data-bb-bloque hidden></p>
	</div>

	<aside aria-label="Récapitulatif de commande" class="tu-aside bb-stk">
		<?php get_template_part( 'template-parts/tunnel/recap', null, array( 'recap' => $bb_recap ) ); ?>
	</aside>
</div>
