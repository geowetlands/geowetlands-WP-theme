<?php
/**
 * Server-side render for `geowetlands/project-details`.
 *
 * Sections:
 * - `summary`:   Status badge, timeframe, funder, taxonomy chips, website CTA.
 * - `relations`: Partner Organizations & Related Knowledge Resources.
 * - `all`:       Renders both.
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Inner content.
 * @var WP_Block             $block      Block instance.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_post_id = isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
if ( ! $gw_post_id ) {
	return;
}

$section     = isset( $attributes['section'] ) ? sanitize_key( (string) $attributes['section'] ) : 'all';
$website_url = (string) get_post_meta( $gw_post_id, '_gw_website_url', true );
$timeframe   = (string) get_post_meta( $gw_post_id, '_gw_timeframe', true );
$gw_status   = (string) get_post_meta( $gw_post_id, '_gw_status', true );
$funder      = (string) get_post_meta( $gw_post_id, '_gw_funder', true );

if ( ! in_array( $gw_status, array( 'active', 'completed' ), true ) ) {
	$gw_status = 'active';
}

$wetland_terms = get_the_terms( $gw_post_id, 'wetland_type' );
$region_terms  = get_the_terms( $gw_post_id, 'region' );
$product_terms = get_the_terms( $gw_post_id, 'product_type' );

$kb_base_url = get_post_type_archive_link( 'kb_resource' );
if ( ! $kb_base_url ) {
	$kb_base_url = home_url( '/knowledge-base/' );
}

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'gw-project-details gw-project-details--' . $section,
	)
);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'summary' === $section || 'all' === $section ) : ?>
		<div class="gw-single-tax-bar">
			<span class="gw-status-pill gw-status-pill--<?php echo esc_attr( $gw_status ); ?>">
				<?php echo esc_html( 'completed' === $gw_status ? __( 'Completed Project', 'geowetlands-core' ) : __( 'Active Project', 'geowetlands-core' ) ); ?>
			</span>

			<ul class="gw-chip-list" aria-label="<?php esc_attr_e( 'Project classifications', 'geowetlands-core' ); ?>">
				<?php
				$tag_groups = array(
					'wetland_type' => $wetland_terms,
					'region'       => $region_terms,
					'product_type' => $product_terms,
				);
				foreach ( $tag_groups as $param_key => $terms_list ) :
					if ( is_array( $terms_list ) ) :
						foreach ( $terms_list as $term_item ) :
							?>
							<li>
								<a class="gw-chip" href="<?php echo esc_url( add_query_arg( $param_key, $term_item->slug, $kb_base_url ) ); ?>">
									<?php echo esc_html( $term_item->name ); ?>
								</a>
							</li>
							<?php
						endforeach;
					endif;
				endforeach;
				?>
			</ul>
		</div>

		<aside class="gw-meta-box" aria-label="<?php esc_attr_e( 'Project metadata', 'geowetlands-core' ); ?>">
			<div class="gw-meta-box__main">
				<dl class="gw-meta-dl">
					<div class="gw-meta-dl__item">
						<dt><?php esc_html_e( 'Status', 'geowetlands-core' ); ?></dt>
						<dd><?php echo esc_html( 'completed' === $gw_status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' ) ); ?></dd>
					</div>

					<?php if ( '' !== $timeframe ) : ?>
						<div class="gw-meta-dl__item">
							<dt><?php esc_html_e( 'Timeframe', 'geowetlands-core' ); ?></dt>
							<dd><?php echo esc_html( $timeframe ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( '' !== $funder ) : ?>
						<div class="gw-meta-dl__item gw-meta-dl__item--full">
							<dt><?php esc_html_e( 'Funding Agency / Lead', 'geowetlands-core' ); ?></dt>
							<dd><?php echo esc_html( $funder ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<?php if ( '' !== $website_url ) : ?>
					<div class="gw-meta-box__cta">
						<a
							class="gw-btn gw-btn--primary"
							href="<?php echo esc_url( $website_url ); ?>"
							target="_blank"
							rel="noopener noreferrer"
						>
							<?php esc_html_e( 'Project Website', 'geowetlands-core' ); ?>
							<span aria-hidden="true">↗</span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</aside>
	<?php endif; ?>

	<?php if ( 'relations' === $section || 'all' === $section ) : ?>
		<?php
		$partners  = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_partners', 'partner' );
		$resources = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_kb_resources', 'kb_resource' );
		?>
		<?php if ( ! empty( $partners ) || ! empty( $resources ) ) : ?>
			<div class="gw-related-sections">
				<?php if ( ! empty( $partners ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-proj-partners-heading">
						<h2 id="gw-proj-partners-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Partner Organizations', 'geowetlands-core' ); ?>
						</h2>
						<div class="gw-mini-grid">
							<?php foreach ( $partners as $partner_post ) : ?>
								<?php
								$gw_role = (string) get_post_meta( $partner_post->ID, '_gw_short_role', true );
								$thumb   = get_the_post_thumbnail( $partner_post, 'thumbnail', array( 'class' => 'gw-mini-card__logo' ) );
								?>
								<a class="gw-mini-card" href="<?php echo esc_url( get_permalink( $partner_post ) ); ?>">
									<?php if ( '' !== $thumb ) : ?>
										<span class="gw-mini-card__media"><?php echo wp_kses_post( $thumb ); ?></span>
									<?php endif; ?>
									<span class="gw-mini-card__content">
										<strong class="gw-mini-card__title"><?php echo esc_html( get_the_title( $partner_post ) ); ?></strong>
										<?php if ( '' !== $gw_role ) : ?>
											<span class="gw-mini-card__sub"><?php echo esc_html( $gw_role ); ?></span>
										<?php endif; ?>
									</span>
								</a>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $resources ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-proj-resources-heading">
						<h2 id="gw-proj-resources-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Related Knowledge Resources', 'geowetlands-core' ); ?>
						</h2>
						<div class="gw-mini-grid">
							<?php foreach ( $resources as $res_post ) : ?>
								<?php
								$rt_terms = get_the_terms( $res_post->ID, 'resource_type' );
								$rt_first = is_array( $rt_terms ) && ! empty( $rt_terms ) ? $rt_terms[0] : null;
								$rt_style = $rt_first ? geowetlands_core_get_resource_type_style( $rt_first->slug ) : null;
								$coverage = (string) get_post_meta( $res_post->ID, '_gw_coverage', true );
								?>
								<a class="gw-mini-card" href="<?php echo esc_url( get_permalink( $res_post ) ); ?>">
									<span class="gw-mini-card__content">
										<?php if ( $rt_first && $rt_style ) : ?>
											<span class="gw-mini-card__badges">
												<span class="gw-badge gw-badge--resource" style="--gw-badge-bg: <?php echo esc_attr( $rt_style['color'] ); ?>;">
													<?php echo esc_html( $rt_first->name ); ?>
												</span>
											</span>
										<?php endif; ?>
										<strong class="gw-mini-card__title"><?php echo esc_html( get_the_title( $res_post ) ); ?></strong>
										<?php if ( '' !== $coverage ) : ?>
											<span class="gw-mini-card__sub"><?php echo esc_html( $coverage ); ?></span>
										<?php endif; ?>
									</span>
								</a>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
