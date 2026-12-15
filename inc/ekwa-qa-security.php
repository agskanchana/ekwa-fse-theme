<?php
/**
 * QA security: GET /wp-json/ekwa/v1/qa/security
 *
 * Admin-only, read-only JSON report for the page-creation QA tool covering
 * checklist items a public crawl cannot observe: WordPress / PHP / database
 * versions and cached update state, installed / must-use / drop-in plugins,
 * installed themes, wp-config.php placement and file-editing constants,
 * Wordfence installation and WAF status/protection mode, and Google Search
 * Console verification. Shape: docs/qa-security-example.json.
 *
 * Strict invariants:
 *   - Admin-only: gated by `manage_options` (filterable via `ekwa_qa_security_cap`),
 *     with `Cache-Control: no-store, private` and no-cache headers.
 *   - Read-only and offline: never writes options, transients, or meta, never
 *     calls wp_update_plugins() / wp_update_themes() / wp_version_check(), and
 *     blocks outgoing HTTP via `pre_http_request` while the report is built.
 *   - No server paths and no credentials/secrets in the response.
 *   - Every section is built inside try/catch (Throwable); a failure in one
 *     section sets that section to null and appends an entry to `meta.errors`.
 *
 * Nothing here is used on the front end; the route is the only entry point.
 *
 * @package ekwa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'ekwa_qa_security_routes' );

/**
 * Register GET ekwa/v1/qa/security.
 */
function ekwa_qa_security_routes() {
	register_rest_route( 'ekwa/v1', '/qa/security', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'ekwa_qa_security_rest',
		'permission_callback' => 'ekwa_qa_security_permission',
	) );
}

/**
 * Admin capability check (manage_options, filterable).
 * Logged out → 401, logged in without it → 403 (the REST server decides).
 *
 * @return bool
 */
function ekwa_qa_security_permission() {
	$cap = (string) apply_filters( 'ekwa_qa_security_cap', 'manage_options' );
	return current_user_can( $cap );
}

/**
 * Refuse any outgoing HTTP while the security report is built (defense in
 * depth against third-party filters on update transients).
 *
 * @param false|array|WP_Error $pre
 * @param array                $args
 * @param string               $url
 * @return WP_Error
 */
function ekwa_qa_security_block_http( $pre, $args, $url ) {
	return new WP_Error( 'ekwa_qa_security_offline', 'Outgoing requests are refused while the QA security report is built.' );
}

/**
 * The route.
 *
 * @return WP_REST_Response
 */
function ekwa_qa_security_rest() {
	$started = microtime( true );
	add_filter( 'pre_http_request', 'ekwa_qa_security_block_http', PHP_INT_MAX, 3 );
	try {
		$data = ekwa_qa_security_build();
	} finally {
		remove_filter( 'pre_http_request', 'ekwa_qa_security_block_http', PHP_INT_MAX );
	}

	$data['meta']['duration_ms'] = (int) round( ( microtime( true ) - $started ) * 1000 );

	$response = rest_ensure_response( $data );
	foreach ( wp_get_nocache_headers() as $header => $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			continue;
		}
		if ( 0 === strcasecmp( $header, 'Cache-Control' ) ) {
			continue;
		}
		$response->header( $header, $value );
	}
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

// ═══════════════════════════════════════════════════════════════════════════════
// THE RESPONSE
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Build every section independently; a failure inside one section becomes null
 * plus an entry in meta.errors so the rest of the report still answers.
 *
 * @return array
 */
function ekwa_qa_security_build() {
	$errors = array();

	$data = array(
		'version'        => 1,
		'generated_gmt'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
		'wordpress'      => ekwa_qa_security_section( 'wordpress', 'ekwa_qa_security_wordpress', $errors ),
		'plugins'        => ekwa_qa_security_section( 'plugins', 'ekwa_qa_security_plugins', $errors ),
		'themes'         => ekwa_qa_security_section( 'themes', 'ekwa_qa_security_themes', $errors ),
		'wp_config'      => ekwa_qa_security_section( 'wp_config', 'ekwa_qa_security_wp_config', $errors ),
		'wordfence'      => ekwa_qa_security_section( 'wordfence', 'ekwa_qa_security_wordfence', $errors ),
		'search_console' => ekwa_qa_security_section( 'search_console', 'ekwa_qa_security_search_console', $errors ),
	);

	$data['meta'] = array(
		'duration_ms' => 0,
		'errors'      => $errors,
	);
	return $data;
}

/**
 * Run one section builder; a Throwable turns the section into null and adds an
 * entry to meta.errors (with server paths redacted).
 *
 * @param string   $name
 * @param callable $fn
 * @param array    $errors By reference.
 * @return mixed|null
 */
function ekwa_qa_security_section( $name, $fn, &$errors ) {
	try {
		return call_user_func( $fn );
	} catch ( Throwable $e ) {
		$errors[] = array(
			'section' => (string) $name,
			'message' => ekwa_qa_security_safe_error( $e->getMessage() ),
		);
		return null;
	}
}

/**
 * Strip ABSPATH / parent directory paths from an exception message so no server
 * filesystem paths appear in meta.errors.
 *
 * @param string $message
 * @return string
 */
function ekwa_qa_security_safe_error( $message ) {
	$message = (string) $message;
	$paths   = array_unique( array_filter( array(
		ABSPATH,
		wp_normalize_path( ABSPATH ),
		rtrim( ABSPATH, '/\\' ),
		rtrim( wp_normalize_path( ABSPATH ), '/' ),
		dirname( ABSPATH ),
		wp_normalize_path( dirname( ABSPATH ) ),
	) ) );
	usort( $paths, function ( $a, $b ) {
		return strlen( $b ) - strlen( $a );
	} );
	foreach ( $paths as $path ) {
		if ( '' !== $path && '/' !== $path ) {
			$message = str_replace( $path, '[path]', $message );
		}
	}
	return $message;
}

/**
 * Format a Unix timestamp as ISO-8601 GMT, or null when missing / zero.
 *
 * @param mixed $timestamp
 * @return string|null
 */
function ekwa_qa_security_gmt_from_timestamp( $timestamp ) {
	if ( ! is_numeric( $timestamp ) || (int) $timestamp <= 0 ) {
		return null;
	}
	return gmdate( 'Y-m-d\TH:i:s\Z', (int) $timestamp );
}

/**
 * Decode HTML entities and strip tags from a plugin/theme header string.
 *
 * @param mixed $value
 * @return string
 */
function ekwa_qa_security_clean_text( $value ) {
	$text = trim( wp_strip_all_tags( (string) $value ) );
	return html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Ensure WordPress's admin plugin listing helpers are loaded.
 */
function ekwa_qa_security_load_plugin_api() {
	if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'get_mu_plugins' ) || ! function_exists( 'get_dropins' ) || ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
}

// ═══════════════════════════════════════════════════════════════════════════════
// 1. WORDPRESS, PHP & DATABASE
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * WordPress version, cached core update transient, PHP version and DB server.
 *
 * @return array
 */
function ekwa_qa_security_wordpress() {
	$version = isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : (string) get_bloginfo( 'version' );
	$core    = get_site_transient( 'update_core' );

	$checked_gmt      = is_object( $core ) && isset( $core->last_checked ) ? ekwa_qa_security_gmt_from_timestamp( $core->last_checked ) : null;
	$latest           = null;
	$update_available = false;

	if ( is_object( $core ) && isset( $core->updates ) && is_array( $core->updates ) ) {
		foreach ( $core->updates as $offer ) {
			if ( ! is_object( $offer ) ) {
				continue;
			}
			$resp = isset( $offer->response ) ? (string) $offer->response : '';
			if ( 'autoupdate' === $resp || 'development' === $resp ) {
				continue;
			}
			$cand = '';
			if ( ! empty( $offer->current ) ) {
				$cand = (string) $offer->current;
			} elseif ( ! empty( $offer->version ) ) {
				$cand = (string) $offer->version;
			}
			if ( '' === $cand ) {
				continue;
			}
			if ( null === $latest || version_compare( $cand, $latest, '>' ) ) {
				$latest = $cand;
			}
		}
		if ( null !== $latest && '' !== $version && version_compare( $latest, $version, '>' ) ) {
			$update_available = true;
		}
	}

	return array(
		'version'          => $version,
		'latest'           => $latest,
		'update_available' => $update_available,
		'checked_gmt'      => $checked_gmt,
		'php_version'      => PHP_VERSION,
		'php_at_least_7_4' => version_compare( PHP_VERSION, '7.4', '>=' ),
		'db_server'        => ekwa_qa_security_db_server(),
	);
}

/**
 * Formatted database server string ("MySQL 8.4.3", "MariaDB 10.11.6") or null.
 *
 * @return string|null
 */
function ekwa_qa_security_db_server() {
	global $wpdb;

	if ( ! is_object( $wpdb ) ) {
		return null;
	}
	$raw = '';
	if ( method_exists( $wpdb, 'db_server_info' ) ) {
		$raw = trim( (string) $wpdb->db_server_info() );
	}
	if ( '' === $raw && method_exists( $wpdb, 'db_version' ) ) {
		$raw = trim( (string) $wpdb->db_version() );
	}
	if ( '' === $raw ) {
		return null;
	}

	if ( false !== stripos( $raw, 'mariadb' ) ) {
		// MariaDB prefixes replication-hack "5.5.5-" before the real version.
		if ( preg_match( '/(?:^|[^0-9.])([0-9]+\.[0-9]+(?:\.[0-9]+)?)-mariadb/i', $raw, $m ) ) {
			return 'MariaDB ' . $m[1];
		}
		return 'MariaDB ' . $raw;
	}

	$ver = (string) preg_replace( '/[^0-9.].*/', '', $raw );
	if ( '' !== $ver ) {
		return 'MySQL ' . $ver;
	}
	return $raw;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 2. PLUGINS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Installed plugins, must-use plugins, drop-ins, cached update availability and
 * auto-update flags.
 *
 * @return array
 */
function ekwa_qa_security_plugins() {
	ekwa_qa_security_load_plugin_api();

	$all             = (array) get_plugins();
	$active_site     = (array) get_option( 'active_plugins', array() );
	$auto_updates    = get_site_option( 'auto_update_plugins', array() );
	$auto_updates    = is_array( $auto_updates ) ? $auto_updates : array();
	$updates         = get_site_transient( 'update_plugins' );
	$checked_gmt     = is_object( $updates ) && isset( $updates->last_checked ) ? ekwa_qa_security_gmt_from_timestamp( $updates->last_checked ) : null;
	$responses       = is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : array();
	$multisite       = is_multisite();
	$items           = array();
	$active_count    = 0;
	$inactive_count  = 0;
	$updates_count   = 0;

	foreach ( $all as $file => $data ) {
		$file    = (string) $file;
		$data    = is_array( $data ) ? $data : array();
		$version = trim( (string) ( $data['Version'] ?? '' ) );
		$author  = isset( $data['AuthorName'] ) && '' !== trim( (string) $data['AuthorName'] )
			? ekwa_qa_security_clean_text( $data['AuthorName'] )
			: ekwa_qa_security_clean_text( $data['Author'] ?? '' );

		if ( $multisite && function_exists( 'is_plugin_active_for_network' ) && is_plugin_active_for_network( $file ) ) {
			$status = 'network-active';
			++$active_count;
		} elseif ( in_array( $file, $active_site, true ) ) {
			$status = 'active';
			++$active_count;
		} else {
			$status = 'inactive';
			++$inactive_count;
		}

		$update_available = false;
		$new_version      = null;
		if ( isset( $responses[ $file ] ) ) {
			$nv = ekwa_qa_security_new_version( $responses[ $file ] );
			if ( null !== $nv && ( '' === $version || version_compare( $nv, $version, '>' ) ) ) {
				$update_available = true;
				$new_version      = $nv;
				++$updates_count;
			}
		}

		$items[] = array(
			'file'             => $file,
			'name'             => ekwa_qa_security_clean_text( $data['Name'] ?? $file ),
			'version'          => $version,
			'author'           => $author,
			'status'           => $status,
			'update_available' => $update_available,
			'new_version'      => $new_version,
			'auto_update'      => in_array( $file, $auto_updates, true ),
		);
	}

	$must_use = array();
	foreach ( (array) get_mu_plugins() as $file => $data ) {
		$file       = (string) $file;
		$data       = is_array( $data ) ? $data : array();
		$must_use[] = array(
			'file'    => $file,
			'name'    => ekwa_qa_security_clean_text( $data['Name'] ?? $file ),
			'version' => trim( (string) ( $data['Version'] ?? '' ) ),
		);
	}

	$dropins = array();
	foreach ( (array) get_dropins() as $file => $data ) {
		$file      = (string) $file;
		$data      = is_array( $data ) ? $data : array();
		$dropins[] = array(
			'file' => $file,
			'name' => ekwa_qa_security_clean_text( $data['Name'] ?? $file ),
		);
	}

	return array(
		'checked_gmt' => $checked_gmt,
		'items'       => $items,
		'must_use'    => $must_use,
		'dropins'     => $dropins,
		'counts'      => array(
			'active'   => $active_count,
			'inactive' => $inactive_count,
			'updates'  => $updates_count,
		),
	);
}

/**
 * Extract `new_version` from a plugin or theme update transient entry (object or array).
 *
 * @param mixed $entry
 * @return string|null
 */
function ekwa_qa_security_new_version( $entry ) {
	$nv = '';
	if ( is_object( $entry ) && isset( $entry->new_version ) ) {
		$nv = trim( (string) $entry->new_version );
	} elseif ( is_array( $entry ) && isset( $entry['new_version'] ) ) {
		$nv = trim( (string) $entry['new_version'] );
	}
	return '' !== $nv ? $nv : null;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 3. THEMES
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Installed themes, active / parent-of-active / inactive status, and cached
 * update availability. Counts treat both active and parent-of-active as active
 * (in use), so inactive counts only unused themes.
 *
 * @return array
 */
function ekwa_qa_security_themes() {
	$all               = (array) wp_get_themes();
	$active_stylesheet = (string) get_stylesheet();
	$active_template   = (string) get_template();
	$updates           = get_site_transient( 'update_themes' );
	$checked_gmt       = is_object( $updates ) && isset( $updates->last_checked ) ? ekwa_qa_security_gmt_from_timestamp( $updates->last_checked ) : null;
	$responses         = is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : array();
	$items             = array();
	$active_count      = 0;
	$inactive_count    = 0;

	foreach ( $all as $stylesheet => $theme ) {
		$stylesheet = (string) $stylesheet;
		if ( ! ( $theme instanceof WP_Theme ) ) {
			continue;
		}
		$name    = ekwa_qa_security_clean_text( $theme->get( 'Name' ) );
		$version = trim( (string) $theme->get( 'Version' ) );

		if ( $stylesheet === $active_stylesheet ) {
			$status = 'active';
			++$active_count;
		} elseif ( $stylesheet === $active_template ) {
			$status = 'parent-of-active';
			++$active_count;
		} else {
			$status = 'inactive';
			++$inactive_count;
		}

		$update_available = false;
		$new_version      = null;
		if ( isset( $responses[ $stylesheet ] ) ) {
			$nv = ekwa_qa_security_new_version( $responses[ $stylesheet ] );
			if ( null !== $nv && ( '' === $version || version_compare( $nv, $version, '>' ) ) ) {
				$update_available = true;
				$new_version      = $nv;
			}
		}

		$items[] = array(
			'stylesheet'       => $stylesheet,
			'name'             => '' !== $name ? $name : $stylesheet,
			'version'          => $version,
			'status'           => $status,
			'update_available' => $update_available,
			'new_version'      => $new_version,
		);
	}

	return array(
		'checked_gmt' => $checked_gmt,
		'items'       => $items,
		'counts'      => array(
			'active'   => $active_count,
			'inactive' => $inactive_count,
		),
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 4. WP-CONFIG
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * wp-config.php placement (matching wp-load.php's lookup) and file-editing
 * constants. Reports enums and booleans only — never filesystem paths.
 *
 * @return array
 */
function ekwa_qa_security_wp_config() {
	$parent_dir = dirname( ABSPATH );
	if ( @file_exists( ABSPATH . 'wp-config.php' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- open_basedir may restrict checks outside the webroot.
		$location = 'abspath';
	} elseif ( @file_exists( $parent_dir . '/wp-config.php' ) && ! @file_exists( $parent_dir . '/wp-settings.php' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$location = 'parent';
	} else {
		$location = 'unknown';
	}

	return array(
		'location'           => $location,
		'moved_up'           => 'parent' === $location,
		'disallow_file_edit' => (bool) ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ),
		'disallow_file_mods' => (bool) ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ),
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 5. WORDFENCE
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Wordfence installation, activation, version, and read-only WAF status /
 * protection mode (only when Wordfence is active and its classes are loaded).
 *
 * Uses wfWAF::getInstance()->getStorageEngine()->getConfig('wafStatus') rather
 * than isInLearningMode(), because MySQL storage's isInLearningMode() mutates
 * config when the learning-mode grace period has elapsed.
 *
 * @return array
 */
function ekwa_qa_security_wordfence() {
	ekwa_qa_security_load_plugin_api();

	$file      = 'wordfence/wordfence.php';
	$plugins   = (array) get_plugins();
	$installed = isset( $plugins[ $file ] );
	$active    = $installed && is_plugin_active( $file );

	$version = null;
	if ( $installed ) {
		$ver = trim( (string) ( $plugins[ $file ]['Version'] ?? '' ) );
		if ( '' === $ver && $active && defined( 'WORDFENCE_VERSION' ) ) {
			$ver = trim( (string) WORDFENCE_VERSION );
		}
		$version = '' !== $ver ? $ver : null;
	}

	$status     = null;
	$protection = null;

	if ( $active ) {
		try {
			if ( defined( 'WFWAF_ENABLED' ) && ! WFWAF_ENABLED ) {
				$status = 'disabled';
			} elseif ( class_exists( 'wfWAF' ) && method_exists( 'wfWAF', 'getInstance' ) ) {
				$waf = wfWAF::getInstance();
				if ( is_object( $waf )
					&& ! ( class_exists( 'wfDummyWaf', false ) && $waf instanceof wfDummyWaf )
					&& method_exists( $waf, 'getStorageEngine' )
				) {
					$storage = $waf->getStorageEngine();
					if ( is_object( $storage ) && method_exists( $storage, 'getConfig' ) ) {
						if ( $storage->getConfig( 'wafDisabled', 0 ) ) {
							$status = 'disabled';
						} else {
							$raw = $storage->getConfig( 'wafStatus' );
							if ( in_array( $raw, array( 'enabled', 'learning-mode', 'disabled' ), true ) ) {
								$status = $raw;
							}
						}
					}
				}
			}
		} catch ( Throwable $e ) {
			$status = null;
		}

		try {
			$prepend      = (string) ini_get( 'auto_prepend_file' );
			$prepend_path = str_replace( '\\', '/', trim( $prepend, " \t\n\r\0\x0B\"'" ) );
			$prepend_file = '' !== $prepend_path ? strtolower( basename( $prepend_path ) ) : '';

			if ( ( defined( 'WFWAF_AUTO_PREPEND' ) && WFWAF_AUTO_PREPEND ) || 'wordfence-waf.php' === $prepend_file ) {
				$protection = 'extended';
			} elseif ( defined( 'WFWAF_AUTO_PREPEND' ) || class_exists( 'wfWAF' ) || class_exists( 'wfFirewall' ) ) {
				$protection = 'basic';
			}
		} catch ( Throwable $e ) {
			$protection = null;
		}
	}

	return array(
		'installed' => $installed,
		'active'    => $active,
		'version'   => $version,
		'firewall'  => array(
			'status'     => $status,
			'protection' => $protection,
		),
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 6. GOOGLE SEARCH CONSOLE
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Google Search Console site-verification status (Ekwa's head-tag token and
 * whether Yoast SEO's googleverify field is populated).
 *
 * @return array
 */
function ekwa_qa_security_search_console() {
	$ekwa_token = trim( (string) get_option( 'ekwa_google_verification', '' ) );

	$yoast_set = false;
	if ( class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) ) {
		$yoast_val = WPSEO_Options::get( 'googleverify', '' );
		$yoast_set = is_string( $yoast_val ) && '' !== trim( $yoast_val );
	}

	return array(
		'ekwa_token_set'          => '' !== $ekwa_token,
		'ekwa_token'              => $ekwa_token,
		'yoast_google_verify_set' => $yoast_set,
	);
}
