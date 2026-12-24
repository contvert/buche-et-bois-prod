<?php
/**
 * Livraison : calculateur « Combien coûte ma livraison ? ».
 *
 * Rendu serveur complet (formulaire GET, utilisable sans JavaScript), puis recalcul instantané
 * par assets/js/livraison-page.js avec le calcul partagé (assets/js/lib/livraison.js).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_etat    = bb_livraison_page_etat();
$bb_calc    = bb_livraison_page_calcul( $bb_etat );
$bb_res     = bb_livraison_page_resultat( $bb_etat, $bb_calc );
$bb_options = bb_livraison_page_options();
$bb_zones   = bb_livraison_page_zones();
$bb_n       = (int) $bb_etat['palettes'];
$bb_fr      = 'FR' === $bb_etat['pays'];
$bb_tarifs  = array();
foreach ( $bb_zones as $bb_num => $bb_z ) {
	$bb_tarifs[ $bb_num ] = array(
		'n'    => $bb_z['n'],
		'name' => $bb_z['name'],
	);
}
?>
<section id="calcul" class="lv-sec">
	<div class="lv-calc-sec">
		<div class="lv-calc-sec__txt">
			<h2 class="bb-h2 bb-rv">Combien coûte<br>ma livraison ?</h2>
			<p>Votre code postal et votre nombre de palettes suffisent. Les sacs et colis ajoutés à une palette voyagent sans frais.</p>
		</div>
		<form class="lv-calc" method="get" action="<?php echo esc_url( bb_url( 'livraison', 'calcul' ) ); ?>" data-lv-calc>
			<div class="lv-calc__champs">
				<label class="lv-fld" for="lv-pays">Pays
					<select id="lv-pays" name="pays" data-lv-pays>
						<option value="FR"<?php selected( $bb_fr ); ?>>France métropolitaine</option>
						<option value="BE"<?php selected( ! $bb_fr ); ?>>Belgique</option>
					</select>
				</label>
				<label class="lv-fld" for="lv-cp" data-lv-cp-bloc<?php echo $bb_fr ? '' : ' hidden'; ?>>Code postal
					<input id="lv-cp" name="cp" type="text" inputmode="numeric" maxlength="5" autocomplete="postal-code" placeholder="Ex. 71700" value="<?php echo esc_attr( $bb_etat['cp'] ); ?>" class="lv-fld__cp" data-lv-cp>
				</label>
				<div class="lv-fld" role="group" aria-labelledby="lv-pal-l">
					<span id="lv-pal-l">Palettes</span>
					<select name="palettes" aria-labelledby="lv-pal-l" class="lv-fld__pal" data-lv-pal-select>
						<?php for ( $bb_i = 0; $bb_i <= BB_LIVRAISON_PAGE_MAX; $bb_i++ ) : ?>
							<option value="<?php echo (int) $bb_i; ?>"<?php selected( $bb_n, $bb_i ); ?>><?php echo esc_html( bb_livraison_page_palettes_libelle( $bb_i ) ); ?></option>
						<?php endfor; ?>
					</select>
					<div class="lv-compteur" data-lv-compteur hidden>
						<button type="button" aria-label="Une palette de moins" data-lv-moins>−</button>
						<output aria-live="polite" data-lv-pal><?php echo esc_html( bb_livraison_page_palettes_libelle( $bb_n ) ); ?></output>
						<button type="button" aria-label="Une palette de plus" data-lv-plus>+</button>
					</div>
				</div>
			</div>
			<fieldset class="lv-calc__options">
				<legend class="lv-calc__k">Options</legend>
				<?php foreach ( $bb_options as $bb_cle => $bb_o ) : ?>
					<?php $bb_off = ! $bb_calc['dispo'][ $bb_cle ]; ?>
					<label class="lv-opt<?php echo $bb_off ? ' est-indisponible' : ''; ?>" data-lv-opt="<?php echo esc_attr( $bb_cle ); ?>">
						<input type="checkbox" name="<?php echo esc_attr( $bb_cle ); ?>" value="1"<?php checked( $bb_calc['retenus'][ $bb_cle ] ); ?><?php disabled( $bb_off ); ?>>
						<span><strong><?php echo esc_html( $bb_o['t'] ); ?></strong> · <?php echo esc_html( $bb_o['p'] ); ?><span class="lv-opt__d"><?php echo esc_html( $bb_o['d'] ); ?><?php if ( 'confort' === $bb_cle ) : ?><span class="lv-opt__pourquoi" data-lv-pourquoi<?php echo $bb_off ? '' : ' hidden'; ?>> Disponible avec au moins une palette.</span><?php endif; ?></span></span>
					</label>
				<?php endforeach; ?>
				<button type="submit" class="lv-calc__envoyer" data-lv-envoyer>Calculer</button>
			</fieldset>
			<div class="lv-calc__res" aria-live="polite" data-lv-res data-lv-frais="<?php echo null === $bb_res['frais'] ? '' : esc_attr( (string) $bb_res['frais'] ); ?>">
				<?php if ( ! $bb_res['ok'] && $bb_res['refus'] ) : ?>
					<p class="lv-calc__refus bb-givre"><?php echo esc_html( $bb_res['refus'] ); ?></p>
				<?php elseif ( ! $bb_res['ok'] ) : ?>
					<p class="lv-calc__hint">Saisissez votre code postal pour voir votre prix de livraison.</p>
				<?php else : ?>
					<div class="lv-calc__ok">
						<div>
							<span class="lv-calc__zone"><?php echo esc_html( $bb_res['zone'] ); ?></span>
							<div class="lv-calc__delai">Délai de la zone : <strong><?php echo esc_html( $bb_res['delai'] ); ?></strong></div>
							<div class="lv-calc__detail"><?php echo esc_html( $bb_res['detail'] ); ?></div>
						</div>
						<div class="lv-calc__tot">
							<strong class="<?php echo $bb_res['offerte'] ? 'est-offerte' : ''; ?>"><?php echo esc_html( $bb_res['total'] ); ?></strong>
							<span><?php echo esc_html( $bb_res['sous'] ); ?></span>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</form>
	</div>
	<script type="application/json" data-lv-zones><?php echo wp_json_encode( $bb_tarifs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
</section>
