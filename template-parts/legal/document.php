<?php
/**
 * Un document légal : sommaire collant + texte (panneau d'onglet quand le JS est actif).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_cle = (string) ( $args['cle'] ?? '' );
$bb_doc = $args['document'] ?? array();
if ( ! $bb_cle || ! $bb_doc ) {
	return;
}
$bb_titre_id = 'lg-titre-' . $bb_cle;
?>
<div class="lg-doc" id="<?php echo esc_attr( $bb_cle ); ?>" data-bb-panneau="<?php echo esc_attr( $bb_cle ); ?>">
	<nav class="lg-sommaire" aria-label="<?php echo esc_attr( 'Sommaire : ' . $bb_doc['titre'] ); ?>">
		<div class="lg-sommaire__titre">Sommaire</div>
		<ol class="lg-sommaire__liste">
			<?php foreach ( $bb_doc['articles'] as $bb_art ) : ?>
				<li><a href="<?php echo esc_url( '#' . bb_legal_ancre( $bb_cle, $bb_art['titre'] ) ); ?>"><?php echo esc_html( $bb_art['titre'] ); ?></a></li>
			<?php endforeach; ?>
		</ol>
		<div class="lg-sommaire__maj">Mise à jour : <?php echo esc_html( $bb_doc['maj'] ); ?></div>
	</nav>

	<div class="lg-prose">
		<h2 class="lg-prose__titre" id="<?php echo esc_attr( $bb_titre_id ); ?>"><?php echo esc_html( $bb_doc['titre'] ); ?></h2>
		<?php if ( ! empty( $bb_doc['intro'] ) ) : ?>
			<p class="lg-prose__intro"><?php echo bb_legal_texte( $bb_doc['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé par bb_legal_texte(). ?></p>
		<?php endif; ?>
		<?php foreach ( $bb_doc['articles'] as $bb_art ) : ?>
			<section class="lg-article" id="<?php echo esc_attr( bb_legal_ancre( $bb_cle, $bb_art['titre'] ) ); ?>">
				<h3><?php echo esc_html( $bb_art['titre'] ); ?></h3>
				<div>
					<?php foreach ( $bb_art['paragraphes'] as $bb_p ) : ?>
						<p><?php echo bb_legal_texte( $bb_p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé par bb_legal_texte(). ?></p>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
		<?php if ( 'cookies' === $bb_cle ) : ?>
			<div><button type="button" class="lg-cookies-btn" data-bb-ouvrir-cookies>Gérer mes cookies</button></div>
		<?php endif; ?>
		<div class="lg-question">
			<span>Une question sur ces conditions ?</span>
			<a href="<?php echo esc_url( bb_url( 'contact' ) ); ?>">Nous contacter →</a>
		</div>
	</div>
</div>
