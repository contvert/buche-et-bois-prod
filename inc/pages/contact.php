<?php
/**
 * Page Contact (ChantierCContact.dc.html) : 3 actions rapides, formulaire à sujets conditionnels,
 * coordonnées, bloc professionnels. Coordonnées lues dans data/contact.json.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! is_page( BB_PAGES['contact'] ) ) {
			return;
		}
		bb_formulaire_assets();
		bb_style( 'contact', 'contact.css', array( 'bb-composants', 'bb-formulaires' ) );
		bb_module( 'contact', 'contact.js' );
	}
);

/**
 * SIREN lisible (« 900 841 396 »).
 */
function bb_contact_siren(): string {
	return trim( chunk_split( bb_contact( 'siren' ), 3, ' ' ) );
}

/**
 * Adresse sur deux lignes : rue, puis code postal et ville.
 *
 * @return string[]
 */
function bb_contact_adresse_lignes(): array {
	return array_map( 'trim', explode( ',', bb_contact( 'adresse' ), 2 ) );
}

/**
 * Les trois actions rapides du haut de page.
 *
 * @return array<int, array{cle:string, href:string, cible:bool, kicker:string, titre:string, texte:string}>
 */
function bb_contact_actions(): array {
	return array(
		array(
			'cle'    => 'appeler',
			'href'   => 'tel:' . bb_contact( 'telephone' ),
			'cible'  => false,
			'kicker' => 'APPELER',
			'titre'  => bb_contact( 'telephone_affiche' ),
			'texte'  => 'Horaires : ' . bb_contact( 'horaires' ),
		),
		array(
			'cle'    => 'whatsapp',
			'href'   => bb_whatsapp(),
			'cible'  => true,
			'kicker' => 'WHATSAPP',
			'titre'  => 'Écrire sur WhatsApp',
			'texte'  => 'Photos de votre accès, de votre foyer : envoyez-les directement.',
		),
		array(
			'cle'    => 'email',
			'href'   => 'mailto:' . bb_contact( 'email' ),
			'cible'  => false,
			'kicker' => 'E-MAIL',
			'titre'  => bb_contact( 'email' ),
			'texte'  => 'Ou utilisez le formulaire ci-dessous.',
		),
	);
}
