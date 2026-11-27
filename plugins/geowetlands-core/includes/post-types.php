<?php
/**
 * Custom Post Types registration for GEO Wetlands Core.
 *
 * Registers:
 * - kb_resource (/knowledge-base/)
 * - partner     (/partners/)
 * - project     (/projects/)
 * - event       (/events/)
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers all GEO Wetlands custom post types with full REST API support.
 *
 * @return void
 */
function geowetlands_core_register_post_types() {
	$common_supports = array(
		'title',
		'editor',
		'excerpt',
		'thumbnail',
		'revisions',
		'custom-fields',
	);

	// 1. Knowledge Resources (kb_resource) — Archive: /knowledge-base/.
	register_post_type(
		'kb_resource',
		array(
			'labels'            => array(
				'name'                  => _x( 'Knowledge Resources', 'Post type general name', 'geowetlands-core' ),
				'singular_name'         => _x( 'Knowledge Resource', 'Post type singular name', 'geowetlands-core' ),
				'menu_name'             => _x( 'Knowledge Base', 'Admin Menu text', 'geowetlands-core' ),
				'name_admin_bar'        => _x( 'Knowledge Resource', 'Add New on Toolbar', 'geowetlands-core' ),
				'add_new'               => __( 'Add New', 'geowetlands-core' ),
				'add_new_item'          => __( 'Add New Knowledge Resource', 'geowetlands-core' ),
				'new_item'              => __( 'New Knowledge Resource', 'geowetlands-core' ),
				'edit_item'             => __( 'Edit Knowledge Resource', 'geowetlands-core' ),
				'view_item'             => __( 'View Knowledge Resource', 'geowetlands-core' ),
				'all_items'             => __( 'All Resources', 'geowetlands-core' ),
				'search_items'          => __( 'Search Knowledge Resources', 'geowetlands-core' ),
				'not_found'             => __( 'No knowledge resources found.', 'geowetlands-core' ),
				'not_found_in_trash'    => __( 'No knowledge resources found in Trash.', 'geowetlands-core' ),
				'archives'              => __( 'Knowledge Base', 'geowetlands-core' ),
				'featured_image'        => __( 'Resource Preview Image', 'geowetlands-core' ),
				'set_featured_image'    => __( 'Set resource preview image', 'geowetlands-core' ),
				'remove_featured_image' => __( 'Remove resource preview image', 'geowetlands-core' ),
			),
			'description'       => __( 'Earth Observation datasets, methodologies, case studies, courses, and open-source software for wetland monitoring.', 'geowetlands-core' ),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'kb-resources',
			'menu_position'     => 20,
			'menu_icon'         => 'dashicons-book-alt',
			'has_archive'       => 'knowledge-base',
			'rewrite'           => array(
				'slug'       => 'knowledge-base',
				'with_front' => false,
			),
			'supports'          => $common_supports,
			'capability_type'   => 'post',
			'map_meta_cap'      => true,
		)
	);

	// 2. Partners (partner) — Archive: /partners/.
	register_post_type(
		'partner',
		array(
			'labels'            => array(
				'name'                  => _x( 'Partners', 'Post type general name', 'geowetlands-core' ),
				'singular_name'         => _x( 'Partner', 'Post type singular name', 'geowetlands-core' ),
				'menu_name'             => _x( 'Partners', 'Admin Menu text', 'geowetlands-core' ),
				'name_admin_bar'        => _x( 'Partner', 'Add New on Toolbar', 'geowetlands-core' ),
				'add_new'               => __( 'Add New', 'geowetlands-core' ),
				'add_new_item'          => __( 'Add New Partner', 'geowetlands-core' ),
				'new_item'              => __( 'New Partner', 'geowetlands-core' ),
				'edit_item'             => __( 'Edit Partner', 'geowetlands-core' ),
				'view_item'             => __( 'View Partner', 'geowetlands-core' ),
				'all_items'             => __( 'All Partners', 'geowetlands-core' ),
				'search_items'          => __( 'Search Partners', 'geowetlands-core' ),
				'not_found'             => __( 'No partners found.', 'geowetlands-core' ),
				'not_found_in_trash'    => __( 'No partners found in Trash.', 'geowetlands-core' ),
				'archives'              => __( 'Partner Directory', 'geowetlands-core' ),
				'featured_image'        => __( 'Organization Logo', 'geowetlands-core' ),
				'set_featured_image'    => __( 'Set organization logo', 'geowetlands-core' ),
				'remove_featured_image' => __( 'Remove organization logo', 'geowetlands-core' ),
			),
			'description'       => __( 'Partner organizations and Coordination Committee members contributing to GEO Wetlands.', 'geowetlands-core' ),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'partners',
			'menu_position'     => 21,
			'menu_icon'         => 'dashicons-networking',
			'has_archive'       => 'partners',
			'rewrite'           => array(
				'slug'       => 'partners',
				'with_front' => false,
			),
			'supports'          => $common_supports,
			'capability_type'   => 'post',
			'map_meta_cap'      => true,
		)
	);

	// 3. Projects (project) — Archive: /projects/.
	register_post_type(
		'project',
		array(
			'labels'            => array(
				'name'               => _x( 'Projects', 'Post type general name', 'geowetlands-core' ),
				'singular_name'      => _x( 'Project', 'Post type singular name', 'geowetlands-core' ),
				'menu_name'          => _x( 'Projects', 'Admin Menu text', 'geowetlands-core' ),
				'name_admin_bar'     => _x( 'Project', 'Add New on Toolbar', 'geowetlands-core' ),
				'add_new'            => __( 'Add New', 'geowetlands-core' ),
				'add_new_item'       => __( 'Add New Project', 'geowetlands-core' ),
				'new_item'           => __( 'New Project', 'geowetlands-core' ),
				'edit_item'          => __( 'Edit Project', 'geowetlands-core' ),
				'view_item'          => __( 'View Project', 'geowetlands-core' ),
				'all_items'          => __( 'All Projects', 'geowetlands-core' ),
				'search_items'       => __( 'Search Projects', 'geowetlands-core' ),
				'not_found'          => __( 'No projects found.', 'geowetlands-core' ),
				'not_found_in_trash' => __( 'No projects found in Trash.', 'geowetlands-core' ),
				'archives'           => __( 'Projects', 'geowetlands-core' ),
			),
			'description'       => __( 'Collaborative Earth Observation research and implementation projects across the GEO Wetlands network.', 'geowetlands-core' ),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'projects',
			'menu_position'     => 22,
			'menu_icon'         => 'dashicons-admin-site-alt3',
			'has_archive'       => 'projects',
			'rewrite'           => array(
				'slug'       => 'projects',
				'with_front' => false,
			),
			'supports'          => $common_supports,
			'capability_type'   => 'post',
			'map_meta_cap'      => true,
		)
	);

	// 4. Events (event) — Archive: /events/.
	register_post_type(
		'event',
		array(
			'labels'            => array(
				'name'               => _x( 'Events', 'Post type general name', 'geowetlands-core' ),
				'singular_name'      => _x( 'Event', 'Post type singular name', 'geowetlands-core' ),
				'menu_name'          => _x( 'Events', 'Admin Menu text', 'geowetlands-core' ),
				'name_admin_bar'     => _x( 'Event', 'Add New on Toolbar', 'geowetlands-core' ),
				'add_new'            => __( 'Add New', 'geowetlands-core' ),
				'add_new_item'       => __( 'Add New Event', 'geowetlands-core' ),
				'new_item'           => __( 'New Event', 'geowetlands-core' ),
				'edit_item'          => __( 'Edit Event', 'geowetlands-core' ),
				'view_item'          => __( 'View Event', 'geowetlands-core' ),
				'all_items'          => __( 'All Events', 'geowetlands-core' ),
				'search_items'       => __( 'Search Events', 'geowetlands-core' ),
				'not_found'          => __( 'No events found.', 'geowetlands-core' ),
				'not_found_in_trash' => __( 'No events found in Trash.', 'geowetlands-core' ),
				'archives'           => __( 'Events', 'geowetlands-core' ),
			),
			'description'       => __( 'Conferences, workshops, webinars, and training sessions hosted or co-organized by GEO Wetlands.', 'geowetlands-core' ),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'events',
			'menu_position'     => 23,
			'menu_icon'         => 'dashicons-calendar-alt',
			'has_archive'       => 'events',
			'rewrite'           => array(
				'slug'       => 'events',
				'with_front' => false,
			),
			'supports'          => $common_supports,
			'capability_type'   => 'post',
			'map_meta_cap'      => true,
		)
	);
}
add_action( 'init', 'geowetlands_core_register_post_types', 5 );
