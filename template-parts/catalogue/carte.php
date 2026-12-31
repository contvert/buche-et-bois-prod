<?php
/**
 * Carte produit du catalogue (ChantierCCatalogue, article.fr).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_c      = $args['carte'];
$bb_f0     = $bb_c['formats'][0] ?? null;
$bb_devis  = null === $bb_f0;
$bb_acc    = 'acc' === $bb_c['cat'];
$bb_rang   = (int) ( $args['rang'] ?? 0 );
?>
<article class="bb-fr cat-carte" data-bb-carte="<?php echo (int) $bb_c['id']; ?>" style="--dl: <?php echo esc_attr( number_format( $bb_rang * 0.05, 2, '.', '' ) ); ?>s"<?php echo empty( $args['visible'] ) ? ' hidden' : ''; ?>>
	<div class="cat-carte__img">
		<a href="<?php echo esc_url( $bb_c['href'] ); ?>" aria-label="<?php echo esc_attr( $bb_c['nom'] ); ?>" class="cat-carte__lien">
			<div aria-hidden="true" class="bb-im <?php echo esc_attr( $bb_c['tx'] ); ?>"><?php echo bb_image_produit_balise( $bb_c['cle'], '', array( 'aria_hidden' => true, 'sizes' => '(max-width: 640px) 92vw, 460px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php if ( empty( $bb_c['image'] ) && $bb_acc && $bb_c['icon'] ) : ?>
				<svg aria-hidden="true" width="120" height="120" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="1.3" stroke-linecap="square" class="cat-carte__ico"><path d="<?php echo esc_attr( $bb_c['icon'] ); ?>"></path></svg>
			<?php endif; ?>
		</a>
		<span class="cat-carte__cat"><?php echo esc_html( $bb_c['catL'] ); ?></span>
		<?php if ( $bb_c['badge'] ) : ?>
			<span class="bb-mk cat-carte__badge"><?php echo esc_html( $bb_c['badge'] ); ?></span>
		<?php endif; ?>
		<span class="cat-carte__nom"><?php echo esc_html( $bb_c['nom'] ); ?></span>
		<button type="button" class="cat-qv" data-bb-apercu aria-label="<?php echo esc_attr( 'Aperçu rapide de ' . $bb_c['nom'] ); ?>" aria-haspopup="dialog"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"></path><circle cx="12" cy="12" r="3"></circle></svg>Aperçu</button>
	</div>
	<div class="cat-carte__corps">
		<p class="cat-carte__desc"><?php echo esc_html( $bb_c['desc'] ); ?></p>
		<?php if ( ! empty( $bb_c['nouveau'] ) || ! empty( $bb_c['stock_bas'] ) ) : ?>
			<div class="cat-carte__marques">
				<?php
				if ( ! empty( $bb_c['nouveau'] ) ) {
					echo bb_marque( 'nouveau' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				if ( ! empty( $bb_c['stock_bas'] ) ) {
					echo bb_marque( 'dernieres' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>
		<?php endif; ?>
		<div class="cat-carte__specs"><?php foreach ( $bb_c['specs'] as $bb_s ) : ?><span><?php echo esc_html( $bb_s ); ?></span><?php endforeach; ?></div>
		<?php if ( count( $bb_c['formats'] ) > 1 ) : ?>
			<div role="radiogroup" aria-label="<?php echo esc_attr( 'Format de ' . $bb_c['nom'] ); ?>" class="cat-carte__fmts">
				<?php foreach ( $bb_c['formats'] as $bb_i => $bb_f ) : ?>
					<button type="button" role="radio" aria-checked="<?php echo 0 === $bb_i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $bb_i ? '0' : '-1'; ?>" data-i="<?php echo (int) $bb_i; ?>"><?php echo esc_html( $bb_f['libelle'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="cat-carte__achat">
			<div>
				<?php $bb_f0_barre = ( ! $bb_devis && ! empty( $bb_f0['prix_barre'] ) && (float) $bb_f0['prix_barre'] > (float) $bb_f0['prix'] ) ? (float) $bb_f0['prix_barre'] : null; ?>
				<div class="cat-carte__prix-wrap">
					<del class="cat-carte__prix-barre" data-bb-prix-barre<?php echo null !== $bb_f0_barre ? '' : ' hidden'; ?>><?php echo null !== $bb_f0_barre ? esc_html( bb_eur( $bb_f0_barre ) ) : ''; ?></del>
					<span class="cat-carte__prix" data-bb-prix><?php echo esc_html( $bb_devis ? '[PRIX]' : bb_eur( $bb_f0['prix'] ) ); ?></span>
				</div>
				<span class="cat-carte__sub" data-bb-sub><?php echo esc_html( $bb_devis ? 'Prix à compléter' : 'TTC · ' . $bb_f0['libelle'] ); ?></span>
			</div>
			<?php if ( $bb_devis ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'produit', $bb_c['cle'], bb_url( 'contact' ) ) ); ?>" class="bb-hb cat-btn cat-btn--blanc">Nous consulter</a>
			<?php else : ?>
				<button type="button" class="bb-hb cat-btn cat-btn--rouge" data-bb-ajout>Ajouter au panier</button>
			<?php endif; ?>
		</div>
	</div>
</article>
