<?php
/**
 * Uninstall cleanup for REDSHAPE Easy Labels.
 *
 * @package Redshape_Easylabels
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Removes data owned unambiguously by the plugin from the current site.
 *
 * Legacy `_content_*` keys are intentionally retained: those names were not
 * vendor-prefixed, so deleting every matching row could destroy another
 * extension's data. Version 1.6.0 copies them into namespaced storage instead.
 */
function redshape_easylabels_uninstall_site() {
    global $wpdb;

    $option_names = array(
        'redshape_easylabels_options',
        'redshape_easylabels_storage_upgraded',
        'redshape_easylabels_serialized_migration_cursor',
        'redshape_easylabels_flat_migration_cursor',
        'redshape_easylabels_note_migration_cursor',
        'redshape_easylabels_data_reconciled',
        'redshape_easylabels_reconcile_cursor',
        'redshape_easylabels_taxonomy_reconciled',
        'redshape_easylabels_taxonomy_reconcile_queue',
        'redshape_easylabels_cache_version',
        'redshape_easylabels_reconcile_lock',
        'redshape_easylabels_reconcile_generation',
    );
    foreach ( $option_names as $option_name ) {
        delete_option( $option_name );
    }

    delete_transient( 'redshape_easylabels_version_check' );

    $filter_order_like = $wpdb->esc_like( 'redshape_easylabels_filter_order_' ) . '%';
    $legacy_count_like = $wpdb->esc_like( 'redshape_easylabels_counts_' ) . '%';
    $taxonomy_retry_like = $wpdb->esc_like( 'redshape_easylabels_taxonomy_retry_' ) . '%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
            $filter_order_like,
            $legacy_count_like,
            $taxonomy_retry_like
        )
    );

    $transient_like         = $wpdb->esc_like( '_transient_redshape_easylabels_' ) . '%';
    $transient_timeout_like = $wpdb->esc_like( '_transient_timeout_redshape_easylabels_' ) . '%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $transient_like,
            $transient_timeout_like
        )
    );

    delete_post_meta_by_key( '_redshape_easylabels_label' );
    delete_post_meta_by_key( '_redshape_easylabels_note' );
    delete_post_meta_by_key( '_redshape_easylabels_orphaned_label' );
    delete_post_meta_by_key( '_redshape_easylabels_storage_migrated' );
    delete_post_meta_by_key( '_redshape_easylabels_write_recovery' );
}

if ( is_multisite() ) {
    $redshape_easylabels_offset = 0;
    do {
        $redshape_easylabels_site_ids = get_sites(
            array(
                'fields' => 'ids',
                'number' => 100,
                'offset' => $redshape_easylabels_offset,
            )
        );
        foreach ( $redshape_easylabels_site_ids as $redshape_easylabels_site_id ) {
            switch_to_blog( (int) $redshape_easylabels_site_id );
            redshape_easylabels_uninstall_site();
            restore_current_blog();
        }
        $redshape_easylabels_offset += count( $redshape_easylabels_site_ids );
    } while ( count( $redshape_easylabels_site_ids ) === 100 );
} else {
    redshape_easylabels_uninstall_site();
}
