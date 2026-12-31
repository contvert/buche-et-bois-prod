<?php
/**
 * Aide : livraison & délais (tarif unique 20 € partout, livré en 3 à 5 jours max), paiement, garantie.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_zones  = bb_aide_zones();
$bb_cartes = array(
	array( 'OPTION', 'Livraison confort · +20 €', 'Chariot élévateur pour déposer votre palette jusqu’à ~15 m en cas d’accès difficile.', '' ),
	array( 'PAIEMENT', '3D Secure · CB, Wallets & SEPA', 'CB (Stripe 3D Secure), Apple Pay, Google Pay, PayPal, 3x / 4x sans frais (selon disponibilité) et virement SEPA.', '' ),
	array( 'GARANTIE', 'Satisfait ou remboursé', 'Prise de RDV téléphonique avant livraison et garantie Satisfait ou remboursé à la réception.', 'ai-info--orange' ),
);
?>
<section id="livraison" class="ai-sec ai-sec--papier" aria-labelledby="ai-liv-titre">
	<div class="ai-sec__in ai-pile ai-pile--32">
		<h2 id="ai-liv-titre" class="ai-h2 bb-rv">Livraison <span class="ai-rouge">&amp; délais</span></h2>
		<a href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>" class="bb-lien-fort ai-seul">Tout sur la livraison →</a>
		<div class="ai-tableau bb-rv" tabindex="0" role="region" aria-labelledby="ai-liv-legende">
			<table>
				<caption id="ai-liv-legende" class="bb-sr">Tarif unique et délai garanti de livraison</caption>
				<thead>
					<tr><th scope="col">Zone desservie</th><th scope="col">Tarif unique TTC</th><th scope="col">Délai garanti</th><th scope="col">Rendez-vous</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $bb_zones as $bb_z ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $bb_z['n'] ); ?></th>
							<td><strong><?php echo esc_html( bb_eur( $bb_z['p1'] ) ); ?></strong></td>
							<td><strong><?php echo esc_html( $bb_z['d'] ); ?></strong></td>
							<td>Prise de RDV téléphonique avant livraison</td>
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
