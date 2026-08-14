<?php
/**
 * Bulk-action support: "Apply Label" action in the list table.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Bulk_Actions {

    /**
     * Adds "Apply label" to the bulk-actions dropdown.
     * Hooked to `bulk_actions-edit-{$post_type}`.
     *
     * @param  array $bulk_actions
     * @return array
     */
    public function register_bulk_label_action( $bulk_actions ) {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return $bulk_actions;
        }
        $bulk_actions['apply_content_label'] = redshape_easylabels_cl__( 'Apply label' );
        return $bulk_actions;
    }

    /**
     * Renders the label selector that appears when "Apply label" is chosen.
     * Hooked to `restrict_manage_posts`.
     */
    public function add_bulk_label_selector() {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return;
        }

        global $typenow;
        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $typenow ) ) {
            return;
        }

        $labels = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $typenow );

        echo '<span id="bulk-label-selector" style="display: none;">';
        echo '<select name="bulk_content_label" id="bulk_content_label" class="postform" style="margin: 0 5px;">';
        echo '<option value="">' . esc_html( redshape_easylabels_cl__( 'Select label' ) ) . '</option>';

        foreach ( $labels as $key => $label ) {
            printf(
                '<option value="%s" data-color="%s">%s</option>',
                esc_attr( $key ),
                esc_attr( $label['color'] ),
                esc_html( $label['name'] )
            );
        }

        echo '</select>';
        echo '<input type="submit" id="bulk-label-confirm" class="button" value="' . esc_attr( redshape_easylabels_cl__( 'Apply' ) ) . '" style="margin-right: 5px;" disabled />';
        echo '<button type="button" id="bulk-label-cancel" class="button">' . esc_html( redshape_easylabels_cl__( '✕' ) ) . '</button>';
        echo '</span>';
    }

    /**
     * Processes the bulk "Apply label" action.
     * Hooked to `handle_bulk_actions-edit-{$post_type}`.
     *
     * @param  string $redirect_to
     * @param  string $doaction
     * @param  int[]  $post_ids
     * @return string
     */
    public function handle_bulk_label_action( $redirect_to, $doaction, $post_ids ) {
        if ( $doaction !== 'apply_content_label' || empty( $post_ids ) ) {
            return $redirect_to;
        }

        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return add_query_arg( 'bulk_content_label_error', 'forbidden', $redirect_to );
        }

        // WordPress verifies the bulk-action nonce (bulk-{post_type}s) before
        // invoking this filter, so a second nonce check here is unnecessary.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $label = isset( $_REQUEST['bulk_content_label'] )
            ? sanitize_key( wp_unslash( $_REQUEST['bulk_content_label'] ) )
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $count = 0;
        if ( $label !== '' ) {
            foreach ( $post_ids as $post_id ) {
                $result = Redshape_Easylabels_Helpers::assign_label_to_post( $post_id, $label, true );
                if ( $result === true ) {
                    $count++;
                }
            }
        }

        return add_query_arg( array( 'bulk_content_label_applied' => $count ), $redirect_to );
    }

    /**
     * Displays the success admin notice after a bulk apply.
     * Hooked to `admin_notices`.
     */
    public function bulk_label_admin_notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['bulk_content_label_error'] ) ) {
            echo '<div class="notice notice-error is-dismissible"><p>'
                . esc_html( redshape_easylabels_cl__( 'The selected label could not be applied.' ) )
                . '</p></div>';
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( empty( $_REQUEST['bulk_content_label_applied'] ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $count = intval( $_REQUEST['bulk_content_label_applied'] );
        if ( $count > 0 ) {
            $message = sprintf(
				/* translators: %d: number of content items that received the selected label. */
                _n( '%d label applied.', '%d labels applied.', $count, 'redshape-easy-labels' ),
                $count
            );
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html( $message )
            );
        }
    }
}
