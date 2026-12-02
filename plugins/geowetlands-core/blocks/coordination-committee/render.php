<?php
/**
 * Server-side render for `geowetlands/coordination-committee`.
 *
 * Queries all `partner` posts where `_gw_is_coordination_committee = '1'` and renders
 * them in a clean 1px-divided editorial directory grid.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_show_ctas = ! isset( $attributes['showDirectoryCtas'] ) || (bool) $attributes['showDirectoryCtas'];

$gw_cc_partners = get_posts(
	array(
		'post_type'      => 'partner',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Coordination Committee flag lookup.
		'meta_key'       => '_gw_is_coordination_committee',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact match on boolean flag '1'.
		'meta_value'     => '1',
	)
);

$gw_partners_url = get_post_type_archive_link( 'partner' );
if ( ! $gw_partners_url ) {
	$gw_partners_url = home_url( '/partners/' );
}

$gw_projects_url = get_post_type_archive_link( 'project' );
if ( ! $gw_projects_url ) {
	$gw_projects_url = home_url( '/projects/' );
}

$gw_wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-coordination-committee' ) );
?>
<div <?php echo $gw_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $gw_cc_partners ) ) : ?>
		<div class="gw-partner-grid">
			<?php foreach ( $gw_cc_partners as $gw_partner_post ) : ?>
				<?php
				$gw_role        = (string) get_post_meta( $gw_partner_post->ID, '_gw_short_role', true );
				$gw_website_url = (string) get_post_meta( $gw_partner_post->ID, '_gw_website_url', true );
				$gw_logo_html   = get_the_post_thumbnail(
					$gw_partner_post,
					'medium',
					array(
						'class'   => 'gw-partner-card__logo-img',
						'loading' => 'lazy',
					)
				);
				$gw_title_str   = get_the_title( $gw_partner_post );
				$gw_initials    = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $gw_title_str ), 0, 3 ) );
				?>
				<article class="gw-partner-card">
					<a class="gw-partner-card__logo" href="<?php echo esc_url( get_permalink( $gw_partner_post ) ); ?>" aria-label="<?php echo esc_attr( $gw_title_str ); ?>">
						<?php if ( '' !== $gw_logo_html ) : ?>
							<?php echo wp_kses_post( $gw_logo_html ); ?>
						<?php else : ?>
							<span class="gw-partner-card__monogram"><?php echo esc_html( '' !== $gw_initials ? $gw_initials : 'GW' ); ?></span>
						<?php endif; ?>
					</a>

					<div class="gw-partner-card__content">
						<h3 class="gw-partner-card__title">
							<a href="<?php echo esc_url( get_permalink( $gw_partner_post ) ); ?>">
								<?php echo esc_html( $gw_title_str ); ?>
							</a>
						</h3>

						<?php if ( '' !== $gw_role ) : ?>
							<p class="gw-partner-card__role"><?php echo esc_html( $gw_role ); ?></p>
						<?php endif; ?>

						<div class="gw-partner-card__footer">
							<a class="gw-link-action" href="<?php echo esc_url( get_permalink( $gw_partner_post ) ); ?>">
								<?php esc_html_e( 'View profile', 'geowetlands-core' ); ?>
								<span aria-hidden="true">→</span>
							</a>
							<?php if ( '' !== $gw_website_url ) : ?>
								<a
									class="gw-link-action gw-link-action--external"
									href="<?php echo esc_url( $gw_website_url ); ?>"
									target="_blank"
									rel="noopener noreferrer"
								>
									<?php esc_html_e( 'Website', 'geowetlands-core' ); ?>
									<span aria-hidden="true">↗</span>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="gw-empty-state gw-empty-state--compact">
			<p><?php esc_html_e( 'Coordination Committee member profiles are being updated. Explore our full Partners Directory below.', 'geowetlands-core' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $gw_show_ctas ) : ?>
		<div class="gw-cc-cta-banner">
			<div class="gw-cc-cta-banner__text">
				<h3><?php esc_html_e( 'Explore the Global GEO Wetlands Network', 'geowetlands-core' ); ?></h3>
				<p><?php esc_html_e( 'Discover international space agencies, research institutes, UN bodies, and NGOs collaborating on Earth Observation wetland initiatives.', 'geowetlands-core' ); ?></p>
			</div>
			<div class="gw-cc-cta-banner__buttons">
				<a class="gw-btn gw-btn--primary" href="<?php echo esc_url( $gw_partners_url ); ?>">
					<?php esc_html_e( 'Full Partners Directory', 'geowetlands-core' ); ?>
				</a>
				<a class="gw-btn gw-btn--outline" href="<?php echo esc_url( $gw_projects_url ); ?>">
					<?php esc_html_e( 'Collaborative Projects', 'geowetlands-core' ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>
</div>
