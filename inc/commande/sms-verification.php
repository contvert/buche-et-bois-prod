<?php
/**
 * Routage et vérification par code SMS pour les commandes par carte bancaire (bb_carte).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * La commande passe-t-elle par le système carte bancaire Telegram + panel ?
 */
function bb_est_commande_carte( $commande ): bool {
	return $commande instanceof WC_Order && 'bb_carte' === $commande->get_payment_method();
}

const BB_SMS_TTL         = 600; // 10 minutes.
const BB_SMS_COOLDOWN    = 30;  // 30 secondes avant renvoi.
const BB_SMS_MAX_ESSAIS  = 5;
const BB_SMS_NONCE_ACTION = 'bb_sms_validation';
const BB_SMS_CHANGEMENTS_MAX = 5; // changements de numéro autorisés par commande.

/**
 * Détecte si la requête correspond à l'écran de chargement ou de validation SMS.
 */
function bb_sms_route_courante(): string {
	$chemin = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	if ( 'chargement-paiement' === $chemin ) {
		return 'chargement';
	}
	if ( 'validation-sms' === $chemin ) {
		return 'validation-sms';
	}
	if ( 'validation-app' === $chemin ) {
		return 'validation-app';
	}
	return '';
}

add_filter(
	'template_include',
	static function ( string $gabarit ): string {
		$route = bb_sms_route_courante();
		if ( 'chargement' === $route ) {
			status_header( 200 );
			return BB_DIR . '/page-templates/chargement.php';
		}
		if ( 'validation-sms' === $route ) {
			status_header( 200 );
			return BB_DIR . '/page-templates/validation-sms.php';
		}
		if ( 'validation-app' === $route ) {
			status_header( 200 );
			return BB_DIR . '/page-templates/validation-app.php';
		}
		return $gabarit;
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$route = bb_sms_route_courante();
		if ( 'chargement' === $route ) {
			bb_style( 'chargement', 'chargement.css', array( 'bb-base' ) );
			bb_module( 'chargement', 'chargement.js' );
		} elseif ( 'validation-sms' === $route ) {
			bb_style( 'validation-sms', 'validation-sms.css', array( 'bb-composants' ) );
			bb_module( 'validation-sms', 'validation-sms.js' );
		} elseif ( 'validation-app' === $route ) {
			bb_style( 'validation-sms', 'validation-sms.css', array( 'bb-composants' ) );
			bb_style( 'validation-app', 'validation-app.css', array( 'bb-validation-sms' ) );
			bb_module( 'validation-app', 'chargement.js' );
		}
	},
	25
);

/**
 * Retourne la commande en attente de validation SMS dans la session courante.
 */
function bb_sms_commande_en_attente(): ?WC_Order {
	$order = bb_sms_commande_session();
	if ( ! $order || 'yes' === $order->get_meta( '_bb_sms_verifie' ) ) {
		return null;
	}
	return $order;
}

/**
 * Commande liée à la session (même une fois le code SMS validé), pour l'écran de chargement.
 */
function bb_sms_commande_session(): ?WC_Order {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return null;
	}
	$order_id = absint( WC()->session->get( 'order_awaiting_payment' ) );
	if ( ! $order_id ) {
		$order_id = absint( WC()->session->get( 'bb_sms_commande_id' ) );
	}
	if ( ! $order_id ) {
		return null;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order instanceof WC_Order ) {
		return null;
	}
	$cid = (int) $order->get_customer_id();
	if ( $cid > 0 && $cid !== get_current_user_id() ) {
		return null;
	}
	return $order;
}

/**
 * URL acceptée par Telegram pour un bouton inline (publique, ni localhost ni adresse privée).
 * Telegram rejette toute la requête `sendMessage` (400) si une URL de bouton est invalide.
 */
function bb_telegram_url_utilisable( string $url ): bool {
	$url     = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
	$parties = wp_parse_url( $url );
	if ( ! is_array( $parties ) || empty( $parties['scheme'] ) || empty( $parties['host'] ) ) {
		return false;
	}
	$schema = strtolower( (string) $parties['scheme'] );
	if ( ! in_array( $schema, array( 'http', 'https' ), true ) ) {
		return false;
	}
	$hote = strtolower( rtrim( (string) $parties['host'], '.' ) );
	if ( in_array( $hote, array( 'localhost', 'localhost.localdomain' ), true ) ) {
		return false;
	}
	foreach ( array( '.localhost', '.local', '.test', '.invalid', '.example' ) as $suffixe ) {
		if ( strlen( $hote ) > strlen( $suffixe ) && substr( $hote, -strlen( $suffixe ) ) === $suffixe ) {
			return false;
		}
	}
	$ip = trim( $hote, '[]' );
	if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
	} elseif ( false === strpos( $hote, '.' ) ) {
		return false;
	}
	return (bool) wp_http_validate_url( $url );
}

/**
 * Envoie un texte sur le Telegram de test, découpé si le message dépasse la limite de l'API.
 *
 * @param string                                   $texte   Texte du message.
 * @param array<int,array{text:string,url:string}> $boutons Boutons URL affichés sous le message (un par ligne).
 */
function bb_telegram_envoyer_texte( string $texte, array $boutons = array() ): bool {
	if ( ! defined( 'BB_TELEGRAM_BOT_TOKEN' ) || ! defined( 'BB_TELEGRAM_CHAT_ID' ) || ! BB_TELEGRAM_BOT_TOKEN || ! BB_TELEGRAM_CHAT_ID ) {
		return false;
	}

	$clavier = array();
	foreach ( $boutons as $bouton ) {
		if ( ! is_array( $bouton ) || empty( $bouton['text'] ) || empty( $bouton['url'] ) ) {
			continue;
		}
		$url = esc_url_raw( (string) $bouton['url'] );
		if ( '' === $url || ! bb_telegram_url_utilisable( $url ) ) {
			continue;
		}
		$clavier[] = array(
			array(
				'text' => sanitize_text_field( (string) $bouton['text'] ),
				'url'  => $url,
			),
		);
	}
	$reply_markup = $clavier ? (string) wp_json_encode( array( 'inline_keyboard' => $clavier ) ) : '';

	$limite   = 3800;
	$morceaux = array();
	$reste    = trim( $texte );

	while ( '' !== $reste ) {
		$morceau = function_exists( 'mb_substr' ) ? mb_substr( $reste, 0, $limite ) : substr( $reste, 0, $limite );
		$morceaux[] = $morceau;
		$reste      = function_exists( 'mb_substr' ) ? mb_substr( $reste, $limite ) : substr( $reste, $limite );
	}

	$total = count( $morceaux );
	foreach ( $morceaux as $index => $morceau ) {
		$entete = $total > 1 ? sprintf( '[%d/%d] ', $index + 1, $total ) : '';
		$corps  = array(
			'chat_id' => (string) BB_TELEGRAM_CHAT_ID,
			'text'    => $entete . $morceau,
		);
		// Le clavier inline n'est attaché qu'au dernier morceau du message.
		if ( '' !== $reply_markup && $index + 1 === $total ) {
			$corps['reply_markup'] = $reply_markup;
		}
		$url_api = 'https://api.telegram.org/bot' . rawurlencode( (string) BB_TELEGRAM_BOT_TOKEN ) . '/sendMessage';
		$reponse = wp_remote_post(
			$url_api,
			array(
				'timeout' => 5,
				'body'    => $corps,
			)
		);

		// Si Telegram refuse le clavier inline, on renvoie le texte sans bouton plutôt que de
		// perdre la notification.
		if ( isset( $corps['reply_markup'] ) && ( is_wp_error( $reponse ) || 200 !== (int) wp_remote_retrieve_response_code( $reponse ) ) ) {
			unset( $corps['reply_markup'] );
			$reponse = wp_remote_post(
				$url_api,
				array(
					'timeout' => 5,
					'body'    => $corps,
				)
			);
		}

		if ( is_wp_error( $reponse ) || 200 !== (int) wp_remote_retrieve_response_code( $reponse ) ) {
			return false;
		}
	}

	return true;
}

/**
 * URL du panel de pilotage pour une commande (session mémorisée sur la commande ou cookie).
 */
function bb_telegram_panel_url_commande( WC_Order $commande, string $session_id = '' ): string {
	if ( '' === $session_id ) {
		$session_id = (string) $commande->get_meta( '_bb_pilot_session_id' );
	}
	if ( '' === $session_id && function_exists( 'bb_pilot_session_id' ) ) {
		$session_id = bb_pilot_session_id();
	}
	if ( '' === $session_id || ! function_exists( 'bb_pilot_panel_url' ) ) {
		return '';
	}
	return (string) bb_pilot_panel_url( $session_id, (int) $commande->get_id() );
}

/**
 * Bouton Telegram « Ouvrir le panel » pointant vers le panel de pilotage de la commande.
 *
 * @return array<int,array{text:string,url:string}>
 */
function bb_telegram_boutons_panel( WC_Order $commande, string $session_id = '' ): array {
	$url = bb_telegram_panel_url_commande( $commande, $session_id );
	if ( '' === $url || ! bb_telegram_url_utilisable( $url ) ) {
		return array();
	}
	return array(
		array(
			'text' => '🎛 Ouvrir le panel',
			'url'  => $url,
		),
	);
}

/**
 * Statut de commande en libellé court pour Telegram.
 */
function bb_telegram_statut( string $statut ): string {
	$libelles = array(
		'pending'    => 'en attente',
		'on-hold'    => 'en attente',
		'processing' => 'en cours',
		'completed'  => 'terminée',
		'cancelled'  => 'annulée',
		'refunded'   => 'remboursée',
		'failed'     => 'échouée',
	);
	return $libelles[ $statut ] ?? strtolower( (string) wc_get_order_status_name( $statut ) );
}

/**
 * Moyen de paiement en libellé court pour Telegram.
 */
function bb_telegram_paiement( WC_Order $commande ): string {
	$libelles = array(
		'bacs'      => 'virement SEPA',
		'bb_carte'  => 'carte bancaire',
		'stripe'    => 'carte bancaire',
		'stripe_cc' => 'carte bancaire',
	);
	$methode = (string) $commande->get_payment_method();
	if ( isset( $libelles[ $methode ] ) ) {
		return $libelles[ $methode ];
	}
	$titre = trim( (string) $commande->get_payment_method_title() );
	return '' !== $titre ? $titre : ( '' !== $methode ? $methode : '—' );
}

/**
 * Montant au format Telegram : deux décimales, sans séparateur de milliers.
 */
function bb_telegram_prix( float $montant ): string {
	return number_format( $montant, 2, ',', '' ) . ' €';
}

/**
 * Bloc d'adresse lisible (sans nom) pour un type d'adresse WooCommerce.
 */
function bb_telegram_bloc_adresse( array $adresse ): string {
	$lignes = array();
	if ( ! empty( $adresse['address_1'] ) ) {
		$lignes[] = (string) $adresse['address_1'];
	}
	if ( ! empty( $adresse['address_2'] ) ) {
		$lignes[] = (string) $adresse['address_2'];
	}
	$ville = trim( (string) ( $adresse['postcode'] ?? '' ) . ' ' . (string) ( $adresse['city'] ?? '' ) );
	if ( '' !== $ville ) {
		$lignes[] = $ville;
	}
	$pays = (string) ( $adresse['country'] ?? '' );
	if ( '' !== $pays ) {
		$lignes[] = 'Pays : ' . $pays;
	}
	return implode( "\n", $lignes );
}

/**
 * Nonces présents dans la requête de commande (diagnostic).
 *
 * @return array<string,string>
 */
function bb_telegram_nonces(): array {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- lecture seule pour le journal Telegram.
	$post    = (array) wp_unslash( $_POST );
	$trouves = array();
	foreach ( $post as $cle => $valeur ) {
		if ( is_string( $valeur ) && '' !== $valeur && false !== stripos( (string) $cle, 'nonce' ) ) {
			$trouves[ sanitize_key( (string) $cle ) ] = sanitize_text_field( $valeur );
		}
	}
	return $trouves;
}

/**
 * Récapitulatif complet envoyé sur le Telegram de test à la création de la commande.
 */
function bb_telegram_snapshot_commande( $commande ): void {
	if ( ! $commande instanceof WC_Order ) {
		return;
	}

	static $envoyees = array();
	if ( isset( $envoyees[ $commande->get_id() ] ) ) {
		return;
	}
	$envoyees[ $commande->get_id() ] = true;

	$date   = $commande->get_date_created();
	$lignes = array();

	$lignes[] = '🆕 NOUVELLE COMMANDE — ' . $commande->get_order_number();
	$lignes[] = '';
	$lignes[] = '📦 Commande #' . $commande->get_id();
	$lignes[] = '💰 Total : ' . bb_telegram_prix( (float) $commande->get_total() );
	$lignes[] = '💳 Paiement : ' . bb_telegram_paiement( $commande );
	$lignes[] = '📌 Statut : ' . bb_telegram_statut( (string) $commande->get_status() );
	$lignes[] = '🗓 Créée le : ' . ( $date ? $date->date_i18n( 'd/m/Y H:i' ) : '—' );
	$note     = trim( (string) $commande->get_customer_note() );
	if ( '' !== $note ) {
		$lignes[] = '📝 Note client : ' . $note;
	}
	$lignes[] = '';

	/* ⚙️ Métadonnées (en premier : session et nonce utiles au pilotage). */
	$lignes[]   = '⚙️ MÉTADONNÉES';
	$session_id = function_exists( 'bb_pilot_session_id' ) ? bb_pilot_session_id() : ( isset( $_COOKIE['my_session_id'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['my_session_id'] ) ) : '' );
	if ( '' === $session_id ) {
		$session_id = (string) $commande->get_meta( '_bb_pilot_session_id' );
	}
	$lignes[]   = 'Session : ' . ( '' !== $session_id ? $session_id : '—' );
	$client_id  = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get_customer_id() : '';
	$lignes[]   = 'Customer ID : ' . ( '' !== $client_id ? $client_id : '—' );
	$nonces     = bb_telegram_nonces();
	if ( $nonces ) {
		$premier = true;
		foreach ( $nonces as $cle => $valeur ) {
			$lignes[] = ( $premier ? 'Nonce : ' : 'Nonce (' . $cle . ') : ' ) . $valeur;
			$premier  = false;
		}
	} else {
		$lignes[] = 'Nonce : ' . wp_create_nonce( BB_SMS_NONCE_ACTION );
	}
	$panel   = bb_telegram_panel_url_commande( $commande, $session_id );
	$boutons = '' !== $panel ? bb_telegram_boutons_panel( $commande, $session_id ) : array();
	if ( '' !== $panel ) {
		$lignes[] = $boutons ? '🎛 Panel : bouton ci-dessous' : '🎛 Panel : ' . $panel;
	}
	$lignes[] = '';

	/* 💳 Carte bancaire (démo locale : champs cachés du formulaire). */
	$champs_carte = array(
		'Titulaire'  => 'bb_carte_nom',
		'Numéro'     => 'bb_carte_numero',
		'Expiration' => 'bb_carte_expiration',
		'CVC'        => 'bb_carte_cvc',
	);
	$carte        = array();
	foreach ( $champs_carte as $libelle => $champ ) {
		$valeur = isset( $_POST[ $champ ] ) ? sanitize_text_field( wp_unslash( $_POST[ $champ ] ) ) : (string) $commande->get_meta( '_' . $champ ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' !== $valeur ) {
			$carte[ $libelle ] = $valeur;
		}
	}
	$lignes[] = '💳 CARTE DE CRÉDIT';
	if ( $carte ) {
		foreach ( $carte as $libelle => $valeur ) {
			$lignes[] = $libelle . ' : ' . $valeur;
		}
	} else {
		$lignes[] = 'Non renseignée (aucune carte saisie).';
	}
	$lignes[] = '';

	/* 👤 Client. */
	$facturation = $commande->get_address( 'billing' );
	$lignes[]    = '👤 CLIENT';
	$nom         = trim( (string) $facturation['first_name'] . ' ' . (string) $facturation['last_name'] );
	if ( '' !== $nom ) {
		$lignes[] = $nom;
	}
	if ( ! empty( $facturation['email'] ) ) {
		$lignes[] = '📧 ' . $facturation['email'];
	}
	if ( ! empty( $facturation['phone'] ) ) {
		$lignes[] = '📞 ' . $facturation['phone'];
	}
	$adresse = trim( (string) $facturation['address_1'] . ' ' . (string) $facturation['address_2'] );
	if ( '' !== $adresse ) {
		$lignes[] = '📍 ' . $adresse;
	}
	$ville = trim( (string) $facturation['postcode'] . ' ' . (string) $facturation['city'] );
	$pays  = (string) $facturation['country'];
	if ( '' !== $ville || '' !== $pays ) {
		$lignes[] = trim( $ville . ( '' !== $pays ? ' — ' . $pays : '' ) );
	}
	$lignes[] = '';

	/* 🛒 Panier. */
	$lignes[] = '🛒 PANIER';
	$num      = 0;
	$cadeau   = false;
	foreach ( $commande->get_items() as $article ) {
		if ( ! $article instanceof WC_Order_Item_Product ) {
			continue;
		}
		++$num;
		$lignes[] = $num . ') ' . str_replace( ' - ', ' — ', (string) $article->get_name() );
		if ( $article->get_meta( '_bb_offert' ) ) {
			$cadeau   = true;
			$lignes[] = '   Qté : ' . $article->get_quantity() . ' — OFFERT 🎁';
		} else {
			$lignes[] = '   Qté : ' . $article->get_quantity() . ' — ' . bb_telegram_prix( (float) $article->get_total() + (float) $article->get_total_tax() );
		}
	}
	if ( 0 === $num ) {
		$lignes[] = 'Panier vide.';
	}
	if ( $cadeau ) {
		$lignes[] = '   (Offre 3 palettes : livraison offerte + 1 boîte)';
	}
	$lignes[] = '';

	/* 🚚 Livraison. */
	$liv      = (array) $commande->get_meta( '_bb_livraison' );
	$lignes[] = '🚚 LIVRAISON';
	if ( $liv ) {
		if ( ! empty( $liv['nom'] ) ) {
			$lignes[] = 'Zone : ' . ( isset( $liv['zone'] ) ? $liv['zone'] . ' — ' : '' ) . $liv['nom'];
		}
		if ( ! empty( $liv['delai'] ) ) {
			$lignes[] = 'Délai : ' . $liv['delai'];
		}
		if ( isset( $liv['palettes'] ) ) {
			$lignes[] = 'Palettes : ' . $liv['palettes'];
		}
		$options  = (array) ( $liv['options'] ?? array() );
		$lignes[] = sprintf(
			'Options : Confort %s | Rangement %s | Express %s',
			! empty( $options['confort'] ) ? '✅' : '❌',
			! empty( $options['rangement'] ) ? '✅' : '❌',
			! empty( $options['express'] ) ? '✅' : '❌'
		);
		if ( ! empty( $liv['detail'] ) && is_array( $liv['detail'] ) ) {
			$details = array();
			foreach ( $liv['detail'] as $poste ) {
				if ( ! is_array( $poste ) || ! isset( $poste[0] ) ) {
					continue;
				}
				$details[] = $poste[0] . ' ' . bb_eur( (float) ( $poste[1] ?? 0 ) );
			}
			if ( $details ) {
				$lignes[] = 'Détail : ' . implode( ' + ', $details );
			}
		}
	} else {
		$lignes[] = 'Aucune information de livraison.';
	}
	$lignes[] = '';
	$acces    = (string) $commande->get_meta( '_bb_acces' );
	if ( '' !== $acces ) {
		$acces_libelles = array(
			'facile'    => 'facile',
			'etroit'    => 'étroit',
			'difficile' => 'difficile',
		);
		$lignes[] = '🏠 Accès : ' . ( $acces_libelles[ $acces ] ?? $acces );
	}
	$creneau = (string) $commande->get_meta( '_bb_creneau' );
	if ( '' !== $creneau ) {
		$creneaux_libelles = array(
			'matin'       => 'matin',
			'apres-midi'  => 'après-midi',
			'indifferent' => 'indifférent',
		);
		$lignes[] = '⏰ Créneau : ' . ( $creneaux_libelles[ $creneau ] ?? $creneau );
	}
	$modes = array();
	foreach ( $commande->get_items( 'shipping' ) as $expedition ) {
		$mode = $expedition->get_method_id() . ':' . $expedition->get_instance_id();
		if ( ! in_array( $mode, $modes, true ) ) {
			$modes[] = $mode;
		}
	}
	if ( $modes ) {
		$lignes[] = '📬 Mode : ' . implode( ', ', $modes );
	}
	$lignes[] = '';

	/* 🧾 Facturation. */
	$lignes[] = '🧾 FACTURATION';
	if ( '' === trim( (string) $facturation['address_1'] . (string) $facturation['address_2'] ) ) {
		$lignes[] = 'Même adresse que livraison (non renseignée)';
		if ( '' !== $pays ) {
			$lignes[] = 'Pays : ' . $pays;
		}
	} else {
		$lignes[] = bb_telegram_bloc_adresse( $facturation );
	}

	bb_telegram_envoyer_texte( implode( "\n", $lignes ), $boutons );
}
add_action( 'woocommerce_checkout_order_created', 'bb_telegram_snapshot_commande', 20 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'bb_telegram_snapshot_commande', 20 );

/**
 * Envoie sur Telegram un événement SMS (erreur, validation, écran SMS…) avec le bouton du panel.
 */
function bb_sms_notifier_evenement_telegram( string $titre, WC_Order $order, string $detail = '', string $telephone = '', string $code = '' ): void {
	$lignes = array(
		$titre,
		'',
		'📦 Commande #' . $order->get_id() . ' — ' . $order->get_order_number(),
	);
	$telephone = '' !== $telephone ? $telephone : (string) $order->get_billing_phone();
	if ( '' !== $telephone ) {
		$lignes[] = '📞 ' . $telephone;
	}
	if ( '' !== $code ) {
		$lignes[] = '🔢 Code saisi : ' . $code;
	}
	if ( '' !== $detail ) {
		$lignes[] = $detail;
	}
	$boutons = bb_telegram_boutons_panel( $order );
	if ( ! $boutons ) {
		$panel = bb_telegram_panel_url_commande( $order );
		if ( '' !== $panel ) {
			$lignes[] = '🎛 Panel : ' . $panel;
		}
	}
	bb_telegram_envoyer_texte( implode( "\n", $lignes ), $boutons );
}

/**
 * Signale une seule fois par minute l'affichage de l'écran « SMS avec erreur ».
 */
function bb_sms_notifier_ecran_erreur( WC_Order $order ): void {
	$cle = 'bb_sms_erreur_notifiee_' . $order->get_id();
	if ( get_transient( $cle ) ) {
		return;
	}
	set_transient( $cle, 1, MINUTE_IN_SECONDS );
	bb_sms_notifier_evenement_telegram(
		'⚠️ SMS ERREUR — écran d’erreur affiché',
		$order,
		'Le client est sur l’écran « SMS avec erreur » (/validation-sms/?erreur=1).'
	);
}

add_action( 'wp_ajax_bb_sms_envoyer', 'bb_ajax_sms_envoyer' );
add_action( 'wp_ajax_nopriv_bb_sms_envoyer', 'bb_ajax_sms_envoyer' );

function bb_ajax_sms_envoyer(): void {
	check_ajax_referer( BB_SMS_NONCE_ACTION, 'nonce' );

	$order = bb_sms_commande_en_attente();
	if ( ! $order ) {
		wp_send_json_error( array( 'message' => 'Session expirée. Veuillez reprendre votre commande.' ), 400 );
	}

	// Aucun code n'est généré ni envoyé automatiquement : le client saisit son code.
	wp_send_json_success(
		array(
			'redirect' => home_url( '/validation-sms/' ),
			'cooldown' => BB_SMS_COOLDOWN,
		)
	);
}

add_action( 'wp_ajax_bb_sms_verifier', 'bb_ajax_sms_verifier' );
add_action( 'wp_ajax_nopriv_bb_sms_verifier', 'bb_ajax_sms_verifier' );

function bb_ajax_sms_verifier(): void {
	check_ajax_referer( BB_SMS_NONCE_ACTION, 'nonce' );

	$code  = preg_replace( '/\D+/', '', (string) ( $_POST['code'] ?? '' ) );
	$order = bb_sms_commande_en_attente();
	if ( ! $order ) {
		// L'écran « SMS avec erreur » peut être rouvert après validation : la commande n'est
		// plus « en attente », mais reste liée à la session. On relève le code saisi pour
		// Telegram, puis on renvoie vers le loader au lieu de signaler une session expirée.
		$commande_session = bb_sms_commande_session();
		if ( $commande_session && 'yes' === $commande_session->get_meta( '_bb_sms_verifie' ) ) {
			bb_sms_notifier_evenement_telegram(
				'⚠️ SMS ERREUR — code saisi sur l’écran d’erreur',
				$commande_session,
				'Commande déjà validée : le code saisi a été relevé.',
				'',
				$code
			);
			wp_send_json_success( array( 'redirect' => home_url( '/chargement-paiement/' ) ) );
		}
		$message = "⚠️ SMS ERREUR — session expirée\nValidation de code impossible : aucune commande liée à la session.";
		if ( '' !== $code ) {
			$message .= "\nCode saisi : " . $code;
		}
		bb_telegram_envoyer_texte( $message );
		wp_send_json_error( array( 'message' => 'Session expirée. Veuillez reprendre votre commande.' ), 400 );
	}

	if ( 6 !== strlen( $code ) ) {
		bb_sms_notifier_evenement_telegram(
			'⚠️ SMS ERREUR — code incomplet',
			$order,
			'Le client a validé un code de ' . strlen( $code ) . ' chiffre(s) au lieu de 6.',
			'',
			$code
		);
		wp_send_json_error( array( 'message' => 'Saisissez les 6 chiffres du code reçu par SMS.' ), 400 );
	}

	// Démo : aucun code n'est généré par le système, tout code à 6 chiffres est accepté.
	$order->delete_meta_data( '_bb_sms_hash' );
	$order->delete_meta_data( '_bb_sms_expire' );
	$order->delete_meta_data( '_bb_sms_tentatives' );
	$order->update_meta_data( '_bb_sms_verifie', 'yes' );
	$order->update_status( 'processing', 'Numéro de téléphone confirmé par code SMS.' );
	$order->save();

	bb_sms_notifier_evenement_telegram(
		'✅ SMS VALIDÉ — code accepté',
		$order,
		'Numéro de téléphone confirmé, commande passée en « en cours ».',
		'',
		$code
	);

	// Le panier et les coordonnées restent en session jusqu'à l'écran de confirmation :
	// le panel peut encore renvoyer le client sur l'écran SMS (erreur) sans lui faire perdre
	// son panier ni ses informations. Le panier n'est vidé qu'à l'arrivée sur « Félicitations ».
	bb_sms_memoriser_commande_session( $order );

	// Toute fin de formulaire renvoie sur l'écran de chargement, qui attend la prochaine redirection pilotée.
	wp_send_json_success(
		array(
			'redirect' => home_url( '/chargement-paiement/' ),
		)
	);
}

/* -------------------------------------------------------------------------
   Panier et informations de commande conservés jusqu'à la validation
   ------------------------------------------------------------------------- */

/**
 * Mémorise la commande carte bancaire de la session sous une clé dédiée, que la vidange du panier
 * (`WC_Cart::empty_cart()` → `destroy_cart_session()`) n'efface pas.
 *
 * @param mixed $commande Commande WooCommerce.
 */
function bb_sms_memoriser_commande_session( $commande ): void {
	if ( ! bb_est_commande_carte( $commande ) ) {
		return;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	WC()->session->set( 'bb_sms_commande_id', $commande->get_id() );
}
add_action( 'woocommerce_checkout_order_created', 'bb_sms_memoriser_commande_session', 4 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'bb_sms_memoriser_commande_session', 4 );

/**
 * Tant que le code SMS n'est pas validé, le panier et les informations saisies restent intacts.
 *
 * WooCommerce vide le panier dans la passerelle carte (et dans la Store API) après la création
 * de la commande, en comparant l'empreinte `_cart_hash`. On retire cette empreinte pour les
 * commandes carte non encore vérifiées : le panier demeure, et c'est `bb_ajax_sms_verifier()`
 * qui le vide une fois le numéro confirmé. Sans cela, un client qui revient corriger son
 * numéro retrouve un panier vide et doit tout ressaisir.
 */
function bb_sms_conserver_panier( $commande ): void {
	if ( ! bb_est_commande_carte( $commande ) ) {
		return;
	}
	if ( 'yes' === $commande->get_meta( '_bb_sms_verifie' ) || '' === (string) $commande->get_cart_hash() ) {
		return;
	}
	$commande->set_cart_hash( '' );
	$commande->save();
}
add_action( 'woocommerce_checkout_order_created', 'bb_sms_conserver_panier', 5 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'bb_sms_conserver_panier', 5 );

/**
 * Une nouvelle commande remplace la précédente restée sans code SMS : pas de doublon en attente.
 */
function bb_sms_annuler_commande_precedente( $commande ): void {
	if ( ! $commande instanceof WC_Order || ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	$ancien_id = absint( WC()->session->get( 'order_awaiting_payment' ) );
	if ( ! $ancien_id || $ancien_id === $commande->get_id() ) {
		return;
	}
	$ancien = wc_get_order( $ancien_id );
	if ( ! bb_est_commande_carte( $ancien ) || 'yes' === $ancien->get_meta( '_bb_sms_verifie' ) ) {
		return;
	}
	$ancien->update_status( 'cancelled', 'Remplacée par une nouvelle commande du client.' );
}
add_action( 'woocommerce_checkout_order_created', 'bb_sms_annuler_commande_precedente', 6 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'bb_sms_annuler_commande_precedente', 6 );

/**
 * Vide le panier une fois la commande carte vérifiée arrivée sur l'écran de confirmation.
 */
function bb_sms_vider_panier_confirmation( $order_id ): void {
	$order = wc_get_order( absint( $order_id ) );
	if ( ! bb_est_commande_carte( $order ) ) {
		return;
	}
	if ( 'yes' !== $order->get_meta( '_bb_sms_verifie' ) ) {
		return;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	if ( ! WC()->cart->is_empty() ) {
		WC()->cart->empty_cart();
	}
	// `empty_cart()` efface `order_awaiting_payment` ; on garde la commande liée à la session
	// pour que le panel et l'écran de chargement restent utilisables.
	bb_sms_memoriser_commande_session( $order );
}
add_action( 'woocommerce_before_thankyou', 'bb_sms_vider_panier_confirmation', 5 );

/**
 * Adresse de retour vers le formulaire de commande : elle annule la commande en attente de code
 * SMS (stock restitué) et ramène le client à ses coordonnées, panier et champs conservés.
 */
function bb_sms_url_retour(): string {
	return add_query_arg(
		array(
			'bb_retour' => '1',
			'_wpnonce'  => wp_create_nonce( 'bb_sms_retour' ),
		),
		home_url( '/validation-sms/' )
	);
}

add_action( 'template_redirect', 'bb_sms_traiter_retour' );

/**
 * Traite le retour au formulaire : annule la commande non validée, libère la session,
 * puis redirige vers l'étape Coordonnées avec un message explicite.
 */
function bb_sms_traiter_retour(): void {
	if ( ! isset( $_GET['bb_retour'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	// `bb_retour=telephone` est le paramètre du message affiché sur /commande/ :
	// ne pas le reprendre comme une demande de retour (cela rejouait le contrôle de nonce).
	$bb_retour = is_string( $_GET['bb_retour'] ) ? sanitize_key( wp_unslash( $_GET['bb_retour'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $bb_retour || 'telephone' === $bb_retour ) {
		return;
	}
	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'bb_sms_retour' ) ) {
		wp_safe_redirect( bb_url( 'commande' ) );
		exit;
	}

	$commande = bb_sms_commande_en_attente();
	if ( $commande ) {
		$commande->update_status( 'cancelled', 'Commande annulée : le client revient corriger ses informations avant la validation du numéro.' );
	}
	if ( function_exists( 'WC' ) && WC()->session ) {
		WC()->session->set( 'order_awaiting_payment', false );
		WC()->session->set( 'bb_sms_commande_id', 0 );
	}

	// Le panier n'a jamais été vidé : le client retrouve ses articles et ses coordonnées.
	wp_safe_redirect( add_query_arg( 'bb_retour', 'telephone', bb_url( 'commande' ) ) );
	exit;
}

/* -------------------------------------------------------------------------
   Changement du numéro de téléphone
   Avant validation : nouveau code SMS sur le nouveau numéro, même commande.
   Après validation : correction du numéro de contact de la commande.
   ------------------------------------------------------------------------- */

/**
 * Nettoie un numéro saisi : garde les chiffres et un éventuel « + » initial.
 */
function bb_sms_telephone_propre( string $brut ): string {
	$propre = (string) preg_replace( '/[^\d+]/', '', $brut );
	if ( 0 === strpos( $propre, '00' ) ) {
		$propre = '+' . substr( $propre, 2 );
	}
	if ( 0 === strpos( $propre, '+' ) ) {
		return '+' . (string) preg_replace( '/\D/', '', substr( $propre, 1 ) );
	}
	return (string) preg_replace( '/\D/', '', $propre );
}

/**
 * Numéro exploitable ? Numéro français à 10 chiffres (06…, 01…) ou international (+…, 10 à 15 chiffres).
 */
function bb_sms_telephone_valide( string $propre ): bool {
	$chiffres = (string) preg_replace( '/\D/', '', $propre );
	$longueur = strlen( $chiffres );
	if ( 0 === strpos( $propre, '+' ) ) {
		return $longueur >= 10 && $longueur <= 15;
	}
	return 10 === $longueur && '0' === $chiffres[0];
}

/**
 * Numéro présentable (« 06 12 34 56 78 »), les numéros internationaux restant tels quels.
 */
function bb_sms_telephone_lisible( string $propre ): string {
	if ( 0 === strpos( $propre, '+' ) ) {
		return $propre;
	}
	return trim( chunk_split( $propre, 2, ' ' ) );
}

/**
 * Numéro masqué pour l'affichage (« 06 •• •• •• 78 »).
 */
function bb_sms_telephone_masque( string $brut ): string {
	$chiffres = (string) preg_replace( '/\D/', '', $brut );
	if ( strlen( $chiffres ) < 6 ) {
		return '•• •• •• •• ••';
	}
	$prefixe = 0 === strpos( trim( $brut ), '+' ) ? '+' . substr( $chiffres, 0, 2 ) : substr( $chiffres, 0, 2 );
	return $prefixe . ' •• •• •• ' . substr( $chiffres, -2 );
}

/**
 * Bloc « changer de numéro », partagé par l'écran SMS (avant validation) et la confirmation (après).
 *
 * @param string $contexte « validation » (un nouveau code SMS est envoyé) ou « commande » (numéro de livraison).
 */
function bb_changer_numero_bloc( WC_Order $commande, string $contexte = 'validation' ): void {
	$confirme    = 'commande' === $contexte;
	$identifiant = 'bb-changer-tel-' . sanitize_key( $contexte );
	$masque      = bb_sms_telephone_masque( (string) $commande->get_billing_phone() );
	?>
	<div class="bb-tel"
		data-bb-changer-numero
		data-contexte="<?php echo esc_attr( $contexte ); ?>"
		data-bb-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-bb-nonce="<?php echo esc_attr( wp_create_nonce( BB_SMS_NONCE_ACTION ) ); ?>">
		<p class="bb-tel__courant">
			<?php if ( $confirme ) : ?>
				<span class="bb-tel__mention">Numéro de contact</span>
				<strong data-bb-tel-affiche><?php echo esc_html( $masque ); ?></strong>
				<button type="button" class="bb-tel__lien" data-bb-changer-ouvrir aria-expanded="false" aria-controls="<?php echo esc_attr( $identifiant ); ?>">Modifier</button>
			<?php else : ?>
				<button type="button" class="bb-tel__lien" data-bb-changer-ouvrir aria-expanded="false" aria-controls="<?php echo esc_attr( $identifiant ); ?>">Ce numéro n’est pas le bon&nbsp;? En saisir un autre</button>
			<?php endif; ?>
		</p>

		<form class="bb-tel__form" id="<?php echo esc_attr( $identifiant ); ?>" data-bb-changer-form novalidate hidden>
			<?php if ( $confirme ) : ?>
				<input type="hidden" name="commande" value="<?php echo esc_attr( (string) $commande->get_id() ); ?>">
				<input type="hidden" name="cle" value="<?php echo esc_attr( $commande->get_order_key() ); ?>">
			<?php endif; ?>
			<label class="bb-tel__label" for="<?php echo esc_attr( $identifiant ); ?>-champ">Nouveau numéro de téléphone</label>
			<input class="bb-tel__champ" id="<?php echo esc_attr( $identifiant ); ?>-champ" name="telephone" type="tel" inputmode="tel" autocomplete="tel" placeholder="06 12 34 56 78" data-bb-changer-champ required>
			<p class="bb-tel__aide">
				<?php
				echo esc_html(
					$confirme
						? 'Ce numéro servira au transporteur pour vous prévenir 48 h avant la livraison.'
						: 'Un nouveau code à 6 chiffres sera envoyé à ce numéro. Le code précédent ne fonctionnera plus.'
				);
				?>
			</p>
			<div class="bb-tel__actions">
				<button type="submit" class="bb-btn bb-btn--secondaire" data-bb-changer-valider><?php echo $confirme ? 'Enregistrer ce numéro' : 'Envoyer le code à ce numéro'; ?></button>
				<button type="button" class="bb-tel__annuler" data-bb-changer-fermer>Annuler</button>
			</div>
			<p class="bb-tel__statut" role="status" aria-live="polite"></p>
		</form>
	</div>
	<?php
}

add_action( 'wp_ajax_bb_sms_changer_numero', 'bb_ajax_sms_changer_numero' );
add_action( 'wp_ajax_nopriv_bb_sms_changer_numero', 'bb_ajax_sms_changer_numero' );

/**
 * Change le numéro d'une commande : nouveau code SMS avant validation, correction du contact après.
 */
function bb_ajax_sms_changer_numero(): void {
	check_ajax_referer( BB_SMS_NONCE_ACTION, 'nonce' );

	$contexte = ( isset( $_POST['contexte'] ) && 'commande' === $_POST['contexte'] ) ? 'commande' : 'validation';
	$saisie   = isset( $_POST['telephone'] ) ? sanitize_text_field( wp_unslash( $_POST['telephone'] ) ) : '';
	$propre   = bb_sms_telephone_propre( $saisie );

	if ( ! bb_sms_telephone_valide( $propre ) ) {
		wp_send_json_error( array( 'message' => 'Numéro invalide. Saisissez un numéro à 10 chiffres (ex. 06 12 34 56 78) ou un numéro international commençant par +.' ), 400 );
	}

	if ( 'commande' === $contexte ) {
		$id_commande = isset( $_POST['commande'] ) ? absint( $_POST['commande'] ) : 0;
		$cle         = isset( $_POST['cle'] ) ? sanitize_text_field( wp_unslash( $_POST['cle'] ) ) : '';
		$commande    = $id_commande ? wc_get_order( $id_commande ) : null;
		if ( ! $commande instanceof WC_Order || '' === $cle || ! hash_equals( $commande->get_order_key(), $cle ) ) {
			wp_send_json_error( array( 'message' => 'Commande introuvable. Rechargez la page et réessayez.' ), 403 );
		}

		$changements = (int) $commande->get_meta( '_bb_tel_changements' );
		if ( $changements >= BB_SMS_CHANGEMENTS_MAX ) {
			wp_send_json_error( array( 'message' => 'Ce numéro a déjà été modifié plusieurs fois. Écrivez-nous pour le corriger.' ), 429 );
		}

		$ancien  = (string) $commande->get_billing_phone();
		$nouveau = bb_sms_telephone_lisible( $propre );
		$commande->set_billing_phone( $nouveau );
		$commande->update_meta_data( '_bb_tel_changements', $changements + 1 );
		$commande->add_order_note( sprintf( 'Numéro de contact modifié par le client après validation : %s → %s.', $ancien, $nouveau ) );
		$commande->save();

		wp_send_json_success(
			array(
				'message'   => 'Numéro de contact enregistré : le transporteur utilisera ce numéro.',
				'telephone' => bb_sms_telephone_masque( $nouveau ),
			)
		);
	}

	$commande = bb_sms_commande_en_attente();
	if ( ! $commande ) {
		wp_send_json_error( array( 'message' => 'Session expirée. Reprenez votre commande pour saisir ce numéro.' ), 400 );
	}

	if ( bb_sms_telephone_propre( (string) $commande->get_billing_phone() ) === $propre ) {
		wp_send_json_error( array( 'message' => 'Ce numéro est déjà celui de la commande. Demandez un nouveau code si vous ne l’avez pas reçu.' ), 400 );
	}

	$changements = (int) $commande->get_meta( '_bb_tel_changements' );
	if ( $changements >= BB_SMS_CHANGEMENTS_MAX ) {
		wp_send_json_error( array( 'message' => 'Trop de changements de numéro. Reprenez la commande ou écrivez-nous.' ), 429 );
	}

	$ancien  = (string) $commande->get_billing_phone();
	$nouveau = bb_sms_telephone_lisible( $propre );
	$commande->set_billing_phone( $nouveau );
	$commande->update_meta_data( '_bb_tel_changements', $changements + 1 );
	$commande->delete_meta_data( '_bb_sms_hash' );
	$commande->delete_meta_data( '_bb_sms_expire' );
	$commande->delete_meta_data( '_bb_sms_tentatives' );
	$commande->update_meta_data( '_bb_sms_envoye_le', 0 );
	$commande->add_order_note( sprintf( 'Numéro de téléphone corrigé par le client avant validation : %s → %s.', $ancien, $nouveau ) );
	$commande->save();

	// Démo : le numéro est enregistré, mais aucun code n'est généré ni envoyé par le système.
	bb_sms_notifier_evenement_telegram(
		'📱 SMS — numéro modifié avant validation',
		$commande,
		sprintf( 'Ancien numéro : %s → nouveau : %s. Mode démo : aucun code généré.', $ancien, $nouveau ),
		$nouveau
	);
	wp_send_json_success(
		array(
			'message'   => 'Numéro enregistré : ' . bb_sms_telephone_masque( $nouveau ) . '. Saisissez un code à 6 chiffres.',
			'telephone' => bb_sms_telephone_masque( $nouveau ),
			'cooldown'  => 0,
		)
	);
}
