<?php
/**
 * Tracks WooCommerce stock changes and fires notifications.
 *
 * @package WooCommerceStockUpdateEmailNotifier
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WSU_Stock_Monitor' ) ) {
	class WSU_Stock_Monitor {
		/**
		 * Reference to main plugin instance.
		 */
		private WSU_Plugin $plugin;

		/**
		 * Cache of previous stock quantities keyed by product ID.
		 *
		 * @var array<int, array<string, mixed>>
		 */
		private array $previous_stock = array();

		/**
		 * Current order ID when reduce/restore stock is running.
		 */
		private ?int $current_order_id = null;

		/**
		 * Constructor.
		 *
		 * @param WSU_Plugin $plugin Plugin instance.
		 */
		public function __construct( WSU_Plugin $plugin ) {
			$this->plugin = $plugin;
		}

		/**
		 * Initialise hooks.
		 */
		public function init(): void {
			add_action( 'woocommerce_before_product_object_save', array( $this, 'snapshot_stock' ), 5 );
			add_action( 'woocommerce_after_product_object_save', array( $this, 'maybe_handle_stock_change' ), 20 );
			add_action( 'woocommerce_reduce_order_stock', array( $this, 'on_reduce_order_stock' ), 10, 1 );
			add_action( 'woocommerce_reduce_order_stock_completed', array( $this, 'on_reduce_order_stock_completed' ), 10, 1 );
			add_action( 'woocommerce_restore_order_stock', array( $this, 'on_restore_order_stock' ), 10, 2 );
		}

		/**
		 * Capture existing stock before WooCommerce persists the product.
		 *
		 * @param WC_Product $product Product about to be saved.
		 */
		public function snapshot_stock( WC_Product $product ): void {
			$product_id = $product->get_id();

			if ( $product_id <= 0 ) {
				return;
			}

			$stored_product = wc_get_product( $product_id );

			if ( ! $stored_product ) {
				return;
			}

			$this->previous_stock[ $product_id ] = array(
				'quantity'        => $this->normalize_quantity( $stored_product->get_stock_quantity() ),
				'backorders'      => $stored_product->get_backorders(),
				'allow_backorder' => $stored_product->backorders_allowed(),
				'was_managing'    => $stored_product->managing_stock(),
				'product_type'    => $stored_product->get_type(),
				'stock_status'    => $stored_product->get_stock_status(),
			);
		}

		/**
		 * Handle stock change after product has been saved.
		 *
		 * @param WC_Product $product Product that has been saved.
		 */
		public function maybe_handle_stock_change( WC_Product $product ): void {
			$product_id = $product->get_id();

			if ( $product_id <= 0 || ! isset( $this->previous_stock[ $product_id ] ) ) {
				return;
			}

			$snapshot = $this->previous_stock[ $product_id ];
			unset( $this->previous_stock[ $product_id ] );

			$new_quantity = $this->normalize_quantity( $product->get_stock_quantity() );
			$old_quantity = $snapshot['quantity'];

			$was_managing = (bool) $snapshot['was_managing'];
			$is_managing  = $product->managing_stock();

			if ( ! $was_managing && ! $is_managing ) {
				return;
			}

			if ( null === $new_quantity && null === $old_quantity ) {
				return;
			}

			if ( null !== $new_quantity && null !== $old_quantity && (float) $new_quantity === (float) $old_quantity ) {
				return;
			}

			if ( null === $new_quantity ) {
				// Stock management disabled. We only notify when it was previously managed and quantity known.
				return;
			}

			$context = $this->build_context( $product, $snapshot, $old_quantity, $new_quantity );

			if ( 0 === (int) $context['difference'] && 0.0 === (float) $context['difference_raw'] ) {
				return;
			}

			do_action( 'wsu_stock_notifier_stock_changed', $context, $product );
		}

		/**
		 * Set current order ID while WooCommerce reduces stock for an order.
		 *
		 * @param WC_Order $order Order whose stock is being reduced.
		 */
		public function on_reduce_order_stock( WC_Order $order ): void {
			$this->current_order_id = $order->get_id();
		}

		/**
		 * Reset order context once WooCommerce finishes reducing stock for an order.
		 *
		 * @param WC_Order $order Order that completed stock reduction.
		 */
		public function on_reduce_order_stock_completed( WC_Order $order ): void {
			// Only reset if this was the order we tracked.
			if ( $this->current_order_id === $order->get_id() ) {
				$this->current_order_id = null;
			}
		}

		/**
		 * Reset order context when WooCommerce restores order stock.
		 *
		 * @param WC_Order $order Order object.
		 * @param array    $items Restored items.
		 */
		public function on_restore_order_stock( WC_Order $order, array $items ): void {
			$this->current_order_id = null;
		}

		/**
		 * Build notification context.
		 *
		 * @param WC_Product           $product      Product instance after save.
		 * @param array<string, mixed> $snapshot     Snapshot data captured before save.
		 * @param float|null           $old_quantity Old quantity.
		 * @param float|null           $new_quantity New quantity.
		 *
		 * @return array<string, mixed>
		 */
		private function build_context( WC_Product $product, array $snapshot, ?float $old_quantity, ?float $new_quantity ): array {
			$timestamp       = current_time( 'timestamp' );
			$old             = null === $old_quantity ? null : (float) $old_quantity;
			$new             = null === $new_quantity ? null : (float) $new_quantity;
			$difference      = ( null === $new ? 0.0 : $new ) - ( null === $old ? 0.0 : $old );
			$formatted_diff  = sprintf( '%+s', wsu_stock_format_amount( $difference ) );
			$actor           = $this->get_actor_details();
			$source          = $this->determine_source();
			$variation_attrs = array();
			$parent_product  = null;

			if ( $product instanceof WC_Product_Variation ) {
				$variation_attrs = $product->get_attributes();
				$parent_id       = $product->get_parent_id();

				if ( $parent_id ) {
					$parent_product = wc_get_product( $parent_id );
				}
			}

			$context = array(
				'product_id'           => $product->get_id(),
				'product_name'         => $product->get_name(),
				'product_type'         => $product->get_type(),
				'parent_product'       => $parent_product,
				'sku'                  => $product->get_sku(),
				'old_stock'            => null === $old ? null : wsu_stock_format_amount( $old ),
				'new_stock'            => null === $new ? null : wsu_stock_format_amount( $new ),
				'difference'           => wsu_stock_format_amount( $difference ),
				'difference_raw'       => $difference,
				'difference_formatted' => $formatted_diff,
				'updated_at_gmt'       => current_time( 'mysql', true ),
				'updated_at_local'     => current_time( 'mysql' ),
				'updated_at_display'   => date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp ),
				'order_id'             => $this->current_order_id,
				'actor'                => $actor,
				'source'               => $source,
				'backorders'           => $product->get_backorders(),
				'backorders_allowed'   => $product->backorders_allowed(),
				'previous_stock_status'=> $snapshot['stock_status'] ?? null,
				'current_stock_status' => $product->get_stock_status(),
				'variation_attributes' => $variation_attrs,
				'product_edit_url'     => get_edit_post_link( $product->get_id() ),
				'product_public_url'   => get_permalink( $product->get_id() ),
				'settings_url'         => admin_url( 'admin.php?page=wsu-stock-notifier' ),
			);

			return $context;
		}

		/**
		 * Determine the origin of the stock modification.
		 *
		 * @return array{key:string,label:string}
		 */
		private function determine_source(): array {
			if ( $this->current_order_id ) {
				return array(
					'key'   => 'order',
					'label' => sprintf(
						/* translators: %s: order ID */
						esc_html__( 'Commande #%s', 'wsu-stock-notifier' ),
						$this->current_order_id
					),
				);
			}

			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return array(
					'key'   => 'rest_api',
					'label' => esc_html__( 'API REST WooCommerce', 'wsu-stock-notifier' ),
				);
			}

			if ( wp_doing_cron() ) {
				return array(
					'key'   => 'cron',
					'label' => esc_html__( 'Tâche planifiée (WP-Cron)', 'wsu-stock-notifier' ),
				);
			}

			if ( defined( 'WP_CLI' ) && WP_CLI ) {
				return array(
					'key'   => 'wp_cli',
					'label' => esc_html__( 'WP-CLI', 'wsu-stock-notifier' ),
				);
			}

			if ( is_admin() ) {
				return array(
					'key'   => 'dashboard',
					'label' => esc_html__( 'Tableau de bord WordPress', 'wsu-stock-notifier' ),
				);
			}

			if ( is_user_logged_in() ) {
				return array(
					'key'   => 'frontend_user',
					'label' => esc_html__( 'Interface publique', 'wsu-stock-notifier' ),
				);
			}

			return array(
				'key'   => 'system',
				'label' => esc_html__( 'Système', 'wsu-stock-notifier' ),
			);
		}

		/**
		 * Retrieve details about the actor that triggered the change.
		 *
		 * @return array<string, mixed>
		 */
		private function get_actor_details(): array {
			$user_id = get_current_user_id();

			if ( $user_id ) {
				$user = get_user_by( 'id', $user_id );

				if ( $user ) {
					return array(
						'id'    => $user->ID,
						'name'  => $user->display_name ?: $user->user_login,
						'email' => $user->user_email,
						'role'  => implode( ', ', $user->roles ),
					);
				}
			}

			if ( $this->current_order_id ) {
				$order = wc_get_order( $this->current_order_id );

				if ( $order ) {
					return array(
						'id'    => $order->get_customer_id(),
						'name'  => $order->get_formatted_billing_full_name(),
						'email' => $order->get_billing_email(),
						'role'  => esc_html__( 'Client (commande)', 'wsu-stock-notifier' ),
					);
				}
			}

			return array(
				'id'    => 0,
				'name'  => esc_html__( 'Automatisation', 'wsu-stock-notifier' ),
				'email' => '',
				'role'  => '',
			);
		}

		/**
		 * Normalise stock quantity.
		 *
		 * @param mixed $quantity Quantity value.
		 *
		 * @return float|null
		 */
		private function normalize_quantity( $quantity ): ?float {
			if ( null === $quantity || '' === $quantity ) {
				return null;
			}

			return (float) wc_stock_amount( $quantity );
		}
	}
}

if ( ! function_exists( 'wsu_stock_format_amount' ) ) {
	/**
	 * Helper to format stock amount without decimals when unnecessary.
	 *
	 * @param float $amount Amount to format.
	 *
	 * @return string
	 */
	function wsu_stock_format_amount( float $amount ): string {
		$formatted = wc_format_decimal( $amount, wc_get_price_decimals() );

		if ( strpos( $formatted, wc_get_price_decimal_separator() ) !== false ) {
			$formatted = rtrim( rtrim( $formatted, '0' ), wc_get_price_decimal_separator() );
		}

		return $formatted;
	}
}

if ( ! function_exists( 'wsu_stock_status_name' ) ) {
	/**
	 * Safe helper to retrieve the human readable stock status label.
	 *
	 * @param string|null $status Stock status slug.
	 *
	 * @return string
	 */
	function wsu_stock_status_name( ?string $status ): string {
		$status = $status ?: 'instock';

		if ( function_exists( 'wc_get_stock_status_name' ) ) {
			return wc_get_stock_status_name( $status );
		}

		$map = array(
			'instock'     => __( 'In stock', 'woocommerce' ),
			'outofstock'  => __( 'Out of stock', 'woocommerce' ),
			'onbackorder' => __( 'On backorder', 'woocommerce' ),
		);

		return $map[ $status ] ?? ucfirst( str_replace( '_', ' ', $status ) );
	}
}
