<?php
/**
 * Internationalization helpers.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_Bank_Selector_I18n
 */
class WC_Bank_Selector_I18n {

	/**
	 * Plugin text domain.
	 */
	public const TEXT_DOMAIN = 'woocommerce-bank-selector';

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	public static function load_textdomain(): void {
		load_plugin_textdomain(
			self::TEXT_DOMAIN,
			false,
			dirname( plugin_basename( WC_BANK_SELECTOR_FILE ) ) . '/languages'
		);
	}

	/**
	 * Strings passed to the Blocks checkout script (already translated server-side).
	 *
	 * @return array<string, string>
	 */
	public static function get_blocks_script_strings(): array {
		return array(
			'validationError' => __( 'Please select a bank account for your deposit.', self::TEXT_DOMAIN ),
			'required'        => __( 'required', self::TEXT_DOMAIN ),
			'placeholder'     => __( 'Select a bank account…', self::TEXT_DOMAIN ),
			'fieldLabel'      => __( 'Select bank account for deposit', self::TEXT_DOMAIN ),
		);
	}
}
