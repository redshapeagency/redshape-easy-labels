<?php
/**
 * Labels & Notes meta box on the post-edit screen.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Meta_Box {

    /**
     * Registers the meta box for all enabled post types.
     * Hooked to `add_meta_boxes`.
     */
    public function add_meta_box() {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_metabox() ) {
            return;
        }

        $settings            = Redshape_Easylabels_Helpers::get_settings();
        $enabled_post_types  = isset( $settings['enabled_post_types'] )
            ? $settings['enabled_post_types']
            : array( 'post', 'page' );

        add_meta_box(
            'content-labels-meta-box',
            redshape_easylabels_cl__( 'Labels and Internal Notes' ),
            array( $this, 'display_meta_box' ),
            $enabled_post_types,
            'side',
            'high'
        );
    }

    /**
     * Renders the meta-box content.
     *
     * @param WP_Post $post
     */
    public function display_meta_box( $post ) {
        wp_nonce_field( 'content_labels_meta_box', 'redshape_easylabels_nonce' );

        $current_labels        = Redshape_Easylabels_Helpers::get_post_label_ids( $post->ID );
        $current_note          = Redshape_Easylabels_Helpers::get_post_note( $post->ID );
        $labels                = Redshape_Easylabels_Helpers::get_labels_for_post_type( $post->post_type );
        $taxonomy_label_groups = Redshape_Easylabels_Helpers::get_taxonomy_labels_grouped_by_taxonomy( $post->post_type );
        $has_taxonomy_labels   = ! empty( $taxonomy_label_groups );
        $all_labels            = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post->post_type );

        echo '<div class="content-labels-metabox">';

        // ----- Labels section -----
        if ( Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            echo '<input type="hidden" name="redshape_easylabels_labels_present" value="1">';
            echo '<div class="content-labels-section">';
            echo '<div class="content-labels-section-header">';
            echo '<div class="content-labels-section-icon"><span class="dashicons dashicons-tag"></span></div>';
            echo '<h4 class="content-labels-section-title">' . esc_html( redshape_easylabels_cl__( 'Content Labels' ) ) . '</h4>';
            echo '</div>';

            echo '<div class="content-label-wrapper metabox-labels" data-post-id="' . esc_attr( $post->ID ) . '">';

            if ( ! empty( $current_labels ) ) {
                foreach ( $current_labels as $label_key ) {
                    if ( isset( $all_labels[ $label_key ] ) ) {
                        $mb_label      = $all_labels[ $label_key ];
                        $mb_text_color        = isset( $mb_label['text_color'] )          ? $mb_label['text_color']                       : '#ffffff';
                        $mb_br                = isset( $mb_label['border_radius'] )       ? intval( $mb_label['border_radius'] )          : 0;
                        $mb_border_style      = isset( $mb_label['border_style'] )        ? $mb_label['border_style']                     : 'none';
                        $mb_border_color      = isset( $mb_label['border_color'] )        ? $mb_label['border_color']                     : $mb_label['color'];
                        $mb_blink             = ! empty( $mb_label['blink'] );
                        $mb_border_css        = ( $mb_border_style === 'none' )
                            ? 'border: none;'
                            : 'border: 2px ' . esc_attr( $mb_border_style ) . ' ' . esc_attr( $mb_border_color ) . ';';
                        $mb_style             = 'background-color: ' . esc_attr( $mb_label['color'] ) . '; color: ' . esc_attr( $mb_text_color ) . '; border-radius: ' . $mb_br . 'px; ' . $mb_border_css;
                        if ( $mb_blink ) {
                            $mb_bc2          = isset( $mb_label['blink_color2'] )        ? $mb_label['blink_color2']        : '#ffffff';
                            $mb_btc2         = isset( $mb_label['blink_text_color2'] )   ? $mb_label['blink_text_color2']   : '#000000';
                            $mb_bdur         = isset( $mb_label['blink_duration'] )      ? intval( $mb_label['blink_duration'] ) : 1000;
                            $mb_bbc2         = isset( $mb_label['blink_border_color2'] ) ? $mb_label['blink_border_color2'] : $mb_border_color;
                            $mb_style       .= ' --blink-color1: ' . esc_attr( $mb_label['color'] ) . '; --blink-text-color1: ' . esc_attr( $mb_text_color ) . '; --blink-color2: ' . esc_attr( $mb_bc2 ) . '; --blink-text-color2: ' . esc_attr( $mb_btc2 ) . '; --blink-border-color1: ' . esc_attr( $mb_border_color ) . '; --blink-border-color2: ' . esc_attr( $mb_bbc2 ) . '; --blink-duration: ' . $mb_bdur . 'ms;';
                        }
                        $mb_class = 'content-label-badge' . ( $mb_blink ? ' label-blink' : '' );
                        echo '<span class="' . esc_attr( $mb_class ) . '" style="' . esc_attr( $mb_style ) . '" data-label-id="' . esc_attr( $label_key ) . '" data-post-id="' . esc_attr( $post->ID ) . '">';
                        echo esc_html( $mb_label['name'] );
                        echo '</span>';
                    }
                }
            }

            echo '<button type="button" class="add-label-btn metabox-add-btn" data-post-id="' . esc_attr( $post->ID ) . '">';
            echo '<span class="dashicons dashicons-plus-alt2"></span>';
            echo '</button>';

            echo '<div class="labels-dropdown metabox-dropdown"' . ( $has_taxonomy_labels ? ' data-has-taxonomy-labels="1"' : '' ) . '>';
            foreach ( $labels as $key => $label ) {
                if ( ! in_array( $key, $current_labels, true ) ) {
                    echo '<div class="labels-dropdown-item" data-label-id="' . esc_attr( $key ) . '" data-label-name="' . esc_attr( $label['name'] ) . '" data-label-color="' . esc_attr( $label['color'] ) . '">';
                    echo '<div class="label-color-preview" style="background-color: ' . esc_attr( $label['color'] ) . '"></div>';
                    echo '<span class="label-name">' . esc_html( $label['name'] ) . '</span>';
                    echo '</div>';
                }
            }
            foreach ( $taxonomy_label_groups as $tax_slug => $group ) {
                foreach ( $group['items'] as $tl_id => $tl ) {
                    if ( ! in_array( $tl_id, $current_labels, true ) ) {
                        $tl_name  = isset( $tl['name'] )  ? $tl['name']  : $tl_id;
                        $tl_color = isset( $tl['color'] ) ? $tl['color'] : '#cccccc';
                        echo '<div class="labels-dropdown-item" data-label-id="' . esc_attr( $tl_id ) . '" data-label-name="' . esc_attr( $tl_name ) . '" data-label-color="' . esc_attr( $tl_color ) . '" data-group="' . esc_attr( $tax_slug ) . '">';
                        echo '<div class="label-color-preview" style="background-color: ' . esc_attr( $tl_color ) . '"></div>';
                        echo '<span class="label-name">' . esc_html( $tl_name ) . '</span>';
                        echo '</div>';
                    }
                }
            }
            echo '</div>';
            echo '</div>';

            // Hidden fields that JS keeps in sync
            echo '<div style="display: none;" id="content_labels_hidden_fields">';
            if ( ! empty( $current_labels ) ) {
                foreach ( $current_labels as $label_key ) {
                    echo '<input type="hidden" name="content_labels[]" value="' . esc_attr( $label_key ) . '" data-label="' . esc_attr( $label_key ) . '">';
                }
            }
            echo '</div>';

            echo '<p class="content-labels-help">' . esc_html( redshape_easylabels_cl__( '💡 Click on the + to add labels or type to search...' ) ) . '</p>';
            echo '</div>';
        }

        // ----- Notes section -----
        if ( Redshape_Easylabels_Helpers::can_user_view_notes() ) {
            echo '<input type="hidden" name="redshape_easylabels_note_present" value="1">';
            echo '<div class="content-labels-section">';
            echo '<div class="content-labels-section-header">';
            echo '<div class="content-labels-section-icon"><span class="dashicons dashicons-edit-page"></span></div>';
            echo '<h4 class="content-labels-section-title">' . esc_html( redshape_easylabels_cl__( 'Internal Notes' ) ) . '</h4>';
            echo '</div>';

            echo '<div class="content-note-wrapper modern-note-editor" data-post-id="' . esc_attr( $post->ID ) . '">';
            echo '<textarea id="content_note" name="content_note" class="content-labels-textarea content-note-field" data-post-id="' . esc_attr( $post->ID ) . '" placeholder="' . esc_attr( redshape_easylabels_cl__( 'Write your internal notes here...' ) ) . '">';
            echo esc_textarea( $current_note );
            echo '</textarea>';
            echo '</div>';
            echo '<p class="content-labels-help">' . esc_html( redshape_easylabels_cl__( '💡 These notes are visible only in the backend and help you organize your work.' ) ) . '</p>';
            echo '</div>';
        }

        // ----- No permissions -----
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() && ! Redshape_Easylabels_Helpers::can_user_view_notes() ) {
            echo '<div class="content-labels-no-permissions">';
            echo '<div class="no-permissions-icon"><span class="dashicons dashicons-lock"></span></div>';
            echo '<p>' . esc_html( redshape_easylabels_cl__( 'You do not have permission to view labels and notes' ) ) . '</p>';
            echo '</div>';
        }

        echo '</div>';
    }

    /**
     * Saves labels and note from the meta box.
     * Hooked to `save_post`.
     *
     * @param int $post_id
     */
    public function save_meta_box( $post_id ) {
        if (
            ! isset( $_POST['redshape_easylabels_nonce'] )
            || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['redshape_easylabels_nonce'] ) ), 'content_labels_meta_box' )
        ) {
            return;
        }

        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
            return;
        }

        $post_type = get_post_type( $post_id );
        if ( ! current_user_can( 'edit_post', $post_id ) || ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return;
        }

        // Each permission controls only its own payload. The explicit markers
        // distinguish an intentionally empty field from a section not rendered.
        if (
            Redshape_Easylabels_Helpers::can_user_view_labels()
            && isset( $_POST['redshape_easylabels_labels_present'] )
        ) {
            $labels = array();
            if ( isset( $_POST['content_labels'] ) && is_array( $_POST['content_labels'] ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                $submitted = wp_unslash( $_POST['content_labels'] );
                foreach ( $submitted as $label_id ) {
                    $label_id = sanitize_key( $label_id );
                    if ( Redshape_Easylabels_Helpers::is_valid_label_for_post_type( $label_id, $post_type ) ) {
                        $labels[] = $label_id;
                    }
                }
            }

            // Taxonomy labels follow term relationships. Preserve their current
            // values here so a stale classic-metabox payload cannot undo REST edits.
            $old_labels          = Redshape_Easylabels_Helpers::get_post_label_ids( $post_id );
            $taxonomy_label_ids  = array_keys( Redshape_Easylabels_Helpers::get_taxonomy_labels_for_post_type( $post_type ) );
            $taxonomy_assignments = array_values( array_intersect( $old_labels, $taxonomy_label_ids ) );
            Redshape_Easylabels_Helpers::set_post_label_ids( $post_id, array_merge( $labels, $taxonomy_assignments ) );
        }

        if (
            Redshape_Easylabels_Helpers::can_user_view_notes()
            && isset( $_POST['redshape_easylabels_note_present'] )
            && isset( $_POST['content_note'] )
        ) {
			$note = is_scalar( $_POST['content_note'] )
				? sanitize_textarea_field( wp_unslash( (string) $_POST['content_note'] ) )
				: '';
			Redshape_Easylabels_Helpers::set_post_note( $post_id, $note );
        }
    }
}
