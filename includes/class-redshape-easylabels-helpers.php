<?php
/**
 * Shared data-access and capability helpers.
 *
 * All methods are static so that every domain class can call
 * Redshape_Easylabels_Helpers::method() without needing an instance.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Helpers {

    /** Storage/integrity schema revisions, independent from plugin releases. */
    const STORAGE_SCHEMA_VERSION  = '2';
    const DATA_SCHEMA_VERSION     = '2';
    const TAXONOMY_SCHEMA_VERSION = '2';

    /** @var array<string,mixed> Request-local cache of aggregate counts. */
    private static $aggregate_cache = array();

    /** @var array<string,array<int,array>> Request-local cache of post/label maps. */
    private static $post_label_maps = array();

    /** @var array<string,int> Re-entrant MySQL advisory locks held by this request. */
    private static $post_write_locks = array();

    /** @var array<string,array{token:string,depth:int,value:string}> Re-entrant global option locks. */
    private static $reconciliation_locks = array();

    /**
     * Set to true before any wp_set_object_terms / wp_remove_object_terms call
     * triggered by the plugin itself, to prevent the set_object_terms hook from
     * re-entering the sync logic and creating an infinite loop.
     *
     * @var int
     */
    public static $syncing_taxonomy = 0;

    // ---------------------------------------------------------------------------
    // Options / settings accessors
    // ---------------------------------------------------------------------------

    public static function get_labels() {
        $options = get_option( 'redshape_easylabels_options', array() );
        // Migrate old 'labels' key → 'default_labels' (legacy data from earlier versions).
        if ( ! isset( $options['default_labels'] ) && isset( $options['labels'] ) ) {
            return is_array( $options['labels'] ) ? $options['labels'] : array();
        }
        return isset( $options['default_labels'] ) && is_array( $options['default_labels'] )
            ? $options['default_labels']
            : array();
    }

    public static function get_settings() {
        $options = get_option( 'redshape_easylabels_options', array() );

        $default_settings = array(
            'menu_roles'         => array(),
            'labels_roles'       => array( 'administrator' ),
            'notes_roles'        => array( 'administrator' ),
            'enabled_post_types' => array( 'post', 'page' ),
        );

        return isset( $options['role_settings'] ) && is_array( $options['role_settings'] )
            ? array_merge( $default_settings, $options['role_settings'] )
            : $default_settings;
    }

    public static function get_display_mode() {
        $options = get_option( 'redshape_easylabels_options', array() );
        return isset( $options['display_mode'] ) ? $options['display_mode'] : 'inline';
    }

    public static function get_inline_style() {
        $options = get_option( 'redshape_easylabels_options', array() );
        return isset( $options['inline_style'] ) ? $options['inline_style'] : 'complete';
    }

    public static function get_column_style() {
        $options = get_option( 'redshape_easylabels_options', array() );
        return isset( $options['column_style'] ) ? $options['column_style'] : 'complete';
    }

    public static function get_default_label_settings() {
        $options  = get_option( 'redshape_easylabels_options', array() );
        $defaults = array(
            'all'  => array(
                'enabled'      => true,
                'name'         => 'All',
                'color'        => '#2271b1',
                'border_style' => 'none',
                'border_color' => '#2271b1',
            ),
            'none' => array(
                'enabled'      => true,
                'name'         => 'No Label',
                'color'        => '#646970',
                'border_style' => 'none',
                'border_color' => '#646970',
            ),
        );
        return isset( $options['default_label_settings'] )
            ? array_merge( $defaults, $options['default_label_settings'] )
            : $defaults;
    }

    // ---------------------------------------------------------------------------
    // Capability checks
    // ---------------------------------------------------------------------------

    public static function can_user_view_menu() {
        if ( ! is_user_logged_in() ) {
            return false;
        }
        $settings = self::get_settings();
        $user     = wp_get_current_user();

        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }
        $allowed_roles = isset( $settings['menu_roles'] ) && is_array( $settings['menu_roles'] )
            ? $settings['menu_roles']
            : array();
        foreach ( $user->roles as $role ) {
            if ( in_array( $role, $allowed_roles, true ) ) {
                return true;
            }
        }
        return false;
    }

    public static function can_user_view_labels() {
        if ( ! is_user_logged_in() ) {
            return false;
        }
        $settings = self::get_settings();
        $user     = wp_get_current_user();

        // Capability checks also cover super administrators and custom admin roles.
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }
        $allowed_roles = isset( $settings['labels_roles'] ) && is_array( $settings['labels_roles'] )
            ? $settings['labels_roles']
            : array();
        foreach ( $user->roles as $role ) {
            if ( in_array( $role, $allowed_roles, true ) ) {
                return true;
            }
        }
        return false;
    }

    public static function can_user_view_notes() {
        if ( ! is_user_logged_in() ) {
            return false;
        }
        $settings = self::get_settings();
        $user     = wp_get_current_user();

        // Capability checks also cover super administrators and custom admin roles.
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }
        $allowed_roles = isset( $settings['notes_roles'] ) && is_array( $settings['notes_roles'] )
            ? $settings['notes_roles']
            : array();
        foreach ( $user->roles as $role ) {
            if ( in_array( $role, $allowed_roles, true ) ) {
                return true;
            }
        }
        return false;
    }

    public static function can_user_view_columns() {
        return self::can_user_view_labels() || self::can_user_view_notes();
    }

    public static function can_user_view_metabox() {
        return self::can_user_view_labels() || self::can_user_view_notes();
    }

    /**
     * Creating a label changes global plugin configuration. Keep that operation
     * separate from assigning existing labels to content.
     *
     * @return bool
     */
    public static function can_user_create_labels() {
        return current_user_can( 'manage_options' ) || self::can_user_view_menu();
    }

    // ---------------------------------------------------------------------------
    // Post-type helpers
    // ---------------------------------------------------------------------------

    public static function is_post_type_enabled( $post_type ) {
        $settings            = self::get_settings();
        $enabled_post_types  = isset( $settings['enabled_post_types'] ) ? $settings['enabled_post_types'] : array( 'post', 'page' );
        return is_string( $post_type )
            && post_type_exists( $post_type )
            && is_array( $enabled_post_types )
            && in_array( $post_type, $enabled_post_types, true );
    }

    /**
     * Generates an immutable, globally unique label identifier. Unicode-only
     * names receive a deterministic hash fallback instead of an empty key.
     *
     * @param string $name         Human-readable label name.
     * @param string $namespace    `label` or `taxonomy`.
     * @param array  $reserved_ids Extra identifiers that must not be reused.
     * @return string
     */
    public static function generate_label_id( $name, $namespace = 'label', array $reserved_ids = array() ) {
        $namespace = $namespace === 'taxonomy' ? 'taxonomy' : 'label';
        $slug      = str_replace( '-', '_', sanitize_title( $name ) );
        $slug      = sanitize_key( $slug );

        if ( $slug === '' ) {
            $slug = substr( md5( wp_strip_all_tags( (string) $name ) ), 0, 12 );
        }

        $base     = $namespace . '_' . $slug;
        $existing = array_fill_keys(
            array_merge(
                array_keys( self::get_labels() ),
                array_keys( self::get_taxonomy_labels() ),
                self::get_reserved_label_ids(),
                array_map( 'strval', $reserved_ids )
            ),
            true
        );
        $candidate = $base;
        $counter   = 2;
        while ( isset( $existing[ $candidate ] ) ) {
            $candidate = $base . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }

    /** IDs reserved by filters, form sentinels and compatibility code. */
    public static function get_reserved_label_ids() {
        return array( '0', '_all', 'no_label', '__no_label__' );
    }

    /** @return bool */
    public static function is_reserved_label_id( $label_id ) {
        return in_array( sanitize_key( (string) $label_id ), self::get_reserved_label_ids(), true );
    }

    public static function is_label_enabled_for_post_type( $label_id, $post_type ) {
        $labels = self::get_labels();

        if ( ! isset( $labels[ $label_id ] ) ) {
            return false;
        }

        $label = $labels[ $label_id ];

        if ( ! isset( $label['post_types'] ) || empty( $label['post_types'] ) ) {
            return true; // backward-compat: no restriction = all types
        }

        return in_array( $post_type, $label['post_types'], true );
    }

    public static function get_labels_for_post_type( $post_type ) {
        $all_labels     = self::get_labels();
        $filtered       = array();

        foreach ( $all_labels as $label_id => $label ) {
            if ( self::is_label_enabled_for_post_type( $label_id, $post_type ) ) {
                $filtered[ $label_id ] = $label;
            }
        }

        return $filtered;
    }

    // ---------------------------------------------------------------------------
    // Taxonomy-label accessors and sync helpers
    // ---------------------------------------------------------------------------

    /**
     * Returns all taxonomy label configurations from options.
     *
     * @return array<string, array>
     */
    public static function get_taxonomy_labels() {
        $options = get_option( 'redshape_easylabels_options', array() );
        return isset( $options['taxonomy_labels'] ) && is_array( $options['taxonomy_labels'] )
            ? $options['taxonomy_labels']
            : array();
    }

    /**
     * Returns taxonomy labels filtered to those configured for a specific post type.
     *
     * @param  string $post_type
     * @return array<string, array>
     */
    public static function get_taxonomy_labels_for_post_type( $post_type ) {
        return array_filter(
            self::get_taxonomy_labels(),
            function ( $tl ) use ( $post_type ) {
                return isset( $tl['post_type'] ) && $tl['post_type'] === $post_type;
            }
        );
    }

    /**
     * Returns taxonomy labels for a specific post type + taxonomy combination.
     *
     * @param  string $post_type
     * @param  string $taxonomy
     * @return array<string, array>
     */
    public static function get_taxonomy_labels_for_post_type_and_taxonomy( $post_type, $taxonomy ) {
        return array_filter(
            self::get_taxonomy_labels_for_post_type( $post_type ),
            function ( $tl ) use ( $taxonomy ) {
                return isset( $tl['taxonomy'] ) && $tl['taxonomy'] === $taxonomy;
            }
        );
    }

    /**
     * Returns the taxonomy label config for a given label ID, or null if it is
     * not a taxonomy label.
     *
     * @param  string $label_id
     * @return array|null
     */
    public static function get_taxonomy_label_config( $label_id ) {
        $all = self::get_taxonomy_labels();
        return isset( $all[ $label_id ] ) ? $all[ $label_id ] : null;
    }

    /**
     * Returns all available labels (regular + taxonomy) for a given post type.
     * Used for validation in AJAX handlers so taxonomy labels are accepted.
     *
     * @param  string $post_type
     * @return array<string, array>
     */
    public static function get_all_labels_for_post_type( $post_type ) {
        // The settings validator prevents collisions. The union operator also
        // avoids silently overwriting a regular label on legacy installations.
        return self::get_labels_for_post_type( $post_type )
            + self::get_taxonomy_labels_for_post_type( $post_type );
    }

    /**
     * Checks that a label exists and is available for a post type.
     *
     * @param string $label_id  Label identifier.
     * @param string $post_type Post type slug.
     * @return bool
     */
    public static function is_valid_label_for_post_type( $label_id, $post_type ) {
        $labels = self::get_all_labels_for_post_type( $post_type );
        return is_string( $label_id ) && $label_id !== '' && isset( $labels[ $label_id ] );
    }

    /**
     * Validates that a taxonomy-label mapping still points to a real term and
     * a taxonomy registered for the target post type.
     *
     * @param array  $config    Taxonomy-label configuration.
     * @param string $post_type Post type slug.
     * @return bool
     */
    public static function is_valid_taxonomy_label_config( $config, $post_type ) {
        if (
            ! is_array( $config )
            || empty( $config['taxonomy'] )
            || empty( $config['term_id'] )
            || empty( $config['post_type'] )
            || sanitize_key( $config['post_type'] ) !== sanitize_key( $post_type )
        ) {
            return false;
        }

        $taxonomy = sanitize_key( $config['taxonomy'] );
        $term_id  = absint( $config['term_id'] );
        if ( ! taxonomy_exists( $taxonomy ) || ! is_object_in_taxonomy( $post_type, $taxonomy ) ) {
            return false;
        }

        return (bool) term_exists( $term_id, $taxonomy );
    }

    /**
     * Checks the taxonomy-specific capability needed to change a mapped term.
     *
     * @param string $label_id Taxonomy label identifier.
     * @param string $post_type Post type slug.
     * @return bool
     */
    public static function current_user_can_assign_taxonomy_label( $label_id, $post_type ) {
        $config = self::get_taxonomy_label_config( $label_id );
        if ( ! $config ) {
            return true;
        }
        if ( ! self::is_valid_taxonomy_label_config( $config, $post_type ) ) {
            return false;
        }

        $taxonomy = get_taxonomy( $config['taxonomy'] );
        return $taxonomy && current_user_can( $taxonomy->cap->assign_terms );
    }

    /**
     * Returns taxonomy labels grouped by taxonomy slug, ready for the dropdown
     * tab UI.  Each group has a human-readable `name` (from the taxonomy object)
     * and an `items` array keyed by label ID.
     *
     * @param  string $post_type
     * @return array  [ taxonomy_slug => [ 'name' => string, 'items' => [ label_id => config ] ] ]
     */
    public static function get_taxonomy_labels_grouped_by_taxonomy( $post_type ) {
        $tl_for_type = self::get_taxonomy_labels_for_post_type( $post_type );
        $groups      = array();

        foreach ( $tl_for_type as $label_id => $tl ) {
            if ( ! self::is_valid_taxonomy_label_config( $tl, $post_type ) ) {
                continue;
            }
            $tax_slug = isset( $tl['taxonomy'] ) ? $tl['taxonomy'] : '';
            if ( ! $tax_slug ) {
                continue;
            }
            if ( ! isset( $groups[ $tax_slug ] ) ) {
                $tax_obj = get_taxonomy( $tax_slug );
                $groups[ $tax_slug ] = array(
                    'name'  => $tax_obj ? $tax_obj->labels->name : $tax_slug,
                    'items' => array(),
                );
            }
            $groups[ $tax_slug ]['items'][ $label_id ] = $tl;
        }

        return $groups;
    }

    /**
     * Syncs WordPress taxonomy terms when labels are added or removed from a post.
     * Called from save_meta_box() and AJAX handlers to keep terms and labels in
     * lockstep.  Sets $syncing_taxonomy to prevent the set_object_terms hook from
     * re-entering the sync logic.
     *
     * @param int   $post_id
     * @param array $removed_label_ids  Label IDs that were removed.
     * @param array $added_label_ids    Label IDs that were added.
     */
    public static function sync_taxonomy_terms_from_label_diff( $post_id, array $removed_label_ids, array $added_label_ids ) {
        if ( empty( $removed_label_ids ) && empty( $added_label_ids ) ) {
            return true;
        }

        $post_id   = absint( $post_id );
        $post_type = get_post_type( $post_id );
        if ( ! $post_id || ! $post_type ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            return $configuration_lock;
        }
        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            $current  = self::get_post_label_ids( $post_id );
            $future   = array_values( array_unique( array_merge( array_diff( $current, $removed_label_ids ), $added_label_ids ) ) );
            $affected = array();

            foreach ( array_unique( array_merge( $removed_label_ids, $added_label_ids ) ) as $label_id ) {
                $mapping = self::get_taxonomy_label_config( $label_id );
                if ( ! $mapping || ! self::is_valid_taxonomy_label_config( $mapping, $post_type ) ) {
                    continue;
                }
                $key = sanitize_key( $mapping['taxonomy'] ) . ':' . absint( $mapping['term_id'] );
                $affected[ $key ] = array(
                    'taxonomy' => sanitize_key( $mapping['taxonomy'] ),
                    'term_id'   => absint( $mapping['term_id'] ),
                );
            }

            if ( empty( $affected ) ) {
                return true;
            }

            // Multiple labels may intentionally map to the same term. Work from
            // the desired final set so removing one alias keeps a shared term.
            foreach ( $affected as $key => $term ) {
                $affected[ $key ]['should_have'] = false;
                foreach ( $future as $label_id ) {
                    $mapping = self::get_taxonomy_label_config( $label_id );
                    if (
                        $mapping
                        && self::is_valid_taxonomy_label_config( $mapping, $post_type )
                        && sanitize_key( $mapping['taxonomy'] ) === $term['taxonomy']
                        && absint( $mapping['term_id'] ) === $term['term_id']
                    ) {
                        $affected[ $key ]['should_have'] = true;
                        break;
                    }
                }
            }

            self::$syncing_taxonomy++;
            $applied = array();
            $error   = null;
            try {
                foreach ( $affected as $term ) {
                    $had_term = has_term( $term['term_id'], $term['taxonomy'], $post_id );
                    if ( $had_term === (bool) $term['should_have'] ) {
                        continue;
                    }

                    $result = $term['should_have']
                        ? wp_set_object_terms( $post_id, $term['term_id'], $term['taxonomy'], true )
                        : wp_remove_object_terms( $post_id, $term['term_id'], $term['taxonomy'] );
                    if ( is_wp_error( $result ) || false === $result ) {
                        $error = is_wp_error( $result )
                            ? $result
                            : new WP_Error( 'taxonomy_write_failed', redshape_easylabels_cl__( 'Could not update taxonomy terms.' ) );
                        break;
                    }
                    $term['had_term'] = $had_term;
                    $applied[]        = $term;
                }

                // Restore every already-mutated relationship if a later
                // operation fails. A repair job covers a failed rollback.
                if ( is_wp_error( $error ) ) {
                    $rollback_failed = false;
                    foreach ( array_reverse( $applied ) as $term ) {
                        $rollback = $term['had_term']
                            ? wp_set_object_terms( $post_id, $term['term_id'], $term['taxonomy'], true )
                            : wp_remove_object_terms( $post_id, $term['term_id'], $term['taxonomy'] );
                        if ( is_wp_error( $rollback ) || false === $rollback ) {
                            $rollback_failed = true;
                        }
                    }
                    if ( $rollback_failed ) {
                        self::mark_taxonomy_reconciliation_needed( $post_type );
                    }
                }
            } finally {
                self::$syncing_taxonomy = max( 0, self::$syncing_taxonomy - 1 );
            }

            return is_wp_error( $error ) ? $error : true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /**
     * Loads valid labels for a known set of posts using WordPress' meta cache.
     *
     * @param int[]  $post_ids Post IDs.
     * @param string $post_type Post type slug.
     * @return array<int,array<int,array>>
     */
    public static function get_post_labels_for_posts( array $post_ids, $post_type ) {
        $post_ids = array_values( array_unique( array_filter( array_map( 'absint', $post_ids ) ) ) );
        if ( empty( $post_ids ) || ! self::is_post_type_enabled( $post_type ) || ! self::can_user_view_labels() ) {
            return array();
        }

        sort( $post_ids );
        $cache_key = $post_type . ':' . md5( implode( ',', $post_ids ) );
        if ( isset( self::$post_label_maps[ $cache_key ] ) ) {
            return self::$post_label_maps[ $cache_key ];
        }

        $labels_data = self::get_all_labels_for_post_type( $post_type );
        update_meta_cache( 'post', $post_ids );

        $post_labels = array();
        foreach ( $post_ids as $post_id ) {
            if ( ! current_user_can( 'edit_post', $post_id ) ) {
                continue;
            }
            foreach ( self::get_post_label_ids( $post_id ) as $label_id ) {
                if ( isset( $labels_data[ $label_id ] ) ) {
                    $post_labels[ $post_id ][] = array(
                        'id'    => $label_id,
                        'name'  => isset( $labels_data[ $label_id ]['name'] ) ? (string) $labels_data[ $label_id ]['name'] : $label_id,
                        'color' => isset( $labels_data[ $label_id ]['color'] ) ? $labels_data[ $label_id ]['color'] : '#007cba',
                    );
                }
            }
        }

        self::$post_label_maps[ $cache_key ] = $post_labels;
        return $post_labels;
    }

    /**
     * Calculates all counters with the object-level `edit_post` capability in
     * bounded batches, then caches the result per user and cache generation.
     * This remains correct with custom map_meta_cap/user_has_cap logic.
     *
     * @param string $post_type Post type slug.
     * @return array{counts:array<string,int>,total:int,no_label:int}
     */
    private static function get_accessible_label_aggregates( $post_type ) {
        global $wpdb;

        $post_type = sanitize_key( $post_type );
        $empty     = array( 'counts' => array(), 'total' => 0, 'no_label' => 0 );
        if ( ! self::can_user_view_labels() || ! self::is_post_type_enabled( $post_type ) ) {
            return $empty;
        }

        // Keep capability-sensitive aggregates request-local. Persistent caches
        // cannot observe arbitrary map_meta_cap/user_has_cap changes safely.
        $cache_key = 'aggregates_' . md5( get_current_user_id() . '|' . $post_type );
        if ( isset( self::$aggregate_cache[ $cache_key ] ) ) {
            return self::$aggregate_cache[ $cache_key ];
        }

        $statuses = array_keys( get_post_stati( array( 'show_in_admin_all_list' => true ), 'objects' ) );
        if ( empty( $statuses ) ) {
            self::$aggregate_cache[ $cache_key ] = $empty;
            return $empty;
        }

        $valid_ids          = array_fill_keys( array_keys( self::get_all_labels_for_post_type( $post_type ) ), true );
        $status_placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
        $aggregates         = $empty;
        $last_id            = 0;
        $limit              = 500;

		do {
			/* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The status placeholders are generated internally and receive one value each. */
			$query = $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_type = %s AND ID > %d AND post_status IN ($status_placeholders)
				 ORDER BY ID ASC LIMIT %d",
				array_merge( array( $post_type, $last_id ), $statuses, array( $limit ) )
			);
			/* phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber */
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
            $post_ids = array_map( 'absint', $wpdb->get_col( $query ) );
            if ( empty( $post_ids ) ) {
                break;
            }
            update_meta_cache( 'post', $post_ids );

            foreach ( $post_ids as $post_id ) {
                if ( ! current_user_can( 'edit_post', $post_id ) ) {
                    continue;
                }
                $aggregates['total']++;
                $assigned = array_values(
                    array_unique(
                        array_intersect( self::get_post_label_ids( $post_id ), array_keys( $valid_ids ) )
                    )
                );
                if ( empty( $assigned ) ) {
                    $aggregates['no_label']++;
                    continue;
                }
                foreach ( $assigned as $label_id ) {
                    if ( ! isset( $aggregates['counts'][ $label_id ] ) ) {
                        $aggregates['counts'][ $label_id ] = 0;
                    }
                    $aggregates['counts'][ $label_id ]++;
                }
            }

            $last_id = (int) end( $post_ids );
        } while ( count( $post_ids ) === $limit );

        self::$aggregate_cache[ $cache_key ] = $aggregates;
        return $aggregates;
    }

    /**
     * Returns capability-filtered counts for every valid label in a post type.
     *
     * @param string $post_type Post type slug.
     * @return array<string,int>
     */
    public static function get_label_counts_for_post_type( $post_type ) {
        $aggregates = self::get_accessible_label_aggregates( $post_type );
        return $aggregates['counts'];
    }

    /** @return int */
    public static function get_total_accessible_posts_count( $post_type ) {
        $aggregates = self::get_accessible_label_aggregates( $post_type );
        return (int) $aggregates['total'];
    }

    /** @return int */
    public static function get_no_label_count( $post_type ) {
        $aggregates = self::get_accessible_label_aggregates( $post_type );
        return (int) $aggregates['no_label'];
    }

    /**
     * Returns post→label mappings for the posts visible on the current edit-list page.
     * Scoped to the current page (respects paged and per-page screen option) to avoid
     * fetching tens of thousands of rows on large sites.
     *
     * @return array  Keyed by post_id, each value is array of {id, name, color}.
     */
    public static function get_all_post_labels() {
        global $wp_query;

        $screen = get_current_screen();
        if ( ! $screen || $screen->base !== 'edit' ) {
            return array();
        }

        if ( ! self::can_user_view_labels() ) {
            return array();
        }

        $post_type = $screen->post_type;

        if ( ! self::is_post_type_enabled( $post_type ) ) {
            return array();
        }

        $post_ids = array();
        if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
            foreach ( $wp_query->posts as $post ) {
                $post_ids[] = is_object( $post ) ? absint( $post->ID ) : absint( $post );
            }
        }

        if ( empty( $post_ids ) ) {
            return array();
        }
        return self::get_post_labels_for_posts( $post_ids, $post_type );
    }

    // ---------------------------------------------------------------------------
    // Post meta storage
    // ---------------------------------------------------------------------------

    /** @return bool Whether legacy rows may still need to be consulted. */
    public static function is_storage_migration_pending() {
        return get_option( 'redshape_easylabels_storage_upgraded' ) !== self::STORAGE_SCHEMA_VERSION;
    }

    /** @return string|WP_Error Advisory lock name on success. */
    private static function acquire_post_write_lock( $post_id ) {
        global $wpdb;

        $lock_name = 'rsel_' . md5( get_current_blog_id() . '|' . absint( $post_id ) );
        if ( isset( self::$post_write_locks[ $lock_name ] ) ) {
            self::$post_write_locks[ $lock_name ]++;
            return $lock_name;
        }

        // A zero-second advisory lock is atomic and never stalls the request.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $acquired = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_name ) );
        if ( 1 !== $acquired ) {
            return new WP_Error( 'post_write_busy', redshape_easylabels_cl__( 'This content item is being updated. Please retry.' ) );
        }
        self::$post_write_locks[ $lock_name ] = 1;
        return $lock_name;
    }

    /** Releases one level of a re-entrant post advisory lock. */
    private static function release_post_write_lock( $lock_name ) {
        global $wpdb;

        if ( ! isset( self::$post_write_locks[ $lock_name ] ) ) {
            return;
        }
        self::$post_write_locks[ $lock_name ]--;
        if ( self::$post_write_locks[ $lock_name ] > 0 ) {
            return;
        }
        unset( self::$post_write_locks[ $lock_name ] );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
    }

    /**
     * Reads only legacy IDs that match the current, valid configuration. Generic
     * `_content_*` rows cannot safely be claimed when their values are unknown.
     *
     * @param int $post_id Post ID.
     * @return array
     */
    private static function get_valid_legacy_post_label_ids( $post_id ) {
        $post_id   = absint( $post_id );
        $post_type = get_post_type( $post_id );
        if ( ! $post_id || ! $post_type ) {
            return array();
        }

        $candidates = get_post_meta( $post_id, '_content_label' );
        foreach ( get_post_meta( $post_id, '_content_labels' ) as $serialized ) {
            $serialized = maybe_unserialize( $serialized );
            if ( is_array( $serialized ) ) {
                $candidates = array_merge( $candidates, $serialized );
            }
        }

        $valid = array();
        foreach ( $candidates as $candidate ) {
            if ( ! is_scalar( $candidate ) ) {
                continue;
            }
            $candidate = sanitize_key( (string) $candidate );
            if ( self::is_valid_label_for_post_type( $candidate, $post_type ) ) {
                $valid[] = $candidate;
            }
        }
        return array_values( array_unique( $valid ) );
    }

    /**
     * Migrates all known legacy labels for one post before a write. The marker
     * prevents the resumable global scan from later resurrecting a removed ID.
     *
     * @param int $post_id Post ID.
     * @return true|WP_Error
     */
    public static function prepare_post_storage_for_write( $post_id ) {
        $post_id = absint( $post_id );
        if ( ! $post_id || ! self::is_storage_migration_pending() ) {
            return true;
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            return $configuration_lock;
        }
        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            if ( (string) get_post_meta( $post_id, REDSHAPE_EASYLABELS_MIGRATED_META_KEY, true ) === self::STORAGE_SCHEMA_VERSION ) {
                return true;
            }

            $current = get_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
            $current = is_array( $current ) ? array_map( 'strval', $current ) : array();
            $changed = false;
            foreach ( self::get_valid_legacy_post_label_ids( $post_id ) as $label_id ) {
                if ( ! in_array( $label_id, $current, true ) ) {
                    if ( false === add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id, false ) ) {
                        return new WP_Error( 'legacy_migration_failed', redshape_easylabels_cl__( 'Could not prepare label storage.' ) );
                    }
                    $current[] = $label_id;
                    $changed   = true;
                }
            }
            if (
                false === update_post_meta( $post_id, REDSHAPE_EASYLABELS_MIGRATED_META_KEY, self::STORAGE_SCHEMA_VERSION )
                && (string) get_post_meta( $post_id, REDSHAPE_EASYLABELS_MIGRATED_META_KEY, true ) !== self::STORAGE_SCHEMA_VERSION
            ) {
                return new WP_Error( 'migration_marker_failed', redshape_easylabels_cl__( 'Could not prepare label storage.' ) );
            }
            if ( $changed ) {
                Redshape_Easylabels_Cache::invalidate_all();
                self::clear_request_caches( get_post_type( $post_id ) );
            }
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /**
     * Returns all label IDs assigned to a post (one-row-per-label format).
     *
     * @param  int   $post_id
     * @return array
     */
    public static function get_post_label_ids( $post_id ) {
        $labels = get_post_meta( (int) $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
        $labels = is_array( $labels ) ? array_map( 'strval', $labels ) : array();
        if (
            self::is_storage_migration_pending()
            && (string) get_post_meta( (int) $post_id, REDSHAPE_EASYLABELS_MIGRATED_META_KEY, true ) !== self::STORAGE_SCHEMA_VERSION
        ) {
            $labels = array_merge( $labels, self::get_valid_legacy_post_label_ids( $post_id ) );
        }
        return array_values( array_unique( array_filter( $labels ) ) );
    }

    /** Returns a note with a safe, migration-only fallback to legacy storage. */
    public static function get_post_note( $post_id ) {
        $post_id = absint( $post_id );
        if ( metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY ) ) {
            return (string) get_post_meta( $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY, true );
        }
        if ( self::is_storage_migration_pending() ) {
            return sanitize_textarea_field( (string) get_post_meta( $post_id, '_content_note', true ) );
        }
        return '';
    }

    /**
     * Replaces all label IDs for a post while holding the post write lock.
     *
     * @param int   $post_id                    Post ID.
     * @param array $label_ids                  Requested label IDs.
     * @param bool  $sync_taxonomy              Whether mapped terms follow the diff.
     * @param bool  $check_taxonomy_capabilities Whether to enforce term capabilities.
     * @return true|WP_Error
     */
    public static function set_post_label_ids( $post_id, array $label_ids, $sync_taxonomy = false, $check_taxonomy_capabilities = false ) {
        $post_id   = absint( $post_id );
        $post_type = get_post_type( $post_id );
        if ( ! $post_id || ! $post_type ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            return $configuration_lock;
        }
        if ( ! self::is_post_type_enabled( $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }
        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            $migration = self::prepare_post_storage_for_write( $post_id );
            if ( is_wp_error( $migration ) ) {
                return $migration;
            }
            $recovered = self::recover_post_label_write( $post_id );
            if ( is_wp_error( $recovered ) ) {
                return $recovered;
            }

            $valid = array();
            foreach ( array_unique( array_map( 'strval', $label_ids ) ) as $label_id ) {
                $label_id = sanitize_key( $label_id );
                if ( self::is_valid_label_for_post_type( $label_id, $post_type ) ) {
                    $valid[] = $label_id;
                }
            }

            $old_labels = self::get_post_label_ids( $post_id );
            $removed    = array_values( array_diff( $old_labels, $valid ) );
            $added      = array_values( array_diff( $valid, $old_labels ) );

            if ( $old_labels === $valid ) {
                return true;
            }

            if ( $check_taxonomy_capabilities ) {
                foreach ( array_unique( array_merge( $removed, $added ) ) as $label_id ) {
                    if ( ! self::current_user_can_assign_taxonomy_label( $label_id, $post_type ) ) {
                        return new WP_Error( 'forbidden_term', redshape_easylabels_cl__( 'You cannot assign this taxonomy term.' ) );
                    }
                }
            }

            foreach ( $old_labels as $label_id ) {
                if ( ! self::is_valid_label_for_post_type( $label_id, $post_type ) && ! self::backup_orphaned_label( $post_id, $label_id ) ) {
                    return new WP_Error( 'orphan_backup_failed', redshape_easylabels_cl__( 'Could not preserve an obsolete label assignment.' ) );
                }
            }

            $recovery = array(
                'old_labels' => $old_labels,
                'new_labels' => $valid,
                'created'    => time(),
            );
            $recovery_written = update_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY, $recovery );
            if ( false === $recovery_written && get_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY, true ) !== $recovery ) {
                return new WP_Error( 'recovery_write_failed', redshape_easylabels_cl__( 'Could not prepare a recoverable label update.' ) );
            }

            if ( $sync_taxonomy ) {
                $sync_result = self::sync_taxonomy_terms_from_label_diff( $post_id, $removed, $added );
                if ( is_wp_error( $sync_result ) ) {
                    self::complete_post_label_write_recovery( $post_id, $old_labels );
                    return $sync_result;
                }
            }

            // Recreate rows in the requested order. Diff-only mutations cannot
            // represent a pure reorder because get_post_meta() follows meta_id order.
            $deleted = delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
            if ( ! empty( $old_labels ) && ! $deleted && ! empty( get_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY ) ) ) {
                if ( $sync_taxonomy ) {
                    $rollback = self::sync_taxonomy_terms_from_label_diff( $post_id, $added, $removed );
                    if ( is_wp_error( $rollback ) ) {
                        self::mark_taxonomy_reconciliation_needed( $post_type );
                    }
                }
                self::complete_post_label_write_recovery( $post_id, $old_labels );
                return new WP_Error( 'meta_write_failed', redshape_easylabels_cl__( 'Could not update labels.' ) );
            }

            $write_failed = false;
            foreach ( $valid as $label_id ) {
                if ( false === add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id, false ) ) {
                    $write_failed = true;
                    break;
                }
            }
            if ( $write_failed ) {
                delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
                $restore_failed = false;
                foreach ( $old_labels as $old_label_id ) {
                    if ( false === add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $old_label_id, false ) ) {
                        $restore_failed = true;
                    }
                }
                if ( $sync_taxonomy ) {
                    $rollback = self::sync_taxonomy_terms_from_label_diff( $post_id, $added, $removed );
                    if ( is_wp_error( $rollback ) ) {
                        $restore_failed = true;
                    }
                }
                if ( $restore_failed ) {
                    self::mark_taxonomy_reconciliation_needed( $post_type );
                } else {
                    self::complete_post_label_write_recovery( $post_id, $old_labels );
                }
                self::clear_request_caches( $post_type );
                return new WP_Error( 'meta_write_failed', redshape_easylabels_cl__( 'Could not update labels.' ) );
            }

            self::complete_post_label_write_recovery( $post_id, $valid );
            Redshape_Easylabels_Cache::invalidate_all();
            self::clear_request_caches( $post_type );
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /**
     * Assigns one validated label to a post.
     *
     * @return true|false|WP_Error True when changed, false when already assigned.
     */
    public static function assign_label_to_post( $post_id, $label_id, $check_capabilities = true ) {
        $post_id   = absint( $post_id );
        $label_id  = sanitize_key( $label_id );
        $post_type = get_post_type( $post_id );

        if ( ! $post_id || ! $post_type ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            return $configuration_lock;
        }
        if ( ! self::is_post_type_enabled( $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }
        if ( $check_capabilities && ( ! self::can_user_view_labels() || ! current_user_can( 'edit_post', $post_id ) ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'forbidden', redshape_easylabels_cl__( 'You do not have permission' ) );
        }
        if ( ! self::is_valid_label_for_post_type( $label_id, $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_label', redshape_easylabels_cl__( 'Invalid label.' ) );
        }
        if ( $check_capabilities && ! self::current_user_can_assign_taxonomy_label( $label_id, $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'forbidden_term', redshape_easylabels_cl__( 'You cannot assign this taxonomy term.' ) );
        }

        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            $migration = self::prepare_post_storage_for_write( $post_id );
            if ( is_wp_error( $migration ) ) {
                return $migration;
            }
            $recovered = self::recover_post_label_write( $post_id );
            if ( is_wp_error( $recovered ) ) {
                return $recovered;
            }
            $current = self::get_post_label_ids( $post_id );
            if ( in_array( $label_id, $current, true ) ) {
                return false;
            }

            $sync_result = self::sync_taxonomy_terms_from_label_diff( $post_id, array(), array( $label_id ) );
            if ( is_wp_error( $sync_result ) ) {
                return $sync_result;
            }
            if ( false === add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id, false ) ) {
                $rollback = self::sync_taxonomy_terms_from_label_diff( $post_id, array( $label_id ), array() );
                if ( is_wp_error( $rollback ) ) {
                    self::mark_taxonomy_reconciliation_needed( $post_type );
                }
                return new WP_Error( 'meta_write_failed', redshape_easylabels_cl__( 'Could not update labels.' ) );
            }
            Redshape_Easylabels_Cache::invalidate_label( $label_id );
            self::clear_request_caches( $post_type );
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /**
     * Removes one validated label from a post.
     *
     * @return true|false|WP_Error True when changed, false when already absent.
     */
    public static function remove_label_from_post( $post_id, $label_id, $check_capabilities = true ) {
        $post_id   = absint( $post_id );
        $label_id  = sanitize_key( $label_id );
        $post_type = get_post_type( $post_id );

        if ( ! $post_id || ! $post_type ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            return $configuration_lock;
        }
        if ( ! self::is_post_type_enabled( $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }
        if ( $check_capabilities && ( ! self::can_user_view_labels() || ! current_user_can( 'edit_post', $post_id ) ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'forbidden', redshape_easylabels_cl__( 'You do not have permission' ) );
        }
        if ( ! self::is_valid_label_for_post_type( $label_id, $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_label', redshape_easylabels_cl__( 'Invalid label.' ) );
        }
        if ( $check_capabilities && ! self::current_user_can_assign_taxonomy_label( $label_id, $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'forbidden_term', redshape_easylabels_cl__( 'You cannot assign this taxonomy term.' ) );
        }

        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            $migration = self::prepare_post_storage_for_write( $post_id );
            if ( is_wp_error( $migration ) ) {
                return $migration;
            }
            $recovered = self::recover_post_label_write( $post_id );
            if ( is_wp_error( $recovered ) ) {
                return $recovered;
            }
            $current = self::get_post_label_ids( $post_id );
            if ( ! in_array( $label_id, $current, true ) ) {
                return false;
            }

            $sync_result = self::sync_taxonomy_terms_from_label_diff( $post_id, array( $label_id ), array() );
            if ( is_wp_error( $sync_result ) ) {
                return $sync_result;
            }
            $deleted = delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id );
            if ( ! $deleted && in_array( $label_id, self::get_post_label_ids( $post_id ), true ) ) {
                $rollback = self::sync_taxonomy_terms_from_label_diff( $post_id, array(), array( $label_id ) );
                if ( is_wp_error( $rollback ) ) {
                    self::mark_taxonomy_reconciliation_needed( $post_type );
                }
                return new WP_Error( 'meta_write_failed', redshape_easylabels_cl__( 'Could not update labels.' ) );
            }
            Redshape_Easylabels_Cache::invalidate_label( $label_id );
            self::clear_request_caches( $post_type );
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /** Writes a note under the same per-post lock used by storage migration. */
    public static function set_post_note( $post_id, $note ) {
        $post_id = absint( $post_id );
        if ( ! $post_id || ! get_post_type( $post_id ) ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            return $lock_name;
        }
        try {
            $note    = sanitize_textarea_field( (string) $note );
            $updated = update_post_meta( $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY, $note );
            if ( false === $updated && (string) get_post_meta( $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY, true ) !== $note ) {
                return new WP_Error( 'note_write_failed', redshape_easylabels_cl__( 'Could not save note.' ) );
            }
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
        }
    }

    /** Returns the per-post-type retry marker used by taxonomy maintenance. */
    private static function get_taxonomy_retry_option_name( $post_type ) {
        return 'redshape_easylabels_taxonomy_retry_' . md5( sanitize_key( $post_type ) );
    }

    /** Persists a repair request without a read/modify/write queue race. */
    private static function mark_taxonomy_reconciliation_needed( $post_type ) {
        $post_type = sanitize_key( $post_type );
        if ( ! $post_type ) {
            return;
        }
        update_option( self::get_taxonomy_retry_option_name( $post_type ), $post_type, false );
        delete_option( 'redshape_easylabels_taxonomy_reconciled' );
    }

    /**
     * Mirrors one taxonomy's current relationships into label meta. This is the
     * sole entry point for the external `set_object_terms` hook, so the complete
     * read/diff/write sequence is serialized with ordinary label writes.
     *
     * @return true|WP_Error
     */
    public static function sync_taxonomy_labels_from_terms( $post_id, $taxonomy ) {
        $post_id   = absint( $post_id );
        $taxonomy  = sanitize_key( $taxonomy );
        $post_type = get_post_type( $post_id );
        if ( ! $post_id || ! $post_type ) {
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }

        $configuration_lock = self::acquire_reconciliation_lock();
        if ( is_wp_error( $configuration_lock ) ) {
            self::mark_taxonomy_reconciliation_needed( $post_type );
            return $configuration_lock;
        }
        if ( ! self::is_post_type_enabled( $post_type ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return new WP_Error( 'invalid_post', redshape_easylabels_cl__( 'Invalid content item.' ) );
        }
        $mappings = self::get_taxonomy_labels_for_post_type_and_taxonomy( $post_type, $taxonomy );
        if ( empty( $mappings ) ) {
            self::release_reconciliation_lock( $configuration_lock );
            return true;
        }

        $lock_name = self::acquire_post_write_lock( $post_id );
        if ( is_wp_error( $lock_name ) ) {
            self::mark_taxonomy_reconciliation_needed( $post_type );
            self::release_reconciliation_lock( $configuration_lock );
            return $lock_name;
        }

        try {
            $migration = self::prepare_post_storage_for_write( $post_id );
            if ( is_wp_error( $migration ) ) {
                self::mark_taxonomy_reconciliation_needed( $post_type );
                return $migration;
            }
            $recovered = self::recover_post_label_write( $post_id );
            if ( is_wp_error( $recovered ) ) {
                self::mark_taxonomy_reconciliation_needed( $post_type );
                return $recovered;
            }

            // set_object_terms fires before WordPress clears this relationship cache.
            wp_cache_delete( $post_id, "{$taxonomy}_relationships" );
            $current_term_ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
            if ( is_wp_error( $current_term_ids ) ) {
                self::mark_taxonomy_reconciliation_needed( $post_type );
                return $current_term_ids;
            }
            $current_term_ids = array_map( 'absint', $current_term_ids );
            $assigned         = self::get_post_label_ids( $post_id );
            $applied          = array();

            foreach ( $mappings as $label_id => $mapping ) {
                if ( ! self::is_valid_taxonomy_label_config( $mapping, $post_type ) ) {
                    continue;
                }
                $has_term  = in_array( absint( $mapping['term_id'] ), $current_term_ids, true );
                $has_label = in_array( $label_id, $assigned, true );
                if ( $has_term === $has_label ) {
                    continue;
                }

                if ( $has_term ) {
                    $result = add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, sanitize_key( $label_id ), false );
                    if ( false !== $result ) {
                        $assigned[] = $label_id;
                        $applied[]  = array( 'action' => 'add', 'label_id' => $label_id );
                        continue;
                    }
                } else {
                    $result = delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id );
                    if ( $result || ! in_array( $label_id, self::get_post_label_ids( $post_id ), true ) ) {
                        $assigned = array_values( array_diff( $assigned, array( $label_id ) ) );
                        $applied[] = array( 'action' => 'remove', 'label_id' => $label_id );
                        continue;
                    }
                }

                $rollback_failed = false;
                foreach ( array_reverse( $applied ) as $change ) {
                    if ( 'add' === $change['action'] ) {
                        $rollback = delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $change['label_id'] );
                    } else {
                        $rollback = add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $change['label_id'], false );
                    }
                    if ( false === $rollback ) {
                        $rollback_failed = true;
                    }
                }
                self::mark_taxonomy_reconciliation_needed( $post_type );
                self::clear_request_caches( $post_type );
                return new WP_Error(
                    $rollback_failed ? 'taxonomy_meta_rollback_failed' : 'taxonomy_meta_write_failed',
                    redshape_easylabels_cl__( 'Could not synchronize taxonomy labels.' )
                );
            }

            if ( ! empty( $applied ) ) {
                Redshape_Easylabels_Cache::invalidate_all();
                self::clear_request_caches( $post_type );
            }
            return true;
        } finally {
            self::release_post_write_lock( $lock_name );
            self::release_reconciliation_lock( $configuration_lock );
        }
    }

    /** Clears capability/count maps after a mutation in this request. */
    private static function clear_request_caches( $post_type = '' ) {
        unset( $post_type );
        self::$aggregate_cache = array();
        self::$post_label_maps = array();
    }

    /** Clears capability-sensitive request caches after external mutations. */
    public static function invalidate_request_caches() {
        self::clear_request_caches();
    }

    /** Preserves a removed stale identifier before cleanup. */
    private static function backup_orphaned_label( $post_id, $label_id ) {
        $label_id = sanitize_text_field( $label_id );
        $existing = get_post_meta( absint( $post_id ), REDSHAPE_EASYLABELS_ORPHAN_META_KEY );
        if ( $label_id === '' || in_array( $label_id, $existing, true ) ) {
            return true;
        }
        return false !== add_post_meta( absint( $post_id ), REDSHAPE_EASYLABELS_ORPHAN_META_KEY, $label_id, false );
    }

    /** Restores a set operation interrupted after its destructive phase. */
    private static function recover_post_label_write( $post_id ) {
        $post_id = absint( $post_id );
        $recovery = get_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY, true );
        if ( ! is_array( $recovery ) || ! isset( $recovery['old_labels'], $recovery['new_labels'] ) ) {
            if ( metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY ) ) {
                delete_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY );
            }
            return true;
        }

        $normalize = static function ( $values ) {
            $result = array();
            foreach ( is_array( $values ) ? $values : array() as $value ) {
                if ( is_scalar( $value ) ) {
                    $value = sanitize_key( (string) $value );
                    if ( $value !== '' && ! in_array( $value, $result, true ) ) {
                        $result[] = $value;
                    }
                }
            }
            return $result;
        };
        $old_labels = $normalize( $recovery['old_labels'] );
        $new_labels = $normalize( $recovery['new_labels'] );
        $current    = array_values( array_unique( array_map( 'strval', get_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY ) ) ) );

        // The write completed and only cleanup was interrupted.
        if ( $current === $new_labels ) {
            delete_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY );
            return true;
        }

        $post_type = get_post_type( $post_id );
        $removed   = array_values( array_diff( $current, $old_labels ) );
        $added     = array_values( array_diff( $old_labels, $current ) );
        $sync      = self::sync_taxonomy_terms_from_label_diff( $post_id, $removed, $added );
        if ( is_wp_error( $sync ) ) {
            return $sync;
        }

        delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
        $failed = false;
        foreach ( $old_labels as $label_id ) {
            if ( false === add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id, false ) ) {
                $failed = true;
                break;
            }
        }
        if ( $failed ) {
            delete_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY );
            foreach ( $current as $label_id ) {
                add_post_meta( $post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY, $label_id, false );
            }
            self::sync_taxonomy_terms_from_label_diff( $post_id, $added, $removed );
            return new WP_Error( 'label_recovery_failed', redshape_easylabels_cl__( 'Could not recover an interrupted label update.' ) );
        }

        delete_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY );
        if ( metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY ) ) {
            // Make a repeated cleanup pass idempotent even if deletion failed.
            update_post_meta(
                $post_id,
                REDSHAPE_EASYLABELS_RECOVERY_META_KEY,
                array( 'old_labels' => $old_labels, 'new_labels' => $old_labels, 'created' => time() )
            );
        }
        Redshape_Easylabels_Cache::invalidate_all();
        self::clear_request_caches( $post_type );
        return true;
    }

    /** Marks recovery complete even when the recovery row cannot be deleted. */
    private static function complete_post_label_write_recovery( $post_id, array $final_labels ) {
        delete_post_meta( $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY );
        if ( metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_RECOVERY_META_KEY ) ) {
            update_post_meta(
                $post_id,
                REDSHAPE_EASYLABELS_RECOVERY_META_KEY,
                array( 'old_labels' => $final_labels, 'new_labels' => $final_labels, 'created' => time() )
            );
        }
    }

    /** Repairs a bounded number of interrupted full-set writes. */
    private static function recover_incomplete_label_writes_batch() {
        global $wpdb;

		/* phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- A bounded integrity scan cannot be represented by the metadata API and must observe committed rows. */
		$post_ids = array_map(
            'absint',
            $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id ASC LIMIT %d",
                    REDSHAPE_EASYLABELS_RECOVERY_META_KEY,
                    50
                )
			)
		);
		/* phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching */
        foreach ( $post_ids as $post_id ) {
            $lock_name = self::acquire_post_write_lock( $post_id );
            if ( is_wp_error( $lock_name ) ) {
                continue;
            }
            try {
                self::recover_post_label_write( $post_id );
            } finally {
                self::release_post_write_lock( $lock_name );
            }
        }
    }

    // ---------------------------------------------------------------------------
    // One-time storage migration
    // ---------------------------------------------------------------------------

    /**
     * Copies the legacy unprefixed storage into vendor-prefixed keys in small,
     * resumable batches. Legacy flat rows are deliberately retained because
     * their generic names make ownership impossible to prove safely.
     */
    public static function maybe_upgrade_storage() {
        if ( get_option( 'redshape_easylabels_storage_upgraded' ) === self::STORAGE_SCHEMA_VERSION ) {
            return;
        }

        global $wpdb;
        $legacy_limit     = 50;
        $flat_limit       = 100;
        $legacy_cursor    = absint( get_option( 'redshape_easylabels_serialized_migration_cursor', 0 ) );
        $serialized_failed = false;

        // Serialized storage from versions before 1.4.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $serialized_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_id > %d ORDER BY meta_id ASC LIMIT %d",
                '_content_labels',
                $legacy_cursor,
                $legacy_limit
            )
        );
        foreach ( $serialized_rows as $row ) {
            $result = self::prepare_post_storage_for_write( (int) $row->post_id );
            if ( is_wp_error( $result ) ) {
                $serialized_failed = true;
                break;
            }
            $legacy_cursor = max( $legacy_cursor, absint( $row->meta_id ) );
        }
        update_option( 'redshape_easylabels_serialized_migration_cursor', $legacy_cursor, false );

        // Flat but unprefixed storage from versions 1.4–1.6.0. It is copied,
        // not deleted, because the generic key may also be used by other code.
        $flat_cursor = absint( get_option( 'redshape_easylabels_flat_migration_cursor', 0 ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $flat_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_id > %d ORDER BY meta_id ASC LIMIT %d",
                '_content_label',
                $flat_cursor,
                $flat_limit
            )
        );
        $flat_failed = false;
        foreach ( $flat_rows as $row ) {
            $result = self::prepare_post_storage_for_write( (int) $row->post_id );
            if ( is_wp_error( $result ) ) {
                $flat_failed = true;
                break;
            }
            $flat_cursor = max( $flat_cursor, absint( $row->meta_id ) );
        }
        update_option( 'redshape_easylabels_flat_migration_cursor', $flat_cursor, false );

        // Notes receive the same namespacing treatment.
        $note_cursor = absint( get_option( 'redshape_easylabels_note_migration_cursor', 0 ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $note_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_id > %d ORDER BY meta_id ASC LIMIT %d",
                '_content_note',
                $note_cursor,
                $flat_limit
            )
        );
        $note_failed = false;
        foreach ( $note_rows as $row ) {
            $post_id   = absint( $row->post_id );
            $lock_name = self::acquire_post_write_lock( $post_id );
            if ( is_wp_error( $lock_name ) ) {
                $note_failed = true;
                break;
            }
            try {
                // Re-check after locking: a normal save may have won the race and
                // its namespaced value must never be overwritten by legacy data.
                if ( ! metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY ) ) {
                    $note  = sanitize_textarea_field( $row->meta_value );
                    $added = add_post_meta( $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY, $note, true );
                    if ( false === $added && ! metadata_exists( 'post', $post_id, REDSHAPE_EASYLABELS_NOTE_META_KEY ) ) {
                        $note_failed = true;
                    }
                }
            } finally {
                self::release_post_write_lock( $lock_name );
            }
            if ( $note_failed ) {
                break;
            }
            $note_cursor = max( $note_cursor, absint( $row->meta_id ) );
        }
        update_option( 'redshape_easylabels_note_migration_cursor', $note_cursor, false );

        // Upgrade any marker created by a pre-release implementation of this
        // migration. Processing is bounded just like the legacy-row scans.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $old_markers = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value != %s ORDER BY meta_id ASC LIMIT %d",
                REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                self::STORAGE_SCHEMA_VERSION,
                $flat_limit
            )
        );
        $marker_failed = false;
        foreach ( $old_markers as $post_id ) {
            $result = self::prepare_post_storage_for_write( (int) $post_id );
            if ( is_wp_error( $result ) ) {
                $marker_failed = true;
                break;
            }
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $incomplete_markers = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value != %s",
                REDSHAPE_EASYLABELS_MIGRATED_META_KEY,
                self::STORAGE_SCHEMA_VERSION
            )
        );

        if (
            ! $serialized_failed
            && ! $flat_failed
            && ! $note_failed
            && ! $marker_failed
            && 0 === $incomplete_markers
            && count( $serialized_rows ) < $legacy_limit
            && count( $flat_rows ) < $flat_limit
            && count( $note_rows ) < $flat_limit
        ) {
            update_option( 'redshape_easylabels_storage_upgraded', self::STORAGE_SCHEMA_VERSION, false );
            delete_option( 'redshape_easylabels_serialized_migration_cursor' );
            delete_option( 'redshape_easylabels_flat_migration_cursor' );
            delete_option( 'redshape_easylabels_note_migration_cursor' );
        }
    }

    /**
     * Runs small, resumable integrity batches during admin requests. Invalid
     * assignments are copied to a vendor-prefixed backup meta before removal.
     */
    public static function acquire_reconciliation_lock() {
        global $wpdb;

        $option_name = 'redshape_easylabels_reconcile_lock';
        $lock_key    = get_current_blog_id() . '|' . $option_name;
        if ( isset( self::$reconciliation_locks[ $lock_key ] ) ) {
            self::$reconciliation_locks[ $lock_key ]['depth']++;
            return self::$reconciliation_locks[ $lock_key ]['token'];
        }

        $owned_lock = array(
            'token'   => wp_generate_uuid4(),
            'created' => time(),
        );
        $serialized = maybe_serialize( $owned_lock );
        $acquired   = add_option( $option_name, $owned_lock, '', false );

        if ( ! $acquired ) {
            $current      = get_option( $option_name, array() );
            $current_time = is_array( $current ) && isset( $current['created'] ) ? absint( $current['created'] ) : 0;
            if ( $current_time && $current_time > time() - ( 5 * MINUTE_IN_SECONDS ) ) {
                return new WP_Error( 'reconciliation_busy', redshape_easylabels_cl__( 'Label maintenance is already running. Please retry shortly.' ) );
            }

            // Atomically take over only the stale value we just observed. This
            // avoids the delete/add race and works on MySQL versions that allow
            // only one named GET_LOCK per connection.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $acquired = 1 === $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$wpdb->options} SET option_value = %s, autoload = %s WHERE option_name = %s AND option_value = %s",
                    $serialized,
                    'off',
                    $option_name,
                    maybe_serialize( $current )
                )
            );
            wp_cache_delete( $option_name, 'options' );
            if ( ! $acquired ) {
                return new WP_Error( 'reconciliation_busy', redshape_easylabels_cl__( 'Label maintenance is already running. Please retry shortly.' ) );
            }
        }

        self::$reconciliation_locks[ $lock_key ] = array(
            'token' => $owned_lock['token'],
            'depth' => 1,
            'value' => $serialized,
        );
        return $owned_lock['token'];
    }

    /** Releases one level, deleting the row only if this request still owns it. */
    public static function release_reconciliation_lock( $token ) {
        global $wpdb;

        $option_name = 'redshape_easylabels_reconcile_lock';
        $lock_key    = get_current_blog_id() . '|' . $option_name;
        if (
            ! isset( self::$reconciliation_locks[ $lock_key ] )
            || ! hash_equals( self::$reconciliation_locks[ $lock_key ]['token'], (string) $token )
        ) {
            return;
        }
        self::$reconciliation_locks[ $lock_key ]['depth']--;
        if ( self::$reconciliation_locks[ $lock_key ]['depth'] > 0 ) {
            return;
        }
        $serialized = self::$reconciliation_locks[ $lock_key ]['value'];
        unset( self::$reconciliation_locks[ $lock_key ] );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
                $option_name,
                $serialized
            )
        );
        wp_cache_delete( $option_name, 'options' );
    }

    public static function maybe_reconcile_data() {
        $lock_token = self::acquire_reconciliation_lock();
        if ( is_wp_error( $lock_token ) ) {
            return;
        }
        $generation = (string) get_option( 'redshape_easylabels_reconcile_generation', '' );

        try {
            self::recover_incomplete_label_writes_batch();
            self::maybe_upgrade_storage();
            if ( get_option( 'redshape_easylabels_storage_upgraded' ) !== self::STORAGE_SCHEMA_VERSION ) {
                return;
            }
            self::reconcile_orphaned_labels_batch( $generation );
            if ( (string) get_option( 'redshape_easylabels_reconcile_generation', '' ) !== $generation ) {
                return;
            }
            self::ensure_taxonomy_reconciliation_queued();
            self::reconcile_taxonomy_labels_batch( $generation );
        } finally {
            self::release_reconciliation_lock( $lock_token );
        }
    }

    /** Extracts only fields that affect assignments, excluding cosmetic edits. */
    private static function get_configuration_assignment_schema( $options ) {
        $options  = is_array( $options ) ? $options : array();
        $regular  = isset( $options['default_labels'] ) && is_array( $options['default_labels'] )
            ? $options['default_labels']
            : ( isset( $options['labels'] ) && is_array( $options['labels'] ) ? $options['labels'] : array() );
        $taxonomy = isset( $options['taxonomy_labels'] ) && is_array( $options['taxonomy_labels'] )
            ? $options['taxonomy_labels']
            : array();

        $regular_schema = array();
        foreach ( $regular as $label_id => $label ) {
            $label_id = sanitize_key( $label_id );
            if ( ! $label_id || ! is_array( $label ) ) {
                continue;
            }
            $post_types = isset( $label['post_types'] ) && is_array( $label['post_types'] )
                ? array_values( array_unique( array_filter( array_map( 'sanitize_key', $label['post_types'] ) ) ) )
                : array();
            sort( $post_types );
            $regular_schema[ $label_id ] = $post_types;
        }
        ksort( $regular_schema );

        $taxonomy_schema = array();
        foreach ( $taxonomy as $label_id => $mapping ) {
            $label_id = sanitize_key( $label_id );
            if ( ! $label_id || ! is_array( $mapping ) ) {
                continue;
            }
            $taxonomy_schema[ $label_id ] = array(
                'post_type' => isset( $mapping['post_type'] ) ? sanitize_key( $mapping['post_type'] ) : '',
                'taxonomy'  => isset( $mapping['taxonomy'] ) ? sanitize_key( $mapping['taxonomy'] ) : '',
                'term_id'   => isset( $mapping['term_id'] ) ? absint( $mapping['term_id'] ) : 0,
            );
        }
        ksort( $taxonomy_schema );

        $enabled = isset( $options['role_settings']['enabled_post_types'] ) && is_array( $options['role_settings']['enabled_post_types'] )
            ? array_values( array_unique( array_filter( array_map( 'sanitize_key', $options['role_settings']['enabled_post_types'] ) ) ) )
            : array();
        sort( $enabled );

        return array( 'regular' => $regular_schema, 'taxonomy' => $taxonomy_schema, 'enabled' => $enabled );
    }

    /** Queues only scans whose assignment schema actually changed. */
    public static function queue_configuration_reconciliation( $old_options, $new_options ) {
        $old_schema = self::get_configuration_assignment_schema( $old_options );
        $new_schema = self::get_configuration_assignment_schema( $new_options );
        if ( $old_schema === $new_schema ) {
            Redshape_Easylabels_Cache::invalidate_all();
            return;
        }

        // Workers compare this token before advancing a cursor or replacing a
        // queue, so a concurrent settings change cannot be overwritten.
        update_option( 'redshape_easylabels_reconcile_generation', wp_generate_uuid4(), false );

        if ( $old_schema['regular'] !== $new_schema['regular'] || $old_schema['taxonomy'] !== $new_schema['taxonomy'] ) {
            delete_option( 'redshape_easylabels_data_reconciled' );
            delete_option( 'redshape_easylabels_reconcile_cursor' );
        }

        $taxonomy_post_types = array();
        foreach ( $new_schema['taxonomy'] as $label_id => $mapping ) {
            $old_mapping = isset( $old_schema['taxonomy'][ $label_id ] ) ? $old_schema['taxonomy'][ $label_id ] : null;
            if ( $mapping !== $old_mapping || ! in_array( $mapping['post_type'], $old_schema['enabled'], true ) ) {
                if ( in_array( $mapping['post_type'], $new_schema['enabled'], true ) ) {
                    $taxonomy_post_types[] = $mapping['post_type'];
                }
            }
        }
        foreach ( array_merge( $old_schema['taxonomy'], $new_schema['taxonomy'] ) as $mapping ) {
            if ( ! empty( $mapping['post_type'] ) ) {
                delete_option( self::get_taxonomy_retry_option_name( $mapping['post_type'] ) );
            }
        }
        if ( ! empty( $taxonomy_post_types ) ) {
            self::queue_taxonomy_post_types( $taxonomy_post_types );
        } elseif ( $old_schema['taxonomy'] !== $new_schema['taxonomy'] ) {
            update_option( 'redshape_easylabels_taxonomy_reconcile_queue', array(), false );
            update_option( 'redshape_easylabels_taxonomy_reconciled', self::TAXONOMY_SCHEMA_VERSION, false );
        }

        Redshape_Easylabels_Cache::invalidate_all();
    }

    /** Removes mappings for a term WordPress has deleted and queues orphan cleanup. */
    public static function remove_deleted_term_mappings( $term_id, $taxonomy ) {
        $term_id  = absint( $term_id );
        $taxonomy = sanitize_key( $taxonomy );
        if ( ! $term_id || ! $taxonomy ) {
            return true;
        }

        $lock_token = self::acquire_reconciliation_lock();
        if ( is_wp_error( $lock_token ) ) {
            return $lock_token;
        }
        try {
            $old_options = get_option( 'redshape_easylabels_options', array() );
            $new_options = is_array( $old_options ) ? $old_options : array();
            $mappings    = isset( $new_options['taxonomy_labels'] ) && is_array( $new_options['taxonomy_labels'] )
                ? $new_options['taxonomy_labels']
                : array();
            $changed = false;
            foreach ( $mappings as $label_id => $mapping ) {
                if (
                    is_array( $mapping )
                    && isset( $mapping['taxonomy'], $mapping['term_id'] )
                    && sanitize_key( $mapping['taxonomy'] ) === $taxonomy
                    && absint( $mapping['term_id'] ) === $term_id
                ) {
                    unset( $mappings[ $label_id ] );
                    $changed = true;
                }
            }
            if ( ! $changed ) {
                return true;
            }

            $new_options['taxonomy_labels'] = $mappings;
            $updated = update_option( 'redshape_easylabels_options', $new_options );
            if ( ! $updated && get_option( 'redshape_easylabels_options', array() ) !== $new_options ) {
                return new WP_Error( 'term_mapping_write_failed', redshape_easylabels_cl__( 'Could not remove the deleted term mapping.' ) );
            }
            self::queue_configuration_reconciliation( $old_options, $new_options );
            return true;
        } finally {
            self::release_reconciliation_lock( $lock_token );
        }
    }

    /** Removes stale label meta in bounded batches. */
    private static function reconcile_orphaned_labels_batch( $generation = '' ) {
        if ( get_option( 'redshape_easylabels_data_reconciled' ) === self::DATA_SCHEMA_VERSION ) {
            return;
        }

        global $wpdb;
        $cursor = absint( get_option( 'redshape_easylabels_reconcile_cursor', 0 ) );
        $limit  = 200;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_id > %d ORDER BY meta_id ASC LIMIT %d",
                REDSHAPE_EASYLABELS_LABEL_META_KEY,
                $cursor,
                $limit
            )
        );

        $last_meta_id = $cursor;
        $failed       = false;
        $changed      = false;
        foreach ( $rows as $row ) {
            $post_id   = absint( $row->post_id );
            $lock_name = self::acquire_post_write_lock( $post_id );
            if ( is_wp_error( $lock_name ) ) {
                $failed = true;
                break;
            }
            try {
                $current_row = get_metadata_by_mid( 'post', (int) $row->meta_id );
                if ( $current_row ) {
                    $post_type = get_post_type( $post_id );
                    $label_id  = (string) $current_row->meta_value;
                    if ( ! $post_type || ! self::is_valid_label_for_post_type( $label_id, $post_type ) ) {
                        if ( ! self::backup_orphaned_label( $post_id, $label_id ) ) {
                            $failed = true;
                        } else {
                            $deleted = delete_metadata_by_mid( 'post', (int) $row->meta_id );
                            if ( ! $deleted && get_metadata_by_mid( 'post', (int) $row->meta_id ) ) {
                                $failed = true;
                            } else {
                                $changed = true;
                            }
                        }
                    }
                }
            } finally {
                self::release_post_write_lock( $lock_name );
            }
            if ( $failed ) {
                break;
            }
            $last_meta_id = max( $last_meta_id, absint( $row->meta_id ) );
        }

        if ( (string) get_option( 'redshape_easylabels_reconcile_generation', '' ) !== (string) $generation ) {
            return;
        }
        if ( ! $failed && count( $rows ) < $limit ) {
            update_option( 'redshape_easylabels_data_reconciled', self::DATA_SCHEMA_VERSION, false );
            delete_option( 'redshape_easylabels_reconcile_cursor' );
        } else {
            update_option( 'redshape_easylabels_reconcile_cursor', $last_meta_id, false );
        }
        if ( $changed ) {
            Redshape_Easylabels_Cache::invalidate_all();
        }
    }

    /** Ensures existing mappings receive a one-time backfill after an upgrade. */
    private static function ensure_taxonomy_reconciliation_queued() {
        $state = get_option( 'redshape_easylabels_taxonomy_reconcile_queue', array() );
        if ( ! empty( $state ) ) {
            return;
        }

        $post_types = array();
        $retry_types = array();
        foreach ( self::get_taxonomy_labels() as $mapping ) {
            if ( is_array( $mapping ) && ! empty( $mapping['post_type'] ) ) {
                $post_type   = sanitize_key( $mapping['post_type'] );
                $post_types[] = $post_type;
                if ( get_option( self::get_taxonomy_retry_option_name( $post_type ), '' ) === $post_type ) {
                    $retry_types[] = $post_type;
                }
            }
        }

        if (
            get_option( 'redshape_easylabels_taxonomy_reconciled' ) === self::TAXONOMY_SCHEMA_VERSION
            && empty( $retry_types )
        ) {
            return;
        }

        self::queue_taxonomy_post_types( ! empty( $retry_types ) ? $retry_types : $post_types );
        if ( empty( $post_types ) ) {
            update_option( 'redshape_easylabels_taxonomy_reconciled', self::TAXONOMY_SCHEMA_VERSION, false );
        }
    }

    /** @param string[] $post_types Post types to scan. */
    private static function queue_taxonomy_post_types( array $post_types ) {
        $post_types = array_values( array_unique( array_filter( array_map( 'sanitize_key', $post_types ) ) ) );
        $queue      = array();
        foreach ( $post_types as $post_type ) {
            // Keep missing dependencies in the queue: another plugin may register
            // the CPT or taxonomy again on a later request.
            $queue[] = array( 'post_type' => $post_type, 'last_id' => 0, 'attempts' => 0, 'next_retry' => 0 );
        }
        update_option( 'redshape_easylabels_taxonomy_reconcile_queue', $queue, false );
        delete_option( 'redshape_easylabels_taxonomy_reconciled' );
    }

    /** Synchronizes one page of posts with current taxonomy mappings. */
    private static function reconcile_taxonomy_labels_batch( $generation = '' ) {
        $queue = get_option( 'redshape_easylabels_taxonomy_reconcile_queue', array() );
        if ( ! is_array( $queue ) || empty( $queue ) ) {
            return;
        }

        global $wpdb;
        $job       = reset( $queue );
        $post_type = isset( $job['post_type'] ) ? sanitize_key( $job['post_type'] ) : '';
        $last_id   = isset( $job['last_id'] ) ? absint( $job['last_id'] ) : 0;
        $limit     = 100;
        $mappings  = self::get_taxonomy_labels_for_post_type( $post_type );
        $statuses  = array_values( get_post_stati( array(), 'names' ) );

        if ( ! $post_type || empty( $mappings ) || empty( $statuses ) || ( post_type_exists( $post_type ) && ! self::is_post_type_enabled( $post_type ) ) ) {
            array_shift( $queue );
            delete_option( self::get_taxonomy_retry_option_name( $post_type ) );
            if ( (string) get_option( 'redshape_easylabels_reconcile_generation', '' ) === (string) $generation ) {
                update_option( 'redshape_easylabels_taxonomy_reconcile_queue', array_values( $queue ), false );
            }
            return;
        }

        $next_retry = isset( $job['next_retry'] ) ? absint( $job['next_retry'] ) : 0;
        if ( $next_retry > time() ) {
            return;
        }

        $taxonomies        = array();
        $dependency_failed = ! post_type_exists( $post_type );
        foreach ( $mappings as $mapping ) {
            if ( ! self::is_valid_taxonomy_label_config( $mapping, $post_type ) ) {
                $dependency_failed = true;
                break;
            }
            $taxonomies[] = sanitize_key( $mapping['taxonomy'] );
        }
        $taxonomies = array_values( array_unique( $taxonomies ) );
        if ( $dependency_failed ) {
            $attempts               = isset( $job['attempts'] ) ? min( 10, absint( $job['attempts'] ) + 1 ) : 1;
            $queue[0]['attempts']   = $attempts;
            $queue[0]['next_retry'] = time() + min( HOUR_IN_SECONDS, 60 * ( 2 ** min( 6, $attempts - 1 ) ) );
            self::mark_taxonomy_reconciliation_needed( $post_type );
            if ( (string) get_option( 'redshape_easylabels_reconcile_generation', '' ) === (string) $generation ) {
                update_option( 'redshape_easylabels_taxonomy_reconcile_queue', array_values( $queue ), false );
            }
            return;
        }

        $status_placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
        // Seek pagination cannot skip posts when earlier posts are deleted while
        // a multi-request reconciliation is in progress.
		/* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- The status placeholders are generated internally and receive one value each. */
		$query = $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = %s AND ID > %d AND post_status IN ($status_placeholders)
             ORDER BY ID ASC LIMIT %d",
			array_merge( array( $post_type, $last_id ), $statuses, array( $limit ) )
		);
		/* phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber */
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $post_ids = array_map( 'absint', $wpdb->get_col( $query ) );
        if ( ! empty( $post_ids ) ) {
            update_meta_cache( 'post', $post_ids );
            update_object_term_cache( $post_ids, $post_type );
        }

        $failed  = false;
        foreach ( $post_ids as $post_id ) {
            foreach ( $taxonomies as $taxonomy ) {
                $result = self::sync_taxonomy_labels_from_terms( $post_id, $taxonomy );
                if ( is_wp_error( $result ) ) {
                    $failed = true;
                    break 2;
                }
            }
        }

        if ( ! $failed ) {
            if ( count( $post_ids ) < $limit ) {
                array_shift( $queue );
                delete_option( self::get_taxonomy_retry_option_name( $post_type ) );
            } else {
                $queue[0]['last_id'] = (int) end( $post_ids );
                $queue[0]['attempts'] = 0;
                $queue[0]['next_retry'] = 0;
            }
        } else {
            $attempts               = isset( $job['attempts'] ) ? min( 10, absint( $job['attempts'] ) + 1 ) : 1;
            $queue[0]['attempts']   = $attempts;
            $queue[0]['next_retry'] = time() + min( HOUR_IN_SECONDS, 60 * ( 2 ** min( 6, $attempts - 1 ) ) );
            self::mark_taxonomy_reconciliation_needed( $post_type );
        }

        if ( (string) get_option( 'redshape_easylabels_reconcile_generation', '' ) !== (string) $generation ) {
            return;
        }
        update_option( 'redshape_easylabels_taxonomy_reconcile_queue', array_values( $queue ), false );
        if ( empty( $queue ) ) {
            update_option( 'redshape_easylabels_taxonomy_reconciled', self::TAXONOMY_SCHEMA_VERSION, false );
        }
        self::clear_request_caches( $post_type );
    }
}
