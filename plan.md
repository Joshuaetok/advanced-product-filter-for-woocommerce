# Step-by-Step Execution Plan: APFW v1.2.0 (Pure Standard WooCommerce & Full Automation)

This plan documents the transformation of **APFW – Advanced Product Filter for WooCommerce** into a 100% automated, conflict-free plugin built exclusively for standard WooCommerce stores.

---

## Step 1: Remove Elementor & Automate Shop Loop Injection
**Target File:** `advanced-product-filter-for-woocommerce.php`

- [x] **1.1 Remove Elementor Widget & Hooks**
  - Deleted `includes/class-elementor-widget.php` and removed all Elementor registration hooks and attributes.
- [x] **1.2 Automatic Shop & Archive Loop Injection**
  - Hooked `woocommerce_before_shop_loop` and `woocommerce_no_products_found` to automatically display the filter bar on WooCommerce Shop and Category pages without requiring manual shortcode placement (with automatic duplicate prevention if a shortcode is present).
- [x] **1.3 Automatic Cache & Price Bounds Invalidation**
  - Hooked product, term, and WooCommerce attribute lifecycle actions (`save_post_product`, `woocommerce_update_product`, `created_term`, `edited_term`, `woocommerce_attribute_*`) to refresh cached results and price bounds automatically.

---

## Step 2: Streamlined WooCommerce Admin Settings
**Target File:** `includes/class-admin-settings.php`

- [x] **2.1 Automation Controls (Enabled by Default)**
  - Added toggles for `apfw_auto_inject_shop`, `apfw_auto_detect_attributes`, `apfw_show_active_chips`, and `apfw_enable_mobile_drawer` (all defaulting to `'yes'`).
- [x] **2.2 Global Appearance Customization**
  - Standardized `apfw_shortcode_*` appearance settings with legacy `apf_` fallback.

---

## Step 3: Automated Attribute, Category & Price Discovery
**Target File:** `includes/class-filter-render.php`

- [x] **3.1 Automatic Store Attribute Discovery**
  - Added `APFW_Filter_Render::get_populated_attributes()` using `wc_get_attribute_taxonomies()` to automatically discover and render checkboxes for every populated product attribute (`pa_*`) in the store.
- [x] **3.2 Automatic Price Bounds & Step Calculation**
  - Queries `wc_product_meta_lookup` (with `_price` postmeta fallback) and automatically calculates the optimal slider step.
- [x] **3.3 Automatic Archive Category Detection**
  - Automatically pre-selects the current category when viewing a standard WooCommerce category archive (`is_product_category()`).

---

## Step 4: Standard WooCommerce AJAX & SSR Query Engine
**Target File:** `includes/class-filter-ajax.php`

- [x] **4.1 Pure Standard WooCommerce Query Handler**
  - Removed Elementor REST routes and template rendering; standardized on native WooCommerce `wc_setup_loop()`, `wc_get_template_part( 'content', 'product' )`, `woocommerce_pagination()`, and `woocommerce_result_count()`.
- [x] **4.2 Dynamic Multi-Attribute Tax Query Support**
  - Added support for `apfw_attr[pa_*][]` alongside category, rating, stock visibility (`product_visibility`), and `wc_product_meta_lookup` price clauses.
- [x] **4.3 Automatic Server-Side URL Sync (`woocommerce_product_query`)**
  - Automatically filters the main WooCommerce shop/archive query when visiting or refreshing a filtered URL.

---

## Step 5: Automated Frontend JS & Strictly Scoped CSS
**Target Files:** `assets/js/filter.js`, `assets/css/filter.css`

- [x] **5.1 Automatic WooCommerce DOM Resolution**
  - Automatically binds to `ul.products`, `.woocommerce-ordering select.orderby`, `.woocommerce-result-count`, and `.woocommerce-pagination`, and automatically recovers from 0-product states.
- [x] **5.2 Zero-Conflict Scoped CSS**
  - Scoped all CSS variables (`--apfw-*`) and selectors strictly inside `.apfw-wrapper` so nothing leaks into WordPress or theme styles.
