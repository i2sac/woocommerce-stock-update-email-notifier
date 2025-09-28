<?php
/**
 * Plugin Name:       WooCommerce Stock Update Email Notifier
 * Plugin URI:        https://github.com/i2sac/woocommerce-stock-update-email-notifier
 * Description:       Envoie des notifications par email lorsque le stock d'un produit WooCommerce est modifié.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Louis Isaac DIOUF
 * Author URI:        https://github.com/i2sac
 * License:           GPL v3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       wsu-stock-notifier
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WSU_PLUGIN_FILE' ) ) {
	define( 'WSU_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'WSU_PLUGIN_VERSION' ) ) {
	define( 'WSU_PLUGIN_VERSION', '1.0.0' );
}

if ( ! defined( 'WSU_PLUGIN_PATH' ) ) {
	define( 'WSU_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'WSU_PLUGIN_URL' ) ) {
	define( 'WSU_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

require_once WSU_PLUGIN_PATH . 'includes/class-wsu-plugin.php';

register_activation_hook( WSU_PLUGIN_FILE, array( 'WSU_Plugin', 'activate' ) );
register_deactivation_hook( WSU_PLUGIN_FILE, array( 'WSU_Plugin', 'deactivate' ) );

WSU_Plugin::instance();
