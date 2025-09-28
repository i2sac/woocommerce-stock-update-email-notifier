<?php
/**
 * WooCommerce email for stock updates.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WSU_Email_Stock_Update' ) ) {
	class WSU_Email_Stock_Update extends WC_Email {
		/**
		 * Main plugin instance.
		 */
		protected WSU_Plugin $plugin;

		/**
		 * Stock change context data.
		 *
		 * @var array<string, mixed>
		 */
		protected array $context = array();

		/**
		 * Constructor.
		 *
		 * @param WSU_Plugin $plugin Plugin instance.
		 */
		public function __construct( WSU_Plugin $plugin ) {
			$this->plugin         = $plugin;
			$this->id             = 'wsu_stock_update';
			$this->title          = __( 'Notification de mise à jour du stock', 'wsu-stock-notifier' );
			$this->description    = __( 'Envoyé aux destinataires configurés lorsque le stock d\'un produit WooCommerce est modifié.', 'wsu-stock-notifier' );
			$this->heading        = __( 'Mise à jour du stock', 'wsu-stock-notifier' );
			$this->subject        = __( '[{site_title}] Mise à jour du stock : {product_name}', 'wsu-stock-notifier' );
			$this->template_html  = 'emails/stock-update-notification.php';
			$this->template_plain = 'emails/plain/stock-update-notification.php';
			$this->template_base  = trailingslashit( WSU_PLUGIN_PATH . 'templates/' );
			$this->placeholders   = array(
				'{site_title}'   => $this->get_blogname(),
				'{product_name}' => __( 'Produit', 'wsu-stock-notifier' ),
			);

			$this->customer_email = false;

			parent::__construct();

			$this->recipient = $this->plugin->get_recipient_string();
		}

		/**
		 * Trigger the sending of this email.
		 *
		 * @param array<string, mixed> $context Context payload describing the stock change.
		 * @param WC_Product           $product Product whose stock has changed.
		 */
		public function trigger( array $context, WC_Product $product ): void {
			$this->context = $context;
			$this->object  = $product;

			$this->recipient = $this->plugin->get_recipient_string();

			if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
				return;
			}

			$this->placeholders['{product_name}'] = $context['product_name'] ?? $product->get_name();
			$this->placeholders['{difference}']   = $context['difference_formatted'] ?? '';

			$this->setup_locale();
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			$this->restore_locale();
		}

		/**
		 * Initialise form fields displayed in WooCommerce email settings.
		 */
		public function init_form_fields(): void {
			$this->form_fields = array(
				'enabled'  => array(
					'title'   => __( 'Activer/Désactiver', 'wsu-stock-notifier' ),
					'type'    => 'checkbox',
					'label'   => __( 'Activer cette notification par email', 'wsu-stock-notifier' ),
					'default' => 'yes',
				),
				'subject'  => array(
					'title'       => __( 'Sujet', 'wsu-stock-notifier' ),
					'type'        => 'text',
					'description' => sprintf(
						/* translators: %s placeholders list */
						esc_html__( 'Disponible: %s', 'wsu-stock-notifier' ),
						esc_html__( '{site_title}, {product_name}, {difference}', 'wsu-stock-notifier' )
					),
					'placeholder' => $this->subject,
					'default'     => '',
				),
				'heading' => array(
					'title'       => __( 'Titre de l\'email', 'wsu-stock-notifier' ),
					'type'        => 'text',
					'description' => __( 'Texte affiché en haut de l\'email.', 'wsu-stock-notifier' ),
					'placeholder' => $this->heading,
					'default'     => '',
				),
				'note'    => array(
					'title'       => __( 'Destinataires', 'wsu-stock-notifier' ),
					'type'        => 'title',
					'description' => sprintf(
						/* translators: %s: settings page URL */
						esc_html__( 'Les destinataires sont gérés depuis la page <a href="%s">Notifications de stock</a>.', 'wsu-stock-notifier' ),
						esc_url( admin_url( 'admin.php?page=wsu-stock-notifier' ) )
					),
				),
			);
		}

		/**
		 * Get email HTML content.
		 *
		 * @return string
		 */
		public function get_content_html(): string {
			return wc_get_template_html(
				$this->template_html,
				array(
					'email_heading' => $this->get_heading(),
					'context'       => $this->context,
					'email'         => $this,
					'sent_to_admin' => false,
					'plain_text'    => false,
				),
				'',
				$this->template_base
			);
		}

		/**
		 * Get email plain text content.
		 *
		 * @return string
		 */
		public function get_content_plain(): string {
			return wc_get_template_html(
				$this->template_plain,
				array(
					'email_heading' => $this->get_heading(),
					'context'       => $this->context,
					'email'         => $this,
					'sent_to_admin' => false,
					'plain_text'    => true,
				),
				'',
				$this->template_base
			);
		}

		/**
		 * Default subject if not customised.
		 *
		 * @return string
		 */
		public function get_default_subject(): string {
			return __( '[{site_title}] Mise à jour du stock : {product_name}', 'wsu-stock-notifier' );
		}

		/**
		 * Default heading if not customised.
		 *
		 * @return string
		 */
		public function get_default_heading(): string {
			return __( 'Mise à jour du stock', 'wsu-stock-notifier' );
		}
	}
}
