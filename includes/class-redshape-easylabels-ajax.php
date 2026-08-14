<?php
/**
 * All wp_ajax_* handlers for the plugin.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Ajax {

    const MAX_LABELS            = 500;
    const MAX_LABEL_NAME_LENGTH = 100;
    const MAX_ORDER_ITEMS       = 500;
    const MAX_IMPORT_BYTES      = 1048576;
    const MAX_IMPORT_LABELS     = 500;
    const MAX_IMPORT_WIDGETS    = 50;

    // -----------------------------------------------------------------------
    // Label / note CRUD
    // -----------------------------------------------------------------------

    public function ajax_update_label() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$labels_raw = array();
		if ( isset( $_POST['labels'] ) && is_array( $_POST['labels'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every bounded item is sanitized by sanitize_label_id_list() below.
			$labels_raw = wp_unslash( $_POST['labels'] );
		}

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        if ( count( $labels_raw ) > self::MAX_ORDER_ITEMS ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Too many labels supplied' ) ) );
            return;
        }

        $labels = $this->sanitize_label_id_list( $labels_raw, self::MAX_ORDER_ITEMS );
        foreach ( $labels as $label_id ) {
            if ( ! Redshape_Easylabels_Helpers::is_valid_label_for_post_type( $label_id, $post->post_type ) ) {
                wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Invalid label ID' ) ) );
                return;
            }
        }

        $result = Redshape_Easylabels_Helpers::set_post_label_ids( $post_id, $labels, true, true );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array( 'message' => esc_html( redshape_easylabels_cl__( 'Label updated successfully' ) ) ) );
    }

    public function ajax_update_note() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$note = isset( $_POST['note'] ) && is_scalar( $_POST['note'] )
			? sanitize_textarea_field( wp_unslash( (string) $_POST['note'] ) )
			: '';

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_notes() ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        $result = Redshape_Easylabels_Helpers::set_post_note( $post_id, $note );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array( 'message' => esc_html( redshape_easylabels_cl__( 'Note saved' ) ) ) );
    }

    public function ajax_get_note() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_notes() ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
            return;
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        wp_send_json_success( array( 'note' => Redshape_Easylabels_Helpers::get_post_note( $post_id ) ) );
    }

    public function ajax_get_available_labels() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
            return;
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        $post_type = $post->post_type;
        $labels    = Redshape_Easylabels_Helpers::get_labels_for_post_type( $post_type );

        // Apply saved filter order
        $saved_order    = get_option( 'redshape_easylabels_filter_order_' . $post_type, array() );
        $labels_ordered = array();
        if ( ! empty( $saved_order ) ) {
            foreach ( $saved_order as $label_id ) {
                if ( isset( $labels[ $label_id ] ) ) {
                    $labels_ordered[ $label_id ] = $labels[ $label_id ];
                }
            }
        }
        foreach ( $labels as $id => $label ) {
            if ( ! isset( $labels_ordered[ $id ] ) ) {
                $labels_ordered[ $id ] = $label;
            }
        }

        $labels_array = array();
        foreach ( $labels_ordered as $id => $label ) {
            $labels_array[] = array( 'id' => $id, 'name' => $label['name'], 'color' => $label['color'] );
        }

        // Build taxonomy label groups for the tabbed dropdown UI.
        $taxonomy_label_groups = Redshape_Easylabels_Helpers::get_taxonomy_labels_grouped_by_taxonomy( $post_type );
        $taxonomy_groups_array = array();
        foreach ( $taxonomy_label_groups as $tax_slug => $group ) {
            $items = array();
            foreach ( $group['items'] as $tl_id => $tl ) {
                $items[] = array(
                    'id'            => $tl_id,
                    'name'          => isset( $tl['name'] )          ? $tl['name']                      : $tl_id,
                    'color'         => isset( $tl['color'] )         ? $tl['color']                     : '#cccccc',
                    'text_color'    => isset( $tl['text_color'] )    ? $tl['text_color']                : '#ffffff',
                    'border_radius' => isset( $tl['border_radius'] ) ? (int) $tl['border_radius']       : 0,
                    'border_style'  => isset( $tl['border_style'] )  ? $tl['border_style']              : 'none',
                    'border_color'  => isset( $tl['border_color'] )  ? $tl['border_color']              : '',
                );
            }
            $taxonomy_groups_array[] = array(
                'slug'  => $tax_slug,
                'name'  => $group['name'],
                'items' => $items,
            );
        }

        wp_send_json_success( array(
            'labels'              => $labels_array,
            'taxonomy_groups'     => $taxonomy_groups_array,
            'has_taxonomy_labels' => ! empty( $taxonomy_groups_array ),
        ) );
    }

    public function ajax_add_label_to_post() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$label_id = isset( $_POST['label_id'] ) && is_scalar( $_POST['label_id'] )
			? sanitize_key( wp_unslash( (string) $_POST['label_id'] ) )
			: '';

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( redshape_easylabels_cl__( 'Insufficient permissions' ) );
            return;
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_send_json_error( redshape_easylabels_cl__( 'You do not have permission' ) );
            return;
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        if ( '' === $label_id || ! Redshape_Easylabels_Helpers::is_valid_label_for_post_type( $label_id, $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid label ID' ) ) );
            return;
        }

        $result = Redshape_Easylabels_Helpers::assign_label_to_post( $post_id, $label_id, true );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array( 'message' => esc_html( redshape_easylabels_cl__( 'Label added successfully' ) ) ) );
    }

    public function ajax_remove_label_from_post() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$label_id = isset( $_POST['label_id'] ) && is_scalar( $_POST['label_id'] )
			? sanitize_key( wp_unslash( (string) $_POST['label_id'] ) )
			: '';

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
            return;
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        if ( '' === $label_id || ! Redshape_Easylabels_Helpers::is_valid_label_for_post_type( $label_id, $post->post_type ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid label ID' ) ) );
            return;
        }

        $result = Redshape_Easylabels_Helpers::remove_label_from_post( $post_id, $label_id, true );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array( 'message' => esc_html( redshape_easylabels_cl__( 'Label removed successfully' ) ) ) );
    }

    public function ajax_quick_create_label() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

        // Creating a label mutates the global plugin configuration, not just a post.
        if ( ! Redshape_Easylabels_Helpers::can_user_create_labels() ) {
            wp_send_json_error( redshape_easylabels_cl__( 'You do not have permission' ) );
            return;
        }

		$label_name = isset( $_POST['label_name'] ) && is_scalar( $_POST['label_name'] )
			? trim( sanitize_text_field( wp_unslash( (string) $_POST['label_name'] ) ) )
			: '';
		$label_color = isset( $_POST['label_color'] ) && is_scalar( $_POST['label_color'] )
			? sanitize_hex_color( wp_unslash( (string) $_POST['label_color'] ) )
			: '#007cba';
		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$post_type = isset( $_POST['post_type'] ) && is_scalar( $_POST['post_type'] )
			? sanitize_key( wp_unslash( (string) $_POST['post_type'] ) )
			: '';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $auto_assign_raw  = isset( $_POST['auto_assign'] ) ? wp_unslash( $_POST['auto_assign'] ) : false;
        $auto_assign      = in_array( $auto_assign_raw, array( true, 'true', 1, '1' ), true );

        if ( '' === $label_name ) {
            wp_send_json_error( redshape_easylabels_cl__( 'Label name is required' ) );
            return;
        }
        $label_name_length = function_exists( 'mb_strlen' ) ? mb_strlen( $label_name, 'UTF-8' ) : strlen( $label_name );
        if ( $label_name_length > self::MAX_LABEL_NAME_LENGTH ) {
            wp_send_json_error( redshape_easylabels_cl__( 'Label name is too long' ) );
            return;
        }
        if ( ! $label_color ) {
            wp_send_json_error( redshape_easylabels_cl__( 'Invalid label color' ) );
            return;
        }

        $post_type_object = $this->get_enabled_post_type_object( $post_type );
        if ( ! $post_type_object || empty( $post_type_object->cap->edit_posts ) || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
            wp_send_json_error( redshape_easylabels_cl__( 'Invalid or unavailable content type' ) );
            return;
        }

        if ( $auto_assign ) {
            $post = $post_id ? get_post( $post_id ) : null;
            if (
                ! Redshape_Easylabels_Helpers::can_user_view_labels() ||
                ! $post ||
                $post->post_type !== $post_type ||
                ! current_user_can( 'edit_post', $post_id )
            ) {
                wp_send_json_error( redshape_easylabels_cl__( 'Insufficient permissions' ) );
                return;
            }
        }

        $lock_token = Redshape_Easylabels_Helpers::acquire_reconciliation_lock();
        if ( is_wp_error( $lock_token ) ) {
            wp_send_json_error( array( 'message' => $lock_token->get_error_message() ) );
            return;
        }

        $label_key        = '';
        $assigned         = false;
        $operation_error  = null;
        $created          = false;
        try {
            // Read only after acquiring the lock so two creators cannot overwrite
            // each other's option changes or generate the same identifier.
            $options = get_option( 'redshape_easylabels_options', array() );
            $options = is_array( $options ) ? $options : array();
            $original_options = $options;
            $labels = isset( $options['default_labels'] ) && is_array( $options['default_labels'] )
                ? $options['default_labels']
                : ( isset( $options['labels'] ) && is_array( $options['labels'] ) ? $options['labels'] : array() );

            if ( count( $labels ) >= self::MAX_LABELS ) {
                $operation_error = new WP_Error( 'label_limit', redshape_easylabels_cl__( 'Maximum number of labels reached' ) );
            }

            $taxonomy_labels = isset( $options['taxonomy_labels'] ) && is_array( $options['taxonomy_labels'] )
                ? $options['taxonomy_labels']
                : array();
            if ( ! is_wp_error( $operation_error ) ) {
                foreach ( array_merge( array_values( $labels ), array_values( $taxonomy_labels ) ) as $existing_label ) {
                    if (
                        is_array( $existing_label )
                        && isset( $existing_label['name'] )
                        && is_scalar( $existing_label['name'] )
                        && 0 === strcasecmp( trim( (string) $existing_label['name'] ), $label_name )
                    ) {
                        $operation_error = new WP_Error( 'duplicate_label', redshape_easylabels_cl__( 'A label with this name already exists' ) );
                        break;
                    }
                }
            }

            if ( ! is_wp_error( $operation_error ) ) {
                $label_key = Redshape_Easylabels_Helpers::generate_label_id(
                    $label_name,
                    'label',
                    array_merge( array_keys( $labels ), array_keys( $taxonomy_labels ), $this->get_reserved_label_ids() )
                );
                $labels[ $label_key ] = array(
                    'name'       => $label_name,
                    'color'      => $label_color,
                    'post_types' => array( $post_type ),
                );
                $options['default_labels'] = $labels;
                unset( $options['labels'] );
                if ( strlen( maybe_serialize( $options ) ) > self::MAX_IMPORT_BYTES ) {
                    $operation_error = new WP_Error( 'settings_limit', redshape_easylabels_cl__( 'Settings storage limit reached' ) );
                }
            }

            if ( ! is_wp_error( $operation_error ) ) {
                $updated = update_option( 'redshape_easylabels_options', $options );
                if ( ! $updated && get_option( 'redshape_easylabels_options', array() ) !== $options ) {
                    $operation_error = new WP_Error( 'label_write_failed', redshape_easylabels_cl__( 'Could not create label' ) );
                } else {
                    $created = true;
                }
            }

            if ( $created && $auto_assign ) {
                $result = Redshape_Easylabels_Helpers::assign_label_to_post( $post_id, $label_key, true );
                if ( true !== $result ) {
                    $operation_error = is_wp_error( $result )
                        ? $result
                        : new WP_Error( 'label_assignment_failed', redshape_easylabels_cl__( 'Could not assign the new label.' ) );
                    $rolled_back = update_option( 'redshape_easylabels_options', $original_options );
                    if ( ! $rolled_back && get_option( 'redshape_easylabels_options', array() ) !== $original_options ) {
                        $operation_error = new WP_Error( 'label_rollback_failed', redshape_easylabels_cl__( 'Could not roll back the new label.' ) );
                    } else {
                        $created = false;
                    }
                } else {
                    $assigned = true;
                }
            }
        } finally {
            Redshape_Easylabels_Helpers::release_reconciliation_lock( $lock_token );
        }

        if ( is_wp_error( $operation_error ) ) {
            Redshape_Easylabels_Cache::invalidate_all();
            wp_send_json_error( array( 'message' => $operation_error->get_error_message() ) );
            return;
        }
        Redshape_Easylabels_Cache::invalidate_all();

        wp_send_json_success( array(
            'message'  => redshape_easylabels_cl__( 'Label created successfully!' ),
            'label'    => array( 'id' => $label_key, 'name' => $label_name, 'color' => $label_color ),
            'assigned' => $assigned,
        ) );
    }

    // -----------------------------------------------------------------------
    // Filter counts
    // -----------------------------------------------------------------------

    public function ajax_get_filter_counts() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_type = isset( $_POST['post_type'] ) && is_scalar( $_POST['post_type'] )
			? sanitize_key( wp_unslash( (string) $_POST['post_type'] ) )
			: '';

        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
            return;
        }

        $post_type_object = $this->get_enabled_post_type_object( $post_type );
        if ( ! $post_type_object || empty( $post_type_object->cap->edit_posts ) || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }

        $labels            = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type );
        $all_counts        = Redshape_Easylabels_Helpers::get_label_counts_for_post_type( $post_type );
        $total_posts_count = Redshape_Easylabels_Helpers::get_total_accessible_posts_count( $post_type );
        $counts_data       = array();

        foreach ( $labels as $key => $label ) {
            $count      = isset( $all_counts[ $key ] ) ? $all_counts[ $key ] : 0;
            $percentage = null;
            if ( ! empty( $label['show_percentage'] ) && $total_posts_count > 0 ) {
                $percentage = ( $count / $total_posts_count ) * 100;
            }
            $counts_data[ $key ] = array(
                'count'           => $count,
                'percentage'      => $percentage,
                'show_percentage' => ! empty( $label['show_percentage'] ),
                'show_fraction'   => ! empty( $label['show_fraction'] ),
            );
        }

        $no_label_count = Redshape_Easylabels_Helpers::get_no_label_count( $post_type );

        $counts_data['no_label'] = array(
            'count'           => (int) $no_label_count,
            'percentage'      => null,
            'show_percentage' => false,
            'show_fraction'   => false,
        );

        wp_send_json_success( array( 'counts' => $counts_data, 'total' => (int) $total_posts_count ) );
    }

    // -----------------------------------------------------------------------
    // Order management
    // -----------------------------------------------------------------------

    public function ajax_update_label_order() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) && is_scalar( $_POST['post_id'] )
			? absint( wp_unslash( $_POST['post_id'] ) )
			: 0;
		$labels_raw = array();
		if ( isset( $_POST['labels'] ) && is_array( $_POST['labels'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every bounded item is sanitized by sanitize_label_id_list() below.
			$labels_raw = wp_unslash( $_POST['labels'] );
		}

        if ( count( $labels_raw ) > self::MAX_ORDER_ITEMS ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Too many labels supplied' ) ) );
            return;
        }
        $labels = $this->sanitize_label_id_list( $labels_raw, self::MAX_ORDER_ITEMS );

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
        }
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
        }

        $post = get_post( $post_id );
        if ( ! $post || ! $this->get_enabled_post_type_object( $post->post_type ) ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Invalid or unavailable content type' ) ) );
            return;
        }

        $available_labels = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post->post_type );
        $existing_labels  = Redshape_Easylabels_Helpers::get_post_label_ids( $post_id );
        $valid_labels     = array();

        foreach ( $labels as $label_id ) {
            // This endpoint only changes order; it must never assign new labels.
            if ( isset( $available_labels[ $label_id ] ) && in_array( $label_id, $existing_labels, true ) ) {
                $valid_labels[] = $label_id;
            }
        }

        // Merge in any existing labels not included in the drag payload (e.g. taxonomy labels not draggable)
        foreach ( $existing_labels as $existing_label ) {
            if ( ! in_array( $existing_label, $valid_labels, true ) && isset( $available_labels[ $existing_label ] ) ) {
                $valid_labels[] = $existing_label;
            }
        }

        $result = Redshape_Easylabels_Helpers::set_post_label_ids( $post_id, $valid_labels );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
            return;
        }

        wp_send_json_success( array(
            'message' => esc_html( redshape_easylabels_cl__( 'Label order updated' ) ),
            'labels'  => $valid_labels,
        ) );
    }

    public function ajax_save_filter_order() {
        check_ajax_referer( 'redshape_easylabels_nonce', 'nonce' );
        if ( ! Redshape_Easylabels_Helpers::can_user_view_menu() ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
        }

		$filter_order_raw = array();
		if ( isset( $_POST['filter_order'] ) && is_array( $_POST['filter_order'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Every bounded item is sanitized by sanitize_label_id_list() below.
			$filter_order_raw = wp_unslash( $_POST['filter_order'] );
		}
		$post_type = isset( $_POST['post_type'] ) && is_scalar( $_POST['post_type'] )
			? sanitize_key( wp_unslash( (string) $_POST['post_type'] ) )
			: '';

        if ( count( $filter_order_raw ) > self::MAX_ORDER_ITEMS ) {
            wp_send_json_error( esc_html( redshape_easylabels_cl__( 'Too many labels supplied' ) ) );
            return;
        }
        $filter_order = $this->sanitize_label_id_list( $filter_order_raw, self::MAX_ORDER_ITEMS );

        $post_type_object = $this->get_enabled_post_type_object( $post_type );
        if ( ! $post_type_object || empty( $post_type_object->cap->edit_posts ) || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
            wp_die( esc_html( redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
        }

        $available_labels = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type );
        $valid_order      = array();
        foreach ( $filter_order as $label_id ) {
            if ( $label_id === '_all' || $label_id === 'no_label' || isset( $available_labels[ $label_id ] ) ) {
                $valid_order[] = $label_id;
            }
        }

        $option_name = 'redshape_easylabels_filter_order_' . $post_type;
        $lock_token  = Redshape_Easylabels_Helpers::acquire_reconciliation_lock();
        if ( is_wp_error( $lock_token ) ) {
            wp_send_json_error( array( 'message' => $lock_token->get_error_message() ) );
            return;
        }
        try {
            $updated = update_option( $option_name, $valid_order, false );
        } finally {
            Redshape_Easylabels_Helpers::release_reconciliation_lock( $lock_token );
        }
        if ( ! $updated && get_option( $option_name, array() ) !== $valid_order ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Could not save filter order.' ) ) );
            return;
        }

        wp_send_json_success( array(
            'message'     => esc_html( redshape_easylabels_cl__( 'Filter order saved' ) ),
            'order'       => $valid_order,
            'option_name' => $option_name,
        ) );
    }

    // -----------------------------------------------------------------------
    // Export / Import
    // -----------------------------------------------------------------------

    public function ajax_export_settings() {
        check_ajax_referer( 'content_labels_export', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }

        $options       = get_option( 'redshape_easylabels_options', array() );
        $filter_orders = array();
        $settings      = Redshape_Easylabels_Helpers::get_settings();
        $post_types    = isset( $settings['enabled_post_types'] ) && is_array( $settings['enabled_post_types'] )
            ? $settings['enabled_post_types']
            : array();
        foreach ( $post_types as $post_type ) {
            $post_type = sanitize_key( $post_type );
            if ( ! $post_type || ! post_type_exists( $post_type ) ) {
                continue;
            }
            $order = get_option( 'redshape_easylabels_filter_order_' . $post_type, array() );
            if ( is_array( $order ) && ! empty( $order ) ) {
                $filter_orders[ $post_type ] = array_values( $order );
            }
        }
        $export_data = array(
            'version'     => '2.0',
            'export_date' => current_time( 'Y-m-d H:i:s' ),
            'settings'    => $options,
            'filter_orders' => $filter_orders,
        );

        wp_send_json_success( array(
            'settings' => $export_data,
            'filename' => 'easy-labels-backup-' . current_time( 'Y-m-d' ) . '.json',
        ) );
    }

    public function ajax_import_settings() {
        check_ajax_referer( 'content_labels_import', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Insufficient permissions' ) ) );
            return;
        }

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is size-bounded, decoded, and normalized through a closed schema before persistence.
		$settings_json = isset( $_POST['settings'] ) && is_string( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';
        if ( ! is_string( $settings_json ) || '' === $settings_json ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'No settings provided' ) ) );
            return;
        }
        if ( strlen( $settings_json ) > self::MAX_IMPORT_BYTES ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Settings file is too large' ) ) );
            return;
        }

        $import_data = json_decode( $settings_json, true, 20 );
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $import_data ) || ! isset( $import_data['settings'] ) || ! is_array( $import_data['settings'] ) ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Invalid JSON format' ) ) );
            return;
        }

        $settings = $this->normalize_import_settings( $import_data['settings'] );
        if ( is_wp_error( $settings ) ) {
            wp_send_json_error( array( 'message' => $settings->get_error_message() ) );
            return;
        }

        $filter_orders = $this->normalize_import_filter_orders(
            isset( $import_data['filter_orders'] ) ? $import_data['filter_orders'] : array(),
            $settings
        );
        if ( is_wp_error( $filter_orders ) ) {
            wp_send_json_error( array( 'message' => $filter_orders->get_error_message() ) );
            return;
        }

        // Protect the autoloaded option even after normalization.
        if ( strlen( maybe_serialize( $settings ) ) > self::MAX_IMPORT_BYTES ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Normalized settings are too large' ) ) );
            return;
        }

        $lock_token = Redshape_Easylabels_Helpers::acquire_reconciliation_lock();
        if ( is_wp_error( $lock_token ) ) {
            wp_send_json_error( array( 'message' => $lock_token->get_error_message() ) );
            return;
        }

        $write_failed = false;
        try {
            $old_settings   = get_option( 'redshape_easylabels_options', array() );
            $all_post_types = $this->get_import_post_types();
            $old_orders     = array();
            foreach ( $all_post_types as $post_type ) {
                $old_orders[ $post_type ] = get_option( 'redshape_easylabels_filter_order_' . $post_type, null );
            }

            $updated = update_option( 'redshape_easylabels_options', $settings );
            if ( ! $updated && get_option( 'redshape_easylabels_options', array() ) !== $settings ) {
                $write_failed = true;
            }

            if ( ! $write_failed ) {
                foreach ( $all_post_types as $post_type ) {
                    $option_name = 'redshape_easylabels_filter_order_' . $post_type;
                    if ( isset( $filter_orders[ $post_type ] ) && ! empty( $filter_orders[ $post_type ] ) ) {
                        $order_updated = update_option( $option_name, $filter_orders[ $post_type ], false );
                        if ( ! $order_updated && get_option( $option_name, array() ) !== $filter_orders[ $post_type ] ) {
                            $write_failed = true;
                            break;
                        }
                    } else {
                        delete_option( $option_name );
                        if ( null !== get_option( $option_name, null ) ) {
                            $write_failed = true;
                            break;
                        }
                    }
                }
            }

            if ( $write_failed ) {
                update_option( 'redshape_easylabels_options', $old_settings );
                foreach ( $old_orders as $post_type => $old_order ) {
                    $option_name = 'redshape_easylabels_filter_order_' . $post_type;
                    if ( null === $old_order ) {
                        delete_option( $option_name );
                    } else {
                        update_option( $option_name, $old_order, false );
                    }
                }
            } else {
                Redshape_Easylabels_Helpers::queue_configuration_reconciliation( $old_settings, $settings );
            }
        } finally {
            Redshape_Easylabels_Helpers::release_reconciliation_lock( $lock_token );
        }

        if ( $write_failed ) {
            wp_send_json_error( array( 'message' => redshape_easylabels_cl__( 'Could not save imported settings' ) ) );
            return;
        }

        wp_send_json_success( array( 'message' => redshape_easylabels_cl__( 'Settings imported successfully' ) ) );
    }

    // -----------------------------------------------------------------------
    // Validation / normalization helpers
    // -----------------------------------------------------------------------

    /**
     * Return a post type only when it exists and is enabled in plugin settings.
     *
     * @param string $post_type Post type slug.
     * @return WP_Post_Type|false
     */
    private function get_enabled_post_type_object( $post_type ) {
        if ( ! is_string( $post_type ) || '' === $post_type || ! post_type_exists( $post_type ) ) {
            return false;
        }
        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return false;
        }

        $post_type_object = get_post_type_object( $post_type );
        return $post_type_object ? $post_type_object : false;
    }

    /**
     * Sanitize a bounded list of label identifiers.
     *
     * @param array $values Raw identifiers.
     * @param int   $limit  Maximum number to inspect.
     * @return array
     */
    private function sanitize_label_id_list( array $values, $limit ) {
        $sanitized = array();

        foreach ( array_slice( $values, 0, absint( $limit ) ) as $value ) {
            if ( ! is_scalar( $value ) ) {
                continue;
            }
            $label_id = sanitize_key( (string) $value );
            if ( '' !== $label_id && strlen( $label_id ) <= 191 && ! in_array( $label_id, $sanitized, true ) ) {
                $sanitized[] = $label_id;
            }
        }

        return $sanitized;
    }

    /**
     * Preflight taxonomy configuration and the taxonomy's assign_terms cap.
     * Regular labels require no additional capability.
     *
     * @param string $label_id  Label identifier.
     * @param string $post_type Post type slug.
     * @return true|WP_Error
     */
    private function validate_taxonomy_label_capability( $label_id, $post_type ) {
        $taxonomy_label = Redshape_Easylabels_Helpers::get_taxonomy_label_config( $label_id );
        if ( ! $taxonomy_label ) {
            return true;
        }

        $taxonomy = isset( $taxonomy_label['taxonomy'] ) && is_scalar( $taxonomy_label['taxonomy'] )
            ? sanitize_key( $taxonomy_label['taxonomy'] )
            : '';
        $term_id  = isset( $taxonomy_label['term_id'] ) && is_scalar( $taxonomy_label['term_id'] )
            ? absint( $taxonomy_label['term_id'] )
            : 0;

        if (
            empty( $taxonomy_label['post_type'] ) ||
            $taxonomy_label['post_type'] !== $post_type ||
            '' === $taxonomy ||
            ! taxonomy_exists( $taxonomy ) ||
            ! is_object_in_taxonomy( $post_type, $taxonomy ) ||
            ! $term_id
        ) {
            return new WP_Error( 'redshape_easylabels_invalid_taxonomy_label', redshape_easylabels_cl__( 'Invalid taxonomy label configuration' ) );
        }

        $term = get_term( $term_id, $taxonomy );
        if ( ! $term || is_wp_error( $term ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_term', redshape_easylabels_cl__( 'Invalid taxonomy term' ) );
        }

        $taxonomy_object = get_taxonomy( $taxonomy );
        if (
            ! $taxonomy_object ||
            empty( $taxonomy_object->cap->assign_terms ) ||
            ! current_user_can( $taxonomy_object->cap->assign_terms )
        ) {
            return new WP_Error( 'redshape_easylabels_cannot_assign_terms', redshape_easylabels_cl__( 'You cannot assign terms in this taxonomy' ) );
        }

        return true;
    }

    /**
     * Normalize an imported backup into the exact option schema used by the plugin.
     * Unknown keys are deliberately discarded.
     *
     * @param array $raw Raw imported settings.
     * @return array|WP_Error
     */
    private function normalize_import_settings( array $raw ) {
        $allowed_post_types = $this->get_import_post_types();
        $roles_object       = wp_roles();
        $allowed_roles      = $roles_object ? array_keys( $roles_object->roles ) : array();

        $role_settings_raw = isset( $raw['role_settings'] ) ? $raw['role_settings'] : array();
        if ( ! is_array( $role_settings_raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid role settings' ) );
        }

        $default_enabled_post_types = array_values( array_intersect( array( 'post', 'page' ), $allowed_post_types ) );
        $enabled_post_types         = isset( $role_settings_raw['enabled_post_types'] )
            ? $this->normalize_allowed_list( $role_settings_raw['enabled_post_types'], $allowed_post_types, count( $allowed_post_types ) )
            : $default_enabled_post_types;

        $role_settings = array(
            'menu_roles'         => isset( $role_settings_raw['menu_roles'] )
                ? $this->normalize_allowed_list( $role_settings_raw['menu_roles'], $allowed_roles, count( $allowed_roles ) )
                : array(),
            'labels_roles'       => isset( $role_settings_raw['labels_roles'] )
                ? $this->normalize_allowed_list( $role_settings_raw['labels_roles'], $allowed_roles, count( $allowed_roles ) )
                : array( 'administrator' ),
            'notes_roles'        => isset( $role_settings_raw['notes_roles'] )
                ? $this->normalize_allowed_list( $role_settings_raw['notes_roles'], $allowed_roles, count( $allowed_roles ) )
                : array( 'administrator' ),
            'enabled_post_types' => $enabled_post_types,
        );

        $labels_raw = isset( $raw['default_labels'] )
            ? $raw['default_labels']
            : ( isset( $raw['labels'] ) ? $raw['labels'] : array() );
        $labels = $this->normalize_import_labels( $labels_raw, $allowed_post_types );
        if ( is_wp_error( $labels ) ) {
            return $labels;
        }

        $taxonomy_labels_raw = isset( $raw['taxonomy_labels'] ) ? $raw['taxonomy_labels'] : array();
        $taxonomy_labels     = $this->normalize_import_taxonomy_labels( $taxonomy_labels_raw, $allowed_post_types, array_keys( $labels ) );
        if ( is_wp_error( $taxonomy_labels ) ) {
            return $taxonomy_labels;
        }

        $default_label_settings = $this->normalize_import_default_labels(
            isset( $raw['default_label_settings'] ) ? $raw['default_label_settings'] : array()
        );
        if ( is_wp_error( $default_label_settings ) ) {
            return $default_label_settings;
        }

        $widgets = $this->normalize_import_widgets(
            isset( $raw['dashboard_widgets'] ) ? $raw['dashboard_widgets'] : array(),
            $enabled_post_types,
            $labels + $taxonomy_labels
        );
        if ( is_wp_error( $widgets ) ) {
            return $widgets;
        }

        return array(
            'default_labels'         => $labels,
            'role_settings'          => $role_settings,
            'display_mode'           => $this->normalize_choice( isset( $raw['display_mode'] ) ? $raw['display_mode'] : '', array( 'inline', 'column', 'both' ), 'inline' ),
            'inline_style'           => $this->normalize_choice( isset( $raw['inline_style'] ) ? $raw['inline_style'] : '', array( 'complete', 'compact' ), 'complete' ),
            'column_style'           => $this->normalize_choice( isset( $raw['column_style'] ) ? $raw['column_style'] : '', array( 'complete', 'compact' ), 'complete' ),
            'show_notes_column'      => $this->normalize_choice( isset( $raw['show_notes_column'] ) ? $raw['show_notes_column'] : '', array( 'yes', 'no' ), 'yes' ),
            'plugin_language'        => $this->normalize_choice(
                isset( $raw['plugin_language'] ) ? $raw['plugin_language'] : '',
                array( 'en_US', 'it_IT', 'fr_FR', 'de_DE', 'es_ES', 'ru_RU', 'zh_CN', 'ja_JP', 'ko_KR', 'hi_IN' ),
                'en_US'
            ),
            'default_label_settings' => $default_label_settings,
            'dashboard_widgets'      => $widgets,
            'taxonomy_labels'        => $taxonomy_labels,
        );
    }

    /**
     * Validates per-post-type quick-filter order from a version 2 backup.
     *
     * @param mixed $raw      Raw filter-order map.
     * @param array $settings Already-normalized imported settings.
     * @return array|WP_Error
     */
    private function normalize_import_filter_orders( $raw, array $settings ) {
        if ( ! is_array( $raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid filter order settings' ) );
        }

        $enabled_post_types = isset( $settings['role_settings']['enabled_post_types'] )
            && is_array( $settings['role_settings']['enabled_post_types'] )
            ? $settings['role_settings']['enabled_post_types']
            : array();
        if ( count( $raw ) > count( $this->get_import_post_types() ) ) {
            return new WP_Error( 'redshape_easylabels_import_limit', redshape_easylabels_cl__( 'Too many filter order entries in backup' ) );
        }

        $normalized = array();
        foreach ( $raw as $raw_post_type => $raw_order ) {
            $post_type = is_scalar( $raw_post_type ) ? sanitize_key( (string) $raw_post_type ) : '';
            if ( ! in_array( $post_type, $enabled_post_types, true ) ) {
                continue;
            }
            if ( ! is_array( $raw_order ) || count( $raw_order ) > self::MAX_ORDER_ITEMS ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid filter order entry' ) );
            }

            $allowed = array( '_all', 'no_label' );
            foreach ( $settings['default_labels'] as $label_id => $label ) {
                if ( empty( $label['post_types'] ) || in_array( $post_type, $label['post_types'], true ) ) {
                    $allowed[] = $label_id;
                }
            }
            foreach ( $settings['taxonomy_labels'] as $label_id => $label ) {
                if ( isset( $label['post_type'] ) && $label['post_type'] === $post_type ) {
                    $allowed[] = $label_id;
                }
            }

            $normalized[ $post_type ] = array_values(
                array_intersect(
                    $this->sanitize_label_id_list( $raw_order, self::MAX_ORDER_ITEMS ),
                    array_unique( $allowed )
                )
            );
        }

        return $normalized;
    }

    /**
     * @return array Public post types supported by the settings UI.
     */
    private function get_import_post_types() {
        $post_types = get_post_types( array( 'public' => true ), 'names' );
        $post_types = is_array( $post_types ) ? array_values( $post_types ) : array();
        return array_values( array_diff( $post_types, array( 'attachment' ) ) );
    }

    /**
     * @param mixed $values  Candidate list.
     * @param array $allowed Allowlist.
     * @param int   $limit   Maximum values.
     * @return array
     */
    private function normalize_allowed_list( $values, array $allowed, $limit ) {
        if ( ! is_array( $values ) ) {
            return array();
        }

        $normalized = array();
        foreach ( array_slice( $values, 0, absint( $limit ) ) as $value ) {
            if ( ! is_scalar( $value ) ) {
                continue;
            }
            $value = sanitize_key( (string) $value );
            if ( in_array( $value, $allowed, true ) && ! in_array( $value, $normalized, true ) ) {
                $normalized[] = $value;
            }
        }
        return $normalized;
    }

    /**
     * @param mixed  $value   Candidate value.
     * @param array  $allowed Allowed values.
     * @param string $default Default value.
     * @return string
     */
    private function normalize_choice( $value, array $allowed, $default ) {
        if ( ! is_scalar( $value ) ) {
            return $default;
        }
        $value = sanitize_text_field( (string) $value );
        return in_array( $value, $allowed, true ) ? $value : $default;
    }

    /**
     * @param mixed  $value   Candidate value.
     * @param string $default Default value.
     * @param int    $limit   Character limit.
     * @return string
     */
    private function normalize_text( $value, $default, $limit ) {
        if ( ! is_scalar( $value ) ) {
            return $default;
        }
        $value = trim( sanitize_text_field( (string) $value ) );
        if ( '' === $value ) {
            return $default;
        }
        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr( $value, 0, absint( $limit ), 'UTF-8' );
        }
        return substr( $value, 0, absint( $limit ) );
    }

    /**
     * @param mixed  $value    Candidate color.
     * @param string $fallback Fallback color.
     * @return string
     */
    private function normalize_color( $value, $fallback ) {
        $color = is_scalar( $value ) ? sanitize_hex_color( (string) $value ) : null;
        return $color ? $color : $fallback;
    }

    /**
     * @param mixed $value Candidate value.
     * @return bool
     */
    private function normalize_boolean( $value ) {
        return in_array( $value, array( true, 1, '1', 'true', 'yes', 'on' ), true );
    }

    /**
     * @param mixed $value   Candidate value.
     * @param int   $minimum Minimum.
     * @param int   $maximum Maximum.
     * @param int   $default Default.
     * @return int
     */
    private function normalize_integer( $value, $minimum, $maximum, $default ) {
        if ( ! is_scalar( $value ) || ! is_numeric( $value ) ) {
            return $default;
        }
        return max( $minimum, min( $maximum, (int) $value ) );
    }

    /**
     * @param mixed $labels_raw        Raw regular-label collection.
     * @param array $allowed_post_types Allowed post types.
     * @return array|WP_Error
     */
    private function normalize_import_labels( $labels_raw, array $allowed_post_types ) {
        if ( ! is_array( $labels_raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid labels collection' ) );
        }
        if ( count( $labels_raw ) > self::MAX_IMPORT_LABELS ) {
            return new WP_Error( 'redshape_easylabels_import_limit', redshape_easylabels_cl__( 'Too many labels in backup' ) );
        }

        $labels = array();
        foreach ( $labels_raw as $raw_key => $raw_label ) {
            if ( ! is_array( $raw_label ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid label entry' ) );
            }

            $name = $this->normalize_text( isset( $raw_label['name'] ) ? $raw_label['name'] : '', '', self::MAX_LABEL_NAME_LENGTH );
            if ( '' === $name ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Every label must have a name' ) );
            }

            $base_key = is_scalar( $raw_key ) ? sanitize_key( (string) $raw_key ) : '';
            if ( '' === $base_key ) {
                $base_key = 'label_' . substr( md5( $name ), 0, 12 );
            }
            $base_key = substr( $base_key, 0, 64 );
            if ( in_array( $base_key, $this->get_reserved_label_ids(), true ) ) {
                $base_key = 'label_' . ltrim( $base_key, '_' );
            }
            $label_key = $this->get_unique_import_key( $base_key, $labels );

            if ( isset( $raw_label['post_types'] ) && ! is_array( $raw_label['post_types'] ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid label post types' ) );
            }
            $post_types = isset( $raw_label['post_types'] )
                ? $this->normalize_allowed_list( $raw_label['post_types'], $allowed_post_types, count( $allowed_post_types ) )
                : array();
            $style = $this->normalize_import_label_style( $raw_label, '#007cba' );

            $labels[ $label_key ] = array_merge(
                array( 'name' => $name ),
                $style,
                array(
                    'post_types'      => $post_types,
                    'show_percentage' => $this->normalize_boolean( isset( $raw_label['show_percentage'] ) ? $raw_label['show_percentage'] : false ),
                    'show_fraction'   => $this->normalize_boolean( isset( $raw_label['show_fraction'] ) ? $raw_label['show_fraction'] : false ),
                )
            );
        }

        return $labels;
    }

    /**
     * @param mixed $labels_raw         Raw taxonomy-label collection.
     * @param array $allowed_post_types Allowed post types.
     * @param array $reserved_keys      Regular-label keys.
     * @return array|WP_Error
     */
    private function normalize_import_taxonomy_labels( $labels_raw, array $allowed_post_types, array $reserved_keys ) {
        if ( ! is_array( $labels_raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid taxonomy labels collection' ) );
        }
        if ( count( $labels_raw ) > self::MAX_IMPORT_LABELS ) {
            return new WP_Error( 'redshape_easylabels_import_limit', redshape_easylabels_cl__( 'Too many taxonomy labels in backup' ) );
        }

        $labels    = array();
        $used_keys = array_fill_keys( array_merge( $reserved_keys, $this->get_reserved_label_ids() ), true );

        foreach ( $labels_raw as $raw_key => $raw_label ) {
            if ( ! is_array( $raw_label ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid taxonomy label entry' ) );
            }

            $name      = $this->normalize_text( isset( $raw_label['name'] ) ? $raw_label['name'] : '', '', self::MAX_LABEL_NAME_LENGTH );
            $post_type = isset( $raw_label['post_type'] ) && is_scalar( $raw_label['post_type'] ) ? sanitize_key( (string) $raw_label['post_type'] ) : '';
            $taxonomy  = isset( $raw_label['taxonomy'] ) && is_scalar( $raw_label['taxonomy'] ) ? sanitize_key( (string) $raw_label['taxonomy'] ) : '';
            $term_id   = isset( $raw_label['term_id'] ) && is_scalar( $raw_label['term_id'] ) ? absint( $raw_label['term_id'] ) : 0;

            if (
                '' === $name ||
                ! in_array( $post_type, $allowed_post_types, true ) ||
                ! taxonomy_exists( $taxonomy ) ||
                ! is_object_in_taxonomy( $post_type, $taxonomy ) ||
                ! $term_id
            ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid taxonomy label configuration' ) );
            }

            $term = get_term( $term_id, $taxonomy );
            if ( ! $term || is_wp_error( $term ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Taxonomy label references an invalid term' ) );
            }

            $base_key = is_scalar( $raw_key ) ? sanitize_key( (string) $raw_key ) : '';
            if ( '' === $base_key ) {
                $base_key = 'taxonomy_' . substr( md5( $name . '|' . $taxonomy . '|' . $term_id ), 0, 12 );
            }
            $base_key = substr( $base_key, 0, 64 );

            $label_key = $base_key;
            $counter   = 1;
            while ( isset( $used_keys[ $label_key ] ) ) {
                $label_key = substr( $base_key, 0, 58 ) . '_' . $counter++;
            }
            $used_keys[ $label_key ] = true;

            $style = $this->normalize_import_label_style( $raw_label, '#007cba' );
            $labels[ $label_key ] = array_merge(
                array( 'name' => $name ),
                $style,
                array(
                    'post_type'       => $post_type,
                    'taxonomy'        => $taxonomy,
                    'term_id'         => $term_id,
                    'show_percentage' => $this->normalize_boolean( isset( $raw_label['show_percentage'] ) ? $raw_label['show_percentage'] : false ),
                    'show_fraction'   => $this->normalize_boolean( isset( $raw_label['show_fraction'] ) ? $raw_label['show_fraction'] : false ),
                )
            );
        }

        return $labels;
    }

    /**
     * Normalize the common visual properties of regular and taxonomy labels.
     *
     * @param array  $raw_label     Raw label.
     * @param string $default_color Default background color.
     * @return array
     */
    private function normalize_import_label_style( array $raw_label, $default_color ) {
        $color        = $this->normalize_color( isset( $raw_label['color'] ) ? $raw_label['color'] : '', $default_color );
        $border_color = $this->normalize_color( isset( $raw_label['border_color'] ) ? $raw_label['border_color'] : '', $color );

        return array(
            'color'               => $color,
            'text_color'          => $this->normalize_color( isset( $raw_label['text_color'] ) ? $raw_label['text_color'] : '', '#ffffff' ),
            'border_radius'       => $this->normalize_integer( isset( $raw_label['border_radius'] ) ? $raw_label['border_radius'] : 0, 0, 50, 0 ),
            'border_style'        => $this->normalize_choice( isset( $raw_label['border_style'] ) ? $raw_label['border_style'] : '', array( 'none', 'solid', 'dashed', 'dotted', 'double' ), 'none' ),
            'border_color'        => $border_color,
            'blink'               => $this->normalize_boolean( isset( $raw_label['blink'] ) ? $raw_label['blink'] : false ),
            'blink_color2'        => $this->normalize_color( isset( $raw_label['blink_color2'] ) ? $raw_label['blink_color2'] : '', '#ffffff' ),
            'blink_text_color2'   => $this->normalize_color( isset( $raw_label['blink_text_color2'] ) ? $raw_label['blink_text_color2'] : '', '#000000' ),
            'blink_border_color2' => $this->normalize_color( isset( $raw_label['blink_border_color2'] ) ? $raw_label['blink_border_color2'] : '', $border_color ),
            'blink_duration'      => $this->normalize_integer( isset( $raw_label['blink_duration'] ) ? $raw_label['blink_duration'] : 1000, 200, 5000, 1000 ),
        );
    }

    /**
     * @param mixed $raw Raw default-label settings.
     * @return array|WP_Error
     */
    private function normalize_import_default_labels( $raw ) {
        if ( ! is_array( $raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid default label settings' ) );
        }

        $defaults = array(
            'all'  => array( 'name' => 'All', 'color' => '#2271b1', 'border_color' => '#2271b1' ),
            'none' => array( 'name' => 'No Label', 'color' => '#646970', 'border_color' => '#646970' ),
        );
        $normalized = array();

        foreach ( $defaults as $key => $fallback ) {
            $entry = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
            $normalized[ $key ] = array(
                'enabled'       => ! isset( $entry['enabled'] ) || $this->normalize_boolean( $entry['enabled'] ),
                'name'          => $this->normalize_text( isset( $entry['name'] ) ? $entry['name'] : '', $fallback['name'], self::MAX_LABEL_NAME_LENGTH ),
                'color'         => $this->normalize_color( isset( $entry['color'] ) ? $entry['color'] : '', $fallback['color'] ),
                'border_style'  => $this->normalize_choice( isset( $entry['border_style'] ) ? $entry['border_style'] : '', array( 'none', 'solid', 'dashed', 'dotted', 'double' ), 'none' ),
                'border_color'  => $this->normalize_color( isset( $entry['border_color'] ) ? $entry['border_color'] : '', $fallback['border_color'] ),
                'border_radius' => $this->normalize_integer( isset( $entry['border_radius'] ) ? $entry['border_radius'] : 0, 0, 50, 0 ),
            );
        }

        return $normalized;
    }

    /**
     * @param mixed $widgets_raw       Raw widget collection.
     * @param array $enabled_post_types Enabled imported post types.
     * @param array $labels             Normalized regular labels.
     * @return array|WP_Error
     */
    private function normalize_import_widgets( $widgets_raw, array $enabled_post_types, array $labels ) {
        if ( ! is_array( $widgets_raw ) ) {
            return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid dashboard widgets collection' ) );
        }
        if ( count( $widgets_raw ) > self::MAX_IMPORT_WIDGETS ) {
            return new WP_Error( 'redshape_easylabels_import_limit', redshape_easylabels_cl__( 'Too many dashboard widgets in backup' ) );
        }

        $widgets = array();
        foreach ( $widgets_raw as $raw_key => $raw_widget ) {
            if ( ! is_array( $raw_widget ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid dashboard widget entry' ) );
            }

            $title     = $this->normalize_text( isset( $raw_widget['title'] ) ? $raw_widget['title'] : '', '', 100 );
            $post_type = isset( $raw_widget['post_type'] ) && is_scalar( $raw_widget['post_type'] ) ? sanitize_key( (string) $raw_widget['post_type'] ) : '';
            if ( '' === $title || ! in_array( $post_type, $enabled_post_types, true ) ) {
                return new WP_Error( 'redshape_easylabels_invalid_import', redshape_easylabels_cl__( 'Invalid dashboard widget configuration' ) );
            }

            $base_key = is_scalar( $raw_key ) ? sanitize_key( (string) $raw_key ) : '';
            if ( '' === $base_key ) {
                $base_key = 'widget_' . substr( md5( $title ), 0, 12 );
            }
            $widget_key = $this->get_unique_import_key( substr( $base_key, 0, 64 ), $widgets );

            $available_label_ids = array();
            foreach ( $labels as $label_id => $label ) {
                $is_available = isset( $label['post_type'] )
                    ? $label['post_type'] === $post_type
                    : ( empty( $label['post_types'] ) || in_array( $post_type, $label['post_types'], true ) );
                if ( $is_available ) {
                    $available_label_ids[] = $label_id;
                }
            }

            $selected_labels = isset( $raw_widget['selected_labels'] ) && is_array( $raw_widget['selected_labels'] )
                ? $this->sanitize_label_id_list( $raw_widget['selected_labels'], self::MAX_ORDER_ITEMS )
                : array();
            $selected_labels = array_values( array_intersect( $selected_labels, $available_label_ids ) );

            $include_no_label = $this->normalize_boolean( isset( $raw_widget['include_no_label'] ) ? $raw_widget['include_no_label'] : false );
            $allowed_order    = $available_label_ids;
            if ( $include_no_label ) {
                $allowed_order[] = '__no_label__';
            }
            $label_order = isset( $raw_widget['label_order'] ) && is_array( $raw_widget['label_order'] )
                ? $this->sanitize_label_id_list( $raw_widget['label_order'], self::MAX_ORDER_ITEMS )
                : array();
            $label_order = array_values( array_intersect( $label_order, $allowed_order ) );

            $widgets[ $widget_key ] = array(
                'title'              => $title,
                'post_type'          => $post_type,
                'visualization_type' => $this->normalize_choice( isset( $raw_widget['visualization_type'] ) ? $raw_widget['visualization_type'] : '', array( 'pie_chart', 'donut_chart', 'bar_chart', 'list_view', 'stats_cards' ), 'pie_chart' ),
                'all_labels'         => $this->normalize_boolean( isset( $raw_widget['all_labels'] ) ? $raw_widget['all_labels'] : false ),
                'include_no_label'   => $include_no_label,
                'selected_labels'    => $selected_labels,
                'label_order'        => $label_order,
                'bar_orientation'    => $this->normalize_choice( isset( $raw_widget['bar_orientation'] ) ? $raw_widget['bar_orientation'] : '', array( 'horizontal', 'vertical' ), 'horizontal' ),
                'bar_display_mode'   => $this->normalize_choice( isset( $raw_widget['bar_display_mode'] ) ? $raw_widget['bar_display_mode'] : '', array( 'percentage', 'numeric', 'both' ), 'percentage' ),
            );
        }

        return $widgets;
    }

    /**
     * @param string $base_key Candidate key.
     * @param array  $used     Array whose keys are already occupied.
     * @return string
     */
    private function get_unique_import_key( $base_key, array $used ) {
        $key     = $base_key;
        $counter = 1;
        while ( isset( $used[ $key ] ) ) {
            $key = substr( $base_key, 0, 58 ) . '_' . $counter++;
        }
        return $key;
    }

    /** @return array Reserved identifiers used as UI/filter sentinels. */
    private function get_reserved_label_ids() {
        return array( '0', '_all', 'no_label', '__no_label__' );
    }
}
