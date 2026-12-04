<?php
/**
 * Server-side render for `geowetlands/kb-overview`.
 *
 * Displays color-coded summary cards for Dataset, Methodology, Case Study, Course, and Software
 * with recent items and pre-filtered Knowledge Base links.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items_per_type = isset( $attributes['itemsPerType'] ) ? max( 1, min( 6, absint( $attributes['itemsPerType'] ) ) ) : 3;
$kb_base_url    = get_post_type_archive_link( 'kb_resource' );
if ( ! $kb_base_url ) {
	$kb_base_url = home_url( '/knowledge-base/' );
}

$resource_terms = geowetlands_core_get_ordered_resource_types();
$cards          = array();

foreach ( $resource_terms as $gw_term ) {
	$slug  = $gw_term->slug;
	$style = geowetlands_core_get_resource_type_style( $slug );

	$recent_posts = get_posts(
		array(
			'post_type'      => 'kb_resource',
			'post_status'    => 'publish',
			'posts_per_page' => $items_per_type,
			'orderby'        => 'date',
			'order'          => 'DESC',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded per-category overview query.
			'tax_query'      => array(
				array(
					'taxonomy' => 'resource_type',
					'field'    => 'slug',
					'terms'    => $slug,
				),
			),
		)
	);

	$cards[] = array(
		'slug'        => $slug,
		'name'        => $gw_term->name,
		'description' => '' !== $gw_term->description ? $gw_term->description : '',
		'count'       => (int) $gw_term->count,
		'color'       => $style['color'],
		'url'         => add_query_arg( 'resource_type', $slug, $kb_base_url ),
		'posts'       => $recent_posts,
	);
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-kb-overview' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="gw-kb-overview__grid">
		<?php foreach ( $cards as $card ) : ?>
			<section class="gw-overview-card" style="--gw-type-color: <?php echo esc_attr( $card['color'] ); ?>;">
				<div class="gw-overview-card__header">
					<span class="gw-badge gw-badge--resource" style="--gw-badge-bg: <?php echo esc_attr( $card['color'] ); ?>;">
						<?php echo esc_html( $card['name'] ); ?>
					</span>
					<span class="gw-overview-card__count">
						<?php
						printf(
							/* translators: %d: count of resources in this category */
							esc_html( _n( '%d item', '%d items', $card['count'], 'geowetlands-core' ) ),
							(int) $card['count']
						);
						?>
					</span>
				</div>

				<?php if ( '' !== $card['description'] ) : ?>
					<p class="gw-overview-card__desc"><?php echo esc_html( $card['description'] ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $card['posts'] ) ) : ?>
					<ul class="gw-overview-card__list">
						<?php foreach ( $card['posts'] as $resource_post ) : ?>
							<li>
								<a href="<?php echo esc_url( get_permalink( $resource_post ) ); ?>">
									<?php echo esc_html( get_the_title( $resource_post ) ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="gw-overview-card__empty">
						<?php esc_html_e( 'New resources being curated for this category.', 'geowetlands-core' ); ?>
					</p>
				<?php endif; ?>

				<div class="gw-overview-card__footer">
					<a class="gw-link-action" href="<?php echo esc_url( $card['url'] ); ?>">
						<?php
						printf(
							/* translators: %s: Resource type name */
							esc_html__( 'Explore %s resources', 'geowetlands-core' ),
							esc_html( $card['name'] )
						);
						?>
						<span aria-hidden="true">→</span>
					</a>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
</div>
