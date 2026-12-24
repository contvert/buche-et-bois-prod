<?php
/**
 * E-mail client (texte brut) : changement de statut du suivi.
 *
 * @package buche-et-bois
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $intro
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";
echo esc_html( sprintf( 'Bonjour %s,', $order->get_billing_first_name() ) ) . "\n\n";
echo esc_html( $intro ) . "\n\n";

$bb_etape = bb_etape_commande( $order );
if ( $bb_etape >= 0 ) {
	foreach ( bb_etapes_suivi() as $bb_i => list( , $bb_libelle ) ) {
		echo ( $bb_i < $bb_etape ? '[x] ' : ( $bb_i === $bb_etape ? '[>] ' : '[ ] ' ) ) . esc_html( $bb_libelle ) . "\n";
	}
	echo "\n";
}

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
echo "\n----------------------------------------\n\n";
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
echo "\n----------------------------------------\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
