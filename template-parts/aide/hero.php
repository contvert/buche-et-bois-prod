<?php
/**
 * Aide : en-tête sombre, recherche dans la FAQ, raccourcis.
 * Sans JavaScript, la recherche est un formulaire GET (?q=) filtré par le serveur.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- recherche publique en lecture seule.
$bb_q = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ), 0, 80 ) : '';
?>
<section class="ai-hero">
	<div class="ai-hero__in">
		<span class="ai-hero__k">Centre d'aide</span>
		<h1 class="ai-hero__h1"><span class="ai-mo">On vous aide.</span></h1>
		<form class="ai-recherche" role="search" method="get" action="<?php echo esc_url( bb_url( 'aide', 'faq' ) ); ?>" data-ai-recherche>
			<label class="ai-recherche__champ">
				<?php echo bb_icone( 'loupe', 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fixe. ?>
				<span class="bb-sr">Rechercher dans l'aide</span>
				<input type="search" name="q" value="<?php echo esc_attr( $bb_q ); ?>" placeholder="Délais, palette abîmée, facture, stockage…" autocomplete="off" enterkeyhint="search" aria-controls="ai-faq-liste" data-ai-q>
			</label>
		</form>
		<nav class="ai-hero__liens" aria-label="Raccourcis de l'aide">
			<a href="#suivi">Suivre ma commande</a>
			<a href="#reclamation">Signaler un problème</a>
			<a href="#contact">Nous contacter</a>
			<a href="#qui">Qui sommes-nous</a>
		</nav>
	</div>
</section>
