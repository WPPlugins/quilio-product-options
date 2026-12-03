=== Quilio Product Options – Product Add-Ons & Price Calculator for WooCommerce ===
Contributors: fixora
Tags: product addons, product options, extra product options, price calculator, woocommerce product addons
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Product add-ons with prices in the free version: extra product options, conditional logic and a live total. Price calculator formulas in Pro.

== Description ==

**Option prices are free here.** Many product addons plugins charge for prices – Quilio doesn't. Add paid extras, conditional fields and a live total. No limits, no ads, no tracking.

**Moving from another plugin?** Import your field groups from Advanced Product Fields, Extra Product Options (ThemeHigh) or PPOM in one click.

**Sell more with every order.** Let customers personalise a product right on its page – a gift message, an engraving, a size, an extra warranty – and charge for each choice.

Quilio Product Options adds a clean visual builder to WooCommerce. Build a group of fields once, choose where it shows (all products, some categories, tags or single products) and you are done. No code, no shortcodes, no page builder.

= Why store owners choose it =

* **Fast to set up.** Start from a ready-made template (gift options, engraving, size) or from scratch. A live preview shows the product page as you build.
* **Prices that add up.** A fixed amount, a percentage of the product price, a price per character or per unit – once per item or once per order line.
* **Conditional logic.** Show the "Engraving text" field only when "Add engraving" is ticked. Rules can follow each other in chains.
* **Live total.** Customers see what the options add and the final price while they choose. Works with variable products too.
* **Safe prices.** The cart recalculates every price on the server. Nothing sent by the browser is trusted.
* **Everywhere WooCommerce shows an order.** Choices appear in the cart and checkout (classic and block), in the order screen, in e-mails and on invoices. "Order again" keeps them.
* **Light on your store.** Scripts load only on product pages that have options. No external requests, no tracking, no ads in your dashboard.
* **Native look.** The builder looks like WordPress. The product page uses your theme's styles.

= Free features =

* Unlimited option groups and fields.
* 10 field types: text, paragraph, number, dropdown, radio buttons, checkboxes, toggle, date, heading and info text.
* Flat, percentage, per-character and per-unit prices; once per item or once per line.
* Conditional logic with "all / any" rules.
* Required fields, minimum / maximum, placeholders, default values.
* Rules by product, category and tag, with exclusions. Turn groups off on a single product.
* Live total on the product page, including variable products.
* Choices in the cart, checkout, orders, e-mails; support for the Cart and Checkout blocks.
* One-click import from Advanced Product Fields, Extra Product Options (ThemeHigh) and PPOM.
* Works with currency switchers: FOX, CURCY, WPML Multilingual, Aelia.
* HPOS (High-Performance Order Storage) compatible.
* Translation ready.

= Pro features =

Quilio Product Options Pro (Products → Product Options → See plans) adds:

* **Price calculator for WooCommerce** – formulas like `{width} * {height} / 10000 * 25` with min, max, round and more. Perfect for prints, fabric, signs and glass.
* **Color swatches and image choices** instead of plain radio buttons.
* **Add-on products** – offer other products of your store (a case, a gift card, a warranty) as choices. Chosen ones join the cart with their own price and stock and follow the main product.
* **File upload** – customers attach a logo, photo or print file. Files are checked by their real type and kept in a private folder; you download them from the order.
* **Options sales report** – which options customers choose and how much extra revenue they bring.
* **Import and export** of option groups between stores.

Pro is a yearly license with a 7-day money-back guarantee.

== Installation ==

1. Install and activate WooCommerce.
2. Go to Plugins → Add New, search for "Quilio Product Options" and click Install, then Activate.
3. Open Products → Product Options and click "Add option group" (or pick a template).
4. Add fields, choose where the group shows and save. Open a product page to see it.

== Frequently Asked Questions ==

= Does it work with the block Cart and Checkout? =

Yes. Choices and their prices appear in both the classic and the block cart and checkout.

= Does it work with variable products? =

Yes. Percentage prices and the live total follow the chosen variation.

= Can I show a group on some products only? =

Yes. A group can show on all products, on chosen categories, tags or products, with exclusions. On a product's edit screen (Product data → Product options) you can also add groups to that product or turn off the store-wide ones.

= Can customers change the price in the browser? =

No. The plugin stores the answers in the cart and calculates every price again on the server.

= What happens to old orders if I change or delete a group? =

Orders keep the choices and prices as they were at checkout.

= Does the plugin slow down my store? =

No. Its script and styles load only on product pages that have options. Groups are cached and nothing is loaded on other pages.

= Can I import fields from another plugin? =

Yes. When Product Options finds field groups of Advanced Product Fields (StudioWombat), Extra Product Options (ThemeHigh) or PPOM, the Option groups screen offers to import them. Fields, choices, prices, conditions and where the group shows are converted; groups are added turned off so you can check them first. The old plugin's data is not changed, and it can stay inactive during the import.

= Does it work with currency switchers? =

Yes. You enter option prices in your shop currency. With FOX (WOOCS), CURCY, WPML WooCommerce Multilingual or Aelia Currency Switcher, shoppers see option prices, the live total and the cart in the currency they chose, converted at the switcher's rate. Other switchers can hook into the `quilio_po/convert_price` filter.

= Does it work with translation plugins? =

Field labels are plain text you can translate with your multilingual plugin's string translation. If something does not look right with your setup, please open a support topic – we answer within a day.

= Does it work with AJAX add to cart and quick view? =

When a product has a required option, buttons on shop pages lead to the product page, so the customer cannot skip it. Optional options can still be added from the shop page.

= Can an option lower the price? =

Yes. Enter a negative amount (for example -5) to give a discount for a choice.

= Does it send data anywhere? =

No. The free version makes no external requests and collects no data. See "External services" below for Pro licensing.

= Where are uploaded files kept (Pro)? =

In wp-content/uploads/quilio-product-options with random file names. Files of carts that never became orders are deleted after two days. On Apache the folder is closed to the web by an .htaccess file; on nginx add a rule like `location ~* /uploads/quilio-product-options/ { deny all; }` to your server config.

= What happens to my data if I delete the plugin? =

Option groups and settings are removed (you can choose to keep them in Settings). Choices saved in orders always stay.

== External services ==

The free version connects to no external service.

Pro uses Freemius (https://freemius.com) to sell and activate licenses. The plugin contacts Freemius only when you buy, activate or manage a license; it sends the site address, the plugin version and the license key. Freemius terms: https://freemius.com/terms/ – privacy policy: https://freemius.com/privacy/.

== Screenshots ==

1. Option groups list with templates to start from.
2. Group builder with field settings, rules and the live preview.
3. Conditional logic: show a field only when another field has a value.
4. Options and the live total on the product page.
5. Choices and their prices in the block cart.

== Changelog ==

= 0.1.0 =
* First release.
