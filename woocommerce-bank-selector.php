<?php
/**
 * Plugin Name:       WooCommerce Bank Selector
 * Plugin URI:        https://github.com/ankesidis/woocommerce-bank-selector
 * Description:       Lets customers choose a bank account when paying via BACS (Direct Bank Transfer) at checkout.
 * Version:           1.0.9
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Anastasios Kesidis
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       woocommerce-bank-selector
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

define( 'WC_BANK_SELECTOR_VERSION', '1.0.9' );
define( 'WC_BANK_SELECTOR_FILE', __FILE__ );
define( 'WC_BANK_SELECTOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'WC_BANK_SELECTOR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WC_BANK_SELECTOR_FILE, true );
		}
	}
);

add_action(
	'init',
	static function () {
		WC_Bank_Selector_I18n::load_textdomain();
	}
);

/**
 * Load plugin after WooCommerce is available.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'WooCommerce Bank Selector requires WooCommerce to be installed and active.', 'woocommerce-bank-selector' );
					echo '</p></div>';
				}
			);
			return;
		}

		require_once WC_BANK_SELECTOR_PATH . 'includes/class-i18n.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-bacs-helper.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-order-handler.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-classic-checkout.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-bacs-blocks-payment-method.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-blocks-integration.php';
		require_once WC_BANK_SELECTOR_PATH . 'includes/class-plugin.php';

		WC_Bank_Selector_Plugin::instance();
	},
	9
);
