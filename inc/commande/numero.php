<?php
/**
 * Numérotation alphanumérique des commandes au format « BB-7K4M9 ».
 *
 * - Attribue un code court unique de 5 caractères sans ambiguïté (sans 0/O ni 1/I/L) sous verrou SQL.
 * - Remplace l'identifiant brut WordPress via le filtre `woocommerce_order_number`.
 * - Permet la recherche par numéro formaté (nouveau et anciens formats) sur `/aide/`, réclamations et admin WooCommerce.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Méta commande stockant le numéro formaté (ex. BB-7K4M9). */
const BB_META_COMMANDE_NUM = '_bb_commande_num';

/** Alphabet sans caractères ambigus (0, O, 1, I, L exclus) : 31 caractères. */
const BB_COMMANDE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

/**
 * Génère un code candidat au format « BB-7K4M9 » (au moins 1 lettre et 1 chiffre, sans préfixe BB/NO).
 *
 * @throws RuntimeException Si aucun code valide n'est généré.
 */
function bb_commande_generer_code(): string {
	$alphabet = BB_COMMANDE_ALPHABET;
	$max      = strlen( $alphabet ) - 1;
	for ( $essai = 0; $essai < 50; ++$essai ) {
		$code = '';
		for ( $i = 0; $i < 5; ++$i ) {
			$code .= $alphabet[ random_int( 0, $max ) ];
		}
		if ( ! preg_match( '/[A-Z]/', $code ) || ! preg_match( '/[0-9]/', $code ) ) {
			continue;
		}
		if ( 0 === strpos( $code, 'BB' ) || 0 === strpos( $code, 'NO' ) ) {
			continue;
		}
		return 'BB-' . $code;
	}
	throw new RuntimeException( 'Impossible de générer un numéro de commande.' );
}

/**
 * Indique si un numéro de commande formaté existe déjà en base.
 */
function bb_commande_numero_existe( string $num ): bool {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	$existants = wc_get_orders(
		array(
			'type'       => 'shop_order',
			'status'     => 'any',
			'limit'      => 1,
			'return'     => 'ids',
			'meta_key'   => BB_META_COMMANDE_NUM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => $num, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return ! empty( $existants );
}

/**
 * Retourne un nouveau numéro de commande unique au format « BB-7K4M9 ».
 *
 * @throws RuntimeException Si le verrou SQL échoue ou si aucun code libre n'est trouvé.
 */
function bb_commande_numero_suivant(): string {
	global $wpdb;
	$generer_unique = static function (): string {
		for ( $i = 0; $i < 25; ++$i ) {
			$candidat = bb_commande_generer_code();
			if ( ! bb_commande_numero_existe( $candidat ) ) {
				return $candidat;
			}
		}
		throw new RuntimeException( 'Impossible d’attribuer un numéro de commande unique.' );
	};

	if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
		return $generer_unique();
	}

	$verrou = 'bb_commande_compteur';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$ok = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $verrou ) );
	if ( '1' !== $ok ) {
		throw new RuntimeException( 'Impossible de verrouiller la numérotation de commande.' );
	}
	try {
		return $generer_unique();
	} finally {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $verrou ) );
	}
}

/**
 * Attribue le numéro formaté à une commande si elle n'en a pas encore.
 */
function bb_commande_attribuer_numero( WC_Order $commande ): string {
	$existant = (string) $commande->get_meta( BB_META_COMMANDE_NUM );
	if ( '' !== $existant ) {
		return $existant;
	}
	if ( 'shop_order' !== $commande->get_type() || $commande->has_status( array( 'checkout-draft', 'auto-draft', 'trash' ) ) ) {
		return '';
	}
	$num = bb_commande_numero_suivant();
	$commande->update_meta_data( BB_META_COMMANDE_NUM, $num );
	$commande->save_meta_data();
	return $num;
}

/* Attribution lors du passage de commande (tunnel classique, Store API, ou création directe). */
add_action(
	'woocommerce_checkout_order_created',
	static function ( $commande ) {
		if ( $commande instanceof WC_Order ) {
			bb_commande_attribuer_numero( $commande );
		}
	},
	5
);

add_action(
	'woocommerce_store_api_checkout_order_processed',
	static function ( $commande ) {
		if ( $commande instanceof WC_Order ) {
			bb_commande_attribuer_numero( $commande );
		}
	},
	5
);

add_action(
	'woocommerce_new_order',
	static function ( $id, $commande = null ) {
		$c = $commande instanceof WC_Order ? $commande : wc_get_order( $id );
		if ( $c instanceof WC_Order ) {
			bb_commande_attribuer_numero( $c );
		}
	},
	10,
	2
);

add_action(
	'woocommerce_order_status_changed',
	static function ( $id, $ancien, $nouveau, $commande ) {
		if ( $commande instanceof WC_Order ) {
			bb_commande_attribuer_numero( $commande );
		}
	},
	5,
	4
);

/* Affichage du numéro formaté partout dans WooCommerce et les e-mails. */
add_filter(
	'woocommerce_order_number',
	static function ( $numero, $commande ) {
		if ( $commande instanceof WC_Order ) {
			$num = (string) $commande->get_meta( BB_META_COMMANDE_NUM );
			if ( '' !== $num ) {
				return $num;
			}
		}
		return $numero;
	},
	10,
	2
);

/**
 * Retrouve une commande par son numéro formaté (ex. « BB-7K4M9 », « 7K4M9 », anciens « BB-000001 » / « BB-2026-0001 ») ou par identifiant numérique.
 */
function bb_commande_trouver_par_numero( string $saisie ): ?WC_Order {
	if ( ! function_exists( 'wc_get_order' ) || ! function_exists( 'wc_get_orders' ) ) {
		return null;
	}
	$propre = strtoupper( trim( $saisie ) );
	$propre = ltrim( $propre, '#' );
	$propre = (string) preg_replace( '/^(?:N°|NO)[\s\-]*/u', '', $propre );
	$propre = (string) preg_replace( '/\s+/', '', $propre );

	$cibles = array();
	if ( preg_match( '/^(?:BB-?)?([A-Z0-9]{5})$/', $propre, $m ) && ! ctype_digit( $m[1] ) ) {
		$cibles[] = 'BB-' . $m[1];
	} elseif ( preg_match( '/^(?:BB-?)?(\d{1,8})$/', $propre, $m ) ) {
		$seq      = ltrim( $m[1], '0' );
		$cibles[] = sprintf( 'BB-%06d', '' === $seq ? 0 : (int) $seq );
	} elseif ( preg_match( '/^(?:BB-?)?(\d{4})-(\d{1,8})$/', $propre, $m ) ) {
		$seq      = ltrim( $m[2], '0' );
		$cibles[] = sprintf( 'BB-%d-%04d', (int) $m[1], '' === $seq ? 0 : (int) $seq );
	}

	foreach ( $cibles as $cible ) {
		$ordres = wc_get_orders(
			array(
				'type'       => 'shop_order',
				'limit'      => 1,
				'meta_key'   => BB_META_COMMANDE_NUM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $cible, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( ! empty( $ordres ) && $ordres[0] instanceof WC_Order ) {
			return $ordres[0];
		}
	}

	if ( ctype_digit( $propre ) ) {
		$c = wc_get_order( (int) $propre );
		return $c instanceof WC_Order ? $c : null;
	}

	return null;
}

/* Suivi de commande sans compte (/aide/) : résolution prioritaire par _bb_commande_num. */
add_filter(
	'bb_aide_suivi_commande',
	static function ( $commande, string $normalise ) {
		$trouvee = bb_commande_trouver_par_numero( $normalise );
		return $trouvee instanceof WC_Order ? $trouvee : $commande;
	},
	10,
	2
);

/* Recherche dans l'administration WooCommerce (stockage classique et HPOS). */
add_filter(
	'woocommerce_shop_order_search_fields',
	static function ( array $champs ): array {
		$champs[] = BB_META_COMMANDE_NUM;
		return array_values( array_unique( $champs ) );
	}
);

add_filter(
	'woocommerce_order_table_search_query_meta_keys',
	static function ( array $cles ): array {
		$cles[] = BB_META_COMMANDE_NUM;
		return array_values( array_unique( $cles ) );
	}
);
