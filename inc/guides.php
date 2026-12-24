<?php
/**
 * Guides conseils (ChantierCGuides.dc.html) : données de l'archive et de l'article, requête, styles.
 *
 * Les guides sont des articles WordPress de la catégorie « Guides » (une sous-catégorie par thème),
 * importés par `wp bb guides importer` (inc/cli/guides.php). Le contenu structuré (À retenir, sections,
 * astuces, produits liés) est en métadonnées ; le gabarit les lit et retombe sur post_content sinon.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Slug de la catégorie parente des guides. */
const BB_GUIDES_CATEGORIE = 'guides';

/** Noms courts des produits dans la colonne « Les produits du guide » (maquette, D39). */
const BB_GUIDES_NOMS = array(
	'bes' => 'Bois extra sec',
	'bs'  => 'Bois sec',
	'bc'  => 'Bûches Confort',
	'bn'  => 'Bûches de nuit',
	'bj'  => 'Bûches de jour premium',
	'gp'  => 'Granulés Premium',
	'gc'  => 'Granulés Confort',
	'gv'  => 'Granulés en vrac',
	'af'  => 'Allume-feux écologiques',
	'rb'  => 'Range-bûches',
	'pb'  => 'Poêle à bois fonte 8 kW',
	'pg'  => 'Poêle à granulés étanche 9 kW',
	'ic'  => 'Insert cheminée 10 kW',
	'ps'  => 'Poêle scandinave acier 7 kW',
	'pm'  => 'Poêle pierre ollaire 8 kW',
	'pu'  => 'Poêle suspendu design 7 kW',
	'cb'  => 'Cuisinière à bois fonte 9 kW',
);

/**
 * Thèmes des guides, dans l'ordre des filtres de la maquette : clé data/guides.json => slug de sous-catégorie, libellé.
 *
 * @return array<string, array{slug:string, libelle:string}>
 */
function bb_guides_themes(): array {
	return array(
		'feu'       => array( 'slug' => 'bien-se-chauffer', 'libelle' => 'Bien se chauffer' ),
		'choisir'   => array( 'slug' => 'choisir-son-combustible', 'libelle' => 'Choisir son combustible' ),
		'stock'     => array( 'slug' => 'stockage', 'libelle' => 'Stockage' ),
		'livraison' => array( 'slug' => 'livraison', 'libelle' => 'Livraison' ),
	);
}

/* Métadonnées structurées des guides (exposées à l'API REST pour l'éditeur, modifiables par les rédacteurs). */
add_action(
	'init',
	static function () {
		$texte   = array( 'type' => 'string' );
		$liste   = array(
			'type'  => 'array',
			'items' => $texte,
		);
		$droits  = static fn( $autorise, $cle, $post_id ) => current_user_can( 'edit_post', $post_id );
		$communs = array(
			'single'        => true,
			'auth_callback' => $droits,
		);
		register_post_meta( 'post', '_bb_guide_lecture', $communs + array( 'type' => 'integer', 'show_in_rest' => true, 'sanitize_callback' => 'absint', 'description' => 'Temps de lecture (minutes).' ) );
		register_post_meta( 'post', '_bb_guide_motif', $communs + array( 'type' => 'string', 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_key', 'description' => 'Motif de la vignette (g-rings, g-grain, g-graindark, g-hatch, g-hatchred).' ) );
		register_post_meta( 'post', '_bb_guide_a_retenir', $communs + array( 'type' => 'array', 'show_in_rest' => array( 'schema' => $liste ), 'description' => 'Encadré « À retenir ».' ) );
		register_post_meta( 'post', '_bb_guide_produits', $communs + array( 'type' => 'array', 'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ), 'description' => 'Produits liés (identifiants WooCommerce).' ) );
		register_post_meta(
			'post',
			'_bb_guide_sections',
			$communs + array(
				'type'         => 'array',
				'description'  => 'Sections : titre, paragraphes, liste, astuce.',
				'show_in_rest' => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => array(
								'titre'       => $texte,
								'paragraphes' => $liste,
								'liste'       => $liste,
								'astuce'      => array( 'type' => array( 'string', 'null' ) ),
							),
						),
					),
				),
			)
		);
	}
);

/**
 * Identifiant de la catégorie « Guides » (0 si l'import n'a pas encore été lancé).
 */
function bb_guides_categorie_id(): int {
	$terme = get_term_by( 'slug', BB_GUIDES_CATEGORIE, 'category' );
	return ( $terme && ! is_wp_error( $terme ) ) ? (int) $terme->term_id : 0;
}

/**
 * Thème d'un guide d'après sa sous-catégorie.
 *
 * @return array{cle:string, slug:string, libelle:string}
 */
function bb_guide_theme( WP_Post $post ): array {
	$slugs = wp_list_pluck( get_the_category( $post->ID ), 'slug' );
	foreach ( bb_guides_themes() as $cle => $theme ) {
		if ( in_array( $theme['slug'], $slugs, true ) ) {
			return array( 'cle' => $cle ) + $theme;
		}
	}
	return array(
		'cle'     => '',
		'slug'    => '',
		'libelle' => 'Guides',
	);
}

/**
 * Données d'une carte de guide (archive, « Autres guides », précédent / suivant).
 * Titres et chapôs bruts (sans wptexturize), pour garder la typographie de la maquette.
 */
function bb_guide_carte( WP_Post $post ): array {
	$motif = (string) get_post_meta( $post->ID, '_bb_guide_motif', true );
	$slug  = $post->post_name;
	return array(
		'id'       => $post->ID,
		'slug'     => $slug,
		'url'      => (string) get_permalink( $post ),
		'titre'    => $post->post_title,
		'chapo'    => $post->post_excerpt,
		'min'      => max( 1, (int) get_post_meta( $post->ID, '_bb_guide_lecture', true ) ),
		'motif'    => in_array( $motif, array( 'g-rings', 'g-grain', 'g-graindark', 'g-hatch', 'g-hatchred' ), true ) ? 'bb-' . $motif : 'bb-g-hatch',
		'image'    => bb_image_guide( $slug, 'carte' ),
		'image_hd' => bb_image_guide( $slug, 'full' ),
		'theme'    => bb_guide_theme( $post ),
	);
}

/**
 * Tous les guides publiés, dans l'ordre éditorial (ordre de data/guides.json, puis date).
 *
 * @return array<int, array>
 */
function bb_guides_liste(): array {
	static $liste = null;
	if ( null !== $liste ) {
		return $liste;
	}
	$categorie = bb_guides_categorie_id();
	if ( ! $categorie ) {
		$liste = array();
		return $liste;
	}
	$posts = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => -1,
			'cat'         => $categorie,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			),
		)
	);
	$liste = array_map( 'bb_guide_carte', $posts );
	return $liste;
}

/**
 * Filtre de l'archive demandé dans l'adresse (?sujet=stockage), validé sur la liste des thèmes.
 * Lecture seule, sans effet de bord : pas de nonce.
 */
function bb_guides_sujet_actif(): string {
	$sujet = isset( $_GET['sujet'] ) ? sanitize_key( wp_unslash( $_GET['sujet'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return in_array( $sujet, wp_list_pluck( bb_guides_themes(), 'slug' ), true ) ? $sujet : '';
}

/**
 * Produits liés d'un guide : nom court, prix d'appel réel (WooCommerce), texture, lien de la fiche.
 *
 * @return array<int, array{nom:string, prix:string, tx:string, url:string}>
 */
function bb_guide_produits( int $post_id ): array {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array();
	}
	$produits = array();
	foreach ( (array) get_post_meta( $post_id, '_bb_guide_produits', true ) as $id ) {
		$produit = wc_get_product( (int) $id );
		if ( ! $produit || 'publish' !== $produit->get_status() ) {
			continue;
		}
		$cle        = bb_produit_cle( $produit );
		$produits[] = array(
			'cle'   => $cle,
			'nom'   => ( $cle && isset( BB_GUIDES_NOMS[ $cle ] ) ) ? BB_GUIDES_NOMS[ $cle ] : $produit->get_name(),
			'prix'  => bb_a_partir( $produit ),
			'tx'    => 'bb-' . bb_texture( $produit ),
			'image' => bb_image_produit( $cle, 'carte' ),
			'url'   => (string) get_permalink( $produit->get_id() ),
		);
	}
	return $produits;
}

/**
 * Contenu complet d'un guide : carte + À retenir + sections (avec ancres du sommaire) + produits.
 */
function bb_guide_article( WP_Post $post ): array {
	$sections = array();
	$ancres   = array();
	foreach ( (array) get_post_meta( $post->ID, '_bb_guide_sections', true ) as $s ) {
		if ( ! is_array( $s ) || empty( $s['titre'] ) ) {
			continue;
		}
		$ancre = sanitize_title( $s['titre'] );
		$base  = $ancre ? $ancre : 'section';
		for ( $n = 2; '' === $ancre || isset( $ancres[ $ancre ] ); $n++ ) {
			$ancre = $base . '-' . $n;
		}
		$ancres[ $ancre ] = true;
		$sections[]       = array(
			'ancre'       => $ancre,
			'titre'       => (string) $s['titre'],
			'paragraphes' => array_map( 'strval', (array) ( $s['paragraphes'] ?? array() ) ),
			'liste'       => array_map( 'strval', (array) ( $s['liste'] ?? array() ) ),
			'astuce'      => (string) ( $s['astuce'] ?? '' ),
		);
	}
	return bb_guide_carte( $post ) + array(
		'a_retenir' => array_map( 'strval', (array) get_post_meta( $post->ID, '_bb_guide_a_retenir', true ) ),
		'sections'  => $sections,
		'produits'  => bb_guide_produits( $post->ID ),
	);
}

/**
 * Guide précédent et suivant (ordre éditorial, en boucle comme la maquette).
 *
 * @return array{prev:array, next:array}|null
 */
function bb_guide_voisins( int $post_id ): ?array {
	$liste = bb_guides_liste();
	$ids   = array_column( $liste, 'id' );
	$i     = array_search( $post_id, $ids, true );
	if ( false === $i || count( $liste ) < 2 ) {
		return null;
	}
	$n = count( $liste );
	return array(
		'prev' => $liste[ ( $i - 1 + $n ) % $n ],
		'next' => $liste[ ( $i + 1 ) % $n ],
	);
}

/**
 * « Autres guides » : trois guides, ceux du même thème d'abord (tri stable, comme la maquette).
 */
function bb_guide_autres( int $post_id, string $theme ): array {
	$autres = array_values( array_filter( bb_guides_liste(), static fn( $g ) => $g['id'] !== $post_id ) );
	usort( $autres, static fn( $a, $b ) => (int) ( $b['theme']['cle'] === $theme ) - (int) ( $a['theme']['cle'] === $theme ) );
	return array_slice( $autres, 0, 3 );
}

/* Page des guides : uniquement les articles « Guides », tous sur une page, dans l'ordre éditorial. */
add_action(
	'pre_get_posts',
	static function ( WP_Query $requete ) {
		if ( is_admin() || ! $requete->is_main_query() || ! $requete->is_home() ) {
			return;
		}
		$categorie = bb_guides_categorie_id();
		if ( $categorie ) {
			$requete->set( 'cat', $categorie );
		}
		$requete->set( 'posts_per_page', -1 );
		$requete->set( 'ignore_sticky_posts', true );
		$requete->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			)
		);
	}
);

/* Feuille de style et module propres aux guides (archive et article). */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_home() && ! is_singular( 'post' ) ) {
			return;
		}
		bb_style( 'guides', 'guides.css', array( 'bb-composants' ) );
		bb_module( 'guides', 'guides.js' );
	}
);
