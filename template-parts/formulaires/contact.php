<?php
/**
 * Formulaire de contact.
 *
 * Variante « complet » (page Contact, ChantierCContact #formulaire) : sujets conditionnels
 *   (« Devis professionnel » → champs pro ; « SAV / réclamation » → renvoi vers la réclamation).
 * Variante « aide » (page Aide, section #contact) :
 *   get_template_part( 'template-parts/formulaires/contact', null, array( 'variante' => 'aide' ) );
 *
 * Sans JavaScript : envoi classique vers admin-post.php, retour avec message (bb_formulaire_retour()).
 * Préremplissage : ?sujet=devis-professionnel, ?produit=ch (D32), compte client connecté.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

bb_formulaire_assets();

$bb_aide   = 'aide' === ( $args['variante'] ?? '' );
$bb_p      = $bb_aide ? 'fo-aide' : 'fo-contact';
$bb_retour = bb_formulaire_retour( 'contact' );
$bb_succes = $bb_retour && 200 === (int) $bb_retour['statut'];
$bb_sujets = bb_formulaire_sujets();
if ( $bb_aide ) {
	// Ordre et liste de la maquette Aide (sans « SAV », qui a son propre formulaire juste au-dessus).
	$bb_ordre  = array( 'conseil-produit', 'ma-commande', 'devis-professionnel', 'livraison', 'autre' );
	$bb_sujets = array_merge( array_intersect_key( array_flip( $bb_ordre ), $bb_sujets ), array_filter( $bb_sujets, static fn( $s ) => 'sav' !== $s['cas'] ) );
}
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- préremplissage par l'URL, aucune action.
$bb_sujet_url = isset( $_GET['sujet'] ) ? sanitize_title( wp_unslash( $_GET['sujet'] ) ) : '';
$bb_produit   = isset( $_GET['produit'] ) ? sanitize_key( wp_unslash( $_GET['produit'] ) ) : '';
// phpcs:enable
$bb_sujet = bb_formulaire_valeur( $bb_retour, 'sujet', isset( $bb_sujets[ $bb_sujet_url ] ) ? $bb_sujet_url : (string) array_key_first( $bb_sujets ) );
if ( ! isset( $bb_sujets[ $bb_sujet ] ) ) {
	$bb_sujet = (string) array_key_first( $bb_sujets );
}
$bb_cas          = $bb_sujets[ $bb_sujet ]['cas'] ?? '';
$bb_produit      = bb_formulaire_valeur( $bb_retour, 'produit', $bb_produit );
$bb_produit_nom  = $bb_produit ? bb_formulaire_produit( $bb_produit ) : '';
$bb_client       = wp_get_current_user();
$bb_tel_affiche  = bb_contact( 'telephone_affiche' );
$bb_valeurs_succes = $bb_succes ? (array) ( $bb_retour['valeurs'] ?? array() ) : array();
?>
<form id="<?php echo esc_attr( $bb_p ); ?>" class="fo fo--contact<?php echo $bb_aide ? ' fo--aide' : ''; ?>" action="<?php echo esc_url( bb_formulaire_action_url( 'contact' ) ); ?>" method="post" data-bb-formulaire="contact">
	<?php bb_formulaire_champs_caches( 'contact' ); ?>
	<input type="hidden" name="variante" value="<?php echo esc_attr( $bb_aide ? 'aide' : 'complet' ); ?>">
	<div class="fo-corps" data-bb-corps<?php echo $bb_succes ? ' hidden' : ''; ?>>
		<?php if ( $bb_aide ) : ?>
			<?php
			bb_formulaire_champ( array( 'id' => $bb_p . '-nom', 'cle' => 'nom', 'libelle' => 'Nom', 'autocomplete' => 'name', 'requis' => true, 'max' => 80, 'valeur' => $bb_client->exists() ? trim( $bb_client->first_name . ' ' . $bb_client->last_name ) : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
			bb_formulaire_champ( array( 'id' => $bb_p . '-email', 'cle' => 'email', 'libelle' => 'E-mail', 'type' => 'email', 'autocomplete' => 'email', 'requis' => true, 'max' => 120, 'valeur' => $bb_client->exists() ? $bb_client->user_email : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
			?>
		<?php endif; ?>

		<fieldset class="fo-groupe fo-sujets<?php echo $bb_aide ? ' fo-plein' : ''; ?>">
			<legend class="fo-groupe__titre"><?php echo esc_html( $bb_aide ? 'Sujet' : 'Votre demande concerne' ); ?></legend>
			<div class="fo-pastilles">
				<?php foreach ( $bb_sujets as $bb_cle => $bb_s ) : ?>
					<label class="fo-pastille">
						<input type="radio" name="sujet" value="<?php echo esc_attr( $bb_cle ); ?>" data-cas="<?php echo esc_attr( $bb_s['cas'] ); ?>" data-bb-garder<?php checked( $bb_cle, $bb_sujet ); ?> required>
						<span><?php echo esc_html( $bb_s['libelle'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			<?php bb_formulaire_message_champ( $bb_retour, 'sujet', $bb_p . '-sujet' ); ?>
		</fieldset>

		<?php if ( ! $bb_aide ) : ?>
			<div class="fo-note fo-apparait" data-bb-si="sav"<?php echo 'sav' === $bb_cas ? '' : ' hidden'; ?>>Un problème à la livraison ? Le formulaire de réclamation (photos, n° de commande) est plus rapide : <a href="<?php echo esc_url( bb_url( 'aide', 'reclamation' ) ); ?>">signaler un problème →</a></div>

			<?php bb_formulaire_resume( $bb_retour ); ?>

			<div class="fo-grille fo-grille--240">
				<?php
				bb_formulaire_champ( array( 'id' => $bb_p . '-prenom', 'cle' => 'prenom', 'libelle' => 'Prénom *', 'autocomplete' => 'given-name', 'requis' => true, 'max' => 60, 'valeur' => $bb_client->first_name ?? '', 'attributs' => 'data-bb-garder' ), $bb_retour );
				bb_formulaire_champ( array( 'id' => $bb_p . '-nom', 'cle' => 'nom', 'libelle' => 'Nom *', 'autocomplete' => 'family-name', 'requis' => true, 'max' => 80, 'valeur' => $bb_client->last_name ?? '', 'attributs' => 'data-bb-garder' ), $bb_retour );
				bb_formulaire_champ( array( 'id' => $bb_p . '-email', 'cle' => 'email', 'libelle' => 'E-mail *', 'type' => 'email', 'autocomplete' => 'email', 'inputmode' => 'email', 'requis' => true, 'max' => 120, 'valeur' => $bb_client->exists() ? $bb_client->user_email : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
				bb_formulaire_champ( array( 'id' => $bb_p . '-tel', 'cle' => 'tel', 'libelle' => 'Téléphone', 'type' => 'tel', 'autocomplete' => 'tel', 'inputmode' => 'tel', 'max' => 20, 'motif' => '[0-9 +.\(\)\-]{6,20}', 'motif_message' => 'Numéro de téléphone invalide', 'valeur' => $bb_client->exists() ? (string) get_user_meta( $bb_client->ID, 'billing_phone', true ) : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
				bb_formulaire_champ( array( 'id' => $bb_p . '-cp', 'cle' => 'cp', 'libelle' => 'Code postal de livraison', 'autocomplete' => 'postal-code', 'inputmode' => 'numeric', 'max' => 5, 'motif' => '[0-9]{4,5}', 'motif_message' => 'Code postal invalide (4 ou 5 chiffres)', 'valeur' => $bb_client->exists() ? (string) get_user_meta( $bb_client->ID, 'billing_postcode', true ) : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
				?>
			</div>

			<fieldset class="fo-pro fo-apparait" data-bb-si="pro"<?php echo 'pro' === $bb_cas ? '' : ' hidden disabled'; ?>>
				<legend class="fo-pro__titre">DEVIS PROFESSIONNEL</legend>
				<div class="fo-grille fo-grille--220">
					<?php
					bb_formulaire_champ( array( 'id' => $bb_p . '-entreprise', 'cle' => 'entreprise', 'libelle' => 'Entreprise / collectivité', 'autocomplete' => 'organization', 'max' => 120, 'attributs' => 'data-bb-garder' ), $bb_retour );
					bb_formulaire_champ( array( 'id' => $bb_p . '-siret', 'cle' => 'siret', 'libelle' => 'SIRET (facultatif)', 'inputmode' => 'numeric', 'max' => 17, 'motif' => '(?:[0-9] ?){13}[0-9]', 'motif_message' => 'Le SIRET compte 14 chiffres', 'attributs' => 'data-bb-garder' ), $bb_retour );
					bb_formulaire_champ( array( 'id' => $bb_p . '-produits', 'cle' => 'produits', 'libelle' => 'Produits concernés', 'max' => 200, 'placeholder' => 'Bois extra sec, granulés…' ), $bb_retour );
					bb_formulaire_champ( array( 'id' => $bb_p . '-volume', 'cle' => 'volume', 'libelle' => 'Volume estimé par saison', 'max' => 120, 'placeholder' => 'Ex. 20 palettes' ), $bb_retour );
					?>
				</div>
			</fieldset>
		<?php endif; ?>

		<?php if ( $bb_produit_nom ) : ?>
			<p class="fo-produit<?php echo $bb_aide ? ' fo-plein' : ''; ?>"><span class="bb-label">Produit concerné</span> <strong><?php echo esc_html( $bb_produit_nom ); ?></strong></p>
			<input type="hidden" name="produit" value="<?php echo esc_attr( $bb_produit ); ?>" data-bb-garder>
		<?php endif; ?>

		<?php
		bb_formulaire_champ(
			array(
				'id'          => $bb_p . '-message',
				'cle'         => 'message',
				'libelle'     => $bb_aide ? 'Message' : 'Votre message',
				'textarea'    => true,
				'requis'      => true,
				'max'         => 5000,
				'placeholder' => $bb_aide ? '' : 'Votre question, votre appareil, votre accès…',
				'classe'      => $bb_aide ? 'fo-plein' : '',
			),
			$bb_retour
		);
		bb_formulaire_case_accord( $bb_p . '-accord', "J'accepte que mes informations soient utilisées pour répondre à ma demande.", $bb_retour, $bb_aide ? 'fo-plein fo-accord-bloc--nu' : '' );
		if ( $bb_aide ) {
			bb_formulaire_resume( $bb_retour, 'fo-plein' );
		}
		if ( function_exists( 'bb_turnstile_champ' ) ) {
			bb_turnstile_champ( 'contact', array( 'classe' => $bb_aide ? 'fo-plein' : '' ) );
		}
		bb_formulaire_bouton( 'Envoyer', $bb_aide ? 'fo-envoyer--plein bb-hb' : 'bb-hb' );
		?>
	</div>

	<?php if ( $bb_aide ) : ?>
		<div class="fo-succes fo-succes--nu" role="status" tabindex="-1" data-bb-succes<?php echo $bb_succes ? '' : ' hidden'; ?>>
			<strong class="fo-succes__titre">Message envoyé</strong>
			<p>Merci, notre équipe vous répond au plus vite.</p>
		</div>
	<?php else : ?>
		<div class="fo-succes" role="status" tabindex="-1" data-bb-succes<?php echo $bb_succes ? '' : ' hidden'; ?>>
			<strong class="fo-succes__titre">Message envoyé<span data-bb-succes-nom><?php echo ! empty( $bb_valeurs_succes['prenom'] ) ? esc_html( ', ' . $bb_valeurs_succes['prenom'] ) : ''; ?></span> !</strong>
			<p>Nous vous répondons au plus vite sur <span data-bb-succes-mail><?php echo esc_html( ! empty( $bb_valeurs_succes['email'] ) ? $bb_valeurs_succes['email'] : 'votre e-mail' ); ?></span>. Pour une urgence, appelez le <?php echo esc_html( $bb_tel_affiche ); ?>.</p>
			<a class="fo-succes__autre" href="<?php echo esc_url( bb_url( 'contact', 'formulaire' ) ); ?>" data-bb-reinitialiser>Envoyer un autre message</a>
		</div>
	<?php endif; ?>
</form>
