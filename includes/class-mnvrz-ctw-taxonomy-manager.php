<?php
/**
 * Taxonomy manager.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles taxonomy storage, validation, and registration.
 */
class MNVRZ_CTW_Taxonomy_Manager {

	/**
	 * Registers WordPress hooks.
	 *
	 * @var bool
	 */
	private $register_hooks = true;

	/**
	 * Constructor.
	 *
	 * @param bool $register_hooks Whether to register WordPress hooks.
	 */
	public function __construct( $register_hooks = true ) {
		$this->register_hooks = (bool) $register_hooks;

		if ( $this->register_hooks ) {
			add_action( 'init', array( $this, 'maybe_migrate_legacy_definitions' ), 4 );
			add_action( 'init', array( $this, 'register_taxonomies' ), 6 );
		}
	}

	/**
	 * Returns the starter taxonomy definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_default_definitions() {
		return array(
			'project_category' => array(
				'key'               => 'project_category',
				'singular_label'    => __( 'Project Category', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'      => __( 'Project Categories', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'              => 'project-category',
				'description'       => '',
				'object_types'      => array( 'projects' ),
				'hierarchical'      => 1,
				'public'            => 1,
				'show_ui'           => 1,
				'show_admin_column' => 1,
				'show_in_rest'      => 1,
				'show_in_nav_menus' => 1,
				'rewrite'           => 1,
				'sort'              => 0,
				'enabled'           => 1,
				'is_default'        => 0,
			),
			'project_tag'      => array(
				'key'               => 'project_tag',
				'singular_label'    => __( 'Project Tag', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'      => __( 'Project Tags', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'              => 'project-tag',
				'description'       => '',
				'object_types'      => array( 'projects' ),
				'hierarchical'      => 0,
				'public'            => 1,
				'show_ui'           => 1,
				'show_admin_column' => 1,
				'show_in_rest'      => 1,
				'show_in_nav_menus' => 1,
				'rewrite'           => 1,
				'sort'              => 0,
				'enabled'           => 1,
				'is_default'        => 0,
			),
			'service_category' => array(
				'key'               => 'service_category',
				'singular_label'    => __( 'Service Category', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'      => __( 'Service Categories', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'              => 'service-category',
				'description'       => '',
				'object_types'      => array( 'services' ),
				'hierarchical'      => 1,
				'public'            => 1,
				'show_ui'           => 1,
				'show_admin_column' => 1,
				'show_in_rest'      => 1,
				'show_in_nav_menus' => 1,
				'rewrite'           => 1,
				'sort'              => 0,
				'enabled'           => 1,
				'is_default'        => 0,
			),
			'service_tag'      => array(
				'key'               => 'service_tag',
				'singular_label'    => __( 'Service Tag', MNVRZ_CTW_TEXT_DOMAIN ),
				'plural_label'      => __( 'Service Tags', MNVRZ_CTW_TEXT_DOMAIN ),
				'slug'              => 'service-tag',
				'description'       => '',
				'object_types'      => array( 'services' ),
				'hierarchical'      => 0,
				'public'            => 1,
				'show_ui'           => 1,
				'show_admin_column' => 1,
				'show_in_rest'      => 1,
				'show_in_nav_menus' => 1,
				'rewrite'           => 1,
				'sort'              => 0,
				'enabled'           => 1,
				'is_default'        => 0,
			),
		);
	}

	/**
	 * Returns the taxonomy definition template.
	 *
	 * @param string $key Taxonomy key.
	 * @return array<string, mixed>
	 */
	public static function get_definition_template( $key = '' ) {
		return array(
			'key'               => $key,
			'singular_label'    => '',
			'plural_label'      => '',
			'slug'              => '',
			'description'       => '',
			'object_types'      => array(),
			'hierarchical'      => 1,
			'public'            => 1,
			'show_ui'           => 1,
			'show_admin_column' => 1,
			'show_in_rest'      => 1,
			'show_in_nav_menus' => 1,
			'rewrite'           => 1,
			'sort'              => 0,
			'enabled'           => 1,
			'is_default'        => 0,
		);
	}

	/**
	 * Returns stored and normalized taxonomy definitions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_taxonomy_definitions() {
		$saved_definitions = get_option( MNVRZ_CTW_TAXONOMY_OPTION, array() );
		$definitions       = is_array( $saved_definitions ) ? $saved_definitions : array();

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
	 * Seeds default taxonomy definitions.
	 *
	 * @param bool $force_reset Whether to overwrite current settings.
	 * @return array<string, array<string, mixed>>
	 */
	public function seed_default_definitions( $force_reset = false ) {
		$current = get_option( MNVRZ_CTW_TAXONOMY_OPTION, array() );
		$current = is_array( $current ) ? $current : array();
		$definitions = $force_reset ? array() : $current;

		foreach ( self::get_default_definitions() as $key => $definition ) {
			if ( $force_reset || ! isset( $definitions[ $key ] ) || ! is_array( $definitions[ $key ] ) ) {
				$definitions[ $key ] = self::normalize_runtime_definition( $definition, $key );
			}
		}

		uksort( $definitions, array( __CLASS__, 'sort_definitions' ) );
		update_option( MNVRZ_CTW_TAXONOMY_OPTION, $definitions );

		return $definitions;
	}

	/**
	 * Sorts taxonomy definitions alphabetically by key.
	 *
	 * @param string $left Left key.
	 * @param string $right Right key.
	 * @return int
	 */
	private static function sort_definitions( $left, $right ) {
		return strcmp( $left, $right );
	}

	/**
	 * Normalizes a definition for runtime registration.
	 *
	 * @param array<string, mixed> $definition Raw definition.
	 * @param string               $key Taxonomy key.
	 * @return array<string, mixed>
	 */
	private static function normalize_runtime_definition( $definition, $key ) {
		$defaults = self::get_definition_template( $key );
		$merged   = wp_parse_args( $definition, $defaults );

		$merged['key']               = sanitize_key( $key );
		$merged['singular_label']    = sanitize_text_field( $merged['singular_label'] );
		$merged['plural_label']      = sanitize_text_field( $merged['plural_label'] );
		$merged['slug']              = sanitize_title( $merged['slug'] );
		$merged['description']       = sanitize_textarea_field( $merged['description'] );
		$merged['hierarchical']      = ! empty( $merged['hierarchical'] ) ? 1 : 0;
		$merged['public']            = ! empty( $merged['public'] ) ? 1 : 0;
		$merged['show_ui']           = ! empty( $merged['show_ui'] ) ? 1 : 0;
		$merged['show_admin_column'] = ! empty( $merged['show_admin_column'] ) ? 1 : 0;
		$merged['show_in_rest']      = ! empty( $merged['show_in_rest'] ) ? 1 : 0;
		$merged['show_in_nav_menus'] = ! empty( $merged['show_in_nav_menus'] ) ? 1 : 0;
		$merged['rewrite']           = ! empty( $merged['rewrite'] ) ? 1 : 0;
		$merged['sort']              = ! empty( $merged['sort'] ) ? 1 : 0;
		$merged['enabled']           = ! empty( $merged['enabled'] ) ? 1 : 0;
		$merged['is_default']        = 0;

		$object_types = isset( $merged['object_types'] ) && is_array( $merged['object_types'] ) ? $merged['object_types'] : array();
		$allowed      = MNVRZ_CTW_CPT_Manager::get_managed_post_type_choices();
		$sanitized    = array();

		foreach ( $object_types as $object_type ) {
			$object_type = sanitize_key( $object_type );

			if ( isset( $allowed[ $object_type ] ) ) {
				$sanitized[] = $object_type;
			}
		}

		$merged['object_types'] = array_values( array_unique( $sanitized ) );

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
	 * Migrates legacy starter taxonomy keys and assignments.
	 *
	 * @return void
	 */
	public function maybe_migrate_legacy_definitions() {
		$definitions = get_option( MNVRZ_CTW_TAXONOMY_OPTION, array() );

		if ( ! is_array( $definitions ) || empty( $definitions ) ) {
			return;
		}

		$legacy_map = array(
			'mnvrz_project_category' => 'project_category',
			'mnvrz_project_tag'      => 'project_tag',
			'mnvrz_service_category' => 'service_category',
			'mnvrz_service_tag'      => 'service_tag',
		);
		$object_type_map = array(
			'mnvrz_project' => 'projects',
			'mnvrz_service' => 'services',
		);
		$updated = false;

		foreach ( $legacy_map as $legacy_key => $new_key ) {
			if ( ! isset( $definitions[ $legacy_key ] ) || isset( $definitions[ $new_key ] ) || ! is_array( $definitions[ $legacy_key ] ) ) {
				continue;
			}

			$definition = $definitions[ $legacy_key ];

			if ( isset( $definition['object_types'] ) && is_array( $definition['object_types'] ) ) {
				$definition['object_types'] = array_values(
					array_map(
						static function( $object_type ) use ( $object_type_map ) {
							$object_type = sanitize_key( $object_type );

							return isset( $object_type_map[ $object_type ] ) ? $object_type_map[ $object_type ] : $object_type;
						},
						$definition['object_types']
					)
				);
			}

			$definition['key'] = $new_key;
			unset( $definitions[ $legacy_key ] );
			$definitions[ $new_key ] = $definition;
			$updated = true;
		}

		if ( ! $updated ) {
			return;
		}

		uksort( $definitions, array( __CLASS__, 'sort_definitions' ) );
		update_option( MNVRZ_CTW_TAXONOMY_OPTION, $definitions );
		MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
	}

	/**
	 * Registers enabled taxonomies.
	 *
	 * @return void
	 */
	public function register_taxonomies() {
		$taxonomy_definitions = apply_filters( 'mnvrz_ctw_taxonomy_definitions', self::get_taxonomy_definitions() );

		if ( ! is_array( $taxonomy_definitions ) ) {
			return;
		}

		foreach ( $taxonomy_definitions as $taxonomy_key => $definition ) {
			if ( ! is_array( $definition ) || empty( $definition['enabled'] ) ) {
				continue;
			}

			register_taxonomy(
				$taxonomy_key,
				$definition['object_types'],
				$this->build_taxonomy_args( $definition )
			);
		}
	}

	/**
	 * Returns taxonomy args.
	 *
	 * @param array<string, mixed> $definition Taxonomy definition.
	 * @return array<string, mixed>
	 */
	private function build_taxonomy_args( $definition ) {
		$singular_label = $definition['singular_label'];
		$plural_label   = $definition['plural_label'];

		return array(
			'labels'            => array(
				'name'              => $plural_label,
				'singular_name'     => $singular_label,
				'search_items'      => sprintf( esc_html__( 'Search %s', MNVRZ_CTW_TEXT_DOMAIN ), $plural_label ),
				'all_items'         => sprintf( esc_html__( 'All %s', MNVRZ_CTW_TEXT_DOMAIN ), $plural_label ),
				'parent_item'       => $definition['hierarchical'] ? sprintf( esc_html__( 'Parent %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ) : null,
				'parent_item_colon' => $definition['hierarchical'] ? sprintf( esc_html__( 'Parent %s:', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ) : null,
				'edit_item'         => sprintf( esc_html__( 'Edit %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'view_item'         => sprintf( esc_html__( 'View %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'update_item'       => sprintf( esc_html__( 'Update %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'add_new_item'      => sprintf( esc_html__( 'Add New %s', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'new_item_name'     => sprintf( esc_html__( 'New %s Name', MNVRZ_CTW_TEXT_DOMAIN ), $singular_label ),
				'menu_name'         => $plural_label,
			),
			'description'       => $definition['description'],
			'public'            => (bool) $definition['public'],
			'hierarchical'      => (bool) $definition['hierarchical'],
			'show_ui'           => (bool) $definition['show_ui'],
			'show_admin_column' => (bool) $definition['show_admin_column'],
			'show_in_nav_menus' => (bool) $definition['show_in_nav_menus'],
			'show_in_rest'      => (bool) $definition['show_in_rest'],
			'show_tagcloud'     => ! empty( $definition['public'] ) && empty( $definition['hierarchical'] ),
			'sort'              => (bool) $definition['sort'],
			'rewrite'           => ! empty( $definition['rewrite'] )
				? array(
					'slug'       => $definition['slug'],
					'with_front' => true,
				  )
				: false,
		);
	}

	/**
	 * Sanitizes a taxonomy definition submission.
	 *
	 * @param array<string, mixed> $raw_definition Submitted values.
	 * @param array<string, array<string, mixed>>  $existing_definitions Existing definitions.
	 * @return array<string, mixed>
	 */
	public function sanitize_taxonomy_definition( $raw_definition, $existing_definitions ) {
		$raw_definition      = is_array( $raw_definition ) ? $raw_definition : array();
		$existing_definitions = is_array( $existing_definitions ) ? $existing_definitions : self::get_taxonomy_definitions();
		$field_errors        = array();
		$messages            = array();

		$display_definition = array(
			'existing_key'       => isset( $raw_definition['existing_key'] ) ? sanitize_key( wp_unslash( $raw_definition['existing_key'] ) ) : '',
			'key'                => isset( $raw_definition['key'] ) ? sanitize_key( str_replace( '-', '_', strtolower( (string) wp_unslash( $raw_definition['key'] ) ) ) ) : '',
			'singular_label'     => isset( $raw_definition['singular_label'] ) ? sanitize_text_field( wp_unslash( $raw_definition['singular_label'] ) ) : '',
			'plural_label'       => isset( $raw_definition['plural_label'] ) ? sanitize_text_field( wp_unslash( $raw_definition['plural_label'] ) ) : '',
			'slug'               => isset( $raw_definition['slug'] ) ? sanitize_text_field( wp_unslash( $raw_definition['slug'] ) ) : '',
			'description'        => isset( $raw_definition['description'] ) ? sanitize_textarea_field( wp_unslash( $raw_definition['description'] ) ) : '',
			'object_types'       => isset( $raw_definition['object_types'] ) && is_array( $raw_definition['object_types'] ) ? array_map( 'sanitize_key', wp_unslash( $raw_definition['object_types'] ) ) : array(),
			'hierarchical'       => ! empty( $raw_definition['hierarchical'] ) ? 1 : 0,
			'public'             => ! empty( $raw_definition['public'] ) ? 1 : 0,
			'show_ui'            => ! empty( $raw_definition['show_ui'] ) ? 1 : 0,
			'show_admin_column'  => ! empty( $raw_definition['show_admin_column'] ) ? 1 : 0,
			'show_in_rest'       => ! empty( $raw_definition['show_in_rest'] ) ? 1 : 0,
			'show_in_nav_menus'  => ! empty( $raw_definition['show_in_nav_menus'] ) ? 1 : 0,
			'rewrite'            => ! empty( $raw_definition['rewrite'] ) ? 1 : 0,
			'sort'               => ! empty( $raw_definition['sort'] ) ? 1 : 0,
			'enabled'            => ! empty( $raw_definition['enabled'] ) ? 1 : 0,
			'is_default'         => ! empty( $raw_definition['is_default'] ) ? 1 : 0,
		);

		$existing_key = $display_definition['existing_key'];
		$taxonomy_key = '';
		$key_result   = $this->sanitize_taxonomy_key( $display_definition['key'], $existing_key );

		if ( is_wp_error( $key_result ) ) {
			$field_errors['key'] = $key_result->get_error_message();
		} else {
			$taxonomy_key              = $key_result;
			$display_definition['key'] = $taxonomy_key;
		}

		if ( '' === $display_definition['singular_label'] ) {
			$field_errors['singular_label'] = esc_html__( 'Enter the single name you want admins to see, such as Project Category or Location.', MNVRZ_CTW_TEXT_DOMAIN );
		}

		if ( '' === $display_definition['plural_label'] ) {
			$field_errors['plural_label'] = esc_html__( 'Enter the plural name shown in the menu, such as Project Categories or Locations.', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$allowed_object_types = MNVRZ_CTW_CPT_Manager::get_managed_post_type_choices();
		$object_types         = array_values(
			array_intersect(
				array_map( 'sanitize_key', $display_definition['object_types'] ),
				array_keys( $allowed_object_types )
			)
		);

		if ( empty( $object_types ) ) {
			$field_errors['object_types'] = esc_html__( 'Choose at least one content type so the taxonomy has somewhere to appear.', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$slug_result = $this->validate_slug_for_save(
			$display_definition['slug'],
			$taxonomy_key,
			$existing_definitions,
			$existing_key
		);

		if ( is_wp_error( $slug_result ) ) {
			$field_errors['slug'] = $slug_result->get_error_message();
		} else {
			$display_definition['slug'] = $slug_result;
		}

		if ( '' !== $taxonomy_key && isset( $existing_definitions[ $taxonomy_key ] ) && $existing_key !== $taxonomy_key ) {
			$field_errors['key'] = esc_html__( 'That taxonomy key is already used in this plugin. Choose a different one.', MNVRZ_CTW_TEXT_DOMAIN );
		}

		if ( '' !== $taxonomy_key && $this->is_key_close_to_core_taxonomy( $taxonomy_key ) ) {
			$messages[] = array(
				'type'    => 'warning',
				'message' => sprintf(
					/* translators: %s: taxonomy key. */
					esc_html__( 'The taxonomy key %s is very close to a core WordPress taxonomy name. It may be safer to choose a more specific key.', MNVRZ_CTW_TEXT_DOMAIN ),
					'<code>' . esc_html( $taxonomy_key ) . '</code>'
				),
			);
		}

		if ( ! empty( $field_errors ) ) {
			return array(
				'definition'        => array(),
				'display_definition' => $display_definition,
				'field_errors'      => $field_errors,
				'messages'          => $messages,
			);
		}

		$definition = array(
			'key'               => $taxonomy_key,
			'singular_label'    => $display_definition['singular_label'],
			'plural_label'      => $display_definition['plural_label'],
			'slug'              => $display_definition['slug'],
			'description'       => $display_definition['description'],
			'object_types'      => $object_types,
			'hierarchical'      => ! empty( $display_definition['hierarchical'] ) ? 1 : 0,
			'public'            => ! empty( $display_definition['public'] ) ? 1 : 0,
			'show_ui'           => ! empty( $display_definition['show_ui'] ) ? 1 : 0,
			'show_admin_column' => ! empty( $display_definition['show_admin_column'] ) ? 1 : 0,
			'show_in_rest'      => ! empty( $display_definition['show_in_rest'] ) ? 1 : 0,
			'show_in_nav_menus' => ! empty( $display_definition['show_in_nav_menus'] ) ? 1 : 0,
			'rewrite'           => ! empty( $display_definition['rewrite'] ) ? 1 : 0,
			'sort'              => ! empty( $display_definition['sort'] ) ? 1 : 0,
			'enabled'           => ! empty( $display_definition['enabled'] ) ? 1 : 0,
			'is_default'        => 0,
		);

		return array(
			'definition'         => self::normalize_runtime_definition( $definition, $taxonomy_key ),
			'display_definition' => $display_definition,
			'field_errors'       => array(),
			'messages'           => $messages,
		);
	}

	/**
	 * Validates imported taxonomy definitions.
	 *
	 * @param array<string, mixed> $raw_definitions Imported definitions.
	 * @return array<string, mixed>
	 */
	public function sanitize_imported_definitions( $raw_definitions ) {
		$raw_definitions = is_array( $raw_definitions ) ? $raw_definitions : array();
		$definitions     = array();
		$messages        = array();
		$slug_map        = array();
		$current         = self::get_taxonomy_definitions();

		foreach ( $raw_definitions as $taxonomy_key => $definition ) {
			if ( ! is_array( $definition ) ) {
				continue;
			}

			$definition['key']          = $taxonomy_key;
			$definition['existing_key'] = isset( $current[ $taxonomy_key ] ) ? $taxonomy_key : '';
			$definition['is_default']   = 0;

			$result = $this->sanitize_taxonomy_definition( $definition, $definitions );

			if ( ! empty( $result['field_errors'] ) ) {
				return array(
					'definitions' => array(),
					'messages'    => array(
						array(
							'type'    => 'error',
							'message' => esc_html__( 'The imported taxonomy settings contain at least one invalid or conflicting taxonomy. No taxonomy settings were imported.', MNVRZ_CTW_TEXT_DOMAIN ),
						),
					),
				);
			}

			$normalized = $result['definition'];

			if ( isset( $slug_map[ $normalized['slug'] ] ) ) {
				return array(
					'definitions' => array(),
					'messages'    => array(
						array(
							'type'    => 'error',
							'message' => esc_html__( 'The imported taxonomy settings contain duplicate slugs. No taxonomy settings were imported.', MNVRZ_CTW_TEXT_DOMAIN ),
						),
					),
				);
			}

			$definitions[ $normalized['key'] ] = $normalized;
			$slug_map[ $normalized['slug'] ]    = true;
			$messages                           = array_merge( $messages, $result['messages'] );
		}

		uksort( $definitions, array( __CLASS__, 'sort_definitions' ) );

		return array(
			'definitions' => $definitions,
			'messages'    => $messages,
		);
	}

	/**
	 * Sanitizes a taxonomy key.
	 *
	 * @param string $raw_key Submitted key.
	 * @param string $existing_key Existing key.
	 * @return string|WP_Error
	 */
	private function sanitize_taxonomy_key( $raw_key, $existing_key = '' ) {
		if ( '' !== $existing_key ) {
			return $existing_key;
		}

		$raw_key = strtolower( sanitize_text_field( (string) $raw_key ) );
		$raw_key = str_replace( '-', '_', $raw_key );
		$raw_key = preg_replace( '/[^a-z0-9_]/', '', $raw_key );
		$raw_key = is_string( $raw_key ) ? trim( $raw_key, '_' ) : '';

		if ( '' === $raw_key ) {
			return new WP_Error(
				'mnvrz_ctw_invalid_taxonomy_key',
				esc_html__( 'Use lowercase letters, numbers, and underscores for the taxonomy key.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( strlen( $raw_key ) > 32 ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_key_too_long',
				esc_html__( 'That taxonomy key is too long. WordPress allows a maximum of 32 characters.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( ! preg_match( '/^[a-z0-9_]+$/', $raw_key ) ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_key_invalid',
				esc_html__( 'That taxonomy key contains unsupported characters.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( taxonomy_exists( $raw_key ) ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_key_exists',
				esc_html__( 'That taxonomy key already exists on this site. Choose a different one.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		return $raw_key;
	}

	/**
	 * Validates a taxonomy slug before saving.
	 *
	 * @param string                              $raw_slug Submitted slug.
	 * @param string                              $taxonomy_key Taxonomy key.
	 * @param array<string, array<string, mixed>> $existing_definitions Existing definitions.
	 * @param string                              $existing_key Existing key.
	 * @return string|WP_Error
	 */
	private function validate_slug_for_save( $raw_slug, $taxonomy_key, $existing_definitions, $existing_key ) {
		$raw_slug = sanitize_text_field( (string) $raw_slug );
		$slug     = sanitize_title( $raw_slug );

		if ( '' === $slug ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_slug_required',
				esc_html__( 'Enter a URL slug such as project-category or service-location.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		if ( strtolower( trim( $raw_slug ) ) !== $slug ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_slug_format',
				esc_html__( 'Use short lowercase words with hyphens only for the URL slug.', MNVRZ_CTW_TEXT_DOMAIN )
			);
		}

		$conflict_reason = $this->get_slug_conflict_reason( $slug, $taxonomy_key, $existing_definitions, $existing_key );

		if ( false !== $conflict_reason ) {
			return new WP_Error(
				'mnvrz_ctw_taxonomy_slug_conflict',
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
	 * Returns a slug conflict reason or false when the slug is safe.
	 *
	 * @param string                              $slug Submitted slug.
	 * @param string                              $taxonomy_key Taxonomy key.
	 * @param array<string, array<string, mixed>> $existing_definitions Existing taxonomy definitions.
	 * @param string                              $existing_key Existing key.
	 * @return string|false
	 */
	private function get_slug_conflict_reason( $slug, $taxonomy_key, $existing_definitions, $existing_key ) {
		if ( in_array( $slug, $this->get_reserved_query_vars(), true ) ) {
			return esc_html__( 'it matches a reserved WordPress query variable', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$page_match = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );

		if ( $page_match instanceof WP_Post ) {
			return esc_html__( 'that URL is already used by a page or post', MNVRZ_CTW_TEXT_DOMAIN );
		}

		$post_types = get_post_types( array(), 'objects' );

		foreach ( $post_types as $post_type_key => $post_type_object ) {
			$registered_slug = $this->extract_rewrite_slug( $post_type_object->rewrite, $post_type_key );

			if ( $slug === $registered_slug ) {
				return esc_html__( 'that URL is already used by a content type', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		$taxonomies = get_taxonomies( array(), 'objects' );

		foreach ( $taxonomies as $registered_taxonomy => $taxonomy_object ) {
			if ( $registered_taxonomy === $taxonomy_key || $registered_taxonomy === $existing_key ) {
				continue;
			}

			$registered_slug = $this->extract_rewrite_slug( $taxonomy_object->rewrite, $registered_taxonomy );

			if ( $slug === $registered_slug ) {
				return esc_html__( 'that URL is already used by another taxonomy', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		foreach ( $existing_definitions as $definition_key => $definition ) {
			if ( ! is_array( $definition ) || $definition_key === $existing_key ) {
				continue;
			}

			if ( isset( $definition['slug'] ) && $slug === sanitize_title( $definition['slug'] ) ) {
				return esc_html__( 'another taxonomy in this plugin already uses that slug', MNVRZ_CTW_TEXT_DOMAIN );
			}
		}

		return false;
	}

	/**
	 * Extracts a rewrite slug from a registered object.
	 *
	 * @param array<string, mixed>|bool $rewrite Rewrite configuration.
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
	 * Returns reserved query vars.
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
	 * Returns whether a key is close to a core taxonomy key.
	 *
	 * @param string $taxonomy_key Taxonomy key.
	 * @return bool
	 */
	private function is_key_close_to_core_taxonomy( $taxonomy_key ) {
		$core_taxonomies = array( 'category', 'post_tag', 'nav_menu', 'link_category', 'post_format' );
		$compare_key     = $taxonomy_key;

		foreach ( $core_taxonomies as $core_taxonomy ) {
			if ( false !== strpos( $compare_key, $core_taxonomy ) || levenshtein( $compare_key, $core_taxonomy ) <= 3 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Builds a readable label from a taxonomy key.
	 *
	 * @param string $key Taxonomy key.
	 * @return string
	 */
	private static function build_label_from_key( $key ) {
		$key = str_replace( '_', ' ', $key );

		return ucwords( $key );
	}
}
