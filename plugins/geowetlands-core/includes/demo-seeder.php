<?php
/**
 * Portal Pages & Realistic GEO Wetlands Sample Content Seeder.
 *
 * Provides idempotent portal page provisioning and sample content seeding via:
 * - WP-CLI: `wp geowetlands seed`
 * - WP Admin: Tools -> GEO Wetlands Setup
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensures standard GEO Wetlands static pages exist and configures Reading settings.
 *
 * @return array<string, int> Map of page slug => post ID.
 */
function geowetlands_core_provision_portal_pages() {
	$pages_spec = array(
		'home'           => array(
			'title'   => __( 'Home', 'geowetlands-core' ),
			'content' => '',
		),
		'about'          => array(
			'title'   => __( 'About GEO Wetlands', 'geowetlands-core' ),
			'content' => '<!-- wp:pattern {"slug":"geowetlands/about-overview"} /-->',
		),
		'work-programme' => array(
			'title'   => __( 'Work Programme', 'geowetlands-core' ),
			'content' => '<!-- wp:pattern {"slug":"geowetlands/work-programme-tasks"} /-->',
		),
		'community'      => array(
			'title'   => __( 'Community', 'geowetlands-core' ),
			'content' => '',
		),
		'contact'        => array(
			'title'   => __( 'Contact', 'geowetlands-core' ),
			'content' => '',
		),
		'news-blogs'     => array(
			'title'   => __( 'News & Blogs', 'geowetlands-core' ),
			'content' => '',
		),
		'privacy-policy' => array(
			'title'   => __( 'Privacy Policy', 'geowetlands-core' ),
			'content' => '<!-- wp:paragraph --><p>GEO Wetlands respects the privacy of visitors, researchers, and partner organizations using geowetlands.org. Personal contact details submitted via inquiry forms are used solely to respond to requests and coordinate GEO Wetlands community activities.</p><!-- /wp:paragraph -->',
		),
		'cookie-policy'  => array(
			'title'   => __( 'Cookie Policy', 'geowetlands-core' ),
			'content' => '<!-- wp:paragraph --><p>This website uses strictly necessary session cookies required by WordPress for security and accessibility preferences. We do not sell personal data or deploy third-party advertising trackers.</p><!-- /wp:paragraph -->',
		),
	);

	$created_ids = array();
	foreach ( $pages_spec as $slug => $spec ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			if ( 'publish' !== $existing->post_status ) {
				wp_update_post(
					array(
						'ID'          => $existing->ID,
						'post_status' => 'publish',
					)
				);
			}
			$created_ids[ $slug ] = (int) $existing->ID;
			continue;
		}

		$inserted_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $spec['title'],
				'post_content' => $spec['content'],
			)
		);

		if ( ! is_wp_error( $inserted_id ) && $inserted_id > 0 ) {
			$created_ids[ $slug ] = (int) $inserted_id;
		}
	}

	if ( ! empty( $created_ids['home'] ) && ! empty( $created_ids['news-blogs'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $created_ids['home'] );
		update_option( 'page_for_posts', $created_ids['news-blogs'] );
	}

	if ( ! empty( $created_ids['privacy-policy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $created_ids['privacy-policy'] );
	}

	return $created_ids;
}

/**
 * Idempotently seeds realistic GEO Wetlands Partners, Projects, Knowledge Resources, Events, and News/Blogs.
 *
 * @return array<string, int> Summary counts of seeded or verified entities.
 */
function geowetlands_core_seed_demo_content() {
	geowetlands_core_seed_default_terms();
	$pages = geowetlands_core_provision_portal_pages();

	$upsert_post = static function ( $post_type, $slug, $title, $excerpt, $content ) {
		$existing = get_posts(
			array(
				'name'           => $slug,
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => $post_type,
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $title,
				'post_excerpt' => $excerpt,
				'post_content' => '<!-- wp:paragraph --><p>' . wp_kses_post( $content ) . '</p><!-- /wp:paragraph -->',
			)
		);

		return is_wp_error( $post_id ) ? 0 : (int) $post_id;
	};

	// 1. Partners.
	$partners_data = array(
		'university-of-bonn'     => array(
			'title' => 'University of Bonn (ZFL)',
			'role'  => 'GEO Wetlands Co-Lead & Secretariat Host',
			'url'   => 'https://www.zfl.uni-bonn.de',
			'cc'    => '1',
			'desc'  => 'Center for Remote Sensing of Land Surfaces (ZFL) coordinating Earth Observation research and Secretariat operations for GEO Wetlands.',
		),
		'wetlands-international' => array(
			'title' => 'Wetlands International',
			'role'  => 'Coordination Committee · Global Mangrove & Peatland Policy',
			'url'   => 'https://www.wetlands.org',
			'cc'    => '1',
			'desc'  => 'Global not-for-profit organization dedicated to the conservation and restoration of wetlands for people and nature.',
		),
		'ramsar-secretariat'     => array(
			'title' => 'Convention on Wetlands Secretariat',
			'role'  => 'Coordination Committee · Intergovernmental Policy Link',
			'url'   => 'https://www.ramsar.org',
			'cc'    => '1',
			'desc'  => 'Intergovernmental treaty secretariat providing the policy framework for national wetland inventories and SDG 6.6.1 reporting.',
		),
		'unep-DHI'               => array(
			'title' => 'UNEP-DHI Centre on Water and Environment',
			'role'  => 'Coordination Committee · Global Wetland Watch Co-Lead',
			'url'   => 'https://www.unepdhi.org',
			'cc'    => '1',
			'desc'  => 'United Nations Environment Programme centre advancing operational freshwater and wetland Earth Observation platforms.',
		),
		'jaxa-eorc'              => array(
			'title' => 'JAXA Earth Observation Research Center',
			'role'  => 'L-Band SAR & Global Mangrove Watch Partner',
			'url'   => 'https://www.eorc.jaxa.jp',
			'cc'    => '0',
			'desc'  => 'Provides ALOS/PALSAR radar mosaics supporting global forested wetland and mangrove monitoring.',
		),
	);

	$partner_ids = array();
	foreach ( $partners_data as $slug => $item ) {
		$pid = $upsert_post( 'partner', $slug, $item['title'], $item['desc'], $item['desc'] );
		if ( $pid > 0 ) {
			update_post_meta( $pid, '_gw_short_role', $item['role'] );
			update_post_meta( $pid, '_gw_website_url', $item['url'] );
			update_post_meta( $pid, '_gw_is_coordination_committee', $item['cc'] );
			$partner_ids[ $slug ] = $pid;
		}
	}

	// 2. Projects.
	$projects_data = array(
		'global-wetland-watch-initiative' => array(
			'title'     => 'Global Wetland Watch (GWW)',
			'timeframe' => '2022–2027',
			'status'    => 'active',
			'funder'    => 'UNEP / Google / GEO Wetlands Consortium',
			'url'       => 'https://www.globalwetlandwatch.org',
			'wetlands'  => array( 'inland-wetlands', 'coastal-wetlands', 'rivers-lakes' ),
			'regions'   => array( 'global' ),
			'products'  => array( 'extent-map', 'change-detection', 'indicators' ),
			'desc'      => 'Operational global Earth Observation system delivering high-resolution wetland extent, seasonal water dynamics, and SDG 6.6.1 national reporting indicators.',
		),
		'global-mangrove-watch'           => array(
			'title'     => 'Global Mangrove Watch Consortium',
			'timeframe' => '2018–2026',
			'status'    => 'active',
			'funder'    => 'Oak Foundation / DOB Ecology / JAXA',
			'url'       => 'https://www.globalmangrovewatch.org',
			'wetlands'  => array( 'mangroves', 'coastal-wetlands' ),
			'regions'   => array( 'global' ),
			'products'  => array( 'extent-map', 'change-detection', 'toolbox' ),
			'desc'      => 'Open-access remote sensing platform delivering annual mangrove extent, biomass, and real-time disturbance alerts for coastal conservation.',
		),
		'swos-satellite-wetland-service'  => array(
			'title'     => 'SWOS — Satellite-based Wetland Observation Service',
			'timeframe' => '2015–2019',
			'status'    => 'completed',
			'funder'    => 'European Union Horizon 2020',
			'url'       => 'https://geowetlands.org',
			'wetlands'  => array( 'inland-wetlands', 'peatlands', 'coastal-wetlands' ),
			'regions'   => array( 'europe', 'africa' ),
			'products'  => array( 'toolbox', 'indicators' ),
			'desc'      => 'Foundational Horizon 2020 project that developed the GEO-Wetlands portal architecture and Sentinel-based wetland mapping toolbox.',
		),
	);

	$project_ids = array();
	foreach ( $projects_data as $slug => $proj ) {
		$prid = $upsert_post( 'project', $slug, $proj['title'], $proj['desc'], $proj['desc'] );
		if ( $prid > 0 ) {
			update_post_meta( $prid, '_gw_timeframe', $proj['timeframe'] );
			update_post_meta( $prid, '_gw_status', $proj['status'] );
			update_post_meta( $prid, '_gw_funder', $proj['funder'] );
			update_post_meta( $prid, '_gw_website_url', $proj['url'] );
			wp_set_object_terms( $prid, $proj['wetlands'], 'wetland_type' );
			wp_set_object_terms( $prid, $proj['regions'], 'region' );
			wp_set_object_terms( $prid, $proj['products'], 'product_type' );
			$project_ids[ $slug ] = $prid;
		}
	}

	// 3. Knowledge Resources across all 5 resource_types.
	$kb_data = array(
		'global-mangrove-watch-v3-dataset'    => array(
			'title'    => 'Global Mangrove Watch Extent & Change (v3.0)',
			'type'     => 'dataset',
			'wetlands' => array( 'mangroves', 'coastal-wetlands' ),
			'regions'  => array( 'global' ),
			'products' => array( 'extent-map', 'change-detection' ),
			'url'      => 'https://zenodo.org/records/6894273',
			'coverage' => 'Global · 1996–2020 · 25m · v3.0',
			'license'  => 'CC BY 4.0 · Open Access',
			'citation' => 'Bunting, P., Rosenqvist, A., Hilarides, L., et al. (2022). Global Mangrove Extent Change 1996–2020: Global Mangrove Watch Version 3.0. Remote Sensing, 14(15), 3657.',
			'partners' => array( 'wetlands-international', 'jaxa-eorc' ),
			'projects' => array( 'global-mangrove-watch' ),
			'desc'     => 'High-resolution baseline maps and multi-decadal time series of global mangrove forest extent derived from L-band SAR and optical Earth Observation imagery.',
		),
		'ramsar-eo-national-inventory-guide'  => array(
			'title'    => 'Earth Observation Guidelines for National Wetland Inventories',
			'type'     => 'methodology',
			'wetlands' => array( 'inland-wetlands', 'peatlands', 'coastal-wetlands' ),
			'regions'  => array( 'global', 'national-local' ),
			'products' => array( 'indicators', 'policy-brief' ),
			'url'      => 'https://www.ramsar.org',
			'coverage' => 'Global · Sentinel-1/2 & Landsat · 2024 Edition',
			'license'  => 'CC BY-NC-SA 4.0',
			'citation' => 'GEO Wetlands & Convention on Wetlands Secretariat (2024). Step-by-Step Earth Observation Protocol for National Wetland Inventories and SDG 6.6.1.',
			'partners' => array( 'ramsar-secretariat', 'university-of-bonn' ),
			'projects' => array( 'global-wetland-watch-initiative' ),
			'desc'     => 'Standardized technical protocol guiding national focal points through hierarchical wetland classification, accuracy validation, and SDG 6.6.1 reporting.',
		),
		'east-african-rift-valley-case-study' => array(
			'title'    => 'Hydrological Dynamics of East African Rift Valley Wetlands',
			'type'     => 'case-study',
			'wetlands' => array( 'inland-wetlands', 'rivers-lakes' ),
			'regions'  => array( 'africa' ),
			'products' => array( 'change-detection', 'policy-brief' ),
			'url'      => 'https://www.globalwetlandwatch.org',
			'coverage' => 'East Africa · 2016–2025 · 10m',
			'license'  => 'CC BY 4.0',
			'citation' => 'Center for Remote Sensing of Land Surfaces & UNEP-DHI (2025). Seasonal Inundation and Catchment Pressures in Rift Valley Ramsar Sites.',
			'partners' => array( 'university-of-bonn', 'unep-DHI' ),
			'projects' => array( 'global-wetland-watch-initiative', 'swos-satellite-wetland-service' ),
			'desc'     => 'Applied assessment combining Sentinel-1 radar time series and Sentinel-2 vegetation indices to support transboundary basin management in East Africa.',
		),
		'peatland-sar-monitoring-course'      => array(
			'title'    => 'SAR & Optical Peatland Moisture Monitoring Self-Paced Course',
			'type'     => 'course',
			'wetlands' => array( 'peatlands' ),
			'regions'  => array( 'europe', 'asia', 'global' ),
			'products' => array( 'training-material' ),
			'url'      => 'https://geowetlands.org',
			'coverage' => '6 Modules · Jupyter Notebooks & QGIS · v2.1',
			'license'  => 'CC BY 4.0 · Free Registration',
			'citation' => 'GEO Wetlands Capacity Building Task Team (2025). Practical Radar & Optical Monitoring for Peatland Restoration.',
			'partners' => array( 'university-of-bonn', 'wetlands-international' ),
			'projects' => array( 'global-wetland-watch-initiative' ),
			'desc'     => 'Hands-on training curriculum covering Sentinel-1 backscatter preprocessing, water-table proxy estimation, and rewetting verification for peatlands.',
		),
		'geowetlands-eo-classification-suite' => array(
			'title'    => 'PyWetlands EO — Cloud-Native Wetland Classification Toolbox',
			'type'     => 'software',
			'wetlands' => array( 'tidal-flats', 'inland-wetlands', 'coastal-wetlands' ),
			'regions'  => array( 'global' ),
			'products' => array( 'toolbox' ),
			'url'      => 'https://github.com/geowetlands',
			'coverage' => 'Python 3.11+ · STAC / OpenEO · v1.4.0',
			'license'  => 'MIT License · Open Source',
			'citation' => 'GEO Wetlands Technical Working Group (2025). PyWetlands EO: Reproducible STAC and OpenEO Workflows for Wetland Mapping.',
			'partners' => array( 'unep-DHI', 'university-of-bonn' ),
			'projects' => array( 'global-wetland-watch-initiative', 'swos-satellite-wetland-service' ),
			'desc'     => 'Open-source Python package and QGIS processing scripts for reproducible wetland delineation using STAC catalogs, Random Forest, and temporal harmonic features.',
		),
	);

	$kb_ids = array();
	foreach ( $kb_data as $slug => $res ) {
		$rid = $upsert_post( 'kb_resource', $slug, $res['title'], $res['desc'], $res['desc'] );
		if ( $rid > 0 ) {
			update_post_meta( $rid, '_gw_external_url', $res['url'] );
			update_post_meta( $rid, '_gw_coverage', $res['coverage'] );
			update_post_meta( $rid, '_gw_license', $res['license'] );
			update_post_meta( $rid, '_gw_citation', $res['citation'] );
			wp_set_object_terms( $rid, array( $res['type'] ), 'resource_type' );
			wp_set_object_terms( $rid, $res['wetlands'], 'wetland_type' );
			wp_set_object_terms( $rid, $res['regions'], 'region' );
			wp_set_object_terms( $rid, $res['products'], 'product_type' );

			$linked_p_ids = array();
			foreach ( $res['partners'] as $pslug ) {
				if ( isset( $partner_ids[ $pslug ] ) ) {
					$linked_p_ids[] = $partner_ids[ $pslug ];
				}
			}
			$linked_pr_ids = array();
			foreach ( $res['projects'] as $prslug ) {
				if ( isset( $project_ids[ $prslug ] ) ) {
					$linked_pr_ids[] = $project_ids[ $prslug ];
				}
			}

			GeoWetlands_Core_Relationships::sync_relationship( $rid, '_gw_related_partners', $linked_p_ids );
			GeoWetlands_Core_Relationships::sync_relationship( $rid, '_gw_related_projects', $linked_pr_ids );
			$kb_ids[ $slug ] = $rid;
		}
	}

	// Sync Partner <-> Project links as well.
	if ( isset( $project_ids['global-wetland-watch-initiative'] ) ) {
		GeoWetlands_Core_Relationships::sync_relationship(
			$project_ids['global-wetland-watch-initiative'],
			'_gw_related_partners',
			array_values( array_intersect_key( $partner_ids, array_flip( array( 'unep-DHI', 'university-of-bonn', 'ramsar-secretariat', 'wetlands-international' ) ) ) )
		);
	}
	if ( isset( $project_ids['global-mangrove-watch'] ) ) {
		GeoWetlands_Core_Relationships::sync_relationship(
			$project_ids['global-mangrove-watch'],
			'_gw_related_partners',
			array_values( array_intersect_key( $partner_ids, array_flip( array( 'wetlands-international', 'jaxa-eorc' ) ) ) )
		);
	}

	// 4. Events (2 upcoming + 2 past relative to current date).
	$future_1 = gmdate( 'Y-m-d', strtotime( '+25 days' ) );
	$future_2 = gmdate( 'Y-m-d', strtotime( '+27 days' ) );
	$future_3 = gmdate( 'Y-m-d', strtotime( '+65 days' ) );
	$past_1   = gmdate( 'Y-m-d', strtotime( '-45 days' ) );
	$past_2   = gmdate( 'Y-m-d', strtotime( '-140 days' ) );

	$events_data = array(
		'geo-wetlands-annual-symposium'             => array(
			'title'    => 'GEO Wetlands Global Earth Observation Symposium',
			'start'    => $future_1,
			'end'      => $future_2,
			'location' => 'Bonn, Germany & Hybrid',
			'url'      => 'https://geowetlands.org',
			'desc'     => 'Annual technical plenary bringing together national wetland inventory leads, space agencies, and conservation practitioners.',
		),
		'global-wetland-watch-training-webinar'     => array(
			'title'    => 'Global Wetland Watch National Reporting Webinar (SDG 6.6.1)',
			'start'    => $future_3,
			'end'      => $future_3,
			'location' => 'Online',
			'url'      => 'https://www.globalwetlandwatch.org',
			'desc'     => 'Interactive hands-on training session demonstrating national wetland extent and water-body indicator extraction.',
		),
		'cop-wetlands-earth-observation-side-event' => array(
			'title'    => 'Earth Observation for Kunming-Montreal Target 2 & Ramsar Reporting',
			'start'    => $past_1,
			'end'      => $past_1,
			'location' => 'Geneva, Switzerland',
			'url'      => 'https://www.ramsar.org',
			'desc'     => 'Joint policy-science side event highlighting harmonized wetland restoration monitoring indicators.',
		),
		'mangrove-sar-workshop'                     => array(
			'title'    => 'L-Band SAR & Cloud Computing Workshop for Coastal Wetlands',
			'start'    => $past_2,
			'end'      => $past_2,
			'location' => 'Online',
			'url'      => 'https://www.globalmangrovewatch.org',
			'desc'     => 'Technical workshop on ALOS-2/4 radar mosaics and Sentinel-2 fusion for coastal mangrove and tidal flat mapping.',
		),
	);

	foreach ( $events_data as $slug => $ev ) {
		$eid = $upsert_post( 'event', $slug, $ev['title'], $ev['desc'], $ev['desc'] );
		if ( $eid > 0 ) {
			update_post_meta( $eid, '_gw_start_date', $ev['start'] );
			update_post_meta( $eid, '_gw_end_date', $ev['end'] );
			update_post_meta( $eid, '_gw_location', $ev['location'] );
			update_post_meta( $eid, '_gw_registration_url', $ev['url'] );
		}
	}

	// 5. Standard Posts (News & Blog).
	$news_cat = get_term_by( 'slug', 'news', 'category' );
	$blog_cat = get_term_by( 'slug', 'blog', 'category' );

	$posts_data = array(
		'global-wetland-watch-v2-release'      => array(
			'title'   => 'Global Wetland Watch Expands Sub-Seasonal Hydrological Indicators to 180+ Countries',
			'cat_id'  => $news_cat ? (int) $news_cat->term_id : 0,
			'wetland' => array( 'inland-wetlands', 'rivers-lakes' ),
			'desc'    => 'The GEO Wetlands community announces expanded national statistics and cloud-free optical/radar composites supporting SDG 6.6.1 focal points worldwide.',
		),
		'field-validation-peatland-rewetting'  => array(
			'title'   => 'Bridging Satellite Radar and In-Situ Piezometers for Peatland Rewetting Verification',
			'cat_id'  => $blog_cat ? (int) $blog_cat->term_id : 0,
			'wetland' => array( 'peatlands' ),
			'desc'    => 'Lessons learned from twelve European and Southeast Asian pilot sites calibrating Sentinel-1 backscatter anomalies against ground water-table loggers.',
		),
		'new-open-eo-workflows-coastal-deltas' => array(
			'title'   => 'GEO Wetlands Releases OpenEO STAC Pipelines for Intertidal & Deltaic Mapping',
			'cat_id'  => $news_cat ? (int) $news_cat->term_id : 0,
			'wetland' => array( 'tidal-flats', 'coastal-wetlands' ),
			'desc'    => 'New open-source Python workflows enable national agencies to generate reproducible coastal wetland extent maps without local supercomputing infrastructure.',
		),
	);

	foreach ( $posts_data as $slug => $pitem ) {
		$post_id = $upsert_post( 'post', $slug, $pitem['title'], $pitem['desc'], $pitem['desc'] );
		if ( $post_id > 0 ) {
			if ( $pitem['cat_id'] > 0 ) {
				wp_set_post_categories( $post_id, array( $pitem['cat_id'] ) );
			}
			wp_set_object_terms( $post_id, $pitem['wetland'], 'wetland_type' );
		}
	}

	return array(
		'pages'        => count( $pages ),
		'partners'     => count( $partner_ids ),
		'projects'     => count( $project_ids ),
		'kb_resources' => count( $kb_ids ),
		'events'       => count( $events_data ),
		'posts'        => count( $posts_data ),
	);
}

/**
 * Registers the Tools -> GEO Wetlands Setup admin page for one-click page & sample content provisioning.
 *
 * @return void
 */
function geowetlands_core_register_setup_tool_page() {
	add_management_page(
		__( 'GEO Wetlands Setup', 'geowetlands-core' ),
		__( 'GEO Wetlands Setup', 'geowetlands-core' ),
		'manage_options',
		'geowetlands-setup',
		'geowetlands_core_render_setup_tool_page'
	);
}
add_action( 'admin_menu', 'geowetlands_core_register_setup_tool_page' );

/**
 * Renders the Tools -> GEO Wetlands Setup screen.
 *
 * @return void
 */
function geowetlands_core_render_setup_tool_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice = '';
	if ( isset( $_POST['geowetlands_setup_action'], $_POST['geowetlands_setup_nonce'] ) ) {
		$nonce = sanitize_text_field( wp_unslash( $_POST['geowetlands_setup_nonce'] ) );
		if ( wp_verify_nonce( $nonce, 'geowetlands_run_setup' ) ) {
			$action = sanitize_key( wp_unslash( $_POST['geowetlands_setup_action'] ) );
			if ( 'pages' === $action ) {
				$pages = geowetlands_core_provision_portal_pages();
				flush_rewrite_rules();
				$notice = sprintf(
					/* translators: %d: number of pages provisioned */
					__( 'Provisioned %d portal pages and configured Front Page / News & Blogs settings.', 'geowetlands-core' ),
					count( $pages )
				);
			} elseif ( 'demo' === $action ) {
				$counts = geowetlands_core_seed_demo_content();
				flush_rewrite_rules();
				$notice = sprintf(
					/* translators: 1: pages count, 2: resources count, 3: partners count, 4: projects count */
					__( 'Seeded %1$d pages, %2$d knowledge resources, %3$d partners, and %4$d projects with synced bidirectional relationships.', 'geowetlands-core' ),
					$counts['pages'],
					$counts['kb_resources'],
					$counts['partners'],
					$counts['projects']
				);
			}
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'GEO Wetlands Portal Setup', 'geowetlands-core' ); ?></h1>
		<?php if ( '' !== $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Use these idempotent utilities to initialize standard portal pages (Home, About, Work Programme, Community, Contact, News & Blogs, Privacy Policy, Cookie Policy) or populate sample GEO Wetlands content for local testing.', 'geowetlands-core' ); ?></p>

		<form method="post" style="display:flex; gap:12px; margin-top:20px;">
			<?php wp_nonce_field( 'geowetlands_run_setup', 'geowetlands_setup_nonce' ); ?>
			<button type="submit" name="geowetlands_setup_action" value="pages" class="button button-primary">
				<?php esc_html_e( 'Create / Verify Portal Pages Only', 'geowetlands-core' ); ?>
			</button>
			<button type="submit" name="geowetlands_setup_action" value="demo" class="button">
				<?php esc_html_e( 'Seed Full Sample Portal Content', 'geowetlands-core' ); ?>
			</button>
		</form>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'geowetlands seed',
		static function () {
			$counts = geowetlands_core_seed_demo_content();
			flush_rewrite_rules();
			WP_CLI::success(
				sprintf(
					'GEO Wetlands portal seeded: %d pages, %d resources, %d partners, %d projects, %d events, %d posts.',
					$counts['pages'],
					$counts['kb_resources'],
					$counts['partners'],
					$counts['projects'],
					$counts['events'],
					$counts['posts']
				)
			);
		}
	);
}
