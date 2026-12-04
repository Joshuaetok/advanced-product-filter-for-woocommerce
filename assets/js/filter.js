/*
--------------------------------------------------
Developed by: Joshua Etok
Contact: etokjoshua@gmail.com
For professional web development services and collaborations.
--------------------------------------------------
*/
jQuery(document).ready(function($) {

    // Helper: Debounce function that discards event arguments and accepts a custom delay
    function debounce(func, wait) {
        let timeout;
        return function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => func(), wait);
        };
    }

    // Helper: Escape HTML for safe chip rendering
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Helper: Automatically resolve target listing on the page (Elementor Loop Grid, Posts, or WooCommerce)
    function autoResolveTarget(provider, customSelector) {
        if (provider === 'custom' && customSelector && $(customSelector).length) {
            return $(customSelector).first();
        }

        // 1. Elementor Pro Loop Grid
        if (provider === 'elementor_loop_grid' || provider === 'auto' || !provider) {
            const $loop = $('.elementor-widget-loop-grid .elementor-loop-container, .elementor-loop-container');
            if ($loop.length) {
                return $loop.first();
            }
        }

        // 2. Elementor Posts Widget
        if (provider === 'elementor_posts' || provider === 'auto' || !provider) {
            const $posts = $('.elementor-widget-posts .elementor-posts-container, .elementor-posts-container');
            if ($posts.length) {
                return $posts.first();
            }
        }

        // 3. WooCommerce Products loop
        if (provider === 'woocommerce_products' || provider === 'auto' || !provider) {
            const $woo = $('ul.products, .woocommerce ul.products, .products');
            if ($woo.length) {
                return $woo.first();
            }
            const $noProductsNotice = $('.woocommerce-no-products-found, .woocommerce-info').not('.apfw-no-products');
            if ($noProductsNotice.length) {
                const $autoLoop = $('<ul class="products columns-4 apfw-auto-loop"></ul>');
                $noProductsNotice.first().after($autoLoop);
                $noProductsNotice.remove();
                return $autoLoop;
            }
        }

        // 4. Fallback selector
        if (customSelector && $(customSelector).length) {
            return $(customSelector).first();
        }
        if ($('.elementor-grid').length) {
            return $('.elementor-grid').first();
        }

        return $('ul.products').first();
    }

    $('.apfw-wrapper').each(function() {
        const $wrapper = $(this);
        const $form = $wrapper.find('.apfw-form');
        if (!$form.length) return;

        const instanceId = $wrapper.data('instance');
        const ajaxConfig = (typeof apfw_filter_ajax !== 'undefined') ? apfw_filter_ajax : (typeof adv_filter_ajax !== 'undefined' ? adv_filter_ajax : {});
        const currencySymbol = ajaxConfig.currency_symbol || '$';
        const i18n = ajaxConfig.i18n || {
            clear_all: 'Clear all',
            category: 'Category',
            price: 'Price',
            size: 'Size',
            color: 'Color',
            rating: 'Rating',
            in_stock: 'In Stock',
            on_sale: 'On Sale',
            search: 'Search',
            any_rating: 'Any rating',
            and_up: '& up',
            products: 'products',
            product: 'product',
            show_results: 'Show Products',
            error_msg: 'Filter failed. Please try again.',
            show_filters: 'Filters',
            hide_filters: 'Hide'
        };

        const settings = (window.apfw_instances && window.apfw_instances[instanceId])
            ? window.apfw_instances[instanceId]
            : {
                container: $wrapper.data('container') || '',
                target_provider: $wrapper.data('provider') || 'auto',
                ajax_url: ajaxConfig.ajax_url || '/wp-admin/admin-ajax.php',
                nonce: ajaxConfig.nonce || ''
            };

        const targetProvider = settings.target_provider || $wrapper.data('provider') || 'auto';
        const customSelector = settings.container || $wrapper.data('container') || '';
        let $target = autoResolveTarget(targetProvider, customSelector);

        // Auto-detect Elementor widget context (data-id and page-id) without requiring manual query IDs
        let elementId = '';
        let pageId = 0;
        const $elementorWidget = $target.closest('.elementor-widget');
        if ($elementorWidget.length) {
            elementId = $elementorWidget.data('id') || '';
            if (window.elementorFrontendConfig && window.elementorFrontendConfig.post && window.elementorFrontendConfig.post.id) {
                pageId = window.elementorFrontendConfig.post.id;
            } else {
                const bodyClass = $('body').attr('class') || '';
                const match = bodyClass.match(/page-id-(\d+)|postid-(\d+)/);
                if (match) {
                    pageId = parseInt(match[1] || match[2], 10);
                }
            }
        }

        const useCacheBusting = $wrapper.data('cache-busting') === 'yes';

        let ajaxRequest = null;
        let errorCount  = 0;

        // Elements
        const $minInput       = $wrapper.find('.apfw-min-price');
        const $maxInput       = $wrapper.find('.apfw-max-price');
        const $minSlider      = $wrapper.find('.apfw-slider-min');
        const $maxSlider      = $wrapper.find('.apfw-slider-max');
        const $sliderWrap     = $wrapper.find('.apfw-dual-slider-wrap');
        const $priceLiveLabel = $wrapper.find('.apfw-price-live-label');
        const $catInput       = $wrapper.find('.apfw-cat-input');
        const $searchInput    = $wrapper.find('.apfw-search-input');
        const $activeChips    = $wrapper.find('.apfw-active-chips');
        const $mobileToggle   = $wrapper.find('.apfw-mobile-toggle');
        const $backdrop       = $wrapper.find('.apfw-drawer-backdrop');
        const $bodyDrawer     = $wrapper.find('.apfw-body');
        const $badgeCount     = $wrapper.find('.apfw-active-count');
        const $liveCountBadge = $wrapper.find('.apfw-live-count-badge');
        const $applyBtnCount  = $wrapper.find('.apfw-apply-btn-count');
        const $headerReset    = $wrapper.find('.apfw-header-reset');
        const $collapseToggle = $wrapper.find('.apfw-collapse-toggle');
        const $ratingHint     = $wrapper.find('.apfw-rating-hint');

        const boundMin = parseFloat($wrapper.data('price-min')) || 0;
        const boundMax = parseFloat($wrapper.data('price-max')) || 1000;

        // Dual-handle Price Slider with anti-trap z-index management
        function updateSliderTrack(minVal, maxVal) {
            if (!$sliderWrap.length) return;
            const range = boundMax - boundMin || 1;
            const minPercent = Math.max(0, Math.min(100, ((minVal - boundMin) / range) * 100));
            const maxPercent = Math.max(0, Math.min(100, ((maxVal - boundMin) / range) * 100));

            $sliderWrap[0].style.setProperty('--apfw-slider-min', minPercent + '%');
            $sliderWrap[0].style.setProperty('--apfw-slider-max', maxPercent + '%');

            // Prevent thumb trap when Min is dragged near 100%
            if (minPercent > 80) {
                $minSlider.addClass('apfw-thumb-top');
                $maxSlider.removeClass('apfw-thumb-top');
            } else {
                $minSlider.removeClass('apfw-thumb-top');
            }

            if ($priceLiveLabel.length) {
                $priceLiveLabel.text(currencySymbol + minVal + ' – ' + currencySymbol + maxVal);
            }
        }

        function initSliderValues() {
            if (!$sliderWrap.length) return;
            let currentMin = parseFloat($minInput.val());
            let currentMax = parseFloat($maxInput.val());

            if (isNaN(currentMin)) currentMin = boundMin;
            if (isNaN(currentMax)) currentMax = boundMax;

            $minSlider.val(currentMin);
            $maxSlider.val(currentMax);
            updateSliderTrack(currentMin, currentMax);
        }
        initSliderValues();

        if ($sliderWrap.length) {
            $minSlider.on('input', function() {
                let minVal = parseFloat($minSlider.val());
                let maxVal = parseFloat($maxSlider.val());
                if (minVal > maxVal) {
                    minVal = maxVal;
                    $minSlider.val(minVal);
                }
                $minInput.val(minVal <= boundMin ? '' : minVal);
                updateSliderTrack(minVal, maxVal);
            });

            $maxSlider.on('input', function() {
                let minVal = parseFloat($minSlider.val());
                let maxVal = parseFloat($maxSlider.val());
                if (maxVal < minVal) {
                    maxVal = minVal;
                    $maxSlider.val(maxVal);
                }
                $maxInput.val(maxVal >= boundMax ? '' : maxVal);
                updateSliderTrack(minVal, maxVal);
            });

            $minSlider.on('change', debounce(() => applyFilters(1), 250));
            $maxSlider.on('change', debounce(() => applyFilters(1), 250));

            $minInput.on('input', function() {
                let minVal = parseFloat($minInput.val());
                if (isNaN(minVal) || minVal < boundMin) minVal = boundMin;
                let maxVal = parseFloat($maxSlider.val());
                if (minVal > maxVal) minVal = maxVal;
                $minSlider.val(minVal);
                updateSliderTrack(minVal, maxVal);
            });

            $maxInput.on('input', function() {
                let maxVal = parseFloat($maxInput.val());
                if (isNaN(maxVal) || maxVal > boundMax) maxVal = boundMax;
                let minVal = parseFloat($minSlider.val());
                if (maxVal < minVal) maxVal = minVal;
                $maxSlider.val(maxVal);
                updateSliderTrack(minVal, maxVal);
            });
        }

        // Click-to-Deselect Star Ratings + Live Rating Hint
        let lastCheckedRating = $wrapper.find('input.apfw-rating-radio:checked').val() || '';
        $wrapper.on('click', 'input.apfw-rating-radio', function() {
            const $radio = $(this);
            if ($radio.val() === lastCheckedRating) {
                $radio.prop('checked', false);
                lastCheckedRating = '';
                if ($ratingHint.length) $ratingHint.text(i18n.any_rating);
                applyFilters(1);
            } else {
                lastCheckedRating = $radio.val();
                if ($ratingHint.length) $ratingHint.text(lastCheckedRating + '★ ' + i18n.and_up);
            }
        });

        // Desktop Collapsible Filter Panel
        $collapseToggle.on('click', function(e) {
            e.preventDefault();
            const isCollapsed = $wrapper.toggleClass('apfw-is-collapsed').hasClass('apfw-is-collapsed');
            $collapseToggle.attr('aria-expanded', isCollapsed ? 'false' : 'true');
            $collapseToggle.find('.apfw-collapse-label').text(isCollapsed ? i18n.show_filters : i18n.hide_filters);
        });

        // Active Filter Chips Builder
        function renderActiveChips() {
            const chips = [];

            // Search Keyword
            const searchVal = $searchInput.length ? $searchInput.val().trim() : '';
            if (searchVal) {
                chips.push({
                    type: 'search',
                    name: i18n.search,
                    value: '"' + searchVal + '"',
                    clear: function() {
                        $searchInput.val('');
                    }
                });
            }

            // Category
            const catVal = $catInput.val() || $wrapper.find('.apfw-category-select').val();
            if (catVal) {
                let catLabel = catVal;
                const $activeBtn = $wrapper.find('.apfw-cat-btn.active[data-slug="' + catVal + '"], .cat-btn.active[data-slug="' + catVal + '"]');
                if ($activeBtn.length) {
                    catLabel = $activeBtn.find('.apfw-cat-name').length ? $activeBtn.find('.apfw-cat-name').text() : $activeBtn.text();
                } else {
                    const $selectedOption = $wrapper.find('.apfw-category-select option:selected');
                    if ($selectedOption.length && $selectedOption.val()) {
                        catLabel = $selectedOption.data('name') || $selectedOption.text().replace(/\s*\(\d+\)$/, '');
                    }
                }
                chips.push({
                    type: 'category',
                    name: i18n.category,
                    value: catLabel,
                    clear: function() {
                        $catInput.val('');
                        $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
                        $wrapper.find('.apfw-cat-btn[data-slug=""], .cat-btn[data-slug=""]').addClass('active apfw-active').attr('aria-pressed', 'true');
                        $wrapper.find('.apfw-category-select').val('');
                    }
                });
            }

            // Price
            const minP = $minInput.val();
            const maxP = $maxInput.val();
            if (minP || maxP) {
                const label = (minP ? currencySymbol + minP : currencySymbol + boundMin) + ' – ' + (maxP ? currencySymbol + maxP : currencySymbol + boundMax);
                chips.push({
                    type: 'price',
                    name: i18n.price,
                    value: label,
                    clear: function() {
                        $minInput.val('');
                        $maxInput.val('');
                        $minSlider.val(boundMin);
                        $maxSlider.val(boundMax);
                        updateSliderTrack(boundMin, boundMax);
                    }
                });
            }

            // Automated Dynamic Product Attributes (`apfw_attr[pa_xxx][]`)
            $wrapper.find('input.apfw-attr-checkbox:checked').each(function() {
                const $chk = $(this);
                const attrLabel = $chk.data('attr-label') || $chk.closest('.apfw-filter-group').data('group-label') || 'Attribute';
                const termLabel = $chk.data('term-name') || $chk.closest('label').find('.apfw-check-label').clone().children().remove().end().text().trim();
                chips.push({
                    type: 'attr',
                    name: attrLabel,
                    value: termLabel,
                    clear: function() {
                        $chk.prop('checked', false);
                    }
                });
            });

            // Legacy explicit Sizes
            $wrapper.find('input[name="apfw_size[]"]:checked').each(function() {
                const $chk = $(this);
                const label = $chk.closest('label').text().trim();
                chips.push({
                    type: 'size',
                    name: i18n.size,
                    value: label,
                    clear: function() {
                        $chk.prop('checked', false);
                    }
                });
            });

            // Legacy explicit Color
            const $checkedColor = $wrapper.find('input[name="apfw_color"]:checked');
            if ($checkedColor.length) {
                const label = $checkedColor.closest('label').find('.apfw-check-label').text().trim() || $checkedColor.closest('label').text().trim();
                chips.push({
                    type: 'color',
                    name: i18n.color,
                    value: label,
                    clear: function() {
                        $checkedColor.prop('checked', false);
                    }
                });
            }

            // Rating
            const $checkedRating = $wrapper.find('input[name="apfw_rating"]:checked');
            if ($checkedRating.length) {
                chips.push({
                    type: 'rating',
                    name: i18n.rating,
                    value: $checkedRating.val() + '★ ' + i18n.and_up,
                    clear: function() {
                        $checkedRating.prop('checked', false);
                        lastCheckedRating = '';
                        if ($ratingHint.length) $ratingHint.text(i18n.any_rating);
                    }
                });
            }

            // In Stock
            const $chkStock = $wrapper.find('input[name="apfw_in_stock"]:checked');
            if ($chkStock.length) {
                chips.push({
                    type: 'stock',
                    name: i18n.in_stock,
                    value: '✓',
                    clear: function() {
                        $chkStock.prop('checked', false);
                    }
                });
            }

            // On Sale
            const $chkSale = $wrapper.find('input[name="apfw_on_sale"]:checked');
            if ($chkSale.length) {
                chips.push({
                    type: 'sale',
                    name: i18n.on_sale,
                    value: '✓',
                    clear: function() {
                        $chkSale.prop('checked', false);
                    }
                });
            }

            // Update badge count & header reset visibility
            if ($badgeCount.length) {
                if (chips.length > 0) {
                    $badgeCount.text(chips.length).show();
                } else {
                    $badgeCount.hide();
                }
            }

            if ($headerReset.length) {
                $headerReset.toggle(chips.length > 0);
            }

            if (!$activeChips.length) return;

            if (chips.length === 0) {
                $activeChips.empty().hide();
                return;
            }

            let html = '<div class="apfw-chips-list">';
            chips.forEach((chip, index) => {
                html += '<span class="apfw-chip" data-chip-index="' + index + '">' +
                        '<span class="apfw-chip-text"><strong class="apfw-chip-name">' + escapeHtml(chip.name) + ':</strong> ' + escapeHtml(chip.value) + '</span>' +
                        '<button type="button" class="apfw-chip-remove" aria-label="Remove ' + escapeHtml(chip.name) + ' filter">&times;</button>' +
                        '</span>';
            });
            html += '<button type="button" class="apfw-chip-clear-all">' + escapeHtml(i18n.clear_all) + '</button>';
            html += '</div>';

            $activeChips.html(html).show();

            $activeChips.off('click', '.apfw-chip-remove').on('click', '.apfw-chip-remove', function() {
                const index = $(this).closest('.apfw-chip').data('chip-index');
                if (chips[index]) {
                    chips[index].clear();
                    applyFilters(1);
                }
            });

            $activeChips.off('click', '.apfw-chip-clear-all').on('click', '.apfw-chip-clear-all', function() {
                resetFilters();
            });
        }
        renderActiveChips();

        // Update live facet counts returned by the server
        function updateFacetCounts(facetCounts) {
            if (!facetCounts || typeof facetCounts !== 'object') return;

            $wrapper.find('.apfw-term-count').each(function() {
                const $el = $(this);
                const tax = $el.data('tax');
                const slug = $el.data('slug');
                if (tax && slug !== undefined && facetCounts[tax] && facetCounts[tax][slug] !== undefined) {
                    const count = parseInt(facetCounts[tax][slug], 10) || 0;
                    const isBracketed = $el.text().trim().startsWith('(');
                    $el.text(isBracketed ? '(' + count + ')' : count);

                    const $item = $el.closest('.apfw-cat-btn, .apfw-swatch-item, .apfw-tile-item, .apfw-checkbox-item');
                    const isSelected = $item.hasClass('active') || $item.find('input:checked').length > 0;
                    $item.toggleClass('apfw-zero-results', count === 0 && !isSelected);
                }
            });

            // Also update category dropdown options if dropdown style is used
            $wrapper.find('.apfw-category-select option[data-tax="product_cat"]').each(function() {
                const $opt = $(this);
                const slug = $opt.data('slug');
                const name = $opt.data('name');
                if (slug && name && facetCounts.product_cat && facetCounts.product_cat[slug] !== undefined) {
                    const count = parseInt(facetCounts.product_cat[slug], 10) || 0;
                    $opt.text(name + ' (' + count + ')');
                }
            });
        }

        function getFilterUrl(paged = 1) {
            let basePath = window.location.href.split('?')[0];
            if (paged === 1) basePath = basePath.replace(/\/page\/\d+\/?$/, '/');

            const url = new URL(basePath);
            const params = new URLSearchParams($form.serialize());

            if ($searchInput.length && $searchInput.val().trim()) {
                params.set('apfw_search', $searchInput.val().trim());
            } else {
                params.delete('apfw_search');
            }

            const $orderby = $('.woocommerce-ordering select.orderby');
            if ($orderby.length && $orderby.val()) {
                params.set('orderby', $orderby.val());
            }

            if (paged > 1) params.set('paged', paged);

            const keysToDelete = [];
            params.forEach((value, key) => { if (!value) keysToDelete.push(key); });
            keysToDelete.forEach(key => params.delete(key));

            url.search = params.toString();
            return url.href;
        }

        function applyFilters(paged = 1, pushUrl = true) {
            if (typeof paged !== 'number' || isNaN(paged) || paged < 1) {
                paged = 1;
            }

            targetSelector = autoResolveWooContainer(targetSelector);

            const newUrl = getFilterUrl(paged);
            if (pushUrl && window.history && window.history.pushState) {
                window.history.pushState({ apfw: true, paged: paged, url: newUrl }, '', newUrl);
            }

            renderActiveChips();

            if (ajaxRequest) {
                ajaxRequest.abort();
            }

            $target = autoResolveTarget(targetProvider, customSelector);
            $target.find('.apfw-error-msg').remove();
            $wrapper.addClass('apfw-is-filtering');
            $target.addClass('apfw-loading').attr('aria-busy', 'true');

            const formData = $form.serializeArray();
            if ($searchInput.length && $searchInput.val().trim()) {
                formData.push({ name: 'apfw_search', value: $searchInput.val().trim() });
            }

            const postType = $wrapper.data('post-type') || $form.find('input[name="post_type"]').val() || settings.post_type || 'product';
            formData.push({ name: 'post_type', value: postType });

            // Auto-send Elementor widget context if detected
            if (elementId) {
                formData.push({ name: 'element_id', value: elementId });
            }
            if (pageId) {
                formData.push({ name: 'page_id', value: pageId });
            }

            formData.push({ name: 'action', value: 'apfw_filter_products' });
            formData.push({ name: 'nonce', value: settings.nonce });
            formData.push({ name: 'paged', value: paged });
            formData.push({ name: 'page_url', value: window.location.href });

            const $orderby = $('.woocommerce-ordering select.orderby');
            if ($orderby.length && $orderby.val()) {
                formData.push({ name: 'orderby', value: $orderby.val() });
            }

            if (useCacheBusting) formData.push({ name: '_cb', value: Date.now() });

            ajaxRequest = $.post(settings.ajax_url, formData, function(response) {
                const data = response.data || response;

                if (data && data.success !== false) {
                    errorCount = 0;

                    $('.woocommerce-no-products-found').remove();
                    $target.html(data.html);
                    $target.children().addClass('apfw-card-animate');

                    // Update standard WooCommerce pagination
                    $target.siblings('.woocommerce-pagination').remove();
                    $target.parent().find('.woocommerce-pagination').not($target.find('.woocommerce-pagination')).remove();
                    if (data.pagination) {
                        $target.after(data.pagination);
                    }

                    // Update WooCommerce result count
                    if (data.result_count_html) {
                        if ($('.woocommerce-result-count').length) {
                            $('.woocommerce-result-count').replaceWith(data.result_count_html);
                        } else if ($('.woocommerce-ordering').length) {
                            $('.woocommerce-ordering').first().before(data.result_count_html);
                        }
                    }

                    // Update live product count badges (desktop header + mobile CTA button)
                    if (typeof data.count === 'number') {
                        const unit = data.count === 1 ? i18n.product : i18n.products;
                        if ($liveCountBadge.length) {
                            $liveCountBadge.text(data.count + ' ' + unit).show();
                        }
                        if ($applyBtnCount.length) {
                            $applyBtnCount.text('(' + data.count + ')');
                        }
                    }

                    // Update live facet counts
                    if (data.facet_counts) {
                        updateFacetCounts(data.facet_counts);
                    }

                    // Elementor frontend re-hydration (Swiper carousels, masonry, animations)
                    if (window.elementorFrontend && window.elementorFrontend.elementsHandler) {
                        const $elementorScope = $target.closest('.elementor-element');
                        if ($elementorScope.length) {
                            window.elementorFrontend.elementsHandler.runReadyElements($elementorScope);
                        }
                    }

                    // URL state synchronization without reloading
                    if (window.history && window.history.pushState) {
                        try {
                            const urlParams = new URLSearchParams();
                            $.each(formData, function(_, item) {
                                if (item.value && !['action', 'nonce', 'container', '_cb', 'page_url', 'paged'].includes(item.name)) {
                                    urlParams.append(item.name, item.value);
                                }
                            });
                            if (paged > 1) {
                                urlParams.append('paged', paged);
                            }
                            const newQuery = urlParams.toString();
                            const newUrl = window.location.pathname + (newQuery ? '?' + newQuery : '');
                            window.history.pushState({ apfw: true }, '', newUrl);
                        } catch (e) {}
                    }

                    // Trigger custom events for themes & developers
                    $(document).trigger('apfw_filtered', [ $target, data ]);
                    try {
                        document.dispatchEvent(new CustomEvent('apfw:filtered', { detail: { target: $target[0], data: data } }));
                    } catch (e) {}

                    $(document.body).trigger('post-load');
                    $(document.body).trigger('wc_fragments_refreshed');
                    $(document.body).trigger('wc_variation_form');
                    $(window).trigger('resize');
                } else {
                    handleAjaxError((data && data.message) ? data.message : 'Invalid response format');
                }
            }).fail(function(xhr, status, error) {
                if (status !== 'abort') handleAjaxError(error);
            }).always(function() {
                $wrapper.removeClass('apfw-is-filtering');
                $target.removeClass('apfw-loading').attr('aria-busy', 'false');
            });
        }

        function handleAjaxError(error) {
            errorCount++;
            if (typeof WP_DEBUG !== 'undefined' && WP_DEBUG) console.error('APFW AJAX Error:', error);

            if (errorCount >= 3) {
                window.location.reload();
            } else {
                $(targetSelector).first().prepend('<li class="apfw-error-msg woocommerce-error" style="list-style:none; grid-column: 1/-1; width: 100%; margin-bottom: 20px;">' + i18n.error_msg + '</li>');
            }
        }

        function resetFilters() {
            $form[0].reset();
            $wrapper.find('input[type="checkbox"], input[type="radio"]').prop('checked', false);
            $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
            $wrapper.find('.apfw-cat-btn[data-slug=""], .cat-btn[data-slug=""]').addClass('active apfw-active').attr('aria-pressed', 'true');
            $catInput.val('');
            $wrapper.find('.apfw-category-select').val('');
            if ($searchInput.length) $searchInput.val('');
            lastCheckedRating = '';
            if ($ratingHint.length) $ratingHint.text(i18n.any_rating);
            $minInput.val('');
            $maxInput.val('');
            $minSlider.val(boundMin);
            $maxSlider.val(boundMax);
            updateSliderTrack(boundMin, boundMax);
            applyFilters(1);
        }

        // Mobile Drawer Open/Close with Backdrop & Scroll Lock
        function openMobileDrawer() {
            $bodyDrawer.addClass('apfw-open');
            $backdrop.addClass('apfw-open');
            $mobileToggle.attr('aria-expanded', 'true');
            $('body').addClass('apfw-drawer-lock');
        }

        function closeMobileDrawer() {
            $bodyDrawer.removeClass('apfw-open');
            $backdrop.removeClass('apfw-open');
            $mobileToggle.attr('aria-expanded', 'false');
            $('body').removeClass('apfw-drawer-lock');
        }

        // Auto-submit change listeners with debounced execution
        $form.on('change', '.apfw-auto-submit', debounce(() => applyFilters(1), 220));
        $form.on('input', '.apfw-input', debounce(() => applyFilters(1), 450));
        $searchInput.on('input', debounce(() => applyFilters(1), 400));

        // Category Pill Buttons
        $form.on('click', '.apfw-cat-btn, .cat-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            // Allow clicking an already active non-"All" category pill to deselect it back to "All"
            const clickedSlug = $btn.data('slug');
            if (clickedSlug !== '' && $btn.hasClass('active')) {
                $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
                $wrapper.find('.apfw-cat-btn[data-slug=""], .cat-btn[data-slug=""]').addClass('active apfw-active').attr('aria-pressed', 'true');
                $catInput.val('');
            } else {
                $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
                $btn.addClass('active apfw-active').attr('aria-pressed', 'true');
                $catInput.val(clickedSlug);
            }
            applyFilters(1);
        });

        // Apply and Reset Buttons
        $wrapper.find('.apfw-apply-filters').on('click', function(e) {
            e.preventDefault();
            closeMobileDrawer();
            applyFilters(1);
        });

        $wrapper.on('click', '.apfw-reset-filters', function(e) {
            e.preventDefault();
            resetFilters();
        });

        // Empty-state reset button inside product grid
        $(document).on('click', '.apfw-empty-reset-btn', function(e) {
            e.preventDefault();
            resetFilters();
        });

        // Mobile Toggle, Close Button & Backdrop
        $mobileToggle.on('click', function(e) {
            e.preventDefault();
            if ($bodyDrawer.hasClass('apfw-open')) {
                closeMobileDrawer();
            } else {
                openMobileDrawer();
            }
        });

        $wrapper.find('.apfw-mobile-close').on('click', function(e) {
            e.preventDefault();
            closeMobileDrawer();
        });

        $backdrop.on('click', function() {
            closeMobileDrawer();
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $bodyDrawer.hasClass('apfw-open')) {
                closeMobileDrawer();
            }
        });

        // Standard WooCommerce Orderby dropdown interception
        $(document).on('submit', 'form.woocommerce-ordering', function(e) {
            e.preventDefault();
        });

        $(document).on('change', '.woocommerce-ordering select.orderby', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            applyFilters(1);
        });

        // Standard WooCommerce Pagination Click Handler
        $(document).on('click', '.woocommerce-pagination a', function(e) {
            const $link = $(this);
            const $container = $link.closest('.woocommerce');
            if ($container.length && !$container.find(targetSelector).length && !$(targetSelector).closest($container).length) {
                return;
            }

            e.preventDefault();
            const urlParams = new URLSearchParams(this.search);
            let paged = 1;
            const pageMatch = this.href.match(/\/page\/(\d+)/);
            if (pageMatch) {
                paged = parseInt(pageMatch[1], 10);
            } else if (urlParams.has('paged')) {
                paged = parseInt(urlParams.get('paged'), 10);
            }

            applyFilters(paged);

            const $scrollTarget = $(targetSelector).first();
            if ($scrollTarget.length) {
                $('html, body').animate({ scrollTop: $scrollTarget.offset().top - 100 }, 400);
            }
        });

        // Browser Back/Forward navigation (popstate)
        if ($('.apfw-wrapper').index($wrapper) === 0) {
            window.addEventListener('popstate', function() {
                const urlParams = new URLSearchParams(window.location.search);

                // Search
                if ($searchInput.length) {
                    $searchInput.val(urlParams.get('apfw_search') || urlParams.get('s') || '');
                }

                // Category
                const cat = urlParams.get('apfw_category') || '';
                $catInput.val(cat);
                $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
                $wrapper.find('.apfw-cat-btn[data-slug="' + cat + '"], .cat-btn[data-slug="' + cat + '"]').addClass('active apfw-active').attr('aria-pressed', 'true');
                $wrapper.find('.apfw-category-select').val(cat);

                // Price
                const minP = urlParams.get('apfw_min_price') || '';
                const maxP = urlParams.get('apfw_max_price') || '';
                $minInput.val(minP);
                $maxInput.val(maxP);
                $minSlider.val(minP ? parseFloat(minP) : boundMin);
                $maxSlider.val(maxP ? parseFloat(maxP) : boundMax);
                updateSliderTrack(minP ? parseFloat(minP) : boundMin, maxP ? parseFloat(maxP) : boundMax);

                // Dynamic attributes
                $wrapper.find('input.apfw-attr-checkbox').each(function() {
                    const $chk = $(this);
                    const name = $chk.attr('name');
                    const values = urlParams.getAll(name);
                    $chk.prop('checked', values.includes($chk.val()));
                });

                // Rating
                const rating = urlParams.get('apfw_rating') || '';
                lastCheckedRating = rating;
                $wrapper.find('input[name="apfw_rating"]').prop('checked', false);
                if (rating) {
                    $wrapper.find('input[name="apfw_rating"][value="' + rating + '"]').prop('checked', true);
                    if ($ratingHint.length) $ratingHint.text(rating + '★ ' + i18n.and_up);
                } else if ($ratingHint.length) {
                    $ratingHint.text(i18n.any_rating);
                }

                // In Stock & On Sale
                $wrapper.find('input[name="apfw_in_stock"]').prop('checked', urlParams.get('apfw_in_stock') === '1');
                $wrapper.find('input[name="apfw_on_sale"]').prop('checked', urlParams.get('apfw_on_sale') === '1');

                // Page
                const paged = parseInt(urlParams.get('paged'), 10) || 1;

                applyFilters(paged, false);
            });
        }
    });
});
