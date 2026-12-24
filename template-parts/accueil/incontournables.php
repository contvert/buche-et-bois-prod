<?php
/**
 * Les incontournables (meilleures ventes, choix du format sur la carte, ajout direct) + offre 3 palettes.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="bb-sec">
	<div class="bb-sec__in ac-pile ac-pile--40">
		<div class="bb-rv ac-tete">
			<h2 class="bb-h2">Les incontournables</h2>
			<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-lien-fort">Tout le catalogue →</a>
		</div>
		<div class="ac-incont">
			<?php
			foreach ( bb_accueil_incontournables() as $bb_p ) :
				$bb_f0 = $bb_p['fmts'][0];
				?>
				<article class="bb-fr bb-rv ac-carte" data-bb-carte>
					<a href="<?php echo esc_url( $bb_p['href'] ); ?>" aria-label="<?php echo esc_attr( $bb_p['name'] ); ?>" class="ac-carte__img">
						<div aria-hidden="true" class="bb-im <?php echo esc_attr( $bb_p['tx'] ); ?>"><?php echo bb_image_produit_balise( $bb_p['id'], '', array( 'aria_hidden' => true, 'sizes' => '(max-width: 640px) 92vw, 560px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
						<?php if ( $bb_p['note'] ) : ?>
							<span class="bb-crayon ac-carte__note" aria-hidden="true"><?php echo esc_html( $bb_p['note'] ); ?> <svg width="46" height="30" viewBox="0 0 46 30" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M2 6 C16 2 30 8 40 24"></path><path d="M30 22 L40 25 L41 14"></path></svg></span>
						<?php endif; ?>
						<span class="ac-carte__cat"><?php echo esc_html( $bb_p['cat'] ); ?></span>
						<?php if ( $bb_p['badge'] ) : ?>
							<span class="bb-mk ac-carte__badge"><?php echo esc_html( $bb_p['badge'] ); ?></span>
						<?php endif; ?>
						<span class="ac-carte__nom"><?php echo esc_html( $bb_p['name'] ); ?></span>
					</a>
					<div class="ac-carte__corps">
						<div class="ac-carte__specs"><?php foreach ( $bb_p['specs'] as $bb_s ) : ?><span class="bb-spec"><?php echo esc_html( $bb_s ); ?></span><?php endforeach; ?></div>
						<div role="radiogroup" aria-label="<?php echo esc_attr( 'Format de ' . $bb_p['name'] ); ?>" class="ac-carte__fmts">
							<?php foreach ( $bb_p['fmts'] as $bb_i => $bb_f ) : ?>
								<button type="button" role="radio" class="bb-pill" aria-checked="<?php echo 0 === $bb_i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $bb_i ? '0' : '-1'; ?>" data-id="<?php echo (int) $bb_f['id']; ?>" data-prix="<?php echo esc_attr( bb_eur( (float) $bb_f['prix'] ) ); ?>" data-libelle="<?php echo esc_attr( $bb_f['libelle'] ); ?>"><?php echo esc_html( $bb_f['libelle'] ); ?></button>
							<?php endforeach; ?>
						</div>
						<div class="ac-carte__achat">
							<div><span class="ac-carte__prix" data-bb-prix><?php echo esc_html( bb_eur( (float) $bb_f0['prix'] ) ); ?></span><span class="ac-carte__fmt">TTC · <span data-bb-fmt><?php echo esc_html( $bb_f0['libelle'] ); ?></span></span></div>
							<button type="button" class="bb-hb bb-gros-btn bb-gros-btn--58 bb-gros-btn--rouge" data-bb-ajout data-nom="<?php echo esc_attr( $bb_p['name'] ); ?>">Ajouter au panier</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="bb-sec ac-offre">
	<div aria-hidden="true" class="bb-pt bb-pt-hatch-c"></div>
	<div class="bb-sec__in ac-offre__in">
		<div class="bb-rv ac-offre__texte">
			<?php if ( function_exists( 'bb_marque' ) ) { echo bb_marque( 'offerte', array( 'libelle' => 'Offre 3 palettes', 'classe' => 'ac-offre__marque' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<p class="ac-offre__titre">3 palettes =<br>livraison offerte<br><span class="ac-contour-encre">+ allume-feux offerts</span></p>
			<p class="ac-offre__sous">Les sacs et colis ajoutés à une palette voyagent sans frais. Sinon, la livraison ne dépasse jamais 35 €.</p>
		</div>
		<div class="bb-rv ac-offre__pals" aria-hidden="true">
			<?php foreach ( array( 1, 2, 3 ) as $bb_k => $bb_n ) : ?>
				<div class="ac-anim ac-pal ac-pal--offre" style="animation-delay: <?php echo esc_attr( number_format( $bb_k * 0.7, 1 ) ); ?>s"><?php echo (int) $bb_n; ?><span>PALETTE</span></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
