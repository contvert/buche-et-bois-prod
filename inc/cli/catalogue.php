<?php
/**
 * WP-CLI : import du catalogue.
 *
 *   wp bb catalogue importer
 *
 * Sources : data/produits.json (SKU, catégories, prix, types de livraison — identiques au CSV du pack)
 *         + data/fiches.json (options, unités, prix unitaires, textes de fiche — extraits de la maquette).
 * Idempotent : un produit existant (même SKU) est mis à jour, jamais dupliqué.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes du catalogue Buche & bois.
 */
class BB_CLI_Catalogue {

	/** Attributs globaux : slug => libellé. */
	private const ATTRIBUTS = array(
		'longueur'        => 'Longueur',
		'format'          => 'Volume / Format',
		'quantite'        => 'Quantité',
		'conditionnement' => 'Conditionnement',
	);

	/** Produits mis en avant (colonne « Is featured? » du CSV). */
	private const VEDETTES = array( 'BB-BES', 'BB-BS', 'BB-BC', 'BB-GP' );

	/** Appareils (étiquettes produit) : slug => libellé. */
	private const APPAREILS = array(
		'poele'    => 'Poêle',
		'insert'   => 'Insert',
		'cheminee' => 'Cheminée',
		'granule'  => 'Poêle à granulés',
	);

	/** Conditionnements (filtre catalogue) : valeur produits.json => libellé. */
	private const CONDITIONNEMENTS = array(
		'palette' => 'Palette',
		'sacs'    => 'Sacs',
		'vrac'    => 'Vrac',
	);

	/**
	 * Importe (ou met à jour) les 11 produits du catalogue.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb catalogue importer
	 *
	 * @when after_wp_load
	 */
	public function importer(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			WP_CLI::error( 'WooCommerce doit être actif.' );
		}
		$catalogue = bb_donnees( 'produits' );
		$fiches    = bb_donnees( 'fiches' )['fiches'] ?? array();
		if ( empty( $catalogue['produits'] ) || ! $fiches ) {
			WP_CLI::error( 'data/produits.json ou data/fiches.json introuvable (lancer « bun run fiches »).' );
		}
		$par_sku = array();
		foreach ( $fiches as $fiche ) {
			$par_sku[ $fiche['sku'] ] = $fiche;
		}

		$this->creer_attributs();
		$this->creer_rayon( 'Poêles & cheminées', 0, 'poeles-cheminees' );

		$ids = array();
		foreach ( $catalogue['produits'] as $ordre => $source ) {
			$fiche = $par_sku[ $source['sku'] ] ?? null;
			if ( ! $fiche ) {
				WP_CLI::warning( 'Pas de fiche pour ' . $source['sku'] . ' : ignoré.' );
				continue;
			}
			$ids[ $fiche['id'] ] = $this->importer_produit( $source, $fiche, $ordre );
		}

		// Deuxième passe (tous les produits et variations existent) : ventes croisées et cartes du catalogue.
		$cartes = bb_donnees( 'catalogue' )['cartes'] ?? array();
		foreach ( $fiches as $fiche ) {
			if ( empty( $ids[ $fiche['id'] ] ) ) {
				continue;
			}
			$produit = wc_get_product( $ids[ $fiche['id'] ] );
			$croises = array_values( array_filter( array_map( static fn( $x ) => $ids[ $x ] ?? 0, (array) $fiche['xs'] ) ) );
			$produit->set_cross_sell_ids( $croises );
			if ( isset( $cartes[ $fiche['id'] ] ) ) {
				$produit->update_meta_data( '_bb_carte', $this->carte( $produit, $cartes[ $fiche['id'] ] ) );
			}
			$produit->save();
		}

		wc_delete_product_transients();
		WP_CLI::success( count( $ids ) . ' produits importés ou mis à jour.' );
	}

	/**
	 * Affiche le catalogue importé : variations, prix, type de livraison, palette, unité, prix unitaire.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb catalogue verifier
	 *
	 * @when after_wp_load
	 */
	public function verifier(): void {
		$lignes   = array();
		$produits = wc_get_products(
			array(
				'limit'   => -1,
				'orderby' => 'menu_order',
				'order'   => 'ASC',
			)
		);
		foreach ( $produits as $p ) {
			$enfants = $p->get_children();
			$liste   = $enfants ? array_map( 'wc_get_product', $enfants ) : array( $p );
			foreach ( $liste as $v ) {
				$lignes[] = array(
					'produit'   => $p->get_name(),
					'sku'       => $v->get_sku(),
					'format'    => bb_format_variation( $v ),
					'prix'      => '' === $v->get_price() ? 'sur devis' : $v->get_price(),
					'livraison' => bb_type_livraison( $v ),
					'palette'   => bb_est_palette( $v ) ? 'oui' : 'non',
					'unite'     => get_post_meta( $v->get_id(), '_bb_unite', true ),
					'unitaire'  => get_post_meta( $v->get_id(), '_bb_prix_unitaire', true ),
					'appel'     => bb_a_partir( $p ),
				);
			}
		}
		WP_CLI\Utils\format_items( 'table', $lignes, array_keys( $lignes[0] ?? array( 'produit' => '' ) ) );
		WP_CLI::log( count( $produits ) . ' produits, ' . count( $lignes ) . ' lignes.' );
	}

	/**
	 * Attache les photos produits (assets/img/produits/<cle>.webp) en image mise en avant WooCommerce.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb catalogue images
	 *
	 * @when after_wp_load
	 */
	public function images(): void {
		if ( ! function_exists( 'wc_get_product' ) ) {
			WP_CLI::error( 'WooCommerce doit être actif.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$upload_dir = wp_upload_dir();
		$dossier    = trailingslashit( $upload_dir['basedir'] ) . 'bb-produits';
		wp_mkdir_p( $dossier );

		$produits = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
				'type'   => array( 'simple', 'variable' ),
			)
		);

		$attaches = 0;
		foreach ( $produits as $produit ) {
			$cle    = bb_produit_cle( $produit );
			$source = $cle ? BB_DIR . '/assets/img/produits/' . $cle . '.webp' : '';
			if ( ! $source || ! is_file( $source ) ) {
				WP_CLI::warning( sprintf( 'Image absente pour %s (%s).', $produit->get_name(), $cle ) );
				continue;
			}

			$existant = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_bb_img_cle',
					'meta_value'     => $cle,
				)
			);
			$att_id   = $existant ? (int) $existant[0] : 0;
			$fichier  = $att_id ? get_attached_file( $att_id ) : '';

			if ( ! $att_id || ! $fichier || ! is_file( $fichier ) ) {
				$cible = $dossier . '/' . $cle . '.webp';
				if ( ! copy( $source, $cible ) ) {
					WP_CLI::warning( "Impossible de copier $source" );
					continue;
				}
				$att_id = wp_insert_attachment(
					array(
						'guid'           => trailingslashit( $upload_dir['baseurl'] ) . 'bb-produits/' . $cle . '.webp',
						'post_mime_type' => 'image/webp',
						'post_title'     => bb_nom_court( $produit ),
						'post_content'   => '',
						'post_status'    => 'inherit',
					),
					$cible,
					$produit->get_id()
				);
				if ( is_wp_error( $att_id ) ) {
					WP_CLI::warning( $att_id->get_error_message() );
					continue;
				}
				$meta = wp_generate_attachment_metadata( $att_id, $cible );
				wp_update_attachment_metadata( $att_id, $meta );
				update_post_meta( $att_id, '_bb_img_cle', $cle );
				update_post_meta( $att_id, '_wp_attachment_image_alt', bb_nom_court( $produit ) );
			}

			$produit->set_image_id( $att_id );
			$produit->save();
			++$attaches;
		}
		WP_CLI::success( $attaches . ' images produits rattachées dans WooCommerce.' );
	}

	/**
	 * Carte du catalogue : textes de la maquette, formats rapprochés des variations par le prix
	 * (les prix sont uniques au sein d'un produit). Formats sans correspondance (vrac « 1 tonne (min. 2 t) »)
	 * : toutes les variations, avec leur propre libellé.
	 */
	private function carte( WC_Product $produit, array $carte ): array {
		$variations = array();
		foreach ( $produit->get_children() as $id ) {
			$v = wc_get_product( $id );
			if ( $v ) {
				$variations[] = $v;
			}
		}
		$formats = array();
		foreach ( (array) $carte['fmts'] as $f ) {
			if ( null === $f['p'] ) {
				continue;
			}
			foreach ( $variations as $v ) {
				if ( (float) $v->get_regular_price() === (float) $f['p'] ) {
					$formats[] = array( 'id' => $v->get_id(), 'libelle' => $f['l'] );
					break;
				}
			}
		}
		$attendus = count( array_filter( (array) $carte['fmts'], static fn( $f ) => null !== $f['p'] ) );
		if ( count( $formats ) !== $attendus ) {
			WP_CLI::log( sprintf( '  Carte « %s » : formats de la maquette sans variation correspondante, variations réelles utilisées.', $carte['name'] ) );
			$formats = array_map( static fn( $v ) => array( 'id' => $v->get_id(), 'libelle' => bb_format_variation( $v ) ), $variations );
		}
		return array(
			'nom'     => $carte['name'],
			'desc'    => $carte['desc'],
			'specs'   => $carte['specs'],
			'badge'   => $carte['badge'],
			'cond'    => $carte['cond'],
			'app'     => $carte['app'],
			'rel'     => (int) $carte['rel'],
			'icon'    => $carte['icon'],
			'p3'      => (string) $carte['p3'],
			'formats' => $formats,
		);
	}

	/**
	 * Crée les attributs globaux et enregistre leurs taxonomies pour la requête en cours.
	 */
	private function creer_attributs(): void {
		foreach ( self::ATTRIBUTS as $slug => $libelle ) {
			if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
				$id = wc_create_attribute(
					array(
						'name'         => $libelle,
						'slug'         => $slug,
						'type'         => 'select',
						'order_by'     => 'menu_order',
						'has_archives' => false,
					)
				);
				if ( is_wp_error( $id ) ) {
					WP_CLI::error( $id->get_error_message() );
				}
				WP_CLI::log( "Attribut créé : $libelle" );
			}
			$taxonomie = wc_attribute_taxonomy_name( $slug );
			if ( ! taxonomy_exists( $taxonomie ) ) {
				register_taxonomy( $taxonomie, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false ) );
			}
		}
	}

	/**
	 * Crée (ou retrouve) un terme d'attribut et renvoie son slug.
	 */
	private function terme( string $attribut, string $nom, int $ordre ): WP_Term {
		$taxonomie = wc_attribute_taxonomy_name( $attribut );
		$terme     = get_term_by( 'name', $nom, $taxonomie );
		if ( ! $terme ) {
			$res = wp_insert_term( $nom, $taxonomie );
			if ( is_wp_error( $res ) ) {
				WP_CLI::error( "Terme « $nom » ($attribut) : " . $res->get_error_message() );
			}
			$terme = get_term( $res['term_id'], $taxonomie );
			update_term_meta( $terme->term_id, 'order', $ordre );
		}
		return $terme;
	}

	/**
	 * Crée (ou retrouve) une catégorie de produit.
	 */
	private function creer_rayon( string $nom, int $parent = 0, string $slug = '' ): int {
		$slug  = $slug ? $slug : sanitize_title( $nom );
		$terme = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $terme ) {
			return (int) $terme->term_id;
		}
		$res = wp_insert_term( $nom, 'product_cat', array( 'parent' => $parent, 'slug' => $slug ) );
		if ( is_wp_error( $res ) ) {
			WP_CLI::error( "Catégorie « $nom » : " . $res->get_error_message() );
		}
		return (int) $res['term_id'];
	}

	/**
	 * Catégories d'un produit (« Bois de chauffage > Bois extra sec »).
	 *
	 * @return int[]
	 */
	private function rayons( string $chemin, string $famille ): array {
		$parties = array_map( 'trim', explode( '>', $chemin ) );
		$parent  = $this->creer_rayon( $parties[0], 0, BB_RAYONS[ $famille ] ?? '' );
		$ids     = array( $parent );
		if ( isset( $parties[1] ) ) {
			$ids[] = $this->creer_rayon( $parties[1], $parent );
		}
		return $ids;
	}

	/**
	 * Étiquettes « appareils ».
	 *
	 * @return int[]
	 */
	private function appareils( array $appareils ): array {
		$ids = array();
		foreach ( $appareils as $slug ) {
			$terme = get_term_by( 'slug', $slug, 'product_tag' );
			if ( ! $terme ) {
				$res   = wp_insert_term( self::APPAREILS[ $slug ] ?? $slug, 'product_tag', array( 'slug' => $slug ) );
				$ids[] = is_wp_error( $res ) ? 0 : (int) $res['term_id'];
			} else {
				$ids[] = (int) $terme->term_id;
			}
		}
		return array_values( array_filter( $ids ) );
	}

	/**
	 * Attribut produit (WC_Product_Attribute) à partir de noms de termes.
	 */
	private function attribut( string $slug, array $noms, bool $variation, int $position ): WC_Product_Attribute {
		$ids = array();
		foreach ( array_values( array_unique( $noms ) ) as $i => $nom ) {
			$ids[] = $this->terme( $slug, $nom, $i )->term_id;
		}
		$a = new WC_Product_Attribute();
		$a->set_id( wc_attribute_taxonomy_id_by_name( $slug ) );
		$a->set_name( wc_attribute_taxonomy_name( $slug ) );
		$a->set_options( $ids );
		$a->set_position( $position );
		$a->set_visible( $variation );
		$a->set_variation( $variation );
		return $a;
	}

	/**
	 * Importe un produit et ses variations.
	 */
	private function importer_produit( array $source, array $fiche, int $ordre ): int {
		$sku        = $source['sku'];
		$existant   = wc_get_product_id_by_sku( $sku );
		$o0         = $fiche['a1'][0]['opts'][0] ?? array();
		$sur_devis  = array_key_exists( 'price', $o0 ) && null === $o0['price'];
		$variable   = ! $sur_devis;

		if ( $existant ) {
			$produit = wc_get_product( $existant );
			if ( $variable && ! $produit->is_type( 'variable' ) ) {
				wp_set_object_terms( $existant, 'variable', 'product_type' );
				$produit = new WC_Product_Variable( $existant );
			}
		} else {
			$produit = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
			$produit->set_sku( $sku );
		}

		$produit->set_name( $source['nom'] );
		$produit->set_status( 'publish' );
		$produit->set_catalog_visibility( 'visible' );
		$produit->set_featured( in_array( $sku, self::VEDETTES, true ) );
		$produit->set_short_description( $fiche['desc'] );
		$produit->set_menu_order( $ordre );
		$produit->set_tax_status( 'taxable' );
		$produit->set_stock_status( 'instock' );
		$produit->set_category_ids( $this->rayons( $source['categorie'], $source['famille'] ) );
		$produit->set_tag_ids( $this->appareils( $source['appareils'] ) );

		// Attributs : 2 niveaux pour le bois (Longueur + Volume / Format), 1 niveau (Quantité) sinon.
		$attributs = array();
		$deux      = '' !== $fiche['ax1'];
		if ( $variable ) {
			if ( $deux ) {
				$attributs[] = $this->attribut( 'longueur', array_column( $fiche['a1'], 'label' ), true, 0 );
				$formats     = array();
				foreach ( $fiche['a1'] as $axe ) {
					foreach ( $axe['opts'] as $opt ) {
						$formats[] = $opt['label'];
					}
				}
				$attributs[] = $this->attribut( 'format', $formats, true, 1 );
			} else {
				$attributs[] = $this->attribut( 'quantite', array_column( $fiche['a1'][0]['opts'], 'label' ), true, 0 );
			}
		}
		$conds = array_map( static fn( $c ) => self::CONDITIONNEMENTS[ $c ] ?? $c, (array) $source['conditionnement'] );
		if ( $conds ) {
			$attributs[] = $this->attribut( 'conditionnement', $conds, false, count( $attributs ) );
		}
		$produit->set_attributes( $attributs );

		if ( $sur_devis ) {
			// Pas de prix : « Demander le prix », jamais « 0 € ».
			$produit->set_regular_price( '' );
			$produit->set_price( '' );
			$v0 = $source['variantes'][0] ?? array();
			$produit->update_meta_data( '_bb_type_livraison', $v0['type_livraison'] ?? 'colis' );
			$produit->update_meta_data( '_bb_palette', 'non' );
		}

		// Métadonnées de fiche (contenu de la maquette).
		$meta = array(
			'_bb_id'              => $fiche['id'],
			'_bb_famille'         => $source['famille'],
			'_bb_rayon'           => $fiche['catL'],
			'_bb_humidite'        => $source['humidite'],
			'_bb_badge'           => $fiche['badge'],
			'_bb_titre_1'         => $fiche['n1'],
			'_bb_titre_2'         => $fiche['n2'],
			'_bb_pourquoi_1'      => $fiche['whyA'],
			'_bb_pourquoi_2'      => $fiche['whyB'],
			'_bb_axe_1'           => $fiche['ax1'],
			'_bb_axe_2'           => $fiche['ax2'],
			'_bb_texture'         => $fiche['tx'],
			'_bb_vue_3d'          => (string) $fiche['p3d'],
			'_bb_a_partir'        => 'gv' === $fiche['id'] ? $fiche['from'] : '',
			'_bb_etiquettes'      => $fiche['tags'],
			'_bb_points'          => $fiche['points'],
			'_bb_specs'           => $fiche['specs'],
			'_bb_faq'             => $fiche['faq'],
			'_bb_comparatif'      => $fiche['cmp'] ?? array(),
			'_bb_livraison'       => $fiche['liv'],
			'_bb_grille'          => $fiche['grid'] ?? array(),
			'_bb_grille_sel'      => $fiche['gridSel'],
			'_bb_options'         => $fiche['a1'],
			'_bb_defaut'          => $fiche['def'],
			'_bb_quantite_mot'    => $fiche['qw'],
			'_bb_appareils'       => $source['appareils'],
			'_bb_ventes_croisees' => $fiche['xs'],
			'_bb_sans_quantite'   => (bool) $fiche['noQty'],
		);
		foreach ( $meta as $cle => $valeur ) {
			$produit->update_meta_data( $cle, $valeur );
		}

		$id = $produit->save();

		if ( $variable ) {
			$this->importer_variations( $id, $source, $fiche, $deux );
		}

		WP_CLI::log( sprintf( '%s %s (%s) #%d', $existant ? 'Mis à jour' : 'Créé', $source['nom'], $sku, $id ) );
		return $id;
	}

	/**
	 * Crée ou met à jour les variations d'un produit variable.
	 */
	private function importer_variations( int $parent_id, array $source, array $fiche, bool $deux ): void {
		$variantes = $source['variantes'];
		$gardes    = array();
		$index     = 0;
		$defaut    = array();

		foreach ( $fiche['a1'] as $ai => $axe ) {
			foreach ( $axe['opts'] as $oi => $opt ) {
				// Correspondance avec produits.json : même longueur et même prix (bois), sinon même rang.
				$src = null;
				if ( $deux ) {
					foreach ( $variantes as $v ) {
						if ( ( $v['attributs']['Longueur'] ?? '' ) === $axe['label'] && (float) $v['prix_ttc'] === (float) $opt['price'] ) {
							$src = $v;
							break;
						}
					}
				} elseif ( count( $variantes ) === count( $axe['opts'] ) ) {
					$src = $variantes[ $oi ];
				}
				$tonnes = 'gv' === $fiche['id'] ? (float) $opt['label'] : 0.0;
				if ( $src && (float) $src['prix_ttc'] !== (float) $opt['price'] ) {
					WP_CLI::warning( sprintf( 'Prix différent pour %s : catalogue %s €, maquette %s €. Prix de la maquette retenu.', $src['sku'], $src['prix_ttc'], $opt['price'] ) );
				}
				$sku_v = $src ? $src['sku'] : ( 'gv' === $fiche['id'] ? $source['sku'] . '-' . (int) $tonnes . 'T' : $source['sku'] . '-' . ( $index + 1 ) );
				$type  = $src ? $src['type_livraison'] : ( $variantes[0]['type_livraison'] ?? 'colis' );

				$attrs = $deux
					? array(
						'pa_longueur' => $this->terme( 'longueur', $axe['label'], $ai )->slug,
						'pa_format'   => $this->terme( 'format', $opt['label'], $oi )->slug,
					)
					: array( 'pa_quantite' => $this->terme( 'quantite', $opt['label'], $oi )->slug );

				$id_v      = wc_get_product_id_by_sku( $sku_v );
				$variation = $id_v ? new WC_Product_Variation( $id_v ) : new WC_Product_Variation();
				$variation->set_parent_id( $parent_id );
				if ( ! $id_v ) {
					$variation->set_sku( $sku_v );
				}
				$variation->set_attributes( $attrs );
				$prix_barre = isset( $opt['regular_price'] ) && null !== $opt['regular_price'] ? (float) $opt['regular_price'] : null;
				if ( null !== $prix_barre && $prix_barre > (float) $opt['price'] ) {
					$variation->set_regular_price( (string) $prix_barre );
					$variation->set_sale_price( (string) $opt['price'] );
				} else {
					$variation->set_regular_price( (string) $opt['price'] );
					$variation->set_sale_price( '' );
				}
				$variation->set_price( (string) $opt['price'] );
				$variation->set_status( 'publish' );
				$variation->set_stock_status( 'instock' );
				$variation->set_menu_order( $index );
				$variation->update_meta_data( '_bb_type_livraison', $type );
				$variation->update_meta_data( '_bb_palette', $opt['pal'] ? 'oui' : 'non' );
				$variation->update_meta_data( '_bb_unite', $opt['unit'] );
				$variation->update_meta_data( '_bb_prix_unitaire', $opt['per'] );
				$variation->update_meta_data( '_bb_note', $opt['note'] );
				if ( $tonnes ) {
					$variation->update_meta_data( '_bb_tonnes', $tonnes );
				}
				if ( $opt['pal'] !== in_array( $type, array( 'bois', 'pal' ), true ) ) {
					WP_CLI::warning( "$sku_v : « palette » ($opt[pal]) et type de livraison « $type » ne concordent pas." );
				}
				$gardes[] = $variation->save();
				// Option de la fiche reliée à sa variation : le prix affiché sera toujours celui du catalogue.
				$fiche['a1'][ $ai ]['opts'][ $oi ]['id'] = end( $gardes );

				if ( (int) $fiche['def'][0] === $ai && (int) $fiche['def'][1] === $oi ) {
					$defaut = $attrs;
				}
				++$index;
			}
		}

		// Supprime les variations qui n'existent plus dans la maquette.
		$parent = wc_get_product( $parent_id );
		foreach ( $parent->get_children() as $enfant ) {
			if ( ! in_array( $enfant, $gardes, true ) ) {
				wp_delete_post( $enfant, true );
			}
		}
		$parent = new WC_Product_Variable( $parent_id );
		$parent->set_default_attributes( $defaut );
		$parent->update_meta_data( '_bb_options', $fiche['a1'] );
		$parent->save();
		WC_Product_Variable::sync( $parent_id );
	}
}

WP_CLI::add_command( 'bb catalogue', 'BB_CLI_Catalogue' );
