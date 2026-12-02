<?php
/**
 * Server-side render for `geowetlands/partner-details`.
 *
 * Sections:
 * - `profile`:   Logo, Coordination Committee badge, role, external website CTA.
 * - `relations`: Linked Projects & Knowledge Resources grouped by `resource_type`.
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
$is_cc       = '1' === (string) get_post_meta( $gw_post_id, '_gw_is_coordination_committee', true );
$short_role  = (string) get_post_meta( $gw_post_id, '_gw_short_role', true );
$logo_html   = get_the_post_thumbnail( $gw_post_id, 'medium', array( 'class' => 'gw-partner-hero__logo-img' ) );
$title_str   = get_the_title( $gw_post_id );
$initials    = strtoupper( substr( preg_replace( '/[^A-Za-z0-9]/', '', $title_str ), 0, 3 ) );

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => 'gw-partner-details gw-partner-details--' . $section,
	)
);
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'profile' === $section || 'all' === $section ) : ?>
		<div class="gw-partner-hero">
			<div class="gw-partner-hero__logo">
				<?php if ( '' !== $logo_html ) : ?>
					<?php echo wp_kses_post( $logo_html ); ?>
				<?php else : ?>
					<span class="gw-partner-card__monogram gw-partner-card__monogram--lg">
						<?php echo esc_html( '' !== $initials ? $initials : 'GW' ); ?>
					</span>
				<?php endif; ?>
			</div>

			<div class="gw-partner-hero__info">
				<?php if ( $is_cc ) : ?>
					<div class="gw-partner-hero__badges">
						<span class="gw-badge gw-badge--cc"><?php esc_html_e( 'Coordination Committee Member', 'geowetlands-core' ); ?></span>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $short_role ) : ?>
					<p class="gw-partner-hero__role"><?php echo esc_html( $short_role ); ?></p>
				<?php endif; ?>

				<?php if ( '' !== $website_url ) : ?>
					<div class="gw-partner-hero__actions">
						<a
							class="gw-btn gw-btn--primary"
							href="<?php echo esc_url( $website_url ); ?>"
							target="_blank"
							rel="noopener noreferrer"
						>
							<?php esc_html_e( 'Visit Organization Website', 'geowetlands-core' ); ?>
							<span aria-hidden="true">↗</span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( 'relations' === $section || 'all' === $section ) : ?>
		<?php
		$projects  = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_projects', 'project' );
		$resources = geowetlands_core_get_related_posts( $gw_post_id, '_gw_related_kb_resources', 'kb_resource' );

		// Group resources by resource_type.
		$grouped_resources = array();
		foreach ( $resources as $res_post ) {
			$rt_terms = get_the_terms( $res_post->ID, 'resource_type' );
			if ( is_array( $rt_terms ) && ! empty( $rt_terms ) ) {
				foreach ( $rt_terms as $rt_term ) {
					$slug = $rt_term->slug;
					if ( ! isset( $grouped_resources[ $slug ] ) ) {
						$style                      = geowetlands_core_get_resource_type_style( $slug );
						$grouped_resources[ $slug ] = array(
							'label' => $rt_term->name,
							'color' => $style['color'],
							'items' => array(),
						);
					}
					$grouped_resources[ $slug ]['items'][] = $res_post;
				}
			} else {
				if ( ! isset( $grouped_resources['other'] ) ) {
					$grouped_resources['other'] = array(
						'label' => __( 'Knowledge Resources', 'geowetlands-core' ),
						'color' => '#0D7A6D',
						'items' => array(),
					);
				}
				$grouped_resources['other']['items'][] = $res_post;
			}
		}
		?>

		<?php if ( ! empty( $projects ) || ! empty( $grouped_resources ) ) : ?>
			<div class="gw-related-sections">
				<?php if ( ! empty( $projects ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-partner-projects-heading">
						<h2 id="gw-partner-projects-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Collaborating Projects', 'geowetlands-core' ); ?>
						</h2>
						<div class="gw-mini-grid">
							<?php foreach ( $projects as $project_post ) : ?>
								<?php
								$gw_status = (string) get_post_meta( $project_post->ID, '_gw_status', true );
								$timeframe = (string) get_post_meta( $project_post->ID, '_gw_timeframe', true );
								?>
								<a class="gw-mini-card" href="<?php echo esc_url( get_permalink( $project_post ) ); ?>">
									<span class="gw-mini-card__content">
										<strong class="gw-mini-card__title"><?php echo esc_html( get_the_title( $project_post ) ); ?></strong>
										<span class="gw-mini-card__sub">
											<?php
											$gw_status_label = 'completed' === $gw_status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' );
											echo esc_html( '' !== $timeframe ? $gw_status_label . ' · ' . $timeframe : $gw_status_label );
											?>
										</span>
									</span>
								</a>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $grouped_resources ) ) : ?>
					<section class="gw-related-block" aria-labelledby="gw-partner-kb-heading">
						<h2 id="gw-partner-kb-heading" class="gw-related-block__title">
							<?php esc_html_e( 'Contributed Knowledge Resources', 'geowetlands-core' ); ?>
						</h2>

						<div class="gw-grouped-resources">
							<?php foreach ( $grouped_resources as $group ) : ?>
								<div class="gw-resource-group">
									<div class="gw-resource-group__header">
										<span class="gw-badge gw-badge--resource" style="--gw-badge-bg: <?php echo esc_attr( $group['color'] ); ?>;">
											<?php echo esc_html( $group['label'] ); ?>
										</span>
										<span class="gw-count-num">
											<?php
											printf(
												/* translators: %d: count of resources in group */
												esc_html( _n( '%d item', '%d items', count( $group['items'] ), 'geowetlands-core' ) ),
												count( $group['items'] )
											);
											?>
										</span>
									</div>

									<div class="gw-mini-grid">
										<?php foreach ( $group['items'] as $res_item ) : ?>
											<?php $coverage = (string) get_post_meta( $res_item->ID, '_gw_coverage', true ); ?>
											<a class="gw-mini-card" href="<?php echo esc_url( get_permalink( $res_item ) ); ?>">
												<span class="gw-mini-card__content">
													<strong class="gw-mini-card__title"><?php echo esc_html( get_the_title( $res_item ) ); ?></strong>
													<?php if ( '' !== $coverage ) : ?>
														<span class="gw-mini-card__sub"><?php echo esc_html( $coverage ); ?></span>
													<?php endif; ?>
												</span>
											</a>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
