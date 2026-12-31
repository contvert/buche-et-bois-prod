<?php
/**
 * Tunnel simplifié — Page commande en une seule vue (conserve le bandeau bb_retour, la note auto-mdp et bb_simulation_carte()).
 *
 * @package buche-et-bois
 * @var WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;

if (
	! $checkout->is_registration_enabled() &&
	$checkout->is_registration_required() &&
	! is_user_logged_in()
) {
	echo esc_html(
		apply_filters(
			'woocommerce_checkout_must_be_logged_in_message',
			__( 'You must be logged in to checkout.', 'woocommerce' )
		)
	);
	return;
}

$bb_recap = bb_tunnel_recap();
$bb_opts  = bb_livraison_options();
$bb_acces = (string) apply_filters( 'bb_acces_par_defaut', 'facile' );
$bb_creer = ! empty( $_POST['createaccount'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- simple état d'affichage.
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout tu-grille" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="Commande" novalidate data-bb-commande>
	<div class="tu-colonne">

		<input type="hidden" name="bb_options" value="1">
		<?php foreach ( $bb_opts as $bb_k => $bb_v ) : ?>
			<input type="hidden" name="<?php echo esc_attr( 'bb_' . $bb_k ); ?>" value="<?php echo $bb_v ? '1' : ''; ?>" data-bb-option-cachee="<?php echo esc_attr( $bb_k ); ?>">
		<?php endforeach; ?>

		<h1 class="tu-h1" tabindex="-1">Finaliser votre commande</h1>

		<?php if ( isset( $_GET['bb_retour'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="tu-info" role="status">
				<strong>Commande non validée&nbsp;: votre panier et vos informations sont conservés.</strong>
				<span>Vérifiez votre numéro de téléphone, puis validez à nouveau votre commande.</span>
			</div>
		<?php endif; ?>

		<!-- BANDEAU LIVRAISON & GARANTIE VISIBLE DÈS LE DÉBUT -->
		<div class="tu-boite tu-camion tu-bandeau-liv">
			<svg aria-hidden="true" width="60" height="38" viewBox="0 0 160 76"><rect x="4" y="6" width="96" height="48" fill="#F07A2A"></rect><rect x="100" y="22" width="40" height="32" fill="#D2232A"></rect><circle cx="30" cy="60" r="10" fill="#F4EDE3"></circle><circle cx="120" cy="60" r="10" fill="#F4EDE3"></circle></svg>
			<div>
				<strong data-bb-liv-zone>Livraison unique : 20 € partout · <span data-bb-liv-delai><?php echo esc_html( $bb_recap['delai'] ? $bb_recap['delai'] : BB_Livraison_Calcul::DELAI_UNIQUE ); ?></span></strong>
				<span>France métropolitaine (hors Corse) &amp; Belgique · Prise de RDV téléphonique avant livraison · <strong>Garantie Satisfait ou remboursé</strong> · Aide : <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a></span>
			</div>
		</div>

		<?php
		if ( function_exists( 'bb_deplacer_stripe_express_vers_paiement' ) ) {
			bb_deplacer_stripe_express_vers_paiement();
		}
		?>

		<!-- PAIEMENT RAPIDE (Apple Pay / Google Pay / Link si activé) -->
		<div class="tu-express"><?php do_action( 'bb_checkout_avant_paiement' ); ?></div>

		<div role="alert" class="bb-givre tu-erreur" data-bb-erreur hidden>Merci de compléter les champs signalés avant de valider le paiement.</div>

		<!-- 1 COORDONNÉES & LIVRAISON -->
		<section class="tu-etape-panneau" data-bb-panneau="1" aria-labelledby="tu-h-1">
			<h2 class="tu-h3" id="tu-h-1">1 · Vos coordonnées de livraison</h2>
			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
			<div class="tu-boite tu-champs" id="customer_details">
				<?php
				foreach ( $checkout->get_checkout_fields( 'billing' ) as $bb_cle => $bb_champ ) {
					woocommerce_form_field( $bb_cle, $bb_champ, $checkout->get_value( $bb_cle ) );
				}
				?>
			</div>
			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

			<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
				<div class="tu-boite tu-compte">
					<?php if ( ! $checkout->is_registration_required() ) : ?>
						<label class="tu-case">
							<input type="checkbox" name="createaccount" value="1" id="createaccount" <?php checked( $bb_creer, true ); ?>>
							<span>Créer mon espace client pour suivre mes commandes (facultatif)</span>
						</label>
					<?php endif; ?>
					<?php if ( 'yes' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
						<p class="tu-note">Un lien pour définir votre mot de passe vous est envoyé par e-mail après validation.</p>
					<?php endif; ?>
					<div class="create-account"<?php echo ( $checkout->is_registration_required() || $bb_creer ) ? '' : ' hidden'; ?>>
						<?php
						foreach ( $checkout->get_checkout_fields( 'account' ) as $bb_cle => $bb_champ ) {
							woocommerce_form_field( $bb_cle, $bb_champ, $checkout->get_value( $bb_cle ) );
						}
						?>
					</div>
				</div>
			<?php endif; ?>

			<fieldset class="tu-boite tu-acces">
				<legend class="tu-h3">Accès pour le camion &amp; créneau</legend>
				<div class="tu-radios tu-radios--200">
					<?php foreach ( BB_ACCES as $bb_v => list( $bb_t, $bb_d ) ) : ?>
						<label class="tu-radio">
							<input type="radio" name="bb_acces" value="<?php echo esc_attr( $bb_v ); ?>" <?php checked( $bb_acces === $bb_v ); ?> data-bb-acces>
							<span><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="tu-radios tu-radios--180" style="margin-top: 12px;">
					<?php foreach ( BB_CRENEAUX as $bb_v => list( $bb_t, $bb_d ) ) : ?>
						<label class="tu-radio tu-radio--creneau">
							<input type="radio" name="bb_creneau" value="<?php echo esc_attr( $bb_v ); ?>" <?php checked( 'indifferent' === $bb_v ); ?>>
							<span><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php
				foreach ( $checkout->get_checkout_fields( 'order' ) as $bb_cle => $bb_champ ) {
					woocommerce_form_field( $bb_cle, $bb_champ, $checkout->get_value( $bb_cle ) );
				}
				?>
			</fieldset>
		</section>

		<!-- 2 PAIEMENT (TOUJOURS VISIBLE DÈS L'ARRIVÉE) -->
		<section class="tu-etape-panneau" data-bb-panneau="2" aria-labelledby="tu-h-2">
			<div class="tu-paiement-tete">
				<h2 class="tu-h3" id="tu-h-2">2 · Paiement sécurisé</h2>
				<ul class="tu-moyens-badges" aria-label="Moyens de paiement">
					<li>CB 3D Secure</li>
					<li>Apple Pay</li>
					<li>Google Pay</li>
					<li>PayPal</li>
					<li>3x / 4x</li>
					<li>SEPA</li>
				</ul>
			</div>
			<div class="tu-paiement">
				<?php
				if ( function_exists( 'bb_simulation_carte' ) ) {
					bb_simulation_carte();
				}
				?>
			</div>
			<?php woocommerce_checkout_payment(); ?>
			<div class="tu-reassurance">
				<span>✓ <strong>Satisfait ou remboursé</strong></span>
				<span>✓ Paiement 3D Secure</span>
				<span>✓ RDV téléphonique avant livraison</span>
				<span>✓ Tél. <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a></span>
			</div>
		</section>

		<div class="tu-nav" data-bb-nav>
			<a href="<?php echo esc_url( bb_url( 'panier' ) ); ?>" class="tu-retour">← Retour au panier</a>
		</div>
	</div>

	<aside aria-label="Récapitulatif de commande" class="tu-aside bb-stk">
		<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
		<div id="order_review" class="woocommerce-checkout-review-order">
			<?php do_action( 'woocommerce_checkout_order_review' ); ?>
		</div>
		<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
	</aside>

	<div class="tu-charge" data-bb-paiement-charge role="status" aria-live="assertive" aria-busy="true" hidden>
		<div class="tu-charge__boite">
			<span class="bb-cernes tu-charge__cernes" aria-hidden="true"></span>
			<p class="tu-charge__titre" data-bb-charge-titre>Validation du paiement…</p>
			<p class="tu-charge__texte" data-bb-charge-texte>Merci de patienter pendant l’enregistrement sécurisé de votre commande.</p>
			<div class="tu-charge__barre" aria-hidden="true"><div></div></div>
		</div>
	</div>
</form>
<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
