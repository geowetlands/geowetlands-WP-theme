<?php
/**
 * Plugin Name:       GEO Wetlands Core
 * Plugin URI:        https://geowetlands.org
 * Description:       Core data model, custom post types, shared taxonomies, bidirectional relationships, REST endpoints, and dynamic blocks for the GEO Wetlands knowledge portal.
 * Version:           1.4.2
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            GEO Wetlands Initiative
 * Author URI:        https://geowetlands.org
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       geowetlands-core
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GEOWETLANDS_CORE_VERSION', '1.4.2' );
define( 'GEOWETLANDS_CORE_FILE', __FILE__ );
define( 'GEOWETLANDS_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'GEOWETLANDS_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once GEOWETLANDS_CORE_PATH . 'includes/post-types.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/taxonomies.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/meta-boxes.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/relationships.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/rest-api.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/blocks.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/demo-seeder.php';
require_once GEOWETLANDS_CORE_PATH . 'includes/updater.php';

/**
 * Runs on plugin activation: registers content types, seeds default terms, and flushes rewrite rules.
 *
 * @return void
 */
function geowetlands_core_activate() {
	geowetlands_core_register_post_types();
	geowetlands_core_register_taxonomies();
	geowetlands_core_seed_default_terms();
	update_option( 'geowetlands_core_seeded_version', GEOWETLANDS_CORE_VERSION );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'geowetlands_core_activate' );

/**
 * Runs on plugin deactivation: flushes rewrite rules cleanly.
 *
 * @return void
 */
function geowetlands_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'geowetlands_core_deactivate' );

/**
 * Ensures default taxonomy terms exist on fresh installs (including CLI or container mounts)
 * without re-creating terms that an administrator has intentionally deleted later.
 *
 * @return void
 */
function geowetlands_core_maybe_seed_terms() {
	$seeded_version = (string) get_option( 'geowetlands_core_seeded_version', '' );
	if ( '' === $seeded_version ) {
		geowetlands_core_seed_default_terms();
		update_option( 'geowetlands_core_seeded_version', GEOWETLANDS_CORE_VERSION );
	}
}
add_action( 'init', 'geowetlands_core_maybe_seed_terms', 25 );

/**
 * Includes custom post types in global site search while preserving Knowledge Base archive queries.
 *
 * @param WP_Query $query The WP_Query instance.
 * @return void
 */
function geowetlands_core_adjust_main_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_search() && empty( $query->get( 'post_type' ) ) ) {
		$query->set(
			'post_type',
			array( 'kb_resource', 'post', 'project', 'partner', 'event', 'page' )
		);
	}
}
add_action( 'pre_get_posts', 'geowetlands_core_adjust_main_queries' );
