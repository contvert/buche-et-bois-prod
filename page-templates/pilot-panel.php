<?php
/**
 * Panel de pilotage d'une session — accès uniquement par lien signé.
 * Toute la logique (envoi, état, annulation) se fait en AJAX : la page ne se recharge jamais.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'DONOTCACHEPAGE' ) ) {
	define( 'DONOTCACHEPAGE', true );
}
nocache_headers();

$bb_pilot = function_exists( 'bb_pilot_panel_contexte' ) ? bb_pilot_panel_contexte() : null;
if ( empty( $bb_pilot['valide'] ) ) {
	wp_die( 'Ce lien de pilotage est invalide.', 'Lien invalide', array( 'response' => 403 ) );
}

$bb_session = (string) $bb_pilot['session'];
$bb_order   = $bb_pilot['order'];
$bb_order_id = (int) $bb_pilot['order_id'];
$bb_token   = (string) $bb_pilot['token'];
$bb_etat    = bb_pilot_etat( $bb_pilot );
$bb_script  = add_query_arg(
	'v',
	bb_version_fichier( 'js/pilot-panel.js' ),
	bb_asset( 'js/pilot-panel.js' )
);
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Panel de pilotage — Buche &amp; bois</title>
	<style>
		:root { --encre: #1e0f08; --creme: #f4ede3; --papier: #fffaf3; --peche: #f7c9a8; --orange: #f07a2a; --vert: #d8f3c8; --rouge: #d2232a; }
		*, *::before, *::after { box-sizing: border-box; }
		body { margin: 0; min-height: 100dvh; background: var(--creme); color: var(--encre); font-family: ui-sans-serif, system-ui, sans-serif; }
		.pp { width: min(760px, calc(100% - 32px)); margin: 48px auto; padding: clamp(24px, 4vw, 40px); background: var(--papier); border: 2px solid var(--encre); box-shadow: 8px 8px 0 var(--encre); }
		.pp__eyebrow { margin: 0 0 8px; font-family: ui-monospace, monospace; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
		h1 { margin: 0 0 16px; font-size: clamp(28px, 5vw, 44px); line-height: 1.05; }
		code { font-family: ui-monospace, monospace; font-size: .9em; overflow-wrap: anywhere; }
		.pp__meta { display: grid; gap: 4px; margin: 0 0 20px; padding: 16px; border: 2px solid var(--encre); background: var(--creme); }
		.pp__meta p { margin: 0; }
		.pp__etat { margin: 0 0 24px; padding: 14px 16px; border: 2px solid var(--encre); font-weight: 600; background: var(--creme); }
		.pp__etat[data-etat="attente"] { background: var(--peche); }
		.pp__etat[data-etat="consommee"] { background: var(--vert); }
		.pp__etat[data-etat="erreur"] { background: #f6c9c9; border-color: var(--rouge); }
		.pp__etat[data-etat="envoi"] { background: var(--creme); opacity: .8; }
		.pp__actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin: 0; }
		@media (max-width: 560px) { .pp__actions { grid-template-columns: minmax(0, 1fr); } }
		.pp__action { display: flex; flex-direction: column; gap: 8px; min-width: 0; }
		.pp__reglages { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
		.pp__ttl { display: flex; align-items: center; gap: 8px; font-family: ui-monospace, monospace; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
		.pp__ttl input { width: 86px; padding: 6px 8px; border: 2px solid var(--encre); background: var(--papier); color: var(--encre); font: inherit; font-size: 14px; font-weight: 700; text-align: right; }
		.pp__ttl input:focus-visible, .pp__instant input:focus-visible { outline: 3px solid var(--orange); outline-offset: 2px; }
		.pp__ttl input:disabled, .pp__instant input:disabled { opacity: .5; cursor: not-allowed; }
		.pp__instant { display: inline-flex; align-items: center; gap: 6px; font-family: ui-monospace, monospace; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; cursor: pointer; }
		.pp__instant input { width: 16px; height: 16px; margin: 0; accent-color: var(--orange); }
		.pp__btn { display: flex; flex-direction: column; gap: 4px; width: 100%; flex: 1; padding: 16px; border: 2px solid var(--encre); background: var(--papier); color: var(--encre); font: inherit; font-size: 17px; font-weight: 800; text-align: left; text-decoration: none; cursor: pointer; box-shadow: 4px 4px 0 var(--encre); transition: transform .12s ease, box-shadow .12s ease, background .12s ease; }
		.pp__btn:hover, .pp__btn:focus-visible { transform: translate(-2px, -2px); box-shadow: 6px 6px 0 var(--encre); background: var(--peche); }
		.pp__btn:active { transform: translate(2px, 2px); box-shadow: 2px 2px 0 var(--encre); }
		.pp__btn:disabled { opacity: .5; box-shadow: 2px 2px 0 var(--encre); transform: none; cursor: not-allowed; }
		.pp__btn.est-active { background: var(--peche); box-shadow: 6px 6px 0 var(--encre); }
		.pp__btn.est-active::after { content: "● en attente"; font-family: ui-monospace, monospace; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
		.pp__btn small { font-size: 12px; font-weight: 600; }
		.pp__pied { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin: 24px 0 0; }
		.pp__annuler { padding: 10px 14px; border: 2px solid var(--encre); background: var(--papier); color: var(--encre); font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; }
		.pp__annuler:hover, .pp__annuler:focus-visible { background: var(--rouge); color: var(--papier); }
		.pp__annuler[hidden] { display: none; }
		.pp__note { margin: 16px 0 0; font-size: 13px; line-height: 1.5; }
	</style>
</head>
<body>
<main
	class="pp"
	data-bb-pilot
	data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-session="<?php echo esc_attr( $bb_session ); ?>"
	data-token="<?php echo esc_attr( $bb_token ); ?>"
	data-order="<?php echo esc_attr( $bb_order_id > 0 ? (string) $bb_order_id : '' ); ?>"
>
	<p class="pp__eyebrow">Pilotage de session</p>
	<h1>Panel de redirection</h1>

	<div class="pp__meta">
		<p>Session : <code><?php echo esc_html( $bb_session ); ?></code></p>
		<?php if ( $bb_order instanceof WC_Order ) : ?>
			<p>Commande : <strong><?php echo esc_html( $bb_order->get_order_number() ); ?></strong> <span>#<?php echo esc_html( (string) $bb_order->get_id() ); ?></span></p>
		<?php else : ?>
			<p>Commande : <span>aucune commande liée à cette session</span></p>
		<?php endif; ?>
	</div>

	<p class="pp__etat" data-bb-etat data-etat="<?php echo esc_attr( $bb_etat['etat'] ); ?>" role="status" aria-live="polite">
		<?php if ( 'attente' === $bb_etat['etat'] && is_array( $bb_etat['courante'] ) ) : ?>
			Redirection « <?php echo esc_html( $bb_etat['courante']['label'] ); ?> » programmée. En attente du polling du client.
		<?php elseif ( 'consommee' === $bb_etat['etat'] && is_array( $bb_etat['courante'] ) ) : ?>
			Redirection « <?php echo esc_html( $bb_etat['courante']['label'] ); ?> » consommée par le client.
		<?php else : ?>
			Aucune redirection en attente. Choisissez l’étape à envoyer au client.
		<?php endif; ?>
	</p>

	<div class="pp__actions">
		<?php foreach ( $bb_etat['cibles'] as $bb_cible ) : ?>
			<?php
			$bb_actif = 'attente' === $bb_etat['etat']
				&& is_array( $bb_etat['courante'] )
				&& $bb_cible['cle'] === $bb_etat['courante']['cible'];
			?>
			<div class="pp__action">
				<button
					type="button"
					class="pp__btn<?php echo $bb_actif ? ' est-active' : ''; ?>"
					data-cible="<?php echo esc_attr( $bb_cible['cle'] ); ?>"
					data-label="<?php echo esc_attr( $bb_cible['label'] ); ?>"
					data-disponible="<?php echo $bb_cible['disponible'] ? '1' : '0'; ?>"
					<?php disabled( ! $bb_cible['disponible'] ); ?>
					aria-pressed="<?php echo $bb_actif ? 'true' : 'false'; ?>"
				>
					<?php echo esc_html( $bb_cible['label'] ); ?>
					<small><?php echo esc_html( $bb_cible['disponible'] ? $bb_cible['chemin'] : 'Commande introuvable' ); ?></small>
				</button>
				<div class="pp__reglages">
					<label class="pp__ttl">
						<span>TTL (s)</span>
						<input
							type="number"
							min="1"
							max="86400"
							step="1"
							inputmode="numeric"
							value="<?php echo esc_attr( (string) bb_pilot_ttl() ); ?>"
							data-bb-ttl="<?php echo esc_attr( $bb_cible['cle'] ); ?>"
							aria-label="TTL en secondes pour « <?php echo esc_attr( $bb_cible['label'] ); ?> »"
						>
					</label>
					<label class="pp__instant">
						<input
							type="checkbox"
							data-bb-instantane="<?php echo esc_attr( $bb_cible['cle'] ); ?>"
						>
						<span>Instantané</span>
					</label>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="pp__pied">
		<button type="button" class="pp__annuler" data-bb-annuler hidden>Annuler la redirection</button>
	</div>

	<p class="pp__note">Chaque formulaire du tunnel (paiement, code SMS) renvoie le client sur <code>/chargement-paiement/</code> : c’est la seule page qui interroge le panel et applique la redirection choisie.</p>

	<script type="application/json" data-bb-pilot-state><?php echo wp_json_encode( $bb_etat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
	<script type="module" src="<?php echo esc_url( $bb_script ); ?>"></script>
</main>
</body>
</html>
