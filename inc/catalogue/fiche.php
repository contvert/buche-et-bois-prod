<?php
/**
 * Fiche produit (ChantierCProduit.dc.html) : préparation des données.
 *
 * Textes et options : métadonnées importées de la maquette (data/fiches.json).
 * Prix : toujours ceux des variations WooCommerce. Le tableau « Tous les prix » est recalculé
 * à partir des prix réels avec les formules de la maquette.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prix unitaire affiché : écrit à deux décimales quand il y en a (« 137,5 € » → « 137,50 € »).
 */
function bb_prix_unitaire_propre( string $texte ): string {
	return (string) preg_replace( '/(\d),(\d)(?=\s*€)/u', '$1,${2}0', $texte );
}

/**
 * Nom d'affichage de la maquette (« Bûches Confort » plutôt que « Bûches Confort (jour & nuit) »).
 */
function bb_nom_court( WC_Product $produit ): string {
	$carte = (array) get_post_meta( $produit->get_id(), '_bb_carte', true );
	return ! empty( $carte['nom'] ) ? (string) $carte['nom'] : $produit->get_name();
}

/**
 * Économie au m³ entre deux volumes (formule de la maquette).
 */
function bb_economie_m3( float $p1, float $v1, float $p2, float $v2 ): string {
	return '−' . round( ( 1 - ( $p2 / $v2 ) / ( $p1 / $v1 ) ) * 100 ) . ' %';
}

/**
 * Toutes les données de la fiche d'un produit.
 */
function bb_fiche( WC_Product $produit ): array {
	$id   = $produit->get_id();
	$m    = static fn( string $cle, $defaut = '' ) => ( '' !== get_post_meta( $id, $cle, true ) ? get_post_meta( $id, $cle, true ) : $defaut );
	$cle  = (string) $m( '_bb_id' );
	$fam  = (string) $m( '_bb_famille' );

	// Options sur 1 ou 2 niveaux, avec prix, prix barré et stock réels.
	$axes = array();
	foreach ( (array) $m( '_bb_options', array() ) as $ai => $axe ) {
		$opts = array();
		foreach ( (array) $axe['opts'] as $o ) {
			$v      = ! empty( $o['id'] ) ? wc_get_product( (int) $o['id'] ) : null;
			$prix   = ( $v && $v->is_purchasable() && '' !== $v->get_price() ) ? (float) wc_get_price_including_tax( $v ) : null;
			$barre  = ( $v && null !== $prix ) ? bb_prix_barre( $v ) : null;
			$opts[] = array(
				'id'            => $v ? $v->get_id() : 0,
				'label'         => (string) $o['label'],
				'note'          => (string) ( $v ? get_post_meta( $v->get_id(), '_bb_note', true ) : $o['note'] ),
				'pal'           => $v ? bb_est_palette( $v ) : ! empty( $o['pal'] ),
				'unit'          => (string) ( $v ? get_post_meta( $v->get_id(), '_bb_unite', true ) : $o['unit'] ),
				'per'           => bb_prix_unitaire_propre( (string) ( $v ? get_post_meta( $v->get_id(), '_bb_prix_unitaire', true ) : $o['per'] ) ),
				'price'         => $prix,
				'regular_price' => $barre,
				'stock'         => $v ? $v->is_in_stock() : true,
				'stock_bas'     => ( $v && function_exists( 'bb_variation_stock_bas' ) ) ? bb_variation_stock_bas( $v ) : false,
				'tonnes'        => $v ? (float) get_post_meta( $v->get_id(), '_bb_tonnes', true ) : 0,
			);
		}
		$axes[] = array( 'k' => $axe['k'], 'label' => (string) $axe['label'], 'note' => (string) $axe['note'], 'opts' => $opts );
	}

	$detail_par_famille = array(
		'bois'      => 'detail-bois',
		'compresse' => 'detail-compresse',
		'granule'   => 'detail-granule',
		'poeles'    => 'detail-poele',
	);
	$detail_scene = $detail_par_famille[ $fam ] ?? '';

	$f = array(
		'id'         => $id,
		'cle'        => $cle,
		'sku'        => (string) $produit->get_sku(),
		'nom'        => bb_nom_court( $produit ),
		'n1'         => (string) $m( '_bb_titre_1', $produit->get_name() ),
		'n2'         => (string) $m( '_bb_titre_2' ),
		'catL'       => (string) $m( '_bb_rayon' ),
		'catHref'    => bb_url_rayon( $fam ),
		'desc'       => wp_strip_all_tags( $produit->get_short_description() ),
		'badge'      => (string) $m( '_bb_badge' ),
		'nouveau'    => function_exists( 'bb_marque_nouveau' ) ? bb_marque_nouveau( $produit ) : false,
		'tags'       => (array) $m( '_bb_etiquettes', array() ),
		'p3d'        => '',
		'tx'         => bb_texture( $produit ),
		'image'      => bb_image_produit( $cle, 'carte' ),
		'image_hd'   => bb_image_produit( $cle, 'full' ),
		'detail'     => $detail_scene ? bb_image_scene( $detail_scene, 'carte' ) : '',
		'detail_cle' => $detail_scene,
		'dim'        => 'bois' === $fam,
		'vrac'   => 'gv' === $cle,
		'noQty'  => (bool) $m( '_bb_sans_quantite', false ),
		'ax1'    => (string) $m( '_bb_axe_1' ),
		'ax2'    => (string) $m( '_bb_axe_2' ),
		'qw'     => (array) $m( '_bb_quantite_mot', array( 'lot', 'lots' ) ),
		'def'    => array_map( 'intval', (array) $m( '_bb_defaut', array( 0, 0 ) ) ),
		'a1'     => $axes,
		'whyA'   => (string) $m( '_bb_pourquoi_1' ),
		'whyB'   => (string) $m( '_bb_pourquoi_2' ),
		'points' => (array) $m( '_bb_points', array() ),
		'specs'  => (array) $m( '_bb_specs', array() ),
		'liv'    => (array) $m( '_bb_livraison', array( 't' => '', 'd' => '' ) ),
		'faq'    => (array) $m( '_bb_faq', array() ),
		'gridSel' => (array) $m( '_bb_grille_sel', array() ),
	);
	$f['grid'] = bb_fiche_grille( $f, (array) $m( '_bb_grille', array() ) );

	// Comparatif : liens vers les fiches voisines.
	$f['cmp'] = array();
	foreach ( (array) $m( '_bb_comparatif', array() ) as $c ) {
		$f['cmp'][] = array( 'k' => $c['k'], 'v' => $c['v'], 'd' => $c['d'], 'href' => bb_url_produit( $c['id'] ), 'cur' => $c['id'] === $cle );
	}

	// Ventes croisées : première option du premier niveau, prix réel.
	$f['xs'] = array();
	foreach ( (array) $m( '_bb_ventes_croisees', array() ) as $x ) {
		$px = wc_get_product( bb_produit_id( $x ) );
		if ( ! $px ) {
			continue;
		}
		$fx   = (array) get_post_meta( $px->get_id(), '_bb_options', true );
		$a0   = $fx[0] ?? array( 'label' => '', 'opts' => array() );
		$o0   = $a0['opts'][0] ?? array();
		$v0    = ! empty( $o0['id'] ) ? wc_get_product( (int) $o0['id'] ) : null;
		$prix  = ( $v0 && $v0->is_purchasable() && '' !== $v0->get_price() ) ? (float) wc_get_price_including_tax( $v0 ) : null;
		$barre = ( $v0 && null !== $prix ) ? bb_prix_barre( $v0 ) : null;
		$f['xs'][] = array(
			'n'     => bb_nom_court( $px ),
			'cle'   => $x,
			'href'  => (string) get_permalink( $px->get_id() ),
			'tx'    => 'bb-' . bb_texture( $px ),
			'image' => bb_image_produit( $x, 'carte' ),
			'p'     => null !== $prix ? bb_eur( $prix ) : 'Sur devis',
			'pb'    => null !== $barre ? bb_eur( $barre ) : '',
			'f'     => ( $a0['label'] ? $a0['label'] . ' · ' : '' ) . ( $o0['label'] ?? '' ),
			'id'    => $v0 ? $v0->get_id() : 0,
			'can'   => null !== $prix,
		);
	}

	// La gamme : toutes les fiches, prix d'appel réel.
	$f['gamme'] = array();
	foreach ( array_keys( BB_PRODUITS ) as $g ) {
		$pg = wc_get_product( bb_produit_id( $g ) );
		if ( $pg ) {
			$f['gamme'][] = array( 'name' => bb_nom_court( $pg ), 'from' => bb_a_partir( $pg ), 'href' => (string) get_permalink( $pg->get_id() ), 'cur' => $g === $cle );
		}
	}
	return $f;
}

/**
 * Tableau « Tous les prix » recalculé avec les prix réels (formules de la maquette).
 *
 * @param array $f      Fiche.
 * @param array $grille Grille de la maquette (en-têtes repris tels quels).
 * @return array{heads:string[],rows:array}|null
 */
function bb_fiche_grille( array $f, array $grille ): ?array {
	if ( ! $grille ) {
		return null;
	}
	$heads = (array) ( $grille['heads'] ?? array() );
	$rows  = array();
	$prix  = static function ( $o ) {
		if ( null === $o['price'] ) {
			return '[PRIX]';
		}
		if ( ! empty( $o['regular_price'] ) && (float) $o['regular_price'] > (float) $o['price'] ) {
			return array( 'barre' => bb_eur( (float) $o['regular_price'] ), 'prix' => bb_eur( (float) $o['price'] ) );
		}
		return bb_eur( (float) $o['price'] );
	};

	if ( 'bes' === $f['cle'] ) {
		// Longueur | 1,3 m³ | 2 m³ | Économie au m³
		foreach ( $f['a1'] as $a ) {
			$o13    = $a['opts'][0] ?? null;
			$o20    = $a['opts'][1] ?? null;
			$rows[] = array( $a['label'], $o13 ? $prix( $o13 ) : '—', $o20 ? $prix( $o20 ) : '—', ( $o13 && $o20 && $o13['price'] && $o20['price'] ) ? bb_economie_m3( $o13['price'], 1.3, $o20['price'], 2 ) : '—' );
		}
	} elseif ( 'bs' === $f['cle'] ) {
		// Longueur | Format | Prix TTC | Prix au m³
		foreach ( $f['a1'] as $a ) {
			foreach ( $a['opts'] as $o ) {
				$rows[] = array( $a['label'], $o['label'], $prix( $o ), trim( str_replace( '/ m³', '', $o['per'] ) ) );
			}
		}
	} elseif ( $f['vrac'] ) {
		// Quantité | Prix TTC | Prix / tonne | Livraison
		$heads = array( 'Quantité', 'Prix TTC', 'Prix / tonne', 'Livraison' );
		foreach ( $f['a1'][0]['opts'] as $o ) {
			$rows[] = array( $o['label'], $prix( $o ), $o['per'] ? $o['per'] : '—', '20 €' );
		}
	} else {
		// Format | Prix TTC | Prix unitaire | Envoi
		foreach ( $f['a1'][0]['opts'] as $o ) {
			$rows[] = array( $o['label'], $prix( $o ), $o['per'] ? $o['per'] : '—', $o['pal'] ? 'Palette' : 'Colis' );
		}
	}
	return array( 'heads' => $heads, 'rows' => $rows );
}

/* Feuilles de style et module de la fiche produit. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! ( function_exists( 'is_product' ) && is_product() ) ) {
			return;
		}
		bb_style( 'fiche', 'fiche.css', array( 'bb-composants' ) );
		bb_module( 'fiche', 'fiche.js' );
	}
);
