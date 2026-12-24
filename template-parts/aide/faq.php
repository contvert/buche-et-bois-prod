<?php
/**
 * Aide : thèmes et FAQ cherchable (recherche insensible aux accents, filtre par thème, accordéons).
 * Sans JavaScript, toutes les réponses sont visibles ; « ?q= » filtre côté serveur.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_themes = bb_aide_themes();
$bb_faq    = bb_aide_faq();
$bb_norm   = static fn( string $t ): string => remove_accents( mb_strtolower( $t ) );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- recherche publique en lecture seule.
$bb_q     = isset( $_GET['q'] ) ? trim( mb_substr( sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ), 0, 80 ) ) : '';
$bb_qn    = $bb_norm( $bb_q );
$bb_vu    = array_map( static fn( $f ) => '' === $bb_qn || false !== strpos( $bb_norm( $f['q'] . ' ' . $f['r'] ), $bb_qn ), $bb_faq );
$bb_n     = count( array_filter( $bb_vu ) );
$bb_titre = '' !== $bb_qn ? $bb_n . ' réponse' . ( $bb_n > 1 ? 's' : '' ) : 'Questions fréquentes';
$bb_ouv   = array_search( true, $bb_vu, true ); // première question visible ouverte (maquette)
?>
<section id="faq" class="ai-sec" aria-labelledby="ai-faq-titre">
	<div class="ai-sec__in ai-pile ai-pile--32">
		<div class="ai-themes" role="group" aria-label="Filtrer par thème">
			<?php foreach ( $bb_themes as $bb_id => list( $bb_lib, $bb_ico ) ) : ?>
				<?php $bb_nb = count( array_filter( $bb_faq, static fn( $f ) => $f['cat'] === $bb_id ) ); ?>
				<button type="button" class="ai-theme" aria-pressed="false" data-ai-theme="<?php echo esc_attr( $bb_id ); ?>">
					<svg aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" stroke-linejoin="miter"><path d="<?php echo esc_attr( $bb_ico ); ?>"></path></svg>
					<span><strong class="ai-theme__nom"><?php echo esc_html( $bb_lib ); ?></strong><span class="ai-theme__n"><?php echo esc_html( $bb_nb . ' questions' ); ?></span></span>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="ai-faq__tete">
			<h2 id="ai-faq-titre" class="ai-faq__titre" data-ai-titre><?php echo esc_html( $bb_titre ); ?></h2>
			<a href="<?php echo esc_url( bb_url( 'aide', 'faq' ) ); ?>" class="ai-faq__tout" data-ai-tout<?php echo '' === $bb_qn ? ' hidden' : ''; ?>>Toutes les questions</a>
		</div>
		<p class="bb-sr" aria-live="polite" data-ai-annonce></p>

		<div class="ai-faq__vide" data-ai-vide<?php echo $bb_n > 0 ? ' hidden' : ''; ?>>
			Aucune réponse pour « <span data-ai-vide-q><?php echo esc_html( $bb_q ); ?></span> ». <a href="#contact">Posez-nous la question →</a>
		</div>

		<div class="ai-faq__liste" id="ai-faq-liste">
			<?php foreach ( $bb_faq as $bb_i => $bb_f ) : ?>
				<?php $bb_open = $bb_i === $bb_ouv; ?>
				<div class="ai-q" data-ai-cat="<?php echo esc_attr( $bb_f['cat'] ); ?>"<?php echo $bb_open ? ' data-open' : ''; ?><?php echo $bb_vu[ $bb_i ] ? '' : ' hidden'; ?>>
					<h3 class="ai-q__h">
						<button type="button" class="ai-q__b" id="ai-q-<?php echo (int) $bb_i; ?>" aria-expanded="<?php echo $bb_open ? 'true' : 'false'; ?>" aria-controls="ai-r-<?php echo (int) $bb_i; ?>">
							<span class="ai-q__cat"><?php echo esc_html( $bb_themes[ $bb_f['cat'] ][0] ); ?></span>
							<span class="ai-q__t"><?php echo esc_html( $bb_f['q'] ); ?></span>
							<span class="ai-q__plus" aria-hidden="true">+</span>
						</button>
					</h3>
					<div class="ai-q__r" id="ai-r-<?php echo (int) $bb_i; ?>">
						<div><p><?php echo esc_html( $bb_f['r'] ); ?></p></div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
