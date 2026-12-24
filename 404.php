<?php
/**
 * Page introuvable (C404.dc.html) : « Ce chemin est gelé » sur la vitre givrée.
 *
 * Comme la maquette, la page est autonome (ni menu ni pied de page) : logo, code, message,
 * deux sorties. WordPress conserve le statut HTTP 404.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'bb-erreur' ); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>

<main id="contenu" class="er" tabindex="-1">
	<div class="er-givre" aria-hidden="true"></div>
	<div class="er-in">
		<a class="er-logo" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" aria-label="Buche &amp; bois, accueil">
			<?php echo bb_logo_html( 'jour' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
		<p class="er-code"><span class="bb-sr">Erreur </span>404</p>
		<h1 class="er-titre">Ce chemin est gelé.</h1>
		<p class="er-texte">La page que vous cherchez n'existe pas, ou plus. Rentrez au chaud :</p>
		<div class="er-actions">
			<a class="bb-hb er-btn er-btn--rouge" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Retour à l'accueil</a>
			<a class="bb-hb er-btn er-btn--creme" href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Voir le catalogue</a>
		</div>
	</div>
</main>
<?php wp_footer(); ?>
</body>
</html>
