<?php
/**
 * Title: Latest News & Upcoming Events Sections
 * Slug: geowetlands/latest-news-events
 * Categories: geowetlands-sections
 * Description: Dynamic homepage sections for Latest News & Blogs and Upcoming Events.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$news_url   = home_url( '/news-blogs/' );
$events_url = home_url( '/events/' );
?>
<!-- wp:group {"align":"full","className":"gw-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull gw-section">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {"className":"gw-section-header","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
		<div class="wp-block-group gw-section-header">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"gw-section-header__eyebrow"} -->
				<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Community Updates & Field Perspectives', 'geowetlands' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
				<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Latest News & Blogs', 'geowetlands' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph -->
			<p><a class="gw-link-action" href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'View all News & Blogs →', 'geowetlands' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:geowetlands/latest-posts {"postsToShow":3} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"gw-section gw-section--surface","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull gw-section gw-section--surface">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {"className":"gw-section-header","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
		<div class="wp-block-group gw-section-header">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"gw-section-header__eyebrow"} -->
				<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Symposia, Workshops & Capacity Building', 'geowetlands' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
				<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Upcoming Events', 'geowetlands' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph -->
			<p><a class="gw-link-action" href="<?php echo esc_url( $events_url ); ?>"><?php esc_html_e( 'Full Events Archive →', 'geowetlands' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:geowetlands/upcoming-events {"limit":3,"showArchiveLink":true} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
