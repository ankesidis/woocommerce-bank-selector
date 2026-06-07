<?php
/**
 * BACS payment method type for WooCommerce Blocks checkout.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Class WC_Bank_Selector_BACS_Blocks_Payment_Method
 */
class WC_Bank_Selector_BACS_Blocks_Payment_Method extends AbstractPaymentMethodType {

	/**
	 * Payment method name (must match WC_Gateway_BACS::ID).
	 *
	 * @var string
	 */
	protected $name = 'bacs';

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
	}

	/**
	 * Initialize payment method settings.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_bacs_settings', array() );
	}

	/**
	 * Whether this payment method is active.
	 *
	 * @return bool
	 */
	public function is_active() {
		return filter_var( $this->get_setting( 'enabled', false ), FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Script handles for frontend checkout.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		$this->register_script();

		return array( 'wc-bank-selector-bacs' );
	}

	/**
	 * Script handles for block editor preview.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles_for_admin() {
		return $this->get_payment_method_script_handles();
	}

	/**
	 * Data exposed to the BACS payment method script.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data() {
		return array(
			'title'       => $this->get_setting( 'title' ),
			'description' => $this->get_setting( 'description' ),
			'supports'    => $this->get_supported_features(),
		);
	}

	/**
	 * Register the custom BACS blocks script.
	 *
	 * @return void
	 */
	private function register_script(): void {
		if ( wp_script_is( 'wc-bank-selector-bacs', 'registered' ) ) {
			return;
		}

		wp_register_script(
			'wc-bank-selector-bacs',
			WC_BANK_SELECTOR_URL . 'assets/js/checkout-blocks.js',
			array(
				'wc-blocks-registry',
				'wc-sanitize',
				'wc-settings',
				'wp-element',
				'wp-html-entities',
				'wp-i18n',
			),
			WC_BANK_SELECTOR_VERSION,
			true
		);

		wp_set_script_translations(
			'wc-bank-selector-bacs',
			'woocommerce-bank-selector',
			dirname( WC_BANK_SELECTOR_FILE ) . '/languages'
		);
	}
}
