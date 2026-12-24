<?php
/**
 * Socle HTML unifié pour tous les e-mails sortants de Buche & bois :
 * - Gabarit table-based partagé (`template-parts/emails/layout.php`) ;
 * - Conversion sécurisée texte → HTML (`bb_email_texte_en_html()`) ;
 * - Nom et adresse d'expéditeur (`Buche & bois`, `bb_contact('email')`) ;
 * - Filet de sécurité sur `wp_mail` pour les e-mails texte brut envoyés par WordPress core.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rend le document HTML complet d'un e-mail Buche & bois.
 *
 * @param array{
 *   titre?:string,
 *   surtitre?:string,
 *   preheader?:string,
 *   contenu_html?:string,
 *   cta?:array{label?:string, url?:string},
 *   cta_secours?:string,
 *   pied_extra?:string
 * } $args Paramètres du gabarit.
 */
function bb_email_rendre( array $args ): string {
	ob_start();
	get_template_part( 'template-parts/emails/layout', null, $args );
	return (string) ob_get_clean();
}

/**
 * Convertit un message en texte brut (dont les blocs « Clé : Valeur » de bb_formulaire_lignes())
 * en HTML sûr et structuré aux couleurs Buche & bois.
 */
function bb_email_texte_en_html( string $texte ): string {
	$blocs = preg_split( '/\R{2,}/u', trim( $texte ) );
	if ( ! is_array( $blocs ) || empty( $blocs ) ) {
		return '';
	}

	$lier = static function ( string $ch ): string {
		$ech = esc_html( $ch );
		return (string) preg_replace_callback(
			'#https?://[^\s<>"\']+#u',
			static function ( array $m ): string {
				$url = html_entity_decode( $m[0], ENT_QUOTES, 'UTF-8' );
				return '<a href="' . esc_url( $url ) . '" style="color:#D2232A;font-weight:700;text-decoration:underline;word-break:break-all;">' . esc_html( $url ) . '</a>';
			},
			$ech
		);
	};

	$sortie = '';
	foreach ( $blocs as $bloc ) {
		$bloc = trim( $bloc );
		if ( '' === $bloc ) {
			continue;
		}
		// Ne pas dupliquer la signature texte héritée si présente.
		if ( 0 === strpos( $bloc, '— ' . bb_contact( 'raison_sociale' ) ) ) {
			continue;
		}
		$lignes = preg_split( '/\R/u', $bloc ) ?: array( $bloc );
		$paires = array();
		$tout_kv = count( $lignes ) >= 2;
		if ( $tout_kv ) {
			foreach ( $lignes as $ligne ) {
				if ( preg_match( '/^([A-Za-zÀ-ÖØ-öø-ÿ0-9°\-\'\/\(\) ]{2,60})\s+:\s*(.*)$/u', trim( $ligne ), $m ) ) {
					$paires[] = array( trim( $m[1] ), trim( $m[2] ) );
				} else {
					$tout_kv = false;
					break;
				}
			}
		}

		if ( $tout_kv && ! empty( $paires ) ) {
			$sortie .= '<table role="presentation" width="100%" cellpadding="8" cellspacing="0" border="0" style="width:100%;border:2px solid #1E0F08;border-collapse:collapse;margin:0 0 18px;">';
			foreach ( $paires as list( $k, $v ) ) {
				$sortie .= '<tr>';
				$sortie .= '<th align="left" valign="top" style="width:38%;background-color:#F4EDE3;border:1px solid #1E0F08;padding:9px 12px;font-family:\'IBM Plex Mono\',Courier,monospace;font-size:12px;font-weight:700;text-transform:uppercase;color:#1E0F08;">' . esc_html( $k ) . '</th>';
				$sortie .= '<td valign="top" style="border:1px solid #1E0F08;padding:9px 12px;font-size:14px;color:#1E0F08;">' . $lier( $v ) . '</td>';
				$sortie .= '</tr>';
			}
			$sortie .= '</table>';
			continue;
		}

		$sortie .= '<p style="margin:0 0 16px;font-size:15px;line-height:1.65;color:#1E0F08;">' . nl2br( $lier( $bloc ), false ) . '</p>';
	}

	return $sortie;
}

/**
 * Envoie un e-mail HTML en utilisant le gabarit unifié Buche & bois.
 *
 * @param string|string[] $entetes En-têtes supplémentaires.
 * @param string[]        $pj      Pièces jointes.
 */
function bb_email_envoyer( string $a, string $objet, array $args, $entetes = array(), array $pj = array() ): bool {
	$liste = is_array( $entetes ) ? $entetes : array_filter( array_map( 'trim', explode( "\n", (string) $entetes ) ) );
	$a_ct  = false;
	foreach ( $liste as $h ) {
		if ( 0 === stripos( (string) $h, 'content-type:' ) ) {
			$a_ct = true;
			break;
		}
	}
	if ( ! $a_ct ) {
		$liste[] = 'Content-Type: text/html; charset=UTF-8';
	}
	if ( empty( $args['titre'] ) ) {
		$args['titre'] = $objet;
	}
	$html = bb_email_rendre( $args );
	return (bool) wp_mail( $a, wp_specialchars_decode( $objet, ENT_QUOTES ), $html, $liste, $pj );
}

/* Expéditeur homogène sur tout le site (hors réglages SMTP explicites). */
add_filter(
	'wp_mail_from_name',
	static function ( string $nom ): string {
		return ( 'WordPress' === trim( $nom ) || '' === trim( $nom ) ) ? bb_contact( 'raison_sociale' ) : $nom;
	}
);

add_filter(
	'wp_mail_from',
	static function ( string $email ): string {
		if ( 0 === stripos( trim( $email ), 'wordpress@' ) ) {
			$boutique = sanitize_email( bb_contact( 'email' ) );
			if ( is_email( $boutique ) ) {
				return $boutique;
			}
		}
		return $email;
	}
);

/* Filet de sécurité : tout e-mail WordPress encore en texte brut reçoit l'habillage HTML Buche & bois. */
add_filter(
	'wp_mail',
	static function ( array $args ): array {
		$msg     = (string) ( $args['message'] ?? '' );
		$headers = $args['headers'] ?? array();
		$liste   = is_array( $headers ) ? $headers : array_filter( array_map( 'trim', explode( "\n", (string) $headers ) ) );

		$est_html = false;
		foreach ( $liste as $h ) {
			if ( false !== stripos( (string) $h, 'text/html' ) ) {
				$est_html = true;
				break;
			}
		}
		if ( $est_html || false !== stripos( $msg, '<!doctype' ) || false !== stripos( $msg, '<html' ) ) {
			return $args;
		}

		$objet           = (string) ( $args['subject'] ?? bb_contact( 'raison_sociale' ) );
		$args['message'] = bb_email_rendre(
			array(
				'titre'        => $objet,
				'surtitre'     => bb_contact( 'raison_sociale' ) . ' · Information',
				'contenu_html' => bb_email_texte_en_html( $msg ),
			)
		);
		$liste[]         = 'Content-Type: text/html; charset=UTF-8';
		$args['headers'] = $liste;
		return $args;
	},
	90
);

/* Vignettes JPEG universelles des produits dans les e-mails WooCommerce (compatibilité Outlook / Apple Mail). */
add_filter(
	'woocommerce_email_order_items_args',
	static function ( array $args ): array {
		$args['show_image'] = true;
		$args['image_size'] = array( 64, 43 );
		return $args;
	},
	20
);

add_filter(
	'woocommerce_order_item_thumbnail',
	static function ( string $image, $item ): string {
		if ( ! is_object( $item ) || ! method_exists( $item, 'get_product' ) || ! function_exists( 'bb_produit_cle' ) ) {
			return $image;
		}
		$produit = $item->get_product();
		if ( ! $produit instanceof WC_Product ) {
			return $image;
		}
		$cle     = bb_produit_cle( $produit );
		$relatif = 'produits/mail/' . $cle . '.jpg';
		if ( '' === $cle || ! function_exists( 'bb_image_dispo' ) || ! bb_image_dispo( $relatif ) ) {
			return $image;
		}
		$url = function_exists( 'bb_image_url_versionnee' ) ? bb_image_url_versionnee( $relatif ) : bb_asset( 'img/' . $relatif );
		$nom = function_exists( 'bb_nom_court' ) && function_exists( 'bb_parent' ) ? bb_nom_court( bb_parent( $produit ) ) : $item->get_name();
		return sprintf(
			'<img src="%s" alt="%s" width="64" height="43" style="display:inline-block;vertical-align:middle;width:64px;height:43px;object-fit:cover;border:2px solid #1E0F08;margin-right:10px;background:#F4EDE3;">',
			esc_url( $url ),
			esc_attr( $nom )
		);
	},
	20,
	2
);
