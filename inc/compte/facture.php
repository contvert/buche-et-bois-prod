<?php
/**
 * Factures (maquette ChantierCCompte, fenêtre « Facture ») : génération maison, sans extension.
 *
 * - Numéro continu attribué au paiement : F-2026-0001, F-2026-0002… (compteur par année, incrément atomique).
 * - Page imprimable /mon-compte/facture/<id>/ : « Imprimer / PDF » passe par le navigateur.
 * - Accès : le client de la commande, ou l'équipe (droit de modifier les commandes).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attribue un numéro de facture à une commande payée (une seule fois).
 */
function bb_facture_attribuer( WC_Order $commande ): string {
	$num = (string) $commande->get_meta( '_bb_facture_num' );
	if ( $num || ! $commande->is_paid() ) {
		return $num;
	}
	if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
		$annee  = (int) wp_date( 'Y' );
		$option = 'bb_facture_compteur_' . $annee;
		add_option( $option, 0, '', false );
		$n = (int) get_option( $option, 0 ) + 1;
		update_option( $option, $n, false );
		$num = sprintf( 'F-%d-%04d', $annee, $n );
		$commande->update_meta_data( '_bb_facture_num', $num );
		$commande->update_meta_data( '_bb_facture_date', time() );
		$commande->save_meta_data();
		return $num;
	}
	global $wpdb;
	$verrou = 'bb_facture_' . md5( $wpdb->prefix . ':' . $commande->get_id() );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $verrou ) ) ) {
		throw new RuntimeException( 'Impossible de verrouiller la numérotation de la facture.' );
	}
	try {
	// Une autre requête a pu numéroter la même commande pendant l’attente du verrou.
	$commande->read_meta_data( true );
	$num = (string) $commande->get_meta( '_bb_facture_num' );
	if ( $num ) {
		return $num;
	}
	$annee  = (int) wp_date( 'Y' );
	$option = 'bb_facture_compteur_' . $annee;
	add_option( $option, 0, '', false );
	// Incrément atomique : deux paiements simultanés n'obtiennent jamais le même numéro.
	$modifie = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID(option_value + 1) WHERE option_name = %s", $option ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( 1 !== $modifie || $n < 1 ) {
		throw new RuntimeException( 'Impossible d’attribuer un numéro de facture.' );
	}
	wp_cache_delete( $option, 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	$num = sprintf( 'F-%d-%04d', $annee, $n );
	$commande->update_meta_data( '_bb_facture_num', $num );
	$commande->update_meta_data( '_bb_facture_date', time() );
	$commande->save_meta_data();
	return $num;
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $verrou ) );
	}
}

/* Le numéro est attribué dès que la commande est payée (carte, ou virement reçu). */
add_action( 'woocommerce_payment_complete', static fn( $id ) => ( $c = wc_get_order( $id ) ) ? bb_facture_attribuer( $c ) : null );
add_action(
	'woocommerce_order_status_changed',
	static function ( $id, $ancien, $nouveau, $commande ) {
		if ( $commande instanceof WC_Order ) {
			bb_facture_attribuer( $commande );
		}
	},
	20,
	4
);

/**
 * Lien vers la facture, ou '' si la commande n'est pas encore payée.
 */
function bb_facture_url( WC_Order $commande ): string {
	return $commande->get_meta( '_bb_facture_num' ) ? wc_get_endpoint_url( 'facture', (string) $commande->get_id(), wc_get_page_permalink( 'myaccount' ) ) : '';
}

/**
 * Factures du client (commandes numérotées), de la plus récente à la plus ancienne.
 *
 * @return WC_Order[]
 */
function bb_factures_client( int $client ): array {
	return wc_get_orders(
		array(
			'customer_id' => $client,
			'limit'       => -1,
			'orderby'     => 'date',
			'order'       => 'DESC',
			'meta_key'    => '_bb_facture_num', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_compare' => 'EXISTS',
		)
	);
}

/* Page imprimable : rendue seule, hors gabarit du site. */
add_action(
	'template_redirect',
	static function () {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'facture' ) ) {
			return;
		}
		$commande = wc_get_order( absint( get_query_var( 'facture' ) ) );
		$autorise = $commande && ( ( get_current_user_id() && (int) $commande->get_customer_id() === get_current_user_id() ) || current_user_can( 'edit_shop_orders' ) );
		if ( ! $autorise || ! $commande->get_meta( '_bb_facture_num' ) ) {
			wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
			exit;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		get_template_part( 'template-parts/compte/facture', null, array( 'commande' => $commande ) );
		exit;
	}
);

/* Administration : lien vers la facture. */
add_action(
	'woocommerce_admin_order_data_after_billing_address',
	static function ( WC_Order $commande ) {
		$url = bb_facture_url( $commande );
		if ( $url ) {
			printf( '<p><strong>Facture :</strong> <a href="%s" target="_blank" rel="noopener">%s</a></p>', esc_url( $url ), esc_html( (string) $commande->get_meta( '_bb_facture_num' ) ) );
		}
	}
);
