<?php
/**
 * Title: Latest News Section
 * Slug: geowetlands/latest-news-events
 * Categories: geowetlands-sections
 * Description: Prominent homepage News section with featured lead story and secondary post thumbnails.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_posts_page_id = (int) get_option( 'page_for_posts', 0 );
$gw_news_url      = $gw_posts_page_id > 0 ? get_permalink( $gw_posts_page_id ) : home_url( '/news-blogs/' );
?>
<!-- wp:group {"align":"full","className":"gw-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull gw-section">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {"className":"gw-section-header","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
		<div class="wp-block-group gw-section-header">
			<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
			<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Latest News', 'geowetlands' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p><a class="gw-link-action" href="<?php echo esc_url( $gw_news_url ); ?>"><?php esc_html_e( 'View all News →', 'geowetlands' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:geowetlands/latest-posts {"postsToShow":3} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
