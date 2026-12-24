<?php
/**
 * Livraison : en-tête (fil d'Ariane, titre) et chiffres clés.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r    = bb_livraison_page_regles();
$bb_max  = bb_eur( $bb_r['max'] );
$bb_cles = array(
	array( $bb_r['offerte'] . ' palettes', "Livraison offerte + 1 boîte d'allume-feux offerte." ),
	array( $bb_max . ' max', "Le prix d'une livraison palette, où que vous soyez." ),
	array( '48 h avant', 'On vous appelle pour fixer le créneau.' ),
	array( 'FR + BE', 'France métropolitaine (hors Corse) et Belgique.' ),
);
?>
<section class="lv-sec lv-hero">
	<div class="lv-hero__in">
		<nav aria-label="Fil d'Ariane" class="lv-ariane"><a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Livraison</span></nav>
		<div class="lv-hero__bas">
			<h1 class="lv-h1"><span class="lv-h1__ligne"><span>Livré chez vous,</span></span><span class="lv-h1__ligne"><span class="lv-h1__rouge">jamais plus de <?php echo esc_html( $bb_max ); ?>.</span></span></h1>
			<p class="lv-hero__txt">Bois, bûches compressées et granulés livrés partout en France métropolitaine (hors Corse) et en Belgique. Offerte dès <?php echo (int) $bb_r['offerte']; ?> palettes.</p>
		</div>
	</div>
</section>

<section class="lv-sec lv-cles bb-sur-sombre" aria-label="Chiffres clés">
	<div class="lv-cles__in">
		<?php foreach ( $bb_cles as list( $bb_v, $bb_d ) ) : ?>
			<div class="lv-cle"><strong><?php echo esc_html( $bb_v ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></div>
		<?php endforeach; ?>
	</div>
</section>
