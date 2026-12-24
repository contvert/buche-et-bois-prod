<?php
/**
 * Page Livraison (ChantierCLivraison.dc.html) — phase 6.
 *
 * Aucun tarif n'est recopié : zones, prix, délais de zone et seuils viennent de data/livraison.json
 * (bb_donnees( 'livraison' )) et du calcul partagé BB_Livraison_Calcul (bb_livraison()).
 * Les montants des options et les seuils (livraison offerte, confort offert, soufflage, minimum vrac)
 * sont lus en interrogeant ce calcul : la page ne peut pas contredire le prix facturé.
 *
 * Sans JavaScript, le calculateur reste utilisable : formulaire GET recalculé côté serveur.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Nombre maximal de palettes proposé par le calculateur (maquette : 12). */
const BB_LIVRAISON_PAGE_MAX = 12;

/**
 * Met la première lettre en capitale (multioctet).
 */
function bb_livraison_page_ucfirst( string $texte ): string {
	return mb_strtoupper( mb_substr( $texte, 0, 1 ) ) . mb_substr( $texte, 1 );
}

/**
 * Énumération à la française : « 71, 01, 39 et 21 ».
 *
 * @param string[] $elements Éléments.
 */
function bb_livraison_page_liste( array $elements ): string {
	$elements = array_values( array_map( 'strval', $elements ) );
	if ( count( $elements ) < 2 ) {
		return implode( '', $elements );
	}
	$dernier = array_pop( $elements );
	return implode( ', ', $elements ) . ' et ' . $dernier;
}

/**
 * Lignes de calcul du calculateur : n palettes de bois, ou un colis seul si n = 0.
 * Toutes les palettes sont comptées « bois » : c'est le cas du point d'accès REST par défaut (bois = palettes).
 */
function bb_livraison_page_lignes( int $palettes ): array {
	return $palettes > 0
		? array( array( 'prix' => 0, 'quantite' => $palettes, 'type' => 'bois' ) )
		: array( array( 'prix' => 0, 'quantite' => 1, 'type' => 'colis' ) );
}

/**
 * Zones pour l'affichage, générées depuis livraison.json : « Zone 1 – moins de 20 km » → « Zone 1 » + « Moins de 20 km »,
 * « Autres départements et Belgique – prix fixe » → « Zone 4 » + nom entier.
 *
 * @return array<int, array{n:string,name:string,delay:string,p1:float,p2:float,c:float,proche:bool}>
 */
function bb_livraison_page_zones(): array {
	$zones = array();
	foreach ( (array) ( bb_donnees( 'livraison' )['zones'] ?? array() ) as $num => $brut ) {
		$z = bb_livraison()->zone( (int) $num );
		if ( ! $z ) {
			continue;
		}
		// « Zone 1 – moins de 20 km » : préfixe repris ; « Autres départements et Belgique – prix fixe » : nom entier.
		$morceaux = explode( ' – ', $z['nom'], 2 );
		$prefixe  = 2 === count( $morceaux ) && 0 === strpos( $morceaux[0], 'Zone ' );
		$zones[ (int) $num ] = array(
			'n'      => $prefixe ? $morceaux[0] : 'Zone ' . (int) $num,
			'name'   => bb_livraison_page_ucfirst( $prefixe ? $morceaux[1] : $z['nom'] ),
			'delay'  => $z['delai'],
			'p1'     => $z['p1'],
			'p2'     => $z['p2'],
			'c'      => $z['colis'],
			'proche' => $z['proche'],
		);
	}
	ksort( $zones );
	return $zones;
}

/**
 * Règles affichées (montants et seuils), lues en interrogeant le calcul partagé.
 *
 * @return array{offerte:int,max:float,confort:?float,confort_offert:int,rangement:?float,express:?float,proches:string,departements:string,soufflage:?float,soufflage_offert:int,vrac_min:int,delai_vrac:string,prix_tonne:?float}
 */
function bb_livraison_page_regles(): array {
	static $regles = null;
	if ( null !== $regles ) {
		return $regles;
	}
	$donnees = bb_donnees( 'livraison' );
	$calcul  = bb_livraison();
	$zones   = bb_livraison_page_zones();

	// Code postal d'une zone « proche » (options rangement / express), sinon la Belgique.
	$cp_proche = (string) ( $donnees['zone1_codes_postaux'][0] ?? ( $donnees['zone2_codes_postaux'][0] ?? '' ) );
	$essai     = static function ( array $lignes, array $options = array() ) use ( $calcul, $cp_proche ): array {
		return $calcul->calculer(
			array(
				'codePostal' => $cp_proche,
				'belgique'   => '' === $cp_proche,
				'lignes'     => $lignes,
				'options'    => $options,
			)
		);
	};
	$poste     = static fn( array $res, string $cle ): ?float => isset( $res['postes'][ $cle ] ) ? (float) $res['postes'][ $cle ] : null;
	$vrac      = static fn( int $t ): array => array( array( 'prix' => 0, 'quantite' => $t, 'type' => 'vrac' ) );

	// Seuil de livraison offerte (premier nombre de palettes avec un cadeau « Livraison offerte »).
	$offerte = 0;
	for ( $n = 1; $n <= BB_LIVRAISON_PAGE_MAX && ! $offerte; $n++ ) {
		$offerte = ! empty( $essai( bb_livraison_page_lignes( $n ) )['cadeaux'] ) ? $n : 0;
	}
	// Option confort offerte à partir de…
	$confort_offert = 0;
	for ( $n = 1; $n <= 20 && ! $confort_offert; $n++ ) {
		$confort_offert = 0.0 === $poste( $essai( bb_livraison_page_lignes( $n ), array( 'confort' => true ) ), 'confort' ) ? $n : 0;
	}
	// Vrac : minimum (aucune erreur) et soufflage offert à partir de…
	$vrac_min = 0;
	for ( $t = 1; $t <= 10 && ! $vrac_min; $t++ ) {
		$vrac_min = empty( $essai( $vrac( $t ) )['erreurs'] ) ? $t : 0;
	}
	$soufflage_offert = 0;
	for ( $t = max( 1, $vrac_min ); $t <= 10 && ! $soufflage_offert; $t++ ) {
		$soufflage_offert = 0.0 === $poste( $essai( $vrac( $t ) ), 'soufflage' ) ? $t : 0;
	}

	// Plafond : tarif le plus élevé de la grille (« jamais plus de 35 € »).
	$max = 0.0;
	foreach ( $zones as $z ) {
		$max = max( $max, $z['p1'], $z['p2'], $z['c'] );
	}
	$proches = array_keys( array_filter( $zones, static fn( $z ) => $z['proche'] ) );

	$un        = bb_livraison_page_lignes( 1 );
	$vrac_2t   = function_exists( 'bb_prix_sku' ) ? bb_prix_sku( 'BB-GV-2T' ) : null;
	$regles    = array(
		'offerte'          => $offerte,
		'max'              => $max,
		'confort'          => $poste( $essai( $un, array( 'confort' => true ) ), 'confort' ),
		'confort_offert'   => $confort_offert,
		'rangement'        => $poste( $essai( $un, array( 'rangement' => true ) ), 'rangement' ),
		'express'          => $poste( $essai( $un, array( 'express' => true ) ), 'express' ),
		'proches'          => ( count( $proches ) > 1 ? 'Zones ' : 'Zone ' ) . bb_livraison_page_liste( $proches ),
		'departements'     => bb_livraison_page_liste( (array) ( $donnees['zone3_departements'] ?? array() ) ),
		'soufflage'        => $poste( $essai( $vrac( max( 1, $vrac_min ) ) ), 'soufflage' ),
		'soufflage_offert' => $soufflage_offert,
		'vrac_min'         => $vrac_min,
		'delai_vrac'       => BB_Livraison_Calcul::DELAI_VRAC,
		// Prix de la tonne : variation 2 tonnes du catalogue (même lecture que le bandeau de l'accueil).
		'prix_tonne'       => null !== $vrac_2t ? $vrac_2t / 2 : null,
	);
	return $regles;
}

/**
 * Montant d'option « +20 € », ou « [PRIX] » si le calcul ne le fournit pas.
 */
function bb_livraison_page_plus( ?float $montant ): string {
	return null === $montant ? '[PRIX]' : '+' . bb_eur( $montant );
}

/**
 * Options du calculateur et des cartes (textes de la maquette, montants du calcul).
 *
 * @return array<string, array{t:string,p:string,d:string,k:string,carte_p:string,carte_d:string,carte_t:string}>
 */
function bb_livraison_page_options(): array {
	$r = bb_livraison_page_regles();
	return array(
		'confort'   => array(
			't'       => 'Livraison confort',
			'p'       => bb_livraison_page_plus( $r['confort'] ) . ' · offerte dès ' . $r['confort_offert'] . ' palettes',
			'd'       => 'Palette posée au chariot élévateur pour les accès difficiles.',
			'k'       => 'Accès difficile',
			'carte_t' => 'Livraison confort',
			'carte_p' => bb_livraison_page_plus( $r['confort'] ) . ', offerte dès ' . $r['confort_offert'] . ' palettes',
			'carte_d' => "La palette est posée au chariot élévateur à l'endroit convenu : allée étroite, pente, terrain meuble. Précisez-nous l'accès à la commande.",
		),
		'rangement' => array(
			't'       => 'Rangement',
			'p'       => bb_livraison_page_plus( $r['rangement'] ) . ' par palette',
			'd'       => "On range le bois à l'endroit choisi. " . $r['proches'] . ' uniquement.',
			'k'       => $r['proches'],
			'carte_t' => 'Rangement',
			'carte_p' => bb_livraison_page_plus( $r['rangement'] ) . ' par palette',
			'carte_d' => "Notre livreur range le bois à l'endroit choisi, bûcher ou abri. Disponible autour du dépôt.",
		),
		'express'   => array(
			't'       => 'Express 24 h',
			'p'       => bb_livraison_page_plus( $r['express'] ),
			'd'       => 'Livré sous 24 h. ' . $r['proches'] . ' uniquement.',
			'k'       => $r['proches'],
			'carte_t' => 'Express 24 h',
			'carte_p' => bb_livraison_page_plus( $r['express'] ),
			'carte_d' => 'Besoin urgent ? Livraison sous 24 h autour du dépôt, selon disponibilité.',
		),
	);
}

/**
 * État du calculateur demandé par l'URL (formulaire sans JavaScript). Lecture seule : pas de nonce.
 *
 * @return array{pays:string,cp:string,palettes:int,options:array{confort:bool,rangement:bool,express:bool}}
 */
function bb_livraison_page_etat(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- formulaire GET en lecture seule.
	$pays     = isset( $_GET['pays'] ) && 'BE' === strtoupper( sanitize_text_field( wp_unslash( $_GET['pays'] ) ) ) ? 'BE' : 'FR';
	$cp       = isset( $_GET['cp'] ) ? substr( (string) preg_replace( '/[^0-9AB]/', '', strtoupper( sanitize_text_field( wp_unslash( $_GET['cp'] ) ) ) ), 0, 5 ) : '';
	$palettes = isset( $_GET['palettes'] ) ? max( 0, min( BB_LIVRAISON_PAGE_MAX, absint( wp_unslash( $_GET['palettes'] ) ) ) ) : 1;
	$options  = array();
	foreach ( array( 'confort', 'rangement', 'express' ) as $cle ) {
		$options[ $cle ] = ! empty( $_GET[ $cle ] );
	}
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
 *
 * 1. Disponibilité des options : on demande au calcul partagé le résultat avec toutes les options ;
 *    une option est disponible si son poste n'est pas nul (confort : au moins une palette, D23 ;
 *    rangement : zone proche et palettes ; express : zone proche). Sans zone connue, on teste la zone 4.
 * 2. Calcul réel avec les options cochées et disponibles.
 *
 * @param array $etat État (voir bb_livraison_page_etat()).
 */
function bb_livraison_page_calcul( array $etat ): array {
	$calcul   = bb_livraison();
	$belgique = 'BE' === $etat['pays'];
	$lignes   = bb_livraison_page_lignes( (int) $etat['palettes'] );
	$toutes   = array( 'confort' => true, 'rangement' => true, 'express' => true );

	$sonde = $calcul->calculer( array( 'codePostal' => $etat['cp'], 'belgique' => $belgique, 'lignes' => $lignes, 'options' => $toutes ) );
	if ( null === $sonde['zone'] ) {
		$sonde = $calcul->calculer( array( 'codePostal' => '', 'belgique' => true, 'lignes' => $lignes, 'options' => $toutes ) );
	}
	$dispo   = array();
	$retenus = array();
	foreach ( $toutes as $cle => $_ ) {
		$dispo[ $cle ]   = null !== ( $sonde['postes'][ $cle ] ?? null );
		$retenus[ $cle ] = $dispo[ $cle ] && ! empty( $etat['options'][ $cle ] );
	}
	$res = $calcul->calculer( array( 'codePostal' => $etat['cp'], 'belgique' => $belgique, 'lignes' => $lignes, 'options' => $retenus ) );
	return array(
		'dispo'   => $dispo,
		'retenus' => $retenus,
		'res'     => $res,
	);
}

/**
 * Textes du résultat (même mise en forme que le module JS).
 *
 * @param array $etat   État.
 * @param array $calcul Retour de bb_livraison_page_calcul().
 * @return array{ok:bool,refus:string,zone:string,delai:string,detail:string,total:string,offerte:bool,sous:string,frais:?float}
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
	$zones  = bb_livraison_page_zones();
	$z      = $zones[ (int) $res['zone'] ] ?? array( 'n' => 'Zone ' . (int) $res['zone'], 'name' => $res['nom'] );
	$postes = $res['postes'];
	$n      = (int) $etat['palettes'];
	$parts  = array();
	if ( 0 === $n ) {
		$parts[] = 'Colis seuls : ' . bb_eur( (float) $postes['livraison'] );
	} elseif ( ! empty( $res['cadeaux'] ) ) {
		$parts[] = $n . ' palettes : livraison offerte + allume-feux offerts';
	} else {
		$parts[] = $n . ' palette' . ( $n > 1 ? 's' : '' ) . ' : ' . bb_eur( (float) $postes['livraison'] );
	}
	if ( null !== $postes['confort'] ) {
		$parts[] = 'Confort : ' . ( $postes['confort'] > 0 ? bb_eur( (float) $postes['confort'] ) : 'offerte' );
	}
	if ( null !== $postes['rangement'] ) {
		$parts[] = 'Rangement : ' . bb_eur( (float) $postes['rangement'] );
	}
	if ( null !== $postes['express'] ) {
		$parts[] = 'Express : ' . bb_eur( (float) $postes['express'] );
	}
	$frais = (float) $res['frais'];
	return array(
		'ok'      => true,
		'refus'   => '',
		'zone'    => $z['n'] . ' · ' . $z['name'],
		'delai'   => null !== $postes['express'] ? '24 h (express)' : (string) $res['delai'],
		'detail'  => implode( ' · ', $parts ),
		'total'   => 0.0 === $frais ? 'Offerte' : bb_eur( $frais ),
		'offerte' => 0.0 === $frais,
		'sous'    => 0.0 === $frais ? 'Livraison offerte' : 'TTC, options comprises',
		'frais'   => $frais,
	);
}

/**
 * Libellé du compteur de palettes.
 */
function bb_livraison_page_palettes_libelle( int $n ): string {
	return 0 === $n ? 'Colis seuls' : $n . ' palette' . ( $n > 1 ? 's' : '' );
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
