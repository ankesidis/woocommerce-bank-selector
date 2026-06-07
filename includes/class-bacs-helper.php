<?php
/**
 * BACS accounts helper.
 *
 * @package WooCommerceBankSelector
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WC_Bank_Selector_BACS_Helper
 */
class WC_Bank_Selector_BACS_Helper {

	/**
	 * Order meta key for selected account index.
	 */
	public const META_ACCOUNT_INDEX = '_wc_bank_selector_account_index';

	/**
	 * Order meta key for account snapshot at order time.
	 */
	public const META_ACCOUNT_SNAPSHOT = '_wc_bank_selector_account_snapshot';

	/**
	 * POST/request key for selected account.
	 */
	public const FIELD_KEY = 'wc_bank_selector_account';

	/**
	 * Checkout extension namespace for Blocks.
	 */
	public const BLOCKS_NAMESPACE = 'woocommerce-bank-selector';

	/**
	 * Get raw BACS accounts from WooCommerce settings.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function get_accounts(): array {
		$accounts = get_option( 'woocommerce_bacs_accounts', array() );

		if ( ! is_array( $accounts ) ) {
			return array();
		}

		$valid = array();

		foreach ( $accounts as $account ) {
			if ( ! is_array( $account ) ) {
				continue;
			}

			if ( ! $this->is_valid_account( $account ) ) {
				continue;
			}

			$valid[] = $this->sanitize_account( $account );
		}

		$indexed = array();

		foreach ( array_values( $valid ) as $index => $account ) {
			$indexed[ (int) $index ] = $account;
		}

		return $indexed;
	}

	/**
	 * Get accounts formatted for select options.
	 *
	 * @return array<int, string>
	 */
	public function get_account_options(): array {
		$options = array();

		foreach ( $this->get_accounts() as $index => $account ) {
			$options[ $index ] = $this->format_account_label( $account );
		}

		return $options;
	}

	/**
	 * Get a single account by its index.
	 *
	 * @param int $index Account index.
	 * @return array<string, string>|null
	 */
	public function get_account_by_index( int $index ): ?array {
		$accounts = $this->get_accounts();

		return $accounts[ $index ] ?? null;
	}

	/**
	 * Whether the selector should appear at checkout.
	 *
	 * @return bool
	 */
	public function should_show_selector(): bool {
		return count( $this->get_accounts() ) > 0;
	}

	/**
	 * Whether the customer must explicitly choose an account.
	 *
	 * @return bool
	 */
	public function requires_selection(): bool {
		return $this->should_show_selector() && count( $this->get_accounts() ) > 1;
	}

	/**
	 * Resolve the account index to store on the order.
	 *
	 * @param int|null $requested_index Selected index from checkout.
	 * @return int|null
	 */
	public function resolve_account_index( ?int $requested_index ): ?int {
		$accounts = $this->get_accounts();

		if ( empty( $accounts ) ) {
			return null;
		}

		if ( 1 === count( $accounts ) ) {
			$keys = array_keys( $accounts );
			return (int) $keys[0];
		}

		if ( null === $requested_index || ! isset( $accounts[ $requested_index ] ) ) {
			return null;
		}

		return $requested_index;
	}

	/**
	 * Get the checkout field label.
	 *
	 * @return string
	 */
	public function get_field_label(): string {
		$label = __( 'Select bank account for deposit', 'woocommerce-bank-selector' );

		/**
		 * Filter the bank selector field label.
		 *
		 * @param string $label Field label.
		 */
		return apply_filters( 'wc_bank_selector_field_label', $label );
	}

	/**
	 * Format account label for display in select options.
	 *
	 * @param array<string, string> $account Account data.
	 * @return string
	 */
	public function format_account_label( array $account ): string {
		$label = trim( (string) ( $account['bank_name'] ?? '' ) );

		if ( '' === $label && ! empty( $account['account_name'] ) ) {
			$label = trim( (string) $account['account_name'] );
		}

		/**
		 * Filter the formatted account label.
		 *
		 * @param string               $label   Formatted label.
		 * @param array<string,string> $account Account data.
		 */
		return apply_filters( 'wc_bank_selector_account_label_format', $label, $account );
	}

	/**
	 * Prepare account data for JS localization.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_accounts_for_js(): array {
		$data = array();

		foreach ( $this->get_account_options() as $index => $label ) {
			$data[] = array(
				'value' => (string) $index,
				'label' => $label,
			);
		}

		return $data;
	}

	/**
	 * Validate account has minimum required data.
	 *
	 * @param array<string, mixed> $account Account data.
	 * @return bool
	 */
	private function is_valid_account( array $account ): bool {
		$account_name   = trim( (string) ( $account['account_name'] ?? '' ) );
		$account_number = trim( (string) ( $account['account_number'] ?? '' ) );
		$bank_name      = trim( (string) ( $account['bank_name'] ?? '' ) );
		$iban           = trim( (string) ( $account['iban'] ?? '' ) );

		return '' !== $account_name
			|| '' !== $account_number
			|| '' !== $bank_name
			|| '' !== $iban;
	}

	/**
	 * Sanitize account fields.
	 *
	 * @param array<string, mixed> $account Account data.
	 * @return array<string, string>
	 */
	private function sanitize_account( array $account ): array {
		return array(
			'account_name'   => sanitize_text_field( (string) ( $account['account_name'] ?? '' ) ),
			'account_number' => sanitize_text_field( (string) ( $account['account_number'] ?? '' ) ),
			'bank_name'      => sanitize_text_field( (string) ( $account['bank_name'] ?? '' ) ),
			'sort_code'      => sanitize_text_field( (string) ( $account['sort_code'] ?? '' ) ),
			'iban'           => sanitize_text_field( (string) ( $account['iban'] ?? '' ) ),
			'bic'            => sanitize_text_field( (string) ( $account['bic'] ?? '' ) ),
		);
	}
}
