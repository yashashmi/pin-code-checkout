=== Postal Code Checkout Autofill ===
Contributors: taajirconnect
Tags: woocommerce, checkout, postal code, address autofill, city state
Requires at least: 6.6
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically fills the city and state during WooCommerce checkout from a country-aware postal-code dataset.

== Description ==

Postal Code Checkout Autofill looks up a shopper's city and state when they leave the postal-code field during WooCommerce checkout.

The plugin supports both WooCommerce Classic Checkout and Checkout Blocks. It reads the selected country together with the postal code, so the same postal code can be handled differently for different countries.

The initial release includes India postal-code data. The dataset is bundled with the plugin and imported automatically when the plugin is activated.

Accurate city and state values help WooCommerce apply state-based tax rules using a more complete checkout address. They also give shipping partners clearer address information for shipping labels, which can reduce address-related delivery problems.

The lookup runs locally against the site's database. The plugin does not send postal codes, addresses, or checkout data to an external service.

== Requirements ==

* WordPress 6.6 or newer.
* PHP 8.1 or newer.
* WooCommerce.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin, or install it from the WordPress.org Plugin Directory.
3. Activate Postal Code Checkout Autofill.
4. The bundled postal dataset is imported automatically during activation.
5. Open the WooCommerce checkout and enter a supported postal code.

== Usage ==

1. Select a supported country at checkout.
2. Enter the postal code.
3. Leave the postal-code field.
4. When a matching record exists, the city and state fields are filled automatically.

The shopper can edit the city or state afterward. A later postal-code lookup may replace those values again.

Unsupported countries, unknown postal codes, and temporarily unavailable datasets are skipped silently. Existing checkout values are preserved in those cases.

== Frequently Asked Questions ==

= Which countries are supported? =

The initial release includes India. Additional countries can be added in future plugin releases through the bundled dataset.

= Does this work with Checkout Blocks? =

Yes. The plugin supports both Checkout Blocks and the Classic Checkout shortcode.

= Does the plugin send checkout data to an external API? =

No. Postal-code lookups use the bundled dataset stored in the site's database.

= Can site owners upload or edit the postal dataset? =

No. The dataset is maintained by the plugin developer and delivered through plugin releases.

= What happens when no postal-code match is found? =

The plugin leaves the existing city and state values unchanged.

= How does this improve order processing? =

Completing the city and state fields can help WooCommerce calculate taxes according to the customer's state and provide shipping partners with a more accurate address for labels and delivery. Delivery outcomes still depend on the address entered by the customer and the shipping provider.

== Privacy ==

Postal-code lookups are processed locally on the site. The plugin does not transmit postal codes, addresses, or checkout details to an external service and does not create user profiles or tracking records.

== Changelog ==

= 0.1.1 =
* Added country-aware postal-code data and activation import.
* Added Classic Checkout and Checkout Blocks integration.
* Added city and state autofill from the bundled dataset.
