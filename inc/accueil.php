<?php
/**
 * Données de l'accueil (ChantierCAccueil.dc.html).
 * Textes repris de la maquette ; les prix viennent toujours du catalogue WooCommerce (par SKU).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Étoiles scintillantes de la diapositive de Noël : même générateur pseudo-aléatoire (graine 11)
 * que la maquette, donc mêmes positions.
 *
 * @return array<int, array{x:string,y:string,s:int,d:string,dl:string}>
 */
function bb_accueil_etoiles(): array {
	$graine = 11;
	$r      = static function () use ( &$graine ): float {
		$graine = ( $graine * 9301 + 49297 ) % 233280;
		return $graine / 233280;
	};
	$etoiles = array();
	for ( $i = 0; $i < 22; $i++ ) {
		$etoiles[] = array(
			'x'  => number_format( $r() * 100, 1, '.', '' ),
			'y'  => number_format( $r() * 100, 1, '.', '' ),
			's'  => (int) round( 8 + $r() * 18 ),
			'd'  => number_format( 2 + $r() * 3, 1, '.', '' ),
			'dl' => number_format( -$r() * 4, 1, '.', '' ),
		);
	}
	return $etoiles;
}

/**
 * Bandeau de prix défilant.
 *
 * @return array<int, array{0:string,1:string}>
 */
function bb_accueil_bandeau(): array {
	$vrac2 = bb_prix_sku( 'BB-GV-2T' );
	$liste = array(
		array( 'Extra sec 30 cm · 2 m³', bb_prix_sku( 'BB-BES-30-20' ) ),
		array( 'Sec 33 cm · 1,7 m³', bb_prix_sku( 'BB-BS-33-17' ) ),
		array( 'Granulés Premium · palette', bb_prix_sku( 'BB-GP-5' ) ),
		array( 'Bûches de nuit · 10 paquets', bb_prix_sku( 'BB-BN-1' ) ),
		array( 'Allume-feux · la boîte', bb_prix_sku( 'BB-AF-1' ) ),
		array( 'Granulés en vrac · la tonne', null !== $vrac2 ? $vrac2 / 2 : null ),
	);
	$sortie = array();
	foreach ( $liste as list( $libelle, $prix ) ) {
		if ( null !== $prix ) {
			$sortie[] = array( $libelle, bb_eur( $prix ) );
		}
	}
	return $sortie;
}

/**
 * Les incontournables : 4 produits, formats choisis par la maquette.
 */
function bb_accueil_incontournables(): array {
	$cartes = array(
		array(
			'id'    => 'bes',
			'name'  => 'Bois extra sec',
			'cat'   => 'Bois de chauffage',
			'tx'    => 'bb-tx-bois',
			'badge' => 'Meilleur rendement',
			'note'  => 'le plus vendu !',
			'specs' => array( 'HUMIDITÉ < 15 %', 'FEUILLUS', 'PRÊT À BRÛLER' ),
			'fmts'  => array( 'BB-BES-25-20' => '25 cm · 2 m³', 'BB-BES-30-20' => '30 cm · 2 m³', 'BB-BES-40-20' => '40 cm · 2 m³', 'BB-BES-50-20' => '50 cm · 2 m³', 'BB-BES-30-13' => '30 cm · 1,3 m³', 'BB-BES-50-13' => '50 cm · 1,3 m³' ),
		),
		array(
			'id'    => 'bc',
			'name'  => 'Bûches Confort',
			'cat'   => 'Bûches compressées',
			'tx'    => 'bb-tx-compresse',
			'badge' => 'Jour & nuit',
			'note'  => '',
			'specs' => array( 'SANS COLLE NI ADDITIF', 'STOCKAGE INTÉRIEUR' ),
			'fmts'  => array( 'BB-BC-1' => '12 packs', 'BB-BC-2' => '24 packs', 'BB-BC-3' => '48 packs', 'BB-BC-4' => 'Palette 96 packs' ),
		),
		array(
			'id'    => 'gp',
			'name'  => 'Granulés Premium',
			'cat'   => 'Granulés',
			'tx'    => 'bb-tx-granule',
			'badge' => '',
			'note'  => '',
			'specs' => array( 'SACS OU PALETTE', 'POÊLE À GRANULÉS' ),
			'fmts'  => array( 'BB-GP-1' => '10 sacs', 'BB-GP-2' => '20 sacs', 'BB-GP-4' => '40 sacs', 'BB-GP-5' => 'Palette 66 sacs' ),
		),
		array(
			'id'    => 'bs',
			'name'  => 'Bois sec',
			'cat'   => 'Bois de chauffage',
			'tx'    => 'bb-tx-bois',
			'badge' => '',
			'note'  => '',
			'specs' => array( 'HUMIDITÉ < 23 %', 'TOUS FOYERS' ),
			'fmts'  => array( 'BB-BS-33-17' => '33 cm · ballot 1,7 m³', 'BB-BS-33-20' => '33 cm · 2 m³', 'BB-BS-50-20' => '50 cm · 2 m³', 'BB-BS-25-20' => '25 cm · 2 m³' ),
		),
	);
	foreach ( $cartes as &$carte ) {
		$carte['href'] = bb_url_produit( $carte['id'] );
		$options       = array();
		foreach ( $carte['fmts'] as $sku => $libelle ) {
			$option = bb_option_sku( $sku, $libelle );
			if ( $option && null !== $option['prix'] ) {
				$options[] = $option;
			}
		}
		$carte['fmts'] = $options;
	}
	unset( $carte );
	return array_values( array_filter( $cartes, static fn( $c ) => ! empty( $c['fmts'] ) ) );
}

/**
 * Questionnaire « le bon combustible en 3 questions » : questions, icônes et recommandations
 * (logique recFor() de la maquette, à l'identique). Transmis au module JS en JSON.
 */
function bb_accueil_quiz(): array {
	$icones = array(
		'poele'     => 'M12 10h24v30H12zM18 16h12v14H18zM20 4v6M28 4v6M10 40h28',
		'insert'    => 'M4 4h40v40H4zM12 14h24v20H12zM16 30h16',
		'cheminee'  => 'M6 44V14L24 4l18 10v30M14 44V26h20v18',
		'granule'   => 'M12 8h24v34H12zM18 14h12M18 34h2M24 34h2M30 34h2M21 30h2M27 30h2M18 20h12v6H18z',
		'principal' => 'M8 20L24 6l16 14v22H8zM20 42V28h8v14',
		'appoint'   => 'M24 6v6M24 36v6M6 24h6M36 24h6M24 16a8 8 0 1 0 0 16a8 8 0 0 0 0-16z',
		'abri'      => 'M4 20L24 6l20 14M10 18v24h28V18M16 30h16M16 36h16',
		'interieur' => 'M6 42V10h36v32M14 42V24h10v18M30 20h6v8h-6z',
		'peu'       => 'M14 14h20v28H14zM14 22h20M14 30h20',
	);
	$questions = array(
		array( 'title' => 'Quel est votre appareil ?', 'opts' => array( array( 'poele', 'Poêle à bois', 'Bûches classiques' ), array( 'insert', 'Insert / foyer fermé', 'Encastré dans la cheminée' ), array( 'cheminee', 'Cheminée ouverte', 'Feu d\'ambiance' ), array( 'granule', 'Poêle à granulés', 'Pellets' ) ) ),
		array( 'title' => 'C\'est votre chauffage…', 'opts' => array( array( 'principal', 'Principal', 'Tout l\'hiver, tous les jours' ), array( 'appoint', 'D\'appoint', 'Quelques flambées' ) ) ),
		array( 'title' => 'Où stockez-vous ?', 'opts' => array( array( 'abri', 'Abri extérieur', 'Bûcher, appentis, garage' ), array( 'interieur', 'En intérieur', 'Cave, cellier, pièce' ), array( 'peu', 'Peu de place', 'Appartement, petit espace' ) ) ),
	);

	// Recommandations de la maquette, chacune liée à sa variation (prix lu dans le catalogue).
	$r = static function ( string $id, string $nom, string $sku, string $fmt, string $tx, string $why, string $alt ): array {
		$option = bb_option_sku( $sku, $fmt );
		return array(
			'name'     => $nom,
			'cle'      => $id,
			'fmt'      => $fmt,
			'tx'       => $tx,
			'image'    => bb_image_produit( $id, 'carte' ),
			'image_hd' => bb_image_produit( $id, 'full' ),
			'why'      => $why,
			'alt'      => $alt,
			'href'     => bb_url_produit( $id ),
			'id'       => $option ? $option['id'] : 0,
			'price'    => $option ? $option['prix'] : null,
		);
	};
	$recs = array(
		'gp_palette'   => $r( 'gp', 'Granulés Premium', 'BB-GP-5', 'palette 66 sacs', 'bb-tx-granule', 'Pour un poêle à granulés en chauffage principal, la palette complète vous couvre et compte pour l\'offre livraison offerte.', 'Moins de place ? Granulés Premium en 10 sacs, 55 €.' ),
		'gc_sacs'      => $r( 'gc', 'Granulés Confort', 'BB-GC-1', '10 sacs', 'bb-tx-granule', 'Des sacs faciles à ranger, à recommander au fil de la saison.', 'Usage intensif ? La palette de 70 sacs Confort est à 349 €.' ),
		'bc_palette'   => $r( 'bc', 'Bûches Confort', 'BB-BC-4', 'palette 96 packs', 'bb-tx-compresse', 'Compactes et propres, les bûches compressées se stockent en intérieur et chauffent jour et nuit.', 'Pour tenir la nuit : Bûches de nuit, 30 € les 10 paquets.' ),
		'bc_24'        => $r( 'bc', 'Bûches Confort', 'BB-BC-2', '24 packs', 'bb-tx-compresse', 'Un format compact pour des flambées régulières sans encombrer.', 'Pour une flamme vive : Bûches de jour premium, 80 €.' ),
		'bs_50'        => $r( 'bs', 'Bois sec', 'BB-BS-50-20', '50 cm · 2 m³', 'bb-tx-bois', 'Les grandes bûches de 50 cm conviennent aux foyers ouverts, au meilleur prix au m³.', 'Allumage plus facile : Bois extra sec 50 cm · 2 m³, 259 €.' ),
		'bs_ballot'    => $r( 'bs', 'Bois sec', 'BB-BS-33-17', '33 cm · ballot 1,7 m³', 'bb-tx-bois', 'Un ballot pour profiter de flambées sans surstocker.', 'Pensez aux allume-feux naturels : 8 € la boîte.' ),
		'bes_40_20'    => $r( 'bes', 'Bois extra sec', 'BB-BES-40-20', '40 cm · 2 m³', 'bb-tx-bois', 'Un foyer fermé tire le meilleur d\'un bois à moins de 15 % d\'humidité : rendement maximal, vitre propre.', 'Vérifiez la profondeur de votre foyer : 30 cm existe aussi.' ),
		'bes_40_13'    => $r( 'bes', 'Bois extra sec', 'BB-BES-40-13', '40 cm · 1,3 m³', 'bb-tx-bois', 'Un foyer fermé tire le meilleur d\'un bois à moins de 15 % d\'humidité : rendement maximal, vitre propre.', 'Vérifiez la profondeur de votre foyer : 30 cm existe aussi.' ),
		'bes_30_20'    => $r( 'bes', 'Bois extra sec', 'BB-BES-30-20', '30 cm · 2 m³', 'bb-tx-bois', 'Le format le plus courant pour les poêles : allumage instantané et chaleur maximale.', 'Petit poêle ? Le 25 cm existe en 2 m³ à 299 €.' ),
		'bes_30_13'    => $r( 'bes', 'Bois extra sec', 'BB-BES-30-13', '30 cm · 1,3 m³', 'bb-tx-bois', 'Le format le plus courant pour les poêles : allumage instantané et chaleur maximale.', 'Petit poêle ? Le 25 cm existe en 2 m³ à 299 €.' ),
	);
	return array(
		'questions' => array_map(
			static fn( $q ) => array(
				'title' => $q['title'],
				'opts'  => array_map( static fn( $o ) => array( 'k' => $o[0], 'label' => $o[1], 'sub' => $o[2], 'icon' => $icones[ $o[0] ] ), $q['opts'] ),
			),
			$questions
		),
		'recs'      => $recs,
	);
}

/**
 * Grille des zones de l'accueil : libellés de la maquette, tarifs lus dans data/livraison.json.
 */
function bb_accueil_zones(): array {
	$libelles = array(
		1 => array( 'Zone 1', 'Moins de 20 km', 'sous 48 h' ),
		2 => array( 'Zone 2', 'De 20 à 35 km', '48 à 72 h' ),
		3 => array( 'Zone 3', 'Départements voisins', '3 à 7 jours' ),
		4 => array( 'Zone 4', 'Partout ailleurs', '7 à 15 jours' ),
	);
	$zones = array();
	foreach ( $libelles as $num => list( $n, $nom, $delai ) ) {
		$z = bb_livraison()->zone( $num );
		if ( $z ) {
			$zones[ $num ] = array( 'n' => $n, 'name' => $nom, 'delay' => $delai, 'p1' => $z['p1'], 'p2' => $z['p2'] );
		}
	}
	return $zones;
}

/* Feuilles de style et module propres à l'accueil. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_front_page() ) {
			return;
		}
		bb_style( 'accueil', 'accueil.css', array( 'bb-composants' ) );
		bb_module( 'accueil', 'accueil.js' );
	}
);
