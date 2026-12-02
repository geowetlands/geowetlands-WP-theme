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

$gw_past_limit      = isset( $attributes['pastLimit'] ) ? max( 4, min( 50, absint( $attributes['pastLimit'] ) ) ) : 24;
$gw_upcoming_events = geowetlands_core_query_events_by_scope( 'upcoming', 50 );
$gw_past_events     = geowetlands_core_query_events_by_scope( 'past', $gw_past_limit );

$gw_wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-events-archive' ) );
?>
<div <?php echo $gw_wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<section class="gw-events-archive__section" aria-labelledby="gw-upcoming-events-heading">
		<div class="gw-events-archive__header">
			<h2 id="gw-upcoming-events-heading"><?php esc_html_e( 'Upcoming Events', 'geowetlands-core' ); ?></h2>
			<span class="gw-count-num">
				<?php
				printf(
					/* translators: %d: count of upcoming events */
					esc_html( _n( '(%d event)', '(%d events)', count( $gw_upcoming_events ), 'geowetlands-core' ) ),
					count( $gw_upcoming_events )
				);
				?>
			</span>
		</div>

		<?php if ( ! empty( $gw_upcoming_events ) ) : ?>
			<div class="gw-events-list">
				<?php foreach ( $gw_upcoming_events as $gw_event_post ) : ?>
					<?php echo geowetlands_core_render_event_card_html( $gw_event_post, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
			<span class="gw-count-num">
				<?php
				printf(
					/* translators: %d: count of past events */
					esc_html( _n( '(%d event)', '(%d events)', count( $gw_past_events ), 'geowetlands-core' ) ),
					count( $gw_past_events )
				);
				?>
			</span>
		</div>

		<?php if ( ! empty( $gw_past_events ) ) : ?>
			<div class="gw-events-list">
				<?php foreach ( $gw_past_events as $gw_event_post ) : ?>
					<?php echo geowetlands_core_render_event_card_html( $gw_event_post, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<div class="gw-empty-state gw-empty-state--compact">
				<p><?php esc_html_e( 'No past events archived yet.', 'geowetlands-core' ); ?></p>
			</div>
		<?php endif; ?>
	</section>
</div>
