<?php
/**
 * Title: Community Coordination Committee Section
 * Slug: geowetlands/coordination-committee
 * Categories: geowetlands-sections, geowetlands-pages
 * Description: Introduces the GEO Wetlands Community governance and dynamically renders Coordination Committee members.
 *
 * @package GeoWetlands
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- wp:group {"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide">
	<!-- wp:group {"className":"gw-section-header","layout":{"type":"default"}} -->
	<div class="wp-block-group gw-section-header">
		<!-- wp:paragraph {"className":"gw-section-header__eyebrow"} -->
		<p class="gw-section-header__eyebrow"><?php esc_html_e( 'Governance & Scientific Steering', 'geowetlands' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":2,"className":"gw-section-header__title"} -->
		<h2 class="wp-block-heading gw-section-header__title"><?php esc_html_e( 'Coordination Committee', 'geowetlands' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"gw-section-header__sub"} -->
		<p class="gw-section-header__sub"><?php esc_html_e( 'GEO Wetlands is guided by an international Coordination Committee uniting intergovernmental secretariats, space agencies, academic institutes, and conservation organizations.', 'geowetlands' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:geowetlands/coordination-committee {"showDirectoryCtas":true} /-->
</div>
<!-- /wp:group -->
