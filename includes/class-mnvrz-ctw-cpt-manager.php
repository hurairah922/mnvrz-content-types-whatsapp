<?php
/**
 * Custom post type manager.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles custom post type storage, validation, and registration.
 */
class MNVRZ_CTW_CPT_Manager {

	/**
	 * Registers WordPress hooks.
	 *
	 * @var bool
	 */
	private $register_hooks = true;

	/**
	 * Constructor.
	 *
	 * @param bool $register_hooks Whether to register hooks.
	 */
	public function __construct( $register_hooks = true ) {
		$this->register_hooks = (bool) $register_hooks;

		if ( $this->register_hooks ) {
			add_action( 'init', array( $this, 'register_post_types' ), 5 );
			add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 99 );
		}
	}

	/**
	 * Returns the supported editor features.
	 *
	 * @return array<int, string>
	 */
	public static function get_supported_features() {
		return array(
			'title',
			'editor',
			'thumbnail',
			'excerpt',
			'custom-fields',
			'revisions',
			'page-attributes',
		);
	}

	/**
	 * Returns a curated list of Dashicons for the admin picker.
	 *
	 * @return array<int, string>
	 */
	public static function get_dashicon_suggestions() {
		return array(
			'dashicons-portfolio',
			'dashicons-admin-tools',
			'dashicons-admin-site',
			'dashicons-images-alt2',
			'dashicons-format-gallery',
			'dashicons-products',
			'dashicons-businessperson',
			'dashicons-groups',
			'dashicons-location',
			'dashicons-tag',
			'dashicons-category',
			'dashicons-awards',
			'dashicons-chart-bar',
			'dashicons-star-filled',
			'dashicons-admin-post',
			'dashicons-admin-page',
			'dashicons-admin-customizer',
			'dashicons-admin-multisite',
			'dashicons-screenoptions',
			'dashicons-analytics',
			'dashicons-hammer',
			'dashicons-building',
			'dashicons-clipboard',
			'dashicons-media-document',
		);
	}

	/**
	 * Sanitizes a Dashicon class.
	 *
	 * @param mixed $icon Submitted icon value.
	 * @return string
	 */
	public static function sanitize_dashicon_class( $icon ) {
		$icon = sanitize_text_field( (string) $icon );

		if ( preg_match( '/^dashicons-[a-z0-9-]+$/', $icon ) ) {
			return $icon;
		}

		return 'dashicons-admin-post';
	}

	/**
	 * Returns the default custom post type definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_default_definitions() {
		$supports = self::get_supported_features();

		return array(
			'mnvrz_project' => array(
				'key'            => 'mnvrz_project',
				'singular_label' => __( 'Project', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'   => __( 'Projects', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'           => 'projects',
				'public'         => 1,
				'show_in_rest'   => 1,
				'has_archive'    => 1,
				'enabled'        => 1,
				'menu_icon'      => 'dashicons-portfolio',
				'menu_position'  => 20,
				'supports'       => $supports,
				'is_default'     => 1,
			),
			'mnvrz_service' => array(
				'key'            => 'mnvrz_service',
				'singular_label' => __( 'Service', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'   => __( 'Services', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'           => 'services',
				'public'         => 1,
				'show_in_rest'   => 1,
				'has_archive'    => 1,
				'enabled'        => 1,
				'menu_icon'      => 'dashicons-admin-tools',
				'menu_position'  => 21,
				'supports'       => $supports,
				'is_default'     => 1,
			),
		);
	}

	/**
	 * Returns the definition template.
	 *
	 * @param string $key Post type key.
	 * @return array<string, mixed>
	 */
	public static function get_definition_template( $key = '' ) {
		return array(
			'key'            => $key,
			'singular_label' => '',
			'plural_label'   => '',
			'slug'           => '',
			'public'         => 1,
			'show_in_rest'   => 1,
			'has_archive'    => 1,
			'enabled'        => 1,
			'menu_icon'      => 'dashicons-admin-post',
			'menu_position'  => 25,
			'supports'       => self::get_supported_features(),
			'is_default'     => 0,
		);
	}

	/**
	 * Returns stored and normalized definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_cpt_definitions() {
		$saved_definitions = get_option( MNVRZ_CTW_CPT_OPTION, array() );
		$definitions       = is_array( $saved_definitions ) ? $saved_definitions : array();

		if ( empty( $definitions ) ) {
			$definitions = self::get_default_definitions();
		}

		foreach ( self::get_default_definitions() as $default_key => $default_definition ) {
			if ( ! isset( $definitions[ $default_key ] ) || ! is_array( $definitions[ $default_key ] ) ) {
				$definitions[ $default_key ] = $default_definition;
			}
		}

		$normalized = array();

		foreach ( $definitions as $key => $definition ) {
			if ( ! is_array( $definition ) ) {
				continue;
			}

			$normalized[ $key ] = self::normalize_runtime_definition( $definition, $key );
		}

		uksort( $normalized, array( __CLASS__, 'sort_definitions' ) );

		return $normalized;
	}

	/**
	 * Returns plugin-managed post type labels.
	 *
	 * @param bool $enabled_only Whether to return enabled types only.
	 * @return array<string, string>
	 */
	public static function get_managed_post_type_choices( $enabled_only = false ) {
		$definitions = self::get_cpt_definitions();
		$choices     = array();

		foreach ( $definitions as $post_type_key => $definition ) {
			if ( $enabled_only && empty( $definition['enabled'] ) ) {
				continue;
			}

			$choices[ $post_type_key ] = $definition['plural_label'];
		}

		return $choices;
	}

	/**
	 * Sorts defaults first.
	 *
	 * @param string $left Left key.
	 * @param string $right Right key.
	 * @return int
	 */
	private static function sort_definitions( $left, $right ) {
		$defaults         = self::get_default_definitions();
		$left_is_default  = isset( $defaults[ $left ] );
		$right_is_default = isset( $defaults[ $right ] );

		if ( $left_is_default !== $right_is_default ) {
			return $left_is_default ? -1 : 1;
		}

		return strcmp( $left, $right );
	}

	/**
	 * Seeds default definitions into the options table.
	 *
	 * @param bool $force_reset Whether to overwrite current settings.
	 * @return array<string, array<string, mixed>>
	 */
	public function seed_default_definitions( $force_reset = false ) {
		$current = get_option( MNVRZ_CTW_CPT_OPTION, array() );

		if ( ! $force_reset && is_array( $current ) && ! empty( $current ) ) {
			return self::get_cpt_definitions();
		}

		$definitions = array();

		foreach ( self::get_default_definitions() as $key => $definition ) {
			$definitions[ $key ] = self::normalize_runtime_definition( $definition, $key );
		}

		update_option( MNVRZ_CTW_CPT_OPTION, $definitions );

		return $definitions;
	}

	/**
	 * Normalizes a definition for runtime registration.
	 *
	 * @param array<string, mixed> $definition Raw definition.
	 * @param string               $key Post type key.
	 * @return array<string, mixed>
	 */
	private static function normalize_runtime_definition( $definition, $key ) {
		$defaults = self::get_definition_template( $key );
		$base     = isset( self::get_default_definitions()[ $key ] ) ? self::get_default_definitions()[ $key ] : array();
		$merged   = wp_parse_args( $definition, wp_parse_args( $base, $defaults ) );

		$merged['key']            = sanitize_key( $key );
		$merged['singular_label'] = sanitize_text_field( $merged['singular_label'] );
		$merged['plural_label']   = sanitize_text_field( $merged['plural_label'] );
		$merged['slug']           = sanitize_title( $merged['slug'] );
		$merged['public']         = ! empty( $merged['public'] ) ? 1 : 0;
		$merged['show_in_rest']   = ! empty( $merged['show_in_rest'] ) ? 1 : 0;
		$merged['has_archive']    = ! empty( $merged['has_archive'] ) ? 1 : 0;
		$merged['enabled']        = ! empty( $merged['enabled'] ) ? 1 : 0;
		$merged['menu_icon']      = self::sanitize_dashicon_class( $merged['menu_icon'] );
		$merged['menu_position']  = absint( $merged['menu_position'] );
		$merged['is_default']     = ! empty( $merged['is_default'] ) ? 1 : 0;

		$supports = isset( $merged['supports'] ) && is_array( $merged['supports'] ) ? $merged['supports'] : array();
		$supports = self::sanitize_supports( $supports );

		$merged['supports'] = ! empty( $supports ) ? $supports : array( 'title', 'editor' );

		if ( '' === $merged['singular_label'] ) {
			$merged['singular_label'] = self::build_label_from_key( $key );
		}

		if ( '' === $merged['plural_label'] ) {
			$merged['plural_label'] = sprintf(
				/* translators: %s: singular label. */
				__( '%ss', MNVRZ_CTW_TEXT_DOMAIN ),
				$merged['singular_label']
			);
		}

		if ( '' === $merged['slug'] ) {
			$merged['slug'] = sanitize_title( $merged['plural_label'] );
		}

		return $merged;
	}

	/**
	 * Registers enabled custom post types.
	 *
	 * @return void
	 */
	public function register_post_types() {
		$cpt_definitions = apply_filters( 'mnvrz_ctw_cpt_definitions', self::get_cpt_definitions() );

		if ( ! is_array( $cpt_definitions ) ) {
			return;
		}

		foreach ( $cpt_definitions as $post_type_key => $definition ) {
			if ( ! is_array( $definition ) || empty( $definition['enabled'] ) ) {
				continue;
			}

			register_post_type( $post_type_key, $this->build_post_type_args( $definition ) );
		}
	}

	/**
	 * Builds the post type args array.
	 *
	 * @param array<string, mixed> $definition Post type definition.
	 * @return array<string, mixed>
	 */
	private function build_post_type_args( $definition ) {
		$singular_label = $definition['singular_label'];
		$plural_label   = $definition['plural_label'];

		return array(
			'labels'              => array(
				'name'                  => $plural_label,
				'singular_name'         => $singular_label,
				'menu_name'             => $plural_label,
				'name_admin_bar'        => $singular_label,
				'add_new'               => esc_html__( 'Add New', MNVRZ_CTW_TEXT_DOMAIN ),
				'add_new_item'          => sprintf( esc_html__( 'Add New %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'edit_item'             => sprintf( esc_html__( 'Edit %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'new_item'              => sprintf( esc_html__( 'New %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'view_item'             => sprintf( esc_html__( 'View %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'view_items'            => sprintf( esc_html__( 'View %s', MNVRZ_CTW_TEXT_DOMAIN ), $plural_label ),
				'search_items'          => sprintf( esc_html__( 'Search %s', MNVRZ_CTW_TEXT_DOMAIN ), $plural_label ),
				'not_found'             => sprintf( esc_html__( 'No %s found.', MNVRZ_CTW_TEXT_DOMAIN ), strtolower( $plural_label ) ),
				'not_found_in_trash'    => sprintf( esc_html__( 'No %s found in Trash.', MNVRZ_CTW_TEXT_DOMAIN ), strtolower( $plural_label ) ),
				'all_items'             => sprintf( esc_html__( 'All %s', MNVRZ_CTW_TEXT_DOMAIN ), $plural_label ),
				'archives'              => sprintf( esc_html__( '%s Archives', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'attributes'            => sprintf( esc_html__( '%s Attributes', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'featured_image'        => esc_html__( 'Featured image', MNVRZ_CTW_TEXT_DOMAIN ),
				'set_featured_image'    => esc_html__( 'Set featured image', MNVRZ_CTW_TEXT_DOMAIN ),
				'remove_featured_image' => esc_html__( 'Remove featured image', MNVRZ_CTW_TEXT_DOMAIN ),
				'use_featured_image'    => esc_html__( 'Use as featured image', MNVRZ_CTW_TEXT_DOMAIN ),
			),
			'public'              => (bool) $definition['public'],
			'publicly_queryable'  => (bool) $definition['public'],
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => (bool) $definition['public'],
			'show_in_rest'        => (bool) $definition['show_in_rest'],
			'has_archive'         => ! empty( $definition['has_archive'] ),
			'exclude_from_search' => empty( $definition['public'] ),
			'menu_icon'           => self::sanitize_dashicon_class( $definition['menu_icon'] ),
			'menu_position'       => absint( $definition['menu_position'] ),
			'supports'            => $definition['supports'],
			'rewrite'             => array(
				'slug'       => $definition['slug'],
				'with_front' => true,
			),
			'map_meta_cap'        => true,
		);
	}

	/**
	 * Flushes rewrite rules once when flagged.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		if ( ! get_option( MNVRZ_CTW_REWRITE_FLAG_OPTION ) ) {
			return;
		}

		flush_rewrite_rules( false );
		delete_option( MNVRZ_CTW_REWRITE_FLAG_OPTION );
	}

	/**
	 * Marks rewrite rules for a one-time refresh.
	 *
	 * @return void
	 */
	public static function mark_rewrite_flush_required() {
		update_option( MNVRZ_CTW_REWRITE_FLAG_OPTION, 1 );
	}

	/**
	 * Sanitizes submitted CPT definitions.
	 *
	 * @param array<string, mixed> $raw_definitions Raw submitted definitions.
	 * @return array<string, mixed>
	 */
	public function sanitize_cpt_definitions( $raw_definitions ) {
		$raw_definitions = is_array( $raw_definitions ) ? $raw_definitions : array();
		$existing        = self::get_cpt_definitions();
		$defaults        = self::get_default_definitions();
		$definitions     = array();
		$messages        = array();
		$field_errors    = array();
		$display_rows    = array();
		$submitted_keys  = array();
		$deleted_count   = 0;

		foreach ( $raw_definitions as $index => $raw_definition ) {
			if ( ! is_array( $raw_definition ) ) {
				continue;
			}

			$display_row = $this->build_display_definition( $raw_definition );
			$display_rows[ $index ] = $display_row;
			$existing_key = $display_row['existing_key'];
			$is_default   = ! empty( $display_row['is_default'] ) || isset( $defaults[ $existing_key ] );
			$post_type_key = '';

			if ( $is_default && isset( $defaults[ $existing_key ] ) ) {
				$post_type_key              = $existing_key;
				$display_rows[ $index ]['key'] = $post_type_key;
			} else {
				$key_result = $this->sanitize_post_type_key( $display_row['key'], $existing_key );

				if ( is_wp_error( $key_result ) ) {
					$field_errors[ $index ]['key'] = $key_result->get_error_message();
				} else {
					$post_type_key                 = $key_result;
					$display_rows[ $index ]['key'] = $post_type_key;
				}
			}

			if ( ! empty( $post_type_key ) ) {
				if ( isset( $submitted_keys[ $post_type_key ] ) ) {
					$field_errors[ $index ]['key'] = esc_html__( 'This post type key appears more than once in the form. Keep only one copy.', MNVRZ_CTW_TEXT_DOMAIN );
				} else {
					$submitted_keys[ $post_type_key ] = $index;
				}
			}

			if ( ! empty( $display_row['delete'] ) ) {
				if ( $is_default ) {
					$field_errors[ $index ]['delete'] = esc_html__( 'Default content types cannot be deleted. Disable them instead if you do not want to use them.', MNVRZ_CTW_TEXT_DOMAIN );
				} else {
					++$deleted_count;
					continue;
				}
			}

			if ( '' === $display_row['singular_label'] ) {
				$field_errors[ $index ]['singular_label'] = esc_html__( 'Enter the single name you want editors to see, such as Project or Service.', MNVRZ_CTW_TEXT_DOMAIN );
			}

			if ( '' === $display_row['plural_label'] ) {
				$field_errors[ $index ]['plural_label'] = esc_html__( 'Enter the plural name shown in the menu, such as Projects or Services.', MNVRZ_CTW_TEXT_DOMAIN );
			}

			$slug_result = $this->validate_slug_for_save(
				$display_row['slug'],
				$post_type_key,
				$existing,
				$existing_key
			);

			if ( is_wp_error( $slug_result ) ) {
				$field_errors[ $index ]['slug'] = $slug_result->get_error_message();
			} else {
				$display_rows[ $index ]['slug'] = $slug_result;
			}

			$sanitized_supports = self::sanitize_supports( $display_row['supports'] );

			if ( empty( $sanitized_supports ) ) {
				$field_errors[ $index ]['supports'] = esc_html__( 'Choose at least one supported feature so editors can add content.', MNVRZ_CTW_TEXT_DOMAIN );
			}

			$menu_icon = self::sanitize_dashicon_class( $display_row['menu_icon'] );

			if ( $menu_icon !== $display_row['menu_icon'] ) {
				$messages[] = array(
					'type'    => 'warning',
					'message' => esc_html__( 'One or more menu icons were not valid Dashicons, so the standard post icon will be used instead.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				$display_rows[ $index ]['menu_icon'] = $menu_icon;
			}

			if ( ! empty( $field_errors[ $index ] ) || '' === $post_type_key ) {
				continue;
			}

			$definition = array(
				'key'            => $post_type_key,
				'singular_label' => $display_rows[ $index ]['singular_label'],
				'plural_label'   => $display_rows[ $index ]['plural_label'],
				'slug'           => $display_rows[ $index ]['slug'],
				'public'         => ! empty( $display_rows[ $index ]['public'] ) ? 1 : 0,
				'show_in_rest'   => ! empty( $display_rows[ $index ]['show_in_rest'] ) ? 1 : 0,
				'has_archive'    => ! empty( $display_rows[ $index ]['has_archive'] ) ? 1 : 0,
				'enabled'        => ! empty( $display_rows[ $index ]['enabled'] ) ? 1 : 0,
				'menu_icon'      => $display_rows[ $index ]['menu_icon'],
				'menu_position'  => absint( $display_rows[ $index ]['menu_position'] ),
				'supports'       => $sanitized_supports,
				'is_default'     => $is_default ? 1 : 0,
			);

			$definitions[ $post_type_key ] = self::normalize_runtime_definition( $definition, $post_type_key );
		}

		foreach ( $defaults as $default_key => $default_definition ) {
			if ( ! isset( $definitions[ $default_key ] ) && ! $this->has_row_for_key( $display_rows, $default_key ) ) {
				$definitions[ $default_key ] = self::normalize_runtime_definition(
					isset( $existing[ $default_key ] ) ? $existing[ $default_key ] : $default_definition,
					$default_key
				);
			}
		}

		uksort( $definitions, array( __CLASS__, 'sort_definitions' ) );

		return array(
			'definitions'        => $definitions,
			'messages'           => $messages,
			'deleted_count'      => $deleted_count,
			'field_errors'       => $field_errors,
			'display_definitions' => $display_rows,
		);
	}

	/**
	 * Sanitizes imported definitions.
	 *
	 * @param array<string, mixed> $raw_definitions Imported definitions.
	 * @return array<string, mixed>
	 */
	public function sanitize_imported_definitions( $raw_definitions ) {
		$raw_definitions = is_array( $raw_definitions ) ? $raw_definitions : array();
		$form_rows       = array();
		$current         = self::get_cpt_definitions();

		foreach ( $raw_definitions as $key => $definition ) {
			if ( ! is_array( $definition ) ) {
				continue;
			}

			$form_rows[] = array(
				'existing_key'   => isset( $current[ $key ] ) ? $key : '',
				'is_default'     => isset( self::get_default_definitions()[ $key ] ) ? 1 : 0,
				'key'            => $key,
				'singular_label' => isset( $definition['singular_label'] ) ? $definition['singular_label'] : '',
				'plural_label'   => isset( $definition['plural_label'] ) ? $definition['plural_label'] : '',
				'slug'           => isset( $definition['slug'] ) ? $definition['slug'] : '',
				'public'         => ! empty( $definition['public'] ) ? 1 : 0,
				'show_in_rest'   => ! empty( $definition['show_in_rest'] ) ? 1 : 0,
				'has_archive'    => ! empty( $definition['has_archive'] ) ? 1 : 0,
				'enabled'        => ! empty( $definition['enabled'] ) ? 1 : 0,
				'menu_icon'      => isset( $definition['menu_icon'] ) ? $definition['menu_icon'] : '',
				'menu_position'  => isset( $definition['menu_position'] ) ? $definition['menu_position'] : 25,
				'supports'       => isset( $definition['supports'] ) && is_array( $definition['supports'] ) ? $definition['supports'] : array(),
			);
		}

		$result = $this->sanitize_cpt_definitions( $form_rows );

		if ( ! empty( $result['field_errors'] ) ) {
			return array(
				'definitions' => array(),
				'messages'    => array(
					array(
						'type'    => 'error',
						'message' => esc_html__( 'The imported custom post type settings contain invalid or conflicting values. No content type settings were imported.', MNVRZ_CTW_TEXT_DOMAIN ),
					),
				),
			);
		}

		return array(
			'definitions' => $result['definitions'],
			'messages'    => $result['messages'],
		);
	}

	/**
	 * Sanitizes a raw form row for redisplay.
	 *
	 * @param array<string, mixed> $raw_definition Submitted row.
	 * @return array<string, mixed>
	 */
	private function build_display_definition( $raw_definition ) {
		return array(
			'existing_key'   => isset( $raw_definition['existing_key'] ) ? sanitize_key( wp_unslash( $raw_definition['existing_key'] ) ) : '',
			'is_default'     => ! empty( $raw_definition['is_default'] ) ? 1 : 0,
			'key'            => isset( $raw_definition['key'] ) ? sanitize_key( str_replace( '-', '_', strtolower( (string) wp_unslash( $raw_definition['key'] ) ) ) ) : '',
			'singular_label' => isset( $raw_definition['singular_label'] ) ? sanitize_text_field( wp_unslash( $raw_definition['singular_label'] ) ) : '',
			'plural_label'   => isset( $raw_definition['plural_label'] ) ? sanitize_text_field( wp_unslash( $raw_definition['plural_label'] ) ) : '',
			'slug'           => isset( $raw_definition['slug'] ) ? sanitize_text_field( wp_unslash( $raw_definition['slug'] ) ) : '',
			'public'         => ! empty( $raw_definition['public'] ) ? 1 : 0,
			'show_in_rest'   => ! empty( $raw_definition['show_in_rest'] ) ? 1 : 0,
			'has_archive'    => ! empty( $raw_definition['has_archive'] ) ? 1 : 0,
			'enabled'        => ! empty( $raw_definition['enabled'] ) ? 1 : 0,
			'menu_icon'      => isset( $raw_definition['menu_icon'] ) ? sanitize_text_field( wp_unslash( $raw_definition['menu_icon'] ) ) : 'dashicons-admin-post',
			'menu_position'  => isset( $raw_definition['menu_position'] ) ? absint( wp_unslash( $raw_definition['menu_position'] ) ) : 25,
			'supports'       => isset( $raw_definition['supports'] ) && is_array( $raw_definition['supports'] ) ? array_map( 'sanitize_key', wp_unslash( $raw_definition['supports'] ) ) : array(),
			'delete'         => ! empty( $raw_definition['delete'] ) ? 1 : 0,
		);
	}

	/**
	 * Sanitizes selected supports.
	 *
	 * @param array<int, mixed> $supports Submitted supports.
	 * @return array<int, string>
	 */
	private static function sanitize_supports( $supports ) {
		$allowed_supports = self::get_supported_features();
		$sanitized        = array();

		foreach ( $supports as $support ) {
			$support = sanitize_key( $support );

			if ( in_array( $support, $allowed_supports, true ) ) {
				$sanitized[] = $support;
			}
		}

		return array_values( array_unique( $sanitized ) );
	}

	/**
	 * Sanitizes a post type key.
	 *
	 * @param string $raw_key Submitted key.
	 * @param string $existing_key Existing key.
	 * @return string|WP_Error
	 */
	private function sanitize_post_type_key( $raw_key, $existing_key = '' ) {
		if ( '' !== $existing_key ) {
			return $existing_key;
		}

		$raw_key = strtolower( sanitize_text_field( (string) $raw_key ) );
		$raw_key = str_replace( '-', '_', $raw_key );
		$raw_key = preg_replace( '/[^a-z0-9_]/', '', $raw_key );
		$raw_key = is_string( $raw_key ) ? trim( $raw_key, '_' ) : '';

		if ( '' === $raw_key ) {
			return new WP_Error(
				'mnvrz_ctw_invalid_key',
				esc_html__( 'Use lowercase letters, numbers, and underscores only for the content type key.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( 0 !== strpos( $raw_key, 'mnvrz_' ) ) {
			$raw_key = 'mnvrz_' . $raw_key;
		}

		if ( strlen( $raw_key ) > 20 ) {
			return new WP_Error(
				'mnvrz_ctw_key_too_long',
				esc_html__( 'That content type key is too long. WordPress allows a maximum of 20 characters.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( ! preg_match( '/^[a-z0-9_]+$/', $raw_key ) ) {
			return new WP_Error(
				'mnvrz_ctw_key_characters',
				esc_html__( 'That content type key contains unsupported characters.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( in_array( $raw_key, $this->get_reserved_post_type_keys(), true ) ) {
			return new WP_Error(
				'mnvrz_ctw_reserved_key',
				esc_html__( 'That content type key is reserved by WordPress.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( post_type_exists( $raw_key ) ) {
			return new WP_Error(
				'mnvrz_ctw_existing_key',
				esc_html__( 'That content type key already exists on this site.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		return $raw_key;
	}

	/**
	 * Validates a slug before saving.
	 *
	 * @param string                              $raw_slug Submitted slug.
	 * @param string                              $post_type_key Post type key.
	 * @param array<string, array<string, mixed>> $existing_definitions Existing definitions.
	 * @param string                              $existing_key Existing key.
	 * @return string|WP_Error
	 */
	private function validate_slug_for_save( $raw_slug, $post_type_key, $existing_definitions, $existing_key ) {
		$raw_slug = sanitize_text_field( (string) $raw_slug );
		$slug     = sanitize_title( $raw_slug );

		if ( '' === $slug ) {
			return new WP_Error(
				'mnvrz_ctw_slug_required',
				esc_html__( 'Enter a URL slug such as projects or client-work.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( strtolower( trim( $raw_slug ) ) !== $slug ) {
			return new WP_Error(
				'mnvrz_ctw_slug_format',
				esc_html__( 'Use short lowercase words with hyphens only for the URL slug.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		$conflict_reason = $this->get_rewrite_slug_conflict_reason( $slug, $post_type_key, $existing_definitions, $existing_key );

		if ( false !== $conflict_reason ) {
			return new WP_Error(
				'mnvrz_ctw_slug_conflict',
				sprintf(
					/* translators: %s: conflict reason. */
					esc_html__( 'This slug cannot be saved yet because %s.', MNVRZ_CTW_TEXT_DOMAIN ),
					$conflict_reason
				)
			);
		}

		return $slug;
	}

	/**
	 * Returns a conflict reason for a rewrite slug, or false when safe.
	 *
	 * @param string                              $slug Rewrite slug.
	 * @param string                              $post_type_key Post type key being saved.
	 * @param array<string, array<string, mixed>> $existing_definitions Existing definitions.
	 * @param string                              $existing_key Existing key.
	 * @return string|false
	 */
	private function get_rewrite_slug_conflict_reason( $slug, $post_type_key, $existing_definitions, $existing_key ) {
		if ( in_array( $slug, $this->get_reserved_query_vars(), true ) ) {
			return esc_html__( 'it matches a reserved WordPress query variable', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$page_match = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );

		if ( $page_match instanceof WP_Post ) {
			return esc_html__( 'that URL is already used by a page or post', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$post_types = get_post_types( array(), 'objects' );

		foreach ( $post_types as $registered_post_type => $post_type_object ) {
			if ( $registered_post_type === $post_type_key || $registered_post_type === $existing_key ) {
				continue;
			}

			$registered_slug = $this->extract_rewrite_slug( $post_type_object->rewrite, $registered_post_type );

			if ( $slug === $registered_slug ) {
				return esc_html__( 'that URL is already used by another content type', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		$taxonomies = get_taxonomies( array(), 'objects' );

		foreach ( $taxonomies as $taxonomy_name => $taxonomy_object ) {
			$registered_slug = $this->extract_rewrite_slug( $taxonomy_object->rewrite, $taxonomy_name );

			if ( $slug === $registered_slug ) {
				return esc_html__( 'that URL is already used by a taxonomy', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		foreach ( $existing_definitions as $definition_key => $definition ) {
			if ( ! is_array( $definition ) || $definition_key === $existing_key ) {
				continue;
			}

			if ( isset( $definition['slug'] ) && $slug === sanitize_title( $definition['slug'] ) ) {
				return esc_html__( 'another content type in this plugin already uses that slug', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		return false;
	}

	/**
	 * Extracts a rewrite slug from an object definition.
	 *
	 * @param array<string, mixed>|bool $rewrite Rewrite data.
	 * @param string                    $fallback Fallback slug.
	 * @return string
	 */
	private function extract_rewrite_slug( $rewrite, $fallback ) {
		if ( false === $rewrite ) {
			return '';
		}

		if ( is_array( $rewrite ) && ! empty( $rewrite['slug'] ) ) {
			return sanitize_title( $rewrite['slug'] );
		}

		return sanitize_title( $fallback );
	}

	/**
	 * Returns a readable label from a post type key.
	 *
	 * @param string $key Post type key.
	 * @return string
	 */
	private static function build_label_from_key( $key ) {
		$key = str_replace( 'mnvrz_', '', $key );
		$key = str_replace( '_', ' ', $key );

		return ucwords( $key );
	}

	/**
	 * Returns reserved query variables.
	 *
	 * @return array<int, string>
	 */
	private function get_reserved_query_vars() {
		return array(
			'attachment',
			'attachment_id',
			'author',
			'cat',
			'category_name',
			'feed',
			'name',
			'paged',
			'preview',
			's',
			'tag',
			'taxonomy',
			'year',
		);
	}

	/**
	 * Returns reserved post type keys.
	 *
	 * @return array<int, string>
	 */
	private function get_reserved_post_type_keys() {
		return array(
			'post',
			'page',
			'attachment',
			'revision',
			'nav_menu_item',
			'custom_css',
			'customize_changeset',
			'oembed_cache',
			'user_request',
			'wp_block',
			'wp_template',
			'wp_template_part',
			'wp_navigation',
			'wp_global_styles',
			'wp_font_family',
			'wp_font_face',
		);
	}

	/**
	 * Returns whether a form row exists for a given key.
	 *
	 * @param array<int|string, array<string, mixed>> $display_rows Display rows.
	 * @param string                                  $post_type_key Post type key.
	 * @return bool
	 */
	private function has_row_for_key( $display_rows, $post_type_key ) {
		foreach ( $display_rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			if ( isset( $row['existing_key'] ) && $post_type_key === $row['existing_key'] ) {
				return true;
			}

			if ( isset( $row['key'] ) && $post_type_key === $row['key'] ) {
				return true;
			}
		}

		return false;
	}
}
