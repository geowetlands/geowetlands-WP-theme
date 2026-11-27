<?php
/**
 * Server-side render for `geowetlands/kb-explorer`.
 *
 * Renders the initial SEO-friendly filtered result set from URL query parameters
 * (or block attributes / current taxonomy archive context) and hydrates progressive
 * REST filtering via `view.js`.
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Inner block content.
 * @var WP_Block             $block      Block instance.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gw_per_page           = isset( $attributes['perPage'] ) ? max( 1, min( 48, absint( $attributes['perPage'] ) ) ) : 12;
$default_resource_type = isset( $attributes['defaultResourceType'] ) ? sanitize_title( (string) $attributes['defaultResourceType'] ) : '';
$show_partner_filter   = ! isset( $attributes['showPartnerFilter'] ) || (bool) $attributes['showPartnerFilter'];

// If rendered on a taxonomy archive (e.g. /resource-type/dataset/), inherit the queried term as default.
if ( '' === $default_resource_type && is_tax( 'resource_type' ) ) {
	$queried_obj = get_queried_object();
	if ( $queried_obj instanceof WP_Term ) {
		$default_resource_type = $queried_obj->slug;
	}
}

// Read sanitized GET query parameters for bookmarkable SSR state.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public read-only archive filtering via URL query params.
$initial_params = array(
	'q'             => isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '',
	'resource_type' => isset( $_GET['resource_type'] ) ? sanitize_title( wp_unslash( $_GET['resource_type'] ) ) : $default_resource_type,
	'wetland_type'  => isset( $_GET['wetland_type'] ) ? sanitize_title( wp_unslash( $_GET['wetland_type'] ) ) : '',
	'region'        => isset( $_GET['region'] ) ? sanitize_title( wp_unslash( $_GET['region'] ) ) : '',
	'product_type'  => isset( $_GET['product_type'] ) ? sanitize_title( wp_unslash( $_GET['product_type'] ) ) : '',
	'partner'       => isset( $_GET['partner'] ) ? sanitize_text_field( wp_unslash( $_GET['partner'] ) ) : '',
	'sort'          => isset( $_GET['sort'] ) ? sanitize_key( wp_unslash( $_GET['sort'] ) ) : 'newest',
	'kb_page'       => isset( $_GET['kb_page'] ) ? absint( wp_unslash( $_GET['kb_page'] ) ) : 1,
	'per_page'      => $gw_per_page,
);
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$query_result = geowetlands_core_query_kb_resources( $initial_params );
$filters      = $query_result['filters'];

$resource_terms = get_terms(
	array(
		'taxonomy'   => 'resource_type',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
$wetland_terms  = get_terms(
	array(
		'taxonomy'   => 'wetland_type',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
$region_terms   = get_terms(
	array(
		'taxonomy'   => 'region',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
$product_terms  = get_terms(
	array(
		'taxonomy'   => 'product_type',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);

$partner_options = array();
if ( $show_partner_filter ) {
	$partner_posts = get_posts(
		array(
			'post_type'      => 'partner',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	foreach ( $partner_posts as $partner_post ) {
		$partner_options[] = array(
			'slug'  => $partner_post->post_name,
			'title' => get_the_title( $partner_post ),
		);
	}
}

$kb_archive_url = get_post_type_archive_link( 'kb_resource' );
if ( ! $kb_archive_url ) {
	$kb_archive_url = home_url( '/knowledge-base/' );
}

$rest_endpoint = rest_url( 'geowetlands/v1/kb-resources' );
$instance_id   = wp_unique_id( 'gw-kb-explorer-' );

$has_active_filters = (
	'' !== $filters['q'] ||
	'' !== $filters['resource_type'] ||
	'' !== $filters['wetland_type'] ||
	'' !== $filters['region'] ||
	'' !== $filters['product_type'] ||
	'' !== $filters['partner']
);

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class'               => 'gw-kb-explorer',
		'id'                  => $instance_id,
		'data-gw-kb-explorer' => 'true',
		'data-rest-url'       => esc_url( $rest_endpoint ),
		'data-base-url'       => esc_url( $kb_archive_url ),
		'data-per-page'       => (string) $gw_per_page,
	)
);
?>
<section <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes. ?> aria-label="<?php esc_attr_e( 'Knowledge Base Explorer', 'geowetlands-core' ); ?>">
	<form class="gw-kb-explorer__controls" method="get" action="<?php echo esc_url( $kb_archive_url ); ?>" data-gw-kb-form>
		<div class="gw-kb-explorer__search-row">
			<div class="gw-kb-explorer__search-box">
				<label class="screen-reader-text" for="<?php echo esc_attr( $instance_id . '-q' ); ?>">
					<?php esc_html_e( 'Search knowledge resources', 'geowetlands-core' ); ?>
				</label>
				<svg class="gw-kb-explorer__search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
					<circle cx="11" cy="11" r="7"></circle>
					<line x1="20" y1="20" x2="16.2" y2="16.2"></line>
				</svg>
				<input
					type="search"
					id="<?php echo esc_attr( $instance_id . '-q' ); ?>"
					name="q"
					value="<?php echo esc_attr( $filters['q'] ); ?>"
					placeholder="<?php esc_attr_e( 'Search datasets, methodologies, case studies, software, courses…', 'geowetlands-core' ); ?>"
					class="gw-kb-explorer__search-input"
					autocomplete="off"
					data-gw-filter="q"
				/>
				<button type="submit" class="gw-btn gw-btn--primary gw-kb-explorer__submit">
					<?php esc_html_e( 'Search', 'geowetlands-core' ); ?>
				</button>
			</div>

			<div class="gw-kb-explorer__sort-box">
				<label class="gw-kb-explorer__sort-label" for="<?php echo esc_attr( $instance_id . '-sort' ); ?>">
					<?php esc_html_e( 'Sort by', 'geowetlands-core' ); ?>
				</label>
				<select
					id="<?php echo esc_attr( $instance_id . '-sort' ); ?>"
					name="sort"
					class="gw-kb-explorer__select"
					data-gw-filter="sort"
				>
					<option value="newest" <?php selected( $filters['sort'], 'newest' ); ?>><?php esc_html_e( 'Newest first', 'geowetlands-core' ); ?></option>
					<option value="updated" <?php selected( $filters['sort'], 'updated' ); ?>><?php esc_html_e( 'Recently updated', 'geowetlands-core' ); ?></option>
					<option value="title_asc" <?php selected( $filters['sort'], 'title_asc' ); ?>><?php esc_html_e( 'Title (A–Z)', 'geowetlands-core' ); ?></option>
				</select>
			</div>
		</div>

		<?php if ( is_array( $resource_terms ) && ! empty( $resource_terms ) ) : ?>
			<div class="gw-kb-explorer__pills" role="group" aria-label="<?php esc_attr_e( 'Filter by Resource Type', 'geowetlands-core' ); ?>">
				<button
					type="button"
					class="gw-pill<?php echo '' === $filters['resource_type'] ? ' is-active' : ''; ?>"
					data-gw-pill-type=""
					aria-pressed="<?php echo '' === $filters['resource_type'] ? 'true' : 'false'; ?>"
				>
					<?php esc_html_e( 'All Types', 'geowetlands-core' ); ?>
				</button>
				<?php foreach ( $resource_terms as $rt_term ) : ?>
					<?php
					$rt_style  = geowetlands_core_get_resource_type_style( $rt_term->slug );
					$is_active = $filters['resource_type'] === $rt_term->slug;
					?>
					<button
						type="button"
						class="gw-pill gw-pill--<?php echo esc_attr( $rt_term->slug ); ?><?php echo $is_active ? ' is-active' : ''; ?>"
						style="--gw-pill-color: <?php echo esc_attr( $rt_style['color'] ); ?>;"
						data-gw-pill-type="<?php echo esc_attr( $rt_term->slug ); ?>"
						aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
					>
						<span class="gw-pill__dot" aria-hidden="true"></span>
						<span><?php echo esc_html( $rt_term->name ); ?></span>
					</button>
				<?php endforeach; ?>
				<input type="hidden" name="resource_type" value="<?php echo esc_attr( $filters['resource_type'] ); ?>" data-gw-filter="resource_type" />
			</div>
		<?php endif; ?>

		<div class="gw-kb-explorer__dropdowns">
			<div class="gw-filter-group">
				<label for="<?php echo esc_attr( $instance_id . '-wetland' ); ?>"><?php esc_html_e( 'Wetland Type', 'geowetlands-core' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-wetland' ); ?>" name="wetland_type" class="gw-kb-explorer__select" data-gw-filter="wetland_type">
					<option value=""><?php esc_html_e( 'All Wetland Types', 'geowetlands-core' ); ?></option>
					<?php if ( is_array( $wetland_terms ) ) : ?>
						<?php foreach ( $wetland_terms as $gw_term ) : ?>
							<option value="<?php echo esc_attr( $gw_term->slug ); ?>" <?php selected( $filters['wetland_type'], $gw_term->slug ); ?>>
								<?php echo esc_html( $gw_term->name ); ?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>

			<div class="gw-filter-group">
				<label for="<?php echo esc_attr( $instance_id . '-region' ); ?>"><?php esc_html_e( 'Geographic Region', 'geowetlands-core' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-region' ); ?>" name="region" class="gw-kb-explorer__select" data-gw-filter="region">
					<option value=""><?php esc_html_e( 'All Regions', 'geowetlands-core' ); ?></option>
					<?php if ( is_array( $region_terms ) ) : ?>
						<?php foreach ( $region_terms as $gw_term ) : ?>
							<option value="<?php echo esc_attr( $gw_term->slug ); ?>" <?php selected( $filters['region'], $gw_term->slug ); ?>>
								<?php echo esc_html( $gw_term->name ); ?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>

			<div class="gw-filter-group">
				<label for="<?php echo esc_attr( $instance_id . '-product' ); ?>"><?php esc_html_e( 'Product Type', 'geowetlands-core' ); ?></label>
				<select id="<?php echo esc_attr( $instance_id . '-product' ); ?>" name="product_type" class="gw-kb-explorer__select" data-gw-filter="product_type">
					<option value=""><?php esc_html_e( 'All Product Types', 'geowetlands-core' ); ?></option>
					<?php if ( is_array( $product_terms ) ) : ?>
						<?php foreach ( $product_terms as $gw_term ) : ?>
							<option value="<?php echo esc_attr( $gw_term->slug ); ?>" <?php selected( $filters['product_type'], $gw_term->slug ); ?>>
								<?php echo esc_html( $gw_term->name ); ?>
							</option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</div>

			<?php if ( $show_partner_filter ) : ?>
				<div class="gw-filter-group">
					<label for="<?php echo esc_attr( $instance_id . '-partner' ); ?>"><?php esc_html_e( 'Contributing Partner', 'geowetlands-core' ); ?></label>
					<select id="<?php echo esc_attr( $instance_id . '-partner' ); ?>" name="partner" class="gw-kb-explorer__select" data-gw-filter="partner">
						<option value=""><?php esc_html_e( 'All Partners', 'geowetlands-core' ); ?></option>
						<?php foreach ( $partner_options as $partner_opt ) : ?>
							<option value="<?php echo esc_attr( $partner_opt['slug'] ); ?>" <?php selected( $filters['partner'], $partner_opt['slug'] ); ?>>
								<?php echo esc_html( $partner_opt['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
		</div>

		<div class="gw-kb-explorer__toolbar">
			<p class="gw-kb-explorer__count" role="status" aria-live="polite" data-gw-kb-count>
				<?php
				printf(
					/* translators: 1: number of displayed items, 2: total matching items */
					esc_html( _n( 'Showing %1$d of %2$d knowledge resource', 'Showing %1$d of %2$d knowledge resources', $query_result['total'], 'geowetlands-core' ) ),
					count( $query_result['items'] ),
					(int) $query_result['total']
				);
				?>
			</p>

			<div class="gw-kb-explorer__toolbar-actions">
				<a
					href="<?php echo esc_url( $kb_archive_url ); ?>"
					class="gw-kb-explorer__clear<?php echo $has_active_filters ? '' : ' is-hidden'; ?>"
					data-gw-kb-clear
				>
					<?php esc_html_e( 'Clear all filters', 'geowetlands-core' ); ?>
				</a>
			</div>
		</div>
	</form>

	<div class="gw-kb-explorer__results-wrap" data-gw-kb-results-wrap>
		<div class="gw-kb-explorer__grid" data-gw-kb-grid>
			<?php if ( ! empty( $query_result['items'] ) ) : ?>
				<?php foreach ( $query_result['items'] as $kb_item ) : ?>
					<?php echo geowetlands_core_render_kb_card_html( $kb_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside helper. ?>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="gw-empty-state">
					<h3><?php esc_html_e( 'No matching knowledge resources found', 'geowetlands-core' ); ?></h3>
					<p><?php esc_html_e( 'Try broadening your search terms or clearing one or more taxonomy filters.', 'geowetlands-core' ); ?></p>
					<a class="gw-btn gw-btn--outline" href="<?php echo esc_url( $kb_archive_url ); ?>" data-gw-kb-reset-empty>
						<?php esc_html_e( 'Reset filters', 'geowetlands-core' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>

		<nav
			class="gw-kb-explorer__pagination<?php echo $query_result['total_pages'] <= 1 ? ' is-hidden' : ''; ?>"
			aria-label="<?php esc_attr_e( 'Knowledge Base pagination', 'geowetlands-core' ); ?>"
			data-gw-kb-pagination
		>
			<?php if ( $query_result['total_pages'] > 1 ) : ?>
				<?php
				$current_page = $query_result['page'];
				$total_pages  = $query_result['total_pages'];
				?>
				<?php if ( $current_page > 1 ) : ?>
					<a
						class="gw-page-btn"
						href="<?php echo esc_url( add_query_arg( 'kb_page', $current_page - 1 ) ); ?>"
						data-gw-page="<?php echo esc_attr( (string) ( $current_page - 1 ) ); ?>"
					>
						<?php esc_html_e( '← Previous', 'geowetlands-core' ); ?>
					</a>
				<?php endif; ?>

				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<a
						class="gw-page-btn<?php echo $p === $current_page ? ' is-current' : ''; ?>"
						href="<?php echo esc_url( add_query_arg( 'kb_page', $p ) ); ?>"
						data-gw-page="<?php echo esc_attr( (string) $p ); ?>"
						<?php echo $p === $current_page ? 'aria-current="page"' : ''; ?>
					>
						<?php echo esc_html( (string) $p ); ?>
					</a>
				<?php endfor; ?>

				<?php if ( $current_page < $total_pages ) : ?>
					<a
						class="gw-page-btn"
						href="<?php echo esc_url( add_query_arg( 'kb_page', $current_page + 1 ) ); ?>"
						data-gw-page="<?php echo esc_attr( (string) ( $current_page + 1 ) ); ?>"
					>
						<?php esc_html_e( 'Next →', 'geowetlands-core' ); ?>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</nav>
	</div>
</section>
