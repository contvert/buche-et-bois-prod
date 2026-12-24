<?php
/**
 * Aide : suivi de commande sans compte (n° + e-mail) et réclamation (formulaire du chantier Formulaires).
 * Le module aide.js interroge POST /wp-json/bb/v1/suivi ; sans JavaScript, le formulaire est posté sur la page.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_res = bb_aide_suivi_poste();
// phpcs:disable WordPress.Security.NonceVerification.Missing -- valeurs réaffichées après le traitement vérifié par bb_aide_suivi_poste().
$bb_num  = null !== $bb_res ? mb_substr( sanitize_text_field( wp_unslash( (string) ( $_POST['bb_suivi_commande'] ?? '' ) ) ), 0, 40 ) : '';
$bb_mail = null !== $bb_res ? mb_substr( sanitize_email( wp_unslash( (string) ( $_POST['bb_suivi_email'] ?? '' ) ) ), 0, 190 ) : '';
// phpcs:enable
$bb_err = $bb_res && empty( $bb_res['trouve'] ) && 200 !== (int) $bb_res['http'] ? (string) $bb_res['message'] : '';
?>
<section class="ai-sec" aria-label="Suivi de commande et réclamation">
	<div class="ai-sec__in ai-duo">
		<div id="suivi" class="ai-carte ai-suivi" data-ai-suivi>
			<h2 class="ai-carte__tete">Suivre ma commande</h2>
			<div class="ai-carte__corps">
				<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>" class="ai-suivi__compte">Vous avez un compte ? Suivi détaillé dans votre espace client →</a>
				<form class="ai-suivi__form" method="post" action="<?php echo esc_url( bb_url( 'aide', 'suivi' ) ); ?>" novalidate data-ai-suivi-form>
					<?php wp_nonce_field( 'bb_suivi', 'bb_suivi_nonce', false ); ?>
					<label class="ai-fld">N° de commande<input type="text" name="bb_suivi_commande" value="<?php echo esc_attr( $bb_num ); ?>" placeholder="Ex. BB-7K4M9" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40" required class="ai-mono" data-ai-suivi-num></label>
					<label class="ai-fld">E-mail de la commande<input type="email" name="bb_suivi_email" value="<?php echo esc_attr( $bb_mail ); ?>" autocomplete="email" maxlength="190" required data-ai-suivi-mail></label>
					<?php
					if ( function_exists( 'bb_turnstile_champ' ) ) {
						bb_turnstile_champ( 'suivi' );
					}
					?>
					<button type="submit" class="ai-suivi__btn bb-hb" data-ai-suivi-btn>Voir le suivi</button>
					<p class="bb-givre ai-suivi__err" role="alert" data-ai-suivi-err<?php echo $bb_err ? '' : ' hidden'; ?>><?php echo esc_html( $bb_err ); ?></p>
				</form>
				<p class="bb-sr" aria-live="polite" data-ai-suivi-annonce></p>
				<div class="ai-suivi__zone" data-ai-suivi-res>
					<?php
					if ( $bb_res && 200 === (int) $bb_res['http'] ) {
						get_template_part( 'template-parts/aide/suivi-resultat', null, array( 'res' => $bb_res ) );
					}
					?>
				</div>
			</div>
		</div>
		<?php get_template_part( 'template-parts/formulaires/reclamation' ); ?>
	</div>
</section>
