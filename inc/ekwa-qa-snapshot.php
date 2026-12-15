<?php
/**
 * QA snapshot: GET /wp-json/ekwa/v1/qa/snapshot
 *
 * One JSON answer for the page-creation QA tool (it logs in as an admin and
 * sends the REST nonce) to the checklist items a visitor's view of the site
 * cannot show: Yoast settings, users' profile links, every page's search
 * visibility and schema types, menus, saved locations, phone numbers typed as
 * text, the cookie banner, policy pages and what the home page's <head>
 * prints. Shapes: docs/qa-snapshot-example.json.
 *
 * Read-only by construction. While the request runs:
 *   - every database statement other than SELECT / SHOW / DESCRIBE / EXPLAIN
 *     / SET is dropped and counted (meta.blocked_writes);
 *   - outgoing HTTP is refused and counted by host (meta.blocked_http), and
 *     wp_mail() sends nothing;
 *   - transients use the (guarded) options table, not an external object cache.
 * Other people's code runs only where the snapshot must see real output — the
 * home page's wp_head callbacks, single template-part blocks rendered to see
 * whether an [ekwa_phone] token in them prints literally, the cookie banner —
 * and that is what the guard is for (Yoast, for one, saves an indexable it
 * has not built yet while printing the head).
 *
 * Nothing here is used on the front end; the route is the only entry point.
 *
 * @package ekwa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'ekwa_qa_snapshot_routes' );

/**
 * Register GET ekwa/v1/qa/snapshot.
 */
function ekwa_qa_snapshot_routes() {
	register_rest_route( 'ekwa/v1', '/qa/snapshot', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'ekwa_qa_snapshot_rest',
		'permission_callback' => 'ekwa_qa_snapshot_permission',
	) );
}

/**
 * Same capability as the Site Audit dashboard (edit_pages, filterable).
 * Logged out → 401, logged in without it → 403 (the REST server decides).
 *
 * @return bool
 */
function ekwa_qa_snapshot_permission() {
	$cap = function_exists( 'ekwa_page_audit_dashboard_cap' ) ? ekwa_page_audit_dashboard_cap() : 'edit_pages';
	return current_user_can( $cap );
}

/**
 * The route.
 *
 * @return WP_REST_Response
 */
function ekwa_qa_snapshot_rest() {
	$started = microtime( true );
	$guard   = ekwa_qa_snapshot_guard_start();
	try {
		$data = ekwa_qa_snapshot_build();
	} finally {
		$blocked = ekwa_qa_snapshot_guard_end( $guard );
	}

	$data['meta']['blocked_writes'] = $blocked['writes'];
	$data['meta']['blocked_http']   = $blocked['http'];
	$data['meta']['blocked_mail']   = $blocked['mail'];
	$data['meta']['seconds']        = round( microtime( true ) - $started, 2 );

	$response = rest_ensure_response( $data );
	$response->header( 'Cache-Control', 'no-store, private' );
	return $response;
}

// ═══════════════════════════════════════════════════════════════════════════════
// THE READ-ONLY GUARD
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Start refusing writes, outgoing HTTP and mail.
 *
 * @return array State for ekwa_qa_snapshot_guard_end().
 */
function ekwa_qa_snapshot_guard_start() {
	global $wpdb;

	// How this connection reads quoted text; the guard reads it the same way.
	$mode    = is_object( $wpdb ) ? strtoupper( (string) $wpdb->get_var( 'SELECT @@SESSION.sql_mode' ) ) : '';
	$escapes = '\'"';
	if ( false !== strpos( $mode, 'NO_BACKSLASH_ESCAPES' ) ) {
		$escapes = '';
	} elseif ( false !== strpos( $mode, 'ANSI_QUOTES' ) ) {
		$escapes = '\'';
	}

	$GLOBALS['ekwa_qa_snapshot_blocked'] = array(
		'writes'  => array(),
		'http'    => array(),
		'mail'    => 0,
		'escapes' => $escapes,
	);
	add_filter( 'query', 'ekwa_qa_snapshot_filter_query', PHP_INT_MAX );
	add_filter( 'pre_http_request', 'ekwa_qa_snapshot_filter_http', PHP_INT_MAX, 3 );
	add_filter( 'pre_wp_mail', 'ekwa_qa_snapshot_filter_mail', PHP_INT_MAX );
	// Transients then go through the options table, i.e. through the guard.
	return array( 'ext_cache' => wp_using_ext_object_cache( false ) );
}

/**
 * Stop the guard; what it refused.
 *
 * @param array $state From ekwa_qa_snapshot_guard_start().
 * @return array{writes:array,http:array,mail:int}
 */
function ekwa_qa_snapshot_guard_end( $state ) {
	remove_filter( 'query', 'ekwa_qa_snapshot_filter_query', PHP_INT_MAX );
	remove_filter( 'pre_http_request', 'ekwa_qa_snapshot_filter_http', PHP_INT_MAX );
	remove_filter( 'pre_wp_mail', 'ekwa_qa_snapshot_filter_mail', PHP_INT_MAX );
	wp_using_ext_object_cache( ! empty( $state['ext_cache'] ) );

	$blocked = isset( $GLOBALS['ekwa_qa_snapshot_blocked'] ) ? $GLOBALS['ekwa_qa_snapshot_blocked'] : array();
	unset( $GLOBALS['ekwa_qa_snapshot_blocked'] );

	$out = array( 'writes' => array(), 'http' => array(), 'mail' => (int) ( $blocked['mail'] ?? 0 ) );
	foreach ( (array) ( $blocked['writes'] ?? array() ) as $statement => $count ) {
		$out['writes'][] = array( 'statement' => (string) $statement, 'count' => (int) $count );
	}
	foreach ( (array) ( $blocked['http'] ?? array() ) as $host => $count ) {
		$out['http'][] = array( 'host' => (string) $host, 'count' => (int) $count );
	}
	return $out;
}

/**
 * Whether the snapshot is being built (its guard is on). Code that writes
 * files or caches of its own can skip that while this is true.
 *
 * @return bool
 */
function ekwa_qa_snapshot_is_running() {
	return isset( $GLOBALS['ekwa_qa_snapshot_blocked'] );
}

/**
 * Whether one SQL statement only reads: SHOW; SELECT / WITH / EXPLAIN /
 * DESCRIBE with no write keyword in its code (EXPLAIN ANALYZE runs its
 * statement, MySQL 8 has WITH … DELETE, SELECT … INTO OUTFILE writes a file);
 * or a SET that changes nothing beyond this connection (and not sql_mode,
 * which decides how quoted text is read). Quoted text is read the way this
 * connection's sql_mode reads it (NO_BACKSLASH_ESCAPES, ANSI_QUOTES), taken
 * when the guard starts. An executable comment ("/*! … *\/"), unterminated
 * quotes or comments, or a pattern that fails count as writes: refused, and
 * reported like one.
 *
 * @param string      $query
 * @param string|null $escapes Quote characters inside which a backslash
 *                             escapes; null: as the guard found the connection.
 * @return bool
 */
function ekwa_qa_snapshot_is_read( $query, $escapes = null ) {
	if ( null === $escapes ) {
		$escapes = isset( $GLOBALS['ekwa_qa_snapshot_blocked']['escapes'] ) ? (string) $GLOBALS['ekwa_qa_snapshot_blocked']['escapes'] : '\'"';
	}
	$code = ekwa_qa_snapshot_sql_code( (string) $query, $escapes );
	return null !== $code && ekwa_qa_snapshot_sql_code_reads( $code );
}

/**
 * The code of a statement: quoted text, quoted names and comments each
 * replaced by a space. Read character by character (no pattern to fail on a
 * long string). Null for an executable comment or anything unterminated.
 *
 * @param string $sql
 * @param string $escapes Quote characters inside which a backslash escapes
 *                        the next character (both ' and " in MySQL's default mode).
 * @return string|null
 */
function ekwa_qa_snapshot_sql_code( $sql, $escapes ) {
	$out = '';
	$len = strlen( $sql );
	$i   = 0;
	while ( $i < $len ) {
		$plain = strcspn( $sql, "'\"`/#-", $i );
		$out  .= substr( $sql, $i, $plain );
		$i    += $plain;
		if ( $i >= $len ) {
			break;
		}
		$c    = $sql[ $i ];
		$next = $i + 1 < $len ? $sql[ $i + 1 ] : '';
		if ( "'" === $c || '"' === $c || '`' === $c ) {
			$stops = $c . ( '`' !== $c && false !== strpos( $escapes, $c ) ? '\\' : '' );
			$j     = $i + 1;
			while ( true ) {
				if ( $j >= $len ) {
					return null;
				}
				$j += strcspn( $sql, $stops, $j );
				if ( $j >= $len ) {
					return null;
				}
				if ( $c !== $sql[ $j ] ) {
					$j += 2; // A backslash and the character it escapes.
					continue;
				}
				if ( $j + 1 < $len && $c === $sql[ $j + 1 ] ) {
					$j += 2; // A doubled quote.
					continue;
				}
				break;
			}
			$out .= ' ';
			$i    = $j + 1;
		} elseif ( '/' === $c && '*' === $next ) {
			$after = (string) substr( $sql, $i + 2, 2 );
			if ( '' !== $after && ( '!' === $after[0] || 0 === strncasecmp( $after, 'M!', 2 ) ) ) {
				return null;
			}
			$end = strpos( $sql, '*/', $i + 2 );
			if ( false === $end ) {
				return null;
			}
			$out .= ' ';
			$i    = $end + 2;
		} elseif ( '#' === $c || ( '-' === $c && '-' === $next && ( $i + 2 >= $len || ctype_space( $sql[ $i + 2 ] ) || ctype_cntrl( $sql[ $i + 2 ] ) ) ) ) {
			$end  = strpos( $sql, "\n", $i );
			$out .= ' ';
			$i    = false === $end ? $len : $end + 1;
		} else {
			$out .= $c;
			++$i;
		}
	}
	return $out;
}

/**
 * Whether statement code (see ekwa_qa_snapshot_sql_code()) only reads.
 *
 * @param string $code
 * @return bool
 */
function ekwa_qa_snapshot_sql_code_reads( $code ) {
	$code = ltrim( $code, " \t\n\r\0\x0B\x0C(" );
	if ( 1 !== preg_match( '/^(SELECT|WITH|SHOW|DESCRIBE|DESC|EXPLAIN|SET)\b/i', $code, $m ) ) {
		return false;
	}
	$verb = strtoupper( $m[1] );
	if ( 'SHOW' === $verb ) {
		return true;
	}
	// Locking reads are reads.
	$code = preg_replace( '/\bFOR\s+UPDATE\b|\bLOCK\s+IN\s+SHARE\s+MODE\b/i', ' ', $code );
	if ( ! is_string( $code ) ) {
		return false;
	}
	// 0 = no write keyword; 1 = one; false = the pattern failed.
	if ( 0 !== preg_match( '/\b(?:INSERT|REPLACE)\b(?!\s*\()|\b(?:UPDATE|DELETE|CREATE|DROP|ALTER|TRUNCATE|RENAME|GRANT|REVOKE)\b|\bINTO\s+(?:OUTFILE|DUMPFILE)\b/i', $code ) ) {
		return false;
	}
	// SET: every assignment only for this connection (a comma starts the
	// next one), no statement wrapper, no transaction, autocommit or
	// sql_mode change.
	if ( 'SET' === $verb && 0 !== preg_match( '/^SET\s+(?:STATEMENT|PASSWORD|ROLE|DEFAULT\s+ROLE|RESOURCE\s+GROUP|TRANSACTION)\b|(?:^SET|,)\s*(?:GLOBAL|PERSIST|PERSIST_ONLY)\b|@@(?:GLOBAL|PERSIST|PERSIST_ONLY)\b|\b(?:AUTOCOMMIT|SQL_MODE)\b/i', $code ) ) {
		return false;
	}
	return true;
}

/**
 * A statement without its leading whitespace, comments and parentheses (for
 * naming a refused one).
 *
 * @param string $query
 * @return string
 */
function ekwa_qa_snapshot_sql_head( $query ) {
	$head = preg_replace( '~^(?:\s+|/\*.*?\*/|(?:--[ \t]|#)[^\n]*(?:\n|$)|\()+~s', '', (string) $query );
	return is_string( $head ) ? $head : ltrim( (string) $query );
}

/**
 * `query` filter: let reads through, drop everything else (an empty query
 * makes wpdb return false without touching the database).
 *
 * @param string $query
 * @return string
 */
function ekwa_qa_snapshot_filter_query( $query ) {
	if ( ! is_string( $query ) || '' === trim( $query ) ) {
		return $query;
	}
	if ( ekwa_qa_snapshot_is_read( $query ) ) {
		return $query;
	}
	$head = ekwa_qa_snapshot_sql_head( $query );
	// "INSERT wp_yoast_indexable" — statement and table, never the values.
	if ( preg_match( '/^(\w+)(?:\s+(?:LOW_PRIORITY|DELAYED|HIGH_PRIORITY|IGNORE|INTO|FROM|TABLE|IF\s+NOT\s+EXISTS|IF\s+EXISTS))*\s+`?([\w.$]+)`?/i', $head, $m ) ) {
		$what = strtoupper( $m[1] ) . ' ' . $m[2];
	} else {
		$what = strtoupper( (string) strtok( $head, " \t\r\n(" ) );
	}
	if ( isset( $GLOBALS['ekwa_qa_snapshot_blocked'] ) ) {
		$list = &$GLOBALS['ekwa_qa_snapshot_blocked']['writes'];
		$list[ $what ] = ( $list[ $what ] ?? 0 ) + 1;
		unset( $list );
	}
	return '';
}

/**
 * `pre_http_request`: no outgoing requests while the snapshot is built.
 *
 * @param false|array|WP_Error $pre
 * @param array                $args
 * @param string               $url
 * @return WP_Error
 */
function ekwa_qa_snapshot_filter_http( $pre, $args, $url ) {
	$host = (string) wp_parse_url( (string) $url, PHP_URL_HOST );
	if ( isset( $GLOBALS['ekwa_qa_snapshot_blocked'] ) ) {
		$list = &$GLOBALS['ekwa_qa_snapshot_blocked']['http'];
		$list[ $host ] = ( $list[ $host ] ?? 0 ) + 1;
		unset( $list );
	}
	return new WP_Error( 'ekwa_qa_snapshot_offline', 'Outgoing requests are refused while the QA snapshot is built.' );
}

/**
 * `pre_wp_mail`: send nothing.
 *
 * @param null|bool $pre
 * @return bool
 */
function ekwa_qa_snapshot_filter_mail( $pre ) {
	if ( isset( $GLOBALS['ekwa_qa_snapshot_blocked'] ) ) {
		++$GLOBALS['ekwa_qa_snapshot_blocked']['mail'];
	}
	return false;
}

// ═══════════════════════════════════════════════════════════════════════════════
// THE RESPONSE
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Every section, each built on its own: one that fails is reported in
 * meta.errors and left at its empty value, the others still answer.
 *
 * @return array
 */
function ekwa_qa_snapshot_build() {
	$errors = array();

	$scan = ekwa_qa_snapshot_section( 'scan', 'ekwa_qa_snapshot_scan', array(), $errors );
	$scan = array_merge( ekwa_qa_snapshot_empty_scan(), is_array( $scan ) ? $scan : array() );

	$data = array(
		'version'          => 1,
		'generated_gmt'    => gmdate( 'Y-m-d\TH:i:s\Z' ),
		'theme'            => ekwa_qa_snapshot_section( 'theme', 'ekwa_qa_snapshot_theme', array(), $errors ),
		'yoast'            => ekwa_qa_snapshot_section( 'yoast', 'ekwa_qa_snapshot_yoast', null, $errors ),
		'users'            => ekwa_qa_snapshot_section( 'users', 'ekwa_qa_snapshot_users', array(), $errors ),
		'pages'            => $scan['pages'],
		'menus'            => ekwa_qa_snapshot_section( 'menus', function () use ( $scan ) {
			return ekwa_qa_snapshot_menus( $scan['parts'] );
		}, array( 'locations' => array(), 'menus' => array(), 'template_parts' => array() ), $errors ),
		'locations'        => ekwa_qa_snapshot_section( 'locations', function () use ( $scan ) {
			return ekwa_qa_snapshot_locations( $scan['parts'] );
		}, array( 'stored' => array(), 'call_tracking' => null, 'social' => array(), 'used_by' => array( 'template_parts' => array(), 'dock' => null ) ), $errors ),
		'phones_in_source' => ekwa_qa_snapshot_section( 'phones_in_source', function () use ( $scan ) {
			return ekwa_qa_snapshot_phones( $scan );
		}, array( 'typed' => $scan['phones'], 'literal_tokens' => $scan['literal_tokens'] ), $errors ),
		'cookie_banner'    => ekwa_qa_snapshot_section( 'cookie_banner', 'ekwa_qa_snapshot_cookie_banner', array(), $errors ),
		'policies'         => ekwa_qa_snapshot_section( 'policies', function () use ( $scan ) {
			return ekwa_qa_snapshot_policies( $scan['pages'] );
		}, array( 'sends' => array(), 'phone_for_ad_visitors' => '', 'missing' => array(), 'pages' => array(), 'topics_without_page' => array() ), $errors ),
		// Last: it swaps the main query and the current user for a moment.
		'head'             => ekwa_qa_snapshot_section( 'head', 'ekwa_qa_snapshot_head', array(), $errors ),
	);

	$data['meta'] = array(
		'sources_scanned' => (int) $scan['sources'],
		'source_limit'    => (int) apply_filters( 'ekwa_site_audit_max_sources', 3000 ),
		'errors'          => (object) $errors,
	);
	return $data;
}

/**
 * Run one section builder; a failure becomes an error entry.
 *
 * @param string   $name
 * @param callable $fn
 * @param mixed    $fallback
 * @param array    $errors By reference.
 * @return mixed
 */
function ekwa_qa_snapshot_section( $name, $fn, $fallback, &$errors ) {
	try {
		return call_user_func( $fn );
	} catch ( Throwable $e ) {
		$errors[ $name ] = $e->getMessage();
		return $fallback;
	}
}

// ═══════════════════════════════════════════════════════════════════════════════
// 1. THEME
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * @return array
 */
function ekwa_qa_snapshot_theme() {
	$parent   = wp_get_theme( get_template() );
	$active   = wp_get_theme();
	$on_front = (string) get_option( 'show_on_front', 'posts' );
	return array(
		'name'                => (string) $parent->get( 'Name' ),
		'version'             => (string) $parent->get( 'Version' ),
		'child_theme'         => is_child_theme() ? (string) $active->get( 'Name' ) : null,
		'child_theme_version' => is_child_theme() ? (string) $active->get( 'Version' ) : null,
		'blog_public'         => (bool) (int) get_option( 'blog_public', 1 ),
		'show_on_front'       => $on_front,
		'front_page_id'       => 'page' === $on_front ? (int) get_option( 'page_on_front', 0 ) : 0,
		'blog_page_id'        => (int) get_option( 'page_for_posts', 0 ),
		'home_url'            => home_url( '/' ),
		'wordpress'           => (string) get_bloginfo( 'version' ),
		// The theme's Organization / LocalBusiness JSON-LD (inc/ekwa-schema.php), on every page.
		'organization_schema' => false !== has_action( 'wp_head', 'ekwa_render_schema' ),
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 2. YOAST
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * @return bool
 */
function ekwa_qa_snapshot_yoast_active() {
	return function_exists( 'ekwa_site_audit_yoast_active' ) ? ekwa_site_audit_yoast_active() : defined( 'WPSEO_VERSION' );
}

/**
 * One Yoast option through WPSEO_Options::get().
 *
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function ekwa_qa_snapshot_yoast_get( $key, $default = '' ) {
	if ( class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) ) {
		$value = WPSEO_Options::get( $key, $default );
		return null === $value ? $default : $value;
	}
	return $default;
}

/**
 * An image as {id, url, width, height} from an attachment id and/or URL.
 *
 * @param int|string $id
 * @param string     $url
 * @return array|null Null when neither is set.
 */
function ekwa_qa_snapshot_image( $id, $url = '' ) {
	$id  = (int) $id;
	$url = is_string( $url ) ? trim( $url ) : '';
	if ( ! $id && '' !== $url ) {
		$id = (int) attachment_url_to_postid( $url );
	}
	if ( ! $id && '' === $url ) {
		return null;
	}
	$out = array( 'id' => $id, 'url' => $url, 'width' => 0, 'height' => 0 );
	if ( $id ) {
		if ( '' === $out['url'] ) {
			$out['url'] = (string) wp_get_attachment_url( $id );
		}
		$meta = wp_get_attachment_metadata( $id );
		if ( is_array( $meta ) ) {
			$out['width']  = (int) ( $meta['width'] ?? 0 );
			$out['height'] = (int) ( $meta['height'] ?? 0 );
		}
	}
	return $out;
}

/**
 * Yoast settings, or null without Yoast.
 *
 * @return array|null
 */
function ekwa_qa_snapshot_yoast() {
	if ( ! ekwa_qa_snapshot_yoast_active() ) {
		return null;
	}
	$g = 'ekwa_qa_snapshot_yoast_get';

	$company_or_person = (string) $g( 'company_or_person', 'company' );
	$person            = null;
	if ( 'person' === $company_or_person ) {
		$person_id = (int) $g( 'company_or_person_user_id', 0 );
		$user      = $person_id ? get_userdata( $person_id ) : false;
		$person    = array(
			'user_id'      => $person_id,
			'display_name' => $user ? (string) $user->display_name : '',
		);
	}

	$archives = array();
	foreach ( array( 'disable-author', 'disable-date', 'disable-post_format', 'noindex-author-wpseo', 'noindex-archive-wpseo', 'breadcrumbs-enable' ) as $key ) {
		$archives[ $key ] = (bool) $g( $key, false );
	}

	$post_types = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
		$noindex      = (bool) $g( 'noindex-' . $type->name, false );
		$post_types[] = array(
			'name'            => (string) $type->name,
			'label'           => (string) $type->labels->name,
			'count'           => ekwa_qa_snapshot_post_count( $type->name ),
			'noindex'         => $noindex,
			'shown_in_search' => ! $noindex,
		);
	}

	$taxonomies = array();
	foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
		$noindex      = (bool) $g( 'noindex-tax-' . $tax->name, false );
		$count        = wp_count_terms( array( 'taxonomy' => $tax->name, 'hide_empty' => false ) );
		$taxonomies[] = array(
			'name'            => (string) $tax->name,
			'label'           => (string) $tax->labels->name,
			'count'           => is_wp_error( $count ) ? 0 : (int) $count,
			'noindex'         => $noindex,
			'shown_in_search' => ! $noindex,
		);
	}

	$other = array();
	foreach ( (array) $g( 'other_social_urls', array() ) as $url ) {
		if ( is_string( $url ) && '' !== trim( $url ) ) {
			$other[] = trim( $url );
		}
	}

	return array(
		'version'    => defined( 'WPSEO_VERSION' ) ? (string) WPSEO_VERSION : '',
		'site'       => array(
			'website_name'           => (string) $g( 'website_name', '' ),
			'alternate_website_name' => (string) $g( 'alternate_website_name', '' ),
			'tagline'                => (string) get_option( 'blogdescription', '' ),
			'site_image'             => ekwa_qa_snapshot_image( $g( 'og_default_image_id', 0 ), $g( 'og_default_image', '' ) ),
			'company_or_person'      => $company_or_person,
			'company_name'           => (string) $g( 'company_name', '' ),
			'company_logo'           => ekwa_qa_snapshot_image( $g( 'company_logo_id', 0 ), $g( 'company_logo', '' ) ),
			'person'                 => $person,
		),
		'profiles'   => array(
			'facebook_site'     => (string) $g( 'facebook_site', '' ),
			'twitter_site'      => (string) $g( 'twitter_site', '' ),
			'other_social_urls' => $other,
		),
		'archives'   => $archives,
		'post_types' => $post_types,
		'taxonomies' => $taxonomies,
		'sitemap'    => ekwa_qa_snapshot_yoast_sitemap(),
	);
}

/**
 * Published items of a post type (attachments: "inherit").
 *
 * @param string $type
 * @return int
 */
function ekwa_qa_snapshot_post_count( $type ) {
	$counts = wp_count_posts( $type );
	if ( ! is_object( $counts ) ) {
		return 0;
	}
	$status = 'attachment' === $type ? 'inherit' : 'publish';
	return isset( $counts->$status ) ? (int) $counts->$status : 0;
}

/**
 * A Yoast sitemap provider without running its constructor (the post type
 * provider's hooks save_post), or null when Yoast does not have it.
 *
 * @param string $class
 * @return object|null
 */
function ekwa_qa_snapshot_yoast_provider( $class ) {
	if ( ! class_exists( $class ) ) {
		return null;
	}
	try {
		return ( new ReflectionClass( $class ) )->newInstanceWithoutConstructor();
	} catch ( Throwable $e ) {
		return null;
	}
}

/**
 * Call a protected method of a Yoast provider (its own queries, so the
 * numbers are the ones its sitemap index uses). Null when it is missing.
 *
 * @param object|null $provider
 * @param string      $method
 * @param array       $args
 * @return mixed|null
 */
function ekwa_qa_snapshot_yoast_call( $provider, $method, $args ) {
	if ( ! is_object( $provider ) || ! method_exists( $provider, $method ) ) {
		return null;
	}
	$call = Closure::bind(
		function ( $method, $args ) {
			return call_user_func_array( array( $this, $method ), $args );
		},
		$provider,
		get_class( $provider )
	);
	return $call( $method, $args );
}

/**
 * How many authors Yoast's author sitemap would list (null: cannot tell).
 * Its get_index_links() first stamps eligible users with
 * _yoast_wpseo_profile_updated and then reads only stamped ones; the same
 * users are counted here without the stamp.
 *
 * @return int|null
 */
function ekwa_qa_snapshot_yoast_author_count() {
	$args = ekwa_qa_snapshot_yoast_call(
		ekwa_qa_snapshot_yoast_provider( 'WPSEO_Author_Sitemap_Provider' ),
		'apply_author_eligibility_filter',
		array(
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => 'wpseo_noindex_author',
						'value'   => 'on',
						'compare' => '!=',
					),
					array(
						'key'     => 'wpseo_noindex_author',
						'compare' => 'NOT EXISTS',
					),
				),
			),
		)
	);
	if ( ! is_array( $args ) ) {
		return null;
	}
	if ( has_filter( 'wpseo_sitemap_exclude_author' ) ) {
		return count( (array) apply_filters( 'wpseo_sitemap_exclude_author', get_users( $args ) ) );
	}
	$args['fields'] = 'ID';
	return count( (array) get_users( $args ) );
}

/**
 * The sitemaps Yoast lists in sitemap_index.xml — its own rules
 * (WPSEO_Post_Type_Sitemap_Provider::is_valid_post_type() and its count
 * query, WPSEO_Taxonomy_Sitemap_Provider::is_valid_taxonomy(), the author
 * provider's handles_type() and eligibility), its filters, and no sitemap for
 * a type with nothing in it. Worked out without building them (the author
 * provider writes user meta).
 *
 * @return array
 */
function ekwa_qa_snapshot_yoast_sitemap() {
	$g       = 'ekwa_qa_snapshot_yoast_get';
	$enabled = (bool) $g( 'enable_xml_sitemap', true );
	$types   = array();

	if ( $enabled ) {
		$provider = ekwa_qa_snapshot_yoast_provider( 'WPSEO_Post_Type_Sitemap_Provider' );
		$list     = class_exists( 'WPSEO_Post_Type' ) && method_exists( 'WPSEO_Post_Type', 'get_accessible_post_types' )
			? (array) WPSEO_Post_Type::get_accessible_post_types()
			: get_post_types( array( 'public' => true ), 'names' );
		foreach ( array_values( $list ) as $type ) {
			if ( $provider && method_exists( $provider, 'is_valid_post_type' ) ) {
				$valid = $provider->is_valid_post_type( $type );
			} elseif ( class_exists( 'WPSEO_Post_Type' ) && method_exists( 'WPSEO_Post_Type', 'is_post_type_accessible' ) && method_exists( 'WPSEO_Post_Type', 'is_post_type_indexable' ) ) {
				$valid = WPSEO_Post_Type::is_post_type_accessible( $type ) && WPSEO_Post_Type::is_post_type_indexable( $type )
					&& ! apply_filters( 'wpseo_sitemap_exclude_post_type', false, $type );
			} else {
				$valid = ! $g( 'noindex-' . $type, false ) && ! apply_filters( 'wpseo_sitemap_exclude_post_type', false, $type );
			}
			if ( ! $valid ) {
				continue;
			}
			// Yoast's count: published, no password, a real date.
			$count = ekwa_qa_snapshot_yoast_call( $provider, 'get_post_type_count', array( $type ) );
			$count = null === $count ? ekwa_qa_snapshot_post_count( $type ) : (int) $count;
			if ( $count > 0 ) {
				$types[] = array( 'type' => (string) $type, 'kind' => 'post_type', 'items' => $count, 'url' => home_url( '/' . $type . '-sitemap.xml' ) );
			}
		}

		$names      = array_values( get_taxonomies( array( 'public' => true ), 'names' ) );
		$hide_empty = apply_filters( 'wpseo_sitemap_exclude_empty_terms', true, $names );
		foreach ( $names as $tax ) {
			if ( true === $g( 'noindex-tax-' . $tax, false )
				|| in_array( $tax, array( 'link_category', 'nav_menu', 'wp_pattern_category' ), true )
				|| ( 'post_format' === $tax && $g( 'disable-post_format', false ) )
				|| apply_filters( 'wpseo_sitemap_exclude_taxonomy', false, $tax ) ) {
				continue;
			}
			$count = wp_count_terms( array(
				'taxonomy'   => $tax,
				'hide_empty' => (bool) apply_filters( 'wpseo_sitemap_exclude_empty_terms_taxonomy', $hide_empty, $tax ),
			) );
			if ( ! is_wp_error( $count ) && (int) $count > 0 ) {
				$types[] = array( 'type' => (string) $tax, 'kind' => 'taxonomy', 'items' => (int) $count, 'url' => home_url( '/' . $tax . '-sitemap.xml' ) );
			}
		}

		if ( ! $g( 'disable-author', false ) && ! $g( 'noindex-author-wpseo', false ) ) {
			// Listed when at least one author qualifies (null: Yoast's rules
			// for that could not be read, so it may or may not be listed).
			$authors = ekwa_qa_snapshot_yoast_author_count();
			if ( null === $authors || $authors > 0 ) {
				$types[] = array( 'type' => 'author', 'kind' => 'author', 'items' => $authors, 'url' => home_url( '/author-sitemap.xml' ) );
			}
		}
	}

	return array(
		'enabled'   => $enabled,
		'index_url' => home_url( '/sitemap_index.xml' ),
		'types'     => $types,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 3. USERS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Administrators and authors of published content: name, roles, the profile
 * links Yoast uses for Person schema. No email, login or other personal data.
 *
 * @return array
 */
function ekwa_qa_snapshot_users() {
	global $wpdb;

	$ids   = array_map( 'intval', (array) get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) );
	$types = function_exists( 'ekwa_site_audit_post_types' ) ? ekwa_site_audit_post_types() : array( 'post', 'page' );
	if ( $types ) {
		$in      = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$authors = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in)", $types ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders built above.
		$ids     = array_merge( $ids, array_map( 'intval', (array) $authors ) );
	}
	$ids = array_values( array_unique( array_filter( $ids ) ) );
	sort( $ids );

	$methods = array( 'facebook', 'instagram', 'linkedin', 'myspace', 'pinterest', 'soundcloud', 'tumblr', 'twitter', 'youtube', 'wikipedia' );
	$out     = array();
	foreach ( $ids as $id ) {
		$user = get_userdata( $id );
		if ( ! $user ) {
			continue;
		}
		$roles   = array_values( array_map( 'strval', (array) $user->roles ) );
		$contact = array();
		foreach ( $methods as $key ) {
			$value           = get_user_meta( $id, $key, true );
			$contact[ $key ] = is_string( $value ) ? $value : '';
		}
		$out[] = array(
			'id'              => $id,
			'display_name'    => (string) $user->display_name,
			'roles'           => $roles,
			'administrator'   => in_array( 'administrator', $roles, true ),
			'published_posts' => (int) count_user_posts( $id, 'post', true ),
			'url'             => (string) $user->user_url,
			'contact'         => $contact,
		);
	}
	return $out;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 4 + 7. ONE PASS OVER EVERY SOURCE: pages, typed phone numbers, parts
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * @return array
 */
function ekwa_qa_snapshot_empty_scan() {
	return array(
		'pages'          => array(),
		'parts'          => array(),
		'phones'         => array(),
		'literal_tokens' => array(),
		'places'         => array(),
		'sources'        => 0,
	);
}

/**
 * Walk every source (ekwa_site_audit_each_source(): published content, synced
 * patterns, block navigation menus, templates and template parts — the Site
 * Editor copy when saved, else the theme file) once.
 *
 * @return array
 */
function ekwa_qa_snapshot_scan() {
	$scan = ekwa_qa_snapshot_empty_scan();
	if ( ! function_exists( 'ekwa_site_audit_each_source' ) ) {
		return $scan;
	}

	$ctx = array(
		'pattern' => function_exists( 'ekwa_phone_pattern' ) ? ekwa_phone_pattern() : '',
		'map'     => function_exists( 'ekwa_phone_token_map' ) ? ekwa_phone_token_map() : array(),
	);
	$features = array(); // post id => features, for pages and synced patterns.
	$pages    = array(); // published content: id => what the pass saw.

	$scan['sources'] = ekwa_site_audit_each_source( function ( $src ) use ( &$scan, &$features, &$pages, $ctx ) {
		$content = isset( $src['content'] ) ? (string) $src['content'] : '';
		$group   = isset( $src['group'] ) ? (string) $src['group'] : '';
		$id      = isset( $src['id'] ) ? (int) $src['id'] : 0;
		$place   = ekwa_qa_snapshot_place( $src );
		$blocks  = '' !== trim( $content ) ? parse_blocks( $content ) : array();

		foreach ( ekwa_qa_snapshot_phones_in( $content, $blocks, $ctx ) as $hit ) {
			$scan['phones'][] = array_merge( $place, $hit );
		}
		if ( ! empty( $src['excerpt'] ) ) {
			foreach ( ekwa_qa_snapshot_phones_in_text( wp_strip_all_tags( (string) $src['excerpt'] ), 'excerpt', '', $ctx ) as $hit ) {
				$scan['phones'][] = array_merge( $place, $hit );
			}
		}

		if ( ( 'content' === $group || 'pattern' === $group ) && $id ) {
			$features[ $id ] = ekwa_qa_snapshot_features( $content, $blocks );
		}
		if ( 'content' === $group && $id ) {
			$scan['places'][ $id ] = $place;
			if ( 'publish' === ( $src['status'] ?? '' ) ) {
				$pages[ $id ] = array(
					'title' => (string) ( $src['title'] ?? '' ),
					'edit'  => (string) ( $src['edit'] ?? '' ),
					'state' => function_exists( 'ekwa_site_audit_content_state' ) ? ekwa_site_audit_content_state( $content ) : array( 'words' => 0, 'empty' => false, 'soon' => false ),
				);
			}
		}
		if ( 'part' === $group || 'template' === $group ) {
			foreach ( ekwa_qa_snapshot_literal_tokens( $blocks ) as $hit ) {
				$scan['literal_tokens'][] = array_merge( $place, $hit );
			}
		}
		if ( 'part' === $group ) {
			$key             = isset( $src['key'] ) ? (string) $src['key'] : '';
			$slash           = strrpos( $key, '/' );
			$scan['parts'][] = array_merge(
				array(
					'slug'   => false !== $slash ? substr( $key, $slash + 1 ) : $key,
					'title'  => (string) ( $src['title'] ?? '' ),
					'source' => (string) ( $src['source'] ?? '' ),
					'edit'   => (string) ( $src['edit'] ?? '' ),
				),
				ekwa_qa_snapshot_part_uses( $blocks, $content )
			);
		}
	} );

	$scan['pages'] = ekwa_qa_snapshot_pages( $pages, $features );
	return $scan;
}

/**
 * Where a source is, for people and for the tool.
 *
 * @param array $src
 * @return array
 */
function ekwa_qa_snapshot_place( $src ) {
	$label = trim( (string) ( $src['typeLabel'] ?? '' ) . ' “' . (string) ( $src['title'] ?? '' ) . '”' );
	if ( isset( $src['source'] ) ) {
		$label .= 'theme' === $src['source'] ? ' (theme file)' : ' (saved in the Site Editor)';
	}
	return array(
		'place'  => $label,
		'key'    => (string) ( $src['key'] ?? '' ),
		'type'   => (string) ( $src['type'] ?? '' ),
		'id'     => (int) ( $src['id'] ?? 0 ),
		'status' => (string) ( $src['status'] ?? '' ),
		'edit'   => (string) ( $src['edit'] ?? '' ),
	);
}

/**
 * Call $fn for every block, depth first.
 *
 * @param array    $blocks
 * @param callable $fn
 * @param int      $depth
 */
function ekwa_qa_snapshot_walk( $blocks, $fn, $depth = 0 ) {
	if ( $depth > 60 || ! is_array( $blocks ) ) {
		return;
	}
	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}
		call_user_func( $fn, $block );
		if ( ! empty( $block['innerBlocks'] ) ) {
			ekwa_qa_snapshot_walk( $block['innerBlocks'], $fn, $depth + 1 );
		}
	}
}

/**
 * Blocks that print a saved number themselves.
 *
 * @param string $name
 * @return bool
 */
function ekwa_qa_snapshot_is_phone_block( $name ) {
	return in_array( (string) $name, array( 'ekwa/phone', 'ekwa/phone-dropdown' ), true );
}

/**
 * Phone numbers typed as text in block content: the visible text
 * (ekwa_site_audit_parse(), which already skips shortcodes such as
 * [ekwa_phone]), tel: links, and text attributes holding only a number
 * (the parse keeps attribute text only when it has letters).
 *
 * @param string $content
 * @param array  $blocks parse_blocks( $content ).
 * @param array  $ctx    pattern, map.
 * @return array
 */
function ekwa_qa_snapshot_phones_in( $content, $blocks, $ctx ) {
	$hits = array();
	if ( '' === $ctx['pattern'] || '' === trim( (string) $content ) || ! function_exists( 'ekwa_site_audit_parse' ) ) {
		return $hits;
	}
	$parsed = ekwa_site_audit_parse( $content );
	foreach ( $parsed['segments'] as $seg ) {
		$block = (string) ( $seg['b'] ?? '' );
		if ( ekwa_qa_snapshot_is_phone_block( $block ) ) {
			continue;
		}
		$hits = array_merge( $hits, ekwa_qa_snapshot_phones_in_text( (string) ( $seg['t'] ?? '' ), 'text', $block, $ctx ) );
	}
	foreach ( $parsed['links'] as $link ) {
		$url = (string) ( $link['u'] ?? '' );
		if ( ! preg_match( '/^\s*tel:/i', $url ) ) {
			continue;
		}
		$number = trim( rawurldecode( (string) preg_replace( '/^\s*tel:/i', '', $url ) ) );
		$text   = trim( (string) ( $link['t'] ?? '' ) );
		$hits[] = ekwa_qa_snapshot_phone_hit( 'link', (string) ( $link['b'] ?? '' ), $number, 'tel:' . $number . ( '' !== $text ? ' — “' . ekwa_qa_snapshot_clip( $text, 80 ) . '”' : '' ), $ctx );
	}
	$keys = array( 'text', 'content', 'title', 'heading', 'subtitle', 'subheading', 'label', 'caption', 'description', 'question', 'answer', 'buttonText', 'linkText', 'tagline', 'eyebrow' );
	ekwa_qa_snapshot_walk( $blocks, function ( $block ) use ( &$hits, $ctx, $keys ) {
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		if ( ekwa_qa_snapshot_is_phone_block( $name ) ) {
			return;
		}
		foreach ( $keys as $key ) {
			if ( ! isset( $attrs[ $key ] ) || ! is_string( $attrs[ $key ] ) || preg_match( '/\p{L}/u', $attrs[ $key ] ) ) {
				continue;
			}
			$hits = array_merge( $hits, ekwa_qa_snapshot_phones_in_text( wp_strip_all_tags( $attrs[ $key ] ), 'attribute:' . $key, $name, $ctx ) );
		}
	} );
	return $hits;
}

/**
 * Phone numbers in plain text.
 *
 * @param string $text
 * @param string $field
 * @param string $block
 * @param array  $ctx
 * @return array
 */
function ekwa_qa_snapshot_phones_in_text( $text, $field, $block, $ctx ) {
	$hits = array();
	$text = (string) $text;
	if ( '' === $ctx['pattern'] || '' === $text || ! preg_match_all( $ctx['pattern'], $text, $m, PREG_OFFSET_CAPTURE ) ) {
		return $hits;
	}
	foreach ( $m[0] as $match ) {
		$hits[] = ekwa_qa_snapshot_phone_hit( $field, $block, trim( $match[0] ), ekwa_qa_snapshot_snippet( $text, $match[1], strlen( $match[0] ) ), $ctx );
	}
	return $hits;
}

/**
 * One typed number. `configured`: it is a number saved in Ekwa Settings →
 * Locations, and `token` is the [ekwa_phone] tag that prints it.
 *
 * @param string $field
 * @param string $block
 * @param string $number
 * @param string $snippet
 * @param array  $ctx
 * @return array
 */
function ekwa_qa_snapshot_phone_hit( $field, $block, $number, $snippet, $ctx ) {
	$digits = function_exists( 'ekwa_phone_normalize_digits' ) ? ekwa_phone_normalize_digits( $number ) : (string) preg_replace( '/\D+/', '', $number );
	$token  = isset( $ctx['map'][ $digits ] ) ? (string) $ctx['map'][ $digits ] : '';
	return array(
		'field'      => (string) $field,
		'block'      => (string) $block,
		'number'     => (string) $number,
		'configured' => '' !== $token,
		'token'      => $token,
		'snippet'    => (string) $snippet,
	);
}

/**
 * The text around a match.
 *
 * @param string $text
 * @param int    $offset Byte offset.
 * @param int    $length Bytes.
 * @param int    $pad    Bytes either side.
 * @return string
 */
function ekwa_qa_snapshot_snippet( $text, $offset, $length, $pad = 40 ) {
	$size = strlen( $text );
	$from = max( 0, $offset - $pad );
	$to   = min( $size, $offset + $length + $pad );
	$cut  = function_exists( 'mb_strcut' ) ? mb_strcut( $text, $from, $to - $from, 'UTF-8' ) : substr( $text, $from, $to - $from );
	$flat = preg_replace( '/\s+/u', ' ', (string) $cut );
	$cut  = trim( null === $flat ? (string) $cut : $flat );
	return ( $from > 0 ? '…' : '' ) . $cut . ( $to < $size ? '…' : '' );
}

/**
 * Shorten text to $max characters.
 *
 * @param string $text
 * @param int    $max
 * @return string
 */
function ekwa_qa_snapshot_clip( $text, $max ) {
	if ( function_exists( 'ekwa_site_audit_clip' ) ) {
		return ekwa_site_audit_clip( $text, $max );
	}
	$text = trim( (string) $text );
	return strlen( $text ) > $max ? substr( $text, 0, $max - 1 ) . '…' : $text;
}

/**
 * [ekwa_phone] tokens in a template or template part that print literally.
 *
 * WordPress runs shortcodes over a part's raw markup before rendering its
 * blocks, so a token in a block's saved HTML works — but not one inside a
 * block's attributes (the comment delimiter is skipped) or inside a synced
 * pattern (rendered later, without shortcodes), unless the block itself runs
 * them. Each candidate block is rendered alone to see which it is.
 *
 * @param array $blocks
 * @return array
 */
function ekwa_qa_snapshot_literal_tokens( $blocks ) {
	$hits = array();
	ekwa_qa_snapshot_walk( $blocks, function ( $block ) use ( &$hits ) {
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$where = '';
		if ( '' !== $name && $attrs && false !== stripos( (string) wp_json_encode( $attrs ), '[ekwa_phone' ) ) {
			$where = 'block attribute';
		} elseif ( 'core/block' === $name && ! empty( $attrs['ref'] ) ) {
			$pattern = get_post( (int) $attrs['ref'] );
			if ( $pattern && false !== stripos( (string) $pattern->post_content, '[ekwa_phone' ) ) {
				$where = 'synced pattern #' . (int) $attrs['ref'];
			}
		}
		if ( '' === $where ) {
			return;
		}
		$html = (string) render_block( $block );
		if ( ! preg_match_all( '/\[ekwa_phone\b[^\]]*\]/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
			return;
		}
		foreach ( $m[0] as $match ) {
			$hits[] = array(
				'block'   => $name,
				'where'   => $where,
				'token'   => $match[0],
				'snippet' => ekwa_qa_snapshot_clip( wp_strip_all_tags( ekwa_qa_snapshot_snippet( $html, $match[1], strlen( $match[0] ), 120 ) ), 160 ),
			);
		}
	} );
	return $hits;
}

/**
 * Forms, videos, the policy-pages and sitemap blocks in some content, plus
 * the synced patterns it uses (merged in later).
 *
 * @param string $content
 * @param array  $blocks
 * @return array
 */
function ekwa_qa_snapshot_features( $content, $blocks ) {
	$f = ekwa_qa_snapshot_empty_features();
	if ( preg_match( '/wufoo\.com/i', $content ) ) {
		$f['form'][] = 'wufoo';
	}
	if ( preg_match( '/<form\b|\\\\u003cform\b/i', $content ) ) {
		$f['form'][] = 'html-form';
	}
	if ( preg_match_all( '/\[(gravityforms?|contact-form-7|wpforms|formidable|ninja_forms?|fluentform|caldera_form)\b/i', $content, $m ) ) {
		foreach ( array_unique( array_map( 'strtolower', $m[1] ) ) as $tag ) {
			$f['form'][] = 'shortcode:' . $tag;
		}
	}
	ekwa_qa_snapshot_walk( $blocks, function ( $block ) use ( &$f ) {
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		if ( '' === $name ) {
			return;
		}
		if ( 'core/block' === $name && ! empty( $attrs['ref'] ) ) {
			$f['refs'][] = (int) $attrs['ref'];
			return;
		}
		if ( 'core/freeform' !== $name && preg_match( '#(?:^|[/-])forms?(?:$|[/-])#', $name ) ) {
			$f['form'][] = 'block:' . $name;
		}
		$video = ekwa_qa_snapshot_video( $name, $attrs );
		if ( $video ) {
			$f['videos'][] = $video;
		}
		if ( 'ekwa/policy-pages' === $name ) {
			$f['policy_block'] = true;
			$policy            = trim( (string) ( $attrs['policyPageId'] ?? '' ) );
			if ( '' !== $policy ) {
				$f['policy_ids'][] = $policy;
			}
		}
		if ( 'ekwa/sitemap' === $name ) {
			$f['sitemap'] = true;
		}
	} );
	$f['form'] = array_values( array_unique( $f['form'] ) );
	return $f;
}

/**
 * @return array
 */
function ekwa_qa_snapshot_empty_features() {
	return array(
		'form'         => array(),
		'videos'       => array(),
		'policy_block' => false,
		'policy_ids'   => array(),
		'sitemap'      => false,
		'refs'         => array(),
	);
}

/**
 * A video block and its transcript. transcript_on: the visitor can open it —
 * YouTube/Vimeo blocks need showTranscript; ekwa/video shows any transcript it
 * has (no switch); null where the block has no transcript at all.
 *
 * @param string $name
 * @param array  $attrs
 * @return array|null
 */
function ekwa_qa_snapshot_video( $name, $attrs ) {
	$filled = '' !== trim( (string) ( $attrs['transcript'] ?? '' ) );
	switch ( $name ) {
		case 'ekwa/youtube-video':
		case 'ekwa/vimeo-video':
			return array( 'block' => $name, 'video' => (string) ( $attrs['videoUrl'] ?? '' ), 'transcript_filled' => $filled, 'transcript_on' => $filled && ! empty( $attrs['showTranscript'] ) );
		case 'ekwa/video':
			return array( 'block' => $name, 'video' => (string) ( $attrs['src'] ?? '' ), 'transcript_filled' => $filled, 'transcript_on' => $filled );
		case 'ekwa/hero-video':
			return array( 'block' => $name, 'video' => (string) ( $attrs['videoUrl'] ?? '' ), 'transcript_filled' => null, 'transcript_on' => null );
		case 'core/video':
			return array( 'block' => $name, 'video' => '', 'transcript_filled' => null, 'transcript_on' => null );
		case 'core/embed':
			$provider = (string) ( $attrs['providerNameSlug'] ?? '' );
			if ( 'video' === ( $attrs['type'] ?? '' ) || in_array( $provider, array( 'youtube', 'vimeo', 'wistia-inc', 'videopress', 'dailymotion' ), true ) ) {
				return array( 'block' => $name, 'video' => (string) ( $attrs['url'] ?? '' ), 'transcript_filled' => null, 'transcript_on' => null );
			}
	}
	return null;
}

/**
 * Add what the synced patterns a page uses contain.
 *
 * @param array $f        A page's features.
 * @param array $all      id => features (pages and patterns).
 * @param array $seen
 * @param int   $depth
 * @return array
 */
function ekwa_qa_snapshot_merge_refs( $f, $all, $seen = array(), $depth = 0 ) {
	foreach ( array_unique( array_map( 'intval', $f['refs'] ) ) as $ref ) {
		if ( isset( $seen[ $ref ] ) || $depth > 5 || ! isset( $all[ $ref ] ) ) {
			continue;
		}
		$seen[ $ref ] = true;
		$sub          = ekwa_qa_snapshot_merge_refs( $all[ $ref ], $all, $seen, $depth + 1 );
		foreach ( $sub['form'] as $via ) {
			$f['form'][] = $via . ' (synced pattern #' . $ref . ')';
		}
		foreach ( $sub['videos'] as $video ) {
			$video['pattern'] = isset( $video['pattern'] ) ? $video['pattern'] : $ref;
			$f['videos'][]    = $video;
		}
		$f['policy_block'] = $f['policy_block'] || $sub['policy_block'];
		$f['policy_ids']   = array_merge( $f['policy_ids'], $sub['policy_ids'] );
		$f['sitemap']      = $f['sitemap'] || $sub['sitemap'];
	}
	$f['form']       = array_values( array_unique( $f['form'] ) );
	$f['policy_ids'] = array_values( array_unique( $f['policy_ids'] ) );
	return $f;
}

/**
 * Site schema options that point at a page: page id => roles.
 * (The theme has no per-page schema settings; its Organization / LocalBusiness
 * JSON-LD is site-wide and these are the pages it links to.)
 *
 * @return array<int,string[]>
 */
function ekwa_qa_snapshot_schema_roles() {
	$roles = array();
	$add   = function ( $id, $role ) use ( &$roles ) {
		if ( $id > 0 ) {
			$roles[ $id ][] = $role;
		}
	};
	// The @id pages count only when no @id is typed in (ekwa_schema_resolve_id()).
	if ( '' === trim( (string) get_option( 'ekwa_schema_id', '' ) ) ) {
		$add( (int) get_option( 'ekwa_schema_id_page', 0 ), 'organization_id' );
	}
	if ( '' === trim( (string) get_option( 'ekwa_founder_id', '' ) ) ) {
		$add( (int) get_option( 'ekwa_founder_id_page', 0 ), 'founder_id' );
	}
	$add( (int) get_option( 'ekwa_founder_page', 0 ), 'founder_page' );
	$add( (int) get_option( 'ekwa_author_page', 0 ), 'author_url' );
	return $roles;
}

/**
 * Whether a page looks like a 410 Gone page (slug matches /(^|-)410(-|$)/ or
 * title contains the word 410). Kept separate from ekwa_site_audit_page_kind()
 * so PageSpeed exclusions stay unchanged.
 *
 * @param string $slug
 * @param string $title
 * @return bool
 */
function ekwa_qa_snapshot_is_gone_page( $slug, $title ) {
	$slug  = strtolower( rawurldecode( (string) $slug ) );
	$title = (string) $title;
	if ( '' !== $slug && 1 === preg_match( '/(^|-)410(-|$)/', $slug ) ) {
		return true;
	}
	if ( '' !== $title && 1 === preg_match( '/\b410\b/', $title ) ) {
		return true;
	}
	return false;
}

/**
 * The pages section.
 *
 * @param array $pages    id => title, edit, state (from the pass).
 * @param array $features id => features.
 * @return array
 */
function ekwa_qa_snapshot_pages( $pages, $features ) {
	$ids = array_keys( $pages );
	if ( $ids ) {
		_prime_post_caches( $ids, false, false );
	}
	$yoast       = ekwa_qa_snapshot_yoast_active();
	$keys        = array( '_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_schema_page_type', '_yoast_wpseo_schema_article_type' );
	$meta        = function_exists( 'ekwa_site_audit_meta_map' ) ? ekwa_site_audit_meta_map( $ids, $keys ) : array();
	$blog_public = (bool) (int) get_option( 'blog_public', 1 );
	$front       = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
	$roles       = ekwa_qa_snapshot_schema_roles();
	$org_schema  = false !== has_action( 'wp_head', 'ekwa_render_schema' );

	$out = array();
	foreach ( $pages as $id => $info ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$type    = (string) $post->post_type;
		$m       = isset( $meta[ $id ] ) ? $meta[ $id ] : array();
		$noindex = (string) ( $m['_yoast_wpseo_meta-robots-noindex'] ?? '' );
		$hidden  = $yoast && function_exists( 'ekwa_site_audit_noindex_effective' ) && ekwa_site_audit_noindex_effective( $noindex, $type );
		$state   = is_array( $info['state'] ) ? $info['state'] : array();
		$soon    = ! empty( $state['soon'] );
		$empty   = ! empty( $state['empty'] );
		$f       = ekwa_qa_snapshot_merge_refs( isset( $features[ $id ] ) ? $features[ $id ] : ekwa_qa_snapshot_empty_features(), $features );

		$schema = null;
		if ( $yoast ) {
			$page_type    = (string) ( $m['_yoast_wpseo_schema_page_type'] ?? '' );
			$article_type = (string) ( $m['_yoast_wpseo_schema_article_type'] ?? '' );
			$schema       = array(
				'page_type'    => array(
					'stored'    => $page_type,
					'effective' => '' !== $page_type ? $page_type : (string) ekwa_qa_snapshot_yoast_get( 'schema-page-type-' . $type, 'WebPage' ),
				),
				'article_type' => array(
					'stored'    => $article_type,
					'effective' => '' !== $article_type ? $article_type : (string) ekwa_qa_snapshot_yoast_get( 'schema-article-type-' . $type, 'post' === $type ? 'Article' : 'None' ),
				),
			);
		}

		$template = get_page_template_slug( $post );
		$out[]    = array(
			'id'              => (int) $id,
			'type'            => $type,
			'custom_type'     => ! in_array( $type, array( 'page', 'post' ), true ),
			'slug'            => (string) $post->post_name,
			'title'           => (string) $info['title'],
			'url'             => (string) get_permalink( $post ),
			'parent'          => (int) $post->post_parent,
			'menu_order'      => (int) $post->menu_order,
			'template'        => is_string( $template ) ? $template : '',
			'front_page'      => $id === $front,
			'kind'            => function_exists( 'ekwa_site_audit_page_kind' ) ? ekwa_site_audit_page_kind( $post ) : '',
			'gone_page'       => ekwa_qa_snapshot_is_gone_page( (string) $post->post_name, (string) $info['title'] ),
			'content'         => array(
				'state'       => $soon ? 'coming_soon' : ( $empty ? 'empty' : 'ok' ),
				'words'       => (int) ( $state['words'] ?? 0 ),
				'empty'       => $empty,
				'coming_soon' => $soon,
			),
			'noindex'         => $noindex,
			'shown_in_search' => $blog_public && ! $hidden,
			'schema'          => $schema,
			'ekwa_schema'     => array(
				'organization' => $org_schema,
				'roles'        => isset( $roles[ $id ] ) ? $roles[ $id ] : array(),
			),
			'form'            => array(
				'found' => (bool) $f['form'],
				'via'   => $f['form'],
			),
			'videos'          => $f['videos'],
			'policy_pages'    => array(
				'found'      => (bool) $f['policy_block'],
				'policy_ids' => $f['policy_ids'],
			),
			'sitemap_block'   => (bool) $f['sitemap'],
			'edit'            => (string) $info['edit'],
		);
	}
	return $out;
}

// ═══════════════════════════════════════════════════════════════════════════════
// TEMPLATE PARTS: which menus and phone fields they use
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Menu sources, phone sources and the dock in one template part.
 *
 * @param array  $blocks
 * @param string $content
 * @return array{menus:array,phones:array,dock:bool}
 */
function ekwa_qa_snapshot_part_uses( $blocks, $content ) {
	$uses = array( 'menus' => array(), 'phones' => array(), 'dock' => false );
	ekwa_qa_snapshot_walk( $blocks, function ( $block ) use ( &$uses ) {
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		switch ( $name ) {
			case 'ekwa/header-menu':
				$uses['menus'][] = array( 'block' => $name, 'source' => 'location', 'location' => 'main_menu' );
				break;
			case 'ekwa/hamburger-menu':
				$uses['menus'][] = array( 'block' => $name, 'source' => 'location', 'location' => 'mobile' );
				break;
			case 'ekwa/mobile-dock':
				$uses['dock']    = true;
				$uses['menus'][] = array( 'block' => $name, 'source' => 'location', 'location' => 'mobile_services' );
				break;
			case 'core/navigation':
				$uses['menus'][] = ekwa_qa_snapshot_navigation_source( $block );
				break;
			case 'ekwa/phone':
				$uses['phones'][] = array(
					'how'      => 'ekwa/phone block',
					'type'     => 'existing' === ( $attrs['type'] ?? 'new' ) ? 'existing' : 'new',
					'location' => max( 1, (int) ( $attrs['location'] ?? 1 ) ),
				);
				break;
			case 'ekwa/phone-dropdown':
				$uses['phones'][] = array( 'how' => 'ekwa/phone-dropdown block', 'type' => 'all', 'location' => 0 );
				break;
		}
	} );
	if ( preg_match_all( '/\[ekwa_phone(\s[^\]]*)?\]/i', (string) $content, $m ) ) {
		foreach ( $m[1] as $raw ) {
			$atts             = shortcode_parse_atts( trim( (string) $raw ) );
			$atts             = is_array( $atts ) ? $atts : array();
			$uses['phones'][] = array(
				'how'      => '[ekwa_phone] token',
				'type'     => 'existing' === ( $atts['type'] ?? 'new' ) ? 'existing' : 'new',
				'location' => max( 1, (int) ( $atts['location'] ?? 1 ) ),
			);
		}
	}
	return $uses;
}

/**
 * A core/navigation block's menu: a saved wp_navigation menu (ref), its own
 * inner blocks, or WordPress's fallback when it has neither.
 *
 * @param array $block
 * @return array
 */
function ekwa_qa_snapshot_navigation_source( $block ) {
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$ref   = (int) ( $attrs['ref'] ?? 0 );
	if ( $ref ) {
		$nav = get_post( $ref );
		$ok  = $nav && 'wp_navigation' === $nav->post_type;
		return array(
			'block'     => 'core/navigation',
			'source'    => 'navigation',
			'ref'       => $ref,
			'menu_name' => $ok ? (string) $nav->post_title : '',
			'missing'   => ! $ok,
			'items'     => $ok ? ekwa_qa_snapshot_nav_blocks_tree( parse_blocks( (string) $nav->post_content ) ) : array(),
		);
	}
	$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
	return array(
		'block'     => 'core/navigation',
		'source'    => $inner ? 'inline' : 'fallback',
		'ref'       => 0,
		'menu_name' => '',
		'missing'   => false,
		'items'     => ekwa_qa_snapshot_nav_blocks_tree( $inner ),
	);
}

/**
 * Navigation blocks → {label, url, type, object, object_id, children}.
 *
 * @param array $blocks
 * @param int   $depth
 * @return array
 */
function ekwa_qa_snapshot_nav_blocks_tree( $blocks, $depth = 0 ) {
	$items = array();
	if ( $depth > 10 || ! is_array( $blocks ) ) {
		return $items;
	}
	foreach ( $blocks as $block ) {
		$name  = (string) ( $block['blockName'] ?? '' );
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$inner = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
		if ( 'core/navigation-link' === $name || 'core/navigation-submenu' === $name ) {
			$kind    = (string) ( $attrs['kind'] ?? 'custom' );
			$items[] = array(
				'label'     => html_entity_decode( wp_strip_all_tags( (string) ( $attrs['label'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ),
				'url'       => (string) ( $attrs['url'] ?? '' ),
				'type'      => 'post-type' === $kind ? 'post_type' : $kind,
				'object'    => (string) ( $attrs['type'] ?? '' ),
				'object_id' => (int) ( $attrs['id'] ?? 0 ),
				'children'  => ekwa_qa_snapshot_nav_blocks_tree( $inner, $depth + 1 ),
			);
		} elseif ( 'core/home-link' === $name ) {
			$items[] = array( 'label' => (string) ( $attrs['label'] ?? 'Home' ), 'url' => home_url( '/' ), 'type' => 'home', 'object' => '', 'object_id' => 0, 'children' => array() );
		} elseif ( 'core/page-list' === $name ) {
			$items[] = array( 'label' => '(all published pages)', 'url' => '', 'type' => 'page-list', 'object' => 'page', 'object_id' => (int) ( $attrs['parentPageID'] ?? 0 ), 'children' => array() );
		} elseif ( $inner ) {
			$items = array_merge( $items, ekwa_qa_snapshot_nav_blocks_tree( $inner, $depth + 1 ) );
		}
	}
	return $items;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 5. MENUS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Classic menu locations and the menus the template parts actually use.
 *
 * @param array $parts From the pass.
 * @return array
 */
function ekwa_qa_snapshot_menus( $parts ) {
	$assigned  = get_nav_menu_locations();
	$locations = array();
	foreach ( get_registered_nav_menus() as $location => $label ) {
		$menu_id     = (int) ( $assigned[ $location ] ?? 0 );
		$menu        = $menu_id ? wp_get_nav_menu_object( $menu_id ) : false;
		$locations[] = array(
			'location'  => (string) $location,
			'label'     => (string) $label,
			'menu_id'   => $menu ? (int) $menu->term_id : 0,
			'menu_name' => $menu ? (string) $menu->name : '',
			'items'     => $menu ? ekwa_qa_snapshot_menu_tree( (int) $menu->term_id ) : array(),
		);
	}

	$menus = array();
	foreach ( (array) wp_get_nav_menus() as $menu ) {
		if ( ! is_object( $menu ) ) {
			continue;
		}
		$menus[] = array(
			'id'        => (int) $menu->term_id,
			'name'      => (string) $menu->name,
			'items'     => (int) $menu->count,
			'locations' => array_values( array_map( 'strval', array_keys( $assigned, (int) $menu->term_id ) ) ),
		);
	}

	$used = array();
	foreach ( (array) $parts as $part ) {
		if ( empty( $part['menus'] ) ) {
			continue;
		}
		$used[] = array(
			'part'   => (string) $part['slug'],
			'title'  => (string) $part['title'],
			'source' => (string) $part['source'],
			'menus'  => $part['menus'],
		);
	}

	return array(
		'locations'      => $locations,
		'menus'          => $menus,
		'template_parts' => $used,
	);
}

/**
 * A classic menu as a tree.
 *
 * @param int $menu_id
 * @return array
 */
function ekwa_qa_snapshot_menu_tree( $menu_id ) {
	$items = wp_get_nav_menu_items( $menu_id, array( 'update_post_term_cache' => false ) );
	if ( ! is_array( $items ) ) {
		return array();
	}
	$ids       = array();
	$by_parent = array();
	foreach ( $items as $item ) {
		$ids[ (int) $item->ID ] = true;
	}
	foreach ( $items as $item ) {
		$parent = (int) $item->menu_item_parent;
		// An item whose parent is gone is shown at the top, as WordPress does.
		$by_parent[ isset( $ids[ $parent ] ) ? $parent : 0 ][] = $item;
	}
	return ekwa_qa_snapshot_menu_branch( $by_parent, 0, 0 );
}

/**
 * @param array $by_parent
 * @param int   $parent
 * @param int   $depth
 * @return array
 */
function ekwa_qa_snapshot_menu_branch( $by_parent, $parent, $depth ) {
	$out = array();
	foreach ( isset( $by_parent[ $parent ] ) ? $by_parent[ $parent ] : array() as $item ) {
		$out[] = array(
			'label'     => html_entity_decode( wp_strip_all_tags( (string) $item->title ), ENT_QUOTES, 'UTF-8' ),
			'url'       => (string) $item->url,
			'type'      => (string) $item->type,
			'object'    => (string) $item->object,
			'object_id' => (int) $item->object_id,
			'invalid'   => ! empty( $item->_invalid ),
			'children'  => $depth < 10 ? ekwa_qa_snapshot_menu_branch( $by_parent, (int) $item->ID, $depth + 1 ) : array(),
		);
	}
	return $out;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 6. LOCATIONS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * ekwa_locations and ekwa_social as stored, and which phone field the dock and
 * the template parts print.
 *
 * @param array $parts From the pass.
 * @return array
 */
function ekwa_qa_snapshot_locations( $parts ) {
	$stored  = get_option( 'ekwa_locations', array() );
	$stored  = is_array( $stored ) ? $stored : array();
	$adsense = (string) get_option( 'ekwa_adsense_number', '' );
	$known   = array( 'phone_new', 'phone_existing', 'direction', 'street', 'street_address', 'city', 'state', 'zip', 'latitude', 'longitude', 'working_hours', 'name' );

	$rows = array();
	$n    = 0;
	foreach ( $stored as $loc ) {
		++$n;
		if ( ! is_array( $loc ) ) {
			$rows[] = array( 'index' => $n, 'invalid' => true );
			continue;
		}
		$street = ! empty( $loc['street'] ) ? (string) $loc['street'] : (string) ( $loc['street_address'] ?? '' );
		$rows[] = array(
			'index'      => $n,
			'name'       => (string) ( $loc['name'] ?? '' ),
			'phones'     => array(
				array( 'type' => 'new', 'label' => 'New patients', 'field' => 'phone_new', 'number' => (string) ( $loc['phone_new'] ?? '' ) ),
				array( 'type' => 'existing', 'label' => 'Existing patients', 'field' => 'phone_existing', 'number' => (string) ( $loc['phone_existing'] ?? '' ) ),
			),
			'address'    => $street,
			'city'       => (string) ( $loc['city'] ?? '' ),
			'state'      => (string) ( $loc['state'] ?? '' ),
			'zip'        => (string) ( $loc['zip'] ?? '' ),
			'map_link'   => (string) ( $loc['direction'] ?? '' ),
			'latitude'   => (string) ( $loc['latitude'] ?? '' ),
			'longitude'  => (string) ( $loc['longitude'] ?? '' ),
			'hours'      => isset( $loc['working_hours'] ) && is_array( $loc['working_hours'] ) ? array_values( $loc['working_hours'] ) : array(),
			'other_keys' => array_values( array_map( 'strval', array_diff( array_keys( $loc ), $known ) ) ),
		);
	}

	$social = array();
	$saved  = get_option( 'ekwa_social', array() );
	foreach ( is_array( $saved ) ? $saved : array() as $row ) {
		if ( is_array( $row ) ) {
			$social[] = array(
				'name' => (string) ( $row['name'] ?? '' ),
				'link' => (string) ( $row['link'] ?? '' ),
				'icon' => (string) ( $row['icon'] ?? '' ),
			);
		}
	}

	// Template parts: [ekwa_phone] tokens, ekwa/phone and phone-dropdown blocks.
	$values = array_values( $stored );
	$used   = array();
	$dock   = array();
	foreach ( (array) $parts as $part ) {
		if ( ! empty( $part['dock'] ) ) {
			$dock[] = (string) $part['slug'];
		}
		foreach ( (array) ( $part['phones'] ?? array() ) as $phone ) {
			$entry = array(
				'part'        => (string) $part['slug'],
				'part_source' => (string) $part['source'],
				'how'         => (string) $phone['how'],
				'type'        => (string) $phone['type'],
				'location'    => (int) $phone['location'],
			);
			if ( 'all' === $phone['type'] ) {
				$entry['field']       = 'phone_new + phone_existing of every location';
				$entry['number']      = '';
				$entry['ad_visitors'] = 'ekwa_adsense_number';
			} else {
				$field                = 'existing' === $phone['type'] ? 'phone_existing' : 'phone_new';
				$loc                  = isset( $values[ $phone['location'] - 1 ] ) && is_array( $values[ $phone['location'] - 1 ] ) ? $values[ $phone['location'] - 1 ] : array();
				$entry['field']       = $field;
				$entry['number']      = (string) ( $loc[ $field ] ?? '' );
				$entry['ad_visitors'] = 'existing' === $phone['type'] ? 'hidden' : 'ekwa_adsense_number';
			}
			$used[] = $entry;
		}
	}

	return array(
		'stored'        => $rows,
		'call_tracking' => array( 'type' => 'call_tracking', 'label' => 'Call tracking (ad visitors)', 'field' => 'ekwa_adsense_number', 'number' => $adsense ),
		'social'        => $social,
		'used_by'       => array(
			'template_parts' => $used,
			'dock'           => ekwa_qa_snapshot_dock_phone( $stored, $adsense, $dock ),
		),
	);
}

/**
 * Which number the mobile dock's Call button uses — the same rules as
 * ekwa_render_mobile_dock_block().
 *
 * @param array    $locations ekwa_locations.
 * @param string   $adsense
 * @param string[] $parts     Parts that hold the dock.
 * @return array
 */
function ekwa_qa_snapshot_dock_phone( $locations, $adsense, $parts ) {
	$fields = array();
	$total  = 0;
	$both   = false;
	$single = null;
	$count  = 0;
	foreach ( $locations as $loc ) {
		++$count;
		$loc = is_array( $loc ) ? $loc : array();
		$pn  = ! empty( $loc['phone_new'] );
		$pe  = ! empty( $loc['phone_existing'] );
		if ( $pn ) {
			++$total;
			$fields[] = 'locations[' . $count . '].phone_new';
		}
		if ( $pe ) {
			++$total;
			$fields[] = 'locations[' . $count . '].phone_existing';
		}
		$both = $both || ( $pn && $pe );
		if ( null === $single && ( $pe || $pn ) ) {
			$single = 'locations[' . $count . '].' . ( $pe ? 'phone_existing' : 'phone_new' );
		}
	}
	// Since 3.5.25 a Call popup with no number in it is left out, unless a
	// site switched that off.
	if ( ( $count > 1 || ( 1 === $count && $both ) ) && ( $fields || ! apply_filters( 'ekwa_mobile_dock_hide_unavailable', true ) ) ) {
		$mode  = 'popup';
		$field = null;
	} elseif ( 1 === $total ) {
		$mode  = 'single';
		$field = $single;
	} else {
		$mode   = 'none';
		$field  = null;
		$fields = array();
	}
	return array(
		'in_parts'    => array_values( array_unique( $parts ) ),
		'mode'        => $mode,
		'field'       => $field,
		'fields'      => 'popup' === $mode ? $fields : ( $field ? array( $field ) : array() ),
		'ad_visitors' => '' !== trim( $adsense ) ? 'ekwa_adsense_number' : null,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 7. PHONE NUMBERS TYPED AS TEXT
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Typed numbers from the pass, plus Yoast titles / descriptions (per page and
 * the Search Appearance templates) and classic menus.
 *
 * @param array $scan
 * @return array
 */
function ekwa_qa_snapshot_phones( $scan ) {
	$typed = $scan['phones'];
	$ctx   = array(
		'pattern' => function_exists( 'ekwa_phone_pattern' ) ? ekwa_phone_pattern() : '',
		'map'     => function_exists( 'ekwa_phone_token_map' ) ? ekwa_phone_token_map() : array(),
	);

	if ( '' !== $ctx['pattern'] && ekwa_qa_snapshot_yoast_active() ) {
		$ids  = array_keys( $scan['places'] );
		$meta = function_exists( 'ekwa_site_audit_meta_map' ) ? ekwa_site_audit_meta_map( $ids, array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc' ) ) : array();
		foreach ( $meta as $id => $fields ) {
			foreach ( array( '_yoast_wpseo_title' => 'yoast_title', '_yoast_wpseo_metadesc' => 'yoast_description' ) as $key => $field ) {
				if ( empty( $fields[ $key ] ) || ! isset( $scan['places'][ $id ] ) ) {
					continue;
				}
				foreach ( ekwa_qa_snapshot_phones_in_text( (string) $fields[ $key ], $field, '', $ctx ) as $hit ) {
					$typed[] = array_merge( $scan['places'][ $id ], $hit );
				}
			}
		}

		$settings = array( 'title-home-wpseo', 'metadesc-home-wpseo' );
		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
			$settings[] = 'title-' . $type;
			$settings[] = 'metadesc-' . $type;
		}
		foreach ( get_taxonomies( array( 'public' => true ), 'names' ) as $tax ) {
			$settings[] = 'title-tax-' . $tax;
			$settings[] = 'metadesc-tax-' . $tax;
		}
		$place = array(
			'place'  => 'Yoast SEO settings',
			'key'    => 'yoast:settings',
			'type'   => '',
			'id'     => 0,
			'status' => '',
			'edit'   => admin_url( 'admin.php?page=wpseo_page_settings' ),
		);
		foreach ( $settings as $key ) {
			$value = ekwa_qa_snapshot_yoast_get( $key, '' );
			if ( is_string( $value ) && '' !== $value ) {
				foreach ( ekwa_qa_snapshot_phones_in_text( $value, 'yoast_setting:' . $key, '', $ctx ) as $hit ) {
					$typed[] = array_merge( $place, $hit );
				}
			}
		}
	}

	if ( '' !== $ctx['pattern'] ) {
		foreach ( (array) wp_get_nav_menus() as $menu ) {
			if ( ! is_object( $menu ) ) {
				continue;
			}
			$items = wp_get_nav_menu_items( (int) $menu->term_id, array( 'update_post_term_cache' => false ) );
			$place = array(
				'place'  => 'Menu “' . $menu->name . '”',
				'key'    => 'menu:' . (int) $menu->term_id,
				'type'   => 'nav_menu',
				'id'     => (int) $menu->term_id,
				'status' => '',
				'edit'   => admin_url( 'nav-menus.php?action=edit&menu=' . (int) $menu->term_id ),
			);
			foreach ( is_array( $items ) ? $items : array() as $item ) {
				$title = html_entity_decode( wp_strip_all_tags( (string) $item->title ), ENT_QUOTES, 'UTF-8' );
				foreach ( ekwa_qa_snapshot_phones_in_text( $title, 'menu_item_title', '', $ctx ) as $hit ) {
					$typed[] = array_merge( $place, $hit );
				}
				$url = (string) $item->url;
				if ( preg_match( '/^\s*tel:/i', $url ) ) {
					$number  = trim( rawurldecode( (string) preg_replace( '/^\s*tel:/i', '', $url ) ) );
					$typed[] = array_merge( $place, ekwa_qa_snapshot_phone_hit( 'menu_item_url', '', $number, 'tel:' . $number . ' — “' . ekwa_qa_snapshot_clip( $title, 80 ) . '”', $ctx ) );
				}
			}
		}
	}

	return array(
		'typed'          => $typed,
		'literal_tokens' => $scan['literal_tokens'],
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 8. COOKIE BANNER
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * The banner as a visitor gets it (its markup rendered, filters applied).
 *
 * @return array
 */
function ekwa_qa_snapshot_cookie_banner() {
	$out = array(
		'enabled' => false,
		'link'    => array( 'url' => '', 'page_id' => 0, 'page_status' => '' ),
		'links'   => array(),
		'text'    => '',
		'button'  => '',
	);
	if ( ! function_exists( 'ekwa_cookie_banner_output' ) || false === has_action( 'wp_footer', 'ekwa_cookie_banner_output' ) ) {
		return $out;
	}
	$level = ob_get_level();
	ob_start();
	try {
		ekwa_cookie_banner_output();
	} finally {
		$html = '';
		while ( ob_get_level() > $level ) {
			$html = (string) ob_get_clean() . $html;
		}
	}
	if ( false === strpos( $html, 'ekwa-cookie-banner' ) ) {
		return $out;
	}
	$out['enabled'] = true;
	if ( preg_match( '#<p class="ekwa-cookie-banner__msg">(.*?)</p>#s', $html, $m ) ) {
		$out['text'] = function_exists( 'ekwa_site_audit_html_text' ) ? ekwa_site_audit_html_text( $m[1] ) : trim( wp_strip_all_tags( $m[1] ) );
		if ( preg_match_all( '#<a\b[^>]*?\bhref\s*=\s*(["\'])(.*?)\1#is', $m[1], $links ) ) {
			foreach ( $links[2] as $href ) {
				$href           = html_entity_decode( $href, ENT_QUOTES, 'UTF-8' );
				$id             = (int) url_to_postid( $href );
				$out['links'][] = array(
					'url'         => $href,
					'page_id'     => $id,
					'page_status' => $id ? (string) get_post_status( $id ) : '',
				);
			}
		}
		if ( $out['links'] ) {
			$out['link'] = $out['links'][0];
		}
	}
	if ( preg_match( '#class="ekwa-cookie-banner__btn"[^>]*>(.*?)</button>#s', $html, $m ) ) {
		$out['button'] = trim( wp_strip_all_tags( $m[1] ) );
	}
	return $out;
}

// ═══════════════════════════════════════════════════════════════════════════════
// 9. POLICIES
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Privacy / cookie / accessibility pages (and any other page with the
 * ekwa/policy-pages block), and the business details that block sends to
 * policies.ekwa.com (as ekwa_render_policy_pages_block() builds them).
 *
 * @param array $pages The pages section.
 * @return array
 */
function ekwa_qa_snapshot_policies( $pages ) {
	$locations = get_option( 'ekwa_locations', array() );
	$first     = is_array( $locations ) && isset( $locations[0] ) && is_array( $locations[0] ) ? $locations[0] : array();
	$sends     = array(
		'bussiness_name' => (string) get_option( 'ekwa_practice_name', '' ), // The upstream API's spelling.
		'phone'          => (string) ( $first['phone_new'] ?? '' ),
		'country'        => (string) get_option( 'ekwa_country', '' ),
		'domain'         => home_url(),
		'address'        => (string) ( $first['street'] ?? '' ),
		'city'           => (string) ( $first['city'] ?? '' ),
		'state'          => (string) ( $first['state'] ?? '' ),
		'zip'            => (string) ( $first['zip'] ?? '' ),
		'email'          => (string) get_option( 'ekwa_email', '' ),
	);
	$missing = array();
	foreach ( $sends as $key => $value ) {
		if ( '' === trim( $value ) ) {
			$missing[] = $key;
		}
	}
	$adsense = (string) get_option( 'ekwa_adsense_number', '' );

	$topics  = array( 'privacy', 'cookie', 'accessibility' );
	$privacy = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	$found   = array();
	$list    = array();
	foreach ( (array) $pages as $page ) {
		$topic = '';
		if ( $privacy && (int) $page['id'] === $privacy ) {
			$topic = 'privacy';
		} else {
			foreach ( $topics as $t ) {
				if ( false !== strpos( (string) $page['slug'], $t ) ) {
					$topic = $t;
					break;
				}
			}
		}
		if ( '' === $topic && empty( $page['policy_pages']['found'] ) ) {
			continue;
		}
		$topic           = '' === $topic ? 'other' : $topic;
		$found[ $topic ] = true;
		$list[]          = array(
			'topic'             => $topic,
			'id'                => (int) $page['id'],
			'slug'              => (string) $page['slug'],
			'title'             => (string) $page['title'],
			'url'               => (string) $page['url'],
			'kind'              => (string) $page['kind'],
			'uses_policy_block' => ! empty( $page['policy_pages']['found'] ),
			'policy_ids'        => (array) $page['policy_pages']['policy_ids'],
			'shown_in_search'   => (bool) $page['shown_in_search'],
		);
	}

	return array(
		'sends'                 => $sends,
		'phone_for_ad_visitors' => '' !== $adsense ? $adsense : $sends['phone'],
		'missing'               => $missing,
		'pages'                 => $list,
		'topics_without_page'   => array_values( array_diff( $topics, array_keys( $found ) ) ),
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 10. THE HOME PAGE'S <head>
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Render the home page's wp_head as a logged-out visitor gets it — main query,
 * block template, every wp_head callback — into a buffer (no HTTP), count its
 * <title>, meta description and canonical tags and name the callback that
 * printed each <title>. Everything it changes is put back.
 *
 * @return array
 */
function ekwa_qa_snapshot_head() {
	global $wp_filter, $wp_actions, $wp_current_filter;

	$result = array(
		'url'          => home_url( '/' ),
		'rendered'     => false,
		'counts'       => array( 'title' => 0, 'meta_description' => 0, 'canonical' => 0 ),
		'titles'       => array(),
		'descriptions' => array(),
		'canonicals'   => array(),
		'bytes'        => 0,
		'error'        => '',
	);

	$saved = array(
		'actions'  => $wp_actions,
		'depth'    => count( (array) $wp_current_filter ),
		'user'     => get_current_user_id(),
		'has_find' => array_key_exists( '_wp-find-template', $_GET ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'find'     => $_GET['_wp-find-template'] ?? null, // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
	);
	// Globals the render sets — the query, the template, the post data that
	// setup_postdata() fills (Yoast resets the query), the script and style
	// queues — put back as they were, an absent one removed again.
	$globals = array();
	foreach ( array( 'wp_query', 'wp_the_query', 'post', '_wp_current_template_id', '_wp_current_template_content', 'id', 'authordata', 'currentday', 'currentmonth', 'page', 'pages', 'multipage', 'more', 'numpages', 'wp_scripts', 'wp_styles', 'ekwa_yoast_printed_title' ) as $name ) {
		if ( ! array_key_exists( $name, $GLOBALS ) ) {
			$globals[ $name ] = null;
			continue;
		}
		$value = $GLOBALS[ $name ];
		if ( $value instanceof WP_Dependencies ) {
			// Registered items are objects: inline scripts added to them
			// during the render must not stay on this request's copies.
			$value = clone $value;
			foreach ( (array) $value->registered as $handle => $item ) {
				if ( is_object( $item ) ) {
					$value->registered[ $handle ] = clone $item;
				}
			}
		}
		$globals[ $name ] = array( $value );
	}
	// wp_head callbacks (the theme's single-title fix, the block template)
	// add and remove hooks: they work on copies that are dropped afterwards.
	$hooks = array();
	foreach ( array( 'wp_head', 'wpseo_head' ) as $name ) {
		$hooks[ $name ] = isset( $wp_filter[ $name ] ) ? $wp_filter[ $name ] : null;
		if ( $hooks[ $name ] instanceof WP_Hook ) {
			$wp_filter[ $name ] = clone $hooks[ $name ];
		}
	}

	$level  = ob_get_level();
	$pieces = array();
	try {
		unset( $_GET['_wp-find-template'], $GLOBALS['ekwa_yoast_printed_title'] );
		wp_set_current_user( 0 );

		// WP_Query never takes a REST request's main query for the home page,
		// so "/" is not left to its empty-query detection: a static front page
		// is asked for by id (what a front-end request for "/" ends up as), and
		// the latest-posts home is parsed before it becomes the main query.
		$query = new WP_Query();
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front', 0 ) : 0;
		if ( $front && get_post( $front ) ) {
			$GLOBALS['wp_the_query'] = $query;
			$GLOBALS['wp_query']     = $query;
			$query->query( array( 'page_id' => $front ) );
		} else {
			$query->query( array() );
			$GLOBALS['wp_the_query'] = $query;
			$GLOBALS['wp_query']     = $query;
		}
		$GLOBALS['post'] = $query->post ?? null;

		ekwa_qa_snapshot_locate_template();
		$pieces             = ekwa_qa_snapshot_run_wp_head();
		$result['rendered'] = true;
	} catch ( Throwable $e ) {
		$result['error'] = $e->getMessage();
	} finally {
		while ( ob_get_level() > $level && @ob_end_clean() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a buffer that cannot be removed ends the loop.
			continue;
		}
		while ( count( (array) $wp_current_filter ) > $saved['depth'] ) {
			array_pop( $wp_current_filter );
		}
		foreach ( $hooks as $name => $hook ) {
			if ( null === $hook ) {
				unset( $wp_filter[ $name ] );
			} else {
				$wp_filter[ $name ] = $hook;
			}
		}
		// The user first: wp_set_current_user() fires an action, whose count
		// is put back with the rest.
		wp_set_current_user( $saved['user'] );
		$wp_actions = $saved['actions'];
		foreach ( $globals as $name => $box ) {
			if ( null === $box ) {
				unset( $GLOBALS[ $name ] );
			} else {
				$GLOBALS[ $name ] = $box[0];
			}
		}
		if ( $saved['has_find'] ) {
			$_GET['_wp-find-template'] = $saved['find'];
		}
	}

	$all = '';
	foreach ( $pieces as $piece ) {
		$all  .= $piece['html'];
		$html  = ekwa_qa_snapshot_head_markup( $piece['html'] );
		if ( preg_match_all( '#<title\b[^>]*>(.*?)(?:</title\s*>|$)#is', $html, $m ) ) {
			foreach ( $m[1] as $text ) {
				$result['titles'][] = array(
					'text'     => ekwa_qa_snapshot_clip( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ), 200 ),
					'callback' => $piece['callback'],
					'priority' => $piece['priority'],
				);
			}
		}
		if ( preg_match_all( '#<meta\b[^>]*\bname\s*=\s*(["\']?)description\1[^>]*>#i', $html, $m ) ) {
			foreach ( $m[0] as $tag ) {
				$result['descriptions'][] = array(
					'content'  => ekwa_qa_snapshot_clip( html_entity_decode( ekwa_qa_snapshot_tag_attr( $tag, 'content' ), ENT_QUOTES, 'UTF-8' ), 300 ),
					'callback' => $piece['callback'],
				);
			}
		}
		if ( preg_match_all( '#<link\b[^>]*\brel\s*=\s*(["\']?)canonical\1[^>]*>#i', $html, $m ) ) {
			foreach ( $m[0] as $tag ) {
				$result['canonicals'][] = array(
					'href'     => html_entity_decode( ekwa_qa_snapshot_tag_attr( $tag, 'href' ), ENT_QUOTES, 'UTF-8' ),
					'callback' => $piece['callback'],
				);
			}
		}
	}
	$result['counts'] = array(
		'title'            => count( $result['titles'] ),
		'meta_description' => count( $result['descriptions'] ),
		'canonical'        => count( $result['canonicals'] ),
	);
	$result['bytes'] = strlen( $all );
	return $result;
}

/**
 * Head markup without the places a <title> or <meta> is not a document one:
 * comments, scripts, styles, SVG, noscript.
 *
 * @param string $html
 * @return string
 */
function ekwa_qa_snapshot_head_markup( $html ) {
	$html = (string) preg_replace( '/<!--.*?-->/s', '', (string) $html );
	return (string) preg_replace( '#<(script|style|svg|noscript|template)\b[^>]*>.*?</\1\s*>#is', '', $html );
}

/**
 * One attribute of an HTML tag ('' when absent).
 *
 * @param string $tag
 * @param string $name
 * @return string
 */
function ekwa_qa_snapshot_tag_attr( $tag, $name ) {
	if ( preg_match( '#\b' . preg_quote( $name, '#' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', (string) $tag, $m ) ) {
		return (string) ( isset( $m[3] ) ? $m[3] : ( isset( $m[2] ) && '' !== $m[2] ? $m[2] : $m[1] ) );
	}
	return '';
}

/**
 * Resolve the template for the current query as wp-includes/template-loader.php
 * does for a home page (front page, posts page, page, singular, index): in a
 * block theme that runs locate_block_template(), which sets the template
 * globals and hooks the block-template title and viewport tags into wp_head.
 * template_redirect is not fired (it may redirect and exit).
 *
 * @return string
 */
function ekwa_qa_snapshot_locate_template() {
	$template = '';
	if ( is_front_page() ) {
		$template = get_front_page_template();
	}
	if ( ! $template && is_home() ) {
		$template = get_home_template();
	}
	if ( ! $template && is_page() ) {
		$template = get_page_template();
	}
	if ( ! $template && is_singular() ) {
		$template = get_singular_template();
	}
	if ( ! $template ) {
		$template = get_index_template();
	}
	return (string) $template;
}

/**
 * do_action( 'wp_head' ), keeping what each callback printed.
 *
 * WP_Hook is final, so it cannot be wrapped; instead its own loop is run in
 * its own scope (a closure bound to the hook): the same iteration state, so a
 * callback added or removed during the run is found or skipped exactly as
 * WP_Hook does it, and doing_action() / current_priority() answer as usual.
 * The 'all' hook runs first, as in do_action(). Everything goes into one
 * buffer, read back after each callback — a callback that opens a buffer of
 * its own (to rewrite the head, say) works as it does on the page, and what
 * it finally lets through is filed under it.
 *
 * @return array[] {priority, callback, html}
 */
function ekwa_qa_snapshot_run_wp_head() {
	global $wp_filter, $wp_actions, $wp_current_filter;

	$run = (object) array(
		'pieces'  => array(),
		'outer'   => 0,
		'base'    => 0,
		'start'   => 0,
		'opener'  => null,
		'acc'     => '',
		'closing' => false,
	);
	if ( ! isset( $wp_actions['wp_head'] ) ) {
		$wp_actions['wp_head'] = 1;
	} else {
		++$wp_actions['wp_head'];
	}
	$wp_current_filter[] = 'wp_head';

	// Two buffers: the one callbacks print into, and one under it that
	// catches whatever gets past it, so nothing reaches the REST response.
	ob_start( ekwa_qa_snapshot_capture_handler( $run ) );
	$run->outer = ob_get_level();
	ob_start( ekwa_qa_snapshot_capture_handler( $run ) );
	$run->base = ob_get_level();
	try {
		if ( isset( $wp_filter['all'] ) ) {
			ekwa_qa_snapshot_capture( $run, null, "'all' hook", '_wp_call_all_hook', array( array( 'wp_head' ) ) );
		}
		$hook = isset( $wp_filter['wp_head'] ) ? $wp_filter['wp_head'] : null;
		if ( $hook instanceof WP_Hook ) {
			$walk = Closure::bind( ekwa_qa_snapshot_hook_walker(), $hook, 'WP_Hook' );
			$walk( $run );
		}
	} finally {
		// A buffer a callback opened and the end of the page would close.
		while ( ob_get_level() > $run->base && @ob_end_flush() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a buffer that cannot be removed ends the loop.
			continue;
		}
		ekwa_qa_snapshot_capture_settle( $run );
		if ( ob_get_level() === $run->base ) {
			if ( null !== $run->opener ) {
				ekwa_qa_snapshot_capture_take( $run, null, 'the end of the page' );
			}
			$run->closing = true;
			ob_end_clean();
		}
		$run->closing = true;
		if ( ob_get_level() === $run->outer ) {
			ob_end_clean();
		}
		array_pop( $wp_current_filter );
	}
	return $run->pieces;
}

/**
 * Output handler of the run's buffers: what a callback flushes or cleans out
 * of them (ob_flush(), ob_clean(), closing one it did not open) is kept, in
 * order, as printed — nothing is passed on.
 *
 * @param object $run
 * @return Closure
 */
function ekwa_qa_snapshot_capture_handler( $run ) {
	return function ( $chunk ) use ( $run ) {
		if ( ! $run->closing ) {
			$run->acc .= (string) $chunk;
		}
		return '';
	};
}

/**
 * After a callback that closed the run's buffer: what it printed after that
 * (caught by the outer buffer) is kept in order and the buffer opened again.
 *
 * @param object $run
 */
function ekwa_qa_snapshot_capture_settle( $run ) {
	if ( ob_get_level() >= $run->base ) {
		return;
	}
	if ( ob_get_level() === $run->outer ) {
		$caught       = (string) ob_get_contents();
		$run->closing = true;
		ob_clean();
		$run->closing = false;
		$run->acc    .= $caught;
	}
	while ( ob_get_level() < $run->base ) {
		ob_start( ekwa_qa_snapshot_capture_handler( $run ) );
	}
}

/**
 * The body of WP_Hook::do_action() / apply_filters(), to be bound to a hook,
 * with each call made through ekwa_qa_snapshot_capture(). Should a WordPress
 * version not have the properties it uses, the callbacks run in priority
 * order without the live bookkeeping.
 *
 * @return Closure function( object $run )
 */
function ekwa_qa_snapshot_hook_walker() {
	return function ( $run ) {
		if ( ! $this->callbacks ) {
			return;
		}
		$args = array( '' );
		if ( ! property_exists( $this, 'iterations' ) || ! property_exists( $this, 'current_priority' ) || ! property_exists( $this, 'nesting_level' ) || ! property_exists( $this, 'doing_action' ) ) {
			$priorities = array_keys( $this->callbacks );
			sort( $priorities );
			foreach ( $priorities as $priority ) {
				foreach ( (array) ( $this->callbacks[ $priority ] ?? array() ) as $the_ ) {
					ekwa_qa_snapshot_capture_callback( $run, $priority, $the_, $args );
				}
			}
			return;
		}

		$this->doing_action             = true;
		$nesting                        = $this->nesting_level++;
		$this->iterations[ $nesting ]   = property_exists( $this, 'priorities' ) ? $this->priorities : array_keys( $this->callbacks );
		try {
			do {
				$this->current_priority[ $nesting ] = current( $this->iterations[ $nesting ] );
				$priority                           = $this->current_priority[ $nesting ];
				foreach ( (array) ( $this->callbacks[ $priority ] ?? array() ) as $the_ ) {
					ekwa_qa_snapshot_capture_callback( $run, $priority, $the_, $args );
				}
			} while ( false !== next( $this->iterations[ $nesting ] ) );
		} finally {
			unset( $this->iterations[ $nesting ], $this->current_priority[ $nesting ] );
			--$this->nesting_level;
			if ( ! $this->nesting_level ) {
				$this->doing_action = false;
			}
		}
	};
}

/**
 * One hook callback with the arguments WP_Hook would pass it.
 *
 * @param object    $run
 * @param int|false $priority
 * @param array     $the_ {function, accepted_args}
 * @param array     $args
 */
function ekwa_qa_snapshot_capture_callback( $run, $priority, $the_, $args ) {
	$accepted = (int) ( $the_['accepted_args'] ?? 1 );
	if ( 0 === $accepted ) {
		$args = array();
	} elseif ( $accepted < count( $args ) ) {
		$args = array_slice( $args, 0, $accepted );
	}
	ekwa_qa_snapshot_capture( $run, (int) $priority, ekwa_qa_snapshot_callback_name( $the_['function'] ), $the_['function'], $args );
}

/**
 * Call one function inside the run's buffer and file what it printed.
 *
 * @param object   $run
 * @param int|null $priority
 * @param string   $name
 * @param callable $function
 * @param array    $args
 */
function ekwa_qa_snapshot_capture( $run, $priority, $name, $function, $args ) {
	if ( ob_get_level() === $run->base && null === $run->opener ) {
		$run->start = strlen( $run->acc ) + (int) ob_get_length();
	}
	try {
		call_user_func_array( $function, $args );
	} finally {
		ekwa_qa_snapshot_capture_settle( $run );
		$level = ob_get_level();
		if ( $level === $run->base ) {
			ekwa_qa_snapshot_capture_take( $run, $priority, $name );
		} elseif ( null === $run->opener ) {
			// It left a buffer open: the output of the callbacks after it
			// lands there until someone closes it.
			$run->opener = array( 'priority' => $priority, 'callback' => $name );
		}
	}
}

/**
 * File the run's buffer from the last mark on.
 *
 * @param object   $run
 * @param int|null $priority
 * @param string   $name
 */
function ekwa_qa_snapshot_capture_take( $run, $priority, $name ) {
	$all  = $run->acc . (string) ob_get_contents();
	$html = (string) substr( $all, $run->start );
	if ( null !== $run->opener ) {
		$priority    = $run->opener['priority'];
		$name        = $run->opener['callback'] . ' (its own buffer, closed by ' . $name . ')';
		$run->opener = null;
	}
	if ( '' !== $html ) {
		$run->pieces[] = array(
			'priority' => $priority,
			'callback' => $name,
			'html'     => $html,
		);
	}
	$run->start = strlen( $all );
}

/**
 * A readable name for a hook callback.
 *
 * @param mixed $fn
 * @return string
 */
function ekwa_qa_snapshot_callback_name( $fn ) {
	if ( is_string( $fn ) ) {
		return $fn;
	}
	if ( is_array( $fn ) && 2 === count( $fn ) ) {
		$fn    = array_values( $fn );
		$class = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
		return $class . '::' . (string) $fn[1];
	}
	if ( $fn instanceof Closure ) {
		try {
			$ref  = new ReflectionFunction( $fn );
			$file = str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( (string) $ref->getFileName() ) );
			return 'Closure (' . $file . ':' . $ref->getStartLine() . ')';
		} catch ( ReflectionException $e ) {
			return 'Closure';
		}
	}
	if ( is_object( $fn ) ) {
		return get_class( $fn ) . '::__invoke';
	}
	return 'unknown';
}
