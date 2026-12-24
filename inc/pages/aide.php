<?php
/**
 * Page Aide (ChantierCAide.dc.html) : FAQ cherchable, livraison & délais, suivi de commande sans compte,
 * réclamation (formulaire du chantier Formulaires), contact, qui sommes-nous.
 *
 * Suivi : POST /wp-json/bb/v1/suivi { commande, email } (nonce wp_rest, limite de débit).
 * Sans JavaScript, le même formulaire est posté sur la page (nonce propre) et la réponse est rendue par le serveur.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Limite de débit du suivi : nombre d'essais par fenêtre (secondes), par visiteur. */
const BB_AIDE_SUIVI_MAX     = 10;
const BB_AIDE_SUIVI_FENETRE = 900;

/** Messages du suivi (réponse neutre identique si la commande n'existe pas ou si l'e-mail ne correspond pas). */
const BB_AIDE_SUIVI_INCONNU = 'Aucune commande ne correspond à ce numéro et à cet e-mail. Vérifiez votre saisie (le numéro figure dans l’e-mail de confirmation) ou contactez-nous.';
const BB_AIDE_SUIVI_CHAMPS  = 'Renseignez le numéro de commande et l\'e-mail.';
const BB_AIDE_SUIVI_TROP    = 'Trop d’essais en peu de temps. Réessayez dans quelques minutes, ou appelez-nous.';
const BB_AIDE_SUIVI_EXPIRE  = 'La page a expiré : rechargez-la puis réessayez.';

/**
 * Thèmes de la FAQ (maquette) : identifiant => [libellé, tracé de l'icône].
 */
function bb_aide_themes(): array {
	return array(
		'liv'   => array( 'Livraison', 'M2 7h11v9H2zM13 10h4l4 3v3h-8M6 19.5a1.8 1.8 0 1 0 0-.1M17 19.5a1.8 1.8 0 1 0 0-.1' ),
		'pay'   => array( 'Commande & paiement', 'M3 6h18v12H3zM3 10h18M7 15h4' ),
		'prod'  => array( 'Produits', 'M12 3c3 3.5 6 6.5 6 11a6 6 0 0 1-12 0c0-2.4 1-4.2 2.5-5.6.3 2 1.3 3.1 2.6 3.6C10.3 9 10.8 6 12 3z' ),
		'stock' => array( 'Stockage & usage', 'M3 11l9-7 9 7M5 10v10h14V10' ),
		'sav'   => array( 'Garantie & SAV', 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4' ),
		'ret'   => array( 'Retours', 'M4 12a8 8 0 1 0 2.3-5.6M4 4v4h4' ),
	);
}

/**
 * Nombre à la française sans symbole (« 15 », « 7,50 »).
 */
function bb_aide_nombre( float $n ): string {
	return number_format( $n, ( floor( $n ) == $n ) ? 0 : 2, ',', "\u{202F}" ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
}

/**
 * Questions de la FAQ : textes de la maquette (qui fait foi), tarifs de livraison lus dans data/livraison.json.
 *
 * @return array<int, array{cat:string,q:string,r:string}>
 */
function bb_aide_faq(): array {
	$min = null;
	$max = null;
	for ( $i = 1; $i <= 4; $i++ ) {
		$z = bb_livraison()->zone( $i );
		if ( $z ) {
			$min = null === $min ? $z['p1'] : min( $min, $z['p1'] );
			$max = null === $max ? max( $z['p1'], $z['p2'], $z['colis'] ) : max( $max, $z['p1'], $z['p2'], $z['colis'] );
		}
	}
	$cout = ( null !== $min && null !== $max )
		? sprintf( "De %s à %s\u{00A0}€ selon votre zone, jamais plus de %s\u{00A0}€. Offerte dès 3 palettes, avec une boîte d'allume-feux offerte.", bb_aide_nombre( $min ), bb_aide_nombre( $max ), bb_aide_nombre( $max ) )
		: 'Offerte dès 3 palettes, avec une boîte d\'allume-feux offerte.';

	$faq = array(
		array( 'liv', 'Quels sont les délais de livraison ?', "Bois de chauffage et bûches compressées : 5 à 10 jours ouvrés.\nGranulés en sacs : 7 à 12 jours ouvrés.\nLivraison en vrac : environ 3 à 4 semaines.\nVous êtes contacté 48 h avant pour fixer un créneau horaire précis." ),
		array( 'liv', 'Où puis-je être livré ?', 'Dans toute la France métropolitaine (hors Corse) et en Belgique, en bordure de propriété, au plus près du lieu de stockage accessible au camion.' ),
		array( 'liv', 'Quelles conditions d\'accès pour le camion ?', 'Un accès dégagé, stable et plat, d\'une largeur minimale de 3 m et hauteur libre de 3,80 m. En cas d\'accès difficile, choisissez la livraison confort au chariot élévateur.' ),
		array( 'liv', 'Combien coûte la livraison ?', $cout ),
		array( 'pay', 'Quels moyens de paiement acceptez-vous ?', 'Carte bancaire (Visa, Mastercard, Maestro, American Express) et virement SEPA.' ),
		array( 'pay', 'Mon paiement est-il sécurisé ?', 'Oui : SSL 256 bits et 3D Secure 2.0. Aucune donnée bancaire n\'est conservée sur nos serveurs.' ),
		array( 'pay', 'Puis-je recevoir une facture ?', 'Oui, une facture électronique est disponible dans votre espace client dès validation du paiement. Facture professionnelle (SIRET, TVA) sur demande.' ),
		array( 'prod', 'Quelle différence entre bois sec et extra sec ?', "Bois sec : humidité inférieure à 23 %, idéal pour tous les foyers.\nBois extra sec : inférieure à 15 %, allumage instantané et rendement maximal." ),
		array( 'prod', 'Vos produits sont-ils écologiques ?', 'Oui : sciures et copeaux non traités, sans additif chimique, colle ni pétrole. Bois issus de forêts gérées durablement.' ),
		array( 'stock', 'Comment stocker mon bois ou mes bûches compressées ?', 'À l\'abri de la pluie et de l\'humidité, surélevé du sol (palette, support), dans un endroit ventilé et sec.' ),
		array( 'stock', 'Comment allumer efficacement le feu ?', "1. Disposez 2 allume-feux naturels.\n2. Ajoutez quelques petits morceaux de bois ou copeaux.\n3. Posez 2 à 3 bûches compressées par-dessus.\n4. Laissez tirer l'air pendant quelques minutes." ),
		array( 'sav', 'Que faire si ma palette est abîmée ?', 'Prenez des photos immédiatement, notez vos réserves sur le bon de livraison avant de signer, puis signalez-le via le formulaire ci-dessous sous 48 h.' ),
		array( 'sav', 'Combien de temps dure la garantie ?', 'La garantie porte sur la conformité à la livraison : 48 heures après réception. Réponse de notre SAV sous 48 h ouvrées.' ),
		array( 'ret', 'Dans quels cas un retour est-il possible ?', 'Palette ou sac endommagé ou non conforme, volume ou produit différent, marchandise humide à cause d\'un défaut de stockage avant livraison.' ),
		array( 'ret', 'Comment suis-je remboursé ?', 'Échange, avoir ou remboursement partiel selon le cas. Remboursement sous 7 à 10 jours ouvrés sur le moyen de paiement d\'origine.' ),
	);
	return array_map( static fn( $f ) => array( 'cat' => $f[0], 'q' => $f[1], 'r' => $f[2] ), $faq );
}

/**
 * Grille « Livraison & délais » : libellés et délais de la maquette, tarifs lus dans data/livraison.json.
 *
 * @return array<int, array{n:string,p1:float,p2:float,c:float,d:string}>
 */
function bb_aide_zones(): array {
	$libelles = array(
		1 => array( 'Zone 1 · moins de 20 km', 'sous 48 h' ),
		2 => array( 'Zone 2 · 20 à 35 km', '48 à 72 h' ),
		3 => array( 'Zone 3 · départements voisins', '3 à 7 jours' ),
		4 => array( 'Autres départements', '7 à 15 jours' ),
	);
	$zones = array();
	foreach ( $libelles as $num => list( $nom, $delai ) ) {
		$z = bb_livraison()->zone( $num );
		if ( $z ) {
			$zones[] = array( 'n' => $nom, 'p1' => $z['p1'], 'p2' => $z['p2'], 'c' => $z['colis'], 'd' => $delai );
		}
	}
	return $zones;
}

/* ---------------------------------------------------------------------------
 * Suivi de commande sans compte
 * ------------------------------------------------------------------------- */

/**
 * Numéro saisi ramené à sa forme simple : « #BB-000123 » → « 000123 » → comparé sans zéros de tête.
 */
function bb_aide_normaliser_numero( string $brut ): string {
	$n = strtoupper( trim( $brut ) );
	$n = ltrim( $n, '#' );
	$n = (string) preg_replace( '/^(N°|NO|BB)[\s\-]*/u', '', $n );
	$n = (string) preg_replace( '/[^0-9A-Z\-]/', '', $n );
	return ctype_digit( $n ) ? ltrim( $n, '0' ) : $n;
}

/**
 * Commande correspondant au numéro ET à l'e-mail de facturation, ou null (sans dire lequel ne correspond pas).
 */
function bb_aide_trouver_commande( string $numero, string $email ): ?WC_Order {
	$n     = bb_aide_normaliser_numero( $numero );
	$email = strtolower( trim( $email ) );
	if ( '' === $n || ! is_email( $email ) || ! function_exists( 'wc_get_order' ) ) {
		return null;
	}
	/**
	 * Permet de retrouver une commande dont le numéro affiché diffère de l'identifiant (extension de numérotation).
	 *
	 * @param WC_Order|false $commande Commande trouvée par numéro formaté ou identifiant.
	 * @param string         $n        Numéro normalisé.
	 */
	$commande = apply_filters( 'bb_aide_suivi_commande', false, $n );
	if ( ! $commande instanceof WC_Order && ctype_digit( $n ) ) {
		$commande = wc_get_order( (int) $n );
	}
	if ( ! $commande instanceof WC_Order || 'shop_order' !== $commande->get_type() ) {
		return null;
	}
	if ( in_array( $commande->get_status(), array( 'checkout-draft', 'trash', 'auto-draft' ), true ) ) {
		return null;
	}
	if ( bb_aide_normaliser_numero( (string) $commande->get_order_number() ) !== $n && (string) $commande->get_id() !== $n ) {
		return null;
	}
	if ( ! hash_equals( strtolower( trim( (string) $commande->get_billing_email() ) ), $email ) ) {
		return null;
	}
	return $commande;
}

/**
 * Réponse du suivi : uniquement le statut, les étapes et le créneau (aucune donnée personnelle).
 */
function bb_aide_suivi_reponse( ?WC_Order $commande ): array {
	if ( ! $commande ) {
		return array( 'trouve' => false, 'message' => BB_AIDE_SUIVI_INCONNU );
	}
	$vue    = bb_commande_vue( $commande );
	$etape  = (int) $vue['etape'];
	$etapes = array();
	foreach ( $vue['frise'] as $i => $e ) {
		$etat     = $i < $etape || ( $i === $etape && $i === count( $vue['frise'] ) - 1 ) ? 'faite' : ( $i === $etape ? 'actuelle' : 'a-venir' );
		$etapes[] = array( 't' => $e['t'], 'd' => $e['d'], 'date' => $e['date'], 'etat' => $etat );
	}
	return array(
		'trouve'  => true,
		'numero'  => (string) $vue['num'],
		'statut'  => (string) $vue['statut'],
		'texte'   => (string) $vue['texte'],
		'attente' => (bool) $vue['attente'],
		'etapes'  => $etapes,
		'creneau' => ( $etape >= 0 && $etape < 4 ) ? (string) $vue['creneau'] : '',
	);
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bb/v1',
			'/suivi',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'bb_rest_suivi',
				'permission_callback' => 'bb_aide_suivi_permission',
				'args'                => array(
					'commande' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static fn( $v ) => mb_substr( sanitize_text_field( (string) $v ), 0, 40 ),
					),
					'email'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static fn( $v ) => mb_substr( sanitize_email( (string) $v ), 0, 190 ),
					),
					'turnstile' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}
);

/**
 * Le suivi exige le nonce « wp_rest » de la page (en-tête X-WP-Nonce), y compris pour les visiteurs non connectés.
 *
 * @return true|WP_Error
 */
function bb_aide_suivi_permission( WP_REST_Request $requete ) {
	$nonce = (string) $requete->get_header( 'x_wp_nonce' );
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'bb_nonce', BB_AIDE_SUIVI_EXPIRE, array( 'status' => 403 ) );
	}
	return true;
}

/**
 * POST /wp-json/bb/v1/suivi.
 */
function bb_rest_suivi( WP_REST_Request $requete ): WP_REST_Response {
	$res = bb_aide_suivi_traiter( (string) $requete['commande'], (string) $requete['email'], (string) $requete['turnstile'] );
	$rep = new WP_REST_Response( $res, $res['http'] );
	unset( $res['http'] );
	$rep->set_data( $res );
	$rep->header( 'Cache-Control', 'no-store, private' );
	return $rep;
}

/**
 * Traitement commun (REST et formulaire posté) : limite de débit, Turnstile, champs, recherche.
 *
 * @return array Réponse avec la clé « http » (200, 400 ou 429).
 */
function bb_aide_suivi_traiter( string $numero, string $email, string $turnstile = '' ): array {
	if ( ! bb_limite_debit( 'suivi', BB_AIDE_SUIVI_MAX, BB_AIDE_SUIVI_FENETRE ) ) {
		return array( 'http' => 429, 'trouve' => false, 'code' => 'bb_debit', 'message' => BB_AIDE_SUIVI_TROP );
	}
	if ( function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif() ) {
		$ts = bb_turnstile_verifier( $turnstile, 'suivi' );
		if ( empty( $ts['ok'] ) ) {
			return array( 'http' => 400, 'trouve' => false, 'code' => 'bb_turnstile', 'message' => $ts['message'] );
		}
	}
	if ( '' === trim( $numero ) || '' === trim( $email ) ) {
		return array( 'http' => 400, 'trouve' => false, 'code' => 'bb_champs', 'message' => BB_AIDE_SUIVI_CHAMPS );
	}
	return array( 'http' => 200 ) + bb_aide_suivi_reponse( bb_aide_trouver_commande( $numero, $email ) );
}

/**
 * Repli sans JavaScript : formulaire de suivi posté sur la page. Null si rien n'a été posté.
 */
function bb_aide_suivi_poste(): ?array {
	static $res = false;
	if ( false !== $res ) {
		return $res;
	}
	$res = null;
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['bb_suivi_nonce'] ) ) {
		return $res;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bb_suivi_nonce'] ) ), 'bb_suivi' ) ) {
		$res = array( 'http' => 403, 'trouve' => false, 'code' => 'bb_nonce', 'message' => BB_AIDE_SUIVI_EXPIRE );
		return $res;
	}
	$res = bb_aide_suivi_traiter(
		mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['bb_suivi_commande'] ?? '' ) ) ), 0, 40 ),
		mb_substr( sanitize_email( wp_unslash( (string) ( $_POST['bb_suivi_email'] ?? '' ) ) ), 0, 190 ),
		function_exists( 'bb_turnstile_token_post' ) ? bb_turnstile_token_post() : ''
	);
	return $res;
}

/* Réponse postée : jamais en cache. */
add_action(
	'template_redirect',
	static function () {
		if ( is_page( 'aide' ) && isset( $_POST['bb_suivi_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- vérifié dans bb_aide_suivi_poste().
			nocache_headers();
		}
	}
);

/* ---------------------------------------------------------------------------
 * Chargement, titre, données structurées
 * ------------------------------------------------------------------------- */

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_page( 'aide' ) ) {
			return;
		}
		bb_style( 'aide', 'aide.css', array( 'bb-composants' ) );
		bb_module( 'aide', 'aide.js' );
	}
);

add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		if ( is_page( 'aide' ) ) {
			$parts['title'] = 'Aide, suivi & contact';
		}
		return $parts;
	}
);

/* Classe « ai-js » posée avant l'affichage : les accordéons se replient sans saut de mise en page (sans JS, tout reste lisible). */
add_action(
	'wp_head',
	static function () {
		if ( is_page( 'aide' ) ) {
			wp_print_inline_script_tag( "document.documentElement.classList.add('ai-js');" );
		}
	},
	2
);

/* FAQPage (JSON-LD) : les mêmes questions et réponses que la page. */
add_action(
	'wp_head',
	static function () {
		if ( ! is_page( 'aide' ) ) {
			return;
		}
		$donnees = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => array_map(
				static fn( $f ) => array(
					'@type'          => 'Question',
					'name'           => $f['q'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['r'] ),
				),
				bb_aide_faq()
			),
		);
		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode( $donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}
);
