<?php
/** Une commande et sa frise, commune au tableau de bord et à l’historique. */
defined( 'ABSPATH' ) || exit;
$commande = $args['commande'];
$vue = bb_commande_vue( $commande );
?>
<div class="bb-compte__corps">
	<div class="bb-compte__statut <?php echo $vue['attente'] ? 'bb-compte__statut--froid' : ''; ?>">
		<svg aria-hidden="true" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="<?php echo esc_attr( $vue['icone'] ); ?>"/></svg>
		<div><span class="bb-label">Statut actuel · <?php echo esc_html( $vue['date'] ); ?></span><h3><?php echo esc_html( $vue['statut'] ); ?></h3><p><?php echo esc_html( $vue['texte'] ); ?></p></div>
	</div>
	<ol class="bb-compte__frise" aria-label="Étapes de la livraison">
		<?php foreach ( $vue['frise'] as $i => $etape ) : ?>
		<li class="<?php echo $i < $vue['etape'] ? 'est-passee' : ''; ?>" <?php if ( $i === $vue['etape'] ) : ?>aria-current="step"<?php endif; ?>>
			<span class="bb-compte__repere" aria-hidden="true"><?php echo $i < $vue['etape'] ? '✓' : esc_html( $i + 1 ); ?></span><strong><?php echo esc_html( $etape['t'] ); ?></strong><span><?php echo esc_html( $etape['date'] ); ?></span>
		</li>
		<?php endforeach; ?>
	</ol>
	<div class="bb-compte__champs">
		<div class="bb-compte__encadre"><span class="bb-label"><?php echo $commande->has_status( 'completed' ) ? 'Adresse de livraison' : 'Livraison prévue'; ?></span><strong class="bb-compte__creneau"><?php echo esc_html( $vue['creneau'] ); ?></strong><span><?php echo esc_html( $vue['adresse'] ); ?></span><small>Accès signalé : <?php echo esc_html( $vue['acces'] ); ?></small></div>
		<div class="bb-compte__encadre"><span class="bb-label">Votre commande</span>
			<?php foreach ( $vue['lignes'] as $ligne ) : ?><div class="bb-compte__ligne"><span><?php echo esc_html( $ligne['q'] . ' × ' . $ligne['n'] ); ?></span><strong><?php echo esc_html( $ligne['t'] ); ?></strong></div><?php endforeach; ?>
			<div class="bb-compte__ligne"><span>Livraison</span><strong><?php echo esc_html( $vue['livraison'] ); ?></strong></div>
			<?php foreach ( $vue['frais'] as $frais ) : ?><div class="bb-compte__ligne"><span><?php echo esc_html( $frais['n'] ); ?></span><strong><?php echo esc_html( $frais['t'] ); ?></strong></div><?php endforeach; ?>
			<div class="bb-compte__ligne bb-compte__total"><span>Total TTC<?php echo $commande->is_paid() ? ' payé' : ''; ?></span><strong><?php echo esc_html( $vue['total'] ); ?></strong></div>
		</div>
	</div>
	<div class="bb-compte__actions">
		<?php if ( in_array( $commande->get_status(), BB_STATUTS_EN_COURS, true ) ) : ?><a class="bb-compte__bouton" href="<?php echo esc_url( 'tel:' . bb_contact( 'telephone' ) ); ?>">Changer le créneau</a><?php endif; ?>
		<a class="bb-compte__bouton" href="<?php echo esc_url( $vue['whatsapp'] ); ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
		<?php if ( $vue['facture'] ) : ?><a class="bb-compte__bouton" href="<?php echo esc_url( $vue['facture'] ); ?>">Voir la facture</a><?php endif; ?>
		<?php if ( $commande->needs_payment() ) : ?><a class="bb-compte__bouton" href="<?php echo esc_url( $commande->get_checkout_payment_url() ); ?>">Payer la commande</a><?php endif; ?>
		<a class="bb-compte__bouton" href="<?php echo esc_url( $vue['recommander'] ); ?>">Recommander</a>
		<a href="<?php echo esc_url( $vue['reclamation'] ); ?>">Signaler un problème</a>
	</div>
</div>
