<?php
/** Adresse utilisée pour la facturation et la livraison. @version 9.3.0 */
defined( 'ABSPATH' ) || exit;
$client = get_current_user_id();
$carnet = bb_adresses_client( $client );
$defaut = get_user_meta( $client, 'bb_adresse_defaut', true ) ?: 'principale';
?>
<h2>Mes adresses</h2>
<p>Choisissez l’adresse proposée par défaut pour vos prochaines commandes.</p>
<?php foreach ( $carnet as $cle => $adresse ) : ?>
<div class="bb-compte__panneau">
	<h3><?php echo esc_html( $adresse['billing_bb_adresse_nom'] ?: 'Domicile' ); ?></h3>
	<?php if ( $cle === $defaut ) : ?><span class="bb-label">Par défaut</span><?php endif; ?>
	<address><?php echo esc_html( trim( $adresse['billing_first_name'] . ' ' . $adresse['billing_last_name'] ) ); ?><br><?php echo esc_html( $adresse['billing_address_1'] . ' ' . $adresse['billing_address_2'] ); ?><br><?php echo esc_html( $adresse['billing_postcode'] . ' ' . $adresse['billing_city'] . ' · ' . $adresse['billing_country'] ); ?></address>
	<p>Accès camion : <?php echo esc_html( BB_ACCES_COMPTE[ $adresse['billing_bb_acces'] ] ?? 'Non précisé' ); ?></p>
	<div class="bb-compte__actions"><a class="bb-compte__bouton" href="<?php echo esc_url( add_query_arg( 'adresse', $cle, wc_get_endpoint_url( 'edit-address', 'billing' ) ) ); ?>">Modifier l’adresse</a>
	<?php if ( $cle !== $defaut ) : ?><form method="post"><?php wp_nonce_field( 'bb_adresse_defaut', 'bb_adresse_nonce' ); ?><button class="bb-compte__bouton" name="bb_adresse_defaut" value="<?php echo esc_attr( $cle ); ?>">Utiliser par défaut</button></form><?php endif; ?></div>
	<?php do_action( 'woocommerce_my_account_after_my_address', 'billing' ); ?>
</div>
<?php endforeach; ?>
<?php if ( ! $carnet ) : ?><p class="bb-compte__vide">Vous n’avez pas encore enregistré d’adresse.</p><?php endif; ?>
<a class="bb-compte__bouton" href="<?php echo esc_url( add_query_arg( 'adresse', 'nouvelle', wc_get_endpoint_url( 'edit-address', 'billing' ) ) ); ?>">+ Ajouter une adresse</a>
