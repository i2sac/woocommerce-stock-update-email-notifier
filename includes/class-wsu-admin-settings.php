<?php
/**
 * Admin settings handler for recipient management.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WSU_Admin_Settings' ) ) {
	class WSU_Admin_Settings {
		/**
		 * Option name storing recipients.
		 *
		 * @var string
		 */
		private string $option_name;

		/**
		 * Constructor.
		 *
		 * @param string $option_name Option name storing recipients.
		 */
		public function __construct( string $option_name ) {
			$this->option_name = $option_name;
		}

		/**
		 * Initialise hooks.
		 */
		public function init(): void {
			add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
		}

		/**
		 * Register submenu under WooCommerce menu.
		 */
		public function register_menu_page(): void {
			add_submenu_page(
				'woocommerce',
				__( 'Notifications de stock', 'wsu-stock-notifier' ),
				__( 'Stock – Notifications', 'wsu-stock-notifier' ),
				'manage_woocommerce',
				'wsu-stock-notifier',
				array( $this, 'render_settings_page' )
			);
		}

		/**
		 * Register plugin settings.
		 */
		public function register_settings(): void {
			register_setting(
				'wsu_stock_notifier_settings',
				$this->option_name,
				array( $this, 'sanitize_recipients' )
			);

			add_settings_section(
				'wsu_stock_notifier_main',
				__( 'Destinataires des notifications', 'wsu-stock-notifier' ),
				array( $this, 'render_section_description' ),
				'wsu-stock-notifier'
			);

			add_settings_field(
				'wsu_stock_notifier_recipients_field',
				__( 'Adresses email', 'wsu-stock-notifier' ),
				array( $this, 'render_recipients_field' ),
				'wsu-stock-notifier',
				'wsu_stock_notifier_main'
			);
		}

		/**
		 * Render section description.
		 */
		public function render_section_description(): void {
			echo '<p>' . esc_html__( 'Indiquez les adresses email qui recevront les notifications lors d\'une mise à jour du stock. Vous pouvez saisir plusieurs adresses séparées par des virgules, des points-virgules ou des retours à la ligne.', 'wsu-stock-notifier' ) . '</p>';
		}

		/**
		 * Render recipients textarea field.
		 */
		public function render_recipients_field(): void {
			$value = get_option( $this->option_name, '' );
			printf(
				'<textarea name="%1$s" id="%1$s" class="large-text code" rows="6" placeholder="destinataire1@example.com, destinataire2@example.com">%2$s</textarea>',
				esc_attr( $this->option_name ),
				esc_textarea( (string) $value )
			);
		}

		/**
		 * Sanitize recipients input.
		 *
		 * @param string $input Raw textarea input.
		 *
		 * @return string
		 */
		public function sanitize_recipients( string $input ): string {
			$emails = preg_split( '/[\r\n,;]+/', $input );
			$valid  = array();

			foreach ( (array) $emails as $email ) {
				$email = sanitize_email( trim( (string) $email ) );

				if ( $email && is_email( $email ) ) {
					$valid[ strtolower( $email ) ] = $email;
				}
			}

			return implode( ', ', $valid );
		}

		/**
		 * Render full settings page.
		 */
		public function render_settings_page(): void {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( esc_html__( 'Vous n\'avez pas les autorisations nécessaires pour accéder à cette page.', 'wsu-stock-notifier' ) );
			}
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'Notifications de mise à jour de stock', 'wsu-stock-notifier' ); ?></h1>
				<p class="description"><?php esc_html_e( 'Configurer les destinataires qui recevront les emails lorsque le stock d\'un produit WooCommerce est modifié.', 'wsu-stock-notifier' ); ?></p>
				<form action="options.php" method="post">
					<?php
					settings_fields( 'wsu_stock_notifier_settings' );
					do_settings_sections( 'wsu-stock-notifier' );
					submit_button( __( 'Enregistrer les modifications', 'wsu-stock-notifier' ) );
					?>
				</form>
			</div>
			<?php
		}
	}
}
