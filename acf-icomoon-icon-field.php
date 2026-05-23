<?php
/**
 * Plugin Name: ACF Icomoon Icon Field
 * Plugin URI:  https://smartsites.com
 * Description: An Advanced Custom Fields (ACF) addon plugin that adds a custom field type to select icons from an Icomoon font package.
 * Version:     1.1.0
 * Author:      SmartSites
 * Author URI:  https://smartsites.com
 * License:     GPL-2.0+
 * Text Domain: acf-icomoon-icon-field
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACF_ICOMOON_ICON_FIELD_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACF_ICOMOON_ICON_FIELD_URL', plugin_dir_url( __FILE__ ) );

// -----------------------------------------------------------------
// Security helpers
// -----------------------------------------------------------------

/**
 * Confirm that a resolved filesystem path sits strictly within the
 * WordPress installation tree (ABSPATH or WP_CONTENT_DIR).
 * Prevents path-traversal attacks when reading user-supplied file paths.
 *
 * @param string $path Filesystem path (must already exist).
 * @return bool
 */
function acf_icomoon_is_safe_path( $path ) {
	$real = realpath( $path );
	if ( false === $real ) {
		return false;
	}

	// Normalize to forward slashes for cross-platform comparison.
	$real       = str_replace( '\\', '/', $real );
	$abspath    = rtrim( str_replace( '\\', '/', (string) realpath( ABSPATH ) ), '/' );
	$wp_content = rtrim( str_replace( '\\', '/', (string) realpath( WP_CONTENT_DIR ) ), '/' );

	return (
		( '' !== $abspath    && strpos( $real, $abspath    . '/' ) === 0 ) ||
		( '' !== $wp_content && strpos( $real, $wp_content . '/' ) === 0 )
	);
}

/**
 * Confirm that a URL is safe to fetch via wp_remote_get().
 * Blocks private/loopback/reserved IP ranges to prevent SSRF attacks.
 *
 * @param string $url The URL to validate.
 * @return bool
 */
function acf_icomoon_is_safe_url( $url ) {
	if ( ! wp_http_validate_url( $url ) ) {
		return false;
	}

	$scheme = parse_url( $url, PHP_URL_SCHEME );
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
		return false;
	}

	$host = (string) parse_url( $url, PHP_URL_HOST );
	if ( '' === $host ) {
		return false;
	}

	// If the host is already an IP literal, validate it directly.
	if ( filter_var( $host, FILTER_VALIDATE_IP ) !== false ) {
		return (bool) filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	// Resolve hostname → IP and check it is publicly routable.
	$ip = gethostbyname( $host );
	if ( $ip === $host ) {
		// DNS lookup failed — let WordPress's own HTTP layer handle it.
		return true;
	}

	return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

// -----------------------------------------------------------------
// Path ↔ URL conversion helpers
// -----------------------------------------------------------------

/**
 * Convert a filesystem path to a public URL.
 *
 * @param string $path Filesystem path.
 * @return string Asset URL, or the original value if it is already a URL.
 */
function acf_icomoon_resolve_path_to_url( $path ) {
	if ( empty( $path ) ) {
		return '';
	}

	$path = str_replace( '\\', '/', $path );

	// Already a URL — return as-is.
	if ( preg_match( '/^(https?:)?\/\//', $path ) ) {
		return $path;
	}

	$wp_content_dir = rtrim( str_replace( '\\', '/', WP_CONTENT_DIR ), '/' );
	$abspath        = rtrim( str_replace( '\\', '/', ABSPATH ), '/' );

	if ( strpos( $path, $wp_content_dir . '/' ) === 0 ) {
		return str_replace( $wp_content_dir, WP_CONTENT_URL, $path );
	}

	if ( strpos( $path, $abspath . '/' ) === 0 ) {
		return str_replace( $abspath, site_url(), $path );
	}

	// Fallback: derive via wp-content segment.
	if ( strpos( $path, 'wp-content/' ) !== false ) {
		$parts = explode( 'wp-content/', $path );
		return content_url( end( $parts ) );
	}

	return $path;
}

/**
 * Convert a URL to a filesystem path (best-effort; does not read the file).
 *
 * @param string $url Asset URL or existing filesystem path.
 * @return string Filesystem path.
 */
function acf_icomoon_resolve_url_to_path( $url ) {
	if ( empty( $url ) ) {
		return '';
	}

	$url = str_replace( '\\', '/', $url );

	// Already a path that exists on disk — return it directly.
	if ( file_exists( $url ) ) {
		return $url;
	}

	$wp_content_dir = rtrim( str_replace( '\\', '/', WP_CONTENT_DIR ), '/' );
	$abspath        = rtrim( str_replace( '\\', '/', ABSPATH ), '/' );
	$site_url       = rtrim( str_replace( '\\', '/', site_url() ), '/' );
	$wp_content_url = rtrim( str_replace( '\\', '/', WP_CONTENT_URL ), '/' );

	if ( strpos( $url, $wp_content_url . '/' ) === 0 ) {
		return str_replace( $wp_content_url, $wp_content_dir, $url );
	}

	if ( strpos( $url, $site_url . '/' ) === 0 ) {
		return str_replace( $site_url, $abspath, $url );
	}

	if ( strpos( $url, '/wp-content/' ) !== false ) {
		$parts = explode( '/wp-content/', $url );
		return $wp_content_dir . '/' . end( $parts );
	}

	return $url;
}

// -----------------------------------------------------------------
// Activation defaults
// -----------------------------------------------------------------

register_activation_hook( __FILE__, 'acf_icomoon_icon_field_activate' );
function acf_icomoon_icon_field_activate() {
	if ( get_option( 'acf_icon_field_data' ) ) {
		return; // Already configured — do not overwrite.
	}

	// Default paths point to the active theme's icomoon vendor folder.
	// These can be changed at any time via the plugin Settings page.
	$default_json = get_template_directory() . '/theme/vendors/icomoon/selection.json';
	$default_css  = get_template_directory() . '/theme/vendors/icomoon/style.css';

	update_option(
		'acf_icon_field_data',
		array(
			'json_path' => $default_json,
			'css_path'  => $default_css,
			'css_url'   => acf_icomoon_resolve_path_to_url( $default_css ),
			'prefix'    => 'icon-',
			'icons'     => array(),
		)
	);
}

// -----------------------------------------------------------------
// Bootstrap
// -----------------------------------------------------------------

require_once ACF_ICOMOON_ICON_FIELD_PATH . 'settings.php';

add_action( 'plugins_loaded', 'acf_icomoon_icon_field_load_textdomain' );
function acf_icomoon_icon_field_load_textdomain() {
	load_plugin_textdomain(
		'acf-icomoon-icon-field',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}

add_action( 'acf/init', 'acf_icomoon_icon_field_init' );
function acf_icomoon_icon_field_init() {
	if ( class_exists( 'acf_field' ) ) {
		require_once ACF_ICOMOON_ICON_FIELD_PATH . 'class-acf-field-icomoon-icon.php';
		acf_register_field_type( 'acf_field_icomoon_icon' );
	}
}
