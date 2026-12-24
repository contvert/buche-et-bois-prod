<?php
/**
 * E-mail client envoyé quand la commande passe à un statut du suivi (Préparée, Créneau fixé, En livraison).
 * Modifiable dans WooCommerce › Réglages › E-mails, comme les e-mails natifs.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * E-mail de changement de statut.
 */
class BB_Email_Statut extends WC_Email {

	/** Texte d'introduction par défaut. */
	private string $intro;

	/**
	 * @param string $id      Identifiant de l'e-mail.
	 * @param string $statut  Statut WooCommerce (sans « wc- »).
	 * @param string $titre   Titre dans les réglages.
	 * @param string $entete  En-tête par défaut.
	 * @param string $objet   Objet par défaut.
	 * @param string $intro   Introduction par défaut.
	 */
	public function __construct( string $id, string $statut, string $titre, string $entete, string $objet, string $intro ) {
		$this->id             = $id;
		$this->customer_email = true;
		$this->title          = $titre;
		$this->description    = 'Envoyé au client quand la commande passe en « ' . $titre . ' ».';
		$this->template_base  = BB_DIR . '/woocommerce/';
		$this->template_html  = 'emails/bb-statut.php';
		$this->template_plain = 'emails/plain/bb-statut.php';
		$this->placeholders   = array( '{order_date}' => '', '{order_number}' => '' );
		$this->bb_entete      = $entete;
		$this->bb_objet       = $objet;
		$this->intro          = $intro;

		add_action( 'woocommerce_order_status_' . $statut . '_notification', array( $this, 'trigger' ), 10, 2 );
		parent::__construct();
	}

	/** @var string */
	public string $bb_entete = '';
	/** @var string */
	public string $bb_objet = '';

	public function get_default_subject() {
		return $this->bb_objet;
	}

	public function get_default_heading() {
		return $this->bb_entete;
	}

	public function get_default_additional_content() {
		return 'Une question ? Appelez-nous au ' . bb_contact( 'telephone_affiche' ) . ' ou répondez à cet e-mail.';
	}

	/**
	 * Introduction (réglable).
	 */
	public function get_intro(): string {
		return (string) $this->get_option( 'intro', $this->intro );
	}

	/**
	 * Envoi.
	 *
	 * @param int           $commande_id Commande.
	 * @param WC_Order|bool $commande    Commande (facultatif).
	 */
	public function trigger( $commande_id, $commande = false ): void {
		$this->setup_locale();
		if ( $commande_id && ! is_a( $commande, 'WC_Order' ) ) {
			$commande = wc_get_order( $commande_id );
		}
		if ( is_a( $commande, 'WC_Order' ) ) {
			$this->object                         = $commande;
			$this->recipient                      = $commande->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $commande->get_date_created() );
			$this->placeholders['{order_number}'] = $commande->get_order_number();
		}
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
	}

	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'intro'              => $this->get_intro(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => false,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'intro'              => $this->get_intro(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => false,
				'plain_text'         => true,
				'email'              => $this,
			),
			'',
			$this->template_base
		);
	}

	public function init_form_fields() {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 3, true ),
			array(
				'intro' => array(
					'title'       => 'Introduction',
					'type'        => 'textarea',
					'default'     => $this->intro,
					'css'         => 'width:400px; height: 75px;',
					'desc_tip'    => true,
					'description' => 'Premier paragraphe de l’e-mail.',
				),
			),
			array_slice( $this->form_fields, 3, null, true )
		);
	}
}
