<?php
/**
 * Title: Contact Secretariat & Fluent Forms Layout
 * Slug: geowetlands/fluent-forms-contact
 * Categories: geowetlands-pages, geowetlands-sections
 * Description: Two-column contact page layout with organizational details and a styled Fluent Forms container.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"top":"36px","left":"40px"}}}} -->
<div class="wp-block-columns alignwide">
	<!-- wp:column {"width":"40%"} -->
	<div class="wp-block-column" style="flex-basis:40%">
		<!-- wp:group {"className":"gw-contact-card","layout":{"type":"default"}} -->
		<div class="wp-block-group gw-contact-card">
			<!-- wp:paragraph {"className":"gw-section-header__eyebrow"} -->
			<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Coordination Secretariat', 'geowetlands' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":2,"style":{"spacing":{"margin":{"top":"6px","bottom":"14px"}}}} -->
			<h2 class="wp-block-heading" style="margin-top:6px;margin-bottom:14px"><?php esc_html_e( 'Connect with GEO Wetlands', 'geowetlands' ); ?></h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"muted"} -->
			<p class="has-muted-color has-text-color"><?php esc_html_e( 'We welcome inquiries from national wetland focal points, research consortia, Earth Observation providers, and conservation practitioners.', 'geowetlands' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3,"fontSize":"base","style":{"spacing":{"margin":{"top":"24px","bottom":"6px"}}}} -->
			<h3 class="wp-block-heading has-base-font-size" style="margin-top:24px;margin-bottom:6px"><?php esc_html_e( 'Secretariat Host Institution', 'geowetlands' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"fontSize":"sm","textColor":"muted"} -->
			<p class="has-muted-color has-text-color has-sm-font-size"><?php esc_html_e( 'Center for Remote Sensing of Land Surfaces (ZFL), University of Bonn · Genscherallee 3, 53113 Bonn, Germany', 'geowetlands' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":3,"fontSize":"base","style":{"spacing":{"margin":{"top":"20px","bottom":"6px"}}}} -->
			<h3 class="wp-block-heading has-base-font-size" style="margin-top:20px;margin-bottom:6px"><?php esc_html_e( 'How to Collaborate', 'geowetlands' ); ?></h3>
			<!-- /wp:heading -->

			<!-- wp:list {"fontSize":"sm","textColor":"muted"} -->
			<ul class="has-muted-color has-text-color has-sm-font-size">
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Contribute a dataset, methodology, or open toolbox to the Knowledge Base', 'geowetlands' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Join as a GEO Wetlands Partner Organization or Work Programme contributor', 'geowetlands' ); ?></li>
				<!-- /wp:list-item -->
				<!-- wp:list-item -->
				<li><?php esc_html_e( 'Request technical guidance on national wetland inventories & SDG 6.6.1', 'geowetlands' ); ?></li>
				<!-- /wp:list-item -->
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:column -->

	<!-- wp:column {"width":"60%"} -->
	<div class="wp-block-column" style="flex-basis:60%">
		<!-- wp:geowetlands/fluent-contact-box {"formId":1,"fallbackEmail":"secretariat@geowetlands.org"} /-->
	</div>
	<!-- /wp:column -->
</div>
<!-- /wp:columns -->
