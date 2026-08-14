<?php
/**
 * Content Labels Cache Manager
 *
 * Compatibility facade for label-count lookups and request-local invalidation.
 *
 * @package Content_Labels
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Class Redshape_Easylabels_Cache
 *
 * Provides methods for cache and invalidation of label counts.
 */
class Redshape_Easylabels_Cache {
    
    /**
     * Ottiene i post types abilitati dalle opzioni plugin con fallback retrocompatibile.
     *
     * @return array
     */
    private static function get_enabled_post_types() {
        $options = get_option('redshape_easylabels_options', array());

        if (!empty($options['role_settings']['enabled_post_types']) && is_array($options['role_settings']['enabled_post_types'])) {
            return array_values($options['role_settings']['enabled_post_types']);
        }

        // Backward compatibility con vecchia struttura opzioni.
        if (!empty($options['enabled_post_types']) && is_array($options['enabled_post_types'])) {
            return array_values($options['enabled_post_types']);
        }

        return array('post', 'page');
    }
    
    /**
     * Ottiene il conteggio di post per una label specifica
     * Aggregate caching is deliberately request-local because object-level
     * capabilities may change dynamically between requests.
     *
     * @param string $label_id ID della label
     * @param array $post_types Array di post types da considerare (default: tutti abilitati)
     * @return int Numero di post con questa label
     */
    public static function get_label_count($label_id, $post_types = array()) {
        // Helper aggregates are request-local because object capabilities can be
        // changed dynamically and must never leak through a persistent cache.
        return intval( self::calculate_label_count( $label_id, $post_types ) );
    }
    
    /**
     * Invalidates request-local aggregates for a label mutation.
     *
     * @param string $label_id ID della label da invalidare
     * @return bool
     */
    public static function invalidate_label( $label_id ) {
        unset( $label_id );
        self::bump_cache_version();
        return true;
    }
    
    /**
     * Invalida la cache per tutte le label di un post specifico
     * Da chiamare quando un post viene modificato, eliminato o cambia status.
     *
     * @param int $post_id ID del post
     */
    public static function invalidate_post_labels($post_id) {
        // Ottieni tutte le label del post (nuovo formato: una riga per label)
        $labels = get_post_meta($post_id, REDSHAPE_EASYLABELS_LABEL_META_KEY);

        // Total/no-label aggregates change even when the post has no labels
        // (creation, deletion and status transitions), so always bump once.
        self::bump_cache_version();
        return is_array( $labels ) ? count( array_unique( array_map( 'strval', $labels ) ) ) : 0;
    }
    
    /**
     * Invalida TUTTA la cache del plugin.
     *
     * Counts are capability-sensitive and therefore are never persisted across
     * requests; clearing the shared helper maps is sufficient and avoids a
     * database write on every post update.
     *
     * @return bool
     */
    public static function invalidate_all() {
        self::bump_cache_version();
        return true;
    }
    
    /**
     * Calcola il conteggio reale dal database
     *
     * @param string $label_id ID della label
     * @param array $post_types Array di post types da considerare
     * @return int Conteggio post
     */
    private static function calculate_label_count($label_id, $post_types = array()) {
        // Se nessun post type specificato, usa quelli abilitati nelle opzioni
        if (empty($post_types)) {
            $post_types = self::get_enabled_post_types();
        }

        $count = 0;
        foreach ( $post_types as $post_type ) {
            $counts = Redshape_Easylabels_Helpers::get_label_counts_for_post_type( $post_type );
            $count += isset( $counts[ $label_id ] ) ? (int) $counts[ $label_id ] : 0;
        }
        return $count;
    }
    
    /** Invalidates the helper's capability-sensitive maps for this request. */
    private static function bump_cache_version() {
        if ( class_exists( 'Redshape_Easylabels_Helpers' ) ) {
            Redshape_Easylabels_Helpers::invalidate_request_caches();
        }
    }
    
    /**
     * Ottiene statistiche sulla cache (per debug/monitoring)
     *
     * @return array Array con statistiche
     */
    public static function get_cache_stats() {
        $options = get_option( 'redshape_easylabels_options', array() );
        $labels  = isset( $options['default_labels'] ) ? $options['default_labels'] : array();

        $stats = array(
            'total_labels'  => count( $labels ),
            'cached_labels' => 0,
            'cache_hits'    => 0,
            'cache_misses'  => 0,
        );

        return $stats;
    }
}
