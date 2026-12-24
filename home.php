<?php
/**
 * Archive des guides conseils (/guides/, page des articles) — ChantierCGuides.dc.html, vue liste.
 *
 * Filtres : boutons d'un formulaire GET (?sujet=…), donc utilisables sans JavaScript ;
 * guides.js filtre ensuite sur place, sans recharger. Le premier guide du filtre passe « À la une ».
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

get_header();

$bb_guides  = bb_guides_liste();
$bb_sujet   = bb_guides_sujet_actif();
$bb_visible = static fn( array $g ): bool => '' === $bb_sujet || $g['theme']['slug'] === $bb_sujet;
$bb_premier = null;
foreach ( $bb_guides as $bb_g ) {
	if ( $bb_visible( $bb_g ) ) {
		$bb_premier = $bb_g['id'];
		break;
	}
}
$bb_filtres = array( '' => array( 'libelle' => 'Tous', 'n' => count( $bb_guides ) ) );
foreach ( bb_guides_themes() as $bb_theme ) {
	$bb_filtres[ $bb_theme['slug'] ] = array(
		'libelle' => $bb_theme['libelle'],
		'n'       => count( array_filter( $bb_guides, static fn( $g ) => $g['theme']['slug'] === $bb_theme['slug'] ) ),
	);
}
?>
<section class="gd-hero">
	<div class="gd-hero__in">
		<nav aria-label="Fil d'Ariane" class="gd-ariane"><a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>">Accueil</a><span aria-hidden="true">/</span><span class="gd-ariane__ici" aria-current="page">Guides conseils</span></nav>
		<div class="gd-hero__rang">
			<h1 class="gd-hero__titre"><span class="gd-ligne"><span>Guides</span></span><span class="gd-ligne"><span class="gd-hero__rouge">conseils.</span></span></h1>
			<p class="gd-hero__texte">Choisir, stocker, bien brûler : nos conseils de pros pour un feu qui chauffe vraiment, sans fumée ni gaspillage.</p>
			<figure class="gd-hero__img"><img src="<?php echo esc_url( bb_asset( 'img/identite/gravure-bucher.svg' ) ); ?>" width="900" height="700" alt="Gravure : une pile de bûches au soleil et une hache plantée dans un billot"></figure>
		</div>
	</div>
</section>

<section class="gd-index" aria-label="Liste des guides">
	<div class="gd-index__in">
		<?php if ( $bb_guides ) : ?>
			<form class="gd-filtres" method="get" action="<?php echo esc_url( bb_url( 'guides' ) ); ?>" data-gd-filtres>
				<div role="group" aria-label="Filtrer les guides" class="gd-filtres__groupe">
					<?php foreach ( $bb_filtres as $bb_slug => $bb_f ) : ?>
						<button type="submit" name="sujet" value="<?php echo esc_attr( $bb_slug ); ?>" class="gd-chip" aria-pressed="<?php echo $bb_slug === $bb_sujet ? 'true' : 'false'; ?>"><?php echo esc_html( $bb_f['libelle'] ); ?> <span class="gd-chip__n">(<?php echo esc_html( $bb_f['n'] ); ?>)</span></button>
					<?php endforeach; ?>
				</div>
			</form>
			<p class="bb-sr" aria-live="polite" data-gd-annonce></p>

			<div class="gd-une-zone gd-anim" data-gd-zone>
				<?php
				foreach ( $bb_guides as $bb_g ) {
					get_template_part( 'template-parts/guides/une', null, array( 'carte' => $bb_g, 'cache' => $bb_g['id'] !== $bb_premier ) );
				}
				?>
			</div>
			<div class="gd-grille gd-anim" data-gd-zone>
				<?php
				foreach ( $bb_guides as $bb_g ) {
					get_template_part( 'template-parts/guides/carte', null, array( 'carte' => $bb_g, 'titre' => 'h2', 'cache' => ! $bb_visible( $bb_g ) || $bb_g['id'] === $bb_premier ) );
				}
				?>
			</div>
		<?php else : ?>
			<p class="gd-vide">Les guides arrivent bientôt.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/guides/quiz' );
get_footer();
