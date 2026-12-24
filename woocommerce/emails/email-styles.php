<?php
/**
 * Feuille de style des e-mails WooCommerce (miseen ligne automatique par WooCommerce) — charte Buche & bois.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package buche-et-bois
 * @version 11.3.0
 */

defined( 'ABSPATH' ) || exit;
?>
* {
	box-sizing: border-box;
}

body {
	margin: 0;
	padding: 0;
	background-color: #F4EDE3;
	color: #1E0F08;
	font-family: Inter, Arial, Helvetica, sans-serif;
}

#wrapper {
	background-color: #F4EDE3;
	margin: 0;
	padding: 16px 8px;
	width: 100%;
}

#outer_wrapper {
	width: 100%;
	table-layout: fixed;
}

#template_container {
	width: 100%;
	max-width: 600px;
	table-layout: fixed;
	background-color: #FFFFFF;
	border: 2px solid #1E0F08;
	border-collapse: collapse;
}

#header_wrapper {
	background-color: #1E0F08;
	padding: 22px 28px;
	border-bottom: 4px solid #D2232A;
}

#bb_email_surtitre {
	font-family: 'IBM Plex Mono', Courier, monospace;
	font-size: 11px;
	font-weight: 700;
	letter-spacing: 0.08em;
	text-transform: uppercase;
	color: #FFA35C;
}

#header_wrapper h1 {
	margin: 18px 0 0;
	font-family: Impact, 'Arial Narrow', Arial, sans-serif;
	font-size: 28px;
	font-weight: 900;
	line-height: 1.05;
	text-transform: uppercase;
	color: #FAF4EC;
	text-align: left;
}

#body_content {
	background-color: #FFFFFF;
}

#body_content_inner_cell {
	padding: 28px;
}

#body_content_inner {
	color: #1E0F08;
	font-family: Inter, Arial, Helvetica, sans-serif;
	font-size: 15px;
	line-height: 1.65;
	text-align: left;
	overflow-wrap: anywhere;
	word-break: break-word;
}

#body_content_inner p {
	margin: 0 0 16px;
}

h2 {
	margin: 24px 0 12px;
	font-family: Impact, 'Arial Narrow', Arial, sans-serif;
	font-size: 21px;
	font-weight: 800;
	line-height: 1.1;
	text-transform: uppercase;
	color: #1E0F08;
}

h3 {
	margin: 18px 0 8px;
	font-family: Impact, 'Arial Narrow', Arial, sans-serif;
	font-size: 17px;
	font-weight: 800;
	text-transform: uppercase;
	color: #1E0F08;
}

a {
	color: #D2232A;
	font-weight: 700;
	text-decoration: underline;
}

table.td {
	width: 100%;
	border: 2px solid #1E0F08;
	border-collapse: collapse;
	margin: 0 0 22px;
	color: #1E0F08;
}

.td th,
.td td {
	border: 1px solid #1E0F08;
	padding: 8px 10px;
	vertical-align: top;
	text-align: left;
	font-size: 14px;
	color: #1E0F08;
	overflow-wrap: anywhere;
	word-break: break-word;
}

.td img {
	max-width: 48px !important;
	height: auto !important;
}

.td thead th {
	background-color: #F4EDE3;
	font-family: 'IBM Plex Mono', Courier, monospace;
	font-size: 12px;
	font-weight: 700;
	text-transform: uppercase;
	color: #1E0F08;
}

.td tfoot th {
	background-color: #F4EDE3;
	font-weight: 700;
	color: #1E0F08;
}

.td tfoot tr:last-child th,
.td tfoot tr:last-child td {
	border-top: 2px solid #1E0F08;
	font-weight: 800;
	font-size: 15px;
}

.address {
	padding: 12px 14px;
	border: 2px solid #1E0F08;
	background-color: #FFFFFF;
	color: #1E0F08;
	font-style: normal;
	font-size: 14px;
	line-height: 1.55;
}

.text {
	color: #1E0F08;
}

#template_footer {
	background-color: #F4EDE3;
	border-top: 2px solid #1E0F08;
	padding: 20px 28px;
}

#credit,
#credit p {
	margin: 0 0 6px;
	font-family: Inter, Arial, Helvetica, sans-serif;
	font-size: 12px;
	line-height: 1.6;
	color: #3B2418;
	text-align: left;
}

#credit p.bb-pied-nom {
	color: #1E0F08;
}

#credit p.bb-pied-legal {
	margin-bottom: 0;
}

#credit a {
	color: #D2232A;
	font-weight: 700;
}

@media only screen and (max-width: 480px) {
	#header_wrapper {
		padding: 18px 16px !important;
	}
	#body_content_inner_cell {
		padding: 20px 16px !important;
	}
	#template_footer {
		padding: 16px !important;
	}
	.td th,
	.td td {
		padding: 6px !important;
		font-size: 12px !important;
	}
}
<?php
