<?php
/**
 * Main plugin coordinator.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates plugin behavior.
 */
class MNVRZ_CTW_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var MNVRZ_CTW_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Custom post type manager.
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
	 * Standard post permalink controller.
	 *
	 * @var MNVRZ_CTW_Permalinks
	 */
	private $permalinks;

	/**
	 * Admin controller.
	 *
	 * @var MNVRZ_CTW_Admin|null
	 */
	private $admin = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return MNVRZ_CTW_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Loads translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			MNVRZ_CTW_TEXT_DOMAIN,
			false,
			dirname( MNVRZ_CTW_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

		$this->cpt_manager = new MNVRZ_CTW_CPT_Manager();
		$this->taxonomy_manager = new MNVRZ_CTW_Taxonomy_Manager();
		$this->whatsapp    = new MNVRZ_CTW_WhatsApp();
		$this->permalinks  = new MNVRZ_CTW_Permalinks();

		if ( is_admin() ) {
			$this->admin = new MNVRZ_CTW_Admin( $this->cpt_manager, $this->taxonomy_manager, $this->whatsapp, $this->permalinks );
		}
	}
}
