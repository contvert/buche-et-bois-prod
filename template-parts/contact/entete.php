<?php
/**
 * Contact : fil d'Ariane, grand titre, trois actions rapides (appeler, WhatsApp, e-mail).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="ct-hero">
	<div class="ct-hero__in">
		<nav class="ct-ariane" aria-label="Fil d'Ariane">
			<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Contact</span>
		</nav>
		<div class="ct-hero__tete">
			<h1 class="ct-titre">
				<span class="ct-titre__ligne"><span>Parlons de</span></span>
				<span class="ct-titre__ligne"><span class="ct-rouge ct-titre__l2">votre feu.</span></span>
			</h1>
			<p class="ct-hero__intro">Conseil sur votre appareil, commande, livraison, devis professionnel : une vraie personne vous répond.</p>
		</div>
		<div class="ct-actions">
			<?php foreach ( bb_contact_actions() as $bb_i => $bb_a ) : ?>
				<a class="ct-act ct-act--<?php echo esc_attr( $bb_a['cle'] ); ?>" href="<?php echo esc_url( $bb_a['href'] ); ?>"<?php echo $bb_a['cible'] ? ' target="_blank" rel="noopener"' : ''; ?> style="--ct-delai: <?php echo esc_attr( ( 0.1 * ( $bb_i + 1 ) ) . 's' ); ?>">
					<?php if ( 'appeler' === $bb_a['cle'] ) : ?>
						<svg aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"></path></svg>
					<?php elseif ( 'whatsapp' === $bb_a['cle'] ) : ?>
						<svg aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#1E7A3C" stroke-width="2"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"></path><path d="M9 9.5c.5 2 2 3.5 4 4l1.2-1.2 2 1-.6 1.7c-3.5.3-7.5-3.5-7.2-7l1.7-.6 1 2z" fill="#1E7A3C" stroke="none"></path></svg>
					<?php else : ?>
						<svg aria-hidden="true" focusable="false" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M3 5h18v14H3zM3 5l9 8 9-8"></path></svg>
					<?php endif; ?>
					<span class="ct-act__kicker"><?php echo esc_html( $bb_a['kicker'] ); ?></span>
					<strong class="ct-act__titre"><?php echo esc_html( $bb_a['titre'] ); ?></strong>
					<span class="ct-act__texte"><?php echo esc_html( $bb_a['texte'] ); ?></span>
					<?php if ( $bb_a['cible'] ) : ?><span class="bb-sr"> (nouvelle fenêtre)</span><?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
