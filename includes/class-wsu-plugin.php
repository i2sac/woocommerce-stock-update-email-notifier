<?php
/**
 * Core plugin bootstrap class.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WSU_Plugin' ) ) {
	class WSU_Plugin {
		/**
		 * Option name for recipients list.
		 */
		public const OPTION_RECIPIENTS = 'wsu_stock_notification_recipients';

		/**
		 * Singleton instance.
		 *
		 * @var WSU_Plugin|null
		 */
		private static ?WSU_Plugin $instance = null;

		/**
		 * Admin settings handler.
		 *
		 * @var WSU_Admin_Settings|null
		 */
		private $admin_settings = null;

		/**
		 * Stock monitor handler.
		 *
		 * @var WSU_Stock_Monitor|null
		 */
		private $stock_monitor = null;

		/**
		 * Returns plugin singleton instance.
		 *
		 * @return WSU_Plugin
		 */
		public static function instance(): WSU_Plugin {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Activation hook callback.
		 */
		public static function activate(): void {
			if ( false === get_option( self::OPTION_RECIPIENTS, false ) ) {
				add_option( self::OPTION_RECIPIENTS, '' );
			}
		}

		/**
		 * Deactivation hook callback.
		 */
		public static function deactivate(): void {
			// Nothing to clean for now. Left intentionally for future use.
		}

		/**
		 * Construct.
		 */
		private function __construct() {
			add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
			add_action( 'init', array( $this, 'load_textdomain' ) );
		}

		/**
		 * Load plugin text-domain.
		 */
		public function load_textdomain(): void {
			load_plugin_textdomain( 'wsu-stock-notifier', false, dirname( plugin_basename( WSU_PLUGIN_FILE ) ) . '/languages/' );
		}

		/**
		 * Plugins loaded hook.
		 */
		public function on_plugins_loaded(): void {
			if ( ! class_exists( 'WooCommerce' ) ) {
				add_action( 'admin_notices', array( $this, 'render_missing_wc_notice' ) );

				return;
			}

			$this->includes();
			$this->init_components();
		}

		/**
		 * Include required class files.
		 */
		private function includes(): void {
			require_once WSU_PLUGIN_PATH . 'includes/class-wsu-admin-settings.php';
			require_once WSU_PLUGIN_PATH . 'includes/class-wsu-stock-monitor.php';
		}

		/**
		 * Initialise plugin components.
		 */
		private function init_components(): void {
			$this->admin_settings = new WSU_Admin_Settings( self::OPTION_RECIPIENTS );
			$this->admin_settings->init();

			$this->stock_monitor = new WSU_Stock_Monitor( $this );
			$this->stock_monitor->init();

			add_filter( 'woocommerce_email_classes', array( $this, 'register_email_class' ) );
			add_action( 'wsu_stock_notifier_stock_changed', array( $this, 'dispatch_email_notification' ), 10, 2 );
		}

		/**
		 * Register the custom WooCommerce email class.
		 *
		 * @param array $emails Existing WooCommerce email classes.
		 *
		 * @return array
		 */
		public function register_email_class( array $emails ): array {
			// Ensure WooCommerce email base exists before loading subclass.
			if ( ! class_exists( 'WC_Email' ) ) {
				return $emails;
			}

			if ( ! class_exists( 'WSU_Email_Stock_Update' ) ) {
				require_once WSU_PLUGIN_PATH . 'includes/class-wsu-email-stock-update.php';
			}

			if ( class_exists( 'WSU_Email_Stock_Update' ) ) {
				$emails['wsu_stock_update'] = new WSU_Email_Stock_Update( $this );
			}

			return $emails;
		}

		/**
		 * Dispatch email notification through WooCommerce mailer.
		 *
		 * @param array       $context Stock change context.
		 * @param WC_Product  $product WooCommerce product object.
		 */
		public function dispatch_email_notification( array $context, WC_Product $product ): void {
			if ( empty( $context ) ) {
				return;
			}

			$mailer = WC()->mailer();

			if ( ! $mailer ) {
				return;
			}

			$emails = $mailer->get_emails();

			if ( isset( $emails['wsu_stock_update'] ) ) {
				$emails['wsu_stock_update']->trigger( $context, $product );
			}
		}

		/**
		 * Retrieve the recipients list as an array.
		 *
		 * @return array
		 */
		public function get_recipient_addresses(): array {
			$value = (string) get_option( self::OPTION_RECIPIENTS, '' );

			if ( '' === trim( $value ) ) {
				return array();
			}

			$raw_emails = preg_split( '/[\r\n,;]+/', $value );
			$valid      = array();

			foreach ( (array) $raw_emails as $email ) {
				$email = trim( $email );

				if ( $email && is_email( $email ) ) {
					$valid[ strtolower( $email ) ] = $email;
				}
			}

			return array_values( $valid );
		}

		/**
		 * Retrieve recipients as a comma separated string.
		 *
		 * @return string
		 */
		public function get_recipient_string(): string {
			return implode( ', ', $this->get_recipient_addresses() );
		}

		/**
		 * Display admin notice when WooCommerce missing.
		 */
		public function render_missing_wc_notice(): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			$screen = get_current_screen();

			if ( isset( $screen->base ) && 'plugins' !== $screen->base ) {
				return;
			}

			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'WooCommerce Stock Update Email Notifier nécessite WooCommerce pour fonctionner. Veuillez installer et activer WooCommerce.', 'wsu-stock-notifier' )
			);
		}
	}
}
