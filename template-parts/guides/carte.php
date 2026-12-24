<?php
/**
 * Carte de guide (grille de l'archive et « Autres guides »).
 *
 * Arguments : carte (bb_guide_carte()), titre (h2 | h3), cache (bool), sujet_cle (filtrage côté client).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_g      = $args['carte'];
$bb_balise = ( $args['titre'] ?? 'h2' ) === 'h3' ? 'h3' : 'h2';
?>
<a href="<?php echo esc_url( $bb_g['url'] ); ?>" class="gd-carte bb-fr bb-rv" data-gd-carte data-sujet="<?php echo esc_attr( $bb_g['theme']['slug'] ); ?>"<?php echo empty( $args['cache'] ) ? '' : ' hidden'; ?>>
	<div class="gd-carte__media"><span aria-hidden="true" class="bb-im <?php echo esc_attr( $bb_g['motif'] ); ?>"><?php echo bb_image_guide_balise( $bb_g['slug'], '', array( 'aria_hidden' => true, 'sizes' => '(max-width: 640px) 92vw, 420px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="gd-carte__theme"><?php echo esc_html( $bb_g['theme']['libelle'] ); ?></span></div>
	<div class="gd-carte__corps">
		<span class="gd-carte__min"><?php echo esc_html( $bb_g['min'] ); ?> min de lecture</span>
		<<?php echo esc_html( $bb_balise ); ?> class="gd-carte__titre"><?php echo esc_html( $bb_g['titre'] ); ?></<?php echo esc_html( $bb_balise ); ?>>
		<span class="gd-carte__chapo"><?php echo esc_html( $bb_g['chapo'] ); ?></span>
		<span class="gd-carte__lire">Lire le guide →</span>
	</div>
</a>
