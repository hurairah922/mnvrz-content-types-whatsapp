<?php
/**
 * Activation handler.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation behavior.
 */
class MNVRZ_CTW_Activator {

	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		$cpt_manager      = new MNVRZ_CTW_CPT_Manager( false );
		$taxonomy_manager = new MNVRZ_CTW_Taxonomy_Manager( false );

		if ( false === get_option( MNVRZ_CTW_WHATSAPP_OPTION, false ) ) {
			update_option( MNVRZ_CTW_WHATSAPP_OPTION, MNVRZ_CTW_WhatsApp::get_default_settings() );
		}

		if ( false === get_option( MNVRZ_CTW_PERMALINK_OPTION, false ) ) {
			update_option( MNVRZ_CTW_PERMALINK_OPTION, MNVRZ_CTW_Permalinks::get_default_settings() );
		}

		$cpt_manager->register_post_types();
		$taxonomy_manager->register_taxonomies();
		flush_rewrite_rules( false );
	}
}
