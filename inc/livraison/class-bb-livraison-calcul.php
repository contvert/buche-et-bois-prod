<?php
/**
 * Calcul des frais de livraison — tarif unique 20 € partout en France métropolitaine (hors Corse) & Belgique.
 *
 * Classe pure : aucune dépendance à WordPress ni à WooCommerce, pour être testée seule (PHPUnit)
 * et comparée ligne à ligne avec la version JavaScript (tools/comparer-livraison.mjs).
 * Le prix facturé fait foi côté serveur ; la version JS ne sert qu'à l'affichage instantané.
 *
 * Règles commerciales :
 * - Tarif fixe unique : 20 € partout (France métropolitaine hors Corse & Belgique), sans livraison gratuite.
 * - Délai garanti : 3 à 5 jours max.
 * - Aucune erreur de zone par code postal (seules la Corse 20/2A/2B et l'outre-mer 97/98 sont refusées).
 * - Option confort (chariot élévateur) : +20 € sur les palettes.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || defined( 'BB_TESTS' ) || exit;

/**
 * Calcul des frais de livraison.
 */
final class BB_Livraison_Calcul {

	/** Tarif unique de livraison (TTC, en euros). */
	public const TARIF_UNIQUE = 20.0;

	/** Délai garanti de livraison. */
	public const DELAI_UNIQUE = '3 à 5 jours max';

	/** Message quand la destination n'est pas desservie (Corse / outre-mer). */
	public const ERREUR_ZONE = 'Zone non livrée (Corse et outre-mer non desservis)';

	/** Texte affiché pour la Corse et l'outre-mer. */
	public const MESSAGE_NON_DESSERVI = 'Désolé, nous ne livrons pas la Corse ni l’outre-mer. Nous livrons toute la France métropolitaine et la Belgique au tarif unique de 20 €.';

	/** Délai indicatif (aligné sur le délai garanti). */
	public const DELAI_VRAC = '3 à 5 jours max';

	/** @var array<int, array{nom:string,delai:string,p1:float,p2:float,colis:float,proche:bool}> */
	private array $zones = array();

	/**
	 * @param array $donnees Contenu de data/livraison.json.
	 */
	public function __construct( array $donnees ) {
		$tarif = isset( $donnees['tarif_unique'] ) ? (float) $donnees['tarif_unique'] : self::TARIF_UNIQUE;
		foreach ( ( $donnees['zones'] ?? array() ) as $num => $z ) {
			$this->zones[ (int) $num ] = array(
				'nom'    => (string) ( $z['nom'] ?? 'France métropolitaine (hors Corse) & Belgique – tarif unique' ),
				'delai'  => (string) ( $z['delai'] ?? self::DELAI_UNIQUE ),
				'p1'     => isset( $z['une_palette'] ) ? (float) $z['une_palette'] : $tarif,
				'p2'     => isset( $z['deux_palettes'] ) ? (float) $z['deux_palettes'] : $tarif,
				'colis'  => isset( $z['colis_seuls'] ) ? (float) $z['colis_seuls'] : $tarif,
				'proche' => ! empty( $z['proche'] ),
			);
		}
		if ( ! isset( $this->zones[1] ) ) {
			$this->zones[1] = array(
				'nom'    => 'France métropolitaine (hors Corse) & Belgique – tarif unique',
				'delai'  => self::DELAI_UNIQUE,
				'p1'     => $tarif,
				'p2'     => $tarif,
				'colis'  => $tarif,
				'proche' => false,
			);
		}
	}

	/**
	 * Crée le calcul à partir d'un fichier JSON.
	 */
	public static function depuis_fichier( string $chemin ): self {
		$json    = is_readable( $chemin ) ? (string) file_get_contents( $chemin ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$donnees = json_decode( $json, true );
		return new self( is_array( $donnees ) ? $donnees : array() );
	}

	/**
	 * Données d'une zone (zone unique = 1), ou null.
	 *
	 * @return array{nom:string,delai:string,p1:float,p2:float,colis:float,proche:bool}|null
	 */
	public function zone( int $numero ): ?array {
		return $this->zones[ $numero ] ?? null;
	}

	/**
	 * Raison pour laquelle un code postal n'est pas desservi : 'corse', 'outre-mer', ou '' s'il l'est.
	 * Un code postal vide ou incomplet n'est jamais bloquant (tarif unique 20 € par défaut).
	 */
	public function motif_refus( string $code_postal, bool $belgique = false ): string {
		if ( $belgique ) {
			return '';
		}
		$brut = strtoupper( trim( $code_postal ) );
		if ( '' === $brut ) {
			return '';
		}
		if ( 0 === strpos( $brut, '2A' ) || 0 === strpos( $brut, '2B' ) ) {
			return 'corse';
		}
		$cp = (string) preg_replace( '/\D/', '', $brut );
		if ( strlen( $cp ) < 2 ) {
			return '';
		}
		$dep = substr( $cp, 0, 2 );
		if ( '20' === $dep ) {
			return 'corse';
		}
		if ( '97' === $dep || '98' === $dep ) {
			return 'outre-mer';
		}
		return '';
	}

	/**
	 * Zone unique (1) pour toute la France métropolitaine (hors Corse) et la Belgique,
	 * ou null uniquement pour la Corse et l'outre-mer.
	 */
	public function zone_pour( string $code_postal, bool $belgique = false ): ?int {
		if ( $belgique ) {
			return 1;
		}
		if ( '' !== $this->motif_refus( $code_postal, false ) ) {
			return null;
		}
		return 1;
	}

	/**
	 * Calcule les frais (tarif unique 20 € partout, sans livraison gratuite).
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
				'motif'    => $motif ? $motif : 'corse',
				'message'  => self::MESSAGE_NON_DESSERVI,
			);
		}

		$zone        = $this->zones[ $z ];
		$a_des_items = ( $palettes > 0 || $colis > 0 || $tonnes > 0 );

		if ( $a_des_items ) {
			$tarif               = (float) $zone['p1'];
			$detail[]            = array( 'Livraison (tarif unique)', $tarif );
			$frais              += $tarif;
			$postes['livraison'] = $tarif;
		}

		if ( ! empty( $options['confort'] ) && $palettes > 0 ) {
			$detail[]          = array( 'Option confort', 20.0 );
			$frais            += 20.0;
			$postes['confort'] = 20.0;
		}

		return array(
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
	}
}
