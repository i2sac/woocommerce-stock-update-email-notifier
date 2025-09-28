<?php
/**
 * HTML Email template for stock update notification.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

/** @var array<string, mixed> $context */
/** @var WC_Email $email */
/** @var bool $plain_text */

$context = $context ?? array();
$actor   = $context['actor'] ?? array();
$source  = $context['source'] ?? array();
$parent  = $context['parent_product'] ?? null;

$brand_color   = apply_filters( 'wsu_stock_notifier_brand_color', '#3c3e8c' );
$border_color  = apply_filters( 'wsu_stock_notifier_border_color', '#e5e7eb' );
$accent_color  = apply_filters( 'wsu_stock_notifier_accent_color', '#10b981' );
$text_muted    = '#6b7280';
$background    = '#f5f7fb';
$card_bg       = '#ffffff';
$font_stack    = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
$product_url   = $context['product_public_url'] ?? '';
$edit_url      = $context['product_edit_url'] ?? '';
$settings_url  = $context['settings_url'] ?? '';
$sku           = $context['sku'] ?? '';
$variation     = $context['variation_attributes'] ?? array();
$has_variation = ! empty( $variation );

$diff_value = $context['difference_formatted'] ?? $context['difference'] ?? '';
$diff_color = ( isset( $context['difference_raw'] ) && (float) $context['difference_raw'] < 0 ) ? '#ef4444' : $accent_color;
$diff_label = ( isset( $context['difference_raw'] ) && (float) $context['difference_raw'] < 0 ) ? esc_html__( 'Diminution', 'wsu-stock-notifier' ) : esc_html__( 'Augmentation', 'wsu-stock-notifier' );

$product_name = $context['product_name'] ?? esc_html__( 'Produit', 'wsu-stock-notifier' );
$parent_name  = $parent instanceof WC_Product ? $parent->get_name() : '';

?>
<?php do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<div style="background: <?php echo esc_attr( $background ); ?>; padding: 24px 0;">
	<div style="margin: 0 auto; max-width: 640px; padding: 0 24px;">
		<div style="background: <?php echo esc_attr( $card_bg ); ?>; border-radius: 16px; border: 1px solid <?php echo esc_attr( $border_color ); ?>; padding: 32px; box-shadow: 0 20px 40px rgba(17, 24, 39, 0.08);">
			<p style="margin-top: 0; margin-bottom: 12px; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 14px; letter-spacing: 0.08em; font-weight: 600; text-transform: uppercase; color: <?php echo esc_attr( $brand_color ); ?>;">
				<?php esc_html_e( 'Mise à jour détectée', 'wsu-stock-notifier' ); ?>
			</p>

			<h2 style="margin: 0 0 24px; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 26px; line-height: 1.3; color: #111827;">
				<?php echo esc_html( $product_name ); ?>
			</h2>

			<?php if ( $parent_name ) : ?>
				<p style="margin: 0 0 18px; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 14px; color: <?php echo esc_attr( $text_muted ); ?>;">
					<?php printf( '<strong>%s</strong> &middot; %s', esc_html__( 'Variante de', 'wsu-stock-notifier' ), esc_html( $parent_name ) ); ?>
				</p>
			<?php endif; ?>

			<div style="display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 28px;">
				<div style="flex: 1 1 220px; background: rgba(16, 185, 129, 0.08); border-radius: 12px; padding: 16px 18px; border: 1px solid rgba(16, 185, 129, 0.24);">
					<p style="margin: 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 13px; text-transform: uppercase; letter-spacing: 0.06em; color: <?php echo esc_attr( $accent_color ); ?>; font-weight: 600;">
						<?php echo esc_html( $diff_label ); ?>
					</p>
					<p style="margin: 6px 0 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 24px; font-weight: 700; color: <?php echo esc_attr( $diff_color ); ?>;">
						<?php echo esc_html( $diff_value ); ?>
					</p>
				</div>
				<div style="flex: 1 1 220px; background: #f3f4f6; border-radius: 12px; padding: 16px 18px; border: 1px solid #e5e7eb;">
					<p style="margin: 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 13px; text-transform: uppercase; letter-spacing: 0.06em; color: <?php echo esc_attr( $text_muted ); ?>; font-weight: 600;">
						<?php esc_html_e( 'Stock précédent', 'wsu-stock-notifier' ); ?>
					</p>
					<p style="margin: 6px 0 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 20px; font-weight: 600; color: #111827;">
						<?php echo esc_html( $context['old_stock'] ?? '—' ); ?>
					</p>
				</div>
				<div style="flex: 1 1 220px; background: #ecfdf5; border-radius: 12px; padding: 16px 18px; border: 1px solid rgba(16, 185, 129, 0.25);">
					<p style="margin: 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 13px; text-transform: uppercase; letter-spacing: 0.06em; color: <?php echo esc_attr( $accent_color ); ?>; font-weight: 600;">
						<?php esc_html_e( 'Stock actuel', 'wsu-stock-notifier' ); ?>
					</p>
					<p style="margin: 6px 0 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 20px; font-weight: 600; color: #111827;">
						<?php echo esc_html( $context['new_stock'] ?? '—' ); ?>
					</p>
				</div>
			</div>

			<table style="width: 100%; border-collapse: collapse; margin-bottom: 28px; font-family: <?php echo esc_attr( $font_stack ); ?>;">
				<tbody>
					<?php if ( $sku ) : ?>
					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'SKU', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php echo esc_html( $sku ); ?>
						</td>
					</tr>
					<?php endif; ?>

					<?php if ( $has_variation ) : ?>
					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'Attributs de variation', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php
							$pairs = array();
							foreach ( $variation as $key => $value ) {
								$attr_label = wc_attribute_label( $key );
								$attr_value = is_array( $value ) ? implode( ', ', $value ) : $value;
								$pairs[]    = sprintf( '%s: %s', esc_html( $attr_label ), esc_html( $attr_value ) );
							}
							echo esc_html( implode( ' | ', $pairs ) );
							?>
						</td>
					</tr>
					<?php endif; ?>

					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'Statut du stock', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php echo esc_html( wc_get_stock_status_name( $context['current_stock_status'] ?? 'instock' ) ); ?>
						</td>
					</tr>

					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'Source', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php echo esc_html( $source['label'] ?? esc_html__( 'Inconnu', 'wsu-stock-notifier' ) ); ?>
						</td>
					</tr>

					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'Dernière mise à jour', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php echo esc_html( $context['updated_at_display'] ?? '' ); ?>
						</td>
					</tr>

					<?php if ( ! empty( $context['order_id'] ) ) : ?>
					<tr>
						<td style="padding: 10px 0; color: <?php echo esc_attr( $text_muted ); ?>; font-size: 14px;">
							<?php esc_html_e( 'Commande associée', 'wsu-stock-notifier' ); ?>
						</td>
						<td style="padding: 10px 0; text-align: right; font-weight: 600; color: #111827; font-size: 14px;">
							<?php printf( '#%s', esc_html( $context['order_id'] ) ); ?>
						</td>
					</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<div style="background: #f9fafb; border-radius: 12px; padding: 20px 24px; border: 1px solid <?php echo esc_attr( $border_color ); ?>; margin-bottom: 28px;">
				<h3 style="margin: 0 0 12px; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 16px; font-weight: 700; color: #111827;">
					<?php esc_html_e( 'Informations sur l\'acteur', 'wsu-stock-notifier' ); ?>
				</h3>
				<p style="margin: 0; font-family: <?php echo esc_attr( $font_stack ); ?>; font-size: 14px; color: <?php echo esc_attr( $text_muted ); ?>; line-height: 1.6;">
					<strong><?php esc_html_e( 'Nom', 'wsu-stock-notifier' ); ?> :</strong> <?php echo esc_html( $actor['name'] ?? esc_html__( 'Automatisation', 'wsu-stock-notifier' ) ); ?><br />
					<?php if ( ! empty( $actor['email'] ) ) : ?>
						<strong><?php esc_html_e( 'Email', 'wsu-stock-notifier' ); ?> :</strong> <a style="color: <?php echo esc_attr( $brand_color ); ?>; text-decoration: none;" href="mailto:<?php echo esc_attr( $actor['email'] ); ?>"><?php echo esc_html( $actor['email'] ); ?></a><br />
					<?php endif; ?>
					<?php if ( ! empty( $actor['role'] ) ) : ?>
						<strong><?php esc_html_e( 'Rôle', 'wsu-stock-notifier' ); ?> :</strong> <?php echo esc_html( $actor['role'] ); ?>
					<?php endif; ?>
				</p>
			</div>

			<div style="display: flex; flex-wrap: wrap; gap: 12px;">
				<?php if ( $product_url ) : ?>
					<a href="<?php echo esc_url( $product_url ); ?>" style="display: inline-block; padding: 12px 20px; background: <?php echo esc_attr( $brand_color ); ?>; color: #ffffff; border-radius: 999px; text-decoration: none; font-family: <?php echo esc_attr( $font_stack ); ?>; font-weight: 600; font-size: 14px;">
						<?php esc_html_e( 'Voir sur la boutique', 'wsu-stock-notifier' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( $edit_url ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>" style="display: inline-block; padding: 12px 20px; background: #111827; color: #ffffff; border-radius: 999px; text-decoration: none; font-family: <?php echo esc_attr( $font_stack ); ?>; font-weight: 600; font-size: 14px;">
						<?php esc_html_e( 'Modifier le produit', 'wsu-stock-notifier' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( $settings_url ) : ?>
					<a href="<?php echo esc_url( $settings_url ); ?>" style="display: inline-block; padding: 12px 20px; background: transparent; color: <?php echo esc_attr( $brand_color ); ?>; border-radius: 999px; border: 1px solid <?php echo esc_attr( $brand_color ); ?>; text-decoration: none; font-family: <?php echo esc_attr( $font_stack ); ?>; font-weight: 600; font-size: 14px;">
						<?php esc_html_e( 'Gérer les notifications', 'wsu-stock-notifier' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<?php do_action( 'woocommerce_email_footer', $email ); ?>
