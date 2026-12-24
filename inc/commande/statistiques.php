<?php
/**
 * Synchronisation immédiate des commandes dans les statistiques WordPress / WooCommerce Analytics.
 *
 * Par défaut sur certains hébergements ou en local sans WP-Cron régulier, WooCommerce diffère
 * l'import vers `wp_wc_order_stats` via Action Scheduler (`woocommerce_analytics_scheduled_import = yes`),
 * ce qui laisse les statistiques du tableau de bord et des rapports à zéro après une livraison.
 * Ce module force la mise à jour synchrone des tables de statistiques dès chaque création,
 * changement de statut ou suppression, et garantit l'inclusion des statuts maison
 * (`bb-preparee`, `bb-creneau`, `bb-livraison`).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Synchronise une commande ou un remboursement dans les tables Analytics (`wc_order_stats`, produits, clients, taxes)
 * et invalide les caches de rapports.
 */
function bb_stats_synchroniser_commande( int $order_id ): void {
	if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
		return;
	}

	static $en_cours = array();
	if ( ! empty( $en_cours[ $order_id ] ) ) {
		return;
	}
	$en_cours[ $order_id ] = true;

	try {
		$commande = wc_get_order( $order_id );
		if ( ! $commande ) {
			return;
		}
		if ( method_exists( $commande, 'get_status' ) && in_array( $commande->get_status(), array( 'checkout-draft', 'auto-draft' ), true ) ) {
			return;
		}
		if ( class_exists( '\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler' ) ) {
			\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler::import( $order_id );
		}
		if ( function_exists( 'wc_delete_shop_order_transients' ) ) {
			wc_delete_shop_order_transients( $order_id );
		}
		delete_transient( 'wc_admin_report' );
	} catch ( Throwable $e ) {
		unset( $e ); // Ne bloque jamais un passage de commande ou changement de statut en cas d'erreur annexe.
	} finally {
		unset( $en_cours[ $order_id ] );
	}
}

/**
 * Retire une commande ou un remboursement des tables Analytics lors d'une suppression définitive.
 */
function bb_stats_supprimer_commande( int $order_id ): void {
	if ( $order_id <= 0 ) {
		return;
	}
	try {
		if ( class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore' ) ) {
			\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::delete_order( $order_id );
		}
		if ( class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Cache' ) ) {
			\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
		}
		if ( function_exists( 'wc_delete_shop_order_transients' ) ) {
			wc_delete_shop_order_transients( $order_id );
		}
		delete_transient( 'wc_admin_report' );
	} catch ( Throwable $e ) {
		unset( $e );
	}
}

/* Conversion objet/entier pour les hooks WooCommerce. */
function bb_stats_depuis_hook( $order_ou_id ): void {
	$id = ( $order_ou_id instanceof WC_Abstract_Order ) ? (int) $order_ou_id->get_id() : (int) $order_ou_id;
	bb_stats_synchroniser_commande( $id );
}

add_action( 'woocommerce_checkout_order_created', 'bb_stats_depuis_hook', 30 );
add_action( 'woocommerce_store_api_checkout_order_processed', 'bb_stats_depuis_hook', 30 );
add_action( 'woocommerce_new_order', 'bb_stats_depuis_hook', 30 );
add_action( 'woocommerce_update_order', 'bb_stats_depuis_hook', 30 );
add_action( 'woocommerce_order_status_changed', static fn( $id ) => bb_stats_synchroniser_commande( (int) $id ), 30 );
add_action( 'woocommerce_trash_order', static fn( $id ) => bb_stats_synchroniser_commande( (int) $id ), 30 );
add_action(
	'woocommerce_refund_created',
	static function ( $refund_id ) {
		$refund_id = (int) $refund_id;
		if ( $refund_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$refund = wc_get_order( $refund_id );
		$parent = ( $refund && method_exists( $refund, 'get_parent_id' ) ) ? (int) $refund->get_parent_id() : 0;
		if ( $parent > 0 ) {
			bb_stats_synchroniser_commande( $parent );
		} else {
			bb_stats_synchroniser_commande( $refund_id );
		}
	},
	30
);

add_action( 'woocommerce_before_delete_order', static fn( $id ) => bb_stats_supprimer_commande( (int) $id ), 30 );
add_action( 'woocommerce_delete_order', static fn( $id ) => bb_stats_supprimer_commande( (int) $id ), 30 );
add_action( 'woocommerce_delete_order_refund', static fn( $id ) => bb_stats_supprimer_commande( (int) $id ), 30 );

/* Garantir que les statuts maison payés (« Préparée », « Créneau fixé », « En livraison ») ne soient jamais exclus des stats Analytics. */
add_filter(
	'woocommerce_analytics_excluded_order_statuses',
	static function ( array $exclus ): array {
		if ( ! defined( 'BB_STATUTS' ) ) {
			return $exclus;
		}
		return array_values( array_diff( $exclus, array_keys( BB_STATUTS ) ) );
	},
	20
);
