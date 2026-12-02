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

$gw_start_date       = (string) get_post_meta( $gw_post_id, '_gw_start_date', true );
$gw_end_date         = (string) get_post_meta( $gw_post_id, '_gw_end_date', true );
$gw_location         = (string) get_post_meta( $gw_post_id, '_gw_location', true );
$gw_registration_url = (string) get_post_meta( $gw_post_id, '_gw_registration_url', true );
$gw_date_range       = geowetlands_core_format_event_date_range( $gw_start_date, $gw_end_date );

$gw_today       = current_time( 'Y-m-d' );
$gw_compare_day = '' !== $gw_end_date ? $gw_end_date : $gw_start_date;
$gw_is_past     = '' !== $gw_compare_day && $gw_compare_day < $gw_today;

$gw_wetland_terms = get_the_terms( $gw_post_id, 'wetland_type' );
$gw_region_terms  = get_the_terms( $gw_post_id, 'region' );

$gw_tax_names = array();
if ( is_array( $gw_wetland_terms ) ) {
	foreach ( $gw_wetland_terms as $gw_term_item ) {
		$gw_tax_names[] = $gw_term_item->name;
	}
}
if ( is_array( $gw_region_terms ) ) {
	foreach ( $gw_region_terms as $gw_term_item ) {
		$gw_tax_names[] = $gw_term_item->name;
	}
}

$gw_wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-event-details' ) );
?>
<div <?php echo $gw_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<aside class="gw-meta-box" aria-label="<?php esc_attr_e( 'Event schedule and venue', 'geowetlands-core' ); ?>">
		<div class="gw-meta-box__main">
			<dl class="gw-meta-dl">
				<div class="gw-meta-dl__item">
					<dt><?php esc_html_e( 'Date', 'geowetlands-core' ); ?></dt>
					<dd><?php echo esc_html( $gw_date_range ); ?></dd>
				</div>

				<div class="gw-meta-dl__item">
					<dt><?php esc_html_e( 'Status', 'geowetlands-core' ); ?></dt>
					<dd><?php echo esc_html( $gw_is_past ? __( 'Past event', 'geowetlands-core' ) : __( 'Upcoming event', 'geowetlands-core' ) ); ?></dd>
				</div>

				<?php if ( '' !== $gw_location ) : ?>
					<div class="gw-meta-dl__item">
						<dt><?php esc_html_e( 'Location', 'geowetlands-core' ); ?></dt>
						<dd><?php echo esc_html( $gw_location ); ?></dd>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $gw_tax_names ) ) : ?>
					<div class="gw-meta-dl__item">
						<dt><?php esc_html_e( 'Topics & regions', 'geowetlands-core' ); ?></dt>
						<dd><?php echo esc_html( implode( ' · ', $gw_tax_names ) ); ?></dd>
					</div>
				<?php endif; ?>
			</dl>

			<?php if ( '' !== $gw_registration_url ) : ?>
				<div class="gw-meta-box__cta">
					<a
						class="gw-btn <?php echo $gw_is_past ? 'gw-btn--outline' : 'gw-btn--accent'; ?>"
						href="<?php echo esc_url( $gw_registration_url ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php echo esc_html( $gw_is_past ? __( 'Event Page / Proceedings', 'geowetlands-core' ) : __( 'Register / Join Event', 'geowetlands-core' ) ); ?>
						<span aria-hidden="true">↗</span>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</aside>
</div>
