<?php
/**
 * Méthode de livraison WooCommerce « Livraison Buche & bois ».
 *
 * Tarif = livraison palette / colis + forfait soufflage (vrac), selon BB_Livraison_Calcul.
 * Les options (confort, rangement, express) sont des frais séparés (voir livraison.php).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Méthode de livraison sur mesure.
 */
class BB_Methode_Livraison extends WC_Shipping_Method {

	/**
	 * @param int $instance_id Instance dans une zone WooCommerce.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'bb_livraison';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = 'Livraison Buche & bois';
		$this->method_description = 'Tarifs par zone (codes postaux et départements), offerte dès 3 palettes, forfait soufflage du vrac. Règles : data/livraison.json du thème.';
		$this->supports           = array( 'shipping-zones', 'instance-settings' );
		$this->instance_form_fields = array(
			'title' => array(
				'title'   => 'Libellé',
				'type'    => 'text',
				'default' => 'Livraison',
			),
		);
		$this->init_settings();
		$this->title = $this->get_option( 'title', 'Livraison' );
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Calcule le tarif d'un colis WooCommerce.
	 *
	 * @param array $package Colis (contenu + destination).
	 */
	public function calculate_shipping( $package = array() ): void {
		$destination = $package['destination'] ?? array();
		$pays        = (string) ( $destination['country'] ?? '' );
		if ( ! in_array( $pays, array( 'FR', 'BE' ), true ) ) {
			return;
		}
		$res = bb_livraison()->calculer(
			array(
				'codePostal' => (string) ( $destination['postcode'] ?? '' ),
				'belgique'   => 'BE' === $pays,
				'lignes'     => bb_livraison_lignes( (array) ( $package['contents'] ?? array() ) ),
				'options'    => array(),
			)
		);
		if ( null === $res['zone'] ) {
			return; // Corse, outre-mer ou code postal manquant : aucun tarif, message dédié.
		}

		$cout     = (float) $res['postes']['livraison'] + (float) $res['postes']['soufflage'];
		$libelle  = $res['palettes'] >= 3 ? 'Livraison offerte' : $this->title;
		$meta     = array(
			'Zone'  => $res['nom'],
			'Délai' => $res['delai'],
		);
		if ( ! empty( $res['delai_vrac'] ) ) {
			$meta['Délai vrac'] = $res['delai_vrac'];
		}
		foreach ( $res['detail'] as list( $poste, $montant ) ) {
			if ( in_array( $poste, array( 'Option confort', 'Rangement', 'Express 24 h' ), true ) ) {
				continue;
			}
			$meta[ $poste ] = $montant > 0 ? wc_format_decimal( $montant, 2 ) . ' €' : 'offert';
		}

		$this->add_rate(
			array(
				'id'        => $this->get_rate_id(),
				'label'     => $libelle,
				'cost'      => $cout,
				'taxes'     => false,
				'meta_data' => $meta,
				'package'   => $package,
			)
		);
	}
}
