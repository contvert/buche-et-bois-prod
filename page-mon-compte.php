<?php
/** Espace client, sans le cadre éditorial du gabarit de repli. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="bb-compte">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php if ( is_user_logged_in() ) : ?>
		<header class="bb-compte__bonjour"><div class="bb-conteneur">
			<div><span class="bb-label">Espace client</span><h1>Bonjour <?php echo esc_html( wp_get_current_user()->first_name ?: wp_get_current_user()->display_name ); ?></h1></div>
			<a class="bb-compte__bouton" href="<?php echo esc_url( wc_logout_url() ); ?>">Se déconnecter</a>
		</div></header>
		<?php endif; ?>
		<div class="bb-conteneur bb-compte__page"><?php
		$bb_contenu = trim( (string) get_the_content() );
		if ( '' !== $bb_contenu && has_shortcode( $bb_contenu, 'woocommerce_my_account' ) ) {
			the_content();
		} else {
			echo do_shortcode( '[woocommerce_my_account]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?></div>
	<?php endwhile; ?>
</div>
<?php get_footer(); ?>
