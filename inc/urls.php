<?php
/**
 * Correspondance entre les liens de la maquette (ChantierCxxx.dc.html#…) et les vraies URL.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Identifiant maquette → SKU parent WooCommerce. */
const BB_PRODUITS = array(
	'bes' => 'BB-BES',
	'bs'  => 'BB-BS',
	'bc'  => 'BB-BC',
	'bn'  => 'BB-BN',
	'bj'  => 'BB-BJ',
	'gp'  => 'BB-GP',
	'gc'  => 'BB-GC',
	'gv'  => 'BB-GV',
	'af'  => 'BB-AF',
	'ch'  => 'BB-CH',
	'rb'  => 'BB-RB',
	'pb'  => 'BB-PB',
	'pg'  => 'BB-PG',
	'ic'  => 'BB-IC',
	'ps'  => 'BB-PS',
	'pm'  => 'BB-PM',
	'pu'  => 'BB-PU',
	'cb'  => 'BB-CB',
);

/** Famille de la maquette (#cat=…) → slug de catégorie WooCommerce. */
const BB_RAYONS = array(
	'bois'      => 'bois-de-chauffage',
	'compresse' => 'buches-compressees',
	'granule'   => 'granules-de-bois',
	'acc'       => 'accessoires-entretien',
	'poeles'    => 'poeles-cheminees',
);

/** Pages du site (slug WordPress). */
const BB_PAGES = array(
	'aide'      => 'aide',
	'contact'   => 'contact',
	'livraison' => 'livraison',
	'guides'    => 'guides',
	'legal'     => 'informations-legales',
);

/**
 * URL d'une page du site par clé : accueil, catalogue, panier, commande, compte, aide, contact, livraison, guides, legal.
 * Accepte une ancre : bb_url( 'aide', 'reclamation' ).
 */
function bb_url( string $cle, string $ancre = '' ): string {
	switch ( $cle ) {
		case 'accueil':
			$url = home_url( '/' );
			break;
		case 'catalogue':
			$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/catalogue/' );
			break;
		case 'panier':
			$url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/panier/' );
			break;
		case 'commande':
			$url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/commande/' );
			break;
		case 'compte':
			$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/mon-compte/' );
			break;
		default:
			$slug = BB_PAGES[ $cle ] ?? $cle;
			$page = get_page_by_path( $slug );
			$url  = $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	}
	return $ancre ? $url . '#' . $ancre : $url;
}

/**
 * Identifiant WooCommerce d'un produit par son identifiant maquette (bes, bs, gp…).
 */
function bb_produit_id( string $id_maquette ): int {
	static $cache = array();
	if ( isset( $cache[ $id_maquette ] ) ) {
		return $cache[ $id_maquette ];
	}
	$sku                    = BB_PRODUITS[ $id_maquette ] ?? '';
	$cache[ $id_maquette ] = ( $sku && function_exists( 'wc_get_product_id_by_sku' ) ) ? (int) wc_get_product_id_by_sku( $sku ) : 0;
	return $cache[ $id_maquette ];
}

/**
 * URL d'une fiche produit par identifiant maquette (remplace ChantierCProduit.dc.html#bes).
 */
function bb_url_produit( string $id_maquette ): string {
	$id = bb_produit_id( $id_maquette );
	return $id ? (string) get_permalink( $id ) : bb_url( 'catalogue' );
}

/**
 * URL d'un rayon (remplace ChantierCCatalogue.dc.html#cat=bois).
 */
function bb_url_rayon( string $famille ): string {
	$slug = BB_RAYONS[ $famille ] ?? '';
	if ( $slug ) {
		$terme = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $terme && ! is_wp_error( $terme ) ) {
			$lien = get_term_link( $terme );
			if ( ! is_wp_error( $lien ) ) {
				return $lien;
			}
		}
	}
	return bb_url( 'catalogue' );
}

/**
 * URL d'un guide par son slug (remplace ChantierCGuides.dc.html#stocker).
 */
function bb_url_guide( string $slug ): string {
	$post = get_page_by_path( $slug, OBJECT, 'post' );
	return $post ? (string) get_permalink( $post ) : bb_url( 'guides' );
}
