<?php
/**
 * Fonctions utilitaires.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lit un fichier JSON du dossier data/ du thème (mis en cache pour la requête).
 *
 * @param string $nom Nom du fichier sans extension (ex. « livraison »).
 * @return array
 */
function bb_donnees( string $nom ): array {
	static $cache = array();
	if ( isset( $cache[ $nom ] ) ) {
		return $cache[ $nom ];
	}
	$chemin = BB_DIR . '/data/' . sanitize_file_name( $nom ) . '.json';
	$json   = is_readable( $chemin ) ? file_get_contents( $chemin ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$donnees = $json ? json_decode( $json, true ) : null;
	$cache[ $nom ] = is_array( $donnees ) ? $donnees : array();
	return $cache[ $nom ];
}

/**
 * URL d'un fichier du dossier assets/ du thème.
 */
function bb_asset( string $chemin ): string {
	return BB_URI . '/assets/' . ltrim( $chemin, '/' );
}

/**
 * Formate un montant en euros à la française, sans décimales inutiles (« 285 € », « 7,50 € »).
 */
function bb_eur( float $montant ): string {
	$decimales = ( floor( $montant ) == $montant ) ? 0 : 2; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
	return number_format( $montant, $decimales, ',', "\u{202F}" ) . "\u{00A0}€";
}

/**
 * Coordonnées de l'entreprise (data/contact.json).
 */
function bb_contact( string $cle ): string {
	$c = bb_donnees( 'contact' );
	return isset( $c[ $cle ] ) ? (string) $c[ $cle ] : '';
}

/**
 * Lien WhatsApp prérempli.
 */
function bb_whatsapp( string $texte = "Bonjour Buche & bois, j'ai une question : " ): string {
	return 'https://wa.me/' . rawurlencode( bb_contact( 'whatsapp' ) ) . '?text=' . rawurlencode( $texte );
}

/**
 * Affiche une icône SVG en ligne (jeu restreint repris de la maquette NavC).
 */
function bb_icone( string $nom, int $taille = 20 ): string {
	$traces = array(
		'loupe'    => '<circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path>',
		'compte'   => '<circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"></path>',
		'panier'   => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"></path><circle cx="10" cy="20.5" r="1"></circle><circle cx="18" cy="20.5" r="1"></circle>',
		'coche'    => '<path d="M5 12l5 5L20 7"></path>',
		'bulle'    => '<path d="M4 5h16v11H9l-5 4z"></path>',
		'fermer'   => '<path d="M6 6l12 12M18 6L6 18"></path>',
		'tel'      => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"></path>',
		'mail'     => '<path d="M3 5h18v14H3zM3 5l9 8 9-8"></path>',
		'envoyer'  => '<path d="M4 12h15M13 6l6 6-6 6"></path>',
	);
	if ( ! isset( $traces[ $nom ] ) ) {
		return '';
	}
	$epaisseur = in_array( $nom, array( 'loupe', 'envoyer' ), true ) ? '2.4' : ( 'coche' === $nom ? '3' : '2.2' );
	return sprintf(
		'<svg aria-hidden="true" focusable="false" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="%2$s" stroke-linecap="square">%3$s</svg>',
		$taille,
		$epaisseur,
		$traces[ $nom ]
	);
}

/**
 * Balise <picture> WebP responsive (+ repli PNG) pour le logo du thème.
 *
 * @param string $variante 'jour' (logo.png/webp) ou 'clair' / 'soir' (logo-clair.png/webp).
 * @param array  $opts     classe, alt, aria_hidden, lazy, sizes, no_priority.
 */
function bb_logo_html( string $variante = 'jour', array $opts = array() ): string {
	$clair  = ( 'clair' === $variante || 'soir' === $variante );
	$base   = $clair ? 'logo-clair' : 'logo';
	$classe = isset( $opts['classe'] ) ? trim( (string) $opts['classe'] ) : '';
	$alt    = array_key_exists( 'alt', $opts ) ? (string) $opts['alt'] : 'Buche & bois';
	$cache  = ! empty( $opts['aria_hidden'] );
	$lazy   = ! empty( $opts['lazy'] );
	$sizes  = isset( $opts['sizes'] ) ? (string) $opts['sizes'] : '(max-width: 640px) 115px, 160px';
	$attr   = '';
	if ( $classe ) {
		$attr .= ' class="' . esc_attr( $classe ) . '"';
	}
	if ( $cache ) {
		$attr .= ' aria-hidden="true"';
	}
	if ( $lazy ) {
		$attr .= ' loading="lazy"';
	} elseif ( ! $clair && empty( $opts['no_priority'] ) ) {
		$attr .= ' fetchpriority="high" decoding="async"';
	}
	$srcset = esc_url( bb_asset( "img/{$base}-360.webp" ) ) . ' 360w, ' . esc_url( bb_asset( "img/{$base}.webp" ) ) . ' 706w';
	return sprintf(
		'<picture class="bb-pic"><source type="image/webp" srcset="%1$s" sizes="%2$s"><img%3$s src="%4$s" alt="%5$s" width="706" height="362"></picture>',
		$srcset,
		esc_attr( $sizes ),
		$attr,
		esc_url( bb_asset( "img/{$base}.png" ) ),
		esc_attr( $alt )
	);
}

/**
 * Vérifie si un fichier image existe dans assets/img/ (mis en cache pour la requête).
 */
function bb_image_dispo( string $relatif ): bool {
	static $cache = array();
	$relatif      = ltrim( $relatif, '/' );
	if ( ! array_key_exists( $relatif, $cache ) ) {
		$cache[ $relatif ] = is_file( BB_DIR . '/assets/img/' . $relatif );
	}
	return $cache[ $relatif ];
}

/**
 * URL d'une image de assets/img/ versionnée par empreinte de contenu (invalide le cache navigateur immutable).
 */
function bb_image_url_versionnee( string $relatif ): string {
	static $hashes = array();
	$relatif       = ltrim( $relatif, '/' );
	if ( ! isset( $hashes[ $relatif ] ) ) {
		$chemin             = BB_DIR . '/assets/img/' . $relatif;
		$hashes[ $relatif ] = is_readable( $chemin ) ? (string) hash_file( 'crc32b', $chemin ) : '';
	}
	$url = bb_asset( 'img/' . $relatif );
	return $hashes[ $relatif ] ? $url . '?v=' . $hashes[ $relatif ] : $url;
}

/**
 * URL d'une photo éditoriale WebP (produits, guides ou scènes).
 *
 * @param string $dossier 'produits', 'guides' ou 'scenes'.
 * @param string $slug    Clé ou slug du visuel.
 * @param string $taille  'carte' (-640.webp), 'full' (.webp) ou 'jpg' (scène OG .jpg).
 */
function bb_image_url( string $dossier, string $slug, string $taille = 'full' ): string {
	$slug = sanitize_file_name( $slug );
	if ( '' === $slug ) {
		return '';
	}
	if ( 'jpg' === $taille && bb_image_dispo( "{$dossier}/{$slug}.jpg" ) ) {
		return bb_image_url_versionnee( "{$dossier}/{$slug}.jpg" );
	}
	if ( 'carte' === $taille && bb_image_dispo( "{$dossier}/{$slug}-640.webp" ) ) {
		return bb_image_url_versionnee( "{$dossier}/{$slug}-640.webp" );
	}
	if ( bb_image_dispo( "{$dossier}/{$slug}.webp" ) ) {
		return bb_image_url_versionnee( "{$dossier}/{$slug}.webp" );
	}
	return '';
}

/**
 * Balise <img> responsive WebP (srcset 640w / 1200w) pour produit, guide ou scène.
 *
 * @param array $opts classe, sizes, eager (bool), aria_hidden (bool), attrs (string brute échappée à l'usage).
 */
function bb_image_balise( string $dossier, string $slug, string $alt = '', array $opts = array() ): string {
	$url_hd    = bb_image_url( $dossier, $slug, 'full' );
	$url_carte = bb_image_url( $dossier, $slug, 'carte' );
	$src       = $url_carte ?: $url_hd;
	if ( '' === $src ) {
		return '';
	}
	$classe = trim( 'bb-photo ' . (string) ( $opts['classe'] ?? '' ) );
	$sizes  = (string) ( $opts['sizes'] ?? '(max-width: 640px) 92vw, 480px' );
	$eager  = ! empty( $opts['eager'] );
	$cache  = ! empty( $opts['aria_hidden'] );
	$srcset = ( $url_carte && $url_hd && $url_carte !== $url_hd )
		? esc_url( $url_carte ) . ' 640w, ' . esc_url( $url_hd ) . ' 1200w'
		: '';
	if ( $eager && $url_hd ) {
		$src = $url_hd;
	}
	$attrs  = ' class="' . esc_attr( $classe ) . '"';
	$attrs .= ' src="' . esc_url( $src ) . '"';
	if ( $srcset ) {
		$attrs .= ' srcset="' . $srcset . '" sizes="' . esc_attr( $sizes ) . '"';
	}
	$attrs .= ' alt="' . esc_attr( $cache ? '' : $alt ) . '"';
	$attrs .= ' width="1200" height="800" decoding="async"';
	$attrs .= $eager ? ' loading="eager" fetchpriority="high"' : ' loading="lazy"';
	if ( $cache ) {
		$attrs .= ' aria-hidden="true"';
	}
	return '<img' . $attrs . '>';
}

function bb_image_produit( string $cle, string $taille = 'full' ): string {
	return bb_image_url( 'produits', $cle, $taille );
}

function bb_image_produit_balise( string $cle, string $alt = '', array $opts = array() ): string {
	return bb_image_balise( 'produits', $cle, $alt, $opts );
}

function bb_image_guide( string $slug, string $taille = 'carte' ): string {
	return bb_image_url( 'guides', $slug, $taille );
}

function bb_image_guide_balise( string $slug, string $alt = '', array $opts = array() ): string {
	return bb_image_balise( 'guides', $slug, $alt, $opts );
}

function bb_image_scene( string $nom, string $taille = 'full' ): string {
	return bb_image_url( 'scenes', $nom, $taille );
}

function bb_image_scene_balise( string $nom, string $alt = '', array $opts = array() ): string {
	return bb_image_balise( 'scenes', $nom, $alt, $opts );
}
