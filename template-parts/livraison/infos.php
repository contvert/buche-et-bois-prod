<?php
/**
 * Livraison : délais par produit, granulés en vrac, déroulé, FAQ, offre 3 palettes.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r = bb_livraison_page_regles();

// Délais par produit : textes de la maquette (absents de livraison.json) ; vrac : délai du calcul partagé.
$bb_delais = array(
	array( 'Bois et bûches compressées', '5 à 10 jours ouvrés' ),
	array( 'Granulés en sacs', '7 à 12 jours ouvrés' ),
	array( 'Granulés en vrac', bb_livraison_page_ucfirst( $bb_r['delai_vrac'] ) ),
);
$bb_vrac = array(
	'Minimum de commande : ' . $bb_r['vrac_min'] . ' tonnes',
	( null !== $bb_r['prix_tonne'] ? bb_eur( $bb_r['prix_tonne'] ) : '[PRIX]' ) . ' la tonne',
	'Soufflage ' . ( null !== $bb_r['soufflage'] ? bb_eur( $bb_r['soufflage'] ) : '[PRIX]' ) . ', offert dès ' . $bb_r['soufflage_offert'] . ' tonnes',
	'Délai : ' . $bb_r['delai_vrac'],
	'Accès du camion au silo vérifié avec vous avant livraison',
);
$bb_etapes = array(
	array( '01', 'Vous commandez', 'En ligne, par téléphone ou sur WhatsApp. Confirmation par e-mail.' ),
	array( '02', 'On vous appelle', "48 h avant, pour fixer le créneau et vérifier l'accès." ),
	array( '03', 'On livre', "Palette déposée devant chez vous, ou posée au chariot avec l'option confort." ),
	array( '04', 'Vous vérifiez', 'Contrôlez la palette avant de signer. Une réserve ? Notez-la et prenez des photos.' ),
);
$bb_faq = array(
	array( 'Où livrez-vous ?', 'Toute la France métropolitaine, hors Corse, et la Belgique.' ),
	array( 'Le livreur peut-il entrer chez moi ?', "La livraison standard se fait en bordure de propriété. Pour une dépose à un endroit précis, choisissez l'option confort ; pour un rangement du bois, l'option rangement (" . mb_strtolower( $bb_r['proches'] ) . ').' ),
	array( 'Les colis ajoutés à une palette sont-ils payants ?', 'Non : les sacs et colis ajoutés à une commande palette voyagent sans frais.' ),
	array( 'Puis-je choisir mon jour ?', "Nous vous appelons 48 h avant pour convenir d'un créneau avec vous." ),
	array( 'Que faire si la palette est abîmée ?', "Notez des réserves précises sur le bon de livraison avant de signer, prenez des photos datées, puis signalez-le sous 48 h depuis la page d'aide." ),
);
?>
<section class="lv-sec lv-sec--blanc">
	<div class="lv-duo">
		<div class="lv-delais bb-rv">
			<h2 class="bb-h2">Délais par produit</h2>
			<table class="lv-delais__table">
				<tbody>
					<?php foreach ( $bb_delais as list( $bb_k, $bb_v ) ) : ?>
						<tr><th scope="row"><?php echo esc_html( $bb_k ); ?></th><td><?php echo esc_html( $bb_v ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="lv-note">Délais indicatifs à compter de la confirmation de commande. Nous vous appelons toujours 48 h avant pour fixer le créneau.</p>
		</div>
		<div class="lv-vrac bb-rv bb-sur-sombre">
			<span class="lv-vrac__k">Granulés en vrac</span>
			<h2 class="lv-vrac__t">Soufflés<br>dans votre silo</h2>
			<ul>
				<?php foreach ( $bb_vrac as $bb_l ) : ?>
					<li><?php echo esc_html( $bb_l ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a href="<?php echo esc_url( bb_url_produit( 'gv' ) ); ?>" class="lv-vrac__cta">Commander du vrac →</a>
		</div>
	</div>
</section>

<section class="lv-sec">
	<div class="lv-pile lv-pile--32">
		<h2 class="bb-h2 bb-rv">Comment ça se passe</h2>
		<ol class="lv-etapes">
			<?php foreach ( $bb_etapes as list( $bb_n, $bb_t, $bb_d ) ) : ?>
				<li class="lv-etape bb-rv">
					<span class="lv-etape__n" aria-hidden="true"><?php echo esc_html( $bb_n ); ?></span>
					<h3 class="lv-etape__t"><?php echo esc_html( $bb_t ); ?></h3>
					<p class="lv-etape__d"><?php echo esc_html( $bb_d ); ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="lv-reserve">
			<p>Palette abîmée ou non conforme ? Notez vos réserves sur le bon avant de signer, prenez des photos datées, puis signalez-le sous 48 h.</p>
			<a href="<?php echo esc_url( bb_url( 'aide', 'reclamation' ) ); ?>">Signaler un problème →</a>
		</div>
	</div>
</section>

<section class="lv-sec lv-sec--blanc">
	<div class="lv-faq">
		<div class="lv-faq__tete">
			<h2 class="bb-h2">Questions<br>livraison</h2>
			<a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>" class="bb-lien-fort">Centre d'aide complet →</a>
		</div>
		<div class="lv-faq__liste">
			<?php foreach ( $bb_faq as $bb_i => list( $bb_q, $bb_rep ) ) : ?>
				<details class="lv-faq__item" name="lv-faq"<?php echo 0 === $bb_i ? ' open' : ''; ?>>
					<summary class="lv-faq__q"><?php echo esc_html( $bb_q ); ?><span aria-hidden="true" class="lv-faq__plus">+</span></summary>
					<p class="lv-faq__r"><?php echo esc_html( $bb_rep ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="lv-sec lv-offre">
	<div class="lv-offre__in">
		<h2 class="lv-offre__t"><?php echo (int) $bb_r['offerte']; ?> palettes =<br>livraison offerte.</h2>
		<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hb lv-offre__cta">Commander</a>
	</div>
</section>
