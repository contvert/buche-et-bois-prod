<?php
/**
 * Lecture des données produit (prix d'appel, palette, texture…).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * La ligne (produit ou variation) compte-t-elle comme une palette ?
 *
 * @param WC_Product|int $produit Produit ou variation.
 */
function bb_est_palette( $produit ): bool {
	$id = $produit instanceof WC_Product ? $produit->get_id() : (int) $produit;
	return 'oui' === get_post_meta( $id, '_bb_palette', true );
}

/**
 * Type de livraison d'une variation ou d'un produit simple : bois, pal, colis, vrac.
 *
 * @param WC_Product|int $produit Produit ou variation.
 */
function bb_type_livraison( $produit ): string {
	$id   = $produit instanceof WC_Product ? $produit->get_id() : (int) $produit;
	$type = (string) get_post_meta( $id, '_bb_type_livraison', true );
	return in_array( $type, BB_TYPES_LIVRAISON, true ) ? $type : 'colis';
}

/**
 * Produit parent (pour une variation) ou le produit lui-même.
 */
function bb_parent( WC_Product $produit ): WC_Product {
	if ( $produit->is_type( 'variation' ) ) {
		$parent = wc_get_product( $produit->get_parent_id() );
		if ( $parent ) {
			return $parent;
		}
	}
	return $produit;
}

/**
 * Clé courte maquette d'un produit (« bes », « gp », « af »…).
 *
 * @param WC_Product|int $produit Produit ou variation.
 */
function bb_produit_cle( $produit ): string {
	if ( ! $produit instanceof WC_Product ) {
		$produit = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $produit ) : null;
	}
	if ( ! $produit instanceof WC_Product ) {
		return '';
	}
	$parent = bb_parent( $produit );
	$cle    = (string) get_post_meta( $parent->get_id(), '_bb_id', true );
	if ( '' !== $cle ) {
		return $cle;
	}
	$trouve = array_search( $parent->get_sku(), BB_PRODUITS, true );
	return false !== $trouve ? (string) $trouve : '';
}

/**
 * Classe de texture de remplacement (repli visuel si photo absente) : tx-bois, tx-compresse, tx-granule, tx-acc.
 */
function bb_texture( WC_Product $produit ): string {
	$tx = (string) get_post_meta( bb_parent( $produit )->get_id(), '_bb_texture', true );
	return in_array( $tx, array( 'tx-bois', 'tx-compresse', 'tx-granule', 'tx-acc' ), true ) ? $tx : 'tx-acc';
}

/**
 * Prix d'appel affiché (« dès 185 € », « 30 € », « 379 € / t », « Sur devis »).
 * Calculé à partir des prix réels ; la méta _bb_a_partir ne sert qu'aux cas particuliers (vrac).
 */
function bb_a_partir( WC_Product $produit ): string {
	$force = (string) get_post_meta( $produit->get_id(), '_bb_a_partir', true );
	if ( '' !== $force ) {
		return $force;
	}
	if ( '' === $produit->get_price() ) {
		return 'Sur devis';
	}
	if ( $produit->is_type( 'variable' ) ) {
		$min = (float) $produit->get_variation_price( 'min', true );
		$max = (float) $produit->get_variation_price( 'max', true );
		return ( $min < $max ? 'dès ' : '' ) . bb_eur( $min );
	}
	return bb_eur( (float) $produit->get_price() );
}

/**
 * Produit ou variation par SKU (mis en cache pour la requête).
 */
function bb_produit_par_sku( string $sku ): ?WC_Product {
	static $cache = array();
	if ( ! array_key_exists( $sku, $cache ) ) {
		$id            = function_exists( 'wc_get_product_id_by_sku' ) ? (int) wc_get_product_id_by_sku( $sku ) : 0;
		$produit       = $id ? wc_get_product( $id ) : null;
		$cache[ $sku ] = $produit instanceof WC_Product ? $produit : null;
	}
	return $cache[ $sku ];
}

/**
 * Prix TTC d'un produit ou d'une variation par SKU, ou null (sans prix / introuvable).
 */
function bb_prix_sku( string $sku ): ?float {
	$produit = bb_produit_par_sku( $sku );
	return ( $produit && '' !== $produit->get_price() ) ? (float) wc_get_price_including_tax( $produit ) : null;
}

/**
 * Prix barré (regular_price TTC) d'un produit ou d'une variation en promotion, ou null sinon.
 */
function bb_prix_barre( WC_Product $produit ): ?float {
	if ( '' === $produit->get_price() || '' === $produit->get_regular_price() ) {
		return null;
	}
	$courant = (float) wc_get_price_including_tax( $produit );
	$reg     = (float) wc_get_price_including_tax( $produit, array( 'price' => (float) $produit->get_regular_price() ) );
	return ( $reg > $courant ) ? $reg : null;
}

/**
 * Option achetable pour le front : variation, libellé affiché, prix, prix barré, palette.
 *
 * @param string $sku     SKU de la variation.
 * @param string $libelle Libellé affiché (texte de la maquette).
 * @return array{id:int,libelle:string,prix:?float,prix_barre:?float,palette:bool}|null
 */
function bb_option_sku( string $sku, string $libelle ): ?array {
	$produit = bb_produit_par_sku( $sku );
	if ( ! $produit ) {
		return null;
	}
	return array(
		'id'         => $produit->get_id(),
		'libelle'    => $libelle,
		'prix'       => bb_prix_sku( $sku ),
		'prix_barre' => bb_prix_barre( $produit ),
		'palette'    => bb_est_palette( $produit ),
	);
}

/**
 * Produit vendu sur devis (pas de prix) : bouton « Demander le prix », jamais « 0 € ».
 */
function bb_sur_devis( WC_Product $produit ): bool {
	return '' === $produit->get_price();
}
