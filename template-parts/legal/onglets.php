<?php
/**
 * Onglets des documents légaux. Rendus en liens d'ancre dans un <nav> (utilisables sans JS) ;
 * legal.js ajoute role="tablist" / role="tab", aria-selected et la navigation au clavier.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_documents = $args['documents'] ?? array();
if ( ! $bb_documents ) {
	return;
}
?>
<nav class="lg-onglets" aria-label="Documents" data-bb-onglets>
	<?php foreach ( $bb_documents as $bb_cle => $bb_doc ) : ?>
		<a class="lg-onglet" id="<?php echo esc_attr( 'lg-onglet-' . $bb_cle ); ?>" href="<?php echo esc_url( '#' . $bb_cle ); ?>" data-bb-onglet="<?php echo esc_attr( $bb_cle ); ?>"><?php echo esc_html( $bb_doc['label'] ); ?></a>
	<?php endforeach; ?>
</nav>
