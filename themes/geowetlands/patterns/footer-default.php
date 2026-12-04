<?php
/**
 * Title: Default Site Footer
 * Slug: geowetlands/footer-default
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$logo_url      = get_theme_file_uri( 'assets/images/geo-wetlands-logo.png' );
$geogroup_url  = get_theme_file_uri( 'assets/images/geogroup-logo.png' );
$kb_url        = home_url( '/knowledge-base/' );
$posts_page_id = (int) get_option( 'page_for_posts', 0 );
$news_url      = $posts_page_id > 0 ? get_permalink( $posts_page_id ) : home_url( '/news-blogs/' );
$gww_url       = (string) get_option( 'geowetlands_gww_url', 'https://www.globalwetlandwatch.org' );
$atlas_url     = (string) get_option( 'geowetlands_atlas_url', 'https://atlas.geowetlands.org' );
$gmw_url       = (string) get_option( 'geowetlands_gmw_url', 'https://www.globalmangrovewatch.org' );
?>
<!-- wp:html -->
<div class="gw-site-footer">
	<div class="gw-footer-inner">
		<div class="gw-footer-grid">
			<div>
				<a class="gw-footer-brand-box" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<img
						src="<?php echo esc_url( $logo_url ); ?>"
						alt="<?php esc_attr_e( 'GEO Wetlands', 'geowetlands' ); ?>"
						width="148"
						height="61"
						loading="lazy"
					/>
				</a>
				<p class="gw-footer-desc">
					<?php esc_html_e( 'A global collaborative initiative within the Group on Earth Observations (GEO) advancing Earth Observation science, open data, and policy tools for wetland conservation and wise use.', 'geowetlands' ); ?>
				</p>
				<a
					class="gw-footer-brand-box"
					href="https://www.earthobservations.org"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php esc_attr_e( 'Group on Earth Observations (GEO)', 'geowetlands' ); ?>"
				>
					<img
						src="<?php echo esc_url( $geogroup_url ); ?>"
						alt="<?php esc_attr_e( 'GEO: Group on Earth Observations', 'geowetlands' ); ?>"
						width="105"
						height="36"
						loading="lazy"
					/>
				</a>
			</div>

			<nav aria-label="<?php esc_attr_e( 'Community footer navigation', 'geowetlands' ); ?>">
				<h2 class="gw-footer-heading"><?php esc_html_e( 'Community', 'geowetlands' ); ?></h2>
				<ul class="gw-footer-links">
					<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About GEO Wetlands', 'geowetlands' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/work-programme/' ) ); ?>"><?php esc_html_e( 'Work Programme', 'geowetlands' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/partners/' ) ); ?>"><?php esc_html_e( 'Partners Directory', 'geowetlands' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/projects/' ) ); ?>"><?php esc_html_e( 'Projects', 'geowetlands' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact Secretariat', 'geowetlands' ); ?></a></li>
				</ul>
			</nav>

			<nav aria-label="<?php esc_attr_e( 'Knowledge Base footer navigation', 'geowetlands' ); ?>">
				<h2 class="gw-footer-heading"><?php esc_html_e( 'Knowledge & News', 'geowetlands' ); ?></h2>
				<ul class="gw-footer-links">
					<li><a href="<?php echo esc_url( $kb_url ); ?>"><?php esc_html_e( 'Knowledge Base Explorer', 'geowetlands' ); ?></a></li>
					<?php
					$gw_footer_types = function_exists( 'geowetlands_core_get_ordered_resource_types' ) ? geowetlands_core_get_ordered_resource_types() : array();
					if ( ! empty( $gw_footer_types ) ) :
						foreach ( $gw_footer_types as $gw_footer_type ) :
							?>
							<li><a href="<?php echo esc_url( add_query_arg( 'resource_type', $gw_footer_type->slug, $kb_url ) ); ?>"><?php echo esc_html( $gw_footer_type->name ); ?></a></li>
							<?php
						endforeach;
					else :
						?>
						<li><a href="<?php echo esc_url( add_query_arg( 'resource_type', 'dataset', $kb_url ) ); ?>"><?php esc_html_e( 'Datasets', 'geowetlands' ); ?></a></li>
						<li><a href="<?php echo esc_url( add_query_arg( 'resource_type', 'methodology', $kb_url ) ); ?>"><?php esc_html_e( 'Methodologies', 'geowetlands' ); ?></a></li>
						<li><a href="<?php echo esc_url( add_query_arg( 'resource_type', 'tools', $kb_url ) ); ?>"><?php esc_html_e( 'Tools', 'geowetlands' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( $news_url ); ?>"><?php esc_html_e( 'News', 'geowetlands' ); ?></a></li>
				</ul>
			</nav>

			<nav aria-label="<?php esc_attr_e( 'Data Portals footer navigation', 'geowetlands' ); ?>">
				<h2 class="gw-footer-heading"><?php esc_html_e( 'Geospatial Data Portals', 'geowetlands' ); ?></h2>
				<ul class="gw-footer-links">
					<li>
						<a href="<?php echo esc_url( $gww_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Global Wetland Watch ↗', 'geowetlands' ); ?>
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( $atlas_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Wetland Atlas ↗', 'geowetlands' ); ?>
						</a>
					</li>
					<li>
						<a href="<?php echo esc_url( $gmw_url ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Global Mangrove Watch ↗', 'geowetlands' ); ?>
						</a>
					</li>
					<li>
						<a href="https://www.ramsar.org" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Convention on Wetlands ↗', 'geowetlands' ); ?>
						</a>
					</li>
				</ul>
			</nav>
		</div>

		<div class="gw-footer-bottom">
			<p style="margin:0;">
				&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php esc_html_e( 'GEO Wetlands Initiative. All rights reserved.', 'geowetlands' ); ?>
			</p>
			<div class="gw-footer-legal">
				<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'geowetlands' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>"><?php esc_html_e( 'Cookie Policy', 'geowetlands' ); ?></a>
			</div>
		</div>
	</div>
</div>
<!-- /wp:html -->
