<?php
/**
 * Métadonnées du catalogue (produits et variations), enregistrées proprement, sans ACF.
 *
 * Variations : _bb_type_livraison, _bb_palette, _bb_unite, _bb_prix_unitaire, _bb_note, _bb_tonnes.
 * Produits   : contenu de fiche issu de la maquette (points clés, caractéristiques, FAQ, comparatif…).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Types de livraison reconnus par le calcul (js/livraison.js). */
const BB_TYPES_LIVRAISON = array( 'bois', 'pal', 'colis', 'vrac' );

/**
 * Nettoie récursivement un tableau de textes (contenu de fiche).
 *
 * @param mixed $valeur Valeur brute.
 * @return mixed
 */
function bb_nettoyer_tableau( $valeur ) {
	if ( is_array( $valeur ) ) {
		return array_map( 'bb_nettoyer_tableau', $valeur );
	}
	if ( is_bool( $valeur ) || is_int( $valeur ) || is_float( $valeur ) || null === $valeur ) {
		return $valeur;
	}
	return sanitize_text_field( (string) $valeur );
}

add_action(
	'init',
	static function () {
		$droit = static fn() => current_user_can( 'edit_products' );

		// --- Variations (et produits simples) ---
		$variation = array(
			'_bb_type_livraison' => array(
				'type'              => 'string',
				'description'       => 'Type de livraison : bois, pal, colis ou vrac.',
				'sanitize_callback' => static fn( $v ) => in_array( $v, BB_TYPES_LIVRAISON, true ) ? $v : 'colis',
			),
			'_bb_palette'        => array(
				'type'              => 'string',
				'description'       => 'La variation compte-t-elle comme une palette pour l’offre 3 palettes ? (oui / non)',
				'sanitize_callback' => static fn( $v ) => 'oui' === $v ? 'oui' : 'non',
			),
			'_bb_unite'          => array(
				'type'              => 'string',
				'description'       => 'Unité affichée sous le prix (ex. « la palette », « le lot »).',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'_bb_prix_unitaire'  => array(
				'type'              => 'string',
				'description'       => 'Prix unitaire affiché (ex. « 143 € / m³ »).',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'_bb_note'           => array(
				'type'              => 'string',
				'description'       => 'Note sous l’option (ex. « Appoint, petit stockage »).',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'_bb_tonnes'         => array(
				'type'              => 'number',
				'description'       => 'Granulés en vrac : nombre de tonnes de la variation.',
				'sanitize_callback' => static fn( $v ) => max( 0, (float) $v ),
			),
		);
		foreach ( array( 'product', 'product_variation' ) as $type ) {
			foreach ( $variation as $cle => $args ) {
				register_post_meta(
					$type,
					$cle,
					$args + array(
						'single'        => true,
						'show_in_rest'  => false,
						'auth_callback' => $droit,
					)
				);
			}
		}

		// --- Produits : contenu de fiche ---
		$textes = array(
			'_bb_id'        => 'Identifiant de la maquette (bes, bs, bc…).',
			'_bb_famille'   => 'Famille : bois, compresse, granule, acc.',
			'_bb_rayon'     => 'Libellé court du rayon (ex. « Granulés »), affiché dans la recherche et les cartes.',
			'_bb_humidite'  => 'Taux d’humidité affiché (ex. « < 15 % »).',
			'_bb_badge'     => 'Badge peint (ex. « Meilleur rendement »).',
			'_bb_titre_1'   => 'Titre, première ligne (ex. « Bois »).',
			'_bb_titre_2'   => 'Titre, deuxième ligne (ex. « extra sec »).',
			'_bb_pourquoi_1' => 'Titre « Pourquoi », première partie.',
			'_bb_pourquoi_2' => 'Titre « Pourquoi », seconde partie.',
			'_bb_axe_1'     => 'Libellé du premier niveau d’options (ex. « Longueur des bûches »).',
			'_bb_axe_2'     => 'Libellé du second niveau d’options (ex. « Volume de la palette »).',
			'_bb_texture'   => 'Texture de remplacement : tx-bois, tx-compresse, tx-granule, tx-acc.',
			'_bb_vue_3d'    => 'Vue 3D de la palette : bois, compresse, granule (vide = aucune).',
			'_bb_a_partir'  => 'Prix d’appel affiché (ex. « dès 185 € », « 379 € / t »).',
		);
		foreach ( $textes as $cle => $description ) {
			register_post_meta(
				'product',
				$cle,
				array(
					'type'              => 'string',
					'description'       => $description,
					'single'            => true,
					'sanitize_callback' => 'sanitize_text_field',
					'show_in_rest'      => false,
					'auth_callback'     => $droit,
				)
			);
		}
		$tableaux = array(
			'_bb_etiquettes'   => 'Étiquettes techniques (ex. HUMIDITÉ < 15 %).',
			'_bb_points'       => 'Points clés : [titre, texte].',
			'_bb_specs'        => 'Caractéristiques : [libellé, valeur] (essences, origine, conditionnement…).',
			'_bb_faq'          => 'FAQ produit : [question, réponse].',
			'_bb_comparatif'   => 'Comparatif : {id, k, v, d}.',
			'_bb_livraison'    => 'Encadré livraison : {t, d}.',
			'_bb_grille'       => 'Tableau de tous les prix : {heads, rows}.',
			'_bb_grille_sel'   => 'Ligne du tableau sélectionnée pour chaque option « axe:option ».',
			'_bb_options'      => 'Options d’achat sur 1 ou 2 niveaux, telles que la maquette (a1 → opts).',
			'_bb_defaut'       => 'Option sélectionnée par défaut [axe, option].',
			'_bb_quantite_mot' => 'Mot de quantité [singulier, pluriel].',
			'_bb_appareils'    => 'Appareils compatibles : poele, insert, cheminee, granule.',
			'_bb_ventes_croisees' => 'Ventes croisées (identifiants maquette).',
			'_bb_carte'        => 'Carte du catalogue : desc, specs, badge, cond, rel, icon, formats [{id, libelle}] (maquette ChantierCCatalogue).',
		);
		foreach ( $tableaux as $cle => $description ) {
			register_post_meta(
				'product',
				$cle,
				array(
					'type'              => 'array',
					'description'       => $description,
					'single'            => true,
					'sanitize_callback' => 'bb_nettoyer_tableau',
					'show_in_rest'      => false,
					'auth_callback'     => $droit,
				)
			);
		}
		register_post_meta(
			'product',
			'_bb_sans_quantite',
			array(
				'type'              => 'boolean',
				'description'       => 'Pas de choix de quantité (granulés en vrac : la quantité est l’option).',
				'single'            => true,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'show_in_rest'      => false,
				'auth_callback'     => $droit,
			)
		);
	}
);
