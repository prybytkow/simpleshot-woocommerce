=== Simple Shot ===
Contributors: prybytkow
Donate link: https://prybytkow.ru/
Tags: woocommerce, product images, api, photo upload, simpleshot
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Author: Aliaksei Prybytkou <prybytkow@gmail.com>
Author URI: https://prybytkow.ru/

Accept product photos from the Simple Shot desktop app and attach them to WooCommerce products.

== Description ==

Simple Shot connects the [Simple Shot](https://github.com/prybytkow/simple-shot) desktop capture app to your WooCommerce catalog.

* Secure Bearer API key (plugin key, not a WordPress application password)
* Upload JPEG / PNG / WebP as product cover or gallery
* Uses the native Media Library and WooCommerce product images
* Optional archive copies under `uploads/simpleshot/{product_id}/`

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `simpleshot` plugin folder to `/wp-content/plugins/`, or use Plugins → Add New → Upload.
3. Activate **Simple Shot**.
4. Open **WooCommerce → Simple Shot**, copy the API key, and configure options.

API endpoint: `{siteUrl}/wp-json/simpleshot/v1/api`

== Frequently Asked Questions ==

= Does this work without WooCommerce? =

No. Products and galleries require WooCommerce.

= What authorization header is used? =

`Authorization: Bearer <api-key>` from the plugin settings page.

== Changelog ==

= 1.0.0 =
* Initial release
