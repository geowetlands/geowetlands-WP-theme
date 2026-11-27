<?php
/**
 * Server-side render for `geowetlands/event-details`.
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

$start_date       = (string) get_post_meta( $gw_post_id, '_gw_start_date', true );
$end_date         = (string) get_post_meta( $gw_post_id, '_gw_end_date', true );
$location         = (string) get_post_meta( $gw_post_id, '_gw_location', true );
$registration_url = (string) get_post_meta( $gw_post_id, '_gw_registration_url', true );
$date_range       = geowetlands_core_format_event_date_range( $start_date, $end_date );

$today       = current_time( 'Y-m-d' );
$compare_day = '' !== $end_date ? $end_date : $start_date;
$is_past     = '' !== $compare_day && $compare_day < $today;

$wetland_terms = get_the_terms( $gw_post_id, 'wetland_type' );
$region_terms  = get_the_terms( $gw_post_id, 'region' );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-event-details' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="gw-single-tax-bar">
		<span class="gw-status-pill gw-status-pill--<?php echo $is_past ? 'completed' : 'active'; ?>">
			<?php echo esc_html( $is_past ? __( 'Past Event', 'geowetlands-core' ) : __( 'Upcoming Event', 'geowetlands-core' ) ); ?>
		</span>

		<?php if ( is_array( $wetland_terms ) || is_array( $region_terms ) ) : ?>
			<ul class="gw-chip-list">
				<?php if ( is_array( $wetland_terms ) ) : ?>
					<?php foreach ( $wetland_terms as $term_item ) : ?>
						<li><span class="gw-chip"><?php echo esc_html( $term_item->name ); ?></span></li>
					<?php endforeach; ?>
				<?php endif; ?>
				<?php if ( is_array( $region_terms ) ) : ?>
					<?php foreach ( $region_terms as $term_item ) : ?>
						<li><span class="gw-chip"><?php echo esc_html( $term_item->name ); ?></span></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>

	<aside class="gw-meta-box" aria-label="<?php esc_attr_e( 'Event schedule and venue', 'geowetlands-core' ); ?>">
		<div class="gw-meta-box__main">
			<dl class="gw-meta-dl">
				<div class="gw-meta-dl__item">
					<dt><?php esc_html_e( 'Date', 'geowetlands-core' ); ?></dt>
					<dd><?php echo esc_html( $date_range ); ?></dd>
				</div>

				<?php if ( '' !== $location ) : ?>
					<div class="gw-meta-dl__item">
						<dt><?php esc_html_e( 'Location', 'geowetlands-core' ); ?></dt>
						<dd><?php echo esc_html( $location ); ?></dd>
					</div>
				<?php endif; ?>
			</dl>

			<?php if ( '' !== $registration_url ) : ?>
				<div class="gw-meta-box__cta">
					<a
						class="gw-btn <?php echo $is_past ? 'gw-btn--outline' : 'gw-btn--accent'; ?>"
						href="<?php echo esc_url( $registration_url ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php echo esc_html( $is_past ? __( 'Event Page / Proceedings', 'geowetlands-core' ) : __( 'Register / Join Event', 'geowetlands-core' ) ); ?>
						<span aria-hidden="true">↗</span>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</aside>
</div>
