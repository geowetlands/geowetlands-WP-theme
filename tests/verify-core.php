<?php
/**
 * Automated Verification Suite for GEO Wetlands Theme & Companion Plugin.
 *
 * Verifies:
 * 1. CPT & Taxonomy registrations (`show_in_rest => true`, archive slugs, object types).
 * 2. Idempotent seeding of default taxonomy terms & News/Blog post categories.
 * 3. Custom meta sanitizers (ISO dates, project status, boolean flags).
 * 4. Bidirectional relationship syncing across all 3 entity pairs (`partner <-> kb_resource`,
 *    `partner <-> project`, `project <-> kb_resource`), including additions, removals,
 *    self-link/wrong-type rejection, recursion guard against infinite save loops,
 *    nonce/capability security checks, and `before_delete_post` dangling ID cleanup.
 * 5. `theme.json` v3 schema validity, Estuary Modern design tokens, and WCAG 2.1 AA contrast ratios.
 * 6. All dynamic block `block.json` manifests and Block Theme templates/parts integrity.
 *
 * @package GeoWetlands_Tests
 */

require_once __DIR__ . '/bootstrap.php';
require_once dirname( __DIR__ ) . '/plugins/geowetlands-core/geowetlands-core.php';

$assertions = 0;
$failures   = 0;

/**
 * Simple assertion helper.
 *
 * @param bool   $condition Condition expected to be true.
 * @param string $message   Assertion description.
 * @return void
 */
function gw_assert( $condition, $message ) {
	global $assertions, $failures;
	$assertions++;
	if ( ! $condition ) {
		$failures++;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

echo "=== GEO Wetlands Automated Verification Suite ===\n";

// Boot init hooks.
do_action( 'init' );

// ---------------------------------------------------------------------------
// 1. Verify CPTs & Taxonomies
// ---------------------------------------------------------------------------
$expected_cpts = array(
	'kb_resource' => 'knowledge-base',
	'partner'     => 'partners',
	'project'     => 'projects',
	'event'       => 'events',
);
foreach ( $expected_cpts as $cpt => $archive_slug ) {
	$registered = $GLOBALS['gw_test_state']['post_types'][ $cpt ] ?? null;
	gw_assert( is_array( $registered ), "CPT '{$cpt}' is registered." );
	gw_assert( true === ( $registered['show_in_rest'] ?? false ), "CPT '{$cpt}' has show_in_rest => true." );
	gw_assert( $archive_slug === ( $registered['has_archive'] ?? '' ), "CPT '{$cpt}' has archive slug '{$archive_slug}'." );
}

$expected_taxonomies = array(
	'resource_type' => 5,
	'wetland_type'  => 6,
	'region'        => 7,
	'product_type'  => 6,
);
foreach ( $expected_taxonomies as $tax => $expected_count ) {
	$tax_entry = $GLOBALS['gw_test_state']['taxonomies'][ $tax ] ?? null;
	gw_assert( is_array( $tax_entry ), "Taxonomy '{$tax}' is registered." );
	gw_assert( true === ( $tax_entry['args']['show_in_rest'] ?? false ), "Taxonomy '{$tax}' has show_in_rest => true." );
	gw_assert( true === ( $tax_entry['args']['show_admin_column'] ?? false ), "Taxonomy '{$tax}' has show_admin_column => true." );
	$seeded_terms = $GLOBALS['gw_test_state']['terms'][ $tax ] ?? array();
	gw_assert( count( $seeded_terms ) === $expected_count, "Taxonomy '{$tax}' seeded {$expected_count} default terms." );
}

// Run term seeder a second time to verify idempotency.
geowetlands_core_seed_default_terms();
gw_assert( 5 === count( $GLOBALS['gw_test_state']['terms']['resource_type'] ), 'Default term seeding is strictly idempotent.' );
gw_assert( 2 === count( $GLOBALS['gw_test_state']['terms']['category'] ), 'News and Blog post categories are seeded.' );

// ---------------------------------------------------------------------------
// 2. Verify Sanitizers
// ---------------------------------------------------------------------------
gw_assert( '2026-11-27' === geowetlands_core_sanitize_iso_date( '2026-11-27' ), 'Valid ISO date passes sanitizer.' );
gw_assert( '' === geowetlands_core_sanitize_iso_date( '2026-02-31' ), 'Impossible calendar date (Feb 31) is rejected.' );
gw_assert( '' === geowetlands_core_sanitize_iso_date( '27/11/2026' ), 'Non-ISO date format is rejected.' );
gw_assert( 'completed' === geowetlands_core_sanitize_project_status( 'completed' ), 'Completed project status passes.' );
gw_assert( 'active' === geowetlands_core_sanitize_project_status( 'invalid-status' ), 'Invalid project status defaults to active.' );

// ---------------------------------------------------------------------------
// 3. Verify Bidirectional Relationships, Recursion Guard & Deletion Cleanup
// ---------------------------------------------------------------------------
$partner_a  = wp_insert_post( array( 'post_type' => 'partner', 'post_title' => 'University of Bonn' ) );
$partner_b  = wp_insert_post( array( 'post_type' => 'partner', 'post_title' => 'Wetlands International' ) );
$project_1  = wp_insert_post( array( 'post_type' => 'project', 'post_title' => 'Global Wetland Watch' ) );
$resource_1 = wp_insert_post( array( 'post_type' => 'kb_resource', 'post_title' => 'Global Mangrove Extent v3' ) );
$event_1    = wp_insert_post( array( 'post_type' => 'event', 'post_title' => 'Annual Symposium' ) );

// 3a. Sync kb_resource -> partner_a & partner_b (and ensure wrong-type $event_1, self $resource_1, and invalid IDs are stripped).
GeoWetlands_Core_Relationships::sync_relationship(
	$resource_1,
	'_gw_related_partners',
	array( $partner_a, (string) $partner_b, -5, 'abc', $resource_1, $event_1, $partner_a )
);

gw_assert(
	array( $partner_a, $partner_b ) === GeoWetlands_Core_Relationships::get_related_ids( $resource_1, '_gw_related_partners' ),
	'kb_resource stores deduplicated, sanitized positive integer partner IDs only.'
);
gw_assert(
	array( $resource_1 ) === GeoWetlands_Core_Relationships::get_related_ids( $partner_a, '_gw_related_kb_resources' ),
	'Partner A automatically received reciprocal kb_resource ID.'
);
gw_assert(
	array( $resource_1 ) === GeoWetlands_Core_Relationships::get_related_ids( $partner_b, '_gw_related_kb_resources' ),
	'Partner B automatically received reciprocal kb_resource ID.'
);

// 3b. Remove Partner A from kb_resource via save_post simulation with valid nonce & capability.
$_POST = array(
	'geowetlands_relationships_nonce'   => wp_create_nonce( 'geowetlands_save_relationships_' . $resource_1 ),
	'geowetlands_relationships_present' => '1',
	'geowetlands_rel'                   => array(
		'_gw_related_partners' => array( (string) $partner_b ),
		'_gw_related_projects' => array( (string) $project_1 ),
	),
);
do_action( 'save_post', $resource_1, get_post( $resource_1 ) );
$_POST = array();

gw_assert(
	array() === GeoWetlands_Core_Relationships::get_related_ids( $partner_a, '_gw_related_kb_resources' ),
	'Removing Partner A from kb_resource removed reciprocal link on Partner A.'
);
gw_assert(
	array( $resource_1 ) === GeoWetlands_Core_Relationships::get_related_ids( $project_1, '_gw_related_kb_resources' ),
	'Linking Project 1 on kb_resource synced reciprocal link onto Project 1.'
);

// 3c. Verify partner <-> project bidirectional sync.
GeoWetlands_Core_Relationships::sync_relationship( $project_1, '_gw_related_partners', array( $partner_a, $partner_b ) );
gw_assert(
	array( $project_1 ) === GeoWetlands_Core_Relationships::get_related_ids( $partner_a, '_gw_related_projects' ),
	'Partner <-> Project syncs reciprocally.'
);

// 3d. Verify security: invalid nonce OR missing capability must NOT modify relationships.
$_POST = array(
	'geowetlands_relationships_nonce'   => 'forged_nonce',
	'geowetlands_relationships_present' => '1',
	'geowetlands_rel'                   => array( '_gw_related_partners' => array() ),
);
do_action( 'save_post', $project_1, get_post( $project_1 ) );
gw_assert(
	array( $partner_a, $partner_b ) === GeoWetlands_Core_Relationships::get_related_ids( $project_1, '_gw_related_partners' ),
	'Forged nonce is rejected on save_post.'
);

$GLOBALS['gw_test_state']['can_edit_posts'] = false;
$_POST = array(
	'geowetlands_relationships_nonce'   => wp_create_nonce( 'geowetlands_save_relationships_' . $project_1 ),
	'geowetlands_relationships_present' => '1',
	'geowetlands_rel'                   => array( '_gw_related_partners' => array() ),
);
do_action( 'save_post', $project_1, get_post( $project_1 ) );
$GLOBALS['gw_test_state']['can_edit_posts'] = true;
$_POST = array();
gw_assert(
	array( $partner_a, $partner_b ) === GeoWetlands_Core_Relationships::get_related_ids( $project_1, '_gw_related_partners' ),
	'Unauthorized user (edit_post=false) is blocked on save_post.'
);

// 3e. Verify recursion guard when a hook triggers re-entrant save_post during meta update.
$GLOBALS['gw_test_state']['meta_writes']  = 0;
$GLOBALS['gw_test_state']['meta_hook_cb'] = static function ( $updated_post_id ) {
	$p = get_post( $updated_post_id );
	if ( $p ) {
		do_action( 'save_post', $updated_post_id, $p );
	}
};
GeoWetlands_Core_Relationships::sync_relationship( $partner_a, '_gw_related_kb_resources', array( $resource_1 ) );
$GLOBALS['gw_test_state']['meta_hook_cb'] = null;
gw_assert(
	$GLOBALS['gw_test_state']['meta_writes'] <= 4,
	'Recursion guard prevents infinite loops under re-entrant save_post hooks.'
);

// 3f. Verify before_delete_post cleans up dangling IDs on all related posts.
wp_delete_post( $partner_b, true );
gw_assert(
	array( $partner_a ) === GeoWetlands_Core_Relationships::get_related_ids( $resource_1, '_gw_related_partners' ),
	'Deleting Partner B cleaned up dangling ID on kb_resource.'
);
gw_assert(
	array( $partner_a ) === GeoWetlands_Core_Relationships::get_related_ids( $project_1, '_gw_related_partners' ),
	'Deleting Partner B cleaned up dangling ID on Project 1.'
);

// ---------------------------------------------------------------------------
// 4. Verify theme.json v3 Schema & WCAG 2.1 AA Contrast Ratios
// ---------------------------------------------------------------------------
$theme_json_raw = file_get_contents( dirname( __DIR__ ) . '/themes/geowetlands/theme.json' );
$theme_json     = json_decode( (string) $theme_json_raw, true );
gw_assert( is_array( $theme_json ) && 3 === ( $theme_json['version'] ?? 0 ), 'theme.json is valid JSON with version 3.' );

$palette_by_slug = array();
foreach ( $theme_json['settings']['color']['palette'] ?? array() as $swatch ) {
	$palette_by_slug[ $swatch['slug'] ] = strtoupper( $swatch['color'] );
}
gw_assert( '#0D7A6D' === ( $palette_by_slug['primary'] ?? '' ), 'Primary Wetland Teal (#0D7A6D) token configured.' );
gw_assert( '#0059A5' === ( $palette_by_slug['secondary'] ?? '' ), 'Secondary GEO Blue (#0059A5) token configured.' );
gw_assert( '#D97706' === ( $palette_by_slug['accent'] ?? '' ), 'Accent Warm Amber (#D97706) token configured.' );
gw_assert( '#EEF6F5' === ( $palette_by_slug['surface'] ?? '' ), 'Surface Soft Mist (#EEF6F5) token configured.' );
gw_assert( '#102A33' === ( $palette_by_slug['contrast'] ?? '' ), 'Text Primary Deep Slate (#102A33) token configured.' );

/**
 * Computes WCAG 2.1 contrast ratio between two hex colors.
 *
 * @param string $hex1 First hex color (#RRGGBB).
 * @param string $hex2 Second hex color (#RRGGBB).
 * @return float
 */
function gw_contrast_ratio( $hex1, $hex2 ) {
	$lum = static function ( $hex ) {
		$hex = ltrim( $hex, '#' );
		$rgb = array(
			hexdec( substr( $hex, 0, 2 ) ) / 255,
			hexdec( substr( $hex, 2, 2 ) ) / 255,
			hexdec( substr( $hex, 4, 2 ) ) / 255,
		);
		foreach ( $rgb as $i => $c ) {
			$rgb[ $i ] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	};
	$l1  = $lum( $hex1 );
	$l2  = $lum( $hex2 );
	return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
}

foreach ( array( 'dataset', 'methodology', 'case-study', 'course', 'software' ) as $rt_slug ) {
	$style = geowetlands_core_get_resource_type_style( $rt_slug );
	$ratio = gw_contrast_ratio( $style['color'], '#FFFFFF' );
	gw_assert( $ratio >= 4.5, "Resource badge '{$rt_slug}' ({$style['color']}) meets WCAG AA >= 4.5:1 on white text (actual: " . round( $ratio, 2 ) . ':1).' );
}
gw_assert( gw_contrast_ratio( '#102A33', '#FFFFFF' ) >= 12.0, 'Body text (#102A33) on white exceeds WCAG AAA.' );
gw_assert( gw_contrast_ratio( '#4A6670', '#FFFFFF' ) >= 4.5, 'Muted text (#4A6670) on white meets WCAG AA.' );

// ---------------------------------------------------------------------------
// 5. Verify Block Manifests, Hero Carousel Sanitizers & Theme Templates
// ---------------------------------------------------------------------------
gw_assert( '12,45,78' === geowetlands_core_sanitize_id_csv( ' 12, abc, 45, 12, 0, 78 ' ), 'Hero gallery CSV sanitizer deduplicates and filters positive IDs.' );
gw_assert( 30 === geowetlands_core_sanitize_hero_interval( '' ), 'Hero interval defaults to 30 seconds.' );
gw_assert( 5 === geowetlands_core_sanitize_hero_interval( 2 ), 'Hero interval clamps minimum to 5 seconds.' );
gw_assert( 45 === geowetlands_core_sanitize_hero_interval( '45' ), 'Hero interval accepts custom seconds.' );

$block_json_files = glob( dirname( __DIR__ ) . '/plugins/geowetlands-core/blocks/*/block.json' );
gw_assert( 13 === count( $block_json_files ), 'All 13 dynamic block manifests exist.' );
foreach ( $block_json_files as $bfile ) {
	$bjson = json_decode( (string) file_get_contents( $bfile ), true );
	gw_assert( is_array( $bjson ) && 3 === ( $bjson['apiVersion'] ?? 0 ), basename( dirname( $bfile ) ) . '/block.json is valid apiVersion 3 JSON.' );
	$render_file = dirname( $bfile ) . '/render.php';
	gw_assert( file_exists( $render_file ), basename( dirname( $bfile ) ) . '/render.php exists.' );
}

$required_templates = array(
	'index.html',
	'front-page.html',
	'home.html',
	'page.html',
	'single.html',
	'archive.html',
	'search.html',
	'404.html',
	'single-kb_resource.html',
	'archive-kb_resource.html',
	'single-partner.html',
	'archive-partner.html',
	'single-project.html',
	'archive-project.html',
	'single-event.html',
	'archive-event.html',
	'page-community.html',
	'page-contact.html',
);
foreach ( $required_templates as $tpl ) {
	gw_assert(
		file_exists( dirname( __DIR__ ) . '/themes/geowetlands/templates/' . $tpl ),
		"Block template '{$tpl}' exists."
	);
}

// ---------------------------------------------------------------------------
// 6. Verify GitHub Releases Auto-Updater (Plugin & Theme)
// ---------------------------------------------------------------------------
gw_assert( '1.4.0' === GeoWetlands_Core_Updater::normalize_version( 'v1.4.0' ), 'Updater strips leading v from release tags.' );
gw_assert( null === GeoWetlands_Core_Updater::parse_release_payload( array( 'tag_name' => 'v1.4.0', 'draft' => true ) ), 'Updater ignores draft releases.' );
gw_assert( null === GeoWetlands_Core_Updater::parse_release_payload( array( 'tag_name' => 'v1.4.0-rc1', 'prerelease' => true ) ), 'Updater ignores prereleases.' );

$parsed_rel = GeoWetlands_Core_Updater::parse_release_payload(
	array(
		'tag_name'     => 'v2.0.0',
		'html_url'     => 'https://github.com/geowetlands/geowetlands-WP-theme/releases/tag/v2.0.0',
		'published_at' => '2026-12-02T20:00:00Z',
		'body'         => 'Release notes',
		'assets'       => array(
			array(
				'name'                 => 'geowetlands-core-plugin.zip',
				'browser_download_url' => 'https://github.com/geowetlands/geowetlands-WP-theme/releases/download/v2.0.0/geowetlands-core-plugin.zip',
			),
			array(
				'name'                 => 'geowetlands-theme.zip',
				'browser_download_url' => 'https://github.com/geowetlands/geowetlands-WP-theme/releases/download/v2.0.0/geowetlands-theme.zip',
			),
		),
	)
);
gw_assert( is_array( $parsed_rel ) && '2.0.0' === $parsed_rel['version'], 'Updater extracts normalized version and release assets.' );

// Newer release populates transient->response for both plugin and theme.
set_site_transient( GeoWetlands_Core_Updater::CACHE_KEY, $parsed_rel, 3600 );
$plugin_transient = (object) array( 'checked' => array( GeoWetlands_Core_Updater::PLUGIN_BASENAME => GEOWETLANDS_CORE_VERSION ), 'response' => array(), 'no_update' => array() );
$plugin_transient = GeoWetlands_Core_Updater::filter_plugin_updates( $plugin_transient );
gw_assert(
	isset( $plugin_transient->response[ GeoWetlands_Core_Updater::PLUGIN_BASENAME ] ) && '2.0.0' === $plugin_transient->response[ GeoWetlands_Core_Updater::PLUGIN_BASENAME ]->new_version,
	'Newer GitHub release populates plugin update response.'
);

$theme_transient = (object) array( 'checked' => array( 'geowetlands' => '1.3.0' ), 'response' => array(), 'no_update' => array() );
$theme_transient = GeoWetlands_Core_Updater::filter_theme_updates( $theme_transient );
gw_assert(
	isset( $theme_transient->response['geowetlands'] ) && '2.0.0' === $theme_transient->response['geowetlands']['new_version'],
	'Newer GitHub release populates theme update response.'
);

// Matching version populates transient->no_update so WordPress displays the native auto-updates toggle.
$parsed_rel['version'] = GEOWETLANDS_CORE_VERSION;
set_site_transient( GeoWetlands_Core_Updater::CACHE_KEY, $parsed_rel, 3600 );
$plugin_current = (object) array( 'checked' => array( GeoWetlands_Core_Updater::PLUGIN_BASENAME => GEOWETLANDS_CORE_VERSION ), 'response' => array(), 'no_update' => array() );
$plugin_current = GeoWetlands_Core_Updater::filter_plugin_updates( $plugin_current );
gw_assert(
	isset( $plugin_current->no_update[ GeoWetlands_Core_Updater::PLUGIN_BASENAME ] ) && ! isset( $plugin_current->response[ GeoWetlands_Core_Updater::PLUGIN_BASENAME ] ),
	'Up-to-date plugin populates no_update (enabling WP native auto-updates toggle).'
);

echo sprintf( "Completed %d assertions with %d failures.\n", $assertions, $failures );
exit( $failures > 0 ? 1 : 0 );

