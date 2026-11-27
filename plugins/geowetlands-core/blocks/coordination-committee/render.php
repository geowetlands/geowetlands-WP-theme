<?php
/**
 * Server-side render for `geowetlands/coordination-committee`.
 *
 * Queries all `partner` posts where `_gw_is_coordination_committee = '1'`.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$show_ctas = ! isset( $attributes['showDirectoryCtas'] ) || (bool) $attributes['showDirectoryCtas'];

$cc_partners = get_posts(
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

$partners_url = get_post_type_archive_link( 'partner' );
if ( ! $partners_url ) {
	$partners_url = home_url( '/partners/' );
}

$projects_url = get_post_type_archive_link( 'project' );
if ( ! $projects_url ) {
	$projects_url = home_url( '/projects/' );
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-coordination-committee' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $cc_partners ) ) : ?>
		<div class="gw-partner-grid">
			<?php foreach ( $cc_partners as $partner_post ) : ?>
				<?php
				$gw_role     = (string) get_post_meta( $partner_post->ID, '_gw_short_role', true );
				$website_url = (string) get_post_meta( $partner_post->ID, '_gw_website_url', true );
				$logo_html   = get_the_post_thumbnail(
					$partner_post,
					'medium',
					array(
						'class'   => 'gw-partner-card__logo-img',
						'loading' => 'lazy',
					)
				);
				$title_str   = get_the_title( $partner_post );
				$initials    = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $title_str ), 0, 3 ) );
				?>
				<article class="gw-partner-card gw-partner-card--cc">
					<div class="gw-partner-card__header">
						<a class="gw-partner-card__logo" href="<?php echo esc_url( get_permalink( $partner_post ) ); ?>" aria-label="<?php echo esc_attr( $title_str ); ?>">
							<?php if ( '' !== $logo_html ) : ?>
								<?php echo wp_kses_post( $logo_html ); ?>
							<?php else : ?>
								<span class="gw-partner-card__monogram"><?php echo esc_html( '' !== $initials ? $initials : 'GW' ); ?></span>
							<?php endif; ?>
						</a>
						<span class="gw-badge gw-badge--cc"><?php esc_html_e( 'Coordination Committee', 'geowetlands-core' ); ?></span>
					</div>

					<h3 class="gw-partner-card__title">
						<a href="<?php echo esc_url( get_permalink( $partner_post ) ); ?>">
							<?php echo esc_html( $title_str ); ?>
						</a>
					</h3>

					<?php if ( '' !== $gw_role ) : ?>
						<p class="gw-partner-card__role"><?php echo esc_html( $gw_role ); ?></p>
					<?php endif; ?>

					<div class="gw-partner-card__footer">
						<a class="gw-link-action" href="<?php echo esc_url( get_permalink( $partner_post ) ); ?>">
							<?php esc_html_e( 'View profile', 'geowetlands-core' ); ?>
							<span aria-hidden="true">→</span>
						</a>
						<?php if ( '' !== $website_url ) : ?>
							<a
								class="gw-link-action gw-link-action--external"
								href="<?php echo esc_url( $website_url ); ?>"
								target="_blank"
								rel="noopener noreferrer"
							>
								<?php esc_html_e( 'Website', 'geowetlands-core' ); ?>
								<span aria-hidden="true">↗</span>
							</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="gw-empty-state gw-empty-state--compact">
			<p><?php esc_html_e( 'Coordination Committee member profiles are being updated. Explore our full Partners Directory below.', 'geowetlands-core' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $show_ctas ) : ?>
		<div class="gw-cc-cta-banner">
			<div class="gw-cc-cta-banner__text">
				<h3><?php esc_html_e( 'Explore the Global GEO Wetlands Network', 'geowetlands-core' ); ?></h3>
				<p><?php esc_html_e( 'Discover international space agencies, research institutes, UN bodies, and NGOs collaborating on Earth Observation wetland initiatives.', 'geowetlands-core' ); ?></p>
			</div>
			<div class="gw-cc-cta-banner__buttons">
				<a class="gw-btn gw-btn--primary" href="<?php echo esc_url( $partners_url ); ?>">
					<?php esc_html_e( 'Full Partners Directory', 'geowetlands-core' ); ?>
				</a>
				<a class="gw-btn gw-btn--outline" href="<?php echo esc_url( $projects_url ); ?>">
					<?php esc_html_e( 'Collaborative Projects', 'geowetlands-core' ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>
</div>
