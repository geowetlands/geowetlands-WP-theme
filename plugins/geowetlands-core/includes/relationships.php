<?php
/**
 * Bidirectional Post Relationships Manager for GEO Wetlands Core.
 *
 * Manages zero-plugin, auto-synced bidirectional relationships stored in post meta
 * as arrays of positive integer post IDs, with native searchable multi-select UI
 * and full REST API read/write exposure:
 *
 * - partner     <-> kb_resource
 * - partner     <-> project
 * - project     <-> kb_resource
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bidirectional relationship manager with recursion guard and deletion cleanup.
 */
class GeoWetlands_Core_Relationships {

	/**
	 * Recursion guard preventing infinite save/sync loops.
	 *
	 * @var bool
	 */
	private static $is_syncing = false;

	/**
	 * Registers WordPress hooks for meta boxes, saving, deletion cleanup, and REST API.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'handle_save_post' ), 20, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'handle_before_delete_post' ), 10, 1 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_fields' ) );
	}

	/**
	 * Returns canonical relationship schema per post type.
	 *
	 * Each entry defines:
	 * - meta_key:         Meta key on source post storing int[] of target post IDs.
	 * - target_type:      Expected target CPT slug.
	 * - reciprocal_key:   Meta key on target post storing int[] of source post IDs.
	 * - rest_field:       REST API field name on source post.
	 * - label:            Human-readable section label.
	 * - description:      Helper text in WP Admin.
	 *
	 * @return array<string, array<int, array<string, string>>>
	 */
	public static function get_schema() {
		return array(
			'kb_resource' => array(
				array(
					'meta_key'       => '_gw_related_partners',
					'target_type'    => 'partner',
					'reciprocal_key' => '_gw_related_kb_resources',
					'rest_field'     => 'related_partners',
					'label'          => __( 'Maintained / Contributed by Partners', 'geowetlands-core' ),
					'description'    => __( 'Select partner organizations maintaining or contributing to this knowledge resource.', 'geowetlands-core' ),
				),
				array(
					'meta_key'       => '_gw_related_projects',
					'target_type'    => 'project',
					'reciprocal_key' => '_gw_related_kb_resources',
					'rest_field'     => 'related_projects',
					'label'          => __( 'Related Projects', 'geowetlands-core' ),
					'description'    => __( 'Select projects that produced or apply this knowledge resource.', 'geowetlands-core' ),
				),
			),
			'partner'     => array(
				array(
					'meta_key'       => '_gw_related_projects',
					'target_type'    => 'project',
					'reciprocal_key' => '_gw_related_partners',
					'rest_field'     => 'related_projects',
					'label'          => __( 'Collaborating Projects', 'geowetlands-core' ),
					'description'    => __( 'Select projects involving this partner organization.', 'geowetlands-core' ),
				),
				array(
					'meta_key'       => '_gw_related_kb_resources',
					'target_type'    => 'kb_resource',
					'reciprocal_key' => '_gw_related_partners',
					'rest_field'     => 'related_kb_resources',
					'label'          => __( 'Contributed Knowledge Resources', 'geowetlands-core' ),
					'description'    => __( 'Select knowledge resources maintained or contributed by this partner.', 'geowetlands-core' ),
				),
			),
			'project'     => array(
				array(
					'meta_key'       => '_gw_related_partners',
					'target_type'    => 'partner',
					'reciprocal_key' => '_gw_related_projects',
					'rest_field'     => 'related_partners',
					'label'          => __( 'Partner Organizations', 'geowetlands-core' ),
					'description'    => __( 'Select partner organizations collaborating on this project.', 'geowetlands-core' ),
				),
				array(
					'meta_key'       => '_gw_related_kb_resources',
					'target_type'    => 'kb_resource',
					'reciprocal_key' => '_gw_related_projects',
					'rest_field'     => 'related_kb_resources',
					'label'          => __( 'Related Knowledge Resources', 'geowetlands-core' ),
					'description'    => __( 'Select knowledge resources produced or utilized by this project.', 'geowetlands-core' ),
				),
			),
		);
	}

	/**
	 * Looks up a specific relationship configuration for a source post type and meta key.
	 *
	 * @param string $source_type Source post type.
	 * @param string $meta_key    Meta key on source post.
	 * @return array<string, string>|null
	 */
	public static function get_relation_config( $source_type, $meta_key ) {
		$schema = self::get_schema();
		if ( ! isset( $schema[ $source_type ] ) ) {
			return null;
		}

		foreach ( $schema[ $source_type ] as $relation ) {
			if ( $relation['meta_key'] === $meta_key ) {
				return $relation;
			}
		}

		return null;
	}

	/**
	 * Sanitizes an arbitrary list of post IDs into sorted, unique positive integers,
	 * optionally filtering by expected post type and excluding self.
	 *
	 * @param mixed       $raw_ids       Raw array or scalar input.
	 * @param string|null $expected_type Optional required post_type of target IDs.
	 * @param int         $exclude_id    Optional post ID to exclude (prevents self-links).
	 * @return int[]
	 */
	public static function sanitize_id_list( $raw_ids, $expected_type = null, $exclude_id = 0 ) {
		if ( ! is_array( $raw_ids ) ) {
			if ( is_numeric( $raw_ids ) ) {
				$raw_ids = array( $raw_ids );
			} else {
				return array();
			}
		}

		$clean_ids = array();
		foreach ( $raw_ids as $candidate ) {
			$id = absint( $candidate );
			if ( $id <= 0 || $id === (int) $exclude_id ) {
				continue;
			}

			if ( null !== $expected_type ) {
				$target_post = get_post( $id );
				if ( ! $target_post || $target_post->post_type !== $expected_type ) {
					continue;
				}
				if ( 'trash' === $target_post->post_status ) {
					continue;
				}
			}

			$clean_ids[ $id ] = $id;
		}

		return array_values( $clean_ids );
	}

	/**
	 * Reads sanitized integer post IDs stored for a relationship meta key.
	 *
	 * @param int         $post_id       Source post ID.
	 * @param string      $meta_key      Relationship meta key.
	 * @param string|null $expected_type Optional expected target post type to filter valid posts.
	 * @return int[]
	 */
	public static function get_related_ids( $post_id, $meta_key, $expected_type = null ) {
		$stored = get_post_meta( (int) $post_id, $meta_key, true );
		return self::sanitize_id_list( $stored, $expected_type, (int) $post_id );
	}

	/**
	 * Synchronizes a relationship on $post_id and updates reciprocal meta on added/removed targets.
	 *
	 * Safe to call programmatically, from save_post, or from REST API callbacks.
	 * Uses a strict try/finally recursion guard so reciprocal updates never loop.
	 *
	 * @param int    $post_id  Source post ID.
	 * @param string $meta_key Relationship meta key on source post.
	 * @param mixed  $new_ids  Array of target post IDs.
	 * @return int[] Final sanitized list of linked IDs.
	 */
	public static function sync_relationship( $post_id, $meta_key, $new_ids ) {
		$post_id     = absint( $post_id );
		$source_post = get_post( $post_id );
		if ( ! $source_post ) {
			return array();
		}

		$config = self::get_relation_config( $source_post->post_type, $meta_key );
		if ( ! $config ) {
			return array();
		}

		$target_type    = $config['target_type'];
		$reciprocal_key = $config['reciprocal_key'];

		$previous_ids = self::sanitize_id_list( get_post_meta( $post_id, $meta_key, true ), null, $post_id );
		$sanitized    = self::sanitize_id_list( $new_ids, $target_type, $post_id );

		if ( self::$is_syncing ) {
			update_post_meta( $post_id, $meta_key, $sanitized );
			return $sanitized;
		}

		self::$is_syncing = true;
		try {
			update_post_meta( $post_id, $meta_key, $sanitized );

			$added_ids   = array_diff( $sanitized, $previous_ids );
			$removed_ids = array_diff( $previous_ids, $sanitized );

			foreach ( $added_ids as $target_id ) {
				$reciprocal_ids = self::sanitize_id_list( get_post_meta( $target_id, $reciprocal_key, true ), null, $target_id );
				if ( ! in_array( $post_id, $reciprocal_ids, true ) ) {
					$reciprocal_ids[] = $post_id;
					update_post_meta( $target_id, $reciprocal_key, array_values( $reciprocal_ids ) );
				}
			}

			foreach ( $removed_ids as $target_id ) {
				$reciprocal_ids = self::sanitize_id_list( get_post_meta( $target_id, $reciprocal_key, true ), null, $target_id );
				$filtered       = array_values(
					array_filter(
						$reciprocal_ids,
						static function ( $item_id ) use ( $post_id ) {
							return (int) $item_id !== $post_id;
						}
					)
				);
				update_post_meta( $target_id, $reciprocal_key, $filtered );
			}
		} finally {
			self::$is_syncing = false;
		}

		return $sanitized;
	}

	/**
	 * Registers relationship meta boxes on kb_resource, partner, and project screens.
	 *
	 * @return void
	 */
	public static function register_meta_boxes() {
		$schema = self::get_schema();

		foreach ( array_keys( $schema ) as $post_type ) {
			add_meta_box(
				'geowetlands_relationships_' . $post_type,
				__( 'GEO Wetlands Linked Relationships', 'geowetlands-core' ),
				array( __CLASS__, 'render_meta_box' ),
				$post_type,
				'normal',
				'default'
			);
		}
	}

	/**
	 * Renders searchable multi-select relationship controls inside native WP Admin meta box.
	 *
	 * @param WP_Post $post Current post object.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$schema = self::get_schema();
		if ( ! isset( $schema[ $post->post_type ] ) ) {
			return;
		}

		wp_nonce_field( 'geowetlands_save_relationships_' . $post->ID, 'geowetlands_relationships_nonce' );
		echo '<input type="hidden" name="geowetlands_relationships_present" value="1" />';
		echo '<div class="gw-relationships-wrap">';

		foreach ( $schema[ $post->post_type ] as $relation ) {
			$meta_key    = $relation['meta_key'];
			$target_type = $relation['target_type'];
			$selected    = self::get_related_ids( $post->ID, $meta_key, $target_type );

			$candidates = get_posts(
				array(
					'post_type'      => $target_type,
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => 100,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'exclude'        => array( $post->ID ),
				)
			);

			$field_id = 'gw_rel_' . sanitize_key( $meta_key );
			?>
			<div class="gw-rel-panel" data-gw-rel-panel>
				<div class="gw-rel-panel__header">
					<div>
						<h4 class="gw-rel-panel__title"><?php echo esc_html( $relation['label'] ); ?></h4>
						<p class="description"><?php echo esc_html( $relation['description'] ); ?></p>
					</div>
					<span class="gw-rel-panel__count" data-gw-rel-count>
						<?php
						printf(
							/* translators: %d: number of selected items */
							esc_html__( '%d selected', 'geowetlands-core' ),
							count( $selected )
						);
						?>
					</span>
				</div>

				<div class="gw-rel-panel__toolbar">
					<label class="screen-reader-text" for="<?php echo esc_attr( $field_id . '_search' ); ?>">
						<?php echo esc_html( $relation['label'] ); ?>
					</label>
					<input
						type="search"
						id="<?php echo esc_attr( $field_id . '_search' ); ?>"
						class="gw-rel-panel__search regular-text"
						placeholder="<?php esc_attr_e( 'Filter by title...', 'geowetlands-core' ); ?>"
						data-gw-rel-search
					/>
					<button type="button" class="button button-small" data-gw-rel-clear>
						<?php esc_html_e( 'Clear selection', 'geowetlands-core' ); ?>
					</button>
				</div>

				<?php if ( empty( $candidates ) ) : ?>
					<p class="gw-rel-panel__empty">
						<?php esc_html_e( 'No items exist yet for this content type.', 'geowetlands-core' ); ?>
					</p>
				<?php else : ?>
					<div class="gw-rel-panel__list" role="group" aria-label="<?php echo esc_attr( $relation['label'] ); ?>">
						<?php foreach ( $candidates as $candidate ) : ?>
							<?php
							$is_checked   = in_array( (int) $candidate->ID, $selected, true );
							$status_badge = 'publish' !== $candidate->post_status ? ' (' . $candidate->post_status . ')' : '';
							$title_text   = '' !== $candidate->post_title ? $candidate->post_title : '#' . $candidate->ID;
							?>
							<label
								class="gw-rel-option<?php echo $is_checked ? ' is-selected' : ''; ?>"
								data-gw-rel-item
								data-title="<?php echo esc_attr( strtolower( $title_text ) ); ?>"
							>
								<input
									type="checkbox"
									name="geowetlands_rel[<?php echo esc_attr( $meta_key ); ?>][]"
									value="<?php echo esc_attr( (string) $candidate->ID ); ?>"
									<?php checked( $is_checked ); ?>
								/>
								<span class="gw-rel-option__title"><?php echo esc_html( $title_text . $status_badge ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php
		}

		echo '</div>';
	}

	/**
	 * Handles saving bidirectional relationships from WP Admin meta box form submissions.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function handle_save_post( $post_id, $post ) {
		if ( self::$is_syncing ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$schema = self::get_schema();
		if ( ! isset( $schema[ $post->post_type ] ) ) {
			return;
		}

		if ( ! isset( $_POST['geowetlands_relationships_nonce'], $_POST['geowetlands_relationships_present'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['geowetlands_relationships_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'geowetlands_save_relationships_' . $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized as positive integers in sync_relationship().
		$posted_rel = isset( $_POST['geowetlands_rel'] ) && is_array( $_POST['geowetlands_rel'] ) ? wp_unslash( $_POST['geowetlands_rel'] ) : array();

		foreach ( $schema[ $post->post_type ] as $relation ) {
			$meta_key = $relation['meta_key'];
			$raw_ids  = isset( $posted_rel[ $meta_key ] ) ? $posted_rel[ $meta_key ] : array();
			self::sync_relationship( $post_id, $meta_key, $raw_ids );
		}
	}

	/**
	 * Cleans up dangling reciprocal post IDs when a post is permanently deleted.
	 *
	 * @param int $post_id Post ID being deleted.
	 * @return void
	 */
	public static function handle_before_delete_post( $post_id ) {
		$post_id = absint( $post_id );
		$post    = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$schema = self::get_schema();
		if ( ! isset( $schema[ $post->post_type ] ) ) {
			return;
		}

		$was_syncing      = self::$is_syncing;
		self::$is_syncing = true;
		try {
			foreach ( $schema[ $post->post_type ] as $relation ) {
				$meta_key       = $relation['meta_key'];
				$reciprocal_key = $relation['reciprocal_key'];
				$linked_ids     = self::sanitize_id_list( get_post_meta( $post_id, $meta_key, true ), null, $post_id );

				foreach ( $linked_ids as $target_id ) {
					$reciprocal_ids = self::sanitize_id_list( get_post_meta( $target_id, $reciprocal_key, true ), null, $target_id );
					$cleaned        = array_values(
						array_filter(
							$reciprocal_ids,
							static function ( $id ) use ( $post_id ) {
								return (int) $id !== $post_id;
							}
						)
					);
					update_post_meta( $target_id, $reciprocal_key, $cleaned );
				}
			}
		} finally {
			self::$is_syncing = $was_syncing;
		}
	}

	/**
	 * Exposes bidirectional relationship ID arrays and hydrated summaries on REST API endpoints.
	 *
	 * @return void
	 */
	public static function register_rest_fields() {
		$schema = self::get_schema();

		foreach ( $schema as $post_type => $relations ) {
			foreach ( $relations as $relation ) {
				$meta_key    = $relation['meta_key'];
				$target_type = $relation['target_type'];
				$rest_field  = $relation['rest_field'];

				register_rest_field(
					$post_type,
					$rest_field,
					array(
						'get_callback'    => static function ( $rest_item ) use ( $meta_key, $target_type ) {
							return self::get_related_ids( (int) $rest_item['id'], $meta_key, $target_type );
						},
						'update_callback' => static function ( $value, $post_obj ) use ( $meta_key ) {
							if ( ! current_user_can( 'edit_post', $post_obj->ID ) ) {
								return new WP_Error(
									'rest_cannot_edit_relationships',
									__( 'Sorry, you are not allowed to edit relationships for this item.', 'geowetlands-core' ),
									array( 'status' => rest_authorization_required_code() )
								);
							}
							self::sync_relationship( $post_obj->ID, $meta_key, $value );
							return true;
						},
						'schema'          => array(
							'description' => $relation['label'],
							'type'        => 'array',
							'items'       => array(
								'type' => 'integer',
							),
							'context'     => array( 'view', 'edit' ),
						),
					)
				);
			}

			register_rest_field(
				$post_type,
				'geowetlands_relations',
				array(
					'get_callback' => static function ( $rest_item ) use ( $relations ) {
						$result = array();
						foreach ( $relations as $relation ) {
							$ids                               = self::get_related_ids( (int) $rest_item['id'], $relation['meta_key'], $relation['target_type'] );
							$result[ $relation['rest_field'] ] = self::hydrate_related_posts( $ids );
						}
						return $result;
					},
					'schema'       => array(
						'description' => __( 'Hydrated summary objects for linked GEO Wetlands entities.', 'geowetlands-core' ),
						'type'        => 'object',
						'context'     => array( 'view' ),
						'readonly'    => true,
					),
				)
			);
		}
	}

	/**
	 * Retrieves published related WP_Post objects for front-end templates and blocks.
	 *
	 * @param int    $post_id     Source post ID.
	 * @param string $meta_key    Relationship meta key.
	 * @param string $target_type Expected target post type.
	 * @return WP_Post[]
	 */
	public static function get_related_posts( $post_id, $meta_key, $target_type ) {
		$ids = self::get_related_ids( $post_id, $meta_key, $target_type );
		if ( empty( $ids ) ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => $target_type,
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'posts_per_page' => count( $ids ),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
	}

	/**
	 * Hydrates an array of post IDs into lightweight associative summaries for REST responses.
	 *
	 * @param int[] $post_ids Array of post IDs.
	 * @return array<int, array<string, mixed>>
	 */
	public static function hydrate_related_posts( $post_ids ) {
		if ( empty( $post_ids ) ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => array( 'kb_resource', 'partner', 'project' ),
				'post_status'    => 'publish',
				'post__in'       => $post_ids,
				'posts_per_page' => count( $post_ids ),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$summaries = array();
		foreach ( $posts as $item ) {
			$summaries[] = array(
				'id'        => (int) $item->ID,
				'title'     => get_the_title( $item ),
				'slug'      => $item->post_name,
				'type'      => $item->post_type,
				'link'      => get_permalink( $item ),
				'thumbnail' => get_the_post_thumbnail_url( $item, 'medium' ) ? get_the_post_thumbnail_url( $item, 'medium' ) : '',
			);
		}

		return $summaries;
	}
}
GeoWetlands_Core_Relationships::init();

