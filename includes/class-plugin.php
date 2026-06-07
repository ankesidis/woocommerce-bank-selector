<?php
/**
 * Main plugin bootstrap class.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_Bank_Selector_Plugin
 */
class WC_Bank_Selector_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var WC_Bank_Selector_Plugin|null
	 */
	private static $instance = null;

	/**
	 * BACS helper instance.
	 *
	 * @var WC_Bank_Selector_BACS_Helper
	 */
	public $bacs_helper;

	/**
	 * Get singleton instance.
	 *
	 * @return WC_Bank_Selector_Plugin
	 */
	public static function instance(): WC_Bank_Selector_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->bacs_helper = new WC_Bank_Selector_BACS_Helper();

		new WC_Bank_Selector_Order_Handler( $this->bacs_helper );
		new WC_Bank_Selector_Classic_Checkout( $this->bacs_helper );
		new WC_Bank_Selector_Blocks_Integration( $this->bacs_helper );
	}
}
