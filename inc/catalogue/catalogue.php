<?php
/**
 * Catalogue (ChantierCCatalogue.dc.html) : données des cartes, contexte de page, filtres.
 *
 * Rendu serveur complet (référencement, premier affichage, fonctionne sans JS), puis le module
 * catalogue.js filtre, trie et rafraîchit les prix à partir de la Store API (page en cache incluse).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Libellés des filtres (maquette) : catégories, appareils, conditionnements.
 */
function bb_catalogue_filtres(): array {
	$f = bb_donnees( 'catalogue' )['filtres'] ?? array();
	return array(
		'cats'  => array_column( (array) ( $f['cats'] ?? array() ), 1, 0 ),
		'apps'  => array_column( (array) ( $f['apps'] ?? array() ), 1, 0 ),
		'conds' => array_column( (array) ( $f['conds'] ?? array() ), 1, 0 ),
	);
}

/**
 * Données d'une carte du catalogue (textes de la maquette, prix réels).
 */
function bb_carte( WC_Product $produit ): array {
	$carte   = (array) get_post_meta( $produit->get_id(), '_bb_carte', true );
	$famille = (string) get_post_meta( $produit->get_id(), '_bb_famille', true );
	$formats = array();
	foreach ( (array) ( $carte['formats'] ?? array() ) as $f ) {
		$v = wc_get_product( (int) $f['id'] );
		if ( $v && $v->is_purchasable() && '' !== $v->get_price() ) {
			$formats[] = array(
				'id'         => $v->get_id(),
				'libelle'    => (string) $f['libelle'],
				'prix'       => (float) wc_get_price_including_tax( $v ),
				'prix_barre' => bb_prix_barre( $v ),
				'palette'    => bb_est_palette( $v ),
			);
		}
	}
	$prix_min = $formats ? min( array_column( $formats, 'prix' ) ) : null;
	$cle      = bb_produit_cle( $produit );
	return array(
		'id'       => $produit->get_id(),
		'cle'      => $cle,
		'nom'      => (string) ( $carte['nom'] ?? $produit->get_name() ),
		'href'     => (string) get_permalink( $produit->get_id() ),
		'cat'      => $famille,
		'catL'     => bb_catalogue_filtres()['cats'][ $famille ] ?? '',
		'tx'       => 'bb-' . bb_texture( $produit ),
		'image'    => bb_image_produit( $cle, 'carte' ),
		'image_hd' => bb_image_produit( $cle, 'full' ),
		'p3'       => (string) ( $carte['p3'] ?? '' ),
		'icon'    => (string) ( $carte['icon'] ?? '' ),
		'badge'   => (string) ( $carte['badge'] ?? '' ),
		'desc'    => (string) ( $carte['desc'] ?? $produit->get_short_description() ),
		'specs'   => array_values( (array) ( $carte['specs'] ?? array() ) ),
		'app'     => array_values( (array) ( $carte['app'] ?? array() ) ),
		'cond'    => array_values( (array) ( $carte['cond'] ?? array() ) ),
		'rel'       => (int) ( $carte['rel'] ?? $produit->get_menu_order() ),
		'nouveau'   => function_exists( 'bb_marque_nouveau' ) ? bb_marque_nouveau( $produit ) : false,
		'stock_bas' => function_exists( 'bb_marque_stock_bas' ) ? bb_marque_stock_bas( $produit ) : false,
		'palette'   => function_exists( 'bb_marque_livraison_offerte' ) ? bb_marque_livraison_offerte( $produit ) : false,
		'formats'   => $formats,
		'min'       => $prix_min,
	);
}

/**
 * Toutes les cartes du catalogue, dans l'ordre de pertinence de la maquette.
 *
 * @return array[]
 */
function bb_catalogue_cartes(): array {
	$produits = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => -1,
			'type'   => array( 'simple', 'variable' ),
		)
	);
	$cartes = array_map( 'bb_carte', $produits );
	usort( $cartes, static fn( $a, $b ) => $a['rel'] <=> $b['rel'] );
	return $cartes;
}

/**
 * Contexte de la page : titre, rayon présélectionné, restriction (recherche, sous-catégorie), fil d'Ariane.
 */
function bb_catalogue_contexte(): array {
	$ctx = array(
		'titre'     => 'Catalogue',
		'cats'      => array(),
		'restreint' => null,
		'ariane'    => array( array( 'Accueil', bb_url( 'accueil' ) ), array( 'Catalogue', '' ) ),
		'recherche' => '',
	);
	$filtres = bb_catalogue_filtres();

	if ( is_product_category() ) {
		$terme    = get_queried_object();
		$ancetres = get_ancestors( $terme->term_id, 'product_cat' );
		$haut     = $ancetres ? get_term( (int) end( $ancetres ), 'product_cat' ) : $terme;
		$fam      = array_search( $haut->slug, BB_RAYONS, true );
		if ( $fam ) {
			$ctx['cats'] = array( $fam );
		}
		$ctx['titre']     = $fam && ! $terme->parent ? $filtres['cats'][ $fam ] : $terme->name;
		$ctx['ariane']    = array( array( 'Accueil', bb_url( 'accueil' ) ), array( 'Catalogue', bb_url( 'catalogue' ) ), array( $ctx['titre'], '' ) );
		if ( $terme->parent ) {
			$ctx['restreint'] = bb_ids_requete_principale();
		}
	} elseif ( is_product_tag() ) {
		$terme            = get_queried_object();
		$ctx['titre']     = $terme->name;
		$ctx['restreint'] = bb_ids_requete_principale();
		$ctx['ariane']    = array( array( 'Accueil', bb_url( 'accueil' ) ), array( 'Catalogue', bb_url( 'catalogue' ) ), array( $terme->name, '' ) );
	} elseif ( is_search() ) {
		$ctx['recherche'] = get_search_query();
		$ctx['titre']     = 'Recherche';
		$ctx['restreint'] = bb_ids_requete_principale();
		$ctx['ariane']    = array( array( 'Accueil', bb_url( 'accueil' ) ), array( 'Catalogue', bb_url( 'catalogue' ) ), array( 'Recherche', '' ) );
	}

	// Filtres passés dans l'adresse (?rayon=bois&appareil=poele&cond=palette&max=200&tri=asc).
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture seule de filtres d'affichage.
	$liste = static fn( string $cle, array $permis ): array => array_values( array_intersect( array_map( 'sanitize_key', explode( ',', (string) wp_unslash( $_GET[ $cle ] ?? '' ) ) ), $permis ) );
	if ( ! $ctx['cats'] ) {
		$ctx['cats'] = $liste( 'rayon', array_keys( $filtres['cats'] ) );
	}
	$ctx['app']  = $liste( 'appareil', array_keys( $filtres['apps'] ) );
	$ctx['cond'] = $liste( 'cond', array_keys( $filtres['conds'] ) );
	$max         = isset( $_GET['max'] ) ? (int) $_GET['max'] : 3000;
	$ctx['max']  = max( 50, min( 3000, (int) ( round( $max / 50 ) * 50 ) ) );
	$tri         = sanitize_key( (string) wp_unslash( $_GET['tri'] ?? 'rel' ) );
	$ctx['tri']  = in_array( $tri, array( 'rel', 'asc', 'desc' ), true ) ? $tri : 'rel';
	// phpcs:enable
	return $ctx;
}

/**
 * Identifiants de produits de la requête principale (recherche, sous-catégorie, appareil).
 *
 * @return int[]
 */
function bb_ids_requete_principale(): array {
	global $wp_query;
	$q = new WP_Query( array_merge( $wp_query->query_vars, array( 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) ) );
	return array_map( 'intval', $q->posts );
}

/**
 * Le produit passe-t-il les filtres ? (même règle que la maquette ; $sauf = groupe ignoré pour les compteurs)
 */
function bb_catalogue_passe( array $c, array $ctx, string $sauf = '' ): bool {
	if ( null !== $ctx['restreint'] && ! in_array( $c['id'], $ctx['restreint'], true ) ) {
		return false;
	}
	if ( 'cats' !== $sauf && $ctx['cats'] && ! in_array( $c['cat'], $ctx['cats'], true ) ) {
		return false;
	}
	if ( 'app' !== $sauf && $ctx['app'] && ! array_intersect( $c['app'], $ctx['app'] ) ) {
		return false;
	}
	if ( 'cond' !== $sauf && $ctx['cond'] && ! array_intersect( $c['cond'], $ctx['cond'] ) ) {
		return false;
	}
	return $ctx['max'] >= 3000 || ( null !== $c['min'] && $c['min'] <= $ctx['max'] );
}

/* La requête principale de la boutique n'est pas paginée : le catalogue entier tient sur une page. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_post_type_archive( 'product' ) || $q->is_tax( array( 'product_cat', 'product_tag' ) ) ) ) {
			$q->set( 'posts_per_page', -1 );
		}
	}
);

/* Feuilles de style et module du catalogue. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_post_type_archive( 'product' ) ) ) ) {
			return;
		}
		bb_style( 'catalogue', 'catalogue.css', array( 'bb-composants' ) );
		bb_module( 'catalogue', 'catalogue.js' );
	}
);
