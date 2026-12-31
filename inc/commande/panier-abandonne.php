<?php
/**
 * Relance de paniers abandonnés : capture discrète dès l'étape 2 de /commande/,
 * reprise magique du panier (?bb_reprise=<token>), désinscription (?bb_desabo=<token>),
 * rappels automatiques H+2 et J+1 via WP-Cron, purge RGPD 30 jours et écran admin.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nom de la table SQL des paniers abandonnés.
 */
function bb_pa_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'bb_paniers_abandonnes';
}

/**
 * Création unique de la table SQL via dbDelta.
 */
add_action(
	'init',
	static function () {
		if ( '1' === get_option( 'bb_pa_db_v1' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = bb_pa_table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token char(32) NOT NULL,
			email varchar(190) NOT NULL,
			prenom varchar(120) NOT NULL DEFAULT '',
			telephone varchar(60) NOT NULL DEFAULT '',
			cp varchar(20) NOT NULL DEFAULT '',
			cart_json longtext NOT NULL,
			total decimal(10,2) NOT NULL DEFAULT 0.00,
			nb_articles int(11) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'open',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			reminder_1_at datetime NULL DEFAULT NULL,
			reminder_2_at datetime NULL DEFAULT NULL,
			recovered_order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY email (email),
			KEY status (status)
		) {$charset};";
		dbDelta( $sql );
		update_option( 'bb_pa_db_v1', '1' );
	},
	5
);

/* Intervalle WP-Cron 15 minutes. */
add_filter(
	'cron_schedules',
	static function ( array $schedules ): array {
		if ( ! isset( $schedules['bb_15min'] ) ) {
			$schedules['bb_15min'] = array(
				'interval' => 900,
				'display'  => 'Toutes les 15 minutes (Buche & bois)',
			);
		}
		return $schedules;
	}
);

add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'bb_paniers_abandonnes_cron' ) ) {
			wp_schedule_event( time() + 300, 'bb_15min', 'bb_paniers_abandonnes_cron' );
		}
	},
	30
);

/**
 * Construit le contenu HTML du rappel de panier abandonné.
 *
 * @param object $row Ligne SQL.
 * @param int    $num Numéro du rappel (1 ou 2).
 */
function bb_pa_envoyer_rappel( object $row, int $num ): bool {
	if ( ! is_email( $row->email ) || ! function_exists( 'bb_email_envoyer' ) ) {
		return false;
	}
	$items = json_decode( (string) $row->cart_json, true );
	if ( ! is_array( $items ) || empty( $items ) ) {
		return false;
	}

	$reprise = add_query_arg( 'bb_reprise', $row->token, bb_url( 'panier' ) );
	$desabo  = add_query_arg( 'bb_desabo', $row->token, bb_url( 'panier' ) );
	$prenom  = trim( (string) $row->prenom );
	$salut   = '' !== $prenom ? 'Bonjour ' . esc_html( $prenom ) . ',' : 'Bonjour,';
	$tel     = bb_contact( 'telephone_affiche' );

	$lignes_html = '<table role="presentation" width="100%" cellpadding="8" cellspacing="0" border="0" style="width:100%;border:2px solid #1E0F08;border-collapse:collapse;margin:0 0 18px;">';
	foreach ( $items as $it ) {
		$nom  = (string) ( $it['name'] ?? 'Produit' );
		$qty  = max( 1, (int) ( $it['quantity'] ?? 1 ) );
		$prix = (float) ( $it['price'] ?? 0 ) * $qty;
		$lignes_html .= '<tr>';
		$lignes_html .= '<td style="border:1px solid #1E0F08;padding:9px 12px;font-size:14px;color:#1E0F08;">' . esc_html( $nom ) . ' × ' . $qty . '</td>';
		$lignes_html .= '<td align="right" style="border:1px solid #1E0F08;padding:9px 12px;font-size:14px;font-weight:700;color:#1E0F08;white-space:nowrap;">' . esc_html( bb_eur( $prix ) ) . '</td>';
		$lignes_html .= '</tr>';
	}
	$lignes_html .= '<tr style="background-color:#F4EDE3;">';
	$lignes_html .= '<th align="left" style="border:1px solid #1E0F08;padding:10px 12px;font-size:14px;color:#1E0F08;">Total estimé TTC (hors livraison)</th>';
	$lignes_html .= '<th align="right" style="border:1px solid #1E0F08;padding:10px 12px;font-size:15px;color:#D2232A;">' . esc_html( bb_eur( (float) $row->total ) ) . '</th>';
	$lignes_html .= '</tr></table>';

	if ( 1 === $num ) {
		$objet = 'Votre panier Buche & bois vous attend';
		$titre = 'Reprenez votre commande en 1 clic';
		$intro = '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#1E0F08;">' . $salut . '</p>'
			. '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#1E0F08;">Nous avons gardé votre sélection au chaud. Cliquez ci-dessous pour retrouver directement vos articles et finaliser votre livraison.</p>';
	} else {
		$objet = 'Dernier rappel : vos articles Buche & bois sont toujours disponibles';
		$titre = 'Votre stock de chauffage reste prêt';
		$intro = '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#1E0F08;">' . $salut . '</p>'
			. '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#1E0F08;">Les articles de votre panier sont toujours en stock. Bon à savoir : <strong>livraison unique 20 € partout</strong>, délai garanti 3 à 5 jours max et garantie Satisfait ou remboursé.</p>';
	}

	$pied = '<p style="margin:12px 0 0;font-size:12px;line-height:1.5;color:#5E4A3E;">Une question ? Appelez-nous au <strong>' . esc_html( $tel ) . '</strong>.<br>'
		. '<a href="' . esc_url( $desabo ) . '" style="color:#5E4A3E;text-decoration:underline;">Ne plus recevoir de rappel pour ce panier</a>.</p>';

	return bb_email_envoyer(
		(string) $row->email,
		$objet,
		array(
			'titre'        => $titre,
			'surtitre'     => 'Buche & bois · Votre panier',
			'preheader'    => 'Retrouvez vos articles et finalisez votre livraison.',
			'contenu_html' => $intro . $lignes_html,
			'cta'          => array(
				'label' => 'Reprendre ma commande',
				'url'   => $reprise,
			),
			'cta_secours'  => $reprise,
			'pied_extra'   => $pied,
		)
	);
}

/* Traitement WP-Cron : relance H+2, relance J+1 et purge RGPD > 30 jours. */
add_action(
	'bb_paniers_abandonnes_cron',
	static function () {
		global $wpdb;
		$table = bb_pa_table();
		$now   = gmdate( 'Y-m-d H:i:s' );

		// Relance 1 : >= 2 h après dernière modification.
		$h2    = gmdate( 'Y-m-d H:i:s', time() - 2 * HOUR_IN_SECONDS );
		$lot_1 = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'open' AND updated_at <= %s ORDER BY updated_at ASC LIMIT 15",
				$h2
			)
		);
		foreach ( (array) $lot_1 as $row ) {
			if ( bb_pa_envoyer_rappel( $row, 1 ) ) {
				$wpdb->update(
					$table,
					array(
						'status'        => 'reminded_1',
						'reminder_1_at' => $now,
					),
					array( 'id' => (int) $row->id )
				);
			}
		}

		// Relance 2 : >= 24 h après dernière modification.
		$h24   = gmdate( 'Y-m-d H:i:s', time() - 24 * HOUR_IN_SECONDS );
		$lot_2 = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'reminded_1' AND updated_at <= %s ORDER BY updated_at ASC LIMIT 15",
				$h24
			)
		);
		foreach ( (array) $lot_2 as $row ) {
			if ( bb_pa_envoyer_rappel( $row, 2 ) ) {
				$wpdb->update(
					$table,
					array(
						'status'        => 'reminded_2',
						'reminder_2_at' => $now,
					),
					array( 'id' => (int) $row->id )
				);
			}
		}

		// Purge RGPD : entrées de plus de 30 jours.
		$j30 = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE updated_at < %s", $j30 ) );
	}
);

/* Endpoint REST : POST /wp-json/bb/v1/panier-abandonne */
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bb/v1',
			'/panier-abandonne',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => 'bb_pa_rest_enregistrer',
				'permission_callback' => static function ( WP_REST_Request $req ) {
					$nonce = (string) $req->get_header( 'x_wp_nonce' );
					if ( '' !== $nonce && wp_verify_nonce( $nonce, 'wp_rest' ) ) {
						return true;
					}
					if ( function_exists( 'bb_rest_est_meme_origine' ) && bb_rest_est_meme_origine( $req ) ) {
						return true;
					}
					return new WP_Error( 'bb_pa_forbidden', 'Requête non autorisée.', array( 'status' => 403 ) );
				},
				'args'                => array(
					'email'     => array( 'type' => 'string', 'required' => true ),
					'prenom'    => array( 'type' => 'string', 'default' => '' ),
					'telephone' => array( 'type' => 'string', 'default' => '' ),
					'cp'        => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}
);

/**
 * Enregistre ou met à jour le panier abandonné de la session courante.
 */
function bb_pa_rest_enregistrer( WP_REST_Request $req ) {
	$ip  = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'anon' ) );
	$cle = 'bb_pa_rl_' . md5( $ip );
	$n   = (int) get_transient( $cle );
	if ( $n >= 20 ) {
		return new WP_Error( 'bb_pa_limit', 'Trop de requêtes.', array( 'status' => 429 ) );
	}
	set_transient( $cle, $n + 1, HOUR_IN_SECONDS );

	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'bb_pa_email', 'Adresse e-mail invalide.', array( 'status' => 400 ) );
	}
	$prenom    = mb_substr( sanitize_text_field( (string) $req->get_param( 'prenom' ) ), 0, 120 );
	$telephone = mb_substr( sanitize_text_field( (string) $req->get_param( 'telephone' ) ), 0, 60 );
	$cp        = mb_substr( sanitize_text_field( (string) $req->get_param( 'cp' ) ), 0, 20 );

	if ( function_exists( 'wc_load_cart' ) && ( ! function_exists( 'WC' ) || null === WC()->cart ) ) {
		wc_load_cart();
	}
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return new WP_REST_Response( array( 'saved' => false, 'reason' => 'no_cart' ), 200 );
	}

	$items       = array();
	$nb_articles = 0;
	$total       = 0.0;
	foreach ( WC()->cart->get_cart() as $ligne ) {
		if ( ! empty( $ligne['bb_offert'] ) || empty( $ligne['data'] ) || ! $ligne['data'] instanceof WC_Product ) {
			continue;
		}
		$p     = $ligne['data'];
		$qty   = max( 1, (int) ( $ligne['quantity'] ?? 1 ) );
		$prix  = round( (float) wc_get_price_including_tax( $p ), 2 );
		$total += $prix * $qty;
		$nb_articles += $qty;
		$items[] = array(
			'product_id'   => (int) ( $ligne['product_id'] ?? $p->get_id() ),
			'variation_id' => (int) ( $ligne['variation_id'] ?? 0 ),
			'name'         => (string) $p->get_name(),
			'quantity'     => $qty,
			'price'        => $prix,
		);
	}
	if ( empty( $items ) ) {
		return new WP_REST_Response( array( 'saved' => false, 'reason' => 'empty_cart' ), 200 );
	}

	global $wpdb;
	$table = bb_pa_table();
	$j30   = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
	$desab = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE email = %s AND status = 'unsubscribed' AND updated_at >= %s",
			$email,
			$j30
		)
	);
	if ( $desab > 0 ) {
		return new WP_REST_Response( array( 'saved' => false, 'reason' => 'unsubscribed' ), 200 );
	}

	$now       = gmdate( 'Y-m-d H:i:s' );
	$cart_json = wp_json_encode( $items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	$existant  = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, token FROM {$table} WHERE email = %s AND status = 'open' ORDER BY id DESC LIMIT 1",
			$email
		)
	);

	if ( $existant ) {
		$token = (string) $existant->token;
		$wpdb->update(
			$table,
			array(
				'prenom'      => $prenom,
				'telephone'   => $telephone,
				'cp'          => $cp,
				'cart_json'   => $cart_json,
				'total'       => round( $total, 2 ),
				'nb_articles' => $nb_articles,
				'updated_at'  => $now,
			),
			array( 'id' => (int) $existant->id )
		);
	} else {
		$token = bin2hex( random_bytes( 16 ) );
		$wpdb->insert(
			$table,
			array(
				'token'       => $token,
				'email'       => $email,
				'prenom'      => $prenom,
				'telephone'   => $telephone,
				'cp'          => $cp,
				'cart_json'   => $cart_json,
				'total'       => round( $total, 2 ),
				'nb_articles' => $nb_articles,
				'status'      => 'open',
				'created_at'  => $now,
				'updated_at'  => $now,
			)
		);
	}

	if ( WC()->session ) {
		WC()->session->set( 'bb_pa_token', $token );
	}
	return new WP_REST_Response( array( 'saved' => true ), 200 );
}

/**
 * Marque le(s) panier(s) associé(s) à une commande comme récupéré(s).
 *
 * @param WC_Order|int $order Commande.
 */
function bb_pa_marquer_recupere( $order ): void {
	if ( ! $order instanceof WC_Order ) {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order ) : null;
	}
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	global $wpdb;
	$table = bb_pa_table();
	$email = sanitize_email( (string) $order->get_billing_email() );
	$token = ( function_exists( 'WC' ) && WC()->session ) ? (string) WC()->session->get( 'bb_pa_token', '' ) : '';
	$now   = gmdate( 'Y-m-d H:i:s' );

	if ( '' !== $email ) {
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'recovered', recovered_order_id = %d, updated_at = %s WHERE email = %s AND status IN ('open','reminded_1','reminded_2')",
				$order->get_id(),
				$now,
				$email
			)
		);
	}
	if ( '' !== $token ) {
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'recovered', recovered_order_id = %d, updated_at = %s WHERE token = %s AND status IN ('open','reminded_1','reminded_2')",
				$order->get_id(),
				$now,
				$token
			)
		);
		if ( WC()->session ) {
			WC()->session->set( 'bb_pa_token', '' );
		}
	}
}
add_action( 'woocommerce_checkout_order_created', 'bb_pa_marquer_recupere', 20 );
add_action( 'woocommerce_thankyou', 'bb_pa_marquer_recupere', 5 );

/* Liens magiques : ?bb_reprise=<token> et ?bb_desabo=<token>. */
add_action(
	'template_redirect',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$reprise = isset( $_GET['bb_reprise'] ) ? sanitize_key( (string) wp_unslash( $_GET['bb_reprise'] ) ) : '';
		$desabo  = isset( $_GET['bb_desabo'] ) ? sanitize_key( (string) wp_unslash( $_GET['bb_desabo'] ) ) : '';
		// phpcs:enable

		if ( '' === $reprise && '' === $desabo ) {
			return;
		}
		global $wpdb;
		$table = bb_pa_table();

		if ( '' !== $desabo && preg_match( '/^[a-f0-9]{32}$/', $desabo ) ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, email FROM {$table} WHERE token = %s LIMIT 1", $desabo ) );
			if ( $row ) {
				$wpdb->update(
					$table,
					array( 'status' => 'unsubscribed', 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ),
					array( 'email' => (string) $row->email )
				);
			}
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( 'Votre désinscription aux rappels de panier est bien enregistrée.', 'notice' );
			}
			wp_safe_redirect( bb_url( 'panier' ) );
			exit;
		}

		if ( '' !== $reprise && preg_match( '/^[a-f0-9]{32}$/', $reprise ) ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s LIMIT 1", $reprise ) );
			if ( $row && function_exists( 'wc_load_cart' ) ) {
				$items = json_decode( (string) $row->cart_json, true );
				if ( is_array( $items ) && ! empty( $items ) ) {
					if ( null === WC()->cart ) {
						wc_load_cart();
					}
					WC()->cart->empty_cart();
					foreach ( $items as $it ) {
						$pid = (int) ( $it['product_id'] ?? 0 );
						$vid = (int) ( $it['variation_id'] ?? 0 );
						$qty = max( 1, (int) ( $it['quantity'] ?? 1 ) );
						if ( $pid > 0 ) {
							WC()->cart->add_to_cart( $pid, $qty, $vid );
						}
					}
					if ( WC()->session ) {
						WC()->session->set( 'bb_pa_token', (string) $row->token );
					}
					wc_add_notice( 'Votre panier a été restauré. Vous pouvez finaliser votre commande.', 'success' );
					wp_safe_redirect( bb_url( 'commande' ) );
					exit;
				}
			}
			wp_safe_redirect( bb_url( 'panier' ) );
			exit;
		}
	},
	5
);

/* Chargement du script léger uniquement sur /commande/. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}
		bb_module( 'panier-abandonne', 'panier-abandonne.js' );
	}
);

add_action(
	'wp_footer',
	static function () {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}
		printf(
			'<script type="application/json" id="bb-pa-cfg">%s</script>' . "\n",
			wp_json_encode(
				array(
					'url'   => rest_url( 'bb/v1/panier-abandonne' ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
				),
				JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
			)
		);
	},
	35
);

/* Page d'administration : WooCommerce › Paniers abandonnés */
add_action(
	'admin_menu',
	static function () {
		add_submenu_page(
			'woocommerce',
			'Paniers abandonnés',
			'Paniers abandonnés',
			'manage_woocommerce',
			'bb-paniers-abandonnes',
			'bb_pa_admin_page'
		);
	}
);

/**
 * Affichage de la page d'administration des paniers abandonnés.
 */
function bb_pa_admin_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Accès refusé.' );
	}
	global $wpdb;
	$table = bb_pa_table();

	if ( isset( $_POST['bb_pa_envoyer_id'] ) && check_admin_referer( 'bb_pa_relance_admin' ) ) {
		$id  = absint( $_POST['bb_pa_envoyer_id'] );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ) );
		if ( $row && bb_pa_envoyer_rappel( $row, 'reminded_1' === $row->status ? 2 : 1 ) ) {
			$nouveau = 'reminded_1' === $row->status ? 'reminded_2' : 'reminded_1';
			$col     = 'reminded_2' === $nouveau ? 'reminder_2_at' : 'reminder_1_at';
			$wpdb->update( $table, array( 'status' => $nouveau, $col => gmdate( 'Y-m-d H:i:s' ) ), array( 'id' => $id ) );
			echo '<div class="notice notice-success"><p>Rappel envoyé à ' . esc_html( (string) $row->email ) . '.</p></div>';
		} else {
			echo '<div class="notice notice-error"><p>Impossible d’envoyer le rappel (e-mail invalide ou SMTP non configuré).</p></div>';
		}
	}

	$kpis = $wpdb->get_row(
		"SELECT
			SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS ouverts,
			SUM(CASE WHEN status IN ('reminded_1','reminded_2') THEN 1 ELSE 0 END) AS relances,
			SUM(CASE WHEN status = 'recovered' THEN 1 ELSE 0 END) AS recuperes,
			SUM(CASE WHEN status = 'recovered' THEN total ELSE 0 END) AS ca_recupere
		FROM {$table}"
	);
	$rows = (array) $wpdb->get_results( "SELECT * FROM {$table} ORDER BY updated_at DESC LIMIT 50" );
	?>
	<div class="wrap">
		<h1>Paniers abandonnés — Buche &amp; bois</h1>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0 20px;">
			<div style="background:#fff;border:1px solid #c3c4c7;padding:14px;"><strong>Ouverts</strong><div style="font-size:24px;font-weight:700;"><?php echo (int) ( $kpis->ouverts ?? 0 ); ?></div></div>
			<div style="background:#fff;border:1px solid #c3c4c7;padding:14px;"><strong>Relancés</strong><div style="font-size:24px;font-weight:700;"><?php echo (int) ( $kpis->relances ?? 0 ); ?></div></div>
			<div style="background:#fff;border:1px solid #c3c4c7;padding:14px;"><strong>Récupérés</strong><div style="font-size:24px;font-weight:700;color:#1e7a3c;"><?php echo (int) ( $kpis->recuperes ?? 0 ); ?></div></div>
			<div style="background:#fff;border:1px solid #c3c4c7;padding:14px;"><strong>CA récupéré</strong><div style="font-size:24px;font-weight:700;color:#1e7a3c;"><?php echo esc_html( bb_eur( (float) ( $kpis->ca_recupere ?? 0 ) ) ); ?></div></div>
		</div>
		<table class="widefat striped">
			<thead>
				<tr>
					<th>Date (UTC)</th>
					<th>Client</th>
					<th>Articles</th>
					<th>Total</th>
					<th>Statut</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="6">Aucun panier abandonné enregistré pour le moment.</td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $r ) : ?>
						<?php $lien = add_query_arg( 'bb_reprise', $r->token, bb_url( 'panier' ) ); ?>
						<tr>
							<td><?php echo esc_html( (string) $r->updated_at ); ?></td>
							<td>
								<strong><?php echo esc_html( (string) $r->email ); ?></strong><br>
								<?php echo esc_html( trim( $r->prenom . ' · ' . $r->telephone . ' · ' . $r->cp, ' ·' ) ); ?>
							</td>
							<td><?php echo (int) $r->nb_articles; ?> article(s)</td>
							<td><strong><?php echo esc_html( bb_eur( (float) $r->total ) ); ?></strong></td>
							<td><code><?php echo esc_html( (string) $r->status ); ?></code></td>
							<td style="display:flex;gap:8px;align-items:center;">
								<button type="button" class="button" onclick="navigator.clipboard.writeText('<?php echo esc_js( $lien ); ?>');this.textContent='Copié !';">Copier le lien</button>
								<?php if ( in_array( $r->status, array( 'open', 'reminded_1' ), true ) ) : ?>
									<form method="post" style="margin:0;">
										<?php wp_nonce_field( 'bb_pa_relance_admin' ); ?>
										<input type="hidden" name="bb_pa_envoyer_id" value="<?php echo (int) $r->id; ?>">
										<button type="submit" class="button button-primary">Envoyer un rappel</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
