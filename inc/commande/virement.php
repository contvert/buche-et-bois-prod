<?php
/**
 * Paiement par virement SEPA (BACS) : coordonnées bancaires, référence de commande,
 * popup d'instructions sur la confirmation et envoi sécurisé de justificatif (capture/PDF).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Taille maximale du justificatif envoyé (5 Mo) et types réels autorisés. */
const BB_VIREMENT_TAILLE_MAX = 5 * MB_IN_BYTES;
const BB_VIREMENT_TYPES      = array(
	'image/jpeg'      => 'jpg',
	'image/png'       => 'png',
	'image/webp'      => 'webp',
	'application/pdf' => 'pdf',
);

const BB_META_PREUVE_VIREMENT_LE   = '_bb_preuve_virement_le';
const BB_META_PREUVE_VIREMENT_NOTE = '_bb_preuve_virement_note';
const BB_VIREMENT_RIB_VER          = '2026-12-31-rib-sepa-v1';

/**
 * Synchronise le RIB SEPA (titulaire, IBAN, BIC) dans les options WooCommerce BACS.
 * Idempotent : s'exécute une seule fois par version BB_VIREMENT_RIB_VER.
 */
function bb_virement_sync_rib_sepa_v1(): void {
	if ( BB_VIREMENT_RIB_VER === get_option( 'bb_virement_rib_ver', '' ) ) {
		return;
	}

	update_option(
		'woocommerce_bacs_accounts',
		array(
			array(
				'account_name'   => 'Buche et Bois',
				'account_number' => '',
				'bank_name'      => '',
				'sort_code'      => '',
				'iban'           => 'IE39PPSE99038004562826',
				'bic'            => 'PPSEIE22XXX',
			),
		)
	);

	$bacs = get_option( 'woocommerce_bacs_settings', array() );
	if ( ! is_array( $bacs ) ) {
		$bacs = array();
	}
	$bacs['enabled'] = 'yes';
	if ( empty( $bacs['title'] ) ) {
		$bacs['title'] = 'Virement SEPA';
	}
	update_option( 'woocommerce_bacs_settings', $bacs );

	update_option( 'bb_virement_rib_ver', BB_VIREMENT_RIB_VER, true );
}
add_action( 'init', 'bb_virement_sync_rib_sepa_v1', 25 );

/**
 * La commande relève-t-elle du virement bancaire (BACS) ?
 */
function bb_virement_est_eligible( $commande ): bool {
	if ( ! $commande instanceof WC_Order ) {
		return false;
	}
	if ( 'bacs' !== $commande->get_payment_method() ) {
		return false;
	}
	return ! $commande->has_status( array( 'cancelled', 'refunded', 'failed', 'trash', 'checkout-draft', 'auto-draft' ) );
}

/**
 * Coordonnées bancaires, référence, montant et état du justificatif pour une commande BACS.
 * Ne fabrique jamais de faux IBAN : affiche « [À COMPLÉTER] » tant qu'aucun compte n'est saisi dans WooCommerce.
 *
 * @return array{
 *   order_id:int,
 *   order_key:string,
 *   reference:string,
 *   montant_affiche:string,
 *   montant_copie:string,
 *   instructions:string,
 *   comptes:array<int, array{nom:string, banque:string, iban:string, bic:string}>,
 *   configure:bool,
 *   paye:bool,
 *   preuve_le:string,
 *   preuve_note:string
 * }
 */
function bb_virement_infos( WC_Order $commande ): array {
	$comptes_bruts = get_option( 'woocommerce_bacs_accounts', array() );
	$reglages_bacs = get_option( 'woocommerce_bacs_settings', array() );

	$comptes   = array();
	$configure = false;
	if ( is_array( $comptes_bruts ) ) {
		foreach ( $comptes_bruts as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$iban = trim( (string) ( $c['iban'] ?? $c['account_number'] ?? '' ) );
			$bic  = trim( (string) ( $c['bic'] ?? $c['sort_code'] ?? '' ) );
			$nom  = trim( (string) ( $c['account_name'] ?? '' ) );
			$bnq  = trim( (string) ( $c['bank_name'] ?? '' ) );
			if ( '' !== $iban || '' !== $nom || '' !== $bnq ) {
				if ( '' !== $iban ) {
					$configure = true;
				}
				$comptes[] = array(
					'nom'    => '' !== $nom ? $nom : bb_contact( 'raison_sociale' ),
					'banque' => '' !== $bnq ? $bnq : ( '' !== $iban ? '' : '[À COMPLÉTER]' ),
					'iban'   => '' !== $iban ? strtoupper( $iban ) : '[À COMPLÉTER]',
					'bic'    => '' !== $bic ? strtoupper( $bic ) : '[À COMPLÉTER]',
				);
			}
		}
	}

	if ( empty( $comptes ) ) {
		$comptes[] = array(
			'nom'    => bb_contact( 'raison_sociale' ),
			'banque' => '[À COMPLÉTER]',
			'iban'   => '[À COMPLÉTER]',
			'bic'    => '[À COMPLÉTER]',
		);
	}

	$instructions = '';
	if ( is_array( $reglages_bacs ) && ! empty( $reglages_bacs['instructions'] ) ) {
		$instructions = trim( wp_strip_all_tags( (string) $reglages_bacs['instructions'] ) );
	}
	if ( '' === $instructions ) {
		$instructions = 'Effectuez le virement SEPA avec la référence exacte de votre commande. Votre commande est préparée dès réception du paiement (en général sous 24 à 48 h selon votre banque).';
	}

	$total = (float) $commande->get_total();

	return array(
		'order_id'        => $commande->get_id(),
		'order_key'       => (string) $commande->get_order_key(),
		'reference'       => (string) $commande->get_order_number(),
		'montant_affiche' => bb_eur( $total ),
		'montant_copie'   => number_format( $total, 2, ',', '' ),
		'instructions'    => $instructions,
		'comptes'         => $comptes,
		'configure'       => $configure,
		'paye'            => $commande->is_paid(),
		'preuve_le'       => (string) $commande->get_meta( BB_META_PREUVE_VIREMENT_LE ),
		'preuve_note'     => (string) $commande->get_meta( BB_META_PREUVE_VIREMENT_NOTE ),
	);
}

/* Retire l'affichage brut du tableau BACS par défaut sur thankyou.php, remplacé par notre encadré et popup. */
function bb_virement_retirer_tableau_wc(): void {
	global $wp_filter;
	if ( empty( $wp_filter['woocommerce_thankyou_bacs'] ) || empty( $wp_filter['woocommerce_thankyou_bacs']->callbacks ) ) {
		return;
	}
	foreach ( $wp_filter['woocommerce_thankyou_bacs']->callbacks as $prio => $callbacks ) {
		foreach ( $callbacks as $cb ) {
			if ( is_array( $cb['function'] ) && isset( $cb['function'][0], $cb['function'][1] ) && $cb['function'][0] instanceof WC_Gateway_BACS && 'thankyou_page' === $cb['function'][1] ) {
				remove_action( 'woocommerce_thankyou_bacs', $cb['function'], (int) $prio );
			}
		}
	}
}
add_action( 'wp', static function () {
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		bb_virement_retirer_tableau_wc();
	}
}, 20 );
add_action( 'woocommerce_thankyou_bacs', 'bb_virement_retirer_tableau_wc', 1 );

/* E-mails WooCommerce : encadré virement SEPA avec référence obligatoire et bouton justificatif. */
add_action(
	'woocommerce_email_before_order_table',
	static function ( $commande, bool $sent_to_admin, bool $plain_text ): void {
		if ( $plain_text || $sent_to_admin || ! bb_virement_est_eligible( $commande ) || $commande->is_paid() ) {
			return;
		}
		global $wp_filter;
		if ( ! empty( $wp_filter['woocommerce_email_before_order_table']->callbacks ) ) {
			foreach ( $wp_filter['woocommerce_email_before_order_table']->callbacks as $prio => $callbacks ) {
				foreach ( $callbacks as $cb ) {
					if ( is_array( $cb['function'] ) && isset( $cb['function'][0], $cb['function'][1] ) && $cb['function'][0] instanceof WC_Gateway_BACS && 'email_instructions' === $cb['function'][1] ) {
						remove_action( 'woocommerce_email_before_order_table', $cb['function'], (int) $prio );
					}
				}
			}
		}
		$vir  = bb_virement_infos( $commande );
		$lien = $commande->get_customer_id() ? $commande->get_view_order_url() : $commande->get_checkout_order_received_url();
		?>
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border:2px solid #1E0F08;background-color:#FCE3CF;margin:0 0 22px;border-collapse:collapse;">
			<tr>
				<td style="padding:18px 20px;color:#1E0F08;font-family:Inter,Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;">
					<p style="margin:0 0 6px;font-family:'IBM Plex Mono',Courier,monospace;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#1E0F08;">Paiement par virement SEPA</p>
					<p style="margin:0 0 12px;font-size:15px;color:#1E0F08;">
						Indiquez impérativement la référence <strong style="font-family:'IBM Plex Mono',Courier,monospace;background-color:#FFFFFF;border:1px solid #1E0F08;padding:2px 6px;"><?php echo esc_html( $vir['reference'] ); ?></strong> lors de votre virement de <strong><?php echo esc_html( wp_strip_all_tags( $vir['montant_affiche'] ) ); ?></strong>.
					</p>
					<table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="width:100%;background-color:#FFFFFF;border:1px solid #1E0F08;border-collapse:collapse;margin:0 0 12px;">
						<?php foreach ( $vir['comptes'] as $cpt ) : ?>
							<tr><th align="left" style="width:30%;background-color:#F4EDE3;border:1px solid #1E0F08;padding:7px 10px;font-size:12px;">Titulaire</th><td style="border:1px solid #1E0F08;padding:7px 10px;font-size:13px;"><?php echo esc_html( $cpt['nom'] ); ?></td></tr>
							<?php if ( '' !== $cpt['banque'] ) : ?>
								<tr><th align="left" style="background-color:#F4EDE3;border:1px solid #1E0F08;padding:7px 10px;font-size:12px;">Banque</th><td style="border:1px solid #1E0F08;padding:7px 10px;font-size:13px;"><?php echo esc_html( $cpt['banque'] ); ?></td></tr>
							<?php endif; ?>
							<tr><th align="left" style="background-color:#F4EDE3;border:1px solid #1E0F08;padding:7px 10px;font-size:12px;">IBAN</th><td style="border:1px solid #1E0F08;padding:7px 10px;font-family:'IBM Plex Mono',Courier,monospace;font-size:13px;"><?php echo esc_html( $cpt['iban'] ); ?></td></tr>
							<tr><th align="left" style="background-color:#F4EDE3;border:1px solid #1E0F08;padding:7px 10px;font-size:12px;">BIC</th><td style="border:1px solid #1E0F08;padding:7px 10px;font-family:'IBM Plex Mono',Courier,monospace;font-size:13px;"><?php echo esc_html( $cpt['bic'] ); ?></td></tr>
						<?php endforeach; ?>
					</table>
					<p style="margin:0;">
						<a href="<?php echo esc_url( $lien ); ?>" style="display:inline-block;padding:10px 16px;background-color:#D2232A;color:#FFFFFF;border:2px solid #1E0F08;font-family:Impact,'Arial Narrow',Arial,sans-serif;font-size:15px;font-weight:800;text-transform:uppercase;text-decoration:none;">Voir le RIB et envoyer mon justificatif</a>
					</p>
				</td>
			</tr>
		</table>
		<?php
	},
	5,
	3
);

/* Ressources du popup virement sur la page de confirmation et le détail de commande client (avant veillee.css). */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$conf  = function_exists( 'is_order_received_page' ) && is_order_received_page();
		$ordre = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' );
		if ( ! $conf && ! $ordre ) {
			return;
		}
		bb_style( 'virement', 'virement.css', array( 'bb-composants' ) );
		bb_module( 'virement', 'virement.js' );
	},
	20
);

/**
 * Contrôle le fichier justificatif envoyé (taille, upload réel, MIME par finfo, intégrité image/PDF).
 * Retourne '' si valide, sinon le message d'erreur.
 */
function bb_virement_verifier_fichier( array $fichier ): string {
	$err = (int) ( $fichier['error'] ?? UPLOAD_ERR_NO_FILE );
	if ( UPLOAD_ERR_NO_FILE === $err ) {
		return 'Sélectionnez une capture d’écran ou un récépissé PDF.';
	}
	if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err || (int) ( $fichier['size'] ?? 0 ) > BB_VIREMENT_TAILLE_MAX ) {
		return 'Le fichier doit faire moins de 5 Mo.';
	}
	if ( UPLOAD_ERR_OK !== $err || empty( $fichier['tmp_name'] ) || ! is_uploaded_file( (string) $fichier['tmp_name'] ) || (int) ( $fichier['size'] ?? 0 ) <= 0 ) {
		return 'Le fichier n’a pas pu être reçu. Réessayez.';
	}
	$tmp   = (string) $fichier['tmp_name'];
	$finfo = function_exists( 'finfo_open' ) ? finfo_open( FILEINFO_MIME_TYPE ) : false;
	$mime  = $finfo ? (string) finfo_file( $finfo, $tmp ) : '';
	if ( $finfo ) {
		finfo_close( $finfo );
	}
	if ( ! isset( BB_VIREMENT_TYPES[ $mime ] ) ) {
		return 'Formats acceptés : JPG, PNG, WebP ou PDF (5 Mo maximum).';
	}
	if ( 'application/pdf' === $mime ) {
		$h = @fopen( $tmp, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$entete = $h ? (string) fread( $h, 5 ) : '';
		if ( $h ) {
			fclose( $h );
		}
		if ( '%PDF-' !== $entete ) {
			return 'Le document PDF semble invalide ou endommagé.';
		}
	} elseif ( ! @getimagesize( $tmp ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return 'L’image semble invalide. Formats acceptés : JPG, PNG, WebP ou PDF.';
	}
	return '';
}

/* Point d'accès REST : envoi du justificatif de virement (capture ou PDF). */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bb/v1',
			'/commande/preuve-virement',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'bb_rest_preuve_virement',
				'permission_callback' => '__return_true',
			)
		);
	}
);

/**
 * Traitement de l'envoi d'un justificatif de virement : vérification nonce/clé, validation fichier, e-mail, méta & note.
 */
function bb_rest_preuve_virement( WP_REST_Request $requete ): WP_REST_Response {
	$nonce = (string) $requete->get_header( 'X-WP-Nonce' );
	if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'La session a expiré. Rechargez la page puis réessayez.' ), 403 );
	}

	if ( ! bb_limite_debit( 'preuve_virement', 5, HOUR_IN_SECONDS ) ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Trop d’envois en peu de temps. Réessayez dans une heure ou appelez le ' . bb_contact( 'telephone_affiche' ) . '.' ), 429 );
	}

	$params    = $requete->get_params();
	$order_id  = absint( $params['order_id'] ?? 0 );
	$order_key = sanitize_text_field( (string) ( $params['order_key'] ?? '' ) );
	$commande  = ( $order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $order_id ) : false;

	$eligible = $commande instanceof WC_Order && bb_virement_est_eligible( $commande );
	$autorise = $eligible && (
		( '' !== $order_key && hash_equals( (string) $commande->get_order_key(), $order_key ) )
		|| ( is_user_logged_in() && ( (int) $commande->get_customer_id() === get_current_user_id() || current_user_can( 'manage_woocommerce' ) ) )
	);

	if ( ! $autorise ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Accès refusé ou commande non éligible au virement.' ), 403 );
	}

	if ( $commande->is_paid() ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'Cette commande est déjà marquée comme payée.' ), 400 );
	}

	$fichiers = $requete->get_file_params();
	$fichier  = isset( $fichiers['preuve'] ) && is_array( $fichiers['preuve'] ) ? $fichiers['preuve'] : array();
	$erreur   = bb_virement_verifier_fichier( $fichier );
	if ( '' !== $erreur ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => $erreur ), 400 );
	}

	$note = mb_substr( trim( sanitize_textarea_field( (string) ( $params['note'] ?? '' ) ) ), 0, 500 );
	$ref  = (string) $commande->get_order_number();

	$dossier = '';
	$dest    = '';
	$ok      = false;
	try {
		$finfo = function_exists( 'finfo_open' ) ? finfo_open( FILEINFO_MIME_TYPE ) : false;
		$mime  = $finfo ? (string) finfo_file( $finfo, (string) $fichier['tmp_name'] ) : '';
		if ( $finfo ) {
			finfo_close( $finfo );
		}
		$ext     = BB_VIREMENT_TYPES[ $mime ] ?? 'jpg';
		$dossier = trailingslashit( get_temp_dir() ) . 'bb-virement-' . wp_generate_password( 16, false );
		if ( ! wp_mkdir_p( $dossier ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Impossible de traiter le fichier pour le moment.' ), 500 );
		}
		$nom_ref = sanitize_file_name( strtolower( $ref ) );
		$dest    = $dossier . '/justificatif-' . $nom_ref . '.' . $ext;
		if ( ! move_uploaded_file( (string) $fichier['tmp_name'], $dest ) ) {
			return new WP_REST_Response( array( 'ok' => false, 'message' => 'Le fichier n’a pas pu être préparé pour l’envoi.' ), 500 );
		}

		$client_nom = trim( $commande->get_formatted_billing_full_name() );
		$email_cli  = sanitize_email( (string) $commande->get_billing_email() );
		$corps      = "Un justificatif de virement SEPA vient d'être envoyé depuis le site.\n\n";
		$corps     .= bb_formulaire_lignes(
			array(
				'Référence / Commande' => $ref . ' (ID #' . $commande->get_id() . ')',
				'Montant TTC'          => wp_strip_all_tags( bb_eur( (float) $commande->get_total() ) ),
				'Client'               => $client_nom ?: $email_cli,
				'E-mail client'        => $email_cli,
				'Note du client'       => $note ?: 'Aucune',
				'Date d’envoi'         => bb_formulaire_horodatage(),
				'Fiche commande'       => $commande->get_edit_order_url(),
			)
		);

		$entetes = $email_cli ? array( 'Reply-To: <' . $email_cli . '>' ) : array();
		$ok      = bb_formulaire_mail(
			bb_contact( 'email' ),
			'[Justificatif virement] ' . $ref,
			$corps,
			$entetes,
			array( $dest )
		);
	} finally {
		if ( $dest && file_exists( $dest ) ) {
			wp_delete_file( $dest );
		}
		if ( $dossier && is_dir( $dossier ) ) {
			@rmdir( $dossier ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}

	if ( ! $ok ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => 'L’envoi a échoué. Réessayez dans un instant ou appelez le ' . bb_contact( 'telephone_affiche' ) . '.' ), 500 );
	}

	$horodatage = wp_date( 'd/m/Y à H:i' );
	$commande->update_meta_data( BB_META_PREUVE_VIREMENT_LE, $horodatage );
	if ( '' !== $note ) {
		$commande->update_meta_data( BB_META_PREUVE_VIREMENT_NOTE, $note );
	}
	$commande->save_meta_data();
	$commande->add_order_note(
		'Justificatif de virement transmis par le client le ' . $horodatage
		. ( '' !== $note ? ' — Note : ' . $note : '' )
		. ' (transmis par e-mail à ' . bb_contact( 'email' ) . ').'
	);

	$reponse = new WP_REST_Response(
		array(
			'ok'      => true,
			'message' => 'Justificatif bien transmis ! Notre équipe vérifie votre virement et lance la préparation dès réception.',
			'date'    => $horodatage,
		),
		200
	);
	$reponse->header( 'Cache-Control', 'no-store, max-age=0' );
	return $reponse;
}
