<?php
/**
 * Title: Default Site Header
 * Slug: geowetlands/header-default
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$logo_url     = get_theme_file_uri( 'assets/images/geo-wetlands-logo.png' );
$geogroup_url = get_theme_file_uri( 'assets/images/geogroup-logo.png' );
$kb_url       = home_url( '/knowledge-base/' );
?>
<!-- wp:html -->
<div class="gw-site-header">
	<div class="gw-header-inner">
		<a class="gw-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<img
				class="gw-brand-logo"
				src="<?php echo esc_url( $logo_url ); ?>"
				alt="<?php esc_attr_e( 'GEO Wetlands — Home', 'geowetlands' ); ?>"
				width="172"
				height="71"
			/>
		</a>
<!-- /wp:html -->

<!-- wp:navigation {"overlayMenu":"mobile","className":"gw-primary-nav","layout":{"type":"flex","justifyContent":"center","orientation":"horizontal"}} -->
	<!-- wp:navigation-submenu {"label":"<?php esc_attr_e( 'Community', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/community/' ) ); ?>","kind":"custom"} -->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'About', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/about/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Work Programme', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/work-programme/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Community Hub', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/community/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Partners', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/partners/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Projects', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/projects/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Contact', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/contact/' ) ); ?>","kind":"custom"} /-->
	<!-- /wp:navigation-submenu -->

	<!-- wp:navigation-submenu {"label":"<?php esc_attr_e( 'Latest', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/news-blogs/' ) ); ?>","kind":"custom"} -->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'News & Blogs', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/news-blogs/' ) ); ?>","kind":"custom"} /-->
		<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Events', 'geowetlands' ); ?>","url":"<?php echo esc_url( home_url( '/events/' ) ); ?>","kind":"custom"} /-->
	<!-- /wp:navigation-submenu -->

	<!-- wp:navigation-link {"label":"<?php esc_attr_e( 'Knowledge Base', 'geowetlands' ); ?>","url":"<?php echo esc_url( $kb_url ); ?>","kind":"custom"} /-->
<!-- /wp:navigation -->

<!-- wp:html -->
		<div class="gw-header-utilities">
			<button
				type="button"
				class="gw-search-toggle"
				data-gw-search-open
				aria-haspopup="dialog"
				aria-expanded="false"
				aria-controls="gw-search-dialog"
			>
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
					<circle cx="11" cy="11" r="7"></circle>
					<line x1="20" y1="20" x2="16.2" y2="16.2"></line>
				</svg>
				<span class="gw-search-toggle__label"><?php esc_html_e( 'Search', 'geowetlands' ); ?></span>
			</button>

			<a
				class="gw-geogroup-link"
				href="https://www.earthobservations.org"
				target="_blank"
				rel="noopener noreferrer"
				aria-label="<?php esc_attr_e( 'Group on Earth Observations (GEO) — opens external site', 'geowetlands' ); ?>"
			>
				<img
					class="gw-geogroup-logo"
					src="<?php echo esc_url( $geogroup_url ); ?>"
					alt="<?php esc_attr_e( 'GEO — Group on Earth Observations', 'geowetlands' ); ?>"
					width="115"
					height="40"
				/>
			</a>
		</div>
	</div>

	<dialog id="gw-search-dialog" class="gw-search-dialog" aria-labelledby="gw-search-dialog-title">
		<div class="gw-search-dialog__header">
			<h2 id="gw-search-dialog-title" class="gw-search-dialog__title">
				<?php esc_html_e( 'Search GEO Wetlands Portal', 'geowetlands' ); ?>
			</h2>
			<button type="button" class="gw-search-dialog__close" data-gw-search-close>
				<?php esc_html_e( 'Close (Esc)', 'geowetlands' ); ?>
			</button>
		</div>

		<form class="gw-search-dialog__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="gw-modal-search-input">
				<?php esc_html_e( 'Search portal resources, news, partners, and projects', 'geowetlands' ); ?>
			</label>
			<input
				type="search"
				id="gw-modal-search-input"
				name="s"
				class="gw-search-dialog__input"
				placeholder="<?php esc_attr_e( 'Search datasets, news, partners, projects, events…', 'geowetlands' ); ?>"
				required
			/>
			<button type="submit" class="gw-btn gw-btn--primary">
				<?php esc_html_e( 'Search', 'geowetlands' ); ?>
			</button>
		</form>

		<div class="gw-search-dialog__links">
			<span><?php esc_html_e( 'Explore directly:', 'geowetlands' ); ?></span>
			<a class="gw-chip" href="<?php echo esc_url( add_query_arg( 'resource_type', 'dataset', $kb_url ) ); ?>"><?php esc_html_e( 'Datasets', 'geowetlands' ); ?></a>
			<a class="gw-chip" href="<?php echo esc_url( add_query_arg( 'resource_type', 'methodology', $kb_url ) ); ?>"><?php esc_html_e( 'Methodologies', 'geowetlands' ); ?></a>
			<a class="gw-chip" href="<?php echo esc_url( add_query_arg( 'resource_type', 'software', $kb_url ) ); ?>"><?php esc_html_e( 'Software', 'geowetlands' ); ?></a>
			<a class="gw-chip" href="<?php echo esc_url( $kb_url ); ?>"><?php esc_html_e( 'Knowledge Base Explorer →', 'geowetlands' ); ?></a>
		</div>
	</dialog>
</div>
<!-- /wp:html -->
