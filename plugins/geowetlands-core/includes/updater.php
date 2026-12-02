<?php
/**
 * Native WordPress GitHub Releases Auto-Updater for GEO Wetlands.
 *
 * Connects both the `geowetlands-core` plugin and `geowetlands` theme to the
 * official GitHub Releases feed (`geowetlands/geowetlands-WP-theme`) so updates
 * appear natively in Dashboard -> Updates, Plugins, and Appearance -> Themes,
 * with full support for WordPress's built-in "Enable auto-updates" toggle.
 *
 * @package GeoWetlands_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles update checks, release metadata caching, and package resolution from GitHub Releases.
 */
class GeoWetlands_Core_Updater {

	const GITHUB_REPO     = 'geowetlands/geowetlands-WP-theme';
	const CACHE_KEY       = 'geowetlands_github_latest_release';
	const CACHE_TTL       = 21600; // 6 hours.
	const PLUGIN_BASENAME = 'geowetlands-core/geowetlands-core.php';
	const PLUGIN_SLUG     = 'geowetlands-core';
	const THEME_SLUG      = 'geowetlands';
	const PLUGIN_ASSET    = 'geowetlands-core-plugin.zip';
	const THEME_ASSET     = 'geowetlands-theme.zip';

	/**
	 * Registers native WordPress update hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'filter_plugin_updates' ) );
		add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'filter_theme_updates' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'filter_plugin_information' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'handle_upgrade_complete' ), 10, 2 );
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_clear_cache_on_force_check' ) );
	}

	/**
	 * Normalizes a GitHub release tag (e.g. "v1.3.0") to a clean semver string ("1.3.0").
	 *
	 * @param string $tag Raw tag name.
	 * @return string
	 */
	public static function normalize_version( $tag ) {
		return ltrim( trim( (string) $tag ), "vV \t\n\r\0\x0B" );
	}

	/**
	 * Parses raw GitHub Releases API JSON into a normalized release summary array.
	 *
	 * @param array<string, mixed> $payload Decoded GitHub release JSON object.
	 * @return array<string, string>|null Normalized release data or null if invalid/draft.
	 */
	public static function parse_release_payload( $payload ) {
		if ( ! is_array( $payload ) || empty( $payload['tag_name'] ) ) {
			return null;
		}

		if ( ! empty( $payload['draft'] ) || ! empty( $payload['prerelease'] ) ) {
			return null;
		}

		$version = self::normalize_version( (string) $payload['tag_name'] );
		if ( '' === $version ) {
			return null;
		}

		$plugin_zip = '';
		$theme_zip  = '';

		if ( ! empty( $payload['assets'] ) && is_array( $payload['assets'] ) ) {
			foreach ( $payload['assets'] as $asset ) {
				if ( ! is_array( $asset ) || empty( $asset['name'] ) || empty( $asset['browser_download_url'] ) ) {
					continue;
				}
				if ( self::PLUGIN_ASSET === $asset['name'] ) {
					$plugin_zip = esc_url_raw( (string) $asset['browser_download_url'] );
				} elseif ( self::THEME_ASSET === $asset['name'] ) {
					$theme_zip = esc_url_raw( (string) $asset['browser_download_url'] );
				}
			}
		}

		return array(
			'version'      => $version,
			'tag_name'     => sanitize_text_field( (string) $payload['tag_name'] ),
			'html_url'     => ! empty( $payload['html_url'] ) ? esc_url_raw( (string) $payload['html_url'] ) : 'https://github.com/' . self::GITHUB_REPO . '/releases',
			'published_at' => ! empty( $payload['published_at'] ) ? sanitize_text_field( (string) $payload['published_at'] ) : '',
			'body'         => ! empty( $payload['body'] ) ? wp_kses_post( (string) $payload['body'] ) : '',
			'plugin_zip'   => $plugin_zip,
			'theme_zip'    => $theme_zip,
		);
	}

	/**
	 * Fetches and caches the latest stable GitHub Release for GEO Wetlands.
	 *
	 * @param bool $force_refresh Whether to bypass the transient cache.
	 * @return array<string, string>|null
	 */
	public static function get_latest_release( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_site_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return ! empty( $cached['version'] ) ? $cached : null;
			}
		}

		$api_url = sprintf( 'https://api.github.com/repos/%s/releases/latest', self::GITHUB_REPO );
		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'GEO-Wetlands-WordPress-Updater/' . GEOWETLANDS_CORE_VERSION,
		);

		// Optional token support if the repository is ever switched to private.
		if ( defined( 'GEOWETLANDS_GITHUB_TOKEN' ) && '' !== (string) GEOWETLANDS_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . (string) GEOWETLANDS_GITHUB_TOKEN;
		}

		$response = wp_remote_get(
			$api_url,
			array(
				'timeout' => 10,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			// Cache negative result briefly (15 min) to avoid hammering GitHub on transient outages.
			set_site_transient( self::CACHE_KEY, array(), 900 );
			return null;
		}

		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$parsed  = self::parse_release_payload( is_array( $decoded ) ? $decoded : array() );

		set_site_transient( self::CACHE_KEY, is_array( $parsed ) ? $parsed : array(), self::CACHE_TTL );
		return $parsed;
	}

	/**
	 * Injects `geowetlands-core` plugin update data into WordPress's `update_plugins` transient.
	 *
	 * Populating `no_update` when current enables WordPress's built-in "Enable auto-updates" UI.
	 *
	 * @param object $transient WordPress update_plugins transient object.
	 * @return object
	 */
	public static function filter_plugin_updates( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$release = self::get_latest_release();
		if ( ! $release || '' === $release['plugin_zip'] ) {
			return $transient;
		}

		$local_version = GEOWETLANDS_CORE_VERSION;
		$item          = (object) array(
			'id'            => 'https://github.com/' . self::GITHUB_REPO,
			'slug'          => self::PLUGIN_SLUG,
			'plugin'        => self::PLUGIN_BASENAME,
			'new_version'   => $release['version'],
			'url'           => $release['html_url'],
			'package'       => $release['plugin_zip'],
			'requires'      => '6.5',
			'requires_php'  => '8.0',
			'tested'        => '7.1',
			'compatibility' => new stdClass(),
		);

		if ( version_compare( $release['version'], $local_version, '>' ) ) {
			$transient->response[ self::PLUGIN_BASENAME ] = $item;
			unset( $transient->no_update[ self::PLUGIN_BASENAME ] );
		} else {
			$transient->no_update[ self::PLUGIN_BASENAME ] = $item;
			unset( $transient->response[ self::PLUGIN_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Injects `geowetlands` theme update data into WordPress's `update_themes` transient.
	 *
	 * Populating `no_update` when current enables WordPress's built-in theme auto-updates UI.
	 *
	 * @param object $transient WordPress update_themes transient object.
	 * @return object
	 */
	public static function filter_theme_updates( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$theme = wp_get_theme( self::THEME_SLUG );
		if ( ! $theme->exists() ) {
			return $transient;
		}

		$release = self::get_latest_release();
		if ( ! $release || '' === $release['theme_zip'] ) {
			return $transient;
		}

		$local_version = (string) $theme->get( 'Version' );
		$theme_data    = array(
			'theme'        => self::THEME_SLUG,
			'new_version'  => $release['version'],
			'url'          => $release['html_url'],
			'package'      => $release['theme_zip'],
			'requires'     => '6.5',
			'requires_php' => '8.0',
		);

		if ( version_compare( $release['version'], $local_version, '>' ) ) {
			$transient->response[ self::THEME_SLUG ] = $theme_data;
			unset( $transient->no_update[ self::THEME_SLUG ] );
		} else {
			$transient->no_update[ self::THEME_SLUG ] = $theme_data;
			unset( $transient->response[ self::THEME_SLUG ] );
		}

		return $transient;
	}

	/**
	 * Supplies plugin details & release notes when clicking "View version X.Y.Z details" in WP Admin.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action name.
	 * @param object             $args   Requested plugin arguments.
	 * @return false|object|array
	 */
	public static function filter_plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) || self::PLUGIN_SLUG !== $args->slug ) {
			return $result;
		}

		$release = self::get_latest_release();
		if ( ! $release ) {
			return $result;
		}

		$changelog = '' !== $release['body']
			? nl2br( esc_html( $release['body'] ) )
			: sprintf(
				'<p><a href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
				esc_url( $release['html_url'] ),
				esc_html__( 'View release notes on GitHub', 'geowetlands-core' )
			);

		return (object) array(
			'name'          => 'GEO Wetlands Core',
			'slug'          => self::PLUGIN_SLUG,
			'version'       => $release['version'],
			'author'        => '<a href="https://geowetlands.org">GEO Wetlands Initiative</a>',
			'homepage'      => 'https://github.com/' . self::GITHUB_REPO,
			'requires'      => '6.5',
			'requires_php'  => '8.0',
			'tested'        => '7.1',
			'last_updated'  => $release['published_at'],
			'download_link' => $release['plugin_zip'],
			'sections'      => array(
				'description' => esc_html__( 'Core data model, custom post types, shared taxonomies, bidirectional relationships, REST endpoints, and dynamic blocks for the GEO Wetlands knowledge portal.', 'geowetlands-core' ),
				'changelog'   => $changelog,
			),
		);
	}

	/**
	 * Clears the cached GitHub release transient when the user clicks "Check Again" on Dashboard -> Updates.
	 *
	 * @return void
	 */
	public static function maybe_clear_cache_on_force_check() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core update-core.php read-only cache bust flag.
		if ( ! empty( $_GET['force-check'] ) ) {
			delete_site_transient( self::CACHE_KEY );
		}
	}

	/**
	 * Clears the cached GitHub release transient after a plugin or theme upgrade completes.
	 *
	 * @param WP_Upgrader          $upgrader   Upgrader instance.
	 * @param array<string, mixed> $hook_extra Upgrade context.
	 * @return void
	 */
	public static function handle_upgrade_complete( $upgrader, $hook_extra ) {
		unset( $upgrader );
		if ( empty( $hook_extra['action'] ) || 'update' !== $hook_extra['action'] ) {
			return;
		}
		if ( ! empty( $hook_extra['type'] ) && in_array( $hook_extra['type'], array( 'plugin', 'theme' ), true ) ) {
			delete_site_transient( self::CACHE_KEY );
		}
	}
}
GeoWetlands_Core_Updater::init();
