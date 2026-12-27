<?php
/**
 * Tunnel de commande (ChantierCCommande.dc.html) : en-tête dépouillé, étapes, contenu, récapitulatif, pied minimal.
 * Utilisé pour le panier (étape 1), la commande (étapes 2 à 4) et la confirmation (étape 5).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_etape = bb_tunnel_etape();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Google Consent Mode v2 (avant gtag.js) -->
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('consent', 'default', {
    ad_storage: 'granted',
    ad_user_data: 'granted',
    ad_personalization: 'granted',
    analytics_storage: 'granted'
  });
  gtag('consent', 'default', {
    ad_storage: 'denied',
    ad_user_data: 'denied',
    ad_personalization: 'denied',
    analytics_storage: 'denied',
    region: ['AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IS','IE','IT','LV','LI','LT','LU','MT','NL','NO','PL','PT','RO','SK','SI','ES','SE','GB','CH'],
    wait_for_update: 500
  });
  (function(){
    var m = document.cookie.match(/(?:^|;\s*)bb_consent=([^;]+)/);
    if (m && /(?:^|&)v=1(?:&|$)/.test(m[1])) {
      var st = /(?:^|&)audience=1(?:&|$)/.test(m[1]) ? 'granted' : 'denied';
      gtag('consent', 'update', {
        ad_storage: st,
        ad_user_data: st,
        ad_personalization: st,
        analytics_storage: st
      });
    }
  })();
</script>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-18659961221"></script>
<script>
  gtag('js', new Date());
  gtag('config', 'AW-18659961221');
</script>
<?php wp_head(); ?>
</head>
<body <?php body_class( 'bb-tunnel' ); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>

<header class="tu-entete">
	<div class="tu-entete__in">
		<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" aria-label="Retour à l'accueil Buche &amp; bois"><?php echo bb_logo_html( 'jour', array( 'classe' => 'tu-logo bb-logo-jour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
		<div class="tu-entete__droite">
			<span class="tu-securise"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1E7A3C" stroke-width="2.4" stroke-linecap="square"><rect x="4" y="10" width="16" height="11"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>Paiement sécurisé</span>
			<a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>" class="tu-aide">Besoin d'aide ? <?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
		</div>
	</div>
</header>

<nav aria-label="Étapes de la commande" class="tu-etapes-nav" data-bb-etapes data-etape="<?php echo (int) $bb_etape; ?>">
	<div class="tu-etapes-nav__in">
		<ol class="tu-etapes-nav__liste">
			<?php foreach ( BB_ETAPES as $bb_i => $bb_l ) : ?>
				<li>
					<?php
					$bb_fait    = $bb_i < $bb_etape;
					$bb_courant = $bb_i === $bb_etape;
					// Retour au panier possible depuis la commande ; les autres étapes passées sont gérées par commande.js.
					$bb_lien = ( 0 === $bb_i && $bb_etape > 0 && $bb_etape < 4 ) ? bb_url( 'panier' ) : '';
					?>
					<?php if ( $bb_lien ) : ?>
						<a href="<?php echo esc_url( $bb_lien ); ?>" class="tu-etape est-faite" data-bb-etape-nav="<?php echo (int) $bb_i; ?>">
					<?php else : ?>
						<button type="button" class="tu-etape<?php echo $bb_fait ? ' est-faite' : ''; ?>" data-bb-etape-nav="<?php echo (int) $bb_i; ?>"<?php echo $bb_courant ? ' aria-current="step"' : ''; ?><?php echo ( ! $bb_fait || 4 === $bb_etape ) ? ' disabled' : ''; ?>>
					<?php endif; ?>
						<span class="tu-etape__n" aria-hidden="true"><?php echo $bb_fait ? '✓' : (int) ( $bb_i + 1 ); ?></span>
						<span class="tu-etape__l bb-m-hide"><?php echo esc_html( $bb_l ); ?></span>
						<span class="bb-sr"><?php echo esc_html( sprintf( 'Étape %d : %s%s', $bb_i + 1, $bb_l, $bb_fait ? ' (terminée)' : '' ) ); ?></span>
					<?php echo $bb_lien ? '</a>' : '</button>'; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="tu-etapes-nav__mobile bb-m-show" aria-live="polite" data-bb-etape-texte><?php echo esc_html( sprintf( 'Étape %d / 5 — %s', $bb_etape + 1, BB_ETAPES[ $bb_etape ] ) ); ?></div>
		<div aria-hidden="true" class="tu-prog"><div data-bb-prog style="width: <?php echo (int) ( $bb_etape * 25 ); ?>%"></div></div>
	</div>
</nav>

<main id="contenu" tabindex="-1" class="tu-main">
	<?php
	if ( 0 === $bb_etape ) {
		get_template_part( 'template-parts/tunnel/panier' );
	} else {
		while ( have_posts() ) {
			the_post();
			the_content(); // Shortcode WooCommerce : formulaire de commande (étapes 2 à 4) ou confirmation (étape 5).
		}
	}
	?>
</main>

<footer class="tu-pied">
	<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Buche &amp; bois · SIREN 900 841 396</span>
	<a href="<?php echo esc_url( bb_url( 'legal', 'cgv' ) ); ?>">CGV</a>
	<a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>">Confidentialité</a>
	<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Aide</a>
</footer>
<?php wp_footer(); ?>
</body>
</html>
