<?php
/**
 * Server-side render for `geowetlands/resource-details`.
 *
 * Sections:
 * - `header`:    Resource type badge + wetland_type, region, product_type tags.
 * - `summary`:   Metadata summary box (Access URL CTA, coverage, license, citation).
 * - `relations`: Auto-rendered Maintained by (Partners) & Related Projects.
 * - `all`:       Renders summary + relations.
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

$section = isset( $attributes['section'] ) ? sanitize_key( (string) $attributes['section'] ) : 'all';

$kb_base_url = get_post_type_archive_link( 'kb_resource' );
if ( ! $kb_base_url ) {
	$kb_base_url = home_url( '/knowledge-base/' );
}

$resource_terms = get_the_terms( $gw_post_id, 'resource_type' );
$wetland_terms  = get_the_terms( $gw_post_id, 'wetland_type' );
$region_terms   = get_the_terms( $gw_post_id, 'region' );
$product_terms  = get_the_terms( $gw_post_id, 'product_type' );

$external_url = (string) get_post_meta( $gw_post_id, '_gw_external_url', true );
$coverage     = (string) get_post_meta( $gw_post_id, '_gw_coverage', true );
$license      = (string) get_post_meta( $gw_post_id, '_gw_license', true );
$citation     = (string) get_post_meta( $gw_post_id, '_gw_citation', true );

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'gw-resource-details gw-resource-details--' . $section,
	)
);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'header' === $section || 'all' === $section ) : ?>
		<div class="gw-single-tax-bar">
			<?php if ( is_array( $resource_terms ) && ! empty( $resource_terms ) ) : ?>
				<div class="gw-single-tax-bar__primary">
					<?php foreach ( $resource_terms as $rt ) : ?>
						<?php $style = geowetlands_core_get_resource_type_style( $rt->slug ); ?>
						<a
							class="gw-badge gw-badge--resource"
							style="--gw-badge-bg: <?php echo esc_attr( $style['color'] ); ?>;"
							href="<?php echo esc_url( add_query_arg( 'resource_type', $rt->slug, $kb_base_url ) ); ?>"
						>
							<?php echo esc_html( $rt->name ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<ul class="gw-chip-list" aria-label="<?php esc_attr_e( 'Resource tags', 'geowetlands-core' ); ?>">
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
	<?php endif; ?>

	<?php if ( 'summary' === $section || 'all' === $section ) : ?>
		<aside class="gw-meta-box" aria-label="<?php esc_attr_e( 'Resource metadata summary', 'geowetlands-core' ); ?>">
			<div class="gw-meta-box__main">
				<dl class="gw-meta-dl">
					<?php if ( '' !== $coverage ) : ?>
						<div class="gw-meta-dl__item">
							<dt><?php esc_html_e( 'Coverage & Version', 'geowetlands-core' ); ?></dt>
							<dd><?php echo esc_html( $coverage ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( '' !== $license ) : ?>
						<div class="gw-meta-dl__item">
							<dt><?php esc_html_e( 'License & Access', 'geowetlands-core' ); ?></dt>
							<dd><?php echo esc_html( $license ); ?></dd>
						</div>
					<?php endif; ?>

					<?php if ( '' !== $citation ) : ?>
						<div class="gw-meta-dl__item gw-meta-dl__item--full">
							<dt><?php esc_html_e( 'Recommended Citation / Source', 'geowetlands-core' ); ?></dt>
							<dd class="gw-meta-dl__citation"><?php echo esc_html( $citation ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<?php if ( '' !== $external_url ) : ?>
					<div class="gw-meta-box__cta">
						<a
							class="gw-btn gw-btn--accent"
							href="<?php echo esc_url( $external_url ); ?>"
							target="_blank"
							rel="noopener noreferrer"
						>
							<?php esc_html_e( 'Access Resource', 'geowetlands-core' ); ?>
							<span aria-hidden="true">↗</span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</aside>
	<?php endif; ?>

	<?php if ( 'relations' === $section || 'all' === $section ) : ?>
		<?php
		$partners = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_partners', 'partner' );
		$projects = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_projects', 'project' );
		?>
		<?php if ( ! empty( $partners ) || ! empty( $projects ) ) : ?>
			<div class="gw-related-sections">
				<?php if ( ! empty( $partners ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-res-partners-heading">
						<h2 id="gw-res-partners-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Maintained by Partners', 'geowetlands-core' ); ?>
						</h2>
						<div class="gw-mini-grid">
							<?php foreach ( $partners as $partner_post ) : ?>
								<?php
								$gw_role = (string) get_post_meta( $partner_post->ID, '_gw_short_role', true );
								$is_cc   = '1' === (string) get_post_meta( $partner_post->ID, '_gw_is_coordination_committee', true );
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
										<?php elseif ( $is_cc ) : ?>
											<span class="gw-mini-card__sub"><?php esc_html_e( 'Coordination Committee Member', 'geowetlands-core' ); ?></span>
										<?php endif; ?>
									</span>
								</a>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $projects ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-res-projects-heading">
						<h2 id="gw-res-projects-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Related Projects', 'geowetlands-core' ); ?>
						</h2>
						<div class="gw-mini-grid">
							<?php foreach ( $projects as $project_post ) : ?>
								<?php
								$gw_status = (string) get_post_meta( $project_post->ID, '_gw_status', true );
								$timeframe = (string) get_post_meta( $project_post->ID, '_gw_timeframe', true );
								?>
								<a class="gw-mini-card" href="<?php echo esc_url( get_permalink( $project_post ) ); ?>">
									<span class="gw-mini-card__content">
										<span class="gw-mini-card__badges">
											<span class="gw-status-pill gw-status-pill--<?php echo 'completed' === $gw_status ? 'completed' : 'active'; ?>">
												<?php echo esc_html( 'completed' === $gw_status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' ) ); ?>
											</span>
											<?php if ( '' !== $timeframe ) : ?>
												<span class="gw-mini-card__time"><?php echo esc_html( $timeframe ); ?></span>
											<?php endif; ?>
										</span>
										<strong class="gw-mini-card__title"><?php echo esc_html( get_the_title( $project_post ) ); ?></strong>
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
