<?php
/**
 * Synchronisation idempotente (une fois par version) des mises à jour catalogue vers WooCommerce
 * (prix réels Chariot/Range-bûches + nouveaux produits Poêles & cheminées), exécutée automatiquement
 * en préproduction/production sans dépendre de WP-CLI ni modifier commandes/clients existants.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_CATALOGUE_SYNC_VER = '2026-12-07-mail-images-v6';

/**
 * Exécute la synchronisation catalogue si la version active diffère de BB_CATALOGUE_SYNC_VER.
 */
function bb_catalogue_sync_auto(): void {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	if ( BB_CATALOGUE_SYNC_VER === get_option( 'bb_catalogue_sync_ver', '' ) ) {
		return;
	}
	if ( get_transient( 'bb_catalogue_sync_lock' ) ) {
		return;
	}
	set_transient( 'bb_catalogue_sync_lock', 1, 120 );

	try {
		$catalogue = bb_donnees( 'produits' );
		$fiches    = bb_donnees( 'fiches' )['fiches'] ?? array();
		$cartes    = bb_donnees( 'catalogue' )['cartes'] ?? array();
		if ( empty( $catalogue['produits'] ) || ! $fiches ) {
			return;
		}

		$par_sku = array();
		foreach ( $fiches as $fiche ) {
			$par_sku[ $fiche['sku'] ] = $fiche;
		}

		$cibles = array( 'BB-CH', 'BB-RB', 'BB-PB', 'BB-PG', 'BB-IC', 'BB-PS', 'BB-PM', 'BB-PU', 'BB-CB' );
		$ordre  = array();
		foreach ( $catalogue['produits'] as $pos => $src ) {
			$ordre[ $src['sku'] ] = (int) $pos;
		}

		// Assurer les attributs & taxonomies nécessaires.
		foreach ( array( 'conditionnement' => 'Conditionnement', 'quantite' => 'Quantité' ) as $slug => $libelle ) {
			if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
				wc_create_attribute( array( 'name' => $libelle, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) );
			}
			$tax = wc_attribute_taxonomy_name( $slug );
			if ( ! taxonomy_exists( $tax ) ) {
				register_taxonomy( $tax, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false ) );
			}
		}

		$terme = static function ( string $attr, string $nom, int $order ) {
			$tax = wc_attribute_taxonomy_name( $attr );
			$t   = get_term_by( 'name', $nom, $tax );
			if ( ! $t ) {
				$ins = wp_insert_term( $nom, $tax );
				if ( is_wp_error( $ins ) ) {
					return null;
				}
				$t = get_term( $ins['term_id'], $tax );
				update_term_meta( $t->term_id, 'order', $order );
			}
			return $t;
		};

		$rayon = static function ( string $nom, int $parent = 0, string $slug = '' ): int {
			$slug = $slug ? $slug : sanitize_title( $nom );
			$t    = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $t ) {
				return (int) $t->term_id;
			}
			$res = wp_insert_term( $nom, 'product_cat', array( 'parent' => $parent, 'slug' => $slug ) );
			return is_wp_error( $res ) ? 0 : (int) $res['term_id'];
		};

		$app_libelles = array( 'poele' => 'Poêle', 'insert' => 'Insert', 'cheminee' => 'Cheminée', 'granule' => 'Poêle à granulés' );
		$cond_lib     = array( 'palette' => 'Palette', 'sacs' => 'Sacs', 'vrac' => 'Vrac' );

		foreach ( $catalogue['produits'] as $source ) {
			$sku = $source['sku'];
			if ( ! in_array( $sku, $cibles, true ) || empty( $par_sku[ $sku ] ) ) {
				continue;
			}
			$fiche    = $par_sku[ $sku ];
			$existant = wc_get_product_id_by_sku( $sku );
			if ( $existant ) {
				wp_set_object_terms( $existant, 'variable', 'product_type' );
				$produit = new WC_Product_Variable( $existant );
			} else {
				$produit = new WC_Product_Variable();
				$produit->set_sku( $sku );
			}

			$produit->set_name( $source['nom'] );
			$produit->set_status( 'publish' );
			$produit->set_catalog_visibility( 'visible' );
			$produit->set_short_description( $fiche['desc'] );
			$produit->set_menu_order( $ordre[ $sku ] ?? 10 );
			$produit->set_tax_status( 'taxable' );
			$produit->set_stock_status( 'instock' );
			$produit->set_regular_price( '' );
			$produit->set_price( '' );

			$parties = array_map( 'trim', explode( '>', $source['categorie'] ) );
			$cat_p   = $rayon( $parties[0], 0, BB_RAYONS[ $source['famille'] ] ?? '' );
			$cat_ids = array_filter( array( $cat_p, isset( $parties[1] ) ? $rayon( $parties[1], $cat_p ) : 0 ) );
			$produit->set_category_ids( $cat_ids );

			$tag_ids = array();
			foreach ( (array) $source['appareils'] as $slug ) {
				$t = get_term_by( 'slug', $slug, 'product_tag' );
				if ( ! $t ) {
					$ins       = wp_insert_term( $app_libelles[ $slug ] ?? $slug, 'product_tag', array( 'slug' => $slug ) );
					$tag_ids[] = is_wp_error( $ins ) ? 0 : (int) $ins['term_id'];
				} else {
					$tag_ids[] = (int) $t->term_id;
				}
			}
			$produit->set_tag_ids( array_values( array_filter( $tag_ids ) ) );

			$attrs    = array();
			$opt_noms = array_column( $fiche['a1'][0]['opts'], 'label' );
			$q_ids    = array();
			foreach ( array_values( array_unique( $opt_noms ) ) as $i => $nom ) {
				$to = $terme( 'quantite', $nom, $i );
				if ( $to ) {
					$q_ids[] = $to->term_id;
				}
			}
			$aq = new WC_Product_Attribute();
			$aq->set_id( wc_attribute_taxonomy_id_by_name( 'quantite' ) );
			$aq->set_name( wc_attribute_taxonomy_name( 'quantite' ) );
			$aq->set_options( $q_ids );
			$aq->set_position( 0 );
			$aq->set_visible( true );
			$aq->set_variation( true );
			$attrs[] = $aq;

			$conds = array_map( static fn( $c ) => $cond_lib[ $c ] ?? $c, (array) $source['conditionnement'] );
			if ( $conds ) {
				$c_ids = array();
				foreach ( array_values( array_unique( $conds ) ) as $i => $cn ) {
					$tc = $terme( 'conditionnement', $cn, $i );
					if ( $tc ) {
						$c_ids[] = $tc->term_id;
					}
				}
				$ac = new WC_Product_Attribute();
				$ac->set_id( wc_attribute_taxonomy_id_by_name( 'conditionnement' ) );
				$ac->set_name( wc_attribute_taxonomy_name( 'conditionnement' ) );
				$ac->set_options( $c_ids );
				$ac->set_position( 1 );
				$ac->set_visible( false );
				$ac->set_variation( false );
				$attrs[] = $ac;
			}
			$produit->set_attributes( $attrs );

			foreach ( array(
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
				'_bb_vue_3d'          => '',
				'_bb_a_partir'        => '',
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
			) as $cle => $val ) {
				$produit->update_meta_data( $cle, $val );
			}

			$pid       = $produit->save();
			$variantes = $source['variantes'];
			$gardes    = array();
			$defaut    = array();
			foreach ( $fiche['a1'][0]['opts'] as $oi => $opt ) {
				$src   = $variantes[ $oi ] ?? $variantes[0];
				$sku_v = $src['sku'] ?? ( $sku . '-' . ( $oi + 1 ) );
				$type  = $src['type_livraison'] ?? 'colis';
				$to    = $terme( 'quantite', $opt['label'], $oi );
				$v_id  = wc_get_product_id_by_sku( $sku_v );
				$var   = $v_id ? new WC_Product_Variation( $v_id ) : new WC_Product_Variation();
				$var->set_parent_id( $pid );
				if ( ! $v_id ) {
					$var->set_sku( $sku_v );
				}
				if ( $to ) {
					$var->set_attributes( array( 'pa_quantite' => $to->slug ) );
				}
				$var->set_regular_price( (string) $opt['price'] );
				$var->set_status( 'publish' );
				$var->set_stock_status( 'instock' );
				$var->set_menu_order( $oi );
				$var->update_meta_data( '_bb_type_livraison', $type );
				$var->update_meta_data( '_bb_palette', $opt['pal'] ? 'oui' : 'non' );
				$var->update_meta_data( '_bb_unite', $opt['unit'] );
				$var->update_meta_data( '_bb_prix_unitaire', $opt['per'] );
				$var->update_meta_data( '_bb_note', $opt['note'] );
				$gardes[]                               = $var->save();
				$fiche['a1'][0]['opts'][ $oi ]['id']    = end( $gardes );
				if ( 0 === $oi && $to ) {
					$defaut = array( 'pa_quantite' => $to->slug );
				}
			}

			$parent = wc_get_product( $pid );
			foreach ( $parent->get_children() as $enfant ) {
				if ( ! in_array( $enfant, $gardes, true ) ) {
					wp_delete_post( $enfant, true );
				}
			}
			$parent = new WC_Product_Variable( $pid );
			$parent->set_default_attributes( $defaut );
			$parent->update_meta_data( '_bb_options', $fiche['a1'] );

			// Carte catalogue.
			if ( isset( $cartes[ $fiche['id'] ] ) ) {
				$c_src   = $cartes[ $fiche['id'] ];
				$fmts    = array();
				foreach ( $fiche['a1'][0]['opts'] as $opt ) {
					$fmts[] = array( 'id' => $opt['id'], 'libelle' => $opt['label'] );
				}
				$parent->update_meta_data(
					'_bb_carte',
					array(
						'nom'     => $c_src['name'],
						'desc'    => $c_src['desc'],
						'specs'   => $c_src['specs'],
						'badge'   => $c_src['badge'],
						'cond'    => $c_src['cond'],
						'app'     => $c_src['app'],
						'rel'     => (int) $c_src['rel'],
						'icon'    => $c_src['icon'],
						'p3'      => '',
						'formats' => $fmts,
					)
				);
			}

			// Attacher image WebP si disponible localement et sans image.
			$img_src = BB_DIR . '/assets/img/produits/' . $fiche['id'] . '.webp';
			if ( is_file( $img_src ) && ! $parent->get_image_id() ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				$up   = wp_upload_dir();
				$dir  = trailingslashit( $up['basedir'] ) . 'bb-produits';
				wp_mkdir_p( $dir );
				$dest = $dir . '/' . $fiche['id'] . '.webp';
				if ( @copy( $img_src, $dest ) ) {
					$att_id = wp_insert_attachment(
						array(
							'guid'           => trailingslashit( $up['baseurl'] ) . 'bb-produits/' . $fiche['id'] . '.webp',
							'post_mime_type' => 'image/webp',
							'post_title'     => $c_src['name'] ?? $source['nom'],
							'post_content'   => '',
							'post_status'    => 'inherit',
						),
						$dest,
						$pid
					);
					if ( ! is_wp_error( $att_id ) ) {
						wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $dest ) );
						update_post_meta( $att_id, '_bb_img_cle', $fiche['id'] );
						update_post_meta( $att_id, '_wp_attachment_image_alt', $c_src['name'] ?? $source['nom'] );
						$parent->set_image_id( $att_id );
					}
				}
			}

			$parent->save();
			WC_Product_Variable::sync( $pid );
		}

		// Rattacher les ventes croisées pour tous les poêles & cheminées.
		foreach ( array( 'BB-PB', 'BB-PG', 'BB-IC', 'BB-PS', 'BB-PM', 'BB-PU', 'BB-CB' ) as $sku ) {
			if ( empty( $par_sku[ $sku ] ) ) {
				continue;
			}
			$pid = wc_get_product_id_by_sku( $sku );
			$p   = $pid ? wc_get_product( $pid ) : null;
			if ( $p ) {
				$xs = array_values( array_filter( array_map( 'bb_produit_id', (array) $par_sku[ $sku ]['xs'] ) ) );
				$p->set_cross_sell_ids( $xs );
				$p->save();
			}
		}

		// Mettre à jour les caractéristiques techniques (_bb_specs) des combustibles & accessoires sans toucher aux variations ni aux prix.
		foreach ( array( 'BB-BES', 'BB-BS', 'BB-BC', 'BB-BN', 'BB-BJ', 'BB-GP', 'BB-GC', 'BB-GV', 'BB-AF' ) as $sku_specs ) {
			if ( empty( $par_sku[ $sku_specs ]['specs'] ) ) {
				continue;
			}
			$pid_specs = wc_get_product_id_by_sku( $sku_specs );
			if ( $pid_specs ) {
				update_post_meta( $pid_specs, '_bb_specs', $par_sku[ $sku_specs ]['specs'] );
			}
		}

		// Nettoyer les pages/articles par défaut ou doublons anglais s'ils ne sont pas utilisés par WordPress / WooCommerce.
		$proteges = array_values(
			array_filter(
				array_map(
					'intval',
					array(
						get_option( 'page_on_front', 0 ),
						get_option( 'page_for_posts', 0 ),
						function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0,
						function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'cart' ) : 0,
						function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0,
						function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0,
					)
				)
			)
		);
		$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $hello instanceof WP_Post && 'trash' !== $hello->post_status ) {
			wp_trash_post( $hello->ID );
		}
		foreach ( array( 'sample-page', 'shop', 'cart', 'checkout', 'my-account' ) as $slug_inutile ) {
			$p_inutile = get_page_by_path( $slug_inutile, OBJECT, 'page' );
			if ( $p_inutile instanceof WP_Post && 'trash' !== $p_inutile->post_status && ! in_array( (int) $p_inutile->ID, $proteges, true ) ) {
				wp_trash_post( $p_inutile->ID );
			}
		}

		// Créer ou mettre à jour le guide « choisir-poele » depuis data/guides.json.
		$guides_src = bb_donnees( 'guides' );
		if ( is_array( $guides_src ) ) {
			foreach ( $guides_src as $rang_g => $g ) {
				if ( 'choisir-poele' !== ( $g['slug'] ?? '' ) ) {
					continue;
				}
				$cat_guides = get_term_by( 'slug', 'guides', 'category' );
				$parent_id  = ( $cat_guides && ! is_wp_error( $cat_guides ) ) ? (int) $cat_guides->term_id : 0;
				if ( ! $parent_id ) {
					$ins_p     = wp_insert_term( 'Guides', 'category', array( 'slug' => 'guides' ) );
					$parent_id = is_wp_error( $ins_p ) ? 0 : (int) $ins_p['term_id'];
				}
				$cat_sub = get_term_by( 'slug', 'choisir-son-combustible', 'category' );
				$sub_id  = ( $cat_sub && ! is_wp_error( $cat_sub ) ) ? (int) $cat_sub->term_id : 0;
				if ( ! $sub_id && $parent_id ) {
					$ins_s  = wp_insert_term( 'Choisir son combustible', 'category', array( 'slug' => 'choisir-son-combustible', 'parent' => $parent_id ) );
					$sub_id = is_wp_error( $ins_s ) ? $parent_id : (int) $ins_s['term_id'];
				}

				$a_retenir = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $g['a_retenir'] ?? array() ) ) ) );
				$sections  = array();
				$html_g    = '';
				if ( $a_retenir ) {
					$html_g .= "<!-- wp:group {\"className\":\"bb-guide-retenir\"} -->\n<div class=\"wp-block-group bb-guide-retenir\"><p><strong>À retenir</strong></p><ul>";
					foreach ( $a_retenir as $item ) {
						$html_g .= '<li>' . esc_html( $item ) . '</li>';
					}
					$html_g .= "</ul></div>\n<!-- /wp:group -->\n\n";
				}
				foreach ( (array) ( $g['sections'] ?? array() ) as $sec ) {
					$t_sec = sanitize_text_field( (string) ( $sec['titre'] ?? '' ) );
					if ( '' === $t_sec ) {
						continue;
					}
					$paras  = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $sec['paragraphes'] ?? array() ) ) ) );
					$liste  = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $sec['liste'] ?? array() ) ) ) );
					$astuce = sanitize_text_field( (string) ( $sec['astuce'] ?? '' ) );
					$sections[] = array(
						'titre'       => $t_sec,
						'paragraphes' => $paras,
						'liste'       => $liste,
						'astuce'      => '' === $astuce ? null : $astuce,
					);
					$html_g .= '<h2>' . esc_html( $t_sec ) . "</h2>\n";
					foreach ( $paras as $pa ) {
						$html_g .= '<p>' . esc_html( $pa ) . "</p>\n";
					}
					if ( $liste ) {
						$html_g .= '<ul>';
						foreach ( $liste as $li ) {
							$html_g .= '<li>' . esc_html( $li ) . '</li>';
						}
						$html_g .= "</ul>\n";
					}
					if ( '' !== $astuce ) {
						$html_g .= '<p class="bb-guide-astuce"><strong>Astuce</strong> ' . esc_html( $astuce ) . "</p>\n";
					}
				}

				$prods_g = array_values( array_filter( array_map( 'bb_produit_id', (array) ( $g['produits_lies'] ?? array() ) ) ) );
				$ex_g    = get_posts(
					array(
						'post_type'        => 'post',
						'name'             => 'choisir-poele',
						'post_status'      => 'any',
						'numberposts'      => 1,
						'suppress_filters' => true,
					)
				);
				$donnees_g = array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'post_title'     => sanitize_text_field( (string) $g['titre'] ),
					'post_name'      => 'choisir-poele',
					'post_excerpt'   => sanitize_text_field( (string) ( $g['chapo'] ?? '' ) ),
					'post_content'   => $html_g,
					'menu_order'     => (int) $rang_g,
					'post_category'  => array_values( array_filter( array( $sub_id ? $sub_id : $parent_id ) ) ),
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
				);
				if ( $ex_g ) {
					$donnees_g['ID'] = $ex_g[0]->ID;
					$gid             = wp_update_post( wp_slash( $donnees_g ), true );
				} else {
					$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
					$donnees_g['post_author'] = $admins ? (int) $admins[0] : 1;
					$gid                      = wp_insert_post( wp_slash( $donnees_g ), true );
				}
				if ( ! is_wp_error( $gid ) && $gid ) {
					update_post_meta( $gid, '_bb_guide_lecture', max( 1, (int) ( $g['lecture_min'] ?? 7 ) ) );
					update_post_meta( $gid, '_bb_guide_motif', 'g-rings' );
					update_post_meta( $gid, '_bb_guide_a_retenir', $a_retenir );
					update_post_meta( $gid, '_bb_guide_sections', $sections );
					update_post_meta( $gid, '_bb_guide_produits', $prods_g );
				}
				break;
			}
		}

		// Rafraîchir les images uploadées WooCommerce pour pm, pu et cb.
		$up_dir = wp_upload_dir();
		$bb_up  = trailingslashit( $up_dir['basedir'] ) . 'bb-produits';
		foreach ( array( 'BB-PM' => 'pm', 'BB-PU' => 'pu', 'BB-CB' => 'cb' ) as $sku_img => $cle_img ) {
			$src_img = BB_DIR . '/assets/img/produits/' . $cle_img . '.webp';
			$pid_img = wc_get_product_id_by_sku( $sku_img );
			if ( ! $pid_img || ! is_file( $src_img ) ) {
				continue;
			}
			$p_img = wc_get_product( $pid_img );
			if ( ! $p_img ) {
				continue;
			}
			wp_mkdir_p( $bb_up );
			$dest_img = $bb_up . '/' . $cle_img . '.webp';
			if ( @copy( $src_img, $dest_img ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$att_id = (int) $p_img->get_image_id();
				if ( $att_id ) {
					update_attached_file( $att_id, $dest_img );
					wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $dest_img ) );
				}
			}
		}

		// Attacher les images mises en avant manquantes sur les 9 combustibles & accessoires (sans modifier prix/variations).
		foreach (
			array(
				'BB-BES' => 'bes',
				'BB-BS'  => 'bs',
				'BB-BC'  => 'bc',
				'BB-BN'  => 'bn',
				'BB-BJ'  => 'bj',
				'BB-GP'  => 'gp',
				'BB-GC'  => 'gc',
				'BB-GV'  => 'gv',
				'BB-AF'  => 'af',
			) as $sku_att => $cle_att
		) {
			$pid_att = wc_get_product_id_by_sku( $sku_att );
			$p_att   = $pid_att ? wc_get_product( $pid_att ) : null;
			$src_att = BB_DIR . '/assets/img/produits/' . $cle_att . '.webp';
			if ( ! $p_att || $p_att->get_image_id() || ! is_file( $src_att ) ) {
				continue;
			}
			wp_mkdir_p( $bb_up );
			$dest_att = $bb_up . '/' . $cle_att . '.webp';
			if ( @copy( $src_att, $dest_att ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				$nom_att = bb_nom_court( $p_att );
				$att_id  = wp_insert_attachment(
					array(
						'guid'           => trailingslashit( $up_dir['baseurl'] ) . 'bb-produits/' . $cle_att . '.webp',
						'post_mime_type' => 'image/webp',
						'post_title'     => $nom_att,
						'post_content'   => '',
						'post_status'    => 'inherit',
					),
					$dest_att,
					$pid_att
				);
				if ( ! is_wp_error( $att_id ) && $att_id ) {
					wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $dest_att ) );
					update_post_meta( $att_id, '_bb_img_cle', $cle_att );
					update_post_meta( $att_id, '_wp_attachment_image_alt', $nom_att );
					$p_att->set_image_id( $att_id );
					$p_att->save();
				}
			}
		}

		wc_delete_product_transients();
		update_option( 'bb_catalogue_sync_ver', BB_CATALOGUE_SYNC_VER, true );
	} finally {
		delete_transient( 'bb_catalogue_sync_lock' );
	}
}
add_action( 'init', 'bb_catalogue_sync_auto', 25 );

const BB_PRIX_SYNC_VER = '2026-12-28-remise-20-v1';

/**
 * Remplace récursivement des chaînes dans une méta produit (chaîne ou tableau imbriqué).
 *
 * @param mixed                $valeur       Valeur de méta.
 * @param array<string,string> $remplacements Table ancien => nouveau.
 * @return mixed
 */
function bb_remplacer_chaines_meta( $valeur, array $remplacements ) {
	if ( is_string( $valeur ) ) {
		return strtr( $valeur, $remplacements );
	}
	if ( is_array( $valeur ) ) {
		foreach ( $valeur as $cle => $element ) {
			$valeur[ $cle ] = bb_remplacer_chaines_meta( $element, $remplacements );
		}
	}
	return $valeur;
}

/**
 * Applique une baisse directe de -20 % (arrondie à l'euro entier) sur tous les produits WooCommerce.
 * Idempotent : s'exécute une seule fois par version BB_PRIX_SYNC_VER sans toucher aux frais de livraison.
 */
function bb_catalogue_sync_prix_remise_20(): void {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	if ( BB_PRIX_SYNC_VER === get_option( 'bb_prix_sync_ver', '' ) ) {
		return;
	}
	if ( get_transient( 'bb_prix_sync_lock' ) ) {
		return;
	}
	set_transient( 'bb_prix_sync_lock', 1, 60 );

	try {
		$tarifs = array(
			'BB-BES-25-13' => array( 167, '128 € / m³' ),
			'BB-BES-25-20' => array( 239, '120 € / m³' ),
			'BB-BES-30-13' => array( 159, '122 € / m³' ),
			'BB-BES-30-20' => array( 228, '114 € / m³' ),
			'BB-BES-40-13' => array( 151, '116 € / m³' ),
			'BB-BES-40-20' => array( 215, '108 € / m³' ),
			'BB-BES-50-13' => array( 148, '114 € / m³' ),
			'BB-BES-50-20' => array( 207, '104 € / m³' ),
			'BB-BS-25-20'  => array( 220, '110 € / m³' ),
			'BB-BS-33-17'  => array( 175, '103 € / m³' ),
			'BB-BS-33-20'  => array( 204, '102 € / m³' ),
			'BB-BS-40-20'  => array( 191, '95,50 € / m³' ),
			'BB-BS-50-20'  => array( 183, '91,50 € / m³' ),
			'BB-BC-1'      => array( 39, '3,25 € / pack' ),
			'BB-BC-2'      => array( 76, '3,17 € / pack' ),
			'BB-BC-3'      => array( 148, '3,08 € / pack' ),
			'BB-BC-4'      => array( 287, '2,99 € / pack' ),
			'BB-BN-1'      => array( 24, '2,40 € / paquet' ),
			'BB-BJ-1'      => array( 64, '6,40 € / carton' ),
			'BB-GP-1'      => array( 44, '4,40 € / sac' ),
			'BB-GP-2'      => array( 87, '4,35 € / sac' ),
			'BB-GP-3'      => array( 130, '4,33 € / sac' ),
			'BB-GP-4'      => array( 172, '4,30 € / sac' ),
			'BB-GP-5'      => array( 287, '4,35 € / sac' ),
			'BB-GC-1'      => array( 42, '4,20 € / sac' ),
			'BB-GC-2'      => array( 82, '4,10 € / sac' ),
			'BB-GC-3'      => array( 122, '4,07 € / sac' ),
			'BB-GC-4'      => array( 162, '4,05 € / sac' ),
			'BB-GC-5'      => array( 279, '3,99 € / sac' ),
			'BB-GV-2T'     => array( 606, '303 € / t' ),
			'BB-GV-3T'     => array( 909, '303 € / t' ),
			'BB-GV-4T'     => array( 1212, '303 € / t' ),
			'BB-GV-5T'     => array( 1515, '303 € / t' ),
			'BB-GV-6T'     => array( 1818, '303 € / t' ),
			'BB-AF-1'      => array( 6, '6 € / boîte' ),
			'BB-AF-2'      => array( 12, '6,00 € / boîte' ),
			'BB-AF-3'      => array( 17, '5,67 € / boîte' ),
			'BB-CH-1'      => array( 71, '71 € / unité' ),
			'BB-RB-1'      => array( 55, '55 € / unité' ),
			'BB-PB-1'      => array( 1032, null ),
			'BB-PB-2'      => array( 1272, null ),
			'BB-PG-1'      => array( 1512, null ),
			'BB-PG-2'      => array( 1832, null ),
			'BB-IC-1'      => array( 1192, null ),
			'BB-IC-2'      => array( 1432, null ),
			'BB-PS-1'      => array( 1160, null ),
			'BB-PS-2'      => array( 1400, null ),
			'BB-PM-1'      => array( 1752, null ),
			'BB-PM-2'      => array( 2072, null ),
			'BB-PU-1'      => array( 1912, null ),
			'BB-PU-2'      => array( 2312, null ),
			'BB-CB-1'      => array( 1720, null ),
			'BB-CB-2'      => array( 2072, null ),
		);

		$ids_traites = array();
		$parents     = array();
		$maj_options = array();

		foreach ( $tarifs as $sku => $info ) {
			$id = wc_get_product_id_by_sku( $sku );
			if ( ! $id ) {
				continue;
			}
			$item = wc_get_product( $id );
			if ( ! $item instanceof WC_Product ) {
				continue;
			}
			$prix = (int) $info[0];
			$per  = $info[1];

			$item->set_regular_price( (string) $prix );
			$item->set_sale_price( '' );
			$item->set_price( (string) $prix );
			if ( null !== $per ) {
				$item->update_meta_data( '_bb_prix_unitaire', $per );
			}
			$item->save();

			$ids_traites[ (int) $id ] = true;
			$maj_options[ (int) $id ] = array( 'price' => $prix, 'per' => $per );
			if ( $item->is_type( 'variation' ) && $item->get_parent_id() ) {
				$parents[ (int) $item->get_parent_id() ] = true;
			}
		}

		// Filet de sécurité : tout autre produit simple ou variation publiée non listé dans $tarifs.
		$produits = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
				'type'   => array( 'simple', 'variable' ),
			)
		);
		foreach ( $produits as $produit ) {
			if ( ! $produit instanceof WC_Product ) {
				continue;
			}
			if ( $produit->is_type( 'variable' ) ) {
				$parent_id = (int) $produit->get_id();
				$parents[ $parent_id ] = true;
				foreach ( $produit->get_children() as $var_id ) {
					$var_id = (int) $var_id;
					if ( isset( $ids_traites[ $var_id ] ) ) {
						continue;
					}
					$var = wc_get_product( $var_id );
					if ( ! $var instanceof WC_Product || 'publish' !== $var->get_status() ) {
						continue;
					}
					$reg = $var->get_regular_price();
					if ( '' === $reg || ! is_numeric( $reg ) || (float) $reg <= 0 ) {
						continue;
					}
					$nouveau = (int) round( (float) $reg * 0.8 );
					$var->set_regular_price( (string) $nouveau );
					$var->set_sale_price( '' );
					$var->set_price( (string) $nouveau );
					$var->save();
					$ids_traites[ $var_id ] = true;
					$maj_options[ $var_id ] = array( 'price' => $nouveau, 'per' => null );
				}
			} elseif ( ! isset( $ids_traites[ (int) $produit->get_id() ] ) ) {
				$reg = $produit->get_regular_price();
				if ( '' !== $reg && is_numeric( $reg ) && (float) $reg > 0 ) {
					$nouveau = (int) round( (float) $reg * 0.8 );
					$produit->set_regular_price( (string) $nouveau );
					$produit->set_sale_price( '' );
					$produit->set_price( (string) $nouveau );
					$produit->save();
					$ids_traites[ (int) $produit->get_id() ] = true;
				}
			}
		}

		// Mettre à jour les libellés texte embarqués dans les métas produit (comparatifs, points, vrac).
		$remplacements_meta = array(
			'379 €'    => '303 €',
			'114,50 €' => '91,50 €',
			'dès 219 €' => 'dès 175 €',
			'dès 185 €' => 'dès 148 €',
			'Dès 52 €' => 'Dès 42 €',
			'Dès 55 €' => 'Dès 44 €',
			'349 €'    => '279 €',
			'359 €'    => '287 €',
			'· 80 €'   => '· 64 €',
			'· 30 €'   => '· 24 €',
		);

		$gv_id = wc_get_product_id_by_sku( 'BB-GV' );
		if ( $gv_id ) {
			$a_partir = get_post_meta( $gv_id, '_bb_a_partir', true );
			if ( '' !== $a_partir ) {
				update_post_meta( $gv_id, '_bb_a_partir', '303 € / t' );
			}
		}

		foreach ( array_keys( $parents ) as $parent_id ) {
			foreach ( array( '_bb_etiquettes', '_bb_points', '_bb_specs', '_bb_comparatif' ) as $cle_meta ) {
				$meta_val = get_post_meta( $parent_id, $cle_meta, true );
				if ( '' !== $meta_val && array() !== $meta_val ) {
					$maj_val = bb_remplacer_chaines_meta( $meta_val, $remplacements_meta );
					if ( $maj_val !== $meta_val ) {
						update_post_meta( $parent_id, $cle_meta, $maj_val );
					}
				}
			}

			$options = get_post_meta( $parent_id, '_bb_options', true );
			if ( is_array( $options ) ) {
				$modifie = false;
				foreach ( $options as $ai => $axe ) {
					if ( empty( $axe['opts'] ) || ! is_array( $axe['opts'] ) ) {
						continue;
					}
					foreach ( $axe['opts'] as $oi => $opt ) {
						$oid = isset( $opt['id'] ) ? (int) $opt['id'] : 0;
						if ( $oid && isset( $maj_options[ $oid ] ) ) {
							$options[ $ai ]['opts'][ $oi ]['price'] = $maj_options[ $oid ]['price'];
							if ( null !== $maj_options[ $oid ]['per'] ) {
								$options[ $ai ]['opts'][ $oi ]['per'] = $maj_options[ $oid ]['per'];
							}
							$modifie = true;
						}
					}
				}
				if ( $modifie ) {
					update_post_meta( $parent_id, '_bb_options', $options );
				}
			}

			WC_Product_Variable::sync( $parent_id );
		}

		wc_delete_product_transients();
		update_option( 'bb_prix_sync_ver', BB_PRIX_SYNC_VER, true );
	} finally {
		delete_transient( 'bb_prix_sync_lock' );
	}
}
add_action( 'init', 'bb_catalogue_sync_prix_remise_20', 26 );

const BB_TEL_SYNC_VER = '2026-12-29-tel-0695568092-v1';

/**
 * Remplace l'ancien numéro de téléphone (+33644657706 / 06 44 65 77 06) par +33695568092 en base WordPress/WooCommerce.
 * Idempotent : s'exécute une seule fois par version BB_TEL_SYNC_VER.
 */
function bb_catalogue_sync_telephone_v1(): void {
	if ( BB_TEL_SYNC_VER === get_option( 'bb_tel_sync_ver', '' ) ) {
		return;
	}
	if ( get_transient( 'bb_tel_sync_lock' ) ) {
		return;
	}
	set_transient( 'bb_tel_sync_lock', 1, 60 );

	try {
		$remplacements = array(
			'+33644657706'     => '+33695568092',
			'+33 6 44 65 77 06' => '+33 6 95 56 80 92',
			'06 44 65 77 06'   => '06 95 56 80 92',
			'33644657706'      => '33695568092',
		);

		// 1. Métas _bb_faq des produits WooCommerce publiés (ex. BB-GP et BB-GC).
		if ( function_exists( 'wc_get_products' ) ) {
			$produits = wc_get_products(
				array(
					'status' => 'publish',
					'limit'  => -1,
					'type'   => array( 'simple', 'variable' ),
				)
			);
			foreach ( $produits as $produit ) {
				if ( ! $produit instanceof WC_Product ) {
					continue;
				}
				$pid = (int) $produit->get_id();
				$faq = get_post_meta( $pid, '_bb_faq', true );
				if ( '' !== $faq && array() !== $faq ) {
					$maj_faq = bb_remplacer_chaines_meta( $faq, $remplacements );
					if ( $maj_faq !== $faq ) {
						update_post_meta( $pid, '_bb_faq', $maj_faq );
					}
				}
			}
		}

		// 2. Options d'e-mails WooCommerce.
		$options_emails = array(
			'woocommerce_customer_processing_order_settings',
			'woocommerce_customer_completed_order_settings',
			'woocommerce_customer_on_hold_order_settings',
			'woocommerce_customer_invoice_settings',
			'woocommerce_customer_refunded_order_settings',
			'woocommerce_customer_new_account_settings',
			'woocommerce_new_order_settings',
			'woocommerce_cancelled_order_settings',
			'woocommerce_failed_order_settings',
		);
		foreach ( $options_emails as $opt_nom ) {
			$opt_val = get_option( $opt_nom );
			if ( is_array( $opt_val ) ) {
				$maj_opt = bb_remplacer_chaines_meta( $opt_val, $remplacements );
				if ( $maj_opt !== $opt_val ) {
					update_option( $opt_nom, $maj_opt );
				}
			}
		}

		// 3. Contenu des pages et articles publiés.
		$contenus = get_posts(
			array(
				'post_type'        => array( 'page', 'post' ),
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'suppress_filters' => true,
			)
		);
		foreach ( $contenus as $post_obj ) {
			if ( ! $post_obj instanceof WP_Post ) {
				continue;
			}
			$texte = (string) $post_obj->post_content;
			if ( false !== strpos( $texte, '644657706' ) || false !== strpos( $texte, '06 44 65 77 06' ) ) {
				$maj_texte = strtr( $texte, $remplacements );
				if ( $maj_texte !== $texte ) {
					wp_update_post(
						wp_slash(
							array(
								'ID'           => (int) $post_obj->ID,
								'post_content' => $maj_texte,
							)
						)
					);
				}
			}
		}

		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}
		update_option( 'bb_tel_sync_ver', BB_TEL_SYNC_VER, true );
	} finally {
		delete_transient( 'bb_tel_sync_lock' );
	}
}
add_action( 'init', 'bb_catalogue_sync_telephone_v1', 27 );

const BB_PLAN_CORRECTIONS_SYNC_VER = '2026-12-31-plan-corrections-v1';

/**
 * Applique le plan d'action Site & Tarifs (plan-corrections-et-prix-buche-et-bois.md) en base WooCommerce :
 * - Nouveaux prix avec prix barrés (regular_price + sale_price) pour BB-BS, BB-BES, BB-GC, BB-GP, BB-GV.
 * - Création de la variation BB-GV-1T (1 tonne = 300 €, barré 379 €) et mise à jour de BB-GV-2T (500 €) / BB-GV-3T (800 €).
 * - Mise à jour des métas produit (livraison unique 20 €, délai 3 à 5 jours max, comparatifs, grilles).
 * - Activation explicite du paiement invité (case « Créer mon espace client » facultative et décochée par défaut).
 * Idempotent : s'exécute une seule fois par version BB_PLAN_CORRECTIONS_SYNC_VER.
 */
function bb_catalogue_sync_plan_corrections_2026(): void {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	if ( BB_PLAN_CORRECTIONS_SYNC_VER === get_option( 'bb_plan_corrections_sync_ver', '' ) ) {
		return;
	}
	if ( get_transient( 'bb_plan_corrections_sync_lock' ) ) {
		return;
	}
	set_transient( 'bb_plan_corrections_sync_lock', 1, 90 );

	try {
		// Autoriser la commande sans création de compte obligatoire.
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );

		// [ prix_barre (regular_price), nouveau_prix (sale_price), prix_unitaire, note ]
		$tarifs = array(
			// Bois sec (BB-BS)
			'BB-BS-33-17'  => array( 219, 98, '57,65 € / m³', 'Le plus petit budget' ),
			'BB-BS-50-20'  => array( 229, 108, '54 € / m³', 'Le meilleur prix au m³' ),
			'BB-BS-40-20'  => array( 239, 118, '59 € / m³', 'Livré sur palette filmée' ),
			'BB-BS-33-20'  => array( 255, 128, '64 € / m³', 'Livré sur palette filmée' ),
			'BB-BS-25-20'  => array( 275, 138, '69 € / m³', 'Livré sur palette filmée' ),
			// Bois extra sec (BB-BES)
			'BB-BES-50-13' => array( 185, 108, '83 € / m³', 'Appoint, petit stockage' ),
			'BB-BES-40-13' => array( 189, 114, '88 € / m³', 'Appoint, petit stockage' ),
			'BB-BES-30-13' => array( 199, 118, '91 € / m³', 'Appoint, petit stockage' ),
			'BB-BES-25-13' => array( 209, 128, '98 € / m³', 'Appoint, petit stockage' ),
			'BB-BES-50-20' => array( 259, 148, '74 € / m³', 'Le plus avantageux : −11 % au m³' ),
			'BB-BES-40-20' => array( 269, 158, '79 € / m³', 'Le plus avantageux : −10 % au m³' ),
			'BB-BES-30-20' => array( 285, 168, '84 € / m³', 'Le plus avantageux : −7 % au m³' ),
			'BB-BES-25-20' => array( 299, 178, '89 € / m³', 'Le plus avantageux : −10 % au m³' ),
			// Granulés Confort (BB-GC)
			'BB-GC-1'      => array( 52, 44, '4,40 € / sac', '150 kg · sacs de 15 kg' ),
			'BB-GC-2'      => array( 103, 88, '4,40 € / sac', '300 kg · sacs de 15 kg' ),
			'BB-GC-3'      => array( 153, 130, '4,33 € / sac', '450 kg · sacs de 15 kg' ),
			'BB-GC-4'      => array( 203, 173, '4,33 € / sac', '600 kg · sacs de 15 kg' ),
			'BB-GC-5'      => array( 349, 250, '3,57 € / sac', '1 050 kg · meilleur prix au sac' ),
			// Granulés Premium (BB-GP)
			'BB-GP-1'      => array( 55, 47, '4,70 € / sac', '150 kg · sacs de 15 kg' ),
			'BB-GP-2'      => array( 109, 93, '4,65 € / sac', '300 kg · sacs de 15 kg' ),
			'BB-GP-3'      => array( 162, 138, '4,60 € / sac', '450 kg · sacs de 15 kg' ),
			'BB-GP-4'      => array( 215, 183, '4,58 € / sac', '600 kg · sacs de 15 kg' ),
			'BB-GP-5'      => array( 359, 250, '3,79 € / sac', '990 kg · meilleur prix au sac' ),
		);

		$maj_options = array();

		foreach ( $tarifs as $sku => $info ) {
			$id = wc_get_product_id_by_sku( $sku );
			if ( ! $id ) {
				continue;
			}
			$item = wc_get_product( $id );
			if ( ! $item instanceof WC_Product ) {
				continue;
			}
			list( $barre, $prix, $per, $note ) = $info;
			$item->set_regular_price( (string) $barre );
			$item->set_sale_price( (string) $prix );
			$item->set_price( (string) $prix );
			$item->update_meta_data( '_bb_prix_unitaire', $per );
			$item->update_meta_data( '_bb_note', $note );
			$item->save();

			$maj_options[ (int) $id ] = array(
				'price'         => (int) $prix,
				'regular_price' => (int) $barre,
				'per'           => $per,
				'note'          => $note,
			);
		}

		// Granulés en vrac (BB-GV) : 1 tonne (300 € / 379 €), 2 tonnes (500 € / 758 €), 3 tonnes (800 € / 1 137 €).
		$gv_id = (int) wc_get_product_id_by_sku( 'BB-GV' );
		if ( $gv_id ) {
			$tax = wc_attribute_taxonomy_name( 'quantite' );
			if ( ! taxonomy_exists( $tax ) ) {
				register_taxonomy( $tax, array( 'product', 'product_variation' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => false, 'rewrite' => false ) );
			}
			$gv_defs = array(
				array( 'sku' => 'BB-GV-1T', 'label' => '1 tonne', 'tonnes' => 1, 'barre' => 379, 'prix' => 300, 'unit' => '1 tonne', 'per' => '300 € / t', 'note' => 'Camion souffleur · 300 € / t' ),
				array( 'sku' => 'BB-GV-2T', 'label' => '2 tonnes', 'tonnes' => 2, 'barre' => 758, 'prix' => 500, 'unit' => 'les 2 t', 'per' => '250 € / t', 'note' => 'Le meilleur prix à la tonne' ),
				array( 'sku' => 'BB-GV-3T', 'label' => '3 tonnes', 'tonnes' => 3, 'barre' => 1137, 'prix' => 800, 'unit' => 'les 3 t', 'per' => '266,67 € / t', 'note' => 'Idéal saison complète' ),
			);
			$gv_termes_ids = array();
			$gv_opts       = array();
			$gv_fmts       = array();
			$gv_gardes     = array();
			$gv_defaut     = array();

			foreach ( $gv_defs as $idx => $gd ) {
				$t = get_term_by( 'name', $gd['label'], $tax );
				if ( ! $t ) {
					$ins = wp_insert_term( $gd['label'], $tax );
					if ( ! is_wp_error( $ins ) ) {
						$t = get_term( $ins['term_id'], $tax );
						update_term_meta( $t->term_id, 'order', $idx );
					}
				}
				if ( $t && ! is_wp_error( $t ) ) {
					$gv_termes_ids[] = (int) $t->term_id;
				}
				$vid = (int) wc_get_product_id_by_sku( $gd['sku'] );
				$var = $vid ? new WC_Product_Variation( $vid ) : new WC_Product_Variation();
				$var->set_parent_id( $gv_id );
				if ( ! $vid ) {
					$var->set_sku( $gd['sku'] );
				}
				if ( $t && ! is_wp_error( $t ) ) {
					$var->set_attributes( array( $tax => $t->slug ) );
					if ( 0 === $idx ) {
						$gv_defaut = array( $tax => $t->slug );
					}
				}
				$var->set_regular_price( (string) $gd['barre'] );
				$var->set_sale_price( (string) $gd['prix'] );
				$var->set_price( (string) $gd['prix'] );
				$var->set_status( 'publish' );
				$var->set_stock_status( 'instock' );
				$var->set_menu_order( $idx );
				$var->update_meta_data( '_bb_type_livraison', 'vrac' );
				$var->update_meta_data( '_bb_palette', 'non' );
				$var->update_meta_data( '_bb_unite', $gd['unit'] );
				$var->update_meta_data( '_bb_prix_unitaire', $gd['per'] );
				$var->update_meta_data( '_bb_note', $gd['note'] );
				$var->update_meta_data( '_bb_tonnes', $gd['tonnes'] );
				$saved_id = (int) $var->save();

				$gv_gardes[] = $saved_id;
				$gv_opts[]   = array(
					'id'            => $saved_id,
					'label'         => $gd['label'],
					'price'         => $gd['prix'],
					'regular_price' => $gd['barre'],
					'note'          => $gd['note'],
					'pal'           => false,
					'unit'          => $gd['unit'],
					'per'           => $gd['per'],
				);
				$gv_fmts[]   = array( 'id' => $saved_id, 'libelle' => $gd['label'] );
			}

			// Masquer les anciennes variations 4t / 5t / 6t (remplacées par 1t / 2t / 3t).
			foreach ( array( 'BB-GV-4T', 'BB-GV-5T', 'BB-GV-6T' ) as $ancien_sku ) {
				$aid = (int) wc_get_product_id_by_sku( $ancien_sku );
				if ( $aid && ! in_array( $aid, $gv_gardes, true ) ) {
					$ap = wc_get_product( $aid );
					if ( $ap instanceof WC_Product ) {
						$ap->set_status( 'private' );
						$ap->save();
					}
				}
			}

			$gv_parent = new WC_Product_Variable( $gv_id );
			if ( $gv_termes_ids ) {
				$attrs = $gv_parent->get_attributes();
				if ( isset( $attrs[ $tax ] ) && $attrs[ $tax ] instanceof WC_Product_Attribute ) {
					$attrs[ $tax ]->set_options( $gv_termes_ids );
					$gv_parent->set_attributes( $attrs );
				}
			}
			if ( $gv_defaut ) {
				$gv_parent->set_default_attributes( $gv_defaut );
			}
			$gv_parent->set_short_description( 'Soufflés directement dans votre silo par camion souffleur. Livraison unique 20 €, délai garanti 3 à 5 jours max.' );
			$gv_parent->save();

			update_post_meta( $gv_id, '_bb_options', array( array( 'k' => 0, 'label' => '', 'note' => '', 'opts' => $gv_opts ) ) );
			update_post_meta( $gv_id, '_bb_defaut', array( 0, 0 ) );
			update_post_meta( $gv_id, '_bb_a_partir', 'dès 300 €' );
			update_post_meta( $gv_id, '_bb_grille', array( 'heads' => array( 'Quantité', 'Prix TTC', 'Prix / tonne', 'Livraison' ), 'rows' => array() ) );
			update_post_meta( $gv_id, '_bb_grille_sel', array( '0:0' => 0, '0:1' => 1, '0:2' => 2 ) );
			$gv_carte = (array) get_post_meta( $gv_id, '_bb_carte', true );
			if ( $gv_carte ) {
				$gv_carte['desc']    = 'Soufflés directement dans votre silo par camion souffleur. Livraison unique 20 €, délai 3 à 5 jours max.';
				$gv_carte['specs']   = array( '1 À 3 TONNES', 'CAMION SOUFFLEUR' );
				$gv_carte['formats'] = $gv_fmts;
				update_post_meta( $gv_id, '_bb_carte', $gv_carte );
			}
			WC_Product_Variable::sync( $gv_id );
		}

		// Synchroniser les métas de fiches (textes, comparatifs, livraison unique 20 € / 3 à 5 jours max) depuis fiches.json.
		$fiches_json = bb_donnees( 'fiches' )['fiches'] ?? array();
		foreach ( $fiches_json as $fiche ) {
			$pid = (int) wc_get_product_id_by_sku( (string) ( $fiche['sku'] ?? '' ) );
			if ( ! $pid ) {
				continue;
			}
			if ( ! empty( $fiche['liv'] ) ) {
				update_post_meta( $pid, '_bb_livraison', $fiche['liv'] );
			}
			if ( in_array( $fiche['sku'], array( 'BB-BS', 'BB-BES', 'BB-GC', 'BB-GP', 'BB-GV' ), true ) ) {
				foreach ( array(
					'_bb_etiquettes' => 'tags',
					'_bb_points'     => 'points',
					'_bb_specs'      => 'specs',
					'_bb_comparatif' => 'cmp',
					'_bb_faq'        => 'faq',
				) as $cle_meta => $cle_json ) {
					if ( isset( $fiche[ $cle_json ] ) ) {
						update_post_meta( $pid, $cle_meta, $fiche[ $cle_json ] );
					}
				}
			}

			$options = get_post_meta( $pid, '_bb_options', true );
			if ( is_array( $options ) && 'BB-GV' !== $fiche['sku'] ) {
				$modifie = false;
				foreach ( $options as $ai => $axe ) {
					if ( empty( $axe['opts'] ) || ! is_array( $axe['opts'] ) ) {
						continue;
					}
					foreach ( $axe['opts'] as $oi => $opt ) {
						$oid = isset( $opt['id'] ) ? (int) $opt['id'] : 0;
						if ( $oid && isset( $maj_options[ $oid ] ) ) {
							$options[ $ai ]['opts'][ $oi ]['price']         = $maj_options[ $oid ]['price'];
							$options[ $ai ]['opts'][ $oi ]['regular_price'] = $maj_options[ $oid ]['regular_price'];
							$options[ $ai ]['opts'][ $oi ]['per']           = $maj_options[ $oid ]['per'];
							$options[ $ai ]['opts'][ $oi ]['note']          = $maj_options[ $oid ]['note'];
							$modifie = true;
						}
					}
				}
				if ( $modifie ) {
					update_post_meta( $pid, '_bb_options', $options );
				}
			}

			WC_Product_Variable::sync( $pid );
		}

		wc_delete_product_transients();
		update_option( 'bb_plan_corrections_sync_ver', BB_PLAN_CORRECTIONS_SYNC_VER, true );
	} finally {
		delete_transient( 'bb_plan_corrections_sync_lock' );
	}
}
add_action( 'init', 'bb_catalogue_sync_plan_corrections_2026', 29 );
