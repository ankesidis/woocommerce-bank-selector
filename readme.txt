=== WooCommerce Bank Selector ===
Contributors: Anastasios Kesidis
Tags: woocommerce, bank transfer, bacs, checkout, payment
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Let customers choose a bank account when paying via BACS (Direct Bank Transfer) at checkout.

== Description ==

WooCommerce Bank Selector extends the built-in **BACS (Direct Bank Transfer)** payment gateway. When a customer selects bank deposit at checkout, they can choose which configured bank account to use for the transfer.

The plugin works with both the classic WooCommerce checkout and the WooCommerce Blocks checkout.

= Features =

* Extends existing WooCommerce BACS bank accounts — no duplicate admin UI
* Dropdown selector shown when BACS is selected at checkout
* Selected account saved on the order with a snapshot for historical accuracy
* Only the chosen account is shown on the thank-you page, in emails, and in order details
* Auto-selects when only one bank account is configured

= Requirements =

* WordPress 6.0 or higher
* WooCommerce 7.0 or higher
* BACS payment gateway enabled with at least one bank account configured

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/woocommerce-bank-selector/` or install via Git.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **WooCommerce → Settings → Payments → Direct bank transfer (BACS)**.
4. Add your bank accounts and save changes.
5. Test checkout with BACS selected.

== Frequently Asked Questions ==

= Where do I manage bank accounts? =

Bank accounts are managed in **WooCommerce → Settings → Payments → Direct bank transfer (BACS)**, in the same place as standard WooCommerce BACS configuration.

= Does this work with the Checkout block? =

Yes. The plugin supports both classic checkout and WooCommerce Blocks checkout.

= What happens if I change bank accounts later? =

Existing orders keep a snapshot of the account details selected at checkout, so historical orders remain accurate.

== Changelog ==

= 1.0.0 =
* Initial release.
