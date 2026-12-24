<?php
/**
 * En-tête des e-mails WooCommerce — charte Buche & bois.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package buche-et-bois
 * @version 10.7.0
 */

defined( 'ABSPATH' ) || exit;

$email_heading = $email_heading ?? '';
$email         = $email ?? null;
$store_name    = $store_name ?? bb_contact( 'raison_sociale' );
$logo_url      = bb_asset( 'img/logo-clair.png' );
$surtitre      = bb_contact( 'raison_sociale' ) . ' · Commande';
if ( is_object( $email ) && ! empty( $email->title ) ) {
	$surtitre = wp_strip_all_tags( (string) $email->title );
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( $store_name ); ?></title>
</head>
<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
	<table role="presentation" id="outer_wrapper" border="0" cellpadding="0" cellspacing="0" width="100%">
		<tr>
			<td align="center" valign="top">
				<table role="presentation" id="template_container" border="0" cellpadding="0" cellspacing="0" width="100%">
					<tr>
						<td align="left" valign="top" id="header_wrapper">
							<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
								<tr>
									<td valign="middle">
										<a href="<?php echo esc_url( bb_url( 'accueil' ) ); ?>" style="display:inline-block;text-decoration:none;">
											<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $store_name ); ?>" height="44" style="display:block;height:44px;width:auto;border:0;">
										</a>
									</td>
									<td align="right" valign="middle" id="bb_email_surtitre">
										<?php echo esc_html( $surtitre ); ?>
									</td>
								</tr>
							</table>
							<h1><?php echo esc_html( $email_heading ); ?></h1>
						</td>
					</tr>
					<tr>
						<td align="center" valign="top">
							<table role="presentation" id="template_body" border="0" cellpadding="0" cellspacing="0" width="100%">
								<tr>
									<td valign="top" id="body_content">
										<table role="presentation" border="0" cellpadding="28" cellspacing="0" width="100%">
											<tr>
												<td valign="top" id="body_content_inner_cell">
													<div id="body_content_inner">
