<?php
/**
 * Quick-filter bar and WP_Query label filter.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Filter_Bar {

    // -----------------------------------------------------------------------
    // WP_Query integration
    // -----------------------------------------------------------------------

    /**
     * Modifies the main admin query when a label filter is active.
     * Hooked to `pre_get_posts`.
     *
     * @param WP_Query $query
     */
    public function filter_posts_by_label( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() || ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return;
        }

        $post_type = $query->get( 'post_type' );
        if ( is_array( $post_type ) ) {
            $post_type = reset( $post_type );
        }
        $post_type = $post_type ? sanitize_key( $post_type ) : 'post';
        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return;
        }

        // URL-based label filter — nonce not applicable on GET list-table queries
        // (same pattern used by WP core category/tag filters).
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['content_label_filter'] ) || $_GET['content_label_filter'] === '' ) {
            return;
        }

        $filter_value    = sanitize_text_field( wp_unslash( $_GET['content_label_filter'] ) );
        $filter_relation = isset( $_GET['content_label_relation'] )
            ? strtolower( sanitize_text_field( wp_unslash( $_GET['content_label_relation'] ) ) )
            : 'and';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        if ( ! in_array( $filter_relation, array( 'and', 'or' ), true ) ) {
            $filter_relation = 'and';
        }

        $filter_values = array_values( array_filter( array_map( 'trim', explode( ',', $filter_value ) ) ) );
        if ( empty( $filter_values ) ) {
            return;
        }

        $valid_labels  = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type );
        $filter_values = array_values( array_filter( $filter_values, function ( $label_id ) use ( $valid_labels ) {
            return $label_id === 'no_label' || isset( $valid_labels[ $label_id ] );
        } ) );
        if ( empty( $filter_values ) ) {
            $query->set( 'post__in', array( 0 ) );
            return;
        }

        $has_no_label  = in_array( 'no_label', $filter_values, true );
        $regular       = array_values( array_diff( $filter_values, array( 'no_label' ) ) );

        if ( $has_no_label && $filter_relation === 'and' && ! empty( $regular ) ) {
            $query->set( 'post__in', array( 0 ) );
            return;
        }

        if ( $has_no_label ) {
            $query->set( 'redshape_easylabels_no_label', true );
            $query->set( 'redshape_easylabels_or_labels', $filter_relation === 'or' ? $regular : array() );
            return;
        }

        $meta_query = $query->get( 'meta_query' );
        $meta_query = is_array( $meta_query ) ? $meta_query : array();
        if ( count( $regular ) === 1 ) {
            $meta_query[] = $this->get_label_meta_query_clause( $regular[0] );
        } else {
            $clauses = array( 'relation' => strtoupper( $filter_relation ) );
            foreach ( $regular as $label_id ) {
                $clauses[] = $this->get_label_meta_query_clause( $label_id );
            }
            $meta_query[] = $clauses;
        }
        $query->set( 'meta_query', $meta_query );
    }

    /**
     * Implements "No Label" relative to current valid IDs, so stale legacy
     * metadata never hides a post. Runs on the already capability-scoped main query.
     *
     * @param string   $where SQL WHERE fragment.
     * @param WP_Query $query Query object.
     * @return string
     */
    public function filter_posts_where_no_label( $where, $query ) {
        if ( ! is_admin() || ! $query->is_main_query() || ! $query->get( 'redshape_easylabels_no_label' ) ) {
            return $where;
        }

        global $wpdb;
        $post_type = $query->get( 'post_type' );
        $post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
        $valid_ids = array_keys( Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type ) );
        if ( empty( $valid_ids ) ) {
            return $where;
        }

        $not_exists = $this->get_assignment_exists_sql( 'rel_no_label', $valid_ids, true );

        $or_labels = $query->get( 'redshape_easylabels_or_labels' );
        if ( is_array( $or_labels ) && ! empty( $or_labels ) ) {
            $has_selected = $this->get_assignment_exists_sql( 'rel_selected_label', $or_labels, false );
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Both fragments were produced by wpdb::prepare().
            return $where . " AND (($not_exists) OR ($has_selected))";
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fragment was produced by wpdb::prepare().
        return $where . " AND ($not_exists)";
    }

    /**
     * Returns a prepared EXISTS/NOT EXISTS assignment predicate, including both
     * flat and serialized legacy formats while migration is pending.
     *
     * @param string $alias      Safe internal SQL alias.
     * @param array  $label_ids  Valid label identifiers.
     * @param bool   $negate     Build NOT EXISTS when true.
     * @return string
     */
    private function get_assignment_exists_sql( $alias, array $label_ids, $negate ) {
        global $wpdb;

        $alias        = preg_replace( '/[^a-z0-9_]/i', '', $alias );
        $placeholders = implode( ',', array_fill( 0, count( $label_ids ), '%s' ) );
        $predicate    = "$alias.meta_key = %s AND $alias.meta_value IN ($placeholders)";
        $parameters   = array_merge( array( REDSHAPE_EASYLABELS_LABEL_META_KEY ), $label_ids );

        if ( Redshape_Easylabels_Helpers::is_storage_migration_pending() ) {
            $not_migrated = "NOT EXISTS (
                SELECT 1 FROM {$wpdb->postmeta} rel_migrated
                WHERE rel_migrated.post_id = {$wpdb->posts}.ID
                AND rel_migrated.meta_key = %s
                AND rel_migrated.meta_value = %s
            )";
            $serialized_like = array();
            $serialized_args = array();
            foreach ( $label_ids as $label_id ) {
                $token             = 's:' . strlen( $label_id ) . ':"' . $label_id . '";';
                $serialized_like[] = "$alias.meta_value LIKE %s";
                $serialized_args[] = '%' . $wpdb->esc_like( $token ) . '%';
            }

            $predicate = "(
                ($predicate)
                OR (
                    $alias.meta_key = %s
                    AND $not_migrated
                    AND $alias.meta_value IN ($placeholders)
                )
                OR (
                    $alias.meta_key = %s
                    AND $not_migrated
                    AND (" . implode( ' OR ', $serialized_like ) . ")
                )
            )";
            $parameters = array_merge(
                $parameters,
                array( '_content_label', REDSHAPE_EASYLABELS_MIGRATED_META_KEY, Redshape_Easylabels_Helpers::STORAGE_SCHEMA_VERSION ),
                $label_ids,
                array( '_content_labels', REDSHAPE_EASYLABELS_MIGRATED_META_KEY, Redshape_Easylabels_Helpers::STORAGE_SCHEMA_VERSION ),
                $serialized_args
            );
        }

		$operator = $negate ? 'NOT EXISTS' : 'EXISTS';
		/* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Operator/alias are allowlisted or sanitized above; all data still uses placeholders. */
		return $wpdb->prepare(
			"$operator (SELECT 1 FROM {$wpdb->postmeta} $alias WHERE $alias.post_id = {$wpdb->posts}.ID AND $predicate)",
			$parameters
		);
		/* phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare */
    }

    /**
     * Builds a meta-query clause with a temporary legacy fallback. Once a post
     * is written in the new format, its marker suppresses the legacy value.
     *
     * @param string $label_id Label identifier.
     * @return array
     */
    private function get_label_meta_query_clause( $label_id ) {
        $current = array(
            'key'     => REDSHAPE_EASYLABELS_LABEL_META_KEY,
            'value'   => $label_id,
            'compare' => '=',
        );
        if ( ! Redshape_Easylabels_Helpers::is_storage_migration_pending() ) {
            return $current;
        }

        return array(
            'relation' => 'OR',
            $current,
            array(
                'relation' => 'AND',
                array(
                    'key'     => '_content_label',
                    'value'   => $label_id,
                    'compare' => '=',
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key'     => REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                        'compare' => 'NOT EXISTS',
                    ),
                    array(
                        'key'     => REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                        'value'   => Redshape_Easylabels_Helpers::STORAGE_SCHEMA_VERSION,
                        'compare' => '!=',
                    ),
                ),
            ),
            array(
                'relation' => 'AND',
                array(
                    'key'     => '_content_labels',
                    'value'   => 's:' . strlen( $label_id ) . ':"' . $label_id . '";',
                    'compare' => 'LIKE',
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key'     => REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                        'compare' => 'NOT EXISTS',
                    ),
                    array(
                        'key'     => REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                        'value'   => Redshape_Easylabels_Helpers::STORAGE_SCHEMA_VERSION,
                        'compare' => '!=',
                    ),
                ),
            ),
        );
    }

    // -----------------------------------------------------------------------
    // Filter bar rendering
    // -----------------------------------------------------------------------

    /**
     * Renders the quick-filter bar HTML (echoes it directly).
     *
     * @param string $post_type  Post type slug (falls back to global $typenow).
     */
    public function add_quick_filter_bar( $post_type = '' ) {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return;
        }

        global $typenow;
        $current_post_type = ! empty( $post_type ) ? $post_type : $typenow;
        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $current_post_type ) ) {
            return;
        }

        $labels = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $current_post_type );

        // URL query params — nonce not applicable on GET list-table filter links.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $current_filter = isset( $_GET['content_label_filter'] )
            ? sanitize_text_field( wp_unslash( $_GET['content_label_filter'] ) )
            : '';
        $current_filter_relation = isset( $_GET['content_label_relation'] )
            ? strtolower( sanitize_text_field( wp_unslash( $_GET['content_label_relation'] ) ) )
            : 'and';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        if ( ! in_array( $current_filter_relation, array( 'and', 'or' ), true ) ) {
            $current_filter_relation = 'and';
        }

        $base_url = remove_query_arg( array( 'content_label_filter', 'content_label_relation' ) );

        $post_type_for_query = get_current_screen()->post_type;
        $no_label_count      = Redshape_Easylabels_Helpers::get_no_label_count( $post_type_for_query );
        $total_posts_count   = Redshape_Easylabels_Helpers::get_total_accessible_posts_count( $post_type_for_query );

        $quick_filter_html  = '<div class="content-labels-quick-filter-bar">';
        $quick_filter_html .= '<div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">';
        $quick_filter_html .= '<span style="font-weight: 600; color: #555; margin-right: 8px;">' . esc_html( redshape_easylabels_cl__( 'Quick filter' ) ) . ':</span>';

        $saved_order   = get_option( 'redshape_easylabels_filter_order_' . $current_post_type, array() );
        $options       = get_option( 'redshape_easylabels_options', array() );
        $default_label_settings = isset( $options['default_label_settings'] ) ? $options['default_label_settings'] : array(
            'all'  => array( 'enabled' => true, 'name' => redshape_easylabels_cl__( 'All' ),      'color' => '#2271b1', 'border_style' => 'none', 'border_color' => '#2271b1' ),
            'none' => array( 'enabled' => true, 'name' => redshape_easylabels_cl__( 'No Label' ), 'color' => '#646970', 'border_style' => 'none', 'border_color' => '#646970' ),
        );

        // Backward-compat: ensure border fields exist
        foreach ( array( 'all', 'none' ) as $key ) {
            if ( ! isset( $default_label_settings[ $key ]['border_color'] ) ) {
                $default_label_settings[ $key ]['border_color'] = $key === 'all' ? '#2271b1' : '#646970';
            }
            if ( ! isset( $default_label_settings[ $key ]['border_style'] ) ) {
                if ( $key === 'none' && ! empty( $default_label_settings['none']['dashed_border'] ) ) {
                    $default_label_settings['none']['border_style'] = 'dashed';
                } else {
                    $default_label_settings[ $key ]['border_style'] = 'none';
                }
            }
        }

        // --- "All" badge ---
        $all_class        = empty( $current_filter ) ? 'current' : '';
        $all_name         = isset( $default_label_settings['all']['name'] )         ? $default_label_settings['all']['name']         : redshape_easylabels_cl__( 'All' );
        $all_color        = isset( $default_label_settings['all']['color'] )        ? $default_label_settings['all']['color']        : '#2271b1';
        $all_enabled      = isset( $default_label_settings['all']['enabled'] )      ? $default_label_settings['all']['enabled']      : true;
        $all_border_style = isset( $default_label_settings['all']['border_style'] ) ? $default_label_settings['all']['border_style'] : 'none';
        $all_border_color = isset( $default_label_settings['all']['border_color'] ) ? $default_label_settings['all']['border_color'] : '#2271b1';

        $all_border_radius = isset( $default_label_settings['all']['border_radius'] ) ? intval( $default_label_settings['all']['border_radius'] ) : 0;
        $all_badge_html = '';
        if ( $all_enabled ) {
            $all_border_css = $all_border_style === 'none'
                ? ' border: none;'
                : ' border: 2px ' . esc_attr( $all_border_style ) . ' ' . esc_attr( $all_border_color ) . ';';

            $all_badge_html = '<button type="button" class="filter-badge filter-badge-fixed ' . $all_class . '" aria-pressed="' . ( $all_class === 'current' ? 'true' : 'false' ) . '" data-label-id="" data-filter-url="' . esc_url( $base_url ) . '" style="background-color: ' . esc_attr( $all_color ) . '; color: white; padding: 4px 12px; border-radius: ' . $all_border_radius . 'px; font-size: 11px; font-weight: 500; cursor: pointer; display: inline-block; transition: all 0.2s ease; position: relative;' . $all_border_css . '">';
            $all_badge_html .= esc_html( $all_name ) . ' (' . intval( $total_posts_count ) . ')';
            if ( $all_class === 'current' ) {
                $all_badge_html .= '<span class="filter-checkmark" style="position: absolute; top: -4px; right: -4px; background: #46b450; color: white; width: 14px; height: 14px; border-radius: 50%; font-size: 10px; line-height: 14px; text-align: center; font-weight: bold; border: 1px solid white;">✓</span>';
            }
            $all_badge_html .= '</button>';
        }

        // --- "No Label" badge ---
        $no_label_class        = ( $current_filter === 'no_label' ) ? 'current' : '';
        $no_label_url          = add_query_arg( 'content_label_filter', 'no_label', $base_url );
        $no_label_name         = isset( $default_label_settings['none']['name'] )         ? $default_label_settings['none']['name']         : redshape_easylabels_cl__( 'No Label' );
        $no_label_color        = isset( $default_label_settings['none']['color'] )        ? $default_label_settings['none']['color']        : '#646970';
        $no_label_enabled      = isset( $default_label_settings['none']['enabled'] )      ? $default_label_settings['none']['enabled']      : true;
        $no_label_border_style = isset( $default_label_settings['none']['border_style'] ) ? $default_label_settings['none']['border_style'] : 'none';
        $no_label_border_color = isset( $default_label_settings['none']['border_color'] ) ? $default_label_settings['none']['border_color'] : '#999999';

        $no_label_border_radius = isset( $default_label_settings['none']['border_radius'] ) ? intval( $default_label_settings['none']['border_radius'] ) : 0;
        $no_label_badge_html = '';
        if ( $no_label_enabled ) {
            $no_label_border_css = $no_label_border_style === 'none'
                ? ' border: none;'
                : ' border: 2px ' . esc_attr( $no_label_border_style ) . ' ' . esc_attr( $no_label_border_color ) . ';';

            $no_label_badge_html = '<button type="button" class="filter-badge filter-badge-fixed ' . $no_label_class . '" aria-pressed="' . ( $no_label_class === 'current' ? 'true' : 'false' ) . '" data-label-id="no_label" data-filter-url="' . esc_url( $no_label_url ) . '" style="background-color: ' . esc_attr( $no_label_color ) . '; color: white; padding: 4px 12px; border-radius: ' . $no_label_border_radius . 'px; font-size: 11px; font-weight: 500; cursor: pointer; display: inline-block; transition: all 0.2s ease; position: relative;' . $no_label_border_css . ( $no_label_class === 'current' ? ' transform: scale(1.05); box-shadow: 0 2px 4px rgba(0,0,0,0.2);' : '' ) . '">';
            $no_label_badge_html .= esc_html( $no_label_name ) . ' (' . intval( $no_label_count ) . ')';
            if ( $no_label_class === 'current' ) {
                $no_label_badge_html .= '<span class="filter-checkmark" style="position: absolute; top: -4px; right: -4px; background: #46b450; color: white; width: 14px; height: 14px; border-radius: 50%; font-size: 10px; line-height: 14px; text-align: center; font-weight: bold; border: 1px solid white;">✓</span>';
            }
            $no_label_badge_html .= '</button>';
        }

        $quick_filter_html .= $all_badge_html;

        if ( ! empty( $labels ) ) {
            $quick_filter_html .= '<span style="width: 1px; height: 16px; background-color: #ddd; margin: 0 4px;"></span>';
            $quick_filter_html .= '<div class="filter-mode-toggle" style="display: flex; align-items: center; gap: 6px; padding: 4px 10px; background: #f0f0f1; border-radius: 12px; font-size: 11px;">';
            $quick_filter_html .= '<span style="color: #666; font-weight: 500;">' . esc_html( redshape_easylabels_cl__( 'Multi' ) ) . ':</span>';
            $quick_filter_html .= '<label class="filter-mode-switch" style="position: relative; display: inline-block; width: 36px; height: 18px; margin: 0; cursor: pointer;">';
            $quick_filter_html .= '<input type="checkbox" id="filter-mode-checkbox" style="opacity: 0; width: 0; height: 0;">';
            $quick_filter_html .= '<span class="filter-mode-slider" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; border-radius: 18px; transition: .3s;"></span>';
            $quick_filter_html .= '</label></div>';
            $quick_filter_html .= '<div class="filter-relation-toggle" id="filter-relation-toggle" data-default-relation="' . esc_attr( $current_filter_relation ) . '">';
            $quick_filter_html .= '<button type="button" class="relation-btn relation-btn-and" data-relation="and">AND</button>';
            $quick_filter_html .= '<button type="button" class="relation-btn relation-btn-or" data-relation="or">OR</button>';
            $quick_filter_html .= '</div>';
            $quick_filter_html .= '<span style="width: 1px; height: 16px; background-color: #ddd; margin: 0 4px;"></span>';
        }

        $quick_filter_html .= '<div class="filters-sortable-container" style="display: flex; gap: 8px; flex-wrap: wrap;">';

        if ( empty( $labels ) ) {
            $quick_filter_html .= '</div>';
            $quick_filter_html .= $no_label_badge_html;
            $quick_filter_html .= '<span style="color: #666; font-size: 11px; font-style: italic; margin-left: 8px;">';
            $quick_filter_html .= esc_html( redshape_easylabels_cl__( 'No labels available for this content type' ) );
            $quick_filter_html .= '</span></div></div>';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $quick_filter_html;
            return;
        }

        // Re-order labels according to saved order
        $ordered_labels = array();
        foreach ( $saved_order as $label_id ) {
            if ( isset( $labels[ $label_id ] ) ) {
                $ordered_labels[ $label_id ] = $labels[ $label_id ];
            }
        }
        foreach ( $labels as $key => $label ) {
            if ( ! isset( $ordered_labels[ $key ] ) ) {
                $ordered_labels[ $key ] = $label;
            }
        }
        $labels = $ordered_labels;

        $label_counts = Redshape_Easylabels_Helpers::get_label_counts_for_post_type( $post_type_for_query );

        // Build badge HTML per label
        $all_filter_badges = array();
        foreach ( $labels as $key => $label ) {
            $count    = isset( $label_counts[ $key ] ) ? $label_counts[ $key ] : 0;
            $is_active  = ( $current_filter === $key );
            $filter_url = add_query_arg( 'content_label_filter', $key, $base_url );
            $active_class = $is_active ? 'current' : '';

            if ( ! empty( $label['show_fraction'] ) ) {
                $count_display = '(' . $count . '/' . $total_posts_count;
            } else {
                $count_display = '(' . $count;
            }
            if ( ! empty( $label['show_percentage'] ) && $total_posts_count > 0 ) {
                $percentage     = ( $count / $total_posts_count ) * 100;
                $count_display .= ' - ' . number_format( $percentage, 2, ',', '.' ) . '%';
            }
            $count_display .= ')';

            $label_text_color         = ! empty( $label['text_color'] )          ? $label['text_color']          : '#ffffff';
            $label_border_radius      = isset( $label['border_radius'] )          ? intval( $label['border_radius'] ) : 0;
            $label_border_style       = isset( $label['border_style'] )           ? $label['border_style']        : 'none';
            $label_border_color       = isset( $label['border_color'] )           ? $label['border_color']        : $label['color'];
            $label_blink              = ! empty( $label['blink'] );
            $label_blink_color2       = ! empty( $label['blink_color2'] )         ? $label['blink_color2']        : '#ffffff';
            $label_blink_text2        = ! empty( $label['blink_text_color2'] )    ? $label['blink_text_color2']   : '#000000';
            $label_blink_dur          = isset( $label['blink_duration'] )         ? intval( $label['blink_duration'] ) : 1000;
            $label_blink_border_color2 = isset( $label['blink_border_color2'] )   ? $label['blink_border_color2'] : $label_border_color;
            $label_border_css = ( $label_border_style === 'none' )
                ? 'border: none;'
                : 'border: 2px ' . esc_attr( $label_border_style ) . ' ' . esc_attr( $label_border_color ) . ';';
            $label_blink_class   = $label_blink ? ' label-blink' : '';
            $label_blink_css     = $label_blink
                ? ' --blink-color1:' . esc_attr( $label['color'] ) . '; --blink-color2:' . esc_attr( $label_blink_color2 ) . '; --blink-text-color1:' . esc_attr( $label_text_color ) . '; --blink-text-color2:' . esc_attr( $label_blink_text2 ) . '; --blink-border-color1:' . esc_attr( $label_border_color ) . '; --blink-border-color2:' . esc_attr( $label_blink_border_color2 ) . '; --blink-duration:' . esc_attr( $label_blink_dur ) . 'ms;'
                : '';

            $badge_html  = '<button type="button" class="filter-badge ' . $active_class . $label_blink_class . '" aria-pressed="' . ( $is_active ? 'true' : 'false' ) . '" data-label-id="' . esc_attr( $key ) . '" data-filter-url="' . esc_url( $filter_url ) . '" style="background-color: ' . esc_attr( $label['color'] ) . '; color: ' . esc_attr( $label_text_color ) . '; padding: 4px 12px; border-radius: ' . $label_border_radius . 'px; font-size: 11px; font-weight: 500; cursor: grab; display: inline-block; transition: all 0.2s ease; position: relative; ' . $label_border_css . ( $is_active ? ' transform: scale(1.05); box-shadow: 0 2px 4px rgba(0,0,0,0.2);' : '' ) . $label_blink_css . '">';
            $badge_html .= esc_html( $label['name'] ) . ' ' . $count_display;
            if ( $is_active ) {
                $badge_html .= '<span class="filter-checkmark" style="position: absolute; top: -4px; right: -4px; background: #46b450; color: white; width: 14px; height: 14px; border-radius: 50%; font-size: 10px; line-height: 14px; text-align: center; font-weight: bold; border: 1px solid white;">✓</span>';
            }
            $badge_html .= '</button>';

            $all_filter_badges[ $key ] = $badge_html;
        }

        // Apply saved order (excluding _all and no_label which are fixed)
        $saved_order_filtered = array_filter( $saved_order, function( $id ) {
            return $id !== '_all' && $id !== 'no_label';
        } );

        if ( ! empty( $saved_order_filtered ) ) {
            foreach ( $saved_order_filtered as $filter_id ) {
                if ( isset( $all_filter_badges[ $filter_id ] ) ) {
                    $quick_filter_html .= $all_filter_badges[ $filter_id ];
                    unset( $all_filter_badges[ $filter_id ] );
                }
            }
            foreach ( $all_filter_badges as $badge_html ) {
                $quick_filter_html .= $badge_html;
            }
        } else {
            foreach ( $all_filter_badges as $badge_html ) {
                $quick_filter_html .= $badge_html;
            }
        }

        $quick_filter_html .= '</div>';

        if ( ! empty( $labels ) ) {
            $quick_filter_html .= '<span style="width: 1px; height: 16px; background-color: #ddd; margin: 0 4px;"></span>';
        }

        $quick_filter_html .= $no_label_badge_html;
        $quick_filter_html .= '</div></div>';

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $quick_filter_html;
    }

    /**
     * Renders the quick filter directly inside WordPress's top list-table nav.
     * This keeps it in its final position before the page is first painted.
     *
     * @param string $which The list-table navigation location.
     * @return void
     */
    public function render_quick_filter_in_tablenav( $which ) {
        if ( 'top' !== $which ) {
            return;
        }

        global $typenow;
        $this->add_quick_filter_bar( $typenow );
    }

    /**
     * Adds a narrowly scoped body class for the server-rendered list-table bar.
     *
     * @param string $classes Existing admin body classes.
     * @return string
     */
    public function add_quick_filter_body_class( $classes ) {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if (
            ! $screen ||
            'edit' !== $screen->base ||
            ! Redshape_Easylabels_Helpers::can_user_view_labels() ||
            ! Redshape_Easylabels_Helpers::is_post_type_enabled( $screen->post_type )
        ) {
            return $classes;
        }

        return trim( $classes . ' redshape-easylabels-quick-filter-screen' );
    }
}
