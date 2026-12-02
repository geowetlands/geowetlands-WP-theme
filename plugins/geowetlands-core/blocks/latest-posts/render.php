<?php
/**
 * Server-side render for `geowetlands/latest-posts`.
 *
 * Queries recent `post` items in an asymmetric editorial layout (1 lead feature
 * paired with 2 stacked articles) using crisp typographic News / Blog metadata.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_posts_to_show = isset( $attributes['postsToShow'] ) ? max( 1, min( 9, absint( $attributes['postsToShow'] ) ) ) : 3;

$gw_recent_posts = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $gw_posts_to_show,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$gw_wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-latest-posts' ) );
?>
<div <?php echo $gw_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $gw_recent_posts ) ) : ?>
		<div class="gw-news-grid">
			<?php foreach ( $gw_recent_posts as $gw_idx => $gw_post_item ) : ?>
				<?php
				$gw_is_lead   = 0 === $gw_idx;
				$gw_cats      = get_the_category( $gw_post_item->ID );
				$gw_first_cat = ! empty( $gw_cats ) ? $gw_cats[0] : null;
				$gw_cat_slug  = $gw_first_cat ? $gw_first_cat->slug : 'news';
				$gw_cat_name  = $gw_first_cat ? $gw_first_cat->name : __( 'News', 'geowetlands-core' );
				$gw_raw_exc   = has_excerpt( $gw_post_item ) ? $gw_post_item->post_excerpt : wp_strip_all_tags( $gw_post_item->post_content );
				$gw_excerpt   = wp_trim_words( $gw_raw_exc, $gw_is_lead ? 34 : 22, '…' );
				$gw_thumb     = $gw_is_lead
					? get_the_post_thumbnail(
						$gw_post_item,
						'large',
						array(
							'class'   => 'gw-news-card__img',
							'loading' => 'lazy',
						)
					)
					: '';
				?>
				<article class="gw-news-card<?php echo $gw_is_lead ? ' gw-news-card--lead' : ''; ?>">
					<?php if ( '' !== $gw_thumb ) : ?>
						<a class="gw-news-card__media" href="<?php echo esc_url( get_permalink( $gw_post_item ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php echo wp_kses_post( $gw_thumb ); ?>
						</a>
					<?php endif; ?>

					<div class="gw-news-card__body">
						<div class="gw-meta-line">
							<span class="gw-meta-line__strong<?php echo 'blog' === $gw_cat_slug ? ' gw-meta-line__strong--secondary' : ''; ?>">
								<?php echo esc_html( $gw_cat_name ); ?>
							</span>
							<span aria-hidden="true">·</span>
							<time datetime="<?php echo esc_attr( get_the_date( 'c', $gw_post_item ) ); ?>">
								<?php echo esc_html( get_the_date( 'j M Y', $gw_post_item ) ); ?>
							</time>
						</div>

						<h3 class="gw-news-card__title">
							<a href="<?php echo esc_url( get_permalink( $gw_post_item ) ); ?>">
								<?php echo esc_html( get_the_title( $gw_post_item ) ); ?>
							</a>
						</h3>

						<?php if ( '' !== $gw_excerpt ) : ?>
							<p class="gw-news-card__excerpt"><?php echo esc_html( $gw_excerpt ); ?></p>
						<?php endif; ?>

						<div class="gw-news-card__footer">
							<a class="gw-link-action" href="<?php echo esc_url( get_permalink( $gw_post_item ) ); ?>">
								<?php esc_html_e( 'Read article', 'geowetlands-core' ); ?>
								<span aria-hidden="true">→</span>
							</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="gw-empty-state gw-empty-state--compact">
			<p><?php esc_html_e( 'News and community blog articles will appear here once published.', 'geowetlands-core' ); ?></p>
		</div>
	<?php endif; ?>
</div>
