<?php
/**
 * Shared Taxonomies registration and default term seeding for GEO Wetlands Core.
 *
 * Registers:
 * - resource_type (kb_resource)
 * - wetland_type  (kb_resource, project, event, post)
 * - region        (kb_resource, project, event)
 * - product_type  (kb_resource, project)
 *
 * Also idempotently seeds default terms and News/Blog post categories.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers shared hierarchical taxonomies with REST API and admin columns enabled.
 *
 * @return void
 */
function geowetlands_core_register_taxonomies() {
	// 1. Resource Type (attached to kb_resource).
	register_taxonomy(
		'resource_type',
		array( 'kb_resource' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Resource Types', 'taxonomy general name', 'geowetlands-core' ),
				'singular_name'     => _x( 'Resource Type', 'taxonomy singular name', 'geowetlands-core' ),
				'search_items'      => __( 'Search Resource Types', 'geowetlands-core' ),
				'all_items'         => __( 'All Resource Types', 'geowetlands-core' ),
				'parent_item'       => __( 'Parent Resource Type', 'geowetlands-core' ),
				'parent_item_colon' => __( 'Parent Resource Type:', 'geowetlands-core' ),
				'edit_item'         => __( 'Edit Resource Type', 'geowetlands-core' ),
				'update_item'       => __( 'Update Resource Type', 'geowetlands-core' ),
				'add_new_item'      => __( 'Add New Resource Type', 'geowetlands-core' ),
				'new_item_name'     => __( 'New Resource Type Name', 'geowetlands-core' ),
				'menu_name'         => __( 'Resource Types', 'geowetlands-core' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'resource-types',
			'query_var'         => 'resource_type',
			'rewrite'           => array(
				'slug'       => 'resource-type',
				'with_front' => false,
			),
		)
	);

	// 2. Wetland Type (shared across kb_resource, project, event, post).
	register_taxonomy(
		'wetland_type',
		array( 'kb_resource', 'project', 'event', 'post' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Wetland Types', 'taxonomy general name', 'geowetlands-core' ),
				'singular_name'     => _x( 'Wetland Type', 'taxonomy singular name', 'geowetlands-core' ),
				'search_items'      => __( 'Search Wetland Types', 'geowetlands-core' ),
				'all_items'         => __( 'All Wetland Types', 'geowetlands-core' ),
				'parent_item'       => __( 'Parent Wetland Type', 'geowetlands-core' ),
				'parent_item_colon' => __( 'Parent Wetland Type:', 'geowetlands-core' ),
				'edit_item'         => __( 'Edit Wetland Type', 'geowetlands-core' ),
				'update_item'       => __( 'Update Wetland Type', 'geowetlands-core' ),
				'add_new_item'      => __( 'Add New Wetland Type', 'geowetlands-core' ),
				'new_item_name'     => __( 'New Wetland Type Name', 'geowetlands-core' ),
				'menu_name'         => __( 'Wetland Types', 'geowetlands-core' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'wetland-types',
			'query_var'         => 'wetland_type',
			'rewrite'           => array(
				'slug'       => 'wetland-type',
				'with_front' => false,
			),
		)
	);

	// 3. Region (shared across kb_resource, project, event).
	register_taxonomy(
		'region',
		array( 'kb_resource', 'project', 'event' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Regions', 'taxonomy general name', 'geowetlands-core' ),
				'singular_name'     => _x( 'Region', 'taxonomy singular name', 'geowetlands-core' ),
				'search_items'      => __( 'Search Regions', 'geowetlands-core' ),
				'all_items'         => __( 'All Regions', 'geowetlands-core' ),
				'parent_item'       => __( 'Parent Region', 'geowetlands-core' ),
				'parent_item_colon' => __( 'Parent Region:', 'geowetlands-core' ),
				'edit_item'         => __( 'Edit Region', 'geowetlands-core' ),
				'update_item'       => __( 'Update Region', 'geowetlands-core' ),
				'add_new_item'      => __( 'Add New Region', 'geowetlands-core' ),
				'new_item_name'     => __( 'New Region Name', 'geowetlands-core' ),
				'menu_name'         => __( 'Regions', 'geowetlands-core' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'regions',
			'query_var'         => 'region',
			'rewrite'           => array(
				'slug'       => 'region',
				'with_front' => false,
			),
		)
	);

	// 4. Product Type (shared across kb_resource, project).
	register_taxonomy(
		'product_type',
		array( 'kb_resource', 'project' ),
		array(
			'labels'            => array(
				'name'              => _x( 'Product Types', 'taxonomy general name', 'geowetlands-core' ),
				'singular_name'     => _x( 'Product Type', 'taxonomy singular name', 'geowetlands-core' ),
				'search_items'      => __( 'Search Product Types', 'geowetlands-core' ),
				'all_items'         => __( 'All Product Types', 'geowetlands-core' ),
				'parent_item'       => __( 'Parent Product Type', 'geowetlands-core' ),
				'parent_item_colon' => __( 'Parent Product Type:', 'geowetlands-core' ),
				'edit_item'         => __( 'Edit Product Type', 'geowetlands-core' ),
				'update_item'       => __( 'Update Product Type', 'geowetlands-core' ),
				'add_new_item'      => __( 'Add New Product Type', 'geowetlands-core' ),
				'new_item_name'     => __( 'New Product Type Name', 'geowetlands-core' ),
				'menu_name'         => __( 'Product Types', 'geowetlands-core' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'product-types',
			'query_var'         => 'product_type',
			'rewrite'           => array(
				'slug'       => 'product-type',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'geowetlands_core_register_taxonomies', 6 );

/**
 * Returns default taxonomy term definitions for idempotent seeding.
 *
 * @return array<string, array<string, array<string, string>>>
 */
function geowetlands_core_get_default_taxonomy_terms() {
	return array(
		'resource_type' => array(
			'dataset'     => array(
				'name'        => 'Dataset',
				'description' => 'Global, regional, and national geospatial wetland datasets and remote sensing products.',
			),
			'methodology' => array(
				'name'        => 'Methodology',
				'description' => 'Standardized Earth Observation protocols, classification guidelines, and validation workflows.',
			),
			'case-study'  => array(
				'name'        => 'Case Study',
				'description' => 'Applied monitoring examples, policy assessments, and wetland conservation impact stories.',
			),
			'course'      => array(
				'name'        => 'Course',
				'description' => 'Self-paced courses, webinars, tutorials, and capacity-building curricula.',
			),
			'software'    => array(
				'name'        => 'Software',
				'description' => 'Open-source algorithms, cloud processing pipelines, GIS plugins, and analytical toolboxes.',
			),
		),
		'wetland_type'  => array(
			'mangroves'        => array(
				'name'        => 'Mangroves',
				'description' => 'Intertidal forested wetlands along tropical and subtropical coastlines.',
			),
			'peatlands'        => array(
				'name'        => 'Peatlands',
				'description' => 'Carbon-rich mire, bog, fen, and tropical peat swamp ecosystems.',
			),
			'tidal-flats'      => array(
				'name'        => 'Tidal Flats',
				'description' => 'Intertidal mudflats, sandflats, and coastal sediment habitats.',
			),
			'inland-wetlands'  => array(
				'name'        => 'Inland Wetlands',
				'description' => 'Freshwater marshes, floodplains, seasonal pans, and swamps.',
			),
			'coastal-wetlands' => array(
				'name'        => 'Coastal Wetlands',
				'description' => 'Estuaries, salt marshes, lagoons, deltas, and seagrass meadows.',
			),
			'rivers-lakes'     => array(
				'name'        => 'Rivers & Lakes',
				'description' => 'Permanent and seasonal riverine corridors, lakes, and reservoirs.',
			),
		),
		'region'        => array(
			'global'         => array(
				'name'        => 'Global',
				'description' => 'Worldwide coverage across multiple continents.',
			),
			'africa'         => array(
				'name'        => 'Africa',
				'description' => 'Wetland systems across the African continent and surrounding islands.',
			),
			'asia'           => array(
				'name'        => 'Asia',
				'description' => 'Wetland systems across Asia and the Middle East.',
			),
			'europe'         => array(
				'name'        => 'Europe',
				'description' => 'European wetland basins, deltas, and northern mire complexes.',
			),
			'americas'       => array(
				'name'        => 'Americas',
				'description' => 'Wetland systems across North, Central, and South America and the Caribbean.',
			),
			'oceania'        => array(
				'name'        => 'Oceania',
				'description' => 'Wetland systems across Australia, New Zealand, and Pacific Island nations.',
			),
			'national-local' => array(
				'name'        => 'National / Local',
				'description' => 'Country-specific inventories, basin studies, and Ramsar site assessments.',
			),
		),
		'product_type'  => array(
			'extent-map'        => array(
				'name'        => 'Extent Map',
				'description' => 'Baseline wetland delineation, habitat classification, and inventory maps.',
			),
			'change-detection'  => array(
				'name'        => 'Change Detection',
				'description' => 'Multi-temporal wetland gain, loss, degradation, and restoration time series.',
			),
			'indicators'        => array(
				'name'        => 'Indicators',
				'description' => 'SDG 6.6.1, Ramsar, Kunming-Montreal GBF, and ecosystem condition metrics.',
			),
			'toolbox'           => array(
				'name'        => 'Toolbox',
				'description' => 'Operational Earth Observation processing workflows and decision-support tools.',
			),
			'training-material' => array(
				'name'        => 'Training Material',
				'description' => 'Handbooks, slide decks, Jupyter notebooks, and field guides.',
			),
			'policy-brief'      => array(
				'name'        => 'Policy Brief',
				'description' => 'Synthesis reports and policy guidance for wetland conventions and decision-makers.',
			),
		),
		'category'      => array(
			'news' => array(
				'name'        => 'News',
				'description' => 'Announcements, releases, and updates from the GEO Wetlands community.',
			),
			'blog' => array(
				'name'        => 'Blog',
				'description' => 'Field stories, technical perspectives, and interviews from wetland researchers.',
			),
		),
	);
}

/**
 * Seeds default terms across all GEO Wetlands taxonomies idempotently.
 *
 * @return void
 */
function geowetlands_core_seed_default_terms() {
	$taxonomy_map = geowetlands_core_get_default_taxonomy_terms();

	foreach ( $taxonomy_map as $taxonomy => $terms ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		foreach ( $terms as $slug => $term_data ) {
			$existing = term_exists( $slug, $taxonomy );
			if ( ! $existing ) {
				$existing = term_exists( $term_data['name'], $taxonomy );
			}

			if ( ! $existing ) {
				wp_insert_term(
					$term_data['name'],
					$taxonomy,
					array(
						'slug'        => $slug,
						'description' => $term_data['description'],
					)
				);
			}
		}
	}
}

/**
 * Returns all `resource_type` taxonomy terms in a predictable priority order,
 * with any additional custom terms appended alphabetically.
 *
 * @return array<int, WP_Term>
 */
function geowetlands_core_get_ordered_resource_types() {
	if ( ! taxonomy_exists( 'resource_type' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'resource_type',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$priority = array(
		'dataset'     => 10,
		'methodology' => 20,
		'case-study'  => 30,
		'course'      => 40,
		'tools'       => 50,
		'tool'        => 51,
		'software'    => 52,
	);

	usort(
		$terms,
		static function ( $a, $b ) use ( $priority ) {
			$pa = isset( $priority[ $a->slug ] ) ? $priority[ $a->slug ] : 100;
			$pb = isset( $priority[ $b->slug ] ) ? $priority[ $b->slug ] : 100;
			if ( $pa !== $pb ) {
				return $pa <=> $pb;
			}
			return strcasecmp( $a->name, $b->name );
		}
	);

	return $terms;
}

/**
 * Returns the WCAG AA badge color metadata for a given resource_type slug.
 *
 * @param string $slug The resource_type term slug.
 * @return array{slug: string, label: string, color: string}
 */
function geowetlands_core_get_resource_type_style( $slug ) {
	$styles = array(
		'dataset'     => array(
			'slug'  => 'dataset',
			'label' => __( 'Dataset', 'geowetlands-core' ),
			'color' => '#0D7A6D',
		),
		'methodology' => array(
			'slug'  => 'methodology',
			'label' => __( 'Methodology', 'geowetlands-core' ),
			'color' => '#0059A5',
		),
		'case-study'  => array(
			'slug'  => 'case-study',
			'label' => __( 'Case Study', 'geowetlands-core' ),
			'color' => '#2B6CB0',
		),
		'course'      => array(
			'slug'  => 'course',
			'label' => __( 'Course', 'geowetlands-core' ),
			'color' => '#7C3AED',
		),
		'tools'       => array(
			'slug'  => 'tools',
			'label' => __( 'Tools', 'geowetlands-core' ),
			'color' => '#B45309',
		),
		'tool'        => array(
			'slug'  => 'tool',
			'label' => __( 'Tool', 'geowetlands-core' ),
			'color' => '#B45309',
		),
		'software'    => array(
			'slug'  => 'software',
			'label' => __( 'Software', 'geowetlands-core' ),
			'color' => '#B45309',
		),
	);

	if ( isset( $styles[ $slug ] ) ) {
		return $styles[ $slug ];
	}

	// Deterministic WCAG AA badge colors for custom administrator-created resource types.
	$fallback_palette = array( '#0D7A6D', '#0059A5', '#2B6CB0', '#7C3AED', '#B45309', '#1E6050' );
	$palette_index    = abs( crc32( (string) $slug ) ) % count( $fallback_palette );

	return array(
		'slug'  => sanitize_key( $slug ),
		'label' => ucwords( str_replace( '-', ' ', $slug ) ),
		'color' => $fallback_palette[ $palette_index ],
	);
}
