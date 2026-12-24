<?php
/**
 * Guide d'achat et calculateur de puissance affichés sous la grille du rayon Poêles & cheminées.
 *
 * Rappel explicite : Bûche & bois vend et livre les appareils sur palette (France & Belgique),
 * sans prestation d'installation (pose et conduit par un artisan qualifié RGE Qualibois).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_poeles_catalogue = array();
foreach ( array(
	array( 'ps', 'Poêle scandinave acier 7–9 kW', 6, 9, 'Montée rapide · Étanche RE2020' ),
	array( 'pb', 'Poêle à bois fonte 8–10 kW', 7, 11, 'Fonte massive · Inertie thermique' ),
	array( 'pm', 'Poêle pierre ollaire 8–10 kW', 7, 11, 'Chaleur rayonnante jusqu’à 12 h' ),
	array( 'pu', 'Poêle suspendu design 7–9 kW', 6, 10, 'Acier aérien · Version murale ou 360°' ),
	array( 'pg', 'Poêle à granulés étanche 9–12 kW', 7, 13, 'Programmable · Autonomie 30 h' ),
	array( 'ic', 'Insert cheminée 10–12 kW', 9, 13, 'Foyer fermé · Bûches jusqu’à 50 cm' ),
	array( 'cb', 'Cuisinière fonte & four 9–11 kW', 8, 12, 'Chauffage + plaque & four bois' ),
) as list( $bb_cle, $bb_nom, $bb_min_kw, $bb_max_kw, $bb_atout ) ) {
	$bb_prod              = function_exists( 'wc_get_product' ) ? wc_get_product( bb_produit_id( $bb_cle ) ) : null;
	$bb_poeles_catalogue[] = array(
		'cle'   => $bb_cle,
		'nom'   => $bb_nom,
		'minKw' => $bb_min_kw,
		'maxKw' => $bb_max_kw,
		'atout' => $bb_atout,
		'prix'  => $bb_prod ? bb_a_partir( $bb_prod ) : '',
		'href'  => bb_url_produit( $bb_cle ),
	);
}

$bb_comparatif_types = array(
	array(
		'famille'     => 'Poêle scandinave acier',
		'chauffe'     => 'Très rapide',
		'inertie'     => 'Courte',
		'rendement'   => '80 – 81 %',
		'usage'       => 'Pièce de vie, maison récente RE2020',
		'combustible' => array( 'Bois extra sec', bb_url_produit( 'bes' ) ),
		'produit'     => array( 'Scandinave 7–9 kW', bb_url_produit( 'ps' ) ),
	),
	array(
		'famille'     => 'Poêle à bois fonte',
		'chauffe'     => 'Progressive',
		'inertie'     => 'Moyenne à longue',
		'rendement'   => '78 – 79 %',
		'usage'       => 'Chauffage principal ou appoint quotidien',
		'combustible' => array( 'Bois extra sec', bb_url_produit( 'bes' ) ),
		'produit'     => array( 'Fonte 8–10 kW', bb_url_produit( 'pb' ) ),
	),
	array(
		'famille'     => 'Poêle pierre ollaire',
		'chauffe'     => 'Modérée',
		'inertie'     => 'Longue (8 à 12 h)',
		'rendement'   => '82 – 83 %',
		'usage'       => 'Diffusion douce et continue sans surchauffe',
		'combustible' => array( 'Bois extra sec + nuit', bb_url_produit( 'bn' ) ),
		'produit'     => array( 'Pierre ollaire 8–10 kW', bb_url_produit( 'pm' ) ),
	),
	array(
		'famille'     => 'Poêle suspendu design',
		'chauffe'     => 'Rapide',
		'inertie'     => 'Courte',
		'rendement'   => '79 – 80 %',
		'usage'       => 'Séjour ouvert, sol dégagé',
		'combustible' => array( 'Bois extra sec 30 cm', bb_url_produit( 'bes' ) ),
		'produit'     => array( 'Suspendu 7–9 kW', bb_url_produit( 'pu' ) ),
	),
	array(
		'famille'     => 'Poêle à granulés étanche',
		'chauffe'     => 'Automatique',
		'inertie'     => 'Régulée au degré',
		'rendement'   => '90 – 91 %',
		'usage'       => 'Programmation hebdomadaire, autonomie 30 h',
		'combustible' => array( 'Granulés Premium', bb_url_produit( 'gp' ) ),
		'produit'     => array( 'Granulés 9–12 kW', bb_url_produit( 'pg' ) ),
	),
	array(
		'famille'     => 'Insert & cuisinière fonte',
		'chauffe'     => 'Progressive',
		'inertie'     => 'Longue',
		'rendement'   => '76 – 79 %',
		'usage'       => 'Fermer une cheminée ouverte ou cuisiner au bois',
		'combustible' => array( 'Bûches 40/50 cm · Confort', bb_url_produit( 'bc' ) ),
		'produit'     => array( 'Insert / Cuisinière', bb_url_produit( 'ic' ) ),
	),
);

$bb_faq_poeles = array(
	array(
		'Proposez-vous l’installation de l’appareil ?',
		'Non. Bûche & bois vend les appareils en ligne et assure la livraison sur palette sanglée devant chez vous. Nous ne réalisons ni la pose, ni le tubage, ni la création de conduit : confiez ces travaux à un artisan qualifié RGE Qualibois respectant les normes DTU 24.1 et 24.2.',
	),
	array(
		'Comment éviter de surdimensionner mon poêle à bois ?',
		'Ne cherchez pas le modèle le plus puissant : un appareil surdimensionné utilisé au ralenti brûle mal le bois, noircit vite la vitre et encrasse le conduit. Choisissez la puissance adaptée à votre volume et à votre isolation afin de faire tourner le foyer à son régime nominal.',
	),
	array(
		'Quel appareil choisir pour une maison récente (RE2020 / RT2012) ?',
		'Privilégiez un appareil étanche doté d’une buse d’arrivée d’air extérieur directe (comme notre Poêle scandinave acier ou notre Poêle à granulés étanche) et vérifiez que la puissance minimale convient à vos besoins réduits de chauffage.',
	),
	array(
		'Quels combustibles commander avec mon nouveau poêle ?',
		'Pour un appareil à bûches, choisissez notre Bois extra sec (< 15 % d’humidité) ou nos Bûches compressées en choisissant la longueur maximale acceptée par le foyer (30, 33, 40 ou 50 cm). Pour un poêle à granulés, utilisez nos Granulés Premium certifiés.',
	),
	array(
		'Comment se déroule la livraison et peut-on grouper avec du bois ?',
		'Chaque poêle est expédié protégé sur palette bois avec prise de rendez-vous 48 h avant. Vous pouvez ajouter 2 palettes de bois ou de granulés à votre panier : dès 3 palettes au total, la livraison est offerte avec une boîte d’allume-feux en cadeau.',
	),
);
?>
<section class="po-guide" aria-labelledby="po-guide-titre">
	<div class="po-avert">
		<span class="po-avert__badge">Vente appareil seul · Hors installation</span>
		<h2 id="po-guide-titre" class="po-avert__titre">Des appareils livrés sur palette chez vous — pose à confier à un pro RGE.</h2>
		<p class="po-avert__txt">Bûche &amp; bois assure la <strong>vente en ligne et la livraison</strong> de votre poêle, insert ou cuisinière en France métropolitaine et en Belgique. <strong>Nous ne réalisons pas l’installation :</strong> avant de commander, faites vérifier votre conduit et confiez le raccordement à un artisan qualifié RGE Qualibois (normes DTU 24.1 / 24.2).</p>
	</div>

	<div class="po-calc" data-bb-calc-poele data-po-catalogue="<?php echo esc_attr( wp_json_encode( $bb_poeles_catalogue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?>">
		<div class="po-calc__entete">
			<div>
				<span class="bb-label">Outil d’aide au choix</span>
				<h2 class="po-titre">Calculer la puissance idéale de votre poêle</h2>
			</div>
			<p class="po-calc__note">Estimez votre besoin en kW selon votre surface et votre isolation, puis comparez avec nos modèles.</p>
		</div>

		<div class="po-calc__grille">
			<div class="po-calc__ctrl">
				<div class="po-champ">
					<label for="po-surface">Surface à chauffer <strong data-po-surface-v>85 m²</strong></label>
					<input id="po-surface" type="range" min="30" max="200" step="5" value="85" data-po-surface aria-valuetext="85 mètres carrés">
					<div class="po-bornes" aria-hidden="true"><span>30 m²</span><span>115 m²</span><span>200 m²</span></div>
				</div>

				<fieldset class="po-fieldset">
					<legend>Hauteur sous plafond</legend>
					<div class="po-choix">
						<label><input type="radio" name="po_h" value="1" checked data-po-h><span>Standard (2,5 m)</span></label>
						<label><input type="radio" name="po_h" value="1.15" data-po-h><span>Haute (3,0 m)</span></label>
						<label><input type="radio" name="po_h" value="1.3" data-po-h><span>Cathédrale (3,5 m)</span></label>
					</div>
				</fieldset>

				<fieldset class="po-fieldset">
					<legend>Niveau d’isolation du logement</legend>
					<div class="po-choix">
						<label><input type="radio" name="po_iso" value="0.06" data-po-iso><span>Récente (RE2020 / RT2012)</span></label>
						<label><input type="radio" name="po_iso" value="0.085" checked data-po-iso><span>Correcte (1990 – 2012)</span></label>
						<label><input type="radio" name="po_iso" value="0.115" data-po-iso><span>Ancienne / peu isolée</span></label>
					</div>
				</fieldset>
			</div>

			<div class="po-calc__res" aria-live="polite" data-po-res>
				<span class="po-calc__k">Puissance indicative conseillée</span>
				<strong class="po-calc__kw" data-po-kw>7 à 8 kW</strong>
				<p class="po-calc__explication" data-po-msg>Pour 85 m² avec isolation correcte (2,5 m sous plafond). Règle d’or : préférez une puissance ajustée utilisée à plein régime plutôt qu’un appareil trop gros bridé au ralenti.</p>
				<span class="po-calc__sub">Modèles compatibles dans notre gamme :</span>
				<ul class="po-calc__recos" data-po-recos>
					<li><a href="<?php echo esc_url( bb_url_produit( 'ps' ) ); ?>"><span>Poêle scandinave acier 7–9 kW</span><strong>dès 1 450 €</strong></a></li>
					<li><a href="<?php echo esc_url( bb_url_produit( 'pb' ) ); ?>"><span>Poêle à bois fonte 8–10 kW</span><strong>dès 1 290 €</strong></a></li>
					<li><a href="<?php echo esc_url( bb_url_produit( 'pm' ) ); ?>"><span>Poêle pierre ollaire 8–10 kW</span><strong>dès 2 190 €</strong></a></li>
				</ul>
			</div>
		</div>
	</div>

	<div class="po-bloc">
		<span class="bb-label">Comparatif par famille</span>
		<h2 class="po-titre">Quel type d’appareil choisir pour votre logement ?</h2>
		<div class="po-table-wrap" role="region" aria-label="Tableau comparatif des types de poêles et cheminées" tabindex="0">
			<table class="po-table">
				<thead>
					<tr>
						<th scope="col">Type d’appareil</th>
						<th scope="col">Montée en chauffe</th>
						<th scope="col">Inertie</th>
						<th scope="col">Rendement</th>
						<th scope="col">Usage idéal</th>
						<th scope="col">Combustible</th>
						<th scope="col">Modèle</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $bb_comparatif_types as $bb_l ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $bb_l['famille'] ); ?></th>
							<td><?php echo esc_html( $bb_l['chauffe'] ); ?></td>
							<td><?php echo esc_html( $bb_l['inertie'] ); ?></td>
							<td><?php echo esc_html( $bb_l['rendement'] ); ?></td>
							<td><?php echo esc_html( $bb_l['usage'] ); ?></td>
							<td><a href="<?php echo esc_url( $bb_l['combustible'][1] ); ?>"><?php echo esc_html( $bb_l['combustible'][0] ); ?></a></td>
							<td><a class="po-table__voir" href="<?php echo esc_url( $bb_l['produit'][1] ); ?>"><?php echo esc_html( $bb_l['produit'][0] ); ?> →</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

	<div class="po-reperes">
		<article class="po-repere">
			<span class="po-repere__num">01</span>
			<h3>Juste puissance</h3>
			<p>Trop puissant, un foyer encrasse la vitre et gaspille du bois ; bien dimensionné, il offre un rendement maximal dès l’allumage.</p>
		</article>
		<article class="po-repere">
			<span class="po-repere__num">02</span>
			<h3>Flamme Verte 7★</h3>
			<p>Tous nos appareils atteignent 76 % à 91 % de rendement et répondent aux exigences européennes Ecodesign en vigueur.</p>
		</article>
		<article class="po-repere">
			<span class="po-repere__num">03</span>
			<h3>Prise d’air RE2020</h3>
			<p>En maison bien isolée ou équipée d’une VMC, choisissez un poêle étanche raccordable à une arrivée d’air extérieure.</p>
		</article>
		<article class="po-repere">
			<span class="po-repere__num">04</span>
			<h3>Livraison palette, pose RGE</h3>
			<p>Nous livrons l’appareil devant chez vous avec appel 48 h avant. La pose et le conduit relèvent d’un artisan RGE Qualibois.</p>
		</article>
	</div>

	<div class="po-faq">
		<span class="bb-label">Questions fréquentes</span>
		<h2 class="po-titre">Tout savoir avant de commander</h2>
		<div class="po-faq__liste">
			<?php foreach ( $bb_faq_poeles as list( $bb_q, $bb_r ) ) : ?>
				<details class="po-faq__item">
					<summary><span><?php echo esc_html( $bb_q ); ?></span><span class="po-faq__plus" aria-hidden="true">+</span></summary>
					<p><?php echo esc_html( $bb_r ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
