<?php
/**
 * Server-side render for `geowetlands/cpt-card-meta`.
 *
 * Contextual card header/meta pills inside Query Loops for `partner`, `project`, `kb_resource`, and `event`.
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

$gw_post_id   = isset( $block->context['postId'] ) ? absint( $block->context['postId'] ) : get_the_ID();
$gw_post_type = isset( $block->context['postType'] ) ? sanitize_key( (string) $block->context['postType'] ) : get_post_type( $gw_post_id );

if ( ! $gw_post_id || ! $gw_post_type ) {
	return;
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'gw-cpt-card-meta' ) );
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( 'partner' === $gw_post_type ) : ?>
		<?php
		$is_cc   = '1' === (string) get_post_meta( $gw_post_id, '_gw_is_coordination_committee', true );
		$gw_role = (string) get_post_meta( $gw_post_id, '_gw_short_role', true );
		?>
		<div class="gw-cpt-card-meta__row">
			<?php if ( $is_cc ) : ?>
				<span class="gw-badge gw-badge--cc"><?php esc_html_e( 'Coordination Committee', 'geowetlands-core' ); ?></span>
			<?php else : ?>
				<span class="gw-status-pill"><?php esc_html_e( 'Partner Organization', 'geowetlands-core' ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $gw_role ) : ?>
			<p class="gw-cpt-card-meta__sub"><?php echo esc_html( $gw_role ); ?></p>
		<?php endif; ?>

	<?php elseif ( 'project' === $gw_post_type ) : ?>
		<?php
		$gw_status = (string) get_post_meta( $gw_post_id, '_gw_status', true );
		$timeframe = (string) get_post_meta( $gw_post_id, '_gw_timeframe', true );
		$funder    = (string) get_post_meta( $gw_post_id, '_gw_funder', true );
		?>
		<div class="gw-cpt-card-meta__row">
			<span class="gw-status-pill gw-status-pill--<?php echo 'completed' === $gw_status ? 'completed' : 'active'; ?>">
				<?php echo esc_html( 'completed' === $gw_status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' ) ); ?>
			</span>
			<?php if ( '' !== $timeframe ) : ?>
				<span class="gw-cpt-card-meta__muted"><?php echo esc_html( $timeframe ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $funder ) : ?>
			<p class="gw-cpt-card-meta__sub"><?php echo esc_html( $funder ); ?></p>
		<?php endif; ?>

	<?php elseif ( 'kb_resource' === $gw_post_type ) : ?>
		<?php
		$rt_terms = get_the_terms( $gw_post_id, 'resource_type' );
		$coverage = (string) get_post_meta( $gw_post_id, '_gw_coverage', true );
		?>
		<div class="gw-cpt-card-meta__row">
			<?php if ( is_array( $rt_terms ) && ! empty( $rt_terms ) ) : ?>
				<?php $style = geowetlands_core_get_resource_type_style( $rt_terms[0]->slug ); ?>
				<span class="gw-badge gw-badge--resource" style="--gw-badge-bg: <?php echo esc_attr( $style['color'] ); ?>;">
					<?php echo esc_html( $rt_terms[0]->name ); ?>
				</span>
			<?php endif; ?>
			<?php if ( '' !== $coverage ) : ?>
				<span class="gw-cpt-card-meta__muted"><?php echo esc_html( $coverage ); ?></span>
			<?php endif; ?>
		</div>

	<?php elseif ( 'event' === $gw_post_type ) : ?>
		<?php
		$start_date = (string) get_post_meta( $gw_post_id, '_gw_start_date', true );
		$end_date   = (string) get_post_meta( $gw_post_id, '_gw_end_date', true );
		$location   = (string) get_post_meta( $gw_post_id, '_gw_location', true );
		?>
		<div class="gw-cpt-card-meta__row">
			<span class="gw-status-pill"><?php echo esc_html( geowetlands_core_format_event_date_range( $start_date, $end_date ) ); ?></span>
			<?php if ( '' !== $location ) : ?>
				<span class="gw-cpt-card-meta__muted"><?php echo esc_html( $location ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
