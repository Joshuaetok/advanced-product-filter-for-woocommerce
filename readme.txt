=== APFW – Advanced Product Filter for WooCommerce ===
Contributors: wpmetawizard
Tags: woocommerce, product filter, ajax filter, elementor, woocommerce products
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 11.1
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

This plugin adds an advanced AJAX product filter to your WooCommerce store, supporting both standard loops and Elementor Loop Grids.

== Description ==
Advanced Product Filter for WooCommerce adds a powerful, dynamic AJAX product filter to your WooCommerce store. It empowers your customers to quickly find exactly what they are looking for without ever needing to reload the page, providing a seamless shopping experience.

Customers can effortlessly filter products by:
* Category (displayed as buttons or a dropdown)
* Price range (using a synchronized dual-handle range slider with dynamic store min/max bounds)
* Product attributes like size, color, etc. (displayed as checkboxes or radio buttons)
* Average rating (interactive star-based selection)
* Stock status ("In stock only" toggle)

**Key Features:**
* AJAX filtering without page reload for instant, smooth results.
* Modern, polished UI featuring active filter chips with one-click removal and a mobile filter toggle drawer.
* Server-Side Rendering (SSR) & URL synchronization: share filtered URLs with active filters pre-loaded on initial page visit and browser back/forward navigation.
* Dedicated Elementor widget featuring full styling controls (customize container background, border, padding, box-shadow, and more).
* High-performance database query engine using WooCommerce's native `wc_product_meta_lookup` table and visibility taxonomies to ensure blazing fast results without table scans.
* Versatile shortcode `[apfw_filters]` (and aliases `[advanced_product_filter]` and `[apf_filters]`) with `container`, `template_id`, and `query_id` attributes.
* Supports multiple filter instances on the same page, allowing each to update its own product container independently without conflicts.
* Preserves your theme and Elementor styling after AJAX updates, including WooCommerce result counts, ordering/sorting dropdowns, and pagination.
* Global settings available under WooCommerce > Settings > Advanced Filter.
* Strict WordPress coding standards and HPOS (High-Performance Order Storage) compatibility.

== Installation ==
1. Upload the plugin folder to the `/wp-content/plugins/` directory, or install it directly via the WordPress admin plugins page.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to any page built with Elementor and drag in the "Advanced Product Filter" widget, or use the shortcode `[apfw_filters]` (optionally adding `container=".products"` to target a specific wrapper).
4. Configure the widget or shortcode settings to display your desired filter fields.
5. Optionally, adjust global settings and shortcode appearance under WooCommerce > Settings > Advanced Filter.

== Frequently Asked Questions ==

* **Why doesn't the filter update my product grid?**
  Check that the Products Container Selector matches the actual container of your product grid (e.g., `.products`, `.elementor-loop-container`). Use your browser's DevTools to verify the exact class name wrapping your products.

* **How do I use this filter with an Elementor Loop Grid?**
  In the Loop Grid's Advanced tab, enable Query ID and set a unique ID (e.g., `product-grid`). Then, in the filter widget or shortcode, set the container to `.elementor-loop-container` and pass the template ID via the `template_id` attribute (e.g., `[apfw_filters container=".elementor-loop-container" template_id="1245" query_id="product-grid"]`).

* **Can I style the filter elements?**
  Yes. The plugin includes clean CSS variables and classes you can override in your stylesheet, and the Elementor widget provides comprehensive visual controls directly in the Style tab.

== Changelog ==

= 1.1.1 =
* Fix: Added missing `sectionend` entries on the WooCommerce > Settings > Advanced Filter page, which left two sections' `<table>` markup unclosed and broke the settings page layout.
* Fix: The global "Active Filter Chips" and "Mobile Filter Toggle" settings are now actually read by the shortcode and Elementor widget defaults; previously they had no effect on the frontend.
* Fix: The zero-config automatic query filter (`pre_get_posts`) no longer leaks into unrelated secondary product queries (e.g. related products, other Products widgets) elsewhere on the same page — it now only auto-filters the main query or the first secondary product grid it finds, matching the plugin's documented multi-instance isolation behavior.

= 1.1.0 =
* Security: Validated Elementor template ID status, password protection, and post type before rendering to prevent unauthorized template disclosure.
* Security: Verified nonces on AJAX and REST endpoints without modifying the superglobal `$_POST`.
* Performance: Optimized queries using WooCommerce's native `wc_product_meta_lookup` table and visibility taxonomies (`product_visibility`), eliminating slow postmeta joins on price, rating, and stock.
* Performance: Whitelisted transient cache keys and prevented cache-busting transient pollution in the options table.
* Feature: Added synchronized dual-handle price range slider with automatic dynamic catalog min/max price bounds.
* Feature: Added active filter chips with one-click tag removal and a "Clear all" button.
* Feature: Added responsive mobile filter drawer toggle button with active badge counter.
* Feature: Added full Server-Side Rendering (SSR) & URL state synchronization with browser back/forward (`popstate`) navigation.
* Fix: Fixed debounce bug where jQuery event objects were passed as pagination page numbers.
* Fix: Scoped pagination removal to the targeted grid container, preventing multi-instance pagination conflicts.
* Fix: Fixed category dropdown class mismatch with Elementor styling controls and stylesheet.
* UI: Modernized stylesheet with clean typography, smooth transitions, glassmorphic loading spinner, and responsive grid layout.

= 1.0.0 =
* Initial release featuring robust AJAX filtering, an Elementor widget, shortcode support, and global settings integration.
