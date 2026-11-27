<?php
/**
 * REST API Endpoints & Shared Query Engine for GEO Wetlands Core.
 *
 * Powers both server-rendered initial views and progressive REST filtering
 * for the Knowledge Base Explorer (`geowetlands/kb-explorer`) and Events feeds.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convenience wrapper to retrieve published related WP_Post objects for templates and blocks.
 *
 * @param int    $post_id     Source post ID.
 * @param string $meta_key    Relationship meta key.
 * @param string $target_type Expected target post type.
 * @return WP_Post[]
 */
function geowetlands_core_get_related_posts( $post_id, $meta_key, $target_type ) {
	return GeoWetlands_Core_Relationships::get_related_posts( $post_id, $meta_key, $target_type );
}

/**
 * Resolves a partner identifier (post slug or positive integer ID) to a published partner post ID.
 *
 * @param string|int $partner_identifier Partner slug or numeric ID.
 * @return int Partner post ID, or 0 if not found.
 */
function geowetlands_core_resolve_partner_id( $partner_identifier ) {
	if ( is_numeric( $partner_identifier ) ) {
		$candidate_id = absint( $partner_identifier );
		$post         = get_post( $candidate_id );
		if ( $post && 'partner' === $post->post_type && 'publish' === $post->post_status ) {
			return (int) $post->ID;
		}
		return 0;
	}

	$slug = sanitize_title( (string) $partner_identifier );
	if ( '' === $slug ) {
		return 0;
	}

	$matches = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => 'partner',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	return ! empty( $matches ) ? (int) $matches[0] : 0;
}

/**
 * Sanitizes and normalizes Knowledge Base filter parameters from URL or REST request.
 *
 * @param array<string, mixed> $raw Raw associative filter parameters.
 * @return array<string, mixed>
 */
function geowetlands_core_normalize_kb_filters( $raw ) {
	$search = '';
	if ( isset( $raw['q'] ) && is_scalar( $raw['q'] ) ) {
		$search = sanitize_text_field( (string) $raw['q'] );
	} elseif ( isset( $raw['s'] ) && is_scalar( $raw['s'] ) ) {
		$search = sanitize_text_field( (string) $raw['s'] );
	}

	$sort = isset( $raw['sort'] ) && is_scalar( $raw['sort'] ) ? sanitize_key( (string) $raw['sort'] ) : 'newest';
	if ( ! in_array( $sort, array( 'newest', 'title_asc', 'updated' ), true ) ) {
		$sort = 'newest';
	}

	$per_page = isset( $raw['per_page'] ) ? absint( $raw['per_page'] ) : 12;
	if ( $per_page < 1 ) {
		$per_page = 12;
	} elseif ( $per_page > 48 ) {
		$per_page = 48;
	}

	$page = 1;
	if ( isset( $raw['kb_page'] ) ) {
		$page = max( 1, absint( $raw['kb_page'] ) );
	} elseif ( isset( $raw['page'] ) ) {
		$page = max( 1, absint( $raw['page'] ) );
	}

	return array(
		'q'             => $search,
		'resource_type' => isset( $raw['resource_type'] ) && is_scalar( $raw['resource_type'] ) ? sanitize_title( (string) $raw['resource_type'] ) : '',
		'wetland_type'  => isset( $raw['wetland_type'] ) && is_scalar( $raw['wetland_type'] ) ? sanitize_title( (string) $raw['wetland_type'] ) : '',
		'region'        => isset( $raw['region'] ) && is_scalar( $raw['region'] ) ? sanitize_title( (string) $raw['region'] ) : '',
		'product_type'  => isset( $raw['product_type'] ) && is_scalar( $raw['product_type'] ) ? sanitize_title( (string) $raw['product_type'] ) : '',
		'partner'       => isset( $raw['partner'] ) && is_scalar( $raw['partner'] ) ? sanitize_text_field( (string) $raw['partner'] ) : '',
		'sort'          => $sort,
		'per_page'      => $per_page,
		'page'          => $page,
	);
}

/**
 * Formats a single `kb_resource` post into a structured associative array for SSR and REST responses.
 *
 * @param WP_Post $post The kb_resource post object.
 * @return array<string, mixed>
 */
function geowetlands_core_format_kb_resource_item( $post ) {
	$resource_terms = get_the_terms( $post->ID, 'resource_type' );
	$wetland_terms  = get_the_terms( $post->ID, 'wetland_type' );
	$region_terms   = get_the_terms( $post->ID, 'region' );
	$product_terms  = get_the_terms( $post->ID, 'product_type' );

	$resource_types = array();
	if ( is_array( $resource_terms ) ) {
		foreach ( $resource_terms as $term ) {
			$style            = geowetlands_core_get_resource_type_style( $term->slug );
			$resource_types[] = array(
				'slug'  => $term->slug,
				'name'  => $term->name,
				'color' => $style['color'],
			);
		}
	}

	$map_simple_terms = static function ( $terms ) {
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$out[] = array(
				'slug' => $term->slug,
				'name' => $term->name,
			);
		}
		return $out;
	};

	$partner_posts = geowetlands_core_get_related_posts( $post->ID, '_gw_related_partners', 'partner' );
	$partners      = array();
	foreach ( $partner_posts as $partner_post ) {
		$partners[] = array(
			'id'    => (int) $partner_post->ID,
			'title' => get_the_title( $partner_post ),
			'slug'  => $partner_post->post_name,
			'link'  => get_permalink( $partner_post ),
		);
	}

	$raw_excerpt = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );
	$excerpt     = wp_trim_words( $raw_excerpt, 28, '…' );

	return array(
		'id'             => (int) $post->ID,
		'title'          => get_the_title( $post ),
		'slug'           => $post->post_name,
		'link'           => get_permalink( $post ),
		'excerpt'        => $excerpt,
		'date'           => get_the_date( 'Y-m-d', $post ),
		'external_url'   => (string) get_post_meta( $post->ID, '_gw_external_url', true ),
		'coverage'       => (string) get_post_meta( $post->ID, '_gw_coverage', true ),
		'license'        => (string) get_post_meta( $post->ID, '_gw_license', true ),
		'citation'       => (string) get_post_meta( $post->ID, '_gw_citation', true ),
		'resource_types' => $resource_types,
		'wetland_types'  => $map_simple_terms( $wetland_terms ),
		'regions'        => $map_simple_terms( $region_terms ),
		'product_types'  => $map_simple_terms( $product_terms ),
		'partners'       => $partners,
	);
}

/**
 * Executes a filtered Knowledge Base query and returns structured items + pagination metadata.
 *
 * @param array<string, mixed> $raw_params Filter and pagination parameters.
 * @return array{
 *   items: array<int, array<string, mixed>>,
 *   total: int,
 *   total_pages: int,
 *   page: int,
 *   per_page: int,
 *   filters: array<string, mixed>
 * }
 */
function geowetlands_core_query_kb_resources( $raw_params = array() ) {
	$filters = geowetlands_core_normalize_kb_filters( $raw_params );

	$query_args = array(
		'post_type'      => 'kb_resource',
		'post_status'    => 'publish',
		'posts_per_page' => $filters['per_page'],
		'paged'          => $filters['page'],
	);

	if ( '' !== $filters['q'] ) {
		$query_args['s'] = $filters['q'];
	}

	switch ( $filters['sort'] ) {
		case 'title_asc':
			$query_args['orderby'] = 'title';
			$query_args['order']   = 'ASC';
			break;
		case 'updated':
			$query_args['orderby'] = 'modified';
			$query_args['order']   = 'DESC';
			break;
		case 'newest':
		default:
			$query_args['orderby'] = 'date';
			$query_args['order']   = 'DESC';
			break;
	}

	$tax_clauses = array();
	$tax_keys    = array( 'resource_type', 'wetland_type', 'region', 'product_type' );
	foreach ( $tax_keys as $taxonomy ) {
		if ( '' !== $filters[ $taxonomy ] ) {
			$slugs         = array_filter( array_map( 'sanitize_title', explode( ',', $filters[ $taxonomy ] ) ) );
			$tax_clauses[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $slugs,
				'operator' => 'IN',
			);
		}
	}

	if ( ! empty( $tax_clauses ) ) {
		if ( count( $tax_clauses ) > 1 ) {
			$tax_clauses['relation'] = 'AND';
		}
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Indexed taxonomy filtering is core to KB Explorer.
		$query_args['tax_query'] = $tax_clauses;
	}

	if ( '' !== $filters['partner'] ) {
		$partner_id = geowetlands_core_resolve_partner_id( $filters['partner'] );
		if ( $partner_id > 0 ) {
			$linked_resource_ids    = GeoWetlands_Core_Relationships::get_related_ids(
				$partner_id,
				'_gw_related_kb_resources',
				'kb_resource'
			);
			$query_args['post__in'] = ! empty( $linked_resource_ids ) ? $linked_resource_ids : array( 0 );
		} else {
			$query_args['post__in'] = array( 0 );
		}
	}

	$wp_query = new WP_Query( $query_args );
	$items    = array();

	if ( $wp_query->have_posts() ) {
		foreach ( $wp_query->posts as $resource_post ) {
			$items[] = geowetlands_core_format_kb_resource_item( $resource_post );
		}
	}

	return array(
		'items'       => $items,
		'total'       => (int) $wp_query->found_posts,
		'total_pages' => max( 1, (int) $wp_query->max_num_pages ),
		'page'        => $filters['page'],
		'per_page'    => $filters['per_page'],
		'filters'     => $filters,
	);
}

/**
 * Registers custom REST API routes under `geowetlands/v1`.
 *
 * @return void
 */
function geowetlands_core_register_rest_routes() {
	register_rest_route(
		'geowetlands/v1',
		'/kb-resources',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'geowetlands_core_rest_get_kb_resources',
			'args'                => array(
				'q'             => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'default'           => '',
				),
				'resource_type' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_title',
					'default'           => '',
				),
				'wetland_type'  => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_title',
					'default'           => '',
				),
				'region'        => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_title',
					'default'           => '',
				),
				'product_type'  => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_title',
					'default'           => '',
				),
				'partner'       => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
					'default'           => '',
				),
				'sort'          => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
					'default'           => 'newest',
				),
				'per_page'      => array(
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
					'default'           => 12,
				),
				'page'          => array(
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
					'default'           => 1,
				),
			),
		)
	);

	register_rest_route(
		'geowetlands/v1',
		'/events',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback'            => 'geowetlands_core_rest_get_events',
			'args'                => array(
				'scope'    => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_key',
					'default'           => 'upcoming',
				),
				'per_page' => array(
					'type'              => 'integer',
					'sanitize_callback' => 'absint',
					'default'           => 10,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'geowetlands_core_register_rest_routes' );

/**
 * Handles GET `/wp-json/geowetlands/v1/kb-resources`.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response
 */
function geowetlands_core_rest_get_kb_resources( $request ) {
	$result   = geowetlands_core_query_kb_resources( $request->get_params() );
	$response = new WP_REST_Response( $result, 200 );
	$response->header( 'X-WP-Total', (string) $result['total'] );
	$response->header( 'X-WP-TotalPages', (string) $result['total_pages'] );
	return $response;
}

/**
 * Queries upcoming or past Event posts sorted by `_gw_start_date`.
 *
 * @param string $scope 'upcoming' (_gw_start_date >= today ASC) or 'past' (_gw_start_date < today DESC).
 * @param int    $limit Maximum number of events to return.
 * @return WP_Post[]
 */
function geowetlands_core_query_events_by_scope( $scope = 'upcoming', $limit = 6 ) {
	$today      = current_time( 'Y-m-d' );
	$is_past    = 'past' === $scope;
	$comparison = $is_past ? '<' : '>=';
	$order      = $is_past ? 'DESC' : 'ASC';

	$query = new WP_Query(
		array(
			'post_type'      => 'event',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, min( 50, absint( $limit ) ) ),
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Event start date sorting requires _gw_start_date meta_key.
			'meta_key'       => '_gw_start_date',
			'orderby'        => 'meta_value',
			'order'          => $order,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required ISO date comparison for event scheduling.
			'meta_query'     => array(
				array(
					'key'     => '_gw_start_date',
					'value'   => $today,
					'compare' => $comparison,
					'type'    => 'CHAR',
				),
			),
		)
	);

	return $query->posts;
}

/**
 * Handles GET `/wp-json/geowetlands/v1/events`.
 *
 * @param WP_REST_Request $request Incoming REST request.
 * @return WP_REST_Response
 */
function geowetlands_core_rest_get_events( $request ) {
	$scope    = 'past' === $request->get_param( 'scope' ) ? 'past' : 'upcoming';
	$per_page = max( 1, min( 50, absint( $request->get_param( 'per_page' ) ) ) );
	$posts    = geowetlands_core_query_events_by_scope( $scope, $per_page );
	$items    = array();

	foreach ( $posts as $event_post ) {
		$items[] = array(
			'id'               => (int) $event_post->ID,
			'title'            => get_the_title( $event_post ),
			'link'             => get_permalink( $event_post ),
			'excerpt'          => wp_trim_words( has_excerpt( $event_post ) ? $event_post->post_excerpt : wp_strip_all_tags( $event_post->post_content ), 24, '…' ),
			'start_date'       => (string) get_post_meta( $event_post->ID, '_gw_start_date', true ),
			'end_date'         => (string) get_post_meta( $event_post->ID, '_gw_end_date', true ),
			'location'         => (string) get_post_meta( $event_post->ID, '_gw_location', true ),
			'registration_url' => (string) get_post_meta( $event_post->ID, '_gw_registration_url', true ),
		);
	}

	return new WP_REST_Response(
		array(
			'scope' => $scope,
			'items' => $items,
		),
		200
	);
}
