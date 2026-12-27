<?php
/**
 * En-tête du site (maquette NavC.dc.html) : barre d'infos, logo, recherche, compte, panier,
 * rayons + méga-menu, thermomètre de commande.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_palettes = bb_panier_palettes();
$bb_articles = bb_panier_articles();
$bb_thermo   = bb_thermometre( $bb_palettes, $bb_articles );
$bb_menus    = bb_mega_menu();
$bb_messages = bb_messages_barre();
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
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="bb-evitement" href="#contenu">Aller au contenu</a>

<header class="nc" data-bb-entete>
	<div class="nc-barre">
		<div class="nc-barre__in">
			<span class="nc-barre__msg bb-m-hide" aria-live="off">
				<span class="nc-barre__defile" data-bb-messages="<?php echo esc_attr( wp_json_encode( $bb_messages ) ); ?>"><?php echo esc_html( $bb_messages[0] ); ?></span>
			</span>
			<nav class="nc-barre__liens" aria-label="Liens utiles">
				<a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">Suivre ma commande</a>
				<a href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>">Livraison</a>
				<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Aide</a>
				<a href="<?php echo esc_url( bb_url( 'contact' ) ); ?>">Contact</a>
				<a class="nc-barre__tel" href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
			</nav>
		</div>
	</div>

	<div class="nc-principal">
		<div class="nc-principal__in">
			<a class="nc-logo" href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" aria-label="Buche &amp; bois, accueil">
				<?php
				echo bb_logo_html( 'jour', array( 'classe' => 'bb-logo-jour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</a>

			<div class="nc-search" data-bb-recherche>
				<form class="nc-search__champ" role="search" action="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" method="get">
					<?php echo bb_icone( 'loupe' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG statique. ?>
					<label class="bb-sr" for="bb-recherche">Rechercher un produit</label>
					<input id="bb-recherche" type="search" name="s" autocomplete="off" placeholder="Rechercher : bois extra sec, granulés, poêle, bûches…"
						role="combobox" aria-expanded="false" aria-controls="bb-recherche-res" aria-autocomplete="list">
					<input type="hidden" name="post_type" value="product">
					<button type="button" class="nc-search__fermer" aria-label="Fermer la recherche" hidden>×</button>
				</form>
				<div id="bb-recherche-res" class="nc-search__res nc-anim" hidden>
					<div class="nc-search__titre" aria-live="polite"></div>
					<div class="nc-search__liste"></div>
					<p class="nc-search__vide" hidden>Aucun produit trouvé. <a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>">Une question ? Notre aide →</a></p>
				</div>
			</div>

			<div class="nc-acts">
				<a class="nc-compte" href="<?php echo esc_url( bb_url( 'compte' ) ); ?>" aria-label="Mon compte et mes commandes"><?php echo bb_icone( 'compte', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<button type="button" class="nc-panier" data-bb-ouvrir-panier aria-controls="bb-panier" aria-expanded="false" aria-label="<?php echo esc_attr( sprintf( 'Ouvrir le panier, %d articles', $bb_articles ) ); ?>">
					<?php echo bb_icone( 'panier' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Panier
					<span class="nc-drop nc-anim" aria-hidden="true"></span><span class="nc-log nc-anim" data-bb-compteur aria-hidden="true"><?php echo (int) $bb_articles; ?></span>
				</button>
			</div>
		</div>
	</div>

	<div class="nc-rayons">
		<nav class="nc-rayons__in bb-m-scroll" aria-label="Rayons">
			<?php foreach ( $bb_menus as $bb_cle => $bb_menu ) : ?>
				<button type="button" class="nc-l" data-bb-rayon="<?php echo esc_attr( $bb_cle ); ?>" aria-expanded="false" aria-controls="nc-mega"><?php echo esc_html( $bb_menu['label'] ); ?></button>
			<?php endforeach; ?>
		</nav>
	</div>

	<div class="nc-thermo" role="status" aria-label="<?php echo esc_attr( $bb_thermo['label'] ); ?>" data-bb-thermo>
		<span class="nc-thermo__fill" style="width: <?php echo (int) $bb_thermo['pct']; ?>%"></span>
		<div class="nc-thermo__tx">
			<span><span class="nc-thermo__deg" data-bb-thermo-deg><?php echo esc_html( $bb_thermo['deg'] ); ?></span> <span class="bb-m-hide">· la température de votre commande</span></span>
			<span data-bb-thermo-txt><?php echo esc_html( $bb_thermo['txt'] ); ?></span>
		</div>
	</div>

	<div id="nc-mega" class="nc-mega nc-anim" hidden>
		<?php foreach ( $bb_menus as $bb_cle => $bb_menu ) : ?>
			<div class="nc-mega__in" data-bb-panneau="<?php echo esc_attr( $bb_cle ); ?>" hidden>
				<div class="nc-mega__liens">
					<span class="nc-mega__kicker"><?php echo esc_html( $bb_menu['kicker'] ); ?></span>
					<?php foreach ( $bb_menu['links'] as $bb_lien ) : ?>
						<a class="nc-row" href="<?php echo esc_url( $bb_lien['href'] ); ?>"><?php echo esc_html( $bb_lien['label'] ); ?><span aria-hidden="true">→</span></a>
					<?php endforeach; ?>
				</div>
				<?php if ( $bb_menu['cards'] ) : ?>
					<div class="nc-mega__cartes">
						<?php foreach ( $bb_menu['cards'] as $bb_carte ) : ?>
							<a class="nc-carte" href="<?php echo esc_url( $bb_carte['href'] ); ?>">
								<span aria-hidden="true" class="nc-carte__img <?php echo esc_attr( $bb_carte['tx'] ); ?>"><?php echo bb_image_produit_balise( $bb_carte['cle'] ?? '', '', array( 'aria_hidden' => true, 'sizes' => '240px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<span class="nc-carte__corps"><strong><?php echo esc_html( $bb_carte['name'] ); ?></strong><span><?php echo esc_html( $bb_carte['from'] ); ?></span></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</header>

<main id="contenu" tabindex="-1">
