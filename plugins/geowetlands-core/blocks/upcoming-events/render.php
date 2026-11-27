<?php
/**
 * Server-side render for `geowetlands/upcoming-events`.
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$limit             = isset( $attributes['limit'] ) ? max( 1, min( 12, absint( $attributes['limit'] ) ) ) : 3;
$show_archive_link = ! isset( $attributes['showArchiveLink'] ) || (bool) $attributes['showArchiveLink'];
$upcoming_events   = geowetlands_core_query_events_by_scope( 'upcoming', $limit );

$events_archive_url = get_post_type_archive_link( 'event' );
if ( ! $events_archive_url ) {
	$events_archive_url = home_url( '/events/' );
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-upcoming-events' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( ! empty( $upcoming_events ) ) : ?>
		<div class="gw-events-list">
			<?php foreach ( $upcoming_events as $event_post ) : ?>
				<?php echo geowetlands_core_render_event_card_html( $event_post, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="gw-empty-state gw-empty-state--compact">
			<h3><?php esc_html_e( 'No upcoming events scheduled at the moment', 'geowetlands-core' ); ?></h3>
			<p><?php esc_html_e( 'Browse recordings, workshops, and conference proceedings in our events archive or subscribe to community updates.', 'geowetlands-core' ); ?></p>
			<a class="gw-btn gw-btn--outline" href="<?php echo esc_url( $events_archive_url ); ?>">
				<?php esc_html_e( 'Browse past events', 'geowetlands-core' ); ?>
			</a>
		</div>
	<?php endif; ?>

	<?php if ( $show_archive_link && ! empty( $upcoming_events ) ) : ?>
		<div class="gw-section-footer">
			<a class="gw-btn gw-btn--outline" href="<?php echo esc_url( $events_archive_url ); ?>">
				<?php esc_html_e( 'View full events calendar →', 'geowetlands-core' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>
