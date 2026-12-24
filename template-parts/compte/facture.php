<?php
/**
 * Facture imprimable avec le coup de tampon (maquette ChantierCCompte, fenêtre « Facture »).
 * Page autonome : « Imprimer / PDF » ouvre l'impression du navigateur (enregistrer au format PDF).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** @var WC_Order $bb_c */
$bb_c     = $args['commande'];
$bb_v     = bb_commande_vue( $bb_c );
$bb_num   = (string) $bb_c->get_meta( '_bb_facture_num' );
$bb_date  = (int) $bb_c->get_meta( '_bb_facture_date' );
$bb_paye  = $bb_c->get_date_paid() ? $bb_c->get_date_paid()->getTimestamp() : $bb_date;
$bb_taxes = $bb_c->get_tax_totals();
$bb_css   = static fn( string $f ): string => esc_url( bb_asset( 'css/' . $f ) . '?ver=' . bb_version_fichier( 'css/' . $f ) );
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( 'Facture ' . $bb_num . ' – Buche & bois' ); ?></title>
<link rel="stylesheet" href="<?php echo $bb_css( 'fonts.css' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
<link rel="stylesheet" href="<?php echo $bb_css( 'tokens.css' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
<link rel="stylesheet" href="<?php echo $bb_css( 'facture.css' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
</head>
<body class="fa">
<div class="fa-barre">
	<span class="fa-barre__k"><?php echo esc_html( 'Facture ' . $bb_num ); ?></span>
	<div class="fa-barre__actions">
		<button type="button" class="fa-imprimer" onclick="window.print()">Imprimer / PDF</button>
		<a class="fa-retour" href="<?php echo esc_url( wc_get_endpoint_url( 'factures', '', wc_get_page_permalink( 'myaccount' ) ) ); ?>">← Mes factures</a>
	</div>
</div>

<main class="fa-page">
	<div class="fa-tete">
		<div>
			<strong class="fa-marque"><?php echo esc_html( bb_contact( 'raison_sociale' ) . ' · ' . bb_contact( 'entreprise' ) ); ?></strong>
			<span><?php echo esc_html( bb_contact( 'forme_juridique' ) . ' · Capital ' . bb_contact( 'capital' ) . ' · Code APE ' . bb_contact( 'code_ape_court' ) ); ?></span>
			<span><?php echo esc_html( 'Siège : ' . bb_contact( 'adresse' ) ); ?></span>
			<span><?php echo esc_html( 'SIREN ' . bb_legal_siren() . ' · TVA ' . bb_contact( 'tva' ) ); ?></span>
			<span><?php echo esc_html( bb_contact( 'email' ) . ' · ' . bb_contact( 'telephone_affiche' ) ); ?></span>
		</div>
		<div class="fa-tete__droite">
			<span class="fa-k">Facture</span>
			<strong class="fa-num"><?php echo esc_html( $bb_num ); ?></strong>
			<span><?php echo esc_html( 'Date : ' . wp_date( 'j F Y', $bb_date ? $bb_date : $bb_paye ) ); ?></span>
			<span><?php echo esc_html( 'Commande : ' . $bb_c->get_order_number() ); ?></span>
		</div>
	</div>

	<div class="fa-client">
		<span class="fa-k">Facturé à</span>
		<strong><?php echo esc_html( trim( $bb_c->get_billing_first_name() . ' ' . $bb_c->get_billing_last_name() ) ); ?></strong>
		<?php if ( $bb_c->get_billing_company() ) : ?><span><?php echo esc_html( $bb_c->get_billing_company() ); ?></span><?php endif; ?>
		<span><?php echo esc_html( $bb_v['adresse'] ); ?></span>
	</div>

	<div class="fa-table" role="region" aria-label="Articles facturés" tabindex="0">
		<table>
			<thead><tr><th scope="col">Désignation</th><th scope="col">Qté</th><th scope="col">PU TTC</th><th scope="col">Total TTC</th></tr></thead>
			<tbody>
				<?php foreach ( $bb_v['lignes'] as $bb_l ) : ?>
					<tr><td><?php echo esc_html( $bb_l['n'] ); ?></td><td><?php echo (int) $bb_l['q']; ?></td><td><?php echo esc_html( $bb_l['pu'] ); ?></td><td><?php echo esc_html( $bb_l['t'] ); ?></td></tr>
				<?php endforeach; ?>
				<tr><td colspan="3">Livraison</td><td><?php echo esc_html( $bb_v['livraison'] ); ?></td></tr>
				<?php foreach ( $bb_v['frais'] as $bb_f ) : ?>
					<tr><td colspan="3"><?php echo esc_html( $bb_f['n'] ); ?></td><td><?php echo esc_html( $bb_f['t'] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="fa-pied">
		<img class="fa-tampon" src="<?php echo esc_url( bb_asset( 'img/identite/tampon-rouge.svg' ) ); ?>" alt="Tampon Buche &amp; bois : payé et vérifié" width="120" height="120">
		<div class="fa-totaux">
			<?php if ( $bb_taxes ) : ?>
				<?php foreach ( $bb_taxes as $bb_t ) : ?>
					<span><span><?php echo esc_html( 'Dont ' . $bb_t->label ); ?></span><span><?php echo esc_html( bb_eur( (float) $bb_t->amount ) ); ?></span></span>
				<?php endforeach; ?>
			<?php else : ?>
				<span><span>Dont TVA</span><span>TVA applicable selon le taux légal en vigueur (incluse dans le total TTC)</span></span>
			<?php endif; ?>
			<span class="fa-total"><strong>Total TTC</strong><strong><?php echo esc_html( $bb_v['total'] ); ?></strong></span>
			<span class="fa-paye"><?php echo esc_html( 'Payé le ' . wp_date( 'j F Y', $bb_paye ) . ' · ' . mb_strtolower( $bb_c->get_payment_method_title() ) ); ?></span>
		</div>
	</div>
	<p class="fa-mentions">Paiement comptant à la commande, sans escompte pour règlement anticipé. Pour les clients professionnels : pénalités de retard égales à 3 fois le taux d'intérêt légal et indemnité forfaitaire pour frais de recouvrement de 40 € (art. L441-10 et D441-5 du Code de commerce).</p>
</main>
</body>
</html>
