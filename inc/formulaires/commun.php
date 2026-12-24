<?php
/**
 * Formulaires : socle commun (validation, traitement, REST, repli sans JS, e-mails, ressources).
 *
 * Chaque type de formulaire fournit deux fonctions :
 *   bb_formulaire_{type}_valider( array $d, array $fichiers ): array{erreurs: array, valeurs: array}
 *   bb_formulaire_{type}_envoyer( array $valeurs, array $fichiers ): array{ok: bool, message?: string, donnees?: array}
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Types de formulaires acceptés. */
const BB_FORMULAIRES = array( 'contact', 'reclamation', 'alertes' );

/** Essais par heure, par visiteur et par formulaire (au-delà : HTTP 429). */
const BB_FORMULAIRE_DEBIT = 10;

/** Ancre de retour après un envoi sans JavaScript. */
const BB_FORMULAIRE_ANCRES = array(
	'contact'     => 'formulaire',
	'reclamation' => 'reclamation',
	'alertes'     => 'bb-alertes',
);

/**
 * Messages communs (mêmes textes côté serveur et côté navigateur).
 */
function bb_formulaire_message( string $cle ): string {
	$tel      = bb_contact( 'telephone_affiche' );
	$messages = array(
		'requis'       => 'Champ requis',
		'email'        => 'Adresse e-mail invalide',
		'long'         => 'Texte trop long',
		'consentement' => 'Accord requis pour envoyer',
		'resume'       => 'Merci de compléter les champs signalés.',
		'limite'       => 'Trop de demandes en peu de temps. Réessayez dans une heure, ou appelez le ' . $tel . '.',
		'nonce'        => 'La page a expiré. Rechargez-la, puis renvoyez le formulaire.',
		'envoi'        => "L'envoi a échoué. Réessayez dans un instant, ou appelez le " . $tel . '.',
		'reseau'       => "Connexion impossible. Vérifiez votre réseau, ou appelez le " . $tel . '.',
		'envoi_cours'  => 'Envoi en cours…',
	);
	return $messages[ $cle ] ?? '';
}

/**
 * Texte d'un champ, nettoyé (une ligne ou plusieurs).
 */
function bb_formulaire_texte( array $d, string $cle, bool $multiligne = false ): string {
	$v = isset( $d[ $cle ] ) && is_scalar( $d[ $cle ] ) ? (string) $d[ $cle ] : '';
	return trim( $multiligne ? sanitize_textarea_field( $v ) : sanitize_text_field( $v ) );
}

/**
 * Vérifie un champ texte : obligatoire, longueur, motif. Ajoute l'erreur éventuelle.
 *
 * @param array  $erreurs Erreurs par champ (modifié).
 * @param string $cle     Nom du champ.
 * @param string $valeur  Valeur nettoyée.
 * @param array  $regles  requis (bool), max (int), motif (regex), message (string).
 */
function bb_formulaire_verifier( array &$erreurs, string $cle, string $valeur, array $regles ): void {
	if ( '' === $valeur ) {
		if ( ! empty( $regles['requis'] ) ) {
			$erreurs[ $cle ] = bb_formulaire_message( 'requis' );
		}
		return;
	}
	if ( ! empty( $regles['max'] ) && mb_strlen( $valeur ) > (int) $regles['max'] ) {
		$erreurs[ $cle ] = bb_formulaire_message( 'long' ) . ' (' . (int) $regles['max'] . ' caractères maximum)';
		return;
	}
	if ( ! empty( $regles['email'] ) && ! is_email( $valeur ) ) {
		$erreurs[ $cle ] = bb_formulaire_message( 'email' );
		return;
	}
	if ( ! empty( $regles['motif'] ) && ! preg_match( $regles['motif'], $valeur ) ) {
		$erreurs[ $cle ] = $regles['message'] ?? bb_formulaire_message( 'requis' );
	}
}

/**
 * Case de consentement RGPD cochée (valeur « 1 »).
 */
function bb_formulaire_consentement( array $d ): bool {
	return isset( $d['consentement'] ) && '1' === (string) $d['consentement'];
}

/**
 * Pot de miel : champ invisible que seuls les robots remplissent.
 */
function bb_formulaire_pot_de_miel( array $d ): bool {
	return isset( $d['bb_pm'] ) && '' !== trim( (string) $d['bb_pm'] );
}

/**
 * Horodatage lisible du consentement (fuseau du site).
 */
function bb_formulaire_horodatage(): string {
	return wp_date( 'd/m/Y \à H:i:s' ) . ' (' . wp_timezone_string() . ')';
}

/**
 * Nom utilisable dans un en-tête d'e-mail (sans retour à la ligne ni caractère spécial).
 */
function bb_formulaire_nom_entete( string $nom ): string {
	return trim( (string) preg_replace( '/[\r\n<>",;:\\\\]+/', ' ', $nom ) );
}

/**
 * Page d'origine (même site uniquement), pour l'e-mail interne.
 */
function bb_formulaire_page_origine( array $d ): string {
	$url = isset( $d['bb_retour_url'] ) && is_scalar( $d['bb_retour_url'] ) ? esc_url_raw( (string) $d['bb_retour_url'] ) : '';
	return $url ? (string) wp_validate_redirect( $url, '' ) : '';
}

/**
 * Envoi d'un e-mail HTML unifié (gabarit Buche & bois).
 *
 * @param string $a       Destinataire.
 * @param string $objet   Objet.
 * @param string $corps   Corps en texte structuré.
 * @param array  $entetes En-têtes supplémentaires.
 * @param array  $pj      Pièces jointes (chemins).
 */
function bb_formulaire_mail( string $a, string $objet, string $corps, array $entetes = array(), array $pj = array() ): bool {
	if ( function_exists( 'bb_email_envoyer' ) ) {
		$surtitre = bb_contact( 'raison_sociale' );
		if ( false !== stripos( $objet, 'virement' ) ) {
			$surtitre = 'Paiement · Virement SEPA';
		} elseif ( false !== stripos( $objet, 'réclamation' ) || false !== stripos( $objet, 'reclamation' ) ) {
			$surtitre = 'Service client · Réclamation';
		} elseif ( false !== stripos( $objet, 'alerte' ) ) {
			$surtitre = 'Alertes de saison';
		} elseif ( false !== stripos( $objet, 'contact' ) || false !== stripos( $objet, 'demande' ) ) {
			$surtitre = 'Formulaire de contact';
		}
		return bb_email_envoyer(
			$a,
			$objet,
			array(
				'titre'        => wp_specialchars_decode( $objet, ENT_QUOTES ),
				'surtitre'     => $surtitre,
				'contenu_html' => bb_email_texte_en_html( $corps ),
			),
			$entetes,
			$pj
		);
	}
	$entetes[] = 'Content-Type: text/plain; charset=UTF-8';
	$signature = "\n\n— " . bb_contact( 'raison_sociale' ) . "\n" . bb_contact( 'adresse' ) . ' · ' . bb_contact( 'telephone_affiche' ) . "\n" . bb_contact( 'site' );
	return (bool) wp_mail( $a, wp_specialchars_decode( $objet, ENT_QUOTES ), $corps . $signature, $entetes, $pj );
}

/**
 * Corps « clé : valeur » d'un e-mail interne.
 *
 * @param array<string, string> $lignes Libellé → valeur.
 */
function bb_formulaire_lignes( array $lignes ): string {
	$sortie = '';
	foreach ( $lignes as $libelle => $valeur ) {
		if ( '' === (string) $valeur ) {
			continue;
		}
		$sortie .= false !== strpos( (string) $valeur, "\n" ) ? "\n$libelle :\n$valeur\n\n" : "$libelle : $valeur\n";
	}
	return $sortie;
}

/**
 * Traitement commun : limite de débit, pot de miel, validation, envoi.
 * Le nonce est vérifié avant (permission REST ou repli admin-post).
 *
 * @param string $type     contact, reclamation ou alertes.
 * @param array  $d        Champs envoyés (déjà sans barres obliques).
 * @param array  $fichiers Fichiers envoyés, au format $_FILES.
 * @return array{statut:int, corps:array, valeurs:array}
 */
function bb_formulaire_traiter( string $type, array $d, array $fichiers = array() ): array {
	if ( ! in_array( $type, BB_FORMULAIRES, true ) ) {
		return array( 'statut' => 404, 'corps' => array( 'ok' => false, 'code' => 'bb_inconnu', 'message' => 'Formulaire inconnu.' ), 'valeurs' => array() );
	}
	if ( ! bb_limite_debit( 'formulaire_' . $type, BB_FORMULAIRE_DEBIT, HOUR_IN_SECONDS ) ) {
		return array( 'statut' => 429, 'corps' => array( 'ok' => false, 'code' => 'bb_limite', 'message' => bb_formulaire_message( 'limite' ) ), 'valeurs' => array() );
	}
	$valider = 'bb_formulaire_' . $type . '_valider';
	$envoyer = 'bb_formulaire_' . $type . '_envoyer';
	$verif   = $valider( $d, $fichiers );

	// Robot : réponse identique à un succès, mais rien n'est envoyé ni stocké.
	if ( bb_formulaire_pot_de_miel( $d ) ) {
		return array( 'statut' => 200, 'corps' => array( 'ok' => true, 'message' => 'Merci.', 'donnees' => array() ), 'valeurs' => array() );
	}
	if ( function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif() ) {
		$ts_jeton = isset( $d['cf-turnstile-response'] ) && is_scalar( $d['cf-turnstile-response'] ) ? (string) $d['cf-turnstile-response'] : '';
		$ts       = bb_turnstile_verifier( $ts_jeton, $type );
		if ( empty( $ts['ok'] ) ) {
			return array(
				'statut'  => 400,
				'corps'   => array( 'ok' => false, 'code' => 'bb_turnstile', 'message' => $ts['message'] ),
				'valeurs' => $verif['valeurs'],
			);
		}
	}
	if ( $verif['erreurs'] ) {
		return array(
			'statut'  => 400,
			'corps'   => array( 'ok' => false, 'code' => 'bb_invalide', 'message' => $verif['message'] ?? bb_formulaire_message( 'resume' ), 'erreurs' => $verif['erreurs'] ),
			'valeurs' => $verif['valeurs'],
		);
	}
	$verif['valeurs']['page']        = bb_formulaire_page_origine( $d );
	$verif['valeurs']['horodatage']  = bb_formulaire_horodatage();
	$resultat                        = $envoyer( $verif['valeurs'], $fichiers );
	if ( empty( $resultat['ok'] ) ) {
		return array( 'statut' => 503, 'corps' => array( 'ok' => false, 'code' => 'bb_envoi', 'message' => bb_formulaire_message( 'envoi' ) ), 'valeurs' => $verif['valeurs'] );
	}
	return array(
		'statut'  => 200,
		'corps'   => array( 'ok' => true, 'message' => $resultat['message'] ?? 'Merci.', 'donnees' => $resultat['donnees'] ?? array() ),
		'valeurs' => $verif['valeurs'],
	);
}

/* ---------------------------------------------------------------------------
 * Points d'accès REST
 * ------------------------------------------------------------------------- */

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bb/v1',
			'/formulaire/(?P<type>contact|reclamation|alertes)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'bb_formulaire_rest',
				'permission_callback' => 'bb_formulaire_rest_permission',
			)
		);
		// Jeton de formulaire dédié et rafraîchissable (page en cache, même origine uniquement).
		register_rest_route(
			'bb/v1',
			'/formulaire/jeton',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => static function () {
					$r = new WP_REST_Response( array( 'nonce' => wp_create_nonce( 'bb_formulaire_public' ) ) );
					$r->header( 'Cache-Control', 'no-store, max-age=0' );
					return $r;
				},
				'permission_callback' => static function ( WP_REST_Request $requete ) {
					if ( ! bb_rest_est_meme_origine( $requete ) ) {
						return new WP_Error( 'bb_origine', 'Origine non autorisée.', array( 'status' => 403 ) );
					}
					if ( ! bb_limite_debit( 'formulaire_jeton', 30, HOUR_IN_SECONDS ) ) {
						return new WP_Error( 'bb_limite', bb_formulaire_message( 'limite' ), array( 'status' => 429 ) );
					}
					return true;
				},
			)
		);
	}
);

/**
 * Normalise une URL (scheme://host[:port]) pour comparer l'origine au site courant.
 */
function bb_rest_normaliser_origine( string $url ): ?array {
	$p = wp_parse_url( $url );
	if ( ! is_array( $p ) || empty( $p['scheme'] ) || empty( $p['host'] ) ) {
		return null;
	}
	$scheme = strtolower( (string) $p['scheme'] );
	$host   = strtolower( (string) $p['host'] );
	$port   = isset( $p['port'] ) ? (int) $p['port'] : ( 'https' === $scheme ? 443 : ( 'http' === $scheme ? 80 : 0 ) );
	return array( 'scheme' => $scheme, 'host' => $host, 'port' => $port );
}

/**
 * Refuse les requêtes cross-site / cross-origin signalées par Origin ou Sec-Fetch-Site.
 */
function bb_rest_est_meme_origine( WP_REST_Request $requete ): bool {
	$sec_fetch = strtolower( trim( (string) $requete->get_header( 'sec_fetch_site' ) ) );
	if ( '' !== $sec_fetch && ! in_array( $sec_fetch, array( 'same-origin', 'same-site', 'none' ), true ) ) {
		if ( function_exists( 'bb_sec_journaliser' ) ) {
			bb_sec_journaliser( 'rest_cross_origin', array( 'route' => $requete->get_route() ) );
		}
		return false;
	}
	$origin = trim( (string) $requete->get_header( 'origin' ) );
	if ( '' !== $origin ) {
		$orig = bb_rest_normaliser_origine( $origin );
		$site = bb_rest_normaliser_origine( home_url( '/' ) );
		if ( ! $orig || ! $site || $orig !== $site ) {
			if ( function_exists( 'bb_sec_journaliser' ) ) {
				bb_sec_journaliser( 'rest_cross_origin', array( 'route' => $requete->get_route() ) );
			}
			return false;
		}
	}
	return true;
}

/* Supprimer les en-têtes CORS permissifs du cœur WP sur les routes `/bb/v1/*` dès que l'origine diffère. */
add_filter(
	'rest_pre_serve_request',
	static function ( $served, $result, WP_REST_Request $request ) {
		if ( 0 === strpos( $request->get_route(), '/bb/v1/' ) && '' !== (string) $request->get_header( 'origin' ) && ! bb_rest_est_meme_origine( $request ) && ! headers_sent() ) {
			header_remove( 'Access-Control-Allow-Origin' );
			header_remove( 'Access-Control-Allow-Credentials' );
		}
		return $served;
	},
	15,
	3
);

/**
 * Permission : même origine + en-tête dédié « X-BB-Form-Nonce » vérifié sur l'action « bb_formulaire_public ».
 *
 * @return true|WP_Error
 */
function bb_formulaire_rest_permission( WP_REST_Request $requete ) {
	if ( ! bb_rest_est_meme_origine( $requete ) ) {
		return new WP_Error( 'bb_origine', 'Origine non autorisée.', array( 'status' => 403 ) );
	}
	$nonce = (string) $requete->get_header( 'X-BB-Form-Nonce' );
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'bb_formulaire_public' ) ) {
		return new WP_Error( 'bb_nonce', bb_formulaire_message( 'nonce' ), array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Réception REST (JSON ou multipart pour les photos).
 */
function bb_formulaire_rest( WP_REST_Request $requete ): WP_REST_Response {
	$d = $requete->get_body_params();
	if ( ! $d ) {
		$d = (array) $requete->get_json_params();
	}
	$res     = bb_formulaire_traiter( (string) $requete['type'], is_array( $d ) ? $d : array(), (array) $requete->get_file_params() );
	$reponse = new WP_REST_Response( $res['corps'], $res['statut'] );
	$reponse->header( 'Cache-Control', 'no-store, max-age=0' );
	return $reponse;
}

/* ---------------------------------------------------------------------------
 * Repli sans JavaScript : route publique (sans exposer /wp-admin) → traitement → redirection
 * ------------------------------------------------------------------------- */

/**
 * URL d'action publique du formulaire (aucun lien `/wp-admin/admin-post.php` exposé en front).
 */
function bb_formulaire_action_url( string $type ): string {
	return 'reclamation' === $type ? bb_url( 'aide' ) : bb_url( 'contact' );
}

add_action(
	'template_redirect',
	static function () {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || is_admin() ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- vérifié dans bb_formulaire_admin_post().
		if ( 'bb_formulaire' !== sanitize_key( (string) wp_unslash( $_POST['action'] ?? '' ) ) ) {
			return;
		}
		bb_formulaire_admin_post();
	},
	4
);

add_action( 'admin_post_nopriv_bb_formulaire', 'bb_formulaire_admin_post' );
add_action( 'admin_post_bb_formulaire', 'bb_formulaire_admin_post' );

/**
 * Envoi classique (sans JS). Le résultat est gardé 10 minutes dans un transitoire à clé aléatoire,
 * lu une seule fois par le gabarit au retour.
 */
function bb_formulaire_admin_post(): void {
	$d    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce vérifié ci-dessous.
	$type = isset( $d['bb_type'] ) ? sanitize_key( (string) $d['bb_type'] ) : '';
	if ( ! in_array( $type, BB_FORMULAIRES, true ) ) {
		wp_die( esc_html( 'Formulaire inconnu.' ), '', array( 'response' => 400 ) );
	}
	$retour = bb_formulaire_page_origine( $d );
	$retour = remove_query_arg( array( 'bb_formulaire', 'bb_retour', 'bb_err', 'alertes', 'a', 'j' ), $retour ? $retour : home_url( '/' ) );

	$jeton = isset( $d['bb_jeton'] ) ? sanitize_text_field( (string) $d['bb_jeton'] ) : '';
	if ( ! wp_verify_nonce( $jeton, 'bb_formulaire_' . $type ) ) {
		wp_safe_redirect( add_query_arg( array( 'bb_formulaire' => $type, 'bb_err' => 'nonce' ), $retour ) . '#' . BB_FORMULAIRE_ANCRES[ $type ] );
		exit;
	}
	$res = bb_formulaire_traiter( $type, $d, $_FILES ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- fichiers contrôlés par le validateur.
	if ( 429 === (int) $res['statut'] ) {
		wp_safe_redirect( add_query_arg( array( 'bb_formulaire' => $type, 'bb_err' => 'limite' ), $retour ) . '#' . BB_FORMULAIRE_ANCRES[ $type ] );
		exit;
	}
	$cle = wp_generate_password( 20, false );
	set_transient(
		'bb_retour_' . $cle,
		array(
			'type'    => $type,
			'statut'  => $res['statut'],
			'corps'   => $res['corps'],
			'valeurs' => $res['valeurs'],
		),
		10 * MINUTE_IN_SECONDS
	);
	wp_safe_redirect( add_query_arg( array( 'bb_formulaire' => $type, 'bb_retour' => $cle ), $retour ) . '#' . BB_FORMULAIRE_ANCRES[ $type ] );
	exit;
}

/**
 * Résultat d'un envoi sans JS pour ce formulaire (null si aucun).
 *
 * @return array{statut:int, corps:array, valeurs:array}|null
 */
function bb_formulaire_retour( string $type ): ?array {
	static $cache = array();
	if ( array_key_exists( $type, $cache ) ) {
		return $cache[ $type ];
	}
	$cache[ $type ] = null;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture d'un résultat, aucune action.
	$qui = isset( $_GET['bb_formulaire'] ) ? sanitize_key( wp_unslash( $_GET['bb_formulaire'] ) ) : '';
	$err = isset( $_GET['bb_err'] ) ? sanitize_key( wp_unslash( $_GET['bb_err'] ) ) : '';
	if ( $qui === $type && in_array( $err, array( 'nonce', 'limite' ), true ) ) {
		$cache[ $type ] = array(
			'type'    => $type,
			'statut'  => 'nonce' === $err ? 403 : 429,
			'corps'   => array( 'ok' => false, 'code' => 'bb_' . $err, 'message' => bb_formulaire_message( $err ) ),
			'valeurs' => array(),
		);
		return $cache[ $type ];
	}
	$cle = isset( $_GET['bb_retour'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['bb_retour'] ) ) : '';
	// phpcs:enable
	if ( $cle && $qui === $type ) {
		$r = get_transient( 'bb_retour_' . $cle );
		if ( is_array( $r ) && ( $r['type'] ?? '' ) === $type ) {
			delete_transient( 'bb_retour_' . $cle );
			$cache[ $type ] = $r;
		}
	}
	return $cache[ $type ];
}

/* Page de retour : jamais en cache (elle peut afficher un prénom ou un e-mail). */
add_action(
	'template_redirect',
	static function () {
		if ( isset( $_GET['bb_retour'] ) || isset( $_GET['bb_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	},
	1
);

/**
 * Valeur à réafficher dans un champ après un envoi sans JS (ou valeur par défaut).
 *
 * @param array|null $retour Résultat de bb_formulaire_retour().
 */
function bb_formulaire_valeur( ?array $retour, string $cle, string $defaut = '' ): string {
	if ( $retour && 200 !== (int) $retour['statut'] && isset( $retour['valeurs'][ $cle ] ) && is_scalar( $retour['valeurs'][ $cle ] ) ) {
		return (string) $retour['valeurs'][ $cle ];
	}
	return $defaut;
}

/**
 * Erreur d'un champ après un envoi sans JS.
 *
 * @param array|null $retour Résultat de bb_formulaire_retour().
 */
function bb_formulaire_erreur( ?array $retour, string $cle ): string {
	return $retour && isset( $retour['corps']['erreurs'][ $cle ] ) ? (string) $retour['corps']['erreurs'][ $cle ] : '';
}

/**
 * Attributs ARIA d'un champ (état d'erreur, message associé).
 *
 * @param array|null $retour Résultat de bb_formulaire_retour().
 */
function bb_formulaire_aria( ?array $retour, string $cle, string $id ): string {
	$attr = ' aria-describedby="' . esc_attr( $id . '-err' ) . '"';
	if ( bb_formulaire_erreur( $retour, $cle ) ) {
		$attr .= ' aria-invalid="true"';
	}
	return $attr;
}

/**
 * Message d'erreur d'un champ (vide et masqué tant qu'il n'y a pas d'erreur).
 *
 * @param array|null $retour Résultat de bb_formulaire_retour().
 */
function bb_formulaire_message_champ( ?array $retour, string $cle, string $id ): void {
	$m = bb_formulaire_erreur( $retour, $cle );
	printf(
		'<span class="fo-champ__erreur" id="%1$s-err" data-bb-erreur="%2$s"%3$s>%4$s</span>',
		esc_attr( $id ),
		esc_attr( $cle ),
		$m ? '' : ' hidden',
		esc_html( $m )
	);
}

/**
 * Champs cachés communs : action admin-post, type, nonce de formulaire, page de retour, pot de miel.
 */
function bb_formulaire_champs_caches( string $type ): void {
	global $wp;
	$ici = home_url( '/' . ( ! empty( $wp->request ) ? trailingslashit( $wp->request ) : '' ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- conserve ?produit / ?sujet dans l'URL de retour.
	$garder = array_intersect_key( wp_unslash( $_GET ), array_flip( array( 'produit', 'sujet' ) ) );
	if ( $garder ) {
		$ici = add_query_arg( array_map( 'sanitize_key', $garder ), $ici );
	}
	?>
	<input type="hidden" name="action" value="bb_formulaire">
	<input type="hidden" name="bb_type" value="<?php echo esc_attr( $type ); ?>">
	<input type="hidden" name="bb_retour_url" value="<?php echo esc_url( $ici ); ?>">
	<?php wp_nonce_field( 'bb_formulaire_' . $type, 'bb_jeton', false ); ?>
	<div class="fo-pm" aria-hidden="true">
		<label for="<?php echo esc_attr( 'fo-pm-' . $type ); ?>">Ne pas remplir ce champ</label>
		<input type="text" id="<?php echo esc_attr( 'fo-pm-' . $type ); ?>" name="bb_pm" value="" tabindex="-1" autocomplete="off">
	</div>
	<?php
}

/**
 * Message général (résumé d'erreurs en givre) d'un formulaire.
 *
 * @param array|null $retour  Résultat de bb_formulaire_retour().
 * @param string     $classes Classes supplémentaires.
 */
function bb_formulaire_resume( ?array $retour, string $classes = '' ): void {
	$m = ( $retour && 200 !== (int) $retour['statut'] ) ? (string) ( $retour['corps']['message'] ?? '' ) : '';
	printf(
		'<div class="fo-resume bb-givre %1$s" role="alert" data-bb-resume%2$s>%3$s</div>',
		esc_attr( $classes ),
		$m ? '' : ' hidden',
		esc_html( $m )
	);
}

/**
 * Champ de formulaire : libellé, saisie (input ou textarea), message d'erreur en givre.
 *
 * @param array      $c      id, cle, libelle, type, autocomplete, inputmode, requis, max, motif,
 *                           motif_message, placeholder, valeur, classe, textarea, attributs.
 * @param array|null $retour Résultat de bb_formulaire_retour().
 */
function bb_formulaire_champ( array $c, ?array $retour ): void {
	$c = wp_parse_args(
		$c,
		array(
			'type'          => 'text',
			'autocomplete'  => '',
			'inputmode'     => '',
			'requis'        => false,
			'max'           => 0,
			'motif'         => '',
			'motif_message' => '',
			'placeholder'   => '',
			'valeur'        => '',
			'classe'        => '',
			'textarea'      => false,
			'attributs'     => '',
		)
	);
	$valeur = bb_formulaire_valeur( $retour, $c['cle'], (string) $c['valeur'] );
	$attr   = ' id="' . esc_attr( $c['id'] ) . '" name="' . esc_attr( $c['cle'] ) . '"';
	$attr  .= $c['autocomplete'] ? ' autocomplete="' . esc_attr( $c['autocomplete'] ) . '"' : '';
	$attr  .= $c['inputmode'] ? ' inputmode="' . esc_attr( $c['inputmode'] ) . '"' : '';
	$attr  .= $c['requis'] ? ' required' : '';
	$attr  .= $c['max'] ? ' maxlength="' . (int) $c['max'] . '"' : '';
	$attr  .= $c['motif'] ? ' pattern="' . esc_attr( $c['motif'] ) . '" data-bb-motif="' . esc_attr( $c['motif_message'] ) . '"' : '';
	$attr  .= $c['placeholder'] ? ' placeholder="' . esc_attr( $c['placeholder'] ) . '"' : '';
	$attr  .= bb_formulaire_aria( $retour, $c['cle'], $c['id'] );
	$attr  .= $c['attributs'] ? ' ' . $c['attributs'] : '';
	echo '<div class="fo-champ ' . esc_attr( $c['classe'] ) . '">';
	echo '<label for="' . esc_attr( $c['id'] ) . '">' . esc_html( $c['libelle'] ) . '</label>';
	if ( $c['textarea'] ) {
		echo '<textarea' . $attr . '>' . esc_textarea( $valeur ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributs échappés ci-dessus.
	} else {
		echo '<input type="' . esc_attr( $c['type'] ) . '"' . $attr . ' value="' . esc_attr( $valeur ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributs échappés ci-dessus.
	}
	bb_formulaire_message_champ( $retour, $c['cle'], $c['id'] );
	echo '</div>';
}

/**
 * Case de consentement RGPD (obligatoire).
 *
 * @param string     $id     Identifiant du champ.
 * @param string     $texte  Texte avant le lien.
 * @param array|null $retour Résultat de bb_formulaire_retour().
 * @param string     $classe Classe supplémentaire.
 */
function bb_formulaire_case_accord( string $id, string $texte, ?array $retour, string $classe = '' ): void {
	// Après un refus serveur (sans JS), la case reste cochée si elle l'était.
	$coche = $retour && 400 === (int) $retour['statut'] && ! bb_formulaire_erreur( $retour, 'consentement' );
	?>
	<div class="fo-accord-bloc <?php echo esc_attr( $classe ); ?>">
		<label class="fo-accord" for="<?php echo esc_attr( $id ); ?>">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="consentement" value="1" required<?php echo bb_formulaire_aria( $retour, 'consentement', $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php checked( $coche ); ?>>
			<span><?php echo esc_html( $texte ); ?> <a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>">Politique de confidentialité</a></span>
		</label>
		<?php bb_formulaire_message_champ( $retour, 'consentement', $id ); ?>
	</div>
	<?php
}

/**
 * Bouton d'envoi : état « chargement en cernes » ajouté par le script.
 *
 * @param string $texte  Libellé.
 * @param string $classe Classes.
 */
function bb_formulaire_bouton( string $texte, string $classe ): void {
	printf(
		'<button type="submit" class="fo-envoyer %1$s" data-bb-envoyer><span class="fo-envoyer__texte">%2$s</span><span class="bb-cernes fo-envoyer__cernes" aria-hidden="true" hidden></span></button><span class="bb-sr" aria-live="polite" data-bb-annonce></span>',
		esc_attr( $classe ),
		esc_html( $texte )
	);
}

/* ---------------------------------------------------------------------------
 * Ressources (CSS + module JS)
 * ------------------------------------------------------------------------- */

/**
 * Charge les styles et le script des formulaires de contact et de réclamation.
 * Appelée automatiquement sur les pages Contact et Aide, et par les gabarits au moment du rendu
 * (sur une autre page, la feuille est alors imprimée en pied de page).
 */
function bb_formulaire_assets(): void {
	bb_style( 'formulaires', 'formulaires.css', array( 'bb-composants' ) );
	bb_module( 'formulaires', 'formulaires.js' );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		// Alertes de saison : formulaire du pied de page, sur toutes les pages (fichiers légers).
		bb_style( 'formulaire-alertes', 'formulaire-alertes.css', array( 'bb-pied' ) );
		bb_module( 'formulaire-alertes', 'formulaire-alertes.js' );
		if ( is_page( array( 'contact', 'aide' ) ) ) {
			bb_formulaire_assets();
		}
	}
);
