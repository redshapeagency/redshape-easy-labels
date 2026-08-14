<?php
/**
 * Main plugin coordinator.
 * Instantiates all domain sub-classes and registers shared hooks.
 *
 * @package Redshape_Easylabels
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Core dependencies
require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-cache.php';
require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-helpers.php';

// Backend-only modules are not parsed on frontend requests.
if ( is_admin() ) {
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-i18n.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-admin-columns.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-bulk-actions.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-filter-bar.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-meta-box.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-ajax.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-dashboard-widget.php';
	require_once plugin_dir_path( __FILE__ ) . 'class-redshape-easylabels-settings.php';
}

class Redshape_Easylabels {

	/** @var Redshape_Easylabels_Admin_Columns */
	private $columns;

	/** @var Redshape_Easylabels_Bulk_Actions */
	private $bulk;

	/** @var Redshape_Easylabels_Filter_Bar */
	private $filter;

	/** @var Redshape_Easylabels_Meta_Box */
	private $meta_box;

	/** @var Redshape_Easylabels_Ajax */
	private $ajax;

	/** @var Redshape_Easylabels_Dashboard_Widget */
	private $widget;

	/** @var Redshape_Easylabels_Settings */
	public $settings;

	public function __construct() {
		add_action( 'init', array( $this, 'init' ) );

		if ( is_admin() ) {
			$this->columns  = new Redshape_Easylabels_Admin_Columns();
			$this->bulk     = new Redshape_Easylabels_Bulk_Actions();
			$this->filter   = new Redshape_Easylabels_Filter_Bar();
			$this->meta_box = new Redshape_Easylabels_Meta_Box();
			$this->ajax     = new Redshape_Easylabels_Ajax();
			$this->widget   = new Redshape_Easylabels_Dashboard_Widget();
			$this->settings = new Redshape_Easylabels_Settings();

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
			add_action( 'admin_init', array( $this->settings, 'handle_admin_actions' ) );
			// This dynamic hook runs immediately before WordPress prints footer
			// scripts, so wp_add_inline_script() still has time to attach the map.
			add_action( 'admin_print_footer_scripts-edit.php', array( $this, 'localize_current_list_labels' ), 1 );
		}
	}

	public function init() {
		// Hooks required for REST, imports and programmatic content changes.
		add_action( 'before_delete_post', array( $this, 'invalidate_cache_on_delete' ) );
		add_action( 'transition_post_status', array( $this, 'invalidate_cache_on_status_change' ), 10, 3 );
		add_action( 'post_updated', array( $this, 'invalidate_cache_on_post_update' ), 10, 3 );
		add_action( 'set_object_terms', array( $this, 'sync_taxonomy_labels_on_term_change' ), 10, 6 );
		add_action( 'delete_term', array( $this, 'remove_deleted_term_mapping' ), 10, 5 );

		if ( ! is_admin() ) {
			return;
		}

		// Dynamic system - register hooks for ALL possible post types (priority 99 fires later in the same init pass)
		add_action( 'init', array( $this, 'register_universal_hooks' ), 99 );

		// Global hooks (not specific to post type)
		add_filter( 'pre_get_posts', array( $this->filter, 'filter_posts_by_label' ) );
		add_filter( 'posts_where', array( $this->filter, 'filter_posts_where_no_label' ), 10, 2 );
		add_action( 'admin_notices', array( $this->bulk, 'bulk_label_admin_notice' ) );

		// Meta box
		add_action( 'add_meta_boxes', array( $this->meta_box, 'add_meta_box' ) );
		add_action( 'save_post', array( $this->meta_box, 'save_meta_box' ) );

		// AJAX
		add_action( 'wp_ajax_redshape_easylabels_update_label', array( $this->ajax, 'ajax_update_label' ) );
		add_action( 'wp_ajax_redshape_easylabels_update_note', array( $this->ajax, 'ajax_update_note' ) );
		add_action( 'wp_ajax_redshape_easylabels_get_note', array( $this->ajax, 'ajax_get_note' ) );
		add_action( 'wp_ajax_redshape_easylabels_get_available_labels', array( $this->ajax, 'ajax_get_available_labels' ) );
		add_action( 'wp_ajax_redshape_easylabels_add_label_to_post', array( $this->ajax, 'ajax_add_label_to_post' ) );
		add_action( 'wp_ajax_redshape_easylabels_remove_label_from_post', array( $this->ajax, 'ajax_remove_label_from_post' ) );
		add_action( 'wp_ajax_redshape_easylabels_update_label_order', array( $this->ajax, 'ajax_update_label_order' ) );
		add_action( 'wp_ajax_redshape_easylabels_save_filter_order', array( $this->ajax, 'ajax_save_filter_order' ) );
		add_action( 'wp_ajax_redshape_easylabels_get_filter_counts', array( $this->ajax, 'ajax_get_filter_counts' ) );
		add_action( 'wp_ajax_redshape_easylabels_export_settings', array( $this->ajax, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_redshape_easylabels_import_settings', array( $this->ajax, 'ajax_import_settings' ) );
		add_action( 'wp_ajax_redshape_easylabels_quick_create_label', array( $this->ajax, 'ajax_quick_create_label' ) );

		// Dashboard widgets
		add_action( 'wp_dashboard_setup', array( $this->widget, 'register_dashboard_widgets' ) );

	}

	// Universal system - register hooks for ALL post types and check dynamically
	public function register_universal_hooks() {
		$settings       = Redshape_Easylabels_Helpers::get_settings();
		$all_post_types = isset( $settings['enabled_post_types'] ) && is_array( $settings['enabled_post_types'] )
			? array_values( array_unique( array_map( 'sanitize_key', $settings['enabled_post_types'] ) ) )
			: array( 'post', 'page' );

		foreach ( $all_post_types as $post_type ) {
			if ( in_array( $post_type, array( 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_block' ) ) ) {
				continue;
			}

			// manage_{$pt}_posts_columns fires for all post types (built-in and CPT);
			// the legacy manage_{$pt}s_columns is not registered to avoid double-fire on built-in types.
			add_filter( "manage_{$post_type}_posts_columns", array( $this->columns, 'add_custom_columns_conditional' ) );
			add_action( "manage_{$post_type}_posts_custom_column", array( $this->columns, 'display_custom_columns_conditional' ), 10, 2 );

			add_filter( "bulk_actions-edit-{$post_type}", array( $this->bulk, 'register_bulk_label_action' ) );
			add_filter( "handle_bulk_actions-edit-{$post_type}", array( $this->bulk, 'handle_bulk_label_action' ), 10, 3 );
		}

		add_action( 'restrict_manage_posts', array( $this->bulk, 'add_bulk_label_selector' ) );
		add_action( 'manage_posts_extra_tablenav', array( $this->filter, 'render_quick_filter_in_tablenav' ) );
		add_filter( 'admin_body_class', array( $this->filter, 'add_quick_filter_body_class' ) );
	}

	/**
	 * Invalida cache quando un post viene eliminato.
	 *
	 * @param int $post_id ID del post eliminato.
	 */
	public function invalidate_cache_on_delete( $post_id ) {
		Redshape_Easylabels_Cache::invalidate_post_labels( $post_id );
	}

	/**
	 * Invalida cache quando un post cambia status.
	 *
	 * @param string   $new_status Nuovo status.
	 * @param string   $old_status Vecchio status.
	 * @param \WP_Post $post       Oggetto post.
	 */
	public function invalidate_cache_on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status ) {
			Redshape_Easylabels_Cache::invalidate_post_labels( $post->ID );
		}
	}

	/** Invalidates capability-sensitive totals after author/type/content changes. */
	public function invalidate_cache_on_post_update( $post_id, $post_after, $post_before ) {
		unset( $post_after, $post_before );
		Redshape_Easylabels_Cache::invalidate_post_labels( $post_id );
	}

	/** Removes plugin mappings that reference a term deleted from WordPress. */
	public function remove_deleted_term_mapping( $term, $tt_id, $taxonomy, $deleted_term, $object_ids ) {
		unset( $tt_id, $deleted_term, $object_ids );
		Redshape_Easylabels_Helpers::remove_deleted_term_mappings( $term, $taxonomy );
	}

	/**
	 * Syncs namespaced label postmeta when taxonomy terms change.
	 * Fires on the set_object_terms action (after wp_set_object_terms completes).
	 *
	 * @param int    $object_id   Post ID.
	 * @param array  $terms       Term IDs or slugs that were set.
	 * @param array  $tt_ids      Term taxonomy IDs (unused — we re-query for accuracy).
	 * @param string $taxonomy    The taxonomy slug.
	 * @param bool   $append      Whether terms were appended or replaced.
	 * @param array  $old_tt_ids  Previous term taxonomy IDs (unused).
	 */
	public function sync_taxonomy_labels_on_term_change( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		// Guard: skip if the change was triggered by our own sync to prevent infinite loops.
		if ( Redshape_Easylabels_Helpers::$syncing_taxonomy ) {
			return;
		}

		Redshape_Easylabels_Helpers::sync_taxonomy_labels_from_terms( $object_id, $taxonomy );
	}

    public function enqueue_admin_scripts($hook) {
        $screen    = get_current_screen();
        $post_type = $screen && $screen->post_type ? $screen->post_type : '';
        $allowed   = false;

        if ( $hook === 'edit.php' ) {
            $allowed = Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type )
                && Redshape_Easylabels_Helpers::can_user_view_columns();
        } elseif ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            $allowed = Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type )
                && Redshape_Easylabels_Helpers::can_user_view_metabox();
        } elseif ( $hook === 'tools_page_redshape-easylabels-settings' ) {
            $allowed = Redshape_Easylabels_Helpers::can_user_view_menu();
        } elseif ( $hook === 'index.php' ) {
            $options = get_option( 'redshape_easylabels_options', array() );
            $allowed = Redshape_Easylabels_Helpers::can_user_view_labels()
                && ! empty( $options['dashboard_widgets'] );
        }

        if ( ! $allowed ) {
            return;
        }

        $needs_sortable = in_array( $hook, array( 'edit.php', 'post.php', 'post-new.php', 'tools_page_redshape-easylabels-settings' ), true );
        $dependencies   = array( 'jquery' );
        if ( $needs_sortable ) {
            wp_enqueue_script( 'sortablejs', REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/js/vendor/sortable.min.js', array(), '1.15.6', true );
            $dependencies[] = 'sortablejs';
        }

        wp_enqueue_script( 'redshape-easylabels-admin', REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/js/admin.js', $dependencies, REDSHAPE_EASYLABELS_VERSION, true );
        wp_enqueue_style( 'redshape-easylabels-admin', REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/css/admin.css', array(), REDSHAPE_EASYLABELS_VERSION );

        if ( $hook === 'tools_page_redshape-easylabels-settings' ) {
            wp_enqueue_style( 'redshape-easylabels-admin-settings', REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/css/admin-settings.css', array(), REDSHAPE_EASYLABELS_VERSION );
        }

        $post_type_enabled      = $post_type && Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type );
        $current_locale         = Redshape_Easylabels_I18n::get_current_locale();
        $translations           = Redshape_Easylabels_I18n::get_translations( $current_locale );
        $default_label_settings = Redshape_Easylabels_Helpers::get_default_label_settings();
        $no_label_name          = isset( $default_label_settings['none']['name'] ) ? $default_label_settings['none']['name'] : 'No Label';
        $no_label_color         = isset( $default_label_settings['none']['color'] ) ? $default_label_settings['none']['color'] : '#646970';
        $labels_config          = Redshape_Easylabels_Helpers::can_user_view_labels()
            ? Redshape_Easylabels_Helpers::get_labels() + Redshape_Easylabels_Helpers::get_taxonomy_labels()
            : array();

        wp_localize_script( 'redshape-easylabels-admin', 'redshapeEasylabelsAjax', array(
            'ajax_url'            => admin_url( 'admin-ajax.php' ),
            'nonce'               => wp_create_nonce( 'redshape_easylabels_nonce' ),
            'post_labels'         => array(),
            'display_mode'        => $post_type_enabled ? Redshape_Easylabels_Helpers::get_display_mode() : 'disabled',
            'inline_style'        => $post_type_enabled ? Redshape_Easylabels_Helpers::get_inline_style() : 'complete',
            'column_style'        => $post_type_enabled ? Redshape_Easylabels_Helpers::get_column_style() : 'complete',
            'post_type_enabled'   => (bool) $post_type_enabled,
            'screen'              => $hook,
            'can_create_labels'   => Redshape_Easylabels_Helpers::can_user_create_labels(),
            'translations'        => $translations,
            'no_label_name'       => $no_label_name,
            'no_label_color'      => $no_label_color,
            'labels_config'       => $labels_config,
        ) );

        if ( $hook === 'edit.php' ) {
                $bulk_actions_css = '
                    #bulk-label-selector {
                        display: inline-block;
                        vertical-align: middle;
                    }
                    #bulk_content_label {
                        margin-right: 5px;
                    }
                    #bulk-label-confirm {
                        margin-right: 5px;
                    }
                    #bulk-label-confirm:disabled {
                        opacity: 0.5;
                        cursor: not-allowed;
                    }
                ';
                wp_add_inline_style( 'redshape-easylabels-admin', $bulk_actions_css );

            if ( Redshape_Easylabels_Helpers::can_user_view_labels() ) {
                wp_enqueue_script(
                    'redshape-easylabels-bulk-actions',
                    REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/js/admin-bulk-actions.js',
                    array( 'jquery', 'redshape-easylabels-admin' ),
                    REDSHAPE_EASYLABELS_VERSION,
                    true
                );
                wp_localize_script( 'redshape-easylabels-bulk-actions', 'redshapeEasylabelsBulk', array(
                    'i18n' => array(
                        'selectLabel' => redshape_easylabels_cl__( 'Select a label before continuing' ),
                        'selectPosts' => redshape_easylabels_cl__( 'Select at least one element before continuing' ),
                        'apply'       => redshape_easylabels_cl__( 'Apply' ),
                        'remove'      => redshape_easylabels_cl__( 'Remove' ),
                    ),
                ) );

                wp_enqueue_script(
                    'redshape-easylabels-filter',
                    REDSHAPE_EASYLABELS_PLUGIN_URL . 'assets/js/admin-filter.js',
                    array( 'jquery', 'redshape-easylabels-admin' ),
                    REDSHAPE_EASYLABELS_VERSION,
                    true
                );
            }
        }

        if ( $hook === 'tools_page_redshape-easylabels-settings' ) {
            $this->settings->enqueue_settings_page_scripts();
        }
    }

    /**
     * Adds the exact IDs produced by the current list-table query after it has
     * run, avoiding a second query that loses search, author and taxonomy filters.
     */
    public function localize_current_list_labels() {
        if ( ! wp_script_is( 'redshape-easylabels-admin', 'enqueued' ) || ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return;
        }
        $post_labels = Redshape_Easylabels_Helpers::get_all_post_labels();
        wp_add_inline_script(
            'redshape-easylabels-admin',
            'window.redshapeEasylabelsAjax.post_labels = ' . wp_json_encode( $post_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ) . ';',
            'before'
        );
    }

}
