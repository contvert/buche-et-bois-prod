<?php
/**
 * Livraison : en-tête (fil d'Ariane, titre) et chiffres clés.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r     = bb_livraison_page_regles();
$bb_tarif = bb_eur( $bb_r['tarif'] );
$bb_cles  = array(
	array( $bb_tarif, 'Tarif unique partout en France métropolitaine (hors Corse) & Belgique.' ),
	array( '3 à 5 jours', 'Délai garanti maximum pour toute commande.' ),
	array( 'RDV tel.', 'Prise de rendez-vous téléphonique avant livraison.' ),
	array( 'Garanti', 'Satisfait ou remboursé · Paiement 3D Secure.' ),
);
?>
<section class="lv-sec lv-hero">
	<div class="lv-hero__in">
		<nav aria-label="Fil d'Ariane" class="lv-ariane"><a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Livraison</span></nav>
		<div class="lv-hero__bas">
			<h1 class="lv-h1"><span class="lv-h1__ligne"><span>Livraison unique :</span></span><span class="lv-h1__ligne"><span class="lv-h1__rouge"><?php echo esc_html( $bb_tarif ); ?> partout.</span></span></h1>
			<p class="lv-hero__txt">Bois de chauffage, bûches compressées, granulés et poêles livrés partout en France métropolitaine (hors Corse) et en Belgique en <strong>3 à 5 jours maximum</strong> (tarif fixe unique, sans surprise).</p>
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
