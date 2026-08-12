<?php
/**
 * Standard post permalink controller.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds an optional URL prefix to standard WordPress posts only.
 */
class MNVRZ_CTW_Permalinks {

	/**
	 * Registers WordPress hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'maybe_initialize_settings' ), 1 );
		add_filter( 'pre_post_link', array( $this, 'prefix_post_permalink_structure' ), 10, 3 );
		add_filter( 'post_rewrite_rules', array( $this, 'prefix_post_rewrite_rules' ) );
		add_filter( 'register_post_type_args', array( $this, 'remove_front_from_other_post_types' ), 10, 2 );
		add_filter( 'register_taxonomy_args', array( $this, 'remove_front_from_taxonomies' ), 10, 3 );
		add_action( 'template_redirect', array( $this, 'reject_disabled_prefix_request' ), 0 );
		add_filter( 'do_redirect_guess_404_permalink', array( $this, 'disable_guessing_for_old_prefix' ) );
		add_action( 'admin_init', array( $this, 'register_permalink_fields' ) );
		add_action( 'admin_init', array( $this, 'save_permalink_fields' ), 20 );
		add_action( 'admin_head-options-permalink.php', array( $this, 'render_permalink_styles' ) );
		add_action( 'admin_footer-options-permalink.php', array( $this, 'render_permalink_script' ) );
	}

	/**
	 * Stores defaults once so an upgrade schedules the required rewrite refresh.
	 *
	 * @return void
	 */
	public function maybe_initialize_settings() {
		if ( false !== get_option( MNVRZ_CTW_PERMALINK_OPTION, false ) ) {
			return;
		}

		add_option( MNVRZ_CTW_PERMALINK_OPTION, self::get_default_settings(), '', false );
		MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
	}

	/**
	 * Returns the default permalink settings.
	 *
	 * @return array<string, string>
	 */
	public static function get_default_settings() {
		return array(
			'enabled' => '1',
			'base'    => 'blog',
		);
	}

	/**
	 * Returns normalized permalink settings.
	 *
	 * @return array<string, string>
	 */
	public static function get_settings() {
		$saved = get_option( MNVRZ_CTW_PERMALINK_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return wp_parse_args( $saved, self::get_default_settings() );
	}

	/**
	 * Sanitizes permalink settings and schedules a rewrite refresh when changed.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array<string, string>
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_default_settings();
		$input    = is_array( $input ) ? $input : array();
		$base     = isset( $input['base'] ) ? $this->sanitize_base( wp_unslash( $input['base'] ) ) : $defaults['base'];
		$settings = array(
			'enabled' => ! empty( $input['enabled'] ) ? '1' : '0',
			'base'    => '' !== $base ? $base : $defaults['base'],
		);

		if ( self::get_settings() !== $settings ) {
			MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
		}

		return $settings;
	}

	/**
	 * Adds the standard-post controls to Settings > Permalinks.
	 *
	 * @return void
	 */
	public function register_permalink_fields() {
		add_settings_section(
			'mnvrz_ctw_post_permalinks',
			esc_html__( 'Post permalinks', MNVRZ_CTW_TEXT_DOMAIN ),
			array( $this, 'render_permalink_section' ),
			'permalink'
		);

		add_settings_field(
			'mnvrz_ctw_post_permalink_structure',
			esc_html__( 'Post permalink base', MNVRZ_CTW_TEXT_DOMAIN ),
			array( $this, 'render_permalink_fields' ),
			'permalink',
			'mnvrz_ctw_post_permalinks'
		);
	}

	/**
	 * Renders the permalink section description.
	 *
	 * @return void
	 */
	public function render_permalink_section() {
		?>
		<p><?php esc_html_e( 'Choose a base for standard WordPress post URLs. This affects posts only; pages, categories, tags, and custom post types keep their own URLs.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
		<?php
	}

	/**
	 * Renders WooCommerce-style permalink choices.
	 *
	 * @return void
	 */
	public function render_permalink_fields() {
		$settings    = self::get_settings();
		$mode        = '1' !== $settings['enabled'] ? 'default' : ( 'blog' === $settings['base'] ? 'blog' : 'custom' );
		$sample_slug = 'sample-post';
		?>
		<fieldset class="structure-selection mnvrz-ctw-post-permalink-settings">
			<legend class="screen-reader-text"><?php esc_html_e( 'Post permalink base', MNVRZ_CTW_TEXT_DOMAIN ); ?></legend>
			<label>
				<input name="mnvrz_ctw_post_permalink_mode" type="radio" value="default" <?php checked( 'default', $mode ); ?> />
				<?php esc_html_e( 'Default', MNVRZ_CTW_TEXT_DOMAIN ); ?>
				<code><?php echo esc_html( home_url( '/' . $sample_slug . '/' ) ); ?></code>
			</label>
			<br />
			<label>
				<input name="mnvrz_ctw_post_permalink_mode" type="radio" value="blog" <?php checked( 'blog', $mode ); ?> />
				<?php esc_html_e( 'Blog base', MNVRZ_CTW_TEXT_DOMAIN ); ?>
				<code><?php echo esc_html( home_url( '/blog/' . $sample_slug . '/' ) ); ?></code>
			</label>
			<br />
			<label>
				<input name="mnvrz_ctw_post_permalink_mode" type="radio" value="custom" <?php checked( 'custom', $mode ); ?> />
				<?php esc_html_e( 'Custom base', MNVRZ_CTW_TEXT_DOMAIN ); ?>
			</label>
			<br />
			<label for="mnvrz-ctw-post-permalink-custom-base">
				<span class="screen-reader-text"><?php esc_html_e( 'Custom post permalink base', MNVRZ_CTW_TEXT_DOMAIN ); ?></span>
				<input id="mnvrz-ctw-post-permalink-custom-base" name="mnvrz_ctw_post_permalink_custom_base" type="text" class="regular-text code" value="/<?php echo esc_attr( $settings['base'] ); ?>/" placeholder="/blog/" />
			</label>
			<p class="description"><?php esc_html_e( 'Enter a custom base to use. If it is blank, the default post URLs will be used.', MNVRZ_CTW_TEXT_DOMAIN ); ?></p>
		</fieldset>
		<?php
	}

	/**
	 * Adds spacing around the native permalink controls.
	 *
	 * @return void
	 */
	public function render_permalink_styles() {
		?>
		<style>
			.mnvrz-ctw-post-permalink-settings {
				margin-bottom: 24px;
			}
		</style>
		<?php
	}

	/**
	 * Selects the custom choice when its base field is edited.
	 *
	 * @return void
	 */
	public function render_permalink_script() {
		?>
		<script>
		(function () {
			'use strict';
			const customBase = document.getElementById('mnvrz-ctw-post-permalink-custom-base');
			const customMode = document.querySelector('input[name="mnvrz_ctw_post_permalink_mode"][value="custom"]');

			if (!customBase || !customMode) {
				return;
			}

			customBase.addEventListener('input', function () {
				customMode.checked = true;
			});
		}());
		</script>
		<?php
	}

	/**
	 * Saves this plugin's fields with the native permalink form.
	 *
	 * @return void
	 */
	public function save_permalink_fields() {
		if ( ! isset( $_POST['mnvrz_ctw_post_permalink_mode'], $_POST['_wpnonce'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'update-permalink' );

		$current     = self::get_settings();
		$mode        = sanitize_key( wp_unslash( $_POST['mnvrz_ctw_post_permalink_mode'] ) );
		$custom_base = isset( $_POST['mnvrz_ctw_post_permalink_custom_base'] ) ? $this->sanitize_base( wp_unslash( $_POST['mnvrz_ctw_post_permalink_custom_base'] ) ) : '';
		$settings    = $current;

		if ( 'blog' === $mode ) {
			$settings = array(
				'enabled' => '1',
				'base'    => 'blog',
			);
		} elseif ( 'custom' === $mode && '' !== $custom_base ) {
			$settings = array(
				'enabled' => '1',
				'base'    => $custom_base,
			);
		} else {
			$settings['enabled'] = '0';
		}

		if ( $current === $settings ) {
			return;
		}

		update_option( MNVRZ_CTW_PERMALINK_OPTION, $settings );
		MNVRZ_CTW_CPT_Manager::mark_rewrite_flush_required();
		add_action( 'shutdown', array( $this, 'flush_rules_after_permalink_save' ) );
	}

	/**
	 * Flushes after WordPress has processed its own permalink fields.
	 *
	 * @return void
	 */
	public function flush_rules_after_permalink_save() {
		flush_rewrite_rules( false );
		delete_option( MNVRZ_CTW_REWRITE_FLAG_OPTION );
	}

	/**
	 * Prefixes the permalink structure used to generate standard post links.
	 *
	 * @param string  $permalink Current post permalink structure.
	 * @param WP_Post $post Post object.
	 * @param bool    $leavename Whether to preserve the post-name token.
	 * @return string
	 */
	public function prefix_post_permalink_structure( $permalink, $post, $leavename ) {
		unset( $leavename );

		if ( ! $this->is_enabled() || ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return $permalink;
		}

		$base = self::get_settings()['base'];

		if ( preg_match( '#^/' . preg_quote( $base, '#' ) . '(?:/|$)#', $permalink ) ) {
			return $permalink;
		}

		return '/' . $base . '/' . ltrim( $permalink, '/' );
	}

	/**
	 * Moves standard post rewrite rules below the configured prefix.
	 *
	 * @param array<string, string> $rules Standard post rewrite rules.
	 * @return array<string, string>
	 */
	public function prefix_post_rewrite_rules( $rules ) {
		if ( ! $this->is_enabled() || ! is_array( $rules ) ) {
			return $rules;
		}

		$base      = self::get_settings()['base'];
		$prefixed  = array();
		$structure = ltrim( (string) get_option( 'permalink_structure', '' ), '/' );

		if ( 0 === strpos( $structure, $base . '/' ) ) {
			return $rules;
		}

		foreach ( $rules as $pattern => $query ) {
			$prefixed[ $base . '/' . ltrim( $pattern, '^/' ) ] = $query;
		}

		return $prefixed;
	}

	/**
	 * Prevents every non-post content type from inheriting the standard post base.
	 *
	 * @param array<string, mixed> $args Post type arguments.
	 * @param string               $post_type Post type key.
	 * @return array<string, mixed>
	 */
	public function remove_front_from_other_post_types( $args, $post_type ) {
		if ( ! $this->is_enabled() || 'post' === $post_type || empty( $args['rewrite'] ) ) {
			return $args;
		}

		$args['rewrite'] = is_array( $args['rewrite'] ) ? $args['rewrite'] : array();
		$args['rewrite']['with_front'] = false;

		return $args;
	}

	/**
	 * Prevents taxonomy URLs from inheriting the standard post base.
	 *
	 * @param array<string, mixed> $args Taxonomy arguments.
	 * @param string               $taxonomy Taxonomy key.
	 * @param array<int, string>   $object_type Attached post types.
	 * @return array<string, mixed>
	 */
	public function remove_front_from_taxonomies( $args, $taxonomy, $object_type ) {
		unset( $taxonomy, $object_type );

		if ( ! $this->is_enabled() || empty( $args['rewrite'] ) ) {
			return $args;
		}

		$args['rewrite'] = is_array( $args['rewrite'] ) ? $args['rewrite'] : array();
		$args['rewrite']['with_front'] = false;

		return $args;
	}

	/**
	 * Prevents a disabled prefix from continuing to serve a standard post.
	 *
	 * This also protects against stale rewrite caches and canonical URL guessing.
	 *
	 * @return void
	 */
	public function reject_disabled_prefix_request() {
		if ( '1' === self::get_settings()['enabled'] || ! $this->request_uses_saved_base() || ! is_singular( 'post' ) ) {
			return;
		}

		global $wp_query;

		if ( $wp_query instanceof WP_Query ) {
			$wp_query->set_404();
		}

		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Disables WordPress's post-slug guessing for a disabled prefix URL.
	 *
	 * @param bool $do_redirect Whether WordPress should guess a redirect.
	 * @return bool
	 */
	public function disable_guessing_for_old_prefix( $do_redirect ) {
		if ( '1' !== self::get_settings()['enabled'] && $this->request_uses_saved_base() ) {
			return false;
		}

		return $do_redirect;
	}

	/**
	 * Returns whether the current request starts with the saved post base.
	 *
	 * @return bool
	 */
	private function request_uses_saved_base() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return false;
		}

		$request_path = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
		$home_path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$request_path = is_string( $request_path ) ? trim( $request_path, '/' ) : '';
		$home_path    = is_string( $home_path ) ? trim( $home_path, '/' ) : '';

		if ( '' !== $home_path && 0 === strpos( $request_path, $home_path . '/' ) ) {
			$request_path = substr( $request_path, strlen( $home_path ) + 1 );
		}

		$base = self::get_settings()['base'];

		return $request_path === $base || 0 === strpos( $request_path, $base . '/' );
	}

	/**
	 * Sanitizes a static, optionally nested URL base.
	 *
	 * @param mixed $base Submitted base.
	 * @return string
	 */
	private function sanitize_base( $base ) {
		$segments  = explode( '/', trim( (string) $base, '/' ) );
		$sanitized = array();

		foreach ( $segments as $segment ) {
			$segment = sanitize_title( $segment );

			if ( '' !== $segment ) {
				$sanitized[] = $segment;
			}
		}

		return implode( '/', $sanitized );
	}

	/**
	 * Returns whether pretty post permalinks and the prefix are enabled.
	 *
	 * @return bool
	 */
	private function is_enabled() {
		$settings = self::get_settings();

		return '1' === $settings['enabled'] && '' !== (string) get_option( 'permalink_structure', '' );
	}
}
