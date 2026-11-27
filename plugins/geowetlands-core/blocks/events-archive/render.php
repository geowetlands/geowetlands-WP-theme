<?php
/**
 * Server-side render for `geowetlands/events-archive`.
 *
 * Splits events into Upcoming (_gw_start_date >= today ASC) and Past (_gw_start_date < today DESC).
 *
 * @var array<string, mixed> $attributes Block attributes.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$past_limit      = isset( $attributes['pastLimit'] ) ? max( 4, min( 50, absint( $attributes['pastLimit'] ) ) ) : 24;
$upcoming_events = geowetlands_core_query_events_by_scope( 'upcoming', 50 );
$past_events     = geowetlands_core_query_events_by_scope( 'past', $past_limit );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-events-archive' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<section class="gw-events-archive__section" aria-labelledby="gw-upcoming-events-heading">
		<div class="gw-events-archive__header">
			<h2 id="gw-upcoming-events-heading"><?php esc_html_e( 'Upcoming Events', 'geowetlands-core' ); ?></h2>
			<span class="gw-count-pill"><?php echo esc_html( (string) count( $upcoming_events ) ); ?></span>
		</div>

		<?php if ( ! empty( $upcoming_events ) ) : ?>
			<div class="gw-events-list">
				<?php foreach ( $upcoming_events as $event_post ) : ?>
					<?php echo geowetlands_core_render_event_card_html( $event_post, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="gw-empty-state gw-empty-state--compact">
				<p><?php esc_html_e( 'There are currently no upcoming workshops, webinars, or conferences scheduled. Check back soon or explore past events below.', 'geowetlands-core' ); ?></p>
			</div>
		<?php endif; ?>
	</section>

	<section class="gw-events-archive__section gw-events-archive__section--past" aria-labelledby="gw-past-events-heading">
		<div class="gw-events-archive__header">
			<h2 id="gw-past-events-heading"><?php esc_html_e( 'Past Events & Workshops', 'geowetlands-core' ); ?></h2>
			<span class="gw-count-pill gw-count-pill--muted"><?php echo esc_html( (string) count( $past_events ) ); ?></span>
		</div>

		<?php if ( ! empty( $past_events ) ) : ?>
			<div class="gw-events-list">
				<?php foreach ( $past_events as $event_post ) : ?>
					<?php echo geowetlands_core_render_event_card_html( $event_post, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="gw-empty-state gw-empty-state--compact">
				<p><?php esc_html_e( 'No past events archived yet.', 'geowetlands-core' ); ?></p>
			</div>
		<?php endif; ?>
	</section>
</div>
