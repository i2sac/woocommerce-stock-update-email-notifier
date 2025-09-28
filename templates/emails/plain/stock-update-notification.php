<?php
/**
 * Plain text email template for stock update notification.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

/** @var array<string, mixed> $context */
/** @var string $email_heading */

$context = $context ?? array();
$actor   = $context['actor'] ?? array();
$source  = $context['source'] ?? array();

$product_name = $context['product_name'] ?? esc_html__( 'Produit', 'wsu-stock-notifier' );
$lines        = array();

$lines[] = $email_heading;
$lines[] = str_repeat( '=', strlen( $email_heading ) );
$lines[] = '';
$lines[] = sprintf( /* translators: %s: product name */ __( 'Produit : %s', 'wsu-stock-notifier' ), $product_name );

if ( ! empty( $context['sku'] ) ) {
	$lines[] = sprintf( /* translators: %s: SKU */ __( 'SKU : %s', 'wsu-stock-notifier' ), $context['sku'] );
}

if ( ! empty( $context['old_stock'] ) ) {
	$lines[] = sprintf( /* translators: %s: old stock */ __( 'Stock précédent : %s', 'wsu-stock-notifier' ), $context['old_stock'] );
}

if ( ! empty( $context['new_stock'] ) ) {
	$lines[] = sprintf( /* translators: %s: new stock */ __( 'Stock actuel : %s', 'wsu-stock-notifier' ), $context['new_stock'] );
}

if ( ! empty( $context['difference_formatted'] ) ) {
	$lines[] = sprintf( /* translators: %s: difference */ __( 'Différence : %s', 'wsu-stock-notifier' ), $context['difference_formatted'] );
}

if ( ! empty( $context['current_stock_status'] ) ) {
	$lines[] = sprintf( /* translators: %s: stock status */ __( 'Statut du stock : %s', 'wsu-stock-notifier' ), wc_get_stock_status_name( $context['current_stock_status'] ) );
}

if ( ! empty( $context['order_id'] ) ) {
	$lines[] = sprintf( /* translators: %s: order ID */ __( 'Commande associée : #%s', 'wsu-stock-notifier' ), $context['order_id'] );
}

if ( ! empty( $context['updated_at_display'] ) ) {
	$lines[] = sprintf( /* translators: %s: timestamp */ __( 'Dernière mise à jour : %s', 'wsu-stock-notifier' ), $context['updated_at_display'] );
}

$lines[] = '';
$lines[] = __( 'Informations sur l\'acteur', 'wsu-stock-notifier' );
$lines[] = str_repeat( '-', 28 );
$lines[] = sprintf( /* translators: %s: actor name */ __( 'Nom : %s', 'wsu-stock-notifier' ), $actor['name'] ?? __( 'Automatisation', 'wsu-stock-notifier' ) );

if ( ! empty( $actor['email'] ) ) {
	$lines[] = sprintf( /* translators: %s: actor email */ __( 'Email : %s', 'wsu-stock-notifier' ), $actor['email'] );
}

if ( ! empty( $actor['role'] ) ) {
	$lines[] = sprintf( /* translators: %s: actor role */ __( 'Rôle : %s', 'wsu-stock-notifier' ), $actor['role'] );
}

if ( ! empty( $source['label'] ) ) {
	$lines[] = '';
	$lines[] = sprintf( /* translators: %s: source label */ __( 'Source : %s', 'wsu-stock-notifier' ), $source['label'] );
}

if ( ! empty( $context['product_public_url'] ) ) {
	$lines[] = '';
	$lines[] = sprintf( __( 'Voir le produit : %s', 'wsu-stock-notifier' ), $context['product_public_url'] );
}

if ( ! empty( $context['product_edit_url'] ) ) {
	$lines[] = sprintf( __( 'Modifier le produit : %s', 'wsu-stock-notifier' ), $context['product_edit_url'] );
}

if ( ! empty( $context['settings_url'] ) ) {
	$lines[] = sprintf( __( 'Gérer les notifications : %s', 'wsu-stock-notifier' ), $context['settings_url'] );
}

$lines[] = '';
$lines[] = sprintf( __( 'Email envoyé depuis %s', 'wsu-stock-notifier' ), wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ) );

echo implode( "\n", array_map( 'wp_strip_all_tags', $lines ) );
