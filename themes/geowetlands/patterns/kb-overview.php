<?php
/**
 * Title: Knowledge Base Overview Section
 * Slug: geowetlands/kb-overview-section
 * Categories: geowetlands-sections
 * Description: Color-coded summary cards for Dataset, Methodology, Case Study, Course, and Software resources.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$kb_url = home_url( '/knowledge-base/' );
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
				<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Curated Open Science Repository', 'geowetlands' ); ?></p>
				<!-- /wp:paragraph -->

				<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
				<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Knowledge Base by Resource Type', 'geowetlands' ); ?></h2>
				<!-- /wp:heading -->
			</div>
			<!-- /wp:group -->

			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button {"backgroundColor":"primary","textColor":"base"} -->
				<div class="wp-block-button"><a class="wp-block-button__link has-base-color has-primary-background-color has-text-color has-background wp-element-button" href="<?php echo esc_url( $kb_url ); ?>"><?php esc_html_e( 'Open Knowledge Base Explorer →', 'geowetlands' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->

		<!-- wp:geowetlands/kb-overview {"itemsPerType":3} /-->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
