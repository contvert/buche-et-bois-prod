<?php
/**
 * WP-CLI : suivi des commandes.
 *
 *   wp bb commande suivi <id>   Fait passer la commande par les 5 étapes et liste les e-mails envoyés
 *                               (interceptés : rien ne part réellement). Pour tester statuts et e-mails.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes de suivi.
 */
class BB_CLI_Commande {

	/**
	 * Simule le suivi complet d'une commande (Confirmée → Livrée) et liste les e-mails client.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Numéro de la commande.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb commande suivi 70
	 *
	 * @when after_wp_load
	 */
	public function suivi( array $args ): void {
		$commande = wc_get_order( (int) $args[0] );
		if ( ! $commande ) {
			WP_CLI::error( 'Commande introuvable.' );
		}
		$envois = array();
		add_filter(
			'pre_wp_mail',
			static function ( $retour, $mail ) use ( &$envois ) {
				$envois[] = array( 'à' => is_array( $mail['to'] ) ? implode( ', ', $mail['to'] ) : $mail['to'], 'objet' => $mail['subject'] );
				return true; // intercepté : aucun envoi réel
			},
			10,
			2
		);
		WP_CLI::log( 'Statut de départ : ' . wc_get_order_status_name( $commande->get_status() ) );
		$lignes = array();
		foreach ( bb_etapes_suivi() as list( $statut, $libelle ) ) {
			$avant = count( $envois );
			$commande->update_status( $statut );
			$commande = wc_get_order( $commande->get_id() );
			$nouveaux = array_slice( $envois, $avant );
			$lignes[] = array(
				'étape'   => bb_etape_commande( $commande ) + 1,
				'statut'  => wc_get_order_status_name( $commande->get_status() ),
				'e-mails' => $nouveaux ? implode( ' ; ', array_map( static fn( $e ) => $e['à'] . ' « ' . $e['objet'] . ' »', $nouveaux ) ) : '—',
			);
		}
		WP_CLI\Utils\format_items( 'table', $lignes, array( 'étape', 'statut', 'e-mails' ) );
		foreach ( bb_commande_infos_livraison( $commande ) as $k => $v ) {
			WP_CLI::log( "$k : $v" );
		}
	}

	/**
	 * Synchronise toutes les commandes existantes dans les statistiques WooCommerce Analytics.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb commande synchroniser_stats
	 *
	 * @when after_wp_load
	 */
	public function synchroniser_stats(): void {
		global $wpdb;
		if ( ! function_exists( 'bb_stats_synchroniser_commande' ) ) {
			WP_CLI::error( 'Module statistiques non chargé.' );
		}
		update_option( 'woocommerce_analytics_scheduled_import', 'no' );
		$ids = wc_get_orders(
			array(
				'type'   => array( 'shop_order', 'shop_order_refund' ),
				'status' => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft', 'wc-auto-draft' ) ),
				'limit'  => -1,
				'return' => 'ids',
			)
		);
		$n = 0;
		foreach ( $ids as $id ) {
			bb_stats_synchroniser_commande( (int) $id );
			++$n;
		}
		if ( class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Cache' ) ) {
			\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
		}
		delete_transient( 'wc_admin_report' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$lignes = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_order_stats" );
		WP_CLI::success( sprintf( '%d commande(s) traitée(s) · %d ligne(s) dans wc_order_stats.', $n, $lignes ) );
	}
}

WP_CLI::add_command( 'bb commande', 'BB_CLI_Commande' );
