# WooCommerce Bank Selector

A WordPress plugin that extends WooCommerce’s built-in **BACS (Direct Bank Transfer)** payment method so customers can choose which bank account to deposit into at checkout.

When the plugin is active and BACS is enabled with at least one bank account configured, the selector appears automatically — no extra settings page or toggle is required.

## What it does

WooCommerce BACS lets you configure multiple bank accounts, but by default it shows **all** of them to the customer after checkout. This plugin adds a **required dropdown** at checkout (when more than one account exists) so the customer picks the account they will use.

The selected account is:

- Validated before the order is placed
- Saved on the order as meta data
- Stored as a snapshot at order time (so later changes to BACS settings do not affect past orders)
- Used to filter which account details appear on the thank-you page, in emails, and in order views

If only **one** bank account is configured, it is selected automatically and no dropdown is shown.

## Features

- Works with **classic checkout** and **WooCommerce Blocks checkout**
- Uses existing BACS bank accounts from **WooCommerce → Settings → Payments → Direct bank transfer**
- No duplicate admin UI for managing accounts
- Required selection when multiple accounts are available
- Auto-selection when a single account is configured
- Order meta snapshot for historical accuracy
- HPOS (High-Performance Order Storage) compatible

## Requirements

- WordPress 6.0+
- WooCommerce 7.0+
- PHP 7.4+
- BACS payment gateway enabled with at least one valid bank account

## Installation

1. Copy the `woocommerce-bank-selector` folder to `wp-content/plugins/`.
2. Activate **WooCommerce Bank Selector** under **Plugins** in WordPress.
3. Configure bank accounts under **WooCommerce → Settings → Payments → Direct bank transfer (BACS)**.
4. Enable BACS and save your accounts.
5. Test checkout by selecting **Direct bank transfer** as the payment method.

## Configuration

Bank accounts are managed entirely in the standard WooCommerce BACS settings. Each account should include at least one of:

- Account name
- Account number
- Bank name
- IBAN

The plugin reads accounts from the `woocommerce_bacs_accounts` option and does not introduce a separate settings screen.

## Checkout behavior

### Multiple bank accounts

When BACS is selected and two or more accounts exist:

- A dropdown labeled **Select bank account for deposit** is shown
- The customer **must** choose an account before placing the order
- If they try to checkout without a selection, an error is displayed

### Single bank account

When only one valid account exists:

- No dropdown is shown
- That account is assigned to the order automatically

## Order data

The plugin stores the following order meta:

| Meta key | Description |
|----------|-------------|
| `_wc_bank_selector_account_index` | Index of the selected account in the BACS account list |
| `_wc_bank_selector_account_snapshot` | Copy of the account details at checkout time |

The checkout field name / payment data key is `wc_bank_selector_account`.

## Compatibility

- **Classic checkout** — selector rendered inside the BACS payment method description area
- **Blocks checkout** — extends the BACS payment method via WooCommerce Blocks payment method integration
- **HPOS** — declares compatibility with WooCommerce custom order tables
- **Translations** — text domain `woocommerce-bank-selector`; Greek (`el`) included

## Translations

The plugin uses the `woocommerce-bank-selector` text domain. Translation files live in `languages/`:

| File | Purpose |
|------|---------|
| `woocommerce-bank-selector.pot` | Template for translators |
| `woocommerce-bank-selector-el.po` | Greek translation (source) |
| `woocommerce-bank-selector-el.mo` | Greek translation (compiled) |

To add a new language, copy the `.pot` file to `woocommerce-bank-selector-{locale}.po`, translate the strings, then compile:

```bash
msgfmt -o languages/woocommerce-bank-selector-{locale}.mo languages/woocommerce-bank-selector-{locale}.po
```

You can also use [Loco Translate](https://wordpress.org/plugins/loco-translate/) or WP-CLI (`wp i18n make-pot`, `wp i18n make-mo`).

## Project structure

```
woocommerce-bank-selector/
├── assets/
│   ├── css/checkout.css          # Checkout selector styles
│   └── js/checkout-blocks.js     # Blocks checkout BACS extension
├── languages/                     # Translation files (.pot, .po, .mo)
│   ├── class-i18n.php                   # Text domain loader
│   ├── class-bacs-blocks-payment-method.php # Blocks payment method type
│   ├── class-blocks-integration.php       # Blocks data and registration
│   ├── class-classic-checkout.php         # Classic checkout integration
│   ├── class-order-handler.php            # Validation, meta, display filters
│   └── class-plugin.php                   # Plugin bootstrap
├── woocommerce-bank-selector.php  # Main plugin file
└── readme.txt                     # WordPress.org readme
```

## License

GPL-3.0-or-later — see [LICENSE](LICENSE).

## Author

[ankesidis](https://github.com/ankesidis)
