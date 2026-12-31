<?php
/**
 * Pied de page (Footer.dc.html, variante « chantierc ») + panier latéral + bouton d'aide.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<footer class="ft">
	<div aria-hidden="true" class="ft-motif"></div>
	<div class="ft-in">
		<div class="ft-haut">
			<div class="ft-marque">
				<?php echo bb_logo_html( 'clair', array( 'classe' => 'ft-logo', 'lazy' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<img class="ft-tampon" src="<?php echo esc_url( bb_asset( 'img/identite/tampon-creme.svg' ) ); ?>" alt="" aria-hidden="true" width="112" height="112" loading="lazy">
				<p>Le bois, la chaleur et la confiance.</p>
				<?php get_template_part( 'template-parts/pied/alertes' ); ?>
			</div>
			<div class="ft-colonnes">
				<?php foreach ( bb_pied_colonnes() as $bb_col ) : ?>
					<div class="ft-col">
						<h2 class="ft-col__titre"><?php echo esc_html( $bb_col['title'] ); ?></h2>
						<?php foreach ( $bb_col['links'] as $bb_lien ) : ?>
							<a class="ft-l" href="<?php echo esc_url( $bb_lien['href'] ); ?>"><?php echo esc_html( $bb_lien['label'] ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="ft-bas">
			<?php // Pas de logos Visa / Mastercard / CB tant que les fichiers officiels ne sont pas fournis : libellés texte. ?>
			<ul class="ft-paiement" aria-label="Moyens de paiement acceptés">
				<?php foreach ( array( 'Visa', 'Mastercard', 'CB 3D Secure', 'Apple Pay', 'Google Pay', 'PayPal', '3x / 4x sans frais', 'Virement SEPA' ) as $bb_moyen ) : ?>
					<li><?php echo esc_html( $bb_moyen ); ?></li>
				<?php endforeach; ?>
			</ul>
			<span class="ft-mentions">© <?php echo esc_html( wp_date( 'Y' ) ); ?> Buche &amp; bois · 32 avenue de Laon, 02870 Crépy · SIREN 900 841 396 · TVA FR22900841396</span>
			<span class="ft-legal">
				<a href="<?php echo esc_url( bb_url( 'legal', 'cgv' ) ); ?>">CGV</a>
				<a href="<?php echo esc_url( bb_url( 'legal', 'mentions' ) ); ?>">Mentions légales</a>
				<a href="<?php echo esc_url( bb_url( 'legal', 'confidentialite' ) ); ?>">Confidentialité</a>
				<a href="<?php echo esc_url( bb_url( 'legal', 'cookies' ) ); ?>">Cookies</a>
				<button type="button" class="ft-legal__btn" data-bb-ouvrir-cookies>Gérer mes cookies</button>
			</span>
		</div>
		<div aria-hidden="true" class="ft-filigrane">Buche &amp; bois</div>
	</div>
</footer>

<?php
get_template_part( 'template-parts/header/panier-lateral' );
get_template_part( 'template-parts/header/aide' );
wp_footer();
?>
</body>
</html>
