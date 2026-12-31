<?php
/**
 * Page Livraison — tarif unique 20 € partout en France métropolitaine (hors Corse) & Belgique,
 * délai garanti 3 à 5 jours maximum, sans livraison gratuite, garantie Satisfait ou remboursé.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Nombre maximal de palettes proposé par le calculateur. */
const BB_LIVRAISON_PAGE_MAX = 12;

/**
 * Met la première lettre en capitale (multioctet).
 */
function bb_livraison_page_ucfirst( string $texte ): string {
	return mb_strtoupper( mb_substr( $texte, 0, 1 ) ) . mb_substr( $texte, 1 );
}

/**
 * Lignes de calcul du calculateur : n palettes de bois, ou un colis seul si n = 0.
 */
function bb_livraison_page_lignes( int $palettes ): array {
	return $palettes > 0
		? array( array( 'prix' => 0, 'quantite' => $palettes, 'type' => 'bois' ) )
		: array( array( 'prix' => 0, 'quantite' => 1, 'type' => 'colis' ) );
}

/**
 * Zones pour l'affichage (tarif unique 20 €).
 *
 * @return array<int, array{n:string,name:string,delay:string,p1:float,p2:float,c:float,proche:bool}>
 */
function bb_livraison_page_zones(): array {
	$z = bb_livraison()->zone( 1 );
	if ( ! $z ) {
		return array();
	}
	return array(
		1 => array(
			'n'      => 'Tarif unique',
			'name'   => 'France métropolitaine (hors Corse) & Belgique',
			'delay'  => $z['delai'],
			'p1'     => $z['p1'],
			'p2'     => $z['p2'],
			'c'      => $z['colis'],
			'proche' => false,
		),
	);
}

/**
 * Règles affichées, lues en interrogeant le calcul partagé.
 *
 * @return array{tarif:float,delai:string,confort:float,prix_tonne:?float}
 */
function bb_livraison_page_regles(): array {
	static $regles = null;
	if ( null !== $regles ) {
		return $regles;
	}
	$z          = bb_livraison()->zone( 1 );
	$vrac_1t    = function_exists( 'bb_prix_sku' ) ? bb_prix_sku( 'BB-GV-1T' ) : null;
	$regles     = array(
		'tarif'      => $z ? (float) $z['p1'] : BB_Livraison_Calcul::TARIF_UNIQUE,
		'delai'      => $z ? (string) $z['delai'] : BB_Livraison_Calcul::DELAI_UNIQUE,
		'confort'    => 20.0,
		'prix_tonne' => $vrac_1t,
	);
	return $regles;
}

/**
 * Options du calculateur et des cartes (option confort facultative).
 *
 * @return array<string, array{t:string,p:string,d:string,k:string,carte_p:string,carte_d:string,carte_t:string}>
 */
function bb_livraison_page_options(): array {
	$r = bb_livraison_page_regles();
	$p = '+' . bb_eur( $r['confort'] );
	return array(
		'confort' => array(
			't'       => 'Livraison confort',
			'p'       => $p,
			'd'       => 'Palette posée au chariot élévateur pour les accès difficiles (jusqu’à ~15 m).',
			'k'       => 'Accès difficile',
			'carte_t' => 'Livraison confort',
			'carte_p' => $p,
			'carte_d' => "La palette est posée au chariot élévateur à l'endroit convenu : allée étroite, pente, terrain meuble. Précisez-nous l'accès à la commande.",
		),
	);
}

/**
 * État du calculateur demandé par l'URL (formulaire sans JavaScript).
 *
 * @return array{pays:string,cp:string,palettes:int,options:array{confort:bool}}
 */
function bb_livraison_page_etat(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- formulaire GET en lecture seule.
	$pays     = isset( $_GET['pays'] ) && 'BE' === strtoupper( sanitize_text_field( wp_unslash( $_GET['pays'] ) ) ) ? 'BE' : 'FR';
	$cp       = isset( $_GET['cp'] ) ? substr( (string) preg_replace( '/[^0-9AB]/', '', strtoupper( sanitize_text_field( wp_unslash( $_GET['cp'] ) ) ) ), 0, 5 ) : '';
	$palettes = isset( $_GET['palettes'] ) ? max( 0, min( BB_LIVRAISON_PAGE_MAX, absint( wp_unslash( $_GET['palettes'] ) ) ) ) : 1;
	$options  = array( 'confort' => ! empty( $_GET['confort'] ) );
	// phpcs:enable
	return array(
		'pays'     => $pays,
		'cp'       => $cp,
		'palettes' => $palettes,
		'options'  => $options,
	);
}

/**
 * Calcul du calculateur pour un état donné (même algorithme que assets/js/livraison-page.js).
 */
function bb_livraison_page_calcul( array $etat ): array {
	$calcul   = bb_livraison();
	$belgique = 'BE' === $etat['pays'];
	$lignes   = bb_livraison_page_lignes( (int) $etat['palettes'] );
	$dispo    = array( 'confort' => (int) $etat['palettes'] > 0 );
	$retenus  = array( 'confort' => $dispo['confort'] && ! empty( $etat['options']['confort'] ) );
	$res      = $calcul->calculer( array( 'codePostal' => $etat['cp'], 'belgique' => $belgique, 'lignes' => $lignes, 'options' => $retenus ) );
	return array(
		'dispo'   => $dispo,
		'retenus' => $retenus,
		'res'     => $res,
	);
}

/**
 * Textes du résultat (même mise en forme que le module JS).
 */
function bb_livraison_page_resultat( array $etat, array $calcul ): array {
	$res = $calcul['res'];
	if ( null === $res['zone'] ) {
		return array(
			'ok'      => false,
			'refus'   => (string) ( $res['message'] ?? '' ),
			'zone'    => '',
			'delai'   => '',
			'detail'  => '',
			'total'   => '',
			'offerte' => false,
			'sous'    => '',
			'frais'   => null,
		);
	}
	$postes = $res['postes'];
	$parts  = array( 'Tarif unique : ' . bb_eur( (float) $postes['livraison'] ) );
	if ( null !== $postes['confort'] ) {
		$parts[] = 'Option confort : ' . bb_eur( (float) $postes['confort'] );
	}
	$frais = (float) $res['frais'];
	return array(
		'ok'      => true,
		'refus'   => '',
		'zone'    => 'Tarif unique · France métropolitaine (hors Corse) & Belgique',
		'delai'   => (string) $res['delai'],
		'detail'  => implode( ' · ', $parts ),
		'total'   => bb_eur( $frais ),
		'offerte' => false,
		'sous'    => 'TTC, options comprises',
		'frais'   => $frais,
	);
}

/**
 * Libellé du compteur de palettes.
 */
function bb_livraison_page_palettes_libelle( int $n ): string {
	return 0 === $n ? 'Colis / sacs' : $n . ' palette' . ( $n > 1 ? 's' : '' );
}

/* Feuille de style et module propres à la page Livraison. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_page( 'livraison' ) ) {
			return;
		}
		bb_style( 'livraison-page', 'livraison-page.css', array( 'bb-composants' ) );
		bb_module( 'livraison-page', 'livraison-page.js' );
	}
);
