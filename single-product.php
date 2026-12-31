<?php
/**
 * Fiche produit (ChantierCProduit.dc.html) — une seule maquette pour les 11 produits, pilotée par les données.
 * Rendu serveur de l'état par défaut (option, prix, tableau) ; fiche.js gère les choix sans recharger.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

global $product;
the_post();
$product = wc_get_product( get_the_ID() );
$bb_f    = bb_fiche( $product );

// État par défaut (maquette : def = [axe, option]).
$bb_ai   = min( $bb_f['def'][0] ?? 0, max( 0, count( $bb_f['a1'] ) - 1 ) );
$bb_axe  = $bb_f['a1'][ $bb_ai ] ?? array( 'label' => '', 'opts' => array() );
$bb_oi   = min( $bb_f['def'][1] ?? 0, max( 0, count( $bb_axe['opts'] ) - 1 ) );
$bb_o    = $bb_axe['opts'][ $bb_oi ] ?? array( 'label' => '', 'price' => null, 'regular_price' => null, 'unit' => '', 'per' => '', 'pal' => false, 'id' => 0, 'note' => '' );
$bb_achat = null !== $bb_o['price'];
$bb_barre = ! empty( $bb_o['regular_price'] ) && (float) $bb_o['regular_price'] > (float) $bb_o['price'] ? (float) $bb_o['regular_price'] : null;
$bb_fmt  = ( $bb_axe['label'] ? $bb_axe['label'] . ' · ' : '' ) . $bb_o['label'];
$bb_qw   = $bb_o['pal'] ? array( 'palette', 'palettes' ) : $bb_f['qw'];
$bb_gs   = $bb_f['gridSel'][ $bb_ai . ':' . $bb_oi ] ?? -1;
$bb_deux = count( $bb_f['a1'] ) > 1;
$bb_tel  = bb_contact( 'telephone' );

// Vues de la galerie (Photo réelle en premier, puis gros plan / détail réel, schéma pour le bois, livraison).
$bb_vues   = array();
$bb_img_p  = $bb_f['image'] ? $bb_f['image'] : '';
$bb_img_hd = bb_image_produit_balise(
	$bb_f['cle'],
	$bb_f['nom'] . ' — Buche & bois',
	array(
		'eager'  => true,
		'classe' => 'fp-zoom__img',
		'sizes'  => '(max-width: 900px) 94vw, 680px',
	)
);
$bb_detail_balise = $bb_f['detail_cle']
	? bb_image_scene_balise( $bb_f['detail_cle'], $bb_f['nom'] . ' — gros plan matière', array( 'classe' => 'fp-zoom__img', 'sizes' => '(max-width: 900px) 94vw, 680px' ) )
	: '';
$bb_detail_img = $bb_detail_balise ? $bb_f['detail'] : $bb_img_p;
$bb_img_lv     = bb_image_scene( 'livraison-camion', 'carte' );

$bb_vues[] = array( 'bois', 'Photo', 'bb-' . $bb_f['tx'], $bb_img_p );
$bb_vues[] = array( 'detail', 'Gros plan', 'bb-' . $bb_f['tx'], $bb_detail_img );
if ( $bb_f['dim'] ) {
	$bb_vues[] = array( 'dim', 'Schéma', '', '' );
}
$bb_vues[] = array( 'liv', 'Livraison', 'bb-tx-acc', $bb_img_lv );
$bb_zoom   = array( 'tx-bois' => 'fp-zoom', 'tx-compresse' => 'fp-zoom fp-zoom-c', 'tx-granule' => 'fp-zoom fp-zoom-g', 'tx-acc' => 'fp-zoom fp-zoom-a' )[ $bb_f['tx'] ] ?? 'fp-zoom';
if ( $bb_img_hd ) {
	$bb_zoom .= ' fp-zoom--photo';
}

$bb_contact_url = add_query_arg( 'produit', $bb_f['cle'], bb_url( 'contact' ) );

get_header();
?>
<div class="fp" data-bb-fiche>
	<div class="fp-ariane">
		<nav aria-label="Fil d'Ariane">
			<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Catalogue</a><span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( $bb_f['catHref'] ); ?>"><?php echo esc_html( $bb_f['catL'] ); ?></a><span aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $bb_f['nom'] ); ?></span>
		</nav>
	</div>

	<div class="fp-gamme-zone">
		<nav aria-label="Toute la gamme" class="fp-gamme">
			<span class="fp-gamme__k">La gamme</span>
			<?php foreach ( $bb_f['gamme'] as $bb_g ) : ?>
				<a href="<?php echo esc_url( $bb_g['href'] ); ?>" class="fp-gamme__el"<?php echo $bb_g['cur'] ? ' aria-current="page"' : ''; ?>><strong><?php echo esc_html( $bb_g['name'] ); ?></strong><span><?php echo esc_html( $bb_g['from'] ); ?></span></a>
			<?php endforeach; ?>
		</nav>
	</div>

	<section class="fp-haut">
		<!-- GALERIE -->
		<div class="fp-galerie">
			<div class="fp-scene">
				<span class="fp-scene__etiq" data-bb-vue-label><?php echo esc_html( $bb_vues[0][1] ); ?></span>
				<?php if ( $bb_f['badge'] ) : ?><span class="bb-mk fp-scene__badge"><?php echo esc_html( $bb_f['badge'] ); ?></span><?php endif; ?>

				<?php foreach ( $bb_vues as $bb_k => list( $bb_vid, $bb_vlib ) ) : ?>
					<div class="fp-vue fp-vue--<?php echo esc_attr( $bb_vid ); ?>" id="fp-vue-<?php echo esc_attr( $bb_vid ); ?>" role="tabpanel" aria-labelledby="fp-onglet-<?php echo esc_attr( $bb_vid ); ?>" data-bb-vue="<?php echo esc_attr( $bb_vid ); ?>"<?php echo $bb_k ? ' hidden' : ''; ?>>
						<?php if ( 'bois' === $bb_vid ) : ?>
							<div class="<?php echo esc_attr( $bb_zoom ); ?>"<?php echo $bb_img_hd ? '' : ' role="img" aria-label="' . esc_attr( 'Photo : ' . $bb_f['nom'] ) . '"'; ?>>
								<?php echo $bb_img_hd; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="fp-note">Survolez pour zoomer</span>
							</div>
						<?php elseif ( 'detail' === $bb_vid ) : ?>
							<div class="<?php echo esc_attr( $bb_zoom ); ?> fp-zoom--detail">
								<?php echo $bb_detail_balise ? $bb_detail_balise : $bb_img_hd; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span class="fp-note">Détail matière et finition</span>
							</div>
						<?php elseif ( 'dim' === $bb_vid ) : ?>
							<div class="fp-schema">
								<svg role="img" aria-label="<?php echo esc_attr( 'Schéma : ' . $bb_fmt ); ?>" viewBox="0 0 600 460" data-bb-schema>
									<g fill="none" stroke="#1E0F08" stroke-width="3" stroke-linejoin="miter">
										<path d="M120 170 L300 90 L480 170 L300 250 Z" fill="#F4EDE3"></path>
										<path d="M120 170 L120 330 L300 410 L300 250 Z" fill="#EDB47C"></path>
										<path d="M300 250 L300 410 L480 330 L480 170 Z" fill="#C98A52"></path>
										<path d="M110 340 L300 425 L490 340" stroke-width="6" stroke="#1E0F08"></path>
									</g>
									<g stroke="#D2232A" stroke-width="2.5"><path d="M86 176 L86 336"></path><path d="M78 176h16M78 336h16"></path><path d="M300 434 L484 352"></path></g>
									<text x="30" y="262" font-family="IBM Plex Mono, monospace" font-size="16" font-weight="600" fill="#D2232A" transform="rotate(-90 40 262)">PALETTE</text>
									<text x="368" y="420" font-family="IBM Plex Mono, monospace" font-size="18" font-weight="600" fill="#D2232A" transform="rotate(-24 368 420)" data-bb-dim><?php echo esc_html( $bb_axe['label'] ? 'BÛCHES ' . mb_strtoupper( $bb_axe['label'] ) : mb_strtoupper( $bb_o['label'] ) ); ?></text>
									<text x="300" y="60" text-anchor="middle" font-family="Big Shoulders Display, Impact, sans-serif" font-size="46" font-weight="800" fill="#1E0F08" data-bb-vol><?php echo esc_html( mb_strtoupper( (string) preg_replace( '/^Palette |^Ballot /', '', $bb_o['label'] ) ) ); ?></text>
								</svg>
								<span class="fp-note fp-note--g">Schéma indicatif · cotes selon format sélectionné</span>
							</div>
						<?php else : ?>
							<div class="fp-livvue">
								<?php
								$bb_liv_photo = bb_image_scene_balise(
									'livraison-camion',
									'Véhicule de livraison Buche & bois déchargeant une palette de bois',
									array(
										'classe' => 'fp-livvue__photo',
										'sizes'  => '(max-width: 900px) 92vw, 480px',
									)
								);
								if ( $bb_liv_photo ) :
									?>
									<div class="fp-livvue__media"><?php echo $bb_liv_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
								<?php else : ?>
									<svg class="fp-camion" aria-hidden="true" width="260" height="124" viewBox="0 0 160 76"><rect x="4" y="6" width="96" height="48" fill="#FFFFFF" stroke="#1E0F08" stroke-width="3"></rect><rect x="100" y="22" width="40" height="32" fill="#D2232A" stroke="#1E0F08" stroke-width="3"></rect><g fill="#5A2A14" stroke="#1E0F08" stroke-width="2"><circle cx="24" cy="30" r="12"></circle><circle cx="50" cy="30" r="12"></circle><circle cx="76" cy="30" r="12"></circle></g><circle cx="30" cy="60" r="10" fill="#1E0F08"></circle><circle cx="120" cy="60" r="10" fill="#1E0F08"></circle></svg>
								<?php endif; ?>
								<span class="fp-livvue__t" data-bb-livvue-t><?php echo esc_html( $bb_f['vrac'] ? 'Camion souffleur. Silo rempli.' : ( $bb_o['pal'] ? 'Prise de RDV téléphonique. Palette devant chez vous.' : 'Prise de RDV téléphonique. Colis devant chez vous.' ) ); ?></span>
								<span class="fp-livvue__d"><?php echo esc_html( 'Livraison unique 20 € partout en France métropolitaine (hors Corse) et Belgique · Délai garanti : 3 à 5 jours maximum.' ); ?></span>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div role="tablist" aria-label="Vues du produit" class="fp-vignettes">
				<?php foreach ( $bb_vues as $bb_k => list( $bb_vid, $bb_vlib, $bb_vtx, $bb_vimg ) ) : ?>
					<button type="button" role="tab" id="fp-onglet-<?php echo esc_attr( $bb_vid ); ?>" aria-controls="fp-vue-<?php echo esc_attr( $bb_vid ); ?>" aria-selected="<?php echo $bb_k ? 'false' : 'true'; ?>" tabindex="<?php echo $bb_k ? '-1' : '0'; ?>" class="fp-vignette<?php echo 'dim' === $bb_vid ? ' fp-vignette--blanche' : ''; ?>" data-bb-onglet-vue="<?php echo esc_attr( $bb_vid ); ?>">
						<span aria-hidden="true" class="fp-vignette__img <?php echo esc_attr( $bb_vtx ); ?>">
							<?php if ( $bb_vimg ) : ?>
								<img class="bb-photo<?php echo 'detail' === $bb_vid && ! $bb_detail_balise ? ' fp-vignette__zoom' : ''; ?>" src="<?php echo esc_url( $bb_vimg ); ?>" alt="" loading="lazy" decoding="async">
							<?php elseif ( 'dim' === $bb_vid ) : ?>
								<svg class="fp-vignette__schema" viewBox="0 0 120 80" fill="none" stroke="#1E0F08" stroke-width="2.2"><path d="M24 30 L60 14 L96 30 L60 46 Z" fill="#FAF4EC"/><path d="M24 30 L24 58 L60 72 L60 46 Z" fill="#EDB47C"/><path d="M60 46 L60 72 L96 58 L96 30 Z" fill="#C98A52"/></svg>
							<?php endif; ?>
						</span>
						<span class="fp-vignette__l"><?php echo esc_html( $bb_vlib ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- ACHAT -->
		<div class="fp-achat bb-stk">
			<div class="fp-achat__tete">
				<span class="fp-ref"><?php echo esc_html( $bb_f['catL'] . ( $bb_f['sku'] ? ' · réf. ' . $bb_f['sku'] : '' ) ); ?></span>
				<h1 class="fp-titre"><?php echo esc_html( $bb_f['n1'] ); ?><?php if ( $bb_f['n2'] ) : ?><br><span><?php echo esc_html( $bb_f['n2'] ); ?></span><?php endif; ?></h1>
				<p class="fp-desc"><?php echo esc_html( $bb_f['desc'] ); ?></p>
				<div class="fp-tags">
					<?php foreach ( $bb_f['tags'] as $bb_t ) : ?><span class="fp-tag"><?php echo esc_html( $bb_t ); ?></span><?php endforeach; ?>
					<span class="fp-tag fp-tag--stock<?php echo ( $bb_o['stock'] ?? true ) ? '' : ' bb-givre'; ?>" data-bb-stock><?php echo ( $bb_o['stock'] ?? true ) ? 'EN STOCK' : 'ÉPUISÉ'; ?></span>
					<?php
					if ( ! empty( $bb_f['nouveau'] ) ) {
						echo bb_marque( 'nouveau' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					echo bb_marque( 'dernieres', array( 'hidden' => empty( $bb_o['stock_bas'] ), 'data' => array( 'bb-dernieres' => true ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
					<span class="fp-verifie"><img src="<?php echo esc_url( bb_asset( 'img/identite/mk-cercle.svg' ) ); ?>" alt="" aria-hidden="true" width="26" height="26">Vérifié avant départ</span>
				</div>
			</div>

			<div class="fp-prix">
				<del class="fp-prix__barre" data-bb-prix-barre<?php echo null !== $bb_barre ? '' : ' hidden'; ?>><?php echo null !== $bb_barre ? esc_html( bb_eur( $bb_barre ) ) : ''; ?></del>
				<span class="fp-prix__v" data-bb-prix><?php echo esc_html( $bb_achat ? bb_eur( $bb_o['price'] ) : 'Sur devis' ); ?></span>
				<span class="fp-prix__u">TTC<br><span data-bb-unite><?php echo esc_html( $bb_achat ? $bb_o['unit'] : 'prix sur demande' ); ?></span></span>
				<span class="fp-prix__per" data-bb-per<?php echo $bb_o['per'] ? '' : ' hidden'; ?>><?php echo esc_html( $bb_o['per'] ); ?></span>
			</div>

			<?php if ( $bb_deux ) : ?>
				<div class="fp-axe">
					<span class="fp-axe__k" id="fp-axe1"><?php echo esc_html( '1 · ' . $bb_f['ax1'] ); ?></span>
					<div role="radiogroup" aria-labelledby="fp-axe1" class="fp-longueurs" data-bb-axe1>
						<?php foreach ( $bb_f['a1'] as $bb_i => $bb_a ) : ?>
							<button type="button" role="radio" class="fp-long" aria-checked="<?php echo $bb_i === $bb_ai ? 'true' : 'false'; ?>" tabindex="<?php echo $bb_i === $bb_ai ? '0' : '-1'; ?>" data-i="<?php echo (int) $bb_i; ?>"><strong><?php echo esc_html( $bb_a['label'] ); ?></strong><span><?php echo esc_html( $bb_a['note'] ); ?></span></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
			<div class="fp-axe">
				<span class="fp-axe__k" id="fp-axe2"><?php echo esc_html( ( $bb_deux ? '2 · ' : '' ) . $bb_f['ax2'] ); ?></span>
				<div role="radiogroup" aria-labelledby="fp-axe2" class="fp-opts" data-bb-axe2>
					<?php foreach ( $bb_axe['opts'] as $bb_i => $bb_op ) : ?>
						<?php $bb_op_b = ! empty( $bb_op['regular_price'] ) && (float) $bb_op['regular_price'] > (float) $bb_op['price'] ? (float) $bb_op['regular_price'] : null; ?>
						<button type="button" role="radio" class="fp-opt" aria-checked="<?php echo $bb_i === $bb_oi ? 'true' : 'false'; ?>" tabindex="<?php echo $bb_i === $bb_oi ? '0' : '-1'; ?>" data-i="<?php echo (int) $bb_i; ?>"><span class="fp-opt__l"><strong><?php echo esc_html( $bb_op['label'] ); ?></strong><span class="fp-opt__prix"><?php if ( null !== $bb_op_b ) : ?><del class="fp-opt__barre"><?php echo esc_html( bb_eur( $bb_op_b ) ); ?></del> <?php endif; ?><strong class="fp-opt__p"><?php echo esc_html( null !== $bb_op['price'] ? bb_eur( $bb_op['price'] ) : '[PRIX]' ); ?></strong></span></span><span class="fp-opt__n"><?php echo esc_html( $bb_op['note'] ); ?></span></button>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="fp-acheter" data-bb-acheter<?php echo $bb_achat ? '' : ' hidden'; ?>>
				<?php if ( ! $bb_f['noQty'] ) : ?>
					<div class="fp-qte">
						<button type="button" aria-label="Diminuer la quantité" data-bb-moins>−</button>
						<span aria-live="polite" data-bb-qte><?php echo esc_html( '1 ' . $bb_qw[0] ); ?></span>
						<button type="button" aria-label="Augmenter la quantité" data-bb-plus>+</button>
					</div>
				<?php endif; ?>
				<button type="button" class="bb-hb fp-ajouter" data-bb-ajouter>Ajouter · <span data-bb-ligne><?php echo esc_html( $bb_achat ? bb_eur( $bb_o['price'] ) : '' ); ?></span></button>
			</div>
			<div class="fp-devis" data-bb-devis<?php echo $bb_achat ? ' hidden' : ''; ?>>
				<a href="<?php echo esc_url( $bb_contact_url ); ?>" class="bb-hb fp-ajouter">Demander le prix</a>
				<a href="tel:<?php echo esc_attr( $bb_tel ); ?>" class="fp-devis__tel"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
			</div>

			<?php get_template_part( 'template-parts/composants/compte-a-rebours' ); ?>

			<div class="fp-garantie-bloc">
				<strong>✓ Garantie Satisfait ou remboursé</strong>
				<span>Livraison unique <strong>20 €</strong> partout (France métropolitaine hors Corse &amp; Belgique) · Délai garanti <strong>3 à 5 jours max</strong> · Prise de RDV téléphonique avant livraison.</span>
			</div>

			<div class="fp-objectif" data-bb-objectif>
				<label class="fp-cp">Vérifier mon code postal
					<input type="text" inputmode="text" autocomplete="postal-code" maxlength="5" placeholder="Ex. 75001" data-bb-cp aria-describedby="fp-cp-res">
				</label>
				<div id="fp-cp-res" aria-live="polite">
					<div class="bb-givre fp-cp__refus" data-bb-refus hidden>Désolé, nous ne livrons pas la Corse ni l’outre-mer.</div>
					<div class="fp-cp__zone" data-bb-zone><span data-bb-zone-nom>France métropolitaine (hors Corse) &amp; Belgique · 3 à 5 jours max</span><strong data-bb-envoi>Livraison unique 20 €</strong></div>
				</div>
			</div>

			<ul class="fp-rassure">
				<li><span aria-hidden="true">✓</span><strong>Satisfait ou remboursé</strong></li>
				<li><span aria-hidden="true">✓</span>Paiement 3D Secure</li>
				<li><span aria-hidden="true">✓</span>Prise de RDV téléphonique</li>
				<li><span aria-hidden="true">✓</span><a href="tel:<?php echo esc_attr( $bb_tel ); ?>">Conseiller : <?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a></li>
			</ul>
		</div>
	</section>

	<nav aria-label="Sections de la fiche" class="fp-ancres">
		<div class="fp-ancres__in">
			<a href="#description">Description</a><a href="#caracteristiques">Caractéristiques &amp; prix</a><a href="#livraison">Livraison</a><a href="#garantie">Garantie</a><a href="#faq">FAQ</a>
		</div>
	</nav>

	<section id="description" class="fp-desc-sec">
		<h2 class="bb-rv fp-pourquoi"><?php echo esc_html( $bb_f['whyA'] ); ?><br><span><?php echo esc_html( $bb_f['whyB'] ); ?></span></h2>
		<div class="fp-points-grille">
			<?php foreach ( $bb_f['points'] as list( $bb_pt, $bb_pd ) ) : ?>
				<div class="bb-rv fp-point"><strong><?php echo esc_html( $bb_pt ); ?></strong><span><?php echo esc_html( $bb_pd ); ?></span></div>
			<?php endforeach; ?>
		</div>
	</section>

	<section id="caracteristiques" class="fp-carac">
		<div class="fp-carac__in">
			<div class="bb-rv fp-carac__col">
				<h2 class="fp-h2">Caractéristiques</h2>
				<table class="fp-specs">
					<tbody>
						<?php foreach ( $bb_f['specs'] as list( $bb_sk, $bb_sv ) ) : ?>
							<tr><th scope="row"><?php echo esc_html( $bb_sk ); ?></th><td><?php echo esc_html( $bb_sv ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="bb-rv fp-carac__col fp-carac__col--large">
				<?php if ( $bb_f['grid'] ) : ?>
					<h2 class="fp-h2">Tous les prix</h2>
					<div class="fp-grille" tabindex="0" role="region" aria-label="Tableau de tous les prix">
						<table>
							<thead><tr><?php foreach ( $bb_f['grid']['heads'] as $bb_h ) : ?><th scope="col"><?php echo esc_html( $bb_h ); ?></th><?php endforeach; ?></tr></thead>
							<tbody>
								<?php foreach ( $bb_f['grid']['rows'] as $bb_r => $bb_row ) : ?>
									<tr<?php echo $bb_r === $bb_gs ? ' class="est-choisi" aria-current="true"' : ''; ?> data-bb-ligne-prix="<?php echo (int) $bb_r; ?>">
										<?php foreach ( $bb_row as $bb_c => $bb_cell ) : ?>
											<?php if ( 0 === $bb_c ) : ?>
												<th scope="row"><?php echo esc_html( is_array( $bb_cell ) ? (string) ( $bb_cell['prix'] ?? '' ) : (string) $bb_cell ); ?></th>
											<?php elseif ( is_array( $bb_cell ) ) : ?>
												<td><del class="fp-grille__barre"><?php echo esc_html( (string) ( $bb_cell['barre'] ?? '' ) ); ?></del> <strong><?php echo esc_html( (string) ( $bb_cell['prix'] ?? '' ) ); ?></strong></td>
											<?php else : ?>
												<td><?php echo esc_html( (string) $bb_cell ); ?></td>
											<?php endif; ?>
										<?php endforeach; ?>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
				<?php if ( $bb_f['cmp'] ) : ?>
					<nav class="fp-cmp" aria-label="Comparer">
						<?php foreach ( $bb_f['cmp'] as $bb_c ) : ?>
							<a href="<?php echo esc_url( $bb_c['href'] ); ?>" class="fp-cmp__el"<?php echo $bb_c['cur'] ? ' aria-current="page"' : ''; ?>><span><?php echo esc_html( $bb_c['k'] ); ?></span><strong><?php echo esc_html( $bb_c['v'] ); ?></strong><span class="fp-cmp__d"><?php echo esc_html( $bb_c['d'] ); ?></span></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section id="livraison" class="fp-liv">
		<div class="fp-liv__in">
			<div class="bb-rv bb-hb fp-carte-info"><span class="fp-carte-info__k">LIVRAISON</span><strong>Livraison unique : 20 € partout</strong><span>Livré en 3 à 5 jours maximum en France métropolitaine (hors Corse) et Belgique. Prise de RDV téléphonique avant livraison. <a href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>">Tout sur la livraison →</a></span></div>
			<div id="garantie" class="bb-rv bb-hb fp-carte-info"><span class="fp-carte-info__k">GARANTIE</span><strong>Satisfait ou remboursé</strong><span>Conformité contrôlée avant expédition et garantie à la réception : échange, avoir ou remboursement.</span></div>
			<div class="bb-rv bb-hb fp-carte-info fp-carte-info--orange"><span class="fp-carte-info__k">À LA RÉCEPTION</span><strong>Prise de RDV &amp; vérification</strong><span>Nous vous appelons avant la livraison pour fixer votre créneau. Contrôlez votre commande à réception.</span></div>
		</div>
	</section>

	<?php if ( $bb_f['faq'] ) : ?>
		<section id="faq" class="fp-faq">
			<div class="fp-faq__in">
				<h2 class="fp-h2">Questions sur ce produit</h2>
				<div class="fp-faq__liste" data-bb-accordeon>
					<?php foreach ( $bb_f['faq'] as $bb_i => list( $bb_q, $bb_r ) ) : ?>
						<div class="bb-faq__item">
							<button type="button" class="bb-faq__q fp-faq__q" aria-expanded="<?php echo 0 === $bb_i ? 'true' : 'false'; ?>" aria-controls="fp-faq-<?php echo (int) $bb_i; ?>"><?php echo esc_html( $bb_q ); ?><span aria-hidden="true" class="bb-faq__plus">+</span></button>
							<div class="bb-faq__r" id="fp-faq-<?php echo (int) $bb_i; ?>" role="region" aria-label="<?php echo esc_attr( $bb_q ); ?>"><div><p><?php echo esc_html( $bb_r ); ?></p></div></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $bb_f['xs'] ) : ?>
		<section class="fp-xs">
			<div class="fp-xs__in">
				<h2 class="fp-h2">Souvent ajouté avec</h2>
				<div class="fp-xs__grille">
					<?php foreach ( $bb_f['xs'] as $bb_x ) : ?>
						<article class="bb-fr fp-xs__carte">
							<div class="fp-xs__img <?php echo esc_attr( $bb_x['tx'] ); ?>"><?php echo bb_image_produit_balise( $bb_x['cle'], '', array( 'aria_hidden' => true, 'sizes' => '360px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $bb_x['n'] ); ?></span></div>
							<a href="<?php echo esc_url( $bb_x['href'] ); ?>" class="fp-xs__voir">Voir la fiche →</a>
							<div class="fp-xs__achat">
								<div><?php if ( ! empty( $bb_x['pb'] ) ) : ?><del class="fp-xs__barre"><?php echo esc_html( $bb_x['pb'] ); ?></del> <?php endif; ?><span class="fp-xs__p"><?php echo esc_html( $bb_x['p'] ); ?></span><span class="fp-xs__f"><?php echo esc_html( $bb_x['f'] ); ?></span></div>
								<?php if ( $bb_x['can'] ) : ?>
									<button type="button" class="bb-hb fp-xs__ajout" data-bb-xs="<?php echo (int) $bb_x['id']; ?>" data-nom="<?php echo esc_attr( $bb_x['n'] ); ?>" aria-label="<?php echo esc_attr( 'Ajouter ' . $bb_x['n'] . ' au panier' ); ?>">+ Panier</button>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Barre d'achat fixe -->
	<div class="fp-barre" data-bb-barre>
		<div class="fp-barre__in">
			<span class="fp-barre__nom bb-m-hide"><?php echo esc_html( $bb_f['nom'] ); ?></span>
			<span class="fp-barre__sel bb-m-hide" data-bb-barre-sel><?php echo esc_html( $bb_fmt . ( $bb_achat && ! $bb_f['noQty'] ? ' · 1 ' . $bb_qw[0] : '' ) ); ?></span>
			<del class="fp-barre__barre" data-bb-barre-barre<?php echo null !== $bb_barre ? '' : ' hidden'; ?>><?php echo null !== $bb_barre ? esc_html( bb_eur( $bb_barre ) ) : ''; ?></del>
			<span class="fp-barre__prix" data-bb-barre-prix><?php echo esc_html( $bb_achat ? bb_eur( $bb_o['price'] ) : 'Sur devis' ); ?></span>
			<button type="button" class="fp-barre__btn" data-bb-ajouter data-bb-barre-ajout<?php echo $bb_achat ? '' : ' hidden'; ?>>Ajouter au panier</button>
			<a href="<?php echo esc_url( $bb_contact_url ); ?>" class="fp-barre__btn" data-bb-barre-devis<?php echo $bb_achat ? ' hidden' : ''; ?>>Demander le prix</a>
		</div>
	</div>

	<script type="application/json" data-bb-fiche-donnees><?php echo wp_json_encode( $bb_f, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
</div>
<?php
get_footer();
