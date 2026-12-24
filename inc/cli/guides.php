<?php
/**
 * WP-CLI : import des guides conseils.
 *
 *   wp bb guides importer
 *
 * Source : data/guides.json (7 guides rédigés, identiques à la maquette ChantierCGuides).
 * Chaque guide devient un article WordPress de la catégorie « Guides » (sous-catégorie = thème du guide).
 * Idempotent : un guide existant (même slug) est mis à jour, jamais dupliqué.
 *
 * Stockage :
 * - métadonnées structurées (lues par le gabarit) : _bb_guide_lecture, _bb_guide_motif, _bb_guide_a_retenir,
 *   _bb_guide_sections, _bb_guide_produits (identifiants WooCommerce) ;
 * - post_excerpt = chapô ; post_content = copie lisible en blocs (recherche, flux RSS, éditeur).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes des guides conseils.
 */
class BB_CLI_Guides {

	/** Vignette de chaque guide (classe de motif de la maquette : g-rings, g-hatch…). */
	private const MOTIFS = array(
		'bien-chauffer' => 'g-rings',
		'sec-extra-sec' => 'g-graindark',
		'longueur'      => 'g-hatch',
		'compressees'   => 'g-hatchred',
		'granules'      => 'g-grain',
		'stocker'       => 'g-rings',
		'reception'     => 'g-hatch',
	);

	/**
	 * Importe (ou met à jour) les guides de data/guides.json.
	 *
	 * ## OPTIONS
	 *
	 * [--sans-exemple]
	 * : Met aussi à la corbeille l'article d'exemple de WordPress (« hello-world »), s'il existe.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bb guides importer
	 *     wp bb guides importer --sans-exemple
	 *
	 * @when after_wp_load
	 *
	 * @param array $args       Arguments positionnels (inutilisés).
	 * @param array $assoc_args Options.
	 */
	public function importer( array $args = array(), array $assoc_args = array() ): void {
		$guides = bb_donnees( 'guides' );
		if ( ! $guides ) {
			WP_CLI::error( 'data/guides.json introuvable ou vide.' );
		}

		$categories = $this->categories();
		$auteur     = $this->auteur();
		$crees      = 0;
		$maj        = 0;

		foreach ( array_values( $guides ) as $rang => $g ) {
			$slug = sanitize_title( (string) ( $g['slug'] ?? '' ) );
			if ( '' === $slug || empty( $g['titre'] ) ) {
				WP_CLI::warning( 'Guide sans slug ou sans titre ignoré (rang ' . ( $rang + 1 ) . ').' );
				continue;
			}
			$theme = (string) ( $g['categorie'] ?? '' );
			if ( ! isset( $categories[ $theme ] ) ) {
				WP_CLI::warning( "Thème inconnu « $theme » pour « $slug » : rangé dans « Guides »." );
			}

			$a_retenir = array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $g['a_retenir'] ?? array() ) ) ) );
			$sections  = $this->sections( (array) ( $g['sections'] ?? array() ) );
			$produits  = $this->produits( $slug, (array) ( $g['produits_lies'] ?? array() ) );
			$chapo     = sanitize_text_field( (string) ( $g['chapo'] ?? '' ) );

			$donnees = array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_title'     => sanitize_text_field( (string) $g['titre'] ),
				'post_name'      => $slug,
				'post_excerpt'   => $chapo,
				'post_content'   => $this->contenu( $a_retenir, $sections ),
				'menu_order'     => $rang,
				'post_category'  => array( $categories[ $theme ] ?? $categories['_parent'] ),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			);

			$existant = $this->trouver( $slug );
			if ( $existant ) {
				$donnees['ID'] = $existant->ID;
				$id = wp_update_post( wp_slash( $donnees ), true );
				++$maj;
			} else {
				// Date de publication dans l'ordre du fichier (le premier est le plus récent) : flux RSS et administration.
				$donnees['post_author'] = $auteur;
				$donnees['post_date']   = wp_date( 'Y-m-d H:i:s', time() - $rang * MINUTE_IN_SECONDS );
				$id                     = wp_insert_post( wp_slash( $donnees ), true );
				++$crees;
			}
			if ( is_wp_error( $id ) ) {
				WP_CLI::error( "« $slug » : " . $id->get_error_message() );
			}

			update_post_meta( $id, '_bb_guide_lecture', max( 1, (int) ( $g['lecture_min'] ?? 1 ) ) );
			update_post_meta( $id, '_bb_guide_motif', self::MOTIFS[ $slug ] ?? 'g-hatch' );
			update_post_meta( $id, '_bb_guide_a_retenir', $a_retenir );
			update_post_meta( $id, '_bb_guide_sections', $sections );
			update_post_meta( $id, '_bb_guide_produits', $produits );

			WP_CLI::log( sprintf( '%s %s → %s', $existant ? 'Mis à jour :' : 'Créé :', $slug, get_permalink( $id ) ) );
		}

		if ( isset( $assoc_args['sans-exemple'] ) ) {
			$exemple = $this->trouver( 'hello-world' );
			if ( $exemple && 'trash' !== $exemple->post_status ) {
				wp_trash_post( $exemple->ID );
				WP_CLI::log( 'Article d\'exemple « hello-world » mis à la corbeille.' );
			}
		}

		WP_CLI::success( sprintf( 'Guides : %d créé(s), %d mis à jour.', $crees, $maj ) );
	}

	/**
	 * Catégorie « Guides » et ses sous-catégories (une par thème). Retourne clé de thème => ID.
	 *
	 * @return array<string,int>
	 */
	private function categories(): array {
		$parent = $this->categorie( BB_GUIDES_CATEGORIE, 'Guides', 0 );
		$ids    = array( '_parent' => $parent );
		foreach ( bb_guides_themes() as $cle => $theme ) {
			$ids[ $cle ] = $this->categorie( $theme['slug'], $theme['libelle'], $parent );
		}
		return $ids;
	}

	/**
	 * Retrouve ou crée une catégorie par son slug.
	 */
	private function categorie( string $slug, string $nom, int $parent ): int {
		$terme = get_term_by( 'slug', $slug, 'category' );
		if ( $terme && ! is_wp_error( $terme ) ) {
			if ( (int) $terme->parent !== $parent || $terme->name !== $nom ) {
				wp_update_term( (int) $terme->term_id, 'category', array( 'parent' => $parent, 'name' => $nom ) );
			}
			return (int) $terme->term_id;
		}
		$cree = wp_insert_term( $nom, 'category', array( 'slug' => $slug, 'parent' => $parent ) );
		if ( is_wp_error( $cree ) ) {
			WP_CLI::error( "Catégorie « $nom » : " . $cree->get_error_message() );
		}
		WP_CLI::log( "Catégorie créée : $nom" );
		return (int) $cree['term_id'];
	}

	/**
	 * Article par slug, quel que soit son statut (y compris brouillon ou corbeille).
	 */
	private function trouver( string $slug ): ?WP_Post {
		$trouves = get_posts(
			array(
				'post_type'        => 'post',
				'name'             => $slug,
				'post_status'      => 'any',
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);
		if ( ! $trouves ) {
			// La corbeille n'est pas incluse dans « any » ; un guide mis à la corbeille porte le suffixe __trashed.
			$trouves = get_posts(
				array(
					'post_type'        => 'post',
					'name'             => $slug . '__trashed',
					'post_status'      => 'trash',
					'numberposts'      => 1,
					'suppress_filters' => true,
				)
			);
		}
		return $trouves ? $trouves[0] : null;
	}

	/**
	 * Auteur des guides créés : premier administrateur.
	 */
	private function auteur(): int {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'number'  => 1,
				'orderby' => 'ID',
				'fields'  => 'ID',
			)
		);
		return $admins ? (int) $admins[0] : 0;
	}

	/**
	 * Sections nettoyées : titre, paragraphes, liste, astuce (null si absente).
	 */
	private function sections( array $brutes ): array {
		$sections = array();
		foreach ( $brutes as $s ) {
			$titre = sanitize_text_field( (string) ( $s['titre'] ?? '' ) );
			if ( '' === $titre ) {
				continue;
			}
			$astuce     = sanitize_text_field( (string) ( $s['astuce'] ?? '' ) );
			$sections[] = array(
				'titre'       => $titre,
				'paragraphes' => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $s['paragraphes'] ?? array() ) ) ) ),
				'liste'       => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $s['liste'] ?? array() ) ) ) ),
				'astuce'      => '' === $astuce ? null : $astuce,
			);
		}
		return $sections;
	}

	/**
	 * Produits liés : identifiants maquette (bes, af…) → identifiants WooCommerce (par SKU).
	 *
	 * @return int[]
	 */
	private function produits( string $slug, array $ids_maquette ): array {
		$ids = array();
		foreach ( $ids_maquette as $id_maquette ) {
			$id = bb_produit_id( (string) $id_maquette );
			if ( $id ) {
				$ids[] = $id;
			} else {
				WP_CLI::warning( "« $slug » : produit « $id_maquette » introuvable (lancez d'abord wp bb catalogue importer)." );
			}
		}
		return $ids;
	}

	/**
	 * Copie lisible du guide en blocs WordPress (recherche, flux RSS, éditeur).
	 * Le gabarit du thème affiche les métadonnées structurées, pas ce contenu.
	 */
	private function contenu( array $a_retenir, array $sections ): string {
		$liste = static function ( array $items ): string {
			$html = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
			foreach ( $items as $item ) {
				$html .= "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->";
			}
			return $html . "</ul>\n<!-- /wp:list -->\n\n";
		};
		$p = static fn( string $texte, string $classe = '' ): string => '<!-- wp:paragraph' . ( $classe ? ' {"className":"' . $classe . '"}' : '' ) . " -->\n<p" . ( $classe ? ' class="' . $classe . '"' : '' ) . '>' . $texte . "</p>\n<!-- /wp:paragraph -->\n\n";

		$html = '';
		if ( $a_retenir ) {
			$html .= "<!-- wp:group {\"className\":\"bb-guide-retenir\"} -->\n<div class=\"wp-block-group bb-guide-retenir\">";
			$html .= $p( '<strong>À retenir</strong>' );
			$html .= $liste( $a_retenir );
			$html .= "</div>\n<!-- /wp:group -->\n\n";
		}
		foreach ( $sections as $s ) {
			$html .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $s['titre'] ) . "</h2>\n<!-- /wp:heading -->\n\n";
			foreach ( $s['paragraphes'] as $para ) {
				$html .= $p( esc_html( $para ) );
			}
			if ( $s['liste'] ) {
				$html .= $liste( $s['liste'] );
			}
			if ( $s['astuce'] ) {
				$html .= $p( '<strong>Astuce</strong> ' . esc_html( $s['astuce'] ), 'bb-guide-astuce' );
			}
		}
		return $html;
	}
}

WP_CLI::add_command( 'bb guides', 'BB_CLI_Guides' );
