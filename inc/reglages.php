<?php
/**
 * Réglages du site (Réglages › Buche & bois), via l'API Settings de WordPress.
 *
 * Phase 2 : dates de l'offre de Noël (compte à rebours de l'accueil).
 * Les phases suivantes ajoutent leurs réglages ici (veillée, seuils des marques forestières…).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** Nom de l'option qui regroupe les réglages. */
const BB_OPTION_REGLAGES = 'bb_reglages';

/**
 * Valeurs par défaut (offre de Noël de la maquette : 20 décembre, 23 h 59, heure de Paris).
 */
function bb_reglages_defaut(): array {
	return array(
		'noel_actif'      => true,
		'noel_fin'        => '2026-12-20T23:59',
		'noel_masquer'    => true,
		'veillee_active'  => true,
		'veillee_systeme' => false,
		'entree_active'   => true,
		'seuil_stock'          => 5,
		'nouveau_jours'        => 30,
		'turnstile_site_key'    => '',
		'turnstile_secret_key'  => '',
		'analytics_fournisseur' => '',
		'analytics_id'          => '',
		'analytics_url'         => '',
		'avis_google_url'       => '',
	);
}

/**
 * Lit un réglage.
 *
 * @return mixed
 */
function bb_reglage( string $cle ) {
	$valeurs = wp_parse_args( (array) get_option( BB_OPTION_REGLAGES, array() ), bb_reglages_defaut() );
	return $valeurs[ $cle ] ?? null;
}

/**
 * Fin de l'offre de Noël, horodatage Unix (heure de Paris).
 */
function bb_noel_fin(): int {
	try {
		$date = new DateTimeImmutable( (string) bb_reglage( 'noel_fin' ) . ':59', new DateTimeZone( 'Europe/Paris' ) );
		return $date->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/**
 * La diapositive de Noël est-elle affichée ? (active, et pas encore passée si « masquer après » est coché).
 */
function bb_noel_visible(): bool {
	if ( ! bb_reglage( 'noel_actif' ) ) {
		return false;
	}
	return ! ( bb_reglage( 'noel_masquer' ) && time() > bb_noel_fin() );
}

/**
 * Nettoie les réglages envoyés par le formulaire.
 */
function bb_reglages_nettoyer( $brut ): array {
	$brut   = is_array( $brut ) ? $brut : array();
	$sortie = bb_reglages_defaut();
	$sortie['noel_actif']      = ! empty( $brut['noel_actif'] );
	$sortie['noel_masquer']    = ! empty( $brut['noel_masquer'] );
	$sortie['veillee_active']  = ! empty( $brut['veillee_active'] );
	$sortie['veillee_systeme'] = ! empty( $brut['veillee_systeme'] );
	$sortie['entree_active']   = ! empty( $brut['entree_active'] );
	$sortie['seuil_stock']     = max( 0, min( 999, (int) ( $brut['seuil_stock'] ?? $sortie['seuil_stock'] ) ) );
	$sortie['nouveau_jours']   = max( 0, min( 365, (int) ( $brut['nouveau_jours'] ?? $sortie['nouveau_jours'] ) ) );

	$precedents                   = (array) get_option( BB_OPTION_REGLAGES, array() );
	$site_key                     = preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( (string) ( $brut['turnstile_site_key'] ?? '' ) ) );
	$sortie['turnstile_site_key'] = substr( (string) $site_key, 0, 100 );

	$secret_brut = preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( (string) ( $brut['turnstile_secret_key'] ?? '' ) ) );
	$secret_brut = substr( (string) $secret_brut, 0, 120 );
	if ( ! empty( $brut['turnstile_effacer_secret'] ) ) {
		$sortie['turnstile_secret_key'] = '';
	} elseif ( '' !== $secret_brut ) {
		$sortie['turnstile_secret_key'] = $secret_brut;
	} else {
		$sortie['turnstile_secret_key'] = (string) ( $precedents['turnstile_secret_key'] ?? '' );
	}
	$fournisseur                      = sanitize_key( (string) ( $brut['analytics_fournisseur'] ?? '' ) );
	$sortie['analytics_fournisseur']  = in_array( $fournisseur, array( '', 'plausible', 'umami', 'matomo', 'ga4' ), true ) ? $fournisseur : '';
	$ana_id                           = preg_replace( '/[^A-Za-z0-9.\-_]/', '', sanitize_text_field( (string) ( $brut['analytics_id'] ?? '' ) ) );
	$sortie['analytics_id']           = substr( (string) $ana_id, 0, 120 );
	$ana_url                          = esc_url_raw( trim( (string) ( $brut['analytics_url'] ?? '' ) ), array( 'https' ) );
	$sortie['analytics_url']          = ( '' !== $ana_url && 0 === strpos( strtolower( $ana_url ), 'https://' ) ) ? $ana_url : '';
	$avis_url                         = esc_url_raw( trim( (string) ( $brut['avis_google_url'] ?? '' ) ), array( 'https' ) );
	$sortie['avis_google_url']        = ( '' !== $avis_url && 0 === strpos( strtolower( $avis_url ), 'https://' ) ) ? $avis_url : '';

	$fin                              = sanitize_text_field( (string) ( $brut['noel_fin'] ?? '' ) );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fin ) ) {
		$sortie['noel_fin'] = $fin;
	} else {
		add_settings_error( BB_OPTION_REGLAGES, 'bb_noel_fin', 'Date de fin de l’offre de Noël invalide : valeur précédente conservée.' );
		$sortie['noel_fin'] = (string) bb_reglage( 'noel_fin' );
	}
	return $sortie;
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'bb_reglages',
			BB_OPTION_REGLAGES,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'bb_reglages_nettoyer',
				'default'           => bb_reglages_defaut(),
			)
		);

		add_settings_section( 'bb_noel', 'Offre de Noël (carrousel de l’accueil)', static function () {
			echo '<p>Compte à rebours de la première diapositive. Heure de Paris.</p>';
		}, 'bb_reglages' );

		add_settings_field( 'noel_actif', 'Afficher l’offre', static function () {
			printf( '<label><input type="checkbox" name="%s[noel_actif]" value="1"%s> Diapositive « Restez au chaud pendant le réveillon »</label>', esc_attr( BB_OPTION_REGLAGES ), checked( bb_reglage( 'noel_actif' ), true, false ) );
		}, 'bb_reglages', 'bb_noel' );

		add_settings_field( 'noel_fin', 'Fin de l’offre', static function () {
			printf( '<input type="datetime-local" name="%s[noel_fin]" value="%s" required> <span class="description">ex. 20 décembre, 23 h 59</span>', esc_attr( BB_OPTION_REGLAGES ), esc_attr( (string) bb_reglage( 'noel_fin' ) ) );
		}, 'bb_reglages', 'bb_noel' );

		add_settings_field( 'noel_masquer', 'Après la date', static function () {
			printf( '<label><input type="checkbox" name="%s[noel_masquer]" value="1"%s> Retirer automatiquement la diapositive une fois l’offre terminée</label>', esc_attr( BB_OPTION_REGLAGES ), checked( bb_reglage( 'noel_masquer' ), true, false ) );
		}, 'bb_reglages', 'bb_noel' );

		add_settings_section( 'bb_identite', 'Identité : veillée et marques forestières', static function () {
			echo '<p>Ambiance soir (« la veillée ») et seuils d’affichage automatique des marques forestières sur les fiches et cartes produits.</p>';
		}, 'bb_reglages' );

		add_settings_field( 'veillee_active', 'La veillée (19 h – 7 h)', static function () {
			printf( '<label><input type="checkbox" name="%s[veillee_active]" value="1"%s> Activer le thème soir entre 19 h et 7 h (heure locale du visiteur)</label>', esc_attr( BB_OPTION_REGLAGES ), checked( bb_reglage( 'veillee_active' ), true, false ) );
		}, 'bb_reglages', 'bb_identite' );

		add_settings_field( 'veillee_systeme', 'Préférence système', static function () {
			printf( '<label><input type="checkbox" name="%s[veillee_systeme]" value="1"%s> Activer aussi la veillée si l’appareil demande un thème sombre (prefers-color-scheme)</label>', esc_attr( BB_OPTION_REGLAGES ), checked( bb_reglage( 'veillee_systeme' ), true, false ) );
		}, 'bb_reglages', 'bb_identite' );

		add_settings_field( 'entree_active', 'Vitre givrée à l’entrée', static function () {
			printf( '<label><input type="checkbox" name="%s[entree_active]" value="1"%s> Afficher le calque d’entrée « vitre givrée » lors de la première visite sur l’accueil</label>', esc_attr( BB_OPTION_REGLAGES ), checked( bb_reglage( 'entree_active' ), true, false ) );
		}, 'bb_reglages', 'bb_identite' );

		add_settings_field( 'seuil_stock', 'Seuil « Dernières palettes »', static function () {
			printf( '<input type="number" min="0" max="999" name="%s[seuil_stock]" value="%d" class="small-text"> <span class="description">Afficher la marque croix quand le stock suivi descend à ce seuil ou en dessous (0 = désactivé).</span>', esc_attr( BB_OPTION_REGLAGES ), (int) bb_reglage( 'seuil_stock' ) );
		}, 'bb_reglages', 'bb_identite' );

		add_settings_field( 'nouveau_jours', 'Durée « Nouveau » (jours)', static function () {
			printf( '<input type="number" min="0" max="365" name="%s[nouveau_jours]" value="%d" class="small-text"> <span class="description">Nombre de jours après publication pendant lesquels le produit porte la marque double trait (0 = désactivé).</span>', esc_attr( BB_OPTION_REGLAGES ), (int) bb_reglage( 'nouveau_jours' ) );
		}, 'bb_reglages', 'bb_identite' );

		add_settings_section( 'bb_turnstile', 'Protection anti-bot · Cloudflare Turnstile', static function () {
			$actif = function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif();
			$cste  = function_exists( 'bb_turnstile_depuis_constantes' ) && bb_turnstile_depuis_constantes();
			$etat  = $actif
				? '<span style="color:#0a7f2e;font-weight:600">Actif</span>' . ( $cste ? ' (configuré via <code>wp-config.php</code>)' : ' (formulaires protégés)' )
				: '<span style="color:#8a4f00;font-weight:600">Inactif</span> — renseignez les deux clés ci-dessous pour activer Turnstile sur les formulaires.';
			echo '<p>État : ' . wp_kses_post( $etat ) . ' Obtenez vos clés sur Cloudflare Turnstile (domaine <code>buche-et-bois.fr</code>).</p>';
		}, 'bb_reglages' );

		add_settings_field( 'turnstile_site_key', 'Clé du site (Site Key)', static function () {
			printf( '<input type="text" name="%s[turnstile_site_key]" value="%s" class="regular-text code" autocomplete="off" placeholder="0x4AAAAAAA...">', esc_attr( BB_OPTION_REGLAGES ), esc_attr( (string) bb_reglage( 'turnstile_site_key' ) ) );
		}, 'bb_reglages', 'bb_turnstile' );

		add_settings_field( 'turnstile_secret_key', 'Clé secrète (Secret Key)', static function () {
			$deja = '' !== (string) bb_reglage( 'turnstile_secret_key' );
			printf(
				'<input type="password" name="%1$s[turnstile_secret_key]" value="" class="regular-text code" autocomplete="new-password" placeholder="%2$s"> <label style="margin-left:8px"><input type="checkbox" name="%1$s[turnstile_effacer_secret]" value="1"> Effacer la clé enregistrée</label><p class="description">%3$s</p>',
				esc_attr( BB_OPTION_REGLAGES ),
				esc_attr( $deja ? '•••••••••••••••• (inchangée si laissée vide)' : '0x4AAAAAAA...' ),
				esc_html( $deja ? 'Une clé secrète est déjà enregistrée. Laissez vide pour la conserver.' : 'La clé secrète n’est jamais réaffichée dans le code HTML.' )
			);
		}, 'bb_reglages', 'bb_turnstile' );

		add_settings_section( 'bb_analytics', 'Mesure d’audience (conforme RGPD / CNIL)', static function () {
			$cfg = function_exists( 'bb_analytics_config' ) ? bb_analytics_config() : array( 'actif' => false );
			$msg = ! empty( $cfg['actif'] )
				? '<span style="color:#0a7f2e;font-weight:600">Actif</span> (' . esc_html( strtoupper( $cfg['fournisseur'] ) ) . ')'
				: '<span style="color:#646970;font-weight:600">Désactivé</span> — aucun script d’audience tiers chargé.';
			echo '<p>État : ' . wp_kses_post( $msg ) . ' Les outils à cookies (GA4, Matomo) attendent automatiquement l’accord du bandeau cookies.</p>';
		}, 'bb_reglages' );

		add_settings_field( 'analytics_fournisseur', 'Outil d’audience', static function () {
			$actuel = (string) bb_reglage( 'analytics_fournisseur' );
			$choix  = array(
				''          => 'Désactivé',
				'plausible' => 'Plausible (sans cookies)',
				'umami'     => 'Umami (sans cookies)',
				'matomo'    => 'Matomo (avec consentement cookies)',
				'ga4'       => 'Google Analytics 4 (avec consentement cookies)',
			);
			printf( '<select name="%s[analytics_fournisseur]">', esc_attr( BB_OPTION_REGLAGES ) );
			foreach ( $choix as $val => $lib ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $val ), selected( $actuel, $val, false ), esc_html( $lib ) );
			}
			echo '</select>';
		}, 'bb_reglages', 'bb_analytics' );

		add_settings_field( 'analytics_id', 'Identifiant / Domaine', static function () {
			printf(
				'<input type="text" name="%s[analytics_id]" value="%s" class="regular-text code" placeholder="buche-et-bois.fr, UUID Umami, ID site Matomo ou G-XXXXXXXXXX">',
				esc_attr( BB_OPTION_REGLAGES ),
				esc_attr( (string) bb_reglage( 'analytics_id' ) )
			);
		}, 'bb_reglages', 'bb_analytics' );

		add_settings_field( 'analytics_url', 'URL HTTPS du script / instance', static function () {
			printf(
				'<input type="url" name="%s[analytics_url]" value="%s" class="regular-text code" placeholder="https://cloud.umami.is/script.js ou https://stats.buche-et-bois.fr/"> <p class="description">Obligatoire pour Umami et Matomo ; facultatif pour Plausible (auto-hébergé) ; ignoré pour GA4.</p>',
				esc_attr( BB_OPTION_REGLAGES ),
				esc_attr( (string) bb_reglage( 'analytics_url' ) )
			);
		}, 'bb_reglages', 'bb_analytics' );

		add_settings_section( 'bb_avis', 'Avis clients post-livraison', static function () {
			echo '<p>Lien ajouté automatiquement dans l’e-mail envoyé lorsque la commande passe au statut « Livrée ».</p>';
		}, 'bb_reglages' );

		add_settings_field( 'avis_google_url', 'Lien d’avis Google', static function () {
			printf(
				'<input type="url" name="%s[avis_google_url]" value="%s" class="large-text code" placeholder="https://g.page/r/.../review"> <p class="description">Facultatif : si vide, seul le lien vers les avis produits du site est affiché.</p>',
				esc_attr( BB_OPTION_REGLAGES ),
				esc_attr( (string) bb_reglage( 'avis_google_url' ) )
			);
		}, 'bb_reglages', 'bb_avis' );
	}
);

add_action(
	'admin_menu',
	static function () {
		add_options_page(
			'Réglages Buche & bois',
			'Buche & bois',
			'manage_options',
			'bb-reglages',
			static function () {
				if ( ! current_user_can( 'manage_options' ) ) {
					return;
				}
				$stripe_reg   = (array) get_option( 'woocommerce_stripe_settings', array() );
				$stripe_actif = ( $stripe_reg['enabled'] ?? '' ) === 'yes';
				$stripe_test  = ( $stripe_reg['testmode'] ?? '' ) === 'yes';
				$bacs_reg     = (array) get_option( 'woocommerce_bacs_settings', array() );
				$bacs_comptes = (array) get_option( 'woocommerce_bacs_accounts', array() );
				$iban_ok      = false;
				foreach ( $bacs_comptes as $c ) {
					if ( is_array( $c ) && '' !== trim( (string) ( $c['iban'] ?? $c['account_number'] ?? '' ) ) ) {
						$iban_ok = true;
						break;
					}
				}
				$turnstile_ok = function_exists( 'bb_turnstile_actif' ) && bb_turnstile_actif();
				$ana_cfg      = function_exists( 'bb_analytics_config' ) ? bb_analytics_config() : array( 'actif' => false );
				$coupons_ok   = function_exists( 'wc_coupons_enabled' ) && wc_coupons_enabled();
				$avis_ok      = '' !== trim( (string) bb_reglage( 'avis_google_url' ) );
				$badge        = static fn( bool $ok, string $oui, string $non ) => sprintf(
					'<span style="display:inline-block;padding:2px 8px;border-radius:3px;font-weight:600;background:%s;color:%s;">%s</span>',
					$ok ? '#e6f4ea' : '#fef3c7',
					$ok ? '#0a7f2e' : '#8a4f00',
					esc_html( $ok ? $oui : $non )
				);

				echo '<div class="wrap"><h1>Réglages Buche &amp; bois</h1>';
				echo '<div class="card" style="max-width:860px;margin:16px 0 24px;padding:16px 20px;">';
				echo '<h2 style="margin-top:0">État de mise en production</h2>';
				echo '<table class="widefat striped" style="border:0;"><tbody>';
				echo '<tr><td><strong>Paiement Carte (Stripe)</strong></td><td>' . wp_kses_post( $badge( $stripe_actif && ! $stripe_test, 'Actif en production', $stripe_actif ? 'Actif en MODE TEST' : 'Désactivé' ) ) . '</td></tr>';
				echo '<tr><td><strong>Virement bancaire (IBAN SEPA)</strong></td><td>' . wp_kses_post( $badge( ( $bacs_reg['enabled'] ?? '' ) === 'yes' && $iban_ok, 'IBAN configuré', 'IBAN manquant dans WooCommerce › Paiements' ) ) . '</td></tr>';
				echo '<tr><td><strong>Protection anti-bot (Turnstile)</strong></td><td>' . wp_kses_post( $badge( $turnstile_ok, 'Actif', 'Inactif' ) ) . '</td></tr>';
				echo '<tr><td><strong>Mesure d’audience (RGPD)</strong></td><td>' . wp_kses_post( $badge( ! empty( $ana_cfg['actif'] ), 'Configuré (' . strtoupper( (string) ( $ana_cfg['fournisseur'] ?? '' ) ) . ')', 'Non configuré' ) ) . '</td></tr>';
				echo '<tr><td><strong>Codes promo (WooCommerce)</strong></td><td>' . wp_kses_post( $badge( $coupons_ok, 'Activés dans le tunnel', 'Désactivés dans WooCommerce › Réglages' ) ) . '</td></tr>';
				echo '<tr><td><strong>Lien avis Google post-livraison</strong></td><td>' . wp_kses_post( $badge( $avis_ok, 'Renseigné', 'Non renseigné (lien produit uniquement)' ) ) . '</td></tr>';
				echo '</tbody></table></div>';
				echo '<form action="options.php" method="post">';
				settings_fields( 'bb_reglages' );
				do_settings_sections( 'bb_reglages' );
				submit_button();
				echo '</form></div>';
			}
		);
	}
);
