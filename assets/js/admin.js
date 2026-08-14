jQuery(document).ready(function($) {
    
    /**
     * Helper function for translations
     * Uses translations passed from PHP via redshapeEasylabelsAjax.translations
     * 
     * @param {string} string - The string to translate
     * @returns {string} - The translated string or original if not found
     */
    function __(string) {
        if (typeof redshapeEasylabelsAjax !== 'undefined' && 
            typeof redshapeEasylabelsAjax.translations !== 'undefined' && 
            redshapeEasylabelsAjax.translations[string]) {
            return redshapeEasylabelsAjax.translations[string];
        }
        return string;
    }

    /**
     * Escape untrusted text before inserting it into an HTML template.
     * Prefer jQuery's .text()/.attr() APIs for new UI, but keep this helper for
     * the few complex legacy templates that still need to be assembled.
     *
     * @param {*} value Value to escape.
     * @returns {string} HTML-safe text.
     */
    function escapeHtml(value) {
        return String(value === null || typeof value === 'undefined' ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Only return values accepted by the browser as CSS colors. This prevents
     * imported configuration values from breaking out of legacy style strings.
     *
     * @param {*} value Candidate color.
     * @param {string} fallback Safe fallback color.
     * @returns {string} A browser-normalized CSS color.
     */
    function normalizeCssColor(value, fallback) {
        var probe = document.createElement('span');
        probe.style.color = '';
        probe.style.color = String(value || '');
        return probe.style.color || fallback;
    }
    
    /**
     * Safe wrapper for AJAX calls with robust error handling
     * 
     * @param {Object} options - jQuery AJAX options
     * @returns {jqXHR} jQuery XHR object
     */
    function safeAjax(options) {
        options = options || {};

        const originalBeforeSend = options.beforeSend;
        const originalSuccess = options.success;
        const originalError = options.error;
        const originalComplete = options.complete;
        const suppressGlobalError = options.suppressGlobalError === true;
        const ajaxOptions = $.extend({}, options, {
            timeout: typeof options.timeout === 'number' ? options.timeout : 15000,
            dataType: options.dataType || 'json'
        });

        // This is a safeAjax-only option, not a jQuery.ajax setting.
        delete ajaxOptions.suppressGlobalError;

        ajaxOptions.beforeSend = function(xhr, settings) {
            xhr.setRequestHeader('X-Redshape-Easylabels-Request', 'true');
            if (typeof originalBeforeSend === 'function') {
                return originalBeforeSend.call(this, xhr, settings);
            }
        };

        // Always run the common error path and then the request-specific one.
        // Deliberate aborts are cleaned up but do not produce a user-facing error.
        ajaxOptions.error = function(xhr, status, error) {
            let userMessage = __('Error occurred');

            try {
                if (status === 'timeout') {
                    userMessage = __('Loading...') + ' ' + __('Please wait...');
                } else if (xhr && xhr.status === 403) {
                    userMessage = __('You do not have permission');
                }

                $('.loading').removeClass('loading');
                if (status !== 'abort' && !suppressGlobalError) {
                    showMessage(userMessage, 'error');
                }
            } finally {
                if (typeof originalError === 'function') {
                    originalError.call(this, xhr, status, error);
                }
            }
        };

        ajaxOptions.complete = function(xhr, status) {
            if (typeof originalComplete === 'function') {
                originalComplete.call(this, xhr, status);
            }
        };

        // Wrapper success to keep response-processing failures contained.
        ajaxOptions.success = function(response, status, xhr) {
            try {
                if (typeof originalSuccess === 'function') {
                    originalSuccess.call(this, response, status, xhr);
                }
            } catch (e) {
                showMessage(__('Error processing response'), 'error');
            }
        };
        
        // Wrap in try/catch for extra safety
        try {
            return $.ajax(ajaxOptions);
        } catch (e) {
            showMessage(__('Critical error. Reload the page.'), 'error');
            const deferred = $.Deferred();
            deferred.reject(e);
            return deferred.promise();
        }
    }
    
    /**
     * Helper: returns extra badge styles (text color, border radius, blink)
     * based on the label config stored in redshapeEasylabelsAjax.labels_config.
     *
     * @param {string} labelId   - Label key/id
     * @param {string} labelColor - Primary background color
     * @returns {{ textColor, borderRadius, blinkClass, blinkStyle }}
     */
    function getLabelBadgeExtraStyles(labelId, labelColor) {
        var cfg = null;
        if (typeof redshapeEasylabelsAjax !== 'undefined' && redshapeEasylabelsAjax.labels_config) {
            cfg = redshapeEasylabelsAjax.labels_config[labelId] || null;
        }
        labelColor       = normalizeCssColor(labelColor, '#999999');
        var textColor    = normalizeCssColor(cfg && cfg.text_color, 'white');
        var borderRadius = (cfg && typeof cfg.border_radius !== 'undefined') ? parseInt(cfg.border_radius, 10) : 0;
        borderRadius     = Number.isFinite(borderRadius) ? Math.max(0, Math.min(borderRadius, 100)) : 0;
        var allowedBorderStyles = ['none', 'solid', 'dashed', 'dotted', 'double'];
        var borderStyle  = cfg && allowedBorderStyles.indexOf(cfg.border_style) !== -1 ? cfg.border_style : 'none';
        var borderColor  = normalizeCssColor(cfg && cfg.border_color, labelColor);
        var borderCss    = (borderStyle === 'none')
            ? ''
            : ' border: 2px ' + borderStyle + ' ' + borderColor + ';';
        var blink        = (cfg && !!cfg.blink);
        var blinkClass   = blink ? ' label-blink' : '';
        var blinkStyle   = '';
        if (blink) {
            var bc2   = normalizeCssColor(cfg && cfg.blink_color2, '#ffffff');
            var btc2  = normalizeCssColor(cfg && cfg.blink_text_color2, '#000000');
            var bbc2  = normalizeCssColor(cfg && cfg.blink_border_color2, borderColor);
            var bdur  = (cfg && cfg.blink_duration)      ? parseInt(cfg.blink_duration, 10) : 1000;
            bdur = Number.isFinite(bdur) ? Math.max(250, Math.min(bdur, 60000)) : 1000;
            blinkStyle = ' --blink-color1: ' + labelColor + '; --blink-text-color1: ' + textColor +
                         '; --blink-color2: ' + bc2 + '; --blink-text-color2: ' + btc2 +
                         '; --blink-border-color1: ' + borderColor + '; --blink-border-color2: ' + bbc2 +
                         '; --blink-duration: ' + bdur + 'ms;';
        }
        return { textColor: textColor, borderRadius: borderRadius, borderCss: borderCss, blinkClass: blinkClass, blinkStyle: blinkStyle };
    }

    function resetBlinkAnimations() {
        var elements = document.querySelectorAll('.label-blink');
        if (!elements.length) return;
        var now = Date.now();

        // Phase 1: stop ALL animations at once (no reflow yet)
        elements.forEach(function(el) {
            el.style.animationName = 'none';
        });

        // Single reflow for ALL elements together — they all transition out simultaneously
        void document.body.offsetHeight;

        // Phase 2: restart ALL with the same phase offset so they're perfectly in sync
        elements.forEach(function(el) {
            var m = (el.getAttribute('style') || '').match(/--blink-duration:\s*(\d+)ms/);
            var duration = m ? parseInt(m[1], 10) : 1000;
            el.style.animationDelay    = -(now % duration) + 'ms';
            el.style.animationDuration = duration + 'ms';
            el.style.animationName     = ''; // remove inline override → CSS class takes over
        });
    }

    function hydratePostLabelsFromRenderedTable() {
        if (
            typeof redshapeEasylabelsAjax === 'undefined' ||
            $('.wp-list-table .column-content_label').length === 0
        ) {
            return;
        }

        var currentMap = redshapeEasylabelsAjax.post_labels;
        if (!currentMap || typeof currentMap !== 'object' || Array.isArray(currentMap)) {
            currentMap = {};
        }

        $('.wp-list-table tbody tr').each(function() {
            var $row = $(this);
            var postId = String($row.find('input[type="checkbox"]').first().val() || '');
            if (!/^\d+$/.test(postId)) {
                return;
            }

            var renderedLabels = [];
            $row.find('td.column-content_label .content-label-badge').each(function() {
                var $badge = $(this);
                var labelId = String($badge.attr('data-label-id') || '');
                if (!labelId) {
                    return;
                }

                var config = redshapeEasylabelsAjax.labels_config && redshapeEasylabelsAjax.labels_config[labelId]
                    ? redshapeEasylabelsAjax.labels_config[labelId]
                    : {};
                renderedLabels.push({
                    id: labelId,
                    name: String($badge.attr('data-label-name') || config.name || $badge.text().trim() || labelId),
                    color: normalizeCssColor(
                        $badge.attr('data-label-color') || config.color || $badge.css('background-color'),
                        '#999999'
                    )
                });
            });

            delete currentMap[postId];
            if (renderedLabels.length) {
                currentMap[postId] = renderedLabels;
            }
        });

        redshapeEasylabelsAjax.post_labels = currentMap;
    }

    // Insert labels next to post titles
    function insertInlineLabels() {
        // Check if we need to insert inline labels
        if (typeof redshapeEasylabelsAjax === 'undefined') {
            return;
        }
        
        // NEW: Check if post type is enabled
        if (typeof redshapeEasylabelsAjax.post_type_enabled !== 'undefined' && !redshapeEasylabelsAjax.post_type_enabled) {
            return;
        }
        
        if (typeof redshapeEasylabelsAjax.display_mode === 'undefined' || 
            (redshapeEasylabelsAjax.display_mode !== 'inline' && redshapeEasylabelsAjax.display_mode !== 'both')) {
            return;
        }
        
        hydratePostLabelsFromRenderedTable();

        if (typeof redshapeEasylabelsAjax.post_labels === 'undefined') {
            return;
        }
        
        // For each post with labels
        $.each(redshapeEasylabelsAjax.post_labels, function(postId, labels) {
            var titleLink = $('.wp-list-table .row-title').filter(function() {
                return $(this).closest('tr').find('input[type="checkbox"]').val() == postId;
            });
            
            if (titleLink.length && Array.isArray(labels) && labels.length) {
                // Check if labels have already been inserted
                if (titleLink.next('.content-label-wrapper').length > 0) {
                    return;
                }

                var $labelsWrapper = createInlineLabelsWrapper(postId);
                $.each(labels, function(index, label) {
                    if (label && typeof label.id !== 'undefined') {
                        $labelsWrapper.append(createLabelBadge(label.id, postId, label.name, label.color, true));
                    }
                });
                $labelsWrapper.append(createInlineAddButton(postId));
                titleLink.after($labelsWrapper);
            }
        });

        // Add + button also for posts without labels
        $('.wp-list-table .row-title').each(function() {
            var titleLink = $(this);
            var postId = titleLink.closest('tr').find('input[type="checkbox"]').val();

            if (!titleLink.next('.content-label-wrapper').length && postId) {
                var $emptyWrapper = createInlineLabelsWrapper(postId);
                $emptyWrapper.append(createInlineAddButton(postId));
                titleLink.after($emptyWrapper);
            }
        });
    }

    function createInlineLabelsWrapper(postId) {
        return $('<span>', {
            'class': 'content-label-wrapper title-labels-inline'
        }).attr('data-post-id', String(postId)).css({
            marginLeft: '10px',
            display: 'inline-flex',
            flexWrap: 'wrap',
            gap: '4px',
            alignItems: 'center',
            verticalAlign: 'middle'
        });
    }

    function createInlineAddButton(postId) {
        return $('<button>', {
            type: 'button',
            'class': 'add-label-btn inline-add-btn',
            title: __('Add label'),
            'aria-label': __('Add label'),
            text: '+'
        }).attr('data-post-id', String(postId)).css({
            background: '#007cba',
            border: '1px solid #007cba',
            color: 'white',
            padding: 0,
            borderRadius: '50%',
            cursor: 'pointer',
            fontSize: '8px',
            lineHeight: 1,
            width: '14px',
            height: '14px',
            display: 'inline-flex',
            alignItems: 'center',
            justifyContent: 'center'
        });
    }

    function isPostListScreen() {
        return $('body').hasClass('edit-php') || window.pagenow === 'edit';
    }

    // wp_localize_script() serializes scalar booleans as "1" / "" strings.
    // Accept the native JSON forms too so this remains correct if the data is
    // later emitted with wp_add_inline_script().
    function localizedFlagIsEnabled(value) {
        return value === true || value === 1 || value === '1' || value === 'true';
    }

    function isPluginEnabledForCurrentPostType() {
        return typeof redshapeEasylabelsAjax !== 'undefined' &&
            localizedFlagIsEnabled(redshapeEasylabelsAjax.post_type_enabled);
    }

    function canCreateLabels() {
        return typeof redshapeEasylabelsAjax !== 'undefined' &&
            localizedFlagIsEnabled(redshapeEasylabelsAjax.can_create_labels);
    }

    function isContentLabelScreen() {
        return isPluginEnabledForCurrentPostType() &&
            (isPostListScreen() || $('body').hasClass('post-php') || $('body').hasClass('post-new-php'));
    }

    // Insert labels after page load.
    // Uses MutationObserver instead of setTimeout polling: fires exactly once
    // when .wp-list-table .row-title appears in the DOM, with no wasted intervals.
    function initializeInlineLabels() {
        if (!isPostListScreen() || !isPluginEnabledForCurrentPostType()) {
            return;
        }

        if ( typeof redshapeEasylabelsAjax === 'undefined' ) {
            // wp_localize_script() should run before this file; avoid a body-wide
            // observer on a page that cannot become valid through a DOM mutation.
            return;
        }

        // Table already in DOM — insert immediately.
        if ( $( '.wp-list-table .row-title' ).length > 0 ) {
            insertInlineLabels();
            resetBlinkAnimations();
            return;
        }

        // Table not yet rendered — observe until it appears.
        var tableObserver = new MutationObserver( function () {
            if ( $( '.wp-list-table .row-title' ).length > 0 ) {
                tableObserver.disconnect();
                insertInlineLabels();
                resetBlinkAnimations();
            }
        } );
        tableObserver.observe( document.body, { childList: true, subtree: true } );
    }

    // Start initialization
    initializeLabelEvents();
    initializeInlineLabels();

    if (isContentLabelScreen() || $('.label-blink').length) {
        // Sync any server-rendered blink badges (filter bar) to global clock.
        setTimeout(resetBlinkAnimations, 200);
        setInterval(resetBlinkAnimations, 30000);
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) { resetBlinkAnimations(); }
        });
    }

    // Re-apply inline labels when list table is refreshed via AJAX
    $(document).on('redshapeEasylabels:tableUpdated', function() {
        initializeLabelEvents();
        initializeInlineLabels();
        setTimeout(function() {
            initializeDragAndDrop();
        }, 100);
    });

    // WordPress Quick Edit replaces the saved row with fresh server markup.
    // Reuse the normal list-table rehydration after its successful inline-save
    // response so client-side inline labels are restored without a refresh.
    $(document)
        .off('ajaxComplete.redshapeEasylabelsQuickEdit')
        .on('ajaxComplete.redshapeEasylabelsQuickEdit', function(event, xhr, settings) {
            var requestData = settings && settings.data;
            var isInlineSave = typeof requestData === 'string'
                ? /(?:^|&)action=inline-save(?:&|$)/.test(requestData)
                : !!(requestData && requestData.action === 'inline-save');
            var response = xhr && xhr.responseText;

            if (
                !isInlineSave ||
                !isPostListScreen() ||
                !isPluginEnabledForCurrentPostType() ||
                typeof response !== 'string' ||
                response.indexOf('<tr') === -1
            ) {
                return;
            }

            // ajaxComplete runs after core's success callback. Deferring one
            // task also covers integrations that replace the row lazily.
            window.setTimeout(function() {
                $(document).trigger('redshapeEasylabels:tableUpdated');
            }, 0);
        });
    
    // Initialize events for labels
    function initializeLabelEvents() {
        // Remove all existing event listeners to avoid duplicates
        $(document).off('click.contentlabels');
        $(document).off('keydown.contentlabels');

        $('.filter-badge, .filter-badge-fixed').attr({role: 'link', tabindex: 0});
        $('.add-label-btn, .metabox-add-btn').attr({'aria-haspopup': 'listbox', 'aria-expanded': 'false'});
        
        // Use event delegation to capture all clicks on + buttons, both inline, column and metabox
        $(document).on('click.contentlabels', '.add-label-btn, .metabox-add-btn', function(e) {
            handleAddButtonClick.call(this, e);
        });
        
        // Event listener to remove labels (only in tables, inline and meta box, NOT in quick filters)
        $(document).on('click.contentlabels', '.wp-list-table .content-label-badge, .title-labels-inline .content-label-badge, .metabox-labels .content-label-badge', function(e) {
            handleRemoveBadgeClick.call(this, e);
        });
        
        // Event listener for quick filters (simplified handling)
        $(document).on('click.contentlabels', '.filter-badge', function(e) {
            var filterUrl = $(this).data('filter-url');
            if (filterUrl) {
                window.location.href = filterUrl;
            }
        });
        
        // Event listener for dropdowns (inline, column and metabox)
        // Exclude "Create New Label" option from normal label click handling
        $(document).on('click.contentlabels', '.labels-dropdown-item:not(.create-new-label-option)', function(e) {
            handleDropdownItemClick.call(this, e);
        });

        $(document).on('keydown.contentlabels', '.filter-badge, .filter-badge-fixed', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });

        $(document).on('keydown.contentlabels', '.labels-dropdown-item', function(e) {
            var $item = $(this);
            var $dropdown = $item.closest('.labels-dropdown');
            var $items = $dropdown.find('.labels-dropdown-item:visible');
            var index = $items.index($item);

            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $item.trigger('click');
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                var nextIndex = e.key === 'ArrowDown' ? index + 1 : index - 1;
                if (nextIndex < 0) {
                    nextIndex = $items.length - 1;
                } else if (nextIndex >= $items.length) {
                    nextIndex = 0;
                }
                $items.eq(nextIndex).focus();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeAllDropdowns(true);
            }
        });

        $(document).on('keydown.contentlabels', '.labels-search-input', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                $(this).closest('.labels-dropdown').find('.labels-dropdown-item:visible').first().focus();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeAllDropdowns(true);
            }
        });

        $(document).on('keydown.contentlabels', function(e) {
            if (e.key === 'Escape' && $('.labels-dropdown.show').length && !$('#quick-create-label-modal:visible').length) {
                e.preventDefault();
                closeAllDropdowns(true);
            }
        });
    }
    
    // Handle click on + button
    function handleAddButtonClick(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var postId = $(this).data('post-id');
        var isInline = $(this).closest('.title-labels-inline').length > 0;
        var isMetabox = $(this).hasClass('metabox-add-btn');
        var wrapper;
        
        if (isMetabox) {
            wrapper = $(this).closest('.metabox-labels');
        } else {
            wrapper = $(this).closest('.content-label-wrapper, td'); // Handle both inline and column
            // If we don't find wrapper with that strategy, try original one
            if (wrapper.length === 0) {
                wrapper = $(this).closest('.content-label-wrapper');
            }
        }
        
        var dropdown = wrapper.find('.labels-dropdown');
        
        // NEW: Look for existing global dropdown for this post, otherwise create it in body
        var globalDropdownId = 'labels-dropdown-' + postId;
        dropdown = $('#' + globalDropdownId);
        
        if (dropdown.length === 0) {
            dropdown = $('<div>', {
                id: globalDropdownId,
                'class': 'labels-dropdown',
                role: 'listbox'
            }).appendTo('body');
        }
        
        dropdown.data('post-id', postId);
        dropdown.data('wrapper', wrapper);
        dropdown.data('is-metabox', isMetabox);
        
        // Close other open dropdowns
        $('.labels-dropdown').not(dropdown).removeClass('show').each(function() {
            var otherTrigger = $(this).data('trigger-button');
            if (otherTrigger && otherTrigger.length) {
                otherTrigger.attr('aria-expanded', 'false');
            }
        });

        // Toggle current dropdown
        if (dropdown.hasClass('show')) {
            dropdown.removeClass('show');
            $('#labels-dropdown-backdrop').hide();
            $(this).attr('aria-expanded', 'false');
        } else {
            // ✅ Load available labels if needed OR if marked as invalidated
            var needsLoading = dropdown.children().length === 0 || dropdown.data('invalidated') === true;
            
            // Position dropdown BEFORE showing it to avoid visual jump
            // First make it temporarily visible but invisible to get dimensions
            dropdown.css('visibility', 'hidden').addClass('show');
            
            if (needsLoading) {
                // Clear invalidated flag
                dropdown.data('invalidated', false);
                loadLabelsInDropdown(dropdown, postId);
                // Wait for content to load, then position and show
                setTimeout(function() {
                    positionDropdown(dropdown, $(this));
                    dropdown.css('visibility', 'visible');
                }.bind(this), 100);
            } else {
                // Position immediately, then show
                positionDropdown(dropdown, $(this));
                dropdown.css('visibility', 'visible');
            }
            
            // Show backdrop so clicks outside the dropdown close it
            $('#labels-dropdown-backdrop').show();

            // Save reference to button for repositioning
            dropdown.data('trigger-button', $(this));
            $(this).attr({'aria-expanded': 'true', 'aria-controls': globalDropdownId});
        }
    }

    // Helper function to position dropdown
    function positionDropdown(dropdown, button) {
        // Use getBoundingClientRect() for viewport-relative coordinates (for position: fixed)
        var buttonRect = button[0].getBoundingClientRect();
        var buttonHeight = buttonRect.height;
        var buttonWidth = buttonRect.width;
        var buttonTop = buttonRect.top;
        var buttonLeft = buttonRect.left;
        
        // Get dropdown dimensions (it's already visible with .show class)
        var dropdownHeight = dropdown.outerHeight();
        var dropdownWidth = dropdown.outerWidth();
        
        // Fallback if dimensions are still 0
        if (dropdownHeight === 0) dropdownHeight = 300;
        if (dropdownWidth === 0) dropdownWidth = 200;
        
        var windowHeight = $(window).height();
        var windowWidth = $(window).width();
        
        // Calculate if there's space below (now relative to viewport)
        var spaceBelow = windowHeight - (buttonTop + buttonHeight);
        var spaceAbove = buttonTop;
        
        // Vertical position: below if there's space, otherwise above
        var topPosition;
        if (spaceBelow >= dropdownHeight || spaceBelow >= spaceAbove) {
            // Show below button
            topPosition = buttonTop + buttonHeight + 4;
            dropdown.removeClass('show-above').addClass('show-below');
        } else {
            // Show above button
            topPosition = buttonTop - dropdownHeight - 4;
            dropdown.removeClass('show-below').addClass('show-above');
        }
        
        // Horizontal position: make sure it doesn't go off screen
        var leftPosition = buttonLeft;
        if (leftPosition + dropdownWidth > windowWidth) {
            leftPosition = windowWidth - dropdownWidth - 10;
        }
        if (leftPosition < 10) {
            leftPosition = 10;
        }
        
        dropdown.css({
            'top': topPosition + 'px',
            'left': leftPosition + 'px',
            'position': 'fixed'
        });
    }
    
    // Handle click on label to remove it
    function handleRemoveBadgeClick(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $badge = $(this);
        var labelId = $badge.data('label-id');
        var postId = $badge.data('post-id');
        var currentWrapper = $badge.closest('.content-label-wrapper, td');
        
        // Get label info
        var labelName = $badge.text().trim() || $badge.attr('title') || 'Label';
        var labelColor = $badge.css('background-color');
        
        // Create or get confirm dialog
        var dialogId = 'label-confirm-dialog-' + postId;
        var $dialog = $('#' + dialogId);
        
        if ($dialog.length === 0) {
            $dialog = $('<div>', {
                id: dialogId,
                class: 'label-confirm-dialog'
            }).appendTo('body');
        }
        
        // Build dialog content
        var dialogHtml = '<div class="confirm-dialog-header">' +
            '<div class="confirm-dialog-icon">!</div>' +
            '<h3 class="confirm-dialog-title">' + __('Remove Label') + '</h3>' +
            '</div>' +
            '<div class="confirm-dialog-body">' +
            '<div class="confirm-dialog-label">' +
            '<div class="confirm-dialog-label-color" style="background-color: ' + labelColor + '"></div>' +
            '<div class="confirm-dialog-label-name">' + escapeHtml(labelName) + '</div>' +
            '</div>' +
            '<p class="confirm-dialog-message">' + __('Are you sure you want to remove this label?') + '</p>' +
            '</div>' +
            '<div class="confirm-dialog-footer">' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-cancel">' + __('Cancel') + '</button>' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-remove">' + __('Remove') + '</button>' +
            '</div>';
        
        $dialog.html(dialogHtml);
        
        // Position dialog near the badge
        $dialog.css('visibility', 'hidden').addClass('show');
        
        var badgeRect = $badge[0].getBoundingClientRect();
        var dialogHeight = $dialog.outerHeight();
        var dialogWidth = $dialog.outerWidth();
        var windowHeight = $(window).height();
        var windowWidth = $(window).width();
        
        // Calculate position
        var topPosition = badgeRect.bottom + 8;
        var leftPosition = badgeRect.left;
        
        // Adjust if goes off screen
        if (topPosition + dialogHeight > windowHeight) {
            topPosition = badgeRect.top - dialogHeight - 8;
        }
        if (leftPosition + dialogWidth > windowWidth) {
            leftPosition = windowWidth - dialogWidth - 10;
        }
        if (leftPosition < 10) {
            leftPosition = 10;
        }
        
        $dialog.css({
            top: topPosition + 'px',
            left: leftPosition + 'px',
            visibility: 'visible'
        });
        
        // Handle buttons
        $dialog.find('.confirm-dialog-btn-cancel').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
        });
        
        $dialog.find('.confirm-dialog-btn-remove').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
            removeLabelFromPost(postId, labelId, currentWrapper);
        });
        
        // Close on outside click
        setTimeout(function() {
            $(document).on('click.confirmDialog', function(event) {
                if (!$(event.target).closest('.label-confirm-dialog, .content-label-badge').length) {
                    $dialog.removeClass('show');
                    setTimeout(function() {
                        $dialog.remove();
                    }, 200);
                    $(document).off('click.confirmDialog');
                }
            });
        }, 100);
    }
    
    // Handle click on dropdown item
    function handleDropdownItemClick(e) {
        e.preventDefault();
        e.stopPropagation();
        
        if ($(this).hasClass('selected')) {
            return; // Label already assigned
        }
        
        var labelId = $(this).data('label-id');
        var labelName = $(this).data('label-name');
        var labelColor = $(this).data('label-color');
        var dropdown = $(this).closest('.labels-dropdown');
        
        // Get data saved when dropdown was opened
        var wrapper = dropdown.data('wrapper');
        var postId = dropdown.data('post-id');
        var isMetabox = dropdown.data('is-metabox');
        
        if (!wrapper || !postId) {
            // Fallback: look for traditional wrapper
            wrapper = dropdown.closest('.content-label-wrapper');
            postId = wrapper.find('.add-label-btn').data('post-id');
            isMetabox = wrapper.hasClass('metabox-labels');
        }
        
        if (isMetabox) {
            // Meta box handling - use specific meta box logic
            addLabelToMetabox(labelId, labelName, labelColor, wrapper);
        } else {
            // Table/inline handling
            addLabelToPost(postId, labelId, labelName, labelColor, wrapper);
        }
        
        // Close dropdown
        closeAllDropdowns();
    }
    
    // Central helper: close every open dropdown and hide the backdrop.
    function closeAllDropdowns(restoreFocus) {
        var $openDropdown = $('.labels-dropdown.show').first();
        var $trigger = $openDropdown.data('trigger-button');
        $('.labels-dropdown').removeClass('show').each(function() {
            var trigger = $(this).data('trigger-button');
            if (trigger && trigger.length) {
                trigger.attr('aria-expanded', 'false');
            }
        });
        $('#labels-dropdown-backdrop').hide();
        if (restoreFocus && $trigger && $trigger.length) {
            $trigger.focus();
        }
    }

    // Backdrop: transparent full-screen div placed behind the dropdown.
    // When the user clicks anywhere outside the dropdown (including inside
    // Gutenberg's editor iframe where document-level handlers never fire),
    // the backdrop intercepts the click and closes the dropdown.
    var $backdrop = $('<div id="labels-dropdown-backdrop"></div>').appendTo('body');
    $backdrop.on('mousedown', function() {
        closeAllDropdowns();
    });

    // Close dropdown during scroll to avoid misalignment
    $(window).on('scroll.contentlabels', function() {
        if ( $('.labels-dropdown.show').length ) {
            closeAllDropdowns();
        }
    });

    // Close dropdown when window is resized
    $(window).on('resize.contentlabels', function() {
        if ( $('.labels-dropdown.show').length ) {
            closeAllDropdowns();
        }
    });
    
    // Function to load labels in dropdown
    function loadLabelsInDropdown(dropdown, postId) {
        dropdown.empty().append($('<div>').text(__('Loading...')).css({padding: '10px', textAlign: 'center', color: '#666'}));

        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            suppressGlobalError: true,
            data: {
                action: 'redshape_easylabels_get_available_labels',
                post_id: postId,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    var wrapper = dropdown.data('wrapper') || dropdown.closest('.content-label-wrapper');
                    var currentLabels = getCurrentLabels(wrapper);

                    if (response.data.has_taxonomy_labels) {
                        buildTabbedDropdown(dropdown, response.data.labels, response.data.taxonomy_groups, currentLabels);
                    } else {
                        buildFlatDropdown(dropdown, response.data.labels, currentLabels);
                    }
                } else {
                    dropdown.empty().append($('<div>').text(__('Error occurred')).css({padding: '10px', textAlign: 'center', color: '#dc3545'}));
                }
            },
            error: function() {
                dropdown.empty().append($('<div>').text(__('Error occurred')).css({padding: '10px', textAlign: 'center', color: '#dc3545'}));
            }
        });
    }

    function buildFlatDropdown(dropdown, labels, currentLabels) {
        dropdown.empty().attr('role', 'listbox');
        var $items = $('<div>', {'class': 'labels-dropdown-items-container'});
        if (canCreateLabels()) {
            $items.append(createNewLabelDropdownItem());
        }

        if (!labels || labels.length === 0) {
            $items.append(createDropdownMessage(__('No labels available'), canCreateLabels()));
        } else {
            dropdown.append(createDropdownSearchBox());
            var hasAvailableLabels = false;
            $.each(labels, function(index, label) {
                if (label && typeof label.id !== 'undefined' && currentLabels.indexOf(label.id.toString()) === -1) {
                    hasAvailableLabels = true;
                    $items.append(createDropdownLabelItem(label));
                }
            });

            if (!hasAvailableLabels) {
                $items.append(createDropdownMessage(__('All labels are already assigned')));
            }
        }

        dropdown.append($items);

        dropdown.find('.labels-search-input').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            dropdown.find('.labels-dropdown-item').not('.create-new-label-option').each(function() {
                var labelName = $(this).data('label-name').toLowerCase();
                $(this).toggle(labelName.indexOf(searchTerm) !== -1);
            });
        });

        setTimeout(function() {
            if (!dropdown.hasClass('show')) {
                return;
            }
            var $focusTarget = dropdown.find('.labels-search-input').first();
            if (!$focusTarget.length) {
                $focusTarget = dropdown.find('.labels-dropdown-item:visible').first();
            }
            $focusTarget.focus();
        }, 100);
    }

    function buildTabbedDropdown(dropdown, labels, taxonomyGroups, currentLabels) {
        taxonomyGroups = taxonomyGroups || [];
        dropdown.empty();
        var $tabs = $('<div>', {'class': 'label-tabs', role: 'tablist'});
        $tabs.append(createDropdownTab('labels', __('Labels'), true));
        $.each(taxonomyGroups, function(i, group) {
            if (group) {
                $tabs.append(createDropdownTab(String(group.slug || 'taxonomy-' + i), group.name, false));
            }
        });
        dropdown.append($tabs, createDropdownSearchBox());

        var $regularPanel = createDropdownPanel('labels', true);
        var $regularItems = $('<div>', {'class': 'labels-dropdown-items-container', role: 'listbox'});
        if (canCreateLabels()) {
            $regularItems.append(createNewLabelDropdownItem());
        }
        var hasRegular = false;
        $.each(labels || [], function(index, label) {
            if (label && typeof label.id !== 'undefined' && currentLabels.indexOf(label.id.toString()) === -1) {
                hasRegular = true;
                $regularItems.append(createDropdownLabelItem(label));
            }
        });
        if (!hasRegular) {
            $regularItems.append(createDropdownMessage(
                labels && labels.length ? __('All labels are already assigned') : __('No labels available'),
                canCreateLabels()
            ));
        }
        $regularPanel.append($regularItems);
        dropdown.append($regularPanel);

        // One tab panel per taxonomy group
        $.each(taxonomyGroups, function(i, group) {
            if (!group) {
                return;
            }
            var groupSlug = String(group.slug || 'taxonomy-' + i);
            var $panel = createDropdownPanel(groupSlug, false);
            var $groupItems = $('<div>', {'class': 'labels-dropdown-items-container', role: 'listbox'});
            var hasTax = false;
            $.each(group.items || [], function(j, item) {
                if (item && typeof item.id !== 'undefined' && currentLabels.indexOf(item.id.toString()) === -1) {
                    hasTax = true;
                    $groupItems.append(createDropdownLabelItem(item, groupSlug));
                }
            });
            if (!hasTax) {
                $groupItems.append(createDropdownMessage(__('All labels are already assigned')));
            }
            $panel.append($groupItems);
            dropdown.append($panel);
        });

        // Tab switching
        dropdown.off('click.labelTabs').on('click.labelTabs', '.label-tab-btn', function() {
            var tab = String($(this).data('tab'));
            dropdown.find('.label-tab-btn').removeClass('active').attr({'aria-selected': 'false', tabindex: '-1'});
            dropdown.find('.label-tab-panel').removeClass('active').attr('hidden', true);
            $(this).addClass('active').attr({'aria-selected': 'true', tabindex: '0'});
            dropdown.find('.label-tab-panel').filter(function() {
                return String($(this).data('tab')) === tab;
            }).addClass('active').removeAttr('hidden');
            dropdown.find('.labels-search-input').val('');
            dropdown.find('.labels-dropdown-item').show();
        });

        dropdown.off('keydown.labelTabs').on('keydown.labelTabs', '.label-tab-btn', function(e) {
            if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight' && e.key !== 'Home' && e.key !== 'End') {
                return;
            }
            e.preventDefault();
            var $buttons = dropdown.find('.label-tab-btn');
            var currentIndex = $buttons.index(this);
            var nextIndex = currentIndex;
            if (e.key === 'Home') {
                nextIndex = 0;
            } else if (e.key === 'End') {
                nextIndex = $buttons.length - 1;
            } else if (e.key === 'ArrowRight') {
                nextIndex = (currentIndex + 1) % $buttons.length;
            } else {
                nextIndex = (currentIndex - 1 + $buttons.length) % $buttons.length;
            }
            $buttons.eq(nextIndex).focus().trigger('click');
        });

        // Search only within active tab
        dropdown.find('.labels-search-input').on('input', function() {
            var searchTerm = $(this).val().toLowerCase();
            dropdown.find('.label-tab-panel.active .labels-dropdown-item').not('.create-new-label-option').each(function() {
                var labelName = $(this).data('label-name').toLowerCase();
                $(this).toggle(labelName.indexOf(searchTerm) !== -1);
            });
        });

        setTimeout(function() {
            if (dropdown.hasClass('show')) {
                dropdown.find('.labels-search-input').focus();
            }
        }, 100);
    }

    function createDropdownSearchBox() {
        var $box = $('<div>', {'class': 'labels-search-box'}).css({
            padding: '8px',
            borderBottom: '1px solid #ddd',
            background: '#f9f9f9'
        });
        var $input = $('<input>', {
            type: 'text',
            'class': 'labels-search-input',
            placeholder: __('Search labels...'),
            'aria-label': __('Search labels...')
        }).css({
            width: '100%',
            padding: '6px 10px',
            border: '1px solid #ddd',
            borderRadius: '4px',
            fontSize: '13px',
            boxSizing: 'border-box'
        });
        return $box.append($input);
    }

    function createDropdownMessage(message, withBorder) {
        return $('<div>').text(message).css({
            padding: '10px',
            textAlign: 'center',
            color: '#999',
            fontSize: '12px',
            fontStyle: 'italic',
            borderTop: withBorder ? '1px solid #ddd' : '',
            marginTop: withBorder ? '4px' : ''
        });
    }

    function createNewLabelDropdownItem() {
        var $item = $('<div>', {
            'class': 'create-new-label-option labels-dropdown-item',
            role: 'option',
            tabindex: 0
        }).attr('data-label-name', 'create new label');
        return $item.append($('<span>', {'class': 'label-name'})
            .text(__('+ Create New Label'))
            .css({fontWeight: 600, color: '#00a32a'}));
    }

    function createDropdownLabelItem(label, groupSlug) {
        var color = normalizeCssColor(label.color, '#999999');
        var name = String(label.name === null || typeof label.name === 'undefined' ? label.id : label.name);
        var $item = $('<div>', {
            'class': 'labels-dropdown-item',
            role: 'option',
            tabindex: 0
        }).attr({
            'data-label-id': String(label.id),
            'data-label-name': name,
            'data-label-color': color
        });

        if (typeof groupSlug !== 'undefined') {
            $item.attr('data-group', String(groupSlug));
        }

        return $item
            .append($('<div>', {'class': 'label-color-preview'}).css('background-color', color))
            .append($('<span>', {'class': 'label-name'}).text(name));
    }

    function createDropdownTab(tab, name, active) {
        return $('<button>', {
            type: 'button',
            'class': 'label-tab-btn' + (active ? ' active' : ''),
            role: 'tab',
            tabindex: active ? 0 : -1,
            'aria-selected': active ? 'true' : 'false'
        }).attr('data-tab', String(tab)).data('tab', String(tab)).text(String(name || tab));
    }

    function createDropdownPanel(tab, active) {
        var $panel = $('<div>', {
            'class': 'label-tab-panel' + (active ? ' active' : ''),
            role: 'tabpanel'
        }).attr('data-tab', String(tab)).data('tab', String(tab));
        if (!active) {
            $panel.attr('hidden', true);
        }
        return $panel;
    }
    
    // Function to get current labels of a post
    function getCurrentLabels(wrapper) {
        var labels = [];
        wrapper.find('.content-label-badge').each(function() {
            labels.push($(this).data('label-id').toString());
        });
        return labels;
    }

    function ensurePostLabelsCache(postId) {
        if (typeof redshapeEasylabelsAjax === 'undefined') {
            return null;
        }

        if (
            typeof redshapeEasylabelsAjax.post_labels !== 'object' ||
            redshapeEasylabelsAjax.post_labels === null ||
            Array.isArray(redshapeEasylabelsAjax.post_labels)
        ) {
            redshapeEasylabelsAjax.post_labels = {};
        }

        var cacheKey = postId.toString();
        if (!Array.isArray(redshapeEasylabelsAjax.post_labels[cacheKey])) {
            redshapeEasylabelsAjax.post_labels[cacheKey] = [];
        }

        return redshapeEasylabelsAjax.post_labels[cacheKey];
    }

    function syncPostLabelsCacheAdd(postId, labelId, labelName, labelColor) {
        var labelsCache = ensurePostLabelsCache(postId);
        if (!labelsCache) {
            return;
        }

        var idString = labelId.toString();
        var exists = labelsCache.some(function(label) {
            return label && label.id && label.id.toString() === idString;
        });

        if (!exists) {
            labelsCache.push({
                id: idString,
                name: labelName,
                color: labelColor
            });
        }
    }

    function syncPostLabelsCacheRemove(postId, labelId) {
        var labelsCache = ensurePostLabelsCache(postId);
        if (!labelsCache) {
            return;
        }

        var idString = labelId.toString();
        redshapeEasylabelsAjax.post_labels[postId.toString()] = labelsCache.filter(function(label) {
            return !(label && label.id && label.id.toString() === idString);
        });
    }

    function syncPostLabelsCacheOrder(postId, labelIds, wrapper) {
        var labelsCache = ensurePostLabelsCache(postId);
        if (!labelsCache) {
            return;
        }

        var existingById = {};
        labelsCache.forEach(function(label) {
            if (label && typeof label.id !== 'undefined') {
                existingById[String(label.id)] = label;
            }
        });

        redshapeEasylabelsAjax.post_labels[String(postId)] = labelIds.map(function(labelId) {
            var idString = String(labelId);
            if (existingById[idString]) {
                return existingById[idString];
            }

            var config = redshapeEasylabelsAjax.labels_config && redshapeEasylabelsAjax.labels_config[idString]
                ? redshapeEasylabelsAjax.labels_config[idString]
                : {};
            var badge = wrapper.find('.content-label-badge').filter(function() {
                return String($(this).attr('data-label-id') || '') === idString;
            }).first();

            return {
                id: idString,
                name: String(badge.attr('data-label-name') || config.name || badge.text().trim() || idString),
                color: normalizeCssColor(
                    badge.attr('data-label-color') || config.color || badge.css('background-color'),
                    '#999999'
                )
            };
        });
    }
    
    // Function to add a label to post
    function addLabelToPost(postId, labelId, labelName, labelColor, wrapper) {
        wrapper.addClass('loading');
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_add_label_to_post',
                post_id: postId,
                label_id: labelId,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // FIRST: Add label to current wrapper (the one you clicked from)
                    var currentIsInline = wrapper.hasClass('title-labels-inline');
                    var badgeHtml = createLabelBadge(labelId, postId, labelName, labelColor, currentIsInline);
                    
                    var addButton = wrapper.find('.add-label-btn');
                    if (addButton.length > 0) {
                        addButton.before(badgeHtml);
                    } else {
                        wrapper.append(badgeHtml);
                    }
                    resetBlinkAnimations();
                    
                    // AFTER: Sync with OTHER wrappers (not current)
                    syncAddLabelToOtherVersions(postId, labelId, labelName, labelColor, wrapper);

                    // Keep frontend cache in sync to avoid stale labels after AJAX list refresh
                    syncPostLabelsCacheAdd(postId, labelId, labelName, labelColor);
                    
                    // REINITIALIZE drag and drop for new elements
                    setTimeout(function() {
                        initializeDragAndDrop();
                    }, 100);
                    
                    // Invalidate all dropdowns to force reload with updated data
                    $('.labels-dropdown').each(function() {
                        $(this).empty();
                    });
                    closeAllDropdowns();
                    
                    // Update counter in quick filters
                    updateFilterCounter(labelId, 1);
                    
                    showMessage(__('Label added successfully'), 'success');
                } else {
                    showMessage(response.data || __('Error occurred'), 'error');
                }
                wrapper.removeClass('loading');
            },
            error: function() {
                wrapper.removeClass('loading');
                // Error message handled by safeAjax
            }
        });
    }
    
    // Function to remove a label from post
    function removeLabelFromPost(postId, labelId, wrapper) {
        wrapper.addClass('loading');
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_remove_label_from_post',
                post_id: postId,
                label_id: labelId,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // SYNCHRONIZATION: Remove label from BOTH versions (inline and column) for same post
                    syncRemoveLabelFromAllVersions(postId, labelId);

                    // Keep frontend cache in sync to avoid stale labels after AJAX list refresh
                    syncPostLabelsCacheRemove(postId, labelId);
                    
                    // IMPORTANT: Invalidate ALL dropdowns (including current one)
                    // to force reload with updated data from database
                    $('.labels-dropdown').each(function() {
                        $(this).empty();
                    });
                    closeAllDropdowns();
                    
                    // Update counter in quick filters
                    updateFilterCounter(labelId, -1);
                    
                    showMessage(__('Label removed successfully'), 'success');
                } else {
                    showMessage(response.data || __('Error occurred'), 'error');
                }
                wrapper.removeClass('loading');
            },
            error: function() {
                wrapper.removeClass('loading');
                // Error message handled by safeAjax
            }
        });
    }
    
    // HELPER: Function to create a label badge with appropriate style.
    // Build the element with DOM APIs so label names can never be interpreted
    // as markup, even when they originated in imported/stored settings.
    function createLabelBadge(labelId, postId, labelName, labelColor, isInline) {
        labelColor = normalizeCssColor(labelColor, '#999999');
        labelName = String(labelName === null || typeof labelName === 'undefined' ? labelId : labelName);

        var displayStyle = isInline
            ? (redshapeEasylabelsAjax.inline_style || 'complete')
            : (redshapeEasylabelsAjax.column_style || 'complete');
        var compact = displayStyle === 'compact';
        var extra = getLabelBadgeExtraStyles(labelId, labelColor);
        var classes = 'content-label-badge draggable' + extra.blinkClass;

        if (isInline) {
            classes += ' inline-badge';
        }
        if (compact) {
            classes += ' content-label-compact';
        }

        var $badge = $('<span>', {
            'class': classes,
            title: compact ? labelName + ' - ' + __('Click to remove') : __('Click to remove')
        }).attr({
            'data-label-id': String(labelId),
            'data-post-id': String(postId),
            'data-label-name': labelName,
            'data-label-color': labelColor
        }).css({
            backgroundColor: labelColor,
            cursor: 'grab',
            display: 'inline-block'
        });

        if (compact) {
            $badge.css({
                width: isInline ? '16px' : '20px',
                height: isInline ? '16px' : '20px',
                borderRadius: '50%',
                marginRight: isInline ? '4px' : '6px'
            });
        } else {
            $badge.text(labelName).css({
                color: extra.textColor,
                padding: isInline ? '1px 5px' : '4px 8px',
                borderRadius: extra.borderRadius + 'px',
                fontSize: isInline ? '9px' : '11px',
                fontWeight: 500
            });
            if (extra.borderCss) {
                $badge.attr('style', ($badge.attr('style') || '') + extra.borderCss);
            }
        }

        if (extra.blinkStyle) {
            $badge.attr('style', ($badge.attr('style') || '') + extra.blinkStyle);
        }

        return $badge;
    }
    
    // SYNCHRONIZATION: Function to add a label to OTHER wrappers (not current one)
    function syncAddLabelToOtherVersions(postId, labelId, labelName, labelColor, currentWrapper) {
        var currentIsInline = currentWrapper.hasClass('title-labels-inline');
        var currentIsMetabox = currentWrapper.hasClass('metabox-labels');
        
        // Find ALL label wrappers for this post (including metabox)
        var allLabelWrappers = $('.content-label-wrapper[data-post-id="' + postId + '"], .title-labels-inline[data-post-id="' + postId + '"], .metabox-labels[data-post-id="' + postId + '"]');
        
        allLabelWrappers.each(function() {
            var wrapper = $(this);
            
            // SKIP current wrapper - we only want to sync with others
            if (wrapper.is(currentWrapper)) {
                return;
            }
            
            var isInline = wrapper.hasClass('title-labels-inline');
            var isMetabox = wrapper.hasClass('metabox-labels');
            
            // Check if label already exists
            var existingLabel = wrapper.find('[data-label-id="' + labelId + '"]');
            
            if (existingLabel.length === 0) {
                if (isMetabox) {
                    // For metabox use dedicated function - pass true to skip counter update (already done by main call)
                    addLabelToMetabox(labelId, labelName, labelColor, wrapper, true);
                } else {
                    // For table and inline use normal badge
                    var badgeHtml = createLabelBadge(labelId, postId, labelName, labelColor, isInline);
                    
                    // Find + button and insert before it
                    var addButton = wrapper.find('.add-label-btn');
                    if (addButton.length > 0) {
                        addButton.before(badgeHtml);
                    } else {
                        wrapper.append(badgeHtml);
                    }
                    resetBlinkAnimations();
                }
            }
        });
    }

    // SYNCHRONIZATION: Function to remove a label from all versions (inline, column AND metabox) of same post
    function syncRemoveLabelFromAllVersions(postId, labelId) {
        // Remove SPECIFICALLY only from labels, not from notes
        // Inline version
        $('.title-labels-inline[data-post-id="' + postId + '"] [data-label-id="' + labelId + '"]').remove();
        
        // Column version - only from labels column
        $('td.column-content_label .content-label-wrapper[data-post-id="' + postId + '"] [data-label-id="' + labelId + '"]').remove();
        
        // NEW: Metabox version - remove from metabox AND update hidden field
        var metaboxWrapper = $('.metabox-labels[data-post-id="' + postId + '"]');
        if (metaboxWrapper.length > 0) {
            metaboxWrapper.find('[data-label-id="' + labelId + '"]').remove();
            // Update metabox hidden field
            updateMetaboxHiddenField(metaboxWrapper);
        }
    }

    // Function to update filter counters in real time
    // ✅ DEBOUNCE TIMER per evitare chiamate multiple
    var filterCounterUpdateTimer = null;
    
    function updateFilterCounter(labelId, increment) {
        // ✅ Cancella il timer precedente se esiste
        if (filterCounterUpdateTimer) {
            clearTimeout(filterCounterUpdateTimer);
        }
        
        // ✅ Imposta nuovo timer - chiama updateAllFilterCounts UNA SOLA VOLTA dopo 300ms
        filterCounterUpdateTimer = setTimeout(function() {
            updateAllFilterCounts();
            filterCounterUpdateTimer = null;
        }, 300);
    }

    function setFilterBadgeText($badge, text) {
        var hasCheckmark = $badge.hasClass('current');
        $badge.empty().append(document.createTextNode(String(text)));
        if (hasCheckmark) {
            $badge.append($('<span>', {
                'class': 'filter-checkmark',
                text: '✓',
                'aria-hidden': 'true'
            }).css({
                position: 'absolute',
                top: '-4px',
                right: '-4px',
                background: '#46b450',
                color: 'white',
                width: '14px',
                height: '14px',
                borderRadius: '50%',
                fontSize: '10px',
                lineHeight: '14px',
                textAlign: 'center',
                fontWeight: 'bold',
                border: '1px solid white'
            }));
        }
    }
    
    // NEW: Function to update all filter counts with percentages
    function updateAllFilterCounts() {
        // Get current post type from URL or admin screen
        var postType = 'post'; // default
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('post_type')) {
            postType = urlParams.get('post_type');
        }
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_get_filter_counts',
                post_type: postType,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    var counts = response.data.counts;
                    var total = response.data.total;
                    
                    // Update "All" badge
                    var allBadge = $('.filter-badge[data-label-id=""]');
                    if (allBadge.length > 0) {
                        var allText = allBadge.text().trim();
                        var allMatch = allText.match(/^(.+?)\s*\(/);
                        if (allMatch) {
                            var allName = allMatch[1];
                            setFilterBadgeText(allBadge, allName + ' (' + total + ')');
                        }
                    }
                    
                    // Update "No Label" badge (no_label)
                    var noLabelBadge = $('.filter-badge[data-label-id="no_label"]');
                    if (noLabelBadge.length > 0 && counts.no_label) {
                        var noLabelText = noLabelBadge.text().trim();
                        var noLabelMatch = noLabelText.match(/^(.+?)\s*\(/);
                        if (noLabelMatch) {
                            var noLabelName = noLabelMatch[1];
                            setFilterBadgeText(noLabelBadge, noLabelName + ' (' + counts.no_label.count + ')');
                        }
                    }
                    
                    // Update each filter badge with count and percentage
                    $.each(counts, function(labelId, data) {
                        // Skip "no_label" because it was already handled above
                        if (labelId === 'no_label') {
                            return true; // continue in forEach
                        }
                        
                        var filterBadge = $('.filter-badge[data-label-id="' + labelId + '"]');
                        
                        if (filterBadge.length > 0) {
                            var currentText = filterBadge.text().trim();
                            var match = currentText.match(/^(.+?)\s*\(/);
                            
                            if (match) {
                                var labelName = match[1];
                                var newText = labelName + ' (';
                                
                                // NEW: Use fraction format if enabled for THIS label
                                if (data.show_fraction) {
                                    // Fraction format: "3/5"
                                    newText += data.count + '/' + total;
                                } else {
                                    // Simple format: "3"
                                    newText += data.count;
                                }
                                
                                // Add percentage if enabled for this label
                                if (data.show_percentage && data.percentage !== null) {
                                    newText += ' - ' + data.percentage.toFixed(2).replace('.', ',') + '%';
                                }
                                
                                newText += ')';
                                
                                setFilterBadgeText(filterBadge, newText);
                            }
                        }
                    });
                }
            }
        });
    }

    // Function to show feedback messages
    function showMessage(message, type) {
        var messageClass = type === 'error' ? 'content-labels-message error' : 'content-labels-message';
        var messageEl = $('<div>', {
            'class': messageClass,
            role: type === 'error' ? 'alert' : 'status',
            'aria-live': type === 'error' ? 'assertive' : 'polite'
        }).text(
            typeof message === 'string' ? message : (message && message.message ? message.message : __('Error occurred'))
        );
        
        $('body').append(messageEl);
        
        setTimeout(function() {
            messageEl.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Auto-save notes handling. Saves are serialized per field so an older
    // response cannot overwrite a newer note on the server or in the UI.
    var isPageHiding = false;

    $(document).on('input', '.content-note-field', function() {
        var field = $(this);
        var postId = field.data('post-id');
        var wrapper = field.closest('.content-note-wrapper');
        var version = (parseInt(field.data('note-version'), 10) || 0) + 1;

        field.data('note-version', version);
        field.data('note-modified', true);

        var existingTimeout = field.data('note-timeout');
        if (existingTimeout) {
            clearTimeout(existingTimeout);
        }

        var newTimeout = setTimeout(function() {
            field.removeData('note-timeout');
            saveNote(postId, field.val(), wrapper, field);
        }, 1000);

        field.data('note-timeout', newTimeout);
    });

    function buildNoteRequestData(postId, note) {
        return {
            action: 'redshape_easylabels_update_note',
            post_id: postId,
            note: note,
            nonce: redshapeEasylabelsAjax.nonce
        };
    }

    // Keepalive delivery is the only reliable best-effort write while a page is
    // being discarded. Dirty state is deliberately retained for a bfcache restore.
    function saveNoteOnPageHide(field) {
        if (typeof redshapeEasylabelsAjax === 'undefined') {
            return;
        }
        var postId = field.data('post-id');
        var note = field.val();
        var requestData = buildNoteRequestData(postId, note);
        var body = $.param(requestData);
        var sent = false;

        if (navigator.sendBeacon) {
            try {
                sent = navigator.sendBeacon(
                    redshapeEasylabelsAjax.ajax_url,
                    new Blob([body], {type: 'application/x-www-form-urlencoded; charset=UTF-8'})
                );
            } catch (e) {
                sent = false;
            }
        }

        if (!sent && window.fetch) {
            try {
                window.fetch(redshapeEasylabelsAjax.ajax_url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    keepalive: true,
                    headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                    body: body
                }).catch(function() {
                    // The field remains dirty and is retried if the page is restored.
                });
            } catch (e) {
                // The field remains dirty and is retried if the page is restored.
            }
        }
    }

    $(window).on('pagehide.contentlabels', function() {
        isPageHiding = true;
        $('.content-note-field').each(function() {
            var field = $(this);
            if (field.data('note-modified')) {
                var existingTimeout = field.data('note-timeout');
                if (existingTimeout) {
                    clearTimeout(existingTimeout);
                    field.removeData('note-timeout');
                }

                var activeRequest = field.data('note-xhr');
                if (activeRequest && activeRequest.readyState !== 4) {
                    activeRequest.abort();
                }
                field.removeData('note-xhr').data('note-saving', false);
                saveNoteOnPageHide(field);
            }
        });
    });

    // Function to save notes
    function saveNote(postId, note, wrapper, field) {
        field = field && field.length ? field : wrapper.find('.content-note-field').first();
        if (!field.length || typeof redshapeEasylabelsAjax === 'undefined') {
            return null;
        }

        // Queue the newest value behind the current request. This guarantees
        // ordering without relying on abort(), which cannot stop server work.
        if (field.data('note-saving')) {
            field.data('note-save-pending', true);
            return field.data('note-xhr') || null;
        }

        var requestVersion = parseInt(field.data('note-version'), 10) || 0;
        var requestValue = String(note === null || typeof note === 'undefined' ? '' : note);
        var request = null;

        field.data('note-saving', true).data('note-save-pending', false);
        wrapper.addClass('loading');

        request = safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: buildNoteRequestData(postId, requestValue),
            success: function(response) {
                if (response.success) {
                    field.data('note-last-saved-value', requestValue);
                    if ((parseInt(field.data('note-version'), 10) || 0) === requestVersion && field.val() === requestValue) {
                        field.data('note-modified', false);
                        field.css('border-color', '#46b450');
                        setTimeout(function() {
                            field.css('border-color', '');
                        }, 1000);
                    } else {
                        // The input handler already owns the debounce for this
                        // newer version; do not create a duplicate request here.
                        field.data('note-modified', true);
                    }
                } else {
                    field.data('note-modified', true);
                    showMessage(response.data || __('Error occurred'), 'error');
                }
            },
            error: function(xhr, status) {
                if (status !== 'abort' || !isPageHiding) {
                    field.data('note-modified', true);
                }
            },
            complete: function() {
                if (field.data('note-xhr') === request) {
                    field.removeData('note-xhr').data('note-saving', false);
                    wrapper.removeClass('loading');
                }

                if (!isPageHiding && field.data('note-save-pending') && field.data('note-modified')) {
                    field.data('note-save-pending', false);
                    saveNote(postId, field.val(), wrapper, field);
                }
            }
        });

        field.data('note-xhr', request);
        return request;
    }
    
    // Specific function to add labels to meta box
    function addLabelToMetabox(labelId, labelName, labelColor, wrapper, skipCounterUpdate) {
        // Check if label already exists (only check badges, not dropdown items)
        var existingBadge = wrapper.find('.content-label-badge[data-label-id="' + labelId + '"]');
        if (existingBadge.length > 0) {
            return;
        }
        
        // If labelName or labelColor are not provided, get them from dropdown or data
        if (!labelName || !labelColor) {
            var dropdownItem = wrapper.find('.labels-dropdown-item[data-label-id="' + labelId + '"]');
            if (dropdownItem.length > 0) {
                labelName = dropdownItem.data('label-name') || dropdownItem.find('.label-name').text().trim();
                labelColor = dropdownItem.data('label-color') || dropdownItem.find('.label-color-preview').css('background-color');
            }
        }
        
        // Ensure we have valid values
        if (!labelName) labelName = labelId;
        labelName = String(labelName);
        labelColor = normalizeCssColor(labelColor, '#999999');
        
        // Get post ID
        var postId = wrapper.data('post-id') || wrapper.find('.metabox-add-btn').data('post-id');
        
        // ✅ If skipCounterUpdate is true, it means we're being called from sync
        // The AJAX was already done by the main call, so just update UI
        if (skipCounterUpdate) {
            // Just create and insert badge without AJAX
            var mbEx = getLabelBadgeExtraStyles(labelId, labelColor);
            var badgeStyle = 'background-color: ' + labelColor + '; color: ' + mbEx.textColor + '; border-radius: ' + mbEx.borderRadius + 'px;' + mbEx.borderCss + mbEx.blinkStyle;
            var badge = $('<span>')
                .addClass('content-label-badge draggable' + mbEx.blinkClass)
                .attr('data-label-id', labelId)
                .attr('data-post-id', postId)
                .attr('data-label-name', labelName)
                .attr('data-label-color', labelColor)
                .attr('style', badgeStyle)
                .text(labelName);
            
            var addBtn = wrapper.find('.metabox-add-btn');
            addBtn.before(badge);
            resetBlinkAnimations();
            
            wrapper.find('.labels-dropdown-item[data-label-id="' + labelId + '"]').addClass('selected');
            updateMetaboxHiddenField(wrapper);
            
            var globalDropdownId = 'labels-dropdown-' + postId;
            $('#' + globalDropdownId).empty();
            wrapper.find('.labels-dropdown').empty();
            closeAllDropdowns();
            return;
        }
        
        // Direct call from user action: do AJAX to save to database
        wrapper.addClass('loading');
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            suppressGlobalError: true,
            data: {
                action: 'redshape_easylabels_add_label_to_post',
                post_id: postId,
                label_id: labelId,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                wrapper.removeClass('loading');
                if (response.success) {
                    // Create badge
                    var mbEx2 = getLabelBadgeExtraStyles(labelId, labelColor);
                    var badgeStyle2 = 'background-color: ' + labelColor + '; color: ' + mbEx2.textColor + '; border-radius: ' + mbEx2.borderRadius + 'px;' + mbEx2.borderCss + mbEx2.blinkStyle;
                    var badge = $('<span>')
                        .addClass('content-label-badge draggable' + mbEx2.blinkClass)
                        .attr('data-label-id', labelId)
                        .attr('data-post-id', postId)
                        .attr('data-label-name', labelName)
                        .attr('data-label-color', labelColor)
                        .attr('style', badgeStyle2)
                        .text(labelName);

                    // Insert badge before + button
                    var addBtn = wrapper.find('.metabox-add-btn');
                    addBtn.before(badge);
                    resetBlinkAnimations();
                    
                    // Update dropdown to show label as selected
                    wrapper.find('.labels-dropdown-item[data-label-id="' + labelId + '"]').addClass('selected');
                    
                    // Update hidden field
                    updateMetaboxHiddenField(wrapper);
                    
                    // Clear ALL dropdowns (including global ones) to force reload with updated labels
                    var globalDropdownId = 'labels-dropdown-' + postId;
                    var globalDropdown = $('#' + globalDropdownId);
                    if (globalDropdown.length > 0) {
                        globalDropdown.empty();
                    }
                    // Also clear any dropdown inside wrapper (legacy)
                    wrapper.find('.labels-dropdown').empty();
                    closeAllDropdowns();
                    
                    // Update counter in quick filters
                    // BUT ONLY if not called from sync (to avoid double counting)
                    if (!skipCounterUpdate) {
                        updateFilterCounter(labelId, 1);
                    }
                    
                    showMessage(__('Label added successfully'), 'success');
                } else {
                    showMessage(response.data || __('Error adding label'), 'error');
                }
            },
            error: function() {
                wrapper.removeClass('loading');
                showMessage(__('Error adding label'), 'error');
            }
        });
    }
    
    // Update hidden fields by reading badges from wrapper (used after add/remove/submit)
    // This function queries the DOM to extract label IDs from existing badges
    function updateMetaboxHiddenField(wrapper) {
        var labels = [];
        var hiddenContainer = $('#content_labels_hidden_fields');
        
        // Remove all existing hidden fields
        hiddenContainer.empty();
        
        // Add a hidden field for each label
        wrapper.find('.content-label-badge').each(function() {
            var labelId = $(this).data('label-id');
            if (labelId) {
                labels.push(labelId);
                var hiddenField = $('<input type="hidden" name="content_labels[]">');
                hiddenField.val(labelId);
                hiddenField.attr('data-label', labelId);
                hiddenContainer.append(hiddenField);
            }
        });
    }
    
    // NOTE: Badge removal for metabox is now handled by handleRemoveBadgeClick() with confirmation popup
    // This old handler has been removed to prevent immediate removal without confirmation
    
    // Make sure hidden fields are updated before form submit
    $(document).on('submit', '#post', function(e) {
        var metaboxWrapper = $('.metabox-labels');
        if (metaboxWrapper.length > 0) {
            updateMetaboxHiddenField(metaboxWrapper);
        }
    });
    
    // Handle clear note button
    $(document).on('click', '.content-note-clear', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var wrapper = $button.closest('.content-note-wrapper');
        var field = wrapper.find('.content-note-field');
        var postId = field.data('post-id');
        var noteContent = field.val();
        
        // Don't show popup if note is empty
        if (!noteContent || noteContent.trim() === '') {
            return;
        }
        
        // Create or get confirm dialog
        var dialogId = 'note-confirm-dialog-' + postId;
        var $dialog = $('#' + dialogId);
        
        if ($dialog.length === 0) {
            $dialog = $('<div>', {
                id: dialogId,
                class: 'label-confirm-dialog'
            }).appendTo('body');
        }
        
        // Build dialog content
        var notePreview = noteContent.length > 100 ? noteContent.substring(0, 100) + '...' : noteContent;
        var dialogHtml = '<div class="confirm-dialog-header">' +
            '<div class="confirm-dialog-icon">!</div>' +
            '<h3 class="confirm-dialog-title">' + __('Clear Note') + '</h3>' +
            '</div>' +
            '<div class="confirm-dialog-body">' +
            '<div class="confirm-dialog-note-preview">' +
            '<div class="confirm-dialog-note-icon">📝</div>' +
            '<div class="confirm-dialog-note-text">' + escapeHtml(notePreview) + '</div>' +
            '</div>' +
            '<p class="confirm-dialog-message">' + __('Are you sure you want to clear this note?') + '</p>' +
            '</div>' +
            '<div class="confirm-dialog-footer">' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-cancel">' + __('Cancel') + '</button>' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-remove">' + __('Clear') + '</button>' +
            '</div>';
        
        $dialog.html(dialogHtml);
        
        // Position dialog near the button
        $dialog.css('visibility', 'hidden').addClass('show');
        
        var buttonRect = $button[0].getBoundingClientRect();
        var dialogHeight = $dialog.outerHeight();
        var dialogWidth = $dialog.outerWidth();
        var windowHeight = $(window).height();
        var windowWidth = $(window).width();
        
        // Calculate position
        var topPosition = buttonRect.bottom + 8;
        var leftPosition = buttonRect.left;
        
        // Adjust if goes off screen
        if (topPosition + dialogHeight > windowHeight) {
            topPosition = buttonRect.top - dialogHeight - 8;
        }
        if (leftPosition + dialogWidth > windowWidth) {
            leftPosition = windowWidth - dialogWidth - 10;
        }
        if (leftPosition < 10) {
            leftPosition = 10;
        }
        
        $dialog.css({
            top: topPosition + 'px',
            left: leftPosition + 'px',
            visibility: 'visible'
        });
        
        // Handle buttons
        $dialog.find('.confirm-dialog-btn-cancel').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
        });
        
        $dialog.find('.confirm-dialog-btn-remove').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
            field.val('');
            field.data('note-version', (parseInt(field.data('note-version'), 10) || 0) + 1);
            field.data('note-modified', true);
            var pendingTimeout = field.data('note-timeout');
            if (pendingTimeout) {
                clearTimeout(pendingTimeout);
                field.removeData('note-timeout');
            }
            saveNote(postId, '', wrapper, field);
        });
        
        // Close on outside click
        setTimeout(function() {
            $(document).on('click.noteConfirmDialog', function(event) {
                if (!$(event.target).closest('.label-confirm-dialog, .content-note-clear').length) {
                    $dialog.removeClass('show');
                    setTimeout(function() {
                        $dialog.remove();
                    }, 200);
                    $(document).off('click.noteConfirmDialog');
                }
            });
        }, 100);
    });
    
    // ====== DRAG & DROP FUNCTIONALITY ======
    
    var labelWrapperObserver = null;

    // Initialize drag & drop for labels
    function initializeDragAndDrop() {
        if (!isContentLabelScreen()) {
            return;
        }

        // Wait for SortableJS to load
        if (typeof Sortable === 'undefined') {
            setTimeout(initializeDragAndDrop, 100);
            return;
        }
        
        // Initialize for all existing label wrappers
        $('.content-label-wrapper').each(function() {
            if (!$(this).hasClass('sortable-enabled')) {
                initSortableForWrapper(this);
            }
        });
        
        // Observer for new wrappers added dynamically
        if (typeof MutationObserver !== 'undefined' && !labelWrapperObserver) {
            labelWrapperObserver = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) { // Element node
                            const wrappers = $(node).is('.content-label-wrapper')
                                ? $(node)
                                : $(node).find('.content-label-wrapper');
                            wrappers.each(function() {
                                if (!$(this).hasClass('sortable-enabled')) {
                                    initSortableForWrapper(this);
                                }
                            });
                        }
                    });
                });
            });
            
            labelWrapperObserver.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    }
    
    // Initialize drag & drop for a single wrapper
    function initSortableForWrapper(wrapper) {
        const $wrapper = $(wrapper);
        const postId = $wrapper.data('post-id');
        
        if (!postId) return; // Skip if no post-id
        
        // Mark as enabled
        $wrapper.addClass('sortable-enabled');
        
        // Add draggable class to existing badges
        $wrapper.find('.content-label-badge').addClass('draggable');
        
        // Initialize Sortable
        Sortable.create(wrapper, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-drag',
            
            // Only elements with draggable class can be dragged
            draggable: '.content-label-badge.draggable',
            
            // Exclude add button
            filter: '.add-label-btn',
            
            onStart: function(evt) {
                $wrapper.addClass('drop-active');
            },
            
            onEnd: function(evt) {
                $wrapper.removeClass('drop-active');
                
                if (evt.oldIndex !== evt.newIndex) {
                    saveLabelOrder(postId, $wrapper);
                }
                // Restart blink animations to prevent desync after reorder
                resetBlinkAnimations();
            }
        });
    }
    
    // Save label order
    function saveLabelOrder(postId, wrapper) {
        const labels = [];
        wrapper.find('.content-label-badge.draggable').each(function() {
            const labelId = $(this).data('label-id');
            if (labelId) {
                labels.push(labelId);
            }
        });
        
        // If in metabox, update hidden fields IMMEDIATELY
        if (wrapper.hasClass('metabox-labels')) {
            updateMetaboxHiddenFields(labels);
        }
        
        // Show visual feedback
        wrapper.addClass('loading');
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_update_label_order',
                post_id: postId,
                labels: labels,
                nonce: redshapeEasylabelsAjax.nonce
            },
            success: function(response) {
                wrapper.removeClass('loading');
                if (response.success) {
                    var persistedLabels = response.data && Array.isArray(response.data.labels)
                        ? response.data.labels.map(String)
                        : labels.map(String);

                    reorderLabelsInWrapper(wrapper, persistedLabels);
                    // Sync with other versions (inline/column)
                    syncLabelOrderToOtherVersions(postId, persistedLabels, wrapper);
                    syncPostLabelsCacheOrder(postId, persistedLabels, wrapper);
                    if (wrapper.hasClass('metabox-labels')) {
                        updateMetaboxHiddenFields(persistedLabels);
                    }
                    
                    // Subtle visual feedback
                    wrapper.css('border-color', '#46b450');
                    setTimeout(function() {
                        wrapper.css('border-color', '');
                    }, 1000);
                } else {
                    showMessage(response.data || __('Error occurred'), 'error');
                }
            },
            error: function() {
                wrapper.removeClass('loading');
                // Error message handled by safeAjax
            }
        });
    }

    function reorderLabelsInWrapper(wrapper, labels) {
        const addButton = wrapper.find('.add-label-btn, .metabox-add-btn').first();
        labels.forEach(function(labelId) {
            const idString = String(labelId);
            const badge = wrapper.find('.content-label-badge').filter(function() {
                return String($(this).attr('data-label-id') || '') === idString;
            }).first();
            if (badge.length && addButton.length) {
                badge.insertBefore(addButton);
            }
        });
    }
    
    // Sync order with other versions (inline/column)
    function syncLabelOrderToOtherVersions(postId, labels, currentWrapper) {
        const allWrappers = $('.content-label-wrapper[data-post-id="' + postId + '"], .title-labels-inline[data-post-id="' + postId + '"]');
        
        allWrappers.not(currentWrapper).each(function() {
            const wrapper = $(this);
            reorderLabelsInWrapper(wrapper, labels);
        });
    }
    
    // Update hidden fields from pre-extracted labels array (used during drag&drop for performance)
    // This function receives labels already extracted, avoiding redundant DOM queries
    function updateMetaboxHiddenFields(labels) {
        const hiddenContainer = $('#content_labels_hidden_fields');
        if (hiddenContainer.length) {
            // Remove all existing hidden fields
            hiddenContainer.empty();
            
            // Add hidden fields in correct order
            labels.forEach(function(labelId) {
                hiddenContainer.append($('<input>', {
                    type: 'hidden',
                    name: 'content_labels[]',
                    value: String(labelId)
                }).attr('data-label', String(labelId)));
            });
        }
    }
    
    // Ensure new badges have draggable class.
    // DOMNodeInserted is deprecated (removed in Chrome 124+) — use MutationObserver instead.
    ( function () {
        if (!isContentLabelScreen()) {
            return;
        }
        var badgeObserver = new MutationObserver( function ( mutations ) {
            mutations.forEach( function ( mutation ) {
                mutation.addedNodes.forEach( function ( node ) {
                    if ( node.nodeType !== 1 ) { return; }
                    var nodes = node.matches( '.content-label-badge' )
                        ? [ node ]
                        : Array.from( node.querySelectorAll( '.content-label-badge' ) );
                    nodes.forEach( function ( el ) {
                        var wrapper = $( el ).closest( '.content-label-wrapper.sortable-enabled' );
                        if ( wrapper.length && ! $( el ).hasClass( 'draggable' ) ) {
                            $( el ).addClass( 'draggable' );
                        }
                    } );
                } );
            } );
        } );
        badgeObserver.observe( document.body, { childList: true, subtree: true } );
    } )();
    
    // SIMPLIFIED function to initialize drag & drop on filters
    function initFilterDragAndDrop() {
        if (!canCreateLabels()) {
            return;
        }
        // Check that SortableJS is available
        if (typeof Sortable === 'undefined') {
            setTimeout(initFilterDragAndDrop, 500);
            return;
        }
        
        // Find specific filter container
        const filterContainer = document.querySelector('.filters-sortable-container');
        if (!filterContainer) {
            return;
        }
        
        // Remove existing Sortable if present
        if (filterContainer.redshapeFilterSortable) {
            filterContainer.redshapeFilterSortable.destroy();
        }
        document.documentElement.classList.remove('redshape-filter-dragging');
        
        // Use Sortable's controlled fallback instead of the browser's native
        // HTML5 drag image. Native dragging lets the browser briefly replace
        // the cursor; the fallback keeps both the item and the cursor stable.
        filterContainer.redshapeFilterSortable = Sortable.create(filterContainer, {
            animation: 150,
            easing: 'cubic-bezier(0.2, 0, 0, 1)',
            draggable: '.filter-badge:not(.filter-badge-fixed)',
            forceFallback: true,
            fallbackOnBody: true,
            // Keep ordinary button clicks intact while making a drag begin
            // immediately after a deliberate three-pixel movement.
            fallbackTolerance: 3,
            fallbackClass: 'redshape-filter-fallback',
            ghostClass: 'redshape-filter-ghost',
            chosenClass: 'redshape-filter-chosen',
            dragClass: 'redshape-filter-drag',
            onChoose: function () {
                document.documentElement.classList.add('redshape-filter-dragging');
            },
            onStart: function () {
                document.documentElement.classList.add('redshape-filter-dragging');
            },
            onUnchoose: function () {
                document.documentElement.classList.remove('redshape-filter-dragging');
            },
            onEnd: function (evt) {
                document.documentElement.classList.remove('redshape-filter-dragging');
                if (evt.oldIndex !== evt.newIndex) {
                    saveFilterOrder();
                }
                // Re-sync blink: SortableJS re-inserts the dragged element in the DOM,
                // which resets its CSS animation to 0 → out of phase with the others.
                // A small delay lets the DOM settle before re-aligning all badges.
                setTimeout(resetBlinkAnimations, 50);
            }
        });
    }

    let filterOrderSaveInFlight = false;
    let pendingFilterOrderSave = null;

    // Save filter order
    function saveFilterOrder() {
        // Take ONLY filters inside sortable container (excluding fixed ones)
        const filters = $('.filters-sortable-container .filter-badge');
        const order = [];
        
        filters.each(function(index) {
            const labelId = $(this).data('label-id');
            
            // Add only normal labels (not _all and not no_label which are fixed)
            if (labelId && labelId !== '' && labelId !== 'no_label') {
                order.push(labelId);
            }
        });
        
        // Verify redshapeEasylabelsAjax is available
        if (typeof redshapeEasylabelsAjax === 'undefined') {
            return;
        }
        
        // Get current post type
        const postType = String($('body').attr('class') || '').match(/(?:^|\s)post-type-([a-z0-9_-]+)(?:\s|$)/i);
        const currentPostType = postType ? postType[1] : 'post';
        
        // Keep only the newest pending order and send requests sequentially.
        // This prevents a slower, older request from overwriting a rapid
        // subsequent drag operation on the server.
        pendingFilterOrderSave = {
            order: order,
            postType: currentPostType,
            nonce: redshapeEasylabelsAjax.nonce
        };

        flushFilterOrderSave();
    }

    function flushFilterOrderSave() {
        if (filterOrderSaveInFlight || !pendingFilterOrderSave) {
            return;
        }

        const nextSave = pendingFilterOrderSave;
        pendingFilterOrderSave = null;
        filterOrderSaveInFlight = true;

        const request = safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_save_filter_order',
                filter_order: nextSave.order,
                post_type: nextSave.postType,
                nonce: nextSave.nonce
            },
            success: function(response) {
                if (!response.success) {
                    showMessage(response.data || __('Error occurred'), 'error');
                    return;
                }
                // ✅ NEW: Empty cache of all dropdowns to force reload with new order
                $('.labels-dropdown').each(function() {
                    // Empty dropdown content
                    $(this).empty();
                    // Dropdown will automatically reload on next opening with new order
                });
            }
        });

        request.always(function() {
            filterOrderSaveInFlight = false;
            flushFilterOrderSave();
        });
    }
    
    // Initialize drag & drop after all resources (including SortableJS) are loaded.
    // initializeDragAndDrop() already retries internally until Sortable is defined.
    $( window ).on( 'load', function () {
        initializeDragAndDrop();
    } );

    // Initialize filter drag & drop — MutationObserver replaces four chained
    // setTimeout calls: fires exactly once when the container first enters the DOM.
    ( function () {
        if (!isPostListScreen() || !isPluginEnabledForCurrentPostType() || !canCreateLabels()) {
            return;
        }
        // Re-initialize if the posts list is refreshed via AJAX. The current
        // container is normally preserved, but this also covers replacements
        // performed by WordPress or by another admin extension.
        $( document ).on( 'redshapeEasylabels:tableUpdated.redshapeFilterSort', initFilterDragAndDrop );
        if ( document.querySelector( '.filters-sortable-container' ) ) {
            initFilterDragAndDrop();
            return;
        }
        var filterContainerObserver = new MutationObserver( function () {
            if ( document.querySelector( '.filters-sortable-container' ) ) {
                filterContainerObserver.disconnect();
                initFilterDragAndDrop();
            }
        } );
        filterContainerObserver.observe( document.body, { childList: true, subtree: true } );
    } )();

    // Initialize labels editor drag & drop if on settings page
    if ( document.querySelector( '.labels-sortable-container' ) ) {
        initLabelsDragAndDrop();
    }

    // Initialize widgets editor drag & drop if on settings page
    if ( document.querySelector( '.widgets-sortable-container' ) ) {
        initWidgetsDragAndDrop();
    }

    function initLabelsDragAndDrop() {
        if ( typeof Sortable === 'undefined' ) {
            setTimeout( initLabelsDragAndDrop, 300 );
            return;
        }
        var container = document.querySelector( '.labels-sortable-container' );
        if ( ! container ) { return; }
        if ( container._labelsSortable ) {
            container._labelsSortable.destroy();
        }
        container._labelsSortable = Sortable.create( container, {
            handle: '.label-drag-handle',
            draggable: '.label-editor-card',
            animation: 150,
            ghostClass: 'label-card-ghost',
            chosenClass: 'label-card-chosen',
            onEnd: function () {
                // Renumber data-index attributes to reflect new order
                $( container ).find( '.label-editor-card' ).each( function ( i ) {
                    $( this ).attr( 'data-index', i );
                } );
            }
        } );
    }

    function initWidgetsDragAndDrop() {
        if ( typeof Sortable === 'undefined' ) {
            setTimeout( initWidgetsDragAndDrop, 300 );
            return;
        }
        var container = document.querySelector( '.widgets-sortable-container' );
        if ( ! container ) { return; }
        if ( container._widgetsSortable ) {
            container._widgetsSortable.destroy();
        }
        container._widgetsSortable = Sortable.create( container, {
            handle: '.widget-drag-handle',
            draggable: '.widget-editor-card',
            animation: 150,
            ghostClass: 'label-card-ghost',
            chosenClass: 'label-card-chosen',
            onEnd: function () {
                $( container ).find( '.widget-editor-card' ).each( function ( i ) {
                    $( this ).attr( 'data-index', i );
                } );
            }
        } );
    }
    
    /**
     * ========================================
     * QUICK CREATE LABEL - v1.1.0
     * ========================================
     * Universal modal for creating labels from content
     * Works in both post list and meta box
     */
    
    // Create modal HTML (will be added to DOM once)
    function createQuickLabelModal() {
        if (!canCreateLabels()) {
            return;
        }
        if ($('#quick-create-label-modal').length > 0) {
            return; // Modal already exists
        }
        
        const modalHtml = `
            <div id="quick-create-label-modal" class="redshape-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="quick-label-modal-title" aria-describedby="quick-label-modal-description" style="display: none;">
                <div class="redshape-modal-overlay" aria-hidden="true"></div>
                <div class="redshape-modal-content" tabindex="-1">
                    <div class="redshape-modal-header">
                        <h2 id="quick-label-modal-title">${escapeHtml(__('Create New Label'))}</h2>
                        <button type="button" class="redshape-modal-close" aria-label="${escapeHtml(__('Cancel'))}">&times;</button>
                    </div>
                    <div class="redshape-modal-body">
                        <div class="redshape-form-field">
                            <label for="quick-label-name">${escapeHtml(__('Label Name'))}</label>
                            <input type="text" id="quick-label-name" class="widefat" placeholder="${escapeHtml(__('Enter label name...'))}" />
                        </div>
                        <div class="redshape-form-field">
                            <label for="quick-label-color">${escapeHtml(__('Label Color'))}</label>
                            <div class="redshape-color-picker">
                                <input type="color" id="quick-label-color" value="#007cba" />
                                <span class="color-preview" style="background-color: #007cba;"></span>
                            </div>
                        </div>
                        <div class="redshape-modal-info">
                            <span class="dashicons dashicons-info"></span>
                            <p id="quick-label-modal-description">${escapeHtml(__('The label will be created and configured only for the current content type.'))}</p>
                        </div>
                    </div>
                    <div class="redshape-modal-footer">
                        <button type="button" class="button button-secondary redshape-modal-cancel">${escapeHtml(__('Cancel'))}</button>
                        <button type="button" class="button button-primary" id="quick-create-label-btn">${escapeHtml(__('Create Label'))}</button>
                        <button type="button" class="button button-primary" id="quick-create-assign-label-btn" style="display: none;">${escapeHtml(__('Create and Assign'))}</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Update color preview on color change
        $('#quick-label-color').on('input', function() {
            $(this).siblings('.color-preview').css('background-color', $(this).val());
        });
        
        // Close modal on overlay click
        $('.redshape-modal-overlay, .redshape-modal-close, .redshape-modal-cancel').on('click', function() {
            closeQuickLabelModal();
        });
        
        // Enter key submits form
        $('#quick-label-name').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#quick-create-label-btn:visible, #quick-create-assign-label-btn:visible').trigger('click');
            }
        });

        $('#quick-create-label-modal').on('keydown.quickLabelModal', function(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeQuickLabelModal();
                return;
            }

            if (e.key !== 'Tab') {
                return;
            }

            var $focusable = $(this).find('button:visible, input:visible, select:visible, textarea:visible, [tabindex]:visible')
                .filter(function() { return !this.disabled && $(this).attr('tabindex') !== '-1'; });
            if (!$focusable.length) {
                e.preventDefault();
                return;
            }

            var first = $focusable[0];
            var last = $focusable[$focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });
    }
    
    // Open modal
    function openQuickLabelModal(postId) {
        if (!canCreateLabels()) {
            showMessage(__('You do not have permission'), 'error');
            return;
        }
        createQuickLabelModal();
        
        const $modal = $('#quick-create-label-modal');
        var $previousFocus = $(document.activeElement);
        if (window.quickLabelSourceDropdown) {
            var $dropdownTrigger = window.quickLabelSourceDropdown.data('trigger-button');
            if ($dropdownTrigger && $dropdownTrigger.length) {
                $previousFocus = $dropdownTrigger;
            }
        }
        $modal.data('previous-focus', $previousFocus);
        
        // Detect current post type from body class or URL
        const bodyMatch = String($('body').attr('class') || '').match(/(?:^|\s)post-type-([a-z0-9_-]+)(?:\s|$)/i);
        const urlParams = new URLSearchParams(window.location.search);
        const currentPostType = bodyMatch ? bodyMatch[1] : (urlParams.get('post_type') || 'post');
        $modal.data('current-post-type', currentPostType);
        
        // Reset form
        $('#quick-label-name').val('');
        $('#quick-label-color').val('#007cba');
        $('.color-preview').css('background-color', '#007cba');
        
        // Show appropriate button based on context
        if (postId && postId > 0) {
            // Meta box context - show "Create and Assign"
            $('#quick-create-label-btn').hide();
            $('#quick-create-assign-label-btn').show().data('post-id', postId);
        } else {
            // Post list context - show "Create Label"
            $('#quick-create-label-btn').show();
            $('#quick-create-assign-label-btn').hide();
        }
        
        // Show modal with animation
        $modal.attr('aria-hidden', 'false').fadeIn(200);
        $('#quick-label-name').focus();
    }
    
    // Close modal
    function closeQuickLabelModal() {
        var $modal = $('#quick-create-label-modal');
        var $previousFocus = $modal.data('previous-focus');
        $modal.attr('aria-hidden', 'true').fadeOut(200, function() {
            if ($previousFocus && $previousFocus.length && document.contains($previousFocus[0])) {
                $previousFocus.focus();
            }
        });
        
        // ✅ Invalidate the dropdown that opened this modal
        if (window.quickLabelSourceDropdown) {
            window.quickLabelSourceDropdown.data('invalidated', true);
            window.quickLabelSourceDropdown = null;
        }
        
        // ✅ Also close and invalidate any other open dropdowns
        $('.labels-dropdown.show').each(function() {
            $(this).removeClass('show').data('invalidated', true);
        });
    }
    
    // Handle label creation (simple create)
    $(document).on('click', '#quick-create-label-btn', function() {
        if (!canCreateLabels()) {
            return;
        }
        const $btn = $(this);
        const labelName = $('#quick-label-name').val().trim();
        const labelColor = $('#quick-label-color').val();
        const postType = $('#quick-create-label-modal').data('current-post-type') || 'post';
        
        if (!labelName) {
            showMessage(__('Label name is required'), 'error');
            $('#quick-label-name').focus();
            return;
        }
        
        // Disable button and show loading
        $btn.prop('disabled', true).text(__('Creating label...'));
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_quick_create_label',
                nonce: redshapeEasylabelsAjax.nonce,
                label_name: labelName,
                label_color: labelColor,
                post_type: postType,
                auto_assign: false
            },
            success: function(response) {
                if (response.success) {
                    showMessage(__('Label created successfully!'), 'success');
                    closeQuickLabelModal();
                    
                    // Reload page to show new label
                    setTimeout(function() {
                        window.location.reload();
                    }, 800);
                } else {
                    showMessage(response.data || __('Failed to create label'), 'error');
                    $btn.prop('disabled', false).text(__('Create Label'));
                }
            },
            error: function() {
                $btn.prop('disabled', false).text(__('Create Label'));
            }
        });
    });
    
    // Handle label creation with auto-assign
    $(document).on('click', '#quick-create-assign-label-btn', function() {
        if (!canCreateLabels()) {
            return;
        }
        const $btn = $(this);
        const postId = $btn.data('post-id');
        const labelName = $('#quick-label-name').val().trim();
        const labelColor = $('#quick-label-color').val();
        const postType = $('#quick-create-label-modal').data('current-post-type') || 'post';
        
        if (!labelName) {
            showMessage(__('Label name is required'), 'error');
            $('#quick-label-name').focus();
            return;
        }
        
        if (!postId || postId <= 0) {
            showMessage(__('Error occurred'), 'error');
            return;
        }
        
        // Disable button and show loading
        $btn.prop('disabled', true).text(__('Creating label...'));
        
        safeAjax({
            url: redshapeEasylabelsAjax.ajax_url,
            type: 'POST',
            data: {
                action: 'redshape_easylabels_quick_create_label',
                nonce: redshapeEasylabelsAjax.nonce,
                label_name: labelName,
                label_color: labelColor,
                post_id: postId,
                post_type: postType,
                auto_assign: true
            },
            success: function(response) {
                if (response.success) {
                    showMessage(__('Label created successfully!'), 'success');
                    closeQuickLabelModal();
                    
                    const label = response.data.label;
                    const $wrapper = $('.metabox-labels[data-post-id="' + postId + '"]');

                    if (!redshapeEasylabelsAjax.labels_config) {
                        redshapeEasylabelsAjax.labels_config = {};
                    }
                    redshapeEasylabelsAjax.labels_config[String(label.id)] = label;
                    if (response.data.assigned) {
                        syncPostLabelsCacheAdd(postId, label.id, label.name, label.color);
                    }
                    
                    if ($wrapper.length > 0 && response.data.assigned) {
                        // Meta box context: the backend already assigned it, just update UI
                        const $badge = $('<span>')
                            .addClass('content-label-badge')
                            .attr('data-label-id', label.id)
                            .attr('data-post-id', postId)
                            .attr('data-label-name', label.name)
                            .attr('data-label-color', label.color)
                            .css('background-color', label.color)
                            .text(label.name);
                        
                        $wrapper.find('.metabox-add-btn').before($badge);
                        
                        // Update hidden field for form consistency
                        updateMetaboxHiddenField($wrapper);
                        
                        // Clear dropdown to force reload
                        const globalDropdownId = 'labels-dropdown-' + postId;
                        $('#' + globalDropdownId).removeClass('show').empty();
                        $wrapper.find('.labels-dropdown').removeClass('show').empty();
                        
                        // ✅ Update filter counter after Quick Create
                        if (response.data.assigned) {
                            updateFilterCounter(label.id, 1);
                        }
                        
                    } else {
                        // Table context: reload to show the new label
                        setTimeout(function() {
                            window.location.reload();
                        }, 800);
                    }
                } else {
                    showMessage(response.data || __('Failed to create label'), 'error');
                    $btn.prop('disabled', false).text(__('Create and Assign'));
                }
            },
            error: function() {
                $btn.prop('disabled', false).text(__('Create and Assign'));
            }
        });
    });
    
    // Handle click on "Create New Label" option
    $(document).on('click', '.create-new-label-option', function(e) {
        e.preventDefault();
        e.stopPropagation();

        if (!canCreateLabels()) {
            return;
        }
        
        // Get postId from dropdown (not wrapper, since dropdown is now global)
        const $dropdown = $(this).closest('.labels-dropdown');
        const postId = $dropdown.data('post-id');
        
        // ✅ Save reference to this dropdown so we can invalidate it if modal is closed without creating
        window.quickLabelSourceDropdown = $dropdown;
        
        // Close dropdown (just remove show class, don't use .hide())
        $dropdown.removeClass('show');
        $('#labels-dropdown-backdrop').hide();
        var $sourceTrigger = $dropdown.data('trigger-button');
        if ($sourceTrigger && $sourceTrigger.length) {
            $sourceTrigger.attr('aria-expanded', 'false');
        }
        
        // Open modal
        openQuickLabelModal(postId);
    });
    
    // ============================================
    // WIDGET SETTINGS PAGE HANDLERS
    // ============================================
    
    /**
     * Handle "Add New Widget" button click
     */
    $(document).on('click', '#add-widget', function(e) {
        e.preventDefault();
        
        // Generate unique widget key
        var timestamp = Date.now();
        var widgetKey = 'widget_' + timestamp;
        
        // Get available labels from the page
        var availableLabels = [];
        if (typeof redshapeEasylabelsSettings !== 'undefined' && redshapeEasylabelsSettings.labels) {
            availableLabels = redshapeEasylabelsSettings.labels;
        }
        
        // Get available post types
        var availablePostTypes = [];
        if (typeof redshapeEasylabelsSettings !== 'undefined' && redshapeEasylabelsSettings.post_types) {
            availablePostTypes = redshapeEasylabelsSettings.post_types;
        }
        
        // Get current widget counter
        var widgetCounter = $('.widget-editor-card').length;
        
        // Build labels checkboxes HTML
        var labelsHtml = '<label class="label-checkbox all-labels-checkbox">' +
            '<input type="checkbox" name="widgets[' + widgetKey + '][all_labels]" value="1" class="widget-all-labels-checkbox" />' +
            '<span class="label-name"><strong>' + __('All labels') + '</strong></span>' +
            '</label>';
        
        $.each(availableLabels, function(labelKey, label) {
            var safeLabelColor = normalizeCssColor(label.color, '#999999');
            labelsHtml += '<label class="label-checkbox">' +
                '<input type="checkbox" name="widgets[' + widgetKey + '][selected_labels][]" value="' + escapeHtml(labelKey) + '" class="widget-specific-label-checkbox" data-label-key="' + escapeHtml(labelKey) + '" data-label-name="' + escapeHtml(label.name) + '" data-label-color="' + escapeHtml(safeLabelColor) + '" />' +
                '<span class="label-badge" style="background-color: ' + safeLabelColor + '; border: 2px solid ' + safeLabelColor + ';">' + escapeHtml(label.name) + '</span>' +
                '</label>';
        });
        
        // Build post types options HTML
        var postTypesHtml = '<option value="">' + __('Select content type') + '</option>';
        $.each(availablePostTypes, function(ptKey, ptObj) {
            postTypesHtml += '<option value="' + escapeHtml(ptKey) + '">' + escapeHtml(ptObj.label) + '</option>';
        });
        
        // Create new widget card HTML
        var widgetHtml = '<div class="widget-editor-card new-label" data-index="' + widgetCounter + '">' +
            '<div class="widget-editor-header">' +
                '<div class="widget-drag-handle" title="' + __('Drag to reorder') + '">' +
                    '<span class="dashicons dashicons-menu"></span>' +
                '</div>' +
                '<div class="widget-preview-large">' +
                    '<span class="widget-preview-badge">' +
                        '<span class="dashicons dashicons-chart-pie"></span>' +
                        '<span class="widget-preview-title">' + __('New Widget') + '</span>' +
                    '</span>' +
                    '<div class="widget-header-info">' +
                        '<span class="header-widget-viz-badge">' + __('Pie Chart') + '</span>' +
                    '</div>' +
                '</div>' +
                '<div class="widget-header-actions">' +
                    '<button type="button" class="toggle-widget-btn" title="Toggle">' +
                        '<span class="dashicons dashicons-arrow-down-alt2"></span>' +
                    '</button>' +
                    '<button type="button" class="clone-widget-btn" title="' + __('Clone Widget') + '">' +
                        '<span class="dashicons dashicons-admin-page"></span>' +
                    '</button>' +
                    '<button type="button" class="remove-widget-btn" title="' + __('Remove Widget') + '">' +
                        '<span class="dashicons dashicons-trash"></span>' +
                    '</button>' +
                '</div>' +
            '</div>' +
            '<div class="widget-editor-body">' +
                '<input type="hidden" name="widgets[' + widgetKey + '][key]" value="' + widgetKey + '" />' +
                '<div class="widget-field-row">' +
                    '<div class="widget-field-group flex-grow">' +
                        '<label class="widget-field-label">' + __('Widget Title') + '</label>' +
                        '<input type="text" name="widgets[' + widgetKey + '][title]" value="" class="widget-title-input" placeholder="' + __('Enter widget title...') + '" />' +
                        '<small class="field-description">' + __('Identification key') + ': <code>' + widgetKey + '</code></small>' +
                    '</div>' +
                '</div>' +
                '<div class="widget-field-row">' +
                    '<div class="widget-two-col-grid">' +
                        '<div class="widget-field-group">' +
                            '<label class="widget-field-label">' + __('Content Type') + '</label>' +
                            '<select name="widgets[' + widgetKey + '][post_type]" class="widget-post-type-select">' +
                                postTypesHtml +
                            '</select>' +
                        '</div>' +
                        '<div class="widget-field-group">' +
                            '<label class="widget-field-label">' + __('Visualization Type') + '</label>' +
                            '<select name="widgets[' + widgetKey + '][visualization_type]" class="widget-visualization-select" data-widget-key="' + widgetKey + '">' +
                                '<option value="pie_chart">' + __('Pie Chart') + '</option>' +
                                '<option value="donut_chart">' + __('Donut Chart') + '</option>' +
                                '<option value="bar_chart">' + __('Bar Chart') + '</option>' +
                                '<option value="list_view">' + __('List View') + '</option>' +
                                '<option value="stats_cards">' + __('Statistics Cards') + '</option>' +
                            '</select>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="widget-bar-chart-options" data-widget-key="' + widgetKey + '" style="display: none;">' +
                    '<div class="widget-two-col-grid">' +
                        '<div class="widget-field-group">' +
                            '<label class="widget-field-label">' + __('Orientation') + '</label>' +
                            '<select name="widgets[' + widgetKey + '][bar_orientation]" class="widget-bar-orientation-select">' +
                                '<option value="horizontal">' + __('Horizontal') + '</option>' +
                                '<option value="vertical">' + __('Vertical') + '</option>' +
                            '</select>' +
                        '</div>' +
                        '<div class="widget-field-group">' +
                            '<label class="widget-field-label">' + __('Display Mode') + '</label>' +
                            '<select name="widgets[' + widgetKey + '][bar_display_mode]" class="widget-bar-display-select">' +
                                '<option value="percentage">' + __('Percentage') + '</option>' +
                                '<option value="numeric">' + __('Numeric') + '</option>' +
                                '<option value="both">' + __('Both') + '</option>' +
                            '</select>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="widget-labels-inclusion" style="display: none;">' +
                    '<div class="widget-labels-title">' +
                        '<span class="dashicons dashicons-tag"></span>' +
                        __('Labels to Include') +
                    '</div>' +
                    '<div class="labels-grid">' +
                        labelsHtml +
                    '</div>' +
                    '<div class="widget-selected-labels-container" style="display: none;">' +
                        '<div class="widget-selected-labels-title">' +
                            '<span class="dashicons dashicons-sort"></span>' +
                            __('Labels Order') + ' <span class="widget-selected-labels-note">(' + __('Drag to reorder') + ')</span>' +
                        '</div>' +
                        '<div class="widget-selected-labels-list" data-widget-key="' + widgetKey + '">' +
                        '</div>' +
                    '</div>' +
                    '<small class="field-description field-description-spaced">' +
                        __('Select which labels to include in this widget. Check "All labels" to include all available labels.') +
                    '</small>' +
                '</div>' +
            '</div>' +
        '</div>';
        
        // Insert before add button placeholder
        $(this).closest('.add-label-placeholder').before(widgetHtml);
    });
    
    /**
     * Handle toggle widget card collapse - click on entire header bar
     */
    $(document).on('click', '.widget-editor-header', function(e) {
        if ($(e.target).closest('.widget-header-actions').length) return;
        $(this).closest('.widget-editor-card').toggleClass('collapsed');
    });

    /**
     * Handle toggle widget card collapse
     */
    $(document).on('click', '.toggle-widget-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).closest('.widget-editor-card').toggleClass('collapsed');
    });

    /**
     * Handle "Remove Widget" button click - IDENTICAL TO LABELS
     */
    $(document).on('click', '.remove-widget-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $removeBtn = $(this);
        var $card = $removeBtn.closest('.widget-editor-card');
        
        // Get widget info
        var widgetTitle = $card.find('.widget-title-input').val() || $card.find('.widget-preview-title').text() || 'Widget';
        
        // Create or get confirm dialog
        var dialogId = 'widget-confirm-dialog';
        var $dialog = $('#' + dialogId);
        
        if ($dialog.length === 0) {
            $dialog = $('<div>', {
                id: dialogId,
                class: 'label-confirm-dialog'
            }).appendTo('body');
        }
        
        // Build dialog content
        var dialogHtml = '<div class="confirm-dialog-header">' +
            '<div class="confirm-dialog-icon">!</div>' +
            '<h3 class="confirm-dialog-title">' + __('Remove Widget') + '</h3>' +
            '</div>' +
            '<div class="confirm-dialog-body">' +
            '<div class="confirm-dialog-label">' +
            '<div class="confirm-dialog-label-color" style="background-color: #2271b1"></div>' +
            '<div class="confirm-dialog-label-name">' + escapeHtml(widgetTitle) + '</div>' +
            '</div>' +
            '<p class="confirm-dialog-message">' + __('Are you sure you want to remove this widget?') + '</p>' +
            '</div>' +
            '<div class="confirm-dialog-footer">' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-cancel">' + __('Cancel') + '</button>' +
            '<button class="confirm-dialog-btn confirm-dialog-btn-remove">' + __('Remove') + '</button>' +
            '</div>';
        
        $dialog.html(dialogHtml);
        
        // Position dialog near the button
        $dialog.css('visibility', 'hidden').addClass('show');
        
        var btnRect = $removeBtn[0].getBoundingClientRect();
        var dialogHeight = $dialog.outerHeight();
        var dialogWidth = $dialog.outerWidth();
        var windowHeight = $(window).height();
        var windowWidth = $(window).width();
        
        // Calculate position
        var topPosition = btnRect.bottom + 8;
        var leftPosition = btnRect.left;
        
        // Adjust if goes off screen
        if (topPosition + dialogHeight > windowHeight) {
            topPosition = btnRect.top - dialogHeight - 8;
        }
        if (leftPosition + dialogWidth > windowWidth) {
            leftPosition = windowWidth - dialogWidth - 10;
        }
        if (leftPosition < 10) {
            leftPosition = 10;
        }
        
        $dialog.css({
            top: topPosition + 'px',
            left: leftPosition + 'px',
            visibility: 'visible'
        });
        
        // Handle buttons
        $dialog.find('.confirm-dialog-btn-cancel').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
        });
        
        $dialog.find('.confirm-dialog-btn-remove').off('click').on('click', function() {
            $dialog.removeClass('show');
            setTimeout(function() {
                $dialog.remove();
            }, 200);
            $card.remove();
        });
        
        // Close on outside click
        setTimeout(function() {
            $(document).on('click.confirmWidgetDialog', function(event) {
                if (!$(event.target).closest('.label-confirm-dialog, .remove-widget-btn').length) {
                    $dialog.removeClass('show');
                    setTimeout(function() {
                        $dialog.remove();
                    }, 200);
                    $(document).off('click.confirmWidgetDialog');
                }
            });
        }, 100);
    });
    
    /**
     * Handle "Clone Widget" button click
     */
    $(document).on('click', '.clone-widget-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $srcCard = $(this).closest('.widget-editor-card');
        var $clone = $srcCard.clone(false);
        var newKey = 'widget_' + Date.now();
        $clone.find('[name]').each(function() {
            var oldName = $(this).attr('name');
            var newName = oldName.replace(/^widgets\[[^\]]+\]/, 'widgets[' + newKey + ']');
            $(this).attr('name', newName);
        });
        $clone.find('[data-widget-key]').attr('data-widget-key', newKey);
        $clone.find('input[name="widgets[' + newKey + '][key]"]').val(newKey);
        $clone.removeClass('collapsed').addClass('new-label');
        $clone.insertBefore('.widgets-sortable-container .add-label-placeholder');
        setTimeout(function() { $clone.removeClass('new-label'); }, 300);
    });

    /**
     * Handle "All labels" checkbox toggle
     */
    $(document).on('change', '.widget-all-labels-checkbox', function() {
        var $card = $(this).closest('.widget-editor-card');
        var $specificCheckboxes = $card.find('.widget-specific-label-checkbox');
        var $selectedContainer = $card.find('.widget-selected-labels-container');
        
        if ($(this).is(':checked')) {
            // Disable and uncheck specific labels
            $specificCheckboxes.prop('checked', false).prop('disabled', true);
            $selectedContainer.hide();
        } else {
            // Enable specific labels
            $specificCheckboxes.prop('disabled', false);
            if ($specificCheckboxes.filter(':checked').length > 0) {
                $selectedContainer.show();
            }
        }
    });
    
    /**
     * Update selected labels sortable list when checkbox changes
     */
    $(document).on('change', '.widget-specific-label-checkbox, .widget-no-label-checkbox', function() {
        var $card = $(this).closest('.widget-editor-card');
        var $selectedList = $card.find('.widget-selected-labels-list');
        var $selectedContainer = $card.find('.widget-selected-labels-container');
        var widgetKey = $selectedList.data('widget-key');
        
        var labelKey = $(this).data('label-key');
        var labelName = $(this).data('label-name');
        var labelColor = $(this).data('label-color');
        
        if ($(this).is(':checked')) {
            // Add to sortable list using DOM APIs; names may be user supplied.
            var $labelItem = $('<div>', {'class': 'widget-sortable-label'})
                .attr('data-label-key', String(labelKey))
                .css('background', normalizeCssColor(labelColor, '#999999'))
                .append($('<span>', {'class': 'dashicons dashicons-menu', 'aria-hidden': 'true'}))
                .append(document.createTextNode(String(labelName || labelKey)))
                .append($('<input>', {
                    type: 'hidden',
                    name: 'widgets[' + String(widgetKey) + '][label_order][]',
                    value: String(labelKey)
                }));
            $selectedList.append($labelItem);
            $selectedContainer.show();
        } else {
            // Remove from sortable list
            $selectedList.find('.widget-sortable-label[data-label-key="' + labelKey + '"]').remove();
            if ($selectedList.find('.widget-sortable-label').length === 0) {
                $selectedContainer.hide();
            }
        }
        
        // Reinitialize sortable if needed
        initWidgetLabelsSortable($card);
    });
    
    /**
     * Initialize sortable for widget labels
     */
    function initWidgetLabelsSortable($card) {
        if (typeof Sortable === 'undefined') return;
        
        var $selectedList = $card.find('.widget-selected-labels-list');
        if ($selectedList.length === 0) return;
        
        var listElement = $selectedList[0];
        
        // Destroy existing sortable if present
        if (listElement.sortableInstance) {
            listElement.sortableInstance.destroy();
        }
        
        // Create new sortable instance
        listElement.sortableInstance = Sortable.create(listElement, {
            animation: 150,
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-drag',
            handle: '.widget-sortable-label',
            onEnd: function() {
                // Order is automatically updated via hidden inputs
            }
        });
    }
    
    /**
     * Initialize sortable on page load for existing widgets
     */
    $(document).ready(function() {
        if (typeof Sortable !== 'undefined') {
            $('.widget-editor-card').each(function() {
                initWidgetLabelsSortable($(this));
            });
        }
    });
    
    /**
     * Update widget preview title when typing
     */
    $(document).on('input', '.widget-title-input', function() {
        var $card = $(this).closest('.widget-editor-card');
        var newTitle = $(this).val().trim() || __('New Widget');
        $card.find('.widget-preview-title').text(newTitle);
    });

    /**
     * Rebuild the post-type + viz-type badges in the collapsed widget card header
     */
    function updateWidgetHeaderInfo($card) {
        var ptKey  = $card.find('.widget-post-type-select').val();
        var vizKey = $card.find('.widget-visualization-select').val() || 'pie_chart';
        var availablePostTypes = (typeof redshapeEasylabelsSettings !== 'undefined' && redshapeEasylabelsSettings.post_types)
            ? redshapeEasylabelsSettings.post_types : {};
        var vizLabels = {
            'pie_chart':   __('Pie Chart'),
            'donut_chart': __('Donut Chart'),
            'bar_chart':   __('Bar Chart'),
            'list_view':   __('List View'),
            'stats_cards': __('Statistics Cards')
        };
        var $headerInfo = $card.find('.widget-header-info').empty();
        if (ptKey && availablePostTypes[ptKey]) {
            $headerInfo.append($('<span>', {'class': 'header-post-type-badge'}).text(availablePostTypes[ptKey].label));
        }
        $headerInfo.append($('<span>', {'class': 'header-widget-viz-badge'}).text(vizLabels[vizKey] || vizKey));
    }

    /**
     * Update header badges when visualization type changes
     */
    $(document).on('change', '.widget-visualization-select', function() {
        updateWidgetHeaderInfo($(this).closest('.widget-editor-card'));
    });

    /**
     * Filter labels when content type changes
     */
    $(document).on('change', '.widget-post-type-select', function() {
        var $card = $(this).closest('.widget-editor-card');
        updateWidgetHeaderInfo($card);
        var selectedPostType = $(this).val();
        var $labelsContainer = $card.find('.widget-labels-inclusion');
        
        // Hide/show labels section based on content type selection
        if (!selectedPostType) {
            $labelsContainer.hide();
            return;
        }
        
        $labelsContainer.show();
        
        // Get all available labels
        var availableLabels = [];
        if (typeof redshapeEasylabelsSettings !== 'undefined' && redshapeEasylabelsSettings.labels) {
            availableLabels = redshapeEasylabelsSettings.labels;
        }
        
        // Get widget key for naming
        var widgetKey = $card.find('input[type="hidden"][name*="[key]"]').val();
        
        // Rebuild labels checkboxes with filtered labels
        var labelsHtml = '<label class="label-checkbox all-labels-checkbox">' +
            '<input type="checkbox" name="widgets[' + escapeHtml(widgetKey) + '][all_labels]" value="1" class="widget-all-labels-checkbox" />' +
            '<span class="label-name"><strong>' + escapeHtml(__('All labels')) + '</strong></span>' +
            '</label>';
        
        // Add "No Label" option
        var noLabelName = (typeof redshapeEasylabelsAjax !== 'undefined' && redshapeEasylabelsAjax.no_label_name) ? redshapeEasylabelsAjax.no_label_name : 'No Label';
        var noLabelColor = (typeof redshapeEasylabelsAjax !== 'undefined' && redshapeEasylabelsAjax.no_label_color) ? redshapeEasylabelsAjax.no_label_color : '#999999';
        noLabelColor = normalizeCssColor(noLabelColor, '#999999');
        labelsHtml += '<label class="label-checkbox all-labels-checkbox">' +
            '<input type="checkbox" name="widgets[' + escapeHtml(widgetKey) + '][include_no_label]" value="1" class="widget-no-label-checkbox" data-label-key="__no_label__" data-label-name="' + escapeHtml(noLabelName) + '" data-label-color="' + escapeHtml(noLabelColor) + '" />' +
            '<span class="label-name"><strong>' + escapeHtml(noLabelName) + '</strong></span>' +
            '</label>';
        
        $.each(availableLabels, function(labelKey, label) {
            // Filter: show label only if no post_types specified OR if selected post type is in the list
            var showLabel = true;
            if (label.post_types && label.post_types.length > 0) {
                showLabel = label.post_types.indexOf(selectedPostType) !== -1;
            }
            
            if (showLabel) {
                var safeLabelColor = normalizeCssColor(label.color, '#999999');
                labelsHtml += '<label class="label-checkbox">' +
                    '<input type="checkbox" name="widgets[' + escapeHtml(widgetKey) + '][selected_labels][]" value="' + escapeHtml(labelKey) + '" class="widget-specific-label-checkbox" data-label-key="' + escapeHtml(labelKey) + '" data-label-name="' + escapeHtml(label.name) + '" data-label-color="' + escapeHtml(safeLabelColor) + '" />' +
                    '<span class="label-badge" style="background-color: ' + safeLabelColor + '; border: 2px solid ' + safeLabelColor + ';">' + escapeHtml(label.name) + '</span>' +
                    '</label>';
            }
        });
        
        // Update the grid
        var $labelsGrid = $card.find('.labels-grid');
        $labelsGrid.html(labelsHtml);
        
        // Clear the sortable list since checkboxes are now unchecked
        var $sortableList = $card.find('.widget-selected-labels-list');
        $sortableList.empty();
        $card.find('.widget-selected-labels-container').hide();
    });
    
    /**
     * Validazione form widgets e labels prima del submit
     */
    $(document).on('submit', 'form', function(e) {
        var $form = $(this);
        var section = $form.find('input[name="section"]').val();
        
        // Valida labels
        if (section === 'labels') {
            
            var hasErrors = false;
            var errorMessages = [];
            var errorCount = 0;
            
            // Rimuovi tutti i bordi rossi precedenti
            $('.label-name-input, .label-color-input').css('border-color', '');
            
            // Valida ogni label card
            $('.label-editor-card').each(function() {
                var $card = $(this);
                var $nameInput = $card.find('.label-name-input');
                var $colorInput = $card.find('.label-color-input');
                
                if ($nameInput.length === 0 || $colorInput.length === 0) {
                    return; // continua al prossimo
                }
                
                var name = $nameInput.val() ? $.trim($nameInput.val()) : '';
                var color = $colorInput.val() ? $.trim($colorInput.val()) : '';
                
                if (name === '') {
                    hasErrors = true;
                    errorCount++;
                    $nameInput.css('border-color', '#dc3232');
                    errorMessages.push(__('Label name is required'));
                }
                
                if (color === '') {
                    hasErrors = true;
                    errorCount++;
                    $colorInput.css('border-color', '#dc3232');
                    errorMessages.push(__('Label color is required'));
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
                e.stopPropagation();
                
                $('.notice.label-validation-error').remove();
                
                var uniqueMessages = [...new Set(errorMessages)];
                var errorHtml = '<div class="notice notice-error is-dismissible label-validation-error" style="margin: 20px 0;">' +
                    '<p><strong>' + __('Validation error') + ':</strong> ' + uniqueMessages.join(', ') + '</p>' +
                    '</div>';
                
                var $insertAfter = $('h2').filter(function() {
                    return $(this).text().indexOf('Label') >= 0 || $(this).text().indexOf('Etichett') >= 0;
                }).first();
                
                if ($insertAfter.length === 0) {
                    $insertAfter = $('.wrap h1').first();
                }
                
                $insertAfter.after(errorHtml);
                
                $('html, body').animate({
                    scrollTop: $insertAfter.offset().top - 100
                }, 500);
                
                $('.notice.is-dismissible').on('click', '.notice-dismiss', function() {
                    $(this).parent().fadeOut();
                });
                
                return false;
            }
            
            return true;
        }
        
        // Valida widgets
        if (section !== 'widgets') {
            return true;
        }
        
        var hasErrors = false;
        var errorMessages = [];
        var errorCount = 0;
        
        // Rimuovi tutti i bordi rossi precedenti prima di validare
        $('.widget-title-input, .widget-post-type-select').css('border-color', '');
        
        // Valida ogni widget card
        $('.widget-editor-card').each(function() {
            var $card = $(this);
            var $titleInput = $card.find('.widget-title-input');
            var $postTypeSelect = $card.find('.widget-post-type-select');
            
            // Verifica che gli elementi esistano
            if ($titleInput.length === 0 || $postTypeSelect.length === 0) {
                return; // continua al prossimo widget
            }
            
            var title = $titleInput.val() ? $.trim($titleInput.val()) : '';
            var postType = $postTypeSelect.val() ? $.trim($postTypeSelect.val()) : '';
            
            if (title === '') {
                hasErrors = true;
                errorCount++;
                $titleInput.css('border-color', '#dc3232');
                errorMessages.push(__('Widget title is required'));
            }
            
            if (postType === '') {
                hasErrors = true;
                errorCount++;
                $postTypeSelect.css('border-color', '#dc3232');
                errorMessages.push(__('Content type is required'));
            }
        });
        
        if (hasErrors) {
            e.preventDefault();
            e.stopPropagation();
            
            // Rimuovi messaggi precedenti
            $('.notice.widget-validation-error').remove();
            
            // Crea un messaggio di errore unico
            var uniqueMessages = [...new Set(errorMessages)];
            var errorHtml = '<div class="notice notice-error is-dismissible widget-validation-error" style="margin: 20px 0;">' +
                '<p><strong>' + __('Validation error') + ':</strong> ' + uniqueMessages.join(', ') + '</p>' +
                '</div>';
            
            // Trova dove inserire il messaggio (dopo h2 nel tab widgets)
            var $insertAfter = $('h2').filter(function() {
                return $(this).text().indexOf('Widget') >= 0 || $(this).text().indexOf('Dashboard') >= 0;
            }).first();
            
            if ($insertAfter.length === 0) {
                $insertAfter = $('.wrap h1').first();
            }
            
            $insertAfter.after(errorHtml);
            
            // Scroll al messaggio di errore
            $('html, body').animate({
                scrollTop: $insertAfter.offset().top - 100
            }, 500);
            
            // Permetti di chiudere il notice
            $('.notice.is-dismissible').on('click', '.notice-dismiss', function() {
                $(this).parent().fadeOut();
            });
            
            return false;
        }
        
        return true;
    });

    // Handle bfcache restores inside this closure so safeAjax/saveNote are in
    // scope. Never overwrite an unsaved value with a server response.
    $(window).on('pageshow.contentlabels', function(event) {
        isPageHiding = false;
        var nativeEvent = event.originalEvent || event;
        var navigationEntries = window.performance && window.performance.getEntriesByType
            ? window.performance.getEntriesByType('navigation')
            : [];
        var restored = !!nativeEvent.persisted ||
            (navigationEntries.length && navigationEntries[0].type === 'back_forward') ||
            (window.performance && window.performance.navigation && window.performance.navigation.type === 2);

        if (!restored || (!$('body').hasClass('edit-php') && $('.wp-list-table').length === 0)) {
            return;
        }

        $('.content-note-field').each(function() {
            var field = $(this);
            var postId = field.data('post-id');
            var wrapper = field.closest('.content-note-wrapper');

            if (field.data('note-modified')) {
                // A keepalive request may already have succeeded, but repeating
                // the latest value is idempotent and avoids losing local edits.
                saveNote(postId, field.val(), wrapper, field);
                return;
            }

            safeAjax({
                url: redshapeEasylabelsAjax.ajax_url,
                type: 'POST',
                data: {
                    action: 'redshape_easylabels_get_note',
                    post_id: postId,
                    nonce: redshapeEasylabelsAjax.nonce
                },
                success: function(response) {
                    if (!field.data('note-modified') && response.success && response.data.note !== undefined) {
                        field.val(response.data.note);
                    }
                }
            });
        });
    });
});

/**
 * Funzione globale per gestire il toggle delle label nei grafici dashboard (pie chart)
 */
window.redshapeToggleChartData = function(chartId, index, legendElement) {
    var chartDataKey = 'chartData_' + chartId;
    var chartInfo = window[chartDataKey];
    
    if (!chartInfo) return;
    
    var hiddenIndices = chartInfo.hiddenIndices || [];
    var indexPosition = hiddenIndices.indexOf(index);
    
    // Toggle visibility con animazione
    if (indexPosition > -1) {
        // Mostra
        hiddenIndices.splice(indexPosition, 1);
        legendElement.style.transition = 'all 0.3s ease';
        legendElement.style.opacity = '1';
        legendElement.style.textDecoration = 'none';
        legendElement.style.transform = 'scale(1)';
    } else {
        // Nascondi
        hiddenIndices.push(index);
        legendElement.style.transition = 'all 0.3s ease';
        legendElement.style.opacity = '0.35';
        legendElement.style.textDecoration = 'line-through';
        legendElement.style.transform = 'scale(0.95)';
    }
    
    chartInfo.hiddenIndices = hiddenIndices;
    
    // Controlla se esiste la funzione draw (nuova implementazione)
    if (typeof chartInfo.draw === 'function') {
        var canvas = chartInfo.ctx.canvas;
        canvas.style.transition = 'opacity 0.15s ease-out';
        canvas.style.opacity = '0.7';
        
        setTimeout(function() {
            var newTotal = chartInfo.draw(hiddenIndices, false);
            
            var centerElement = document.getElementById(chartId + '_center');
            if (centerElement) {
                var totalDiv = centerElement.querySelector('div:first-child');
                if (totalDiv) {
                    totalDiv.textContent = newTotal;
                }
            }
            
            canvas.style.opacity = '1';
        }, 150);
    } else {
        // Vecchia implementazione (fallback)
        var ctx = chartInfo.ctx;
        var chartData = chartInfo.data;
        
        if (!chartData || !chartData.datasets || !chartData.datasets[0]) {
            return;
        }
        
        ctx.clearRect(0, 0, 200, 200);
        
        var visibleData = [];
        var visibleColors = [];
        var total = 0;
        
        for (var i = 0; i < chartData.datasets[0].data.length; i++) {
            if (hiddenIndices.indexOf(i) === -1) {
                visibleData.push(chartData.datasets[0].data[i]);
                visibleColors.push(chartData.datasets[0].backgroundColor[i]);
                total += chartData.datasets[0].data[i];
            }
        }
        
        if (total === 0) {
            return;
        }
        
        var currentAngle = -0.5 * Math.PI;
        
        for (var j = 0; j < visibleData.length; j++) {
            var sliceAngle = (visibleData[j] / total) * 2 * Math.PI;
            
            ctx.beginPath();
            ctx.arc(100, 100, 90, currentAngle, currentAngle + sliceAngle);
            ctx.lineTo(100, 100);
            ctx.closePath();
            
            ctx.fillStyle = visibleColors[j];
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
            
            currentAngle += sliceAngle;
        }
        
        var centerElement = document.getElementById(chartId + '_center');
        if (centerElement) {
            var totalDiv = centerElement.querySelector('div:first-child');
            if (totalDiv) {
                totalDiv.textContent = total;
            }
        }
    }
};

/**
 * Funzione globale per gestire il toggle degli anelli nel donut chart
 */
window.redshapeToggleDonutRing = function(chartId, index, legendElement) {
    var donutDataKey = 'donutData_' + chartId;
    var donutInfo = window[donutDataKey];
    
    if (!donutInfo) return;
    
    var hiddenIndices = donutInfo.hiddenIndices || [];
    var indexPosition = hiddenIndices.indexOf(index);
    
    // Toggle visibility con animazione
    if (indexPosition > -1) {
        // Mostra
        hiddenIndices.splice(indexPosition, 1);
        legendElement.style.transition = 'all 0.3s ease';
        legendElement.style.opacity = '1';
        legendElement.style.textDecoration = 'none';
        legendElement.style.transform = 'scale(1)';
    } else {
        // Nascondi
        hiddenIndices.push(index);
        legendElement.style.transition = 'all 0.3s ease';
        legendElement.style.opacity = '0.35';
        legendElement.style.textDecoration = 'line-through';
        legendElement.style.transform = 'scale(0.95)';
    }
    
    donutInfo.hiddenIndices = hiddenIndices;
    
    // Animazione fade-out e ridisegno
    var canvas = donutInfo.ctx.canvas;
    canvas.style.transition = 'opacity 0.15s ease-out';
    canvas.style.opacity = '0.7';
    
    setTimeout(function() {
        // Ridisegna il grafico (non mostra più "No data")
        donutInfo.draw(hiddenIndices, false);
        
        // Fade-in
        canvas.style.opacity = '1';
    }, 150);
};
