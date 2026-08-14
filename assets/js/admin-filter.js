/* global jQuery, redshapeEasylabelsAjax */
jQuery( document ).ready( function( $ ) {
    var isMultiMode       = false;
    var selectedFilters   = [];
    var filterRelation    = 'and';
    var currentSingleFilter = '';
    var relationToggle    = $( '#filter-relation-toggle' );
    var activeFilterRequest = null;
    var filterRequestSequence = 0;

    function normalizeFromParams( params ) {
        isMultiMode           = params.get( 'multi_mode' ) === '1';
        selectedFilters       = ( params.get( 'content_label_filter' ) || '' ).split( ',' ).filter( function( v ) { return v !== ''; } );
        filterRelation        = params.get( 'content_label_relation' ) === 'or' ? 'or' : 'and';
        currentSingleFilter   = ! isMultiMode && selectedFilters.length > 0 ? selectedFilters[ 0 ] : '';
    }

    function getCheckmarkHtml() {
        return '<span class="filter-checkmark" style="position:absolute;top:-4px;right:-4px;background:#46b450;color:white;width:14px;height:14px;border-radius:50%;font-size:10px;line-height:14px;text-align:center;font-weight:bold;border:1px solid white;">&#10003;</span>';
    }

    function getBadgesByLabelId( labelId ) {
        var expected = String( labelId );
        return $( '.filter-badge, .filter-badge-fixed' ).filter( function() {
            return String( $( this ).attr( 'data-label-id' ) || '' ) === expected;
        } );
    }

    function setCurrentBadge( labelId ) {
        var allBadges = $( '.filter-badge, .filter-badge-fixed' );
        allBadges.removeClass( 'current' );
        allBadges.find( '.filter-checkmark' ).remove();

        var activeBadge = getBadgesByLabelId( labelId ).filter( labelId === '' ? '.filter-badge-fixed' : '*' ).first();
        if ( activeBadge.length > 0 ) {
            activeBadge.addClass( 'current' );
            if ( activeBadge.find( '.filter-checkmark' ).length === 0 ) {
                activeBadge.append( getCheckmarkHtml() );
            }
        }
    }

    function updateRelationUI() {
        relationToggle = $( '#filter-relation-toggle' );
        relationToggle.find( '.relation-btn' ).removeClass( 'active' );
        relationToggle.find( '.relation-btn[data-relation="' + filterRelation + '"]' ).addClass( 'active' );
    }

    function parseJsonValue( scriptText, valueStart ) {
        while ( valueStart < scriptText.length && /\s/.test( scriptText.charAt( valueStart ) ) ) {
            valueStart++;
        }

        var openingCharacter = scriptText.charAt( valueStart );
        if ( openingCharacter !== '{' && openingCharacter !== '[' ) {
            return null;
        }

        var stack = [];
        var inString = false;
        var isEscaped = false;

        for ( var index = valueStart; index < scriptText.length; index++ ) {
            var character = scriptText.charAt( index );

            if ( inString ) {
                if ( isEscaped ) {
                    isEscaped = false;
                } else if ( character === '\\' ) {
                    isEscaped = true;
                } else if ( character === '"' ) {
                    inString = false;
                }
                continue;
            }

            if ( character === '"' ) {
                inString = true;
            } else if ( character === '{' || character === '[' ) {
                stack.push( character );
            } else if ( character === '}' || character === ']' ) {
                var expectedOpening = character === '}' ? '{' : '[';
                if ( stack.pop() !== expectedOpening ) {
                    return null;
                }
                if ( stack.length === 0 ) {
                    try {
                        return JSON.parse( scriptText.slice( valueStart, index + 1 ) );
                    } catch ( error ) {
                        return null;
                    }
                }
            }
        }

        return null;
    }

    function parseLocalizedData( scriptText ) {
        var assignment = /(?:(?:var|let|const)\s+|window\.)?redshapeEasylabelsAjax\s*=\s*/.exec( scriptText );
        return assignment
            ? parseJsonValue( scriptText, assignment.index + assignment[ 0 ].length )
            : null;
    }

    function normalizePostLabels( postLabels ) {
        if ( Array.isArray( postLabels ) ) {
            return postLabels.length === 0 ? {} : null;
        }

        if ( ! postLabels || typeof postLabels !== 'object' ) {
            return null;
        }

        var normalized = {};
        var postIds = Object.keys( postLabels );

        for ( var postIndex = 0; postIndex < postIds.length; postIndex++ ) {
            var postId = postIds[ postIndex ];
            var labels = postLabels[ postId ];

            if ( ! /^\d+$/.test( postId ) || ! Array.isArray( labels ) ) {
                return null;
            }

            normalized[ postId ] = [];
            for ( var labelIndex = 0; labelIndex < labels.length; labelIndex++ ) {
                var label = labels[ labelIndex ];
                if (
                    ! label ||
                    typeof label !== 'object' ||
                    Array.isArray( label ) ||
                    ! Object.prototype.hasOwnProperty.call( label, 'id' ) ||
                    typeof label.name !== 'string' ||
                    typeof label.color !== 'string'
                ) {
                    return null;
                }

                normalized[ postId ].push( {
                    id: label.id,
                    name: label.name,
                    color: label.color
                } );
            }
        }

        return normalized;
    }

    function parsePostLabelsAssignment( scriptText ) {
        var assignmentPattern = /(?:window\.)?redshapeEasylabelsAjax\.post_labels\s*=\s*/g;
        var assignment;
        var found = false;
        var value = null;

        while ( ( assignment = assignmentPattern.exec( scriptText ) ) !== null ) {
            found = true;
            value = normalizePostLabels(
                parseJsonValue( scriptText, assignment.index + assignment[ 0 ].length )
            );
        }

        return { found: found, value: value };
    }

    function getPostLabelsFromTable( listTable ) {
        if ( ! listTable || ! listTable.length || listTable.find( '.column-content_label' ).length === 0 ) {
            return null;
        }

        var labelsConfig = typeof redshapeEasylabelsAjax !== 'undefined' && redshapeEasylabelsAjax.labels_config
            ? redshapeEasylabelsAjax.labels_config
            : {};
        var postLabels = {};

        listTable.find( 'tbody tr' ).each( function() {
            var row = $( this );
            var postId = String( row.find( 'input[type="checkbox"]' ).first().val() || '' );
            if ( ! /^\d+$/.test( postId ) ) {
                return;
            }

            row.find( 'td.column-content_label .content-label-badge' ).each( function() {
                var badge = $( this );
                var labelId = String( badge.attr( 'data-label-id' ) || '' );
                if ( ! labelId ) {
                    return;
                }

                var config = labelsConfig[ labelId ] || {};
                var labelName = badge.attr( 'data-label-name' ) || config.name || badge.text().trim() || labelId;
                var labelColor = badge.attr( 'data-label-color' ) || config.color || this.style.backgroundColor || '#999999';

                if ( ! postLabels[ postId ] ) {
                    postLabels[ postId ] = [];
                }
                postLabels[ postId ].push( {
                    id: labelId,
                    name: String( labelName ),
                    color: String( labelColor )
                } );
            } );
        } );

        return normalizePostLabels( postLabels );
    }

    function mergePostLabelMaps( primary, fallback ) {
        var merged = {};

        [ primary || {}, fallback || {} ].forEach( function( source ) {
            Object.keys( source ).forEach( function( postId ) {
                if ( ! merged[ postId ] ) {
                    merged[ postId ] = [];
                }
                source[ postId ].forEach( function( label ) {
                    var labelId = String( label.id );
                    var exists = merged[ postId ].some( function( currentLabel ) {
                        return String( currentLabel.id ) === labelId;
                    } );
                    if ( ! exists ) {
                        merged[ postId ].push( label );
                    }
                } );
            } );
        } );

        return merged;
    }

    function getPostLabelsFromResponse( responseHtml, listTable ) {
        if ( typeof window.DOMParser === 'undefined' ) {
            return getPostLabelsFromTable( listTable );
        }

        var parsedDocument;
        try {
            parsedDocument = new window.DOMParser().parseFromString( responseHtml, 'text/html' );
        } catch ( error ) {
            return null;
        }

        var scripts = parsedDocument.getElementsByTagName( 'script' );
        var localizedFallback = null;
        var directAssignment = null;
        var foundDirectAssignment = false;

        for ( var scriptIndex = 0; scriptIndex < scripts.length; scriptIndex++ ) {
            var scriptText = scripts[ scriptIndex ].textContent || '';
            if ( scriptText.indexOf( 'redshapeEasylabelsAjax' ) === -1 ) {
                continue;
            }

            var assignmentResult = parsePostLabelsAssignment( scriptText );
            if ( assignmentResult.found ) {
                foundDirectAssignment = true;
                directAssignment = assignmentResult.value;
            }

            var localizedData = parseLocalizedData( scriptText );
            if ( localizedData && Object.prototype.hasOwnProperty.call( localizedData, 'post_labels' ) ) {
                localizedFallback = normalizePostLabels( localizedData.post_labels );
            }
        }

        var tableFallback = getPostLabelsFromTable( listTable );
        if ( foundDirectAssignment && directAssignment !== null ) {
            return tableFallback !== null
                ? mergePostLabelMaps( directAssignment, tableFallback )
                : directAssignment;
        }
        if ( tableFallback !== null ) {
            return mergePostLabelMaps( localizedFallback || {}, tableFallback );
        }
        return foundDirectAssignment ? null : localizedFallback;
    }

    function applyFiltersAjax( params, selectionFeedbackLabelId ) {
        var query     = params.toString();
        var targetUrl = window.location.pathname + ( query ? '?' + query : '' );
        var requestSequence = ++filterRequestSequence;

        if ( activeFilterRequest && activeFilterRequest.readyState !== 4 ) {
            activeFilterRequest.abort();
        }

        activeFilterRequest = $.ajax( {
            url: targetUrl,
            type: 'GET',
            success: function( responseHtml ) {
                if ( requestSequence !== filterRequestSequence ) {
                    return;
                }

                var responseDoc     = $( '<div>' ).html( responseHtml );
                var newListTable    = responseDoc.find( '#posts-filter .wp-list-table' ).first();
                var newTopNav       = responseDoc.find( '#posts-filter .tablenav.top' ).first();
                var newBottomNav    = responseDoc.find( '#posts-filter .tablenav.bottom' ).first();
                var newPostLabels   = getPostLabelsFromResponse( responseHtml, newListTable );

                if ( newListTable.length === 0 ) {
                    window.location.href = targetUrl;
                    return;
                }

                var currentListTable = $( '#posts-filter .wp-list-table' ).first();
                if ( currentListTable.length > 0 ) {
                    currentListTable.replaceWith( newListTable );
                } else {
                    window.location.href = targetUrl;
                    return;
                }

                var currentTopNav = $( '#posts-filter .tablenav.top' ).first();
                if ( currentTopNav.length > 0 && newTopNav.length > 0 ) {
                    var oldFilterContainer = currentTopNav.find( '.filters-sortable-container' ).get( 0 );
                    if ( oldFilterContainer && oldFilterContainer.redshapeFilterSortable ) {
                        oldFilterContainer.redshapeFilterSortable.destroy();
                    }
                    currentTopNav.replaceWith( newTopNav );
                }

                var currentBottomNav = $( '#posts-filter .tablenav.bottom' ).first();
                if ( currentBottomNav.length > 0 && newBottomNav.length > 0 ) {
                    currentBottomNav.replaceWith( newBottomNav );
                }

                window.history.replaceState( {}, '', targetUrl );

                var appliedParams = new URLSearchParams( query );
                normalizeFromParams( appliedParams );

                if ( typeof redshapeEasylabelsAjax !== 'undefined' ) {
                    // Never retain labels belonging to the previous result set.
                    // A missing/malformed snapshot degrades to empty badges instead
                    // of displaying stale labels on unrelated posts.
                    redshapeEasylabelsAjax.post_labels = newPostLabels !== null ? newPostLabels : {};
                }

                updateRelationUI();
                syncMultiVisualState();
                animateSelectedFilterBadge( selectionFeedbackLabelId );
                attachBadgeHandlers();
                $( document ).trigger( 'redshapeEasylabels:tableUpdated' );
            },
            error: function( xhr, textStatus ) {
                if ( requestSequence !== filterRequestSequence || textStatus === 'abort' ) {
                    return;
                }
                window.location.href = targetUrl;
            }
        } );

        activeFilterRequest.always( function() {
            if ( requestSequence === filterRequestSequence ) {
                activeFilterRequest = null;
            }
        } );
    }

    function syncMultiVisualState() {
        if ( isMultiMode ) {
            $( '#filter-mode-checkbox' ).prop( 'checked', true );
            $( '.filter-mode-slider' ).css( 'background-color', '#46b450' );
            $( '.filter-badge-fixed[data-label-id=""]' ).hide();
            $( '#filter-relation-toggle' ).addClass( 'visible' );
            $( '.filter-badge, .filter-badge-fixed' ).removeClass( 'multi-selected current' );
            $( '.filter-badge, .filter-badge-fixed' ).find( '.filter-checkmark' ).remove();
            selectedFilters.forEach( function( filterId ) {
                getBadgesByLabelId( filterId ).addClass( 'multi-selected' );
            } );
        } else {
            $( '#filter-mode-checkbox' ).prop( 'checked', false );
            $( '.filter-mode-slider' ).css( 'background-color', '#ccc' );
            $( '.filter-badge-fixed[data-label-id=""]' ).show();
            $( '#filter-relation-toggle' ).removeClass( 'visible' );
            $( '.filter-badge, .filter-badge-fixed' ).removeClass( 'multi-selected' );
            setCurrentBadge( currentSingleFilter );
        }
    }

    function animateSelectedFilterBadge( labelId ) {
        if ( typeof labelId !== 'string' ) {
            return;
        }

        if (
            window.matchMedia &&
            window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
        ) {
            return;
        }

        var activeBadge = getBadgesByLabelId( labelId )
            .filter( labelId === '' ? '.filter-badge-fixed' : '*' )
            .filter( '.current, .multi-selected' )
            .first();

        if ( activeBadge.length === 0 ) {
            return;
        }

        /* Start from normal size and transition to the server-rendered active
           state. This deliberately uses transitions rather than animation,
           so a label's independent blink animation stays intact. */
        activeBadge
            .removeClass( 'filter-badge-selection-prepare filter-badge-selection-pop' )
            .addClass( 'filter-badge-selection-prepare' );

        void activeBadge.get( 0 ).offsetWidth;

        window.requestAnimationFrame( function() {
            activeBadge
                .removeClass( 'filter-badge-selection-prepare' )
                .addClass( 'filter-badge-selection-pop' )
                .off( 'transitionend.redshapeEasylabelsFilterSelection' )
                .on( 'transitionend.redshapeEasylabelsFilterSelection', function( event ) {
                    if ( event.originalEvent && event.originalEvent.propertyName === 'transform' ) {
                        activeBadge
                            .off( 'transitionend.redshapeEasylabelsFilterSelection' )
                            .removeClass( 'filter-badge-selection-pop' );
                    }
                } );

            window.setTimeout( function() {
                activeBadge
                    .off( 'transitionend.redshapeEasylabelsFilterSelection' )
                    .removeClass( 'filter-badge-selection-pop' );
            }, 260 );
        } );
    }

    $( document )
        .off( 'click.redshapeEasylabelsRelation', '#filter-relation-toggle .relation-btn' )
        .on( 'click.redshapeEasylabelsRelation', '#filter-relation-toggle .relation-btn', function( e ) {
            e.preventDefault();
            filterRelation = $( this ).data( 'relation' ) === 'or' ? 'or' : 'and';
            updateRelationUI();
            if ( isMultiMode && selectedFilters.length > 0 ) {
                var relationParams = new URLSearchParams( window.location.search );
                relationParams.set( 'multi_mode', '1' );
                relationParams.set( 'content_label_filter', selectedFilters.join( ',' ) );
                relationParams.set( 'content_label_relation', filterRelation );
                applyFiltersAjax( relationParams );
            }
        } );

    function attachBadgeHandlers() {
        var badges = $( '.filter-badge, .filter-badge-fixed' );
        badges.attr( { role: 'link', tabindex: 0 } );
        badges.off( '.redshapeEasylabelsFilter' )
            .on( 'keydown.redshapeEasylabelsFilter', function( e ) {
                if ( e.key === 'Enter' || e.key === ' ' ) {
                    e.preventDefault();
                    e.stopPropagation();
                    $( this ).trigger( 'click' );
                }
            } )
            .on( 'click.redshapeEasylabelsFilter', function( e ) {
                var labelId   = String( $( this ).attr( 'data-label-id' ) || '' );
                var filterUrl = $( this ).data( 'filter-url' );
                var isMulti   = $( '#filter-mode-checkbox' ).prop( 'checked' );

                if ( labelId === '' ) {
                    var allParams = new URLSearchParams( window.location.search );
                    allParams.delete( 'content_label_filter' );
                    allParams.delete( 'content_label_relation' );
                    allParams.delete( 'multi_mode' );
                    applyFiltersAjax( allParams, '' );
                    return false;
                }

                if ( ! isMulti ) {
                    applyFiltersAjax( new URLSearchParams( ( String( filterUrl || '' ).split( '?' )[ 1 ] || '' ) ), labelId );
                    return false;
                } else {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    var index = selectedFilters.indexOf( labelId );
                    if ( index > -1 ) {
                        selectedFilters.splice( index, 1 );
                        $( this ).removeClass( 'multi-selected' );
                    } else {
                        selectedFilters.push( labelId );
                        $( this ).addClass( 'multi-selected' );
                    }

                    var multiParams = new URLSearchParams( window.location.search );
                    multiParams.set( 'multi_mode', '1' );
                    multiParams.set( 'content_label_relation', filterRelation );
                    if ( selectedFilters.length > 0 ) {
                        multiParams.set( 'content_label_filter', selectedFilters.join( ',' ) );
                    } else {
                        multiParams.delete( 'content_label_filter' );
                    }
                    applyFiltersAjax( multiParams, index > -1 ? null : labelId );
                    return false;
                }
            } );
    }

    attachBadgeHandlers();

    var params = new URLSearchParams( window.location.search );
    normalizeFromParams( params );

    if ( ! params.get( 'content_label_relation' ) && relationToggle.data( 'default-relation' ) === 'or' ) {
        filterRelation = 'or';
    }

    updateRelationUI();
    syncMultiVisualState();

    $( document )
        .off( 'change.redshapeEasylabelsFilterMode', '#filter-mode-checkbox' )
        .on( 'change.redshapeEasylabelsFilterMode', '#filter-mode-checkbox', function() {
            var hadActiveFilters = selectedFilters.length > 0;
            isMultiMode         = $( this ).is( ':checked' );
            selectedFilters     = [];
            currentSingleFilter = '';

            var toggleParams = new URLSearchParams( window.location.search );
            toggleParams.delete( 'content_label_filter' );
            toggleParams.delete( 'content_label_relation' );

            if ( isMultiMode ) {
                toggleParams.set( 'multi_mode', '1' );
                toggleParams.set( 'content_label_relation', filterRelation );
            } else {
                toggleParams.delete( 'multi_mode' );
            }

            if ( hadActiveFilters ) {
                applyFiltersAjax( toggleParams );
            } else {
                window.history.replaceState( {}, '', window.location.pathname + ( toggleParams.toString() ? '?' + toggleParams.toString() : '' ) );
                syncMultiVisualState();
                updateRelationUI();
            }
        } );
} );
