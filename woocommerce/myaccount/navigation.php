<?php
/** Navigation du compte. @version 9.3.0 */
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="bb-compte__menu" aria-label="Espace client">
	<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php if ( wc_is_current_account_menu_item( $endpoint ) ) : ?>aria-current="page"<?php endif; ?>>
			<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="<?php echo esc_attr( bb_compte_icone( $endpoint ) ); ?>"/></svg>
			<?php echo esc_html( $label ); ?>
		</a>
	<?php endforeach; ?>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
