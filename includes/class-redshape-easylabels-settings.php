<?php
/**
 * Settings page, admin menu registration, save logic and settings-page scripts.
 *
 * @package Redshape_Easylabels
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Redshape_Easylabels_Settings {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
	}

	// -------------------------------------------------------------------------
	// Menu + page
	// -------------------------------------------------------------------------

	public function add_admin_menu() {
		if ( ! Redshape_Easylabels_Helpers::can_user_view_menu() ) {
			return;
		}

			add_submenu_page(
			'tools.php',
			redshape_easylabels_cl__( 'Easy Labels' ),
			redshape_easylabels_cl__( 'Easy Labels' ),
				'read',
			'redshape-easylabels-settings',
			array( $this, 'admin_page' )
		);
	}

	public function handle_admin_actions() {
			// Integrity jobs mutate data and must not run inside AJAX/REST-style admin
			// requests or for unauthenticated/low-privilege visitors.
				if ( ! wp_doing_ajax() && Redshape_Easylabels_Helpers::can_user_view_menu() ) {
				Redshape_Easylabels_Helpers::maybe_reconcile_data();
			}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && $_GET['page'] === 'redshape-easylabels-settings' && isset( $_POST['submit'] ) ) {
			if ( ! current_user_can( 'manage_options' ) && ! Redshape_Easylabels_Helpers::can_user_view_menu() ) {
					wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
			}

			check_admin_referer( 'redshape_easylabels_settings' );

				$result = $this->save_settings();

			$tab = isset( $_POST['section'] ) ? sanitize_text_field( wp_unslash( $_POST['section'] ) ) : 'general';
				$query_args = array(
					'page' => 'redshape-easylabels-settings',
					'tab'  => $tab,
				);
				if ( is_wp_error( $result ) ) {
					set_transient( 'redshape_easylabels_settings_error_' . get_current_user_id(), $result->get_error_message(), 60 );
					$query_args['settings-error'] = 'true';
				} else {
					$query_args['updated'] = 'true';
				}

				$redirect_url = add_query_arg(
					$query_args,
					admin_url( 'tools.php' )
			);
			wp_safe_redirect( $redirect_url );
			exit;
		}
	}

	public function admin_page() {
			if ( ! Redshape_Easylabels_Helpers::can_user_view_menu() ) {
				wp_die( esc_html( redshape_easylabels_cl__( 'You do not have permission' ) ) );
			}
			$data = $this->prepare_view_data();
		extract( $data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		include REDSHAPE_EASYLABELS_PLUGIN_PATH . 'includes/admin-page.php';
	}

	// -------------------------------------------------------------------------
	// View data preparation — all DB reads, locale switching and wp_localize_script
	// -------------------------------------------------------------------------

	private function prepare_view_data() {
		$options = get_option( 'redshape_easylabels_options', array() );

		// Migrate old 'labels' key → 'default_labels' (legacy data from earlier versions).
		if ( ! isset( $options['default_labels'] ) && isset( $options['labels'] ) ) {
			$options['default_labels'] = $options['labels'];
		}

		$labels = isset( $options['default_labels'] ) ? $options['default_labels'] : array();
		$role_settings = isset( $options['role_settings'] ) ? $options['role_settings'] : array(
			'menu_roles'         => array(),
			'labels_roles'       => array( 'administrator' ),
			'notes_roles'        => array( 'administrator' ),
			'enabled_post_types' => array( 'post', 'page' ),
		);

		// "No Label" display values
		$default_label_settings_data = isset( $options['default_label_settings'] ) ? $options['default_label_settings'] : array();
		$no_label_name  = isset( $default_label_settings_data['none']['name'] )  ? $default_label_settings_data['none']['name']  : 'No Label';
		$no_label_color = isset( $default_label_settings_data['none']['color'] ) ? $default_label_settings_data['none']['color'] : '#999999';

		// WP roles
		$wp_roles_obj = wp_roles();
		$all_roles    = $wp_roles_obj->get_names();

		// The plugin's selected admin locale is loaded before this page is built;
		// registered post-type labels are used as provided by WordPress/plugins.
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'] );

		// Active tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';

		// Post types data for JavaScript (enabled ones only)
		$enabled_post_types = isset( $role_settings['enabled_post_types'] ) ? $role_settings['enabled_post_types'] : array( 'post', 'page' );
		$post_types_js      = array();
		foreach ( $enabled_post_types as $pt_key ) {
			if ( isset( $post_types[ $pt_key ] ) ) {
				$post_types_js[ $pt_key ] = array(
					'name'  => $pt_key,
					'label' => Redshape_Easylabels_I18n::get_post_type_name( $pt_key ),
				);
			}
		}

		// wp_localize_script must fire before the template outputs HTML
		wp_localize_script( 'redshape-easylabels-admin', 'redshapeEasylabelsSettings', array(
			'post_types' => $post_types_js,
			'labels'     => $labels,
		) );

		// Default label settings with backward compat (for default-labels tab)
		$default_label_settings = isset( $options['default_label_settings'] ) ? $options['default_label_settings'] : array(
			'all'  => array( 'enabled' => true, 'name' => 'All',      'color' => '#2271b1' ),
			'none' => array( 'enabled' => true, 'name' => 'No Label', 'color' => '#646970', 'border_style' => 'none', 'border_color' => '#999999' ),
		);
		if ( isset( $default_label_settings['none'] ) && ! isset( $default_label_settings['none']['border_style'] ) ) {
			$default_label_settings['none']['border_style'] = ! empty( $default_label_settings['none']['dashed_border'] ) ? 'dashed' : 'none';
		}
		if ( isset( $default_label_settings['none'] ) && ! isset( $default_label_settings['none']['border_color'] ) ) {
			$default_label_settings['none']['border_color'] = '#999999';
		}

		// Default label names in current language (for reset buttons)
		$current_language = isset( $options['plugin_language'] ) ? $options['plugin_language'] : 'en_US';
		$default_names    = Redshape_Easylabels_I18n::get_default_label_names( $current_language );

		// Border styles (used in default-labels tab, defined once here)
		$border_styles = array(
			'none'   => array( 'label' => redshape_easylabels_cl__( 'None' ),   'preview' => '' ),
			'solid'  => array( 'label' => redshape_easylabels_cl__( 'Solid' ),  'preview' => 'solid' ),
			'dashed' => array( 'label' => redshape_easylabels_cl__( 'Dashed' ), 'preview' => 'dashed' ),
			'dotted' => array( 'label' => redshape_easylabels_cl__( 'Dotted' ), 'preview' => 'dotted' ),
			'double' => array( 'label' => redshape_easylabels_cl__( 'Double' ), 'preview' => 'double' ),
		);

		// Languages (for language tab)
		$languages = array(
			'en_US' => array( 'name' => 'English',              'native' => 'English',    'flag' => '🇬🇧', 'code' => 'en' ),
			'it_IT' => array( 'name' => 'Italiano',             'native' => 'Italiano',   'flag' => '🇮🇹', 'code' => 'it' ),
			'fr_FR' => array( 'name' => 'French',               'native' => 'Français',   'flag' => '🇫🇷', 'code' => 'fr' ),
			'de_DE' => array( 'name' => 'German',               'native' => 'Deutsch',    'flag' => '🇩🇪', 'code' => 'de' ),
			'es_ES' => array( 'name' => 'Spanish',              'native' => 'Español',    'flag' => '🇪🇸', 'code' => 'es' ),
			'ru_RU' => array( 'name' => 'Russian',              'native' => 'Русский',    'flag' => '🇷🇺', 'code' => 'ru' ),
			'zh_CN' => array( 'name' => 'Chinese (Simplified)', 'native' => '简体中文',   'flag' => '🇨🇳', 'code' => 'zh' ),
			'ja_JP' => array( 'name' => 'Japanese',             'native' => '日本語',     'flag' => '🇯🇵', 'code' => 'ja' ),
			'ko_KR' => array( 'name' => 'Korean',               'native' => '한국어',     'flag' => '🇰🇷', 'code' => 'ko' ),
			'hi_IN' => array( 'name' => 'Hindi',                'native' => 'हिन्दी',     'flag' => '🇮🇳', 'code' => 'hi' ),
		);

		// Dashboard widgets
		$dashboard_widgets = isset( $options['dashboard_widgets'] ) ? $options['dashboard_widgets'] : array();

		return array(
			'redshape_easylabels_options'                    => $options,
			'redshape_easylabels_labels'                     => $labels,
			'redshape_easylabels_role_settings'              => $role_settings,
			'redshape_easylabels_default_label_settings_data' => $default_label_settings_data,
			'redshape_easylabels_no_label_name'              => $no_label_name,
			'redshape_easylabels_no_label_color'             => $no_label_color,
			'redshape_easylabels_all_roles'                  => $all_roles,
			'redshape_easylabels_post_types'                 => $post_types,
			'redshape_easylabels_active_tab'                 => $active_tab,
			'redshape_easylabels_enabled_post_types'         => $enabled_post_types,
			'redshape_easylabels_post_types_js'              => $post_types_js,
			'redshape_easylabels_default_label_settings'     => $default_label_settings,
			'redshape_easylabels_current_language'           => $current_language,
			'redshape_easylabels_default_names'              => $default_names,
			'redshape_easylabels_border_styles'              => $border_styles,
			'redshape_easylabels_languages'                  => $languages,
			'redshape_easylabels_dashboard_widgets'          => $dashboard_widgets,
		);
	}

	// -------------------------------------------------------------------------
	// Save settings
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	// -------------------------------------------------------------------------

	private function save_settings() {
			$lock_token = Redshape_Easylabels_Helpers::acquire_reconciliation_lock();
			if ( is_wp_error( $lock_token ) ) {
				return $lock_token;
			}

			try {
				$current_options = get_option( 'redshape_easylabels_options', array(
			'default_labels' => array(),
			'role_settings'  => array(
				'menu_roles'          => array(),
				'labels_roles'        => array( 'administrator' ),
				'notes_roles'         => array( 'administrator' ),
				'enabled_post_types'  => array( 'post', 'page' ),
			),
			) );
			$original_options = is_array( $current_options ) ? $current_options : array();

		// Migrate old 'labels' key → 'default_labels' (legacy data from earlier versions).
		if ( ! isset( $current_options['default_labels'] ) && isset( $current_options['labels'] ) ) {
			$current_options['default_labels'] = $current_options['labels'];
		}

		// Migrate old 'dashboard_widgets' if it was stored under a different key.
		if ( ! isset( $current_options['dashboard_widgets'] ) ) {
			$current_options['dashboard_widgets'] = array();
		}

		$default_role_settings = array(
			'menu_roles'         => array(),
			'labels_roles'       => array( 'administrator' ),
			'notes_roles'        => array( 'administrator' ),
			'enabled_post_types' => array( 'post', 'page' ),
		);

		$labels   = isset( $current_options['default_labels'] ) ? $current_options['default_labels'] : array();
		$settings = isset( $current_options['role_settings'] ) ? $current_options['role_settings'] : $default_role_settings;

			$section = isset( $_POST['section'] ) ? sanitize_text_field( wp_unslash( $_POST['section'] ) ) : '';

			if ( $section === 'general' ) {
				$display_mode = isset( $_POST['display_mode'] ) ? sanitize_key( wp_unslash( $_POST['display_mode'] ) ) : 'inline';
				$inline_style = isset( $_POST['inline_style'] ) ? sanitize_key( wp_unslash( $_POST['inline_style'] ) ) : 'complete';
				$column_style = isset( $_POST['column_style'] ) ? sanitize_key( wp_unslash( $_POST['column_style'] ) ) : 'complete';
				$current_options['display_mode']      = in_array( $display_mode, array( 'inline', 'column', 'both' ), true ) ? $display_mode : 'inline';
				$current_options['inline_style']      = in_array( $inline_style, array( 'complete', 'compact' ), true ) ? $inline_style : 'complete';
				$current_options['column_style']      = in_array( $column_style, array( 'complete', 'compact' ), true ) ? $column_style : 'complete';
				$current_options['show_notes_column'] = isset( $_POST['show_notes_column'] ) ? 'yes' : 'no';

			} elseif ( $section === 'labels' ) {
				$labels = array();
				if ( isset( $_POST['labels'] ) && is_array( $_POST['labels'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$posted_labels = wp_unslash( $_POST['labels'] );
					foreach ( array_slice( $posted_labels, 0, 500, true ) as $key => $label ) {
						if ( ! is_array( $label ) ) {
							continue;
						}
						$label_name  = isset( $label['name'] ) ? wp_html_excerpt( sanitize_text_field( $label['name'] ), 100, '' ) : '';
						$label_color = isset( $label['color'] ) ? sanitize_hex_color( $label['color'] ) : '';
						if ( $label_name !== '' && $label_color !== '' ) {
							if ( strpos( $key, 'new_' ) === 0 || ! isset( $label['key'] ) || $label['key'] === '' ) {
								$label_key = Redshape_Easylabels_Helpers::generate_label_id( $label_name, 'label', array_keys( $labels ) );
							} else {
								$label_key = sanitize_key( $label['key'] );
								if ( $label_key === '' || Redshape_Easylabels_Helpers::is_reserved_label_id( $label_key ) || isset( $labels[ $label_key ] ) ) {
									$label_key = Redshape_Easylabels_Helpers::generate_label_id( $label_name, 'label', array_keys( $labels ) );
								}
							}

							$post_types = isset( $label['post_types'] ) && is_array( $label['post_types'] )
								? array_values( array_filter( array_map( 'sanitize_key', $label['post_types'] ), 'post_type_exists' ) )
								: array();
						$show_percentage    = isset( $label['show_percentage'] ) && $label['show_percentage'] === '1';
						$show_fraction      = isset( $label['show_fraction'] ) && $label['show_fraction'] === '1';
							$text_color         = $this->normalize_hex_color( isset( $label['text_color'] ) ? $label['text_color'] : '', '#ffffff' );
						$border_radius      = isset( $label['border_radius'] ) ? max( 0, min( 50, absint( $label['border_radius'] ) ) ) : 0;
						$blink              = isset( $label['blink'] ) && $label['blink'] === '1';
							$blink_color2       = $this->normalize_hex_color( isset( $label['blink_color2'] ) ? $label['blink_color2'] : '', '#ffffff' );
							$blink_text_color2  = $this->normalize_hex_color( isset( $label['blink_text_color2'] ) ? $label['blink_text_color2'] : '', '#000000' );
						$blink_duration     = isset( $label['blink_duration'] ) ? max( 200, min( 5000, absint( $label['blink_duration'] ) ) ) : 1000;
						$border_style       = isset( $label['border_style'] ) && in_array( $label['border_style'], array( 'none', 'solid', 'dashed', 'dotted', 'double' ), true ) ? $label['border_style'] : 'none';
							$color_for_border   = $label_color;
							$border_color       = $this->normalize_hex_color( isset( $label['border_color'] ) ? $label['border_color'] : '', $color_for_border );
							$blink_border_color2 = $this->normalize_hex_color( isset( $label['blink_border_color2'] ) ? $label['blink_border_color2'] : '', $border_color );

						$labels[ $label_key ] = array(
							'name'               => sanitize_text_field( $label['name'] ),
								'color'              => $label_color,
							'text_color'         => $text_color,
							'border_radius'      => $border_radius,
							'border_style'       => $border_style,
							'border_color'       => $border_color,
							'blink'              => $blink,
							'blink_color2'       => $blink_color2,
							'blink_text_color2'  => $blink_text_color2,
							'blink_border_color2' => $blink_border_color2,
							'blink_duration'     => $blink_duration,
							'post_types'         => $post_types,
							'show_percentage'    => $show_percentage,
							'show_fraction'      => $show_fraction,
						);
					}
				}
			}
		} elseif ( $section === 'default-labels' ) {
			if ( isset( $_POST['default_labels'] ) && is_array( $_POST['default_labels'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$posted_default_labels   = wp_unslash( $_POST['default_labels'] );
				$default_label_settings  = array();

				if ( isset( $posted_default_labels['all'] ) ) {
					$all = $posted_default_labels['all'];
					$default_label_settings['all'] = array(
						'enabled'       => isset( $all['enabled'] ) && $all['enabled'] === '1',
						'name'          => isset( $all['name'] ) ? sanitize_text_field( $all['name'] ) : 'All',
						'color'         => $this->normalize_hex_color( isset( $all['color'] ) ? $all['color'] : '', '#2271b1' ),
						'border_style'  => $this->normalize_border_style( isset( $all['border_style'] ) ? $all['border_style'] : 'none' ),
						'border_color'  => $this->normalize_hex_color( isset( $all['border_color'] ) ? $all['border_color'] : '', '#2271b1' ),
						'border_radius' => isset( $all['border_radius'] ) ? max( 0, min( 50, absint( $all['border_radius'] ) ) ) : 0,
					);
				}

				if ( isset( $posted_default_labels['none'] ) ) {
					$none = $posted_default_labels['none'];
					$default_label_settings['none'] = array(
						'enabled'       => isset( $none['enabled'] ) && $none['enabled'] === '1',
						'name'          => isset( $none['name'] ) ? sanitize_text_field( $none['name'] ) : 'No Label',
						'color'         => $this->normalize_hex_color( isset( $none['color'] ) ? $none['color'] : '', '#646970' ),
						'border_style'  => $this->normalize_border_style( isset( $none['border_style'] ) ? $none['border_style'] : 'none' ),
						'border_color'  => $this->normalize_hex_color( isset( $none['border_color'] ) ? $none['border_color'] : '', '#999999' ),
						'border_radius' => isset( $none['border_radius'] ) ? max( 0, min( 50, absint( $none['border_radius'] ) ) ) : 0,
					);
				}

				$current_options['default_label_settings'] = $default_label_settings;
			}
			} elseif ( $section === 'permissions' ) {
				$known_roles = array_keys( wp_roles()->roles );
				$settings['menu_roles']   = isset( $_POST['menu_roles'] ) && is_array( $_POST['menu_roles'] )
					? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['menu_roles'] ) ), $known_roles ) ) : array();
				$settings['labels_roles'] = isset( $_POST['labels_roles'] ) && is_array( $_POST['labels_roles'] )
					? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['labels_roles'] ) ), $known_roles ) ) : array();
				$settings['notes_roles']  = isset( $_POST['notes_roles'] ) && is_array( $_POST['notes_roles'] )
					? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['notes_roles'] ) ), $known_roles ) ) : array();
				foreach ( array( 'menu_roles', 'labels_roles', 'notes_roles' ) as $role_setting ) {
					if ( ! in_array( 'administrator', $settings[ $role_setting ], true ) ) {
						$settings[ $role_setting ][] = 'administrator';
					}
				}

			} elseif ( $section === 'post-types' ) {
				$public_post_types = get_post_types( array( 'public' => true ), 'names' );
				unset( $public_post_types['attachment'] );
				$settings['enabled_post_types'] = isset( $_POST['enabled_post_types'] ) && is_array( $_POST['enabled_post_types'] )
					? array_values( array_intersect( array_map( 'sanitize_key', wp_unslash( $_POST['enabled_post_types'] ) ), $public_post_types ) ) : array();

			} elseif ( $section === 'language' ) {
				$new_language = isset( $_POST['plugin_language'] ) ?
					sanitize_text_field( wp_unslash( $_POST['plugin_language'] ) ) : 'en_US';
				$allowed_languages = array( 'en_US', 'it_IT', 'fr_FR', 'de_DE', 'es_ES', 'ru_RU', 'zh_CN', 'ja_JP', 'ko_KR', 'hi_IN' );
				if ( ! in_array( $new_language, $allowed_languages, true ) ) {
					$new_language = 'en_US';
				}
			$old_language = isset( $current_options['plugin_language'] ) ? $current_options['plugin_language'] : 'it_IT';

			$current_options['plugin_language'] = $new_language;

			if ( $new_language !== $old_language && isset( $current_options['default_label_settings'] ) ) {
				$old_defaults = Redshape_Easylabels_I18n::get_default_label_names( $old_language );
				$new_defaults = Redshape_Easylabels_I18n::get_default_label_names( $new_language );

				if ( isset( $current_options['default_label_settings']['all']['name'] ) &&
					$current_options['default_label_settings']['all']['name'] === $old_defaults['all'] ) {
					$current_options['default_label_settings']['all']['name'] = $new_defaults['all'];
				}

				if ( isset( $current_options['default_label_settings']['none']['name'] ) &&
					$current_options['default_label_settings']['none']['name'] === $old_defaults['none'] ) {
					$current_options['default_label_settings']['none']['name'] = $new_defaults['none'];
				}
			}
		} elseif ( $section === 'widgets' ) {
			$widgets              = array();
			$has_validation_errors = false;
			$error_messages       = array();

			if ( isset( $_POST['widgets'] ) && is_array( $_POST['widgets'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$posted_widgets = wp_unslash( $_POST['widgets'] );

					foreach ( array_slice( $posted_widgets, 0, 50, true ) as $key => $widget ) {
						if ( ! is_array( $widget ) ) {
							continue;
						}
						$widget_title     = isset( $widget['title'] ) ? wp_html_excerpt( sanitize_text_field( $widget['title'] ), 100, '' ) : '';
						$widget_post_type = isset( $widget['post_type'] ) ? sanitize_key( $widget['post_type'] ) : '';
						$widget_has_errors = false;

					if ( empty( $widget_title ) ) {
						$has_validation_errors = true;
						$widget_has_errors     = true;
						$error_messages[]      = redshape_easylabels_cl__( 'Widget title is required' );
					}

						if ( empty( $widget_post_type ) || ! Redshape_Easylabels_Helpers::is_post_type_enabled( $widget_post_type ) ) {
						$has_validation_errors = true;
						$widget_has_errors     = true;
						$error_messages[]      = redshape_easylabels_cl__( 'Content type is required for each widget' );
					}

					if ( $widget_has_errors ) {
						continue;
					}

						$widget_key = isset( $widget['key'] ) && ! empty( $widget['key'] ) ?
							sanitize_key( $widget['key'] ) : sanitize_key( $key );
						if ( $widget_key === '' || isset( $widgets[ $widget_key ] ) ) {
							$widget_key = 'widget_' . substr( md5( $widget_title . '|' . $key ), 0, 12 );
						}

						$visualization = isset( $widget['visualization_type'] ) ? sanitize_key( $widget['visualization_type'] ) : 'pie_chart';
						$visualization = in_array( $visualization, array( 'pie_chart', 'donut_chart', 'bar_chart', 'list_view', 'stats_cards' ), true ) ? $visualization : 'pie_chart';
						$orientation   = isset( $widget['bar_orientation'] ) && $widget['bar_orientation'] === 'vertical' ? 'vertical' : 'horizontal';
							$display_mode  = isset( $widget['bar_display_mode'] ) ? sanitize_key( $widget['bar_display_mode'] ) : 'percentage';
							$display_mode  = in_array( $display_mode, array( 'percentage', 'numeric', 'both' ), true ) ? $display_mode : 'percentage';
						$valid_ids     = array_keys( Redshape_Easylabels_Helpers::get_all_labels_for_post_type( $widget_post_type ) );
						$selected      = isset( $widget['selected_labels'] ) && is_array( $widget['selected_labels'] )
							? array_values( array_intersect( array_map( 'sanitize_key', $widget['selected_labels'] ), $valid_ids ) ) : array();
						$order_allowed = array_merge( $valid_ids, array( '__no_label__' ) );
						$label_order   = isset( $widget['label_order'] ) && is_array( $widget['label_order'] )
							? array_values( array_intersect( array_map( 'sanitize_key', $widget['label_order'] ), $order_allowed ) ) : array();

						$widgets[ $widget_key ] = array(
							'title'              => $widget_title,
							'post_type'          => $widget_post_type,
							'visualization_type' => $visualization,
							'all_labels'         => ! empty( $widget['all_labels'] ),
							'include_no_label'   => ! empty( $widget['include_no_label'] ),
							'selected_labels'    => $selected,
							'label_order'        => $label_order,
							'bar_orientation'    => $orientation,
							'bar_display_mode'   => $display_mode,
					);
				}
			}

			if ( $has_validation_errors ) {
				$error_messages = array_unique( $error_messages );
				$error_message  = implode( ' ', $error_messages );
				add_settings_error( 'redshape_easylabels_options', 'widget_validation_error', $error_message, 'error' );
				set_transient( 'settings_errors', get_settings_errors(), 30 );
					return new WP_Error( 'invalid_widgets', $error_message );
			}

			$current_options['dashboard_widgets'] = $widgets;
		}

		// ── Taxonomy labels – always carry forward ──────────────────────────────
		$taxonomy_labels = isset( $current_options['taxonomy_labels'] ) ? $current_options['taxonomy_labels'] : array();
		if ( $section === 'taxonomy-labels' ) {
			$taxonomy_labels = array();
			if ( isset( $_POST['taxonomy_labels'] ) && is_array( $_POST['taxonomy_labels'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$posted_tl = wp_unslash( $_POST['taxonomy_labels'] );
					foreach ( array_slice( $posted_tl, 0, 500, true ) as $key => $tl ) {
						if ( ! is_array( $tl ) ) {
							continue;
						}
						$tl_name  = isset( $tl['name'] ) ? wp_html_excerpt( sanitize_text_field( $tl['name'] ), 100, '' ) : '';
						$tl_color = $this->normalize_hex_color( isset( $tl['color'] ) ? $tl['color'] : '', '#007cba' );
						if ( '' === $tl_name ) {
							continue; // skip empty
						}
						$tl_post_type = isset( $tl['post_type'] ) ? sanitize_key( $tl['post_type'] ) : '';
						$tl_taxonomy  = isset( $tl['taxonomy'] ) ? sanitize_key( $tl['taxonomy'] ) : '';
						$tl_term_id   = isset( $tl['term_id'] ) ? absint( $tl['term_id'] ) : 0;
						if (
							! post_type_exists( $tl_post_type )
							|| ! taxonomy_exists( $tl_taxonomy )
							|| ! is_object_in_taxonomy( $tl_post_type, $tl_taxonomy )
							|| ! term_exists( $tl_term_id, $tl_taxonomy )
						) {
							continue;
						}
						// Determine storage key
						if ( strpos( $key, 'tl_new_' ) === 0 || ! isset( $tl['key'] ) || '' === $tl['key'] ) {
							$tl_key = Redshape_Easylabels_Helpers::generate_label_id( $tl_name, 'taxonomy', array_merge( array_keys( $labels ), array_keys( $taxonomy_labels ) ) );
						} else {
							$tl_key = sanitize_key( $tl['key'] );
							if ( $tl_key === '' || Redshape_Easylabels_Helpers::is_reserved_label_id( $tl_key ) || isset( $labels[ $tl_key ] ) || isset( $taxonomy_labels[ $tl_key ] ) ) {
								$tl_key = Redshape_Easylabels_Helpers::generate_label_id( $tl_name, 'taxonomy', array_merge( array_keys( $labels ), array_keys( $taxonomy_labels ) ) );
							}
						}
					$tl_color_for_border   = $tl_color;
					$tl_text_color         = $this->normalize_hex_color( isset( $tl['text_color'] ) ? $tl['text_color'] : '', '#ffffff' );
					$tl_border_radius      = isset( $tl['border_radius'] ) ? max( 0, min( 50, absint( $tl['border_radius'] ) ) ) : 0;
					$tl_border_style       = isset( $tl['border_style'] ) && in_array( $tl['border_style'], array( 'none', 'solid', 'dashed', 'dotted', 'double' ), true ) ? $tl['border_style'] : 'none';
					$tl_border_color       = $this->normalize_hex_color( isset( $tl['border_color'] ) ? $tl['border_color'] : '', $tl_color_for_border );
					$tl_blink              = isset( $tl['blink'] ) && $tl['blink'] === '1';
					$tl_blink_color2       = $this->normalize_hex_color( isset( $tl['blink_color2'] ) ? $tl['blink_color2'] : '', '#ffffff' );
					$tl_blink_text_color2  = $this->normalize_hex_color( isset( $tl['blink_text_color2'] ) ? $tl['blink_text_color2'] : '', '#000000' );
					$tl_blink_border_color2 = $this->normalize_hex_color( isset( $tl['blink_border_color2'] ) ? $tl['blink_border_color2'] : '', $tl_border_color );
					$tl_blink_duration     = isset( $tl['blink_duration'] ) ? max( 200, min( 5000, absint( $tl['blink_duration'] ) ) ) : 1000;
					$taxonomy_labels[ $tl_key ] = array(
						'name'               => $tl_name,
						'color'              => $tl_color,
						'text_color'         => $tl_text_color,
						'border_radius'      => $tl_border_radius,
						'border_style'       => $tl_border_style,
						'border_color'       => $tl_border_color,
						'blink'              => $tl_blink,
						'blink_color2'       => $tl_blink_color2,
						'blink_text_color2'  => $tl_blink_text_color2,
						'blink_border_color2' => $tl_blink_border_color2,
						'blink_duration'     => $tl_blink_duration,
							'post_type'          => $tl_post_type,
							'taxonomy'           => $tl_taxonomy,
							'term_id'            => $tl_term_id,
						'show_percentage'    => isset( $tl['show_percentage'] ) && $tl['show_percentage'] === '1',
						'show_fraction'      => isset( $tl['show_fraction'] ) && $tl['show_fraction'] === '1',
					);
				}
			}
			}

			// Legacy versions allowed regular and taxonomy labels to share an ID.
			// Preserve the regular ID and move the taxonomy mapping to a namespaced
			// identifier; the queued reconciliation backfills it from real terms.
			foreach ( array_intersect( array_keys( $labels ), array_keys( $taxonomy_labels ) ) as $colliding_id ) {
				$mapping = $taxonomy_labels[ $colliding_id ];
				$new_id  = Redshape_Easylabels_Helpers::generate_label_id(
					isset( $mapping['name'] ) ? $mapping['name'] : $colliding_id,
					'taxonomy',
					array_merge( array_keys( $labels ), array_keys( $taxonomy_labels ) )
				);
				unset( $taxonomy_labels[ $colliding_id ] );
				$taxonomy_labels[ $new_id ] = $mapping;
			}

			$new_options = array(
			'default_labels'        => $labels,
			'role_settings'         => $settings,
			'display_mode'          => isset( $current_options['display_mode'] ) ? $current_options['display_mode'] : 'inline',
			'inline_style'          => isset( $current_options['inline_style'] ) ? $current_options['inline_style'] : 'complete',
			'column_style'          => isset( $current_options['column_style'] ) ? $current_options['column_style'] : 'complete',
			'show_notes_column'     => isset( $current_options['show_notes_column'] ) ? $current_options['show_notes_column'] : 'yes',
			'plugin_language'       => isset( $current_options['plugin_language'] ) ? $current_options['plugin_language'] : 'en_US',
			'default_label_settings' => isset( $current_options['default_label_settings'] ) ? $current_options['default_label_settings'] : array(
				'all'  => array(
					'enabled'      => true,
					'name'         => 'All',
					'color'        => '#2271b1',
					'border_style' => 'none',
					'border_color' => '#2271b1',
				),
				'none' => array(
					'enabled'      => true,
					'name'         => 'No Label',
					'color'        => '#646970',
					'border_style' => 'none',
					'border_color' => '#646970',
				),
			),
			'dashboard_widgets' => isset( $current_options['dashboard_widgets'] ) ? $current_options['dashboard_widgets'] : array(),
				'taxonomy_labels'   => $taxonomy_labels,
			);

				$updated = update_option( 'redshape_easylabels_options', $new_options );
				if ( ! $updated && get_option( 'redshape_easylabels_options', array() ) !== $new_options ) {
					return new WP_Error( 'settings_write_failed', redshape_easylabels_cl__( 'Could not save settings.' ) );
				}
				Redshape_Easylabels_Helpers::queue_configuration_reconciliation( $original_options, $new_options );
				return true;
			} finally {
				Redshape_Easylabels_Helpers::release_reconciliation_lock( $lock_token );
			}
		}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	/** Returns a validated hex color or a known-safe fallback. */
	private function normalize_hex_color( $value, $fallback ) {
		$color = is_scalar( $value ) ? sanitize_hex_color( (string) $value ) : '';
		return $color ? $color : $fallback;
	}

	/** Returns one of the border styles supported by the renderer. */
	private function normalize_border_style( $value ) {
		$value = is_scalar( $value ) ? sanitize_key( (string) $value ) : 'none';
		return in_array( $value, array( 'none', 'solid', 'dashed', 'dotted', 'double' ), true ) ? $value : 'none';
	}

	// -------------------------------------------------------------------------
	// Settings-page script enqueue
	// -------------------------------------------------------------------------

	public function enqueue_settings_page_scripts() {
		$settings      = Redshape_Easylabels_Helpers::get_settings();
		$labels        = Redshape_Easylabels_Helpers::get_labels();

		// get_settings() returns role_settings flattened — read enabled_post_types directly.
		$enabled_post_types = isset( $settings['enabled_post_types'] ) ? $settings['enabled_post_types'] : array( 'post', 'page' );
		$post_types_for_js  = array();
		foreach ( $enabled_post_types as $post_type_key ) {
			$post_type_obj = get_post_type_object( $post_type_key );
			if ( $post_type_obj ) {
				$post_types_for_js[] = array(
					'key'  => $post_type_key,
					'name' => $post_type_obj->labels->name,
				);
			}
		}

		$label_counter       = absint( count( $labels ) );
		$post_types_json     = wp_json_encode( $post_types_for_js, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP );
		$reset_confirm_text  = esc_js( redshape_easylabels_cl__( 'Are you sure you want to reset the default values for this label?' ) );
		$export_nonce        = wp_create_nonce( 'content_labels_export' );
		$import_nonce        = wp_create_nonce( 'content_labels_import' );

		$t_exporting          = esc_js( redshape_easylabels_cl__( 'Exporting...' ) );
		$t_reset_title        = esc_js( redshape_easylabels_cl__( 'Reset to default' ) );
		$t_cancel             = esc_js( redshape_easylabels_cl__( 'Cancel' ) );
		$t_reset              = esc_js( redshape_easylabels_cl__( 'Reset' ) );
		$t_export_success     = esc_js( redshape_easylabels_cl__( 'Settings exported successfully!' ) );
		$t_export_failed      = esc_js( redshape_easylabels_cl__( 'Export failed. Please try again.' ) );
		$t_importing          = esc_js( redshape_easylabels_cl__( 'Importing...' ) );
		$t_import_success     = esc_js( redshape_easylabels_cl__( 'Settings imported successfully! Reloading page...' ) );
		$t_import_failed      = esc_js( redshape_easylabels_cl__( 'Import failed. Please try again.' ) );
		$t_import_format_error = esc_js( redshape_easylabels_cl__( 'Import failed. Please check the file format.' ) );
		$t_select_file_first  = esc_js( redshape_easylabels_cl__( 'Please select a file first.' ) );
		$t_import_confirm     = esc_js( redshape_easylabels_cl__( 'This will overwrite all current settings. Are you sure you want to continue?' ) );
		$t_invalid_json       = esc_js( redshape_easylabels_cl__( 'Invalid JSON file. Please select a valid backup file.' ) );
		$t_all                = esc_js( redshape_easylabels_cl__( 'All' ) );
		$t_no_label           = esc_js( redshape_easylabels_cl__( 'No Label' ) );

		$t_show_percentage      = esc_js( redshape_easylabels_cl__( 'Show percentage in filters' ) );
		$t_show_percentage_desc = esc_js( redshape_easylabels_cl__( 'Display percentage (2 decimals) relative to total posts next to count' ) );
		$t_show_fraction        = esc_js( redshape_easylabels_cl__( 'Show fraction format (e.g.: 3/5)' ) );
		$t_show_fraction_desc   = esc_js( redshape_easylabels_cl__( 'Display count as fraction relative to total posts (e.g.: 3/5 instead of just 3)' ) );
		$t_text_color           = esc_js( redshape_easylabels_cl__( 'Text color' ) );
		$t_border_radius        = esc_js( redshape_easylabels_cl__( 'Border radius (px)' ) );
		$t_blink_effect         = esc_js( redshape_easylabels_cl__( 'Blinking effect' ) );
		$t_blink_desc           = esc_js( redshape_easylabels_cl__( 'Label alternates between two colors' ) );
		$t_blink_color2         = esc_js( redshape_easylabels_cl__( 'Second background color' ) );
		$t_blink_text_color2    = esc_js( redshape_easylabels_cl__( 'Second text color' ) );
		$t_blink_duration       = esc_js( redshape_easylabels_cl__( 'Duration (ms)' ) );
		$t_border_style         = esc_js( redshape_easylabels_cl__( 'Border Style' ) );
		$t_border_color         = esc_js( redshape_easylabels_cl__( 'Border Color' ) );
		$t_blink_border_color2  = esc_js( redshape_easylabels_cl__( 'Second border color' ) );
		$t_new_label            = esc_js( redshape_easylabels_cl__( 'New Label' ) );
		$t_clone_label          = esc_js( Redshape_Easylabels_I18n::translate( 'Clone label' ) );
		$t_clone_widget         = esc_js( Redshape_Easylabels_I18n::translate( 'Clone Widget' ) );
		$t_drag_to_reorder      = esc_js( Redshape_Easylabels_I18n::translate( 'Drag to reorder' ) );
		$t_toggle               = esc_js( Redshape_Easylabels_I18n::translate( 'Toggle' ) );
			$t_remove_label         = esc_js( Redshape_Easylabels_I18n::translate( 'Remove label' ) );
			$t_label_name           = esc_js( redshape_easylabels_cl__( 'Label name' ) );
				$t_label_example        = esc_js( redshape_easylabels_cl__( 'e.g. In Progress' ) );
			$t_key_generated        = esc_js( redshape_easylabels_cl__( 'The identifier is generated automatically from the name.' ) );
			$t_color                = esc_js( redshape_easylabels_cl__( 'Color' ) );
			$t_visible_on           = esc_js( redshape_easylabels_cl__( 'Visible on:' ) );
			$t_all_types_help       = esc_js( redshape_easylabels_cl__( 'If no type is selected, the label is visible on every enabled content type.' ) );
			$t_remove_title         = esc_js( redshape_easylabels_cl__( 'Remove label' ) );
			$t_remove_confirm       = esc_js( redshape_easylabels_cl__( 'Are you sure you want to remove this label from settings? This action cannot be undone.' ) );
			$t_settings_js_error    = esc_js( redshape_easylabels_cl__( 'The label editor could not be opened. Reload the page and try again.' ) );
			$t_none                 = esc_js( redshape_easylabels_cl__( 'None' ) );
			$t_solid                = esc_js( redshape_easylabels_cl__( 'Solid' ) );
			$t_dashed               = esc_js( redshape_easylabels_cl__( 'Dashed' ) );
			$t_dotted               = esc_js( redshape_easylabels_cl__( 'Dotted' ) );
			$t_double               = esc_js( redshape_easylabels_cl__( 'Double' ) );
		$settings_js = "
jQuery(document).ready(function(\$) {
    \$('.language-card').on('click', function(e) {
        e.preventDefault();
        var radioBtn = \$(this).find('input[type=\"radio\"]');
        radioBtn.prop('checked', true);
        \$('.language-card').removeClass('selected');
        \$(this).addClass('selected');
    });
    
    \$('.language-card input[type=\"radio\"]').on('change', function() {
        \$('.language-card').removeClass('selected');
        \$(this).closest('.language-card').addClass('selected');
    });
    
    \$('.language-card input[type=\"radio\"]:checked').each(function() {
        \$(this).closest('.language-card').addClass('selected');
    });
    
    let labelCounter = {$label_counter};
    const postTypesData = {$post_types_json};
    
    const showPercentageText = '{$t_show_percentage}';
    const showPercentageDesc = '{$t_show_percentage_desc}';
    const showFractionText = '{$t_show_fraction}';
    const showFractionDesc = '{$t_show_fraction_desc}';
    const textColorText = '{$t_text_color}';
    const borderRadiusText = '{$t_border_radius}';
    const blinkEffectText = '{$t_blink_effect}';
    const blinkDescText = '{$t_blink_desc}';
    const blinkColor2Text = '{$t_blink_color2}';
    const blinkTextColor2Text = '{$t_blink_text_color2}';
    const blinkDurationText = '{$t_blink_duration}';
    const borderStyleText = '{$t_border_style}';
    const borderColorText = '{$t_border_color}';
    const blinkBorderColor2Text = '{$t_blink_border_color2}';
    const allPostTypesText = '{$t_all}';
    const newLabelText = '{$t_new_label}';
    const cloneLabelText = '{$t_clone_label}';
    const cloneWidgetText = '{$t_clone_widget}';
    const dragToReorderText = '{$t_drag_to_reorder}';
    const toggleText = '{$t_toggle}';
	    const removeLabelText = '{$t_remove_label}';
	    const labelNameText = '{$t_label_name}';
	    const labelExampleText = '{$t_label_example}';
	    const keyGeneratedText = '{$t_key_generated}';
	    const colorText = '{$t_color}';
	    const visibleOnText = '{$t_visible_on}';
	    const allTypesHelpText = '{$t_all_types_help}';
	    const removeTitleText = '{$t_remove_title}';
	    const removeConfirmText = '{$t_remove_confirm}';
	    const settingsJsErrorText = '{$t_settings_js_error}';

	    function escapeSettingsHtml(value) {
	        return String(value == null ? '' : value).replace(/[&<>\"']/g, function(character) {
		            return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',\"'\":'&#039;'}[character];
	        });
	    }

	    function appendPostTypeBadge(\$container, name) {
	        \$('<span>', {
	            class: 'header-post-type-badge',
	            text: name
	        }).appendTo(\$container);
	    }
    
    function buildLabelAppearanceHtml(counter) {
        const borderStyleOptions = [
	            {value:'none',   label:'{$t_none}',   preview:''},
	            {value:'solid',  label:'{$t_solid}',  preview:'solid'},
	            {value:'dashed', label:'{$t_dashed}', preview:'dashed'},
	            {value:'dotted', label:'{$t_dotted}', preview:'dotted'},
	            {value:'double', label:'{$t_double}', preview:'double'}
        ];
        let borderStyleRadios = '';
        borderStyleOptions.forEach(function(opt) {
            borderStyleRadios += `<label class='border-style-radio' data-border-style='\${opt.value}'>
                <input type='radio' name='labels[new_\${counter}][border_style]' value='\${opt.value}' class='label-border-style-input' \${opt.value === 'none' ? 'checked' : ''} />
                <span class='radio-label'><strong>\${opt.label}</strong><span class='border-preview-line' data-style='\${opt.preview}'></span></span>
            </label>`;
        });
        return `<div class='label-appearance-options'>
            <div class='label-field-group'>
                <label class='label-field-label'><span class='dashicons dashicons-admin-customizer' style='color:#2271b1;font-size:16px;'></span> \${borderStyleText}</label>
                <div class='border-style-options border-style-options-grid'>\${borderStyleRadios}</div>
            </div>
            <div class='label-field-group label-border-color-field' style='display:none;'>
                <label class='label-field-label'><span class='dashicons dashicons-art' style='color:#2271b1;font-size:16px;'></span> \${borderColorText}</label>
                <div class='color-picker-wrapper'>
                    <input type='color' name='labels[new_\${counter}][border_color]' value='#007cba' class='label-border-color-input' />
                    <span class='color-hex-display'>#007CBA</span>
                </div>
            </div>
            <div class='label-blink-section'>
                <label class='label-checkbox-option'>
                    <input type='checkbox' name='labels[new_\${counter}][blink]' value='1' class='label-blink-toggle' />
                    <span class='checkbox-label'>
                        <span class='dashicons dashicons-visibility' style='color: #2271b1;'></span>
                        <strong>\${blinkEffectText}</strong>
                    </span>
                </label>
                <small class='field-description field-description-indented field-description-with-bottom-gap'>\${blinkDescText}</small>
                <div class='blink-options' style='display:none;'>
                    <div class='label-field-row'>
                        <div class='label-field-group'>
                            <label class='label-field-label'>\${blinkColor2Text}</label>
                            <div class='color-picker-wrapper'>
                                <input type='color' name='labels[new_\${counter}][blink_color2]' value='#ffffff' class='label-blink-color2-input' />
                                <span class='color-hex-display'>#FFFFFF</span>
                            </div>
                        </div>
                        <div class='label-field-group'>
                            <label class='label-field-label'>\${blinkTextColor2Text}</label>
                            <div class='color-picker-wrapper'>
                                <input type='color' name='labels[new_\${counter}][blink_text_color2]' value='#000000' class='label-blink-text-color2-input' />
                                <span class='color-hex-display'>#000000</span>
                            </div>
                        </div>
                        <div class='label-field-group'>
                            <label class='label-field-label'>\${blinkBorderColor2Text}</label>
                            <div class='color-picker-wrapper'>
                                <input type='color' name='labels[new_\${counter}][blink_border_color2]' value='#007cba' class='label-blink-border-color2-input' />
                                <span class='color-hex-display'>#007CBA</span>
                            </div>
                        </div>
                        <div class='label-field-group'>
                            <label class='label-field-label'>\${blinkDurationText}</label>
                            <input type='number' name='labels[new_\${counter}][blink_duration]' value='1000' min='200' max='5000' step='100' class='label-blink-duration-input' style='width: 90px;' />
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
    }
    
    \$('#add-label').click(function() {
        try {
            let postTypesCheckboxes = '';
            postTypesData.forEach(function(postType) {
                postTypesCheckboxes += '<label class=\"post-type-checkbox\"><input type=\"checkbox\" name=\"labels[new_' + labelCounter + '][post_types][]\" value=\"' + escapeSettingsHtml(postType.key) + '\" /><span class=\"post-type-name\">' + escapeSettingsHtml(postType.name) + '</span></label>';
            });
            const postTypesHeaderHtml = '<span class=\"post-type-tag all-types\">' + escapeSettingsHtml(allPostTypesText) + '</span>';
            
            const newCard =
                '<div class=\"label-editor-card\" data-index=\"' + labelCounter + '\">' +
                    '<div class=\"label-editor-header\">' +
                        '<div class=\"label-drag-handle\" title=\"' + dragToReorderText + '\"><span class=\"dashicons dashicons-menu\"></span></div>' +
                        '<div class=\"label-preview-large\"><span class=\"label-badge\" style=\"background-color:#007cba;border-radius:0\">' + newLabelText + '</span><div class=\"label-header-post-types\">' + postTypesHeaderHtml + '</div></div>' +
                        '<div class=\"label-header-actions\"><button type=\"button\" class=\"toggle-label-btn\" title=\"' + toggleText + '\"><span class=\"dashicons dashicons-arrow-down-alt2\"></span></button><button type=\"button\" class=\"clone-label-btn\" title=\"' + cloneLabelText + '\"><span class=\"dashicons dashicons-admin-page\"></span></button><button type=\"button\" class=\"remove-label-btn\" title=\"' + removeLabelText + '\"><span class=\"dashicons dashicons-trash\"></span></button></div>' +
                    '</div>' +
                    '<div class=\"label-editor-body\">' +
                        '<div class=\"label-field-row\">' +
                            '<div class=\"label-field-group flex-grow\"><label class=\"label-field-label\">' + labelNameText + '</label><input type=\"text\" maxlength=\"100\" name=\"labels[new_' + labelCounter + '][name]\" placeholder=\"' + labelExampleText + '\" class=\"label-name-input\" /><small class=\"field-description\">' + keyGeneratedText + '</small></div>' +
                            '<div class=\"label-field-group\"><label class=\"label-field-label\">' + colorText + '</label><div class=\"color-picker-wrapper\"><input type=\"color\" name=\"labels[new_' + labelCounter + '][color]\" value=\"#007cba\" class=\"label-color-input\" /><span class=\"color-hex-display\">#007cba</span></div></div>' +
                            '<div class=\"label-field-group\"><label class=\"label-field-label\">' + textColorText + '</label><div class=\"color-picker-wrapper\"><input type=\"color\" name=\"labels[new_' + labelCounter + '][text_color]\" value=\"#ffffff\" class=\"label-text-color-input\" /><span class=\"color-hex-display\">#FFFFFF</span></div></div>' +
                            '<div class=\"label-field-group\"><label class=\"label-field-label\">' + borderRadiusText + '</label><div class=\"border-radius-picker-wrapper\"><input type=\"range\" min=\"0\" max=\"50\" name=\"labels[new_' + labelCounter + '][border_radius]\" value=\"0\" class=\"label-border-radius-input\" /><span class=\"border-radius-value\">0px</span></div></div>' +
                        '</div>' +
                        '<div class=\"label-post-types\"><div class=\"label-post-types-title\"><span class=\"dashicons dashicons-admin-post\"></span>' + visibleOnText + '</div><div class=\"post-types-grid\">' + postTypesCheckboxes + '</div><small class=\"field-description\" style=\"margin-top:8px;color:#666\">' + allTypesHelpText + '</small></div>' +
                        '<div class=\"label-display-options\" style=\"margin-top:16px;padding-top:16px;border-top:1px solid #e5e5e5\"><label class=\"label-checkbox-option\" style=\"margin-bottom:12px\"><input type=\"checkbox\" name=\"labels[new_' + labelCounter + '][show_percentage]\" value=\"1\" /><span class=\"checkbox-label\"><span class=\"dashicons dashicons-chart-pie\" style=\"color:#2271b1\"></span><strong>' + showPercentageText + '</strong></span></label><small class=\"field-description\" style=\"margin-left:24px;display:block;margin-bottom:12px;color:#666\">' + showPercentageDesc + '</small><label class=\"label-checkbox-option\"><input type=\"checkbox\" name=\"labels[new_' + labelCounter + '][show_fraction]\" value=\"1\" /><span class=\"checkbox-label\"><span class=\"dashicons dashicons-editor-justify\" style=\"color:#2271b1\"></span><strong>' + showFractionText + '</strong></span></label><small class=\"field-description\" style=\"margin-left:24px;display:block;margin-top:4px;color:#666\">' + showFractionDesc + '</small></div>' +
                    '</div>' +
                '</div>';
            const newCardEl = \$(newCard).addClass('new-label').insertBefore('.add-label-placeholder');
            newCardEl.find('.label-editor-body').append(buildLabelAppearanceHtml(labelCounter));
            updateBadgeLivePreview(newCardEl);
            setTimeout(function() { newCardEl.removeClass('new-label'); }, 300);
            labelCounter++;
	        } catch(error) {
	            if (window.console && window.console.error) {
	                window.console.error(error);
	            }
	            const \$notice = \$('<div class=\"notice notice-error is-dismissible\"><p></p></div>');
	            \$notice.find('p').text(settingsJsErrorText);
	            \$notice.insertAfter('.content-labels-admin-page h1').focus();
	        }
    });
    
    \$(document).on('click', '.remove-label-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const \$removeBtn = \$(this);
        const \$card = \$removeBtn.closest('.label-editor-card');
        const labelName = \$card.find('.label-badge').text().trim();
        const labelColor = \$card.find('.label-badge').css('background-color');
        
        const dialogId = 'remove-label-confirm-dialog-' + Date.now();
        const \$dialog = \$('<div>', {
            id: dialogId,
            class: 'label-confirm-dialog'
        }).appendTo('body');
        
        const dialogHtml = '<div class=\"confirm-dialog-header\">' +
            '<div class=\"confirm-dialog-icon\">!</div>' +
            '<h3 class=\"confirm-dialog-title\">' + removeTitleText + '</h3>' +
            '</div>' +
            '<div class=\"confirm-dialog-body\">' +
            '<div class=\"confirm-dialog-label\">' +
            '<div class=\"confirm-dialog-label-color\" style=\"background-color: ' + labelColor + '\"></div>' +
            '<div class=\"confirm-dialog-label-name\"></div>' +
            '</div>' +
            '<p class=\"confirm-dialog-message\">' + removeConfirmText + '</p>' +
            '</div>' +
            '<div class=\"confirm-dialog-footer\">' +
            '<button type=\"button\" class=\"confirm-dialog-btn confirm-dialog-btn-cancel\">{$t_cancel}</button>' +
            '<button type=\"button\" class=\"confirm-dialog-btn confirm-dialog-btn-remove\">' + removeLabelText + '</button>' +
            '</div>';
        
        \$dialog.html(dialogHtml);
        \$dialog.attr({role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': dialogId + '-title'});
        \$dialog.find('.confirm-dialog-title').attr('id', dialogId + '-title');
        \$dialog.find('.confirm-dialog-label-name').text(labelName);
        \$dialog.css('visibility', 'hidden').addClass('show');
        
        const btnRect = \$removeBtn[0].getBoundingClientRect();
        const dialogHeight = \$dialog.outerHeight();
        const dialogWidth = \$dialog.outerWidth();
        const windowHeight = \$(window).height();
        const windowWidth = \$(window).width();
        
        let topPosition = btnRect.bottom + 8;
        let leftPosition = btnRect.left - dialogWidth + btnRect.width;
        
        if (topPosition + dialogHeight > windowHeight) { topPosition = btnRect.top - dialogHeight - 8; }
        if (leftPosition < 10) { leftPosition = 10; }
        if (leftPosition + dialogWidth > windowWidth) { leftPosition = windowWidth - dialogWidth - 10; }
        
        \$dialog.css({ top: topPosition + 'px', left: leftPosition + 'px', visibility: 'visible' });
        
        \$dialog.find('.confirm-dialog-btn-cancel').on('click', function() {
            \$dialog.removeClass('show');
            setTimeout(function() { \$dialog.remove(); }, 200);
        });
        
        \$dialog.find('.confirm-dialog-btn-remove').on('click', function() {
            \$dialog.removeClass('show');
            setTimeout(function() { \$dialog.remove(); }, 200);
            \$card.fadeOut(300, function() { \$(this).remove(); });
        });
        
        setTimeout(function() {
            \$(document).on('click.removeConfirm', function(event) {
                if (!\$(event.target).closest('.label-confirm-dialog, .remove-label-btn').length) {
                    \$dialog.removeClass('show');
                    setTimeout(function() { \$dialog.remove(); }, 200);
                    \$(document).off('click.removeConfirm');
                }
            });
        }, 100);
    });
    
    \$(document).on('click', '.label-editor-header', function(e) {
        if (\$(e.target).closest('.label-header-actions').length) return;
        \$(this).closest('.label-editor-card').toggleClass('collapsed');
    });

    \$(document).on('click', '.toggle-label-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        \$(this).closest('.label-editor-card').toggleClass('collapsed');
    });

    \$(document).on('click', '.clone-label-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const \$srcCard = \$(this).closest('.label-editor-card');
        const \$clone = \$srcCard.clone(false);
        const newKey = 'new_' + labelCounter;
        \$clone.attr('data-index', labelCounter);
        \$clone.find('[name]').each(function() {
            const oldName = \$(this).attr('name');
            const newName = oldName.replace(/^labels\[[^\]]+\]/, 'labels[' + newKey + ']');
            \$(this).attr('name', newName);
        });
        \$clone.find('input[name=\"labels[' + newKey + '][key]\"]').val('');
        \$clone.removeClass('collapsed').addClass('new-label');
        \$clone.insertBefore('.add-label-placeholder');
        setTimeout(function() { \$clone.removeClass('new-label'); }, 300);
        labelCounter++;
    });

    function updateBadgeLivePreview(card) {
        if (!card.find('.label-blink-toggle').length) return; // skip default-label cards (all/none)
        const \$badge       = card.find('.label-badge');
        const bgColor      = card.find('.label-color-input').val()              || '#007cba';
        const textColor    = card.find('.label-text-color-input').val()         || '#ffffff';
        const radius       = card.find('.label-border-radius-input').val()      || '0';
        const borderStyle  = card.find('.label-border-style-input:checked').val() || 'none';
        const borderColor  = card.find('.label-border-color-input').val()       || bgColor;
        const blink        = card.find('.label-blink-toggle').is(':checked');
        const color2       = card.find('.label-blink-color2-input').val()       || '#ffffff';
        const textColor2   = card.find('.label-blink-text-color2-input').val()  || '#000000';
        const borderColor2 = card.find('.label-blink-border-color2-input').val() || borderColor;
        const duration     = card.find('.label-blink-duration-input').val()     || '1000';
        var borderCss = (borderStyle === 'none')
            ? ''
            : 'border: 2px ' + borderStyle + ' ' + borderColor + ';';
        var styleStr = 'background-color:' + bgColor + '; color:' + textColor + '; border-radius:' + radius + 'px; ' + borderCss;
        if (blink) {
            styleStr += ' --blink-color1:' + bgColor + '; --blink-color2:' + color2 + '; --blink-text-color1:' + textColor + '; --blink-text-color2:' + textColor2 + '; --blink-border-color1:' + borderColor + '; --blink-border-color2:' + borderColor2 + '; --blink-duration:' + duration + 'ms;';
            \$badge.addClass('label-blink');
        } else {
            \$badge.removeClass('label-blink');
        }
        \$badge.attr('style', styleStr);
    }

    \$(document).on('input', '.label-name-input', function() {
        const card = \$(this).closest('.label-editor-card');
        const name = \$(this).val() || labelNameText;
        card.find('.label-badge').text(name);
    });

    \$(document).on('change', '.post-type-checkbox input[type=\"checkbox\"]', function() {
        const card = \$(this).closest('.label-editor-card');
        const checked = card.find('.post-type-checkbox input[type=\"checkbox\"]:checked');
        const \$headerPts = card.find('.label-header-post-types');
        \$headerPts.empty();
        if (checked.length === 0) {
            appendPostTypeBadge(\$headerPts, allPostTypesText);
        } else {
            checked.each(function() {
                appendPostTypeBadge(\$headerPts, \$(this).siblings('.post-type-name').text());
            });
        }
    });

    \$(document).on('input change', '.label-color-input', function() {
        const card = \$(this).closest('.label-editor-card');
        \$(this).siblings('.color-hex-display').text(\$(this).val().toUpperCase());
        updateBadgeLivePreview(card);
    });

    \$(document).on('input change', '.label-text-color-input, .label-blink-color2-input, .label-blink-text-color2-input, .label-blink-border-color2-input', function() {
        \$(this).siblings('.color-hex-display').text(\$(this).val().toUpperCase());
        updateBadgeLivePreview(\$(this).closest('.label-editor-card'));
    });

    \$(document).on('input change', '.label-border-color-input', function() {
        \$(this).siblings('.color-hex-display').text(\$(this).val().toUpperCase());
        updateBadgeLivePreview(\$(this).closest('.label-editor-card'));
    });

    \$(document).on('change', '.label-border-style-input', function() {
        const card = \$(this).closest('.label-editor-card');
        const val = \$(this).val();
        const \$colorField = card.find('.label-border-color-field');
        if (val === 'none') {
            \$colorField.slideUp(200);
        } else {
            \$colorField.slideDown(200);
        }
        updateBadgeLivePreview(card);
    });

    \$(document).on('input', '.label-border-radius-input', function() {
        \$(this).siblings('.border-radius-value').text(\$(this).val() + 'px');
        updateBadgeLivePreview(\$(this).closest('.label-editor-card'));
    });

    \$(document).on('change', '.label-blink-toggle', function() {
        const \$panel = \$(this).closest('.label-blink-section').find('.blink-options');
        if (\$(this).is(':checked')) {
            \$panel.slideDown(200);
        } else {
            \$panel.slideUp(200);
        }
        updateBadgeLivePreview(\$(this).closest('.label-editor-card'));
    });

    \$(document).on('input change', '.label-blink-duration-input', function() {
        updateBadgeLivePreview(\$(this).closest('.label-editor-card'));
    });

    \$('.label-color-input').each(function() {
        const color = \$(this).val();
        \$(this).siblings('.color-hex-display').text(color.toUpperCase());
    });

    \$('.label-editor-card').each(function() {
        updateBadgeLivePreview(\$(this));
    });
    
    \$(document).on('input', '.all-label-input', function() {
        \$('.all-preview').text(\$(this).val() || '{$t_all}');
    });
    
    \$(document).on('change input', '.all-color-input', function() {
        const color = \$(this).val();
        \$('.all-preview').css('background-color', color);
        \$(this).siblings('.color-hex-display').text(color.toUpperCase());
        const borderStyle = \$('input[name=\"default_labels[all][border_style]\"]:checked').val();
        if (borderStyle === 'none') { \$('.all-preview').css('border', '2px solid ' + color); }
    });
    
    \$(document).on('change input', '.all-border-color-input', function() {
        const color = \$(this).val();
        const style = \$('input[name=\"default_labels[all][border_style]\"]:checked').val();
        if (style !== 'none') { \$('.all-preview').css('border', '2px ' + style + ' ' + color); }
        \$(this).siblings('.color-hex-display').text(color.toUpperCase());
    });
    
    \$(document).on('change', '.all-border-style-input', function() {
        const style = \$(this).val();
        const borderColorField = \$('.all-border-color-field');
        const labelColor = \$('.all-color-input').val();
        if (style === 'none') {
            borderColorField.slideUp(200);
            \$('.all-preview').css('border', '2px solid ' + labelColor);
        } else {
            borderColorField.slideDown(200);
            const borderColor = \$('.all-border-color-input').val();
            \$('.all-preview').css('border', '2px ' + style + ' ' + borderColor);
        }
    });

    \$(document).on('input', '.all-border-radius-input', function() {
        const val = \$(this).val();
        \$('.all-preview').css('border-radius', val + 'px');
        \$(this).closest('.border-radius-picker-wrapper').find('.border-radius-value').text(val + 'px');
    });
    
    \$(document).on('input', '.none-label-input', function() {
        \$('.none-preview').text(\$(this).val() || '{$t_no_label}');
    });
    
    \$(document).on('change input', '.none-color-input', function() {
        const color = \$(this).val();
        \$('.none-preview').css('background-color', color);
        \$(this).siblings('.color-hex-display').text(color.toUpperCase());
        const borderStyle = \$('input[name=\"default_labels[none][border_style]\"]:checked').val();
        if (borderStyle === 'none') { \$('.none-preview').css('border', '2px solid ' + color); }
    });
    
    \$(document).on('change input', '.none-border-color-input', function() {
        const color = \$(this).val();
        const style = \$('input[name=\"default_labels[none][border_style]\"]:checked').val();
        if (style !== 'none') { \$('.none-preview').css('border', '2px ' + style + ' ' + color); }
        \$(this).siblings('.color-hex-display').text(color.toUpperCase());
    });
    
    \$(document).on('change', '.none-border-style-input', function() {
        const style = \$(this).val();
        const borderColorField = \$('.none-border-color-field');
        const labelColor = \$('.none-color-input').val();
        if (style === 'none') {
            borderColorField.slideUp(200);
            \$('.none-preview').css('border', '2px solid ' + labelColor);
        } else {
            borderColorField.slideDown(200);
            const borderColor = \$('.none-border-color-input').val();
            \$('.none-preview').css('border', '2px ' + style + ' ' + borderColor);
        }
    });

    \$(document).on('input', '.none-border-radius-input', function() {
        const val = \$(this).val();
        \$('.none-preview').css('border-radius', val + 'px');
        \$(this).closest('.border-radius-picker-wrapper').find('.border-radius-value').text(val + 'px');
    });
    
    \$(document).on('click', '.reset-default-label-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const \$resetBtn = \$(this);
        const target = \$resetBtn.data('target');
        const defaultName = \$resetBtn.data('default-name');
        const defaultColor = \$resetBtn.data('default-color');
        const defaultEnabled = \$resetBtn.data('default-enabled');
        const defaultBorderStyle = \$resetBtn.data('default-border-style');
        const defaultBorderColor = \$resetBtn.data('default-border-color');
        const defaultBorderRadius = \$resetBtn.data('default-border-radius') !== undefined ? \$resetBtn.data('default-border-radius') : 12;
        
        const currentName = \$('.' + target + '-label-input').val();
        
        const dialogId = 'reset-label-confirm-dialog-' + Date.now();
        const \$dialog = \$('<div>', {
            id: dialogId,
            class: 'label-confirm-dialog'
        }).appendTo('body');
        
        const dialogHtml = '<div class=\"confirm-dialog-header\">' +
            '<div class=\"confirm-dialog-icon\">!</div>' +
            '<h3 class=\"confirm-dialog-title\">{$t_reset_title}</h3>' +
            '</div>' +
            '<div class=\"confirm-dialog-body\">' +
            '<div class=\"confirm-dialog-label\">' +
            '<div class=\"confirm-dialog-label-color\" style=\"background-color: ' + \$('.' + target + '-color-input').val() + '\"></div>' +
            '<div class=\"confirm-dialog-label-name\"></div>' +
            '</div>' +
            '<p class=\"confirm-dialog-message\">{$reset_confirm_text}</p>' +
            '</div>' +
            '<div class=\"confirm-dialog-footer\">' +
            '<button class=\"confirm-dialog-btn confirm-dialog-btn-cancel\">{$t_cancel}</button>' +
            '<button class=\"confirm-dialog-btn confirm-dialog-btn-remove\">{$t_reset}</button>' +
            '</div>';
        
        \$dialog.html(dialogHtml);
        \$dialog.find('.confirm-dialog-label-name').text(currentName);
        \$dialog.css('visibility', 'hidden').addClass('show');
        
        const btnRect = \$resetBtn[0].getBoundingClientRect();
        const dialogHeight = \$dialog.outerHeight();
        const dialogWidth = \$dialog.outerWidth();
        const windowHeight = \$(window).height();
        const windowWidth = \$(window).width();
        
        let topPosition = btnRect.bottom + 8;
        let leftPosition = btnRect.left - dialogWidth + btnRect.width;
        
        if (topPosition + dialogHeight > windowHeight) { topPosition = btnRect.top - dialogHeight - 8; }
        if (leftPosition < 10) { leftPosition = 10; }
        if (leftPosition + dialogWidth > windowWidth) { leftPosition = windowWidth - dialogWidth - 10; }
        
        \$dialog.css({ top: topPosition + 'px', left: leftPosition + 'px', visibility: 'visible' });
        
        \$dialog.find('.confirm-dialog-btn-cancel').on('click', function() {
            \$dialog.removeClass('show');
            setTimeout(function() { \$dialog.remove(); }, 200);
        });
        
        \$dialog.find('.confirm-dialog-btn-remove').on('click', function() {
            \$dialog.removeClass('show');
            setTimeout(function() { \$dialog.remove(); }, 200);
            
            \$('input[name=\"default_labels[' + target + '][enabled]\"]').prop('checked', defaultEnabled == 1).trigger('change');
            \$('.' + target + '-label-input').val(defaultName).trigger('input');
            \$('.' + target + '-color-input').val(defaultColor).trigger('change');
            if (defaultBorderStyle) {
                \$('input[name=\"default_labels[' + target + '][border_style]\"][value=\"' + defaultBorderStyle + '\"]').prop('checked', true).trigger('change');
            }
            if (defaultBorderColor) {
                \$('.' + target + '-border-color-input').val(defaultBorderColor).trigger('change');
            }
            \$('.' + target + '-border-radius-input').val(defaultBorderRadius).trigger('input');
            
            \$resetBtn.css('background', '#46b450');
            \$resetBtn.find('.dashicons').css('transform', 'rotate(360deg)');
            setTimeout(function() {
                \$resetBtn.css('background', '');
                \$resetBtn.find('.dashicons').css('transform', '');
            }, 500);
        });
        
        setTimeout(function() {
            \$(document).on('click.resetConfirm', function(event) {
                if (!\$(event.target).closest('.label-confirm-dialog, .reset-default-label-btn').length) {
                    \$dialog.removeClass('show');
                    setTimeout(function() { \$dialog.remove(); }, 200);
                    \$(document).off('click.resetConfirm');
                }
            });
        }, 100);
    });
    
    \$(document).on('mouseenter', '.reset-default-label-btn', function() {
        \$(this).css({ 'background': '#dcdcde', 'border-color': '#8c8f94' });
    });
    
    \$(document).on('mouseleave', '.reset-default-label-btn', function() {
        \$(this).css({ 'background': '#f0f0f1', 'border-color': '#c3c4c7' });
    });
    
    \$('#export-settings').on('click', function() {
        const button = \$(this);
        const originalText = button.html();
        button.prop('disabled', true);
        button.html('<span class=\"dashicons dashicons-update spin\"></span> {$t_exporting}');
        
        \$.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'redshape_easylabels_export_settings', nonce: '{$export_nonce}' },
            success: function(response) {
                if (response.success) {
                    const dataStr = JSON.stringify(response.data.settings, null, 2);
                    const dataBlob = new Blob([dataStr], {type: 'application/json'});
                    const url = URL.createObjectURL(dataBlob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = response.data.filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                    showBackupMessage('success', '{$t_export_success}');
                } else {
                    const errorMessage = response.data && typeof response.data === 'object' ? response.data.message : response.data;
                    showBackupMessage('error', errorMessage || '{$t_export_failed}');
                }
            },
            error: function() { showBackupMessage('error', '{$t_export_failed}'); },
            complete: function() { button.prop('disabled', false); button.html(originalText); }
        });
    });
    
    \$('#select-import-file').on('click', function() { \$('#import-file').click(); });
    
    \$('#import-file').on('change', function() {
        const file = this.files[0];
        if (file) {
            \$('#selected-file-name').text(file.name);
            \$('#import-settings').show();
        } else {
            \$('#selected-file-name').text('');
            \$('#import-settings').hide();
        }
    });
    
    \$('#import-settings').on('click', function() {
        const file = \$('#import-file')[0].files[0];
        if (!file) { showBackupMessage('error', '{$t_select_file_first}'); return; }
        if (!confirm('{$t_import_confirm}')) { return; }
        
        const button = \$(this);
        const originalText = button.html();
        button.prop('disabled', true);
        button.html('<span class=\"dashicons dashicons-update spin\"></span> {$t_importing}');
        
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const settings = JSON.parse(e.target.result);
                \$.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: { action: 'redshape_easylabels_import_settings', nonce: '{$import_nonce}', settings: JSON.stringify(settings) },
                    success: function(response) {
                        if (response.success) {
                            showBackupMessage('success', '{$t_import_success}');
                            setTimeout(function() { window.location.reload(); }, 1500);
                        } else {
                            const errorMessage = response.data && typeof response.data === 'object' ? response.data.message : response.data;
                            showBackupMessage('error', errorMessage || '{$t_import_format_error}');
                            button.prop('disabled', false);
                            button.html(originalText);
                        }
                    },
                    error: function() {
                        showBackupMessage('error', '{$t_import_failed}');
                        button.prop('disabled', false);
                        button.html(originalText);
                    }
                });
            } catch (error) {
                showBackupMessage('error', '{$t_invalid_json}');
                button.prop('disabled', false);
                button.html(originalText);
            }
        };
        reader.readAsText(file);
    });
    
    function showBackupMessage(type, message) {
        const messageClass = type === 'success' ? 'notice-success' : 'notice-error';
        const \$message = \$('<div>', { class: 'notice ' + messageClass + ' is-dismissible' });
        \$message.append( \$('<p>').text(String(message == null ? '' : message)) );
        \$('.backup-restore-container').before(\$message);
        setTimeout(function() {
            \$('.notice').fadeOut(function() { \$(this).remove(); });
        }, 5000);
    }
});
";

		wp_add_inline_script( 'redshape-easylabels-admin', $settings_js );

		$spin_css = '.dashicons.spin { animation: spin 1s linear infinite; } @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
		wp_add_inline_style( 'redshape-easylabels-admin', $spin_css );
	}
}
