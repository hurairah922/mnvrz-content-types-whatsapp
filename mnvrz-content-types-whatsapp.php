<?php
/**
 * Plugin Name: MNVRZ Content Types & WhatsApp Button
 * Description: Manages custom post types, taxonomies, standard post URL prefixes, and a configurable WhatsApp floating chat button.
 * Version: 1.2.0
 * Author: Maneuvrez
 * Author URI: https://www.maneuvrez.com
 * Text Domain: mnvrz-content-types-whatsapp
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package MNVRZContentTypesWhatsApp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MNVRZ_CTW_VERSION', '1.2.0' );
define( 'MNVRZ_CTW_PLUGIN_FILE', __FILE__ );
define( 'MNVRZ_CTW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MNVRZ_CTW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MNVRZ_CTW_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'MNVRZ_CTW_TEXT_DOMAIN', 'mnvrz-content-types-whatsapp' );
define( 'MNVRZ_CTW_CPT_OPTION', 'mnvrz_ctw_cpt_definitions' );
define( 'MNVRZ_CTW_TAXONOMY_OPTION', 'mnvrz_ctw_taxonomy_definitions' );
define( 'MNVRZ_CTW_WHATSAPP_OPTION', 'mnvrz_ctw_whatsapp_settings' );
define( 'MNVRZ_CTW_PERMALINK_OPTION', 'mnvrz_ctw_permalink_settings' );
define( 'MNVRZ_CTW_NATIVE_PERMALINK_MIGRATION_OPTION', 'mnvrz_ctw_native_permalink_migrated' );
define( 'MNVRZ_CTW_REWRITE_FLAG_OPTION', 'mnvrz_ctw_rewrite_flush_required' );
define( 'MNVRZ_CTW_ADMIN_NOTICE_OPTION', 'mnvrz_ctw_admin_notice' );
define( 'MNVRZ_CTW_FORM_STATE_OPTION', 'mnvrz_ctw_form_state' );
define( 'MNVRZ_CTW_PENDING_IMPORT_OPTION', 'mnvrz_ctw_pending_import' );

require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-cpt-manager.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-taxonomy-manager.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-whatsapp.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-permalinks.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-admin.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-activator.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-deactivator.php';
require_once MNVRZ_CTW_PLUGIN_DIR . 'includes/class-mnvrz-ctw-plugin.php';

register_activation_hook( __FILE__, array( 'MNVRZ_CTW_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MNVRZ_CTW_Deactivator', 'deactivate' ) );

/**
 * Boots the plugin singleton.
 *
 * @return MNVRZ_CTW_Plugin
 */
function mnvrz_ctw_plugin() {
	return MNVRZ_CTW_Plugin::get_instance();
}

mnvrz_ctw_plugin();
