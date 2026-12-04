=== APFW – Advanced Product & CPT Filter for WooCommerce & Elementor ===
Contributors: wpmetawizard
Tags: woocommerce, product filter, elementor filter, ajax filter, custom post types, loop grid
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 9.5
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A 100% automated, dynamic AJAX filter built for WooCommerce, Elementor Loop Grids & Posts, and WordPress Custom Post Types (Real Estate, Portfolio, Cars, Events).

== Description ==
Advanced Product Filter (APFW) adds a powerful, lightning-fast AJAX filtering engine to your WordPress store and website. It works seamlessly in two powerful modes:

1. **100% Automated for Standard WooCommerce:** Activate the plugin and it immediately appears above your WooCommerce Shop and Category loops with zero configuration required.
2. **Universal Elementor & Custom Post Types (CPT) Mode:** Filter any custom post type (properties, vehicles, jobs, events, courses, blog posts) connected directly to **Elementor Pro Loop Grids**, **Posts widgets**, or custom archive grids.

**Key Features:**
* **Native Elementor Widget:** Visual "APFW Advanced Filter" widget in the Elementor canvas with live styling controls, CPT selector, and container targeting.
* **Elementor Pro Loop Grid Hook:** Integrates with `elementor/query/{$query_id}` to manipulate loop queries natively without breaking Elementor Theme Builder designs.
* **Elementor JS Re-hydration:** Automatically re-triggers Elementor frontend handlers (`elementorFrontend.elementsHandler.runReadyElements`) so Swiper carousels, Masonry layouts, lightboxes, and entrance animations work continuously after AJAX swaps.
* **Auto-Injected on WooCommerce Archives:** Automatically displays above your standard WooCommerce product loop (`woocommerce_before_shop_loop`).
* **Auto-Detected Visual Color Swatches & Size Tiles:** Automatically discovers attributes and taxonomies, rendering colors as interactive swatches and sizes/codes as compact tiles.
* **Live Dynamic Facet Counts:** Computes real-time matching counts next to every option (`(N)`) and dims 0-result options (`apfw-zero-results`) to eliminate dead-end searches.
* **Smart Toolbar Header:** Live counter badge, instant debounced keyword search (`apfw_search`), inline Reset action, and desktop collapsible panel.
* **True Mobile Off-Canvas Drawer:** Fixed slide-over bottom sheet with blurred backdrop, Escape key support, body scroll lock, and sticky mobile CTA.
* **URL State Synchronization:** Automatically synchronizes filter parameters with browser history (`pushState` / `popstate`) so filtered results are bookmarkable and shareable.
* **Conflict-Free Scoped CSS:** Strictly scoped inside `.apfw-wrapper` using prefixed CSS variables (`--apfw-*`) to guarantee zero interference with your theme or Elementor styles.

== Installation ==
1. Upload the plugin folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin.
3. For WooCommerce: It works immediately on your Shop and Category pages.
4. For Elementor / Custom Post Types: Drag the **APFW Advanced Filter** widget into any Elementor page, select your Post Type and target container (e.g. `.elementor-loop-container`), or use the `[apfw_filters post_type="your_cpt" container=".my-grid"]` shortcode.

== Frequently Asked Questions ==

* **Does it work with Elementor Pro's Loop Grid?**
  Yes. You can target the Loop Grid container (`.elementor-loop-container`) or match its Query ID in the widget settings.

* **Can I filter non-WooCommerce post types?**
  Yes! You can filter any public Custom Post Type (e.g., Real Estate properties, Portfolio items, Cars, Events, Courses, or standard Posts) by their custom taxonomies and meta fields.

* **Will AJAX break Elementor animations or carousels?**
  No. APFW automatically executes `elementorFrontend.elementsHandler.runReadyElements()` inside the re-rendered container on every AJAX response to ensure all Elementor JS widgets re-initialize cleanly.

* **Will the CSS conflict with my theme?**
  No. All styling and variables are strictly scoped within `.apfw-wrapper`.

== Changelog ==

= 1.4.0 =
* Elementor Integration: Added native `APFW_Elementor_Filter_Widget` with post type discovery, container targeting, and live Elementor Style controls.
* Elementor Pro: Added support for `elementor/query/{$query_id}` action hook to integrate natively with Elementor Pro Loop Grids and Posts widgets.
* Elementor JS Re-hydration: Added automated container re-hydration (`elementorFrontend.elementsHandler.runReadyElements`) to preserve Swiper carousels, animations, and Masonry after AJAX updates.
* Universal CPT Engine: Added `APFW_Query_Builder` to filter arbitrary custom post types, custom taxonomies, and custom numeric post meta ranges.
* Dynamic CPT Facet Counts: Real-time calculation of available item counts across custom taxonomies for any post type.
* Browser URL Sync: Added `history.pushState` URL synchronization for shareable, bookmarkable filtered results with back/forward navigation.
* Responsive CPT Card Fallback: Added modern, conflict-free responsive card templates for custom post types when rendering outside WooCommerce.

= 1.3.0 =
* UI/UX: Added Smart Toolbar Header, instant debounced search, visual color swatches, size tiles, anti-trap price slider z-index, click-to-deselect ratings, animated toggle switches, live facet counts, shimmer progress bar, and mobile bottom sheet drawer.

= 1.2.0 =
* Automation: Added automatic filter injection and catalog attribute auto-discovery for standard WooCommerce stores.

= 1.1.0 =
* Added dual-handle price range slider and active filter chips.

= 1.0.0 =
* Initial release.
