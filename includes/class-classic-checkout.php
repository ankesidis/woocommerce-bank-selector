<?php
/**
 * Classic checkout integration.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_Bank_Selector_Classic_Checkout
 */
class WC_Bank_Selector_Classic_Checkout {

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

		add_filter( 'woocommerce_gateway_description', array( $this, 'append_bank_selector' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Append bank selector inside the BACS payment box.
	 *
	 * @param string $description Gateway description HTML.
	 * @param string $gateway_id  Gateway ID.
	 * @return string
	 */
	public function append_bank_selector( string $description, string $gateway_id ): string {
		if ( 'bacs' !== $gateway_id || $this->is_blocks_checkout() || ! $this->bacs_helper->should_show_selector() ) {
			return $description;
		}

		return $description . $this->get_field_html();
	}

	/**
	 * Render bank account selector markup.
	 *
	 * @return string
	 */
	private function get_field_html(): string {
		$options         = $this->bacs_helper->get_account_options();
		$requires_choice = $this->bacs_helper->requires_selection();
		$field_name      = WC_Bank_Selector_BACS_Helper::FIELD_KEY;
		$selected        = isset( $_POST[ $field_name ] ) ? absint( wp_unslash( $_POST[ $field_name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $options ) ) {
			return '';
		}

		ob_start();

		echo '<div class="wc-bank-selector-field">';

		if ( ! $requires_choice ) {
			$keys = array_keys( $options );
			printf(
				'<input type="hidden" name="%1$s" id="%1$s" value="%2$s" />',
				esc_attr( $field_name ),
				esc_attr( (string) $keys[0] )
			);
		} else {
			echo '<p class="form-row form-row-wide validate-required" id="' . esc_attr( $field_name ) . '_field">';
			echo '<label for="' . esc_attr( $field_name ) . '">';
			echo esc_html( $this->bacs_helper->get_field_label() );
			echo '&nbsp;<abbr class="required" title="' . esc_attr__( 'required', 'woocommerce-bank-selector' ) . '">*</abbr>';
			echo '</label>';
			echo '<select name="' . esc_attr( $field_name ) . '" id="' . esc_attr( $field_name ) . '" class="wc-bank-selector-select" required>';
			echo '<option value="">' . esc_html__( 'Select a bank account&hellip;', 'woocommerce-bank-selector' ) . '</option>';

			foreach ( $options as $index => $label ) {
				printf(
					'<option value="%1$s" %2$s>%3$s</option>',
					esc_attr( (string) $index ),
					selected( $selected, $index, false ),
					esc_html( $label )
				);
			}

			echo '</select>';
			echo '</p>';
		}

		echo '</div>';

		return (string) ob_get_clean();
	}

	/**
	 * Enqueue classic checkout assets.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}

		if ( $this->is_blocks_checkout() ) {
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
