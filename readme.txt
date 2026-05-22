=== Gramota — EU Digital Identity for WooCommerce ===
Contributors: gramota
Tags: woocommerce, age verification, kyc, identity, eu digital identity wallet
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Verify customer identity, age, or KYC at checkout using the EU Digital Identity Wallet.

== Description ==

Gramota adds an identity-verification step to your WooCommerce checkout, powered by the EU Digital Identity Wallet (EUDIW). Before the customer can place an order, they scan a QR code with their wallet and disclose only the attributes you ask for — age over 18, age over 21, or basic KYC. Your store receives a yes/no result; the wallet contents never leave the customer's phone.

Designed for stores that sell age-restricted products (alcohol, vaping, gambling) or that need lightweight KYC for compliance reasons. No identity documents are uploaded; no personal data is stored on your site beyond a verification session id linked to the order.

The plugin embeds the Gramota verification widget at checkout and validates the result server-side, so customers cannot bypass the check by editing the page in the browser.

== Installation ==

1. Upload the `gramota-wp` folder to `/wp-content/plugins/`, or install via the WordPress plugin uploader.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **WooCommerce → Settings → Gramota**.
4. Paste your `gk_live_*` API key (sign up at https://gramota.eu to obtain one).
5. Pick a verification preset and save.
6. Visit your checkout page — the "Verify your identity" panel will appear above the payment block.

== Frequently Asked Questions ==

= Where do I get an API key? =

Sign up at https://gramota.eu and create one in the dashboard. Live keys start with `gk_live_`.

= Does Gramota see my customers' personal data? =

Only what your chosen preset requests. For `age-18` and `age-21` the wallet returns a single yes/no boolean. For `kyc-basic` it returns name and date of birth. No documents are uploaded.

= Can a customer bypass the check by editing the page? =

No. The plugin validates the verification status on the server before allowing the order to be placed.

= My store is on a staging site. Is there a test mode? =

Yes — there's a "Test mode" toggle in the settings tab. (The dedicated test environment hostname switches on once the Gramota test API is live; the toggle is wired now so you can flip it in advance.)

= How do I customize the widget look? =

The widget is loaded from a Gramota CDN. Advanced users can override the widget JS/CSS URLs from the settings tab to point at a self-hosted build.

== Changelog ==

= 0.1.0 =
* Initial release. WooCommerce settings tab, checkout panel, server-side verification gate.
