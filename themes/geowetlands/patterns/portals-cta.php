<?php
/**
 * Title: Geospatial Data Portals Callout
 * Slug: geowetlands/portals-cta
 * Categories: geowetlands-sections, call-to-action
 * Description: Dedicated 2-card showcase featuring Global Wetland Watch and Wetland Atlas, editable in the Site Editor.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gww_url   = (string) get_option( 'geowetlands_gww_url', 'https://www.globalwetlandwatch.org' );
$atlas_url = (string) get_option( 'geowetlands_atlas_url', 'https://atlas.geowetlands.org' );
?>
<!-- wp:group {"align":"full","className":"gw-section gw-section--surface","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull gw-section gw-section--surface">
	<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:group {"className":"gw-section-header","layout":{"type":"default"}} -->
		<div class="wp-block-group gw-section-header">
			<!-- wp:group {"layout":{"type":"default"}} -->
			<div class="wp-block-group">
				<!-- wp:paragraph {"className":"gw-section-header__eyebrow"} -->
				<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Interactive Geospatial Platforms', 'geowetlands' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
				<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Flagship Wetland Data Portals', 'geowetlands' ); ?></h2>
				<!-- /wp:heading -->

				<!-- wp:paragraph {"className":"gw-section-header__sub"} -->
				<p class="gw-section-header__sub"><?php esc_html_e( 'Explore interactive map viewers, national wetland extent statistics, and multi-decadal Earth Observation indicators curated by GEO Wetlands partners.', 'geowetlands' ); ?></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:group -->

		<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"24px","left":"24px"}}}} -->
		<div class="wp-block-columns alignwide">
			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"gw-portal-card","layout":{"type":"default"}} -->
				<div class="wp-block-group gw-portal-card">
					<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.75rem","fontWeight":"700","letterSpacing":"0.06em","textTransform":"uppercase"}},"textColor":"primary"} -->
					<p class="has-primary-color has-text-color" style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;text-transform:uppercase"><?php esc_html_e( 'Global Operational Platform · SDG 6.6.1', 'geowetlands' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"6px","bottom":"12px"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:6px;margin-bottom:12px"><?php esc_html_e( 'Global Wetland Watch', 'geowetlands' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"muted"} -->
					<p class="has-muted-color has-text-color"><?php esc_html_e( 'High-resolution global wetland delineation, seasonal surface-water dynamics, and automated national indicators supporting Convention on Wetlands and UN SDG 6.6.1 reporting.', 'geowetlands' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"20px"}}}} -->
					<div class="wp-block-buttons" style="margin-top:20px">
						<!-- wp:button {"backgroundColor":"primary","textColor":"base"} -->
						<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-primary-background-color has-text-color has-background wp-element-button" href="<?php echo esc_url( $gww_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Launch Global Wetland Watch ↗', 'geowetlands' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->

			<!-- wp:column -->
			<div class="wp-block-column">
				<!-- wp:group {"className":"gw-portal-card gw-portal-card--secondary","layout":{"type":"default"}} -->
				<div class="wp-block-group gw-portal-card gw-portal-card--secondary">
					<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.75rem","fontWeight":"700","letterSpacing":"0.06em","textTransform":"uppercase"}},"textColor":"secondary"} -->
					<p class="has-secondary-color has-text-color" style="font-size:0.75rem;font-weight:700;letter-spacing:0.06em;text-transform:uppercase"><?php esc_html_e( 'Interactive Map Catalog & Regional Layers', 'geowetlands' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"6px","bottom":"12px"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:6px;margin-bottom:12px"><?php esc_html_e( 'Wetland Atlas', 'geowetlands' ); ?></h3>
					<!-- /wp:heading -->

					<!-- wp:paragraph {"textColor":"muted"} -->
					<p class="has-muted-color has-text-color"><?php esc_html_e( 'Explore thematic Earth Observation layers across mangroves, peatlands, tidal flats, and Ramsar wetland basins with OGC web services and downloadable geospatial products.', 'geowetlands' ); ?></p>
					<!-- /wp:paragraph -->

					<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"20px"}}}} -->
					<div class="wp-block-buttons" style="margin-top:20px">
						<!-- wp:button {"backgroundColor":"secondary","textColor":"base"} -->
						<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-secondary-background-color has-text-color has-background wp-element-button" href="<?php echo esc_url( $atlas_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Wetland Atlas ↗', 'geowetlands' ); ?></a></div>
						<!-- /wp:button -->
					</div>
					<!-- /wp:buttons -->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
