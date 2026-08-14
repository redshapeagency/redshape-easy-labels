<?php
/**
 * Admin list-table column management.
 *
 * Handles adding the Labels and Notes columns to every enabled post-type
 * list table, and rendering their content per row.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Admin_Columns {

    /**
     * Callback for manage_{$pt}_posts_columns.
     * Only one hook per post type is registered, so no double-fire guard is needed.
     *
     * @param  array $columns
     * @return array
     */
    public function add_custom_columns_conditional( $columns ) {
        $post_type = $this->get_post_type_from_columns_hook();

        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return $columns;
        }

        return $this->add_custom_columns( $columns, $post_type );
    }

    /**
     * Callback for manage_{$pt}_posts_custom_column.
     *
     * @param string $column
     * @param int    $post_id
     */
    public function display_custom_columns_conditional( $column, $post_id ) {
        $post_type = get_post_type( $post_id );

        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return;
        }

        $this->display_custom_columns( $column, $post_id, $post_type );
    }

    /**
     * Resolves the post type while WordPress builds list-table columns.
     *
     * admin-ajax.php does not set the usual $typenow global for Quick Edit,
     * but the dynamic column hook still carries the exact post type.
     *
     * @return string
     */
    private function get_post_type_from_columns_hook() {
        $hook_name = current_filter();
        if (
            is_string( $hook_name )
            && preg_match( '/^manage_(.+)_posts_columns$/', $hook_name, $matches )
        ) {
            return sanitize_key( $matches[1] );
        }

        global $typenow;
        if ( is_string( $typenow ) && $typenow !== '' ) {
            return $typenow;
        }

        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        return $screen && ! empty( $screen->post_type ) ? (string) $screen->post_type : '';
    }

    // -----------------------------------------------------------------------
    // Core column logic
    // -----------------------------------------------------------------------

    /**
     * Appends the Labels and Notes columns to the list table.
     *
     * @param  array $columns
     * @param  string $post_type
     * @return array
     */
    public function add_custom_columns( $columns, $post_type = '' ) {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_columns() ) {
            return $columns;
        }

        if ( ! $post_type ) {
            $post_type = $this->get_post_type_from_columns_hook();
        }

        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            return $columns;
        }

        $display_mode = Redshape_Easylabels_Helpers::get_display_mode();

        if (
            ( $display_mode === 'column' || $display_mode === 'both' )
            && Redshape_Easylabels_Helpers::can_user_view_labels()
        ) {
            $columns['content_label'] = redshape_easylabels_cl__( 'Labels' );
        }

        $options           = get_option( 'redshape_easylabels_options', array() );
        $show_notes_column = isset( $options['show_notes_column'] ) ? $options['show_notes_column'] : 'yes';

        if ( $show_notes_column === 'yes' && Redshape_Easylabels_Helpers::can_user_view_notes() ) {
            $columns['content_note'] = redshape_easylabels_cl__( 'Notes' );
        }

        return $columns;
    }

    /**
     * Routes column rendering to the appropriate private method.
     *
     * @param string $column
     * @param int    $post_id
     * @param string $post_type
     */
    public function display_custom_columns( $column, $post_id, $post_type = '' ) {
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        switch ( $column ) {
            case 'content_label':
                if ( Redshape_Easylabels_Helpers::can_user_view_labels() ) {
                    $this->display_label_column( $post_id, $post_type );
                }
                break;
            case 'content_note':
                if ( Redshape_Easylabels_Helpers::can_user_view_notes() ) {
                    $this->display_note_column( $post_id );
                }
                break;
        }
    }

    // -----------------------------------------------------------------------
    // Column renderers
    // -----------------------------------------------------------------------

    /**
     * Renders the label badges for a single post row.
     *
     * @param int $post_id
     * @param string $post_type
     */
    private function display_label_column( $post_id, $post_type = '' ) {
        $post_type       = $post_type ? $post_type : get_post_type( $post_id );
        $labels          = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type );
        $assigned_labels = Redshape_Easylabels_Helpers::get_post_label_ids( $post_id );
        $column_style    = Redshape_Easylabels_Helpers::get_column_style();

        echo '<div class="content-label-wrapper" data-post-id="' . esc_attr( $post_id ) . '">';

        if ( ! empty( $assigned_labels ) ) {
            foreach ( $assigned_labels as $label_id ) {
                if ( isset( $labels[ $label_id ] ) ) {
                    $label = $labels[ $label_id ];

                    $text_color          = isset( $label['text_color'] )          ? $label['text_color']                       : '#ffffff';
                    $border_radius       = isset( $label['border_radius'] )       ? intval( $label['border_radius'] )          : 0;
                    $border_style        = isset( $label['border_style'] )        ? $label['border_style']                     : 'none';
                    $border_color        = isset( $label['border_color'] )        ? $label['border_color']                     : $label['color'];
                    $is_blink            = ! empty( $label['blink'] );
                    $blink_color2        = isset( $label['blink_color2'] )        ? $label['blink_color2']        : '#ffffff';
                    $blink_text_color2   = isset( $label['blink_text_color2'] )   ? $label['blink_text_color2']   : '#000000';
                    $blink_duration      = isset( $label['blink_duration'] )      ? intval( $label['blink_duration'] ) : 1000;
                    $blink_border_color2 = isset( $label['blink_border_color2'] ) ? $label['blink_border_color2'] : $border_color;
                    $border_css = ( $border_style === 'none' )
                        ? 'border: none;'
                        : 'border: 2px ' . esc_attr( $border_style ) . ' ' . esc_attr( $border_color ) . ';';

                    if ( $column_style === 'compact' ) {
                        $compact_style = 'background-color: ' . esc_attr( $label['color'] ) . '; width: 20px; height: 20px; border-radius: 50%; display: inline-block; margin-right: 6px; cursor: pointer; ' . $border_css;
                        if ( $is_blink ) {
                            $compact_style .= ' --blink-color1: ' . esc_attr( $label['color'] ) . '; --blink-text-color1: ' . esc_attr( $text_color ) . '; --blink-color2: ' . esc_attr( $blink_color2 ) . '; --blink-text-color2: ' . esc_attr( $blink_text_color2 ) . '; --blink-border-color1: ' . esc_attr( $border_color ) . '; --blink-border-color2: ' . esc_attr( $blink_border_color2 ) . '; --blink-duration: ' . $blink_duration . 'ms;';
                        }
                        $compact_class = 'content-label-badge content-label-compact' . ( $is_blink ? ' label-blink' : '' );
                        echo '<span class="' . esc_attr( $compact_class ) . '"'
                            . ' style="' . esc_attr( $compact_style ) . '"'
                            . ' data-label-id="' . esc_attr( $label_id ) . '"'
                            . ' data-post-id="' . esc_attr( $post_id ) . '"'
                            . ' title="' . esc_attr( $label['name'] ) . ' - ' . esc_attr( redshape_easylabels_cl__( 'Click to remove' ) ) . '">'
                            . '</span>';
                    } else {
                        $complete_style = 'background-color: ' . esc_attr( $label['color'] ) . '; color: ' . esc_attr( $text_color ) . '; border-radius: ' . $border_radius . 'px; ' . $border_css;
                        if ( $is_blink ) {
                            $complete_style .= ' --blink-color1: ' . esc_attr( $label['color'] ) . '; --blink-text-color1: ' . esc_attr( $text_color ) . '; --blink-color2: ' . esc_attr( $blink_color2 ) . '; --blink-text-color2: ' . esc_attr( $blink_text_color2 ) . '; --blink-border-color1: ' . esc_attr( $border_color ) . '; --blink-border-color2: ' . esc_attr( $blink_border_color2 ) . '; --blink-duration: ' . $blink_duration . 'ms;';
                        }
                        $complete_class = 'content-label-badge' . ( $is_blink ? ' label-blink' : '' );
                        echo '<span class="' . esc_attr( $complete_class ) . '"'
                            . ' style="' . esc_attr( $complete_style ) . '"'
                            . ' data-label-id="' . esc_attr( $label_id ) . '"'
                            . ' data-post-id="' . esc_attr( $post_id ) . '"'
                            . ' title="' . esc_attr( redshape_easylabels_cl__( 'Click to remove' ) ) . '">'
                            . esc_html( $label['name'] )
                            . '</span>';
                    }
                }
            }
        }

        echo '<button type="button" class="add-label-btn" data-post-id="' . esc_attr( $post_id ) . '" title="' . esc_attr( redshape_easylabels_cl__( 'Add label' ) ) . '">+</button>';
        echo '<div class="labels-dropdown"></div>';
        echo '</div>';
    }

    /**
     * Renders the notes editor widget for a single post row.
     *
     * @param int $post_id
     */
    private function display_note_column( $post_id ) {
        $note = Redshape_Easylabels_Helpers::get_post_note( $post_id );

        echo '<div class="content-note-wrapper modern-note-editor" data-post-id="' . esc_attr( $post_id ) . '">';
        echo '<div class="note-input-container">';
        echo '<textarea class="content-note-field modern-note-field" data-post-id="' . esc_attr( $post_id ) . '" rows="2"'
            . ' placeholder="' . esc_attr( redshape_easylabels_cl__( 'Add note' ) . '...' ) . '">';
        echo esc_textarea( $note );
        echo '</textarea>';
        echo '<div class="note-actions">';
        echo '<button type="button" class="content-note-save note-btn note-btn-save" data-post-id="' . esc_attr( $post_id ) . '"'
            . ' title="' . esc_attr( redshape_easylabels_cl__( 'Save note' ) ) . '" style="display: none;">';
        echo '<span class="dashicons dashicons-media-default"></span>';
        echo '</button>';
        echo '<button type="button" class="content-note-clear note-btn note-btn-clear" data-post-id="' . esc_attr( $post_id ) . '"'
            . ' title="' . esc_attr( redshape_easylabels_cl__( 'Clear note' ) ) . '">';
        echo '<span class="dashicons dashicons-dismiss"></span>';
        echo '</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
}
