<?php
/**
 * Livraison : délais garantis, granulés en vrac, déroulé, FAQ, garantie Satisfait ou remboursé.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_r = bb_livraison_page_regles();

$bb_delais = array(
	array( 'Bois de chauffage (sec & extra sec)', '3 à 5 jours max' ),
	array( 'Bûches compressées', '3 à 5 jours max' ),
	array( 'Granulés en sacs ou palettes', '3 à 5 jours max' ),
	array( 'Granulés en vrac (camion souffleur)', '3 à 5 jours max' ),
);
$bb_vrac = array(
	'1 tonne : 300 € · 2 tonnes : 500 € · 3 tonnes : 800 €',
	'Livraison unique : 20 € partout',
	'Délai garanti : 3 à 5 jours maximum',
	'Jusqu’à 30 m de tuyau entre le camion souffleur et le silo',
	'Accès du camion vérifié par téléphone avant livraison',
);
$bb_etapes = array(
	array( '01', 'Vous commandez', 'En ligne (paiement 3D Secure), par téléphone au ' . bb_contact( 'telephone_affiche' ) . ' ou sur WhatsApp.' ),
	array( '02', 'Prise de RDV téléphonique', "Nous vous appelons avant la livraison pour fixer votre créneau et vérifier l'accès." ),
	array( '03', 'Livraison en 3 à 5 jours max', "Palette ou commande déposée devant chez vous (ou au chariot avec l'option confort +20 €)." ),
	array( '04', 'Satisfait ou remboursé', 'Vous contrôlez votre commande à réception : garantie Satisfait ou remboursé.' ),
);
$bb_faq = array(
	array( 'Combien coûte la livraison ?', 'Le tarif est unique : 20 € TTC partout en France métropolitaine (hors Corse) et en Belgique, quel que soit votre code postal ou le nombre de palettes.' ),
	array( 'Quel est le délai de livraison ?', 'Toutes les commandes sont livrées en 3 à 5 jours maximum, avec prise de rendez-vous téléphonique avant la livraison.' ),
	array( 'Où livrez-vous ?', 'Toute la France métropolitaine (hors Corse) et la Belgique.' ),
	array( 'Le livreur peut-il entrer chez moi ?', "La livraison standard se fait en bordure de propriété. Pour une dépose jusqu'à ~15 m (allée, cour, pente), ajoutez l'option confort (+20 €)." ),
	array( 'Quelle est votre garantie ?', 'Toutes nos commandes bénéficient de la garantie Satisfait ou remboursé. En cas de souci à réception, notez vos réserves, prenez des photos et contactez-nous au ' . bb_contact( 'telephone_affiche' ) . '.' ),
);
?>
<section class="lv-sec lv-sec--blanc">
	<div class="lv-duo">
		<div class="lv-delais bb-rv">
			<h2 class="bb-h2">Délai garanti</h2>
			<table class="lv-delais__table">
				<tbody>
					<?php foreach ( $bb_delais as list( $bb_k, $bb_v ) ) : ?>
						<tr><th scope="row"><?php echo esc_html( $bb_k ); ?></th><td><strong><?php echo esc_html( $bb_v ); ?></strong></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="lv-note">Tarif unique de 20 € partout en France métropolitaine (hors Corse) et Belgique. Prise de RDV téléphonique avant livraison.</p>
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
			<p>Garantie <strong>Satisfait ou remboursé</strong> · Une question ? Appelez notre conseiller au <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>.</p>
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
		<h2 class="lv-offre__t">Livraison 20 € ·<br>3 à 5 jours max.</h2>
		<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hb lv-offre__cta">Commander</a>
	</div>
</section>
