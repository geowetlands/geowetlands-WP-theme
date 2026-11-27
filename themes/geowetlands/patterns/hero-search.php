<?php
/**
 * Title: Hero Search Banner
 * Slug: geowetlands/hero-search
 * Categories: geowetlands-sections, banner
 * Description: Prominent GEO Wetlands hero banner with rotating satellite background imagery, Knowledge Base search bar, and quick links to Resource Types.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'GEOWETLANDS_CORE_VERSION' ) ) :
	?>
<!-- wp:geowetlands/hero-banner {"align":"full"} /-->
	<?php
	return;
endif;

$gw_kb_url = home_url( '/knowledge-base/' );
?>
<!-- wp:html -->
<section class="gw-hero" aria-labelledby="gw-hero-heading">
	<div class="gw-hero__inner">
		<p class="gw-hero__eyebrow"><?php esc_html_e( 'Group on Earth Observations · Global Wetlands Initiative', 'geowetlands' ); ?></p>
		<h1 id="gw-hero-heading" class="gw-hero__title">
			<?php esc_html_e( 'Earth Observation Knowledge & Open Data for the World’s Wetlands', 'geowetlands' ); ?>
		</h1>
		<p class="gw-hero__lead">
			<?php esc_html_e( 'Connecting space agencies, researchers, policy conventions, and national focal points with validated geospatial datasets, monitoring methodologies, and open-source wetland tools.', 'geowetlands' ); ?>
		</p>

		<form class="gw-hero__search" role="search" method="get" action="<?php echo esc_url( $gw_kb_url ); ?>">
			<label class="screen-reader-text" for="gw-hero-kb-q">
				<?php esc_html_e( 'Search the GEO Wetlands Knowledge Base', 'geowetlands' ); ?>
			</label>
			<input
				type="search"
				id="gw-hero-kb-q"
				name="q"
				class="gw-hero__search-input"
				placeholder="<?php esc_attr_e( 'Search datasets, methodologies, mangroves, peatlands, SDG 6.6.1…', 'geowetlands' ); ?>"
			/>
			<button type="submit" class="gw-hero__search-btn">
				<?php esc_html_e( 'Search Knowledge Base', 'geowetlands' ); ?>
			</button>
		</form>

		<div class="gw-hero__quick-links" aria-label="<?php esc_attr_e( 'Browse by Resource Type', 'geowetlands' ); ?>">
			<span><?php esc_html_e( 'Browse:', 'geowetlands' ); ?></span>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'dataset', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Datasets', 'geowetlands' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'methodology', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Methodologies', 'geowetlands' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'case-study', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Case Studies', 'geowetlands' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'course', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Courses', 'geowetlands' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'software', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Software', 'geowetlands' ); ?>
			</a>
		</div>
	</div>
</section>
<!-- /wp:html -->
