<?php
/**
 * Server-side render for `geowetlands/hero-banner`.
 *
 * Displays the GEO Wetlands landing page hero banner with:
 * - Rotating background satellite imagery from Pages -> Home (`_gw_hero_gallery_ids`)
 * - Automatic fallback to the Home page's Featured Image if set
 * - Automatic fallback to the Estuary Modern teal & contour wave background if neither is set
 * - Optional Media Library caption credit + accessible dot & pause controls
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_eyebrow     = isset( $attributes['eyebrow'] ) && '' !== trim( (string) $attributes['eyebrow'] )
	? sanitize_text_field( (string) $attributes['eyebrow'] )
	: __( 'Group on Earth Observations · Global Wetlands Initiative', 'geowetlands-core' );
$gw_heading     = isset( $attributes['heading'] ) && '' !== trim( (string) $attributes['heading'] )
	? sanitize_text_field( (string) $attributes['heading'] )
	: __( 'Earth Observation Knowledge & Open Data for the World’s Wetlands', 'geowetlands-core' );
$gw_lead        = isset( $attributes['lead'] ) && '' !== trim( (string) $attributes['lead'] )
	? sanitize_text_field( (string) $attributes['lead'] )
	: __( 'Connecting space agencies, researchers, policy conventions, and national focal points with validated geospatial datasets, monitoring methodologies, and open-source wetland tools.', 'geowetlands-core' );
$gw_placeholder = isset( $attributes['searchPlaceholder'] ) && '' !== trim( (string) $attributes['searchPlaceholder'] )
	? sanitize_text_field( (string) $attributes['searchPlaceholder'] )
	: __( 'Search datasets, methodologies, mangroves, peatlands, SDG 6.6.1…', 'geowetlands-core' );
$gw_btn_label   = isset( $attributes['searchButtonLabel'] ) && '' !== trim( (string) $attributes['searchButtonLabel'] )
	? sanitize_text_field( (string) $attributes['searchButtonLabel'] )
	: __( 'Search Knowledge Base', 'geowetlands-core' );

$gw_front_id = (int) get_option( 'page_on_front', 0 );
if ( $gw_front_id <= 0 ) {
	$gw_home_page = get_page_by_path( 'home', OBJECT, 'page' );
	if ( $gw_home_page instanceof WP_Post ) {
		$gw_front_id = (int) $gw_home_page->ID;
	}
}

$gw_attachment_ids = array();
$gw_interval_sec   = 30;

if ( $gw_front_id > 0 ) {
	$gw_csv          = geowetlands_core_sanitize_id_csv( get_post_meta( $gw_front_id, '_gw_hero_gallery_ids', true ) );
	$gw_interval_sec = geowetlands_core_sanitize_hero_interval( get_post_meta( $gw_front_id, '_gw_hero_interval_seconds', true ) );

	if ( '' !== $gw_csv ) {
		$gw_attachment_ids = array_map( 'absint', explode( ',', $gw_csv ) );
	} elseif ( has_post_thumbnail( $gw_front_id ) ) {
		$gw_thumb_id = (int) get_post_thumbnail_id( $gw_front_id );
		if ( $gw_thumb_id > 0 ) {
			$gw_attachment_ids = array( $gw_thumb_id );
		}
	}
}

$gw_slides = array();
foreach ( $gw_attachment_ids as $gw_att_id ) {
	$gw_img_url = wp_get_attachment_image_url( $gw_att_id, 'full' );
	if ( ! $gw_img_url ) {
		continue;
	}
	$gw_srcset   = wp_get_attachment_image_srcset( $gw_att_id, 'full' );
	$gw_caption  = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $gw_att_id ) ) );
	$gw_slides[] = array(
		'id'      => $gw_att_id,
		'url'     => $gw_img_url,
		'srcset'  => $gw_srcset ? $gw_srcset : '',
		'caption' => $gw_caption,
	);
}

$gw_has_imagery = ! empty( $gw_slides );
$gw_is_carousel = count( $gw_slides ) > 1;
$gw_kb_url      = get_post_type_archive_link( 'kb_resource' );
if ( ! $gw_kb_url ) {
	$gw_kb_url = home_url( '/knowledge-base/' );
}

$gw_classes = 'gw-hero';
if ( $gw_has_imagery ) {
	$gw_classes .= ' gw-hero--has-imagery';
}
if ( $gw_is_carousel ) {
	$gw_classes .= ' gw-hero--is-carousel';
}

$gw_extra_attrs = array(
	'class'           => $gw_classes,
	'aria-labelledby' => 'gw-hero-heading',
);
if ( $gw_is_carousel ) {
	$gw_extra_attrs['data-gw-hero-carousel'] = 'true';
	$gw_extra_attrs['data-interval-ms']      = (string) ( $gw_interval_sec * 1000 );
}

$gw_wrapper_attributes = get_block_wrapper_attributes( $gw_extra_attrs );
$gw_first_caption      = $gw_has_imagery ? $gw_slides[0]['caption'] : '';
?>
<section <?php echo $gw_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes. ?>>
	<?php if ( $gw_has_imagery ) : ?>
		<div class="gw-hero__slides" aria-hidden="true">
			<?php foreach ( $gw_slides as $gw_index => $gw_slide ) : ?>
				<div
					class="gw-hero__slide<?php echo 0 === $gw_index ? ' is-active' : ''; ?>"
					data-gw-hero-slide="<?php echo esc_attr( (string) $gw_index ); ?>"
					data-caption="<?php echo esc_attr( $gw_slide['caption'] ); ?>"
				>
					<img
						class="gw-hero__slide-img"
						src="<?php echo esc_url( $gw_slide['url'] ); ?>"
						<?php if ( '' !== $gw_slide['srcset'] ) : ?>
							srcset="<?php echo esc_attr( $gw_slide['srcset'] ); ?>"
							sizes="100vw"
						<?php endif; ?>
						alt=""
						<?php if ( 0 === $gw_index ) : ?>
							fetchpriority="high"
							loading="eager"
						<?php else : ?>
							loading="lazy"
							decoding="async"
						<?php endif; ?>
					/>
				</div>
			<?php endforeach; ?>
			<div class="gw-hero__scrim"></div>
		</div>
	<?php endif; ?>

	<div class="gw-hero__inner">
		<p class="gw-hero__eyebrow"><?php echo esc_html( $gw_eyebrow ); ?></p>
		<h1 id="gw-hero-heading" class="gw-hero__title">
			<?php echo esc_html( $gw_heading ); ?>
		</h1>
		<p class="gw-hero__lead">
			<?php echo esc_html( $gw_lead ); ?>
		</p>

		<form class="gw-hero__search" role="search" method="get" action="<?php echo esc_url( $gw_kb_url ); ?>">
			<label class="screen-reader-text" for="gw-hero-kb-q">
				<?php esc_html_e( 'Search the GEO Wetlands Knowledge Base', 'geowetlands-core' ); ?>
			</label>
			<input
				type="search"
				id="gw-hero-kb-q"
				name="q"
				class="gw-hero__search-input"
				placeholder="<?php echo esc_attr( $gw_placeholder ); ?>"
			/>
			<button type="submit" class="gw-hero__search-btn">
				<?php echo esc_html( $gw_btn_label ); ?>
			</button>
		</form>

		<div class="gw-hero__quick-links" aria-label="<?php esc_attr_e( 'Browse by Resource Type', 'geowetlands-core' ); ?>">
			<span><?php esc_html_e( 'Browse:', 'geowetlands-core' ); ?></span>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'dataset', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Datasets', 'geowetlands-core' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'methodology', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Methodologies', 'geowetlands-core' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'case-study', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Case Studies', 'geowetlands-core' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'course', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Courses', 'geowetlands-core' ); ?>
			</a>
			<a class="gw-hero__quick-pill" href="<?php echo esc_url( add_query_arg( 'resource_type', 'software', $gw_kb_url ) ); ?>">
				<?php esc_html_e( 'Software', 'geowetlands-core' ); ?>
			</a>
		</div>
	</div>

	<?php if ( $gw_has_imagery && ( $gw_is_carousel || '' !== $gw_first_caption ) ) : ?>
		<div class="gw-hero__controls-bar">
			<?php if ( $gw_is_carousel ) : ?>
				<div class="gw-hero__carousel-nav" role="group" aria-label="<?php esc_attr_e( 'Hero satellite imagery controls', 'geowetlands-core' ); ?>">
					<button
						type="button"
						class="gw-hero__pause-btn"
						data-gw-hero-pause
						aria-pressed="false"
						aria-label="<?php esc_attr_e( 'Pause satellite background rotation', 'geowetlands-core' ); ?>"
						title="<?php esc_attr_e( 'Pause / Play rotation', 'geowetlands-core' ); ?>"
					>
						<span data-gw-pause-icon aria-hidden="true">❚❚</span>
					</button>

					<div class="gw-hero__dots">
						<?php foreach ( $gw_slides as $gw_dot_index => $gw_dot_slide ) : ?>
							<?php unset( $gw_dot_slide ); ?>
							<button
								type="button"
								class="gw-hero__dot<?php echo 0 === $gw_dot_index ? ' is-active' : ''; ?>"
								data-gw-hero-dot="<?php echo esc_attr( (string) $gw_dot_index ); ?>"
								aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ __( 'Show satellite image %1$d of %2$d', 'geowetlands-core' ), $gw_dot_index + 1, count( $gw_slides ) ) ); ?>"
								<?php echo 0 === $gw_dot_index ? 'aria-current="true"' : ''; ?>
							></button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php else : ?>
				<span></span>
			<?php endif; ?>

			<p
				class="gw-hero__caption<?php echo '' === $gw_first_caption ? ' is-empty' : ''; ?>"
				data-gw-hero-caption
			>
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
					<circle cx="12" cy="12" r="9"></circle>
					<path d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 0 0 0 18M12 3a14.5 14.5 0 0 1 0 18"></path>
				</svg>
				<span data-gw-hero-caption-text><?php echo esc_html( $gw_first_caption ); ?></span>
			</p>
		</div>
	<?php endif; ?>
</section>
