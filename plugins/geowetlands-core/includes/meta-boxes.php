<?php
/**
 * Native Custom Meta Fields & Meta Boxes for GEO Wetlands Core.
 *
 * Registers REST-exposed post meta and native WordPress meta boxes for:
 * - kb_resource: _gw_external_url, _gw_citation, _gw_coverage, _gw_license
 * - partner:     _gw_website_url, _gw_is_coordination_committee, _gw_short_role
 * - project:     _gw_website_url, _gw_timeframe, _gw_status, _gw_funder
 * - event:       _gw_start_date, _gw_end_date, _gw_location, _gw_registration_url
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes an ISO-8601 calendar date string (YYYY-MM-DD).
 *
 * @param mixed $value Raw input value.
 * @return string Valid YYYY-MM-DD date or empty string.
 */
function geowetlands_core_sanitize_iso_date( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$date = trim( sanitize_text_field( (string) $value ) );
	if ( '' === $date ) {
		return '';
	}

	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches ) ) {
		return '';
	}

	$year  = (int) $matches[1];
	$month = (int) $matches[2];
	$day   = (int) $matches[3];

	if ( ! checkdate( $month, $day, $year ) ) {
		return '';
	}

	return sprintf( '%04d-%02d-%02d', $year, $month, $day );
}

/**
 * Sanitizes project status enum ('active' | 'completed').
 *
 * @param mixed $value Raw input value.
 * @return string
 */
function geowetlands_core_sanitize_project_status( $value ) {
	$clean = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
	return in_array( $clean, array( 'active', 'completed' ), true ) ? $clean : 'active';
}

/**
 * Sanitizes boolean flag stored as '1' or '0' in post meta for reliable WP_Query filtering.
 *
 * @param mixed $value Raw input value.
 * @return string '1' or '0'.
 */
function geowetlands_core_sanitize_flag_meta( $value ) {
	return rest_sanitize_boolean( $value ) ? '1' : '0';
}

/**
 * Sanitizes a comma-separated list of image attachment IDs into a deduplicated CSV string.
 *
 * @param mixed $value Raw CSV string or array of IDs.
 * @return string Clean comma-separated positive integer IDs (e.g. "12,45,78").
 */
function geowetlands_core_sanitize_id_csv( $value ) {
	$parts = is_array( $value ) ? $value : explode( ',', (string) $value );
	$clean = array();
	foreach ( $parts as $raw_id ) {
		$att_id = absint( trim( (string) $raw_id ) );
		if ( $att_id > 0 ) {
			$clean[ $att_id ] = $att_id;
		}
	}
	return implode( ',', array_values( $clean ) );
}

/**
 * Sanitizes hero carousel rotation interval in seconds (clamped between 5 and 300).
 *
 * @param mixed $value Raw interval value.
 * @return int
 */
function geowetlands_core_sanitize_hero_interval( $value ) {
	$seconds = absint( $value );
	if ( 0 === $seconds ) {
		return 30;
	}
	return max( 5, min( 300, $seconds ) );
}

/**
 * Authorization callback allowing editors of a post to update protected (_gw_*) meta via REST API.
 *
 * @param bool   $allowed  Whether the user can add the post meta.
 * @param string $meta_key The meta key.
 * @param int    $post_id  Post ID.
 * @return bool
 */
function geowetlands_core_meta_auth_callback( $allowed, $meta_key, $post_id ) {
	unset( $allowed, $meta_key );
	return current_user_can( 'edit_post', $post_id );
}

/**
 * Registers all custom post meta fields with REST API support.
 *
 * @return void
 */
function geowetlands_core_register_meta_fields() {
	$meta_definitions = array(
		'kb_resource' => array(
			'_gw_external_url' => array(
				'type'              => 'string',
				'description'       => __( 'External URL to dataset, platform, course, or repository.', 'geowetlands-core' ),
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			),
			'_gw_citation'     => array(
				'type'              => 'string',
				'description'       => __( 'Recommended bibliographic citation or source text.', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_textarea_field',
				'default'           => '',
			),
			'_gw_coverage'     => array(
				'type'              => 'string',
				'description'       => __( 'Spatial/temporal coverage or version (e.g., Global · 1996–2020 · v3.0).', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
			'_gw_license'      => array(
				'type'              => 'string',
				'description'       => __( 'License or access terms (e.g., CC BY 4.0, Open Access).', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
		),
		'partner'     => array(
			'_gw_website_url'               => array(
				'type'              => 'string',
				'description'       => __( 'Official partner website URL.', 'geowetlands-core' ),
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			),
			'_gw_is_coordination_committee' => array(
				'type'              => 'string',
				'description'       => __( 'Whether the organization serves on the GEO Wetlands Coordination Committee ("1" or "0").', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_flag_meta',
				'default'           => '0',
			),
			'_gw_short_role'                => array(
				'type'              => 'string',
				'description'       => __( 'Short tagline or role within GEO Wetlands.', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
		),
		'project'     => array(
			'_gw_website_url' => array(
				'type'              => 'string',
				'description'       => __( 'Official project website URL.', 'geowetlands-core' ),
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			),
			'_gw_timeframe'   => array(
				'type'              => 'string',
				'description'       => __( 'Project timeframe (e.g., 2021–2025).', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
			'_gw_status'      => array(
				'type'              => 'string',
				'description'       => __( 'Project lifecycle status: active or completed.', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_project_status',
				'default'           => 'active',
			),
			'_gw_funder'      => array(
				'type'              => 'string',
				'description'       => __( 'Funding agency or lead institution.', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
		),
		'event'       => array(
			'_gw_start_date'       => array(
				'type'              => 'string',
				'description'       => __( 'Event start date in ISO format YYYY-MM-DD.', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_iso_date',
				'default'           => '',
			),
			'_gw_end_date'         => array(
				'type'              => 'string',
				'description'       => __( 'Optional event end date in ISO format YYYY-MM-DD.', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_iso_date',
				'default'           => '',
			),
			'_gw_location'         => array(
				'type'              => 'string',
				'description'       => __( 'Event location (City, Country or Online).', 'geowetlands-core' ),
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			),
			'_gw_registration_url' => array(
				'type'              => 'string',
				'description'       => __( 'External event details or registration URL.', 'geowetlands-core' ),
				'sanitize_callback' => 'esc_url_raw',
				'default'           => '',
			),
		),
		'page'        => array(
			'_gw_hero_gallery_ids'      => array(
				'type'              => 'string',
				'description'       => __( 'Comma-separated Media Library image IDs for the Front Page hero background carousel.', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_id_csv',
				'default'           => '',
			),
			'_gw_hero_interval_seconds' => array(
				'type'              => 'integer',
				'description'       => __( 'Rotation interval in seconds for the Front Page hero satellite imagery carousel.', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_hero_interval',
				'default'           => 30,
			),
		),
		'post'        => array(
			'_gw_featured_frontpage' => array(
				'type'              => 'string',
				'description'       => __( 'Whether this News post is pinned as the main featured story on the Front Page ("1" or "0").', 'geowetlands-core' ),
				'sanitize_callback' => 'geowetlands_core_sanitize_flag_meta',
				'default'           => '0',
			),
		),
	);

	foreach ( $meta_definitions as $post_type => $fields ) {
		foreach ( $fields as $meta_key => $args ) {
			register_post_meta(
				$post_type,
				$meta_key,
				array(
					'type'              => $args['type'],
					'description'       => $args['description'],
					'single'            => true,
					'default'           => $args['default'],
					'show_in_rest'      => true,
					'sanitize_callback' => $args['sanitize_callback'],
					'auth_callback'     => 'geowetlands_core_meta_auth_callback',
				)
			);
		}
	}
}
add_action( 'init', 'geowetlands_core_register_meta_fields', 10 );

/**
 * Checks whether a given page post is the portal's Front Page (or `home` slug).
 *
 * @param WP_Post|int|null $post Post object or ID.
 * @return bool
 */
function geowetlands_core_is_front_page_post( $post ) {
	$post_obj = get_post( $post );
	if ( ! $post_obj || 'page' !== $post_obj->post_type ) {
		return false;
	}

	$front_id = (int) get_option( 'page_on_front', 0 );
	if ( $front_id > 0 && (int) $post_obj->ID === $front_id ) {
		return true;
	}

	return 0 === $front_id && 'home' === $post_obj->post_name;
}

/**
 * Enqueues admin styles and scripts for GEO Wetlands meta boxes.
 *
 * @param string $hook_suffix Current admin page hook.
 * @return void
 */
function geowetlands_core_enqueue_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, array( 'kb_resource', 'partner', 'project', 'event', 'page' ), true ) ) {
		return;
	}

	wp_enqueue_style(
		'geowetlands-core-admin-meta',
		GEOWETLANDS_CORE_URL . 'assets/css/admin-meta.css',
		array(),
		GEOWETLANDS_CORE_VERSION
	);

	if ( 'page' === $screen->post_type ) {
		wp_enqueue_media();
		wp_enqueue_script(
			'geowetlands-core-admin-hero-gallery',
			GEOWETLANDS_CORE_URL . 'assets/js/admin-hero-gallery.js',
			array(),
			GEOWETLANDS_CORE_VERSION,
			true
		);
		return;
	}

	wp_enqueue_script(
		'geowetlands-core-admin-relationships',
		GEOWETLANDS_CORE_URL . 'assets/js/admin-relationships.js',
		array(),
		GEOWETLANDS_CORE_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'geowetlands_core_enqueue_admin_assets' );

/**
 * Registers native meta boxes for all GEO Wetlands custom post types, standard posts, and the Front Page.
 *
 * @param string           $post_type Current post type.
 * @param WP_Post|stdClass $post      Current post object.
 * @return void
 */
function geowetlands_core_register_meta_boxes( $post_type, $post = null ) {
	if ( 'page' === $post_type && $post instanceof WP_Post && geowetlands_core_is_front_page_post( $post ) ) {
		add_meta_box(
			'geowetlands_front_hero_carousel',
			__( 'Hero Satellite Imagery Carousel (Landing Page)', 'geowetlands-core' ),
			'geowetlands_core_render_front_hero_meta_box',
			'page',
			'normal',
			'high'
		);
	}

	add_meta_box(
		'geowetlands_post_frontpage_meta',
		__( 'Front Page Spotlight', 'geowetlands-core' ),
		'geowetlands_core_render_post_frontpage_meta_box',
		'post',
		'side',
		'high'
	);

	add_meta_box(
		'geowetlands_kb_resource_meta',
		__( 'Knowledge Resource Metadata', 'geowetlands-core' ),
		'geowetlands_core_render_kb_resource_meta_box',
		'kb_resource',
		'normal',
		'high'
	);

	add_meta_box(
		'geowetlands_partner_meta',
		__( 'Partner Organization Details', 'geowetlands-core' ),
		'geowetlands_core_render_partner_meta_box',
		'partner',
		'normal',
		'high'
	);

	add_meta_box(
		'geowetlands_project_meta',
		__( 'Project Metadata', 'geowetlands-core' ),
		'geowetlands_core_render_project_meta_box',
		'project',
		'normal',
		'high'
	);

	add_meta_box(
		'geowetlands_event_meta',
		__( 'Event Schedule & Location', 'geowetlands-core' ),
		'geowetlands_core_render_event_meta_box',
		'event',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'geowetlands_core_register_meta_boxes', 10, 2 );

/**
 * Renders the Knowledge Resource metadata meta box.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function geowetlands_core_render_kb_resource_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );

	$external_url = (string) get_post_meta( $post->ID, '_gw_external_url', true );
	$coverage     = (string) get_post_meta( $post->ID, '_gw_coverage', true );
	$license      = (string) get_post_meta( $post->ID, '_gw_license', true );
	$citation     = (string) get_post_meta( $post->ID, '_gw_citation', true );
	?>
	<div class="gw-meta-grid">
		<div class="gw-meta-field gw-meta-field--full">
			<label for="gw_external_url"><?php esc_html_e( 'External Resource URL', 'geowetlands-core' ); ?></label>
			<input
				type="url"
				id="gw_external_url"
				name="_gw_external_url"
				value="<?php echo esc_attr( $external_url ); ?>"
				placeholder="https://..."
				class="widefat"
			/>
			<p class="description"><?php esc_html_e( 'Direct link to the dataset, portal, publication, course, or software repository.', 'geowetlands-core' ); ?></p>
		</div>

		<div class="gw-meta-field">
			<label for="gw_coverage"><?php esc_html_e( 'Spatial / Temporal Coverage & Version', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_coverage"
				name="_gw_coverage"
				value="<?php echo esc_attr( $coverage ); ?>"
				placeholder="<?php esc_attr_e( 'Global · 1996–2020 · v3.0', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_license"><?php esc_html_e( 'License / Access Terms', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_license"
				name="_gw_license"
				value="<?php echo esc_attr( $license ); ?>"
				placeholder="<?php esc_attr_e( 'CC BY 4.0 · Open Access', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field gw-meta-field--full">
			<label for="gw_citation"><?php esc_html_e( 'Source / Recommended Citation', 'geowetlands-core' ); ?></label>
			<textarea
				id="gw_citation"
				name="_gw_citation"
				rows="3"
				placeholder="<?php esc_attr_e( 'Bunting, P. et al. (2022). Global Mangrove Watch (v3.0)...', 'geowetlands-core' ); ?>"
				class="widefat"
			><?php echo esc_textarea( $citation ); ?></textarea>
		</div>
	</div>
	<?php
}

/**
 * Renders the Partner metadata meta box.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function geowetlands_core_render_partner_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );

	$website_url = (string) get_post_meta( $post->ID, '_gw_website_url', true );
	$is_cc       = '1' === (string) get_post_meta( $post->ID, '_gw_is_coordination_committee', true );
	$short_role  = (string) get_post_meta( $post->ID, '_gw_short_role', true );
	?>
	<div class="gw-meta-grid">
		<div class="gw-meta-field">
			<label for="gw_partner_website_url"><?php esc_html_e( 'Partner Website URL', 'geowetlands-core' ); ?></label>
			<input
				type="url"
				id="gw_partner_website_url"
				name="_gw_website_url"
				value="<?php echo esc_attr( $website_url ); ?>"
				placeholder="https://..."
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_short_role"><?php esc_html_e( 'Role / Tagline in GEO Wetlands', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_short_role"
				name="_gw_short_role"
				value="<?php echo esc_attr( $short_role ); ?>"
				placeholder="<?php esc_attr_e( 'Co-Lead · Global Peatland Initiative', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field gw-meta-field--full">
			<label class="gw-checkbox-label" for="gw_is_coordination_committee">
				<input
					type="checkbox"
					id="gw_is_coordination_committee"
					name="_gw_is_coordination_committee"
					value="1"
					<?php checked( $is_cc ); ?>
				/>
				<span><?php esc_html_e( 'Coordination Committee Member', 'geowetlands-core' ); ?></span>
			</label>
			<p class="description"><?php esc_html_e( 'Enable to display this partner in the Coordination Committee block on the Community page.', 'geowetlands-core' ); ?></p>
		</div>
	</div>
	<?php
}

/**
 * Renders the Project metadata meta box.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function geowetlands_core_render_project_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );

	$website_url = (string) get_post_meta( $post->ID, '_gw_website_url', true );
	$timeframe   = (string) get_post_meta( $post->ID, '_gw_timeframe', true );
	$status      = (string) get_post_meta( $post->ID, '_gw_status', true );
	$funder      = (string) get_post_meta( $post->ID, '_gw_funder', true );

	if ( ! in_array( $status, array( 'active', 'completed' ), true ) ) {
		$status = 'active';
	}
	?>
	<div class="gw-meta-grid">
		<div class="gw-meta-field">
			<label for="gw_project_status"><?php esc_html_e( 'Project Status', 'geowetlands-core' ); ?></label>
			<select id="gw_project_status" name="_gw_status" class="widefat">
				<option value="active" <?php selected( $status, 'active' ); ?>><?php esc_html_e( 'Active', 'geowetlands-core' ); ?></option>
				<option value="completed" <?php selected( $status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'geowetlands-core' ); ?></option>
			</select>
		</div>

		<div class="gw-meta-field">
			<label for="gw_timeframe"><?php esc_html_e( 'Timeframe', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_timeframe"
				name="_gw_timeframe"
				value="<?php echo esc_attr( $timeframe ); ?>"
				placeholder="<?php esc_attr_e( '2022–2026', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_funder"><?php esc_html_e( 'Funding Agency / Programme Lead', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_funder"
				name="_gw_funder"
				value="<?php echo esc_attr( $funder ); ?>"
				placeholder="<?php esc_attr_e( 'Horizon Europe / ESA Earth Observation', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_project_website_url"><?php esc_html_e( 'Project Website URL', 'geowetlands-core' ); ?></label>
			<input
				type="url"
				id="gw_project_website_url"
				name="_gw_website_url"
				value="<?php echo esc_attr( $website_url ); ?>"
				placeholder="https://..."
				class="widefat"
			/>
		</div>
	</div>
	<?php
}

/**
 * Renders the Event metadata meta box.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function geowetlands_core_render_event_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );

	$start_date       = (string) get_post_meta( $post->ID, '_gw_start_date', true );
	$end_date         = (string) get_post_meta( $post->ID, '_gw_end_date', true );
	$location         = (string) get_post_meta( $post->ID, '_gw_location', true );
	$registration_url = (string) get_post_meta( $post->ID, '_gw_registration_url', true );
	?>
	<div class="gw-meta-grid">
		<div class="gw-meta-field">
			<label for="gw_start_date"><?php esc_html_e( 'Start Date (Required for sorting)', 'geowetlands-core' ); ?></label>
			<input
				type="date"
				id="gw_start_date"
				name="_gw_start_date"
				value="<?php echo esc_attr( $start_date ); ?>"
				required
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_end_date"><?php esc_html_e( 'End Date (Optional)', 'geowetlands-core' ); ?></label>
			<input
				type="date"
				id="gw_end_date"
				name="_gw_end_date"
				value="<?php echo esc_attr( $end_date ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_location"><?php esc_html_e( 'Location', 'geowetlands-core' ); ?></label>
			<input
				type="text"
				id="gw_location"
				name="_gw_location"
				value="<?php echo esc_attr( $location ); ?>"
				placeholder="<?php esc_attr_e( 'Geneva, Switzerland or Online', 'geowetlands-core' ); ?>"
				class="widefat"
			/>
		</div>

		<div class="gw-meta-field">
			<label for="gw_registration_url"><?php esc_html_e( 'Event / Registration URL', 'geowetlands-core' ); ?></label>
			<input
				type="url"
				id="gw_registration_url"
				name="_gw_registration_url"
				value="<?php echo esc_attr( $registration_url ); ?>"
				placeholder="https://..."
				class="widefat"
			/>
		</div>
	</div>
	<?php
}

/**
 * Renders the Front Page Hero Satellite Imagery Carousel meta box on Pages -> Home.
 *
 * @param WP_Post $post Current page object.
 * @return void
 */
function geowetlands_core_render_front_hero_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );

	$csv_ids  = geowetlands_core_sanitize_id_csv( get_post_meta( $post->ID, '_gw_hero_gallery_ids', true ) );
	$interval = geowetlands_core_sanitize_hero_interval( get_post_meta( $post->ID, '_gw_hero_interval_seconds', true ) );

	$id_list = '' !== $csv_ids ? array_map( 'absint', explode( ',', $csv_ids ) ) : array();
	$slides  = array();

	foreach ( $id_list as $att_id ) {
		$thumb_url = wp_get_attachment_image_url( $att_id, 'medium' );
		if ( ! $thumb_url ) {
			$thumb_url = wp_get_attachment_image_url( $att_id, 'full' );
		}
		if ( ! $thumb_url ) {
			continue;
		}
		$slides[] = array(
			'id'      => $att_id,
			'thumb'   => $thumb_url,
			'title'   => get_the_title( $att_id ),
			'caption' => (string) wp_get_attachment_caption( $att_id ),
		);
	}
	?>
	<div class="gw-hero-admin" data-gw-hero-gallery-box>
		<div class="gw-hero-admin__toolbar">
			<div class="gw-hero-admin__buttons">
				<button type="button" class="button button-primary" data-gw-hero-add>
					<?php esc_html_e( 'Add / Select Satellite Images', 'geowetlands-core' ); ?>
				</button>
				<button type="button" class="button" data-gw-hero-clear <?php echo empty( $slides ) ? 'hidden' : ''; ?>>
					<?php esc_html_e( 'Clear all images', 'geowetlands-core' ); ?>
				</button>
			</div>

			<div class="gw-hero-admin__interval">
				<label for="gw_hero_interval_seconds"><?php esc_html_e( 'Rotate every (seconds):', 'geowetlands-core' ); ?></label>
				<input
					type="number"
					id="gw_hero_interval_seconds"
					name="_gw_hero_interval_seconds"
					value="<?php echo esc_attr( (string) $interval ); ?>"
					min="5"
					max="300"
					step="1"
				/>
			</div>
		</div>

		<input
			type="hidden"
			name="_gw_hero_gallery_ids"
			value="<?php echo esc_attr( $csv_ids ); ?>"
			data-gw-hero-ids
		/>

		<p class="gw-hero-admin__empty" data-gw-hero-empty <?php echo ! empty( $slides ) ? 'hidden' : ''; ?>>
			<?php esc_html_e( 'No carousel slides selected yet. If left empty, the landing page hero automatically uses this page’s Featured Image (if set), or falls back to the teal contour background.', 'geowetlands-core' ); ?>
		</p>

		<div class="gw-hero-admin__list" data-gw-hero-list>
			<?php foreach ( $slides as $slide ) : ?>
				<div class="gw-hero-admin-item" data-attachment-id="<?php echo esc_attr( (string) $slide['id'] ); ?>">
					<div class="gw-hero-admin-item__thumb">
						<img src="<?php echo esc_url( $slide['thumb'] ); ?>" alt="" />
					</div>
					<div class="gw-hero-admin-item__meta">
						<strong class="gw-hero-admin-item__title">
							<?php echo esc_html( '' !== $slide['title'] ? $slide['title'] : '#' . $slide['id'] ); ?>
						</strong>
						<span class="gw-hero-admin-item__caption">
							<?php if ( '' !== $slide['caption'] ) : ?>
								<?php echo esc_html( $slide['caption'] ); ?>
							<?php else : ?>
								<em><?php esc_html_e( 'No caption set (optional — edit in Media Library)', 'geowetlands-core' ); ?></em>
							<?php endif; ?>
						</span>
					</div>
					<div class="gw-hero-admin-item__actions">
						<button type="button" class="button button-small" data-gw-move="-1" aria-label="<?php esc_attr_e( 'Move earlier', 'geowetlands-core' ); ?>">←</button>
						<button type="button" class="button button-small" data-gw-move="1" aria-label="<?php esc_attr_e( 'Move later', 'geowetlands-core' ); ?>">→</button>
						<button type="button" class="button button-small gw-hero-admin-item__remove" data-gw-remove aria-label="<?php esc_attr_e( 'Remove image', 'geowetlands-core' ); ?>">×</button>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<p class="description">
			<?php esc_html_e( 'Tip: Set an image’s "Caption" field in the Media Library (e.g., "Copernicus Sentinel-2 · Okavango Delta") to display a subtle satellite credit in the bottom-right corner of the hero banner.', 'geowetlands-core' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Renders the Front Page Spotlight meta box on standard News posts.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function geowetlands_core_render_post_frontpage_meta_box( $post ) {
	wp_nonce_field( 'geowetlands_save_meta_' . $post->ID, 'geowetlands_meta_nonce' );
	$is_featured = '1' === (string) get_post_meta( $post->ID, '_gw_featured_frontpage', true );
	?>
	<p style="margin:6px 0;">
		<label class="gw-checkbox-label" for="gw_featured_frontpage">
			<input
				type="checkbox"
				id="gw_featured_frontpage"
				name="_gw_featured_frontpage"
				value="1"
				<?php checked( $is_featured ); ?>
			/>
			<span><?php esc_html_e( 'Feature as main post on the Front Page', 'geowetlands-core' ); ?></span>
		</label>
	</p>
	<p class="description" style="margin:6px 0 0;">
		<?php esc_html_e( 'Pins this article into the large lead News slot on the landing page regardless of publication date.', 'geowetlands-core' ); ?>
	</p>
	<?php
}

/**
 * Saves custom meta fields for GEO Wetlands CPTs, standard posts, and Front Page when submitted from WP Admin.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 * @return void
 */
function geowetlands_core_save_meta_boxes( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['geowetlands_meta_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['geowetlands_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'geowetlands_save_meta_' . $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	switch ( $post->post_type ) {
		case 'post':
			$is_featured = isset( $_POST['_gw_featured_frontpage'] ) ? '1' : '0';
			update_post_meta( $post_id, '_gw_featured_frontpage', $is_featured );
			break;

		case 'page':
			$gallery_csv = isset( $_POST['_gw_hero_gallery_ids'] ) ? geowetlands_core_sanitize_id_csv( wp_unslash( $_POST['_gw_hero_gallery_ids'] ) ) : '';
			$interval    = isset( $_POST['_gw_hero_interval_seconds'] ) ? geowetlands_core_sanitize_hero_interval( wp_unslash( $_POST['_gw_hero_interval_seconds'] ) ) : 30;

			update_post_meta( $post_id, '_gw_hero_gallery_ids', $gallery_csv );
			update_post_meta( $post_id, '_gw_hero_interval_seconds', $interval );
			break;

		case 'kb_resource':
			$external_url = isset( $_POST['_gw_external_url'] ) ? esc_url_raw( wp_unslash( $_POST['_gw_external_url'] ) ) : '';
			$coverage     = isset( $_POST['_gw_coverage'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_coverage'] ) ) : '';
			$license      = isset( $_POST['_gw_license'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_license'] ) ) : '';
			$citation     = isset( $_POST['_gw_citation'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_gw_citation'] ) ) : '';

			update_post_meta( $post_id, '_gw_external_url', $external_url );
			update_post_meta( $post_id, '_gw_coverage', $coverage );
			update_post_meta( $post_id, '_gw_license', $license );
			update_post_meta( $post_id, '_gw_citation', $citation );
			break;

		case 'partner':
			$website_url = isset( $_POST['_gw_website_url'] ) ? esc_url_raw( wp_unslash( $_POST['_gw_website_url'] ) ) : '';
			$short_role  = isset( $_POST['_gw_short_role'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_short_role'] ) ) : '';
			$is_cc       = isset( $_POST['_gw_is_coordination_committee'] ) ? '1' : '0';

			update_post_meta( $post_id, '_gw_website_url', $website_url );
			update_post_meta( $post_id, '_gw_short_role', $short_role );
			update_post_meta( $post_id, '_gw_is_coordination_committee', $is_cc );
			break;

		case 'project':
			$website_url = isset( $_POST['_gw_website_url'] ) ? esc_url_raw( wp_unslash( $_POST['_gw_website_url'] ) ) : '';
			$timeframe   = isset( $_POST['_gw_timeframe'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_timeframe'] ) ) : '';
			$status      = isset( $_POST['_gw_status'] ) ? geowetlands_core_sanitize_project_status( wp_unslash( $_POST['_gw_status'] ) ) : 'active';
			$funder      = isset( $_POST['_gw_funder'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_funder'] ) ) : '';

			update_post_meta( $post_id, '_gw_website_url', $website_url );
			update_post_meta( $post_id, '_gw_timeframe', $timeframe );
			update_post_meta( $post_id, '_gw_status', $status );
			update_post_meta( $post_id, '_gw_funder', $funder );
			break;

		case 'event':
			$start_date       = isset( $_POST['_gw_start_date'] ) ? geowetlands_core_sanitize_iso_date( wp_unslash( $_POST['_gw_start_date'] ) ) : '';
			$end_date         = isset( $_POST['_gw_end_date'] ) ? geowetlands_core_sanitize_iso_date( wp_unslash( $_POST['_gw_end_date'] ) ) : '';
			$location         = isset( $_POST['_gw_location'] ) ? sanitize_text_field( wp_unslash( $_POST['_gw_location'] ) ) : '';
			$registration_url = isset( $_POST['_gw_registration_url'] ) ? esc_url_raw( wp_unslash( $_POST['_gw_registration_url'] ) ) : '';

			if ( '' !== $start_date && '' !== $end_date && $end_date < $start_date ) {
				$end_date = $start_date;
			}

			update_post_meta( $post_id, '_gw_start_date', $start_date );
			update_post_meta( $post_id, '_gw_end_date', $end_date );
			update_post_meta( $post_id, '_gw_location', $location );
			update_post_meta( $post_id, '_gw_registration_url', $registration_url );
			break;
	}
}
add_action( 'save_post', 'geowetlands_core_save_meta_boxes', 10, 2 );

/**
 * Adds Front Page Spotlight column to standard Posts list table.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function geowetlands_core_post_admin_columns( $columns ) {
	$columns['gw_featured_frontpage'] = __( 'Front Page', 'geowetlands-core' );
	return $columns;
}
add_filter( 'manage_post_posts_columns', 'geowetlands_core_post_admin_columns' );

/**
 * Renders Front Page Spotlight column value on standard Posts list table.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function geowetlands_core_render_post_admin_column( $column, $post_id ) {
	if ( 'gw_featured_frontpage' === $column ) {
		$is_featured = '1' === (string) get_post_meta( $post_id, '_gw_featured_frontpage', true );
		echo $is_featured ? '<strong>' . esc_html__( 'Featured', 'geowetlands-core' ) . '</strong>' : '&mdash;';
	}
}
add_action( 'manage_post_posts_custom_column', 'geowetlands_core_render_post_admin_column', 10, 2 );

/**
 * Adds custom columns to WP Admin list tables for Partners, Projects, and Events.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function geowetlands_core_partner_admin_columns( $columns ) {
	$columns['gw_cc_member']  = __( 'Coordination Committee', 'geowetlands-core' );
	$columns['gw_short_role'] = __( 'Role', 'geowetlands-core' );
	return $columns;
}
add_filter( 'manage_partner_posts_columns', 'geowetlands_core_partner_admin_columns' );

/**
 * Renders custom column values for Partners list table.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function geowetlands_core_render_partner_admin_column( $column, $post_id ) {
	if ( 'gw_cc_member' === $column ) {
		$is_cc = '1' === (string) get_post_meta( $post_id, '_gw_is_coordination_committee', true );
		echo $is_cc ? '<strong>' . esc_html__( 'Yes', 'geowetlands-core' ) . '</strong>' : '&mdash;';
	} elseif ( 'gw_short_role' === $column ) {
		$role = (string) get_post_meta( $post_id, '_gw_short_role', true );
		echo '' !== $role ? esc_html( $role ) : '&mdash;';
	}
}
add_action( 'manage_partner_posts_custom_column', 'geowetlands_core_render_partner_admin_column', 10, 2 );

/**
 * Adds custom columns to Projects list table.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function geowetlands_core_project_admin_columns( $columns ) {
	$columns['gw_status']    = __( 'Status', 'geowetlands-core' );
	$columns['gw_timeframe'] = __( 'Timeframe', 'geowetlands-core' );
	return $columns;
}
add_filter( 'manage_project_posts_columns', 'geowetlands_core_project_admin_columns' );

/**
 * Renders custom column values for Projects list table.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function geowetlands_core_render_project_admin_column( $column, $post_id ) {
	if ( 'gw_status' === $column ) {
		$status = (string) get_post_meta( $post_id, '_gw_status', true );
		echo esc_html( 'completed' === $status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' ) );
	} elseif ( 'gw_timeframe' === $column ) {
		$timeframe = (string) get_post_meta( $post_id, '_gw_timeframe', true );
		echo '' !== $timeframe ? esc_html( $timeframe ) : '&mdash;';
	}
}
add_action( 'manage_project_posts_custom_column', 'geowetlands_core_render_project_admin_column', 10, 2 );

/**
 * Adds custom columns to Events list table.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function geowetlands_core_event_admin_columns( $columns ) {
	$columns['gw_start_date'] = __( 'Start Date', 'geowetlands-core' );
	$columns['gw_location']   = __( 'Location', 'geowetlands-core' );
	return $columns;
}
add_filter( 'manage_event_posts_columns', 'geowetlands_core_event_admin_columns' );

/**
 * Renders custom column values for Events list table.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 * @return void
 */
function geowetlands_core_render_event_admin_column( $column, $post_id ) {
	if ( 'gw_start_date' === $column ) {
		$start = (string) get_post_meta( $post_id, '_gw_start_date', true );
		echo '' !== $start ? esc_html( $start ) : '&mdash;';
	} elseif ( 'gw_location' === $column ) {
		$loc = (string) get_post_meta( $post_id, '_gw_location', true );
		echo '' !== $loc ? esc_html( $loc ) : '&mdash;';
	}
}
add_action( 'manage_event_posts_custom_column', 'geowetlands_core_render_event_admin_column', 10, 2 );
