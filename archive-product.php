<?php
/**
 * Catalogue WooCommerce : boutique, rayons, appareils, recherche (ChantierCCatalogue.dc.html).
 *
 * Rendu serveur complet avec les filtres de l'adresse ; catalogue.js filtre et trie ensuite sans recharger.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_ctx     = bb_catalogue_contexte();
$bb_filtres = bb_catalogue_filtres();
$bb_cartes  = bb_catalogue_cartes();
$bb_visible = array_filter( $bb_cartes, static fn( $c ) => bb_catalogue_passe( $c, $bb_ctx ) );

// Tri initial (même règle que la maquette : sans prix en dernier).
$bb_min = static fn( $c ) => null === $c['min'] ? 1e9 : $c['min'];
if ( 'asc' === $bb_ctx['tri'] ) {
	usort( $bb_cartes, static fn( $a, $b ) => $bb_min( $a ) <=> $bb_min( $b ) );
} elseif ( 'desc' === $bb_ctx['tri'] ) {
	usort( $bb_cartes, static fn( $a, $b ) => ( 1e9 === $bb_min( $b ) ? -1 : $bb_min( $b ) ) <=> ( 1e9 === $bb_min( $a ) ? -1 : $bb_min( $a ) ) );
}

// Étiquettes des filtres actifs.
$bb_etiquettes = array();
foreach ( array( 'cats' => 'cats', 'app' => 'apps', 'cond' => 'conds' ) as $bb_g => $bb_lib ) {
	foreach ( $bb_ctx[ $bb_g ] as $bb_v ) {
		$bb_etiquettes[] = $bb_filtres[ $bb_lib ][ $bb_v ];
	}
}
if ( $bb_ctx['max'] < 3000 ) {
	$bb_etiquettes[] = '≤ ' . $bb_ctx['max'] . ' €';
}
$bb_que_poeles = array( 'poeles' ) === $bb_ctx['cats'];

get_header();
?>
<section class="bb-sec">
	<div class="cat-tete">
		<nav aria-label="Fil d'Ariane" class="cat-ariane">
			<?php foreach ( $bb_ctx['ariane'] as $bb_i => list( $bb_l, $bb_h ) ) : ?>
				<?php if ( $bb_i ) : ?><span aria-hidden="true">/</span><?php endif; ?>
				<?php if ( $bb_h ) : ?>
					<a href="<?php echo esc_url( $bb_h ); ?>"><?php echo esc_html( $bb_l ); ?></a>
				<?php else : ?>
					<span aria-current="page"><?php echo esc_html( $bb_l ); ?></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<div class="cat-tete__ligne">
			<h1 class="cat-titre"><span class="cat-anim" data-bb-titre><?php echo esc_html( $bb_ctx['titre'] ); ?></span></h1>
			<p class="cat-intro">
				<?php if ( $bb_ctx['recherche'] ) : ?>
					<?php echo esc_html( sprintf( 'Résultats pour « %s ».', $bb_ctx['recherche'] ) ); ?>
				<?php elseif ( $bb_que_poeles ) : ?>
					Poêles à bois fonte, scandinaves acier, pierre ollaire, suspendus, granulés étanches, inserts et cuisinières — livrés sur palette en France &amp; Belgique. Vente appareil seul (nous ne réalisons pas l’installation).
				<?php else : ?>
					Prix TTC, formats visibles, ajout direct au panier. Livraison calculée selon votre code postal, offerte dès 3 palettes.
				<?php endif; ?>
			</p>
		</div>
	</div>
</section>

<section class="cat-corps" data-bb-catalogue>
	<button type="button" class="cat-filtrer bb-m-show" aria-expanded="false" aria-controls="cat-filtres" data-bb-filtrer><?php echo esc_html( 'Filtrer' . ( $bb_etiquettes ? ' (' . count( $bb_etiquettes ) . ')' : '' ) ); ?></button>

	<aside id="cat-filtres" aria-label="Filtres" class="cat-filtres bb-stk bb-m-hide" data-bb-filtres>
		<div class="cat-filtres__tete"><span>Filtrer</span><button type="button" data-bb-reset>Tout effacer</button></div>
		<?php
		$bb_groupes = array(
			array( 'Catégorie', 'cats', 'cats' ),
			array( 'Votre appareil', 'app', 'apps' ),
			array( 'Conditionnement', 'cond', 'conds' ),
		);
		foreach ( $bb_groupes as list( $bb_titre, $bb_cle, $bb_lib ) ) :
			?>
			<fieldset class="cat-groupe">
				<legend><?php echo esc_html( $bb_titre ); ?></legend>
				<?php
				foreach ( $bb_filtres[ $bb_lib ] as $bb_v => $bb_label ) :
					$bb_n = count(
						array_filter(
							$bb_cartes,
							static fn( $c ) => bb_catalogue_passe( $c, $bb_ctx, $bb_cle ) && ( 'cats' === $bb_cle ? $c['cat'] === $bb_v : in_array( $bb_v, $c[ $bb_cle ], true ) )
						)
					);
					?>
					<label class="cat-ck">
						<input type="checkbox" value="<?php echo esc_attr( $bb_v ); ?>" data-bb-groupe="<?php echo esc_attr( $bb_cle ); ?>"<?php checked( in_array( $bb_v, $bb_ctx[ $bb_cle ], true ) ); ?>>
						<span class="cat-ck__l"><?php echo esc_html( $bb_label ); ?></span><span class="cat-ck__n" data-bb-compte="<?php echo esc_attr( $bb_cle . ':' . $bb_v ); ?>"><?php echo (int) $bb_n; ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php endforeach; ?>
		<div class="cat-budget">
			<label for="budget">Budget max <span data-bb-budget-l><?php echo esc_html( $bb_ctx['max'] >= 3000 ? 'Sans limite' : $bb_ctx['max'] . ' €' ); ?></span></label>
			<input id="budget" type="range" min="50" max="3000" step="50" value="<?php echo (int) $bb_ctx['max']; ?>" data-bb-budget aria-valuetext="<?php echo esc_attr( $bb_ctx['max'] >= 3000 ? 'Sans limite' : $bb_ctx['max'] . ' euros' ); ?>">
		</div>
	</aside>

	<div class="cat-resultats">
		<div class="cat-barre">
			<div class="cat-barre__g">
				<span class="cat-compte" aria-live="polite" data-bb-nb><?php echo (int) count( $bb_visible ); ?> produits</span>
				<span class="cat-etiquettes" data-bb-etiquettes>
					<?php foreach ( $bb_etiquettes as $bb_e ) : ?>
						<button type="button" class="cat-etiquette" aria-label="<?php echo esc_attr( 'Retirer le filtre ' . $bb_e ); ?>"><?php echo esc_html( $bb_e ); ?> <span aria-hidden="true">×</span></button>
					<?php endforeach; ?>
				</span>
			</div>
			<div role="group" aria-label="Trier" class="cat-tri bb-m-scroll">
				<?php foreach ( array( 'rel' => 'Pertinence', 'asc' => 'Prix croissant', 'desc' => 'Prix décroissant' ) as $bb_t => $bb_l ) : ?>
					<button type="button" aria-pressed="<?php echo $bb_t === $bb_ctx['tri'] ? 'true' : 'false'; ?>" data-bb-tri="<?php echo esc_attr( $bb_t ); ?>"><?php echo esc_html( $bb_l ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="cat-vide" data-bb-vide<?php echo $bb_visible ? ' hidden' : ''; ?>>
			<span class="cat-vide__t" data-bb-vide-t>Aucun produit</span>
			<p data-bb-vide-d>Aucun produit ne correspond à ces filtres. Élargissez votre budget ou retirez un filtre.</p>
			<button type="button" class="bb-hb cat-vide__btn" data-bb-reset>Réinitialiser les filtres</button>
		</div>

		<div class="cat-grille" data-bb-grille>
			<?php
			foreach ( $bb_cartes as $bb_i => $bb_c ) {
				get_template_part(
					'template-parts/catalogue/carte',
					null,
					array(
						'carte'   => $bb_c,
						'visible' => bb_catalogue_passe( $bb_c, $bb_ctx ),
						'rang'    => $bb_i,
					)
				);
			}
			?>
		</div>
	</div>

	<script type="application/json" data-bb-catalogue-donnees><?php echo wp_json_encode( array( 'cartes' => array_values( $bb_cartes ), 'ctx' => $bb_ctx, 'filtres' => $bb_filtres, 'contact' => bb_url( 'contact' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</section>

<?php
if ( $bb_que_poeles ) {
	get_template_part( 'template-parts/catalogue/guide-poeles' );
}
get_template_part( 'template-parts/catalogue/apercu' );
?>
<?php
get_footer();
