<?php
/**
 * Bloc « Signaler un problème » (ChantierCAide #reclamation), autonome :
 *   get_template_part( 'template-parts/formulaires/reclamation' );
 * Rend toute la carte (id « reclamation »), charge ses styles et son script (bb_formulaire_assets()).
 * Sans JavaScript : envoi classique (photos comprises) vers admin-post.php.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

bb_formulaire_assets();

$bb_p      = 'fo-reclam';
$bb_retour = bb_formulaire_retour( 'reclamation' );
$bb_succes = $bb_retour && 200 === (int) $bb_retour['statut'];
$bb_nature = bb_formulaire_valeur( $bb_retour, 'nature' );
$bb_client = wp_get_current_user();
?>
<div id="reclamation" class="fo-reclam">
	<div class="fo-reclam__tete">
		<h2 class="fo-reclam__titre">Signaler un problème</h2>
		<span class="fo-reclam__delai">SOUS 48 H APRÈS LIVRAISON</span>
	</div>
	<form id="<?php echo esc_attr( $bb_p ); ?>" class="fo fo--reclam" action="<?php echo esc_url( bb_formulaire_action_url( 'reclamation' ) ); ?>" method="post" enctype="multipart/form-data" data-bb-formulaire="reclamation">
		<?php bb_formulaire_champs_caches( 'reclamation' ); ?>
		<div class="fo-succes fo-succes--nu fo-reclam__succes" role="status" tabindex="-1" data-bb-succes<?php echo $bb_succes ? '' : ' hidden'; ?>>
			<strong class="fo-succes__titre">Réclamation envoyée</strong>
			<p>Notre équipe l'étudie sous 48 h ouvrées et vous répond par e-mail. Selon le cas : échange, avoir ou remboursement partiel.</p>
			<a class="fo-succes__autre fo-succes__autre--transparent" href="<?php echo esc_url( bb_url( 'aide', 'reclamation' ) ); ?>" data-bb-reinitialiser>Nouvelle réclamation</a>
		</div>
		<div class="fo-corps fo-reclam__corps" data-bb-corps<?php echo $bb_succes ? ' hidden' : ''; ?>>
			<?php
			bb_formulaire_champ( array( 'id' => $bb_p . '-commande', 'cle' => 'commande', 'libelle' => 'N° de commande', 'requis' => true, 'max' => 40, 'classe' => 'fo-champ--mono', 'autocomplete' => 'off' ), $bb_retour );
			bb_formulaire_champ( array( 'id' => $bb_p . '-email', 'cle' => 'email', 'libelle' => 'E-mail de la commande', 'type' => 'email', 'autocomplete' => 'email', 'inputmode' => 'email', 'requis' => true, 'max' => 120, 'valeur' => $bb_client->exists() ? $bb_client->user_email : '', 'attributs' => 'data-bb-garder' ), $bb_retour );
			?>
			<fieldset class="fo-groupe fo-groupe--8">
				<legend class="fo-groupe__titre">Nature du problème</legend>
				<div class="fo-pastilles">
					<?php foreach ( BB_RECLAMATION_NATURES as $bb_n ) : ?>
						<label class="fo-pastille fo-pastille--44">
							<input type="radio" name="nature" value="<?php echo esc_attr( $bb_n ); ?>"<?php checked( $bb_n, $bb_nature ); ?> required>
							<span><?php echo esc_html( $bb_n ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php bb_formulaire_message_champ( $bb_retour, 'nature', $bb_p . '-nature' ); ?>
			</fieldset>
			<?php
			bb_formulaire_champ( array( 'id' => $bb_p . '-description', 'cle' => 'description', 'libelle' => 'Décrivez le problème', 'textarea' => true, 'max' => 5000, 'placeholder' => 'Que constatez-vous ? Quelle quantité est concernée ?', 'classe' => 'fo-champ--120' ), $bb_retour );
			?>
			<div class="fo-champ fo-champ--fichier">
				<label for="<?php echo esc_attr( $bb_p . '-photos' ); ?>">Photos (palette entière, zones abîmées, étiquette, bon de transport)</label>
				<input type="file" id="<?php echo esc_attr( $bb_p . '-photos' ); ?>" name="photos[]" accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif" multiple data-bb-photos="<?php echo esc_attr( wp_json_encode( array( 'max' => BB_PHOTOS_MAX, 'taille' => BB_PHOTO_TAILLE_MAX, 'total' => BB_PHOTOS_TOTAL_MAX ) ) ); ?>" aria-describedby="<?php echo esc_attr( $bb_p . '-photos-aide ' . $bb_p . '-photos-err' ); ?>"<?php echo bb_formulaire_erreur( $bb_retour, 'photos' ) ? ' aria-invalid="true"' : ''; ?>>
				<span class="fo-champ__aide" id="<?php echo esc_attr( $bb_p . '-photos-aide' ); ?>"><?php echo esc_html( BB_PHOTOS_MAX . ' photos au maximum, 5 Mo chacune (JPG, PNG, WebP ou HEIC).' ); ?></span>
				<?php bb_formulaire_message_champ( $bb_retour, 'photos', $bb_p . '-photos' ); ?>
			</div>
			<label class="fo-case" for="<?php echo esc_attr( $bb_p . '-reserves' ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $bb_p . '-reserves' ); ?>" name="reserves" value="1"<?php checked( ! empty( $bb_retour['valeurs']['reserves'] ) && ! $bb_succes ); ?>>
				<span>J'ai noté mes réserves sur le bon de livraison (indispensable pour la prise en charge par le transporteur).</span>
			</label>
			<?php
			bb_formulaire_case_accord( $bb_p . '-accord', "J'accepte que mes informations soient utilisées pour traiter ma réclamation.", $bb_retour, 'fo-accord-bloc--nu' );
			if ( function_exists( 'bb_turnstile_champ' ) ) {
				bb_turnstile_champ( 'reclamation' );
			}
			bb_formulaire_bouton( 'Envoyer ma réclamation', 'fo-envoyer--encre bb-hb' );
			bb_formulaire_resume( $bb_retour, 'fo-resume--apres' );
			?>
			<details class="fo-reclam__conditions">
				<summary>Conditions de retour et exceptions</summary>
				<p>Reprise possible si la palette ou le sac est endommagé ou non conforme, si le volume ou le produit diffère de la commande, ou si la marchandise est humide à cause d'un défaut de stockage avant livraison. Reprise sur le lieu de livraison par notre transporteur, sans frais si notre responsabilité est engagée. Remboursement sous 7 à 10 jours ouvrés sur le moyen de paiement d'origine.</p>
				<p>Pas de retour pour : commande acceptée sans réserve, stockage inapproprié après réception, produits entamés, mouillés ou contaminés, commandes sur mesure. Le bois étant un matériau vivant, les variations de teinte ou de texture ne sont pas un défaut.</p>
			</details>
		</div>
	</form>
</div>
