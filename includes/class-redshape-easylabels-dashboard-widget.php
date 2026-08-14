<?php
/**
 * Dashboard widget: post-by-label statistics charts.
 *
 * @since 1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Dashboard_Widget {
    public function register_dashboard_widgets() {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            return;
        }

        $options = get_option('redshape_easylabels_options', array());
        $widgets = isset($options['dashboard_widgets']) ? $options['dashboard_widgets'] : array();
        
        if (empty($widgets)) {
            return;
        }
        
        foreach ($widgets as $widget_key => $widget_data) {
            // Verifica che il widget abbia almeno titolo e post_type
            if (empty($widget_data['title']) || empty($widget_data['post_type'])) {
                continue;
            }
            
            // Registra il widget
            wp_add_dashboard_widget(
                'redshape_easylabels_widget_' . $widget_key,
                esc_html($widget_data['title']),
                array($this, 'render_dashboard_widget'),
                null,
                array('widget_data' => $widget_data, 'widget_key' => $widget_key),
                'normal',
                'high'
            );
        }
    }
    
    /**
     * Renderizza un dashboard widget
     */
    public function render_dashboard_widget($post, $args) {
        if ( ! Redshape_Easylabels_Helpers::can_user_view_labels() ) {
            echo '<p>' . esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) . '</p>';
            return;
        }

        $widget_data = isset($args['args']['widget_data']) ? $args['args']['widget_data'] : array();
        
        if (empty($widget_data)) {
            echo '<p>' . esc_html(Redshape_Easylabels_I18n::translate('Widget configuration error')) . '</p>';
            return;
        }
        
        $post_type = sanitize_key( $widget_data['post_type'] );
        if ( ! Redshape_Easylabels_Helpers::is_post_type_enabled( $post_type ) ) {
            echo '<p>' . esc_html( redshape_easylabels_cl__( 'Widget configuration error' ) ) . '</p>';
            return;
        }
        $visualization_type = isset($widget_data['visualization_type']) ? $widget_data['visualization_type'] : 'pie_chart';
        $all_labels = !empty($widget_data['all_labels']);
        $include_no_label = !empty($widget_data['include_no_label']);
        $selected_labels = isset($widget_data['selected_labels']) ? $widget_data['selected_labels'] : array();
        $label_order = isset($widget_data['label_order']) ? $widget_data['label_order'] : array();
        $bar_orientation = isset($widget_data['bar_orientation']) ? $widget_data['bar_orientation'] : 'horizontal';
        $bar_display_mode = isset($widget_data['bar_display_mode']) ? $widget_data['bar_display_mode'] : 'percentage';
        
        // Ottieni impostazioni label di default per nome e colore di "No Label"
        $default_label_settings = Redshape_Easylabels_Helpers::get_default_label_settings();
        $no_label_name = isset($default_label_settings['none']['name']) ? $default_label_settings['none']['name'] : Redshape_Easylabels_I18n::translate('No Label');
        $no_label_color = isset($default_label_settings['none']['color']) ? $default_label_settings['none']['color'] : '#646970';
        
        // Ottieni le label disponibili per questo post type
        $all_available_labels = Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $post_type );
        $filtered_labels = array();
        
        // Se c'è label_order, usalo come fonte delle label selezionate (con priorità)
        $labels_to_include = !empty($label_order) && !$all_labels ? $label_order : $selected_labels;
        
        // Se all_labels è true, usa tutte le label compatibili con il post_type
        if ($all_labels) {
            foreach ($all_available_labels as $label_key => $label) {
                $label_post_types = isset($label['post_types']) ? $label['post_types'] : array();
                
                if (empty($label_post_types) || in_array($post_type, $label_post_types)) {
                    $filtered_labels[$label_key] = $label;
                }
            }
        } else {
            // Usa label_order se presente, altrimenti selected_labels
            foreach ($labels_to_include as $label_key) {
                if (isset($all_available_labels[$label_key])) {
                    $label = $all_available_labels[$label_key];
                    $label_post_types = isset($label['post_types']) ? $label['post_types'] : array();
                    
                    // Verifica compatibilità con post_type
                    if (empty($label_post_types) || in_array($post_type, $label_post_types)) {
                        $filtered_labels[$label_key] = $label;
                    }
                }
            }
        }
        
        // Se label_order è presente e include __no_label__, aggiungilo a filtered_labels nella posizione corretta
        if (!empty($label_order) && $include_no_label && in_array('__no_label__', $label_order)) {
            // Trova la posizione di __no_label__ in label_order
            $temp_filtered = array();
            foreach ($label_order as $key) {
                if ($key === '__no_label__') {
                    // Aggiungi un placeholder per __no_label__
                    $temp_filtered['__no_label__'] = array('name' => $no_label_name, 'color' => $no_label_color);
                } elseif (isset($filtered_labels[$key])) {
                    $temp_filtered[$key] = $filtered_labels[$key];
                }
            }
            $filtered_labels = $temp_filtered;
        } elseif ($include_no_label && empty($label_order)) {
            // Se non c'è label_order, aggiungi __no_label__ alla fine
            $filtered_labels['__no_label__'] = array('name' => $no_label_name, 'color' => $no_label_color);
        }
        
        // Single GROUP BY query for all label counts — avoids N separate queries
        // (one per label). The _content_label meta stores plain label-id strings,
        // so no maybe_unserialize() loop is needed.
        $all_label_counts = Redshape_Easylabels_Helpers::get_label_counts_for_post_type( $post_type );

        // Ottieni i conteggi per ogni label
        $label_counts = array();
        $total_posts = 0;

        foreach ($filtered_labels as $label_key => $label) {
            if ($label_key === '__no_label__') {
                $count = $this->get_posts_count_without_labels($post_type);
            } else {
                $count = isset( $all_label_counts[ $label_key ] ) ? $all_label_counts[ $label_key ] : 0;
            }
            $label_counts[$label_key] = $count;
            $total_posts += $count;
        }
        
        // Ottieni il totale di post per questo content type
        $total_posts_in_type = $this->get_total_posts_count($post_type);
        
        // Renderizza il widget in base al tipo di visualizzazione
        $widget_id = isset($args['args']['widget_key']) ? 'widget_' . sanitize_key($args['args']['widget_key']) : 'widget_' . wp_rand();
        
        echo '<div class="redshape-easylabels-dashboard-widget" data-widget-id="' . esc_attr($widget_id) . '" style="padding: 12px;">';
        
        switch ($visualization_type) {
            case 'pie_chart':
                $this->render_pie_chart($label_counts, $filtered_labels, $include_no_label, $total_posts_in_type, $widget_id, $post_type);
                break;
            case 'donut_chart':
                $this->render_donut_chart($label_counts, $filtered_labels, $include_no_label, $total_posts_in_type, $widget_id, $post_type);
                break;
            case 'bar_chart':
                $this->render_bar_chart($label_counts, $filtered_labels, $include_no_label, $total_posts_in_type, $bar_orientation, $bar_display_mode, $post_type);
                break;
            case 'list_view':
                $this->render_list_view($label_counts, $filtered_labels, $post_type, $include_no_label, $total_posts_in_type);
                break;
            case 'stats_cards':
                $this->render_stats_cards($label_counts, $filtered_labels, $include_no_label, $total_posts_in_type, $post_type);
                break;
        }
        
        echo '</div>';
    }
    
    /**
     * Renderizza un grafico a torta (CSS puro) con interattività
     */
    private function render_pie_chart($label_counts, $labels, $include_no_label, $total_posts_in_type, $widget_id, $post_type) {
        $total = array_sum($label_counts);
        
        if ($total === 0) {
            echo '<p style="text-align: center; color: #666;">' . esc_html(Redshape_Easylabels_I18n::translate('No data available')) . '</p>';
            return;
        }
        
        // Genera l'ID univoco per questo widget
        $chart_id = 'chart_' . $widget_id;
        
        echo '<div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">';
        
        // Container del grafico con canvas
        echo '<div style="position: relative; width: 280px; height: 280px;">';
        echo '<canvas id="' . esc_attr($chart_id) . '" width="560" height="560" style="width: 280px; height: 280px;"></canvas>';
        echo '<div id="' . esc_attr($chart_id) . '_center" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; pointer-events: none;">';
        echo '<div style="font-size: 36px; font-weight: 700; color: #333; line-height: 1;">' . absint($total) . '</div>';
        echo '<div style="font-size: 11px; color: #999; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 4px;">' . esc_html(Redshape_Easylabels_I18n::translate('Total')) . '</div>';
        echo '</div>';
        echo '</div>';
        
        // Legenda interattiva
        echo '<div style="flex: 1; min-width: 200px;">';
        
        $index = 0;
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $percentage = round(($count / $total_posts_in_type) * 100, 1);
            
            $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999999';
            $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
            
            echo '<div class="chart-legend-item" data-index="' . absint($index) . '" style="display: flex; align-items: center; margin-bottom: 10px; cursor: pointer; transition: opacity 0.3s;" onclick="redshapeToggleChartData(\'' . esc_attr($chart_id) . '\', ' . absint($index) . ', this)">';
            echo '<span class="legend-color" style="width: 18px; height: 18px; border-radius: 3px; background: ' . esc_attr($color) . '; margin-right: 10px; flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></span>';
            echo '<span style="flex: 1; font-weight: 500;">' . esc_html($name) . '</span>';
            echo '<span style="font-weight: 600; color: #333;">' . absint($count) . '</span>';
            echo '<span style="margin-left: 8px; font-size: 13px; color: #999;">(' . esc_html($percentage) . '%)</span>';
            echo '</div>';
            
            $index++;
        }
        
        echo '</div>';
        echo '</div>';
        
        // Prepara array di label_keys per click handler (solo quelle con count > 0)
        $label_keys = array();
        foreach ($label_counts as $label_key => $count) {
            if ($count > 0) {
                $label_keys[] = $label_key;
            }
        }
        
        // JavaScript per il grafico
        $this->render_pie_chart_script($chart_id, $label_counts, $labels, $include_no_label, $total_posts_in_type, $post_type, $label_keys);
    }
    
    /**
     * Renderizza un grafico donut con anelli concentrici
     */
    private function render_donut_chart($label_counts, $labels, $include_no_label, $total_posts_in_type, $widget_id, $post_type) {
        $total = array_sum($label_counts);
        
        if ($total === 0) {
            echo '<p style="text-align: center; color: #666;">' . esc_html(Redshape_Easylabels_I18n::translate('No data available')) . '</p>';
            return;
        }
        
        // Genera l'ID univoco per questo widget
        $chart_id = 'chart_' . $widget_id;
        
        echo '<div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">';
        
        // Container del grafico con canvas
        echo '<div style="position: relative; width: 280px; height: 280px;">';
        echo '<canvas id="' . esc_attr($chart_id) . '" width="560" height="560" style="width: 280px; height: 280px;"></canvas>';
        echo '<div id="' . esc_attr($chart_id) . '_center" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; pointer-events: none;">';
        echo '<div style="font-size: 36px; font-weight: 700; color: #333; line-height: 1;">' . absint($total_posts_in_type) . '</div>';
        echo '<div style="font-size: 11px; color: #999; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 4px;">' . esc_html(Redshape_Easylabels_I18n::translate('Total')) . '</div>';
        echo '</div>';
        echo '</div>';
        
        // Legenda interattiva
        echo '<div style="flex: 1; min-width: 200px;">';
        
        $index = 0;
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $percentage = round(($count / $total_posts_in_type) * 100, 1);
            
            $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999';
            $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
            
            echo '<div class="chart-legend-item" data-index="' . absint($index) . '" style="display: flex; align-items: center; margin-bottom: 10px; cursor: pointer; transition: opacity 0.3s;" onclick="redshapeToggleDonutRing(\'' . esc_attr($chart_id) . '\', ' . absint($index) . ', this)">';
            echo '<span class="legend-color" style="width: 18px; height: 18px; border-radius: 3px; background: ' . esc_attr($color) . '; margin-right: 10px; flex-shrink: 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></span>';
            echo '<span style="flex: 1; font-weight: 500;">' . esc_html($name) . '</span>';
            echo '<span style="font-weight: 600; color: #333;">' . absint($count) . '</span>';
            echo '<span style="margin-left: 8px; font-size: 13px; color: #999;">(' . esc_html($percentage) . '%)</span>';
            echo '</div>';
            
            $index++;
        }
        
        echo '</div>';
        echo '</div>';
        
        // Prepara array di label_keys per click handler (solo quelle con count > 0)
        $label_keys = array();
        foreach ($label_counts as $label_key => $count) {
            if ($count > 0) {
                $label_keys[] = $label_key;
            }
        }
        
        // JavaScript per il grafico donut con anelli
        $this->render_donut_rings_script($chart_id, $label_counts, $labels, $include_no_label, $total_posts_in_type, $post_type, $label_keys);
    }
    
    /**
     * Renderizza un grafico a barre
     */
    private function render_bar_chart($label_counts, $labels, $include_no_label, $total_posts_in_type, $orientation = 'horizontal', $display_mode = 'percentage', $post_type = 'post') {
        $total = array_sum($label_counts);
        $max = max(array_merge($label_counts, array(1)));
        
        if ($total === 0) {
            echo '<p style="text-align: center; color: #666;">' . esc_html(Redshape_Easylabels_I18n::translate('No data available')) . '</p>';
            return;
        }
        
        $is_vertical = ($orientation === 'vertical');
        $is_numeric = ($display_mode === 'numeric');
        $is_both = ($display_mode === 'both');
        
        if ($is_vertical) {
            // Vertical bars con scala
            echo '<div style="display: flex; gap: 15px;">';
            
            // Scala a sinistra - allineata con area delle barre (280px utili da padding-top 20px)
            echo '<div style="position: relative; width: 50px; height: 300px;">';
            echo '<div style="position: absolute; top: 20px; right: 5px; height: 280px; width: 100%;">';
            
            // Mostra 5 livelli (100%, 75%, 50%, 25%, 0%) - posizionati dall'alto dentro i 280px
            for ($i = 4; $i >= 0; $i--) {
                $scale_percentage = ($i * 25);
                $scale_numeric = round(($total_posts_in_type * $scale_percentage) / 100);
                
                // Posizione all'interno dei 280px: 100% in alto (0px), 0% in basso (280px)
                $top_position = round(280 - ($scale_percentage * 280 / 100));
                
                if ($is_both) {
                    echo '<div style="position: absolute; top: ' . absint($top_position) . 'px; right: 0; font-size: 11px; color: #999; text-align: right; line-height: 1; transform: translateY(-50%);">' . absint($scale_numeric) . ' <span style="font-size: 9px;">(' . absint($scale_percentage) . '%)</span></div>';
                } elseif ($is_numeric) {
                    echo '<div style="position: absolute; top: ' . absint($top_position) . 'px; right: 0; font-size: 11px; color: #999; text-align: right; line-height: 1; transform: translateY(-50%);">' . absint($scale_numeric) . '</div>';
                } else {
                    echo '<div style="position: absolute; top: ' . absint($top_position) . 'px; right: 0; font-size: 11px; color: #999; text-align: right; line-height: 1; transform: translateY(-50%);">' . absint($scale_percentage) . '%</div>';
                }
            }
            
            echo '</div>'; // fine area 280px
            echo '</div>'; // fine container scala
            
            // Container delle barre
            echo '<div style="flex: 1; display: flex; align-items: flex-end; justify-content: space-around; height: 300px; gap: 12px; padding: 20px 10px 10px;">';
            
            foreach ($label_counts as $label_key => $count) {
                if ($count === 0) continue;
                
                // Base su totale per valori e altezza barra
                $percentage = round(($count / $total_posts_in_type) * 100, 1);
                $bar_height = round(($count / $total_posts_in_type) * 100);
                
                $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999';
                $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
                
                if ($is_both) {
                    $display_value = absint($count) . ' / ' . absint($total_posts_in_type) . ' <span style="font-weight: 400;">(' . esc_html($percentage) . '%)</span>';
                } elseif ($is_numeric) {
                    $display_value = absint($count) . ' / ' . absint($total_posts_in_type);
                } else {
                    $display_value = esc_html($percentage) . '%';
                }
                
                // Calcola altezza in pixel (massimo 280px del container utile)
                $bar_height_px = round(($count / $total_posts_in_type) * 280);
                $filter_key = ($label_key === '__no_label__') ? 'no_label' : $label_key;
                $url = 'edit.php?post_type=' . urlencode($post_type) . '&redshape_easylabels_filter=' . urlencode($filter_key) . '&content_label_filter=' . urlencode($filter_key);
                
                echo '<a href="' . esc_url(admin_url($url)) . '" style="text-decoration: none; flex: 1; display: flex; flex-direction: column; align-items: center; min-width: 60px; outline: none;">';
                echo '<div style="font-weight: 600; font-size: 13px; color: ' . esc_attr($color) . '; margin-bottom: 8px;">' . wp_kses_post($display_value) . '</div>';
                echo '<div style="width: 100%; height: ' . absint($bar_height_px) . 'px; background: linear-gradient(180deg, ' . esc_attr($this->lighten_color($color, 20)) . ', ' . esc_attr($color) . '); border-radius: 6px 6px 0 0; transition: height 0.5s ease-out, opacity 0.2s; box-shadow: 0 -2px 8px rgba(0,0,0,0.1); position: relative; cursor: pointer;" onmouseover="this.style.opacity=0.8" onmouseout="this.style.opacity=1"></div>';
                echo '<div style="font-size: 11px; color: #666; margin-top: 8px; text-align: center; word-break: break-word;">' . esc_html($name) . '</div>';
                echo '</a>';
            }
            
            echo '</div>'; // fine container barre
            echo '</div>'; // fine container con scala
        } else {
            // Horizontal bars (basate sul totale)
            foreach ($label_counts as $label_key => $count) {
                if ($count === 0) continue;
                
                // Base su totale per valori e larghezza barra
                $percentage = round(($count / $total_posts_in_type) * 100, 1);
                $bar_width = round(($count / $total_posts_in_type) * 100);
                
                $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999';
                $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
                
                if ($is_both) {
                    $display_value = '<span style="color: ' . esc_attr($color) . ';">' . absint($count) . '</span> <span style="color: #999;">/ ' . absint($total_posts_in_type) . '</span> <span style="font-weight: 400; color: #999;">(' . esc_html($percentage) . '%)</span>';
                } elseif ($is_numeric) {
                    $display_value = '<span style="color: ' . esc_attr($color) . ';">' . absint($count) . '</span> <span style="color: #999;">/ ' . absint($total_posts_in_type) . '</span>';
                } else {
                    $display_value = absint($count) . ' <span style="font-weight: 400; color: #999;">(' . esc_html($percentage) . '%)</span>';
                }
                
                $filter_key = ($label_key === '__no_label__') ? 'no_label' : $label_key;
                $url = 'edit.php?post_type=' . urlencode($post_type) . '&redshape_easylabels_filter=' . urlencode($filter_key) . '&content_label_filter=' . urlencode($filter_key);
                
                echo '<div style="margin-bottom: 16px;">';
                echo '<div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">';
                echo '<div style="display: flex; align-items: center; gap: 8px;">';
                echo '<span style="width: 12px; height: 12px; border-radius: 2px; background: ' . esc_attr($color) . '; flex-shrink: 0;"></span>';
                echo '<span style="font-weight: 500; font-size: 14px;">' . esc_html($name) . '</span>';
                echo '</div>';
                echo '<span style="font-weight: 600; font-size: 14px;">' . wp_kses_post($display_value) . '</span>';
                echo '</div>';
                echo '<a href="' . esc_url(admin_url($url)) . '" style="text-decoration: none; display: block; outline: none;">';
                echo '<div style="width: 100%; height: 28px; background: #f5f5f5; border-radius: 6px; overflow: hidden; box-shadow: inset 0 1px 3px rgba(0,0,0,0.05); cursor: pointer; transition: opacity 0.2s;" onmouseover="this.style.opacity=0.8" onmouseout="this.style.opacity=1">';
                echo '<div style="width: ' . esc_attr($bar_width) . '%; height: 100%; background: linear-gradient(90deg, ' . esc_attr($color) . ', ' . esc_attr($this->lighten_color($color, 20)) . '); transition: width 0.5s ease-out; box-shadow: 0 0 8px rgba(0,0,0,0.1);"></div>';
                echo '</div>';
                echo '</a>';
                echo '</div>';
            }
        }
    }
    
    /**
     * Renderizza una vista lista
     */
    private function render_list_view($label_counts, $labels, $post_type, $include_no_label, $total_posts_in_type) {
        $total = array_sum($label_counts);
        
        if ($total === 0) {
            echo '<p style="text-align: center; color: #666;">' . esc_html(Redshape_Easylabels_I18n::translate('No data available')) . '</p>';
            return;
        }
        
        echo '<div style="overflow-x: auto;">';
        echo '<table style="width: 100%; border-collapse: collapse; background: #fff;">';
        echo '<thead><tr style="background: #f8f9fa; border-bottom: 2px solid #dee2e6;">';
        echo '<th style="text-align: left; padding: 12px; font-weight: 600; color: #495057;">' . esc_html(Redshape_Easylabels_I18n::translate('Label')) . '</th>';
        echo '<th style="text-align: right; padding: 12px; font-weight: 600; color: #495057;">' . esc_html(Redshape_Easylabels_I18n::translate('Count')) . '</th>';
        echo '<th style="text-align: right; padding: 12px; font-weight: 600; color: #495057;">%</th>';
        echo '<th style="text-align: right; padding: 12px; font-weight: 600; color: #495057;"></th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $percentage = round(($count / $total_posts_in_type) * 100, 1);
            $bar_width = $percentage;
            
            $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999';
            $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
            
            $filter_key = ($label_key === '__no_label__') ? 'no_label' : $label_key;
            $url = 'edit.php?post_type=' . urlencode($post_type) . '&redshape_easylabels_filter=' . urlencode($filter_key) . '&content_label_filter=' . urlencode($filter_key);
            
            echo '<tr style="border-bottom: 1px solid #e9ecef; transition: background 0.2s; cursor: pointer;" onmouseover="this.style.background=\'#f8f9fa\'" onmouseout="this.style.background=\'transparent\'" onclick="window.location.href=\'' . esc_url(admin_url($url)) . '\'">';
            echo '<td style="padding: 12px;">';
            echo '<div style="display: flex; align-items: center; gap: 8px;">';
            echo '<span style="display: inline-block; width: 14px; height: 14px; border-radius: 3px; background: ' . esc_attr($color) . '; flex-shrink: 0;"></span>';
            echo '<span style="font-weight: 500;">' . esc_html($name) . '</span>';
            echo '</div>';
            echo '</td>';
            echo '<td style="text-align: right; padding: 12px; font-weight: 600;"><span style="color: ' . esc_attr($color) . ';">' . absint($count) . '</span> <span style="color: #999;">/ ' . absint($total_posts_in_type) . '</span></td>';
            echo '<td style="text-align: right; padding: 12px; font-weight: 600; color: #6c757d;">' . esc_html($percentage) . '%</td>';
            echo '<td style="padding: 12px; width: 100px;">';
            echo '<div style="width: 100%; height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden;">';
            echo '<div style="width: ' . esc_attr($bar_width) . '%; height: 100%; background: ' . esc_attr($color) . '; transition: width 0.3s;"></div>';
            echo '</div>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    /**
     * Renderizza card statistiche
     */
    private function render_stats_cards($label_counts, $labels, $include_no_label, $total_posts_in_type, $post_type = 'post') {
        $total = array_sum($label_counts);
        
        if ($total === 0) {
            echo '<p style="text-align: center; color: #666;">' . esc_html(Redshape_Easylabels_I18n::translate('No data available')) . '</p>';
            return;
        }
        
        echo '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">';
        
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $percentage = round(($count / $total_posts_in_type) * 100, 1);
            
            $color = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999';
            $name = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
            
            $light_color = $this->lighten_color($color, 90);
            $filter_key = ($label_key === '__no_label__') ? 'no_label' : $label_key;
            $url = 'edit.php?post_type=' . urlencode($post_type) . '&redshape_easylabels_filter=' . urlencode($filter_key) . '&content_label_filter=' . urlencode($filter_key);
            
            echo '<a href="' . esc_url(admin_url($url)) . '" style="text-decoration: none; display: block; outline: none;">';
            echo '<div style="padding: 20px; background: linear-gradient(135deg, ' . esc_attr($light_color) . ' 0%, #fff 100%); border-left: 4px solid ' . esc_attr($color) . '; border-radius: 10px; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.08); transition: transform 0.2s, box-shadow 0.2s; cursor: pointer;" onmouseover="this.style.transform=\'translateY(-4px)\'; this.style.boxShadow=\'0 6px 20px rgba(0,0,0,0.12)\'" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 4px 12px rgba(0,0,0,0.08)\'">';
            echo '<div style="font-size: 36px; font-weight: 700; margin-bottom: 8px; line-height: 1;"><span style="color: ' . esc_attr($color) . ';">' . absint($count) . '</span> <span style="font-size: 20px; color: #999;">/ ' . absint($total_posts_in_type) . '</span></div>';
            echo '<div style="font-size: 13px; color: #666; font-weight: 500; margin-bottom: 10px; min-height: 32px; display: flex; align-items: center; justify-content: center;">' . esc_html($name) . '</div>';
            echo '<div style="display: flex; align-items: center; justify-content: center; gap: 6px;">';
            echo '<div style="flex: 1; height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden;">';
            echo '<div style="width: ' . esc_attr($percentage) . '%; height: 100%; background: ' . esc_attr($color) . '; transition: width 0.5s ease-out;"></div>';
            echo '</div>';
            echo '<span style="font-size: 13px; font-weight: 600; color: ' . esc_attr($color) . '; min-width: 45px; text-align: right;">' . esc_html($percentage) . '%</span>';
            echo '</div>';
            echo '</div>';
            echo '</a>';
        }
        
        echo '</div>';
    }
    
    /**
     * Ottiene il conteggio di post senza labels
     */
    private function get_posts_count_without_labels($post_type) {
        return Redshape_Easylabels_Helpers::get_no_label_count( $post_type );
    }
    
    /**
     * Ottiene il conteggio totale di post per un tipo di contenuto
     */
    private function get_total_posts_count($post_type) {
        return Redshape_Easylabels_Helpers::get_total_accessible_posts_count( $post_type );
    }
    
    /**
     * Schiarisce un colore hex
     */
    private function lighten_color($hex, $percent) {
        $hex = str_replace('#', '', $hex);
        
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        
        $r = min(255, $r + ($percent / 100 * (255 - $r)));
        $g = min(255, $g + ($percent / 100 * (255 - $g)));
        $b = min(255, $b + ($percent / 100 * (255 - $b)));
        
        return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
    }
    
    /**
     * Renderizza lo script JavaScript per il grafico a torta
     */
    private function render_pie_chart_script($chart_id, $label_counts, $labels, $include_no_label, $total_posts_in_type, $post_type, $label_keys) {
        $data = array();
        $colors = array();
        $label_names = array();
        
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $data[] = $count;
            $colors[] = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999999';
            $label_names[] = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
        }
        
        ?>
        <script>
        (function() {
            var canvas = document.getElementById('<?php echo esc_js($chart_id); ?>');
            if (!canvas) return;
            
            var ctx = canvas.getContext('2d');
            var centerX = 280;
            var centerY = 280;
            var radius = 240;
            var total = <?php echo absint($total_posts_in_type); ?>;
            
            // Anti-aliasing
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            
            var chartData = {
                labels: <?php echo wp_json_encode($label_names); ?>,
                values: <?php echo wp_json_encode($data); ?>,
                colors: <?php echo wp_json_encode($colors); ?>,
                total: total
            };
            
            var animationProgress = {};
            for (var i = 0; i < chartData.values.length; i++) {
                animationProgress[i] = 0;
            }
            
            function drawPieChart(hiddenIndices, animate) {
                ctx.clearRect(0, 0, 560, 560);
                
                var visibleIndices = [];
                var visibleTotal = 0;
                
                for (var i = 0; i < chartData.values.length; i++) {
                    if (!hiddenIndices || hiddenIndices.length === 0 || hiddenIndices.indexOf(i) === -1) {
                        visibleIndices.push(i);
                        visibleTotal += chartData.values[i];
                    }
                }
                
                if (visibleIndices.length === 0 || visibleTotal === 0) {
                    return 0;
                }
                
                var currentAngle = -0.5 * Math.PI;
                
                for (var j = 0; j < visibleIndices.length; j++) {
                    var i = visibleIndices[j];
                    var value = chartData.values[i];
                    var sliceAngle = (value / visibleTotal) * 2 * Math.PI;
                    
                    // Animazione
                    var currentProgress = animate ? animationProgress[i] : 1;
                    var endAngle = currentAngle + (sliceAngle * currentProgress);
                    
                    if (currentProgress > 0) {
                        // Ombra per profondità
                        ctx.shadowColor = 'rgba(0, 0, 0, 0.1)';
                        ctx.shadowBlur = 10;
                        ctx.shadowOffsetX = 0;
                        ctx.shadowOffsetY = 3;
                        
                        ctx.beginPath();
                        ctx.arc(centerX, centerY, radius, currentAngle, endAngle, false);
                        ctx.lineTo(centerX, centerY);
                        ctx.closePath();
                        
                        // Gradiente radiale
                        var gradient = ctx.createRadialGradient(centerX, centerY, 0, centerX, centerY, radius);
                        gradient.addColorStop(0, lightenColor(chartData.colors[i], 20));
                        gradient.addColorStop(0.6, chartData.colors[i]);
                        gradient.addColorStop(1, darkenColor(chartData.colors[i], 15));
                        
                        ctx.fillStyle = gradient;
                        ctx.fill();
                        
                        // Bordo bianco
                        ctx.shadowColor = 'transparent';
                        ctx.strokeStyle = 'rgba(255, 255, 255, 0.9)';
                        ctx.lineWidth = 4;
                        ctx.stroke();
                    }
                    
                    currentAngle = currentAngle + sliceAngle;
                }
                
                // Cerchio centrale per effetto depth
                ctx.shadowColor = 'rgba(0, 0, 0, 0.15)';
                ctx.shadowBlur = 20;
                ctx.shadowOffsetX = 0;
                ctx.shadowOffsetY = 0;
                
                ctx.beginPath();
                ctx.arc(centerX, centerY, 85, 0, 2 * Math.PI);
                
                var centerGradient = ctx.createRadialGradient(centerX, centerY - 25, 0, centerX, centerY, 85);
                centerGradient.addColorStop(0, '#ffffff');
                centerGradient.addColorStop(1, '#f8f9fa');
                ctx.fillStyle = centerGradient;
                ctx.fill();
                
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = '#e0e0e0';
                ctx.lineWidth = 2;
                ctx.stroke();
                
                return visibleTotal;
            }
            
            function lightenColor(color, percent) {
                var num = parseInt(color.replace('#', ''), 16);
                var r = Math.min(255, ((num >> 16) & 0xff) + Math.floor(((255 - ((num >> 16) & 0xff)) * percent) / 100));
                var g = Math.min(255, ((num >> 8) & 0xff) + Math.floor(((255 - ((num >> 8) & 0xff)) * percent) / 100));
                var b = Math.min(255, (num & 0xff) + Math.floor(((255 - (num & 0xff)) * percent) / 100));
                return '#' + ('000000' + ((r << 16) | (g << 8) | b).toString(16)).slice(-6);
            }
            
            function darkenColor(color, percent) {
                var num = parseInt(color.replace('#', ''), 16);
                var r = Math.max(0, ((num >> 16) & 0xff) - Math.floor((((num >> 16) & 0xff) * percent) / 100));
                var g = Math.max(0, ((num >> 8) & 0xff) - Math.floor((((num >> 8) & 0xff) * percent) / 100));
                var b = Math.max(0, (num & 0xff) - Math.floor(((num & 0xff) * percent) / 100));
                return '#' + ('000000' + ((r << 16) | (g << 8) | b).toString(16)).slice(-6);
            }
            
            function animate() {
                var allComplete = true;
                for (var i = 0; i < chartData.values.length; i++) {
                    if (animationProgress[i] < 1) {
                        animationProgress[i] = Math.min(1, animationProgress[i] + 0.04);
                        allComplete = false;
                    }
                }
                
                drawPieChart([], true);
                
                if (!allComplete) {
                    requestAnimationFrame(animate);
                }
            }
            
            // Avvia animazione iniziale
            requestAnimationFrame(animate);
            
            // Salva i dati per l'interattività
            window['chartData_<?php echo esc_js($chart_id); ?>'] = {
                data: chartData,
                ctx: ctx,
                draw: drawPieChart,
                hiddenIndices: [],
                animationProgress: animationProgress
            };
            
            // Click handler per navigare alla pagina filtrata
            canvas.style.cursor = 'pointer';
            canvas.addEventListener('click', function(event) {
                var rect = canvas.getBoundingClientRect();
                var scaleX = 560 / rect.width;
                var scaleY = 560 / rect.height;
                var x = (event.clientX - rect.left) * scaleX;
                var y = (event.clientY - rect.top) * scaleY;
                
                var dx = x - centerX;
                var dy = y - centerY;
                var distance = Math.sqrt(dx * dx + dy * dy);
                
                // Verifica se il click è sulla torta (fuori dal cerchio centrale)
                if (distance > 85 && distance < radius) {
                    var angle = Math.atan2(dy, dx);
                    if (angle < 0) angle += 2 * Math.PI;
                    
                    // Normalizza per partire da -90 gradi (top)
                    angle = angle + 0.5 * Math.PI;
                    if (angle > 2 * Math.PI) angle -= 2 * Math.PI;
                    
                    // Trova quale slice è stata cliccata
                    var currentAngle = 0;
                    var labelKeys = <?php echo wp_json_encode($label_keys); ?>;
                    var postType = <?php echo wp_json_encode($post_type); ?>;
                    
                    // Calcola il totale visibile
                    var visibleTotal = 0;
                    for (var k = 0; k < chartData.values.length; k++) {
                        if (window['chartData_<?php echo esc_js($chart_id); ?>'].hiddenIndices.indexOf(k) === -1) {
                            visibleTotal += chartData.values[k];
                        }
                    }
                    
                    for (var i = 0; i < chartData.values.length; i++) {
                        if (window['chartData_<?php echo esc_js($chart_id); ?>'].hiddenIndices.indexOf(i) !== -1) continue;
                        
                        var sliceAngle = (chartData.values[i] / visibleTotal) * 2 * Math.PI;
                        
                        if (angle >= currentAngle && angle < currentAngle + sliceAngle) {
                            var labelKey = labelKeys[i];
                            var filterKey = (labelKey === '__no_label__') ? 'no_label' : labelKey;
                            var url = 'edit.php?post_type=' + postType + '&redshape_easylabels_filter=' + filterKey + '&content_label_filter=' + filterKey;
                            window.location.href = url;
                            return;
                        }
                        
                        currentAngle += sliceAngle;
                    }
                }
            });
        })();
        </script>
        <?php
    }
    
    /**
     * Renderizza lo script JavaScript per il grafico donut con anelli concentrici
     */
    private function render_donut_rings_script($chart_id, $label_counts, $labels, $include_no_label, $total_posts_in_type, $post_type, $label_keys) {
        $data = array();
        $colors = array();
        $label_names = array();
        
        foreach ($label_counts as $label_key => $count) {
            if ($count === 0) continue;
            
            $data[] = $count;
            $colors[] = isset($labels[$label_key]['color']) ? $labels[$label_key]['color'] : '#999999';
            $label_names[] = isset($labels[$label_key]['name']) ? $labels[$label_key]['name'] : ($label_key === '__no_label__' ? Redshape_Easylabels_I18n::translate('No Label') : $label_key);
        }
        
        ?>
        <script>
        // Definisci le funzioni globali se non esistono
        if (typeof window.redshapeToggleDonutRing === 'undefined') {
            window.redshapeToggleDonutRing = function(chartId, index, legendElement) {
                var donutDataKey = 'donutData_' + chartId;
                var donutInfo = window[donutDataKey];
                
                if (!donutInfo) return;
                
                var hiddenIndices = donutInfo.hiddenIndices || [];
                var indexPosition = hiddenIndices.indexOf(index);
                
                if (indexPosition > -1) {
                    hiddenIndices.splice(indexPosition, 1);
                    legendElement.style.transition = 'all 0.3s ease';
                    legendElement.style.opacity = '1';
                    legendElement.style.textDecoration = 'none';
                    legendElement.style.transform = 'scale(1)';
                } else {
                    hiddenIndices.push(index);
                    legendElement.style.transition = 'all 0.3s ease';
                    legendElement.style.opacity = '0.35';
                    legendElement.style.textDecoration = 'line-through';
                    legendElement.style.transform = 'scale(0.95)';
                }
                
                donutInfo.hiddenIndices = hiddenIndices;
                
                var canvas = donutInfo.ctx.canvas;
                canvas.style.transition = 'opacity 0.15s ease-out';
                canvas.style.opacity = '0.7';
                
                setTimeout(function() {
                    donutInfo.draw(hiddenIndices, false);
                    canvas.style.opacity = '1';
                }, 150);
            };
        }
        
        if (typeof window.redshapeToggleChartData === 'undefined') {
            window.redshapeToggleChartData = function(chartId, index, legendElement) {
                var chartDataKey = 'chartData_' + chartId;
                var chartInfo = window[chartDataKey];
                
                if (!chartInfo) return;
                
                var hiddenIndices = chartInfo.hiddenIndices || [];
                var indexPosition = hiddenIndices.indexOf(index);
                
                if (indexPosition > -1) {
                    hiddenIndices.splice(indexPosition, 1);
                    legendElement.style.transition = 'all 0.3s ease';
                    legendElement.style.opacity = '1';
                    legendElement.style.textDecoration = 'none';
                    legendElement.style.transform = 'scale(1)';
                } else {
                    hiddenIndices.push(index);
                    legendElement.style.transition = 'all 0.3s ease';
                    legendElement.style.opacity = '0.35';
                    legendElement.style.textDecoration = 'line-through';
                    legendElement.style.transform = 'scale(0.95)';
                }
                
                chartInfo.hiddenIndices = hiddenIndices;
                
                var canvas = chartInfo.ctx.canvas;
                canvas.style.transition = 'opacity 0.15s ease-out';
                canvas.style.opacity = '0.7';
                
                setTimeout(function() {
                    var newTotal = chartInfo.draw(hiddenIndices, false);
                    
                    var centerElement = document.getElementById(chartId + '_center');
                    if (centerElement) {
                        var totalDiv = centerElement.querySelector('div:first-child');
                        if (totalDiv) {
                            totalDiv.textContent = newTotal;
                        }
                    }
                    
                    canvas.style.opacity = '1';
                }, 150);
            };
        }
        
        (function() {
            var canvas = document.getElementById('<?php echo esc_js($chart_id); ?>');
            if (!canvas) return;
            
            var ctx = canvas.getContext('2d');
            
            // Alta risoluzione per Retina display
            var dpr = window.devicePixelRatio || 1;
            var centerX = 280;
            var centerY = 280;
            var maxRadius = 240;
            var minRadius = 85;
            var total = <?php echo absint($total_posts_in_type); ?>;
            
            // Anti-aliasing
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            
            var chartData = {
                labels: <?php echo wp_json_encode($label_names); ?>,
                values: <?php echo wp_json_encode($data); ?>,
                colors: <?php echo wp_json_encode($colors); ?>,
                total: total
            };
            
            var animationProgress = {};
            for (var i = 0; i < chartData.values.length; i++) {
                animationProgress[i] = 0;
            }
            
            function drawDonutRings(hiddenIndices, animate) {
                ctx.clearRect(0, 0, 560, 560);
                
                var visibleIndices = [];
                for (var i = 0; i < chartData.values.length; i++) {
                    if (!hiddenIndices || hiddenIndices.indexOf(i) === -1) {
                        visibleIndices.push(i);
                    }
                }
                
                if (visibleIndices.length === 0) {
                    return;
                }
                
                var ringThickness = (maxRadius - minRadius) / visibleIndices.length;
                
                for (var ringIndex = 0; ringIndex < visibleIndices.length; ringIndex++) {
                    var i = visibleIndices[ringIndex];
                    var value = chartData.values[i];
                    var percentage = value / total;
                    
                    // Animazione
                    var currentProgress = animate ? animationProgress[i] : 1;
                    var endAngle = -0.5 * Math.PI + (percentage * 2 * Math.PI * currentProgress);
                    
                    var outerRadius = maxRadius - (ringIndex * ringThickness);
                    var innerRadius = outerRadius - ringThickness + 4;
                    
                    // Ombra per profondità
                    ctx.shadowColor = 'rgba(0, 0, 0, 0.1)';
                    ctx.shadowBlur = 8;
                    ctx.shadowOffsetX = 0;
                    ctx.shadowOffsetY = 2;
                    
                    // Disegna la parte colorata
                    if (currentProgress > 0) {
                        ctx.beginPath();
                        ctx.arc(centerX, centerY, outerRadius, -0.5 * Math.PI, endAngle, false);
                        ctx.arc(centerX, centerY, innerRadius, endAngle, -0.5 * Math.PI, true);
                        ctx.closePath();
                        
                        // Gradiente radiale
                        var gradient = ctx.createRadialGradient(centerX, centerY, innerRadius, centerX, centerY, outerRadius);
                        gradient.addColorStop(0, lightenColor(chartData.colors[i], 15));
                        gradient.addColorStop(0.5, chartData.colors[i]);
                        gradient.addColorStop(1, darkenColor(chartData.colors[i], 10));
                        
                        ctx.fillStyle = gradient;
                        ctx.fill();
                        
                        // Bordo sottile
                        ctx.shadowColor = 'transparent';
                        ctx.strokeStyle = 'rgba(255, 255, 255, 0.8)';
                        ctx.lineWidth = 3;
                        ctx.stroke();
                    }
                    
                    // Parte grigia (sfondo)
                    if (currentProgress < 1) {
                        ctx.shadowColor = 'transparent';
                        ctx.beginPath();
                        ctx.arc(centerX, centerY, outerRadius, endAngle, -0.5 * Math.PI + (2 * Math.PI), false);
                        ctx.arc(centerX, centerY, innerRadius, -0.5 * Math.PI + (2 * Math.PI), endAngle, true);
                        ctx.closePath();
                        
                        ctx.fillStyle = 'rgba(240, 240, 240, 0.5)';
                        ctx.fill();
                        ctx.strokeStyle = 'rgba(255, 255, 255, 0.6)';
                        ctx.lineWidth = 2;
                        ctx.stroke();
                    }
                }
                
                // Cerchio centrale con gradiente
                ctx.shadowColor = 'rgba(0, 0, 0, 0.08)';
                ctx.shadowBlur = 12;
                ctx.shadowOffsetX = 0;
                ctx.shadowOffsetY = 2;
                
                ctx.beginPath();
                ctx.arc(centerX, centerY, minRadius, 0, 2 * Math.PI);
                
                var centerGradient = ctx.createRadialGradient(centerX, centerY - 20, 0, centerX, centerY, minRadius);
                centerGradient.addColorStop(0, '#ffffff');
                centerGradient.addColorStop(1, '#f8f9fa');
                ctx.fillStyle = centerGradient;
                ctx.fill();
                
                ctx.shadowColor = 'transparent';
                ctx.strokeStyle = '#e0e0e0';
                ctx.lineWidth = 2;
                ctx.stroke();
            }
            
            function lightenColor(color, percent) {
                var num = parseInt(color.replace('#', ''), 16);
                var r = Math.min(255, ((num >> 16) & 0xff) + Math.floor(((255 - ((num >> 16) & 0xff)) * percent) / 100));
                var g = Math.min(255, ((num >> 8) & 0xff) + Math.floor(((255 - ((num >> 8) & 0xff)) * percent) / 100));
                var b = Math.min(255, (num & 0xff) + Math.floor(((255 - (num & 0xff)) * percent) / 100));
                return '#' + ('000000' + ((r << 16) | (g << 8) | b).toString(16)).slice(-6);
            }
            
            function darkenColor(color, percent) {
                var num = parseInt(color.replace('#', ''), 16);
                var r = Math.max(0, ((num >> 16) & 0xff) - Math.floor((((num >> 16) & 0xff) * percent) / 100));
                var g = Math.max(0, ((num >> 8) & 0xff) - Math.floor((((num >> 8) & 0xff) * percent) / 100));
                var b = Math.max(0, (num & 0xff) - Math.floor(((num & 0xff) * percent) / 100));
                return '#' + ('000000' + ((r << 16) | (g << 8) | b).toString(16)).slice(-6);
            }
            
            function animate() {
                var allComplete = true;
                for (var i = 0; i < chartData.values.length; i++) {
                    if (animationProgress[i] < 1) {
                        animationProgress[i] = Math.min(1, animationProgress[i] + 0.04);
                        allComplete = false;
                    }
                }
                
                drawDonutRings([], true);
                
                if (!allComplete) {
                    requestAnimationFrame(animate);
                }
            }
            
            // Avvia animazione iniziale
            requestAnimationFrame(animate);
            
            // Salva i dati per l'interattività
            window['donutData_<?php echo esc_js($chart_id); ?>'] = {
                data: chartData,
                ctx: ctx,
                draw: drawDonutRings,
                hiddenIndices: [],
                animationProgress: animationProgress
            };
            
            // Click handler per navigare alla pagina filtrata
            canvas.style.cursor = 'pointer';
            canvas.addEventListener('click', function(event) {
                var rect = canvas.getBoundingClientRect();
                var scaleX = 560 / rect.width;
                var scaleY = 560 / rect.height;
                var x = (event.clientX - rect.left) * scaleX;
                var y = (event.clientY - rect.top) * scaleY;
                
                var dx = x - centerX;
                var dy = y - centerY;
                var distance = Math.sqrt(dx * dx + dy * dy);
                
                // Verifica se il click è su uno degli anelli
                var labelKeys = <?php echo wp_json_encode($label_keys); ?>;
                var postType = <?php echo wp_json_encode($post_type); ?>;
                
                // Crea array degli indici visibili (stesso sistema del rendering)
                var visibleIndices = [];
                for (var k = 0; k < chartData.values.length; k++) {
                    if (window['donutData_<?php echo esc_js($chart_id); ?>'].hiddenIndices.indexOf(k) === -1) {
                        visibleIndices.push(k);
                    }
                }
                
                if (visibleIndices.length === 0) return;
                
                var minRadius = 50;
                var maxRadius = 240;
                var ringThickness = (maxRadius - minRadius) / visibleIndices.length;
                
                for (var ringIndex = 0; ringIndex < visibleIndices.length; ringIndex++) {
                    var i = visibleIndices[ringIndex];
                    
                    var outerRadius = maxRadius - (ringIndex * ringThickness);
                    var innerRadius = outerRadius - ringThickness + 4;
                    
                    if (distance >= innerRadius && distance <= outerRadius) {
                        var labelKey = labelKeys[i];
                        var filterKey = (labelKey === '__no_label__') ? 'no_label' : labelKey;
                        var url = 'edit.php?post_type=' + postType + '&redshape_easylabels_filter=' + filterKey + '&content_label_filter=' + filterKey;
                        window.location.href = url;
                        return;
                    }
                }
            });
        })();
        </script>
        <?php
    }
}
