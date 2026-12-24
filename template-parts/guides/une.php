<?php
/**
 * Guide « À la une » (premier guide du filtre en cours).
 *
 * Arguments : carte (bb_guide_carte()), cache (bool).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_g = $args['carte'];
?>
<a href="<?php echo esc_url( $bb_g['url'] ); ?>" class="gd-une bb-fr" data-gd-une data-sujet="<?php echo esc_attr( $bb_g['theme']['slug'] ); ?>"<?php echo empty( $args['cache'] ) ? '' : ' hidden'; ?>>
	<div class="gd-une__media"><span aria-hidden="true" class="bb-im <?php echo esc_attr( $bb_g['motif'] ); ?>"><?php echo bb_image_guide_balise( $bb_g['slug'], '', array( 'aria_hidden' => true, 'eager' => true, 'sizes' => '(max-width: 640px) 92vw, 560px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="gd-une__badge">À la une</span></div>
	<div class="gd-une__corps">
		<span class="gd-une__meta"><?php echo esc_html( $bb_g['theme']['libelle'] ); ?> · <?php echo esc_html( $bb_g['min'] ); ?> min de lecture</span>
		<h2 class="gd-une__titre"><?php echo esc_html( $bb_g['titre'] ); ?></h2>
		<span class="gd-une__chapo"><?php echo esc_html( $bb_g['chapo'] ); ?></span>
		<span class="gd-une__lire">Lire le guide →</span>
	</div>
</a>
