=== 3rkadir-MinMax ===
Contributors: 3rkadir
Tags: woocommerce, minimum quantity, maximum quantity, order quantity, cart
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Requires Plugins: woocommerce
WC requires at least: 8.0
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Set minimum and maximum purchase quantities per product, per category or store-wide in WooCommerce, with a premium admin panel.

== Description ==

3rkadir-MinMax lets you control how many units of a product a customer can buy in WooCommerce. Set limits for a single product, for a whole category, or for the entire store. The plugin is lightweight, fast and translation ready.

Rules never conflict: **the most specific rule always wins.**

1. Product rule (highest priority)
2. Category rule
3. Global rule

If a product defines a minimum or a maximum, the category and global rules are ignored for that product. If it defines none, the category rule applies, and if there is no category rule either, the global rule applies.

= Features =

* Global minimum and maximum quantity
* Category limits, edited in bulk from one screen or on the category screen
* Product limits in a dedicated "Quantity Limits" product data tab
* Smart rule priority: product, then category, then global
* Validation when adding to the cart, when updating the cart and at checkout (Cart and Checkout Blocks included)
* The quantity field starts at the minimum, always steps by 1 and shows a clear message when the value is out of range
* Premium admin panel: a top bar with the 3R logo, summary cards, a rule priority overview, plus/minus quantity controls, category search, an unsaved changes warning and a sticky save bar
* WooCommerce HPOS compatible
* Translation ready (translations are delivered through translate.wordpress.org)

= Upgrading from an older version =

This plugin was previously distributed as "3r-MinMax" and under an earlier WooCommerce-prefixed name. When you activate 3rkadir-MinMax, the older copies are deactivated automatically and all your settings (global, category and product limits) are kept. You can delete the older copies afterwards.

== Installation ==

1. Upload the `3rkadir-minmax` folder to the `/wp-content/plugins/` directory, or install the zip file from Plugins > Add New.
2. Activate the plugin. WooCommerce must be installed and active.
3. Open the **3rkadir-MinMax** menu to set the global and category limits.
4. For product limits, edit a product and open **Product data > Quantity Limits**.

== Frequently Asked Questions ==

= Which rule is applied first? =

The product rule wins, then the category rule, then the global rule. If a higher level defines a minimum or a maximum, the lower levels are ignored for that product.

= What happens when a product is in several categories? =

For each category, the plugin uses its own rule, or the nearest parent category that has one. The strictest combination is applied: the highest minimum and the lowest maximum.

= Can I set only a minimum or only a maximum? =

Yes. An empty field or 0 means "no limit".

= How do variable products work? =

Rules are defined on the parent product and apply to all of its variations. Cart validation counts the total quantity of all variations of the same product.

= Why does the quantity field always step by 1? =

In this version the quantity field always increases by 1. Quantity multiples are planned for a future version.

= Are my settings kept if I remove the older plugin versions? =

Yes. The plugin uses the same database keys as the older versions, so nothing is lost.

= Is it compatible with WooCommerce HPOS? =

Yes. High-Performance Order Storage and the Cart and Checkout Blocks are supported.

== Changelog ==

= 2.1.0 =
* Renamed to 3rkadir-MinMax (text domain and slug: 3rkadir-minmax).
* Security hardening: quantity values are sanitized and capped, bulk category input is limited.
* Older versions (3r-MinMax and the earlier WooCommerce-prefixed version) are deactivated automatically on activation; settings are kept.

= 2.0.0 =
* New premium admin panel with a 3R top bar, summary cards, priority overview, plus/minus controls, category search and unsaved changes warning.
* The settings page is now a top-level menu independent of WooCommerce; old page URLs redirect to it.

= 1.0.1 =
* Fixed a fatal error when two copies of the plugin were installed and a settings page access error.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 2.1.0 =
New name and slug (3rkadir-MinMax). Older versions are deactivated automatically and your settings are kept.
