<?php
/**
 * Encadré virement SEPA + popup coordonnées bancaires, référence et envoi de justificatif.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_commande = $args['commande'] ?? null;
if ( ! $bb_commande instanceof WC_Order || ! function_exists( 'bb_virement_est_eligible' ) || ! bb_virement_est_eligible( $bb_commande ) ) {
	return;
}

$bb_vir       = bb_virement_infos( $bb_commande );
$bb_auto_open = ! empty( $args['auto_open'] ) && ! $bb_vir['paye'] && '' === $bb_vir['preuve_le'];
$bb_titre_id  = 'bb-vir-titre-' . $bb_vir['order_id'];
$bb_file_id   = 'bb-vir-fichier-' . $bb_vir['order_id'];
$bb_note_id   = 'bb-vir-note-' . $bb_vir['order_id'];
?>
<section class="bb-vir-carte" aria-label="Paiement par virement bancaire">
	<div class="bb-vir-carte__tete">
		<span class="bb-label">Virement SEPA</span>
		<strong class="bb-vir-carte__ref">Référence : <span class="tu-mono"><?php echo esc_html( $bb_vir['reference'] ); ?></span> · <?php echo esc_html( $bb_vir['montant_affiche'] ); ?></strong>
	</div>
	<p class="bb-vir-carte__texte"><?php echo esc_html( $bb_vir['instructions'] ); ?></p>
	<p class="bb-vir-statut" data-bb-virement-statut<?php echo $bb_vir['preuve_le'] ? '' : ' hidden'; ?>>
		<?php
		if ( $bb_vir['preuve_le'] ) {
			echo esc_html( 'Justificatif transmis le ' . $bb_vir['preuve_le'] . '.' );
		}
		?>
	</p>
	<div class="bb-vir-carte__actions">
		<button type="button" class="bb-hb bb-vir-ouvrir" data-bb-virement-ouvrir>
			<?php echo esc_html( $bb_vir['preuve_le'] ? 'Voir les coordonnées bancaires' : 'Coordonnées bancaires & justificatif' ); ?>
		</button>
	</div>
</section>

<dialog class="bb-vir-modal" aria-labelledby="<?php echo esc_attr( $bb_titre_id ); ?>" data-bb-virement-modal data-auto-open="<?php echo $bb_auto_open ? '1' : '0'; ?>">
	<div class="bb-vir-modal__boite">
		<header class="bb-vir-modal__tete">
			<div>
				<span class="bb-label">Paiement par virement SEPA</span>
				<h2 id="<?php echo esc_attr( $bb_titre_id ); ?>">Finaliser votre virement</h2>
			</div>
			<button type="button" class="bb-vir-fermer-x" data-bb-virement-fermer aria-label="Fermer la fenêtre">&times;</button>
		</header>

		<div class="bb-vir-modal__corps">
			<div class="bb-vir-duo">
				<div class="bb-vir-ref">
					<span class="bb-label">Référence obligatoire (motif du virement)</span>
					<div class="bb-vir-copie-ligne">
						<strong class="bb-vir-valeur-forte tu-mono" data-bb-virement-ref><?php echo esc_html( $bb_vir['reference'] ); ?></strong>
						<button type="button" class="bb-vir-copier" data-bb-copier="<?php echo esc_attr( $bb_vir['reference'] ); ?>">Copier</button>
					</div>
					<small>Indiquez exactement ce code dans le libellé de votre virement.</small>
				</div>
				<div class="bb-vir-ref">
					<span class="bb-label">Montant exact à virer</span>
					<div class="bb-vir-copie-ligne">
						<strong class="bb-vir-valeur-forte"><?php echo esc_html( $bb_vir['montant_affiche'] ); ?></strong>
						<button type="button" class="bb-vir-copier" data-bb-copier="<?php echo esc_attr( $bb_vir['montant_copie'] ); ?>">Copier</button>
					</div>
					<small>Toutes taxes et livraison comprises.</small>
				</div>
			</div>

			<div class="bb-vir-bloc">
				<h3 class="bb-vir-st">Coordonnées bancaires (RIB / IBAN)</h3>
				<?php foreach ( $bb_vir['comptes'] as $bb_cpt ) : ?>
					<dl class="bb-vir-ribs">
						<div class="bb-vir-rib-ligne">
							<dt>Titulaire</dt>
							<dd><?php echo esc_html( $bb_cpt['nom'] ); ?></dd>
						</div>
						<?php if ( '' !== $bb_cpt['banque'] ) : ?>
							<div class="bb-vir-rib-ligne">
								<dt>Banque</dt>
								<dd><?php echo esc_html( $bb_cpt['banque'] ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="bb-vir-rib-ligne">
							<dt>IBAN</dt>
							<dd class="bb-vir-copie-ligne">
								<span class="tu-mono"><?php echo esc_html( $bb_cpt['iban'] ); ?></span>
								<?php if ( false === strpos( $bb_cpt['iban'], '[' ) ) : ?>
									<button type="button" class="bb-vir-copier" data-bb-copier="<?php echo esc_attr( $bb_cpt['iban'] ); ?>">Copier</button>
								<?php endif; ?>
							</dd>
						</div>
						<div class="bb-vir-rib-ligne">
							<dt>BIC</dt>
							<dd class="bb-vir-copie-ligne">
								<span class="tu-mono"><?php echo esc_html( $bb_cpt['bic'] ); ?></span>
								<?php if ( false === strpos( $bb_cpt['bic'], '[' ) ) : ?>
									<button type="button" class="bb-vir-copier" data-bb-copier="<?php echo esc_attr( $bb_cpt['bic'] ); ?>">Copier</button>
								<?php endif; ?>
							</dd>
						</div>
					</dl>
				<?php endforeach; ?>
				<?php if ( ! $bb_vir['configure'] ) : ?>
					<p class="bb-vir-note-config">Coordonnées IBAN / BIC en cours de paramétrage — vous les recevez également par e-mail après validation.</p>
				<?php endif; ?>
			</div>

			<div class="bb-vir-bloc">
				<h3 class="bb-vir-st">Instructions</h3>
				<ol class="bb-vir-etapes">
					<li>Effectuez votre virement SEPA avec le motif <strong class="tu-mono"><?php echo esc_html( $bb_vir['reference'] ); ?></strong>.</li>
					<li>Joignez ci-dessous une capture d’écran ou le récépissé PDF de votre banque pour accélérer le traitement.</li>
					<li>Votre commande part en préparation dès validation de la réception (24 à 48 h ouvrées).</li>
				</ol>
			</div>

			<?php if ( ! $bb_vir['paye'] ) : ?>
				<div class="bb-vir-bloc bb-vir-bloc--preuve">
					<h3 class="bb-vir-st">Confirmer mon virement (capture d’écran / justificatif)</h3>
					<p class="bb-vir-ok" role="status" data-bb-virement-ok<?php echo $bb_vir['preuve_le'] ? '' : ' hidden'; ?>>
						<?php
						if ( $bb_vir['preuve_le'] ) {
							echo esc_html( 'Justificatif déjà transmis le ' . $bb_vir['preuve_le'] . '. Vous pouvez en envoyer un nouveau ci-dessous si besoin.' );
						}
						?>
					</p>
					<form class="bb-vir-form" data-bb-virement-form novalidate>
						<input type="hidden" name="order_id" value="<?php echo (int) $bb_vir['order_id']; ?>">
						<input type="hidden" name="order_key" value="<?php echo esc_attr( $bb_vir['order_key'] ); ?>">

						<div class="bb-vir-champ">
							<label for="<?php echo esc_attr( $bb_file_id ); ?>">Capture d’écran ou récépissé PDF (JPG, PNG, WebP, PDF · 5 Mo max.)</label>
							<input id="<?php echo esc_attr( $bb_file_id ); ?>" class="bb-vir-fichier" type="file" name="preuve" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required data-bb-virement-fichier>
							<span class="bb-vir-fichier-nom" data-bb-virement-nom hidden></span>
						</div>

						<div class="bb-vir-champ">
							<label for="<?php echo esc_attr( $bb_note_id ); ?>">Précision facultative (banque émettrice, date d’exécution…)</label>
							<input id="<?php echo esc_attr( $bb_note_id ); ?>" class="bb-vir-input" type="text" name="note" maxlength="500" placeholder="Ex. Virement effectué aujourd’hui depuis mon compte">
						</div>

						<div class="bb-givre bb-vir-err" role="alert" data-bb-virement-err hidden></div>

						<div class="bb-vir-form__actions">
							<button type="submit" class="bb-hb bb-vir-submit" data-bb-virement-submit>Envoyer mon justificatif</button>
							<button type="button" class="bb-vir-fermer-btn" data-bb-virement-fermer>Fermer et continuer</button>
						</div>
					</form>
				</div>
			<?php else : ?>
				<div class="bb-vir-form__actions">
					<button type="button" class="bb-vir-fermer-btn" data-bb-virement-fermer>Fermer</button>
				</div>
			<?php endif; ?>

			<p class="bb-sr" aria-live="polite" data-bb-virement-annonce></p>
		</div>
	</div>
</dialog>
