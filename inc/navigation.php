<?php
/**
 * Données de navigation : méga-menu, messages de la barre d'infos, pied de page.
 * Textes repris de NavC.dc.html et Footer.dc.html (variante « chantierc »), liens remplacés par les vraies URL.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prix d'appel d'un produit pour une vignette de menu.
 *
 * @param string $id     Identifiant maquette.
 * @param string $modele Modèle facultatif, %s = montant minimal (ex. « %s la boîte »).
 */
function bb_prix_menu( string $id, string $modele = '' ): string {
	$produit = function_exists( 'wc_get_product' ) ? wc_get_product( bb_produit_id( $id ) ) : null;
	if ( ! $produit ) {
		return '';
	}
	if ( $modele && '' !== $produit->get_price() ) {
		$min = $produit->is_type( 'variable' ) ? (float) $produit->get_variation_price( 'min', true ) : (float) $produit->get_price();
		return sprintf( $modele, bb_eur( $min ) );
	}
	return bb_a_partir( $produit );
}

/**
 * Rayons du méga-menu.
 *
 * @return array<string, array{label:string,kicker:string,links:array,cards:array}>
 */
function bb_mega_menu(): array {
	$l = static fn( string $label, string $href ): array => array( 'label' => $label, 'href' => $href );
	$c = static fn( string $nom, string $id, string $tx, string $prix = '' ): array => array(
		'name'  => $nom,
		'cle'   => $id,
		'from'  => $prix ? $prix : bb_prix_menu( $id ),
		'tx'    => $tx,
		'image' => bb_image_produit( $id, 'carte' ),
		'href'  => bb_url_produit( $id ),
	);
	$tel = 'tel:' . bb_contact( 'telephone' );

	return array(
		'bois'      => array(
			'label'  => 'Bois de chauffage',
			'kicker' => 'Bûches de feuillus',
			'links'  => array(
				$l( 'Tous les bois de chauffage', bb_url_rayon( 'bois' ) ),
				$l( 'Bois sec', bb_url_produit( 'bs' ) ),
				$l( 'Bois extra sec', bb_url_produit( 'bes' ) ),
				$l( 'Guide : quelle longueur ?', bb_url_guide( 'longueur' ) ),
			),
			'cards'  => array(
				$c( 'Bois extra sec', 'bes', 'bb-tx-bois' ),
				$c( 'Bois sec', 'bs', 'bb-tx-bois' ),
			),
		),
		'compresse' => array(
			'label'  => 'Bûches compressées',
			'kicker' => 'Sans colle ni additif',
			'links'  => array(
				$l( 'Toutes les bûches compressées', bb_url_rayon( 'compresse' ) ),
				$l( 'Bûches de jour premium', bb_url_produit( 'bj' ) ),
				$l( 'Bûches de nuit', bb_url_produit( 'bn' ) ),
				$l( 'Bûches confort (jour & nuit)', bb_url_produit( 'bc' ) ),
			),
			'cards'  => array(
				$c( 'Bûches Confort', 'bc', 'bb-tx-compresse' ),
				$c( 'Bûches de nuit', 'bn', 'bb-tx-compresse' ),
				$c( 'Bûches de jour', 'bj', 'bb-tx-compresse' ),
			),
		),
		'granules'  => array(
			'label'  => 'Granulés',
			'kicker' => 'Pellets',
			'links'  => array(
				$l( 'Tous les granulés', bb_url_rayon( 'granule' ) ),
				$l( 'Granulés Confort', bb_url_produit( 'gc' ) ),
				$l( 'Granulés Premium', bb_url_produit( 'gp' ) ),
				$l( 'Granulés en vrac', bb_url_produit( 'gv' ) ),
			),
			'cards'  => array(
				$c( 'Granulés Confort', 'gc', 'bb-tx-granule' ),
				$c( 'Granulés Premium', 'gp', 'bb-tx-granule' ),
				$c( 'Vrac', 'gv', 'bb-tx-granule' ),
			),
		),
		'poeles'    => array(
			'label'  => 'Poêles & cheminées',
			'kicker' => 'Vente & livraison · hors installation',
			'links'  => array(
				$l( 'Tous les poêles & guide d’achat', bb_url_rayon( 'poeles' ) ),
				$l( 'Poêle à bois fonte 8 kW', bb_url_produit( 'pb' ) ),
				$l( 'Poêle scandinave acier 7 kW', bb_url_produit( 'ps' ) ),
				$l( 'Poêle pierre ollaire 8 kW', bb_url_produit( 'pm' ) ),
				$l( 'Poêle suspendu design 7 kW', bb_url_produit( 'pu' ) ),
				$l( 'Poêle à granulés étanche 9 kW', bb_url_produit( 'pg' ) ),
				$l( 'Insert cheminée 10 kW', bb_url_produit( 'ic' ) ),
				$l( 'Cuisinière à bois 9 kW', bb_url_produit( 'cb' ) ),
				$l( 'Être conseillé : ' . bb_contact( 'telephone_affiche' ), $tel ),
			),
			'cards'  => array(
				$c( 'Poêle à bois fonte', 'pb', 'bb-tx-bois' ),
				$c( 'Poêle scandinave acier', 'ps', 'bb-tx-bois' ),
				$c( 'Poêle pierre ollaire', 'pm', 'bb-tx-bois' ),
				$c( 'Poêle à granulés', 'pg', 'bb-tx-granule' ),
				$c( 'Insert cheminée', 'ic', 'bb-tx-bois' ),
				$c( 'Cuisinière à bois', 'cb', 'bb-tx-bois' ),
			),
		),
		'acc'       => array(
			'label'  => 'Accessoires',
			'kicker' => 'Allumage & rangement',
			'links'  => array(
				$l( 'Tous les accessoires', bb_url_rayon( 'acc' ) ),
				$l( 'Allume-feux écologiques', bb_url_produit( 'af' ) ),
				$l( 'Chariot à bûches', bb_url_produit( 'ch' ) ),
				$l( 'Range-bûches', bb_url_produit( 'rb' ) ),
			),
			'cards'  => array(
				$c( 'Allume-feux', 'af', 'bb-tx-acc', bb_prix_menu( 'af', '%s la boîte' ) ),
				$c( 'Chariot à bûches', 'ch', 'bb-tx-acc' ),
				$c( 'Range-bûches', 'rb', 'bb-tx-acc' ),
			),
		),
		'services'  => array(
			'label'  => 'Livraison & services',
			'kicker' => 'France & Belgique',
			'links'  => array(
				$l( 'Livraison & tarifs', bb_url( 'livraison' ) ),
				$l( 'Livraison confort (chariot élévateur)', bb_url( 'livraison', 'options' ) ),
				$l( 'Suivre votre commande', bb_url( 'compte' ) ),
				$l( 'Moyens de paiement', bb_url( 'aide' ) ),
				$l( 'Garantie & SAV', bb_url( 'aide', 'reclamation' ) ),
				$l( 'Retours & réclamations', bb_url( 'aide', 'reclamation' ) ),
				$l( 'FAQ', bb_url( 'aide' ) ),
				$l( 'Nous contacter', bb_url( 'contact' ) ),
			),
			'cards'  => array(),
		),
		'guides'    => array(
			'label'  => 'Guides',
			'kicker' => 'Conseils',
			'links'  => array(
				$l( 'Tous les guides', bb_url( 'guides' ) ),
				$l( 'Bien chauffer au bois', bb_url_guide( 'bien-chauffer' ) ),
				$l( 'Sec ou extra sec ?', bb_url_guide( 'sec-extra-sec' ) ),
				$l( 'Les bûches compressées', bb_url_guide( 'compressees' ) ),
				$l( 'Granulés : sacs, palette ou vrac', bb_url_guide( 'granules' ) ),
				$l( 'Stocker son bois', bb_url_guide( 'stocker' ) ),
				$l( 'Qui sommes-nous', bb_url( 'aide', 'qui' ) ),
			),
			'cards'  => array(),
		),
	);
}

/**
 * Messages de la barre d'infos tournante.
 * Le message météo (« Il fait X °C à Ville ce soir… ») n'est ajouté qu'une fois le code postal connu (phase 7).
 *
 * @return string[]
 */
function bb_messages_barre(): array {
	return array(
		'Livraison unique : 20 € partout en France métropolitaine (hors Corse) & Belgique',
		'Délai garanti : livré en 3 à 5 jours maximum · Prise de RDV téléphonique avant livraison',
		'Garantie Satisfait ou remboursé · Paiement sécurisé 3D Secure',
	);
}

/**
 * Colonnes du pied de page (Footer.dc.html, variante chantierc).
 */
function bb_pied_colonnes(): array {
	$l       = static fn( string $label, string $href ): array => array( 'label' => $label, 'href' => $href );
	$contact = bb_url( 'contact' );
	return array(
		array(
			'title' => 'Boutique',
			'links' => array(
				$l( 'Bois de chauffage', bb_url_rayon( 'bois' ) ),
				$l( 'Bûches compressées', bb_url_rayon( 'compresse' ) ),
				$l( 'Granulés de bois', bb_url_rayon( 'granule' ) ),
				$l( 'Poêles & cheminées', bb_url_rayon( 'poeles' ) ),
				$l( 'Accessoires', bb_url_rayon( 'acc' ) ),
				$l( 'Tout le catalogue', bb_url( 'catalogue' ) ),
			),
		),
		array(
			'title' => 'Services',
			'links' => array(
				$l( 'Livraison & tarifs', bb_url( 'livraison' ) ),
				$l( 'Livraison confort', bb_url( 'livraison', 'options' ) ),
				$l( 'Suivre votre commande', bb_url( 'compte' ) ),
				$l( 'Mon espace client', bb_url( 'compte' ) ),
				$l( 'FAQ & aide', bb_url( 'aide' ) ),
			),
		),
		array(
			'title' => 'Entreprise',
			'links' => array(
				$l( 'Qui sommes-nous', bb_url( 'aide', 'qui' ) ),
				$l( 'Garantie & SAV', bb_url( 'aide', 'reclamation' ) ),
				$l( 'Retours & réclamations', bb_url( 'aide', 'reclamation' ) ),
				$l( 'Guides conseils', bb_url( 'guides' ) ),
			),
		),
		array(
			'title' => 'Contact',
			'links' => array(
				$l( bb_contact( 'telephone_affiche' ), 'tel:' . bb_contact( 'telephone' ) ),
				$l( bb_contact( 'email' ), 'mailto:' . bb_contact( 'email' ) ),
				$l( '32 avenue de Laon', $contact ),
				$l( '02870 Crépy', $contact ),
				$l( 'Formulaire de contact', $contact ),
			),
		),
	);
}
