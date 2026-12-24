<?php
/**
 * Gabarit de repli.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="bb-page bb-conteneur">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'bb-prose' ); ?>>
				<?php if ( is_singular() ) : ?>
					<h1 class="bb-page__titre"><?php the_title(); ?></h1>
					<?php the_content(); ?>
				<?php else : ?>
					<h2 class="bb-page__titre"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p>Aucun contenu.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
