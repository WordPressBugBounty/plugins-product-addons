=== WowAddons – Product Addons & Product Options ===
Contributors: wpxpo, anik4e, jakirhasan
Tags: product addons, product options, custom fields, extra product options, conditional logic
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.9.5
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Product addons plugin for WooCommerce with extra option fields, conditional logic, addon pricing, file uploads, and more.

== Description ==

WowAddons is a product addons and extra options plugin for WooCommerce. Build product options in a drag-and-drop builder, show or hide them with conditional logic, and add their cost to the product price as shoppers choose. Every selection carries through to the cart, checkout, and order.

👉 [View Demo](https://demo.wpxpo.com/wowaddons/) | 💪 [Get WowAddons Pro](https://www.wpxpo.com/product/wowaddons/) | 📃 [Documentation](https://wpxpo.com/docs/wowaddons/)

=== Free Product Options Field ===

* **Text:** Collect short text like names, initials, or engraving lines.
* **Number:** Ask for a number, such as size, length, or quantity.
* **Text Area:** Collect longer notes, messages, or special instructions.
* **Email:** Collect an email address, such as a gift recipient's.
* **Telephone:** Collect a phone number for delivery or follow-up.
* **Range Slider:** Let shoppers choose a value by dragging a slider.
* **Radio:** Let shoppers pick one option from a list.
* **Checkbox:** Let shoppers pick one or more options.
* **Switch:** Add a simple on/off option, like gift wrapping.
* **Dropdown:** Show a list of options in a compact menu.
* **Color Picker:** Let shoppers choose any color.
* **Upload:** Let customers upload images.
* **Content:** Add text or instructions between fields.
* **Date & Time:** Ask for a delivery, event, or booking date and time.
* **Popup:** Show extra details, like a size guide, in a popup.
* **Section:** Group related fields together.
* **Separator:** Add a line between groups of fields.
* **Spacer:** Add space between fields.
* **URL/Link:** Ask for a link, such as a design file or reference page.
* **Shortcode:** Show content from any shortcode inside your options.

=== Free Features ===

* **Conditional Fields:** Show or hide fields based on what the shopper picks.
* **Styles:** Style your option fields to match your store's look.
* **Help Text:** Add a short note under a field to guide the shopper.
* **Adding Price:** Charge extra for any option and show the added cost and new total.
* **Assigning:** Add options to specific products, categories, or all products.

=== Pro Options Field (Requires the WowAddons Pro Add-on) ===

* **Products Field:** Cross-sell by recommending complementary products as add-on options.
* **Button Field:** Give customers clear, clickable buttons for selecting product options.
* **Image Swatches Field:** Let customers select options using images instead of text-only choices.
* **Color Swatches Field:** Let customers choose colors with visual swatches.
* **Font Picker:** Let customers choose fonts when personalizing their products.
* **Formula Field:** Set dynamic prices based on selections, quantities, or field values.

=== Pro Features ===

* 🔥 **Live Preview Personalizer for WooCommerce:** Show customers their design on the product image in real time, with image and text layers that update instantly as they choose options.
* 👉 **Assign Addons to Brand and Tag:** Show addons based on a product's brand or tag, not just the product or category.
* 👉 **Sale Price:** Show a discounted addon price alongside the original price.
* 👉 **Add Image to Options:** Add images to options so customers can see what they're selecting.
* 👉 **Repeater:** Let customers add the same option multiple times with an "Add Another" button.
* 👉 **Same Price:** Apply the same price across different option selections.
* 👉 **Option Descriptions:** Add helpful descriptions or tooltips to explain each option.
* 👉 **Quantity Selector:** Let customers choose the quantity of an add-on or option.
* 👉 **URL Key:** Pre-fill add-on fields via URLs to share links with selected options.
* 👉 **More File Upload Types:** Accept a wider range of file types for customer uploads.

## Learn how easy it is to add custom product add-ons to your WooCommerce store! ##

[youtube https://www.youtube.com/watch?v=CKehwKhcXtI]

## Explore WowAddons' custom product fields and features in this comprehensive video. ##

[youtube https://www.youtube.com/watch?v=xgiXz1IaGOc]

= Source Code =

Source code: [https://bitbucket.org/wpstabon/product-addons/](https://bitbucket.org/wpstabon/product-addons/)

== Installation ==
 
1. Install and activate WooCommerce.
2. In WordPress, go to Plugins > Add New, search for WowAddons, and install and activate it.
3. Open WowAddons to create an option set and assign it to products.
 
Requires WordPress 6.8 or later and PHP 7.4 or later.
 
== Frequently Asked Questions ==
 
= Can I assign options to specific products? =
 
Yes. Assign option sets to products, categories, or all products. Tag and brand assignment requires Pro.
 
= What files can customers upload? =
 
The free version accepts JPG, JPEG, and PNG. Pro supports additional file types, subject to its settings and validation.
 
= Can I charge for selections? =
 
Yes. Free options can add regular prices to the product. Pro adds sale prices and more pricing controls.
 
= Does WowAddons require coding? =
 
No. Create and arrange fields in the builder.
 
== External services ==

* **YouTube:** Opening videos hosted on YouTube will send the video ID, your IP address and browser details and may set cookies. [Privacy](https://policies.google.com/privacy)
* **WPXPO:** If PRO addon is present, license checks contact WPXPO servers, sends the key, site URL and product ID. [Privacy](https://www.wpxpo.com/privacy-policy/)

== Screenshots ==
 
1. Custom product field types – everything you need to build any product option.
2. Dynamic pricing – addon and total prices update live as customers choose options.
3. Conditional logic – show or hide fields instantly based on what the customer picks.
4. Intuitive add-ons builder – add, configure, and preview fields in real time.
5. Assign options – add to all products, specific products, categories, tags (pro), or brands (pro) – with exclusions.

== Changelog ==
= 1.9.5 – 20th December 2026 =
* Fix: Saving an option set no longer fails with "You are not allowed to do this" on hosts that limit how many requests a visitor can send at once. The builder sends a refused request again after a short wait, and an error message now says what went wrong.
* Fix: If the builder cannot load an option set's product assignment or the global styles, saving keeps the saved ones instead of replacing them with defaults.
* Fix: When the quantity in the cart changes, the add-on prices shown at checkout and saved in the order match the recalculated cart price. A price formula that drops to zero at one quantity and goes back up at another is priced correctly.
* Fix: Files uploaded with a purchase stay linked on WowSubscription renewal orders, and a renewal no longer moves the purchase's files.

= 1.9.4 – 15th December 2026 =
* Update: The readme is rewritten and shorter. Changes from older versions are in changelog.txt.

[See the full changelog](https://plugins.svn.wordpress.org/product-addons/trunk/changelog.txt)
