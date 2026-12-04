<?php
/**
 * Server-side render for `geowetlands/latest-posts`.
 *
 * Queries recent `post` items in a prominent asymmetric editorial layout:
 * - Slot 1 (Lead): Prioritizes a post marked with `_gw_featured_frontpage = '1'`
 *   (or Sticky post), otherwise falls back to the newest published post.
 * - Slots 2+: Latest remaining published posts with compact thumbnails.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_posts_to_show = isset( $attributes['postsToShow'] ) ? max( 1, min( 9, absint( $attributes['postsToShow'] ) ) ) : 3;
$gw_lead_post     = null;

// 1. Prefer a post explicitly ticked as "Feature as main post on the Front Page".
$gw_featured_posts = get_posts(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'ignore_sticky_posts' => true,
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Featured front-page spotlight flag.
		'meta_key'            => '_gw_featured_frontpage',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact match on boolean flag '1'.
		'meta_value'          => '1',
	)
);

if ( ! empty( $gw_featured_posts ) ) {
	$gw_lead_post = $gw_featured_posts[0];
} else {
	// 2. Fallback to WordPress native Sticky Post if one is set.
	$gw_sticky_ids = get_option( 'sticky_posts' );
	if ( is_array( $gw_sticky_ids ) && ! empty( $gw_sticky_ids ) ) {
		$gw_sticky_posts = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'post__in'            => array_map( 'absint', $gw_sticky_ids ),
				'posts_per_page'      => 1,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
			)
		);
		if ( ! empty( $gw_sticky_posts ) ) {
			$gw_lead_post = $gw_sticky_posts[0];
		}
	}
}

$gw_recent_posts = array();
if ( $gw_lead_post instanceof WP_Post ) {
	$gw_recent_posts[] = $gw_lead_post;
	$gw_remaining      = $gw_posts_to_show - 1;
	if ( $gw_remaining > 0 ) {
		$gw_other_posts  = get_posts(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $gw_remaining,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'ignore_sticky_posts' => true,
				'exclude'             => array( $gw_lead_post->ID ),
			)
		);
		$gw_recent_posts = array_merge( $gw_recent_posts, $gw_other_posts );
	}
} else {
	$gw_recent_posts = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $gw_posts_to_show,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		)
	);
}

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
				$gw_excerpt   = wp_trim_words( $gw_raw_exc, $gw_is_lead ? 34 : 20, '…' );
				$gw_thumb     = get_the_post_thumbnail(
					$gw_post_item,
					$gw_is_lead ? 'large' : 'medium',
					array(
						'class'   => 'gw-news-card__img',
						'loading' => 'lazy',
					)
				);
				$gw_card_cls  = $gw_is_lead
					? 'gw-news-card gw-news-card--lead'
					: 'gw-news-card gw-news-card--secondary' . ( '' !== $gw_thumb ? ' has-thumb' : '' );
				?>
				<article class="<?php echo esc_attr( $gw_card_cls ); ?>">
					<?php if ( '' !== $gw_thumb ) : ?>
						<a
							class="<?php echo esc_attr( $gw_is_lead ? 'gw-news-card__media' : 'gw-news-card__thumb' ); ?>"
							href="<?php echo esc_url( get_permalink( $gw_post_item ) ); ?>"
							tabindex="-1"
							aria-hidden="true"
						>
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
			<p><?php esc_html_e( 'News articles will appear here once published.', 'geowetlands-core' ); ?></p>
		</div>
	<?php endif; ?>
</div>
