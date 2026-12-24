<?php
/**
 * Bandeau « Le bon combustible en 3 questions » (bas de l'archive et de l'article).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="gd-quiz" aria-labelledby="gd-quiz-titre">
	<div class="gd-quiz__in">
		<h2 id="gd-quiz-titre" class="gd-quiz__titre">Le bon combustible<br>en 3 questions.</h2>
		<div class="gd-quiz__actions">
			<a href="<?php echo esc_url( bb_url( 'accueil', 'quiz' ) ); ?>" class="bb-hb gd-quiz__btn gd-quiz__btn--encre">Faire le test</a>
			<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hb gd-quiz__btn gd-quiz__btn--blanc">Voir le catalogue</a>
		</div>
	</div>
</section>
