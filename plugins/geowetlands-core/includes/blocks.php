<?php
/**
 * Dynamic Blocks Registration & Shared Render Helpers for GEO Wetlands Core.
 *
 * Registers server-rendered and interactive blocks in the `geowetlands` namespace:
 * - geowetlands/kb-explorer
 * - geowetlands/kb-overview
 * - geowetlands/upcoming-events
 * - geowetlands/events-archive
 * - geowetlands/coordination-committee
 * - geowetlands/resource-details
 * - geowetlands/partner-details
 * - geowetlands/project-details
 * - geowetlands/event-details
 * - geowetlands/latest-posts
 * - geowetlands/cpt-card-meta
 * - geowetlands/fluent-contact-box
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers custom "GEO Wetlands" block category in the Block Editor.
 *
 * @param array<int, array<string, mixed>> $categories Existing block categories.
 * @return array<int, array<string, mixed>>
 */
function geowetlands_core_register_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'geowetlands',
			'title' => __( 'GEO Wetlands', 'geowetlands-core' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'geowetlands_core_register_block_category' );

/**
 * Registers shared styles, editor scripts, and all GEO Wetlands dynamic blocks.
 *
 * @return void
 */
function geowetlands_core_register_blocks() {
	wp_register_style(
		'geowetlands-core-blocks-style',
		GEOWETLANDS_CORE_URL . 'assets/css/blocks.css',
		array(),
		GEOWETLANDS_CORE_VERSION
	);

	wp_register_script(
		'geowetlands-core-blocks-editor',
		GEOWETLANDS_CORE_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		GEOWETLANDS_CORE_VERSION,
		true
	);

	$block_dirs = array(
		'hero-banner',
		'kb-explorer',
		'kb-overview',
		'upcoming-events',
		'events-archive',
		'coordination-committee',
		'resource-details',
		'partner-details',
		'project-details',
		'event-details',
		'latest-posts',
		'cpt-card-meta',
		'fluent-contact-box',
	);

	foreach ( $block_dirs as $dir ) {
		$path = GEOWETLANDS_CORE_PATH . 'blocks/' . $dir;
		if ( file_exists( $path . '/block.json' ) ) {
			register_block_type( $path );
		}
	}
}
add_action( 'init', 'geowetlands_core_register_blocks', 15 );

/**
 * Preserves the `archive-kb_resource` template when `/knowledge-base/` is filtered
 * via taxonomy query parameters (e.g., `/knowledge-base/?resource_type=dataset`).
 *
 * @param WP_Query $query Active WP_Query instance.
 * @return void
 */
function geowetlands_core_preserve_kb_archive_template( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( 'kb_resource' === $query->get( 'post_type' ) && $query->is_post_type_archive ) {
		$query->is_tax     = false;
		$query->is_archive = true;
	}
}
add_action( 'parse_query', 'geowetlands_core_preserve_kb_archive_template', 20 );

/**
 * Formats an event start/end ISO date pair into a human-readable date range.
 *
 * @param string $start_date ISO YYYY-MM-DD start date.
 * @param string $end_date   Optional ISO YYYY-MM-DD end date.
 * @return string
 */
function geowetlands_core_format_event_date_range( $start_date, $end_date = '' ) {
	$start_ts = '' !== $start_date ? strtotime( $start_date . ' 00:00:00' ) : false;
	if ( ! $start_ts ) {
		return __( 'Date TBA', 'geowetlands-core' );
	}

	$end_ts = '' !== $end_date ? strtotime( $end_date . ' 00:00:00' ) : false;
	if ( ! $end_ts || $end_date === $start_date ) {
		return date_i18n( 'j M Y', $start_ts );
	}

	if ( gmdate( 'Y-m', $start_ts ) === gmdate( 'Y-m', $end_ts ) ) {
		return date_i18n( 'j', $start_ts ) . '–' . date_i18n( 'j M Y', $end_ts );
	}

	if ( gmdate( 'Y', $start_ts ) === gmdate( 'Y', $end_ts ) ) {
		return date_i18n( 'j M', $start_ts ) . ' – ' . date_i18n( 'j M Y', $end_ts );
	}

	return date_i18n( 'j M Y', $start_ts ) . ' – ' . date_i18n( 'j M Y', $end_ts );
}

/**
 * Renders HTML for a single Knowledge Base resource card (used by KB Explorer SSR).
 *
 * @param array<string, mixed> $item Formatted KB resource item from `geowetlands_core_format_kb_resource_item`.
 * @return string
 */
function geowetlands_core_render_kb_card_html( $item ) {
	$kb_base_url = get_post_type_archive_link( 'kb_resource' );
	if ( ! $kb_base_url ) {
		$kb_base_url = home_url( '/knowledge-base/' );
	}

	ob_start();
	?>
	<article class="gw-kb-card" data-resource-id="<?php echo esc_attr( (string) $item['id'] ); ?>">
		<div class="gw-kb-card__top">
			<div class="gw-kb-card__badges">
				<?php if ( ! empty( $item['resource_types'] ) ) : ?>
					<?php foreach ( $item['resource_types'] as $rt ) : ?>
						<span
							class="gw-badge gw-badge--resource gw-badge--<?php echo esc_attr( $rt['slug'] ); ?>"
							style="--gw-badge-bg: <?php echo esc_attr( $rt['color'] ); ?>;"
						>
							<?php echo esc_html( $rt['name'] ); ?>
						</span>
					<?php endforeach; ?>
				<?php else : ?>
					<span class="gw-badge gw-badge--resource">
						<?php esc_html_e( 'Resource', 'geowetlands-core' ); ?>
					</span>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $item['coverage'] ) ) : ?>
				<span class="gw-kb-card__coverage"><?php echo esc_html( $item['coverage'] ); ?></span>
			<?php endif; ?>
		</div>

		<h3 class="gw-kb-card__title">
			<a href="<?php echo esc_url( $item['link'] ); ?>">
				<?php echo esc_html( $item['title'] ); ?>
			</a>
		</h3>

		<?php if ( ! empty( $item['excerpt'] ) ) : ?>
			<p class="gw-kb-card__excerpt"><?php echo esc_html( $item['excerpt'] ); ?></p>
		<?php endif; ?>

		<?php
		$chips = array();
		foreach ( $item['wetland_types'] as $wt ) {
			$chips[] = array(
				'label' => $wt['name'],
				'url'   => add_query_arg( 'wetland_type', $wt['slug'], $kb_base_url ),
			);
		}
		foreach ( $item['regions'] as $rg ) {
			$chips[] = array(
				'label' => $rg['name'],
				'url'   => add_query_arg( 'region', $rg['slug'], $kb_base_url ),
			);
		}
		foreach ( $item['product_types'] as $pt ) {
			$chips[] = array(
				'label' => $pt['name'],
				'url'   => add_query_arg( 'product_type', $pt['slug'], $kb_base_url ),
			);
		}
		?>
		<?php if ( ! empty( $chips ) ) : ?>
			<ul class="gw-chip-list" aria-label="<?php esc_attr_e( 'Resource classifications', 'geowetlands-core' ); ?>">
				<?php foreach ( array_slice( $chips, 0, 5 ) as $chip ) : ?>
					<li>
						<a class="gw-chip" href="<?php echo esc_url( $chip['url'] ); ?>">
							<?php echo esc_html( $chip['label'] ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<div class="gw-kb-card__footer">
			<div class="gw-kb-card__meta">
				<?php if ( ! empty( $item['partners'] ) ) : ?>
					<span class="gw-kb-card__partners">
						<?php
						$partner_names = array_map(
							static function ( $p ) {
								return $p['title'];
							},
							array_slice( $item['partners'], 0, 2 )
						);
						echo esc_html( implode( ' · ', $partner_names ) );
						if ( count( $item['partners'] ) > 2 ) {
							echo esc_html( ' +' . ( count( $item['partners'] ) - 2 ) );
						}
						?>
					</span>
				<?php elseif ( ! empty( $item['license'] ) ) : ?>
					<span class="gw-kb-card__license"><?php echo esc_html( $item['license'] ); ?></span>
				<?php endif; ?>
			</div>

			<div class="gw-kb-card__actions">
				<?php if ( ! empty( $item['external_url'] ) ) : ?>
					<a
						class="gw-link-action gw-link-action--external"
						href="<?php echo esc_url( $item['external_url'] ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Access', 'geowetlands-core' ); ?>
						<span aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
				<a class="gw-link-action" href="<?php echo esc_url( $item['link'] ); ?>">
					<?php esc_html_e( 'Details', 'geowetlands-core' ); ?>
					<span aria-hidden="true">→</span>
				</a>
			</div>
		</div>
	</article>
	<?php
	return (string) ob_get_clean();
}

/**
 * Renders HTML for an Event card (used by Upcoming Events and Events Archive blocks).
 *
 * @param WP_Post $event_post Event post object.
 * @param bool    $is_past    Whether this event is in the past.
 * @return string
 */
function geowetlands_core_render_event_card_html( $event_post, $is_past = false ) {
	$start_date       = (string) get_post_meta( $event_post->ID, '_gw_start_date', true );
	$end_date         = (string) get_post_meta( $event_post->ID, '_gw_end_date', true );
	$location         = (string) get_post_meta( $event_post->ID, '_gw_location', true );
	$registration_url = (string) get_post_meta( $event_post->ID, '_gw_registration_url', true );
	$date_label       = geowetlands_core_format_event_date_range( $start_date, $end_date );

	$start_ts = '' !== $start_date ? strtotime( $start_date . ' 00:00:00' ) : false;
	$day_num  = $start_ts ? date_i18n( 'd', $start_ts ) : '—';
	$mon_lbl  = $start_ts ? date_i18n( 'M', $start_ts ) : '';
	$year_lbl = $start_ts ? date_i18n( 'Y', $start_ts ) : '';

	$raw_excerpt = has_excerpt( $event_post ) ? $event_post->post_excerpt : wp_strip_all_tags( $event_post->post_content );
	$excerpt     = wp_trim_words( $raw_excerpt, 22, '…' );

	ob_start();
	?>
	<article class="gw-event-card<?php echo $is_past ? ' gw-event-card--past' : ''; ?>">
		<div class="gw-event-card__date-badge" aria-hidden="true">
			<span class="gw-event-card__month"><?php echo esc_html( $mon_lbl ); ?></span>
			<span class="gw-event-card__day"><?php echo esc_html( $day_num ); ?></span>
			<span class="gw-event-card__year"><?php echo esc_html( $year_lbl ); ?></span>
		</div>

		<div class="gw-event-card__body">
			<div class="gw-event-card__meta">
				<span class="gw-event-card__range"><?php echo esc_html( $date_label ); ?></span>
				<?php if ( '' !== $location ) : ?>
					<span class="gw-event-card__sep" aria-hidden="true">·</span>
					<span class="gw-event-card__location"><?php echo esc_html( $location ); ?></span>
				<?php endif; ?>
			</div>

			<h3 class="gw-event-card__title">
				<a href="<?php echo esc_url( get_permalink( $event_post ) ); ?>">
					<?php echo esc_html( get_the_title( $event_post ) ); ?>
				</a>
			</h3>

			<?php if ( '' !== $excerpt ) : ?>
				<p class="gw-event-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
			<?php endif; ?>

			<div class="gw-event-card__actions">
				<a class="gw-link-action" href="<?php echo esc_url( get_permalink( $event_post ) ); ?>">
					<?php esc_html_e( 'Event details', 'geowetlands-core' ); ?>
					<span aria-hidden="true">→</span>
				</a>
				<?php if ( ! $is_past && '' !== $registration_url ) : ?>
					<a
						class="gw-link-action gw-link-action--external"
						href="<?php echo esc_url( $registration_url ); ?>"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Register', 'geowetlands-core' ); ?>
						<span aria-hidden="true">↗</span>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
	return (string) ob_get_clean();
}
