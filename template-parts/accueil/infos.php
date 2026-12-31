<?php
/**
 * Accueil : livraison (estimation au code postal), engagements, guides, FAQ, réassurance.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_zones = bb_accueil_zones();

$bb_engagements = array(
	array( 'Forêts gérées', 'Bois issus de forêts labellisées PEFC / FSC et de résidus de scieries locales.' ),
	array( '100 % naturel', 'Ni colle ni additif : sciure et copeaux compactés sous haute pression.' ),
	array( 'Emballages recyclés', 'Recyclés et recyclables, matières premières locales.' ),
	array( 'Tournées optimisées', 'Livraisons groupées, moins de trajets inutiles.' ),
);
$bb_guides = array(
	array( 'Bien se chauffer', 'Bien chauffer au bois', 'bb-g-rings', 'bien-chauffer' ),
	array( 'Combustible', 'Les bûches compressées', 'bb-g-hatchred', 'compressees' ),
	array( 'Stockage', 'Stocker son bois', 'bb-g-grain', 'stocker' ),
	array( 'Combustible', 'Sec ou extra sec ?', 'bb-g-graindark', 'sec-extra-sec' ),
);
$bb_faq = array(
	array( 'Quels sont les délais et frais de livraison ?', 'Tarif unique de 20 € partout en France métropolitaine (hors Corse) et en Belgique. Délai garanti : livré en 3 à 5 jours maximum, avec prise de RDV téléphonique avant livraison.' ),
	array( 'Où livrez-vous ?', 'Toute la France métropolitaine (hors Corse) et la Belgique, au tarif fixe unique de 20 €.' ),
	array( 'Sec ou extra sec ?', 'Sec : humidité inférieure à 23 %, pour tous les foyers. Extra sec : inférieure à 15 %, allumage instantané et rendement maximal.' ),
	array( 'Quelle garantie proposez-vous ?', 'Garantie Satisfait ou remboursé. En cas de non-conformité ou dommage à la réception, contactez notre conseiller au ' . bb_contact( 'telephone_affiche' ) . '.' ),
);
$bb_reassurance = array(
	array( 'Livraison unique 20 €', 'Livré en 3 à 5 jours max · FR & BE', 'M2 7h11v9H2zM13 10h4l4 3v3h-8M6 19.5a1.8 1.8 0 1 0 0-.1M17 19.5a1.8 1.8 0 1 0 0-.1' ),
	array( 'Satisfait ou remboursé', 'Garantie à la réception', 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4' ),
	array( 'Paiement 3D Secure', 'CB, Apple/Google Pay, PayPal, SEPA', 'M4 10h16v11H4zM8 10V7a4 4 0 0 1 8 0v3' ),
	array( 'Prise de RDV téléphonique', bb_contact( 'telephone_affiche' ), 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z' ),
);
?>
<section id="livraison" class="bb-sec" data-bb-estimation>
	<div class="bb-sec__in ac-pile">
		<div class="bb-rv ac-liv__tete">
			<h2 class="bb-h2">Combien coûte<br>ma livraison ?</h2>
			<div class="ac-liv__saisie">
				<label class="ac-cp">
					<span class="ac-cp__lib">CODE POSTAL</span>
					<input type="text" inputmode="numeric" autocomplete="postal-code" maxlength="5" placeholder="02870" pattern="[0-9]*" data-bb-cp aria-describedby="ac-liv-res">
				</label>
				<div id="ac-liv-res" aria-live="polite" class="ac-liv__res">
					<div class="ac-liv__zone" data-bb-zone hidden><strong data-bb-zone-nom></strong><span data-bb-zone-tarifs></span></div>
					<p class="bb-givre ac-liv__refus" data-bb-zone-refus hidden></p>
				</div>
			</div>
		</div>
		<div class="bb-rv ac-zones">
			<?php foreach ( $bb_zones as $bb_num => $bb_z ) : ?>
				<div class="ac-zone" data-bb-zone-case="<?php echo (int) $bb_num; ?>">
					<span class="ac-zone__k"><?php echo esc_html( $bb_z['n'] . ' · ' . $bb_z['delay'] ); ?></span>
					<strong class="ac-zone__nom"><?php echo esc_html( $bb_z['name'] ); ?></strong>
					<span class="ac-zone__prix"><?php echo esc_html( bb_eur( $bb_z['p1'] ) ); ?></span>
					<span class="ac-zone__det">Tarif fixe unique partout · France métropolitaine (hors Corse) &amp; Belgique</span>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="bb-rv ac-liv__modes">
			<div class="ac-mode"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#D2232A" stroke-width="2" stroke-linecap="square"><path d="M2 7h11v9H2zM13 10h4l4 3v3h-8"></path><circle cx="6" cy="17.5" r="1.8"></circle><circle cx="17" cy="17.5" r="1.8"></circle></svg><div><strong>Livraison unique · 20 €</strong><p>Livré en 3 à 5 jours maximum partout en France métropolitaine (hors Corse) et Belgique. Prise de RDV téléphonique avant livraison.</p></div></div>
			<div class="ac-mode ac-mode--orange"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="2" stroke-linecap="square"><path d="M4 20V6h6l3 6v8M13 16h7M18 4v12M18 16v4M4 20h9"></path></svg><div><strong>Livraison confort · +20 €</strong><p>Chariot élévateur pour les accès difficiles, palette posée jusqu'à ~15 m.</p></div></div>
		</div>
		<a href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>" class="bb-lien-fort ac-seul">Tarifs complets, options et délais →</a>
	</div>
	<script type="application/json" data-bb-zones><?php echo wp_json_encode( $bb_zones, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
</section>

<section class="bb-sec ac-engag">
	<div class="bb-sec__in ac-pile ac-pile--44">
		<p class="bb-rv ac-engag__titre">On chauffe vos foyers<br><span>sans réchauffer</span> la planète.</p>
		<div class="ac-engag__grille">
			<?php foreach ( $bb_engagements as list( $bb_t, $bb_d ) ) : ?>
				<div class="bb-rv ac-engag__el"><img src="<?php echo esc_url( bb_asset( 'img/identite/mk-cercle-creme.svg' ) ); ?>" alt="" aria-hidden="true" width="36" height="36" loading="lazy"><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></div>
			<?php endforeach; ?>
		</div>
		<a href="<?php echo esc_url( bb_url( 'aide', 'qui' ) ); ?>" class="bb-lien-fort ac-seul ac-engag__lien">Qui sommes-nous →</a>
	</div>
</section>

<section id="guides" class="bb-sec">
	<div class="bb-sec__in ac-pile">
		<h2 class="bb-rv bb-h2">Guides conseils</h2>
		<a href="<?php echo esc_url( bb_url( 'guides' ) ); ?>" class="bb-lien-fort ac-seul">Tous les guides →</a>
		<div class="ac-guides">
			<?php foreach ( $bb_guides as list( $bb_k, $bb_t, $bb_tx, $bb_slug ) ) : ?>
				<a href="<?php echo esc_url( bb_url_guide( $bb_slug ) ); ?>" class="bb-fr bb-rv ac-guide">
					<div class="ac-guide__img"><div aria-hidden="true" class="bb-im <?php echo esc_attr( $bb_tx ); ?>"><?php echo bb_image_guide_balise( $bb_slug, '', array( 'aria_hidden' => true, 'sizes' => '(max-width: 640px) 92vw, 380px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><span class="ac-guide__k"><?php echo esc_html( $bb_k ); ?></span></div>
					<div class="ac-guide__corps"><span class="ac-guide__t"><?php echo esc_html( $bb_t ); ?></span><span class="ac-guide__lire">Lire le guide →</span></div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="bb-sec ac-faq">
	<div class="bb-sec__in ac-faq__in">
		<div class="ac-faq__tete"><h2 class="bb-h2">Vos<br>questions</h2><a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>" class="ac-faq__lien">Centre d'aide complet →</a></div>
		<div class="ac-faq__liste" data-bb-accordeon>
			<?php foreach ( $bb_faq as $bb_i => list( $bb_q, $bb_r ) ) : ?>
				<div class="bb-faq__item">
					<button type="button" class="bb-faq__q" aria-expanded="<?php echo 0 === $bb_i ? 'true' : 'false'; ?>" aria-controls="ac-faq-<?php echo (int) $bb_i; ?>"><?php echo esc_html( $bb_q ); ?><span aria-hidden="true" class="bb-faq__plus">+</span></button>
					<div class="bb-faq__r" id="ac-faq-<?php echo (int) $bb_i; ?>" role="region" aria-label="<?php echo esc_attr( $bb_q ); ?>"><div><p><?php echo esc_html( $bb_r ); ?></p></div></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="bb-sec">
	<div class="ac-reass">
		<?php foreach ( $bb_reassurance as list( $bb_t, $bb_d, $bb_ico ) ) : ?>
			<div class="ac-reass__el"><svg aria-hidden="true" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#D2232A" stroke-width="2" stroke-linecap="square" stroke-linejoin="miter"><path d="<?php echo esc_attr( $bb_ico ); ?>"></path></svg><div><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></div></div>
		<?php endforeach; ?>
	</div>
</section>
