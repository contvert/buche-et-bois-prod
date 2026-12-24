<?php
/**
 * Palette 3D en CSS (Palette3D.dc.html / composants/palette-3d.html).
 *
 * Arguments (get_template_part( …, null, $args )) :
 *   produit   : bois | compresse | granule
 *   theme     : light | dark (couleur de l'ombre et des commandes)
 *   taille    : facteur d'échelle (1 par défaut)
 *   controles : bool, boutons « Pivoter » + « Glissez pour pivoter »
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_produit   = in_array( $args['produit'] ?? 'bois', array( 'bois', 'compresse', 'granule' ), true ) ? $args['produit'] : 'bois';
$bb_theme     = 'dark' === ( $args['theme'] ?? 'dark' ) ? 'dark' : 'light';
$bb_taille    = (float) ( $args['taille'] ?? 1 );
$bb_controles = ! empty( $args['controles'] );
$bb_libelles  = array(
	'bois'      => 'Palette de bûches de bois sec en 3D',
	'compresse' => 'Palette de bûches compressées en 3D',
	'granule'   => 'Palette de sacs de granulés en 3D',
);
?>
<div class="p3 p3--<?php echo esc_attr( $bb_theme ); ?>" data-bb-p3 data-produit="<?php echo esc_attr( $bb_produit ); ?>" data-taille="<?php echo esc_attr( (string) $bb_taille ); ?>">
	<div class="p3__ombre" aria-hidden="true"></div>
	<div class="p3__scene">
		<div class="p3__pop">
			<div class="p3__obj" role="img" aria-label="<?php echo esc_attr( $bb_libelles[ $bb_produit ] ); ?>">
				<div class="f avant bout"></div><div class="f arriere bout"></div>
				<div class="f droite cote ombre"></div><div class="f gauche cote ombre"></div>
				<div class="f dessus"><i></i></div>
				<div class="f pal avant"></div><div class="f pal arriere"></div>
				<div class="f pal droite ombre"></div><div class="f pal gauche ombre"></div>
			</div>
		</div>
	</div>
	<?php if ( $bb_controles ) : ?>
		<div class="p3__ctrl">
			<button type="button" data-rot="-60" aria-label="Pivoter vers la gauche"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M15 6l-6 6 6 6"></path></svg></button>
			<span class="p3__aide"><svg class="p3__main" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 11V5a1.5 1.5 0 0 1 3 0v5M12 10V4a1.5 1.5 0 0 1 3 0v6M15 10V6a1.5 1.5 0 0 1 3 0v7a7 7 0 0 1-7 7h-.5A6.5 6.5 0 0 1 5 15l-1.4-3a1.4 1.4 0 0 1 2.4-1.4L9 13"></path></svg>Glissez pour pivoter</span>
			<button type="button" data-rot="60" aria-label="Pivoter vers la droite"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M9 6l6 6-6 6"></path></svg></button>
		</div>
	<?php endif; ?>
</div>
