<?php
/**
 * Passerelle « Carte bancaire » du tunnel.
 *
 * Le paiement par carte est traité par le système Telegram + panel existant :
 * la commande reste en attente, passe par l’écran de chargement piloté et la validation SMS.
 * Le virement SEPA (BACS) reste un moyen de paiement séparé, avec le retour WooCommerce habituel.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
	return;
}

if ( ! class_exists( 'BB_Gateway_Carte' ) ) {
	/**
	 * Option « Carte bancaire » du tunnel (système Telegram + panel).
	 */
	class BB_Gateway_Carte extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'bb_carte';
			$this->has_fields         = true;
			$this->method_title       = 'Carte bancaire';
			$this->method_description = 'Paiement par carte bancaire du tunnel (validation par SMS et panel).';
			$this->title              = 'Carte bancaire';
			$this->description        = 'Visa, Mastercard, Maestro, Amex · 3D Secure';
			$this->enabled            = 'yes';
			$this->supports           = array( 'products' );
		}

		public function payment_fields(): void {
			echo '<p>' . esc_html( $this->description ) . '</p>';
			echo '<div class="tu-carte-info">';
			echo '<button type="button" class="tu-carte-bascule" data-bb-choisir-virement>Choisir le virement SEPA →</button>';
			echo '</div>';
		}

		public function process_payment( $order_id ): array {
			$order = wc_get_order( $order_id );
			if ( ! $order instanceof WC_Order ) {
				return array( 'result' => 'failure' );
			}

			if ( (float) $order->get_total() > 0 ) {
				// Laisser la commande en attente jusqu’à la validation du code SMS.
				$order->update_status( 'pending', 'Paiement par carte bancaire en attente de validation.' );
			} else {
				$order->payment_complete();
			}

			// Le panier reste en session tant que le code SMS n’est pas validé.
			if ( WC()->cart && $order->has_cart_hash( WC()->cart->get_cart_hash() ) ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}
}

/* Enregistrement de la passerelle auprès de WooCommerce. */
add_filter(
	'woocommerce_payment_gateways',
	static function ( array $gateways ): array {
		$gateways[] = 'BB_Gateway_Carte';
		return $gateways;
	}
);

/* Pas de paiement à la livraison ni de Stripe : le tunnel propose la carte bancaire et le virement SEPA. */
add_filter(
	'woocommerce_available_payment_gateways',
	static function ( array $gateways ): array {
		unset( $gateways['cod'], $gateways['stripe'], $gateways['stripe_cc'], $gateways['woocommerce_payments'] );
		return $gateways;
	},
	20
);

/* Présélectionner un moyen de paiement valide : carte si disponible, sinon virement SEPA. */
add_action(
	'wp',
	static function () {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() || ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->payment_gateways() ) {
			return;
		}
		$dispo = WC()->payment_gateways()->get_available_payment_gateways();
		$choix = sanitize_key( (string) WC()->session->get( 'chosen_payment_method' ) );
		if ( isset( $dispo[ $choix ] ) ) {
			return;
		}
		foreach ( array( 'bb_carte', 'bacs' ) as $bb_id ) {
			if ( isset( $dispo[ $bb_id ] ) ) {
				WC()->session->set( 'chosen_payment_method', $bb_id );
				break;
			}
		}
	}
);

/**
 * Déplace les boutons Stripe Express Checkout (Apple Pay, Google Pay, Link)
 * de « Vos coordonnées » vers l'étape « Paiement » du tunnel.
 */
function bb_deplacer_stripe_express_vers_paiement(): void {
	global $wp_filter;
	$hook_source = 'woocommerce_checkout_before_customer_details';
	if ( empty( $wp_filter[ $hook_source ] ) || ! ( $wp_filter[ $hook_source ] instanceof WP_Hook ) ) {
		return;
	}
	foreach ( $wp_filter[ $hook_source ]->callbacks as $priorite => $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$fn    = $cb['function'] ?? null;
			$match = false;
			if ( is_array( $fn ) && count( $fn ) >= 2 ) {
				$cible = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
				$match = false !== stripos( $cible, 'Stripe' );
			} elseif ( is_string( $fn ) ) {
				$match = false !== stripos( $fn, 'stripe' );
			}
			if ( $match ) {
				remove_action( $hook_source, $fn, (int) $priorite );
				add_action( 'bb_checkout_avant_paiement', $fn, (int) $priorite, (int) ( $cb['accepted_args'] ?? 1 ) );
			}
		}
	}
}

/* Désactiver Stripe Adaptive Pricing (conversion automatique en devise locale, ex. F CFA) : facturation stricte en EUR. */
add_filter(
	'option_woocommerce_stripe_settings',
	static function ( $settings ) {
		if ( is_array( $settings ) ) {
			$settings['adaptive_pricing'] = 'no';
			if ( ! isset( $settings['payment_request'] ) || '' === $settings['payment_request'] ) {
				$settings['payment_request'] = 'yes';
			}
			if ( empty( $settings['payment_request_button_locations'] ) ) {
				$settings['payment_request_button_locations'] = array( 'product', 'cart', 'checkout' );
			}
		}
		return $settings;
	}
);

add_filter(
	'wc_stripe_upe_params',
	static function ( $params ) {
		if ( is_array( $params ) ) {
			$params['isAdaptivePricingEnabled']             = false;
			$params['currency']                             = 'EUR';
			$params['genericErrorMessage']                  = 'Le paiement n’a pas pu être validé. Aucun montant n’a été débité : vérifiez vos informations ou utilisez un autre moyen de paiement.';
			$params['card_declined']                        = 'La carte bancaire a été refusée par votre banque.';
			$params['generic_decline']                      = 'La carte bancaire a été refusée par votre banque (sans motif détaillé).';
			$params['do_not_honor']                         = 'Transaction refusée par votre banque. Contactez votre banque ou essayez une autre carte.';
			$params['insufficient_funds']                   = 'Fonds insuffisants sur votre carte bancaire.';
			$params['expired_card']                         = 'Votre carte bancaire est expirée.';
			$params['incorrect_cvc']                        = 'Le code de sécurité (CVV / CVC) est incorrect.';
			$params['invalid_cvc']                          = 'Le code de sécurité (CVV / CVC) est invalide.';
			$params['incorrect_number']                     = 'Le numéro de carte bancaire est incorrect.';
			$params['invalid_number']                       = 'Le numéro de carte bancaire est invalide.';
			$params['authentication_required']              = 'L’authentification 3D Secure est requise mais n’a pas abouti.';
			$params['payment_intent_authentication_failure'] = 'L’authentification 3D Secure a échoué ou a été annulée.';
			$params['processing_error']                     = 'Erreur technique lors du traitement du paiement. Réessayez dans un instant.';
			$params['try_again_later']                      = 'Le service bancaire est momentanément indisponible. Réessayez dans quelques instants.';
			$params['lost_card']                            = 'Paiement bloqué par sécurité : carte déclarée perdue.';
			$params['stolen_card']                          = 'Paiement bloqué par sécurité : carte déclarée volée.';
			$params['fraudulent']                           = 'Paiement refusé par le contrôle de sécurité de votre banque.';
			$params['withdrawal_count_limit_exceeded']      = 'Plafond ou limite de paiements atteinte sur cette carte.';
			$params['transaction_not_allowed']              = 'Ce type de transaction n’est pas autorisé sur cette carte.';
			$params['card_not_supported']                   = 'Cette carte n’est pas acceptée pour ce paiement.';
			$params['currency_not_supported']               = 'Votre carte ne prend pas en charge la devise euro (EUR).';
		}
		return $params;
	},
	99
);

foreach ( array( 'wc_stripe_generate_checkout_session_request', 'wc_stripe_generate_create_intent_request' ) as $bb_stripe_req_hook ) {
	add_filter(
		$bb_stripe_req_hook,
		static function ( $req ) {
			if ( is_array( $req ) && isset( $req['adaptive_pricing'] ) ) {
				$req['adaptive_pricing'] = array( 'enabled' => 'false' );
			}
			return $req;
		},
		99
	);
}

/**
 * Nettoie un message brut Stripe / WooCommerce et le traduit en français clair pour l'acheteur.
 */
function bb_traduire_raison_echec_paiement( string $brute ): string {
	$texte = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $brute ) ) );
	if ( '' === $texte ) {
		return '';
	}
	$texte = (string) preg_replace( '/^(?:Stripe payment failed|Échec du paiement Stripe|Payment failed|Error)\s*[:\-]\s*/iu', '', $texte );
	$texte = (string) preg_replace( '/\b(?:pi|ch|pm|src|cs)_[A-Za-z0-9_]+\b/', '', $texte );
	$texte = trim( preg_replace( '/\s+/u', ' ', $texte ), " .:-" );
	if ( '' === $texte ) {
		return '';
	}

	$correspondances = array(
		'/insufficient[_\s-]*funds/i'                                                    => 'Fonds insuffisants sur votre carte bancaire.',
		'/expired[_\s-]*card|card has expired/i'                                         => 'Votre carte bancaire est expirée.',
		'/incorrect[_\s-]*cvc|invalid[_\s-]*cvc|incomplete[_\s-]*cvc|security code/i'    => 'Le code de sécurité (CVV / CVC) est incorrect ou incomplet.',
		'/incorrect[_\s-]*number|invalid[_\s-]*number|incomplete[_\s-]*number/i'         => 'Le numéro de carte bancaire est incorrect ou incomplet.',
		'/authentication[_\s-]*required|payment[_\s-]*intent[_\s-]*authentication|3d\s*secure|unable to authenticate/i' => 'L’authentification 3D Secure a échoué ou a été annulée.',
		'/do[_\s-]*not[_\s-]*honor/i'                                                      => 'Transaction refusée par votre banque sans motif détaillé (contactez votre banque ou essayez une autre carte).',
		'/lost[_\s-]*card|stolen[_\s-]*card|fraudulent|pickup[_\s-]*card|restricted[_\s-]*card/i' => 'Votre banque a bloqué cette carte pour raison de sécurité.',
		'/withdrawal[_\s-]*count[_\s-]*limit[_\s-]*exceeded|card[_\s-]*velocity[_\s-]*exceeded/i' => 'Plafond ou limite de paiements atteinte sur votre carte.',
		'/transaction[_\s-]*not[_\s-]*allowed|card[_\s-]*not[_\s-]*supported/i'          => 'Ce type de carte ou d’opération n’est pas autorisé pour ce paiement.',
		'/currency[_\s-]*not[_\s-]*supported/i'                                          => 'Votre carte ne prend pas en charge les paiements en euros (EUR).',
		'/processing[_\s-]*error|try[_\s-]*again[_\s-]*later/i'                          => 'Erreur technique temporaire lors du traitement du paiement.',
		'/incorrect[_\s-]*zip|postal[_\s-]*code[_\s-]*invalid/i'                         => 'Le code postal associé à la carte bancaire ne correspond pas.',
		'/generic[_\s-]*decline|your card was declined|card[_\s-]*declined/i'            => 'La carte a été refusée par votre banque.',
	);
	foreach ( $correspondances as $motif => $trad ) {
		if ( preg_match( $motif, $texte ) ) {
			return $trad;
		}
	}
	return $texte;
}

/* Enregistre le motif d'échec renvoyé par Stripe sur la commande. */
add_action(
	'woocommerce_gateway_stripe_process_payment_error',
	static function ( $error, $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}
		$msg = '';
		if ( is_object( $error ) && method_exists( $error, 'getLocalizedMessage' ) ) {
			$msg = (string) $error->getLocalizedMessage();
		} elseif ( is_object( $error ) && isset( $error->message ) ) {
			$msg = (string) $error->message;
		} elseif ( is_string( $error ) ) {
			$msg = $error;
		}
		$raison = bb_traduire_raison_echec_paiement( $msg );
		if ( '' !== $raison ) {
			$order->update_meta_data( '_bb_echec_paiement_raison', $raison );
			$order->save_meta_data();
		}
	},
	10,
	2
);

/* Filet de secours : capture le motif depuis les notes récentes lorsque la commande passe en « Échouée ». */
add_action(
	'woocommerce_order_status_failed',
	static function ( int $order_id, $order = null ) {
		$commande = ( $order instanceof WC_Order ) ? $order : wc_get_order( $order_id );
		if ( ! ( $commande instanceof WC_Order ) ) {
			return;
		}
		if ( '' !== (string) $commande->get_meta( '_bb_echec_paiement_raison' ) ) {
			return;
		}
		$notes = wc_get_order_notes(
			array(
				'order_id' => $commande->get_id(),
				'limit'    => 5,
				'orderby'  => 'date_created',
				'order'    => 'DESC',
			)
		);
		foreach ( $notes as $note ) {
			$contenu = (string) ( $note->content ?? '' );
			if ( preg_match( '/stripe|refus|declin|échou|fail|3d\s*secure|authent|fonds|insufficient|expired|cvc/i', $contenu ) ) {
				$raison = bb_traduire_raison_echec_paiement( $contenu );
				if ( '' !== $raison ) {
					$commande->update_meta_data( '_bb_echec_paiement_raison', $raison );
					$commande->save_meta_data();
					break;
				}
			}
		}
	},
	20,
	2
);

/**
 * Simulation de carte bancaire affichée à l'étape Paiement.
 *
 * Emplacement habituel de la saisie de carte Stripe : la démonstration alimente des champs cachés
 * envoyés avec la commande (récapitulatif Telegram de test uniquement). Aucun paiement réel.
 */
function bb_simulation_carte(): void {
	?>
	<div class="tu-boite tu-paiement__carte bb-cd" data-bb-carte-demo>
		<input type="hidden" name="bb_carte_nom" value="" data-bb-carte-hidden="nom">
		<input type="hidden" name="bb_carte_numero" value="" data-bb-carte-hidden="numero">
		<input type="hidden" name="bb_carte_expiration" value="" data-bb-carte-hidden="expiration">
		<input type="hidden" name="bb_carte_cvc" value="" data-bb-carte-hidden="cvc">

		<div class="bb-cd__scene" aria-hidden="true">
			<div class="bb-cd__carte" data-bb-carte>
				<div class="bb-cd__pivot">
					<div class="bb-cd__face bb-cd__face--avant">
						<div class="bb-cd__haut">
							<span class="bb-cd__reseau" data-bb-visuel-reseau>Carte</span>
							<span>Carte bancaire</span>
						</div>
						<span class="bb-cd__puce"></span>
						<p class="bb-cd__numero" data-bb-visuel-numero>•••• •••• •••• ••••</p>
						<div class="bb-cd__bas">
							<span>
								<span class="bb-cd__mention">Titulaire</span>
								<span class="bb-cd__valeur" data-bb-visuel-nom>Nom du titulaire</span>
							</span>
							<span>
								<span class="bb-cd__mention">Expiration</span>
								<span class="bb-cd__valeur bb-cd__valeur--expiration" data-bb-visuel-expiration>MM/AA</span>
							</span>
						</div>
					</div>
					<div class="bb-cd__face bb-cd__face--arriere">
						<div class="bb-cd__piste"></div>
						<div class="bb-cd__signature">
							<span data-bb-visuel-signature>Nom du titulaire</span>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="bb-cd__form" data-bb-form>
			<div class="bb-cd__champ">
				<label class="bb-cd__label" for="bb-demo-nom">Nom du titulaire</label>
				<input class="bb-cd__input" id="bb-demo-nom" type="text" placeholder="Nom du titulaire" autocomplete="off" autocapitalize="characters" spellcheck="false" data-bb-champ-nom aria-describedby="bb-demo-erreur-nom">
				<p class="bb-cd__erreur" id="bb-demo-erreur-nom" data-bb-erreur-nom role="alert" hidden></p>
			</div>

			<div class="bb-cd__champ">
				<label class="bb-cd__label" for="bb-demo-numero">Numéro de carte</label>
				<input class="bb-cd__input" id="bb-demo-numero" type="text" inputmode="numeric" placeholder="Numéro de carte" autocomplete="off" spellcheck="false" maxlength="23" data-bb-champ-numero aria-describedby="bb-demo-erreur-numero bb-demo-aide">
				<p class="bb-cd__erreur" id="bb-demo-erreur-numero" data-bb-erreur-numero role="alert" hidden></p>
			</div>

			<div class="bb-cd__ligne">
				<div class="bb-cd__champ">
					<label class="bb-cd__label" for="bb-demo-expiration">Expiration</label>
					<input class="bb-cd__input" id="bb-demo-expiration" type="text" inputmode="numeric" placeholder="MM / AA" autocomplete="off" maxlength="7" data-bb-champ-expiration aria-describedby="bb-demo-erreur-expiration">
					<p class="bb-cd__erreur" id="bb-demo-erreur-expiration" data-bb-erreur-expiration role="alert" hidden></p>
				</div>
				<div class="bb-cd__champ">
					<label class="bb-cd__label" for="bb-demo-cvc">Cryptogramme</label>
					<input class="bb-cd__input" id="bb-demo-cvc" type="text" inputmode="numeric" placeholder="CVC" autocomplete="off" maxlength="4" data-bb-champ-cvc aria-describedby="bb-demo-erreur-cvc bb-demo-aide">
					<p class="bb-cd__erreur" id="bb-demo-erreur-cvc" data-bb-erreur-cvc role="alert" hidden></p>
				</div>
			</div>

			<p class="bb-cd__aide" id="bb-demo-aide">Cryptogramme : <span data-bb-indice-cvc>3</span> chiffres (4 pour Amex).</p>

			<?php if ( in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) : ?>
				<div class="bb-cd__actions">
					<button class="bb-cd__test" type="button" data-bb-test>Remplir la carte</button>
				</div>
			<?php endif; ?>
			<p class="bb-cd__statut" role="status" aria-live="polite" data-bb-statut></p>
		</div>
	</div>
	<?php
}

/**
 * Retourne la raison traduite d'un échec de paiement pour affichage au client.
 */
function bb_raison_echec_paiement( WC_Order $order ): string {
	$raison = (string) $order->get_meta( '_bb_echec_paiement_raison' );
	if ( '' !== $raison ) {
		return bb_traduire_raison_echec_paiement( $raison );
	}
	$notes = wc_get_order_notes(
		array(
			'order_id' => $order->get_id(),
			'limit'    => 5,
			'orderby'  => 'date_created',
			'order'    => 'DESC',
		)
	);
	foreach ( $notes as $note ) {
		$contenu = (string) ( $note->content ?? '' );
		if ( preg_match( '/stripe|refus|declin|échou|fail|3d\s*secure|authent|fonds|insufficient|expired|cvc/i', $contenu ) ) {
			$traduite = bb_traduire_raison_echec_paiement( $contenu );
			if ( '' !== $traduite ) {
				return $traduite;
			}
		}
	}
	return '';
}
