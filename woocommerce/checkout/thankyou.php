<?php
/**
 * Étape 5 — Confirmation « C'est parti ! » avec le coup de tampon (ChantierCCommande, « 5 CONFIRMATION »).
 *
 * @package buche-et-bois
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

if ( ! $order ) {
	?>
	<div class="tu-grille"><div class="tu-colonne"><div class="bb-givre tu-vide"><strong>Commande introuvable.</strong>Votre lien a peut-être expiré. <a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">Mon espace client →</a></div></div></div>
	<?php
	return;
}

if ( $order->has_status( 'failed' ) ) :
	$bb_raison = function_exists( 'bb_raison_echec_paiement' ) ? bb_raison_echec_paiement( $order ) : '';
	?>
	<div class="tu-grille">
		<div class="tu-colonne">
			<div class="bb-givre tu-vide tu-paiement-echec" role="alert">
				<strong class="tu-paiement-echec__titre">Le paiement a échoué.</strong>
				<p class="tu-paiement-echec__raison"><strong>Raison :</strong> <?php echo esc_html( $bb_raison ? $bb_raison : 'Votre banque ou le prestataire de paiement a refusé l’opération (vérifiez vos informations, le plafond de votre carte ou l’authentification 3D Secure).' ); ?></p>
				<p class="tu-paiement-echec__aide">Aucun montant n’a été débité. Vous pouvez réessayer avec une autre carte ou choisir le virement SEPA.</p>
			</div>
			<div class="tu-nav"><a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="bb-hb tu-suivant">Réessayer le paiement</a><a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>" class="tu-retour"><?php echo esc_html( 'Nous appeler : ' . bb_contact( 'telephone_affiche' ) ); ?></a></div>
		</div>
	</div>
	<?php
	return;
endif;

$bb_prenom = trim( (string) $order->get_billing_first_name() );
$bb_suivi  = is_user_logged_in() ? $order->get_view_order_url() : bb_url( 'aide', 'suivi' );
?>
<div class="tu-grille">
	<div class="tu-colonne">
		<div class="tu-merci" data-bb-commande-confirmee="<?php echo esc_attr( wp_json_encode( array( 'id' => $order->get_order_number(), 'total' => round( (float) $order->get_total(), 2 ), 'currency' => $order->get_currency() ) ) ); ?>">
			<img class="tu-tampon" src="<?php echo esc_url( bb_asset( 'img/identite/tampon-rouge.svg' ) ); ?>" alt="Tampon Buche &amp; bois : commande vérifiée" width="170" height="170">
			<span class="tu-merci__coche" aria-hidden="true"><svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="3" stroke-linecap="square"><path d="M5 12l5 5L20 7"></path></svg></span>
			<h1 class="tu-merci__titre" tabindex="-1"><?php echo esc_html( 'C\'est parti' . ( $bb_prenom ? ' ' . $bb_prenom : '' ) . "\u{202F}!" ); // espace fine insécable avant « ! » ?></h1>
			<p class="tu-merci__p">Votre commande <strong class="tu-mono"><?php echo esc_html( $order->get_order_number() ); ?></strong> est enregistrée. Un e-mail de confirmation et votre facture arrivent sur <?php echo esc_html( $order->get_billing_email() ? $order->get_billing_email() : 'votre adresse e-mail' ); ?>.</p>
			<?php if ( bb_sms_telephone_masque( (string) $order->get_billing_phone() ) !== '•• •• •• •• ••' ) : ?>
				<div class="tu-merci__tel"><?php bb_changer_numero_bloc( $order, 'commande' ); ?></div>
			<?php endif; ?>
			<?php
			// Virement : coordonnées bancaires et instructions (WooCommerce).
			do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
			do_action( 'woocommerce_thankyou', $order->get_id() ); // Extensions (suivi, statistiques) ; tableau par défaut retiré.
			if ( function_exists( 'bb_virement_est_eligible' ) && bb_virement_est_eligible( $order ) ) {
				get_template_part( 'template-parts/tunnel/popup-virement', null, array( 'commande' => $order, 'auto_open' => true ) );
			}
			?>
			<ol class="tu-suite">
				<?php
				$bb_suite = array( 'Confirmation par e-mail', 'Préparation de votre commande', 'Prise de RDV téléphonique', 'Livraison (3 à 5 jours max)' );
				foreach ( $bb_suite as $bb_i => $bb_t ) :
					?>
					<li class="<?php echo 0 === $bb_i ? 'est-faite' : ''; ?>"><span class="tu-mono"><?php echo esc_html( sprintf( '%02d', $bb_i + 1 ) ); ?></span><strong><?php echo esc_html( $bb_t ); ?></strong></li>
				<?php endforeach; ?>
			</ol>
			<div class="tu-merci__actions">
				<a href="<?php echo esc_url( $bb_suivi ); ?>" class="bb-hb tu-merci__suivre">Suivre ma commande</a>
				<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" class="tu-merci__accueil">Retour à l'accueil</a>
			</div>
		</div>
	</div>
	<aside aria-label="Récapitulatif de commande" class="tu-aside bb-stk">
		<?php get_template_part( 'template-parts/tunnel/recap', null, array( 'recap' => bb_recap_commande( $order ) ) ); ?>
	</aside>
</div>
