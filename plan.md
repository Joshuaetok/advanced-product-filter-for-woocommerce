# Step-by-Step Execution Plan: APFW v1.1.0 Upgrade

This plan breaks down the entire upgrade of **APFW – Advanced Product Filter for WooCommerce** into granular, sequential steps across every file in the plugin.

---

## Step 1: Core Plugin Bootstrap & Conditional Asset Management
**Target File:** `advanced-product-filter-for-woocommerce.php`

- [x] **1.1 Guard Shortcode & Frontend Hooks Behind WooCommerce Check**
  - Moved shortcode and frontend hook handling inside WooCommerce checks to prevent fatal errors when WooCommerce is inactive.
- [x] **1.2 Register Primary `apfw_filters` Shortcode & Maintain Backwards Compatibility**
  - Registered `[apfw_filters]` alongside `[advanced_product_filter]` and legacy alias `[apf_filters]`.
  - Mapped shortcode attributes cleanly: supports both `container` and `target_container`, and both `template_id` and `loop_template_id`.
- [x] **1.3 Load Assets Conditionally Instead of Globally**
  - Enqueue `apfw-style` and `apfw-script` dynamically on WooCommerce pages and shortcode instances.
- [x] **1.4 Sanitize & Output Shortcode Appearance CSS Safely**
  - Added helper method `APFW_Main::get_setting()` to read `apfw_shortcode_*` options with fallback to legacy `apf_shortcode_*` values.
  - Sanitized CSS rules with strict regex property filtering to ensure valid rendering without breaking style declarations.
- [x] **1.5 Cache Invalidation Hook on Product Updates**
  - Hooked into `save_post_product`, `woocommerce_update_product`, `deleted_post`, and category taxonomy updates to bump cache version and purge price bounds.

---

## Step 2: Admin Settings Standardization & Prefix Compliance
**Target File:** `includes/class-admin-settings.php`

- [x] **2.1 Migrate Option IDs to `apfw_` Prefix with Legacy Fallback**
  - Updated all option IDs from `apf_shortcode_*` to `apfw_shortcode_*` with automatic fallback to existing settings.
- [x] **2.2 Fix Documentation URL & Add Mobile Drawer / Active Chips Global Toggles**
  - Fixed documentation link to `https://joshuaetok.github.io/advance-filter/`.
  - Added options for `apfw_show_active_chips` and `apfw_enable_mobile_drawer`.

---

## Step 3: High-Performance Query Engine, Lookup Tables & Server-Side URL Sync
**Target File:** `includes/class-filter-ajax.php`

- [x] **3.1 Secure AJAX & REST Endpoints**
  - Verified nonces for both endpoints without mutating superglobal `$_POST`.
- [x] **3.2 Validate `template_id` Access Permissions**
  - Checked `publish` status, password requirement, and `elementor_library` post type before rendering.
- [x] **3.3 Whitelist Cache Key Parameters & Fix Cache-Busting Transient Pollution**
  - Built cache key strictly from sanitized, whitelisted parameters and bypassed transient creation when `_cb` is active.
- [x] **3.4 Enforce WooCommerce `product_visibility` & Attribute Taxonomy Validation**
  - Excluded hidden and out-of-stock products using indexed term IDs from `wc_get_product_visibility_term_ids()`.
- [x] **3.5 Use `wc_product_meta_lookup` for Accurate Price & Rating Filtering**
  - Implemented high-performance SQL query clause joining `wc_product_meta_lookup` for instant variable and simple product price filtering.
- [x] **3.6 Preserve WooCommerce Ordering (`orderby`), Search (`s`), and Loop Props**
  - Preserved active catalog ordering, search query keywords, and configured WooCommerce loop properties.
- [x] **3.7 Fix AJAX Pagination Base URL & Return Result Count**
  - Passed current page URL into pagination renderer and returned live WooCommerce result count HTML.
- [x] **3.8 Hook Server-Side URL Filtering (`woocommerce_product_query` & `elementor/query/{$query_id}`)**
  - Connected `woocommerce_product_query` and `elementor/query/{$query_id}` to pre-filter products on direct URL visits and link sharing.

---

## Step 4: Form Renderer, Dynamic Price Bounds, Pre-Filled State & Accessibility
**Target File:** `includes/class-filter-render.php`

- [x] **4.1 Dynamic Store Min/Max Price Calculation**
  - Added dynamic catalog bounds queries against `wc_product_meta_lookup` with transient caching.
- [x] **4.2 Pre-Populate Form Controls from URL Query (`$_GET`)**
  - Populated all categories, attributes, ratings, and price slider positions on initial render from URL parameters.
- [x] **4.3 Dual-Handle Price Range Slider & Currency Display**
  - Built synchronized dual-handle range slider with active track bar and store currency symbol affix.
- [x] **4.4 Fix CSS Class Mismatch & Add Active Filter Chips Container + Mobile Toggle**
  - Added `.apfw-select` to category select dropdown and rendered containers for active chips and mobile toggle button.
- [x] **4.5 WCAG 2.1 AA Accessibility Attributes**
  - Added ARIA labels, roles, and pressed states across inputs and buttons.

---

## Step 5: Elementor Widget Controls & Query Hook Integration
**Target File:** `includes/class-elementor-widget.php`

- [x] **5.1 Hook `elementor/query/{$loop_query_id}` During Widget Render**
  - Dynamically registered Elementor query filter hook during widget rendering.
- [x] **5.2 Add Controls for Active Filter Chips & Mobile Collapse**
  - Added switcher controls for active chips and mobile collapsible drawer.

---

## Step 6: Frontend JavaScript Architecture Upgrade
**Target File:** `assets/js/filter.js`

- [x] **6.1 Fix `debounce` Event Argument Bug**
  - Fixed debounce wrapper to guarantee valid page numbers on auto-submit.
- [x] **6.2 Scope Pagination Events & DOM Updates Per Instance**
  - Scoped pagination DOM updates and click listeners to specific grid containers.
- [x] **6.3 Dual-Handle Price Slider Synchronization**
  - Bound dual slider handles to inputs and updated CSS fill properties in real time.
- [x] **6.4 Active Filter Chips Rendering & One-Click Removal**
  - Rendered removable filter chips and "Clear all" button with immediate AJAX updates.
- [x] **6.5 Preserve WooCommerce `orderby` & Update `.woocommerce-result-count`**
  - Intercepted orderby dropdown changes and synchronized live result count text.
- [x] **6.6 Seamless `popstate` (Browser Back/Forward) Handling**
  - Restored filter controls and refreshed product grid on browser navigation without full reload.

---

## Step 7: CSS Styling & Responsive Mobile Drawer
**Target File:** `assets/css/filter.css`

- [x] **7.1 Dual-Thumb Range Slider Styles**
  - Designed custom dual-handle range slider with cross-browser thumb and active fill track.
- [x] **7.2 Active Filter Chips & Badge Styles**
  - Styled removable filter tags, remove button hover interactions, and badge counters.
- [x] **7.3 Responsive Mobile Filter Drawer / Accordion**
  - Implemented responsive mobile drawer toggle and slide-down transition.

---

## Step 8: Documentation, Verification & Archive Packaging
**Target Files:** `readme.txt`, `advanced-product-filter-for-woocommerce.zip`

- [x] **8.1 Update `readme.txt` & Changelog**
  - Documented v1.1.0 release, features, and shortcode attributes.
- [x] **8.2 Automated Syntax & Audit Verification**
  - Ran `php -l` on all PHP files with zero errors.
- [x] **8.3 Rebuild `advanced-product-filter-for-woocommerce.zip`**
  - Repackaged updated plugin archive cleanly.

---

## Step 9: Post-Release Audit Fixes (v1.1.1)

- [x] **9.1 Fix Unclosed `<table>` Markup on the WooCommerce Settings Page**
  - **Target File:** `includes/class-admin-settings.php`
  - Added missing `sectionend` entries for the `apfw_shortcode_display` and `apfw_docs_link` title sections, which previously left their `<table class="form-table">` unclosed and broke the settings page layout.
- [x] **9.2 Wire Up Global Active Chips / Mobile Drawer Settings**
  - **Target Files:** `includes/class-filter-render.php`, `includes/class-elementor-widget.php`
  - The `apfw_show_active_chips` and `apfw_enable_mobile_drawer` global options were registered on the settings page but never read anywhere. Default values now pull from `APFW_Main::get_setting()` so the global toggles actually take effect.
- [x] **9.3 Scope the Zero-Config `pre_get_posts` Auto-Filter**
  - **Target File:** `includes/class-filter-ajax.php`
  - `auto_filter_any_product_query()` previously applied URL filter parameters to every product-type query on the page, including unrelated secondary widgets (related products, other Products widgets). Refactored into a shared `apply_url_filters_if_present()` helper; the main query is now handled exclusively by `filter_woocommerce_archive_query()` (including the price clause it was missing), and the catch-all only auto-filters the first secondary product grid per request.
- [x] **9.4 Verification & Repackaging**
  - Ran `php -l` on all PHP files with zero errors.
  - Rebuilt `advanced-product-filter-for-woocommerce.zip` via PHP's `ZipArchive` (no `zip` binary available in this environment).
  - Bumped version to 1.1.1 and updated `readme.txt`/plugin header (version, changelog, tested-up-to versions); removed the `== Screenshots ==` section since no screenshot assets exist in the repo.
