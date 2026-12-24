<?php
/**
 * E-mail client : changement de statut du suivi (Préparée, Créneau fixé, En livraison).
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

do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<p><?php echo esc_html( sprintf( 'Bonjour %s,', $order->get_billing_first_name() ) ); ?></p>
<p><?php echo esc_html( $intro ); ?></p>

<?php
$bb_etape = bb_etape_commande( $order );
if ( $bb_etape >= 0 ) :
	?>
	<table role="presentation" cellspacing="0" cellpadding="6" border="0" style="width: 100%; border: 2px solid #1E0F08; border-collapse: collapse; margin: 0 0 24px; table-layout: fixed;">
		<tr>
			<?php foreach ( bb_etapes_suivi() as $bb_i => list( , $bb_libelle, $bb_sous ) ) : ?>
				<td style="border: 2px solid #1E0F08; text-align: center; font-size: 11px; line-height: 1.3; padding: 8px 4px; word-break: break-word; background: <?php echo $bb_i < $bb_etape ? '#1E0F08' : ( $bb_i === $bb_etape ? '#D2232A' : '#FFFFFF' ); ?>; color: <?php echo $bb_i <= $bb_etape ? '#FFFFFF' : '#1E0F08'; ?>;">
					<strong><?php echo esc_html( $bb_libelle ); ?></strong><br><?php echo esc_html( $bb_sous ); ?>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>
<?php endif; ?>

<?php
$bb_url_suivi = $order->get_customer_id() ? $order->get_view_order_url() : bb_url( 'aide', 'suivi' );
?>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px;">
	<tr>
		<td style="background-color: #D2232A; border: 2px solid #1E0F08;">
			<a href="<?php echo esc_url( $bb_url_suivi ); ?>" style="display: inline-block; padding: 12px 20px; font-family: Impact, 'Arial Narrow', Arial, sans-serif; font-size: 17px; font-weight: 800; text-transform: uppercase; color: #FFFFFF; text-decoration: none;">
				Suivre ma commande <?php echo esc_html( $order->get_order_number() ); ?>
			</a>
		</td>
	</tr>
</table>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
