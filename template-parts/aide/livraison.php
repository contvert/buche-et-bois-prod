<?php
/**
 * Aide : livraison & délais (grille des zones lue dans data/livraison.json), options, paiement, facture.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_zones  = bb_aide_zones();
$bb_cartes = array(
	array( 'OPTIONS', 'Confort · Rangement · Express', '+20 € chacune. Confort au chariot élévateur (offert dès 5 palettes). Rangement et express 24 h en zones 1 et 2.', '' ),
	array( 'PAIEMENT', 'Carte ou virement', 'CB avec 3D Secure 2.0, ou virement SEPA (24 à 48 h). SSL 256 bits, partenaires PCI-DSS, aucune donnée bancaire stockée.', '' ),
	array( 'FACTURE', 'Dans votre espace client', 'Facture électronique dès validation du paiement. Facture pro (SIRET, TVA) sur demande.', 'ai-info--orange' ),
);
?>
<section id="livraison" class="ai-sec ai-sec--papier" aria-labelledby="ai-liv-titre">
	<div class="ai-sec__in ai-pile ai-pile--32">
		<h2 id="ai-liv-titre" class="ai-h2 bb-rv">Livraison <span class="ai-rouge">&amp; délais</span></h2>
		<a href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>" class="bb-lien-fort ai-seul">Calculateur, options et tarifs détaillés →</a>
		<div class="ai-tableau bb-rv" tabindex="0" role="region" aria-labelledby="ai-liv-legende">
			<table>
				<caption id="ai-liv-legende" class="bb-sr">Tarifs et délais de livraison par zone</caption>
				<thead>
					<tr><th scope="col">Zone</th><th scope="col">1 palette</th><th scope="col">2 palettes</th><th scope="col">3 palettes et +</th><th scope="col">Sacs / colis seuls</th><th scope="col">Délai</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $bb_zones as $bb_z ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $bb_z['n'] ); ?></th>
							<td><?php echo esc_html( bb_eur( $bb_z['p1'] ) ); ?></td>
							<td><?php echo esc_html( bb_eur( $bb_z['p2'] ) ); ?></td>
							<td class="ai-offerte">Offerte + allume-feux</td>
							<td><?php echo esc_html( bb_eur( $bb_z['c'] ) ); ?></td>
							<td><?php echo esc_html( $bb_z['d'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="ai-infos">
			<?php foreach ( $bb_cartes as list( $bb_k, $bb_t, $bb_d, $bb_cl ) ) : ?>
				<div class="ai-info bb-rv <?php echo esc_attr( $bb_cl ); ?>">
					<span class="ai-info__k"><?php echo esc_html( $bb_k ); ?></span>
					<strong class="ai-info__t"><?php echo esc_html( $bb_t ); ?></strong>
					<span class="ai-info__d"><?php echo esc_html( $bb_d ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
