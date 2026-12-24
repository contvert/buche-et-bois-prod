<?php
/**
 * Gabarit HTML unifié pour tous les e-mails Buche & bois (compatible clients webmail & bureautiques).
 *
 * Variables acceptées via $args :
 * - titre        (string) Titre principal dans le bandeau sombre
 * - surtitre     (string) Surtitre technique au-dessus du titre (ex. « Confirmation · Commande »)
 * - preheader    (string) Aperçu affiché dans la boîte de réception
 * - contenu_html (string) Corps HTML déjà échappé/sécurisé
 * - cta          (array{label?:string, url?:string}) Bouton principal rouge
 * - cta_secours  (string) URL affichée en clair sous le bouton si utile (lien magique, double opt-in)
 * - pied_extra   (string) Mention complémentaire HTML facultative (ex. lien de désinscription)
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

$bb_titre       = (string) ( $args['titre'] ?? bb_contact( 'raison_sociale' ) );
$bb_surtitre    = (string) ( $args['surtitre'] ?? bb_contact( 'raison_sociale' ) . ' · Crépy' );
$bb_preheader   = (string) ( $args['preheader'] ?? '' );
$bb_contenu     = (string) ( $args['contenu_html'] ?? '' );
$bb_cta         = is_array( $args['cta'] ?? null ) ? $args['cta'] : array();
$bb_cta_secours = (string) ( $args['cta_secours'] ?? '' );
$bb_pied_extra  = (string) ( $args['pied_extra'] ?? '' );
$bb_logo_url    = bb_asset( 'img/logo-clair.png' );
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( $bb_titre ); ?></title>
</head>
<body style="margin:0;padding:0;background-color:#F4EDE3;color:#1E0F08;font-family:Inter,Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
<?php if ( '' !== $bb_preheader ) : ?>
<div style="display:none;max-height:0;overflow:hidden;font-size:1px;line-height:1px;color:#F4EDE3;opacity:0;"><?php echo esc_html( $bb_preheader ); ?></div>
<?php endif; ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;table-layout:fixed;background-color:#F4EDE3;margin:0;padding:16px 8px;box-sizing:border-box;">
	<tr>
		<td align="center" valign="top">
			<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;table-layout:fixed;background-color:#FFFFFF;border:2px solid #1E0F08;border-collapse:collapse;box-sizing:border-box;">
				<tr>
					<td style="background-color:#1E0F08;padding:22px 28px;border-bottom:4px solid #D2232A;">
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
							<tr>
								<td valign="middle">
									<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" style="display:inline-block;text-decoration:none;">
										<img src="<?php echo esc_url( $bb_logo_url ); ?>" alt="Buche &amp; bois" height="44" style="display:block;height:44px;width:auto;border:0;">
									</a>
								</td>
								<td align="right" valign="middle" style="font-family:'IBM Plex Mono',Courier,monospace;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#FFA35C;">
									<?php echo esc_html( $bb_surtitre ); ?>
								</td>
							</tr>
						</table>
						<h1 style="margin:18px 0 0;font-family:Impact,'Arial Narrow',Arial,sans-serif;font-size:28px;line-height:1.05;font-weight:900;text-transform:uppercase;color:#FAF4EC;letter-spacing:0.02em;">
							<?php echo esc_html( $bb_titre ); ?>
						</h1>
					</td>
				</tr>
				<tr>
					<td style="padding:28px;font-size:15px;line-height:1.65;color:#1E0F08;background-color:#FFFFFF;">
						<?php echo $bb_contenu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML préparé et échappé par l'appelant ou bb_email_texte_en_html(). ?>
						<?php if ( ! empty( $bb_cta['url'] ) && ! empty( $bb_cta['label'] ) ) : ?>
							<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0 8px;">
								<tr>
									<td style="background-color:#D2232A;border:2px solid #1E0F08;">
										<a href="<?php echo esc_url( (string) $bb_cta['url'] ); ?>" style="display:inline-block;padding:13px 22px;font-family:Impact,'Arial Narrow',Arial,sans-serif;font-size:18px;font-weight:800;letter-spacing:0.03em;text-transform:uppercase;color:#FFFFFF;text-decoration:none;">
											<?php echo esc_html( (string) $bb_cta['label'] ); ?>
										</a>
									</td>
								</tr>
							</table>
							<?php if ( '' !== $bb_cta_secours ) : ?>
								<p style="margin:12px 0 0;font-size:12px;line-height:1.5;color:#3B2418;">
									Si le bouton ne s’ouvre pas, copiez ce lien dans votre navigateur :<br>
									<span style="font-family:'IBM Plex Mono',Courier,monospace;word-break:break-all;color:#1E0F08;"><?php echo esc_html( $bb_cta_secours ); ?></span>
								</p>
							<?php endif; ?>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<td style="background-color:#F4EDE3;border-top:2px solid #1E0F08;padding:20px 28px;font-size:12px;line-height:1.6;color:#3B2418;">
						<p style="margin:0 0 6px;color:#1E0F08;font-weight:700;">
							<?php echo esc_html( bb_contact( 'raison_sociale' ) ); ?> · <?php echo esc_html( bb_contact( 'adresse' ) ); ?>
						</p>
						<p style="margin:0 0 8px;">
							Tél. <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>" style="color:#1E0F08;font-weight:700;text-decoration:underline;"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
							· <a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>" style="color:#D2232A;font-weight:700;text-decoration:underline;">Mon espace client</a>
							· <a href="<?php echo esc_url( bb_url( 'aide' ) ); ?>" style="color:#D2232A;font-weight:700;text-decoration:underline;">Aide &amp; suivi</a>
						</p>
						<?php if ( '' !== $bb_pied_extra ) : ?>
							<div style="margin:8px 0;padding-top:8px;border-top:1px solid #B9B2A8;font-size:12px;color:#3B2418;">
								<?php echo wp_kses_post( $bb_pied_extra ); ?>
							</div>
						<?php endif; ?>
						<p style="margin:0;color:#3B2418;">
							© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( bb_contact( 'raison_sociale' ) ); ?> · SIREN 900 841 396 · <a href="<?php echo esc_url( bb_contact( 'site' ) ); ?>" style="color:#3B2418;text-decoration:underline;"><?php echo esc_html( preg_replace( '#^https?://#', '', bb_contact( 'site' ) ) ); ?></a>
						</p>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>
</body>
</html>
<?php
