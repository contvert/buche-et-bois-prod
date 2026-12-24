<?php
/**
 * Article de guide (/guides/<slug>/) — ChantierCGuides.dc.html, vue article.
 *
 * À retenir, sections, astuces, sommaire collant (lien actif au défilement : guides.js), produits liés
 * (prix WooCommerce réels), contact conseiller, guide précédent / suivant, autres guides.
 * Un article sans contenu structuré (rédigé dans l'éditeur) affiche son contenu WordPress à la place.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$bb_a       = bb_guide_article( get_post() );
	$bb_voisins = bb_guide_voisins( $bb_a['id'] );
	$bb_autres  = bb_guide_autres( $bb_a['id'], $bb_a['theme']['cle'] );
	$bb_tel     = bb_contact( 'telephone' );
	?>
	<article class="gd-article">
		<header class="gd-tete">
			<div class="gd-tete__in gd-anim">
				<nav aria-label="Fil d'Ariane" class="gd-ariane"><a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><a href="<?php echo esc_url( bb_url( 'guides' ) ); ?>">Guides conseils</a><span aria-hidden="true">/</span><span class="gd-ariane__ici"><?php echo esc_html( $bb_a['theme']['libelle'] ); ?></span></nav>
				<div class="gd-tete__tags"><span class="gd-tag gd-tag--orange"><?php echo esc_html( $bb_a['theme']['libelle'] ); ?></span><span class="gd-tag"><?php echo esc_html( $bb_a['min'] ); ?> min de lecture</span></div>
				<h1 class="gd-tete__titre"><?php echo esc_html( $bb_a['titre'] ); ?></h1>
				<?php if ( $bb_a['chapo'] ) : ?>
					<p class="gd-tete__chapo"><?php echo esc_html( $bb_a['chapo'] ); ?></p>
				<?php endif; ?>
				<?php
				$bb_banniere = bb_image_guide_balise(
					$bb_a['slug'],
					$bb_a['titre'],
					array(
						'eager' => true,
						'sizes' => '(max-width: 900px) 94vw, 1120px',
					)
				);
				if ( $bb_banniere ) :
					?>
					<figure class="gd-banniere"><?php echo $bb_banniere; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></figure>
				<?php endif; ?>
			</div>
		</header>

		<div class="gd-corps">
			<div class="gd-prose gd-anim gd-anim--retard">
				<?php if ( $bb_a['sections'] ) : ?>
					<?php if ( $bb_a['a_retenir'] ) : ?>
						<div class="gd-retenir">
							<span class="gd-retenir__titre" id="gd-retenir">À retenir</span>
							<ul aria-labelledby="gd-retenir">
								<?php foreach ( $bb_a['a_retenir'] as $bb_k ) : ?>
									<li><?php echo esc_html( $bb_k ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
					<?php foreach ( $bb_a['sections'] as $bb_s ) : ?>
						<section class="gd-sec" id="<?php echo esc_attr( $bb_s['ancre'] ); ?>" aria-labelledby="<?php echo esc_attr( $bb_s['ancre'] ); ?>-titre" data-gd-section>
							<h2 class="gd-sec__titre" id="<?php echo esc_attr( $bb_s['ancre'] ); ?>-titre"><?php echo esc_html( $bb_s['titre'] ); ?></h2>
							<?php if ( $bb_s['paragraphes'] ) : ?>
								<div>
									<?php foreach ( $bb_s['paragraphes'] as $bb_p ) : ?>
										<p><?php echo esc_html( $bb_p ); ?></p>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<?php if ( $bb_s['liste'] ) : ?>
								<ul class="gd-sec__liste">
									<?php foreach ( $bb_s['liste'] as $bb_li ) : ?>
										<li><?php echo esc_html( $bb_li ); ?></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<?php if ( '' !== $bb_s['astuce'] ) : ?>
								<p class="gd-astuce"><span class="gd-astuce__k">Astuce</span><span class="gd-astuce__t"><?php echo esc_html( $bb_s['astuce'] ); ?></span></p>
							<?php endif; ?>
						</section>
					<?php endforeach; ?>
				<?php else : ?>
					<div class="gd-contenu"><?php the_content(); ?></div>
				<?php endif; ?>

				<?php if ( $bb_voisins ) : ?>
					<nav aria-label="Guide précédent et suivant" class="gd-voisins">
						<a href="<?php echo esc_url( $bb_voisins['prev']['url'] ); ?>" rel="prev" class="bb-hb gd-voisin"><span class="gd-voisin__k">← Guide précédent</span><strong class="gd-voisin__t"><?php echo esc_html( $bb_voisins['prev']['titre'] ); ?></strong></a>
						<a href="<?php echo esc_url( $bb_voisins['next']['url'] ); ?>" rel="next" class="bb-hb gd-voisin gd-voisin--suivant"><span class="gd-voisin__k">Guide suivant →</span><strong class="gd-voisin__t"><?php echo esc_html( $bb_voisins['next']['titre'] ); ?></strong></a>
					</nav>
				<?php endif; ?>
			</div>

			<aside class="gd-aside bb-stk" aria-label="Sommaire, produits et conseil">
				<?php if ( $bb_a['sections'] ) : ?>
					<div class="gd-boite">
						<div class="gd-boite__tete" id="gd-sommaire-titre">Dans ce guide</div>
						<nav aria-labelledby="gd-sommaire-titre" data-gd-sommaire>
							<ol class="gd-sommaire">
								<?php foreach ( $bb_a['sections'] as $bb_s ) : ?>
									<li><a href="#<?php echo esc_attr( $bb_s['ancre'] ); ?>"><?php echo esc_html( $bb_s['titre'] ); ?></a></li>
								<?php endforeach; ?>
							</ol>
						</nav>
					</div>
				<?php endif; ?>
				<?php if ( $bb_a['produits'] ) : ?>
					<div class="gd-boite">
						<div class="gd-boite__tete" id="gd-produits-titre">Les produits du guide</div>
						<ul class="gd-produits" aria-labelledby="gd-produits-titre">
							<?php foreach ( $bb_a['produits'] as $bb_pr ) : ?>
								<li><a href="<?php echo esc_url( $bb_pr['url'] ); ?>" class="gd-produit"><span aria-hidden="true" class="gd-produit__img <?php echo esc_attr( $bb_pr['tx'] ); ?>"><?php echo bb_image_produit_balise( $bb_pr['cle'], '', array( 'aria_hidden' => true, 'sizes' => '120px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span><span class="gd-produit__corps"><strong><?php echo esc_html( $bb_pr['nom'] ); ?></strong><span class="gd-produit__prix"><?php echo esc_html( $bb_pr['prix'] ); ?></span></span><span aria-hidden="true" class="gd-produit__fleche">→</span></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<div class="gd-conseil">
					<strong class="gd-conseil__titre">Un doute sur votre appareil ?</strong>
					<span class="gd-conseil__texte">Un conseiller vous répond et vous oriente vers le bon combustible.</span>
					<a href="<?php echo esc_url( 'tel:' . $bb_tel ); ?>" class="gd-conseil__btn">Appeler le <?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
					<a href="<?php echo esc_url( bb_whatsapp( "Bonjour Buche & bois, j'ai une question sur mon appareil" ) ); ?>" target="_blank" rel="noopener" class="gd-conseil__btn gd-conseil__btn--sombre">Écrire sur WhatsApp<span class="bb-sr"> (nouvelle fenêtre)</span></a>
				</div>
			</aside>
		</div>

		<?php if ( $bb_autres ) : ?>
			<section class="gd-autres" aria-labelledby="gd-autres-titre">
				<div class="gd-autres__in">
					<div class="gd-autres__tete"><h2 class="gd-autres__titre" id="gd-autres-titre">Autres guides</h2><a href="<?php echo esc_url( bb_url( 'guides' ) ); ?>" class="gd-autres__tous">Tous les guides →</a></div>
					<div class="gd-grille">
						<?php
						foreach ( $bb_autres as $bb_g ) {
							get_template_part( 'template-parts/guides/carte', null, array( 'carte' => $bb_g, 'titre' => 'h3' ) );
						}
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_template_part( 'template-parts/guides/quiz' );
get_footer();
