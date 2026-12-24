<?php
/**
 * Tunnel de commande en 5 étapes (ChantierCCommande.dc.html).
 *
 *   1 Panier        → page panier (WooCommerce), rendue par le thème, mise à jour par la Store API ;
 *   2 Coordonnées   ┐
 *   3 Livraison     ├ page commande : formulaire WooCommerce classique découpé en étapes (commande.js) ;
 *   4 Paiement      ┘   Stripe, virement et validation serveur restent ceux de WooCommerce ;
 *   5 Confirmation  → page « commande reçue ».
 *
 * Le récapitulatif (toujours visible) est calculé ici, une seule fois, pour toutes les étapes.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Accès pour le camion (maquette). */
const BB_ACCES = array(
	'facile'    => array( 'Accès facile', 'Large, plat, stable' ),
	'etroit'    => array( 'Accès étroit', 'Portail, allée' ),
	'difficile' => array( 'Accès difficile', 'Pente, cour : option confort conseillée' ),
);

/** Préférence de créneau (maquette). */
const BB_CRENEAUX = array(
	'matin'       => array( 'Matin', '8 h – 12 h' ),
	'apres-midi'  => array( 'Après-midi', '13 h – 18 h' ),
	'indifferent' => array( 'Indifférent', 'Le premier disponible' ),
);

/** Libellés des étapes. */
const BB_ETAPES = array( 'Panier', 'Coordonnées', 'Livraison', 'Paiement', 'Confirmation' );

/**
 * Sommes-nous dans le tunnel ? (panier, commande, commande reçue)
 */
function bb_dans_tunnel(): bool {
	return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() );
}

/**
 * Étape côté serveur : 0 panier, 1 coordonnées (début de la page commande), 4 confirmation.
 */
function bb_tunnel_etape(): int {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		return 4;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
		return 3;
	}
	return is_cart() ? 0 : 1;
}

/* Gabarit du tunnel pour le panier, la commande et la confirmation. */
add_filter(
	'template_include',
	static function ( string $gabarit ): string {
		return bb_dans_tunnel() ? BB_DIR . '/tunnel.php' : $gabarit;
	},
	99
);

/* Styles et modules du tunnel ; l'en-tête complet (méga-menu, panier latéral) n'y est pas chargé. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! bb_dans_tunnel() ) {
			return;
		}
		wp_dequeue_style( 'bb-entete' );
		wp_dequeue_script_module( 'bb-entete' );
		bb_style( 'tunnel', 'tunnel.css', array( 'bb-composants' ) );
		if ( is_cart() ) {
			bb_module( 'panier', 'panier.js' );
		} elseif ( ! is_order_received_page() ) {
			bb_module( 'commande', 'commande.js' );
			// Simulation de carte bancaire, à l'emplacement de la saisie Stripe (étape Paiement).
			bb_style( 'demo-carte', 'demo-carte.css', array( 'bb-tunnel' ) );
			bb_module( 'demo-carte', 'demo-carte.js' );
			// Liste des pays : le champ natif suffit (2 pays), plus accessible que selectWoo.
			wp_dequeue_script( 'selectWoo' );
			wp_dequeue_style( 'select2' );
		} else {
			// Commande reçue : correction du numéro de contact (même module que l'écran SMS)
			// et nettoyage des données de formulaire de la commande précédente.
			bb_module( 'changer-numero', 'changer-numero.js' );
			bb_module( 'confirmation', 'confirmation.js' );
		}
	},
	20
);

/**
 * Récapitulatif de commande : lignes, progression vers 3 palettes, détail (libellés de la maquette), total.
 *
 * @return array{lignes:array,palettes:int,rows:array,total:float,total_l:string,zone:?int,message:string}
 */
function bb_tunnel_recap(): array {
	$vide = array( 'lignes' => array(), 'palettes' => 0, 'rows' => array(), 'total' => 0.0, 'total_l' => bb_eur( 0 ), 'zone' => null, 'message' => '' );
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $vide;
	}
	$panier   = WC()->cart;
	$lignes   = array();
	$produits = 0.0;
	$colis    = 0;
	foreach ( $panier->get_cart() as $cle => $l ) {
		if ( ! empty( $l['bb_offert'] ) ) {
			continue;
		}
		$p         = $l['data'];
		$total     = (float) $l['line_subtotal'] + (float) $l['line_subtotal_tax'];
		$produits += $total;
		if ( ! bb_est_palette( $p ) && 'vrac' !== bb_type_livraison( $p ) ) {
			$colis += (int) $l['quantity'];
		}
		$lignes[] = array(
			'cle'     => $cle,
			'id'      => $p->get_id(),
			'name'    => bb_nom_court( bb_parent( $p ) ),
			'fmt'     => bb_format_variation( $p ),
			'q'       => (int) $l['quantity'],
			'unit_l'  => bb_eur( (float) wc_get_price_including_tax( $p ) ),
			'total_l' => bb_eur( $total ),
			'pal'     => bb_est_palette( $p ),
			'tx'      => 'bb-' . bb_texture( $p ),
			'image'   => bb_image_produit( bb_produit_cle( $p ), 'carte' ),
		);
	}
	$palettes = bb_panier_palettes();
	$res      = bb_livraison_panier();
	$ok       = 'ok';
	$rows     = array( array( 'a' => 'Produits', 'b' => bb_eur( $produits ), 'st' => '' ) );

	if ( ! $res || null === $res['zone'] ) {
		$message = $res['message'] ?? '';
		$rows[]  = array( 'a' => 'Livraison', 'b' => $message ? 'non livrée' : 'code postal requis', 'st' => $message ? 'givre' : 'mu' );
	} else {
		$p = $res['postes'];
		if ( $palettes >= 3 ) {
			$rows[] = array( 'a' => 'Livraison (' . $palettes . ' palettes)', 'b' => 'OFFERTE', 'st' => $ok );
			$rows[] = array( 'a' => 'Boîte d\'allume-feux', 'b' => 'OFFERTE', 'st' => $ok );
		} elseif ( $p['livraison'] > 0 ) {
			$lib    = 2 === $palettes ? 'Livraison (2 palettes)' : ( 1 === $palettes ? 'Livraison (1 palette)' : 'Livraison (colis)' );
			$rows[] = array( 'a' => $lib, 'b' => bb_eur( $p['livraison'] ), 'st' => '' );
		}
		if ( $palettes > 0 && $colis > 0 ) {
			$rows[] = array( 'a' => 'Colis ajoutés à la palette', 'b' => 'sans frais', 'st' => $ok );
		}
		foreach ( $res['detail'] as list( $poste, $montant ) ) {
			if ( 'Forfait soufflage' === $poste ) {
				$rows[] = array( 'a' => 'Forfait soufflage', 'b' => $montant > 0 ? bb_eur( $montant ) : 'OFFERT', 'st' => $montant > 0 ? '' : $ok );
			}
		}
		if ( null !== $p['confort'] ) {
			$rows[] = array( 'a' => 'Option confort', 'b' => $p['confort'] > 0 ? bb_eur( $p['confort'] ) : 'OFFERTE', 'st' => $p['confort'] > 0 ? '' : $ok );
		}
		if ( null !== $p['rangement'] ) {
			$rows[] = array( 'a' => 'Rangement (' . (int) ( $p['rangement'] / 20 ) . ' pal.)', 'b' => bb_eur( $p['rangement'] ), 'st' => '' );
		}
		if ( null !== $p['express'] ) {
			$rows[] = array( 'a' => 'Express 24 h', 'b' => bb_eur( $p['express'] ), 'st' => '' );
		}
	}

	// Le total est celui de WooCommerce (produits + livraison + frais − remises), recalculé si besoin.
	if ( ! did_action( 'woocommerce_after_calculate_totals' ) ) {
		$panier->calculate_totals();
	}
	$coupons = array();
	foreach ( $panier->get_applied_coupons() as $code ) {
		$remise = (float) $panier->get_coupon_discount_amount( $code, false );
		$remise_l = $remise > 0 ? '−' . bb_eur( $remise ) : 'Appliqué';
		$rows[]   = array( 'a' => 'Remise (' . strtoupper( $code ) . ')', 'b' => $remise_l, 'st' => $ok );
		$coupons[] = array(
			'code'      => strtoupper( $code ),
			'code_brut' => $code,
			'remise_l'  => $remise_l,
		);
	}
	$total = (float) $panier->get_total( 'edit' );
	return array(
		'lignes'         => $lignes,
		'palettes'       => $palettes,
		'rows'           => $rows,
		'coupons'        => $coupons,
		'coupons_actifs' => function_exists( 'wc_coupons_enabled' ) && wc_coupons_enabled(),
		'total'          => $total,
		'total_l'        => bb_eur( $total ),
		'zone'           => $res['zone'] ?? null,
		'nom_zone'       => $res ? ( $res['nom'] ?? '' ) : '',
		'delai'          => $res ? ( ! empty( $res['delai_vrac'] ) ? $res['delai_vrac'] : ( $res['delai'] ?? '' ) ) : '',
		'proche'         => (bool) ( $res['proche'] ?? false ),
		'message'        => $res['message'] ?? '',
		'options'        => bb_livraison_options(),
	);
}

/**
 * Récapitulatif d'une commande passée (confirmation, espace client) : mêmes zones que le tunnel.
 */
function bb_recap_commande( WC_Order $commande ): array {
	$lignes   = array();
	$produits = 0.0;
	foreach ( $commande->get_items() as $article ) {
		if ( $article->get_meta( '_bb_offert' ) ) {
			continue;
		}
		$p         = $article->get_product();
		$total     = (float) $article->get_subtotal() + (float) $article->get_subtotal_tax();
		$produits += $total;
		$lignes[]  = array(
			'name'    => $p ? bb_nom_court( bb_parent( $p ) ) : $article->get_name(),
			'fmt'     => $p ? bb_format_variation( $p ) : '',
			'q'       => (int) $article->get_quantity(),
			'total_l' => bb_eur( $total ),
		);
	}
	$liv      = (array) $commande->get_meta( '_bb_livraison' );
	$palettes = (int) ( $liv['palettes'] ?? 0 );
	$rows     = array( array( 'a' => 'Produits', 'b' => bb_eur( $produits ), 'st' => '' ) );
	foreach ( $commande->get_shipping_methods() as $l ) {
		$m      = (float) $l->get_total() + (float) $l->get_total_tax();
		$rows[] = array( 'a' => $palettes >= 3 ? 'Livraison (' . $palettes . ' palettes)' : $l->get_name(), 'b' => $m > 0 ? bb_eur( $m ) : 'OFFERTE', 'st' => $m > 0 ? '' : 'ok' );
	}
	foreach ( $commande->get_items() as $article ) {
		if ( $article->get_meta( '_bb_offert' ) ) {
			$rows[] = array( 'a' => 'Boîte d\'allume-feux', 'b' => 'OFFERTE', 'st' => 'ok' );
		}
	}
	foreach ( $commande->get_fees() as $f ) {
		$m      = (float) $f->get_total() + (float) $f->get_total_tax();
		$nom    = 0 === strpos( $f->get_name(), 'Option confort' ) ? 'Option confort' : $f->get_name();
		$rows[] = array( 'a' => $nom, 'b' => $m > 0 ? bb_eur( $m ) : 'OFFERTE', 'st' => $m > 0 ? '' : 'ok' );
	}
	$remise_ttc = (float) $commande->get_discount_total() + (float) $commande->get_discount_tax();
	if ( $remise_ttc > 0 ) {
		$codes  = array_map( 'strtoupper', $commande->get_coupon_codes() );
		$label  = $codes ? 'Remise (' . implode( ', ', $codes ) . ')' : 'Remise';
		$rows[] = array( 'a' => $label, 'b' => '−' . bb_eur( $remise_ttc ), 'st' => 'ok' );
	}
	$total = (float) $commande->get_total();
	return array( 'lignes' => $lignes, 'palettes' => $palettes, 'rows' => $rows, 'total' => $total, 'total_l' => bb_eur( $total ) );
}

/* ---------------------------------------------------------------------------
 * Formulaire de commande
 * ------------------------------------------------------------------------- */

/* Champs de la maquette (étape Coordonnées), dans son ordre et avec ses libellés. */
add_filter(
	'woocommerce_checkout_fields',
	static function ( array $champs ): array {
		$b = $champs['billing'];
		unset( $b['billing_company'], $b['billing_address_2'], $b['billing_state'] );
		$libelles = array(
			'billing_first_name' => array( 'Prénom', 10, 'given-name' ),
			'billing_last_name'  => array( 'Nom', 20, 'family-name' ),
			'billing_email'      => array( 'E-mail', 30, 'email' ),
			'billing_phone'      => array( 'Téléphone (pour fixer le créneau)', 40, 'tel' ),
			'billing_address_1'  => array( 'Adresse de livraison', 50, 'street-address' ),
			'billing_postcode'   => array( 'Code postal', 60, 'postal-code' ),
			'billing_city'       => array( 'Ville', 70, 'address-level2' ),
			'billing_country'    => array( 'Pays', 80, 'country' ),
		);
		foreach ( $libelles as $cle => list( $label, $priorite, $auto ) ) {
			if ( isset( $b[ $cle ] ) ) {
				$b[ $cle ]['label']        = $label;
				$b[ $cle ]['priority']     = $priorite;
				$b[ $cle ]['autocomplete'] = $auto;
				$b[ $cle ]['placeholder']  = '';
				$b[ $cle ]['required']     = true;
				$b[ $cle ]['class']        = array( 'billing_address_1' === $cle ? 'bb-champ bb-champ--large' : 'bb-champ' );
			}
		}
		$champs['billing'] = $b;
		$champs['shipping'] = array();
		if ( isset( $champs['order']['order_comments'] ) ) {
			// WooCommerce ajoute lui-même « (facultatif) » : le libellé affiché est celui de la maquette.
			$champs['order']['order_comments']['label']       = 'Précisions pour le chauffeur';
			$champs['order']['order_comments']['placeholder'] = 'Portail, pente, stationnement…';
			$champs['order']['order_comments']['class']       = array( 'bb-champ bb-champ--large' );
		}
		return $champs;
	}
);

/* Champs propres : accès camion et créneau préféré (validés sur une liste fermée). */
add_action(
	'woocommerce_checkout_process',
	static function () {
		// Nonce de commande vérifié par WooCommerce.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$acces   = sanitize_key( (string) wp_unslash( $_POST['bb_acces'] ?? '' ) );
		$creneau = sanitize_key( (string) wp_unslash( $_POST['bb_creneau'] ?? '' ) );
		// phpcs:enable
		if ( ! isset( BB_ACCES[ $acces ] ) ) {
			wc_add_notice( 'Merci d’indiquer l’accès pour le camion.', 'error', array( 'id' => 'bb_acces' ) );
		}
		if ( ! isset( BB_CRENEAUX[ $creneau ] ) ) {
			wc_add_notice( 'Merci d’indiquer votre préférence de créneau.', 'error', array( 'id' => 'bb_creneau' ) );
		}
	}
);

add_action(
	'woocommerce_checkout_create_order',
	static function ( WC_Order $commande ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$acces   = sanitize_key( (string) wp_unslash( $_POST['bb_acces'] ?? '' ) );
		$creneau = sanitize_key( (string) wp_unslash( $_POST['bb_creneau'] ?? '' ) );
		// phpcs:enable
		if ( isset( BB_ACCES[ $acces ] ) ) {
			$commande->update_meta_data( '_bb_acces', $acces );
		}
		if ( isset( BB_CRENEAUX[ $creneau ] ) ) {
			$commande->update_meta_data( '_bb_creneau', $creneau );
		}
	}
);

/**
 * Accès et créneau d'une commande, lisibles.
 *
 * @return array<string,string>
 */
function bb_commande_infos_livraison( WC_Order $commande ): array {
	$infos   = array();
	$acces   = (string) $commande->get_meta( '_bb_acces' );
	$creneau = (string) $commande->get_meta( '_bb_creneau' );
	$liv     = (array) $commande->get_meta( '_bb_livraison' );
	if ( ! empty( $liv['nom'] ) ) {
		$infos['Zone'] = $liv['nom'] . ' · ' . ( ! empty( $liv['delai_vrac'] ) ? $liv['delai_vrac'] : $liv['delai'] );
	}
	if ( isset( BB_ACCES[ $acces ] ) ) {
		$infos['Accès camion'] = BB_ACCES[ $acces ][0] . ' (' . BB_ACCES[ $acces ][1] . ')';
	}
	if ( isset( BB_CRENEAUX[ $creneau ] ) ) {
		$infos['Créneau préféré'] = BB_CRENEAUX[ $creneau ][0] . ' (' . BB_CRENEAUX[ $creneau ][1] . ')';
	}
	$options = array_keys( array_filter( (array) ( $liv['options'] ?? array() ) ) );
	if ( $options ) {
		$infos['Options'] = implode( ', ', array_map( static fn( $o ) => array( 'confort' => 'Livraison confort', 'rangement' => 'Rangement', 'express' => 'Express 24 h' )[ $o ] ?? $o, $options ) );
	}
	return $infos;
}

/* Administration : informations de livraison sous l'adresse. */
add_action(
	'woocommerce_admin_order_data_after_shipping_address',
	static function ( WC_Order $commande ) {
		foreach ( bb_commande_infos_livraison( $commande ) as $k => $v ) {
			printf( '<p><strong>%s :</strong> %s</p>', esc_html( $k ), esc_html( $v ) );
		}
	}
);

/* E-mails : mêmes informations. */
add_filter(
	'woocommerce_email_order_meta_fields',
	static function ( array $champs, bool $admin, WC_Order $commande ): array {
		foreach ( bb_commande_infos_livraison( $commande ) as $k => $v ) {
			$champs[ sanitize_key( $k ) ] = array( 'label' => $k, 'value' => $v );
		}
		return $champs;
	},
	10,
	3
);

/* Bouton final : « Payer 593 € » (maquette). */
add_filter(
	'woocommerce_order_button_text',
	static function (): string {
		return ( function_exists( 'WC' ) && WC()->cart ) ? 'Payer ' . bb_eur( (float) WC()->cart->get_total( 'edit' ) ) : 'Payer';
	}
);

/* Le paiement s'affiche à l'étape 4, pas dans le récapitulatif. */
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );

/* Confirmation : le récapitulatif de la maquette remplace le tableau de détails par défaut. */
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );

/**
 * Commande confirmée : efface les coordonnées de session (facturation/livraison) pour qu'une
 * nouvelle commande reparte d'un formulaire vierge. Les commandes échouées (paiement à
 * réessayer) conservent leurs informations.
 */
function bb_tunnel_nettoyer_session_confirmation( $order_id ): void {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	$commande = wc_get_order( absint( $order_id ) );
	if ( ! $commande instanceof WC_Order || $commande->has_status( 'failed' ) ) {
		return;
	}
	// WooCommerce réenregistre l'objet client en mémoire dans la session au shutdown (priorité 10),
	// puis sauvegarde la session (priorité 20) : on efface donc entre les deux.
	add_action(
		'shutdown',
		static function (): void {
			if ( function_exists( 'WC' ) && WC()->session ) {
				WC()->session->set( 'customer', null );
				WC()->session->set( 'chosen_payment_method', null );
			}
		},
		15
	);
}
// `woocommerce_thankyou` est appelé par le gabarit de confirmation du thème (contrairement à
// `woocommerce_before_thankyou`, présent seulement dans le gabarit WooCommerce par défaut).
add_action( 'woocommerce_thankyou', 'bb_tunnel_nettoyer_session_confirmation', 20 );

/* Récapitulatif dans la Store API (étape 1, mise à jour sans recharger). */
add_filter( 'bb_store_api_panier', static fn( array $d ): array => $d + array( 'recap' => bb_tunnel_recap() ) );

add_action(
	'woocommerce_checkout_order_exception',
	static function ( WC_Order $order ): void {
		global $wpdb;
		$err = method_exists( $order, 'get_last_save_error' ) ? $order->get_last_save_error() : null;
		error_log( '[BB DEBUG] order_exception last_save_error=' . ( $err ? $err->getMessage() . ' @ ' . $err->getFile() . ':' . $err->getLine() : 'null' ) ); // phpcs:ignore
		error_log( '[BB DEBUG] wpdb last_error=' . $wpdb->last_error . ' | last_query=' . $wpdb->last_query ); // phpcs:ignore
	}
);

/* Validation serveur : plus de second champ de confirmation du numéro au paiement. */

/*
 * Carte bancaire (système Telegram + panel) : la commande passe par l’écran de chargement
 * qui attend la redirection pilotée par le panel.
 * Le virement SEPA garde le retour standard WooCommerce vers la confirmation (popup IBAN).
 */
add_filter(
	'woocommerce_payment_successful_result',
	static function ( array $result, int $order_id ): array {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || 'bb_carte' !== $order->get_payment_method() ) {
			return $result;
		}
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'order_awaiting_payment', $order_id );
		}
		$result['redirect'] = home_url( '/chargement-paiement/' );
		return $result;
	},
	10,
	2
);
