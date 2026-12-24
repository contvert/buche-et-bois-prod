<?php
/**
 * Pied de page des e-mails WooCommerce — charte Buche & bois.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package buche-et-bois
 * @version 10.4.0
 */

defined( 'ABSPATH' ) || exit;

$email = $email ?? null;
?>
													</div>
												</td>
											</tr>
										</table>
									</td>
								</tr>
							</table>
						</td>
					</tr>
					<tr>
						<td align="left" valign="top" id="template_footer">
							<div id="credit">
								<p class="bb-pied-nom">
									<strong><?php echo esc_html( bb_contact( 'raison_sociale' ) ); ?></strong> · <?php echo esc_html( bb_contact( 'adresse' ) ); ?>
								</p>
								<p class="bb-pied-liens">
									Tél. <a href="tel:<?php echo esc_attr( bb_contact( 'telephone' ) ); ?>"><?php echo esc_html( bb_contact( 'telephone_affiche' ) ); ?></a>
									· <a href="<?php echo esc_url( bb_url( 'compte' ) ); ?>">Mon espace client</a>
									· <a href="<?php echo esc_url( bb_url( 'aide', 'suivi' ) ); ?>">Suivre ma commande</a>
								</p>
								<p class="bb-pied-legal">
									© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( bb_contact( 'raison_sociale' ) ); ?> · SIREN 900 841 396 · <a href="<?php echo esc_url( bb_contact( 'site' ) ); ?>"><?php echo esc_html( preg_replace( '#^https?://#', '', bb_contact( 'site' ) ) ); ?></a>
								</p>
							</div>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</div>
</body>
</html>
<?php
