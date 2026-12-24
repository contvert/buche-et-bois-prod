<?php
/**
 * WP-CLI : mise en place du site (pages, permaliens, réglages WooCommerce).
 *
 *   wp bb site installer
 *
 * Idempotent. Ne touche à aucun contenu existant (pages retrouvées par leur slug).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes de mise en place.
 */
class BB_CLI_Site {

	/** Pages : slug => titre. */
	private const PAGES = array(
		'accueil'              => 'Accueil',
		'catalogue'            => 'Catalogue',
		'panier'               => 'Panier',
		'commande'             => 'Commande',
		'mon-compte'           => 'Mon compte',
		'aide'                 => 'Aide',
		'contact'              => 'Contact',
		'livraison'            => 'Livraison',
		'guides'               => 'Guides',
		'informations-legales' => 'Informations légales',
	);

	/**
	 * Crée les pages, règle les permaliens et WooCommerce.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb site installer
	 *
	 * @when after_wp_load
	 */
	public function installer(): void {
		$ids = array();
		foreach ( self::PAGES as $slug => $titre ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				$ids[ $slug ] = (int) $page->ID;
				continue;
			}
			$contenu = '';
			if ( 'panier' === $slug ) {
				$contenu = '[woocommerce_cart]';
			} elseif ( 'commande' === $slug ) {
				$contenu = '[woocommerce_checkout]';
			} elseif ( 'mon-compte' === $slug ) {
				$contenu = '[woocommerce_my_account]';
			}
			$ids[ $slug ] = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $titre,
					'post_name'    => $slug,
					'post_content' => $contenu,
				)
			);
			WP_CLI::log( "Page créée : $titre" );
		}

		// Accueil statique + page des articles (guides).
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['accueil'] );
		update_option( 'page_for_posts', $ids['guides'] );
		update_option( 'wp_page_for_privacy_policy', $ids['informations-legales'] );

		// Pages WooCommerce (panier et commande classiques, restylés en tunnel).
		update_option( 'woocommerce_shop_page_id', $ids['catalogue'] );
		update_option( 'woocommerce_cart_page_id', $ids['panier'] );
		update_option( 'woocommerce_checkout_page_id', $ids['commande'] );
		update_option( 'woocommerce_myaccount_page_id', $ids['mon-compte'] );
		update_option( 'woocommerce_terms_page_id', $ids['informations-legales'] );

		// Boutique : France, euro, prix TTC saisis.
		update_option( 'woocommerce_default_country', 'FR' );
		update_option( 'woocommerce_store_address', '32 avenue de Laon' );
		update_option( 'woocommerce_store_city', 'Crépy' );
		update_option( 'woocommerce_store_postcode', '02870' );
		update_option( 'woocommerce_currency', 'EUR' );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		update_option( 'woocommerce_price_thousand_sep', ' ' );
		update_option( 'woocommerce_price_decimal_sep', ',' );
		update_option( 'woocommerce_price_num_decimals', '2' );
		update_option( 'woocommerce_allowed_countries', 'specific' );
		update_option( 'woocommerce_specific_allowed_countries', array( 'FR', 'BE' ) );
		update_option( 'woocommerce_ship_to_countries', 'specific' );
		update_option( 'woocommerce_specific_ship_to_countries', array( 'FR', 'BE' ) );
		update_option( 'woocommerce_prices_include_tax', 'yes' );
		// Taux de TVA non saisi : à valider (voir docs/a-completer.md). Les prix affichés sont TTC.
		update_option( 'woocommerce_calc_taxes', 'no' );
		update_option( 'woocommerce_weight_unit', 'kg' );
		update_option( 'woocommerce_dimension_unit', 'cm' );
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		update_option( 'woocommerce_registration_generate_username', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );
		foreach ( array( 'orders' => 'commandes', 'view-order' => 'commande', 'edit-address' => 'adresses', 'edit-account' => 'informations', 'lost-password' => 'mot-de-passe-oublie', 'customer-logout' => 'deconnexion' ) as $endpoint => $slug ) {
			$option = 'customer-logout' === $endpoint ? 'woocommerce_logout_endpoint' : 'woocommerce_myaccount_' . str_replace( '-', '_', $endpoint ) . '_endpoint';
			update_option( $option, $slug );
		}
		// Le même processus WP-CLI avait chargé les anciennes options avant leur modification.
		WC()->query->init_query_vars();
		WC()->query->add_endpoints();
		update_option( 'woocommerce_cart_redirect_after_add', 'no' );
		update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
		update_option( 'woocommerce_coming_soon', 'no' );
		update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
		update_option( 'woocommerce_analytics_scheduled_import', 'no' );

		// URL propres en français.
		update_option(
			'woocommerce_permalinks',
			array(
				'product_base'           => '/produit',
				'category_base'          => 'rayon',
				'tag_base'               => 'appareil',
				'attribute_base'         => '',
				'use_verbose_page_rules' => false,
			)
		);
		update_option( 'permalink_structure', '/guides/%postname%/' );
		update_option( 'category_base', 'theme-guide' );
		update_option( 'tag_base', 'mot-cle' );
		flush_rewrite_rules( false );

		$this->zone_livraison();
		$this->paiement();

		update_option( 'blogname', 'Buche & bois' );
		update_option( 'blogdescription', 'Le bois, la chaleur et la confiance.' );
		update_option( 'timezone_string', 'Europe/Paris' );
		update_option( 'date_format', 'j F Y' );
		update_option( 'time_format', 'G\hi' );

		WP_CLI::success( 'Site installé.' );
	}

	/**
	 * Paiement et tunnel : virement (BACS) et carte (Stripe), textes de la maquette.
	 * Les clés Stripe et l'IBAN ne sont jamais écrits ici : à saisir dans l'administration (voir docs/deploiement.md).
	 */
	private function paiement(): void {
		$bacs = (array) get_option( 'woocommerce_bacs_settings', array() );
		update_option(
			'woocommerce_bacs_settings',
			array_merge(
				$bacs,
				array(
					'enabled'      => 'yes',
					'title'        => 'Virement SEPA',
					'description'  => 'IBAN envoyé par e-mail · 24 à 48 h',
					'instructions' => 'Après validation, nos coordonnées bancaires (IBAN / BIC) vous sont envoyées par e-mail. Votre commande est préparée dès réception du paiement, en général sous 24 à 48 h selon votre banque.',
				)
			)
		);
		$stripe = (array) get_option( 'woocommerce_stripe_settings', array() );
		update_option(
			'woocommerce_stripe_settings',
			array_merge(
				$stripe,
				array(
					'title'       => 'Carte bancaire',
					'description' => 'Visa, Mastercard, Maestro, Amex · 3D Secure',
				)
			)
		);
		update_option( 'woocommerce_enable_coupons', 'no' );
		update_option( 'woocommerce_ship_to_destination', 'billing_only' );
		update_option( 'woocommerce_checkout_phone_field', 'required' );
		update_option( 'woocommerce_checkout_company_field', 'hidden' );
		update_option( 'woocommerce_checkout_address_2_field', 'hidden' );
		update_option( 'woocommerce_checkout_highlight_required_fields', 'yes' );
		update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );
		// « Terminée » est devenue l'étape « Livrée » du suivi : l'e-mail natif le dit.
		$livree = (array) get_option( 'woocommerce_customer_completed_order_settings', array() );
		update_option(
			'woocommerce_customer_completed_order_settings',
			array_merge(
				array(
					'enabled'            => 'yes',
					'subject'            => 'Votre commande {order_number} est livrée',
					'heading'            => 'Commande livrée',
					'additional_content' => 'Merci pour votre confiance. Un souci à la réception ? Signalez-le sous 48 h depuis votre espace client ou au ' . bb_contact( 'telephone_affiche' ) . '.',
					'email_type'         => 'html',
				),
				array_filter( $livree, static fn( $v ) => '' !== $v )
			)
		);
		update_option( 'woocommerce_email_from_name', bb_contact( 'raison_sociale' ) );
		update_option( 'woocommerce_email_from_address', bb_contact( 'email' ) );
		update_option( 'woocommerce_email_base_color', '#D2232A' );
		update_option( 'woocommerce_email_background_color', '#F4EDE3' );
		update_option( 'woocommerce_email_body_background_color', '#FFFFFF' );
		update_option( 'woocommerce_email_text_color', '#1E0F08' );
		update_option( 'woocommerce_email_footer_text_color', '#3B2418' );
		update_option( 'woocommerce_email_header_image', bb_asset( 'img/logo-clair.png' ) );
		WP_CLI::log( 'Paiement : virement activé (IBAN à saisir), carte Stripe à configurer (clés).' );
	}

	/**
	 * Zone d'expédition « France métropolitaine & Belgique » avec la méthode « Livraison Buche & bois ».
	 * La Corse et l'outre-mer sont refusés par la méthode elle-même (aucun tarif, message dédié).
	 */
	private function zone_livraison(): void {
		$nom  = 'France métropolitaine & Belgique';
		$zone = null;
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			if ( $nom === $z['zone_name'] ) {
				$zone = new WC_Shipping_Zone( $z['id'] );
				break;
			}
		}
		if ( ! $zone ) {
			$zone = new WC_Shipping_Zone();
			$zone->set_zone_name( $nom );
			$zone->set_zone_order( 0 );
			$zone->add_location( 'FR', 'country' );
			$zone->add_location( 'BE', 'country' );
			$zone->save();
			WP_CLI::log( "Zone d'expédition créée : $nom" );
		}
		$methodes = wp_list_pluck( $zone->get_shipping_methods(), 'id' );
		if ( ! in_array( 'bb_livraison', $methodes, true ) ) {
			$zone->add_shipping_method( 'bb_livraison' );
			WP_CLI::log( 'Méthode « Livraison Buche & bois » ajoutée à la zone.' );
		}
		update_option( 'woocommerce_shipping_cost_requires_address', 'yes' );
		update_option( 'woocommerce_enable_shipping_calc', 'yes' );
		update_option( 'woocommerce_shipping_calc_enable_city', 'no' );
	}
}

WP_CLI::add_command( 'bb site', 'BB_CLI_Site' );
