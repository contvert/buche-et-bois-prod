<?php
/**
 * Identité « du froid au feu » : marques forestières, code postal client, amorce de la veillée.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Code des 5 marques forestières (maquette Identite.dc.html). */
const BB_MARQUES = array(
	'recommande' => array( 'fichier' => 'mk-point.svg', 'libelle' => 'Recommandé' ),
	'nouveau'    => array( 'fichier' => 'mk-traits.svg', 'libelle' => 'Nouveau' ),
	'dernieres'  => array( 'fichier' => 'mk-croix.svg', 'libelle' => 'Dernières palettes' ),
	'offerte'    => array( 'fichier' => 'mk-triangle.svg', 'libelle' => 'Compte pour les 3 palettes' ),
	'verifie'    => array( 'fichier' => 'mk-cercle.svg', 'creme' => 'mk-cercle-creme.svg', 'libelle' => 'Vérifié avant départ' ),
);

/**
 * Rendu HTML d'une marque forestière (icône décorative + libellé lisible).
 *
 * @param string $cle  Clé dans BB_MARQUES (recommande, nouveau, dernieres, offerte, verifie).
 * @param array  $opts libelle, creme (bool), taille (int), classe, hidden (bool), data (array).
 */
function bb_marque( string $cle, array $opts = array() ): string {
	if ( ! isset( BB_MARQUES[ $cle ] ) ) {
		return '';
	}
	$def     = BB_MARQUES[ $cle ];
	$fichier = ( ! empty( $opts['creme'] ) && ! empty( $def['creme'] ) ) ? $def['creme'] : $def['fichier'];
	$libelle = isset( $opts['libelle'] ) ? (string) $opts['libelle'] : $def['libelle'];
	$taille  = isset( $opts['taille'] ) ? max( 14, (int) $opts['taille'] ) : 22;
	$classe  = 'bb-marque bb-marque--' . sanitize_html_class( $cle );
	if ( ! empty( $opts['classe'] ) ) {
		$classe .= ' ' . trim( (string) $opts['classe'] );
	}
	$attr = '';
	if ( ! empty( $opts['data'] ) && is_array( $opts['data'] ) ) {
		foreach ( $opts['data'] as $k => $v ) {
			$nom = 'data-' . preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $k ) );
			if ( true === $v ) {
				$attr .= ' ' . $nom;
			} elseif ( false !== $v && null !== $v ) {
				$attr .= ' ' . $nom . '="' . esc_attr( (string) $v ) . '"';
			}
		}
	}
	if ( ! empty( $opts['hidden'] ) ) {
		$attr .= ' hidden';
	}
	return sprintf(
		'<span class="%1$s"%2$s><img class="bb-marque__ico" src="%3$s" alt="" aria-hidden="true" width="%4$d" height="%4$d"><span>%5$s</span></span>',
		esc_attr( $classe ),
		$attr,
		esc_url( bb_asset( 'img/identite/' . $fichier ) ),
		$taille,
		esc_html( $libelle )
	);
}

/**
 * Le produit est-il « Nouveau » selon sa date de publication et le réglage `nouveau_jours` ?
 */
function bb_marque_nouveau( WC_Product $produit ): bool {
	$jours = (int) bb_reglage( 'nouveau_jours' );
	if ( $jours <= 0 ) {
		return false;
	}
	$date = $produit->get_date_created();
	$ts   = $date ? $date->getTimestamp() : (int) get_post_time( 'U', true, $produit->get_id() );
	if ( $ts <= 0 ) {
		return false;
	}
	$age = time() - $ts;
	return $age >= 0 && $age <= ( $jours * DAY_IN_SECONDS );
}

/**
 * Une variation (ou un produit simple) a-t-elle un stock bas (<= seuil_stock) ?
 */
function bb_variation_stock_bas( WC_Product $produit ): bool {
	$seuil = (int) bb_reglage( 'seuil_stock' );
	if ( $seuil <= 0 || ! $produit->managing_stock() || ! $produit->is_in_stock() ) {
		return false;
	}
	$qte = $produit->get_stock_quantity();
	return null !== $qte && (int) $qte > 0 && (int) $qte <= $seuil;
}

/**
 * Le produit doit-il afficher la marque « Dernières palettes » (au moins une variation en stock bas) ?
 */
function bb_marque_stock_bas( WC_Product $produit ): bool {
	if ( $produit->is_type( 'variable' ) ) {
		foreach ( $produit->get_children() as $vid ) {
			$v = wc_get_product( (int) $vid );
			if ( $v && 'publish' === $v->get_status() && bb_variation_stock_bas( $v ) ) {
				return true;
			}
		}
		return false;
	}
	return bb_variation_stock_bas( $produit );
}

/**
 * Le produit comporte-t-il au moins un format qui compte comme palette pour l'offre 3 palettes ?
 */
function bb_marque_livraison_offerte( WC_Product $produit ): bool {
	if ( bb_est_palette( $produit ) ) {
		return true;
	}
	if ( $produit->is_type( 'variable' ) ) {
		foreach ( $produit->get_children() as $vid ) {
			$v = wc_get_product( (int) $vid );
			if ( $v && 'publish' === $v->get_status() && bb_est_palette( $v ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Code postal français (5 chiffres, hors Corse et outre-mer) du client connecté, ou chaîne vide.
 */
function bb_client_cp(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	$uid = get_current_user_id();
	foreach ( array( 'billing_postcode', 'shipping_postcode' ) as $cle ) {
		$cp = preg_replace( '/\D/', '', (string) get_user_meta( $uid, $cle, true ) );
		if ( 5 === strlen( $cp ) && preg_match( '/^(?!20|97|98)\d{5}$/', $cp ) ) {
			return $cp;
		}
	}
	return '';
}

/* Amorce immédiate de la veillée avant le rendu pour éviter tout clignotement jour → soir. */
add_action(
	'wp_head',
	static function () {
		$active  = (bool) bb_reglage( 'veillee_active' );
		$systeme = (bool) bb_reglage( 'veillee_systeme' );
		$js      = sprintf(
			'(function(){try{var p=new URLSearchParams(location.search).get("theme"),v=false;'
			. 'if(p==="veillee")v=true;else if(p==="jour")v=false;'
			. 'else{var h=new Date().getHours();if(%s&&(h>=19||h<7))v=true;'
			. 'else if(%s&&matchMedia&&matchMedia("(prefers-color-scheme:dark)").matches)v=true;}'
			. 'if(v)document.documentElement.dataset.theme="veillee";'
			. '}catch(e){}})();',
			$active ? 'true' : 'false',
			$systeme ? 'true' : 'false'
		);
		wp_print_inline_script_tag( $js );
	},
	1
);
