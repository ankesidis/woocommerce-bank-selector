<?php
/**
 * Order validation, meta persistence, and display filters.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_Bank_Selector_Order_Handler
 */
class WC_Bank_Selector_Order_Handler {

	/**
	 * BACS helper instance.
	 *
	 * @var WC_Bank_Selector_BACS_Helper
	 */
	private $bacs_helper;

	/**
	 * Pending Store API checkout request for validation.
	 *
	 * @var WP_REST_Request|null
	 */
	private $pending_checkout_request = null;

	/**
	 * Constructor.
	 *
	 * @param WC_Bank_Selector_BACS_Helper $bacs_helper BACS helper.
	 */
	public function __construct( WC_Bank_Selector_BACS_Helper $bacs_helper ) {
		$this->bacs_helper = $bacs_helper;

		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_classic_checkout_data' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'capture_checkout_request' ), 1, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_blocks_checkout' ), 5, 2 );
		add_action( 'woocommerce_checkout_validate_order_before_payment', array( $this, 'validate_blocks_order_before_payment' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_from_classic_checkout' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_from_blocks_checkout' ), 10, 2 );

		add_filter( 'woocommerce_bacs_accounts', array( $this, 'filter_accounts_for_order' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'render_admin_order_details' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_customer_order_details' ) );
	}

	/**
	 * Validate classic checkout posted data.
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Validation errors.
	 * @return void
	 */
	public function validate_classic_checkout_data( array $data, WP_Error $errors ): void {
		if ( 'bacs' !== ( $data['payment_method'] ?? '' ) || ! $this->bacs_helper->requires_selection() ) {
			return;
		}

		if ( null === $this->bacs_helper->resolve_account_index( $this->get_requested_index_from_post() ) ) {
			$errors->add(
				'wc_bank_selector_account',
				__( 'Please select a bank account for your deposit.', 'woocommerce-bank-selector' )
			);
		}
	}

	/**
	 * Store the current Store API checkout request for later validation.
	 *
	 * @param WC_Order        $order   Order object.
	 * @param WP_REST_Request $request Request object.
	 * @return void
	 */
	public function capture_checkout_request( WC_Order $order, WP_REST_Request $request ): void {
		$this->pending_checkout_request = $request;
	}

	/**
	 * Validate Blocks checkout submission before the order is saved.
	 *
	 * @param WC_Order        $order   Order object.
	 * @param WP_REST_Request $request Request object.
	 * @return void
	 */
	public function validate_blocks_checkout( WC_Order $order, WP_REST_Request $request ): void {
		if ( 'bacs' !== $order->get_payment_method() || ! $this->bacs_helper->requires_selection() ) {
			return;
		}

		if ( null === $this->bacs_helper->resolve_account_index( $this->get_requested_index_from_request( $request ) ) ) {
			$this->throw_blocks_validation_error();
		}
	}

	/**
	 * Validate Blocks checkout before payment is attempted.
	 *
	 * @param WC_Order $order             Order object.
	 * @param WP_Error $validation_errors Validation errors.
	 * @return void
	 */
	public function validate_blocks_order_before_payment( WC_Order $order, WP_Error $validation_errors ): void {
		if ( 'bacs' !== $order->get_payment_method() || ! $this->bacs_helper->requires_selection() ) {
			return;
		}

		$request = $this->pending_checkout_request;

		if ( ! $request instanceof WP_REST_Request ) {
			return;
		}

		if ( null === $this->bacs_helper->resolve_account_index( $this->get_requested_index_from_request( $request ) ) ) {
			$validation_errors->add(
				'wc_bank_selector_account',
				__( 'Please select a bank account for your deposit.', 'woocommerce-bank-selector' )
			);
		}
	}

	/**
	 * Save selected account from classic checkout.
	 *
	 * @param WC_Order $order Order object.
	 * @param array    $data  Checkout data.
	 * @return void
	 */
	public function save_from_classic_checkout( WC_Order $order, array $data ): void {
		if ( 'bacs' !== $order->get_payment_method() ) {
			return;
		}

		if ( ! $this->bacs_helper->should_show_selector() ) {
			return;
		}

		$index = $this->bacs_helper->resolve_account_index( $this->get_requested_index_from_post() );

		if ( null === $index ) {
			return;
		}

		$this->persist_account_selection( $order, $index );
	}

	/**
	 * Save selected account from Blocks / Store API checkout.
	 *
	 * @param WC_Order        $order   Order object.
	 * @param WP_REST_Request $request Request object.
	 * @return void
	 */
	public function save_from_blocks_checkout( WC_Order $order, WP_REST_Request $request ): void {
		if ( 'bacs' !== $order->get_payment_method() ) {
			return;
		}

		if ( ! $this->bacs_helper->should_show_selector() ) {
			return;
		}

		$index = $this->get_requested_index_from_request( $request );

		$resolved = $this->bacs_helper->resolve_account_index( $index );

		if ( null === $resolved ) {
			if ( $this->bacs_helper->requires_selection() ) {
				$this->throw_blocks_validation_error();
			}
			return;
		}

		$this->persist_account_selection( $order, $resolved );
	}

	/**
	 * Filter BACS accounts to only the selected account for an order.
	 *
	 * @param array<int, array<string, string>> $accounts Account list.
	 * @param int                               $order_id Order ID.
	 * @return array<int, array<string, string>>
	 */
	public function filter_accounts_for_order( array $accounts, int $order_id ): array {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			return $accounts;
		}

		$snapshot = $this->get_account_snapshot( $order );

		if ( null === $snapshot ) {
			return $accounts;
		}

		return array( $snapshot );
	}

	/**
	 * Render selected account in admin order screen.
	 *
	 * @param WC_Order $order Order object.
	 * @return void
	 */
	public function render_admin_order_details( WC_Order $order ): void {
		if ( 'bacs' !== $order->get_payment_method() ) {
			return;
		}

		$snapshot = $this->get_account_snapshot( $order );

		if ( null === $snapshot ) {
			return;
		}

		echo '<div class="wc-bank-selector-admin-order-details">';
		echo '<p><strong>' . esc_html__( 'Selected bank account', 'woocommerce-bank-selector' ) . '</strong></p>';
		echo wp_kses_post( $this->render_account_html( $snapshot ) );
		echo '</div>';
	}

	/**
	 * Render selected account on customer order details page.
	 *
	 * @param WC_Order $order Order object.
	 * @return void
	 */
	public function render_customer_order_details( WC_Order $order ): void {
		if ( is_wc_endpoint_url( 'order-received' ) || ! is_account_page() ) {
			return;
		}

		if ( 'bacs' !== $order->get_payment_method() ) {
			return;
		}

		$snapshot = $this->get_account_snapshot( $order );

		if ( null === $snapshot ) {
			return;
		}

		echo '<section class="woocommerce-bank-selector-order-details">';
		echo '<h2 class="woocommerce-order-details__title">' . esc_html__( 'Selected bank account', 'woocommerce-bank-selector' ) . '</h2>';
		echo wp_kses_post( $this->render_account_html( $snapshot ) );
		echo '</section>';
	}

	/**
	 * Persist account selection on the order.
	 *
	 * @param WC_Order $order Order object.
	 * @param int      $index Account index.
	 * @return void
	 */
	private function persist_account_selection( WC_Order $order, int $index ): void {
		$account = $this->bacs_helper->get_account_by_index( $index );

		if ( null === $account ) {
			return;
		}

		$order->update_meta_data( WC_Bank_Selector_BACS_Helper::META_ACCOUNT_INDEX, $index );
		$order->update_meta_data( WC_Bank_Selector_BACS_Helper::META_ACCOUNT_SNAPSHOT, $account );
	}

	/**
	 * Get stored account snapshot from order meta.
	 *
	 * @param WC_Order $order Order object.
	 * @return array<string, string>|null
	 */
	private function get_account_snapshot( WC_Order $order ): ?array {
		$snapshot = $order->get_meta( WC_Bank_Selector_BACS_Helper::META_ACCOUNT_SNAPSHOT, true );

		if ( ! is_array( $snapshot ) || empty( $snapshot ) ) {
			return null;
		}

		return array(
			'account_name'   => sanitize_text_field( (string) ( $snapshot['account_name'] ?? '' ) ),
			'account_number' => sanitize_text_field( (string) ( $snapshot['account_number'] ?? '' ) ),
			'bank_name'      => sanitize_text_field( (string) ( $snapshot['bank_name'] ?? '' ) ),
			'sort_code'      => sanitize_text_field( (string) ( $snapshot['sort_code'] ?? '' ) ),
			'iban'           => sanitize_text_field( (string) ( $snapshot['iban'] ?? '' ) ),
			'bic'            => sanitize_text_field( (string) ( $snapshot['bic'] ?? '' ) ),
		);
	}

	/**
	 * Render account details as HTML list.
	 *
	 * @param array<string, string> $account Account data.
	 * @return string
	 */
	private function render_account_html( array $account ): string {
		$rows = array();

		if ( ! empty( $account['account_name'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'Account name', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['account_name'] ) . '</li>';
		}

		if ( ! empty( $account['bank_name'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'Bank', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['bank_name'] ) . '</li>';
		}

		if ( ! empty( $account['account_number'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'Account number', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['account_number'] ) . '</li>';
		}

		if ( ! empty( $account['sort_code'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'Sort code', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['sort_code'] ) . '</li>';
		}

		if ( ! empty( $account['iban'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'IBAN', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['iban'] ) . '</li>';
		}

		if ( ! empty( $account['bic'] ) ) {
			$rows[] = '<li><strong>' . esc_html__( 'BIC', 'woocommerce-bank-selector' ) . ':</strong> ' . esc_html( $account['bic'] ) . '</li>';
		}

		if ( empty( $rows ) ) {
			return '';
		}

		return '<ul class="wc-bank-selector-account-details">' . implode( '', $rows ) . '</ul>';
	}

	/**
	 * Get requested account index from POST data.
	 *
	 * @return int|null
	 */
	private function get_requested_index_from_post(): ?int {
		if ( ! isset( $_POST[ WC_Bank_Selector_BACS_Helper::FIELD_KEY ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return null;
		}

		$value = wc_clean( wp_unslash( $_POST[ WC_Bank_Selector_BACS_Helper::FIELD_KEY ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $value ) {
			return null;
		}

		return absint( $value );
	}

	/**
	 * Get requested account index from a Store API checkout request.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return int|null
	 */
	private function get_requested_index_from_request( WP_REST_Request $request ): ?int {
		$index = $this->get_requested_index_from_payment_data( $request );

		if ( null !== $index ) {
			return $index;
		}

		return $this->get_requested_index_from_extensions( $request );
	}

	/**
	 * Get requested account index from Blocks payment_data payload.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return int|null
	 */
	private function get_requested_index_from_payment_data( WP_REST_Request $request ): ?int {
		$payment_data = $request->get_param( 'payment_data' );

		if ( ! is_array( $payment_data ) ) {
			return null;
		}

		foreach ( $payment_data as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$key = isset( $entry['key'] ) ? (string) $entry['key'] : '';

			if ( WC_Bank_Selector_BACS_Helper::FIELD_KEY !== $key ) {
				continue;
			}

			$value = isset( $entry['value'] ) ? (string) $entry['value'] : '';

			return '' === $value ? null : absint( $value );
		}

		return null;
	}

	/**
	 * Get requested account index from Blocks extensions payload.
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return int|null
	 */
	private function get_requested_index_from_extensions( WP_REST_Request $request ): ?int {
		$extensions = $request->get_param( 'extensions' );

		if ( ! is_array( $extensions ) ) {
			return null;
		}

		$namespace = $extensions[ WC_Bank_Selector_BACS_Helper::BLOCKS_NAMESPACE ] ?? null;

		if ( ! is_array( $namespace ) ) {
			return null;
		}

		$raw_index = $namespace[ WC_Bank_Selector_BACS_Helper::FIELD_KEY ] ?? '';

		return '' === $raw_index ? null : absint( $raw_index );
	}

	/**
	 * Throw a Store API validation error for Blocks checkout.
	 *
	 * @return void
	 */
	private function throw_blocks_validation_error(): void {
		$message = esc_html__( 'Please select a bank account for your deposit.', 'woocommerce-bank-selector' );

		if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'woocommerce_bank_selector_missing_account',
				$message,
				400
			);
		}

		throw new Exception( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}
}
