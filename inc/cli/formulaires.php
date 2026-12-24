<?php
/**
 * WP-CLI : formulaires.
 *
 *   wp bb formulaires reinitialiser [--action=<action>]
 *       Remet à zéro la limite de débit (tous les visiteurs). Sert aux tests (tools/verifier-formulaires.mjs).
 *   wp bb formulaires alertes [--format=<format>]
 *       Liste les inscriptions aux alertes de saison (export).
 *
 * Chargé par inc/formulaires.php quand WP-CLI est actif.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remet à zéro la limite de débit (transitoires bb_debit_*). Renvoie le nombre d'entrées supprimées.
 * Sans cache d'objets persistant, les transitoires sont dans la table des options.
 *
 * @param string $action Préfixe d'action (ex. « formulaire_contact ») ; vide = toutes.
 */
function bb_formulaires_reinitialiser( string $action = '' ): int {
	global $wpdb;
	$motif = 'bb_debit_' . ( $action ? sanitize_key( $action ) . '_' : '' );
	$noms  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( '_transient_' . $motif ) . '%'
		)
	);
	foreach ( $noms as $nom ) {
		delete_transient( substr( $nom, strlen( '_transient_' ) ) );
	}
	return count( $noms );
}

/**
 * Commandes des formulaires.
 */
class BB_CLI_Formulaires {

	/**
	 * Remet à zéro la limite de débit des formulaires (et des autres actions limitées).
	 *
	 * ## OPTIONS
	 *
	 * [--action=<action>]
	 * : Limiter à une action (ex. formulaire_contact).
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb formulaires reinitialiser
	 *
	 * @when after_wp_load
	 *
	 * @param array $args  Arguments.
	 * @param array $assoc Options.
	 */
	public function reinitialiser( array $args, array $assoc ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$n = bb_formulaires_reinitialiser( (string) ( $assoc['action'] ?? '' ) );
		WP_CLI::success( $n . ' compteur(s) de limite de débit supprimé(s).' );
	}

	/**
	 * Liste les inscriptions aux alertes de saison.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : table, csv ou json.
	 * ---
	 * default: table
	 * ---
	 *
	 * @when after_wp_load
	 *
	 * @param array $args  Arguments.
	 * @param array $assoc Options.
	 */
	public function alertes( array $args, array $assoc ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$ids    = get_posts( array( 'post_type' => BB_ALERTES_CPT, 'post_status' => 'private', 'fields' => 'ids', 'posts_per_page' => -1 ) );
		$lignes = array_map(
			static fn( $id ) => array(
				'id'           => $id,
				'email'        => get_post_field( 'post_title', $id, 'raw' ),
				'etat'         => get_post_meta( $id, '_bb_etat', true ),
				'consentement' => get_post_meta( $id, '_bb_consentement', true ),
				'confirme_le'  => get_post_meta( $id, '_bb_confirme_le', true ),
			),
			$ids
		);
		WP_CLI\Utils\format_items( (string) $assoc['format'], $lignes, array( 'id', 'email', 'etat', 'consentement', 'confirme_le' ) );
	}
}

WP_CLI::add_command( 'bb formulaires', 'BB_CLI_Formulaires' );
