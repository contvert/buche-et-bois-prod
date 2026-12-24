<?php
/**
 * Questionnaire « Le bon combustible en 3 questions » (ChantierCAccueil, section #quiz).
 * Les trois questions sont rendues côté serveur ; le module accueil.js les enchaîne et calcule
 * la recommandation (logique recFor() de la maquette).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_quiz = bb_accueil_quiz();
?>
<section id="quiz" class="bb-sec ac-quiz" data-bb-quiz>
	<div class="bb-sec__in ac-quiz__in">
		<div class="bb-rv ac-tete">
			<h2 class="bb-h2">Le bon combustible<br>en 3 questions</h2>
			<div class="ac-quiz__prog">
				<span class="bb-sr" aria-live="polite" data-bb-quiz-annonce></span>
				<?php for ( $bb_i = 0; $bb_i < 3; $bb_i++ ) : ?>
					<span aria-hidden="true" class="ac-quiz__pas<?php echo 0 === $bb_i ? ' est-courant' : ''; ?>" data-bb-quiz-pas></span>
				<?php endfor; ?>
				<span class="ac-quiz__compte" aria-hidden="true" data-bb-quiz-compte>Question 1 / 3</span>
			</div>
		</div>

		<?php foreach ( $bb_quiz['questions'] as $bb_i => $bb_q ) : ?>
			<div class="ac-anim ac-quiz__etape" data-bb-quiz-etape="<?php echo (int) $bb_i; ?>"<?php echo $bb_i ? ' hidden' : ''; ?>>
				<h3 class="ac-quiz__titre" tabindex="-1"><?php echo esc_html( $bb_q['title'] ); ?></h3>
				<div class="ac-quiz__opts">
					<?php foreach ( $bb_q['opts'] as $bb_o ) : ?>
						<button type="button" class="ac-opt bb-hb" data-bb-quiz-choix="<?php echo esc_attr( $bb_o['k'] ); ?>">
							<svg aria-hidden="true" width="56" height="56" viewBox="0 0 48 48" fill="none" stroke="#1E0F08" stroke-width="2.6" stroke-linecap="square" stroke-linejoin="miter"><path d="<?php echo esc_attr( $bb_o['icon'] ); ?>"></path></svg>
							<span><strong><?php echo esc_html( $bb_o['label'] ); ?></strong><span><?php echo esc_html( $bb_o['sub'] ); ?></span></span>
						</button>
					<?php endforeach; ?>
				</div>
				<?php if ( $bb_i > 0 ) : ?>
					<button type="button" class="ac-quiz__retour" data-bb-quiz-retour>← Question précédente</button>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<div class="ac-anim ac-reco" data-bb-quiz-resultat hidden>
			<div class="ac-reco__visuel" data-bb-reco-tx>
				<img class="bb-photo" src="" alt="" loading="lazy" decoding="async" data-bb-reco-img hidden>
				<span class="ac-reco__etiq">Notre recommandation</span>
			</div>
			<div class="ac-reco__corps">
				<span class="ac-reco__recap" data-bb-reco-recap></span>
				<span class="ac-reco__conseil"><img src="<?php echo esc_url( bb_asset( 'img/identite/mk-point.svg' ) ); ?>" alt="" aria-hidden="true" width="40" height="40"><span class="bb-crayon">on vous le conseille</span></span>
				<h3 class="ac-reco__nom" tabindex="-1" data-bb-reco-nom></h3>
				<p class="ac-reco__why" data-bb-reco-why></p>
				<div class="ac-reco__prix"><span data-bb-reco-prix></span><span data-bb-reco-fmt></span></div>
				<div class="ac-reco__actions">
					<button type="button" class="bb-hb bb-gros-btn bb-gros-btn--58 bb-gros-btn--rouge" data-bb-reco-ajout>Ajouter au panier</button>
					<a class="ac-reco__fiche" href="#" data-bb-reco-lien>Voir la fiche</a>
					<button type="button" class="ac-reco__recommencer" data-bb-quiz-recommencer>Recommencer</button>
				</div>
				<span class="ac-reco__alt" data-bb-reco-alt></span>
			</div>
		</div>
		<script type="application/json" data-bb-quiz-donnees><?php echo wp_json_encode( $bb_quiz, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	</div>
</section>
