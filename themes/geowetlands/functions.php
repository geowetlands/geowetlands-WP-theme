<?php
/**
 * GEO Wetlands Block Theme functions and definitions.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GEOWETLANDS_THEME_VERSION', '1.4.2' );

/**
 * Sets up theme defaults and registers support for WordPress Block Theme features.
 *
 * @return void
 */
function geowetlands_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);

	add_editor_style( 'assets/css/main.css' );
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'geowetlands_theme_setup' );

/**
 * Enqueues front-end styles and accessible header navigation/search scripts.
 *
 * @return void
 */
function geowetlands_enqueue_assets() {
	wp_enqueue_style(
		'geowetlands-main',
		get_theme_file_uri( 'assets/css/main.css' ),
		array(),
		GEOWETLANDS_THEME_VERSION
	);

	wp_enqueue_script(
		'geowetlands-navigation',
		get_theme_file_uri( 'assets/js/navigation.js' ),
		array(),
		GEOWETLANDS_THEME_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'geowetlands_enqueue_assets' );

/**
 * Registers custom Block Pattern categories for GEO Wetlands.
 *
 * @return void
 */
function geowetlands_register_pattern_categories() {
	register_block_pattern_category(
		'geowetlands-sections',
		array(
			'label'       => __( 'GEO Wetlands Sections', 'geowetlands' ),
			'description' => __( 'Hero search, data portals, Coordination Committee, and Knowledge Base sections.', 'geowetlands' ),
		)
	);

	register_block_pattern_category(
		'geowetlands-pages',
		array(
			'label'       => __( 'GEO Wetlands Pages', 'geowetlands' ),
			'description' => __( 'Full page layouts for About, Work Programme, Community, and Contact.', 'geowetlands' ),
		)
	);
}
add_action( 'init', 'geowetlands_register_pattern_categories' );

/**
 * Registers configurable portal URL settings (Global Wetland Watch, Wetland Atlas,
 * and Global Mangrove Watch) so administrators can update external portal URLs via
 * Settings -> Reading or REST API, in addition to editing the Portals Callout pattern.
 *
 * @return void
 */
function geowetlands_register_portal_settings() {
	register_setting(
		'reading',
		'geowetlands_gww_url',
		array(
			'type'              => 'string',
			'description'       => __( 'External URL for Global Wetland Watch portal.', 'geowetlands' ),
			'sanitize_callback' => 'esc_url_raw',
			'show_in_rest'      => true,
			'default'           => 'https://www.globalwetlandwatch.org',
		)
	);

	register_setting(
		'reading',
		'geowetlands_atlas_url',
		array(
			'type'              => 'string',
			'description'       => __( 'External URL for Wetland Atlas portal.', 'geowetlands' ),
			'sanitize_callback' => 'esc_url_raw',
			'show_in_rest'      => true,
			'default'           => 'https://atlas.geowetlands.org',
		)
	);

	register_setting(
		'reading',
		'geowetlands_gmw_url',
		array(
			'type'              => 'string',
			'description'       => __( 'External URL for Global Mangrove Watch portal.', 'geowetlands' ),
			'sanitize_callback' => 'esc_url_raw',
			'show_in_rest'      => true,
			'default'           => 'https://www.globalmangrovewatch.org',
		)
	);
}
add_action( 'init', 'geowetlands_register_portal_settings' );

/**
 * Adds Global Wetland Watch, Wetland Atlas, and Global Mangrove Watch URL fields to Settings -> Reading.
 *
 * @return void
 */
function geowetlands_register_reading_fields() {
	add_settings_section(
		'geowetlands_portals_section',
		__( 'GEO Wetlands Geospatial Portals', 'geowetlands' ),
		static function () {
			echo '<p>' . esc_html__( 'Default URLs used by the Geospatial Data Portals Callout pattern and footer links.', 'geowetlands' ) . '</p>';
		},
		'reading'
	);

	add_settings_field(
		'geowetlands_gww_url',
		__( 'Global Wetland Watch URL', 'geowetlands' ),
		static function () {
			$val = (string) get_option( 'geowetlands_gww_url', 'https://www.globalwetlandwatch.org' );
			printf(
				'<input type="url" id="geowetlands_gww_url" name="geowetlands_gww_url" value="%s" class="regular-text code" />',
				esc_attr( $val )
			);
		},
		'reading',
		'geowetlands_portals_section'
	);

	add_settings_field(
		'geowetlands_atlas_url',
		__( 'Wetland Atlas URL', 'geowetlands' ),
		static function () {
			$val = (string) get_option( 'geowetlands_atlas_url', 'https://atlas.geowetlands.org' );
			printf(
				'<input type="url" id="geowetlands_atlas_url" name="geowetlands_atlas_url" value="%s" class="regular-text code" />',
				esc_attr( $val )
			);
		},
		'reading',
		'geowetlands_portals_section'
	);

	add_settings_field(
		'geowetlands_gmw_url',
		__( 'Global Mangrove Watch URL', 'geowetlands' ),
		static function () {
			$val = (string) get_option( 'geowetlands_gmw_url', 'https://www.globalmangrovewatch.org' );
			printf(
				'<input type="url" id="geowetlands_gmw_url" name="geowetlands_gmw_url" value="%s" class="regular-text code" />',
				esc_attr( $val )
			);
		},
		'reading',
		'geowetlands_portals_section'
	);
}
add_action( 'admin_init', 'geowetlands_register_reading_fields' );

/**
 * Provides the official GEO Wetlands reed icon as a fallback favicon when no custom site icon is set.
 *
 * @param string $url     Current site icon URL.
 * @return string
 */
function geowetlands_default_site_icon( $url ) {
	if ( '' === $url ) {
		return get_theme_file_uri( 'assets/images/geo-wetlands-icon.png' );
	}
	return $url;
}
add_filter( 'get_site_icon_url', 'geowetlands_default_site_icon' );
