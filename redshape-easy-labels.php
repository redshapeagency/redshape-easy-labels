<?php
/**
 * Plugin Name: REDSHAPE Easy Labels
 * Description: Colored labels and internal notes system for posts and pages, visible only in backend for content organization. Supports 10 languages (IT, EN, FR, DE, ES, RU, ZH, JA, KO, HI).
 * Version: 1.6.0
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * Author: REDSHAPE
 * Author URI: https://redshape.it
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: redshape-easy-labels
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('REDSHAPE_EASYLABELS_VERSION', '1.6.0');
define('REDSHAPE_EASYLABELS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('REDSHAPE_EASYLABELS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('REDSHAPE_EASYLABELS_LABEL_META_KEY', '_redshape_easylabels_label');
define('REDSHAPE_EASYLABELS_NOTE_META_KEY', '_redshape_easylabels_note');
define('REDSHAPE_EASYLABELS_ORPHAN_META_KEY', '_redshape_easylabels_orphaned_label');
define('REDSHAPE_EASYLABELS_MIGRATED_META_KEY', '_redshape_easylabels_storage_migrated');
define('REDSHAPE_EASYLABELS_RECOVERY_META_KEY', '_redshape_easylabels_write_recovery');

// Check all required files exist before loading anything.
// A partial deploy must never cause a fatal PHP error — show a clear admin notice instead.
$redshape_easylabels_required = array(
    'includes/class-redshape-easylabels-i18n.php',
    'includes/class-redshape-easylabels-cache.php',
    'includes/class-redshape-easylabels-helpers.php',
    'includes/class-redshape-easylabels-admin-columns.php',
    'includes/class-redshape-easylabels-bulk-actions.php',
    'includes/class-redshape-easylabels-filter-bar.php',
    'includes/class-redshape-easylabels-meta-box.php',
    'includes/class-redshape-easylabels-ajax.php',
    'includes/class-redshape-easylabels-dashboard-widget.php',
    'includes/class-redshape-easylabels-settings.php',
    'includes/class-redshape-easylabels.php',
);
$redshape_easylabels_missing = array();
foreach ( $redshape_easylabels_required as $redshape_easylabels_f ) {
    if ( ! file_exists( REDSHAPE_EASYLABELS_PLUGIN_PATH . $redshape_easylabels_f ) ) {
        $redshape_easylabels_missing[] = $redshape_easylabels_f;
    }
}
if ( ! empty( $redshape_easylabels_missing ) ) {
    add_action( 'admin_notices', function() use ( $redshape_easylabels_missing ) {
        $redshape_easylabels_list = implode( ', ', array_map( 'esc_html', $redshape_easylabels_missing ) );
        echo '<div class="notice notice-error"><p><strong>REDSHAPE Easy Labels</strong>: ' .
            esc_html__( 'The plugin could not be loaded because the following files are missing. Please re-upload the complete plugin package.', 'redshape-easy-labels' ) .
            ' <code>' . $redshape_easylabels_list . '</code></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    } );
    unset( $redshape_easylabels_required, $redshape_easylabels_missing, $redshape_easylabels_f );
    return;
}
unset( $redshape_easylabels_required, $redshape_easylabels_missing, $redshape_easylabels_f );

// Include the coordinator. Backend-only classes are lazy-loaded from there.
require_once REDSHAPE_EASYLABELS_PLUGIN_PATH . 'includes/class-redshape-easylabels.php';

/**
 * Load the plugin's text domain using the configured per-plugin locale.
 *
 * The plugin stores its own language preference in `plugin_language` (option),
 * independently of the WordPress site locale. This function loads the correct
 * .mo file so that all subsequent __() / _e() calls return the right language.
 *
 * Catalogs are generated at build time and bundled with the plugin.
 */
function redshape_easylabels_load_textdomain() {
    if ( ! is_admin() ) {
        return;
    }

    $options = get_option( 'redshape_easylabels_options', array() );
    $allowed = array( 'en_US', 'it_IT', 'fr_FR', 'de_DE', 'es_ES', 'ru_RU', 'zh_CN', 'ja_JP', 'ko_KR', 'hi_IN' );
    $locale  = isset( $options['plugin_language'] ) ? sanitize_text_field( $options['plugin_language'] ) : 'en_US';
    $locale  = in_array( $locale, $allowed, true ) ? $locale : 'en_US';

    $mo_file = REDSHAPE_EASYLABELS_PLUGIN_PATH . 'languages/redshape-easy-labels-' . $locale . '.mo';

    if ( file_exists( $mo_file ) ) {
        load_textdomain( 'redshape-easy-labels', $mo_file );
    }
}
add_action( 'init', 'redshape_easylabels_load_textdomain', 1 );

/**
 * Translate a string using the WordPress standard text domain.
 *
 * Thin wrapper kept for backward compatibility. It delegates catalog lookup to
 * WordPress while retaining the plugin's build-time translation source.
 *
 * @param  string $string  The string to translate (English or legacy Italian key).
 * @return string          Translated string.
 */
if ( ! function_exists( 'redshape_easylabels_cl__' ) ) {
    function redshape_easylabels_cl__( $string ) {
        return __( $string, 'redshape-easy-labels' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
    }
}

/**
 * Translate and echo a plain-text string, HTML-escaped.
 *
 * Use this whenever the translated string is pure text with NO markup.
 * Any HTML in the translation will be entity-encoded and displayed as
 * literal characters — call redshape_easylabels_cl_html_e() instead if
 * the string may contain allowed inline HTML (strong, em, code, a).
 *
 * @param string $string  The string to translate and output.
 */
if ( ! function_exists( 'redshape_easylabels_cl_e' ) ) {
    function redshape_easylabels_cl_e( $string ) {
        esc_html_e( $string, 'redshape-easy-labels' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
    }
}

/**
 * Translate and echo a string that may contain safe inline HTML.
 *
 * Runs the translated value through wp_kses() with a minimal allowlist
 * (strong, em, code, span, br, a[href|target|rel]) so that legitimate
 * markup in translations is preserved while injected scripts or unsafe
 * attributes are stripped.
 *
 * @param string $string  The string to translate and output.
 */
if ( ! function_exists( 'redshape_easylabels_cl_html_e' ) ) {
    function redshape_easylabels_cl_html_e( $string ) {
        $allowed = array(
            'strong' => array(),
            'em'     => array(),
            'code'   => array(),
            'span'   => array( 'class' => true, 'style' => true ),
            'br'     => array(),
            'a'      => array(
                'href'   => true,
                'target' => true,
                'rel'    => true,
            ),
        );
        // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.Security.EscapeOutput.OutputNotEscaped
        echo wp_kses( __( $string, 'redshape-easy-labels' ), $allowed );
    }
}

// Initialize the plugin
function redshape_easylabels_init() {
    new Redshape_Easylabels();
}
add_action('plugins_loaded', 'redshape_easylabels_init');

// Activation hook
register_activation_hook(__FILE__, 'redshape_easylabels_activate');
function redshape_easylabels_activate_site() {
    // Create default options without preset labels
    $redshape_easylabels_is_fresh_install = add_option('redshape_easylabels_options', array(
        'default_labels' => array(),
        'role_settings' => array(
            'menu_roles' => array('administrator'),
            'labels_roles' => array('administrator'),
            'notes_roles' => array('administrator'),
            'enabled_post_types' => array('post', 'page')
        ),
        'plugin_language' => 'en_US',
        'default_label_settings' => array(
            'all' => array(
                'enabled' => true,
                'name' => 'All',
                'color' => '#2271b1',
                'border_style' => 'none',
                'border_color' => '#2271b1'
            ),
            'none' => array(
                'enabled' => true,
                'name' => 'No Label',
                'color' => '#646970',
                'border_style' => 'none',
                'border_color' => '#646970'
            )
        )
    ));

    // A genuinely new installation has no plugin-owned legacy rows to import.
    // Marking it complete prevents similarly named meta from other extensions
    // being mistaken for historical Easy Labels data.
    if ( $redshape_easylabels_is_fresh_install ) {
        add_option( 'redshape_easylabels_storage_upgraded', Redshape_Easylabels_Helpers::STORAGE_SCHEMA_VERSION, '', false );
        add_option( 'redshape_easylabels_data_reconciled', Redshape_Easylabels_Helpers::DATA_SCHEMA_VERSION, '', false );
        add_option( 'redshape_easylabels_taxonomy_reconciled', Redshape_Easylabels_Helpers::TAXONOMY_SCHEMA_VERSION, '', false );
    }

    // Never reuse an object-cache key left by an earlier install.
    update_option( 'redshape_easylabels_cache_version', wp_generate_uuid4(), false );
}

function redshape_easylabels_activate( $network_wide = false ) {
    if ( is_multisite() && $network_wide ) {
        $offset = 0;
        do {
            $site_ids = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $offset ) );
            foreach ( $site_ids as $site_id ) {
                switch_to_blog( (int) $site_id );
                redshape_easylabels_activate_site();
                restore_current_blog();
            }
            $offset += count( $site_ids );
        } while ( count( $site_ids ) === 100 );
        return;
    }

    redshape_easylabels_activate_site();
}

/** Initializes future sites only when the plugin is network-active. */
function redshape_easylabels_activate_new_site( $site_or_id ) {
    if ( ! is_multisite() ) {
        return;
    }
	$blog_id = $site_or_id instanceof WP_Site
		? absint( $site_or_id->blog_id )
		: absint( $site_or_id );
	if ( ! $blog_id ) {
		return;
	}
    if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    if ( ! is_plugin_active_for_network( plugin_basename( __FILE__ ) ) ) {
        return;
    }

    switch_to_blog( absint( $blog_id ) );
    redshape_easylabels_activate_site();
    restore_current_blog();
}

// `wp_initialize_site` runs after the new site's tables exist. WordPress 5.0
// receives the legacy hook without making current versions emit deprecation notices.
if ( version_compare( $GLOBALS['wp_version'], '5.1', '>=' ) ) {
	add_action( 'wp_initialize_site', 'redshape_easylabels_activate_new_site', 200, 1 );
} else {
	add_action( 'wpmu_new_blog', 'redshape_easylabels_activate_new_site', 10, 1 );
}

// Deactivation hook
register_deactivation_hook( __FILE__, 'redshape_easylabels_deactivate' );
function redshape_easylabels_deactivate( $network_wide = false ) {
    // Flush the plugin's object-cache group so stale counts don't persist into
    // the next activation (matters for Redis / Memcached persistent caches).
    if ( is_multisite() && $network_wide ) {
        $offset = 0;
        do {
            $site_ids = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $offset ) );
            foreach ( $site_ids as $site_id ) {
                switch_to_blog( (int) $site_id );
                Redshape_Easylabels_Cache::invalidate_all();
                restore_current_blog();
            }
            $offset += count( $site_ids );
        } while ( count( $site_ids ) === 100 );
        return;
    }
    Redshape_Easylabels_Cache::invalidate_all();
}

// Add Settings link to plugin actions
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'redshape_easylabels_add_settings_link');
function redshape_easylabels_add_settings_link($links) {
    $settings_link = '<a href="' . admin_url('tools.php?page=redshape-easylabels-settings') . '">' . esc_html__('Settings', 'redshape-easy-labels') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

// Add "Check for updates" link in the plugin description row meta
add_filter( 'plugin_row_meta', 'redshape_easylabels_plugin_row_meta', 10, 2 );
function redshape_easylabels_plugin_row_meta( $links, $file ) {
    if ( plugin_basename( __FILE__ ) !== $file ) {
        return $links;
    }

    $check_url = wp_nonce_url(
        add_query_arg(
            array(
                'force-check' => '1',
                'plugin_status' => 'all',
            ),
            admin_url( 'update-core.php' )
        ),
        'upgrade-core'
    );

    $links[] = '<a href="' . esc_url( $check_url ) . '">' . esc_html__( 'Check for updates', 'redshape-easy-labels' ) . '</a>';

    return $links;
}
