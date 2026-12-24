<?php
/**
 * Buche & bois — amorce du thème.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

define( 'BB_VERSION', '0.1.0' );
define( 'BB_DIR', get_template_directory() );
define( 'BB_URI', get_template_directory_uri() );

require_once BB_DIR . '/inc/helpers.php';
require_once BB_DIR . '/inc/emails.php';
require_once BB_DIR . '/inc/smtp.php';
require_once BB_DIR . '/inc/preprod.php';
require_once BB_DIR . '/inc/securite.php';
require_once BB_DIR . '/inc/turnstile.php';
require_once BB_DIR . '/inc/setup.php';
require_once BB_DIR . '/inc/urls.php';
require_once BB_DIR . '/inc/assets.php';
require_once BB_DIR . '/inc/catalogue/meta.php';
require_once BB_DIR . '/inc/catalogue/produits.php';
require_once BB_DIR . '/inc/catalogue/catalogue.php';
require_once BB_DIR . '/inc/catalogue/fiche.php';
require_once BB_DIR . '/inc/catalogue/sync.php';
require_once BB_DIR . '/inc/panier.php';
require_once BB_DIR . '/inc/livraison/livraison.php';
require_once BB_DIR . '/inc/commande/tunnel.php';
require_once BB_DIR . '/inc/commande/panier-abandonne.php';
require_once BB_DIR . '/inc/commande/statuts.php';
require_once BB_DIR . '/inc/commande/statistiques.php';
require_once BB_DIR . '/inc/commande/numero.php';
require_once BB_DIR . '/inc/commande/virement.php';
require_once BB_DIR . '/inc/commande/paiement-carte.php';
require_once BB_DIR . '/inc/commande/sms-verification.php';
require_once BB_DIR . '/inc/compte/facture.php';
require_once BB_DIR . '/inc/compte/compte.php';
require_once BB_DIR . '/inc/compte/adresses.php';
require_once BB_DIR . '/inc/compte/lien-connexion.php';
require_once BB_DIR . '/inc/store-api.php';
require_once BB_DIR . '/inc/rest.php';
require_once BB_DIR . '/inc/navigation.php';
require_once BB_DIR . '/inc/reglages.php';
require_once BB_DIR . '/inc/identite.php';
require_once BB_DIR . '/inc/meteo.php';
require_once BB_DIR . '/inc/accueil.php';
require_once BB_DIR . '/inc/entree.php';
require_once BB_DIR . '/inc/seo.php';
require_once BB_DIR . '/inc/google-shopping.php';
require_once BB_DIR . '/inc/cookies.php';
require_once BB_DIR . '/inc/analytics.php';
require_once BB_DIR . '/inc/formulaires.php';
require_once BB_DIR . '/inc/guides.php';
require_once BB_DIR . '/inc/pages/livraison.php';
require_once BB_DIR . '/inc/pages/zones-locales.php';
require_once BB_DIR . '/inc/pages/aide.php';
require_once BB_DIR . '/inc/pages/contact.php';
require_once BB_DIR . '/inc/pages/legal.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once BB_DIR . '/inc/cli/catalogue.php';
	require_once BB_DIR . '/inc/cli/site.php';
	require_once BB_DIR . '/inc/cli/commande.php';
	require_once BB_DIR . '/inc/cli/guides.php';
	require_once BB_DIR . '/inc/cli/email.php';
}

// Pilot redirect (ajouté par trash/pilot-redirect.sh)
require_once get_stylesheet_directory() . "/inc/pilot-redirect.php";
