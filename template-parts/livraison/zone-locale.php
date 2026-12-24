<?php
/**
 * Gabarit du hub (/livraison-bois-de-chauffage/) et des landing pages départementales SEO.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_route  = bb_zone_locale_route();
$bb_liste  = bb_zones_locales_liste();
$bb_hub    = home_url( '/' . BB_ZONES_PREFIXE . '/' );
$bb_regles = function_exists( 'bb_livraison_page_regles' ) ? bb_livraison_page_regles() : array();

get_header();
?>
<div class="zl">
	<?php if ( ! $bb_route || 'hub' === $bb_route['type'] ) : ?>
		<?php
		$bb_par_region = array();
		foreach ( $bb_liste as $bb_s => $bb_t ) {
			$bb_par_region[ $bb_t['region'] ][ $bb_s ] = $bb_t;
		}
		?>
		<section class="zl-hero">
			<div class="zl-in">
				<nav class="zl-ariane" aria-label="Fil d’Ariane">
					<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a>
					<span aria-hidden="true">›</span>
					<span aria-current="page">Livraison par département</span>
				</nav>
				<span class="zl-mono zl-surtitre">Zones, délais &amp; tarifs TTC</span>
				<h1 class="zl-h1">Livraison de bois de chauffage <span>en France &amp; Belgique</span></h1>
				<p class="zl-chapo">Nous livrons du bois de chauffage sec (&lt; 23 %) et extra sec (&lt; 15 %), des bûches compressées, des granulés ENplus A1 et des poêles sur palette en France métropolitaine (hors Corse) et en Belgique. Livraison offerte dès 3 palettes.</p>
				<div class="zl-ctas">
					<a class="zl-btn zl-btn--rouge" href="<?php echo esc_url( bb_url( 'livraison' ) ); ?>">Calculer pour mon code postal</a>
					<a class="zl-btn zl-btn--contour" href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Voir le catalogue</a>
				</div>
			</div>
		</section>

		<section class="zl-section">
			<div class="zl-in">
				<?php foreach ( $bb_par_region as $bb_region => $bb_zones_reg ) : ?>
					<div class="zl-region">
						<h2 class="zl-h2"><?php echo esc_html( $bb_region ); ?></h2>
						<div class="zl-grille">
							<?php foreach ( $bb_zones_reg as $bb_slug => $bb_t ) : ?>
								<?php $bb_tf = bb_zone_locale_tarifs( $bb_t ); ?>
								<a class="zl-carte" href="<?php echo esc_url( home_url( '/' . BB_ZONES_PREFIXE . '/' . $bb_slug . '/' ) ); ?>">
									<span class="zl-mono zl-carte__code"><?php echo esc_html( $bb_t['code'] ); ?> · Zone <?php echo (int) $bb_tf['zone']; ?></span>
									<strong class="zl-carte__nom"><?php echo esc_html( $bb_t['nom'] ); ?></strong>
									<span class="zl-carte__meta"><?php echo esc_html( $bb_tf['delai'] ); ?></span>
									<span class="zl-carte__prix">1 palette : <?php echo esc_html( bb_eur( $bb_tf['p1'] ) ); ?> · Offerte dès 3</span>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php else : ?>
		<?php
		$bb_t      = $bb_route['territoire'];
		$bb_tarifs = bb_zone_locale_tarifs( $bb_t );
		$bb_phares = array();
		foreach ( array( 'BB-BES', 'BB-BS', 'BB-GP', 'BB-BC' ) as $bb_sku ) {
			$bb_p = function_exists( 'bb_produit_par_sku' ) ? bb_produit_par_sku( $bb_sku ) : null;
			if ( $bb_p instanceof WC_Product ) {
				$bb_phares[] = $bb_p;
			}
		}
		if ( empty( $bb_phares ) && function_exists( 'wc_get_products' ) ) {
			$bb_phares = wc_get_products( array( 'status' => 'publish', 'limit' => 4, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		}
		?>
		<section class="zl-hero">
			<div class="zl-in">
				<nav class="zl-ariane" aria-label="Fil d’Ariane">
					<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a>
					<span aria-hidden="true">›</span>
					<a href="<?php echo esc_url( $bb_hub ); ?>">Livraison</a>
					<span aria-hidden="true">›</span>
					<span aria-current="page"><?php echo esc_html( $bb_t['nom'] ); ?></span>
				</nav>
				<span class="zl-mono zl-surtitre"><?php echo esc_html( $bb_t['region'] . ' · ' . $bb_t['code'] . ' · Zone ' . $bb_tarifs['zone'] ); ?></span>
				<h1 class="zl-h1">Livraison de bois de chauffage <span><?php echo esc_html( $bb_t['dans'] ); ?> (<?php echo esc_html( $bb_t['code'] ); ?>)</span></h1>
				<p class="zl-chapo"><?php echo esc_html( $bb_t['intro_locale'] ); ?></p>

				<div class="zl-kpis">
					<div class="zl-kpi">
						<span class="zl-mono">Zone tarifaire</span>
						<strong>Zone <?php echo (int) $bb_tarifs['zone']; ?></strong>
					</div>
					<div class="zl-kpi">
						<span class="zl-mono">Délai estimé</span>
						<strong><?php echo esc_html( $bb_tarifs['delai'] ); ?></strong>
					</div>
					<div class="zl-kpi">
						<span class="zl-mono">1 palette livrée</span>
						<strong><?php echo esc_html( bb_eur( $bb_tarifs['p1'] ) ); ?> TTC</strong>
					</div>
					<div class="zl-kpi zl-kpi--vert">
						<span class="zl-mono">Dès 3 palettes</span>
						<strong>Livraison offerte + cadeau</strong>
					</div>
				</div>

				<div class="zl-ctas">
					<a class="zl-btn zl-btn--rouge" href="<?php echo esc_url( bb_url( 'catalogue' ) ); ?>">Commander mes palettes</a>
					<a class="zl-btn zl-btn--contour" href="<?php echo esc_url( add_query_arg( 'cp', $bb_t['cp_exemple'], bb_url( 'livraison' ) ) ); ?>">Simuler mon code postal</a>
				</div>
			</div>
		</section>

		<section class="zl-section">
			<div class="zl-in zl-deux">
				<div class="zl-panneau">
					<h2 class="zl-h2">Tarifs de livraison <?php echo esc_html( $bb_t['dans'] ); ?></h2>
					<table class="zl-table">
						<thead>
							<tr>
								<th>Commande</th>
								<th>Tarif TTC</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td>1 palette</td>
								<td><strong><?php echo esc_html( bb_eur( $bb_tarifs['p1'] ) ); ?></strong></td>
							</tr>
							<tr>
								<td>2 palettes</td>
								<td><strong><?php echo esc_html( bb_eur( $bb_tarifs['p2'] ) ); ?></strong></td>
							</tr>
							<tr class="zl-table__offre">
								<td>3 palettes et plus (+ 1 boîte d’allume-feux offerte)</td>
								<td><strong>Offerte (0 €)</strong></td>
							</tr>
							<tr>
								<td>Colis ou sacs seuls</td>
								<td><strong><?php echo esc_html( bb_eur( $bb_tarifs['colis'] ) ); ?></strong></td>
							</tr>
							<tr>
								<td>Sacs / colis ajoutés à une palette</td>
								<td><strong>Sans frais</strong></td>
							</tr>
						</tbody>
					</table>
					<p class="zl-note">Option confort (chariot élévateur ~15 m) : +20 €, offerte dès 5 palettes. <?php if ( $bb_tarifs['proche'] ) : ?>Zone proche éligible aux options <strong>Rangement (+20 €/palette de bois)</strong> et <strong>Express 24 h (+20 €)</strong>.<?php else : ?>Prise de rendez-vous téléphonique 48 h avant la livraison.<?php endif; ?></p>
				</div>

				<div class="zl-panneau">
					<h2 class="zl-h2">Principales villes desservies</h2>
					<p>Nous livrons l’ensemble des communes <?php echo esc_html( $bb_t['dans'] ); ?>, y compris :</p>
					<ul class="zl-tags">
						<?php foreach ( $bb_t['villes'] as $bb_ville ) : ?>
							<li><span><?php echo esc_html( $bb_ville ); ?></span></li>
						<?php endforeach; ?>
					</ul>
					<p class="zl-note">Tarif maximum plafonné à <?php echo esc_html( isset( $bb_regles['max'] ) ? bb_eur( (float) $bb_regles['max'] ) : '35 €' ); ?> TTC partout en France métropolitaine (hors Corse) et en Belgique.</p>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $bb_phares ) ) : ?>
			<section class="zl-section zl-section--alt">
				<div class="zl-in">
					<h2 class="zl-h2">Nos combustibles les plus commandés <?php echo esc_html( $bb_t['dans'] ); ?></h2>
					<div class="zl-grille">
						<?php foreach ( $bb_phares as $bb_p ) : ?>
							<a class="zl-carte" href="<?php echo esc_url( get_permalink( $bb_p->get_id() ) ); ?>">
								<span class="zl-mono zl-carte__code"><?php echo esc_html( (string) get_post_meta( $bb_p->get_id(), '_bb_rayon', true ) ?: 'Catalogue' ); ?></span>
								<strong class="zl-carte__nom"><?php echo esc_html( function_exists( 'bb_nom_court' ) ? bb_nom_court( $bb_p ) : $bb_p->get_name() ); ?></strong>
								<span class="zl-carte__prix"><?php echo esc_html( function_exists( 'bb_a_partir' ) ? bb_a_partir( $bb_p ) : '' ); ?></span>
								<span class="zl-carte__meta">Voir les formats →</span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="zl-section">
			<div class="zl-in">
				<h2 class="zl-h2">Questions fréquentes — <?php echo esc_html( $bb_t['nom'] ); ?></h2>
				<div class="zl-faq">
					<details open>
						<summary>Quel est le prix de livraison d’une palette <?php echo esc_html( $bb_t['dans'] ); ?> ?</summary>
						<p>La livraison coûte <strong><?php echo esc_html( bb_eur( $bb_tarifs['p1'] ) ); ?></strong> pour 1 palette et <strong><?php echo esc_html( bb_eur( $bb_tarifs['p2'] ) ); ?></strong> pour 2 palettes (<?php echo esc_html( $bb_tarifs['nom'] ); ?>). Dès 3 palettes commandées, elle devient gratuite avec 1 boîte d’allume-feux offerte.</p>
					</details>
					<details>
						<summary>Sous quel délai livrez-vous <?php echo esc_html( $bb_t['dans'] ); ?> ?</summary>
						<p>Le délai indicatif est : <strong><?php echo esc_html( $bb_tarifs['delai'] ); ?></strong> (hors granulés en vrac : environ 3 à 4 semaines). Nous vous appelons 48 h avant pour convenir du créneau définitif.</p>
					</details>
					<details>
						<summary>Comment se passe le déchargement chez moi ?</summary>
						<p>Les palettes sont livrées par camion avec hayon et transpalette sur sol dur et plat. Si votre accès est gravillonné ou en pente, choisissez l’option confort (chariot élévateur) lors de la commande.</p>
					</details>
				</div>
			</div>
		</section>

		<?php if ( ! empty( $bb_t['voisins'] ) ) : ?>
			<section class="zl-maillage">
				<div class="zl-in">
					<div class="zl-maillage__tete">
						<div>
							<span class="zl-mono zl-surtitre">Départements voisins</span>
							<h2 class="zl-h2">Nous livrons aussi à proximité</h2>
						</div>
						<a class="zl-lien" href="<?php echo esc_url( $bb_hub ); ?>">Toutes les zones livrées →</a>
					</div>
					<ul class="zl-tags">
						<?php foreach ( $bb_t['voisins'] as $bb_v_slug ) : ?>
							<?php if ( isset( $bb_liste[ $bb_v_slug ] ) ) : ?>
								<?php $bb_v = $bb_liste[ $bb_v_slug ]; ?>
								<li><a href="<?php echo esc_url( home_url( '/' . BB_ZONES_PREFIXE . '/' . $bb_v_slug . '/' ) ); ?>"><?php echo esc_html( $bb_v['nom'] . ' (' . $bb_v['code'] . ')' ); ?></a></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</div>
<?php
get_footer();
