<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// All data is prepared by Redshape_Easylabels_Settings::prepare_view_data() and
// extracted into local variables before this template is included.
?>

<div class="wrap content-labels-admin-page">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <?php 
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Success message display only
    if (isset($_GET['updated']) && $_GET['updated'] === 'true'): ?>
        <div class="notice notice-success is-dismissible">
            <p><?php redshape_easylabels_cl_e('Settings saved successfully'); ?></p>
        </div>
    <?php endif; ?>
    <?php
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Error message display only.
    if ( isset( $_GET['settings-error'] ) && $_GET['settings-error'] === 'true' ) :
        $redshape_easylabels_error = get_transient( 'redshape_easylabels_settings_error_' . get_current_user_id() );
        delete_transient( 'redshape_easylabels_settings_error_' . get_current_user_id() );
        ?>
        <div class="notice notice-error is-dismissible">
            <p><?php echo esc_html( $redshape_easylabels_error ? $redshape_easylabels_error : redshape_easylabels_cl__( 'Settings could not be saved.' ) ); ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Tab Navigation -->
    <h2 class="nav-tab-wrapper">
        <a href="?page=redshape-easylabels-settings&tab=general" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'general' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('General'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=labels" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'labels' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Labels'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=taxonomy-labels" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'taxonomy-labels' ? 'nav-tab-active' : ''; ?>">
            <?php echo esc_html( Redshape_Easylabels_I18n::translate('Taxonomy Labels') ); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=default-labels" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'default-labels' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Default Labels'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=widgets" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'widgets' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Widgets'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=permissions" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'permissions' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Permissions'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=post-types" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'post-types' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Content Types'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=language" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'language' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Language'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=backup" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'backup' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Backup & Restore'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=system" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'system' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('System'); ?>
        </a>
        <a href="?page=redshape-easylabels-settings&tab=support" class="nav-tab <?php echo esc_attr($redshape_easylabels_active_tab) == 'support' ? 'nav-tab-active' : ''; ?>">
            <?php redshape_easylabels_cl_e('Support Us'); ?>
        </a>
    </h2>

    <!-- Tab Content -->
    <?php if ($redshape_easylabels_active_tab == 'general'): ?>
        <!-- TAB GENERALE -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="general" />
            
            <h2><?php redshape_easylabels_cl_e('General Settings'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-admin-settings"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Customize how labels appear'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Configure display options for labels and notes in your content lists. Choose between inline display, dedicated columns, or both modes to match your workflow.'); ?></p>
                </div>
            </div>
            
            <div class="general-settings-container">
                <!-- Label Display Mode -->
                <div class="setting-section">
                    <h3 class="setting-title"><?php redshape_easylabels_cl_e('Label display mode'); ?></h3>
                    <p class="setting-description"><?php redshape_easylabels_cl_e('Choose how to display labels in posts/pages list.'); ?></p>
                    
                    <?php $redshape_easylabels_display_mode = isset($redshape_easylabels_options['display_mode']) ? $redshape_easylabels_options['display_mode'] : 'inline'; ?>
                    
                    <div class="border-style-options">
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="display_mode" 
                                   value="inline" 
                                   <?php checked($redshape_easylabels_display_mode, 'inline'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-admin-links"></span>
                                <strong><?php redshape_easylabels_cl_e('Next to title (inline)'); ?></strong>
                            </span>
                        </label>
                        
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="display_mode" 
                                   value="column" 
                                   <?php checked($redshape_easylabels_display_mode, 'column'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-columns"></span>
                                <strong><?php redshape_easylabels_cl_e('In dedicated column'); ?></strong>
                            </span>
                        </label>
                        
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="display_mode" 
                                   value="both" 
                                   <?php checked($redshape_easylabels_display_mode, 'both'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-grid-view"></span>
                                <strong><?php redshape_easylabels_cl_e('Both modes'); ?></strong>
                            </span>
                        </label>
                    </div>
                </div>
                
                <!-- Inline Display Style -->
                <div class="setting-section">
                    <h3 class="setting-title"><?php redshape_easylabels_cl_e('Inline display style'); ?></h3>
                    <p class="setting-description"><?php redshape_easylabels_cl_e('Choose how to display labels next to title.'); ?></p>
                    
                    <?php $redshape_easylabels_inline_style = isset($redshape_easylabels_options['inline_style']) ? $redshape_easylabels_options['inline_style'] : 'complete'; ?>
                    
                    <div class="border-style-options">
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="inline_style" 
                                   value="complete" 
                                   <?php checked($redshape_easylabels_inline_style, 'complete'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-tag"></span>
                                <strong><?php redshape_easylabels_cl_e('Complete - Show label name'); ?></strong>
                            </span>
                        </label>
                        
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="inline_style" 
                                   value="compact" 
                                   <?php checked($redshape_easylabels_inline_style, 'compact'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-marker"></span>
                                <strong><?php redshape_easylabels_cl_e('Reduced - Only colored dot with tooltip'); ?></strong>
                            </span>
                        </label>
                    </div>
                </div>
                
                <!-- Column Display Style -->
                <div class="setting-section">
                    <h3 class="setting-title"><?php redshape_easylabels_cl_e('Column display style'); ?></h3>
                    <p class="setting-description"><?php redshape_easylabels_cl_e('Choose how to display labels in dedicated column.'); ?></p>
                    
                    <?php $redshape_easylabels_column_style = isset($redshape_easylabels_options['column_style']) ? $redshape_easylabels_options['column_style'] : 'complete'; ?>
                    
                    <div class="border-style-options">
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="column_style" 
                                   value="complete" 
                                   <?php checked($redshape_easylabels_column_style, 'complete'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-tag"></span>
                                <strong><?php redshape_easylabels_cl_e('Complete - Show label name'); ?></strong>
                            </span>
                        </label>
                        
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="column_style" 
                                   value="compact" 
                                   <?php checked($redshape_easylabels_column_style, 'compact'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-marker"></span>
                                <strong><?php redshape_easylabels_cl_e('Reduced - Only colored dot with tooltip'); ?></strong>
                            </span>
                        </label>
                    </div>
                </div>
                
                <!-- Notes Column -->
                <div class="setting-section">
                    <h3 class="setting-title"><?php redshape_easylabels_cl_e('Notes Column'); ?></h3>
                    <p class="setting-description"><?php redshape_easylabels_cl_e('Enable or disable the Notes column display for quick notes on content.'); ?></p>
                    
                    <?php $redshape_easylabels_show_notes_column = isset($redshape_easylabels_options['show_notes_column']) ? $redshape_easylabels_options['show_notes_column'] : 'yes'; ?>
                    
                    <div class="border-style-options">
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="show_notes_column" 
                                   value="yes" 
                                   <?php checked($redshape_easylabels_show_notes_column, 'yes'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-visibility"></span>
                                <strong><?php redshape_easylabels_cl_e('Show Notes column'); ?></strong>
                            </span>
                        </label>
                        
                        <label class="border-style-radio">
                            <input type="radio" 
                                   name="show_notes_column" 
                                   value="no" 
                                   <?php checked($redshape_easylabels_show_notes_column, 'no'); ?> />
                            <span class="radio-content">
                                <span class="dashicons dashicons-hidden"></span>
                                <strong><?php redshape_easylabels_cl_e('Hide Notes column'); ?></strong>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
            
            <p class="submit">
                <input type="submit" name="submit" class="button-primary" value="<?php redshape_easylabels_cl_e('Save settings'); ?>" />
            </p>
        </form>
    
    <?php elseif ($redshape_easylabels_active_tab == 'labels'): ?>
        <!-- TAB GESTIONE ETICHETTE -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="labels" />
            
            <h2><?php redshape_easylabels_cl_e('Label Management'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-tag"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Create and manage custom labels'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Add unlimited labels to organize your content. Each label has a unique name, color, and can be customized for specific content types. Use drag and drop to reorder labels.'); ?></p>
                </div>
            </div>
            
            <div class="labels-container labels-sortable-container">
                <?php 
                $redshape_easylabels_counter = 0;
                foreach ($redshape_easylabels_labels as $redshape_easylabels_key => $redshape_easylabels_label): 
                ?>
                <div class="label-editor-card collapsed" data-index="<?php echo absint($redshape_easylabels_counter); ?>">
                    <div class="label-editor-header">
                        <div class="label-drag-handle" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Drag to reorder') ); ?>">
                            <span class="dashicons dashicons-menu"></span>
                        </div>
                        <div class="label-preview-large">
                            <?php
                            $redshape_easylabels_rl_br = isset($redshape_easylabels_label['border_radius']) ? intval($redshape_easylabels_label['border_radius']) : 0;
                            $redshape_easylabels_rl_tc = isset($redshape_easylabels_label['text_color']) ? $redshape_easylabels_label['text_color'] : '#ffffff';
                            $redshape_easylabels_rl_bs = isset($redshape_easylabels_label['border_style']) ? $redshape_easylabels_label['border_style'] : 'none';
                            $redshape_easylabels_rl_bc = isset($redshape_easylabels_label['border_color']) ? $redshape_easylabels_label['border_color'] : $redshape_easylabels_label['color'];
                            $redshape_easylabels_rl_blink = !empty($redshape_easylabels_label['blink']);
                            $redshape_easylabels_rl_border = ($redshape_easylabels_rl_bs === 'none') ? 'border: none;' : 'border: 2px ' . esc_attr($redshape_easylabels_rl_bs) . ' ' . esc_attr($redshape_easylabels_rl_bc) . ';';
                            $redshape_easylabels_rl_blink_class = $redshape_easylabels_rl_blink ? ' label-blink' : '';
                            $redshape_easylabels_rl_blink_style = '';
                            if ($redshape_easylabels_rl_blink) {
                                $redshape_easylabels_rl_bc2 = isset($redshape_easylabels_label['blink_color2']) ? $redshape_easylabels_label['blink_color2'] : '#ffffff';
                                $redshape_easylabels_rl_btc2 = isset($redshape_easylabels_label['blink_text_color2']) ? $redshape_easylabels_label['blink_text_color2'] : '#000000';
                                $redshape_easylabels_rl_bbc2 = isset($redshape_easylabels_label['blink_border_color2']) ? $redshape_easylabels_label['blink_border_color2'] : $redshape_easylabels_rl_bc;
                                $redshape_easylabels_rl_bdur = isset($redshape_easylabels_label['blink_duration']) ? intval($redshape_easylabels_label['blink_duration']) : 1000;
                                $redshape_easylabels_rl_blink_style = ' --blink-color1:' . esc_attr($redshape_easylabels_label['color']) . '; --blink-color2:' . esc_attr($redshape_easylabels_rl_bc2) . '; --blink-text-color1:' . esc_attr($redshape_easylabels_rl_tc) . '; --blink-text-color2:' . esc_attr($redshape_easylabels_rl_btc2) . '; --blink-border-color1:' . esc_attr($redshape_easylabels_rl_bc) . '; --blink-border-color2:' . esc_attr($redshape_easylabels_rl_bbc2) . '; --blink-duration:' . $redshape_easylabels_rl_bdur . 'ms;';
                            }
                            ?>
                            <span class="label-badge<?php echo esc_attr($redshape_easylabels_rl_blink_class); ?>" style="background-color: <?php echo esc_attr($redshape_easylabels_label['color']); ?>; color: <?php echo esc_attr($redshape_easylabels_rl_tc); ?>; border-radius: <?php echo absint($redshape_easylabels_rl_br); ?>px; <?php echo esc_attr($redshape_easylabels_rl_border) . esc_attr($redshape_easylabels_rl_blink_style); ?>">
                                <?php echo esc_html($redshape_easylabels_label['name']); ?>
                            </span>
                            <div class="label-header-post-types">
                                <?php
                                $redshape_easylabels_header_selected_pts = isset($redshape_easylabels_label['post_types']) ? $redshape_easylabels_label['post_types'] : array();
                                if (empty($redshape_easylabels_header_selected_pts)): ?>
                                    <span class="header-post-type-badge"><?php redshape_easylabels_cl_e('All'); ?></span>
                                <?php else:
                                    foreach ($redshape_easylabels_header_selected_pts as $redshape_easylabels_header_pt_key):
                                        if (isset($redshape_easylabels_post_types[$redshape_easylabels_header_pt_key])): ?>
                                    <span class="header-post-type-badge"><?php echo esc_html(Redshape_Easylabels_I18n::get_post_type_name($redshape_easylabels_header_pt_key)); ?></span>
                                        <?php endif;
                                    endforeach;
                                endif; ?>
                            </div>
                        </div>
                        <div class="label-header-actions">
                            <button type="button" class="toggle-label-btn" title="<?php redshape_easylabels_cl_e('Toggle'); ?>">
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </button>
                            <button type="button" class="clone-label-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Clone label') ); ?>">
                                <span class="dashicons dashicons-admin-page"></span>
                            </button>
                            <button type="button" class="remove-label-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Remove label') ); ?>">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="label-editor-body">
                        <!-- Hidden field for label key -->
                        <input type="hidden" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][key]" value="<?php echo esc_attr($redshape_easylabels_key); ?>" />
                        
                        <div class="label-field-row">
                            <div class="label-field-group flex-grow">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Label name'); ?></label>
                                <input type="text" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][name]" value="<?php echo esc_attr($redshape_easylabels_label['name']); ?>" class="label-name-input" placeholder="<?php redshape_easylabels_cl_e('e.g. In Progress'); ?>" />
                                <small class="field-description"><?php redshape_easylabels_cl_e('Identification key'); ?>: <code><?php echo esc_html($redshape_easylabels_key); ?></code></small>
                            </div>
                            
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Color'); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][color]" value="<?php echo esc_attr($redshape_easylabels_label['color']); ?>" class="label-color-input" />
                                    <span class="color-hex-display"><?php echo esc_attr($redshape_easylabels_label['color']); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Text color'); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][text_color]" value="<?php echo esc_attr(isset($redshape_easylabels_label['text_color']) ? $redshape_easylabels_label['text_color'] : '#ffffff'); ?>" class="label-text-color-input" />
                                    <span class="color-hex-display"><?php echo esc_html(strtoupper(isset($redshape_easylabels_label['text_color']) ? $redshape_easylabels_label['text_color'] : '#FFFFFF')); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Border radius (px)'); ?></label>
                                <div class="border-radius-picker-wrapper">
                                    <input type="range" min="0" max="50" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][border_radius]" value="<?php echo esc_attr(isset($redshape_easylabels_label['border_radius']) ? $redshape_easylabels_label['border_radius'] : 0); ?>" class="label-border-radius-input" />
                                    <span class="border-radius-value"><?php echo esc_html(isset($redshape_easylabels_label['border_radius']) ? $redshape_easylabels_label['border_radius'] : 0); ?>px</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- NUOVO: Checkbox per Post Types -->
                        <div class="label-post-types">
                            <div class="label-post-types-title">
                                <span class="dashicons dashicons-admin-post"></span>
                                <?php redshape_easylabels_cl_e('Visible on:'); ?>
                            </div>
                            <div class="post-types-grid">
                                <?php 
                                $redshape_easylabels_enabled_post_types = isset($redshape_easylabels_role_settings['enabled_post_types']) ? $redshape_easylabels_role_settings['enabled_post_types'] : array('post', 'page');
                                $redshape_easylabels_label_post_types = isset($redshape_easylabels_label['post_types']) ? $redshape_easylabels_label['post_types'] : array();
                                
                                foreach ($redshape_easylabels_enabled_post_types as $redshape_easylabels_post_type_key): 
                                    // Use already loaded post types with correct translations
                                    if (isset($redshape_easylabels_post_types[$redshape_easylabels_post_type_key])):
                                        $redshape_easylabels_post_type_obj = $redshape_easylabels_post_types[$redshape_easylabels_post_type_key];
                                ?>
                                    <label class="post-type-checkbox">
                                        <input type="checkbox" 
                                               name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][post_types][]" 
                                               value="<?php echo esc_attr($redshape_easylabels_post_type_key); ?>"
                                               <?php checked(empty($redshape_easylabels_label_post_types) || in_array($redshape_easylabels_post_type_key, $redshape_easylabels_label_post_types)); ?> />
                                        <span class="post-type-name"><?php echo esc_html(Redshape_Easylabels_I18n::get_post_type_name($redshape_easylabels_post_type_key)); ?></span>
                                    </label>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                            <small class="field-description field-description-spaced">
                                <?php redshape_easylabels_cl_e('If no type is selected, the label will be visible on all enabled content types.'); ?>
                            </small>
                        </div>
                        
                        <!-- NUOVO: Opzioni di visualizzazione nei filtri -->
                        <div class="label-display-options">
                            <!-- Checkbox Percentuale -->
                            <label class="label-checkbox-option label-checkbox-option-spaced">
                                <input type="checkbox" 
                                       name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][show_percentage]" 
                                       value="1"
                                       <?php checked(!empty($redshape_easylabels_label['show_percentage'])); ?> />
                                <span class="checkbox-label">
                                    <span class="dashicons dashicons-chart-pie icon-accent"></span>
                                    <strong><?php redshape_easylabels_cl_e('Show percentage in filters'); ?></strong>
                                </span>
                            </label>
                            <small class="field-description field-description-indented field-description-with-bottom-gap">
                                <?php redshape_easylabels_cl_e('Display percentage (2 decimals) relative to total posts next to count'); ?>
                            </small>
                            
                            <!-- Checkbox Formato Frazione -->
                            <label class="label-checkbox-option">
                                <input type="checkbox" 
                                       name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][show_fraction]" 
                                       value="1"
                                       <?php checked(!empty($redshape_easylabels_label['show_fraction'])); ?> />
                                <span class="checkbox-label">
                                    <span class="dashicons dashicons-editor-justify icon-accent"></span>
                                    <strong><?php redshape_easylabels_cl_e('Show fraction format (e.g.: 3/5)'); ?></strong>
                                </span>
                            </label>
                            <small class="field-description field-description-indented">
                                <?php redshape_easylabels_cl_e('Display count as fraction relative to total posts (e.g.: 3/5 instead of just 3)'); ?>
                            </small>
                        </div>

                        <!-- Aspetto avanzato: bordo, lampeggio -->
                        <div class="label-appearance-options">

                            <!-- Border Style -->
                            <div class="label-field-group">
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-admin-customizer icon-accent icon-sm"></span>
                                    <?php redshape_easylabels_cl_e('Border Style'); ?>
                                </label>
                                <div class="border-style-options border-style-options-grid">
                                    <?php
                                    $redshape_easylabels_current_label_border_style = isset($redshape_easylabels_label['border_style']) ? $redshape_easylabels_label['border_style'] : 'none';
                                    foreach ($redshape_easylabels_border_styles as $redshape_easylabels_bval => $redshape_easylabels_bstyle): ?>
                                        <label class="border-style-radio" data-border-style="<?php echo esc_attr($redshape_easylabels_bval); ?>">
                                            <input type="radio"
                                                   name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][border_style]"
                                                   value="<?php echo esc_attr($redshape_easylabels_bval); ?>"
                                                   class="label-border-style-input"
                                                   <?php checked($redshape_easylabels_current_label_border_style, $redshape_easylabels_bval); ?> />
                                            <span class="radio-label">
                                                <strong><?php echo esc_html($redshape_easylabels_bstyle['label']); ?></strong>
                                                <span class="border-preview-line" data-style="<?php echo esc_attr($redshape_easylabels_bstyle['preview']); ?>"></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Border Color -->
                            <div class="label-field-group label-border-color-field" <?php echo (empty($redshape_easylabels_label['border_style']) || $redshape_easylabels_label['border_style'] === 'none') ? 'style="display:none;"' : ''; ?>>
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-art icon-accent icon-sm"></span>
                                    <?php redshape_easylabels_cl_e('Border Color'); ?>
                                </label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][border_color]" value="<?php echo esc_attr(isset($redshape_easylabels_label['border_color']) ? $redshape_easylabels_label['border_color'] : $redshape_easylabels_label['color']); ?>" class="label-border-color-input" />
                                    <span class="color-hex-display"><?php echo esc_html(strtoupper(isset($redshape_easylabels_label['border_color']) ? $redshape_easylabels_label['border_color'] : $redshape_easylabels_label['color'])); ?></span>
                                </div>
                            </div>

                            <!-- Lampeggio -->
                            <div class="label-blink-section">
                                <label class="label-checkbox-option">
                                    <input type="checkbox" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][blink]" value="1" class="label-blink-toggle" <?php checked(!empty($redshape_easylabels_label['blink'])); ?> />
                                    <span class="checkbox-label">
                                        <span class="dashicons dashicons-visibility icon-accent"></span>
                                        <strong><?php redshape_easylabels_cl_e('Blinking effect'); ?></strong>
                                    </span>
                                </label>
                                <small class="field-description field-description-indented field-description-with-bottom-gap"><?php redshape_easylabels_cl_e('Label alternates between two colors'); ?></small>

                                <div class="blink-options" <?php echo empty($redshape_easylabels_label['blink']) ? 'style="display:none;"' : ''; ?>>
                                    <div class="label-field-row">
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second background color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][blink_color2]" value="<?php echo esc_attr(isset($redshape_easylabels_label['blink_color2']) ? $redshape_easylabels_label['blink_color2'] : '#ffffff'); ?>" class="label-blink-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper(isset($redshape_easylabels_label['blink_color2']) ? $redshape_easylabels_label['blink_color2'] : '#FFFFFF')); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second text color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][blink_text_color2]" value="<?php echo esc_attr(isset($redshape_easylabels_label['blink_text_color2']) ? $redshape_easylabels_label['blink_text_color2'] : '#000000'); ?>" class="label-blink-text-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper(isset($redshape_easylabels_label['blink_text_color2']) ? $redshape_easylabels_label['blink_text_color2'] : '#000000')); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second border color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][blink_border_color2]" value="<?php echo esc_attr(isset($redshape_easylabels_label['blink_border_color2']) ? $redshape_easylabels_label['blink_border_color2'] : (isset($redshape_easylabels_label['border_color']) ? $redshape_easylabels_label['border_color'] : $redshape_easylabels_label['color'])); ?>" class="label-blink-border-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper(isset($redshape_easylabels_label['blink_border_color2']) ? $redshape_easylabels_label['blink_border_color2'] : (isset($redshape_easylabels_label['border_color']) ? $redshape_easylabels_label['border_color'] : $redshape_easylabels_label['color']))); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Duration (ms)'); ?></label>
                                            <input type="number" name="labels[<?php echo esc_attr($redshape_easylabels_key); ?>][blink_duration]" value="<?php echo esc_attr(isset($redshape_easylabels_label['blink_duration']) ? $redshape_easylabels_label['blink_duration'] : 1000); ?>" min="200" max="5000" step="100" class="label-blink-duration-input" style="width: 90px;" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                $redshape_easylabels_counter++;
                endforeach; 
                ?>
                
                <!-- Placeholder per nuove etichette -->
                <div class="add-label-placeholder">
                    <button type="button" id="add-label" class="add-new-label-settings-btn">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <span><?php redshape_easylabels_cl_e('Add New Label'); ?></span>
                    </button>
                </div>
            </div>
            
            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'taxonomy-labels'): ?>
        <!-- TAB ETICHETTE TASSONOMIA -->
        <?php
        // Build taxonomy data: enabled post types that have at least one taxonomy with terms
        $redshape_easylabels_tl_enabled_pts = isset($redshape_easylabels_role_settings['enabled_post_types'])
            ? $redshape_easylabels_role_settings['enabled_post_types']
            : array('post', 'page');

        $redshape_easylabels_tax_data = array(); // [pt_slug => ['label'=>..., 'taxonomies'=>[tax_slug=>['label'=>..,'terms'=>[[id,slug,name],...]]]]]
        foreach ($redshape_easylabels_tl_enabled_pts as $redshape_easylabels_tl_pt_key) {
            $redshape_easylabels_tl_taxonomies = get_object_taxonomies($redshape_easylabels_tl_pt_key, 'objects');
            if (empty($redshape_easylabels_tl_taxonomies)) continue;
            $redshape_easylabels_tl_taxes = array();
            foreach ($redshape_easylabels_tl_taxonomies as $redshape_easylabels_tl_tax_slug => $redshape_easylabels_tl_tax_obj) {
                $redshape_easylabels_tl_terms_raw = get_terms(array('taxonomy' => $redshape_easylabels_tl_tax_slug, 'hide_empty' => false, 'number' => 500));
                if (is_wp_error($redshape_easylabels_tl_terms_raw) || empty($redshape_easylabels_tl_terms_raw)) continue;
                $redshape_easylabels_tl_terms_list = array();
                foreach ($redshape_easylabels_tl_terms_raw as $redshape_easylabels_tl_term) {
                    $redshape_easylabels_tl_terms_list[] = array(
                        'id'   => $redshape_easylabels_tl_term->term_id,
                        'slug' => $redshape_easylabels_tl_term->slug,
                        'name' => $redshape_easylabels_tl_term->name,
                    );
                }
                $redshape_easylabels_tl_taxes[$redshape_easylabels_tl_tax_slug] = array(
                    'label' => $redshape_easylabels_tl_tax_obj->labels->singular_name,
                    'terms' => $redshape_easylabels_tl_terms_list,
                );
            }
            if (empty($redshape_easylabels_tl_taxes)) continue;
            $redshape_easylabels_tax_data[$redshape_easylabels_tl_pt_key] = array(
                'label'      => Redshape_Easylabels_I18n::get_post_type_name($redshape_easylabels_tl_pt_key),
                'taxonomies' => $redshape_easylabels_tl_taxes,
            );
        }

        // Saved taxonomy labels
        $redshape_easylabels_taxonomy_labels = isset($redshape_easylabels_options['taxonomy_labels'])
            ? $redshape_easylabels_options['taxonomy_labels']
            : array();
        $redshape_easylabels_tl_counter = 0;
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="taxonomy-labels" />

            <h2><?php echo esc_html( Redshape_Easylabels_I18n::translate('Taxonomy Label Management') ); ?></h2>

            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-category"></span>
                </div>
                <div class="intro-content">
                    <h3><?php echo esc_html( Redshape_Easylabels_I18n::translate('Link labels to categories and tags') ); ?></h3>
                    <p><?php echo esc_html( Redshape_Easylabels_I18n::translate('Associate labels with specific WordPress categories and tags. When a post belongs to a linked taxonomy term, the corresponding label is automatically applied, letting you manage content organization through your existing taxonomy structure.') ); ?></p>
                </div>
            </div>

            <div class="labels-container taxonomy-labels-sortable-container">
                <?php foreach ($redshape_easylabels_taxonomy_labels as $redshape_easylabels_tl_key => $redshape_easylabels_tl):
                    $redshape_easylabels_tl_name   = isset($redshape_easylabels_tl['name'])         ? $redshape_easylabels_tl['name']         : '';
                    $redshape_easylabels_tl_color  = isset($redshape_easylabels_tl['color'])        ? $redshape_easylabels_tl['color']        : '#007cba';
                    $redshape_easylabels_tl_tc     = isset($redshape_easylabels_tl['text_color'])   ? $redshape_easylabels_tl['text_color']   : '#ffffff';
                    $redshape_easylabels_tl_br     = isset($redshape_easylabels_tl['border_radius'])? intval($redshape_easylabels_tl['border_radius']) : 0;
                    $redshape_easylabels_tl_ptval  = isset($redshape_easylabels_tl['post_type'])    ? $redshape_easylabels_tl['post_type']    : '';
                    $redshape_easylabels_tl_taxval = isset($redshape_easylabels_tl['taxonomy'])     ? $redshape_easylabels_tl['taxonomy']     : '';
                    $redshape_easylabels_tl_termid = isset($redshape_easylabels_tl['term_id'])      ? intval($redshape_easylabels_tl['term_id']) : 0;
                    $redshape_easylabels_tl_bs     = isset($redshape_easylabels_tl['border_style'])        ? $redshape_easylabels_tl['border_style']        : 'none';
                    $redshape_easylabels_tl_bc     = isset($redshape_easylabels_tl['border_color'])        ? $redshape_easylabels_tl['border_color']        : $redshape_easylabels_tl_color;
                    $redshape_easylabels_tl_blink  = !empty($redshape_easylabels_tl['blink']);
                    $redshape_easylabels_tl_blink2 = isset($redshape_easylabels_tl['blink_color2'])        ? $redshape_easylabels_tl['blink_color2']        : '#ffffff';
                    $redshape_easylabels_tl_btc2   = isset($redshape_easylabels_tl['blink_text_color2'])   ? $redshape_easylabels_tl['blink_text_color2']   : '#000000';
                    $redshape_easylabels_tl_bbc2   = isset($redshape_easylabels_tl['blink_border_color2']) ? $redshape_easylabels_tl['blink_border_color2'] : $redshape_easylabels_tl_bc;
                    $redshape_easylabels_tl_bdur   = isset($redshape_easylabels_tl['blink_duration'])      ? intval($redshape_easylabels_tl['blink_duration']) : 1000;
                    $redshape_easylabels_tl_sp     = !empty($redshape_easylabels_tl['show_percentage']);
                    $redshape_easylabels_tl_sf     = !empty($redshape_easylabels_tl['show_fraction']);
                    // Resolve taxonomy label and term name for header badges
                    $redshape_easylabels_tl_tax_label = '';
                    $redshape_easylabels_tl_term_name = '';
                    if ($redshape_easylabels_tl_ptval && $redshape_easylabels_tl_taxval && isset($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval])) {
                        $redshape_easylabels_tl_tax_label = $redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval]['label'];
                        if ($redshape_easylabels_tl_termid && isset($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval]['terms'])) {
                            foreach ($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval]['terms'] as $redshape_easylabels_tl_tcheck) {
                                if ($redshape_easylabels_tl_tcheck['id'] == $redshape_easylabels_tl_termid) {
                                    $redshape_easylabels_tl_term_name = $redshape_easylabels_tl_tcheck['name'];
                                    break;
                                }
                            }
                        }
                    }
                    $redshape_easylabels_tl_border_css  = ($redshape_easylabels_tl_bs === 'none') ? 'border:none;' : 'border:2px ' . esc_attr($redshape_easylabels_tl_bs) . ' ' . esc_attr($redshape_easylabels_tl_bc) . ';';
                    $redshape_easylabels_tl_blink_class = $redshape_easylabels_tl_blink ? ' label-blink' : '';
                    $redshape_easylabels_tl_blink_style = '';
                    if ($redshape_easylabels_tl_blink) {
                        $redshape_easylabels_tl_blink_style = ' --blink-color1:' . esc_attr($redshape_easylabels_tl_color) . ';--blink-color2:' . esc_attr($redshape_easylabels_tl_blink2) . ';--blink-text-color1:' . esc_attr($redshape_easylabels_tl_tc) . ';--blink-text-color2:' . esc_attr($redshape_easylabels_tl_btc2) . ';--blink-border-color1:' . esc_attr($redshape_easylabels_tl_bc) . ';--blink-border-color2:' . esc_attr($redshape_easylabels_tl_bbc2) . ';--blink-duration:' . $redshape_easylabels_tl_bdur . 'ms;';
                    }
                ?>
                <div class="label-editor-card collapsed" data-index="<?php echo absint($redshape_easylabels_tl_counter); ?>">
                    <div class="label-editor-header">
                        <div class="label-drag-handle" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Drag to reorder') ); ?>">
                            <span class="dashicons dashicons-menu"></span>
                        </div>
                        <div class="label-preview-large">
                            <span class="label-badge<?php echo esc_attr($redshape_easylabels_tl_blink_class); ?>" style="background-color:<?php echo esc_attr($redshape_easylabels_tl_color); ?>;color:<?php echo esc_attr($redshape_easylabels_tl_tc); ?>;border-radius:<?php echo absint($redshape_easylabels_tl_br); ?>px;<?php echo esc_attr($redshape_easylabels_tl_border_css . $redshape_easylabels_tl_blink_style); ?>">
                                <?php echo esc_html($redshape_easylabels_tl_name ?: Redshape_Easylabels_I18n::translate('New Label')); ?>
                            </span>
                            <div class="label-header-post-types">
                                <?php if ($redshape_easylabels_tl_ptval && isset($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval])): ?>
                                <span class="header-post-type-badge tl-badge-pt"><?php echo esc_html($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['label']); ?></span>
                                <?php endif; ?>
                                <?php if ($redshape_easylabels_tl_tax_label): ?>
                                <span class="header-post-type-badge tl-badge-tax"><?php echo esc_html($redshape_easylabels_tl_tax_label); ?></span>
                                <?php endif; ?>
                                <?php if ($redshape_easylabels_tl_term_name): ?>
                                <span class="header-post-type-badge tl-badge-term"><?php echo esc_html($redshape_easylabels_tl_term_name); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="label-header-actions">
                            <button type="button" class="toggle-label-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Toggle') ); ?>">
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </button>
                            <button type="button" class="clone-taxonomy-label-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Clone label') ); ?>">
                                <span class="dashicons dashicons-admin-page"></span>
                            </button>
                            <button type="button" class="remove-label-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Remove label') ); ?>">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>

                    <div class="label-editor-body">
                        <input type="hidden" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][key]" value="<?php echo esc_attr($redshape_easylabels_tl_key); ?>" />

                        <!-- Taxonomy selectors row -->
                        <div class="label-field-row">
                            <div class="label-field-group flex-grow">
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-admin-post icon-sm"></span>
                                    <?php echo esc_html( Redshape_Easylabels_I18n::translate('Content Type') ); ?>
                                </label>
                                <select name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][post_type]" class="tl-post-type-select">
                                    <option value=""><?php echo esc_html( Redshape_Easylabels_I18n::translate('Select content type') ); ?></option>
                                    <?php foreach ($redshape_easylabels_tax_data as $redshape_easylabels_tl_pt_slug => $redshape_easylabels_tl_pt_info): ?>
                                    <option value="<?php echo esc_attr($redshape_easylabels_tl_pt_slug); ?>" <?php selected($redshape_easylabels_tl_ptval, $redshape_easylabels_tl_pt_slug); ?>>
                                        <?php echo esc_html($redshape_easylabels_tl_pt_info['label']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="label-field-group flex-grow">
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-tag icon-sm"></span>
                                    <?php echo esc_html( Redshape_Easylabels_I18n::translate('Taxonomy Type') ); ?>
                                </label>
                                <select name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][taxonomy]" class="tl-taxonomy-select">
                                    <option value=""><?php echo esc_html( Redshape_Easylabels_I18n::translate('Select taxonomy') ); ?></option>
                                    <?php if ($redshape_easylabels_tl_ptval && isset($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'])):
                                        foreach ($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'] as $redshape_easylabels_tl_ts => $redshape_easylabels_tl_ti): ?>
                                    <option value="<?php echo esc_attr($redshape_easylabels_tl_ts); ?>" <?php selected($redshape_easylabels_tl_taxval, $redshape_easylabels_tl_ts); ?>>
                                        <?php echo esc_html($redshape_easylabels_tl_ti['label']); ?>
                                    </option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>

                            <div class="label-field-group flex-grow">
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-category icon-sm"></span>
                                    <?php echo esc_html( Redshape_Easylabels_I18n::translate('Taxonomy Term') ); ?>
                                </label>
                                <div class="tl-term-picker">
                                    <button type="button" class="tl-term-trigger"><?php echo esc_html($redshape_easylabels_tl_term_name ?: Redshape_Easylabels_I18n::translate('Select term')); ?></button>
                                    <input type="hidden" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][term_id]" class="tl-term-value" value="<?php echo absint($redshape_easylabels_tl_termid); ?>" />
                                    <div class="tl-term-dropdown">
                                        <div class="tl-term-search-wrap">
                                            <input type="text" class="tl-term-search" placeholder="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Search term...') ); ?>" autocomplete="off" />
                                        </div>
                                        <div class="tl-term-list">
                                            <?php if ($redshape_easylabels_tl_ptval && $redshape_easylabels_tl_taxval && isset($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval]['terms'])):
                                                foreach ($redshape_easylabels_tax_data[$redshape_easylabels_tl_ptval]['taxonomies'][$redshape_easylabels_tl_taxval]['terms'] as $redshape_easylabels_tl_term): ?>
                                            <div class="tl-term-item<?php echo ($redshape_easylabels_tl_termid && $redshape_easylabels_tl_termid === $redshape_easylabels_tl_term['id']) ? ' selected' : ''; ?>" data-id="<?php echo absint($redshape_easylabels_tl_term['id']); ?>" data-name="<?php echo esc_attr($redshape_easylabels_tl_term['name']); ?>"><?php echo esc_html($redshape_easylabels_tl_term['name']); ?></div>
                                            <?php endforeach; endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Label appearance row -->
                        <div class="label-field-row">
                            <div class="label-field-group flex-grow">
                                <label class="label-field-label"><?php echo esc_html( Redshape_Easylabels_I18n::translate('Label name') ); ?></label>
                                <input type="text" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][name]" value="<?php echo esc_attr($redshape_easylabels_tl_name); ?>" class="label-name-input" placeholder="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('e.g. In Progress') ); ?>" />
                                <small class="field-description"><?php echo esc_html( Redshape_Easylabels_I18n::translate('Identification key') ); ?>: <code><?php echo esc_html($redshape_easylabels_tl_key); ?></code></small>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php echo esc_html( Redshape_Easylabels_I18n::translate('Color') ); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][color]" value="<?php echo esc_attr($redshape_easylabels_tl_color); ?>" class="label-color-input" />
                                    <span class="color-hex-display"><?php echo esc_attr($redshape_easylabels_tl_color); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php echo esc_html( Redshape_Easylabels_I18n::translate('Text color') ); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][text_color]" value="<?php echo esc_attr($redshape_easylabels_tl_tc); ?>" class="label-text-color-input" />
                                    <span class="color-hex-display"><?php echo esc_html(strtoupper($redshape_easylabels_tl_tc)); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php echo esc_html( Redshape_Easylabels_I18n::translate('Border radius (px)') ); ?></label>
                                <div class="border-radius-picker-wrapper">
                                    <input type="range" min="0" max="50" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][border_radius]" value="<?php echo absint($redshape_easylabels_tl_br); ?>" class="label-border-radius-input" />
                                    <span class="border-radius-value"><?php echo absint($redshape_easylabels_tl_br); ?>px</span>
                                </div>
                            </div>
                        </div>

                        <!-- Percentuali e frazioni -->
                        <div class="label-display-options">
                            <label class="label-checkbox-option label-checkbox-option-spaced">
                                <input type="checkbox"
                                       name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][show_percentage]"
                                       value="1"
                                       <?php checked($redshape_easylabels_tl_sp); ?> />
                                <span class="checkbox-label">
                                    <span class="dashicons dashicons-chart-pie icon-accent"></span>
                                    <strong><?php redshape_easylabels_cl_e('Show percentage in filters'); ?></strong>
                                </span>
                            </label>
                            <small class="field-description field-description-indented field-description-with-bottom-gap">
                                <?php redshape_easylabels_cl_e('Display percentage (2 decimals) relative to total posts next to count'); ?>
                            </small>
                            <label class="label-checkbox-option">
                                <input type="checkbox"
                                       name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][show_fraction]"
                                       value="1"
                                       <?php checked($redshape_easylabels_tl_sf); ?> />
                                <span class="checkbox-label">
                                    <span class="dashicons dashicons-editor-justify icon-accent"></span>
                                    <strong><?php redshape_easylabels_cl_e('Show fraction format (e.g.: 3/5)'); ?></strong>
                                </span>
                            </label>
                            <small class="field-description field-description-indented">
                                <?php redshape_easylabels_cl_e('Display count as fraction relative to total posts (e.g.: 3/5 instead of just 3)'); ?>
                            </small>
                        </div>

                        <!-- Aspetto avanzato: bordo, lampeggio -->
                        <div class="label-appearance-options">
                            <div class="label-field-group">
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-admin-customizer icon-accent icon-sm"></span>
                                    <?php redshape_easylabels_cl_e('Border Style'); ?>
                                </label>
                                <div class="border-style-options border-style-options-grid">
                                    <?php foreach ($redshape_easylabels_border_styles as $redshape_easylabels_tl_bval => $redshape_easylabels_tl_bstyle): ?>
                                        <label class="border-style-radio" data-border-style="<?php echo esc_attr($redshape_easylabels_tl_bval); ?>">
                                            <input type="radio"
                                                   name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][border_style]"
                                                   value="<?php echo esc_attr($redshape_easylabels_tl_bval); ?>"
                                                   class="label-border-style-input"
                                                   <?php checked($redshape_easylabels_tl_bs, $redshape_easylabels_tl_bval); ?> />
                                            <span class="radio-label">
                                                <strong><?php echo esc_html($redshape_easylabels_tl_bstyle['label']); ?></strong>
                                                <span class="border-preview-line" data-style="<?php echo esc_attr($redshape_easylabels_tl_bstyle['preview']); ?>"></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="label-field-group label-border-color-field" <?php echo ($redshape_easylabels_tl_bs === 'none') ? 'style="display:none;"' : ''; ?>>
                                <label class="label-field-label">
                                    <span class="dashicons dashicons-art icon-accent icon-sm"></span>
                                    <?php redshape_easylabels_cl_e('Border Color'); ?>
                                </label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][border_color]" value="<?php echo esc_attr($redshape_easylabels_tl_bc); ?>" class="label-border-color-input" />
                                    <span class="color-hex-display"><?php echo esc_html(strtoupper($redshape_easylabels_tl_bc)); ?></span>
                                </div>
                            </div>
                            <div class="label-blink-section">
                                <label class="label-checkbox-option">
                                    <input type="checkbox" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][blink]" value="1" class="label-blink-toggle" <?php checked($redshape_easylabels_tl_blink); ?> />
                                    <span class="checkbox-label">
                                        <span class="dashicons dashicons-visibility icon-accent"></span>
                                        <strong><?php redshape_easylabels_cl_e('Blinking effect'); ?></strong>
                                    </span>
                                </label>
                                <small class="field-description field-description-indented field-description-with-bottom-gap"><?php redshape_easylabels_cl_e('Label alternates between two colors'); ?></small>
                                <div class="blink-options" <?php echo $redshape_easylabels_tl_blink ? '' : 'style="display:none;"'; ?>>
                                    <div class="label-field-row">
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second background color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][blink_color2]" value="<?php echo esc_attr($redshape_easylabels_tl_blink2); ?>" class="label-blink-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper($redshape_easylabels_tl_blink2)); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second text color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][blink_text_color2]" value="<?php echo esc_attr($redshape_easylabels_tl_btc2); ?>" class="label-blink-text-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper($redshape_easylabels_tl_btc2)); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Second border color'); ?></label>
                                            <div class="color-picker-wrapper">
                                                <input type="color" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][blink_border_color2]" value="<?php echo esc_attr($redshape_easylabels_tl_bbc2); ?>" class="label-blink-border-color2-input" />
                                                <span class="color-hex-display"><?php echo esc_html(strtoupper($redshape_easylabels_tl_bbc2)); ?></span>
                                            </div>
                                        </div>
                                        <div class="label-field-group">
                                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Duration (ms)'); ?></label>
                                            <input type="number" name="taxonomy_labels[<?php echo esc_attr($redshape_easylabels_tl_key); ?>][blink_duration]" value="<?php echo absint($redshape_easylabels_tl_bdur); ?>" min="200" max="5000" step="100" class="label-blink-duration-input" style="width: 90px;" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php $redshape_easylabels_tl_counter++; endforeach; ?>

                <div class="add-label-placeholder">
                    <button type="button" id="add-taxonomy-label" class="add-new-label-settings-btn add-taxonomy-label-btn">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <span><?php echo esc_html( Redshape_Easylabels_I18n::translate('Add New Taxonomy Label') ); ?></span>
                    </button>
                </div>
            </div>

            <?php submit_button( Redshape_Easylabels_I18n::translate('Save Settings') ); ?>
        </form>

        <script>
        (function($){
            var tlData   = <?php echo wp_json_encode($redshape_easylabels_tax_data); ?>;
            var tlCount  = <?php echo absint($redshape_easylabels_tl_counter); ?>;
            var tlTxt    = {
                selectPostType : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Select content type') ); ?>,
                selectTaxonomy : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Select taxonomy') ); ?>,
                selectTerm     : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Select term') ); ?>,
                labelName      : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Label name') ); ?>,
                color          : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Color') ); ?>,
                textColor      : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Text color') ); ?>,
                borderRadius   : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Border radius (px)') ); ?>,
                idKey          : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Identification key') ); ?>,
                placeholder    : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('e.g. In Progress') ); ?>,
                contentType    : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Content Type') ); ?>,
                taxonomyType   : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Taxonomy Type') ); ?>,
                taxonomyTerm   : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Taxonomy Term') ); ?>,
                toggle         : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Toggle') ); ?>,
                clone          : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Clone label') ); ?>,
                remove         : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Remove label') ); ?>,
                dragToReorder  : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Drag to reorder') ); ?>,
                newLabel       : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('New Label') ); ?>,
                searchTerm     : <?php echo wp_json_encode( Redshape_Easylabels_I18n::translate('Search term...') ); ?>,
                borderStyle    : <?php echo wp_json_encode( redshape_easylabels_cl__('Border Style') ); ?>,
                borderColor    : <?php echo wp_json_encode( redshape_easylabels_cl__('Border Color') ); ?>,
                blinkEffect    : <?php echo wp_json_encode( redshape_easylabels_cl__('Blinking effect') ); ?>,
                blinkDesc      : <?php echo wp_json_encode( redshape_easylabels_cl__('Label alternates between two colors') ); ?>,
                secondBgColor  : <?php echo wp_json_encode( redshape_easylabels_cl__('Second background color') ); ?>,
                secondTxtColor : <?php echo wp_json_encode( redshape_easylabels_cl__('Second text color') ); ?>,
                secondBdrColor : <?php echo wp_json_encode( redshape_easylabels_cl__('Second border color') ); ?>,
                durationMs     : <?php echo wp_json_encode( redshape_easylabels_cl__('Duration (ms)') ); ?>,
                showPct        : <?php echo wp_json_encode( redshape_easylabels_cl__('Show percentage in filters') ); ?>,
                showPctDesc    : <?php echo wp_json_encode( redshape_easylabels_cl__('Display percentage (2 decimals) relative to total posts next to count') ); ?>,
                showFrac       : <?php echo wp_json_encode( redshape_easylabels_cl__('Show fraction format (e.g.: 3/5)') ); ?>,
                showFracDesc   : <?php echo wp_json_encode( redshape_easylabels_cl__('Display count as fraction relative to total posts (e.g.: 3/5 instead of just 3)') ); ?>,
            };
            var tlBorderStyles = <?php echo wp_json_encode($redshape_easylabels_border_styles); ?>;
            function escapeTlHtml(value) {
                return $('<div>').text(value == null ? '' : String(value)).html();
            }
            function buildTlBorderStyleRadios(key) {
                var html = '';
                $.each(tlBorderStyles, function(bval, bstyle) {
                    html += '<label class="border-style-radio" data-border-style="' + escapeTlHtml(bval) + '">' +
                        '<input type="radio" name="taxonomy_labels[' + escapeTlHtml(key) + '][border_style]" value="' + escapeTlHtml(bval) + '" class="label-border-style-input"' + (bval === 'none' ? ' checked' : '') + ' />' +
                        '<span class="radio-label"><strong>' + escapeTlHtml(bstyle.label) + '</strong>' +
                        '<span class="border-preview-line" data-style="' + escapeTlHtml(bstyle.preview) + '"></span></span></label>';
                });
                return html;
            }

            // ─── Cascade: post type → taxonomy dropdown ──────────────────────
            $(document).on('change', '.tl-post-type-select', function() {
                var $card   = $(this).closest('.label-editor-card');
                var ptSlug  = $(this).val();
                var $taxSel = $card.find('.tl-taxonomy-select');
                var $picker = $card.find('.tl-term-picker');

                $taxSel.empty().append($('<option>', { value: '', text: tlTxt.selectTaxonomy }));
                $picker.find('.tl-term-value').val('');
                $picker.find('.tl-term-trigger').text(tlTxt.selectTerm);
                $picker.find('.tl-term-list').empty();
                $picker.find('.tl-term-search').val('');
                $picker.removeClass('open');

                if (ptSlug && tlData[ptSlug]) {
                    $.each(tlData[ptSlug].taxonomies, function(taxSlug, taxInfo) {
                        $taxSel.append($('<option>', { value: taxSlug, text: taxInfo.label }));
                    });
                }
                // Update header badges
                var ptLabel = ptSlug && tlData[ptSlug] ? tlData[ptSlug].label : '';
                $card.find('.label-header-post-types').empty();
                if (ptLabel) {
                    $('<span>', {
                        class: 'header-post-type-badge tl-badge-pt',
                        text: ptLabel
                    }).appendTo($card.find('.label-header-post-types'));
                }
            });

            // ─── Cascade: taxonomy → term picker ─────────────────────────────
            $(document).on('change', '.tl-taxonomy-select', function() {
                var $card   = $(this).closest('.label-editor-card');
                var ptSlug  = $card.find('.tl-post-type-select').val();
                var taxSlug = $(this).val();
                var $picker = $card.find('.tl-term-picker');
                var $list   = $picker.find('.tl-term-list').empty();

                $picker.find('.tl-term-value').val('');
                $picker.find('.tl-term-trigger').text(tlTxt.selectTerm);
                $picker.find('.tl-term-search').val('');
                $picker.removeClass('open');

                if (ptSlug && taxSlug && tlData[ptSlug] && tlData[ptSlug].taxonomies[taxSlug]) {
                    $.each(tlData[ptSlug].taxonomies[taxSlug].terms, function(i, term) {
                        $('<div>', {
                            class: 'tl-term-item',
                            text: String(term.name)
                        }).data({
                            id: String(term.id),
                            name: String(term.name)
                        }).appendTo($list);
                    });
                }
                // Update taxonomy badge, clear term badge
                $card.find('.tl-badge-tax').remove();
                $card.find('.tl-badge-term').remove();
                if (taxSlug && tlData[ptSlug] && tlData[ptSlug].taxonomies[taxSlug]) {
                    var taxLabel = tlData[ptSlug].taxonomies[taxSlug].label;
                    $('<span>', {
                        class: 'header-post-type-badge tl-badge-tax',
                        text: taxLabel
                    }).appendTo($card.find('.label-header-post-types'));
                }
            });

            // ─── Term picker: open/close dropdown ────────────────────────────
            $(document).on('click', '.tl-term-trigger', function(e) {
                e.stopPropagation();
                var $picker = $(this).closest('.tl-term-picker');
                var wasOpen = $picker.hasClass('open');
                $('.tl-term-picker.open').removeClass('open');
                if (!wasOpen) {
                    $picker.addClass('open');
                    $picker.find('.tl-term-search').val('').focus();
                    $picker.find('.tl-term-item').show();
                }
            });

            // ─── Term picker: select a term ───────────────────────────────────
            $(document).on('click', '.tl-term-item', function() {
                var $item    = $(this);
                var $picker  = $item.closest('.tl-term-picker');
                var $card    = $item.closest('.label-editor-card');
                var termId   = $item.data('id');
                var termName = $item.data('name');
                $picker.find('.tl-term-value').val(termId);
                $picker.find('.tl-term-trigger').text(termName);
                $picker.find('.tl-term-item').removeClass('selected');
                $item.addClass('selected');
                $picker.removeClass('open');
                // Update term badge
                $card.find('.tl-badge-term').remove();
                if (termId) {
                    $('<span>', {
                        class: 'header-post-type-badge tl-badge-term',
                        text: termName
                    }).appendTo($card.find('.label-header-post-types'));
                }
            });

            // ─── Term search filter ───────────────────────────────────────────
            $(document).on('input', '.tl-term-search', function() {
                var q = $(this).val().toLowerCase();
                $(this).closest('.tl-term-picker').find('.tl-term-item').each(function() {
                    var name = String($(this).data('name')).toLowerCase();
                    $(this).toggle(!q || name.indexOf(q) !== -1);
                });
            });

            // ─── Close term picker on outside click ───────────────────────────
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.tl-term-picker').length) {
                    $('.tl-term-picker.open').removeClass('open');
                }
            });

            // ─── Add new taxonomy label card ─────────────────────────────────
            $(document).on('click', '.add-taxonomy-label-btn', function() {
                var key = 'tl_new_' + tlCount;
                tlCount++;

                // Build post type options
                var ptOptions = '<option value="">' + escapeTlHtml(tlTxt.selectPostType) + '</option>';
                $.each(tlData, function(ptSlug, ptInfo) {
                    ptOptions += '<option value="' + escapeTlHtml(ptSlug) + '">' + escapeTlHtml(ptInfo.label) + '</option>';
                });

                var $card = $('<div class="label-editor-card new-label" data-index="' + tlCount + '">' +
                    '<div class="label-editor-header">' +
                        '<div class="label-drag-handle" title="' + escapeTlHtml(tlTxt.dragToReorder) + '">' +
                            '<span class="dashicons dashicons-menu"></span>' +
                        '</div>' +
                        '<div class="label-preview-large">' +
                            '<span class="label-badge" style="background-color:#007cba;color:#ffffff;border-radius:0px;border:none;">' + escapeTlHtml(tlTxt.newLabel) + '</span>' +
                            '<div class="label-header-post-types"></div>' +
                        '</div>' +
                        '<div class="label-header-actions">' +
                            '<button type="button" class="toggle-label-btn" title="' + escapeTlHtml(tlTxt.toggle) + '">' +
                                '<span class="dashicons dashicons-arrow-down-alt2"></span>' +
                            '</button>' +
                            '<button type="button" class="clone-taxonomy-label-btn" title="' + escapeTlHtml(tlTxt.clone) + '">' +
                                '<span class="dashicons dashicons-admin-page"></span>' +
                            '</button>' +
                            '<button type="button" class="remove-label-btn" title="' + escapeTlHtml(tlTxt.remove) + '">' +
                                '<span class="dashicons dashicons-trash"></span>' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                    '<div class="label-editor-body">' +
                        '<input type="hidden" name="taxonomy_labels[' + escapeTlHtml(key) + '][key]" value="' + escapeTlHtml(key) + '" />' +
                        '<div class="label-field-row">' +
                            '<div class="label-field-group flex-grow">' +
                                '<label class="label-field-label"><span class="dashicons dashicons-admin-post icon-sm"></span>' + escapeTlHtml(tlTxt.contentType) + '</label>' +
                                '<select name="taxonomy_labels[' + escapeTlHtml(key) + '][post_type]" class="tl-post-type-select">' + ptOptions + '</select>' +
                            '</div>' +
                            '<div class="label-field-group flex-grow">' +
                                '<label class="label-field-label"><span class="dashicons dashicons-tag icon-sm"></span>' + escapeTlHtml(tlTxt.taxonomyType) + '</label>' +
                                '<select name="taxonomy_labels[' + escapeTlHtml(key) + '][taxonomy]" class="tl-taxonomy-select"><option value="">' + escapeTlHtml(tlTxt.selectTaxonomy) + '</option></select>' +
                            '</div>' +
                            '<div class="label-field-group flex-grow">' +
                                '<label class="label-field-label"><span class="dashicons dashicons-category icon-sm"></span>' + escapeTlHtml(tlTxt.taxonomyTerm) + '</label>' +
                                '<div class="tl-term-picker">' +
                                    '<button type="button" class="tl-term-trigger">' + escapeTlHtml(tlTxt.selectTerm) + '</button>' +
                                    '<input type="hidden" name="taxonomy_labels[' + escapeTlHtml(key) + '][term_id]" class="tl-term-value" value="" />' +
                                    '<div class="tl-term-dropdown">' +
                                        '<div class="tl-term-search-wrap">' +
                                            '<input type="text" class="tl-term-search" placeholder="' + escapeTlHtml(tlTxt.searchTerm) + '" autocomplete="off" />' +
                                        '</div>' +
                                        '<div class="tl-term-list"></div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="label-field-row">' +
                            '<div class="label-field-group flex-grow">' +
                                '<label class="label-field-label">' + escapeTlHtml(tlTxt.labelName) + '</label>' +
                                '<input type="text" name="taxonomy_labels[' + escapeTlHtml(key) + '][name]" value="" class="label-name-input" placeholder="' + escapeTlHtml(tlTxt.placeholder) + '" />' +
                                '<small class="field-description">' + escapeTlHtml(tlTxt.idKey) + ': <code>' + escapeTlHtml(key) + '</code></small>' +
                            '</div>' +
                            '<div class="label-field-group">' +
                                '<label class="label-field-label">' + escapeTlHtml(tlTxt.color) + '</label>' +
                                '<div class="color-picker-wrapper">' +
                                    '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][color]" value="#007cba" class="label-color-input" />' +
                                    '<span class="color-hex-display">#007cba</span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="label-field-group">' +
                                '<label class="label-field-label">' + escapeTlHtml(tlTxt.textColor) + '</label>' +
                                '<div class="color-picker-wrapper">' +
                                    '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][text_color]" value="#ffffff" class="label-text-color-input" />' +
                                    '<span class="color-hex-display">#FFFFFF</span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="label-field-group">' +
                                '<label class="label-field-label">' + escapeTlHtml(tlTxt.borderRadius) + '</label>' +
                                '<div class="border-radius-picker-wrapper">' +
                                    '<input type="range" min="0" max="50" name="taxonomy_labels[' + escapeTlHtml(key) + '][border_radius]" value="0" class="label-border-radius-input" />' +
                                    '<span class="border-radius-value">0px</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="label-display-options">' +
                            '<label class="label-checkbox-option label-checkbox-option-spaced">' +
                                '<input type="checkbox" name="taxonomy_labels[' + escapeTlHtml(key) + '][show_percentage]" value="1" />' +
                                '<span class="checkbox-label"><span class="dashicons dashicons-chart-pie icon-accent"></span><strong>' + escapeTlHtml(tlTxt.showPct) + '</strong></span>' +
                            '</label>' +
                            '<small class="field-description field-description-indented field-description-with-bottom-gap">' + escapeTlHtml(tlTxt.showPctDesc) + '</small>' +
                            '<label class="label-checkbox-option">' +
                                '<input type="checkbox" name="taxonomy_labels[' + escapeTlHtml(key) + '][show_fraction]" value="1" />' +
                                '<span class="checkbox-label"><span class="dashicons dashicons-editor-justify icon-accent"></span><strong>' + escapeTlHtml(tlTxt.showFrac) + '</strong></span>' +
                            '</label>' +
                            '<small class="field-description field-description-indented">' + escapeTlHtml(tlTxt.showFracDesc) + '</small>' +
                        '</div>' +
                        '<div class="label-appearance-options">' +
                            '<div class="label-field-group">' +
                                '<label class="label-field-label"><span class="dashicons dashicons-admin-customizer icon-accent icon-sm"></span>' + escapeTlHtml(tlTxt.borderStyle) + '</label>' +
                                '<div class="border-style-options border-style-options-grid">' + buildTlBorderStyleRadios(key) + '</div>' +
                            '</div>' +
                            '<div class="label-field-group label-border-color-field" style="display:none;">' +
                                '<label class="label-field-label"><span class="dashicons dashicons-art icon-accent icon-sm"></span>' + escapeTlHtml(tlTxt.borderColor) + '</label>' +
                                '<div class="color-picker-wrapper">' +
                                    '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][border_color]" value="#007cba" class="label-border-color-input" />' +
                                    '<span class="color-hex-display">#007CBA</span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="label-blink-section">' +
                                '<label class="label-checkbox-option">' +
                                    '<input type="checkbox" name="taxonomy_labels[' + escapeTlHtml(key) + '][blink]" value="1" class="label-blink-toggle" />' +
                                    '<span class="checkbox-label"><span class="dashicons dashicons-visibility icon-accent"></span><strong>' + escapeTlHtml(tlTxt.blinkEffect) + '</strong></span>' +
                                '</label>' +
                                '<small class="field-description field-description-indented field-description-with-bottom-gap">' + escapeTlHtml(tlTxt.blinkDesc) + '</small>' +
                                '<div class="blink-options" style="display:none;">' +
                                    '<div class="label-field-row">' +
                                        '<div class="label-field-group">' +
                                            '<label class="label-field-label">' + escapeTlHtml(tlTxt.secondBgColor) + '</label>' +
                                            '<div class="color-picker-wrapper">' +
                                                '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][blink_color2]" value="#ffffff" class="label-blink-color2-input" />' +
                                                '<span class="color-hex-display">#FFFFFF</span>' +
                                            '</div>' +
                                        '</div>' +
                                        '<div class="label-field-group">' +
                                            '<label class="label-field-label">' + escapeTlHtml(tlTxt.secondTxtColor) + '</label>' +
                                            '<div class="color-picker-wrapper">' +
                                                '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][blink_text_color2]" value="#000000" class="label-blink-text-color2-input" />' +
                                                '<span class="color-hex-display">#000000</span>' +
                                            '</div>' +
                                        '</div>' +
                                        '<div class="label-field-group">' +
                                            '<label class="label-field-label">' + escapeTlHtml(tlTxt.secondBdrColor) + '</label>' +
                                            '<div class="color-picker-wrapper">' +
                                                '<input type="color" name="taxonomy_labels[' + escapeTlHtml(key) + '][blink_border_color2]" value="#007cba" class="label-blink-border-color2-input" />' +
                                                '<span class="color-hex-display">#007CBA</span>' +
                                            '</div>' +
                                        '</div>' +
                                        '<div class="label-field-group">' +
                                            '<label class="label-field-label">' + escapeTlHtml(tlTxt.durationMs) + '</label>' +
                                            '<input type="number" name="taxonomy_labels[' + escapeTlHtml(key) + '][blink_duration]" value="1000" min="200" max="5000" step="100" class="label-blink-duration-input" style="width: 90px;" />' +
                                        '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>');

                $card.insertBefore('.taxonomy-labels-sortable-container .add-label-placeholder');
                setTimeout(function() { $card.removeClass('new-label'); }, 300);
            });

            // ─── Clone taxonomy label card ────────────────────────────────────
            $(document).on('click', '.clone-taxonomy-label-btn', function(e) {
                e.preventDefault(); e.stopPropagation();
                var $src   = $(this).closest('.label-editor-card');
                var $clone = $src.clone(false);
                var newKey = 'tl_new_' + tlCount++;
                $clone.find('[name]').each(function() {
                    $(this).attr('name', $(this).attr('name').replace(/^taxonomy_labels\[[^\]]+\]/, 'taxonomy_labels[' + newKey + ']'));
                });
                $clone.find('input[name="taxonomy_labels[' + newKey + '][key]"]').val(newKey);
                $clone.removeClass('collapsed').addClass('new-label')
                      .insertBefore('.taxonomy-labels-sortable-container .add-label-placeholder');
                setTimeout(function() { $clone.removeClass('new-label'); }, 300);
            });

            // ─── Sortable for taxonomy labels ─────────────────────────────────
            function initTaxonomyLabelsDragAndDrop() {
                if (typeof Sortable === 'undefined') { setTimeout(initTaxonomyLabelsDragAndDrop, 300); return; }
                var container = document.querySelector('.taxonomy-labels-sortable-container');
                if (!container) return;
                if (container._tlSortable) { container._tlSortable.destroy(); }
                container._tlSortable = Sortable.create(container, {
                    handle: '.label-drag-handle',
                    draggable: '.label-editor-card',
                    animation: 150,
                    ghostClass: 'label-card-ghost',
                    chosenClass: 'label-card-chosen',
                });
            }
            if (document.querySelector('.taxonomy-labels-sortable-container')) {
                initTaxonomyLabelsDragAndDrop();
            }

        }(jQuery));
        </script>

    <?php elseif ($redshape_easylabels_active_tab == 'default-labels'): ?>
        <!-- TAB ETICHETTE DI DEFAULT -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="default-labels" />
            
            <h2><?php redshape_easylabels_cl_e('Default Labels Management'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-admin-generic"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Configure system labels'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Customize the "All" and "No Label" default filters that appear in your content lists. Enable or disable them, change names, colors, and border styles to match your design.'); ?></p>
                </div>
            </div>
            
            <?php // $redshape_easylabels_default_label_settings, $redshape_easylabels_default_names, $redshape_easylabels_current_language provided by prepare_view_data() ?>
            
            <div class="labels-container">
                <!-- Card Etichetta "Tutti" -->
                <div class="label-editor-card">
                    <div class="label-editor-header">
                        <div class="label-preview-large">
                            <?php 
                            $redshape_easylabels_all_preview_border = '';
                            $redshape_easylabels_all_border_style = !empty($redshape_easylabels_default_label_settings['all']['border_style']) ? $redshape_easylabels_default_label_settings['all']['border_style'] : 'none';
                            if ($redshape_easylabels_all_border_style === 'none') {
                                // Bordo con colore della label
                                $redshape_easylabels_all_preview_border = ' border: 2px solid ' . esc_attr($redshape_easylabels_default_label_settings['all']['color']) . ';';
                            } else {
                                // Bordo con colore personalizzato
                                $redshape_easylabels_all_preview_border = ' border: 2px ' . esc_attr($redshape_easylabels_all_border_style) . ' ' . esc_attr(!empty($redshape_easylabels_default_label_settings['all']['border_color']) ? $redshape_easylabels_default_label_settings['all']['border_color'] : '#2271b1') . ';';
                            }
                            ?>
                            <?php $redshape_easylabels_all_br = isset($redshape_easylabels_default_label_settings['all']['border_radius']) ? intval($redshape_easylabels_default_label_settings['all']['border_radius']) : 0; ?>
                            <span class="label-badge all-preview" style="background-color: <?php echo esc_attr($redshape_easylabels_default_label_settings['all']['color']); ?>; border-radius: <?php echo esc_attr($redshape_easylabels_all_br); ?>px;<?php echo esc_attr($redshape_easylabels_all_preview_border); ?>">
                                <?php echo esc_html($redshape_easylabels_default_label_settings['all']['name']); ?>
                            </span>
                        </div>
                        <div class="default-label-toggle">
                            <label class="switch-inline">
                                <input type="checkbox" name="default_labels[all][enabled]" value="1" <?php checked(!empty($redshape_easylabels_default_label_settings['all']['enabled'])); ?> />
                                <span class="slider-inline"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="label-editor-body">
                        <div class="label-field-group">
                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Label key'); ?></label>
                            <input type="text" value="all" class="label-key-input" readonly />
                            <small class="field-description"><?php redshape_easylabels_cl_e('Special filter to show all content'); ?></small>
                        </div>
                        
                        <div class="label-field-row">
                            <div class="label-field-group flex-grow">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Label name'); ?></label>
                                    <div class="default-label-row">
                                    <input type="text" 
                                           name="default_labels[all][name]" 
                                           value="<?php echo esc_attr($redshape_easylabels_default_label_settings['all']['name']); ?>" 
                                           class="label-name-input all-label-input" 
                                           placeholder="<?php redshape_easylabels_cl_e('e.g. All, Everything, View All'); ?>" 
                                         />
                                    <button type="button" 
                                            class="reset-default-label-btn" 
                                            data-target="all" 
                                            data-default-name="<?php echo esc_attr($redshape_easylabels_default_names['all']); ?>"
                                            data-default-color="#2271b1"
                                            data-default-border-style="none"
                                            data-default-border-color="#2271b1"
                                            data-default-border-radius="0"
                                            data-default-enabled="1"
                                            title="<?php redshape_easylabels_cl_e('Reset to default'); ?>">
                                        <span class="dashicons dashicons-image-rotate"></span>
                                        <?php redshape_easylabels_cl_e('Reset'); ?>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Color'); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" 
                                           name="default_labels[all][color]" 
                                           value="<?php echo esc_attr($redshape_easylabels_default_label_settings['all']['color']); ?>" 
                                           class="label-color-input all-color-input" />
                                    <span class="color-hex-display"><?php echo esc_attr(strtoupper($redshape_easylabels_default_label_settings['all']['color'])); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Radius'); ?></label>
                                <div class="border-radius-picker-wrapper">
                                    <input type="range" min="0" max="50"
                                           name="default_labels[all][border_radius]"
                                           value="<?php echo esc_attr($redshape_easylabels_all_br); ?>"
                                           class="label-border-radius-input all-border-radius-input" />
                                    <span class="border-radius-value"><?php echo esc_html($redshape_easylabels_all_br); ?>px</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Border Style Options -->
                        <div class="label-field-group">
                            <label class="label-field-label">
                                <span class="dashicons dashicons-admin-customizer icon-accent icon-sm"></span>
                                <?php redshape_easylabels_cl_e('Border Style'); ?>
                            </label>
                            <div class="border-style-options border-style-options-grid">
                                <?php
                                $redshape_easylabels_current_all_border_style = !empty($redshape_easylabels_default_label_settings['all']['border_style']) ? $redshape_easylabels_default_label_settings['all']['border_style'] : 'none';
                                foreach ($redshape_easylabels_border_styles as $redshape_easylabels_value => $redshape_easylabels_style): ?>
                                    <label class="border-style-radio" data-border-style="<?php echo esc_attr($redshape_easylabels_value); ?>">
                                        <input type="radio" 
                                               name="default_labels[all][border_style]" 
                                               value="<?php echo esc_attr($redshape_easylabels_value); ?>"
                                               class="all-border-style-input"
                                               <?php checked($redshape_easylabels_current_all_border_style, $redshape_easylabels_value); ?> />
                                        <span class="radio-label">
                                            <strong><?php echo esc_html($redshape_easylabels_style['label']); ?></strong>
                                            <span class="border-preview-line" data-style="<?php echo esc_attr($redshape_easylabels_style['preview']); ?>"></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Border Color Picker (shown when border style is not 'none') -->
                        <div class="label-field-group all-border-color-field" style="<?php echo empty($redshape_easylabels_default_label_settings['all']['border_style']) || $redshape_easylabels_default_label_settings['all']['border_style'] === 'none' ? 'display: none;' : ''; ?>">
                            <label class="label-field-label">
                                <span class="dashicons dashicons-art icon-accent icon-sm"></span>
                                <?php redshape_easylabels_cl_e('Border Color'); ?>
                            </label>
                            <div class="color-picker-wrapper">
                                <input type="color" 
                                       name="default_labels[all][border_color]" 
                                       value="<?php echo esc_attr(!empty($redshape_easylabels_default_label_settings['all']['border_color']) ? $redshape_easylabels_default_label_settings['all']['border_color'] : '#2271b1'); ?>"
                                       class="border-color-input all-border-color-input" />
                                <span class="color-hex-display"><?php echo esc_html(strtoupper(!empty($redshape_easylabels_default_label_settings['all']['border_color']) ? $redshape_easylabels_default_label_settings['all']['border_color'] : '#2271b1')); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Card Etichetta "Nessuna Label" -->
                <div class="label-editor-card">
                    <div class="label-editor-header">
                        <div class="label-preview-large">
                            <?php 
                            $redshape_easylabels_preview_border = '';
                            $redshape_easylabels_none_border_style = !empty($redshape_easylabels_default_label_settings['none']['border_style']) ? $redshape_easylabels_default_label_settings['none']['border_style'] : 'none';
                            if ($redshape_easylabels_none_border_style === 'none') {
                                // Bordo con colore della label
                                $redshape_easylabels_preview_border = ' border: 2px solid ' . esc_attr($redshape_easylabels_default_label_settings['none']['color']) . ';';
                            } else {
                                // Bordo con colore personalizzato
                                $redshape_easylabels_preview_border = ' border: 2px ' . esc_attr($redshape_easylabels_none_border_style) . ' ' . esc_attr(!empty($redshape_easylabels_default_label_settings['none']['border_color']) ? $redshape_easylabels_default_label_settings['none']['border_color'] : '#999999') . ';';
                            }
                            ?>
                            <?php $redshape_easylabels_none_br = isset($redshape_easylabels_default_label_settings['none']['border_radius']) ? intval($redshape_easylabels_default_label_settings['none']['border_radius']) : 0; ?>
                            <span class="label-badge none-preview" style="background-color: <?php echo esc_attr($redshape_easylabels_default_label_settings['none']['color']); ?>; border-radius: <?php echo esc_attr($redshape_easylabels_none_br); ?>px;<?php echo esc_attr($redshape_easylabels_preview_border); ?>">
                                <?php echo esc_html($redshape_easylabels_default_label_settings['none']['name']); ?>
                            </span>
                        </div>
                        <div class="default-label-toggle">
                            <label class="switch-inline">
                                <input type="checkbox" name="default_labels[none][enabled]" value="1" <?php checked(!empty($redshape_easylabels_default_label_settings['none']['enabled'])); ?> />
                                <span class="slider-inline"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="label-editor-body">
                        <div class="label-field-group">
                            <label class="label-field-label"><?php redshape_easylabels_cl_e('Label key'); ?></label>
                            <input type="text" value="none" class="label-key-input" readonly />
                            <small class="field-description"><?php redshape_easylabels_cl_e('Special filter to show content without labels'); ?></small>
                        </div>
                        
                        <div class="label-field-row">
                            <div class="label-field-group flex-grow">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Label name'); ?></label>
                                    <div class="default-label-row">
                                    <input type="text" 
                                           name="default_labels[none][name]" 
                                           value="<?php echo esc_attr($redshape_easylabels_default_label_settings['none']['name']); ?>" 
                                           class="label-name-input none-label-input" 
                                           placeholder="<?php redshape_easylabels_cl_e('e.g. No Label, Unlabeled, Without Labels'); ?>" 
                                         />
                                    <button type="button" 
                                            class="reset-default-label-btn" 
                                            data-target="none" 
                                            data-default-name="<?php echo esc_attr($redshape_easylabels_default_names['none']); ?>"
                                            data-default-color="#646970"
                                            data-default-border-style="none"
                                            data-default-border-color="#646970"
                                            data-default-border-radius="0"
                                            data-default-enabled="1"
                                            title="<?php redshape_easylabels_cl_e('Reset to default'); ?>">
                                        <span class="dashicons dashicons-image-rotate"></span>
                                        <?php redshape_easylabels_cl_e('Reset'); ?>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Color'); ?></label>
                                <div class="color-picker-wrapper">
                                    <input type="color" 
                                           name="default_labels[none][color]" 
                                           value="<?php echo esc_attr($redshape_easylabels_default_label_settings['none']['color']); ?>" 
                                           class="label-color-input none-color-input" />
                                    <span class="color-hex-display"><?php echo esc_attr(strtoupper($redshape_easylabels_default_label_settings['none']['color'])); ?></span>
                                </div>
                            </div>
                            <div class="label-field-group">
                                <label class="label-field-label"><?php redshape_easylabels_cl_e('Radius'); ?></label>
                                <div class="border-radius-picker-wrapper">
                                    <input type="range" min="0" max="50"
                                           name="default_labels[none][border_radius]"
                                           value="<?php echo esc_attr($redshape_easylabels_none_br); ?>"
                                           class="label-border-radius-input none-border-radius-input" />
                                    <span class="border-radius-value"><?php echo esc_html($redshape_easylabels_none_br); ?>px</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Border Style Options -->
                        <div class="label-field-group">
                            <label class="label-field-label">
                                <span class="dashicons dashicons-admin-customizer icon-accent icon-sm"></span>
                                <?php redshape_easylabels_cl_e('Border Style'); ?>
                            </label>
                            <div class="border-style-options border-style-options-grid">
                                <?php
                                $redshape_easylabels_current_border_style = !empty($redshape_easylabels_default_label_settings['none']['border_style']) ? $redshape_easylabels_default_label_settings['none']['border_style'] : 'none';
                                foreach ($redshape_easylabels_border_styles as $redshape_easylabels_value => $redshape_easylabels_style): ?>
                                    <label class="border-style-radio" data-border-style="<?php echo esc_attr($redshape_easylabels_value); ?>">
                                        <input type="radio" 
                                               name="default_labels[none][border_style]" 
                                               value="<?php echo esc_attr($redshape_easylabels_value); ?>"
                                               class="none-border-style-input"
                                               <?php checked($redshape_easylabels_current_border_style, $redshape_easylabels_value); ?> />
                                        <span class="radio-label">
                                            <strong><?php echo esc_html($redshape_easylabels_style['label']); ?></strong>
                                            <span class="border-preview-line" data-style="<?php echo esc_attr($redshape_easylabels_style['preview']); ?>"></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Border Color Picker (shown when border style is not 'none') -->
                        <div class="label-field-group none-border-color-field" style="<?php echo empty($redshape_easylabels_default_label_settings['none']['border_style']) || $redshape_easylabels_default_label_settings['none']['border_style'] === 'none' ? 'display: none;' : ''; ?>">
                            <label class="label-field-label">
                                <span class="dashicons dashicons-art icon-accent icon-sm"></span>
                                <?php redshape_easylabels_cl_e('Border Color'); ?>
                            </label>
                            <div class="color-picker-wrapper">
                                <input type="color" 
                                       name="default_labels[none][border_color]" 
                                       value="<?php echo esc_attr(!empty($redshape_easylabels_default_label_settings['none']['border_color']) ? $redshape_easylabels_default_label_settings['none']['border_color'] : '#999999'); ?>"
                                       class="border-color-input none-border-color-input" />
                                <span class="color-hex-display"><?php echo esc_html(strtoupper(!empty($redshape_easylabels_default_label_settings['none']['border_color']) ? $redshape_easylabels_default_label_settings['none']['border_color'] : '#999999')); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'permissions'): ?>
        <!-- TAB RUOLI E PERMESSI -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="permissions" />
            
            <h2><?php redshape_easylabels_cl_e('Roles and Permissions Management'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-admin-users"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Control who can access features'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Define which user roles can access the plugin menu, assign labels to content, and view or edit internal notes. Administrators always have full access to all features.'); ?></p>
                </div>
            </div>
            
            <div class="permissions-container">
                <!-- Card per Accesso Menu -->
                <div class="permission-card">
                    <div class="permission-header">
                        <div class="permission-icon">
                            <span class="dashicons dashicons-admin-settings"></span>
                        </div>
                        <div class="permission-title">
                            <h3><?php redshape_easylabels_cl_e('Menu Access'); ?></h3>
                            <p><?php redshape_easylabels_cl_e('Who can view and access the plugin configuration menu'); ?></p>
                        </div>
                    </div>
                    
                    <div class="permission-body">
                        <div class="admin-always-notice">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <strong><?php redshape_easylabels_cl_e('Administrator:'); ?></strong>
                            <?php redshape_easylabels_cl_e('Always has full access'); ?>
                        </div>
                        <div class="roles-grid">
                            <?php foreach ($redshape_easylabels_all_roles as $redshape_easylabels_role_key => $redshape_easylabels_role_name): ?>
                                <?php if ($redshape_easylabels_role_key !== 'administrator'): ?>
                                    <label class="role-checkbox">
                                        <input type="checkbox" 
                                               name="menu_roles[]" 
                                               value="<?php echo esc_attr($redshape_easylabels_role_key); ?>"
                                               <?php checked(in_array($redshape_easylabels_role_key, $redshape_easylabels_role_settings['menu_roles'])); ?> />
                                        <span class="checkmark"></span>
                                        <span class="role-name"><?php echo esc_html($redshape_easylabels_role_name); ?></span>
                                    </label>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Card per Gestione Etichette -->
                <div class="permission-card">
                    <div class="permission-header">
                        <div class="permission-icon">
                            <span class="dashicons dashicons-tag"></span>
                        </div>
                        <div class="permission-title">
                            <h3><?php redshape_easylabels_cl_e('Label Management'); ?></h3>
                            <p><?php redshape_easylabels_cl_e('Who can view and edit labels on content'); ?></p>
                        </div>
                    </div>
                    
                    <div class="permission-body">
                        <div class="roles-grid">
                            <?php foreach ($redshape_easylabels_all_roles as $redshape_easylabels_role_key => $redshape_easylabels_role_name): ?>
                                <label class="role-checkbox">
                                    <input type="checkbox" 
                                           name="labels_roles[]" 
                                           value="<?php echo esc_attr($redshape_easylabels_role_key); ?>"
                                           <?php checked(in_array($redshape_easylabels_role_key, $redshape_easylabels_role_settings['labels_roles'])); ?> />
                                    <span class="checkmark"></span>
                                    <span class="role-name"><?php echo esc_html($redshape_easylabels_role_name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Card per Gestione Note -->
                <div class="permission-card">
                    <div class="permission-header">
                        <div class="permission-icon">
                            <span class="dashicons dashicons-edit-page"></span>
                        </div>
                        <div class="permission-title">
                            <h3><?php redshape_easylabels_cl_e('Notes Management'); ?></h3>
                            <p><?php redshape_easylabels_cl_e('Who can view and edit internal notes on content'); ?></p>
                        </div>
                    </div>
                    
                    <div class="permission-body">
                        <div class="roles-grid">
                            <?php foreach ($redshape_easylabels_all_roles as $redshape_easylabels_role_key => $redshape_easylabels_role_name): ?>
                                <label class="role-checkbox">
                                    <input type="checkbox" 
                                           name="notes_roles[]" 
                                           value="<?php echo esc_attr($redshape_easylabels_role_key); ?>"
                                           <?php checked(in_array($redshape_easylabels_role_key, $redshape_easylabels_role_settings['notes_roles'])); ?> />
                                    <span class="checkmark"></span>
                                    <span class="role-name"><?php echo esc_html($redshape_easylabels_role_name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'post-types'): ?>
        <!-- TAB TIPI DI CONTENUTO -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="post-types" />
            
            <h2><?php redshape_easylabels_cl_e('Enabled Content Types'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-admin-post"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Choose where to use Easy Labels'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Select content types on which you want to enable labels and notes features. Custom columns and meta boxes will appear only for selected types.'); ?></p>
                </div>
            </div>
            
            <div class="post-types-container">
                <div class="post-types-grid">
                    <?php foreach ($redshape_easylabels_post_types as $redshape_easylabels_post_type_key => $redshape_easylabels_post_type_obj): ?>
                        <label class="post-type-card">
                            <input type="checkbox" 
                                   name="enabled_post_types[]" 
                                   value="<?php echo esc_attr($redshape_easylabels_post_type_key); ?>"
                                   <?php checked(in_array($redshape_easylabels_post_type_key, $redshape_easylabels_role_settings['enabled_post_types'])); ?> />
                            
                            <div class="post-type-content">
                                <div class="post-type-header">
                                    <span class="post-type-icon">
                                        <?php if ($redshape_easylabels_post_type_key === 'post'): ?>
                                            <span class="dashicons dashicons-admin-post"></span>
                                        <?php elseif ($redshape_easylabels_post_type_key === 'page'): ?>
                                            <span class="dashicons dashicons-admin-page"></span>
                                        <?php else: ?>
                                            <span class="dashicons dashicons-admin-generic"></span>
                                        <?php endif; ?>
                                    </span>
                                    <h4 class="post-type-name"><?php echo esc_html(Redshape_Easylabels_I18n::get_post_type_name($redshape_easylabels_post_type_key)); ?></h4>
                                </div>
                                
                                <div class="post-type-details">
                                    <span class="post-type-key"><?php echo esc_html($redshape_easylabels_post_type_key); ?></span>
                                    <p class="post-type-description">
                                        <?php echo esc_html($redshape_easylabels_post_type_obj->description ?: redshape_easylabels_cl__('No description available')); ?>
                                    </p>
                                </div>
                                
                                <div class="post-type-status">
                                    <span class="status-indicator"></span>
                                    <span class="status-text"><?php redshape_easylabels_cl_e('Active'); ?></span>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'language'): ?>
        <!-- TAB LINGUA -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="language" />
            
            <h2><?php redshape_easylabels_cl_e('Language Settings'); ?></h2>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-translation"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Select content interface language'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Choose the language used throughout the Easy Labels administration interface, including settings, labels, filters, notes, modals and dashboard widgets.'); ?></p>
                </div>
            </div>
            
            <div class="language-container">
                <?php // $redshape_easylabels_current_language, $redshape_easylabels_languages provided by prepare_view_data() ?>
                <div class="languages-grid">
                    <?php foreach ($redshape_easylabels_languages as $redshape_easylabels_locale => $redshape_easylabels_language): ?>
                        <label class="language-card <?php echo $redshape_easylabels_current_language === $redshape_easylabels_locale ? 'selected' : ''; ?>">
                            <input type="radio" 
                                   name="plugin_language" 
                                   value="<?php echo esc_attr($redshape_easylabels_locale); ?>"
                                   <?php checked($redshape_easylabels_current_language, $redshape_easylabels_locale); ?> />
                            
                            <div class="language-content">
                                <div class="language-flag">
                                    <?php echo esc_html($redshape_easylabels_language['flag']); ?>
                                </div>
                                <div class="language-info">
                                    <h4 class="language-name"><?php echo esc_html($redshape_easylabels_language['native']); ?></h4>
                                    <p class="language-code"><?php echo esc_html($redshape_easylabels_language['name']); ?></p>
                                </div>
                                <div class="language-status">
                                    <span class="status-check">✓</span>
                                </div>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'backup'): ?>
        <!-- TAB BACKUP & RESTORE -->
        <h2><?php redshape_easylabels_cl_e('Backup & Restore Settings'); ?></h2>
        
        <div class="post-type-intro-card">
            <div class="intro-icon">
                <span class="dashicons dashicons-database-export"></span>
            </div>
            <div class="intro-content">
                <h3><?php redshape_easylabels_cl_e('Export and import your settings'); ?></h3>
                <p><?php redshape_easylabels_cl_e('Create a complete backup of all plugin settings including labels, permissions, and preferences. Import settings to restore or transfer configurations between sites. Note: This does not include label assignments to content.'); ?></p>
            </div>
        </div>
        
        <div class="backup-restore-container">
            <!-- Export Section -->
            <div class="setting-section backup-export-section">
                <h3 class="setting-title">
                    <span class="dashicons dashicons-download"></span>
                    <?php redshape_easylabels_cl_e('Export Settings'); ?>
                </h3>
                <p class="setting-description"><?php redshape_easylabels_cl_e('Download a JSON file containing all your plugin settings. This includes general settings, labels, default labels, permissions, content types, and language preferences.'); ?></p>
                
                <div class="backup-actions">
                    <button type="button" id="export-settings" class="button button-primary button-hero">
                        <span class="dashicons dashicons-download"></span>
                        <span><?php redshape_easylabels_cl_e('Export Settings'); ?></span>
                    </button>
                    <p class="description"><?php redshape_easylabels_cl_e('File name format: easy-labels-backup-YYYY-MM-DD.json'); ?></p>
                </div>
                
                <div class="backup-preview">
                    <h4><?php redshape_easylabels_cl_e('What will be exported:'); ?></h4>
                    <ul class="backup-items-list">
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('General display settings'); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('Custom labels (names, colors, borders)'); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('Default labels configuration'); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('User roles and permissions'); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('Enabled content types'); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php redshape_easylabels_cl_e('Language preferences'); ?></li>
                    </ul>
                </div>
            </div>
            
            <!-- Import Section -->
            <div class="setting-section backup-import-section">
                <h3 class="setting-title">
                    <span class="dashicons dashicons-upload"></span>
                    <?php redshape_easylabels_cl_e('Import Settings'); ?>
                </h3>
                <p class="setting-description"><?php redshape_easylabels_cl_e('Upload a previously exported JSON file to restore settings. This will overwrite all current settings. Content types that don\'t exist on this site will be skipped automatically.'); ?></p>
                
                <div class="backup-actions">
                    <div class="file-upload-wrapper">
                        <input type="file" id="import-file" accept=".json" class="hidden-file-input" />
                        <button type="button" id="select-import-file" class="button button-secondary button-hero">
                            <span class="dashicons dashicons-media-default"></span>
                            <span><?php redshape_easylabels_cl_e('Choose File'); ?></span>
                        </button>
                        <span id="selected-file-name" class="selected-file-name"></span>
                    </div>
                    
                    <button type="button" id="import-settings" class="button button-primary button-hero is-hidden">
                        <span class="dashicons dashicons-upload"></span>
                        <span><?php redshape_easylabels_cl_e('Import Settings'); ?></span>
                    </button>
                </div>
                
                <div class="backup-warning">
                    <span class="dashicons dashicons-warning"></span>
                    <div>
                        <strong><?php redshape_easylabels_cl_e('Warning:'); ?></strong>
                        <?php redshape_easylabels_cl_e('Importing will replace all current settings. This action cannot be undone. Consider exporting your current settings first.'); ?>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($redshape_easylabels_active_tab == 'widgets'): ?>
        <!-- TAB WIDGET -->
        <form method="post" action="">
            <?php wp_nonce_field('redshape_easylabels_settings'); ?>
            <input type="hidden" name="section" value="widgets" />
            
            <h2><?php redshape_easylabels_cl_e('Dashboard Widgets'); ?></h2>
            
            <?php settings_errors('redshape_easylabels_options'); ?>
            
            <div class="post-type-intro-card">
                <div class="intro-icon">
                    <span class="dashicons dashicons-chart-pie"></span>
                </div>
                <div class="intro-content">
                    <h3><?php redshape_easylabels_cl_e('Create custom dashboard widgets'); ?></h3>
                    <p><?php redshape_easylabels_cl_e('Add widgets to your WordPress dashboard to view label statistics and insights at a glance.'); ?></p>
                </div>
            </div>
            
            <div class="widgets-container widgets-sortable-container">
                <?php
                // $redshape_easylabels_dashboard_widgets provided by prepare_view_data()
                $redshape_easylabels_widget_counter = 0;
                
                foreach ($redshape_easylabels_dashboard_widgets as $redshape_easylabels_widget_key => $redshape_easylabels_widget): 
                ?>
                <div class="widget-editor-card collapsed" data-index="<?php echo absint($redshape_easylabels_widget_counter); ?>">
                    <div class="widget-editor-header">
                        <div class="widget-drag-handle" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Drag to reorder') ); ?>">
                            <span class="dashicons dashicons-menu"></span>
                        </div>
                        <div class="widget-preview-large">
                            <span class="widget-preview-badge">
                                <span class="dashicons dashicons-chart-pie"></span>
                                <span class="widget-preview-title"><?php echo esc_html($redshape_easylabels_widget['title']); ?></span>
                            </span>
                            <div class="widget-header-info">
                                <?php
                                if ( ! empty( $redshape_easylabels_widget['post_type'] ) && isset( $redshape_easylabels_post_types_js[ $redshape_easylabels_widget['post_type'] ] ) ) :
                                ?><span class="header-post-type-badge"><?php echo esc_html( $redshape_easylabels_post_types_js[ $redshape_easylabels_widget['post_type'] ]['label'] ); ?></span><?php
                                endif;
                                $redshape_easylabels_header_viz_labels = array(
                                    'pie_chart'   => __( 'Pie Chart', 'redshape-easy-labels' ),
                                    'donut_chart' => __( 'Donut Chart', 'redshape-easy-labels' ),
                                    'bar_chart'   => __( 'Bar Chart', 'redshape-easy-labels' ),
                                    'list_view'   => __( 'List View', 'redshape-easy-labels' ),
                                    'stats_cards' => __( 'Statistics Cards', 'redshape-easy-labels' ),
                                );
                                $redshape_easylabels_header_viz_key  = isset( $redshape_easylabels_widget['visualization_type'] ) ? $redshape_easylabels_widget['visualization_type'] : 'pie_chart';
                                $redshape_easylabels_header_viz_name = isset( $redshape_easylabels_header_viz_labels[ $redshape_easylabels_header_viz_key ] ) ? $redshape_easylabels_header_viz_labels[ $redshape_easylabels_header_viz_key ] : $redshape_easylabels_header_viz_key;
                                ?><span class="header-widget-viz-badge"><?php echo esc_html( $redshape_easylabels_header_viz_name ); ?></span>
                            </div>
                        </div>
                        <div class="widget-header-actions">
                            <button type="button" class="toggle-widget-btn" title="<?php redshape_easylabels_cl_e('Toggle'); ?>">
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </button>
                            <button type="button" class="clone-widget-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Clone Widget') ); ?>">
                                <span class="dashicons dashicons-admin-page"></span>
                            </button>
                            <button type="button" class="remove-widget-btn" title="<?php echo esc_attr( Redshape_Easylabels_I18n::translate('Remove Widget') ); ?>">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="widget-editor-body">
                        <!-- Hidden field for widget key -->
                        <input type="hidden" name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][key]" value="<?php echo esc_attr($redshape_easylabels_widget_key); ?>" />
                        
                        <div class="widget-field-row">
                            <div class="widget-field-group flex-grow">
                                <label class="widget-field-label"><?php redshape_easylabels_cl_e('Widget Title'); ?></label>
                                <input type="text" name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][title]" value="<?php echo esc_attr($redshape_easylabels_widget['title']); ?>" class="widget-title-input" placeholder="<?php redshape_easylabels_cl_e('Enter widget title...'); ?>" />
                                <small class="field-description"><?php redshape_easylabels_cl_e('Identification key'); ?>: <code><?php echo esc_html($redshape_easylabels_widget_key); ?></code></small>
                            </div>
                        </div>
                        
                        <div class="widget-field-row">
                            <div class="widget-two-col-grid">
                                <div class="widget-field-group">
                                    <label class="widget-field-label"><?php redshape_easylabels_cl_e('Content Type'); ?></label>
                                    <select name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][post_type]" class="widget-post-type-select">
                                        <option value=""><?php redshape_easylabels_cl_e('Select content type'); ?></option>
                                        <?php foreach ($redshape_easylabels_post_types_js as $redshape_easylabels_pt_key => $redshape_easylabels_pt_data): ?>
                                        <option value="<?php echo esc_attr($redshape_easylabels_pt_key); ?>" <?php selected($redshape_easylabels_widget['post_type'], $redshape_easylabels_pt_key); ?>>
                                            <?php echo esc_html($redshape_easylabels_pt_data['label']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="widget-field-group">
                                    <label class="widget-field-label"><?php redshape_easylabels_cl_e('Visualization Type'); ?></label>
                                    <select name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][visualization_type]" class="widget-visualization-select" data-widget-key="<?php echo esc_attr($redshape_easylabels_widget_key); ?>">
                                        <option value="pie_chart" <?php selected($redshape_easylabels_widget['visualization_type'], 'pie_chart'); ?>><?php redshape_easylabels_cl_e('Pie Chart'); ?></option>
                                        <option value="donut_chart" <?php selected($redshape_easylabels_widget['visualization_type'], 'donut_chart'); ?>><?php redshape_easylabels_cl_e('Donut Chart'); ?></option>
                                        <option value="bar_chart" <?php selected($redshape_easylabels_widget['visualization_type'], 'bar_chart'); ?>><?php redshape_easylabels_cl_e('Bar Chart'); ?></option>
                                        <option value="list_view" <?php selected($redshape_easylabels_widget['visualization_type'], 'list_view'); ?>><?php redshape_easylabels_cl_e('List View'); ?></option>
                                        <option value="stats_cards" <?php selected($redshape_easylabels_widget['visualization_type'], 'stats_cards'); ?>><?php redshape_easylabels_cl_e('Statistics Cards'); ?></option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Bar Chart Options -->
                            <div class="widget-bar-chart-options" data-widget-key="<?php echo esc_attr($redshape_easylabels_widget_key); ?>" style="display: <?php echo ($redshape_easylabels_widget['visualization_type'] === 'bar_chart') ? 'block' : 'none'; ?>;">
                                <div class="widget-two-col-grid">
                                    <div class="widget-field-group">
                                        <label class="widget-field-label"><?php redshape_easylabels_cl_e('Orientation'); ?></label>
                                        <select name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][bar_orientation]" class="widget-bar-orientation-select">
                                            <option value="horizontal" <?php selected(isset($redshape_easylabels_widget['bar_orientation']) ? $redshape_easylabels_widget['bar_orientation'] : 'horizontal', 'horizontal'); ?>><?php redshape_easylabels_cl_e('Horizontal'); ?></option>
                                            <option value="vertical" <?php selected(isset($redshape_easylabels_widget['bar_orientation']) ? $redshape_easylabels_widget['bar_orientation'] : 'horizontal', 'vertical'); ?>><?php redshape_easylabels_cl_e('Vertical'); ?></option>
                                        </select>
                                    </div>
                                    <div class="widget-field-group">
                                        <label class="widget-field-label"><?php redshape_easylabels_cl_e('Display Mode'); ?></label>
                                        <select name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][bar_display_mode]" class="widget-bar-display-select">
                                            <option value="percentage" <?php selected(isset($redshape_easylabels_widget['bar_display_mode']) ? $redshape_easylabels_widget['bar_display_mode'] : 'percentage', 'percentage'); ?>><?php redshape_easylabels_cl_e('Percentage'); ?></option>
                                            <option value="numeric" <?php selected(isset($redshape_easylabels_widget['bar_display_mode']) ? $redshape_easylabels_widget['bar_display_mode'] : 'percentage', 'numeric'); ?>><?php redshape_easylabels_cl_e('Numeric'); ?></option>
                                            <option value="both" <?php selected(isset($redshape_easylabels_widget['bar_display_mode']) ? $redshape_easylabels_widget['bar_display_mode'] : 'percentage', 'both'); ?>><?php redshape_easylabels_cl_e('Both'); ?></option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Widget Labels -->
                        <div class="widget-labels-inclusion"<?php if (empty($redshape_easylabels_widget['post_type'])) echo ' style="display: none;"'; ?>>
                            <div class="widget-labels-title">
                                <span class="dashicons dashicons-tag"></span>
                                <?php redshape_easylabels_cl_e('Labels to Include'); ?>
                            </div>
                            <div class="labels-grid">
                                <?php 
                                $redshape_easylabels_selected_labels = isset($redshape_easylabels_widget['selected_labels']) ? $redshape_easylabels_widget['selected_labels'] : array();
                                $redshape_easylabels_label_order = isset($redshape_easylabels_widget['label_order']) ? $redshape_easylabels_widget['label_order'] : array();
                                // Usa label_order se presente, altrimenti selected_labels
                                $redshape_easylabels_labels_for_sortable = !empty($redshape_easylabels_label_order) ? $redshape_easylabels_label_order : $redshape_easylabels_selected_labels;
                                $redshape_easylabels_all_labels_checked = !empty($redshape_easylabels_widget['all_labels']);
                                $redshape_easylabels_no_label_checked = !empty($redshape_easylabels_widget['include_no_label']);
                                
                                // Aggiungi __no_label__ alla lista sortable se è selezionato (ma non è in label_order)
                                if ($redshape_easylabels_no_label_checked && !in_array('__no_label__', $redshape_easylabels_labels_for_sortable)) {
                                    $redshape_easylabels_labels_for_sortable[] = '__no_label__';
                                }
                                
                                // Checkbox "Tutte le etichette"
                                ?>
                                <label class="label-checkbox all-labels-checkbox">
                                    <input type="checkbox" 
                                           name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][all_labels]" 
                                           value="1"
                                           class="widget-all-labels-checkbox"
                                           <?php checked($redshape_easylabels_all_labels_checked); ?> />
                                    <span class="label-name"><strong><?php redshape_easylabels_cl_e('All labels'); ?></strong></span>
                                </label>
                                
                                <!-- Checkbox "No Label" -->
                                <label class="label-checkbox all-labels-checkbox">
                                    <input type="checkbox" 
                                           name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][include_no_label]" 
                                           value="1"
                                           class="widget-no-label-checkbox"
                                           data-label-key="__no_label__"
                                           data-label-name="<?php echo esc_attr($redshape_easylabels_no_label_name); ?>"
                                           data-label-color="<?php echo esc_attr($redshape_easylabels_no_label_color); ?>"
                                           <?php checked($redshape_easylabels_no_label_checked); ?> />
                                    <span class="label-name"><strong><?php echo esc_html($redshape_easylabels_no_label_name); ?></strong></span>
                                </label>
                                
                                <?php 
                                foreach ($redshape_easylabels_labels as $redshape_easylabels_label_key => $redshape_easylabels_label):
                                    // Filtra le label: mostra solo quelle compatibili con il post_type selezionato
                                    $redshape_easylabels_widget_post_type = isset($redshape_easylabels_widget['post_type']) ? $redshape_easylabels_widget['post_type'] : '';
                                    $redshape_easylabels_label_post_types = isset($redshape_easylabels_label['post_types']) ? $redshape_easylabels_label['post_types'] : array();
                                    
                                    // Mostra la label se: non ha post_type nel widget, o la label è per tutti i post_types, o la label include il post_type del widget
                                    if (!empty($redshape_easylabels_widget_post_type) && !empty($redshape_easylabels_label_post_types) && !in_array($redshape_easylabels_widget_post_type, $redshape_easylabels_label_post_types)) {
                                        continue;
                                    }
                                ?>
                                <label class="label-checkbox">
                                    <input type="checkbox" 
                                           name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][selected_labels][]" 
                                           value="<?php echo esc_attr($redshape_easylabels_label_key); ?>"
                                           class="widget-specific-label-checkbox"
                                           data-label-key="<?php echo esc_attr($redshape_easylabels_label_key); ?>"
                                           data-label-name="<?php echo esc_attr($redshape_easylabels_label['name']); ?>"
                                           data-label-color="<?php echo esc_attr($redshape_easylabels_label['color']); ?>"
                                           <?php checked(in_array($redshape_easylabels_label_key, $redshape_easylabels_selected_labels)); ?>
                                           <?php if ($redshape_easylabels_all_labels_checked) echo 'disabled'; ?> />
                                    <span class="label-badge" style="background-color: <?php echo esc_attr($redshape_easylabels_label['color']); ?>; border: 2px solid <?php echo esc_attr($redshape_easylabels_label['color']); ?>;">
                                        <?php echo esc_html($redshape_easylabels_label['name']); ?>
                                    </span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Selected Labels Sortable List -->
                            <div class="widget-selected-labels-container" style="display: <?php echo (!empty($redshape_easylabels_labels_for_sortable) && !$redshape_easylabels_all_labels_checked) ? 'block' : 'none'; ?>;">
                                <div class="widget-selected-labels-title">
                                    <span class="dashicons dashicons-sort"></span>
                                    <?php redshape_easylabels_cl_e('Labels Order'); ?> <span class="widget-selected-labels-note">(<?php redshape_easylabels_cl_e('Drag to reorder'); ?>)</span>
                                </div>
                                <div class="widget-selected-labels-list" data-widget-key="<?php echo esc_attr($redshape_easylabels_widget_key); ?>">
                                    <?php foreach ($redshape_easylabels_labels_for_sortable as $redshape_easylabels_selected_key): 
                                        if ($redshape_easylabels_selected_key === '__no_label__'):
                                            // Special case for No Label - use custom name from settings
                                            $redshape_easylabels_label_name = $redshape_easylabels_no_label_name;
                                            $redshape_easylabels_label_color = $redshape_easylabels_no_label_color;
                                    ?>
                                    <div class="widget-sortable-label" data-label-key="__no_label__" style="background: <?php echo esc_attr($redshape_easylabels_label_color); ?>;">
                                        <span class="dashicons dashicons-menu"></span>
                                        <?php echo esc_html($redshape_easylabels_label_name); ?>
                                        <input type="hidden" name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][label_order][]" value="__no_label__">
                                    </div>
                                    <?php 
                                        elseif (isset($redshape_easylabels_labels[$redshape_easylabels_selected_key])):
                                            $redshape_easylabels_label = $redshape_easylabels_labels[$redshape_easylabels_selected_key];
                                    ?>
                                    <div class="widget-sortable-label" data-label-key="<?php echo esc_attr($redshape_easylabels_selected_key); ?>" style="background: <?php echo esc_attr($redshape_easylabels_label['color']); ?>;">
                                        <span class="dashicons dashicons-menu"></span>
                                        <?php echo esc_html($redshape_easylabels_label['name']); ?>
                                        <input type="hidden" name="widgets[<?php echo esc_attr($redshape_easylabels_widget_key); ?>][label_order][]" value="<?php echo esc_attr($redshape_easylabels_selected_key); ?>">
                                    </div>
                                    <?php 
                                        endif;
                                    endforeach; ?>
                                </div>
                            </div>
                            <small class="field-description field-description-spaced">
                                <?php redshape_easylabels_cl_e('Select which labels to include in this widget. Check "All labels" to include all available labels.'); ?>
                            </small>
                        </div>
                    </div>
                </div>
                <?php 
                $redshape_easylabels_widget_counter++;
                endforeach; 
                ?>
                
                <!-- Placeholder per nuovi widget -->
                <div class="add-label-placeholder">
                    <button type="button" id="add-widget" class="add-new-label-settings-btn">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <span><?php redshape_easylabels_cl_e('Add New Widget'); ?></span>
                    </button>
                </div>
            </div>
            
            <?php submit_button(redshape_easylabels_cl__('Save Settings')); ?>
        </form>

    <?php elseif ($redshape_easylabels_active_tab == 'system'): ?>
        <!-- TAB SYSTEM -->
        <h2><?php redshape_easylabels_cl_e('System'); ?></h2>
        
        <div class="post-type-intro-card">
            <div class="intro-icon">
                <span class="dashicons dashicons-admin-tools"></span>
            </div>
            <div class="intro-content">
                <h3><?php redshape_easylabels_cl_e('System Information'); ?></h3>
                <p><?php redshape_easylabels_cl_e('Check system information for Easy Labels plugin.'); ?></p>
            </div>
        </div>
        
        <!-- Plugin Information -->
        <div class="system-info-section">
            <h3 class="system-info-title"><?php redshape_easylabels_cl_e('Plugin Information'); ?></h3>
            <div class="system-info-card">
                <table class="widefat system-info-table">
                    <tbody>
                        <tr>
                            <td class="system-info-label"><?php redshape_easylabels_cl_e('Plugin Version'); ?></td>
                            <td class="system-info-value"><?php echo esc_html(REDSHAPE_EASYLABELS_VERSION); ?></td>
                        </tr>
                        <tr class="system-info-row-alt">
                            <td class="system-info-label"><?php redshape_easylabels_cl_e('WordPress Version'); ?></td>
                            <td class="system-info-value"><?php echo esc_html(get_bloginfo('version')); ?></td>
                        </tr>
                        <tr>
                            <td class="system-info-label"><?php redshape_easylabels_cl_e('PHP Version'); ?></td>
                            <td class="system-info-value"><?php echo esc_html(phpversion()); ?></td>
                        </tr>
                        <tr class="system-info-row-alt">
                            <td class="system-info-label"><?php redshape_easylabels_cl_e('Plugin Path'); ?></td>
                            <td class="system-info-value system-info-path"><?php echo esc_html(REDSHAPE_EASYLABELS_PLUGIN_PATH); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($redshape_easylabels_active_tab == 'support'): ?>
        <!-- TAB SUPPORT US -->
        <h2><?php redshape_easylabels_cl_e('Support Us'); ?></h2>
        
        <div class="post-type-intro-card">
            <div class="intro-icon">
                <span class="dashicons dashicons-heart"></span>
            </div>
            <div class="intro-content">
                <h3><?php redshape_easylabels_cl_e('Help us continue developing Easy Labels'); ?></h3>
                <p><?php redshape_easylabels_cl_e('We are independent developers who believe in open source and create free tools for the WordPress community. Your support helps us dedicate time to improving Easy Labels with new features, bug fixes, and support. Every contribution, no matter how small, makes a difference!'); ?></p>
            </div>
        </div>
        
        <div class="support-container">
            <!-- Small Coffee -->
            <div class="support-card">
                <div class="coffee-icon">☕</div>
                <h3><?php redshape_easylabels_cl_e('Small Coffee'); ?></h3>
                <div class="support-price">1€</div>
                <p><?php redshape_easylabels_cl_e('Buy us a small coffee to keep us energized while coding new features'); ?></p>
                <a href="https://www.paypal.com/paypalme/lorencorso/1" target="_blank" class="button button-primary button-support">
                    <span class="dashicons dashicons-heart"></span>
                    <span><?php redshape_easylabels_cl_e('Donate 1€'); ?></span>
                </a>
            </div>
            
            <!-- Medium Coffee -->
            <div class="support-card support-card-featured">
                <div class="featured-badge"><?php redshape_easylabels_cl_e('Most Popular'); ?></div>
                <div class="coffee-icon">☕☕</div>
                <h3><?php redshape_easylabels_cl_e('Medium Coffee'); ?></h3>
                <div class="support-price">3€</div>
                <p><?php redshape_easylabels_cl_e('Support our work with a medium coffee and help us maintain the plugin'); ?></p>
                <a href="https://www.paypal.com/paypalme/lorencorso/3" target="_blank" class="button button-primary button-support">
                    <span class="dashicons dashicons-heart"></span>
                    <span><?php redshape_easylabels_cl_e('Donate 3€'); ?></span>
                </a>
            </div>
            
            <!-- Large Coffee -->
            <div class="support-card">
                <div class="coffee-icon">☕☕☕</div>
                <h3><?php redshape_easylabels_cl_e('Large Coffee'); ?></h3>
                <div class="support-price">5€</div>
                <p><?php redshape_easylabels_cl_e('Become a super supporter with a large coffee and fuel major improvements'); ?></p>
                <a href="https://www.paypal.com/paypalme/lorencorso/5" target="_blank" class="button button-primary button-support">
                    <span class="dashicons dashicons-heart"></span>
                    <span><?php redshape_easylabels_cl_e('Donate 5€'); ?></span>
                </a>
            </div>
        </div>
        
        <div class="support-thanks">
            <p><strong><?php redshape_easylabels_cl_e('Thank you for using Easy Labels!'); ?></strong></p>
            <p><?php redshape_easylabels_cl_e('Your donations allow us to continue developing and maintaining this plugin for free. We appreciate every contribution from our community.'); ?></p>
        </div>

    <?php endif; ?>

</div>

<!-- Admin page scripts are now enqueued via wp_add_inline_script in class-redshape-easylabels.php -->

<script>
jQuery(document).ready(function($) {
    // Toggle bar chart options visibility
    function toggleBarChartOptions() {
        $('.widget-visualization-select').each(function() {
            var select = $(this);
            var widgetKey = select.data('widget-key');
            var optionsDiv = $('.widget-bar-chart-options[data-widget-key="' + widgetKey + '"]');
            
            if (select.val() === 'bar_chart') {
                optionsDiv.slideDown(200);
            } else {
                optionsDiv.slideUp(200);
            }
        });
    }
    
    // Initialize on page load
    toggleBarChartOptions();
    
    // Toggle on change
    $(document).on('change', '.widget-visualization-select', toggleBarChartOptions);
});
</script>
