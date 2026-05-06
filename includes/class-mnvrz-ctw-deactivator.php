<?php
/**
 * Deactivation handler.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin deactivation behavior.
 */
class MNVRZ_CTW_Deactivator {

	/**
	 * Runs on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$taxonomy_definitions = MNVRZ_CTW_Taxonomy_Manager::get_taxonomy_definitions();
		$cpt_definitions      = MNVRZ_CTW_CPT_Manager::get_cpt_definitions();

		foreach ( $taxonomy_definitions as $taxonomy_key => $definition ) {
			if ( taxonomy_exists( $taxonomy_key ) ) {
				unregister_taxonomy( $taxonomy_key );
			}
		}

		foreach ( $cpt_definitions as $post_type_key => $definition ) {
			if ( post_type_exists( $post_type_key ) ) {
				unregister_post_type( $post_type_key );
			}
		}

		flush_rewrite_rules( false );
	}
}
