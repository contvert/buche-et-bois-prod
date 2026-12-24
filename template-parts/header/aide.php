<?php
/**
 * Bouton « Besoin d'aide ? » + assistant guidé (NavC.dc.html, js/assistant.js).
 * Un seul élément flottant ; remonté de 96 px sur la fiche produit (barre d'achat fixe).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_bas = ( function_exists( 'is_product' ) && is_product() ) ? 96 : 20;
?>
<button type="button" class="nc-help" data-bb-aide aria-expanded="false" aria-controls="nc-assist" aria-label="Besoin d'aide ? Assistant, WhatsApp, téléphone" style="--bb-aide-bas: <?php echo (int) $bb_bas; ?>px">
	<span class="nc-help__anneau nc-anim" aria-hidden="true"></span>
	<span class="nc-help__ico" data-bb-aide-ico><?php echo bb_icone( 'bulle', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<span class="bb-m-hide" data-bb-aide-texte>Besoin d'aide ?</span>
</button>
<section id="nc-assist" class="nc-panel" role="dialog" aria-label="Assistant Buche &amp; bois" inert style="--bb-aide-bas: <?php echo (int) $bb_bas; ?>px">
	<div class="nc-panel__tete">
		<span aria-hidden="true" class="nc-panel__flamme"><svg width="22" height="22" viewBox="0 0 24 24"><path d="M12 3c3 3.5 6 6.5 6 11a6 6 0 0 1-12 0c0-2.4 1-4.2 2.5-5.6.3 2 1.3 3.1 2.6 3.6C10.3 9 10.8 6 12 3z" fill="#1E0F08"></path></svg></span>
		<span class="nc-panel__nom"><strong>Assistant Buche &amp; bois</strong><span>Réponses immédiates · un conseiller si besoin</span></span>
		<button type="button" class="nc-panel__fermer" data-bb-aide-fermer aria-label="Fermer l'assistant">×</button>
	</div>
	<div class="nc-panel__actions">
		<a href="<?php echo esc_url( bb_whatsapp() ); ?>" target="_blank" rel="noopener"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1E7A3C" stroke-width="2.2"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"></path><path d="M9 9.5c.5 2 2 3.5 4 4l1.2-1.2 2 1-.6 1.7c-3.5.3-7.5-3.5-7.2-7l1.7-.6 1 2z" fill="#1E7A3C" stroke="none"></path></svg>WhatsApp</a>
		<a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo bb_icone( 'tel', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Appeler</a>
		<a href="<?php echo esc_url( bb_url( 'contact' ) ); ?>"><?php echo bb_icone( 'mail', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Écrire</a>
	</div>
	<div class="nc-panel__fil" data-bb-fil aria-live="polite">
		<div class="nc-msg nc-msg--bot"><div class="nc-msg__bulle">Bonjour ! Je réponds tout de suite sur nos produits, la livraison et votre commande. Une question ?</div></div>
	</div>
	<div class="nc-panel__puces" data-bb-puces></div>
	<form class="nc-panel__form" data-bb-aide-form>
		<label class="nc-panel__champ"><span class="bb-sr">Votre question</span><input type="text" data-bb-aide-saisie placeholder="Posez votre question…" autocomplete="off"></label>
		<button type="submit" aria-label="Envoyer"><?php echo bb_icone( 'envoyer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
	</form>
	<span class="nc-panel__note">Assistant automatique. Ne communiquez jamais vos coordonnées bancaires ici.</span>
</section>
