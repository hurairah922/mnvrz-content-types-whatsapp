<?php
/**
 * Uninstall handler.
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'mnvrz_ctw_cpt_definitions' );
delete_option( 'mnvrz_ctw_taxonomy_definitions' );
delete_option( 'mnvrz_ctw_whatsapp_settings' );
delete_option( 'mnvrz_ctw_permalink_settings' );
delete_option( 'mnvrz_ctw_native_permalink_migrated' );
delete_option( 'mnvrz_ctw_rewrite_flush_required' );
delete_option( 'mnvrz_ctw_admin_notice' );
delete_option( 'mnvrz_ctw_form_state' );
delete_option( 'mnvrz_ctw_pending_import' );
