<?php
/**
 * Formulaires maison : contact, réclamation, alertes de saison (phase 6).
 *
 * Organisation :
 * - inc/formulaires.php            limite de débit partagée + chargement des modules ci-dessous ;
 * - inc/formulaires/commun.php     validation, traitement commun, points d'accès REST, repli sans JS, e-mails ;
 * - inc/formulaires/contact.php    formulaire de contact (page Contact, variante « aide ») ;
 * - inc/formulaires/reclamation.php réclamation (page Aide), photos jointes ;
 * - inc/formulaires/alertes.php    alertes de saison (pied de page) : stockage, double opt-in, désinscription ;
 * - inc/cli/formulaires.php        commandes WP-CLI « wp bb formulaires … ».
 *
 * Points d'accès : POST /wp-json/bb/v1/formulaire/{contact|reclamation|alertes} (nonce wp_rest en X-WP-Nonce),
 * GET /wp-json/bb/v1/formulaire/jeton (nonce neuf si la page en cache a expiré).
 * Repli sans JavaScript : les mêmes formulaires postent vers admin-post.php (action bb_formulaire).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse IP du visiteur, pour la limite de débit uniquement (jamais stockée en clair).
 */
function bb_ip_hachee(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
}

/**
 * Limite de débit par visiteur (IP hachée) et par action.
 * Renvoie true si l'action est autorisée (et la compte), false si la limite est atteinte.
 *
 * @param string $action  Nom court de l'action (ex. « contact », « suivi »).
 * @param int    $max     Nombre d'essais permis dans la fenêtre.
 * @param int    $fenetre Durée de la fenêtre en secondes.
 */
function bb_limite_debit( string $action, int $max = 5, int $fenetre = HOUR_IN_SECONDS ): bool {
	$cle    = 'bb_debit_' . sanitize_key( $action ) . '_' . bb_ip_hachee();
	$etat   = get_transient( $cle );
	$maint  = time();
	if ( ! is_array( $etat ) || $etat['fin'] <= $maint ) {
		$etat = array( 'n' => 0, 'fin' => $maint + $fenetre );
	}
	if ( $etat['n'] >= $max ) {
		return false;
	}
	++$etat['n'];
	set_transient( $cle, $etat, max( 1, $etat['fin'] - $maint ) );
	return true;
}

require_once BB_DIR . '/inc/formulaires/commun.php';
require_once BB_DIR . '/inc/formulaires/contact.php';
require_once BB_DIR . '/inc/formulaires/reclamation.php';
require_once BB_DIR . '/inc/formulaires/alertes.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once BB_DIR . '/inc/cli/formulaires.php';
}
