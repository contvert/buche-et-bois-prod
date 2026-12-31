<?php
/**
 * Espace client (ChantierCCompte.dc.html) sur « Mon compte » de WooCommerce.
 *
 * Menu : Tableau de bord · Mes commandes · Mes adresses · Mes factures · Mes informations.
 * Ajouts : dates de chaque étape du suivi, créneau fixé (saisi dans l'administration), commande en cours,
 * « Recommander » (sans les cadeaux), accès camion et préférences de notification du client,
 * création de compte avec consentement.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/* Création de compte au tunnel avec mot de passe généré automatiquement + e-mail de définition du mot de passe. */
add_action(
	'init',
	static function () {
		if ( '1' === get_option( 'bb_compte_auto_mdp_v1' ) ) {
			return;
		}
		update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
		update_option( 'woocommerce_registration_generate_username', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );
		$email_compte = (array) get_option( 'woocommerce_customer_new_account_settings', array() );
		if ( empty( $email_compte['enabled'] ) || 'yes' !== $email_compte['enabled'] ) {
			$email_compte['enabled'] = 'yes';
			update_option( 'woocommerce_customer_new_account_settings', $email_compte );
		}
		update_option( 'bb_compte_auto_mdp_v1', '1' );
	},
	20
);

add_filter( 'woocommerce_create_account_default_checked', '__return_false' );

add_filter(
	'woocommerce_registration_error_email_exists',
	static function (): string {
		return sprintf(
			'Un compte existe déjà avec cette adresse e-mail. <a href="%s">Connectez-vous à votre espace client</a> ou décochez « Créer mon espace client » pour commander sans compte.',
			esc_url( bb_url( 'compte' ) )
		);
	}
);

/** Valeur d’un champ réaffiché après une erreur, jamais un mot de passe. */
function bb_compte_post( string $cle, string $defaut = '' ): string {
	return isset( $_POST[ $cle ] ) && is_string( $_POST[ $cle ] ) ? sanitize_text_field( wp_unslash( $_POST[ $cle ] ) ) : $defaut;
}

add_action( 'woocommerce_account_factures_endpoint', static fn() => get_template_part( 'template-parts/compte/factures' ) );

/** Accès camion enregistré sur le compte (formulaire d'adresse de la maquette). */
const BB_ACCES_COMPTE = array(
	'facile'    => 'Facile (route goudronnée, camion jusqu’à la porte)',
	'etroit'    => 'Étroit (portail, ruelle)',
	'difficile' => 'En pente ou terrain meuble',
	'inconnu'   => 'Je ne sais pas, appelez-moi',
);

/** Préférences de notification (maquette, « Être prévenu »). */
const BB_NOTIFICATIONS = array(
	'bb_notif_sms'     => 'SMS la veille et le jour de la livraison',
	'bb_notif_email'   => 'E-mail à chaque étape de ma commande',
	'bb_notif_alertes' => 'Alertes de saison et offres',
);

/* ---------------------------------------------------------------------------
 * Menu et adresses des pages
 * ------------------------------------------------------------------------- */

add_filter(
	'woocommerce_account_menu_items',
	static function (): array {
		return array(
			'dashboard'    => 'Tableau de bord',
			'orders'       => 'Mes commandes',
			'edit-address' => 'Mes adresses',
			'factures'     => 'Mes factures',
			'edit-account' => 'Mes informations',
		);
	}
);

/* Pages propres : liste des factures et facture imprimable. */
add_filter(
	'woocommerce_get_query_vars',
	static function ( array $vars ): array {
		$vars['factures'] = 'factures';
		$vars['facture']  = 'facture';
		return $vars;
	}
);
add_filter( 'woocommerce_endpoint_factures_title', static fn() => 'Mes factures' );

/** Icônes du menu (maquette). */
function bb_compte_icone( string $endpoint ): string {
	return array(
		'dashboard'    => 'M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z',
		'orders'       => 'M3 7h18v13H3zM3 7l3-4h12l3 4M9 12h6',
		'edit-address' => 'M12 21s-7-5-7-11a7 7 0 0 1 14 0c0 6-7 11-7 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
		'factures'     => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7',
		'edit-account' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c1.5-4 5-6 8-6s6.5 2 8 6',
	)[ $endpoint ] ?? '';
}

/* Styles et module de l'espace client. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			bb_style( 'compte', 'compte.css', array( 'bb-composants' ) );
			bb_module( 'compte', 'compte.js' );
		}
	}
);

/* ---------------------------------------------------------------------------
 * Suivi : date de chaque étape, créneau fixé
 * ------------------------------------------------------------------------- */

add_action(
	'woocommerce_order_status_changed',
	static function ( $id, $ancien, $nouveau, $commande ) {
		if ( $commande instanceof WC_Order && ! $commande->get_meta( '_bb_date_' . $nouveau ) ) {
			$commande->update_meta_data( '_bb_date_' . $nouveau, time() );
			$commande->save_meta_data();
		}
	},
	10,
	4
);

/**
 * Date courte d'une étape (« 5 déc. »), ou '—'.
 */
function bb_date_etape( WC_Order $commande, string $statut ): string {
	$t = (int) $commande->get_meta( '_bb_date_' . $statut );
	if ( ! $t && 'processing' === $statut && $commande->get_date_paid() ) {
		$t = $commande->get_date_paid()->getTimestamp();
	}
	return $t ? wp_date( 'j M', $t ) : '—';
}

/* Administration : créneau fixé avec le client (affiché dans son espace et dans l'e-mail « Créneau fixé »). */
add_action(
	'woocommerce_admin_order_data_after_shipping_address',
	static function ( WC_Order $commande ) {
		wp_nonce_field( 'bb_creneau_fixe', 'bb_creneau_fixe_nonce' );
		printf(
			'<p class="form-field form-field-wide"><label for="bb_creneau_fixe"><strong>Créneau fixé</strong> (ex. « Mer. 16 déc. · 8 h – 12 h »)</label><input type="text" id="bb_creneau_fixe" name="bb_creneau_fixe" value="%s" style="width:100%%"></p>',
			esc_attr( (string) $commande->get_meta( '_bb_creneau_fixe' ) )
		);
	},
	20
);
add_action(
	'woocommerce_process_shop_order_meta',
	static function ( $id ) {
		if ( ! isset( $_POST['bb_creneau_fixe_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bb_creneau_fixe_nonce'] ) ), 'bb_creneau_fixe' ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$commande = wc_get_order( $id );
		if ( $commande ) {
			$commande->update_meta_data( '_bb_creneau_fixe', sanitize_text_field( wp_unslash( $_POST['bb_creneau_fixe'] ?? '' ) ) );
			$commande->save();
		}
	}
);

/* ---------------------------------------------------------------------------
 * Commandes du client
 * ------------------------------------------------------------------------- */

/** Statuts « en cours » (de la commande passée à la livraison). */
const BB_STATUTS_EN_COURS = array( 'on-hold', 'pending', 'processing', 'bb-preparee', 'bb-creneau', 'bb-livraison' );

/**
 * Commande en cours la plus récente du client, ou null.
 */
function bb_commande_en_cours( int $client ): ?WC_Order {
	$liste = wc_get_orders(
		array(
			'customer_id' => $client,
			'status'      => BB_STATUTS_EN_COURS,
			'limit'       => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	return $liste ? $liste[0] : null;
}

/**
 * Dernière commande livrée (carte « Recommander »), ou null.
 */
function bb_derniere_livree( int $client ): ?WC_Order {
	$liste = wc_get_orders(
		array(
			'customer_id' => $client,
			'status'      => array( 'completed' ),
			'limit'       => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	return $liste ? $liste[0] : null;
}

/**
 * Données d'affichage d'une commande : statut, frise, lignes, livraison, liens.
 */
function bb_commande_vue( WC_Order $commande ): array {
	$etape = bb_etape_commande( $commande );
	$frise = array();
	foreach ( bb_etapes_suivi() as $i => list( $statut, $t, $d ) ) {
		$frise[] = array( 't' => $t, 'd' => $d, 'date' => $i <= $etape ? bb_date_etape( $commande, $statut ) : ( 3 === $i && $commande->get_meta( '_bb_creneau_fixe' ) ? 'prévue : ' . $commande->get_meta( '_bb_creneau_fixe' ) : '—' ) );
	}
	$textes  = array( 'Votre paiement est validé.', 'Votre palette est prête et inspectée.', 'Nous vous avons appelé : votre créneau est confirmé.', 'Le camion est en route.', 'Commande livrée.' );
	$icones  = array( 'M5 12l5 5L20 7', 'M3 7h18v13H3zM3 7l3-4h12l3 4', 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z', 'M2 7h11v9H2zM13 10h4l4 3v3h-8', 'M5 12l5 5L20 7' );
	$attente = $etape < 0;
	$statut_hors_suivi = array(
		'on-hold' => array( 'En attente du virement', 'Dès réception de votre paiement, nous préparons votre commande.' ),
		'pending' => array( 'En attente du paiement', 'Votre commande attend la validation du paiement.' ),
		'cancelled' => array( 'Annulée', 'Cette commande a été annulée.' ),
		'failed' => array( 'Paiement échoué', 'Le paiement n’a pas abouti. Vous pouvez réessayer depuis cette commande.' ),
		'refunded' => array( 'Remboursée', 'Cette commande a été remboursée.' ),
	);
	$hors_suivi = $statut_hors_suivi[ $commande->get_status() ] ?? array( wc_get_order_status_name( $commande->get_status() ), 'Contactez-nous pour connaître le suivi de cette commande.' );
	$lignes  = array();
	foreach ( $commande->get_items() as $article ) {
		$offert   = (bool) $article->get_meta( '_bb_offert' );
		$p        = $article->get_product();
		$nom      = $p ? bb_nom_court( bb_parent( $p ) ) . ( bb_format_variation( $p ) ? ' · ' . bb_format_variation( $p ) : '' ) : $article->get_name();
		$lignes[] = array(
			'n'  => $nom,
			'q'  => (int) $article->get_quantity(),
			't'  => $offert ? 'Offert' : bb_eur( (float) $article->get_total() + (float) $article->get_total_tax() ),
			'pu' => $offert ? 'Offert' : bb_eur( ( (float) $article->get_subtotal() + (float) $article->get_subtotal_tax() ) / max( 1, $article->get_quantity() ) ),
		);
	}
	$livraison = (float) $commande->get_shipping_total() + (float) $commande->get_shipping_tax();
	$acces     = (string) $commande->get_meta( '_bb_acces' );
	$creneau   = (string) $commande->get_meta( '_bb_creneau' );
	return array(
		'num'      => $commande->get_order_number(),
		'date'     => wp_date( 'j M Y', $commande->get_date_created()->getTimestamp() ),
		'etape'    => $etape,
		'attente'  => $attente,
		'statut'   => $attente ? $hors_suivi[0] : bb_etapes_suivi()[ $etape ][1],
		'texte'    => $attente ? $hors_suivi[1] : $textes[ $etape ],
		'icone'    => $attente ? 'M12 7v5l3 2M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z' : $icones[ $etape ],
		'frise'    => $frise,
		'lignes'   => $lignes,
		'resume'   => implode( ', ', array_map( static fn( $l ) => $l['q'] . ' × ' . explode( ' · ', $l['n'] )[0], array_filter( $lignes, static fn( $l ) => 'Offert' !== $l['t'] ) ) ),
		'livraison' => $livraison > 0 ? bb_eur( $livraison ) : 'Offerte',
		'frais'    => array_map( static fn( $f ) => array( 'n' => 0 === strpos( $f->get_name(), 'Option confort' ) ? 'Option confort' : $f->get_name(), 't' => (float) $f->get_total() > 0 ? bb_eur( (float) $f->get_total() + (float) $f->get_total_tax() ) : 'Offerte' ), $commande->get_fees() ),
		'total'    => bb_eur( (float) $commande->get_total() ),
		'creneau'  => $commande->get_meta( '_bb_creneau_fixe' ) ? (string) $commande->get_meta( '_bb_creneau_fixe' ) : 'À fixer par téléphone' . ( isset( BB_CRENEAUX[ $creneau ] ) ? ' · préférence : ' . mb_strtolower( BB_CRENEAUX[ $creneau ][0] ) : '' ),
		'adresse'  => trim( $commande->get_billing_address_1() . ', ' . $commande->get_billing_postcode() . ' ' . $commande->get_billing_city(), ', ' ),
		'acces'    => isset( BB_ACCES[ $acces ] ) ? mb_strtolower( BB_ACCES[ $acces ][0] ) : 'non précisé',
		'facture'  => bb_facture_url( $commande ),
		'recommander' => bb_recommander_url( $commande ),
		'whatsapp' => bb_whatsapp( 'Bonjour, au sujet de ma commande ' . $commande->get_order_number() ),
		'reclamation' => add_query_arg( 'commande', $commande->get_order_number(), bb_url( 'aide' ) ) . '#reclamation',
		'url'      => $commande->get_view_order_url(),
	);
}

/* ---------------------------------------------------------------------------
 * Recommander (sans les lignes offertes)
 * ------------------------------------------------------------------------- */

/**
 * Lien « Recommander » d'une commande (protégé par un nonce).
 */
function bb_recommander_url( WC_Order $commande ): string {
	return wp_nonce_url( add_query_arg( 'bb_recommander', $commande->get_id(), wc_get_cart_url() ), 'bb_recommander_' . $commande->get_id() );
}

add_action(
	'template_redirect',
	static function () {
		if ( empty( $_GET['bb_recommander'] ) ) {
			return;
		}
		$id = absint( $_GET['bb_recommander'] );
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'bb_recommander_' . $id ) ) {
			wp_die( 'Lien expiré. Revenez à votre espace client et réessayez.', '', array( 'response' => 403 ) );
		}
		$commande = wc_get_order( $id );
		if ( ! $commande || (int) $commande->get_customer_id() !== get_current_user_id() || ! get_current_user_id() ) {
			wp_die( 'Cette commande ne vous appartient pas.', '', array( 'response' => 403 ) );
		}
		$ajoutes = 0;
		foreach ( $commande->get_items() as $article ) {
			if ( $article->get_meta( '_bb_offert' ) ) {
				continue; // le cadeau revient tout seul si l'offre s'applique
			}
			$p = $article->get_product();
			if ( $p && $p->is_purchasable() && $p->is_in_stock() ) {
				$attributs = $p->is_type( 'variation' ) ? $p->get_variation_attributes() : array();
				if ( WC()->cart->add_to_cart( $p->is_type( 'variation' ) ? $p->get_parent_id() : $p->get_id(), $article->get_quantity(), $p->is_type( 'variation' ) ? $p->get_id() : 0, $attributs ) ) {
					++$ajoutes;
				}
			}
		}
		if ( $ajoutes ) {
			wc_add_notice( 'Votre commande ' . $commande->get_order_number() . ' est de nouveau dans le panier.', 'success' );
		} else {
			wc_add_notice( 'Ces produits ne sont plus disponibles. Appelez-nous, on trouve une solution.', 'error' );
		}
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}
);

/* ---------------------------------------------------------------------------
 * Création de compte : prénom, nom, téléphone, consentement
 * ------------------------------------------------------------------------- */

add_filter(
	'woocommerce_registration_errors',
	static function ( WP_Error $erreurs ): WP_Error {
		// Nonce vérifié par WooCommerce (woocommerce-register-nonce).
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( empty( $_POST['register'] ) ) {
			return $erreurs; // Compte créé pendant la commande : coordonnées et CGV déjà validées par le tunnel.
		}
		if ( empty( $_POST['bb_cgv'] ) ) {
			$erreurs->add( 'bb_cgv', 'Merci d’accepter les conditions pour créer votre compte.' );
		}
		if ( '' === trim( (string) wp_unslash( $_POST['bb_prenom'] ?? '' ) ) ) {
			$erreurs->add( 'bb_prenom', 'Merci d’indiquer votre prénom.' );
		}
		if ( '' === bb_compte_post( 'bb_nom' ) ) {
			$erreurs->add( 'bb_nom', 'Merci d’indiquer votre nom.' );
		}
		if ( ! bb_compte_post( 'bb_tel' ) || ! WC_Validation::is_phone( bb_compte_post( 'bb_tel' ) ) ) {
			$erreurs->add( 'bb_tel', 'Merci d’indiquer un numéro de téléphone valide.' );
		}
		// phpcs:enable
		return $erreurs;
	}
);

add_action(
	'woocommerce_created_customer',
	static function ( int $client ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['bb_cgv'] ) ) {
			return; // compte créé au moment de la commande : le consentement est celui de la case CGV du paiement
		}
		$prenom = sanitize_text_field( wp_unslash( $_POST['bb_prenom'] ?? '' ) );
		$nom    = sanitize_text_field( wp_unslash( $_POST['bb_nom'] ?? '' ) );
		$tel    = wc_sanitize_phone_number( wp_unslash( $_POST['bb_tel'] ?? '' ) );
		wp_update_user( array( 'ID' => $client, 'first_name' => $prenom, 'last_name' => $nom, 'display_name' => trim( $prenom . ' ' . $nom ) ) );
		update_user_meta( $client, 'billing_first_name', $prenom );
		update_user_meta( $client, 'billing_last_name', $nom );
		update_user_meta( $client, 'billing_phone', $tel );
		// Preuve du consentement (RGPD) : date et version des textes acceptés.
		update_user_meta( $client, 'bb_consentement_cgv', gmdate( 'c' ) );
		update_user_meta( $client, 'bb_consentement_cgv_version', (string) get_post_modified_time( 'c', true, wc_terms_and_conditions_page_id() ) );
		update_user_meta( $client, 'bb_notif_email', 1 );
		update_user_meta( $client, 'bb_notif_alertes', ! empty( $_POST['bb_offres'] ) ? 1 : 0 );
		if ( ! empty( $_POST['bb_offres'] ) ) {
			update_user_meta( $client, 'bb_consentement_offres', gmdate( 'c' ) );
		}
		// phpcs:enable
	}
);

/* Mot de passe : 8 caractères minimum (maquette). */
add_filter(
	'woocommerce_registration_errors',
	static function ( WP_Error $erreurs, $identifiant, $email ): WP_Error {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$mdp = (string) wp_unslash( $_POST['password'] ?? '' );
		if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) && mb_strlen( $mdp ) < 8 ) {
			$erreurs->add( 'bb_mdp', 'Votre mot de passe doit faire au moins 8 caractères.' );
		}
		return $erreurs;
	},
	10,
	3
);

/* ---------------------------------------------------------------------------
 * Adresse : accès camion et nom de l'adresse
 * ------------------------------------------------------------------------- */

add_filter(
	'woocommerce_billing_fields',
	static function ( array $champs ): array {
		if ( ! is_account_page() ) {
			return $champs;
		}
		$champs['billing_bb_adresse_nom'] = array(
			'label'    => 'Nom de l’adresse',
			'required' => false,
			'priority' => 5,
			'class'    => array( 'bb-champ' ),
			'placeholder' => 'Domicile, résidence secondaire…',
		);
		$champs['billing_bb_acces'] = array(
			'type'     => 'select',
			'label'    => 'Accès pour le camion',
			'required' => true,
			'priority' => 90,
			'class'    => array( 'bb-champ bb-champ--large' ),
			'options'  => BB_ACCES_COMPTE,
		);
		return $champs;
	}
);

/* Les deux champs propres sont enregistrés par WooCommerce en métadonnées du client (billing_bb_…). */

/**
 * Accès camion du client (clé de BB_ACCES_COMPTE) ou ''.
 */
function bb_acces_client( int $client ): string {
	$v = (string) get_user_meta( $client, 'billing_bb_acces', true );
	return isset( BB_ACCES_COMPTE[ $v ] ) ? $v : '';
}

/* À la commande, l'accès enregistré sur le compte est présélectionné. */
add_filter(
	'bb_acces_par_defaut',
	static function ( string $defaut ): string {
		$a = is_user_logged_in() ? bb_acces_client( get_current_user_id() ) : '';
		return isset( BB_ACCES[ $a ] ) ? $a : $defaut;
	}
);

/* ---------------------------------------------------------------------------
 * Informations : téléphone et préférences de notification
 * ------------------------------------------------------------------------- */

add_action(
	'woocommerce_save_account_details',
	static function ( int $client ) {
		// Nonce vérifié par WooCommerce (save-account-details-nonce).
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		update_user_meta( $client, 'billing_phone', wc_sanitize_phone_number( wp_unslash( $_POST['billing_phone'] ?? '' ) ) );
		foreach ( array_keys( BB_NOTIFICATIONS ) as $cle ) {
			if ( 'bb_notif_sms' === $cle ) {
				continue; // Aucun prestataire SMS configuré : conserver la préférence existante.
			}
			$avant = (int) get_user_meta( $client, $cle, true );
			$apres = empty( $_POST[ $cle ] ) ? 0 : 1;
			update_user_meta( $client, $cle, $apres );
			if ( 'bb_notif_alertes' === $cle && $apres && ! $avant ) {
				update_user_meta( $client, 'bb_consentement_offres', gmdate( 'c' ) );
			}
		}
		// phpcs:enable
	}
);

/* Message de la maquette après enregistrement. */
add_filter(
	'woocommerce_save_account_details_required_fields',
	static function ( array $champs ): array {
		unset( $champs['account_display_name'] ); // nom affiché déduit du prénom et du nom
		return $champs;
	}
);

/**
 * Le client veut-il les e-mails d'étape ? (oui par défaut, et toujours pour les commandes sans compte)
 */
function bb_client_veut_emails( WC_Order $commande ): bool {
	$client = (int) $commande->get_customer_id();
	if ( ! $client ) {
		return true;
	}
	$v = get_user_meta( $client, 'bb_notif_email', true );
	return '' === $v || (int) $v === 1;
}
add_filter(
	'woocommerce_email_enabled_bb_preparee',
	static fn( $actif, $commande = null ) => $actif && ( ! $commande instanceof WC_Order || bb_client_veut_emails( $commande ) ),
	10,
	2
);
add_filter(
	'woocommerce_email_enabled_bb_creneau',
	static fn( $actif, $commande = null ) => $actif && ( ! $commande instanceof WC_Order || bb_client_veut_emails( $commande ) ),
	10,
	2
);
add_filter(
	'woocommerce_email_enabled_bb_livraison',
	static fn( $actif, $commande = null ) => $actif && ( ! $commande instanceof WC_Order || bb_client_veut_emails( $commande ) ),
	10,
	2
);

/* Les deux étapes natives respectent la même préférence que les trois étapes ajoutées. */
foreach ( array( 'customer_processing_order', 'customer_completed_order' ) as $bb_email ) {
	add_filter( 'woocommerce_email_enabled_' . $bb_email, static fn( $actif, $commande = null ) => $actif && ( ! $commande instanceof WC_Order || bb_client_veut_emails( $commande ) ), 10, 2 );
}

add_action(
	'woocommerce_save_account_details_errors',
	static function ( WP_Error $erreurs, $client ) {
		$mdp = (string) wp_unslash( $_POST['password_1'] ?? '' );
		if ( '' !== $mdp && mb_strlen( $mdp ) < 8 ) {
			$erreurs->add( 'bb_mdp', 'Votre mot de passe doit faire au moins 8 caractères.' );
		}
		$tel = bb_compte_post( 'billing_phone' );
		if ( $tel && ! WC_Validation::is_phone( $tel ) ) {
			$erreurs->add( 'bb_tel', 'Merci d’indiquer un numéro de téléphone valide.' );
		}
		$client->display_name = trim( $client->first_name . ' ' . $client->last_name );
	},
	10,
	2
);

add_action(
	'validate_password_reset',
	static function ( WP_Error $erreurs ) {
		$mdp = (string) wp_unslash( $_POST['password_1'] ?? '' );
		if ( isset( $_POST['wc_reset_password'], $_POST['password_1'] ) && mb_strlen( $mdp ) < 8 ) {
			$erreurs->add( 'bb_mdp', 'Votre mot de passe doit faire au moins 8 caractères.' );
		}
	}
);

add_action(
	'woocommerce_after_save_address_validation',
	static function ( $client, $type ) {
		if ( 'billing' === $type && ! isset( BB_ACCES_COMPTE[ bb_compte_post( 'billing_bb_acces' ) ] ) ) {
			wc_add_notice( 'Choisissez un accès pour le camion.', 'error' );
		}
	},
	10,
	2
);
