<?php
/**
 * Référencement naturel : balises titre/description, Open Graph, JSON-LD (@graph) et nettoyage du plan du site.
 * Les tarifs lus pour Schema.org viennent exclusivement de WooCommerce (jamais de prix fictif sur « Sur devis »).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nettoie un texte en vue d'une balise meta description (sans HTML, max ~160 caractères).
 */
function bb_seo_texte( string $texte, int $max = 160 ): string {
	$propre = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $texte ) ) );
	if ( mb_strlen( $propre, 'UTF-8' ) <= $max ) {
		return $propre;
	}
	$coupe = mb_substr( $propre, 0, $max - 1, 'UTF-8' );
	$esp   = mb_strrpos( $coupe, ' ', 0, 'UTF-8' );
	if ( false !== $esp && $esp > 80 ) {
		$coupe = mb_substr( $coupe, 0, $esp, 'UTF-8' );
	}
	return rtrim( $coupe, " ,.;:—·" ) . '…';
}

/**
 * Métadonnées SEO de la page courante.
 *
 * @return array{title:string,description:string,url:string,type:string}
 */
function bb_seo_meta(): array {
	$titre = wp_get_document_title();
	$url   = home_url( add_query_arg( array() ) );
	$type  = 'website';
	$desc  = 'Buche & bois à Crépy : bois de chauffage sec et extra sec, bûches compressées et granulés livrés en France métropolitaine et en Belgique.';

	if ( is_404() ) {
		$desc = 'Page introuvable sur Buche & bois. Retrouvez tout notre bois de chauffage, bûches compressées et granulés livrés chez vous.';
	} elseif ( is_front_page() ) {
		$desc = 'Bois de chauffage sec et extra sec, bûches compressées, granulés et poêles à bois livrés en France métropolitaine et Belgique. Offert dès 3 palettes.';
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$produit = wc_get_product( get_queried_object_id() );
		if ( $produit instanceof WC_Product ) {
			$type  = 'product';
			$url   = (string) get_permalink( $produit->get_id() );
			$court = $produit->get_short_description() ?: $produit->get_description();
			$prix  = bb_a_partir( $produit );
			$nom   = bb_nom_court( $produit );
			$base  = $court ? $court : "{$nom} par Buche & bois, prêt à livrer en France métropolitaine et Belgique.";
			$desc  = $prix ? "{$nom} ({$prix}) — {$base}" : $base;
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$url  = bb_url( 'catalogue' );
		$desc = 'Catalogue Buche & bois : bois de chauffage, bûches compressées, granulés ENplus A1, poêles à bois, poêles à granulés et inserts livrés France & Belgique.';
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$terme = get_queried_object();
		if ( $terme instanceof WP_Term ) {
			$lien = get_term_link( $terme );
			if ( ! is_wp_error( $lien ) ) {
				$url = $lien;
			}
			if ( 'poeles-cheminees' === $terme->slug ) {
				$desc = 'Poêles à bois fonte ou acier, poêles à granulés étanches et inserts 7★ Flamme Verte. Vente et livraison appareil seul hors installation en France et Belgique.';
			} else {
				$desc = $terme->description
					? $terme->description
					: sprintf( '%s Buche & bois : formats, prix transparents et livraison partout en France métropolitaine et en Belgique.', $terme->name );
			}
		}
	} elseif ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$type   = 'article';
			$url    = (string) get_permalink( $post );
			$resume = (string) get_post_meta( $post->ID, '_bb_resume', true );
			$desc   = $resume ? $resume : ( has_excerpt( $post ) ? get_the_excerpt( $post ) : $post->post_content );
		}
	} elseif ( is_home() || is_category() ) {
		$url  = bb_url( 'guides' );
		$desc = 'Guides pratiques Buche & bois : choisir son bois de chauffage, optimiser le rendement de son poêle et stocker ses bûches et granulés.';
	} elseif ( is_page( 'livraison' ) ) {
		$url  = bb_url( 'livraison' );
		$desc = 'Zones, délais et tarifs de livraison Buche & bois en France métropolitaine et Belgique. Simulateur par code postal, offerte dès 3 palettes.';
	} elseif ( is_page( 'aide' ) ) {
		$url  = bb_url( 'aide' );
		$desc = 'Questions fréquentes, essences, séchage, livraison et suivi de commande en ligne sur Buche & bois.';
	} elseif ( is_page( 'contact' ) ) {
		$url  = bb_url( 'contact' );
		$desc = 'Contacter Buche & bois à Crépy (Aisne) : conseils, devis sur mesure, demande professionnelle ou réclamation.';
	} elseif ( is_page( 'informations-legales' ) ) {
		$url  = bb_url( 'legal' );
		$desc = 'Conditions générales de vente, mentions légales, politique de confidentialité et gestion des cookies de Buche & bois.';
	} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
		$url  = bb_url( 'panier' );
		$desc = 'Votre panier Buche & bois : vérifiez vos palettes, votre zone de livraison et l’objectif livraison offerte.';
	} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$url  = bb_url( 'commande' );
		$desc = 'Finalisez votre commande Buche & bois en paiement sécurisé 3D Secure ou par virement.';
	} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
		$url  = bb_url( 'compte' );
		$desc = 'Espace client Buche & bois : suivi de vos commandes, téléchargement de vos factures PDF et gestion de vos adresses.';
	}

	return apply_filters(
		'bb_seo_meta',
		array(
			'title'       => $titre,
			'description' => bb_seo_texte( $desc ),
			'url'         => $url,
			'type'        => $type,
		)
	);
}

/**
 * URL d'image Open Graph adaptée à la page courante (produit, guide ou bannière Buche & bois).
 */
function bb_seo_og_image(): string {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$produit = wc_get_product( get_queried_object_id() );
		if ( $produit instanceof WC_Product ) {
			$img = bb_image_produit( bb_produit_cle( $produit ), 'full' );
			if ( $img ) {
				return $img;
			}
		}
	} elseif ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$img = bb_image_guide( $post->post_name, 'full' );
			if ( $img ) {
				return $img;
			}
		}
	}
	return bb_image_scene( 'og-buche-et-bois', 'jpg' ) ?: bb_asset( 'img/logo.png' );
}

/* Titres SEO optimisés (50–60 caractères) sur les pages clés. */
add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$parts['title'] = 'Catalogue bois de chauffage, granulés & poêles';
		} elseif ( function_exists( 'is_product_category' ) && is_product_category( 'poeles-cheminees' ) ) {
			$parts['title'] = 'Poêles à bois, poêles à granulés & inserts (appareil seul)';
		} elseif ( is_home() ) {
			$parts['title'] = 'Guides bois de chauffage, granulés & poêles';
		} elseif ( is_page( 'livraison' ) ) {
			$parts['title'] = 'Livraison bois, granulés & poêles : zones & tarifs';
		} elseif ( is_page( 'contact' ) ) {
			$parts['title'] = 'Contact & devis — Crépy (02) et Saône-et-Loire (71)';
		}
		return $parts;
	},
	20
);

/**
 * Dimensions et texte alternatif de l'image Open Graph selon la page courante.
 *
 * @return array{url:string, width:int, height:int, alt:string}
 */
function bb_seo_og_image_info(): array {
	$og = bb_seo_og_image();
	$m  = bb_seo_meta();
	if ( false !== strpos( $og, 'og-buche-et-bois' ) ) {
		return array(
			'url'    => $og,
			'width'  => 1200,
			'height' => 630,
			'alt'    => 'Buche & bois — bois de chauffage, granulés et poêles',
		);
	}
	return array(
		'url'    => $og,
		'width'  => 1200,
		'height' => 800,
		'alt'    => $m['title'],
	);
}

/* Balises meta description, canonical sur archives, Open Graph, Twitter Cards et theme-color. */
add_action(
	'wp_head',
	static function () {
		$m  = bb_seo_meta();
		$og = bb_seo_og_image_info();
		if ( $m['description'] ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $m['description'] ) );
		}
		if ( ! is_singular() && ! is_404() && ! empty( $m['url'] ) ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $m['url'] ) );
		}
		printf( '<meta name="theme-color" content="#1E0F08">' . "\n" );
		printf( '<meta property="og:site_name" content="Buche &amp; bois">' . "\n" );
		printf( '<meta property="og:locale" content="fr_FR">' . "\n" );
		printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $m['type'] ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $m['title'] ) );
		if ( $m['description'] ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $m['description'] ) );
		}
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $m['url'] ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $og['url'] ) );
		printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $og['width'] );
		printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $og['height'] );
		printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( $og['alt'] ) );
		printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $m['title'] ) );
		if ( $m['description'] ) {
			printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $m['description'] ) );
		}
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $og['url'] ) );
	},
	2
);

/**
 * Fil d'Ariane structuré de la page courante (miroir du fil affiché).
 *
 * @return array<int, array{0:string,1:string}>
 */
function bb_seo_ariane(): array {
	if ( is_front_page() || is_404() ) {
		return array();
	}
	$items = array( array( 'Accueil', bb_url( 'accueil' ) ) );

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$items[] = array( 'Catalogue', bb_url( 'catalogue' ) );
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$items[] = array( 'Catalogue', bb_url( 'catalogue' ) );
		$terme   = get_queried_object();
		if ( $terme instanceof WP_Term ) {
			$lien    = get_term_link( $terme );
			$items[] = array( $terme->name, is_wp_error( $lien ) ? bb_url( 'catalogue' ) : $lien );
		}
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$produit = wc_get_product( get_queried_object_id() );
		if ( $produit instanceof WC_Product ) {
			$items[] = array( 'Catalogue', bb_url( 'catalogue' ) );
			$fam     = (string) get_post_meta( $produit->get_id(), '_bb_famille', true );
			$rayon   = (string) get_post_meta( $produit->get_id(), '_bb_rayon', true );
			if ( $rayon ) {
				$items[] = array( $rayon, bb_url_rayon( $fam ) );
			}
			$items[] = array( bb_nom_court( $produit ), (string) get_permalink( $produit->get_id() ) );
		}
	} elseif ( is_singular( 'post' ) ) {
		$items[] = array( 'Guides', bb_url( 'guides' ) );
		$items[] = array( get_the_title(), (string) get_permalink() );
	} elseif ( is_home() ) {
		$items[] = array( 'Guides', bb_url( 'guides' ) );
	} elseif ( is_category() ) {
		$items[] = array( 'Guides', bb_url( 'guides' ) );
		$terme   = get_queried_object();
		if ( $terme instanceof WP_Term ) {
			$lien    = get_term_link( $terme );
			$items[] = array( $terme->name, is_wp_error( $lien ) ? bb_url( 'guides' ) : $lien );
		}
	} elseif ( is_page( array( 'livraison', 'aide', 'contact', 'informations-legales' ) ) ) {
		$items[] = array( get_the_title(), (string) get_permalink() );
	} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
		$items[] = array( 'Mon compte', bb_url( 'compte' ) );
	} else {
		return array();
	}

	return $items;
}

/**
 * Détails d'expédition et politique de retour Schema.org pour les fiches WooCommerce.
 */
function bb_seo_schema_livraison_retour( WC_Product $produit ): array {
	$fam     = (string) get_post_meta( $produit->get_id(), '_bb_famille', true );
	$est_vrac = 'vrac' === $fam || 'BB-GV' === (string) $produit->get_sku();
	$est_poele = 'poeles' === $fam;
	$jmin    = $est_vrac ? 15 : ( 'granule' === $fam ? 7 : 5 );
	$jmax    = $est_vrac ? 28 : ( 'granule' === $fam ? 12 : 10 );

	$zones = array();
	foreach ( array( 'FR', 'BE' ) as $pays ) {
		$zones[] = array(
			'@type'               => 'OfferShippingDetails',
			'shippingDestination' => array(
				'@type'          => 'DefinedRegion',
				'addressCountry' => $pays,
			),
			'deliveryTime'        => array(
				'@type'       => 'ShippingDeliveryTime',
				'handlingTime' => array(
					'@type'    => 'QuantitativeValue',
					'minValue' => 1,
					'maxValue' => 2,
					'unitCode' => 'DAY',
				),
				'transitTime' => array(
					'@type'    => 'QuantitativeValue',
					'minValue' => $jmin,
					'maxValue' => $jmax,
					'unitCode' => 'DAY',
				),
			),
		);
		if ( ! $est_poele && ! $est_vrac ) {
			$zones[ count( $zones ) - 1 ]['shippingRate'] = array(
				'@type'    => 'MonetaryAmount',
				'value'    => '35.00',
				'currency' => 'EUR',
			);
		}
	}

	$retour = array(
		'@type'                => 'MerchantReturnPolicy',
		'applicableCountry'    => array( 'FR', 'BE' ),
		'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
		'merchantReturnDays'   => 14,
		'returnMethod'         => 'https://schema.org/ReturnByMail',
		'returnFees'           => 'https://schema.org/ReturnShippingFees',
	);

	return array(
		'shipping' => $zones,
		'return'   => $retour,
	);
}

/**
 * Bloc Schema.org Product bâti uniquement sur les données et tarifs WooCommerce réels.
 */
function bb_seo_schema_produit( WC_Product $produit ): array {
	$url   = (string) get_permalink( $produit->get_id() );
	$nom   = bb_nom_court( $produit );
	$desc  = bb_seo_texte( $produit->get_short_description() ?: $produit->get_description() ?: $nom, 300 );
	$fam   = (string) get_post_meta( $produit->get_id(), '_bb_famille', true );
	$rayon = (string) get_post_meta( $produit->get_id(), '_bb_rayon', true );
	$lr    = bb_seo_schema_livraison_retour( $produit );

	$img    = bb_image_produit( bb_produit_cle( $produit ), 'full' );
	$schema = array(
		'@type'       => 'Product',
		'@id'         => $url . '#product',
		'name'        => $nom,
		'sku'         => (string) $produit->get_sku(),
		'description' => $desc,
		'url'         => $url,
		'brand'       => array(
			'@type' => 'Brand',
			'name'  => 'Buche & bois',
		),
		'seller'      => array( '@id' => home_url( '/#organization' ) ),
	);
	if ( $img ) {
		$schema['image'] = $img;
	}
	if ( $rayon ) {
		$schema['category'] = $rayon;
	}

	$props = array();
	foreach ( (array) get_post_meta( $produit->get_id(), '_bb_specs', true ) as $ligne ) {
		if ( is_array( $ligne ) && count( $ligne ) >= 2 && '' !== trim( (string) $ligne[0] ) && '' !== trim( (string) $ligne[1] ) ) {
			$props[] = array(
				'@type' => 'PropertyValue',
				'name'  => (string) $ligne[0],
				'value' => (string) $ligne[1],
			);
		}
	}
	if ( 'poeles' === $fam ) {
		$props[] = array(
			'@type' => 'PropertyValue',
			'name'  => 'Installation',
			'value' => "Vente et livraison de l'appareil seul, hors installation",
		);
	}
	if ( $props ) {
		$schema['additionalProperty'] = $props;
	}

	$offres = array();
	$prix   = array();
	if ( $produit->is_type( 'variable' ) ) {
		foreach ( $produit->get_children() as $vid ) {
			$v = wc_get_product( (int) $vid );
			if ( ! ( $v instanceof WC_Product ) || 'publish' !== $v->get_status() || '' === $v->get_price() ) {
				continue;
			}
			$montant  = (float) wc_get_price_including_tax( $v );
			$prix[]   = $montant;
			$offres[] = array(
				'@type'                  => 'Offer',
				'name'                   => $v->get_name(),
				'sku'                    => (string) $v->get_sku(),
				'price'                  => number_format( $montant, 2, '.', '' ),
				'priceCurrency'          => 'EUR',
				'availability'           => $v->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition'          => 'https://schema.org/NewCondition',
				'url'                    => $url,
				'seller'                 => array( '@id' => home_url( '/#organization' ) ),
				'shippingDetails'        => $lr['shipping'],
				'hasMerchantReturnPolicy' => $lr['return'],
			);
		}
	} elseif ( '' !== $produit->get_price() ) {
		$montant  = (float) wc_get_price_including_tax( $produit );
		$prix[]   = $montant;
		$offres[] = array(
			'@type'                  => 'Offer',
			'sku'                    => (string) $produit->get_sku(),
			'price'                  => number_format( $montant, 2, '.', '' ),
			'priceCurrency'          => 'EUR',
			'availability'           => $produit->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'itemCondition'          => 'https://schema.org/NewCondition',
			'url'                    => $url,
			'seller'                 => array( '@id' => home_url( '/#organization' ) ),
			'shippingDetails'        => $lr['shipping'],
			'hasMerchantReturnPolicy' => $lr['return'],
		);
	}

	if ( count( $offres ) > 1 ) {
		$schema['offers'] = array(
			'@type'         => 'AggregateOffer',
			'priceCurrency' => 'EUR',
			'lowPrice'      => number_format( min( $prix ), 2, '.', '' ),
			'highPrice'     => number_format( max( $prix ), 2, '.', '' ),
			'offerCount'    => count( $offres ),
			'offers'        => $offres,
		);
	} elseif ( 1 === count( $offres ) ) {
		$schema['offers'] = $offres[0];
	}

	return $schema;
}

/* Données structurées JSON-LD : WebSite, Organization, HomeGoodsStore (Crépy + Bassy), BreadcrumbList, Product, FAQPage, Article. */
add_action(
	'wp_head',
	static function () {
		$accueil = home_url( '/' );
		$tel     = bb_contact( 'telephone' ) ?: '+33 6 44 65 77 06';
		$mail    = bb_contact( 'email' ) ?: 'info@buche-et-bois.fr';
		$photo   = bb_image_scene( 'og-buche-et-bois', 'jpg' ) ?: bb_asset( 'img/logo.png' );
		$horaire = array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
				'opens'     => '07:00',
				'closes'    => '19:30',
			),
		);
		$adr_crepy = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => '32 avenue de Laon',
			'postalCode'      => '02870',
			'addressLocality' => 'Crépy',
			'addressCountry'  => 'FR',
		);
		$adr_bassy = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => '205 route de Jeangle - Bassy',
			'postalCode'      => '71260',
			'addressLocality' => 'Saint-Gengoux-de-Scissé',
			'addressCountry'  => 'FR',
		);

		$graphe = array(
			array(
				'@type'           => 'WebSite',
				'@id'             => $accueil . '#website',
				'url'             => $accueil,
				'name'            => 'Buche & bois',
				'inLanguage'      => 'fr-FR',
				'publisher'       => array( '@id' => $accueil . '#organization' ),
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => bb_url( 'catalogue' ) . '?s={search_term_string}',
					'query-input' => 'required name=search_term_string',
				),
			),
			array(
				'@type'        => 'Organization',
				'@id'          => $accueil . '#organization',
				'name'         => 'Buche & bois',
				'legalName'    => bb_contact( 'entreprise' ) ?: 'Entreprise BIENAIME',
				'description'  => 'Vente et livraison en France métropolitaine et Belgique de bois de chauffage sec et extra sec, bûches compressées, granulés de bois ENplus A1, poêles à bois, poêles à granulés et inserts (appareil seul, hors installation).',
				'url'          => $accueil,
				'logo'         => bb_asset( 'img/logo.png' ),
				'email'        => $mail,
				'telephone'    => $tel,
				'taxID'        => '900841396',
				'vatID'        => 'FR22900841396',
				'identifier'   => '900 841 396',
				'address'      => $adr_crepy,
				'knowsAbout'   => array(
					'Bois de chauffage sec et extra sec',
					'Bûches compressées densifiées',
					'Granulés de bois ENplus A1 et DINplus',
					'Poêles à bois fonte et acier',
					'Poêles à granulés étanches',
					'Inserts de cheminée Flamme Verte',
				),
				'contactPoint' => array(
					'@type'             => 'ContactPoint',
					'telephone'         => $tel,
					'email'             => $mail,
					'contactType'       => 'customer service',
					'areaServed'        => array( 'FR', 'BE' ),
					'availableLanguage' => 'French',
				),
			),
			array(
				'@type'                     => 'HomeGoodsStore',
				'@id'                       => $accueil . '#localbusiness-crepy',
				'name'                      => 'Buche & bois — Siège & centre logistique (Crépy)',
				'url'                       => $accueil,
				'image'                     => $photo,
				'telephone'                 => $tel,
				'email'                     => $mail,
				'priceRange'                => '€€',
				'address'                   => $adr_crepy,
				'geo'                       => array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => 49.6058,
					'longitude' => 3.5137,
				),
				'openingHoursSpecification' => $horaire,
				'areaServed'                => array( 'FR', 'BE' ),
				'parentOrganization'        => array( '@id' => $accueil . '#organization' ),
			),
			array(
				'@type'                     => 'HomeGoodsStore',
				'@id'                       => $accueil . '#localbusiness-bassy',
				'name'                      => 'Buche & bois — Entrepôt régional (Saône-et-Loire)',
				'url'                       => $accueil,
				'image'                     => $photo,
				'telephone'                 => $tel,
				'email'                     => $mail,
				'priceRange'                => '€€',
				'address'                   => $adr_bassy,
				'geo'                       => array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => 46.4639,
					'longitude' => 4.7731,
				),
				'openingHoursSpecification' => $horaire,
				'areaServed'                => array( 'FR', 'BE' ),
				'parentOrganization'        => array( '@id' => $accueil . '#organization' ),
			),
		);

		$ariane = bb_seo_ariane();
		if ( count( $ariane ) >= 2 ) {
			$elements = array();
			foreach ( $ariane as $i => list( $libelle, $lien ) ) {
				$elements[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => $libelle,
					'item'     => $lien,
				);
			}
			$graphe[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $elements,
			);
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$produit = wc_get_product( get_queried_object_id() );
			if ( $produit instanceof WC_Product ) {
				$graphe[] = bb_seo_schema_produit( $produit );
				$faq_p    = array();
				foreach ( (array) get_post_meta( $produit->get_id(), '_bb_faq', true ) as $qa ) {
					if ( is_array( $qa ) && count( $qa ) >= 2 && '' !== trim( (string) $qa[0] ) && '' !== trim( (string) $qa[1] ) ) {
						$faq_p[] = array(
							'@type'          => 'Question',
							'name'           => (string) $qa[0],
							'acceptedAnswer' => array(
								'@type' => 'Answer',
								'text'  => (string) $qa[1],
							),
						);
					}
				}
				if ( $faq_p ) {
					$graphe[] = array(
						'@type'      => 'FAQPage',
						'mainEntity' => $faq_p,
					);
				}
			}
		} elseif ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$url      = (string) get_permalink( $post );
				$resume   = (string) get_post_meta( $post->ID, '_bb_resume', true );
				$article  = array(
					'@type'            => 'Article',
					'@id'              => $url . '#article',
					'headline'         => get_the_title( $post ),
					'description'      => bb_seo_texte( $resume ?: $post->post_content, 240 ),
					'datePublished'    => get_the_date( 'c', $post ),
					'dateModified'     => get_the_modified_date( 'c', $post ),
					'inLanguage'       => 'fr-FR',
					'mainEntityOfPage' => $url,
					'author'           => array( '@id' => $accueil . '#organization' ),
					'publisher'        => array( '@id' => $accueil . '#organization' ),
				);
				$img_art = bb_image_guide( $post->post_name, 'full' );
				if ( $img_art ) {
					$article['image'] = $img_art;
				}
				$graphe[] = $article;
			}
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graphe,
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
			)
		);
	},
	25
);

/* Plan du site : pas d'auteurs publics ni de pages transactionnelles (panier, commande, compte). */
add_filter(
	'wp_sitemaps_add_provider',
	static function ( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( array $args, string $post_type ): array {
		if ( 'page' !== $post_type || ! function_exists( 'wc_get_page_id' ) ) {
			return $args;
		}
		$exclure = array_values(
			array_filter(
				array(
					(int) wc_get_page_id( 'cart' ),
					(int) wc_get_page_id( 'checkout' ),
					(int) wc_get_page_id( 'myaccount' ),
				),
				static fn( $id ) => $id > 0
			)
		);
		if ( $exclure ) {
			$args['post__not_in'] = array_values( array_unique( array_merge( (array) ( $args['post__not_in'] ?? array() ), $exclure ) ) );
		}
		return $args;
	},
	10,
	2
);

/* Plan du site product_cat : uniquement les 5 rayons principaux (sans sous-catégories à 1 produit). */
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	static function ( array $args, string $taxonomy ): array {
		if ( 'product_cat' === $taxonomy ) {
			$args['parent'] = 0;
		}
		return $args;
	},
	10,
	2
);

/* Endpoint GEO /llms.txt : synthèse structurée pour moteurs IA (ChatGPT, Perplexity, Claude, Gemini). */
add_action(
	'template_redirect',
	static function () {
		$uri = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
		$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
		if ( 'llms.txt' !== $path ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=UTF-8', true );
		header( 'Cache-Control: public, max-age=3600', true );
		header( 'X-Robots-Tag: noindex', true );

		$lignes = array(
			'# Buche & bois',
			'',
			'> Spécialiste français du bois de chauffage sec (< 23 %) et extra sec (< 15 %), des bûches compressées, des granulés de bois ENplus A1 / DINplus et des poêles à bois, poêles à granulés et inserts Flamme Verte 7★ (vente et livraison appareil seul, hors installation).',
			'',
			'## Identité & implantations',
			'- Enseigne : ' . bb_contact( 'raison_sociale' ) . ' (' . bb_contact( 'entreprise' ) . ')',
			'- Forme juridique : ' . bb_contact( 'forme_juridique' ) . ' · Capital ' . bb_contact( 'capital' ),
			'- SIREN : 900 841 396 · TVA : ' . bb_contact( 'tva' ) . ' · Code APE : ' . bb_contact( 'code_ape' ),
			'- Siège social & centre logistique : ' . bb_contact( 'adresse' ),
			'- Entrepôt régional : ' . bb_contact( 'entrepots_regionaux' ),
			'- Contact : ' . bb_contact( 'telephone_affiche' ) . ' · ' . bb_contact( 'email' ) . ' · ' . bb_contact( 'horaires' ),
			'',
			'## Livraison & conditions commerciales',
			'- Zones desservies : France métropolitaine (hors Corse) et Belgique.',
			'- Tarifs livraison palettes : 10 € à 35 € TTC selon la zone, **livraison offerte dès 3 palettes** (avec une boîte d’allume-feux offerte).',
			'- Délais : 5 à 10 jours ouvrés (bois et bûches compressées), 7 à 12 jours ouvrés (granulés en sacs), 3 à 4 semaines (granulés en vrac soufflés jusqu’à 30 m). Prise de rendez-vous 48 h avant.',
			'- Poêles & inserts : tous les appareils sont vendus et livrés neufs sur palette **appareil seul, hors installation** (pose et raccordement à confier à un installateur RGE Qualibois).',
			'- Droit de rétractation : 14 jours (art. L221-23 du Code de la consommation, hors granulés soufflés en vrac).',
			'',
			'## Catalogue produits & tarifs TTC',
		);

		if ( function_exists( 'wc_get_products' ) ) {
			$prods = wc_get_products(
				array(
					'status'  => 'publish',
					'limit'   => -1,
					'orderby' => 'menu_order',
					'order'   => 'ASC',
				)
			);
			foreach ( $prods as $p ) {
				$id    = $p->get_id();
				$fam   = (string) get_post_meta( $id, '_bb_famille', true );
				$rayon = (string) get_post_meta( $id, '_bb_rayon', true );
				$prix  = bb_a_partir( $p );
				$note  = ( 'poeles' === $fam ) ? ' [appareil seul, hors installation]' : '';
				$specs = array();
				foreach ( (array) get_post_meta( $id, '_bb_specs', true ) as $sp ) {
					if ( is_array( $sp ) && count( $sp ) >= 2 ) {
						$specs[] = $sp[0] . ': ' . $sp[1];
					}
				}
				$lignes[] = sprintf(
					'- [%s](%s) (%s, SKU %s) — %s%s%s',
					bb_nom_court( $p ),
					get_permalink( $id ),
					$rayon ?: $fam,
					$p->get_sku(),
					$prix,
					$note,
					$specs ? ' — ' . implode( ' ; ', array_slice( $specs, 0, 4 ) ) : ''
				);
			}
		}

		$lignes[] = '';
		$lignes[] = '## Pages & guides utiles';
		$lignes[] = '- [Catalogue complet](' . bb_url( 'catalogue' ) . ')';
		$lignes[] = '- [Livraison, zones et tarifs](' . bb_url( 'livraison' ) . ')';
		$lignes[] = '- [Aide, FAQ & suivi de commande](' . bb_url( 'aide' ) . ')';
		$lignes[] = '- [Contact & devis](' . bb_url( 'contact' ) . ')';
		$lignes[] = '- [CGV & mentions légales](' . bb_url( 'legal' ) . ')';
		if ( function_exists( 'bb_guides_liste' ) ) {
			foreach ( bb_guides_liste() as $g ) {
				$lignes[] = '- [Guide : ' . $g['titre'] . '](' . $g['url'] . ')';
			}
		}

		echo implode( "\n", $lignes ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	},
	1
);

/* robots.txt : blocage des URLs transactionnelles / filtres + accueil des bots de recherche IA + /llms.txt. */
add_filter(
	'robots_txt',
	static function ( string $output ): string {
		$ajout = array(
			'Disallow: /panier/',
			'Disallow: /commande/',
			'Disallow: /mon-compte/',
			'Disallow: /cart/',
			'Disallow: /checkout/',
			'Disallow: /my-account/',
			'Disallow: /*?s=',
			'Disallow: /*?orderby=',
			'Disallow: /*?sujet=',
			'',
			'User-agent: OAI-SearchBot',
			'Allow: /',
			'',
			'User-agent: PerplexityBot',
			'Allow: /',
			'',
			'User-agent: Claude-SearchBot',
			'Allow: /',
			'',
			'User-agent: ChatGPT-User',
			'Allow: /',
			'',
			'# LLMs: ' . home_url( '/llms.txt' ),
		);
		return rtrim( $output ) . "\n" . implode( "\n", $ajout ) . "\n";
	},
	100
);
