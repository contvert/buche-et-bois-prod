<?php
/**
 * Statuts de commande du suivi en 5 étapes (README, ChantierCCompte) :
 *   Confirmée (« En cours » renommé) → Préparée → Créneau fixé → En livraison → Livrée (« Terminée » renommé).
 * Un e-mail part vers le client à chaque changement (Préparée, Créneau fixé, En livraison ; Livrée = e-mail natif).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Statuts ajoutés : clé (sans « wc- ») => [libellé, sous-titre de la frise]. */
const BB_STATUTS = array(
	'bb-preparee'  => array( 'Préparée', 'Palette inspectée' ),
	'bb-creneau'   => array( 'Créneau fixé', 'Appel 48 h avant' ),
	'bb-livraison' => array( 'En livraison', 'Le jour J' ),
);

/**
 * Les 5 étapes du suivi : [statut WooCommerce sans « wc- », libellé, sous-titre].
 */
function bb_etapes_suivi(): array {
	return array(
		array( 'processing', 'Confirmée', 'Paiement validé' ),
		array( 'bb-preparee', 'Préparée', 'Palette inspectée' ),
		array( 'bb-creneau', 'Créneau fixé', 'Appel 48 h avant' ),
		array( 'bb-livraison', 'En livraison', 'Le jour J' ),
		array( 'completed', 'Livrée', 'Vérifiée et signée' ),
	);
}

/**
 * Indice de l'étape atteinte (0 à 4), ou -1 si la commande n'est pas encore confirmée (virement en attente…).
 */
function bb_etape_commande( WC_Order $commande ): int {
	foreach ( bb_etapes_suivi() as $i => $e ) {
		if ( $commande->has_status( $e[0] ) ) {
			return $i;
		}
	}
	return -1;
}

add_action(
	'init',
	static function () {
		foreach ( BB_STATUTS as $cle => list( $libelle ) ) {
			register_post_status(
				'wc-' . $cle,
				array(
					'label'                     => $libelle,
					'public'                    => false,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: nombre de commandes */
					'label_count'               => _n_noop( $libelle . ' <span class="count">(%s)</span>', $libelle . ' <span class="count">(%s)</span>', 'buche-et-bois' ),
				)
			);
		}
	}
);

/* Ordre des statuts dans l'administration, et libellés du suivi pour les statuts natifs. */
add_filter(
	'wc_order_statuses',
	static function ( array $statuts ): array {
		$sortie = array();
		foreach ( $statuts as $cle => $libelle ) {
			if ( 'wc-processing' === $cle ) {
				$sortie[ $cle ] = 'Confirmée';
				foreach ( BB_STATUTS as $k => list( $l ) ) {
					$sortie[ 'wc-' . $k ] = $l;
				}
				continue;
			}
			$sortie[ $cle ] = 'wc-completed' === $cle ? 'Livrée' : $libelle;
		}
		return $sortie;
	}
);

/* Ce sont des commandes payées (rapports, téléchargements, comptes). */
add_filter( 'woocommerce_order_is_paid_statuses', static fn( array $s ): array => array_merge( $s, array_keys( BB_STATUTS ) ) );
add_filter( 'woocommerce_reports_order_statuses', static fn( $s ) => is_array( $s ) ? array_merge( $s, array_keys( BB_STATUTS ) ) : $s );

/* Actions groupées « Passer en … » dans les deux écrans de commandes (HPOS et classique). */
foreach ( array( 'bulk_actions-woocommerce_page_wc-orders', 'bulk_actions-edit-shop_order' ) as $bb_ecran ) {
	add_filter(
		$bb_ecran,
		static function ( array $actions ): array {
			foreach ( BB_STATUTS as $cle => list( $libelle ) ) {
				$actions[ 'mark_' . $cle ] = 'Passer en « ' . $libelle . ' »';
			}
			return $actions;
		}
	);
}

/* E-mails client, un par statut ajouté. */
add_filter(
	'woocommerce_email_classes',
	static function ( array $classes ): array {
		require_once __DIR__ . '/class-bb-email-statut.php';
		$classes['BB_Email_Preparee']  = new BB_Email_Statut(
			'bb_preparee',
			'bb-preparee',
			'Commande préparée',
			'Votre commande est préparée',
			'Votre commande {order_number} est préparée',
			'Palette inspectée : votre commande est prête à partir. Nous vous appelons 48 h avant la livraison pour fixer le créneau.'
		);
		$classes['BB_Email_Creneau']   = new BB_Email_Statut(
			'bb_creneau',
			'bb-creneau',
			'Créneau fixé',
			'Votre créneau est fixé',
			'Créneau de livraison fixé pour votre commande {order_number}',
			'Le créneau de livraison de votre commande est fixé, comme convenu par téléphone. Prévoyez un accès dégagé pour le camion.'
		);
		$classes['BB_Email_Livraison'] = new BB_Email_Statut(
			'bb_livraison',
			'bb-livraison',
			'Commande en livraison',
			'Votre commande est en route',
			'Votre commande {order_number} est en livraison',
			'C’est le jour J. À la réception, vérifiez la palette, le film, le volume et l’état du bois, et notez vos réserves sur le bon de livraison avant de signer.'
		);
		return $classes;
	}
);

/* Les statuts ajoutés déclenchent l'envoi des e-mails. */
add_filter(
	'woocommerce_email_actions',
	static function ( array $actions ): array {
		foreach ( array_keys( BB_STATUTS ) as $cle ) {
			$actions[] = 'woocommerce_order_status_' . $cle;
		}
		return $actions;
	}
);

/* Invitation à déposer un avis vérifié après livraison (« Livrée » / customer_completed_order). */
add_action(
	'woocommerce_email_after_order_table',
	static function ( $order, bool $sent_to_admin, bool $plain_text, $email = null ) {
		if ( $sent_to_admin || ! ( $order instanceof WC_Order ) || ! ( $email instanceof WC_Email ) ) {
			return;
		}
		if ( 'customer_completed_order' !== $email->id ) {
			return;
		}

		$avis_google = function_exists( 'bb_reglage' ) ? trim( (string) bb_reglage( 'avis_google_url' ) ) : '';
		$url_produit = '';
		foreach ( $order->get_items() as $item ) {
			if ( $item->get_meta( '_bb_offert' ) ) {
				continue;
			}
			$p = $item->get_product();
			if ( $p ) {
				$parent = $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : $p;
				if ( $parent ) {
					$url_produit = get_permalink( $parent->get_id() ) . '#reviews';
					break;
				}
			}
		}

		if ( '' === $avis_google && '' === $url_produit ) {
			return;
		}

		if ( $plain_text ) {
			echo "\n--- Votre avis compte ---\n";
			echo "Votre bois est bien livré ! Partagez votre retour en 30 secondes :\n";
			if ( '' !== $avis_google ) {
				echo 'Avis Google : ' . esc_url_raw( $avis_google ) . "\n";
			}
			if ( '' !== $url_produit ) {
				echo 'Noter le produit : ' . esc_url_raw( $url_produit ) . "\n";
			}
			return;
		}

		echo '<div style="margin:24px 0;padding:18px 20px;border:2px solid #1E0F08;background-color:#F4EDE3;">';
		echo '<p style="margin:0 0 8px;font-family:\'Big Shoulders Display\',Impact,sans-serif;font-size:22px;font-weight:900;text-transform:uppercase;color:#1E0F08;">Votre avis aide les prochains foyers</p>';
		echo '<p style="margin:0 0 14px;font-size:14px;line-height:1.55;color:#1E0F08;">Tout s’est bien passé à la livraison ? Partagez votre expérience en 30 secondes.</p>';
		echo '<p style="margin:0;">';
		if ( '' !== $avis_google ) {
			printf(
				'<a href="%s" style="display:inline-block;padding:10px 18px;background-color:#D2232A;color:#FFFFFF;border:2px solid #1E0F08;font-weight:800;text-decoration:none;margin-right:10px;">Laisser un avis Google →</a>',
				esc_url( $avis_google )
			);
		}
		if ( '' !== $url_produit ) {
			printf(
				'<a href="%s" style="display:inline-block;padding:10px 16px;background-color:#FFFFFF;color:#1E0F08;border:2px solid #1E0F08;font-weight:800;text-decoration:none;">Noter votre produit →</a>',
				esc_url( $url_produit )
			);
		}
		echo '</p></div>';
	},
	25,
	4
);
