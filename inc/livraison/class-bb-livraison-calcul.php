<?php
/**
 * Calcul des frais de livraison — portage PHP fidèle de js/livraison.js (pack de passation).
 *
 * Classe pure : aucune dépendance à WordPress ni à WooCommerce, pour être testée seule (PHPUnit)
 * et comparée ligne à ligne avec la version JavaScript (tools/comparer-livraison.mjs).
 * Le prix facturé fait foi côté serveur ; la version JS ne sert qu'à l'affichage instantané.
 *
 * Lignes : [ [ 'prix' => 285, 'quantite' => 2, 'type' => 'bois'|'pal'|'colis'|'vrac' ], … ]
 *   - bois  : palette de bois (compte comme palette, et pour l'option rangement)
 *   - pal   : autre palette (compressées, granulés)
 *   - colis : sac, carton, colis
 *   - vrac  : granulés en vrac, quantite = tonnes
 * Options : [ 'confort' => bool, 'rangement' => bool, 'express' => bool ]
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || defined( 'BB_TESTS' ) || exit;

/**
 * Calcul des frais de livraison.
 */
final class BB_Livraison_Calcul {

	/** Message quand la zone est inconnue ou non desservie (texte de js/livraison.js). */
	public const ERREUR_ZONE = 'Code postal requis ou zone non livrée';

	/** Texte affiché pour la Corse et l'outre-mer (assistant NavC). */
	public const MESSAGE_NON_DESSERVI = 'Désolé, nous ne livrons pas la Corse. Nous livrons toute la France métropolitaine et la Belgique.';

	/** Délai indicatif des granulés en vrac (fiche produit, FAQ). */
	public const DELAI_VRAC = 'environ 3 à 4 semaines';

	/** @var string[] */
	private array $zone1;
	/** @var string[] */
	private array $zone2;
	/** @var string[] */
	private array $zone3;
	/** @var array<int, array{nom:string,delai:string,p1:float,p2:float,colis:float,proche:bool}> */
	private array $zones = array();

	/**
	 * @param array $donnees Contenu de data/livraison.json.
	 */
	public function __construct( array $donnees ) {
		$this->zone1 = array_map( 'strval', $donnees['zone1_codes_postaux'] ?? array() );
		$this->zone2 = array_map( 'strval', $donnees['zone2_codes_postaux'] ?? array() );
		$this->zone3 = array_map( 'strval', $donnees['zone3_departements'] ?? array() );
		foreach ( ( $donnees['zones'] ?? array() ) as $num => $z ) {
			$this->zones[ (int) $num ] = array(
				'nom'    => (string) $z['nom'],
				'delai'  => (string) $z['delai'],
				'p1'     => (float) $z['une_palette'],
				'p2'     => (float) $z['deux_palettes'],
				'colis'  => (float) $z['colis_seuls'],
				'proche' => (bool) $z['proche'],
			);
		}
	}

	/**
	 * Crée le calcul à partir d'un fichier JSON.
	 */
	public static function depuis_fichier( string $chemin ): self {
		$json = is_readable( $chemin ) ? (string) file_get_contents( $chemin ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$donnees = json_decode( $json, true );
		return new self( is_array( $donnees ) ? $donnees : array() );
	}

	/**
	 * Données d'une zone (1 à 4), ou null.
	 *
	 * @return array{nom:string,delai:string,p1:float,p2:float,colis:float,proche:bool}|null
	 */
	public function zone( int $numero ): ?array {
		return $this->zones[ $numero ] ?? null;
	}

	/**
	 * Raison pour laquelle un code postal n'est pas desservi : 'cp' (absent ou invalide), 'corse', 'outre-mer', ou '' s'il l'est.
	 */
	public function motif_refus( string $code_postal, bool $belgique = false ): string {
		if ( $belgique ) {
			return '';
		}
		$brut = strtoupper( trim( $code_postal ) );
		// Les départements corses s'écrivent 2A / 2B ; les codes postaux, eux, commencent par 20.
		if ( 0 === strpos( $brut, '2A' ) || 0 === strpos( $brut, '2B' ) ) {
			return 'corse';
		}
		$cp = (string) preg_replace( '/\D/', '', $brut );
		if ( strlen( $cp ) < 2 ) {
			return 'cp';
		}
		$dep = substr( $cp, 0, 2 );
		if ( '20' === $dep ) {
			return 'corse';
		}
		// Outre-mer (97x, 98x) : hors France métropolitaine, non desservi (règle du prompt, absente de js/livraison.js).
		if ( '97' === $dep || '98' === $dep ) {
			return 'outre-mer';
		}
		return '';
	}

	/**
	 * Zone de livraison (1 à 4) d'un code postal, ou null si non desservi. Équivalent de zonePour().
	 */
	public function zone_pour( string $code_postal, bool $belgique = false ): ?int {
		if ( $belgique ) {
			return 4;
		}
		if ( '' !== $this->motif_refus( $code_postal, false ) ) {
			return null;
		}
		$cp = (string) preg_replace( '/\D/', '', $code_postal );
		if ( 5 === strlen( $cp ) && in_array( $cp, $this->zone1, true ) ) {
			return 1;
		}
		if ( 5 === strlen( $cp ) && in_array( $cp, $this->zone2, true ) ) {
			return 2;
		}
		if ( in_array( substr( $cp, 0, 2 ), $this->zone3, true ) ) {
			return 3;
		}
		return 4;
	}

	/**
	 * Calcule les frais. Équivalent de calculer() : mêmes clés, mêmes libellés, même ordre du détail.
	 *
	 * Clés ajoutées par rapport à la version JS (ignorées par la comparaison) :
	 * motif (raison d'un refus), message, postes (montants par poste), delai_vrac.
	 *
	 * @param array{codePostal?:string,belgique?:bool,lignes?:array,options?:array} $entree Entrée.
	 */
	public function calculer( array $entree ): array {
		$code_postal = (string) ( $entree['codePostal'] ?? '' );
		$belgique    = ! empty( $entree['belgique'] );
		$lignes      = (array) ( $entree['lignes'] ?? array() );
		$options     = (array) ( $entree['options'] ?? array() );

		$z        = $this->zone_pour( $code_postal, $belgique );
		$produits = 0.0;
		$palettes = 0;
		$bois     = 0;
		$colis    = 0;
		$tonnes   = 0.0;
		foreach ( $lignes as $l ) {
			$quantite  = (float) ( $l['quantite'] ?? 0 );
			$type      = (string) ( $l['type'] ?? '' );
			$produits += (float) ( $l['prix'] ?? 0 ) * $quantite;
			if ( 'pal' === $type || 'bois' === $type ) {
				$palettes += (int) $quantite;
			}
			if ( 'bois' === $type ) {
				$bois += (int) $quantite;
			}
			if ( 'colis' === $type ) {
				$colis += (int) $quantite;
			}
			if ( 'vrac' === $type ) {
				$tonnes += $quantite;
			}
		}

		$detail  = array();
		$frais   = 0.0;
		$cadeaux = array();
		$erreurs = array();
		$postes  = array(
			'livraison' => 0.0,
			'soufflage' => 0.0,
			'confort'   => null,
			'rangement' => null,
			'express'   => null,
		);

		if ( null === $z ) {
			$motif = $this->motif_refus( $code_postal, $belgique );
			return array(
				'zone'     => null,
				'produits' => $produits,
				'frais'    => null,
				'total'    => null,
				'detail'   => $detail,
				'cadeaux'  => $cadeaux,
				'erreurs'  => array( self::ERREUR_ZONE ),
				'motif'    => $motif ? $motif : 'cp',
				'message'  => in_array( $motif, array( 'corse', 'outre-mer' ), true ) ? self::MESSAGE_NON_DESSERVI : '',
			);
		}

		$zone = $this->zones[ $z ];

		if ( $palettes >= 3 ) {
			$detail[]  = array( 'Livraison', 0 );
			$cadeaux[] = 'Livraison offerte';
			$cadeaux[] = "1 boîte d'allume-feux";
		} elseif ( 2 === $palettes ) {
			$detail[]            = array( 'Livraison (2 palettes)', $zone['p2'] );
			$frais              += $zone['p2'];
			$postes['livraison'] = $zone['p2'];
		} elseif ( 1 === $palettes ) {
			$detail[]            = array( 'Livraison (1 palette)', $zone['p1'] );
			$frais              += $zone['p1'];
			$postes['livraison'] = $zone['p1'];
		} elseif ( $colis > 0 ) {
			$detail[]            = array( 'Livraison (colis)', $zone['colis'] );
			$frais              += $zone['colis'];
			$postes['livraison'] = $zone['colis'];
		}

		if ( $tonnes > 0 ) {
			if ( $tonnes < 2 ) {
				$erreurs[] = 'Vrac : minimum 2 tonnes';
			}
			if ( $tonnes >= 3 ) {
				$detail[] = array( 'Forfait soufflage', 0 );
			} else {
				$detail[]            = array( 'Forfait soufflage', 35 );
				$frais              += 35;
				$postes['soufflage'] = 35.0;
			}
		}

		if ( ! empty( $options['confort'] ) && $palettes > 0 ) {
			$p                 = $palettes >= 5 ? 0 : 20;
			$detail[]          = array( 'Option confort', $p );
			$frais            += $p;
			$postes['confort'] = (float) $p;
		}
		if ( ! empty( $options['rangement'] ) && $zone['proche'] && $bois > 0 ) {
			$detail[]            = array( 'Rangement', 20 * $bois );
			$frais              += 20 * $bois;
			$postes['rangement'] = (float) ( 20 * $bois );
		}
		if ( ! empty( $options['express'] ) && $zone['proche'] ) {
			$detail[]          = array( 'Express 24 h', 20 );
			$frais            += 20;
			$postes['express'] = 20.0;
		}

		$resultat = array(
			'zone'                      => $z,
			'nom'                       => $zone['nom'],
			'delai'                     => $zone['delai'],
			'p1'                        => $zone['p1'],
			'p2'                        => $zone['p2'],
			'colis'                     => $zone['colis'],
			'proche'                    => $zone['proche'],
			'palettes'                  => $palettes,
			'produits'                  => $produits,
			'frais'                     => $frais,
			'total'                     => $produits + $frais,
			'detail'                    => $detail,
			'cadeaux'                   => $cadeaux,
			'erreurs'                   => $erreurs,
			'optionsProchesDisponibles' => $zone['proche'],
			'postes'                    => $postes,
		);
		if ( $tonnes > 0 ) {
			$resultat['delai_vrac'] = self::DELAI_VRAC;
		}
		return $resultat;
	}
}
