<?php
/**
 * Uninstall routine for GEO Wetlands Core.
 *
 * Intentionally preserves all custom post types, taxonomies, and relational metadata
 * so portal content is never lost when plugins or themes are updated or replaced.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'geowetlands_core_seeded_version' );
