<?php
/** Mon compte. @version 3.5.0 */
defined( 'ABSPATH' ) || exit;
?>
<div class="bb-compte__grille">
	<?php do_action( 'woocommerce_account_navigation' ); ?>
	<div class="woocommerce-MyAccount-content bb-compte__contenu"><?php do_action( 'woocommerce_account_content' ); ?></div>
</div>
