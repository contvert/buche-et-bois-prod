<?php
/**
 * Livraison : grille des tarifs par zone et options (générées depuis data/livraison.json et le calcul partagé).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r      = bb_livraison_page_regles();
$bb_zones  = bb_livraison_page_zones();
$bb_cartes = bb_livraison_page_options();
?>
<section id="tarifs" class="lv-sec lv-sec--blanc">
	<div class="lv-pile lv-pile--28">
		<h2 class="bb-h2 bb-rv">Tarifs par zone</h2>
		<div class="lv-table-defil" role="region" aria-label="Tarifs par zone" tabindex="0">
			<table class="lv-tarifs">
				<thead>
					<tr><th scope="col">Zone</th><th scope="col">1 palette</th><th scope="col">2 palettes</th><th scope="col"><?php echo (int) $bb_r['offerte']; ?> palettes et +</th><th scope="col">Colis seuls</th><th scope="col">Délai de la zone</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $bb_zones as $bb_num => $bb_z ) : ?>
						<tr data-lv-zone="<?php echo (int) $bb_num; ?>">
							<th scope="row"><strong><?php echo esc_html( $bb_z['n'] ); ?></strong><span><?php echo esc_html( $bb_z['name'] ); ?></span></th>
							<td><?php echo esc_html( bb_eur( $bb_z['p1'] ) ); ?></td>
							<td><?php echo esc_html( bb_eur( $bb_z['p2'] ) ); ?></td>
							<td class="lv-tarifs__offerte">Offerte</td>
							<td><?php echo esc_html( bb_eur( $bb_z['c'] ) ); ?></td>
							<td class="lv-tarifs__delai"><?php echo esc_html( $bb_z['delay'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="lv-note"><?php echo esc_html( $bb_r['proches'] ); ?> : communes listées autour de notre dépôt (zone confirmée par téléphone). Zone 3 : départements <?php echo esc_html( $bb_r['departements'] ); ?>. Zone 4 : le reste de la France métropolitaine et la Belgique. La Corse n'est pas desservie. Dès <?php echo (int) $bb_r['offerte']; ?> palettes, la livraison est offerte avec une boîte d'allume-feux.</p>
	</div>
</section>

<section id="options" class="lv-sec">
	<div class="lv-pile lv-pile--32">
		<h2 class="bb-h2 bb-rv">Les options</h2>
		<div class="lv-options">
			<?php foreach ( $bb_cartes as $bb_cle => $bb_o ) : ?>
				<div class="lv-option bb-rv bb-hb<?php echo 'express' === $bb_cle ? ' lv-option--orange' : ''; ?>">
					<span class="lv-option__k"><?php echo esc_html( $bb_o['k'] ); ?></span>
					<h3 class="lv-option__t"><?php echo esc_html( $bb_o['carte_t'] ); ?></h3>
					<strong class="lv-option__p"><?php echo esc_html( $bb_o['carte_p'] ); ?></strong>
					<p class="lv-option__d"><?php echo esc_html( $bb_o['carte_d'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
