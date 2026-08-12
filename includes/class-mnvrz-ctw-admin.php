<?php
/**
 * Admin controller.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles admin pages, settings, and tools.
 */
class MNVRZ_CTW_Admin {

	/**
	 * Page slug.
	 */
	const PAGE_SLUG = 'mnvrz-content-types-whatsapp';

	/**
	 * WhatsApp settings group.
	 */
	const WHATSAPP_SETTINGS_GROUP = 'mnvrz_ctw_whatsapp_settings_group';

	/**
	 * CPT manager.
	 *
	 * @var MNVRZ_CTW_CPT_Manager
	 */
	private $cpt_manager;

	/**
	 * Taxonomy manager.
	 *
	 * @var MNVRZ_CTW_Taxonomy_Manager
	 */
	private $taxonomy_manager;

	/**
	 * WhatsApp controller.
	 *
	 * @var MNVRZ_CTW_WhatsApp
	 */
	private $whatsapp;

	/**
	 * Permalink controller.
	 *
	 * @var MNVRZ_CTW_Permalinks
	 */
	private $permalinks;

	/**
	 * Constructor.
	 *
	 * @param MNVRZ_CTW_CPT_Manager      $cpt_manager CPT manager.
	 * @param MNVRZ_CTW_Taxonomy_Manager $taxonomy_manager Taxonomy manager.
	 * @param MNVRZ_CTW_WhatsApp         $whatsapp WhatsApp controller.
	 * @param MNVRZ_CTW_Permalinks       $permalinks Permalink controller.
	 */
	public function __construct( MNVRZ_CTW_CPT_Manager $cpt_manager, MNVRZ_CTW_Taxonomy_Manager $taxonomy_manager, MNVRZ_CTW_WhatsApp $whatsapp, MNVRZ_CTW_Permalinks $permalinks ) {
		$this->cpt_manager      = $cpt_manager;
		$this->taxonomy_manager = $taxonomy_manager;
		$this->whatsapp         = $whatsapp;
		$this->permalinks       = $permalinks;

		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_mnvrz_ctw_save_cpts', array( $this, 'handle_cpt_save' ) );
		add_action( 'admin_post_mnvrz_ctw_save_taxonomy', array( $this, 'handle_taxonomy_save' ) );
		add_action( 'admin_post_mnvrz_ctw_toggle_taxonomy', array( $this, 'handle_taxonomy_toggle' ) );
		add_action( 'admin_post_mnvrz_ctw_delete_taxonomy', array( $this, 'handle_taxonomy_delete' ) );
		add_action( 'admin_post_mnvrz_ctw_tools', array( $this, 'handle_tools_action' ) );
		add_action( 'admin_post_mnvrz_ctw_export_settings', array( $this, 'handle_export_settings' ) );
		add_action( 'admin_post_mnvrz_ctw_import_settings_preview', array( $this, 'handle_import_preview' ) );
		add_action( 'admin_post_mnvrz_ctw_import_settings_apply', array( $this, 'handle_import_apply' ) );
	}

	/**
	 * Registers the top-level admin page.
	 *
	 * @return void
	 */
	public function register_menu_page() {
		add_menu_page(
			esc_html__( 'MNVRZ Content Types & WhatsApp Settings', MNVRZ_CTW_TEXT_DOMAIN ),
			esc_html__( 'MNVRZ CPT & WhatsApp', MNVRZ_CTW_TEXT_DOMAIN ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-admin-generic',
			58
		);
	}

	/**
	 * Registers the WhatsApp settings option.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::WHATSAPP_SETTINGS_GROUP,
			MNVRZ_CTW_WHATSAPP_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->whatsapp, 'sanitize_settings' ),
				'default'           => MNVRZ_CTW_WhatsApp::get_default_settings(),
			)
		);
	}

	/**
	 * Enqueues admin CSS and JS.
	 *
	 * @param string $hook_suffix Admin hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'mnvrz-ctw-admin',
			MNVRZ_CTW_PLUGIN_URL . 'admin/css/admin.css',
			array( 'dashicons', 'wp-color-picker' ),
			MNVRZ_CTW_VERSION
		);

		wp_enqueue_script(
			'mnvrz-ctw-admin',
			MNVRZ_CTW_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery', 'wp-color-picker' ),
			MNVRZ_CTW_VERSION,
			true
		);

		wp_localize_script(
			'mnvrz-ctw-admin',
			'mnvrz_ctw_admin',
			array(
				'dashicons'  => MNVRZ_CTW_CPT_Manager::get_dashicon_suggestions(),
				'palette'    => $this->get_color_palette(),
				'texts'      => array(
					'newCptTitle'      => esc_html__( 'New Custom Post Type', MNVRZ_CTW_TEXT_DOMAIN ),
					'newTaxonomyTitle' => esc_html__( 'New Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ),
					'previewLabel'     => esc_html__( 'Chat on WhatsApp', MNVRZ_CTW_TEXT_DOMAIN ),
					'previewMessage'   => esc_html__( 'This message appears automatically when visitors open WhatsApp.', MNVRZ_CTW_TEXT_DOMAIN ),
					'searchDashicons'  => esc_html__( 'Search Dashicons', MNVRZ_CTW_TEXT_DOMAIN ),
				),
				'taxonomyPresets' => array(
					'category'     => array(
						'singular'     => esc_html__( 'Category', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Categories', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'category',
						'hierarchical' => 1,
					),
					'tag'          => array(
						'singular'     => esc_html__( 'Tag', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Tags', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'tag',
						'hierarchical' => 0,
					),
					'location'     => array(
						'singular'     => esc_html__( 'Location', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Locations', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'location',
						'hierarchical' => 1,
					),
					'industry'     => array(
						'singular'     => esc_html__( 'Industry', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Industries', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'industry',
						'hierarchical' => 1,
					),
					'skill'        => array(
						'singular'     => esc_html__( 'Skill', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Skills', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'skill',
						'hierarchical' => 0,
					),
					'service_type' => array(
						'singular'     => esc_html__( 'Service Type', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Service Types', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'service-type',
						'hierarchical' => 1,
					),
					'project_type' => array(
						'singular'     => esc_html__( 'Project Type', MNVRZ_CTW_TEXT_DOMAIN ),
						'plural'       => esc_html__( 'Project Types', MNVRZ_CTW_TEXT_DOMAIN ),
						'slug'         => 'project-type',
						'hierarchical' => 1,
					),
				),
			)
		);
	}

	/**
	 * Handles custom post type saves.
	 *
	 * @return void
	 */
	public function handle_cpt_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		check_admin_referer( 'mnvrz_ctw_save_cpts', 'mnvrz_ctw_cpts_nonce' );

		$raw_definitions = isset( $_POST['definitions'] ) ? $_POST['definitions'] : array();
		$sanitized       = $this->cpt_manager->sanitize_cpt_definitions( $raw_definitions );
		$notices         = isset( $sanitized['messages'] ) && is_array( $sanitized['messages'] ) ? $sanitized['messages'] : array();

		if ( ! empty( $sanitized['field_errors'] ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'Custom post type settings were not saved yet. Please fix the highlighted fields and try again.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
			$this->set_form_state(
				'cpts',
				array(
					'definitions'  => $sanitized['display_definitions'],
					'field_errors' => $sanitized['field_errors'],
				)
			);
			$this->store_admin_notices( $notices );
			wp_safe_redirect( $this->get_admin_url( 'cpts' ) );
			exit;
		}

		$this->clear_form_state( 'cpts' );

		$definitions = isset( $sanitized['definitions'] ) && is_array( $sanitized['definitions'] ) ? $sanitized['definitions'] : array();
		$existing    = MNVRZ_CTW_CPT_Manager::get_cpt_definitions();

		update_option( MNVRZ_CTW_CPT_OPTION, $definitions );

		if ( $existing !== $definitions ) {
			MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
			$notices[] = array(
				'type'    => 'success',
				'message' => esc_html__( 'Custom post type settings saved. Permalink rules will refresh once automatically.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		} else {
			$notices[] = array(
				'type'    => 'success',
				'message' => esc_html__( 'Custom post type settings were saved without permalink changes.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		}

		if ( ! empty( $sanitized['deleted_count'] ) ) {
			$notices[] = array(
				'type'    => 'success',
				'message' => sprintf(
					/* translators: %d: number of deleted definitions. */
					esc_html__( '%d custom content type definition(s) were removed from the plugin settings. Existing posts were not deleted.', MNVRZ_CTW_TEXT_DOMAIN ),
					absint( $sanitized['deleted_count'] )
				),
			);
		}

		$custom_definition_count = count( $definitions );

		if ( $custom_definition_count > 20 ) {
			$notices[] = array(
				'type'    => 'warning',
				'message' => esc_html__( 'More than 20 custom post types are configured. The plugin allows it, but keeping the list focused usually makes content management easier.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		}

		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'cpts' ) );
		exit;
	}

	/**
	 * Handles taxonomy saves.
	 *
	 * @return void
	 */
	public function handle_taxonomy_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		check_admin_referer( 'mnvrz_ctw_save_taxonomy', 'mnvrz_ctw_taxonomy_nonce' );

		$raw_definition = isset( $_POST['taxonomy_definition'] ) ? $_POST['taxonomy_definition'] : array();
		$definitions    = MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions();
		$sanitized      = $this->taxonomy_manager->sanitize_taxonomy_definition( $raw_definition, $definitions );
		$notices        = isset( $sanitized['messages'] ) && is_array( $sanitized['messages'] ) ? $sanitized['messages'] : array();
		$existing_key   = isset( $raw_definition['existing_key'] ) ? sanitize_key( wp_unslash( $raw_definition['existing_key'] ) ) : '';

		if ( ! empty( $sanitized['field_errors'] ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'The taxonomy was not saved yet. Please fix the highlighted fields and try again.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
			$this->set_form_state(
				'taxonomies',
				array(
					'definition'    => $sanitized['display_definition'],
					'field_errors'  => $sanitized['field_errors'],
					'editor_mode'   => '' !== $existing_key ? 'edit' : 'new',
					'editing_key'   => '' !== $existing_key ? $existing_key : '',
				)
			);
			$this->store_admin_notices( $notices );
			wp_safe_redirect( $this->get_admin_url( 'taxonomies', array( 'editor' => '1' ) ) );
			exit;
		}

		$this->clear_form_state( 'taxonomies' );

		$definition = $sanitized['definition'];
		$old_key    = isset( $raw_definition['existing_key'] ) ? sanitize_key( wp_unslash( $raw_definition['existing_key'] ) ) : '';

		if ( '' !== $old_key && $old_key !== $definition['key'] ) {
			unset( $definitions[ $old_key ] );
		}

		$definitions[ $definition['key'] ] = $definition;
		update_option( MNVRZ_CTW_TAXONOMY_OPTION, $definitions );
		MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();

		$notices[] = array(
			'type'    => 'success',
			'message' => esc_html__( 'Taxonomy settings saved. Permalink rules will refresh once automatically.', MNVRZ_CTW_TEXT_DOMAIN ),
		);

		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'taxonomies' ) );
		exit;
	}

	/**
	 * Handles taxonomy enable and disable actions.
	 *
	 * @return void
	 */
	public function handle_taxonomy_toggle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		$taxonomy_key = isset( $_POST['taxonomy_key'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy_key'] ) ) : '';
		$enable       = isset( $_POST['enable'] ) ? absint( wp_unslash( $_POST['enable'] ) ) : 0;

		check_admin_referer( 'mnvrz_ctw_toggle_taxonomy_' . $taxonomy_key, 'mnvrz_ctw_nonce' );

		$definitions = MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions();
		$notices     = array();

		if ( ! isset( $definitions[ $taxonomy_key ] ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'The selected taxonomy could not be found.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		} else {
			$definitions[ $taxonomy_key ]['enabled'] = $enable ? 1 : 0;
			update_option( MNVRZ_CTW_TAXONOMY_OPTION, $definitions );
			MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
			$notices[] = array(
				'type'    => 'success',
				'message' => $enable
					? esc_html__( 'The taxonomy is enabled again.', MNVRZ_CTW_TEXT_DOMAIN )
					: esc_html__( 'The taxonomy has been disabled without deleting its settings.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		}

		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'taxonomies' ) );
		exit;
	}

	/**
	 * Handles custom taxonomy deletion.
	 *
	 * @return void
	 */
	public function handle_taxonomy_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		$taxonomy_key = isset( $_POST['taxonomy_key'] ) ? sanitize_key( wp_unslash( $_POST['taxonomy_key'] ) ) : '';
		check_admin_referer( 'mnvrz_ctw_delete_taxonomy_' . $taxonomy_key, 'mnvrz_ctw_nonce' );

		$definitions = MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions();
		$notices     = array();

		if ( ! isset( $definitions[ $taxonomy_key ] ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'The selected taxonomy could not be found.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		} else {
			unset( $definitions[ $taxonomy_key ] );
			update_option( MNVRZ_CTW_TAXONOMY_OPTION, $definitions );
			MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
			$notices[] = array(
				'type'    => 'success',
				'message' => esc_html__( 'The taxonomy definition was deleted. Existing posts and media were not removed.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
		}

		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'taxonomies' ) );
		exit;
	}

	/**
	 * Handles tools actions.
	 *
	 * @return void
	 */
	public function handle_tools_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		$tool_action = isset( $_POST['mnvrz_ctw_tool_action'] ) ? sanitize_key( wp_unslash( $_POST['mnvrz_ctw_tool_action'] ) ) : '';
		check_admin_referer( 'mnvrz_ctw_' . $tool_action, 'mnvrz_ctw_nonce' );

		$notices = array();

		switch ( $tool_action ) {
			case 'flush_rewrite_rules':
				flush_rewrite_rules( false );
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'Rewrite rules were flushed successfully.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'import_starter_cpts':
				$this->cpt_manager->seed_default_definitions();
				MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'Starter content types were imported. Projects and Services are now available to edit, disable, or delete.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'import_starter_taxonomies':
				$this->cpt_manager->seed_default_definitions();
				$this->taxonomy_manager->seed_default_definitions();
				MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'Starter taxonomies were imported, and the related Projects and Services content types were ensured so those taxonomies have somewhere to appear.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'reset_cpts':
				$this->cpt_manager->seed_default_definitions( true );
				MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'Content type settings were replaced with the starter Projects and Services configuration.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'reset_taxonomies':
				$this->cpt_manager->seed_default_definitions();
				$this->taxonomy_manager->seed_default_definitions( true );
				MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'Taxonomy settings were replaced with the starter Project and Service taxonomies, and the related Projects and Services content types were ensured.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'reset_whatsapp':
				update_option( MNVRZ_CTW_WHATSAPP_OPTION, MNVRZ_CTW_WhatsApp::get_default_settings() );
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'WhatsApp button settings were reset to their defaults.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			case 'discard_pending_import':
				delete_option( MNVRZ_CTW_PENDING_IMPORT_OPTION );
				$notices[] = array(
					'type'    => 'success',
					'message' => esc_html__( 'The pending import review was cleared.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;

			default:
				$notices[] = array(
					'type'    => 'error',
					'message' => esc_html__( 'The requested tool action was not recognized.', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				break;
		}

		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'tools' ) );
		exit;
	}

	/**
	 * Exports plugin settings as JSON.
	 *
	 * @return void
	 */
	public function handle_export_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		check_admin_referer( 'mnvrz_ctw_export_settings', 'mnvrz_ctw_nonce' );

		$payload = array(
			'plugin'      => 'mnvrz-content-types-whatsapp',
			'version'     => MNVRZ_CTW_VERSION,
			'exported_at' => gmdate( 'c' ),
			'cpts'        => MNVRZ_CTW_CPT_Manager::get_cpt_definitions(),
			'taxonomies'  => MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions(),
			'whatsapp'    => MNVRZ_CTW_WhatsApp::get_settings(),
			'permalinks'   => MNVRZ_CTW_Permalinks::get_settings(),
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=' . get_option( 'blog_charset' ) );
		header( 'Content-Disposition: attachment; filename=mnvrz-ctw-settings-' . gmdate( 'Y-m-d-His' ) . '.json' );

		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Handles import preview.
	 *
	 * @return void
	 */
	public function handle_import_preview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		check_admin_referer( 'mnvrz_ctw_import_settings_preview', 'mnvrz_ctw_nonce' );

		$json_content = '';

		if ( ! empty( $_FILES['mnvrz_ctw_import_file']['tmp_name'] ) ) {
			$tmp_name = (string) $_FILES['mnvrz_ctw_import_file']['tmp_name'];

			if ( is_uploaded_file( $tmp_name ) ) {
				$file_contents = file_get_contents( $tmp_name );
				$json_content  = is_string( $file_contents ) ? $file_contents : '';
			}
		}

		if ( '' === $json_content && isset( $_POST['mnvrz_ctw_import_json'] ) ) {
			$json_content = (string) wp_unslash( $_POST['mnvrz_ctw_import_json'] );
		}

		$notices = array();

		if ( '' === trim( $json_content ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'Paste JSON or choose a JSON file before starting the import review.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
			$this->store_admin_notices( $notices );
			wp_safe_redirect( $this->get_admin_url( 'tools' ) );
			exit;
		}

		$payload = json_decode( $json_content, true );

		if ( ! is_array( $payload ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'The import file could not be decoded as valid JSON.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
			$this->store_admin_notices( $notices );
			wp_safe_redirect( $this->get_admin_url( 'tools' ) );
			exit;
		}

		update_option( MNVRZ_CTW_PENDING_IMPORT_OPTION, $payload, false );

		$notices[] = array(
			'type'    => 'success',
			'message' => esc_html__( 'Import review is ready. Please confirm the summary before applying these settings.', MNVRZ_CTW_TEXT_DOMAIN ),
		);
		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'tools' ) );
		exit;
	}

	/**
	 * Applies a reviewed JSON import.
	 *
	 * @return void
	 */
	public function handle_import_apply() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', MNVRZ_CTW_TEXT_DOMAIN ) );
		}

		check_admin_referer( 'mnvrz_ctw_import_settings_apply', 'mnvrz_ctw_nonce' );

		$payload = get_option( MNVRZ_CTW_PENDING_IMPORT_OPTION, array() );
		$notices = array();

		if ( ! is_array( $payload ) || empty( $payload ) ) {
			$notices[] = array(
				'type'    => 'error',
				'message' => esc_html__( 'There is no pending import to apply.', MNVRZ_CTW_TEXT_DOMAIN ),
			);
			$this->store_admin_notices( $notices );
			wp_safe_redirect( $this->get_admin_url( 'tools' ) );
			exit;
		}

		$has_rewrite_changes = false;

		if ( isset( $payload['cpts'] ) && is_array( $payload['cpts'] ) ) {
			$cpt_result = $this->cpt_manager->sanitize_imported_definitions( $payload['cpts'] );
			$notices    = array_merge( $notices, $cpt_result['messages'] );

			if ( $this->has_error_notice( $cpt_result['messages'] ) ) {
				$this->store_admin_notices( $notices );
				wp_safe_redirect( $this->get_admin_url( 'tools' ) );
				exit;
			}

			update_option( MNVRZ_CTW_CPT_OPTION, $cpt_result['definitions'] );
			$has_rewrite_changes = true;
		}

		if ( isset( $payload['taxonomies'] ) && is_array( $payload['taxonomies'] ) ) {
			$taxonomy_result = $this->taxonomy_manager->sanitize_imported_definitions( $payload['taxonomies'] );
			$notices         = array_merge( $notices, $taxonomy_result['messages'] );

			if ( $this->has_error_notice( $taxonomy_result['messages'] ) ) {
				$this->store_admin_notices( $notices );
				wp_safe_redirect( $this->get_admin_url( 'tools' ) );
				exit;
			}

			update_option( MNVRZ_CTW_TAXONOMY_OPTION, $taxonomy_result['definitions'] );
			$has_rewrite_changes = true;
		}

		if ( isset( $payload['whatsapp'] ) && is_array( $payload['whatsapp'] ) ) {
			update_option( MNVRZ_CTW_WHATSAPP_OPTION, $this->whatsapp->sanitize_settings( $payload['whatsapp'] ) );
		}

		if ( isset( $payload['permalinks'] ) && is_array( $payload['permalinks'] ) ) {
			update_option( MNVRZ_CTW_PERMALINK_OPTION, $this->permalinks->sanitize_settings( $payload['permalinks'] ) );
		}

		if ( $has_rewrite_changes ) {
			MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
		}

		delete_option( MNVRZ_CTW_PENDING_IMPORT_OPTION );

		$notices[] = array(
			'type'    => 'success',
			'message' => esc_html__( 'The reviewed settings were imported successfully.', MNVRZ_CTW_TEXT_DOMAIN ),
		);
		$this->store_admin_notices( $notices );
		wp_safe_redirect( $this->get_admin_url( 'tools' ) );
		exit;
	}

	/**
	 * Renders the plugin admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current_tab = $this->get_current_tab();
		?>
		<div class="wrap mnvrz-ctw-admin-wrap mnvrz-ctw-admin">
			<h1><?php esc_html_e( 'MNVRZ Content Types & WhatsApp Settings', MNVRZ_CTW_TEXT_DOMAIN ); ?></h1>
			<p><?php esc_html_e( 'Create content types and taxonomies in plain language, keep Elementor compatibility turned on, and style your WhatsApp button without touching code. Starter content types are optional and can be imported only when you want them.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>

			<?php $this->render_tabs( $current_tab ); ?>
			<?php settings_errors(); ?>
			<?php $this->render_stored_admin_notices(); ?>

			<?php if ( 'cpts' === $current_tab ) : ?>
				<?php $this->render_custom_post_types_tab(); ?>
			<?php elseif ( 'taxonomies' === $current_tab ) : ?>
				<?php $this->render_taxonomies_tab(); ?>
			<?php elseif ( 'whatsapp' === $current_tab ) : ?>
				<?php $this->render_whatsapp_tab(); ?>
			<?php else : ?>
				<?php $this->render_tools_tab(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders the admin tabs.
	 *
	 * @param string $current_tab Current tab.
	 * @return void
	 */
	private function render_tabs( $current_tab ) {
		$tabs = array(
			'cpts'       => esc_html__( 'Custom Post Types', MNVRZ_CTW_TEXT_DOMAIN ),
			'taxonomies' => esc_html__( 'Taxonomies', MNVRZ_CTW_TEXT_DOMAIN ),
			'whatsapp'   => esc_html__( 'WhatsApp Button', MNVRZ_CTW_TEXT_DOMAIN ),
			'tools'      => esc_html__( 'Settings / Tools', MNVRZ_CTW_TEXT_DOMAIN ),
		);
		?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
				<a class="nav-tab <?php echo ( $current_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $this->get_admin_url( $tab_key ) ); ?>">
					<?php echo esc_html( $tab_label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Renders the CPT tab.
	 *
	 * @return void
	 */
	private function render_custom_post_types_tab() {
		$form_state     = $this->consume_form_state( 'cpts' );
		$definitions    = isset( $form_state['definitions'] ) && is_array( $form_state['definitions'] ) ? $form_state['definitions'] : MNVRZ_CTW_CPT_Manager::get_cpt_definitions();
		$field_errors   = isset( $form_state['field_errors'] ) && is_array( $form_state['field_errors'] ) ? $form_state['field_errors'] : array();
		$is_form_state  = ! empty( $form_state['definitions'] );
		$next_index     = 0;
		?>
		<div class="mnvrz-ctw-panel">
			<div class="mnvrz-ctw-panel__header">
				<div>
					<h2><?php esc_html_e( 'Content Type Builder', MNVRZ_CTW_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Beginner mode shows the settings most site owners use every day. Advanced mode reveals the technical fields that affect visibility and menu behavior.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				</div>
				<div class="mnvrz-ctw-mode-switch" role="group" aria-label="<?php esc_attr_e( 'Display mode', MNVRZ_CTW_TEXT_DOMAIN ); ?>">
					<button type="button" class="button button-primary" data-mnvrz-ctw-mode="beginner"><?php esc_html_e( 'Beginner mode', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
					<button type="button" class="button" data-mnvrz-ctw-mode="advanced"><?php esc_html_e( 'Advanced mode', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mnvrz_ctw_save_cpts" />
				<?php wp_nonce_field( 'mnvrz_ctw_save_cpts', 'mnvrz_ctw_cpts_nonce' ); ?>

				<div class="mnvrz-ctw-cpt-list" data-mnvrz-ctw-cpt-list>
					<?php foreach ( $definitions as $definition ) : ?>
						<?php
						$this->render_cpt_card( $definition, $next_index, isset( $field_errors[ $next_index ] ) ? $field_errors[ $next_index ] : array() );
						$next_index++;
						?>
					<?php endforeach; ?>
				</div>

				<?php if ( empty( $definitions ) ) : ?>
					<p><?php esc_html_e( 'No content types have been added yet. Create one here or import the starter Projects and Services set from Settings / Tools.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				<?php endif; ?>

				<p>
					<button type="button" class="button button-secondary" data-mnvrz-ctw-add-cpt><?php esc_html_e( 'Add Custom Post Type', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
				</p>

				<?php submit_button( esc_html__( 'Save Custom Post Types', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
			</form>
		</div>

		<script type="text/html" id="tmpl-mnvrz-ctw-cpt-card">
			<?php $this->render_cpt_card( MNVRZ_CTW_CPT_Manager::get_definition_template(), '__INDEX__', array(), true ); ?>
		</script>
		<datalist id="mnvrz-ctw-dashicons-list">
			<?php foreach ( MNVRZ_CTW_CPT_Manager::get_dashicon_suggestions() as $dashicon ) : ?>
				<option value="<?php echo esc_attr( $dashicon ); ?>"></option>
			<?php endforeach; ?>
		</datalist>
		<?php
	}

	/**
	 * Renders a CPT card.
	 *
	 * @param array<string, mixed> $definition Definition data.
	 * @param int|string           $index Row index.
	 * @param array<string, mixed> $errors Field errors.
	 * @param bool                 $is_template Whether this is the JS template.
	 * @return void
	 */
	private function render_cpt_card( $definition, $index, $errors = array(), $is_template = false ) {
		$is_existing_custom = ! empty( $definition['key'] ) && ! $is_template;
		$title              = ! empty( $definition['plural_label'] ) ? $definition['plural_label'] : esc_html__( 'New Custom Post Type', MNVRZ_CTW_TEXT_DOMAIN );
		?>
		<div class="mnvrz-ctw-card">
			<div class="mnvrz-ctw-card__header">
				<div>
					<h3><?php echo esc_html( $title ); ?></h3>
					<p><?php echo esc_html( $is_existing_custom ? __( 'Saved content type', MNVRZ_CTW_TEXT_DOMAIN ) : __( 'Custom content type', MNVRZ_CTW_TEXT_DOMAIN ) ); ?></p>
				</div>
				<div class="mnvrz-ctw-card__status">
					<span class="mnvrz-ctw-badge <?php echo ! empty( $definition['enabled'] ) ? 'is-active' : 'is-muted'; ?>">
						<?php echo ! empty( $definition['enabled'] ) ? esc_html__( 'Enabled', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Disabled', MNVRZ_CTW_TEXT_DOMAIN ); ?>
					</span>
					<?php if ( ! $is_existing_custom ) : ?>
						<button type="button" class="button-link-delete" data-mnvrz-ctw-remove-card><?php esc_html_e( 'Remove', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
					<?php endif; ?>
				</div>
			</div>

			<input type="hidden" name="definitions[<?php echo esc_attr( $index ); ?>][existing_key]" value="<?php echo esc_attr( isset( $definition['existing_key'] ) ? $definition['existing_key'] : $definition['key'] ); ?>" />

			<div class="mnvrz-ctw-grid">
				<?php $this->render_cpt_text_field( $index, 'singular_label', $definition, $errors, esc_html__( 'Singular name', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Example: Project, Service, Testimonial.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_cpt_text_field( $index, 'plural_label', $definition, $errors, esc_html__( 'Plural name', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Example: Projects, Services, Testimonials.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_cpt_text_field( $index, 'slug', $definition, $errors, esc_html__( 'URL slug', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'This becomes part of the URL. Use short lowercase words, like projects or case-studies.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_cpt_dashicon_field( $index, $definition, $errors ); ?>
			</div>

			<div class="mnvrz-ctw-check-grid">
				<?php $this->render_cpt_checkbox( $index, 'enabled', $definition, esc_html__( 'Enable this content type', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_cpt_checkbox( $index, 'has_archive', $definition, esc_html__( 'Enable archive page', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_cpt_checkbox( $index, 'show_in_rest', $definition, esc_html__( 'Enable Elementor compatibility', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Keep this enabled for Elementor, the block editor, and modern plugins.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
			</div>

			<div class="mnvrz-ctw-field">
				<span class="mnvrz-ctw-field-label"><?php esc_html_e( 'Supported features', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
				<p class="description"><?php esc_html_e( 'Choose the editing tools you want available, such as featured images, excerpts, and custom fields.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				<div class="mnvrz-ctw-check-grid">
					<?php foreach ( MNVRZ_CTW_CPT_Manager::get_supported_features() as $feature ) : ?>
						<label>
							<input type="checkbox" name="definitions[<?php echo esc_attr( $index ); ?>][supports][]" value="<?php echo esc_attr( $feature ); ?>" <?php checked( in_array( $feature, $definition['supports'], true ) ); ?> />
							<?php echo esc_html( $feature ); ?>
						</label>
					<?php endforeach; ?>
				</div>
				<?php $this->render_field_error( $errors, 'supports' ); ?>
			</div>

			<div class="mnvrz-ctw-advanced" data-mnvrz-ctw-advanced>
				<div class="mnvrz-ctw-grid">
					<?php $this->render_cpt_text_field( $index, 'key', $definition, $errors, esc_html__( 'Post type key', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Used internally by WordPress. Use lowercase letters, numbers, and underscores only.', MNVRZ_CTW_TEXT_DOMAIN ), $is_existing_custom ); ?>
					<?php $this->render_cpt_number_field( $index, 'menu_position', $definition, esc_html__( 'Menu position', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Optional. Lower numbers appear higher in the admin menu.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				</div>
				<div class="mnvrz-ctw-check-grid">
					<?php $this->render_cpt_checkbox( $index, 'public', $definition, esc_html__( 'Public visibility', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Disable this only when the content type should stay inside wp-admin.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_cpt_checkbox( $index, 'delete', $definition, esc_html__( 'Delete this definition', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'This removes only the plugin setting. It does not delete posts.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the taxonomies tab.
	 *
	 * @return void
	 */
	private function render_taxonomies_tab() {
		$definitions  = MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions();
		$form_state   = $this->consume_form_state( 'taxonomies' );
		$editor_mode  = isset( $_GET['editor'] ) ? sanitize_key( wp_unslash( $_GET['editor'] ) ) : '';
		$editing_key  = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';

		if ( ! empty( $form_state ) ) {
			$editor_mode = isset( $form_state['editor_mode'] ) ? $form_state['editor_mode'] : 'new';
			$editing_key = isset( $form_state['editing_key'] ) ? $form_state['editing_key'] : '';
		}
		?>
		<div class="mnvrz-ctw-panel">
			<div class="mnvrz-ctw-panel__header">
				<div>
					<h2><?php esc_html_e( 'Taxonomy Manager', MNVRZ_CTW_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Use taxonomies to group content with friendly labels like Categories, Locations, Industries, Skills, or Project Types.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				</div>
				<a class="button button-secondary" href="<?php echo esc_url( $this->get_admin_url( 'taxonomies', array( 'editor' => 'new' ) ) ); ?>"><?php esc_html_e( 'Add New Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ); ?></a>
			</div>

			<?php $this->render_taxonomy_table( $definitions ); ?>

			<?php if ( empty( $definitions ) ) : ?>
				<p><?php esc_html_e( 'No taxonomies have been added yet. Create one here or import the starter taxonomies from Settings / Tools.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
			<?php endif; ?>

			<?php if ( 'new' === $editor_mode || 'edit' === $editor_mode || ! empty( $form_state ) ) : ?>
				<?php $this->render_taxonomy_editor( $definitions, $editor_mode, $editing_key, $form_state ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders the taxonomy table.
	 *
	 * @param array<string, array<string, mixed>> $definitions Taxonomy definitions.
	 * @return void
	 */
	private function render_taxonomy_table( $definitions ) {
		$post_type_labels = MNVRZ_CTW_CPT_Manager::get_managed_post_type_choices();
		?>
		<table class="widefat striped mnvrz-ctw-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'Status', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'Assigned content types', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'Type', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'Slug', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'REST API', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
					<th><?php esc_html_e( 'Actions', MNVRZ_CTW_TEXT_DOMAIN ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $definitions as $taxonomy_key => $definition ) : ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $definition['plural_label'] ); ?></strong>
							<div class="mnvrz-ctw-table-meta">
								<code><?php echo esc_html( $taxonomy_key ); ?></code>
								<span class="mnvrz-ctw-badge is-muted">
									<?php echo esc_html__( 'Saved', MNVRZ_CTW_TEXT_DOMAIN ); ?>
								</span>
							</div>
						</td>
						<td><?php echo ! empty( $definition['enabled'] ) ? esc_html__( 'Enabled', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Disabled', MNVRZ_CTW_TEXT_DOMAIN ); ?></td>
						<td>
							<?php
							$labels = array();
							foreach ( $definition['object_types'] as $object_type ) {
								if ( isset( $post_type_labels[ $object_type ] ) ) {
									$labels[] = $post_type_labels[ $object_type ];
								}
							}
							echo esc_html( implode( ', ', $labels ) );
							?>
						</td>
						<td><?php echo ! empty( $definition['hierarchical'] ) ? esc_html__( 'Category-style', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Tag-style', MNVRZ_CTW_TEXT_DOMAIN ); ?></td>
						<td><code><?php echo esc_html( $definition['slug'] ); ?></code></td>
						<td><?php echo ! empty( $definition['show_in_rest'] ) ? esc_html__( 'Enabled', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Disabled', MNVRZ_CTW_TEXT_DOMAIN ); ?></td>
						<td>
							<div class="mnvrz-ctw-table-actions">
								<a class="button button-small" href="<?php echo esc_url( $this->get_admin_url( 'taxonomies', array( 'editor' => 'edit', 'taxonomy' => $taxonomy_key ) ) ); ?>"><?php esc_html_e( 'Edit', MNVRZ_CTW_TEXT_DOMAIN ); ?></a>

								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="mnvrz_ctw_toggle_taxonomy" />
									<input type="hidden" name="taxonomy_key" value="<?php echo esc_attr( $taxonomy_key ); ?>" />
									<input type="hidden" name="enable" value="<?php echo esc_attr( ! empty( $definition['enabled'] ) ? '0' : '1' ); ?>" />
									<?php wp_nonce_field( 'mnvrz_ctw_toggle_taxonomy_' . $taxonomy_key, 'mnvrz_ctw_nonce' ); ?>
									<button type="submit" class="button button-small"><?php echo ! empty( $definition['enabled'] ) ? esc_html__( 'Disable', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Enable', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
								</form>

								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="mnvrz_ctw_delete_taxonomy" />
									<input type="hidden" name="taxonomy_key" value="<?php echo esc_attr( $taxonomy_key ); ?>" />
									<?php wp_nonce_field( 'mnvrz_ctw_delete_taxonomy_' . $taxonomy_key, 'mnvrz_ctw_nonce' ); ?>
									<button type="submit" class="button button-small" data-mnvrz-ctw-confirm="<?php echo esc_attr__( 'Delete this taxonomy definition? Posts and media stay untouched, but the taxonomy settings will be removed.', MNVRZ_CTW_TEXT_DOMAIN ); ?>"><?php esc_html_e( 'Delete', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
								</form>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Renders the taxonomy editor form.
	 *
	 * @param array<string, array<string, mixed>> $definitions Saved definitions.
	 * @param string                              $editor_mode Current editor mode.
	 * @param string                              $editing_key Current taxonomy key.
	 * @param array<string, mixed>                $form_state Form state.
	 * @return void
	 */
	private function render_taxonomy_editor( $definitions, $editor_mode, $editing_key, $form_state ) {
		$field_errors = isset( $form_state['field_errors'] ) && is_array( $form_state['field_errors'] ) ? $form_state['field_errors'] : array();

		if ( isset( $form_state['definition'] ) && is_array( $form_state['definition'] ) ) {
			$definition = wp_parse_args( $form_state['definition'], MNVRZ_CTW_Taxonomy_Manager::get_definition_template() );
		} elseif ( 'edit' === $editor_mode && isset( $definitions[ $editing_key ] ) ) {
			$definition                = $definitions[ $editing_key ];
			$definition['existing_key'] = $editing_key;
		} else {
			$definition = MNVRZ_CTW_Taxonomy_Manager::get_definition_template();
		}

		$is_existing_custom = ! empty( $definition['existing_key'] );
		$post_type_choices  = MNVRZ_CTW_CPT_Manager::get_managed_post_type_choices();
		?>
		<div class="mnvrz-ctw-editor">
			<div class="mnvrz-ctw-editor__header">
				<h3><?php echo 'edit' === $editor_mode ? esc_html__( 'Edit Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Add New Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
				<p><?php esc_html_e( 'Choose a preset for a fast start, or fill in the fields manually. Keep REST enabled so Elementor and modern editors can access the taxonomy.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
			</div>

			<div class="mnvrz-ctw-preset-row" data-mnvrz-ctw-taxonomy-presets>
				<?php
				$preset_labels = array(
					'category'     => esc_html__( 'Category-style', MNVRZ_CTW_TEXT_DOMAIN ),
					'tag'          => esc_html__( 'Tag-style', MNVRZ_CTW_TEXT_DOMAIN ),
					'location'     => esc_html__( 'Location', MNVRZ_CTW_TEXT_DOMAIN ),
					'industry'     => esc_html__( 'Industry', MNVRZ_CTW_TEXT_DOMAIN ),
					'skill'        => esc_html__( 'Skill', MNVRZ_CTW_TEXT_DOMAIN ),
					'service_type' => esc_html__( 'Service Type', MNVRZ_CTW_TEXT_DOMAIN ),
					'project_type' => esc_html__( 'Project Type', MNVRZ_CTW_TEXT_DOMAIN ),
				);
				foreach ( $preset_labels as $preset_key => $preset_label ) :
					?>
					<button type="button" class="button button-secondary" data-mnvrz-ctw-taxonomy-preset="<?php echo esc_attr( $preset_key ); ?>"><?php echo esc_html( $preset_label ); ?></button>
				<?php endforeach; ?>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mnvrz_ctw_save_taxonomy" />
				<?php wp_nonce_field( 'mnvrz_ctw_save_taxonomy', 'mnvrz_ctw_taxonomy_nonce' ); ?>
				<input type="hidden" name="taxonomy_definition[existing_key]" value="<?php echo esc_attr( isset( $definition['existing_key'] ) ? $definition['existing_key'] : $definition['key'] ); ?>" />

				<div class="mnvrz-ctw-grid">
					<?php $this->render_taxonomy_text_field( 'key', $definition, $field_errors, esc_html__( 'Taxonomy key', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Used internally by WordPress. Use lowercase letters, numbers, and underscores only.', MNVRZ_CTW_TEXT_DOMAIN ), $is_existing_custom ); ?>
					<?php $this->render_taxonomy_text_field( 'singular_label', $definition, $field_errors, esc_html__( 'Single name', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Example: Project Category, Location, Industry.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_text_field( 'plural_label', $definition, $field_errors, esc_html__( 'Name shown in the admin menu', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Example: Project Categories, Locations, Industries.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_text_field( 'slug', $definition, $field_errors, esc_html__( 'URL slug', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'This becomes part of the URL. Use short lowercase words, like project-category.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				</div>

				<div class="mnvrz-ctw-field">
					<label for="mnvrz-ctw-taxonomy-description"><?php esc_html_e( 'Description', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
					<textarea id="mnvrz-ctw-taxonomy-description" name="taxonomy_definition[description]" rows="3"><?php echo esc_textarea( $definition['description'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Optional. This helps your team understand when to use the taxonomy.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				</div>

				<div class="mnvrz-ctw-field">
					<span class="mnvrz-ctw-field-label"><?php esc_html_e( 'Type', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
					<p class="description"><?php esc_html_e( 'Category-style taxonomies are grouped like folders. Tag-style taxonomies work like keywords.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
					<div class="mnvrz-ctw-choice-row">
						<label class="mnvrz-ctw-choice">
							<input type="radio" name="taxonomy_definition[hierarchical]" value="1" <?php checked( ! empty( $definition['hierarchical'] ) ); ?> />
							<span><?php esc_html_e( 'Category-style', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
						</label>
						<label class="mnvrz-ctw-choice">
							<input type="radio" name="taxonomy_definition[hierarchical]" value="0" <?php checked( empty( $definition['hierarchical'] ) ); ?> />
							<span><?php esc_html_e( 'Tag-style', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
						</label>
					</div>
				</div>

				<div class="mnvrz-ctw-field">
					<span class="mnvrz-ctw-field-label"><?php esc_html_e( 'Which content types should use this taxonomy?', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
					<p class="description"><?php esc_html_e( 'Choose where this taxonomy should appear, such as Projects or Services.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
					<div class="mnvrz-ctw-check-grid">
						<?php foreach ( $post_type_choices as $post_type_key => $label ) : ?>
							<label>
								<input type="checkbox" name="taxonomy_definition[object_types][]" value="<?php echo esc_attr( $post_type_key ); ?>" <?php checked( in_array( $post_type_key, $definition['object_types'], true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<?php $this->render_field_error( $field_errors, 'object_types' ); ?>
				</div>

				<div class="mnvrz-ctw-check-grid">
					<?php $this->render_taxonomy_checkbox( 'enabled', $definition, esc_html__( 'Enable this taxonomy', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'show_in_rest', $definition, esc_html__( 'Show this taxonomy in Elementor and REST API?', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Keep this enabled for Elementor, the block editor, and modern plugins.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'show_admin_column', $definition, esc_html__( 'Show as a column in the admin list table?', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'public', $definition, esc_html__( 'Public visibility', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'show_ui', $definition, esc_html__( 'Show this taxonomy in wp-admin', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'show_in_nav_menus', $definition, esc_html__( 'Allow this taxonomy in navigation menus', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'rewrite', $definition, esc_html__( 'Enable pretty URLs for this taxonomy', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
					<?php $this->render_taxonomy_checkbox( 'sort', $definition, esc_html__( 'Enable manual sorting support', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				</div>

				<?php submit_button( 'edit' === $editor_mode ? esc_html__( 'Save Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ) : esc_html__( 'Create Taxonomy', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders the WhatsApp tab.
	 *
	 * @return void
	 */
	private function render_whatsapp_tab() {
		$settings         = MNVRZ_CTW_WhatsApp::get_settings();
		$post_type_labels = $this->get_post_type_labels();
		$palette          = $this->get_color_palette();
		?>
		<div class="mnvrz-ctw-panel">
			<div class="mnvrz-ctw-panel__header">
				<div>
					<h2><?php esc_html_e( 'WhatsApp Button Designer', MNVRZ_CTW_TEXT_DOMAIN ); ?></h2>
					<p><?php esc_html_e( 'Preview the button live while you change the text, colors, position, and visibility rules.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				</div>
			</div>

			<div class="mnvrz-ctw-preview-layout">
				<div class="mnvrz-ctw-preview-card">
					<h3><?php esc_html_e( 'Live Preview', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
					<div class="mnvrz-ctw-preview-canvas" data-mnvrz-ctw-preview-canvas>
						<div
							class="mnvrz-ctw-preview-button mnvrz-ctw-style-<?php echo esc_attr( str_replace( '_', '-', $settings['button_style'] ) ); ?> mnvrz-ctw-preview-pos-<?php echo esc_attr( str_replace( '_', '-', $settings['position'] ) ); ?>"
							data-mnvrz-ctw-preview
							style="--mnvrz-ctw-preview-bg: <?php echo esc_attr( $settings['background_color'] ); ?>; --mnvrz-ctw-preview-text: <?php echo esc_attr( $settings['text_color'] ); ?>; --mnvrz-ctw-preview-icon: <?php echo esc_attr( $settings['icon_color'] ); ?>; --mnvrz-ctw-preview-radius: <?php echo esc_attr( (string) absint( $settings['border_radius'] ) ); ?>px; --mnvrz-ctw-preview-size: <?php echo esc_attr( (string) absint( $settings['button_size'] ) ); ?>px; --mnvrz-ctw-preview-font-size: <?php echo esc_attr( (string) absint( $settings['font_size'] ) ); ?>px;"
						>
							<span class="mnvrz-ctw-preview-button__icon" data-mnvrz-ctw-preview-icon <?php echo '1' === $settings['show_icon'] ? '' : 'hidden'; ?>>
								<svg viewBox="0 0 24 24" aria-hidden="true">
									<path d="M20.52 3.48A11.9 11.9 0 0 0 12.05 0C5.47 0 .12 5.35.12 11.93c0 2.1.55 4.16 1.59 5.98L0 24l6.25-1.64a11.9 11.9 0 0 0 5.8 1.49h.01c6.58 0 11.93-5.35 11.93-11.93 0-3.18-1.24-6.17-3.47-8.44Z" />
								</svg>
							</span>
							<span class="mnvrz-ctw-preview-button__label" data-mnvrz-ctw-preview-label><?php echo esc_html( $settings['label'] ); ?></span>
							<span class="mnvrz-ctw-preview-button__message" data-mnvrz-ctw-preview-message><?php echo esc_html( $settings['message'] ); ?></span>
						</div>
					</div>
				</div>

				<form method="post" action="options.php" class="mnvrz-ctw-whatsapp-form">
					<?php settings_fields( self::WHATSAPP_SETTINGS_GROUP ); ?>

					<div class="mnvrz-ctw-fieldset">
						<h3><?php esc_html_e( 'Basic Settings', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
						<div class="mnvrz-ctw-grid">
							<?php $this->render_whatsapp_checkbox( 'enabled', $settings, esc_html__( 'Enable button', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_text_field( 'phone', $settings, esc_html__( 'WhatsApp phone number', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Use your country code without + or spaces. Example: 15551234567.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_text_field( 'label', $settings, esc_html__( 'Button label text', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'This text appears on the floating button.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
						<div class="mnvrz-ctw-field">
							<label for="mnvrz-ctw-message"><?php esc_html_e( 'Prefilled message', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
							<textarea id="mnvrz-ctw-message" class="large-text" rows="4" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[message]"><?php echo esc_textarea( $settings['message'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'This message appears automatically when visitors open WhatsApp.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
						</div>
						<div class="mnvrz-ctw-check-grid">
							<?php $this->render_whatsapp_checkbox( 'show_icon', $settings, esc_html__( 'Show icon', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_checkbox( 'open_in_new_tab', $settings, esc_html__( 'Open in new tab', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_checkbox( 'show_desktop', $settings, esc_html__( 'Show on desktop', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_checkbox( 'show_mobile', $settings, esc_html__( 'Show on mobile', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
					</div>

					<div class="mnvrz-ctw-fieldset">
						<h3><?php esc_html_e( 'Position', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
						<div class="mnvrz-ctw-picker-grid">
							<?php
							$positions = array(
								'bottom_right' => esc_html__( 'Bottom right', MNVRZ_CTW_TEXT_DOMAIN ),
								'bottom_left'  => esc_html__( 'Bottom left', MNVRZ_CTW_TEXT_DOMAIN ),
								'top_right'    => esc_html__( 'Top right', MNVRZ_CTW_TEXT_DOMAIN ),
								'top_left'     => esc_html__( 'Top left', MNVRZ_CTW_TEXT_DOMAIN ),
							);
							foreach ( $positions as $value => $label ) :
								?>
								<label class="mnvrz-ctw-picker-card">
									<input type="radio" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[position]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $settings['position'], $value ); ?> />
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="mnvrz-ctw-grid">
							<?php $this->render_whatsapp_number_field( 'offset_top', $settings, esc_html__( 'Top offset (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_number_field( 'offset_right', $settings, esc_html__( 'Right offset (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_number_field( 'offset_bottom', $settings, esc_html__( 'Bottom offset (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_number_field( 'offset_left', $settings, esc_html__( 'Left offset (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
					</div>

					<div class="mnvrz-ctw-fieldset">
						<h3><?php esc_html_e( 'Button Style', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
						<div class="mnvrz-ctw-picker-grid">
							<?php
							$styles = array(
								'icon_only' => esc_html__( 'Icon only', MNVRZ_CTW_TEXT_DOMAIN ),
								'text_only' => esc_html__( 'Text only', MNVRZ_CTW_TEXT_DOMAIN ),
								'icon_text' => esc_html__( 'Icon and text', MNVRZ_CTW_TEXT_DOMAIN ),
							);
							foreach ( $styles as $value => $label ) :
								?>
								<label class="mnvrz-ctw-picker-card">
									<input type="radio" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[button_style]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $settings['button_style'], $value ); ?> />
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="mnvrz-ctw-grid">
							<?php $this->render_whatsapp_number_field( 'border_radius', $settings, esc_html__( 'Border radius (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_number_field( 'button_size', $settings, esc_html__( 'Button size (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_number_field( 'font_size', $settings, esc_html__( 'Font size (px)', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
						<div class="mnvrz-ctw-check-grid">
							<?php $this->render_whatsapp_checkbox( 'box_shadow', $settings, esc_html__( 'Show box shadow', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_checkbox( 'animation', $settings, esc_html__( 'Enable animation', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
					</div>

					<div class="mnvrz-ctw-fieldset">
						<h3><?php esc_html_e( 'Colors', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
						<div class="mnvrz-ctw-grid">
							<?php $this->render_whatsapp_color_field( 'background_color', $settings, esc_html__( 'Background color', MNVRZ_CTW_TEXT_DOMAIN ), $palette ); ?>
							<?php $this->render_whatsapp_color_field( 'text_color', $settings, esc_html__( 'Text color', MNVRZ_CTW_TEXT_DOMAIN ), $palette ); ?>
							<?php $this->render_whatsapp_color_field( 'icon_color', $settings, esc_html__( 'Icon color', MNVRZ_CTW_TEXT_DOMAIN ), $palette ); ?>
						</div>
					</div>

					<div class="mnvrz-ctw-fieldset">
						<h3><?php esc_html_e( 'Display Rules', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
						<div class="mnvrz-ctw-grid">
							<div class="mnvrz-ctw-field">
								<label for="mnvrz-ctw-display-mode"><?php esc_html_e( 'Where should the button appear?', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
								<select id="mnvrz-ctw-display-mode" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[display_mode]">
									<option value="sitewide" <?php selected( $settings['display_mode'], 'sitewide' ); ?>><?php esc_html_e( 'Show site-wide', MNVRZ_CTW_TEXT_DOMAIN ); ?></option>
									<option value="hide_selected_post_types" <?php selected( $settings['display_mode'], 'hide_selected_post_types' ); ?>><?php esc_html_e( 'Hide on selected post types', MNVRZ_CTW_TEXT_DOMAIN ); ?></option>
									<option value="only_selected_post_types" <?php selected( $settings['display_mode'], 'only_selected_post_types' ); ?>><?php esc_html_e( 'Show only on selected post types', MNVRZ_CTW_TEXT_DOMAIN ); ?></option>
								</select>
							</div>

							<div class="mnvrz-ctw-field">
								<label for="mnvrz-ctw-hide-post-types"><?php esc_html_e( 'Hide on content types', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
								<select id="mnvrz-ctw-hide-post-types" multiple="multiple" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[hide_post_types][]">
									<?php foreach ( $post_type_labels as $post_type => $label ) : ?>
										<option value="<?php echo esc_attr( $post_type ); ?>" <?php selected( in_array( $post_type, $settings['hide_post_types'], true ) ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mnvrz-ctw-field">
								<label for="mnvrz-ctw-show-post-types"><?php esc_html_e( 'Show only on content types', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
								<select id="mnvrz-ctw-show-post-types" multiple="multiple" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[show_post_types][]">
									<?php foreach ( $post_type_labels as $post_type => $label ) : ?>
										<option value="<?php echo esc_attr( $post_type ); ?>" <?php selected( in_array( $post_type, $settings['show_post_types'], true ) ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<?php $this->render_whatsapp_text_field( 'hide_ids', array( 'hide_ids' => implode( ', ', $settings['hide_ids'] ) ), esc_html__( 'Hide on page or post IDs', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Enter comma-separated IDs such as 12, 44, 109.', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
							<?php $this->render_whatsapp_checkbox( 'hide_logged_in_users', $settings, esc_html__( 'Hide for logged-in users', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
						</div>
					</div>

					<?php submit_button( esc_html__( 'Save WhatsApp Settings', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the tools tab.
	 *
	 * @return void
	 */
	private function render_tools_tab() {
		$pending_import = get_option( MNVRZ_CTW_PENDING_IMPORT_OPTION, array() );
		?>
		<div class="mnvrz-ctw-panel">
			<h2><?php esc_html_e( 'Settings / Tools', MNVRZ_CTW_TEXT_DOMAIN ); ?></h2>
			<p><?php esc_html_e( 'Use these tools to refresh permalinks, import the optional starter setup, or safely move plugin settings between sites.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>

			<div class="mnvrz-ctw-tools">
				<?php $this->render_tool_form( 'flush_rewrite_rules', esc_html__( 'Flush Rewrite Rules', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Refresh permalink rules after content type or taxonomy URL changes.', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Flush Rewrite Rules', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_tool_form( 'import_starter_cpts', esc_html__( 'Import Starter Content Types', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Add the optional Projects and Services starter content types without removing your other saved definitions.', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Import Starter Content Types', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Import the starter Projects and Services content types?', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_tool_form( 'import_starter_taxonomies', esc_html__( 'Import Starter Taxonomies', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Add the optional Project and Service starter taxonomies without removing your other saved definitions.', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Import Starter Taxonomies', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Import the starter Project and Service taxonomies?', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
				<?php $this->render_tool_form( 'reset_whatsapp', esc_html__( 'Reset WhatsApp Button', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Restore the default WhatsApp design and visibility settings.', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Reset WhatsApp Settings', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Reset the WhatsApp settings to the plugin defaults?', MNVRZ_CTW_TEXT_DOMAIN ) ); ?>
			</div>

			<div class="mnvrz-ctw-fieldset">
				<h3><?php esc_html_e( 'Export Settings', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
				<p><?php esc_html_e( 'Download the plugin’s content types, taxonomies, post URL settings, and WhatsApp settings as JSON.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="mnvrz_ctw_export_settings" />
					<?php wp_nonce_field( 'mnvrz_ctw_export_settings', 'mnvrz_ctw_nonce' ); ?>
					<?php submit_button( esc_html__( 'Export Settings as JSON', MNVRZ_CTW_TEXT_DOMAIN ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="mnvrz-ctw-fieldset">
				<h3><?php esc_html_e( 'Import Settings', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
				<p><?php esc_html_e( 'Upload a JSON export or paste its contents below. The plugin will show a review step before applying anything.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="mnvrz_ctw_import_settings_preview" />
					<?php wp_nonce_field( 'mnvrz_ctw_import_settings_preview', 'mnvrz_ctw_nonce' ); ?>
					<div class="mnvrz-ctw-grid">
						<div class="mnvrz-ctw-field">
							<label for="mnvrz-ctw-import-file"><?php esc_html_e( 'Import JSON file', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
							<input id="mnvrz-ctw-import-file" type="file" name="mnvrz_ctw_import_file" accept="application/json,.json" />
						</div>
						<div class="mnvrz-ctw-field">
							<label for="mnvrz-ctw-import-json"><?php esc_html_e( 'Or paste JSON', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
							<textarea id="mnvrz-ctw-import-json" name="mnvrz_ctw_import_json" rows="8"></textarea>
						</div>
					</div>
					<?php submit_button( esc_html__( 'Review Import', MNVRZ_CTW_TEXT_DOMAIN ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<?php if ( is_array( $pending_import ) && ! empty( $pending_import ) ) : ?>
				<div class="mnvrz-ctw-fieldset">
					<h3><?php esc_html_e( 'Pending Import Review', MNVRZ_CTW_TEXT_DOMAIN ); ?></h3>
					<ul class="mnvrz-ctw-review-list">
						<li><?php echo esc_html( sprintf( __( 'Custom post type definitions found: %d', MNVRZ_CTW_TEXT_DOMAIN ), isset( $pending_import['cpts'] ) && is_array( $pending_import['cpts'] ) ? count( $pending_import['cpts'] ) : 0 ) ); ?></li>
						<li><?php echo esc_html( sprintf( __( 'Taxonomy definitions found: %d', MNVRZ_CTW_TEXT_DOMAIN ), isset( $pending_import['taxonomies'] ) && is_array( $pending_import['taxonomies'] ) ? count( $pending_import['taxonomies'] ) : 0 ) ); ?></li>
						<li><?php echo esc_html( isset( $pending_import['whatsapp'] ) && is_array( $pending_import['whatsapp'] ) ? __( 'WhatsApp settings included: yes', MNVRZ_CTW_TEXT_DOMAIN ) : __( 'WhatsApp settings included: no', MNVRZ_CTW_TEXT_DOMAIN ) ); ?></li>
						<li><?php echo esc_html( isset( $pending_import['permalinks'] ) && is_array( $pending_import['permalinks'] ) ? __( 'Post URL settings included: yes', MNVRZ_CTW_TEXT_DOMAIN ) : __( 'Post URL settings included: no', MNVRZ_CTW_TEXT_DOMAIN ) ); ?></li>
					</ul>
					<div class="mnvrz-ctw-table-actions">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="mnvrz_ctw_import_settings_apply" />
							<?php wp_nonce_field( 'mnvrz_ctw_import_settings_apply', 'mnvrz_ctw_nonce' ); ?>
							<?php submit_button( esc_html__( 'Apply Reviewed Import', MNVRZ_CTW_TEXT_DOMAIN ), 'primary', 'submit', false ); ?>
						</form>
						<?php $this->render_tool_form( 'discard_pending_import', esc_html__( 'Discard Review', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Remove the pending import without changing your saved settings.', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Discard Review', MNVRZ_CTW_TEXT_DOMAIN ), esc_html__( 'Discard the pending import review?', MNVRZ_CTW_TEXT_DOMAIN ), true ); ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders a tool form card.
	 *
	 * @param string $tool_action Tool action slug.
	 * @param string $title Card title.
	 * @param string $description Card description.
	 * @param string $button_text Button label.
	 * @param string $confirm Confirmation message.
	 * @param bool   $inline Whether to render inline without a card wrapper.
	 * @return void
	 */
	private function render_tool_form( $tool_action, $title, $description, $button_text, $confirm = '', $inline = false ) {
		$wrapper_class = $inline ? 'mnvrz-ctw-tool-inline' : 'mnvrz-ctw-tool-card';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="<?php echo esc_attr( $wrapper_class ); ?>">
			<?php if ( ! $inline ) : ?>
				<h3><?php echo esc_html( $title ); ?></h3>
				<p><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<input type="hidden" name="action" value="mnvrz_ctw_tools" />
			<input type="hidden" name="mnvrz_ctw_tool_action" value="<?php echo esc_attr( $tool_action ); ?>" />
			<?php wp_nonce_field( 'mnvrz_ctw_' . $tool_action, 'mnvrz_ctw_nonce' ); ?>
			<button
				type="submit"
				class="button <?php echo in_array( $tool_action, array( 'flush_rewrite_rules', 'discard_pending_import' ), true ) ? 'button-secondary' : 'button-primary'; ?>"
				<?php if ( '' !== $confirm ) : ?>
					data-mnvrz-ctw-confirm="<?php echo esc_attr( $confirm ); ?>"
				<?php endif; ?>
			>
				<?php echo esc_html( $button_text ); ?>
			</button>
		</form>
		<?php
	}

	/**
	 * Renders a CPT text field.
	 *
	 * @param int|string           $index Row index.
	 * @param string               $field Field key.
	 * @param array<string, mixed> $definition Definition values.
	 * @param array<string, mixed> $errors Errors.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @param bool                 $readonly Whether the field is readonly.
	 * @return void
	 */
	private function render_cpt_text_field( $index, $field, $definition, $errors, $label, $description = '', $readonly = false ) {
		$value = isset( $definition[ $field ] ) ? $definition[ $field ] : '';
		?>
		<div class="mnvrz-ctw-field <?php echo isset( $errors[ $field ] ) ? 'has-error' : ''; ?>" <?php echo 'key' === $field ? 'data-mnvrz-ctw-advanced' : ''; ?>>
			<label for="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>" type="text" class="regular-text" name="definitions[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php echo $readonly ? 'readonly="readonly"' : ''; ?> />
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<?php $this->render_field_error( $errors, $field ); ?>
		</div>
		<?php
	}

	/**
	 * Renders a CPT number field.
	 *
	 * @param int|string           $index Row index.
	 * @param string               $field Field key.
	 * @param array<string, mixed> $definition Definition values.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @return void
	 */
	private function render_cpt_number_field( $index, $field, $definition, $label, $description = '' ) {
		$value = isset( $definition[ $field ] ) ? absint( $definition[ $field ] ) : 0;
		?>
		<div class="mnvrz-ctw-field" data-mnvrz-ctw-advanced>
			<label for="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>" type="number" class="small-text" name="definitions[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>" min="0" />
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders a CPT checkbox.
	 *
	 * @param int|string           $index Row index.
	 * @param string               $field Field key.
	 * @param array<string, mixed> $definition Definition values.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @return void
	 */
	private function render_cpt_checkbox( $index, $field, $definition, $label, $description = '' ) {
		?>
		<div class="mnvrz-ctw-field mnvrz-ctw-field--checkbox" <?php echo in_array( $field, array( 'public', 'delete' ), true ) ? 'data-mnvrz-ctw-advanced' : ''; ?>>
			<label for="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>">
				<input id="mnvrz-ctw-<?php echo esc_attr( $field . '-' . $index ); ?>" type="checkbox" name="definitions[<?php echo esc_attr( $index ); ?>][<?php echo esc_attr( $field ); ?>]" value="1" <?php checked( ! empty( $definition[ $field ] ) ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders the Dashicon picker field.
	 *
	 * @param int|string           $index Row index.
	 * @param array<string, mixed> $definition Definition values.
	 * @param array<string, mixed> $errors Errors.
	 * @return void
	 */
	private function render_cpt_dashicon_field( $index, $definition, $errors ) {
		$value = isset( $definition['menu_icon'] ) ? $definition['menu_icon'] : 'dashicons-admin-post';
		?>
		<div class="mnvrz-ctw-field <?php echo isset( $errors['menu_icon'] ) ? 'has-error' : ''; ?>">
			<label for="mnvrz-ctw-menu-icon-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Menu icon', MNVRZ_CTW_TEXT_DOMAIN ); ?></label>
			<div class="mnvrz-ctw-dashicon-picker" data-mnvrz-ctw-icon-picker>
				<span class="dashicons <?php echo esc_attr( MNVRZ_CTW_CPT_Manager::sanitize_dashicon_class( $value ) ); ?>" data-mnvrz-ctw-icon-preview></span>
				<input id="mnvrz-ctw-menu-icon-<?php echo esc_attr( $index ); ?>" type="text" class="regular-text" name="definitions[<?php echo esc_attr( $index ); ?>][menu_icon]" value="<?php echo esc_attr( $value ); ?>" list="mnvrz-ctw-dashicons-list" data-mnvrz-ctw-icon-input />
				<button type="button" class="button button-secondary" data-mnvrz-ctw-toggle-icons><?php esc_html_e( 'Browse icons', MNVRZ_CTW_TEXT_DOMAIN ); ?></button>
				<div class="mnvrz-ctw-dashicon-panel" data-mnvrz-ctw-icon-panel hidden></div>
			</div>
			<p class="description"><?php esc_html_e( 'Search WordPress Dashicons, click one to select it, or type a Dashicon class manually.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
			<?php $this->render_field_error( $errors, 'menu_icon' ); ?>
		</div>
		<?php
	}

	/**
	 * Renders a taxonomy text field.
	 *
	 * @param string               $field Field key.
	 * @param array<string, mixed> $definition Definition values.
	 * @param array<string, mixed> $errors Field errors.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @param bool                 $readonly Whether the field is readonly.
	 * @return void
	 */
	private function render_taxonomy_text_field( $field, $definition, $errors, $label, $description = '', $readonly = false ) {
		$value = isset( $definition[ $field ] ) ? $definition[ $field ] : '';
		?>
		<div class="mnvrz-ctw-field <?php echo isset( $errors[ $field ] ) ? 'has-error' : ''; ?>">
			<label for="mnvrz-ctw-taxonomy-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-taxonomy-<?php echo esc_attr( $field ); ?>" type="text" name="taxonomy_definition[<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php echo $readonly ? 'readonly="readonly"' : ''; ?> />
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
			<?php $this->render_field_error( $errors, $field ); ?>
		</div>
		<?php
	}

	/**
	 * Renders a taxonomy checkbox.
	 *
	 * @param string               $field Field key.
	 * @param array<string, mixed> $definition Definition values.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @return void
	 */
	private function render_taxonomy_checkbox( $field, $definition, $label, $description = '' ) {
		?>
		<div class="mnvrz-ctw-field mnvrz-ctw-field--checkbox">
			<label for="mnvrz-ctw-taxonomy-<?php echo esc_attr( $field ); ?>">
				<input id="mnvrz-ctw-taxonomy-<?php echo esc_attr( $field ); ?>" type="checkbox" name="taxonomy_definition[<?php echo esc_attr( $field ); ?>]" value="1" <?php checked( ! empty( $definition[ $field ] ) ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders a WhatsApp text field.
	 *
	 * @param string               $key Field key.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $label Label.
	 * @param string               $description Description.
	 * @return void
	 */
	private function render_whatsapp_text_field( $key, $settings, $label, $description = '' ) {
		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		?>
		<div class="mnvrz-ctw-field">
			<label for="mnvrz-ctw-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( is_array( $value ) ? '' : $value ); ?>" />
			<?php if ( '' !== $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renders a WhatsApp number field.
	 *
	 * @param string               $key Field key.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $label Label.
	 * @return void
	 */
	private function render_whatsapp_number_field( $key, $settings, $label ) {
		$value = isset( $settings[ $key ] ) ? absint( $settings[ $key ] ) : 0;
		?>
		<div class="mnvrz-ctw-field">
			<label for="mnvrz-ctw-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-<?php echo esc_attr( $key ); ?>" type="number" class="small-text" min="0" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>" />
		</div>
		<?php
	}

	/**
	 * Renders a WhatsApp checkbox.
	 *
	 * @param string               $key Field key.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $label Label.
	 * @return void
	 */
	private function render_whatsapp_checkbox( $key, $settings, $label ) {
		?>
		<div class="mnvrz-ctw-field mnvrz-ctw-field--checkbox">
			<label for="mnvrz-ctw-<?php echo esc_attr( $key ); ?>">
				<input id="mnvrz-ctw-<?php echo esc_attr( $key ); ?>" type="checkbox" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Renders a WhatsApp color field with palette buttons.
	 *
	 * @param string               $key Field key.
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $label Label.
	 * @param array<int, string>   $palette Color palette.
	 * @return void
	 */
	private function render_whatsapp_color_field( $key, $settings, $label, $palette ) {
		$value = isset( $settings[ $key ] ) ? $settings[ $key ] : '';
		?>
		<div class="mnvrz-ctw-field">
			<label for="mnvrz-ctw-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="mnvrz-ctw-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text mnvrz-ctw-color-field" name="<?php echo esc_attr( MNVRZ_CTW_WHATSAPP_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" />
			<div class="mnvrz-ctw-palette" data-mnvrz-ctw-palette>
				<?php foreach ( $palette as $color ) : ?>
					<button type="button" class="mnvrz-ctw-palette__swatch" data-mnvrz-ctw-color="<?php echo esc_attr( $color ); ?>" style="--mnvrz-ctw-swatch: <?php echo esc_attr( $color ); ?>;" aria-label="<?php echo esc_attr( $color ); ?>"></button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders a field error.
	 *
	 * @param array<string, mixed> $errors Error list.
	 * @param string               $field Field key.
	 * @return void
	 */
	private function render_field_error( $errors, $field ) {
		if ( empty( $errors[ $field ] ) ) {
			return;
		}
		?>
		<p class="mnvrz-ctw-field-error"><?php echo esc_html( $errors[ $field ] ); ?></p>
		<?php
	}

	/**
	 * Returns the active admin tab.
	 *
	 * @return string
	 */
	private function get_current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'cpts';

		return in_array( $tab, array( 'cpts', 'taxonomies', 'whatsapp', 'tools' ), true ) ? $tab : 'cpts';
	}

	/**
	 * Returns the plugin admin page URL.
	 *
	 * @param string               $tab Target tab.
	 * @param array<string, mixed> $args Optional query args.
	 * @return string
	 */
	private function get_admin_url( $tab, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'page' => self::PAGE_SLUG,
				'tab'  => $tab,
			)
		);

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Stores notices for the next page load.
	 *
	 * @param array<int, array<string, string>> $notices Notices.
	 * @return void
	 */
	private function store_admin_notices( $notices ) {
		$notices = array_values(
			array_filter(
				$notices,
				static function( $notice ) {
					return is_array( $notice ) && ! empty( $notice['message'] );
				}
			)
		);

		update_option( MNVRZ_CTW_ADMIN_NOTICE_OPTION, $notices, false );
	}

	/**
	 * Renders and clears stored admin notices.
	 *
	 * @return void
	 */
	private function render_stored_admin_notices() {
		$notices = get_option( MNVRZ_CTW_ADMIN_NOTICE_OPTION, array() );
		$notices = is_array( $notices ) ? $notices : array();

		if ( empty( $notices ) ) {
			return;
		}

		delete_option( MNVRZ_CTW_ADMIN_NOTICE_OPTION );

		foreach ( $notices as $notice ) {
			$type    = isset( $notice['type'] ) ? sanitize_html_class( $notice['type'] ) : 'success';
			$message = isset( $notice['message'] ) ? wp_kses_post( $notice['message'] ) : '';

			if ( '' === $message ) {
				continue;
			}
			?>
			<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
				<p><?php echo $message; ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Returns saved form states.
	 *
	 * @return array<string, mixed>
	 */
	private function get_form_states() {
		$form_states = get_option( MNVRZ_CTW_FORM_STATE_OPTION, array() );

		return is_array( $form_states ) ? $form_states : array();
	}

	/**
	 * Returns one form state without clearing it.
	 *
	 * @param string $key State key.
	 * @return array<string, mixed>
	 */
	private function get_form_state( $key ) {
		$form_states = $this->get_form_states();

		return isset( $form_states[ $key ] ) && is_array( $form_states[ $key ] ) ? $form_states[ $key ] : array();
	}

	/**
	 * Stores a form state.
	 *
	 * @param string               $key State key.
	 * @param array<string, mixed> $state State data.
	 * @return void
	 */
	private function set_form_state( $key, $state ) {
		$form_states         = $this->get_form_states();
		$form_states[ $key ] = $state;
		update_option( MNVRZ_CTW_FORM_STATE_OPTION, $form_states, false );
	}

	/**
	 * Returns and clears one form state.
	 *
	 * @param string $key State key.
	 * @return array<string, mixed>
	 */
	private function consume_form_state( $key ) {
		$form_states = $this->get_form_states();
		$state       = isset( $form_states[ $key ] ) && is_array( $form_states[ $key ] ) ? $form_states[ $key ] : array();

		if ( isset( $form_states[ $key ] ) ) {
			unset( $form_states[ $key ] );
			update_option( MNVRZ_CTW_FORM_STATE_OPTION, $form_states, false );
		}

		return $state;
	}

	/**
	 * Clears one stored form state.
	 *
	 * @param string $key State key.
	 * @return void
	 */
	private function clear_form_state( $key ) {
		$form_states = $this->get_form_states();

		if ( isset( $form_states[ $key ] ) ) {
			unset( $form_states[ $key ] );
			update_option( MNVRZ_CTW_FORM_STATE_OPTION, $form_states, false );
		}
	}

	/**
	 * Returns managed post type labels for the WhatsApp tab.
	 *
	 * @return array<string, string>
	 */
	private function get_post_type_labels() {
		return MNVRZ_CTW_CPT_Manager::get_managed_post_type_choices();
	}

	/**
	 * Returns the admin color palette.
	 *
	 * @return array<int, string>
	 */
	private function get_color_palette() {
		return array(
			'#25D366',
			'#128C7E',
			'#111111',
			'#FFFFFF',
			'#6B7280',
			'#2563EB',
			'#DC2626',
			'#F97316',
			'#7C3AED',
		);
	}

	/**
	 * Returns whether an array of notices contains an error.
	 *
	 * @param array<int, array<string, string>> $notices Notices.
	 * @return bool
	 */
	private function has_error_notice( $notices ) {
		foreach ( $notices as $notice ) {
			if ( isset( $notice['type'] ) && 'error' === $notice['type'] ) {
				return true;
			}
		}

		return false;
	}
}
