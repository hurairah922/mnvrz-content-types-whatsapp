<?php
/**
 * WhatsApp button controller.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles WhatsApp settings and frontend rendering.
 */
class MNVRZ_CTW_WhatsApp {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_button' ) );
	}

	/**
	 * Returns default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'enabled'               => '0',
			'phone'                 => '',
			'message'               => __( 'Hello! I would like to know more.', MNVRZ_CTW_TEXT_DOMAIN ),
			'label'                 => __( 'Chat on WhatsApp', MNVRZ_CTW_TEXT_DOMAIN ),
			'show_icon'             => '1',
			'open_in_new_tab'       => '1',
			'show_desktop'          => '1',
			'show_mobile'           => '1',
			'position'              => 'bottom_right',
			'offset_top'            => 24,
			'offset_right'          => 24,
			'offset_bottom'         => 24,
			'offset_left'           => 24,
			'background_color'      => '#25d366',
			'text_color'            => '#ffffff',
			'icon_color'            => '#ffffff',
			'border_radius'         => 999,
			'button_size'           => 56,
			'font_size'             => 15,
			'box_shadow'            => '1',
			'animation'             => '1',
			'button_style'          => 'icon_text',
			'display_mode'          => 'sitewide',
			'hide_post_types'       => array(),
			'show_post_types'       => array(),
			'hide_ids'              => array(),
			'hide_logged_in_users'  => '0',
		);
	}

	/**
	 * Returns merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved_settings = get_option( MNVRZ_CTW_WHATSAPP_OPTION, array() );
		$saved_settings = is_array( $saved_settings ) ? $saved_settings : array();

		return wp_parse_args( $saved_settings, self::get_default_settings() );
	}

	/**
	 * Sanitizes settings saved through the Settings API.
	 *
	 * @param array<string, mixed> $input Raw settings.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		$defaults       = self::get_default_settings();
		$input          = is_array( $input ) ? $input : array();
		$phone          = isset( $input['phone'] ) ? preg_replace( '/\D+/', '', wp_unslash( $input['phone'] ) ) : '';
		$display_mode   = isset( $input['display_mode'] ) ? sanitize_key( wp_unslash( $input['display_mode'] ) ) : $defaults['display_mode'];
		$button_style   = isset( $input['button_style'] ) ? sanitize_key( wp_unslash( $input['button_style'] ) ) : $defaults['button_style'];
		$position       = isset( $input['position'] ) ? sanitize_key( wp_unslash( $input['position'] ) ) : $defaults['position'];
		$allowed_modes  = array( 'sitewide', 'hide_selected_post_types', 'only_selected_post_types' );
		$allowed_styles = array( 'icon_only', 'text_only', 'icon_text' );
		$positions      = array( 'bottom_right', 'bottom_left', 'top_right', 'top_left' );

		if ( ! in_array( $display_mode, $allowed_modes, true ) ) {
			$display_mode = $defaults['display_mode'];
		}

		if ( ! in_array( $button_style, $allowed_styles, true ) ) {
			$button_style = $defaults['button_style'];
		}

		if ( ! in_array( $position, $positions, true ) ) {
			$position = $defaults['position'];
		}

		$settings = array(
			'enabled'              => ! empty( $input['enabled'] ) ? '1' : '0',
			'phone'                => is_string( $phone ) ? $phone : '',
			'message'              => isset( $input['message'] ) ? sanitize_textarea_field( wp_unslash( $input['message'] ) ) : $defaults['message'],
			'label'                => isset( $input['label'] ) ? sanitize_text_field( wp_unslash( $input['label'] ) ) : $defaults['label'],
			'show_icon'            => ! empty( $input['show_icon'] ) ? '1' : '0',
			'open_in_new_tab'      => ! empty( $input['open_in_new_tab'] ) ? '1' : '0',
			'show_desktop'         => ! empty( $input['show_desktop'] ) ? '1' : '0',
			'show_mobile'          => ! empty( $input['show_mobile'] ) ? '1' : '0',
			'position'             => $position,
			'offset_top'           => $this->sanitize_size_value( isset( $input['offset_top'] ) ? wp_unslash( $input['offset_top'] ) : $defaults['offset_top'], 0, 400, $defaults['offset_top'] ),
			'offset_right'         => $this->sanitize_size_value( isset( $input['offset_right'] ) ? wp_unslash( $input['offset_right'] ) : $defaults['offset_right'], 0, 400, $defaults['offset_right'] ),
			'offset_bottom'        => $this->sanitize_size_value( isset( $input['offset_bottom'] ) ? wp_unslash( $input['offset_bottom'] ) : $defaults['offset_bottom'], 0, 400, $defaults['offset_bottom'] ),
			'offset_left'          => $this->sanitize_size_value( isset( $input['offset_left'] ) ? wp_unslash( $input['offset_left'] ) : $defaults['offset_left'], 0, 400, $defaults['offset_left'] ),
			'background_color'     => $this->sanitize_color_value( isset( $input['background_color'] ) ? wp_unslash( $input['background_color'] ) : $defaults['background_color'], $defaults['background_color'] ),
			'text_color'           => $this->sanitize_color_value( isset( $input['text_color'] ) ? wp_unslash( $input['text_color'] ) : $defaults['text_color'], $defaults['text_color'] ),
			'icon_color'           => $this->sanitize_color_value( isset( $input['icon_color'] ) ? wp_unslash( $input['icon_color'] ) : $defaults['icon_color'], $defaults['icon_color'] ),
			'border_radius'        => $this->sanitize_size_value( isset( $input['border_radius'] ) ? wp_unslash( $input['border_radius'] ) : $defaults['border_radius'], 0, 999, $defaults['border_radius'] ),
			'button_size'          => $this->sanitize_size_value( isset( $input['button_size'] ) ? wp_unslash( $input['button_size'] ) : $defaults['button_size'], 32, 120, $defaults['button_size'] ),
			'font_size'            => $this->sanitize_size_value( isset( $input['font_size'] ) ? wp_unslash( $input['font_size'] ) : $defaults['font_size'], 10, 32, $defaults['font_size'] ),
			'box_shadow'           => ! empty( $input['box_shadow'] ) ? '1' : '0',
			'animation'            => ! empty( $input['animation'] ) ? '1' : '0',
			'button_style'         => $button_style,
			'display_mode'         => $display_mode,
			'hide_post_types'      => $this->sanitize_post_type_list( isset( $input['hide_post_types'] ) ? wp_unslash( $input['hide_post_types'] ) : array() ),
			'show_post_types'      => $this->sanitize_post_type_list( isset( $input['show_post_types'] ) ? wp_unslash( $input['show_post_types'] ) : array() ),
			'hide_ids'             => $this->sanitize_id_list( isset( $input['hide_ids'] ) ? wp_unslash( $input['hide_ids'] ) : '' ),
			'hide_logged_in_users' => ! empty( $input['hide_logged_in_users'] ) ? '1' : '0',
		);

		if ( '1' === $settings['enabled'] && '' === $settings['phone'] ) {
			$settings['enabled'] = '0';
			add_settings_error(
				MNVRZ_CTW_WHATSAPP_OPTION,
				'mnvrz_ctw_missing_phone',
				esc_html__( 'The WhatsApp button was disabled because the phone number was empty. Add a valid international number and save again to enable it.', MNVRZ_CTW_TEXT_DOMAIN ),
				'warning'
			);
		}

		if ( '' === $settings['label'] ) {
			$settings['label'] = $defaults['label'];
		}

		if ( 'icon_only' === $settings['button_style'] && '1' !== $settings['show_icon'] ) {
			$settings['button_style'] = 'text_only';
		}

		return $settings;
	}

	/**
	 * Enqueues frontend assets when the button is active.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_render_button() ) {
			return;
		}

		wp_enqueue_style(
			'mnvrz-ctw-public',
			MNVRZ_CTW_PLUGIN_URL . 'public/css/public.css',
			array(),
			MNVRZ_CTW_VERSION
		);

		wp_enqueue_script(
			'mnvrz-ctw-public',
			MNVRZ_CTW_PLUGIN_URL . 'public/js/public.js',
			array(),
			MNVRZ_CTW_VERSION,
			true
		);

		wp_add_inline_style( 'mnvrz-ctw-public', $this->build_inline_styles() );
	}

	/**
	 * Determines whether the button should render on the current request.
	 *
	 * @return bool
	 */
	public function should_render_button() {
		if ( is_admin() || is_feed() || is_embed() || $this->is_elementor_editor_request() ) {
			return false;
		}

		$settings = self::get_settings();

		if ( '1' !== $settings['enabled'] || '' === $settings['phone'] ) {
			return false;
		}

		if ( wp_is_mobile() && '1' !== $settings['show_mobile'] ) {
			return false;
		}

		if ( ! wp_is_mobile() && '1' !== $settings['show_desktop'] ) {
			return false;
		}

		if ( '1' === $settings['hide_logged_in_users'] && is_user_logged_in() ) {
			return false;
		}

		if ( is_singular() ) {
			$current_id = get_queried_object_id();

			if ( $current_id && in_array( $current_id, $settings['hide_ids'], true ) ) {
				return false;
			}
		}

		$current_post_type = $this->get_current_post_type_context();

		if ( 'hide_selected_post_types' === $settings['display_mode'] && in_array( $current_post_type, $settings['hide_post_types'], true ) ) {
			return false;
		}

		if ( 'only_selected_post_types' === $settings['display_mode'] ) {
			if ( '' === $current_post_type ) {
				return false;
			}

			if ( ! in_array( $current_post_type, $settings['show_post_types'], true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Detects Elementor editor and preview requests.
	 *
	 * @return bool
	 */
	private function is_elementor_editor_request() {
		if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
			return false;
		}

		if ( isset( $_GET['elementor-preview'] ) ) {
			return true;
		}

		if ( class_exists( '\Elementor\Plugin' ) ) {
			$elementor = \Elementor\Plugin::$instance;

			if ( isset( $elementor->editor ) && method_exists( $elementor->editor, 'is_edit_mode' ) && $elementor->editor->is_edit_mode() ) {
				return true;
			}

			if ( isset( $elementor->preview ) && method_exists( $elementor->preview, 'is_preview_mode' ) && $elementor->preview->is_preview_mode() ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Renders the floating button.
	 *
	 * @return void
	 */
	public function render_button() {
		if ( ! $this->should_render_button() ) {
			return;
		}

		$settings   = self::get_settings();
		$button_url = $this->build_whatsapp_url( $settings['phone'], $settings['message'] );

		if ( '' === $button_url ) {
			return;
		}

		$classes = array(
			'mnvrz-ctw-whatsapp',
			'mnvrz-ctw-position-' . sanitize_html_class( str_replace( '_', '-', $settings['position'] ) ),
			'mnvrz-ctw-style-' . sanitize_html_class( str_replace( '_', '-', $settings['button_style'] ) ),
		);

		if ( '1' === $settings['box_shadow'] ) {
			$classes[] = 'mnvrz-ctw-has-shadow';
		}

		if ( '1' === $settings['animation'] ) {
			$classes[] = 'mnvrz-ctw-has-animation';
		}

		$attributes = array(
			'class'      => implode( ' ', array_map( 'sanitize_html_class', $classes ) ),
			'href'       => esc_url( $button_url ),
			'aria-label' => esc_attr( $settings['label'] ),
		);

		if ( '1' === $settings['open_in_new_tab'] ) {
			$attributes['target'] = '_blank';
			$attributes['rel']    = 'noopener noreferrer';
		}
		?>
		<a
			<?php foreach ( $attributes as $attribute_name => $attribute_value ) : ?>
				<?php echo esc_attr( $attribute_name ); ?>="<?php echo esc_attr( $attribute_value ); ?>"
			<?php endforeach; ?>
		>
			<?php if ( 'text_only' !== $settings['button_style'] && '1' === $settings['show_icon'] ) : ?>
				<span class="mnvrz-ctw-whatsapp__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" role="img" focusable="false">
						<path d="M20.52 3.48A11.9 11.9 0 0 0 12.05 0C5.47 0 .12 5.35.12 11.93c0 2.1.55 4.16 1.59 5.98L0 24l6.25-1.64a11.9 11.9 0 0 0 5.8 1.49h.01c6.58 0 11.93-5.35 11.93-11.93 0-3.18-1.24-6.17-3.47-8.44Zm-8.47 18.35h-.01a9.9 9.9 0 0 1-5.04-1.38l-.36-.21-3.71.97.99-3.62-.24-.37A9.88 9.88 0 0 1 2.13 11.93C2.13 6.46 6.58 2 12.06 2c2.64 0 5.12 1.03 6.99 2.91a9.82 9.82 0 0 1 2.9 7.01c0 5.47-4.45 9.91-9.9 9.91Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.46-.15-.66.15-.2.3-.76.97-.94 1.16-.17.2-.35.22-.65.08-.3-.15-1.28-.47-2.43-1.51-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.66-1.6-.9-2.18-.24-.58-.49-.5-.66-.51h-.56c-.2 0-.52.07-.8.37-.27.3-1.05 1.02-1.05 2.49s1.08 2.88 1.23 3.08c.15.2 2.11 3.23 5.11 4.53.71.31 1.26.49 1.69.63.71.22 1.35.19 1.86.11.57-.08 1.76-.72 2-1.41.25-.69.25-1.28.17-1.41-.07-.12-.27-.2-.57-.35Z" />
					</svg>
				</span>
			<?php endif; ?>

			<?php if ( 'icon_only' !== $settings['button_style'] ) : ?>
				<span class="mnvrz-ctw-whatsapp__label"><?php echo esc_html( $settings['label'] ); ?></span>
			<?php endif; ?>
		</a>
		<?php
	}

	/**
	 * Builds a valid WhatsApp URL.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Prefilled message.
	 * @return string
	 */
	public function build_whatsapp_url( $phone, $message ) {
		$phone = preg_replace( '/\D+/', '', $phone );
		$phone = is_string( $phone ) ? $phone : '';

		if ( '' === $phone ) {
			return '';
		}

		$query = '' !== $message ? '?text=' . rawurlencode( $message ) : '';

		return 'https://wa.me/' . $phone . $query;
	}

	/**
	 * Builds dynamic CSS variables for the frontend button.
	 *
	 * @return string
	 */
	private function build_inline_styles() {
		$settings = self::get_settings();
		$style    = '.mnvrz-ctw-whatsapp{';
		$style   .= '--mnvrz-ctw-bg:' . sanitize_hex_color( $settings['background_color'] ) . ';';
		$style   .= '--mnvrz-ctw-text:' . sanitize_hex_color( $settings['text_color'] ) . ';';
		$style   .= '--mnvrz-ctw-icon:' . sanitize_hex_color( $settings['icon_color'] ) . ';';
		$style   .= '--mnvrz-ctw-radius:' . absint( $settings['border_radius'] ) . 'px;';
		$style   .= '--mnvrz-ctw-size:' . absint( $settings['button_size'] ) . 'px;';
		$style   .= '--mnvrz-ctw-font-size:' . absint( $settings['font_size'] ) . 'px;';
		$style   .= '--mnvrz-ctw-offset-top:' . absint( $settings['offset_top'] ) . 'px;';
		$style   .= '--mnvrz-ctw-offset-right:' . absint( $settings['offset_right'] ) . 'px;';
		$style   .= '--mnvrz-ctw-offset-bottom:' . absint( $settings['offset_bottom'] ) . 'px;';
		$style   .= '--mnvrz-ctw-offset-left:' . absint( $settings['offset_left'] ) . 'px;';
		$style   .= '}';

		return $style;
	}

	/**
	 * Returns the current post type context.
	 *
	 * @return string
	 */
	private function get_current_post_type_context() {
		if ( is_singular() ) {
			return (string) get_post_type( get_queried_object_id() );
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );

			if ( is_array( $post_type ) ) {
				$post_type = reset( $post_type );
			}

			return is_string( $post_type ) ? $post_type : '';
		}

		return '';
	}

	/**
	 * Sanitizes a numeric size value.
	 *
	 * @param mixed $value    Submitted value.
	 * @param int   $min      Minimum value.
	 * @param int   $max      Maximum value.
	 * @param int   $fallback Fallback value.
	 * @return int
	 */
	private function sanitize_size_value( $value, $min, $max, $fallback ) {
		$value = absint( $value );

		if ( $value < $min || $value > $max ) {
			return $fallback;
		}

		return $value;
	}

	/**
	 * Sanitizes a color value.
	 *
	 * @param mixed  $value    Submitted value.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	private function sanitize_color_value( $value, $fallback ) {
		$value = sanitize_hex_color( $value );

		return $value ? $value : $fallback;
	}

	/**
	 * Sanitizes a list of selected post types.
	 *
	 * @param mixed $post_types Submitted values.
	 * @return array<int, string>
	 */
	private function sanitize_post_type_list( $post_types ) {
		$post_types = is_array( $post_types ) ? $post_types : array();
		$allowed    = get_post_types( array( 'show_ui' => true ), 'names' );
		$sanitized  = array();

		foreach ( $post_types as $post_type ) {
			$post_type = sanitize_key( $post_type );

			if ( in_array( $post_type, $allowed, true ) ) {
				$sanitized[] = $post_type;
			}
		}

		return array_values( array_unique( $sanitized ) );
	}

	/**
	 * Sanitizes a comma-separated list of IDs.
	 *
	 * @param mixed $raw_ids Submitted values.
	 * @return array<int, int>
	 */
	private function sanitize_id_list( $raw_ids ) {
		if ( is_array( $raw_ids ) ) {
			$raw_ids = implode( ',', $raw_ids );
		}

		$parts     = explode( ',', (string) $raw_ids );
		$sanitized = array();

		foreach ( $parts as $part ) {
			$id = absint( trim( $part ) );

			if ( $id > 0 ) {
				$sanitized[] = $id;
			}
		}

		return array_values( array_unique( $sanitized ) );
	}
}
