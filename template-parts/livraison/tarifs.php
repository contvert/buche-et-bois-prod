<?php
/**
 * Livraison : tarif unique et option confort.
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
		<h2 class="bb-h2 bb-rv">Tarif unique partout</h2>
		<div class="lv-table-defil" role="region" aria-label="Tarif unique de livraison" tabindex="0">
			<table class="lv-tarifs">
				<thead>
					<tr><th scope="col">Zone desservie</th><th scope="col">Tarif unique TTC</th><th scope="col">Délai garanti</th><th scope="col">Rendez-vous</th></tr>
				</thead>
				<tbody>
					<?php foreach ( $bb_zones as $bb_num => $bb_z ) : ?>
						<tr data-lv-zone="<?php echo (int) $bb_num; ?>">
							<th scope="row"><strong><?php echo esc_html( $bb_z['n'] ); ?></strong><span><?php echo esc_html( $bb_z['name'] ); ?></span></th>
							<td><strong><?php echo esc_html( bb_eur( $bb_z['p1'] ) ); ?></strong></td>
							<td class="lv-tarifs__delai"><?php echo esc_html( $bb_z['delay'] ); ?></td>
							<td>Prise de RDV téléphonique avant livraison</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<p class="lv-note">Tarif fixe unique de <?php echo esc_html( bb_eur( $bb_r['tarif'] ) ); ?> partout en France métropolitaine (hors Corse) et en Belgique, quelle que soit la quantité commandée (palettes, sacs, colis ou vrac). La Corse et l'outre-mer ne sont pas desservis.</p>
	</div>
</section>

<section id="options" class="lv-sec">
	<div class="lv-pile lv-pile--32">
		<h2 class="bb-h2 bb-rv">Option disponible</h2>
		<div class="lv-options">
			<?php foreach ( $bb_cartes as $bb_cle => $bb_o ) : ?>
				<div class="lv-option bb-rv bb-hb">
					<span class="lv-option__k"><?php echo esc_html( $bb_o['k'] ); ?></span>
					<h3 class="lv-option__t"><?php echo esc_html( $bb_o['carte_t'] ); ?></h3>
					<strong class="lv-option__p"><?php echo esc_html( $bb_o['carte_p'] ); ?></strong>
					<p class="lv-option__d"><?php echo esc_html( $bb_o['carte_d'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
