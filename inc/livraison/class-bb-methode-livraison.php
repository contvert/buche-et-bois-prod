<?php
/**
 * Méthode de livraison WooCommerce « Livraison Buche & bois ».
 *
 * Tarif unique : 20 € partout en France métropolitaine (hors Corse) & Belgique,
 * livré en 3 à 5 jours maximum (tarif fixe, sans livraison gratuite).
 * L'option confort est un frais séparé (voir livraison.php).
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
		$this->id                   = 'bb_livraison';
		$this->instance_id          = absint( $instance_id );
		$this->method_title         = 'Livraison Buche & bois';
		$this->method_description   = 'Tarif unique 20 € partout (France métropolitaine hors Corse & Belgique), livré en 3 à 5 jours max.';
		$this->supports             = array( 'shipping-zones', 'instance-settings' );
		$this->instance_form_fields = array(
			'title' => array(
				'title'   => 'Libellé',
				'type'    => 'text',
				'default' => 'Livraison (3 à 5 jours max)',
			),
		);
		$this->init_settings();
		$this->title = $this->get_option( 'title', 'Livraison (3 à 5 jours max)' );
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
		if ( '' === $pays ) {
			$pays = 'FR';
		}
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
			return; // Corse ou outre-mer : aucun tarif, message dédié.
		}

		$cout    = (float) $res['postes']['livraison'] + (float) $res['postes']['soufflage'];
		$libelle = 'Livraison (3 à 5 jours max)';
		$meta    = array(
			'Zone'  => $res['nom'],
			'Délai' => $res['delai'],
		);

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
