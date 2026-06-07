<?php
/**
 * WooCommerce Blocks checkout integration.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Assets\AssetDataRegistry;
use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;

/**
 * Class WC_Bank_Selector_Blocks_Integration
 */
class WC_Bank_Selector_Blocks_Integration {

	/**
	 * BACS helper instance.
	 *
	 * @var WC_Bank_Selector_BACS_Helper
	 */
	private $bacs_helper;

	/**
	 * Constructor.
	 *
	 * @param WC_Bank_Selector_BACS_Helper $bacs_helper BACS helper.
	 */
	public function __construct( WC_Bank_Selector_BACS_Helper $bacs_helper ) {
		$this->bacs_helper = $bacs_helper;

		add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'register_bacs_payment_method' ), 20 );
		add_action( 'woocommerce_blocks_checkout_enqueue_data', array( $this, 'add_checkout_data' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Replace core BACS blocks integration with our extended version.
	 *
	 * @param PaymentMethodRegistry $payment_method_registry Payment method registry.
	 * @return void
	 */
	public function register_bacs_payment_method( PaymentMethodRegistry $payment_method_registry ): void {
		if ( ! $this->bacs_helper->should_show_selector() ) {
			return;
		}

		if ( $payment_method_registry->is_registered( 'bacs' ) ) {
			$payment_method_registry->unregister( 'bacs' );
		}

		$payment_method_registry->register(
			new WC_Bank_Selector_BACS_Blocks_Payment_Method( $this->bacs_helper )
		);
	}

	/**
	 * Expose bank selector data to Blocks checkout scripts.
	 *
	 * @return void
	 */
	public function add_checkout_data(): void {
		if ( ! $this->bacs_helper->should_show_selector() ) {
			return;
		}

		if ( ! class_exists( Package::class ) ) {
			return;
		}

		/** @var AssetDataRegistry $asset_data_registry */
		$asset_data_registry = Package::container()->get( AssetDataRegistry::class );

		if ( $asset_data_registry->exists( 'woocommerceBankSelectorData' ) ) {
			return;
		}

		$asset_data_registry->add(
			'woocommerceBankSelectorData',
			array(
				'fieldKey'          => WC_Bank_Selector_BACS_Helper::FIELD_KEY,
				'label'             => $this->bacs_helper->get_field_label(),
				'placeholder'       => __( 'Select a bank account…', 'woocommerce-bank-selector' ),
				'accounts'          => $this->bacs_helper->get_accounts_for_js(),
				'requiresSelection' => $this->bacs_helper->requires_selection(),
				'i18n'              => WC_Bank_Selector_I18n::get_blocks_script_strings(),
			)
		);
	}

	/**
	 * Enqueue shared checkout styles on block checkout pages.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}

		if ( ! $this->is_blocks_checkout() ) {
			return;
		}

		if ( ! $this->bacs_helper->should_show_selector() ) {
			return;
		}

		wp_enqueue_style(
			'wc-bank-selector-checkout',
			WC_BANK_SELECTOR_URL . 'assets/css/checkout.css',
			array(),
			WC_BANK_SELECTOR_VERSION
		);
	}

	/**
	 * Whether the current checkout page uses the Checkout block.
	 *
	 * @return bool
	 */
	private function is_blocks_checkout(): bool {
		if ( ! is_checkout() ) {
			return false;
		}

		if ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' ) ) {
			return true;
		}

		return false;
	}
}
