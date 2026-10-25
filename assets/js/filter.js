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

    // Helper: Auto-detect products target container (Elementor Loop Grid, Products Archive, or standard WooCommerce)
    function autoResolveTargetContainer(preferredSelector) {
        if (preferredSelector && $(preferredSelector).length) {
            return preferredSelector;
        }

        // 1. Auto-detect Elementor Loop Grid
        if ($('.elementor-widget-loop-grid').length) {
            return '.elementor-widget-loop-grid';
        }
        if ($('.elementor-loop-container').length) {
            return '.elementor-loop-container';
        }

        // 2. Auto-detect Elementor WooCommerce Products Widgets
        if ($('.elementor-widget-woocommerce-products .products').length) {
            return '.elementor-widget-woocommerce-products .products';
        }
        if ($('.elementor-widget-wc-archive-products .products').length) {
            return '.elementor-widget-wc-archive-products .products';
        }

        // 3. Auto-detect standard WooCommerce shop / product loops
        if ($('ul.products').length) {
            return 'ul.products';
        }
        if ($('.products').length) {
            return '.products';
        }

        return preferredSelector || '.products';
    }

    // Helper: Auto-extract Elementor template_id from Loop Grid widget settings or repeater items
    function autoDetectElementorTemplateId(targetSelector) {
        let templateId = '';
        const $target = $(targetSelector);

        // Find nearest or first loop grid widget
        let $loopWidget = $target.closest('.elementor-widget-loop-grid');
        if (!$loopWidget.length) {
            $loopWidget = $target.find('.elementor-widget-loop-grid');
        }
        if (!$loopWidget.length) {
            $loopWidget = $('.elementor-widget-loop-grid').first();
        }

        if ($loopWidget.length) {
            const dataSettings = $loopWidget.data('settings');
            if (dataSettings && dataSettings.template_id) {
                templateId = parseInt(dataSettings.template_id, 10);
            }
        }

        return templateId;
    }

    $('.apfw-wrapper').each(function() {
        const $wrapper = $(this);
        const $form = $wrapper.find('.apfw-form');
        if (!$form.length) return;

        const instanceId = $wrapper.data('instance');
        const ajaxConfig = (typeof apfw_filter_ajax !== 'undefined') ? apfw_filter_ajax : (typeof adv_filter_ajax !== 'undefined' ? adv_filter_ajax : {});
        const i18n = ajaxConfig.i18n || {
            clear_all: 'Clear all',
            category: 'Category',
            price: 'Price',
            size: 'Size',
            color: 'Color',
            rating: 'Rating',
            in_stock: 'In Stock',
            error_msg: 'Filter failed. Please try again.',
            show_filters: 'Filters',
            hide_filters: 'Hide Filters'
        };

        const settings = (window.apfw_instances && window.apfw_instances[instanceId]) 
                         ? window.apfw_instances[instanceId] 
                         : {
                             container: $wrapper.data('container') || '',
                             ajax_url: ajaxConfig.ajax_url || '/wp-admin/admin-ajax.php',
                             nonce: ajaxConfig.nonce || ''
                         };

        // Automatic Elementor Loop Grid & Container Resolution (Zero manual config required)
        let targetSelector = autoResolveTargetContainer(settings.container || $wrapper.data('container'));
        let filterMode     = $wrapper.data('mode') || 'standard';
        let queryId        = $wrapper.data('query-id') || '';
        let templateId     = $wrapper.data('template-id') || '';
        const useCacheBusting = $wrapper.data('cache-busting') === 'yes';

        // Auto-switch mode and detect template if Elementor Loop Grid is present
        if ($(targetSelector).is('.elementor-widget-loop-grid, .elementor-loop-container') || $(targetSelector).closest('.elementor-widget-loop-grid').length || $('.elementor-widget-loop-grid').length) {
            filterMode = 'elementor';
            if (!templateId) {
                templateId = autoDetectElementorTemplateId(targetSelector);
            }
        }

        let ajaxRequest = null;
        let errorCount  = 0;

        // Elements
        const $minInput     = $wrapper.find('.apfw-min-price');
        const $maxInput     = $wrapper.find('.apfw-max-price');
        const $minSlider    = $wrapper.find('.apfw-slider-min');
        const $maxSlider    = $wrapper.find('.apfw-slider-max');
        const $sliderWrap   = $wrapper.find('.apfw-dual-slider-wrap');
        const $catInput     = $wrapper.find('.apfw-cat-input');
        const $activeChips  = $wrapper.find('.apfw-active-chips');
        const $mobileToggle = $wrapper.find('.apfw-mobile-toggle');
        const $bodyDrawer   = $wrapper.find('.apfw-body');
        const $badgeCount   = $wrapper.find('.apfw-active-count');

        const boundMin = parseFloat($wrapper.data('price-min')) || 0;
        const boundMax = parseFloat($wrapper.data('price-max')) || 1000;

        // Dual-handle Price Slider logic
        function updateSliderTrack(minVal, maxVal) {
            if (!$sliderWrap.length) return;
            const range = boundMax - boundMin || 1;
            const minPercent = Math.max(0, Math.min(100, ((minVal - boundMin) / range) * 100));
            const maxPercent = Math.max(0, Math.min(100, ((maxVal - boundMin) / range) * 100));

            $sliderWrap[0].style.setProperty('--apfw-slider-min', minPercent + '%');
            $sliderWrap[0].style.setProperty('--apfw-slider-max', maxPercent + '%');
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
                $minInput.val(minVal === boundMin ? '' : minVal);
                updateSliderTrack(minVal, maxVal);
            });

            $maxSlider.on('input', function() {
                let minVal = parseFloat($minSlider.val());
                let maxVal = parseFloat($maxSlider.val());
                if (maxVal < minVal) {
                    maxVal = minVal;
                    $maxSlider.val(maxVal);
                }
                $maxInput.val(maxVal === boundMax ? '' : maxVal);
                updateSliderTrack(minVal, maxVal);
            });

            $minSlider.on('change', debounce(() => applyFilters(1), 300));
            $maxSlider.on('change', debounce(() => applyFilters(1), 300));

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

        // Active Filter Chips Builder
        function renderActiveChips() {
            if (!$activeChips.length) return;

            const chips = [];

            // Category
            const catVal = $catInput.val() || $wrapper.find('.apfw-category-select').val();
            if (catVal) {
                let catLabel = catVal;
                const $activeBtn = $wrapper.find('.apfw-cat-btn.active[data-slug="' + catVal + '"], .cat-btn.active[data-slug="' + catVal + '"]');
                if ($activeBtn.length) {
                    catLabel = $activeBtn.text();
                } else {
                    const $selectedOption = $wrapper.find('.apfw-category-select option:selected');
                    if ($selectedOption.length && $selectedOption.val()) {
                        catLabel = $selectedOption.text().replace(/\s*\(\d+\)$/, '');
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
                const currency = ajaxConfig.currency_symbol || '$';
                const label = (minP ? currency + minP : currency + boundMin) + ' – ' + (maxP ? currency + maxP : currency + boundMax);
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

            // Sizes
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

            // Color
            const $checkedColor = $wrapper.find('input[name="apfw_color"]:checked');
            if ($checkedColor.length) {
                const label = $checkedColor.closest('label').text().trim();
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
                    value: $checkedRating.val() + '★+',
                    clear: function() {
                        $checkedRating.prop('checked', false);
                    }
                });
            }

            // In Stock
            const $chkStock = $wrapper.find('input[name="apfw_in_stock"]:checked');
            if ($chkStock.length) {
                chips.push({
                    type: 'stock',
                    name: i18n.in_stock,
                    value: i18n.in_stock,
                    clear: function() {
                        $chkStock.prop('checked', false);
                    }
                });
            }

            // Update badge count
            if ($badgeCount.length) {
                if (chips.length > 0) {
                    $badgeCount.text(chips.length).show();
                } else {
                    $badgeCount.hide();
                }
            }

            if (chips.length === 0) {
                $activeChips.empty().hide();
                return;
            }

            let html = '<div class="apfw-chips-list">';
            chips.forEach((chip, index) => {
                html += '<span class="apfw-chip" data-chip-index="' + index + '">' +
                        '<span class="apfw-chip-text"><strong class="apfw-chip-name">' + chip.name + ':</strong> ' + chip.value + '</span>' +
                        '<button type="button" class="apfw-chip-remove" aria-label="Remove ' + chip.name + ' filter">&times;</button>' +
                        '</span>';
            });
            html += '<button type="button" class="apfw-chip-clear-all">' + i18n.clear_all + '</button>';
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

        function getFilterUrl(paged = 1) {
            let basePath = window.location.href.split('?')[0];
            if (paged === 1) basePath = basePath.replace(/\/page\/\d+\/?$/, '/');
            
            const url = new URL(basePath);
            const params = new URLSearchParams($form.serialize());

            // Preserve WooCommerce Orderby dropdown
            const $orderby = $('.woocommerce-ordering select.orderby');
            if ($orderby.length && $orderby.val()) {
                params.set('orderby', $orderby.val());
            }

            if (filterMode === 'elementor' && queryId !== '') params.set('apfw_query_id', queryId);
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

            // Always ensure target selector is fresh in case of dynamic DOM insertion
            targetSelector = autoResolveTargetContainer(targetSelector);

            if (!templateId && filterMode === 'elementor') {
                templateId = autoDetectElementorTemplateId(targetSelector);
            }

            const newUrl = getFilterUrl(paged);
            if (pushUrl && window.history && window.history.pushState) {
                window.history.pushState({ apfw: true, paged: paged, url: newUrl }, '', newUrl);
            }

            renderActiveChips();

            if (ajaxRequest) {
                ajaxRequest.abort();
            }

            const $target = $(targetSelector);
            $target.find('.apfw-error-msg').remove();
            $target.addClass('apfw-loading').attr('aria-busy', 'true').css({ 'opacity': '0.5', 'pointer-events': 'none' });

            const formData = $form.serializeArray();
            formData.push({ name: 'action', value: 'apfw_filter_products' });
            formData.push({ name: 'nonce', value: settings.nonce });
            formData.push({ name: 'container', value: targetSelector });
            formData.push({ name: 'paged', value: paged });
            formData.push({ name: 'filter_mode', value: filterMode });
            formData.push({ name: 'page_url', value: window.location.href });

            const $orderby = $('.woocommerce-ordering select.orderby');
            if ($orderby.length && $orderby.val()) {
                formData.push({ name: 'orderby', value: $orderby.val() });
            }

            if (templateId) formData.push({ name: 'template_id', value: templateId });
            if (queryId) formData.push({ name: 'apfw_query_id', value: queryId });
            if (useCacheBusting) formData.push({ name: '_cb', value: Date.now() });

            const requestUrl = (filterMode === 'elementor' && ajaxConfig.rest_url)
                ? ajaxConfig.rest_url + 'advanced-filter/v1/elementor-loop'
                : settings.ajax_url;

            ajaxRequest = $.post(requestUrl, formData, function(response) {
                let data = response.data || response;

                if (data && data.success !== false) {
                    errorCount = 0;

                    // Update detected template id if server auto-discovered it
                    if (data.detected_template && !templateId) {
                        templateId = data.detected_template;
                    }

                    if (filterMode === 'elementor' || $target.is('.elementor-widget-loop-grid, .elementor-loop-container') || $target.find('.elementor-loop-container').length) {
                        let $loopContainer = $target.find('.elementor-loop-container').length ? $target.find('.elementor-loop-container') : $target;
                        $loopContainer.html(data.html);

                        $target.find('.woocommerce-pagination, nav.elementor-pagination').remove();
                        if (data.pagination) $loopContainer.after(data.pagination);

                        // Seamless Elementor Widget Re-initialization
                        if (typeof elementorFrontend !== 'undefined') {
                            if (elementorFrontend.elementsHandler && elementorFrontend.elementsHandler.runReadyTrigger) {
                                $target.find('.elementor-widget, .elementor-element').each(function() {
                                    elementorFrontend.elementsHandler.runReadyTrigger($(this));
                                });
                            }
                            if (elementorFrontend.hooks && elementorFrontend.hooks.doAction) {
                                elementorFrontend.hooks.doAction('frontend/element_ready/global', $target, $);
                            }
                        }
                    } else {
                        $target.html(data.html);
                        $target.siblings('.woocommerce-pagination').remove();
                        $target.parent().find('.woocommerce-pagination').not($target.find('.woocommerce-pagination')).remove();
                        if (data.pagination) {
                            $target.after(data.pagination);
                        }
                    }

                    // Update WooCommerce result count if provided
                    if (data.result_count_html) {
                        $('.woocommerce-result-count').replaceWith(data.result_count_html);
                    }

                    $(document.body).trigger('post-load');
                    $(document.body).trigger('wc_fragments_refreshed');
                    $(document.body).trigger('wc_variation_form');
                    $(window).trigger('resize');
                } else {
                    handleAjaxError((data && data.message) ? data.message : "Invalid response format");
                }
            }).fail(function(xhr, status, error) {
                if (status !== 'abort') handleAjaxError(error);
            }).always(function() {
                $target.removeClass('apfw-loading').attr('aria-busy', 'false').css({ 'opacity': '1', 'pointer-events': 'auto' });
            });
        }

        function handleAjaxError(error) {
            errorCount++;
            if (typeof WP_DEBUG !== 'undefined' && WP_DEBUG) console.error('APFW AJAX Error:', error);

            if (errorCount >= 3) {
                window.location.reload();
            } else {
                $(targetSelector).prepend('<div class="apfw-error-msg woocommerce-error" style="grid-column: 1/-1; width: 100%; margin-bottom: 20px;">' + i18n.error_msg + '</div>');
            }
        }

        function resetFilters() {
            $form[0].reset();
            $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
            $wrapper.find('.apfw-cat-btn[data-slug=""], .cat-btn[data-slug=""]').addClass('active apfw-active').attr('aria-pressed', 'true');
            $catInput.val('');
            $minInput.val('');
            $maxInput.val('');
            $minSlider.val(boundMin);
            $maxSlider.val(boundMax);
            updateSliderTrack(boundMin, boundMax);
            applyFilters(1);
        }

        // Auto-submit change listeners with debounced execution
        $form.on('change', '.apfw-auto-submit', debounce(() => applyFilters(1), 300));
        $form.on('input', '.apfw-input', debounce(() => applyFilters(1), 600));

        // Category Buttons
        $form.on('click', '.apfw-cat-btn, .cat-btn', function(e) {
            e.preventDefault();
            $wrapper.find('.apfw-cat-btn, .cat-btn').removeClass('active apfw-active').attr('aria-pressed', 'false');
            $(this).addClass('active apfw-active').attr('aria-pressed', 'true');
            $catInput.val($(this).data('slug'));
            applyFilters(1);
        });

        // Apply and Reset Buttons
        $wrapper.find('.apfw-apply-filters').on('click', function(e) {
            e.preventDefault();
            if ($(window).width() <= 768 && $bodyDrawer.hasClass('apfw-open')) {
                $bodyDrawer.removeClass('apfw-open');
                $mobileToggle.attr('aria-expanded', 'false');
            }
            applyFilters(1);
        });

        $wrapper.find('.apfw-reset-filters').on('click', function(e) {
            e.preventDefault();
            resetFilters();
        });

        // Mobile Toggle & Drawer
        $mobileToggle.on('click', function(e) {
            e.preventDefault();
            const isOpen = $bodyDrawer.toggleClass('apfw-open').hasClass('apfw-open');
            $mobileToggle.attr('aria-expanded', isOpen ? 'true' : 'false');
        });

        $wrapper.find('.apfw-mobile-close').on('click', function(e) {
            e.preventDefault();
            $bodyDrawer.removeClass('apfw-open');
            $mobileToggle.attr('aria-expanded', 'false');
        });

        // Orderby dropdown change triggers filter AJAX
        $(document).on('change', '.woocommerce-ordering select.orderby', function() {
            applyFilters(1);
        });

        // Scoped Pagination Click Handler
        $(document).on('click', '.woocommerce-pagination a, nav.elementor-pagination a', function(e) {
            const $link = $(this);
            const $container = $link.closest('.elementor-widget-loop-grid, .woocommerce, .products');
            if ($container.length && !$container.is(targetSelector) && !$container.find(targetSelector).length && !$(targetSelector).find($container).length) {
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

            const $scrollTarget = $(targetSelector);
            if ($scrollTarget.length) {
                $('html, body').animate({ scrollTop: $scrollTarget.offset().top - 100 }, 400);
            }
        });

        // Browser Back/Forward navigation (popstate)
        if ($('.apfw-wrapper').index($wrapper) === 0) {
            window.addEventListener('popstate', function() {
                const urlParams = new URLSearchParams(window.location.search);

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

                // Rating
                const rating = urlParams.get('apfw_rating') || '';
                $wrapper.find('input[name="apfw_rating"]').prop('checked', false);
                if (rating) {
                    $wrapper.find('input[name="apfw_rating"][value="' + rating + '"]').prop('checked', true);
                }

                // In Stock
                const inStock = urlParams.get('apfw_in_stock');
                $wrapper.find('input[name="apfw_in_stock"]').prop('checked', inStock === '1');

                // Page
                const paged = parseInt(urlParams.get('paged'), 10) || 1;

                applyFilters(paged, false);
            });
        }
    });
});
