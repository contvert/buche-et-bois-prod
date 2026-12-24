<?php
/**
 * Alertes de saison (pied de page) : inscription avec consentement, double opt-in, désinscription signée.
 *
 * Stockage : type de contenu privé « bb_alerte » (titre = e-mail, statut WordPress « private »),
 * visible par les administrateurs dans Outils › Alertes de saison. Méta : _bb_etat (attente|confirme),
 * _bb_consentement (horodatage), _bb_consentement_texte, _bb_source, _bb_confirme_le.
 * Les inscriptions non confirmées sont supprimées après 7 jours (tâche quotidienne).
 * L'outil d'envoi des alertes n'est pas choisi : on stocke seulement. Pour un futur envoi, utiliser
 * bb_alertes_lien_desinscription( $id ) et bb_alertes_entetes( $id ) (List-Unsubscribe, RFC 8058).
 *
 * Liens (base : page Contact, jamais en cache) :
 *   /contact/?alertes=confirmer&a={id}&j={jeton}
 *   /contact/?alertes=desinscrire&a={id}&j={jeton}
 * Le lien affiche un bouton ; l'action n'a lieu qu'en POST (les antivirus de messagerie ouvrent les liens).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_ALERTES_CPT             = 'bb_alerte';
const BB_ALERTES_DELAI_CONFIRMER = 7 * DAY_IN_SECONDS;
const BB_ALERTES_CONSENTEMENT    = "J'accepte de recevoir les alertes de saison par e-mail. Désinscription en un clic.";

add_action(
	'init',
	static function () {
		register_post_type(
			BB_ALERTES_CPT,
			array(
				'labels'              => array(
					'name'          => 'Alertes de saison',
					'singular_name' => 'Inscription aux alertes',
					'menu_name'     => 'Alertes de saison',
					'all_items'     => 'Alertes de saison',
					'edit_item'     => 'Inscription aux alertes',
					'search_items'  => 'Rechercher une adresse',
					'not_found'     => 'Aucune inscription.',
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'tools.php',
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'query_var'           => false,
				'rewrite'             => false,
				'supports'            => array( 'title' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'delete_posts'       => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'create_posts'       => 'do_not_allow',
				),
			)
		);
		if ( ! wp_next_scheduled( 'bb_alertes_purger' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bb_alertes_purger' );
		}
	}
);

/* Colonnes de l'administration. */
add_filter(
	'manage_' . BB_ALERTES_CPT . '_posts_columns',
	static function ( array $colonnes ): array {
		return array(
			'cb'              => $colonnes['cb'] ?? '',
			'title'           => 'E-mail',
			'bb_etat'         => 'État',
			'bb_consentement' => 'Consentement',
			'bb_confirme'     => 'Confirmé le',
		);
	}
);
add_action(
	'manage_' . BB_ALERTES_CPT . '_posts_custom_column',
	static function ( string $colonne, int $id ) {
		switch ( $colonne ) {
			case 'bb_etat':
				echo esc_html( 'confirme' === get_post_meta( $id, '_bb_etat', true ) ? 'Confirmée' : 'En attente de confirmation' );
				break;
			case 'bb_consentement':
				echo esc_html( (string) get_post_meta( $id, '_bb_consentement', true ) );
				break;
			case 'bb_confirme':
				echo esc_html( (string) get_post_meta( $id, '_bb_confirme_le', true ) );
				break;
		}
	},
	10,
	2
);

/**
 * Jeton signé (sans stockage) pour un lien de confirmation ou de désinscription.
 */
function bb_alertes_jeton( string $action, int $id ): string {
	$email = (string) get_post_field( 'post_title', $id, 'raw' );
	return substr( hash_hmac( 'sha256', $action . '|' . $id . '|' . strtolower( $email ), wp_salt( 'auth' ) ), 0, 32 );
}

/**
 * Lien de confirmation ou de désinscription.
 */
function bb_alertes_lien( string $action, int $id ): string {
	return add_query_arg(
		array(
			'alertes' => $action,
			'a'       => $id,
			'j'       => bb_alertes_jeton( $action, $id ),
		),
		bb_url( 'contact' )
	);
}

/**
 * Lien de désinscription signé, à mettre dans chaque alerte envoyée.
 */
function bb_alertes_lien_desinscription( int $id ): string {
	return bb_alertes_lien( 'desinscrire', $id );
}

/**
 * En-têtes de désinscription en un clic (RFC 8058) pour un futur envoi d'alertes.
 *
 * @return string[]
 */
function bb_alertes_entetes( int $id ): array {
	return array(
		'List-Unsubscribe: <' . esc_url_raw( bb_alertes_lien_desinscription( $id ) ) . '>',
		'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
	);
}

/**
 * Inscription existante pour cette adresse (identifiant ou 0).
 */
function bb_alertes_trouver( string $email ): int {
	$ids = get_posts(
		array(
			'post_type'      => BB_ALERTES_CPT,
			'post_status'    => 'private',
			'title'          => $email,
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Validation de l'inscription.
 *
 * @param array $d        Champs envoyés.
 * @param array $fichiers Inutilisé.
 * @return array{erreurs: array, valeurs: array}
 */
function bb_formulaire_alertes_valider( array $d, array $fichiers = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$v = array( 'email' => strtolower( bb_formulaire_texte( $d, 'email' ) ) );
	$e = array();
	bb_formulaire_verifier( $e, 'email', $v['email'], array( 'requis' => true, 'max' => 120, 'email' => true ) );
	if ( ! bb_formulaire_consentement( $d ) ) {
		$e['consentement'] = bb_formulaire_message( 'consentement' );
	}
	$res = array( 'erreurs' => $e, 'valeurs' => $v );
	if ( $e ) {
		$res['message'] = isset( $e['email'] ) ? ( '' === $v['email'] ? 'Indiquez votre adresse e-mail.' : bb_formulaire_message( 'email' ) . '.' ) : 'Cochez la case pour accepter de recevoir les alertes.';
	}
	return $res;
}

/**
 * Enregistrement (en attente) et e-mail de confirmation. Réponse identique que l'adresse soit
 * nouvelle, en attente ou déjà confirmée (aucune information sur les inscrits).
 *
 * @param array $v        Valeurs validées.
 * @param array $fichiers Inutilisé.
 */
function bb_formulaire_alertes_envoyer( array $v, array $fichiers = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$reponse = array(
		'ok'      => true,
		'message' => 'Presque fini : confirmez votre inscription grâce au lien envoyé par e-mail.',
		'donnees' => array(),
	);
	$id = bb_alertes_trouver( $v['email'] );
	if ( $id && 'confirme' === get_post_meta( $id, '_bb_etat', true ) ) {
		return $reponse;
	}
	if ( ! $id ) {
		$id = wp_insert_post(
			array(
				'post_type'   => BB_ALERTES_CPT,
				'post_status' => 'private',
				'post_title'  => $v['email'],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return array( 'ok' => false );
		}
	}
	update_post_meta( $id, '_bb_etat', 'attente' );
	update_post_meta( $id, '_bb_consentement', $v['horodatage'] );
	update_post_meta( $id, '_bb_consentement_texte', BB_ALERTES_CONSENTEMENT );
	update_post_meta( $id, '_bb_source', $v['page'] );

	$lien = bb_alertes_lien( 'confirmer', (int) $id );
	if ( function_exists( 'bb_email_envoyer' ) ) {
		$ok = bb_email_envoyer(
			$v['email'],
			'Confirmez votre inscription aux alertes de saison — ' . bb_contact( 'raison_sociale' ),
			array(
				'titre'        => 'Confirmez votre inscription',
				'surtitre'     => 'Alertes de saison',
				'preheader'    => 'Un clic pour confirmer la réception des alertes de saison.',
				'contenu_html' => '<p style="margin:0 0 16px;">Bonjour,</p>'
					. '<p style="margin:0 0 16px;">Pour recevoir les alertes de saison et arrivages de <strong>' . esc_html( bb_contact( 'raison_sociale' ) ) . '</strong>, confirmez votre adresse e-mail en cliquant ci-dessous.</p>'
					. '<p style="margin:0;color:#3B2418;font-size:13px;">Vous n’êtes pas à l’origine de cette demande ? Ignorez ce message : sans confirmation, votre adresse sera automatiquement supprimée sous 7 jours.</p>',
				'cta'          => array(
					'label' => 'Confirmer mon inscription',
					'url'   => $lien,
				),
				'cta_secours'  => $lien,
			)
		);
	} else {
		$ok = bb_formulaire_mail(
			$v['email'],
			'Confirmez votre inscription aux alertes de saison — ' . bb_contact( 'raison_sociale' ),
			"Bonjour,\n\nPour recevoir les alertes de saison de " . bb_contact( 'raison_sociale' ) . ", confirmez votre adresse :\n" . $lien . "\n\nVous n'êtes pas à l'origine de cette demande ? Ignorez ce message : sans confirmation, votre adresse sera supprimée sous 7 jours."
		);
	}
	return $ok ? $reponse : array( 'ok' => false );
}

/**
 * Suppression des inscriptions non confirmées depuis plus de 7 jours.
 */
function bb_alertes_purger(): int {
	$ids = get_posts(
		array(
			'post_type'      => BB_ALERTES_CPT,
			'post_status'    => 'private',
			'fields'         => 'ids',
			'posts_per_page' => 200,
			'no_found_rows'  => true,
			'meta_key'       => '_bb_etat', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 'attente', // phpcs:ignore WordPress.DB.SlowDBQuery
			'date_query'     => array( array( 'before' => gmdate( 'Y-m-d H:i:s', time() - BB_ALERTES_DELAI_CONFIRMER ), 'column' => 'post_date_gmt' ) ),
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}
	return count( $ids );
}
add_action( 'bb_alertes_purger', 'bb_alertes_purger' );

/**
 * Lien reçu par e-mail : vérification, puis action en POST. Rendu dans la page Contact.
 *
 * @return array{action:string, etat:string, id:int, jeton:string}|null
 */
function bb_alertes_demande(): ?array {
	static $demande = false;
	if ( false !== $demande ) {
		return $demande;
	}
	$demande = null;
	// phpcs:disable WordPress.Security.NonceVerification -- lien signé par jeton HMAC (URL à capacité).
	$action = isset( $_GET['alertes'] ) ? sanitize_key( wp_unslash( $_GET['alertes'] ) ) : '';
	if ( ! in_array( $action, array( 'confirmer', 'desinscrire' ), true ) ) {
		return null;
	}
	$id    = isset( $_GET['a'] ) ? absint( $_GET['a'] ) : 0;
	$jeton = isset( $_GET['j'] ) ? preg_replace( '/[^a-f0-9]/', '', (string) wp_unslash( $_GET['j'] ) ) : '';
	$post  = $id ? get_post( $id ) : null;
	$etat  = 'invalide';
	if ( $post && BB_ALERTES_CPT === $post->post_type && hash_equals( bb_alertes_jeton( $action, $id ), (string) $jeton ) ) {
		$etat = 'question';
		if ( 'confirmer' === $action && strtotime( $post->post_date_gmt . ' UTC' ) < time() - BB_ALERTES_DELAI_CONFIRMER && 'confirme' !== get_post_meta( $id, '_bb_etat', true ) ) {
			$etat = 'invalide';
		} elseif ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( 'confirmer' === $action ) {
				if ( 'confirme' !== get_post_meta( $id, '_bb_etat', true ) ) {
					update_post_meta( $id, '_bb_etat', 'confirme' );
					update_post_meta( $id, '_bb_confirme_le', bb_formulaire_horodatage() );
				}
				$etat = 'confirme';
			} else {
				wp_delete_post( $id, true );
				$etat = 'desinscrit';
			}
		}
	} elseif ( 'desinscrire' === $action && 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && ! $post ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$etat = 'desinscrit'; // Déjà supprimée : le résultat est le même pour la personne.
	}
	// phpcs:enable
	$demande = array( 'action' => $action, 'etat' => $etat, 'id' => $id, 'jeton' => (string) $jeton );
	return $demande;
}

/* Traitement avant tout affichage, page jamais en cache ni indexée. */
add_action(
	'template_redirect',
	static function () {
		if ( ! is_page( BB_PAGES['contact'] ) || ! bb_alertes_demande() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_filter( 'document_title_parts', static fn( $t ) => array_merge( $t, array( 'title' => 'Alertes de saison' ) ) );
		// Désinscription en un clic par le client de messagerie (RFC 8058) : réponse courte, sans page.
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['List-Unsubscribe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			status_header( 'invalide' === bb_alertes_demande()['etat'] ? 400 : 200 );
			exit;
		}
	},
	5
);
