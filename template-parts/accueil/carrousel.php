<?php
/**
 * Carrousel des promotions (ChantierCAccueil, « PROMOTIONS QUI DÉFILENT »).
 * Modèle « carrousel à onglets » (APG) : onglets + diapositives tabpanel, pause/lecture obligatoire.
 * Sans JavaScript, la première diapositive s'affiche seule.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_noel   = bb_noel_visible();
$bb_fin    = bb_noel_fin();
$bb_jour   = $bb_fin ? wp_date( 'j F', $bb_fin, new DateTimeZone( 'Europe/Paris' ) ) : '';
$bb_reste  = max( 0, $bb_fin - time() );
$bb_cd     = array(
	array( (int) floor( $bb_reste / 86400 ), 'jours' ),
	array( (int) floor( $bb_reste / 3600 ) % 24, 'heures' ),
	array( (int) floor( $bb_reste / 60 ) % 60, 'min' ),
	array( $bb_reste % 60, 'sec' ),
);
$bb_cd_txt = sprintf( '%d jours, %d heures et %d minutes', $bb_cd[0][0], $bb_cd[1][0], $bb_cd[2][0] );

// Diapositives affichées (la première porte le h1 de la page).
$bb_diapos = array();
if ( $bb_noel ) {
	$bb_diapos[] = array( 'noel', 'Livré avant Noël', 'offre de Noël' );
}
$bb_diapos[] = array( 'offerte', 'Livraison unique 20 € · 3 à 5 jours max', 'livraison unique 20 €' );
$bb_diapos[] = array( 'quiz', 'Le bon bois en 3 questions', 'trouver son combustible' );
$bb_total    = count( $bb_diapos );
$bb_titre    = static fn( int $i ): string => 0 === $i ? 'h1' : 'h2';
$bb_btn_ico  = static fn( string $d ): string => '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1E0F08" stroke-width="2.6" stroke-linecap="square"><path d="' . esc_attr( $d ) . '"></path></svg>';
?>
<section class="ac-promo" aria-roledescription="carrousel" aria-label="Promotions" data-bb-carrousel data-fin="<?php echo esc_attr( (string) ( $bb_fin * 1000 ) ); ?>">
	<div class="ac-promo__piste" data-bb-piste>
		<?php
		foreach ( $bb_diapos as $bb_i => list( $bb_id ) ) :
			$bb_attr = sprintf(
				'id="ac-diapo-%1$s" role="tabpanel" aria-roledescription="diapositive" aria-label="%2$s" aria-labelledby="ac-onglet-%1$s"%3$s',
				esc_attr( $bb_id ),
				esc_attr( ( $bb_i + 1 ) . ' sur ' . $bb_total . ' : ' . $bb_diapos[ $bb_i ][2] ),
				$bb_i ? ' inert aria-hidden="true"' : ''
			);
			$bb_etat = $bb_i ? 'est-off' : 'est-on';
			$bb_h    = $bb_titre( $bb_i );

			if ( 'noel' === $bb_id ) :
				?>
				<div class="ac-diapo ac-diapo--noel <?php echo esc_attr( $bb_etat ); ?>" <?php echo $bb_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributs échappés ci-dessus. ?>>
					<div aria-hidden="true" class="bb-pt bb-pt-rings-c bb-pt-drift"></div>
					<div aria-hidden="true" class="ac-etoiles">
						<?php foreach ( bb_accueil_etoiles() as $bb_e ) : ?>
							<svg class="ac-anim" width="<?php echo (int) $bb_e['s']; ?>" height="<?php echo (int) $bb_e['s']; ?>" viewBox="0 0 20 20" style="left: <?php echo esc_attr( $bb_e['x'] ); ?>%; top: <?php echo esc_attr( $bb_e['y'] ); ?>%; animation-duration: <?php echo esc_attr( $bb_e['d'] ); ?>s; animation-delay: <?php echo esc_attr( $bb_e['dl'] ); ?>s"><path d="M10 0 L12 8 L20 10 L12 12 L10 20 L8 12 L0 10 L8 8 Z" fill="#F4EDE3"></path></svg>
						<?php endforeach; ?>
					</div>
					<div class="ac-diapo__in">
						<div class="ac-diapo__texte">
							<span class="ac-in bb-etiq" style="--d: 0s">Offre de Noël · Jusqu'au <?php echo esc_html( $bb_jour ); ?></span>
							<<?php echo esc_html( $bb_h ); ?> class="ac-titre">
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .05s">Restez au chaud</span></span>
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .15s; color: var(--bb-encre)">pendant le</span></span>
								<span class="ac-ligne"><span class="ac-rise ac-contour-blanc" style="animation-delay: .25s">réveillon.</span></span>
							</<?php echo esc_html( $bb_h ); ?>>
							<p class="ac-in ac-chapo ac-chapo--noel" style="--d: .35s">Commandez avant le <?php echo esc_html( $bb_jour ); ?>, <span class="ac-surligne">vous serez livré avant Noël*</span></p>
							<?php if ( $bb_reste > 0 ) : ?>
								<div class="ac-in ac-cd" style="--d: .45s" role="timer" aria-label="<?php echo esc_attr( 'Temps restant avant la fin de l\'offre : ' . $bb_cd_txt ); ?>" data-bb-compte>
									<?php foreach ( $bb_cd as list( $bb_v, $bb_l ) ) : ?>
										<div class="ac-cd__case"><span aria-hidden="true" class="ac-cd__v"><?php echo esc_html( str_pad( (string) $bb_v, 2, '0', STR_PAD_LEFT ) ); ?></span><span aria-hidden="true" class="ac-cd__l"><?php echo esc_html( $bb_l ); ?></span></div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<div class="ac-in ac-actions" style="--d: .55s">
								<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hbw bb-gros-btn bb-gros-btn--encre">Je commande →</a>
								<a href="#livraison" class="bb-hbw bb-gros-btn bb-gros-btn--blanc">Mon prix livré</a>
							</div>
							<span class="ac-renvoi">* Pour toute commande validée avant le <?php echo esc_html( $bb_jour ); ?>. France métropolitaine (hors Corse) et Belgique, selon les délais de votre zone.</span>
						</div>
						<div class="ac-diapo__visuel bb-m-hide">
							<div class="ac-in ac-vitrine" style="--d: .2s">
								<div class="ac-vitrine__tete"><span>Bois extra sec · 30 cm · 2 m³</span><span><?php echo esc_html( bb_eur( (float) bb_prix_sku( 'BB-BES-30-20' ) ) ); ?></span></div>
								<div class="ac-vitrine__scene">
									<div aria-hidden="true" class="ac-vitrine__points"></div>
									<?php
									$bb_vitrine_img = bb_image_produit_balise( 'bes', 'Bois extra sec 30 cm — palette 2 m³', array( 'eager' => true, 'classe' => 'ac-vitrine__photo', 'sizes' => '(max-width: 900px) 92vw, 560px' ) );
									echo $bb_vitrine_img ? $bb_vitrine_img : '<div aria-hidden="true" class="bb-tx-bois ac-vitrine__photo"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									?>
								</div>
								<div class="ac-anim ac-tampon-noel">
									<svg aria-hidden="true" viewBox="0 0 150 150"><circle cx="75" cy="75" r="74" fill="#1E0F08"></circle><path id="cN" d="M75,75 m-54,0 a54,54 0 1,1 108,0 a54,54 0 1,1 -108,0" fill="none"></path><text fill="#F4EDE3" font-family="Big Shoulders Display, Impact, sans-serif" font-weight="800" font-size="13.5" letter-spacing="2.1"><textPath href="#cN"><?php echo esc_html( 'LIVRÉ AVANT NOËL • COMMANDEZ AVANT LE ' . ( $bb_fin ? wp_date( 'j', $bb_fin, new DateTimeZone( 'Europe/Paris' ) ) : '20' ) . ' • ' ); ?></textPath></text><path d="M75 52 L80 70 L98 75 L80 80 L75 98 L70 80 L52 75 L70 70 Z" fill="#F07A2A"></path></svg>
								</div>
							</div>
						</div>
					</div>
				</div>

			<?php elseif ( 'offerte' === $bb_id ) : ?>
				<div class="ac-diapo ac-diapo--offerte <?php echo esc_attr( $bb_etat ); ?>" <?php echo $bb_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<div aria-hidden="true" class="bb-pt bb-pt-grain-b bb-pt-drift"></div>
					<div class="ac-diapo__in">
						<div class="ac-diapo__texte">
							<span class="ac-in bb-etiq" style="--d: 0s">Offre directe · Prix en baisse</span>
							<<?php echo esc_html( $bb_h ); ?> class="ac-titre">
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .05s">Livraison 20 €</span></span>
								<span class="ac-ligne"><span class="ac-rise ac-contour-encre" style="animation-delay: .15s">partout en</span></span>
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .25s">3 à 5 jours max.</span></span>
							</<?php echo esc_html( $bb_h ); ?>>
							<p class="ac-in ac-chapo" style="--d: .35s">Tarif unique en France métropolitaine (hors Corse) et Belgique. Prise de RDV téléphonique avant livraison et garantie Satisfait ou remboursé.</p>
							<div class="ac-in ac-actions" style="--d: .45s">
								<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hb bb-gros-btn bb-gros-btn--encre">Voir les prix →</a>
							</div>
						</div>
						<div class="ac-diapo__visuel ac-diapo__visuel--palettes bb-m-hide" aria-hidden="true">
							<div class="ac-anim ac-pal ac-pal--hero">20 €<span>TARIF FIXE</span></div>
							<div class="ac-anim ac-pal ac-pal--hero" style="animation-delay: 0.7s">3–5 J<span>DÉLAI MAX</span></div>
							<div class="ac-anim ac-pal ac-pal--hero" style="animation-delay: 1.4s">3D<span>SÉCURISÉ</span></div>
						</div>
					</div>
				</div>

			<?php else : ?>
				<div class="ac-diapo ac-diapo--quiz <?php echo esc_attr( $bb_etat ); ?>" <?php echo $bb_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<div aria-hidden="true" class="bb-pt bb-pt-hatch-b"></div>
					<div class="ac-diapo__in">
						<div class="ac-diapo__texte">
							<span class="ac-in bb-etiq ac-etiq-rouge" style="--d: 0s">Bois extra sec <?php echo esc_html( bb_a_partir( bb_produit_par_sku( 'BB-BES' ) ?? new WC_Product() ) ); ?></span>
							<<?php echo esc_html( $bb_h ); ?> class="ac-titre">
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .05s">Le bon bois</span></span>
								<span class="ac-ligne"><span class="ac-rise" style="animation-delay: .15s; color: var(--bb-rouge)">en 3 questions.</span></span>
							</<?php echo esc_html( $bb_h ); ?>>
							<p class="ac-in ac-chapo ac-chapo--600" style="--d: .3s">Poêle, insert, cheminée ou poêle à granulés : on vous recommande le combustible et le format adaptés, prix livré compris.</p>
							<div class="ac-in ac-actions" style="--d: .4s">
								<a href="#quiz" class="bb-hb bb-gros-btn bb-gros-btn--rouge">Trouver mon combustible ↓</a>
								<a href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>" class="bb-hb bb-gros-btn bb-gros-btn--blanc">Le catalogue</a>
							</div>
						</div>
						<div class="ac-diapo__visuel bb-m-hide">
							<div class="ac-in ac-cadre-bois" style="--d: .15s">
								<?php
								$bb_cadre_img = bb_image_scene_balise( 'og-buche-et-bois', '', array( 'aria_hidden' => true, 'eager' => true, 'classe' => 'ac-anim ac-zoom-lent', 'sizes' => '(max-width: 900px) 92vw, 520px' ) );
								echo $bb_cadre_img ? $bb_cadre_img : '<div aria-hidden="true" class="bb-tx-bois ac-anim ac-zoom-lent"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								?>
								<span class="ac-cadre-bois__titre">Extra sec<br><span>&lt; 15 %</span></span>
								<span class="ac-anim ac-cadre-bois__prix"><?php echo esc_html( bb_a_partir( bb_produit_par_sku( 'BB-BES' ) ?? new WC_Product() ) ); ?></span>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>

	<div class="ac-promo__cmd">
		<div class="ac-promo__cmd-in">
			<div role="tablist" aria-label="Choisir une promotion" class="ac-onglets" style="--n: <?php echo (int) $bb_total; ?>">
				<?php foreach ( $bb_diapos as $bb_i => list( $bb_id, $bb_libelle ) ) : ?>
					<button type="button" role="tab" id="ac-onglet-<?php echo esc_attr( $bb_id ); ?>" aria-controls="ac-diapo-<?php echo esc_attr( $bb_id ); ?>" aria-selected="<?php echo $bb_i ? 'false' : 'true'; ?>" tabindex="<?php echo $bb_i ? '-1' : '0'; ?>" class="ac-onglet" data-bb-onglet="<?php echo (int) $bb_i; ?>">
						<span class="ac-onglet__txt"><?php echo esc_html( $bb_libelle ); ?></span>
						<span aria-hidden="true" class="ac-onglet__prog"></span>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="ac-fleches">
				<button type="button" class="ac-fleche" data-bb-prec aria-label="Promotion précédente"><?php echo $bb_btn_ico( 'M15 6l-6 6 6 6' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="ac-fleche ac-fleche--lecture" data-bb-lecture aria-label="Mettre le défilement en pause"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"></path></svg></button>
				<button type="button" class="ac-fleche ac-fleche--suiv" data-bb-suiv aria-label="Promotion suivante"><?php echo $bb_btn_ico( 'M9 6l6 6-6 6' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			</div>
		</div>
	</div>
</section>

<div class="ac-bandeau" aria-hidden="true">
	<div class="ac-anim ac-bandeau__piste">
		<?php
		$bb_bandeau = bb_accueil_bandeau();
		foreach ( array_merge( $bb_bandeau, $bb_bandeau ) as list( $bb_n, $bb_p ) ) :
			?>
			<span class="ac-bandeau__el"><?php echo esc_html( $bb_n ); ?> <span class="ac-bandeau__prix"><?php echo esc_html( $bb_p ); ?></span><span class="ac-bandeau__x">✕</span></span>
		<?php endforeach; ?>
	</div>
</div>
