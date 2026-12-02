<?php
/**
 * Lightweight WordPress Core Harness for Unit & Integration Verification.
 *
 * Provides faithful in-memory implementations of WordPress Post, Meta, Taxonomy,
 * Action/Filter Hook, Nonce, and Capability APIs so `geowetlands-core` can be
 * verified deterministically in CI or local CLI without requiring a MySQL daemon.
 *
 * @package GeoWetlands_Tests
 */

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

/**
 * Minimal WP_Post stub.
 */
class WP_Post {
	/** @var int */
	public $ID = 0;
	/** @var string */
	public $post_type = 'post';
	/** @var string */
	public $post_status = 'publish';
	/** @var string */
	public $post_title = '';
	/** @var string */
	public $post_name = '';
	/** @var string */
	public $post_excerpt = '';
	/** @var string */
	public $post_content = '';

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Initial fields.
	 */
	public function __construct( $data = array() ) {
		foreach ( $data as $k => $v ) {
			$this->$k = $v;
		}
	}
}

/**
 * Minimal WP_Term stub.
 */
class WP_Term {
	/** @var int */
	public $term_id = 0;
	/** @var string */
	public $name = '';
	/** @var string */
	public $slug = '';
	/** @var string */
	public $taxonomy = '';
	/** @var string */
	public $description = '';
	/** @var int */
	public $count = 0;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $data Initial fields.
	 */
	public function __construct( $data = array() ) {
		foreach ( $data as $k => $v ) {
			$this->$k = $v;
		}
	}
}

/**
 * Minimal WP_Error stub.
 */
class WP_Error {
	/** @var string */
	public $code;
	/** @var string */
	public $message;

	/**
	 * Constructor.
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 */
	public function __construct( $code = '', $message = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}
}

/**
 * Minimal WP_REST_Server stub.
 */
class WP_REST_Server {
	const READABLE = 'GET';
}

$GLOBALS['gw_test_state'] = array(
	'actions'        => array(),
	'filters'        => array(),
	'post_types'     => array(),
	'taxonomies'     => array(
		'category' => array( 'object_type' => array( 'post' ), 'args' => array() ),
	),
	'registered_meta'=> array(),
	'posts'          => array(),
	'post_meta'      => array(),
	'terms'          => array( 'category' => array() ),
	'object_terms'   => array(),
	'options'        => array(),
	'next_post_id'   => 100,
	'next_term_id'   => 1,
	'can_edit_posts' => true,
	'meta_writes'    => 0,
	'meta_hook_cb'   => null,
);

function plugin_dir_path( $file ) {
	return rtrim( dirname( $file ), '/' ) . '/';
}
function plugin_dir_url( $file ) {
	unset( $file );
	return 'http://localhost:8888/wp-content/plugins/geowetlands-core/';
}
function register_activation_hook( $file, $cb ) {
	unset( $file, $cb );
}
function register_deactivation_hook( $file, $cb ) {
	unset( $file, $cb );
}
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['gw_test_state']['actions'][ $hook ][ $priority ][] = array(
		'cb'   => $callback,
		'args' => $accepted_args,
	);
}
function do_action( $hook, ...$args ) {
	if ( empty( $GLOBALS['gw_test_state']['actions'][ $hook ] ) ) {
		return;
	}
	ksort( $GLOBALS['gw_test_state']['actions'][ $hook ] );
	foreach ( $GLOBALS['gw_test_state']['actions'][ $hook ] as $callbacks ) {
		foreach ( $callbacks as $entry ) {
			call_user_func_array( $entry['cb'], array_slice( $args, 0, $entry['args'] ) );
		}
	}
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['gw_test_state']['filters'][ $hook ][ $priority ][] = array(
		'cb'   => $callback,
		'args' => $accepted_args,
	);
}
function __( $text, $domain = 'default' ) {
	unset( $domain );
	return $text;
}
function _x( $text, $context, $domain = 'default' ) {
	unset( $context, $domain );
	return $text;
}
function _n( $single, $plural, $number, $domain = 'default' ) {
	unset( $domain );
	return 1 === (int) $number ? $single : $plural;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_textarea( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ) {
	return filter_var( (string) $url, FILTER_SANITIZE_URL );
}
function esc_url_raw( $url ) {
	return filter_var( trim( (string) $url ), FILTER_SANITIZE_URL );
}
function esc_html__( $text, $domain = 'default' ) {
	return esc_html( __( $text, $domain ) );
}
function esc_attr__( $text, $domain = 'default' ) {
	return esc_attr( __( $text, $domain ) );
}
function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html__( $text, $domain );
}
function esc_attr_e( $text, $domain = 'default' ) {
	echo esc_attr__( $text, $domain );
}
function wp_kses_post( $text ) {
	return (string) $text;
}
function absint( $maybeint ) {
	return abs( (int) $maybeint );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function sanitize_title( $title ) {
	$clean = strtolower( trim( (string) $title ) );
	$clean = preg_replace( '/[^a-z0-9\-]+/', '-', $clean );
	return trim( (string) $clean, '-' );
}
function sanitize_text_field( $str ) {
	return trim( strip_tags( (string) $str ) );
}
function sanitize_textarea_field( $str ) {
	return trim( strip_tags( (string) $str ) );
}
function sanitize_email( $email ) {
	return (string) filter_var( $email, FILTER_SANITIZE_EMAIL );
}
function wp_unslash( $value ) {
	return is_array( $value ) ? array_map( 'wp_unslash', $value ) : stripslashes( (string) $value );
}
function rest_sanitize_boolean( $value ) {
	if ( is_bool( $value ) ) {
		return $value;
	}
	if ( is_string( $value ) ) {
		$lower = strtolower( $value );
		if ( in_array( $lower, array( 'false', '0', '' ), true ) ) {
			return false;
		}
		if ( in_array( $lower, array( 'true', '1' ), true ) ) {
			return true;
		}
	}
	return (bool) $value;
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function register_post_type( $post_type, $args = array() ) {
	$GLOBALS['gw_test_state']['post_types'][ $post_type ] = $args;
}
function register_taxonomy( $taxonomy, $object_type, $args = array() ) {
	$GLOBALS['gw_test_state']['taxonomies'][ $taxonomy ] = array(
		'object_type' => (array) $object_type,
		'args'        => $args,
	);
	if ( ! isset( $GLOBALS['gw_test_state']['terms'][ $taxonomy ] ) ) {
		$GLOBALS['gw_test_state']['terms'][ $taxonomy ] = array();
	}
}
function taxonomy_exists( $taxonomy ) {
	return isset( $GLOBALS['gw_test_state']['taxonomies'][ $taxonomy ] );
}
function term_exists( $term, $taxonomy = '' ) {
	if ( ! isset( $GLOBALS['gw_test_state']['terms'][ $taxonomy ] ) ) {
		return null;
	}
	foreach ( $GLOBALS['gw_test_state']['terms'][ $taxonomy ] as $t ) {
		if ( $t->slug === $term || strcasecmp( $t->name, (string) $term ) === 0 ) {
			return array( 'term_id' => $t->term_id );
		}
	}
	return null;
}
function wp_insert_term( $name, $taxonomy, $args = array() ) {
	$id   = $GLOBALS['gw_test_state']['next_term_id']++;
	$slug = isset( $args['slug'] ) ? $args['slug'] : sanitize_title( $name );
	$term = new WP_Term(
		array(
			'term_id'     => $id,
			'name'        => $name,
			'slug'        => $slug,
			'taxonomy'    => $taxonomy,
			'description' => isset( $args['description'] ) ? $args['description'] : '',
		)
	);
	$GLOBALS['gw_test_state']['terms'][ $taxonomy ][ $slug ] = $term;
	return array( 'term_id' => $id );
}
function get_term_by( $field, $value, $taxonomy ) {
	if ( ! isset( $GLOBALS['gw_test_state']['terms'][ $taxonomy ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['gw_test_state']['terms'][ $taxonomy ] as $term ) {
		if ( 'slug' === $field && $term->slug === $value ) {
			return $term;
		}
	}
	return false;
}
function register_post_meta( $post_type, $meta_key, $args ) {
	$GLOBALS['gw_test_state']['registered_meta'][ $post_type ][ $meta_key ] = $args;
	return true;
}
function wp_insert_post( $postarr ) {
	$id   = $GLOBALS['gw_test_state']['next_post_id']++;
	$post = new WP_Post(
		array(
			'ID'           => $id,
			'post_type'    => isset( $postarr['post_type'] ) ? $postarr['post_type'] : 'post',
			'post_status'  => isset( $postarr['post_status'] ) ? $postarr['post_status'] : 'publish',
			'post_title'   => isset( $postarr['post_title'] ) ? $postarr['post_title'] : '',
			'post_name'    => isset( $postarr['post_name'] ) ? $postarr['post_name'] : sanitize_title( isset( $postarr['post_title'] ) ? $postarr['post_title'] : 'post-' . $id ),
			'post_excerpt' => isset( $postarr['post_excerpt'] ) ? $postarr['post_excerpt'] : '',
			'post_content' => isset( $postarr['post_content'] ) ? $postarr['post_content'] : '',
		)
	);
	$GLOBALS['gw_test_state']['posts'][ $id ] = $post;
	return $id;
}
function get_post( $post_id ) {
	if ( $post_id instanceof WP_Post ) {
		return $post_id;
	}
	$id = (int) $post_id;
	return isset( $GLOBALS['gw_test_state']['posts'][ $id ] ) ? $GLOBALS['gw_test_state']['posts'][ $id ] : null;
}
function get_post_type( $post_id ) {
	$p = get_post( $post_id );
	return $p ? $p->post_type : false;
}
function get_the_title( $post ) {
	$p = get_post( $post );
	return $p ? $p->post_title : '';
}
function get_permalink( $post ) {
	$p = get_post( $post );
	return $p ? 'http://localhost:8888/' . $p->post_type . '/' . $p->post_name . '/' : '';
}
function get_the_post_thumbnail_url( $post, $size = 'medium' ) {
	unset( $post, $size );
	return '';
}
function get_posts( $args = array() ) {
	$results = array();
	$types   = isset( $args['post_type'] ) ? (array) $args['post_type'] : array( 'post' );
	$in_ids  = isset( $args['post__in'] ) ? array_map( 'intval', $args['post__in'] ) : null;

	foreach ( $GLOBALS['gw_test_state']['posts'] as $p ) {
		if ( ! in_array( $p->post_type, $types, true ) && ! in_array( 'any', $types, true ) ) {
			continue;
		}
		if ( null !== $in_ids && ! in_array( (int) $p->ID, $in_ids, true ) ) {
			continue;
		}
		if ( isset( $args['name'] ) && $p->post_name !== $args['name'] ) {
			continue;
		}
		$results[] = ( isset( $args['fields'] ) && 'ids' === $args['fields'] ) ? (int) $p->ID : $p;
	}
	return $results;
}
function get_post_meta( $post_id, $key = '', $single = false ) {
	unset( $single );
	$id = (int) $post_id;
	return isset( $GLOBALS['gw_test_state']['post_meta'][ $id ][ $key ] ) ? $GLOBALS['gw_test_state']['post_meta'][ $id ][ $key ] : '';
}
function update_post_meta( $post_id, $meta_key, $meta_value ) {
	$id = (int) $post_id;
	$GLOBALS['gw_test_state']['meta_writes']++;
	if ( $GLOBALS['gw_test_state']['meta_writes'] > 250 ) {
		throw new RuntimeException( 'Infinite meta update recursion detected!' );
	}
	$GLOBALS['gw_test_state']['post_meta'][ $id ][ $meta_key ] = $meta_value;
	if ( is_callable( $GLOBALS['gw_test_state']['meta_hook_cb'] ) ) {
		call_user_func( $GLOBALS['gw_test_state']['meta_hook_cb'], $id, $meta_key, $meta_value );
	}
	return true;
}
function wp_delete_post( $post_id, $force_delete = false ) {
	unset( $force_delete );
	$id = (int) $post_id;
	do_action( 'before_delete_post', $id );
	unset( $GLOBALS['gw_test_state']['posts'][ $id ], $GLOBALS['gw_test_state']['post_meta'][ $id ] );
}
function wp_is_post_autosave( $post_id ) {
	unset( $post_id );
	return false;
}
function wp_is_post_revision( $post_id ) {
	unset( $post_id );
	return false;
}
function wp_create_nonce( $action ) {
	return sha1( 'gw_nonce_' . $action );
}
function wp_verify_nonce( $nonce, $action ) {
	return hash_equals( wp_create_nonce( $action ), (string) $nonce ) ? 1 : false;
}
function current_user_can( $cap, ...$args ) {
	unset( $cap, $args );
	return (bool) $GLOBALS['gw_test_state']['can_edit_posts'];
}
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['gw_test_state']['options'] ) ? $GLOBALS['gw_test_state']['options'][ $name ] : $default;
}
function update_option( $name, $value ) {
	$GLOBALS['gw_test_state']['options'][ $name ] = $value;
	return true;
}
function delete_option( $name ) {
	unset( $GLOBALS['gw_test_state']['options'][ $name ] );
	return true;
}
function flush_rewrite_rules() {}
function add_management_page() {}
function is_admin() {
	return false;
}
function wp_register_style( $handle, $src = false, $deps = array(), $ver = false ) {
	$GLOBALS['gw_test_state']['styles'][ $handle ] = array( $src, $deps, $ver );
	return true;
}
function wp_register_script( $handle, $src = false, $deps = array(), $ver = false, $in_footer = false ) {
	$GLOBALS['gw_test_state']['scripts'][ $handle ] = array( $src, $deps, $ver, $in_footer );
	return true;
}
function register_block_type( $block_type, $args = array() ) {
	$GLOBALS['gw_test_state']['registered_blocks'][ (string) $block_type ] = $args;
	return true;
}
function get_site_transient( $key ) {
	return array_key_exists( $key, $GLOBALS['gw_test_state']['transients'] ?? array() ) ? $GLOBALS['gw_test_state']['transients'][ $key ] : false;
}
function set_site_transient( $key, $value, $expiration = 0 ) {
	unset( $expiration );
	$GLOBALS['gw_test_state']['transients'][ $key ] = $value;
	return true;
}
function delete_site_transient( $key ) {
	unset( $GLOBALS['gw_test_state']['transients'][ $key ] );
	return true;
}
function wp_get_theme( $stylesheet = '' ) {
	$version = $GLOBALS['gw_test_state']['theme_versions'][ $stylesheet ] ?? '1.3.0';
	return new class( $stylesheet, $version ) {
		private $stylesheet;
		private $version;
		public function __construct( $stylesheet, $version ) {
			$this->stylesheet = $stylesheet;
			$this->version    = $version;
		}
		public function exists() {
			return 'geowetlands' === $this->stylesheet;
		}
		public function get( $header ) {
			return 'Version' === $header ? $this->version : '';
		}
	};
}


