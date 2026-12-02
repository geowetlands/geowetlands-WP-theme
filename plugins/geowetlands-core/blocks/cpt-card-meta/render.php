<?php
/**
 * Server-side render for `geowetlands/cpt-card-meta`.
 *
 * Contextual typographic metadata inside Query Loops for `partner`, `project`, `kb_resource`, and `event`.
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
		$gw_is_cc = '1' === (string) get_post_meta( $gw_post_id, '_gw_is_coordination_committee', true );
		$gw_role  = (string) get_post_meta( $gw_post_id, '_gw_short_role', true );
		?>
		<?php if ( $gw_is_cc ) : ?>
			<div class="gw-meta-line">
				<span class="gw-meta-line__strong gw-meta-line__strong--secondary"><?php esc_html_e( 'Coordination Committee', 'geowetlands-core' ); ?></span>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $gw_role ) : ?>
			<p class="gw-cpt-card-meta__sub"><?php echo esc_html( $gw_role ); ?></p>
		<?php endif; ?>

	<?php elseif ( 'project' === $gw_post_type ) : ?>
		<?php
		$gw_status    = (string) get_post_meta( $gw_post_id, '_gw_status', true );
		$gw_timeframe = (string) get_post_meta( $gw_post_id, '_gw_timeframe', true );
		$gw_funder    = (string) get_post_meta( $gw_post_id, '_gw_funder', true );
		?>
		<div class="gw-meta-line">
			<span class="gw-meta-line__strong<?php echo 'completed' === $gw_status ? ' gw-meta-line__strong--muted' : ''; ?>">
				<?php echo esc_html( 'completed' === $gw_status ? __( 'Completed', 'geowetlands-core' ) : __( 'Active', 'geowetlands-core' ) ); ?>
			</span>
			<?php if ( '' !== $gw_timeframe ) : ?>
				<span aria-hidden="true">·</span>
				<span><?php echo esc_html( $gw_timeframe ); ?></span>
			<?php endif; ?>
		</div>
		<?php if ( '' !== $gw_funder ) : ?>
			<p class="gw-cpt-card-meta__sub"><?php echo esc_html( $gw_funder ); ?></p>
		<?php endif; ?>

	<?php elseif ( 'kb_resource' === $gw_post_type ) : ?>
		<?php
		$gw_rt_terms = get_the_terms( $gw_post_id, 'resource_type' );
		$gw_coverage = (string) get_post_meta( $gw_post_id, '_gw_coverage', true );
		?>
		<div class="gw-meta-line">
			<?php if ( is_array( $gw_rt_terms ) && ! empty( $gw_rt_terms ) ) : ?>
				<?php $gw_style = geowetlands_core_get_resource_type_style( $gw_rt_terms[0]->slug ); ?>
				<span class="gw-badge gw-badge--resource" style="--gw-badge-bg: <?php echo esc_attr( $gw_style['color'] ); ?>;">
					<?php echo esc_html( $gw_rt_terms[0]->name ); ?>
				</span>
			<?php endif; ?>
			<?php if ( '' !== $gw_coverage ) : ?>
				<span><?php echo esc_html( $gw_coverage ); ?></span>
			<?php endif; ?>
		</div>

	<?php elseif ( 'event' === $gw_post_type ) : ?>
		<?php
		$gw_start_date = (string) get_post_meta( $gw_post_id, '_gw_start_date', true );
		$gw_end_date   = (string) get_post_meta( $gw_post_id, '_gw_end_date', true );
		$gw_location   = (string) get_post_meta( $gw_post_id, '_gw_location', true );
		?>
		<div class="gw-meta-line">
			<span class="gw-meta-line__strong"><?php echo esc_html( geowetlands_core_format_event_date_range( $gw_start_date, $gw_end_date ) ); ?></span>
			<?php if ( '' !== $gw_location ) : ?>
				<span aria-hidden="true">·</span>
				<span><?php echo esc_html( $gw_location ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
