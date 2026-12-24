<?php
/**
 * Pages légales (ChantierCLegal.dc.html) et 404 (C404.dc.html) — phase 6.
 *
 * Les textes vivent ici (versionnés avec le thème) et non en base : une seule source, un historique
 * des versions des CGV, et la structure (onglets, sommaire, ancres) garantie.
 * Le filtre « bb_legal_documents » permet de les surcharger sans toucher au thème.
 * Les coordonnées de l'entreprise sont lues dans data/contact.json (bb_contact()).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Slug de la page (également page de confidentialité et page CGV de WooCommerce). */
const BB_LEGAL_SLUG = 'informations-legales';

/**
 * SIREN lisible : « 900841396 » → « 900 841 396 ».
 */
function bb_legal_siren(): string {
	$siren = preg_replace( '/\D/', '', bb_contact( 'siren' ) );
	return trim( chunk_split( (string) $siren, 3, ' ' ) );
}

/**
 * Nom de domaine du site, sans protocole (« www.buche-et-bois.fr »).
 */
function bb_legal_domaine(): string {
	$hote = wp_parse_url( bb_contact( 'site' ), PHP_URL_HOST );
	return $hote ? (string) $hote : 'www.buche-et-bois.fr';
}

/**
 * Bloc d'identification de l'entreprise (constante ID de la maquette).
 */
function bb_legal_identite(): string {
	return sprintf(
		'%1$s (%2$s) · %3$s · Capital : %4$s · SIREN %5$s · %6$s · Code APE %7$s · TVA intracommunautaire %8$s · Siège social : %9$s, France · Entrepôt régional : %10$s · %11$s · %12$s',
		bb_contact( 'raison_sociale' ),
		bb_contact( 'entreprise' ),
		bb_contact( 'forme_juridique' ),
		bb_contact( 'capital' ),
		bb_legal_siren(),
		bb_contact( 'rne' ),
		bb_contact( 'code_ape' ),
		bb_contact( 'tva' ),
		bb_contact( 'adresse' ),
		bb_contact( 'entrepots_regionaux' ),
		bb_contact( 'telephone_affiche' ),
		bb_contact( 'email' )
	);
}

/**
 * Les quatre documents, dans l'ordre des onglets. Clé = ancre (#cgv, #mentions, #confidentialite, #cookies).
 *
 * @return array<string, array{label:string, titre:string, maj:string, intro:string, articles:array<int, array{titre:string, paragraphes:string[]}>}>
 */
function bb_legal_documents(): array {
	$id      = bb_legal_identite();
	$mail    = bb_contact( 'email' );
	$tel     = bb_contact( 'telephone_affiche' );
	$domaine = bb_legal_domaine();
	$nom     = bb_contact( 'raison_sociale' );
	$a       = static fn( string $titre, string ...$paragraphes ): array => array(
		'titre'       => $titre,
		'paragraphes' => $paragraphes,
	);

	$documents = array(
		'cgv'             => array(
			'label'    => 'CGV',
			'titre'    => 'Conditions générales de vente',
			'maj'      => '7 décembre 2026',
			'intro'    => "Les présentes conditions s'appliquent à toute commande passée sur {$domaine}, par téléphone ou par WhatsApp auprès de {$nom}.",
			'articles' => array(
				$a( 'Vendeur', $id . '.' ),
				$a(
					'Objet',
					"Les présentes conditions générales de vente régissent la vente à distance de bois de chauffage, bûches compressées, granulés de bois, accessoires ainsi que de poêles et inserts (vente et livraison de l'appareil seul, hors installation) à des clients consommateurs et professionnels, livrés en France métropolitaine (hors Corse) et en Belgique.",
					"Toute commande implique l'acceptation des présentes conditions, que le client reconnaît avoir lues avant de valider sa commande."
				),
				$a( 'Produits', 'Les caractéristiques essentielles des produits (essence, longueur, volume, humidité, conditionnement) sont présentées sur chaque fiche produit. Les photographies sont indicatives. Les offres sont valables dans la limite des stocks disponibles.' ),
				$a(
					'Prix',
					"Les prix sont indiqués en euros toutes taxes comprises. Les frais de livraison sont calculés selon la zone de livraison et le nombre de palettes, et sont indiqués avant la validation de la commande. Dès 3 palettes commandées, la livraison est offerte ainsi qu'une boîte d'allume-feux.",
					'Les options de livraison (confort, rangement, express) sont facturées en supplément selon le tarif affiché.'
				),
				$a(
					'Commande',
					'Le client sélectionne ses produits, renseigne ses coordonnées et son adresse de livraison, choisit son mode de paiement puis valide sa commande. Un e-mail de confirmation récapitulant la commande lui est adressé.',
					"{$nom} se réserve le droit de refuser une commande pour un motif légitime, notamment une adresse non desservie ou un litige antérieur."
				),
				$a(
					'Paiement',
					"Le paiement s'effectue par carte bancaire (3D Secure) ou par virement SEPA. En cas de virement, la commande est préparée à réception des fonds.",
					"Les paiements par carte bancaire sont sécurisés via notre prestataire Stripe (protocole 3D Secure 2.0). Aucun autre moyen de paiement n'est accepté en ligne."
				),
				$a(
					'Livraison',
					"Les délais indiqués sont donnés à titre indicatif à compter de la confirmation de commande : 5 à 10 jours ouvrés pour le bois et les bûches compressées, 7 à 12 jours ouvrés pour les granulés en sacs, environ 3 à 4 semaines pour les granulés en vrac. Le client est contacté 48 h avant la livraison pour convenir d'un créneau.",
					"La livraison standard s'effectue en bordure de propriété, à un endroit accessible à un camion. Le client signale à la commande toute difficulté d'accès. Pour les granulés en vrac, l'accès du camion au silo est vérifié avec le client avant livraison."
				),
				$a(
					'Réception et réserves',
					"Le client vérifie l'état et la quantité des produits en présence du livreur. Toute anomalie (palette abîmée, produit manquant ou non conforme) doit faire l'objet de réserves précises sur le bon de livraison, accompagnées de photographies datées.",
					"Le client signale ensuite le problème à {$nom} dans les 48 h suivant la livraison, depuis la page d'aide ou à {$mail}. Après examen, {$nom} propose un échange, un avoir ou un remboursement partiel selon le cas, sans préjudice des garanties légales."
				),
				$a(
					'Droit de rétractation',
					"Le client consommateur dispose d'un délai de 14 jours à compter de la réception des produits pour exercer son droit de rétractation, sans avoir à motiver sa décision, en adressant une déclaration dénuée d'ambiguïté à {$mail}.",
					"Les produits sont restitués dans leur état d'origine. Les frais directs de retour sont à la charge du client, conformément à l'article L221-23 du Code de la consommation. Le remboursement intervient dans les 14 jours suivant la rétractation, dans les conditions prévues par le Code de la consommation.",
					"Conformément à l'article L221-28 du Code de la consommation, le droit de rétractation ne peut être exercé pour les biens qui, après livraison et de par leur nature, sont mélangés de manière indissociable avec d'autres articles, comme les granulés en vrac une fois soufflés dans le silo."
				),
				$a( 'Garanties légales', 'Les produits bénéficient de la garantie légale de conformité (articles L217-3 et suivants du Code de la consommation) et de la garantie des vices cachés (articles 1641 et suivants du Code civil).' ),
				$a( 'Responsabilité', "{$nom} ne saurait être tenue responsable d'un usage des produits non conforme aux recommandations du fabricant de l'appareil de chauffage, ni d'un retard de livraison dû à un cas de force majeure." ),
				$a( 'Données personnelles', 'Les données collectées lors de la commande sont traitées conformément à notre politique de confidentialité.' ),
				$a( 'Médiation', "En cas de litige, le client consommateur peut recourir gratuitement au dispositif de médiation de la consommation compétent (coordonnées communiquées sur simple demande à {$mail}), conformément aux articles L612-1 et suivants du Code de la consommation, après avoir tenté de résoudre le litige directement auprès de {$nom}." ),
				$a( 'Droit applicable', 'Les présentes conditions sont soumises au droit français, sans priver le consommateur résidant en Belgique de la protection que lui assurent les dispositions impératives de la loi de son pays.' ),
			),
		),
		'mentions'        => array(
			'label'    => 'Mentions légales',
			'titre'    => 'Mentions légales',
			'maj'      => '7 décembre 2026',
			'intro'    => '',
			'articles' => array(
				$a( 'Éditeur du site', "Le site {$domaine} est édité par : {$id}.", 'Directeur de la publication : ' . bb_contact( 'directeur_publication' ) . '.' ),
				$a( 'Hébergement', 'Le site est hébergé par Hostinger International Ltd., 61 Lordou Vironos Street, 6023 Larnaca, Chypre — www.hostinger.com.' ),
				$a( 'Propriété intellectuelle', "L'ensemble des éléments du site (textes, logo, visuels, mise en page) est protégé. Toute reproduction sans autorisation écrite de {$nom} est interdite." ),
				$a( 'Responsabilité', "{$nom} s'efforce de fournir des informations exactes et à jour, sans pouvoir garantir l'absence d'erreur. Les liens vers des sites tiers n'engagent pas sa responsabilité." ),
				$a( 'Contact', "Pour toute question : {$mail} ou {$tel}." ),
			),
		),
		'confidentialite' => array(
			'label'    => 'Confidentialité',
			'titre'    => 'Politique de confidentialité',
			'maj'      => '7 décembre 2026',
			'intro'    => 'Nous collectons uniquement les données utiles à vos commandes et à nos échanges, et nous ne les vendons jamais.',
			'articles' => array(
				$a( 'Responsable du traitement', $id . '.' ),
				$a( 'Données collectées', "Identité, coordonnées (e-mail, téléphone), adresses de livraison et de facturation, historique de commandes, messages échangés avec notre service client, informations d'accès utiles à la livraison. Les données de carte bancaire sont traitées par notre prestataire de paiement Stripe (paiement sécurisé 3D Secure 2.0) et ne sont pas conservées par {$nom}." ),
				$a( 'Finalités et bases légales', "Gestion des commandes, livraisons, factures et service après-vente (exécution du contrat) ; respect de nos obligations comptables et fiscales (obligation légale) ; réponse à vos demandes de contact et amélioration de nos services (intérêt légitime) ; envoi d'offres par e-mail si vous l'avez accepté (consentement)." ),
				$a( 'Destinataires', "Nos équipes, notre transporteur pour la livraison, notre prestataire de paiement et notre hébergeur, chacun pour ce qui le concerne. Aucune donnée n'est vendue à des tiers." ),
				$a( 'Durée de conservation', 'Données clients : pendant la relation commerciale puis 3 ans après le dernier achat à des fins de prospection. Pièces comptables et factures : 10 ans. Demandes de contact sans suite : 12 mois maximum.' ),
				$a(
					'Vos droits',
					"Vous disposez d'un droit d'accès, de rectification, d'effacement, de limitation, d'opposition et de portabilité de vos données, ainsi que du droit de retirer votre consentement à tout moment. Écrivez-nous à {$mail}.",
					"Vous pouvez aussi introduire une réclamation auprès de la CNIL (France) ou de l'Autorité de protection des données (Belgique)."
				),
			),
		),
		'cookies'         => array(
			'label'    => 'Cookies',
			'titre'    => 'Gestion des cookies',
			'maj'      => '7 décembre 2026',
			'intro'    => '',
			'articles' => array(
				$a( "Qu'est-ce qu'un cookie ?", 'Un petit fichier déposé sur votre appareil lors de la visite du site, qui permet par exemple de conserver votre panier.' ),
				$a( 'Cookies nécessaires', "Panier, connexion à l'espace client, sécurité du paiement. Ils sont indispensables au fonctionnement du site et ne nécessitent pas votre consentement." ),
				$a( "Mesure d'audience et autres cookies", "Protection anti-bot Cloudflare Turnstile (strictement nécessaire à la sécurité des formulaires). Aucun cookie publicitaire ou de mesure d'audience tiers n'est déposé sans votre accord préalable, recueilli via le bandeau affiché lors de votre première visite." ),
				$a( 'Votre choix', 'Vous pouvez accepter, refuser ou personnaliser les cookies à tout moment depuis le lien « Cookies » en bas de page, ou dans les réglages de votre navigateur. Les cookies soumis à consentement ont une durée de vie de 13 mois maximum.' ),
			),
		),
	);

	/**
	 * Permet de surcharger les textes légaux (validation par un juriste, autre version des CGV…).
	 *
	 * @param array $documents Documents indexés par ancre.
	 */
	$documents = apply_filters( 'bb_legal_documents', $documents );
	return is_array( $documents ) ? $documents : array();
}

/**
 * Ancre d'un article : « cgv-droit-de-retractation ».
 */
function bb_legal_ancre( string $cle, string $titre ): string {
	return sanitize_key( $cle ) . '-' . sanitize_title( $titre );
}

/**
 * Paragraphe échappé, avec l'adresse e-mail en lien mailto et le renvoi vers la politique
 * de confidentialité en lien d'ancre (le texte reste celui de la maquette).
 */
function bb_legal_texte( string $texte ): string {
	$html = esc_html( $texte );
	$mail = bb_contact( 'email' );
	if ( $mail && is_email( $mail ) ) {
		$html = str_replace(
			esc_html( $mail ),
			sprintf( '<a href="%s">%s</a>', esc_url( 'mailto:' . $mail ), esc_html( $mail ) ),
			$html
		);
	}
	$html = str_replace(
		'notre politique de confidentialité',
		sprintf( '<a href="%s">notre politique de confidentialité</a>', esc_url( '#confidentialite' ) ),
		$html
	);
	return $html;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_page( BB_LEGAL_SLUG ) ) {
			bb_style( 'legal', 'legal.css', array( 'bb-composants' ) );
			bb_module( 'legal', 'legal.js' );
		} elseif ( is_404() ) {
			bb_style( 'erreur', 'erreur.css', array( 'bb-composants' ) );
		}
	}
);
