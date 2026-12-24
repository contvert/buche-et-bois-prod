<?php
/** Carnet d’adresses : la sélection par défaut alimente l’adresse WooCommerce du tunnel. */
defined( 'ABSPATH' ) || exit;

const BB_ADRESSE_CHAMPS = array( 'first_name', 'last_name', 'company', 'country', 'address_1', 'address_2', 'postcode', 'city', 'state', 'phone', 'email', 'bb_adresse_nom', 'bb_acces' );

function bb_adresse_actuelle( int $client ): array {
	$adresse = array();
	foreach ( BB_ADRESSE_CHAMPS as $champ ) {
		$adresse[ 'billing_' . $champ ] = (string) get_user_meta( $client, 'billing_' . $champ, true );
	}
	return $adresse;
}

function bb_adresses_client( int $client ): array {
	$carnet = get_user_meta( $client, 'bb_adresses', true );
	$carnet = is_array( $carnet ) ? $carnet : array();
	$actuelle = bb_adresse_actuelle( $client );
	if ( $actuelle['billing_address_1'] ) {
		$defaut = get_user_meta( $client, 'bb_adresse_defaut', true ) ?: 'principale';
		$carnet[ $defaut ] = $actuelle;
	}
	return $carnet;
}

/** La clé est toujours résolue dans le carnet du client connecté. */
function bb_adresse_edition(): string {
	$cle = sanitize_key( $_GET['adresse'] ?? '' );
	if ( 'nouvelle' === $cle || isset( bb_adresses_client( get_current_user_id() )[ $cle ] ) ) {
		return $cle;
	}
	return (string) ( get_user_meta( get_current_user_id(), 'bb_adresse_defaut', true ) ?: 'principale' );
}

add_filter( 'woocommerce_my_account_edit_address_field_value', static function ( $valeur, $cle, $type ) {
	if ( 'billing' !== $type || ! is_user_logged_in() ) { return $valeur; }
	$edition = bb_adresse_edition();
	if ( 'nouvelle' === $edition ) {
		return in_array( $cle, array( 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_email' ), true ) ? $valeur : ( 'billing_country' === $cle ? 'FR' : '' );
	}
	return bb_adresses_client( get_current_user_id() )[ $edition ][ $cle ] ?? $valeur;
}, 10, 3 );

/* Sauvegarde de l’ancienne adresse avant que WooCommerce n’enregistre la nouvelle. */
add_action( 'woocommerce_after_save_address_validation', static function ( $client, $type ) {
	if ( 'billing' === $type && ! wc_notice_count( 'error' ) ) {
		update_user_meta( $client, 'bb_adresses', bb_adresses_client( $client ) );
	}
}, 20, 2 );

add_action( 'woocommerce_customer_save_address', static function ( $client, $type ) {
	if ( 'billing' !== $type ) { return; }
	$cle = bb_adresse_edition();
	if ( 'nouvelle' === $cle ) { $cle = wp_generate_uuid4(); }
	$carnet = get_user_meta( $client, 'bb_adresses', true );
	$carnet = is_array( $carnet ) ? $carnet : array();
	$carnet[ $cle ] = bb_adresse_actuelle( $client );
	update_user_meta( $client, 'bb_adresses', $carnet );
	update_user_meta( $client, 'bb_adresse_defaut', $cle );
}, 10, 2 );

add_action( 'template_redirect', static function () {
	if ( empty( $_POST['bb_adresse_defaut'] ) ) { return; }
	if ( ! is_user_logged_in() || ! wp_verify_nonce( bb_compte_post( 'bb_adresse_nonce' ), 'bb_adresse_defaut' ) ) {
		wp_die( 'La page a expiré. Rechargez-la et réessayez.', '', array( 'response' => 403 ) );
	}
	$client = get_current_user_id();
	$carnet = bb_adresses_client( $client );
	$cle = sanitize_key( bb_compte_post( 'bb_adresse_defaut' ) );
	if ( ! isset( $carnet[ $cle ] ) ) {
		wp_die( 'Adresse introuvable.', '', array( 'response' => 403 ) );
	}
	$wc_client = new WC_Customer( $client );
	foreach ( BB_ADRESSE_CHAMPS as $champ ) {
		$valeur = $carnet[ $cle ][ 'billing_' . $champ ] ?? '';
		if ( str_starts_with( $champ, 'bb_' ) ) {
			$wc_client->update_meta_data( 'billing_' . $champ, $valeur );
		} else {
			$wc_client->{ 'set_billing_' . $champ }( $valeur );
		}
	}
	$wc_client->save();
	update_user_meta( $client, 'bb_adresses', $carnet );
	update_user_meta( $client, 'bb_adresse_defaut', $cle );
	wc_add_notice( 'Adresse par défaut enregistrée.', 'success' );
	wp_safe_redirect( wc_get_account_endpoint_url( 'edit-address' ) );
	exit;
} );
