<?php
/**
 * Bulk-action support for assigning and removing labels in the list table.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Bulk_Actions {

    /**
     * Adds label actions to the bulk-actions dropdown.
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
        $bulk_actions['remove_content_label'] = redshape_easylabels_cl__( 'Remove label' );
        return $bulk_actions;
    }

    /**
     * Renders the label selector that appears when a label bulk action is chosen.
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
        echo '<select id="bulk_content_label" class="postform" style="margin: 0 5px;">';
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
     * Processes bulk label assignment and removal actions.
     * Hooked to `handle_bulk_actions-edit-{$post_type}`.
     *
     * @param  string $redirect_to
     * @param  string $doaction
     * @param  int[]  $post_ids
     * @return string
     */
    public function handle_bulk_label_action( $redirect_to, $doaction, $post_ids ) {
        $supported_actions = array( 'apply_content_label', 'remove_content_label' );
        if ( ! in_array( $doaction, $supported_actions, true ) || empty( $post_ids ) ) {
            return $redirect_to;
        }

        $is_remove_action = $doaction === 'remove_content_label';

        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return add_query_arg( 'bulk_content_label_error', 'forbidden', $redirect_to );
        }

        // WordPress verifies the bulk-action nonce (bulk-{post_type}s) before
        // invoking this filter, so a second nonce check here is unnecessary.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $label = isset( $_REQUEST['bulk_content_label'] ) && is_scalar( $_REQUEST['bulk_content_label'] )
            ? sanitize_key( wp_unslash( (string) $_REQUEST['bulk_content_label'] ) )
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $count = 0;
        if ( $label !== '' ) {
            foreach ( $post_ids as $post_id ) {
                $result = $is_remove_action
                    ? Redshape_Easylabels_Helpers::remove_label_from_post( $post_id, $label, true )
                    : Redshape_Easylabels_Helpers::assign_label_to_post( $post_id, $label, true );
                if ( $result === true ) {
                    $count++;
                }
            }
        }

        $notice_key = $is_remove_action ? 'bulk_content_label_removed' : 'bulk_content_label_applied';
        return add_query_arg( array( $notice_key => $count ), $redirect_to );
    }

    /**
     * Displays the success admin notice after a bulk label action.
     * Hooked to `admin_notices`.
     */
    public function bulk_label_admin_notice() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['bulk_content_label_error'] ) ) {
            echo '<div class="notice notice-error is-dismissible"><p>'
                . esc_html( redshape_easylabels_cl__( 'You do not have permission' ) )
                . '</p></div>';
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $removed_count = isset( $_REQUEST['bulk_content_label_removed'] ) && is_scalar( $_REQUEST['bulk_content_label_removed'] )
            ? absint( wp_unslash( (string) $_REQUEST['bulk_content_label_removed'] ) )
            : 0;
        $applied_count = isset( $_REQUEST['bulk_content_label_applied'] ) && is_scalar( $_REQUEST['bulk_content_label_applied'] )
            ? absint( wp_unslash( (string) $_REQUEST['bulk_content_label_applied'] ) )
            : 0;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $is_remove_notice = $removed_count > 0;
        $count            = $is_remove_notice ? $removed_count : $applied_count;

        if ( $count <= 0 ) {
            return;
        }

        if ( $is_remove_notice ) {
            $message = redshape_easylabels_cl__( 'Label removed successfully' );
        } else {
            $message = sprintf(
				/* translators: %d: number of content items that received the selected label. */
                _n( '%d label applied.', '%d labels applied.', $count, 'redshape-easy-labels' ),
                $count
            );
        }

        printf(
            '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
            esc_html( $message )
        );
    }
}
