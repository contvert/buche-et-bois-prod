<?php
/**
 * Aide : qui sommes-nous (ancre #qui), engagements, implantations et identification.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_engage = array(
	array( 'Production responsable', 'Bois issus de forêts gérées durablement (PEFC / FSC) et de résidus de scieries locales.' ),
	array( '100 % naturel', 'Ni colle ni additif : sciure et copeaux compactés sous haute pression.' ),
	array( 'Logistique nationale', 'Dépôts régionaux et transporteurs partenaires, livraison classique ou confort.' ),
	array( 'Proches de vous', 'Particuliers, professionnels, collectivités, revendeurs : un accompagnement personnalisé.' ),
);
$bb_siren = bb_contact( 'siren' );
$bb_siren = 9 === strlen( $bb_siren ) ? implode( ' ', str_split( $bb_siren, 3 ) ) : $bb_siren;
?>
<section id="qui" class="ai-sec ai-qui" aria-labelledby="ai-qui-titre">
	<div class="ai-sec__in ai-pile ai-pile--44">
		<div class="ai-qui__haut">
			<h2 id="ai-qui-titre" class="ai-qui__titre bb-rv">Le bois, la chaleur<br><span>et la confiance.</span></h2>
			<p class="ai-qui__p bb-rv">Buche &amp; bois est née d'une conviction : le chauffage au bois peut être écologique, performant et accessible à tous. Nous produisons et distribuons bois de chauffage, bûches compressées et granulés, livrés en France métropolitaine et en Belgique.</p>
			<figure class="ai-qui__fig"><img src="<?php echo esc_url( bb_asset( 'img/identite/gravure-bucher.svg' ) ); ?>" alt="Gravure : une pile de bûches au soleil et une hache plantée dans un billot" width="900" height="700" loading="lazy" decoding="async"></figure>
		</div>
		<div class="ai-engage">
			<?php foreach ( $bb_engage as list( $bb_t, $bb_d ) ) : ?>
				<div class="ai-engage__el bb-rv"><strong><?php echo esc_html( $bb_t ); ?></strong><span><?php echo esc_html( $bb_d ); ?></span></div>
			<?php endforeach; ?>
		</div>
		<div class="ai-ident bb-rv">
			<div><span class="ai-ident__k">SIÈGE SOCIAL</span><strong><?php echo esc_html( bb_contact( 'adresse' ) ); ?></strong></div>
			<div><span class="ai-ident__k">CENTRE LOGISTIQUE</span><strong><?php echo esc_html( bb_contact( 'centre_logistique' ) ); ?></strong></div>
			<div><span class="ai-ident__k">ENTREPÔTS RÉGIONAUX</span><strong><?php echo esc_html( bb_contact( 'entrepots_regionaux' ) ); ?></strong></div>
			<div><span class="ai-ident__k">IDENTIFICATION</span><strong class="ai-ident__id"><?php echo esc_html( bb_contact( 'entreprise' ) ); ?><br><?php echo esc_html( bb_contact( 'forme_juridique' ) . ' · Capital ' . bb_contact( 'capital' ) ); ?><br>SIREN <?php echo esc_html( $bb_siren ); ?> · APE <?php echo esc_html( bb_contact( 'code_ape_court' ) ); ?><br>TVA <?php echo esc_html( bb_contact( 'tva' ) ); ?></strong></div>
		</div>
	</div>
</section>
