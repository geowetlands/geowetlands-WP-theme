<?php
/**
 * Server-side render for `geowetlands/latest-posts`.
 *
 * Queries recent `post` items with News / Blog category badges.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$posts_to_show = isset( $attributes['postsToShow'] ) ? max( 1, min( 9, absint( $attributes['postsToShow'] ) ) ) : 3;

$recent_posts = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => $posts_to_show,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-latest-posts' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $recent_posts ) ) : ?>
		<div class="gw-news-grid">
			<?php foreach ( $recent_posts as $post_item ) : ?>
				<?php
				$categories  = get_the_category( $post_item->ID );
				$primary_cat = ! empty( $categories ) ? $categories[0] : null;
				$cat_slug    = $primary_cat ? $primary_cat->slug : 'news';
				$cat_name    = $primary_cat ? $primary_cat->name : __( 'News', 'geowetlands-core' );
				$raw_excerpt = has_excerpt( $post_item ) ? $post_item->post_excerpt : wp_strip_all_tags( $post_item->post_content );
				$excerpt     = wp_trim_words( $raw_excerpt, 24, '…' );
				$thumb_html  = get_the_post_thumbnail(
					$post_item,
					'medium_large',
					array(
						'class'   => 'gw-news-card__img',
						'loading' => 'lazy',
					)
				);
				?>
				<article class="gw-news-card">
					<?php if ( '' !== $thumb_html ) : ?>
						<a class="gw-news-card__media" href="<?php echo esc_url( get_permalink( $post_item ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php echo wp_kses_post( $thumb_html ); ?>
						</a>
					<?php endif; ?>

					<div class="gw-news-card__body">
						<div class="gw-news-card__meta">
							<span class="gw-badge gw-badge--cat gw-badge--cat-<?php echo esc_attr( $cat_slug ); ?>">
								<?php echo esc_html( $cat_name ); ?>
							</span>
							<time class="gw-news-card__date" datetime="<?php echo esc_attr( get_the_date( 'c', $post_item ) ); ?>">
								<?php echo esc_html( get_the_date( 'j M Y', $post_item ) ); ?>
							</time>
						</div>

						<h3 class="gw-news-card__title">
							<a href="<?php echo esc_url( get_permalink( $post_item ) ); ?>">
								<?php echo esc_html( get_the_title( $post_item ) ); ?>
							</a>
						</h3>

						<?php if ( '' !== $excerpt ) : ?>
							<p class="gw-news-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
						<?php endif; ?>

						<div class="gw-news-card__footer">
							<a class="gw-link-action" href="<?php echo esc_url( get_permalink( $post_item ) ); ?>">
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
