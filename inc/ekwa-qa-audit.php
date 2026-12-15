<?php
/**
 * QA audit: GET /wp-json/ekwa/v1/qa/audit
 *
 * Versioned, read-only JSON contract exposing everything the Site Audit screens
 * show — PageSpeed results, content state, Yoast SEO titles / meta descriptions
 * and search visibility, broken links, image alt text, and spelling checks —
 * reshaped with stable, plain key names (`version: 1`). Shape:
 * docs/qa-audit-example.json.
 *
 * Strict invariants:
 *   - Permission: same Site Audit dashboard capability as the screens
 *     (`ekwa_page_audit_dashboard_cap()`, fallback `edit_pages`). Logged out →
 *     401, logged in without it → 403.
 *   - Read-only and offline: reads stored results only — never triggers a
 *     PageSpeed test, link check, spelling check, AI call, or option/meta
 *     write, and blocks outgoing HTTP via `pre_http_request` while building.
 *   - Headers: `Cache-Control: no-store, private` and WordPress no-cache headers.
 *   - Reuses the screens' own read callbacks (`ekwa_page_audit_rest_overview()`,
 *     `ekwa_site_audit_rest_content()`, `ekwa_site_audit_rest_links()`,
 *     `ekwa_site_audit_rest_images()`, `ekwa_site_audit_rest_spelling()`) so
 *     verdicts stay identical to what the screens show.
 *   - Each section runs inside try/catch (Throwable); a failing section becomes
 *     null and appends `{section, message}` (server paths redacted) to
 *     `meta.errors`.
 *   - PHP 7.4+ compatible; tolerates old/missing stored data (pre-v2 PageSpeed
 *     reports, missing Yoast, never-run link or spelling checks).
 *
 * Nothing here runs on the front end; the route is the only entry point.
 *
 * @package ekwa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'rest_api_init', 'ekwa_qa_audit_routes' );

/**
 * Register GET ekwa/v1/qa/audit.
 */
function ekwa_qa_audit_routes() {
	register_rest_route( 'ekwa/v1', '/qa/audit', array(
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => 'ekwa_qa_audit_rest',
		'permission_callback' => 'ekwa_qa_audit_permission',
		'args'                => array(
			'sections' => array(
				'required' => false,
				'type'     => 'string',
				'default'  => '',
			),
		),
	) );
}

/**
 * Same capability as the Site Audit dashboard (`edit_pages`, filterable).
 * Logged out → 401, logged in without it → 403 (the REST server decides).
 *
 * @return bool
 */
function ekwa_qa_audit_permission() {
	$cap = function_exists( 'ekwa_page_audit_dashboard_cap' ) ? ekwa_page_audit_dashboard_cap() : 'edit_pages';
	return current_user_can( $cap );
}

/**
 * Refuse any outgoing HTTP while the QA audit report is built.
 *
 * @param false|array|WP_Error $pre
 * @param array                $args
 * @param string               $url
 * @return WP_Error
 */
function ekwa_qa_audit_block_http( $pre, $args, $url ) {
	return new WP_Error( 'ekwa_qa_audit_offline', 'Outgoing requests are refused while the QA audit report is built.' );
}

/**
 * The route: GET /wp-json/ekwa/v1/qa/audit.
 *
 * @param WP_REST_Request $request
 * @return WP_REST_Response
 */
function ekwa_qa_audit_rest( $request ) {
	$started = microtime( true );
	add_filter( 'pre_http_request', 'ekwa_qa_audit_block_http', PHP_INT_MAX, 3 );
	try {
		$data = ekwa_qa_audit_build( $request );
	} finally {
		remove_filter( 'pre_http_request', 'ekwa_qa_audit_block_http', PHP_INT_MAX );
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
 * Parse the optional `sections` comma-separated query parameter.
 * Empty / omitted → all four sections. Unknown names are ignored.
 *
 * @param WP_REST_Request|null $request
 * @return array<string,bool> Map of requested section names.
 */
function ekwa_qa_audit_requested_sections( $request ) {
	$all = array( 'pages', 'links', 'images', 'spelling' );
	$raw = ( $request instanceof WP_REST_Request ) ? $request->get_param( 'sections' ) : '';
	if ( null === $raw || '' === trim( (string) $raw ) ) {
		return array_fill_keys( $all, true );
	}
	$wanted = array();
	foreach ( explode( ',', (string) $raw ) as $part ) {
		$name = strtolower( trim( $part ) );
		if ( in_array( $name, $all, true ) ) {
			$wanted[ $name ] = true;
		}
	}
	return $wanted;
}

/**
 * Build every requested section independently; a failure inside one section
 * turns that section into null and adds an entry to `meta.errors`.
 *
 * Links, images and spelling are built before pages (when requested) so each
 * page's `problems` counts can be populated without scanning the site twice;
 * the output array preserves canonical section key order.
 *
 * @param WP_REST_Request|null $request
 * @return array
 */
function ekwa_qa_audit_build( $request = null ) {
	$errors   = array();
	$sections = ekwa_qa_audit_requested_sections( $request );

	$data = array(
		'version'       => 1,
		'generated_gmt' => gmdate( 'Y-m-d\TH:i:s\Z' ),
		'site'          => ekwa_qa_audit_section( 'site', 'ekwa_qa_audit_site', $errors ),
		'thresholds'    => ekwa_qa_audit_section( 'thresholds', 'ekwa_qa_audit_thresholds', $errors ),
	);

	// Per-post problem maps; null means that section was not requested or failed.
	$problems = array(
		'broken_links'   => null,
		'images_bad_alt' => null,
		'spelling'       => null,
	);

	$links_data    = null;
	$images_data   = null;
	$spelling_data = null;

	if ( ! empty( $sections['links'] ) ) {
		$links_data = ekwa_qa_audit_section( 'links', function () use ( &$problems ) {
			$built = ekwa_qa_audit_links();
			$problems['broken_links'] = $built['by_post'];
			return $built['section'];
		}, $errors );
	}

	if ( ! empty( $sections['images'] ) ) {
		$images_data = ekwa_qa_audit_section( 'images', function () use ( &$problems ) {
			$built = ekwa_qa_audit_images();
			$problems['images_bad_alt'] = $built['by_post'];
			return $built['section'];
		}, $errors );
	}

	if ( ! empty( $sections['spelling'] ) ) {
		$spelling_data = ekwa_qa_audit_section( 'spelling', function () use ( &$problems ) {
			$built = ekwa_qa_audit_spelling();
			$problems['spelling'] = $built['by_post'];
			return $built['section'];
		}, $errors );
	}

	if ( ! empty( $sections['pages'] ) ) {
		$data['pages'] = ekwa_qa_audit_section( 'pages', function () use ( $problems ) {
			return ekwa_qa_audit_pages( $problems );
		}, $errors );
	}
	if ( ! empty( $sections['links'] ) ) {
		$data['links'] = $links_data;
	}
	if ( ! empty( $sections['images'] ) ) {
		$data['images'] = $images_data;
	}
	if ( ! empty( $sections['spelling'] ) ) {
		$data['spelling'] = $spelling_data;
	}

	$data['meta'] = array(
		'duration_ms' => 0,
		'errors'      => $errors,
	);
	return $data;
}

/**
 * Run one section builder; a Throwable turns the section into null and adds an
 * entry to `meta.errors` (with server paths redacted).
 *
 * @param string   $name
 * @param callable $fn
 * @param array    $errors By reference.
 * @return mixed|null
 */
function ekwa_qa_audit_section( $name, $fn, &$errors ) {
	try {
		return call_user_func( $fn );
	} catch ( Throwable $e ) {
		$errors[] = array(
			'section' => (string) $name,
			'message' => ekwa_qa_audit_safe_error( $e->getMessage() ),
		);
		return null;
	}
}

/**
 * Strip filesystem paths from an exception message so no server paths appear in
 * `meta.errors`.
 *
 * @param string $message
 * @return string
 */
function ekwa_qa_audit_safe_error( $message ) {
	$message = (string) $message;
	$raw     = array(
		ABSPATH,
		wp_normalize_path( ABSPATH ),
		rtrim( ABSPATH, '/\\' ),
		rtrim( wp_normalize_path( ABSPATH ), '/' ),
		dirname( ABSPATH ),
		wp_normalize_path( dirname( ABSPATH ) ),
	);
	if ( defined( 'WP_CONTENT_DIR' ) ) {
		$raw[] = WP_CONTENT_DIR;
		$raw[] = wp_normalize_path( WP_CONTENT_DIR );
	}
	if ( function_exists( 'get_template_directory' ) ) {
		$tpl   = get_template_directory();
		$raw[] = $tpl;
		$raw[] = wp_normalize_path( $tpl );
	}
	$paths = array_unique( array_filter( $raw ) );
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
function ekwa_qa_audit_gmt_from_timestamp( $timestamp ) {
	if ( ! is_numeric( $timestamp ) || (int) $timestamp <= 0 ) {
		return null;
	}
	return gmdate( 'Y-m-d\TH:i:s\Z', (int) $timestamp );
}

/**
 * Unwrap a screen REST callback's return value (WP_REST_Response, WP_Error, or array).
 *
 * @param mixed $response
 * @return array
 * @throws RuntimeException When the underlying callback returned a WP_Error.
 */
function ekwa_qa_audit_response_data( $response ) {
	if ( $response instanceof WP_REST_Response ) {
		$data = $response->get_data();
		return is_array( $data ) ? $data : array();
	}
	if ( is_wp_error( $response ) ) {
		throw new RuntimeException( $response->get_error_message() );
	}
	return is_array( $response ) ? $response : array();
}

/**
 * Format one source record from the Site Audit screens into the contract's
 * `found_in` entry shape.
 *
 * @param array $src Public source entry from `ekwa_site_audit_public_source()`.
 * @return array{title:string,type:string,edit_url:string,view_url:string}
 */
function ekwa_qa_audit_format_source( $src ) {
	$type = '';
	if ( isset( $src['typeLabel'] ) && '' !== (string) $src['typeLabel'] ) {
		$type = (string) $src['typeLabel'];
	} elseif ( isset( $src['type'] ) ) {
		$type = (string) $src['type'];
	}
	return array(
		'title'    => isset( $src['title'] ) ? (string) $src['title'] : '',
		'type'     => $type,
		'edit_url' => isset( $src['edit'] ) ? (string) $src['edit'] : '',
		'view_url' => isset( $src['view'] ) ? (string) $src['view'] : '',
	);
}

/**
 * Extract post ID from a Site Audit source key (`post:<id>`), or 0 for non-post sources.
 *
 * @param string $source_key
 * @return int
 */
function ekwa_qa_audit_source_post_id( $source_key ) {
	$source_key = (string) $source_key;
	if ( 0 === strpos( $source_key, 'post:' ) ) {
		$id = (int) substr( $source_key, 5 );
		return $id > 0 ? $id : 0;
	}
	return 0;
}

// ═══════════════════════════════════════════════════════════════════════════════
// SITE & THRESHOLDS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Site-wide audit flags matching what the Site Audit screens localize.
 *
 * @return array{yoast_active:bool,blog_public:bool,psi_key_set:bool}
 */
function ekwa_qa_audit_site() {
	$yoast = function_exists( 'ekwa_site_audit_yoast_active' ) ? (bool) ekwa_site_audit_yoast_active() : defined( 'WPSEO_VERSION' );
	$psi   = function_exists( 'ekwa_page_audit_psi_key' ) && '' !== ekwa_page_audit_psi_key();
	return array(
		'yoast_active' => $yoast,
		'blog_public'  => '0' !== (string) get_option( 'blog_public', '1' ),
		'psi_key_set'  => $psi,
	);
}

/**
 * Enforced PageSpeed PASS/FAIL thresholds from `ekwa_page_audit_thresholds()`.
 *
 * @return array
 */
function ekwa_qa_audit_thresholds() {
	$raw = function_exists( 'ekwa_page_audit_thresholds' ) ? ekwa_page_audit_thresholds() : array();
	return array(
		'performance'   => isset( $raw['performance'] ) ? $raw['performance'] : null,
		'accessibility' => isset( $raw['accessibility'] ) ? $raw['accessibility'] : null,
		'seo'           => isset( $raw['seo'] ) ? $raw['seo'] : null,
		'fcp'           => isset( $raw['fcp'] ) ? $raw['fcp'] : null,
		'lcp'           => isset( $raw['lcp'] ) ? $raw['lcp'] : null,
		'cls'           => isset( $raw['cls'] ) ? $raw['cls'] : null,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 1. PAGES (Content & SEO + PageSpeed overview + per-page problem counts)
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Reshape one device's stored PageSpeed summary (mobile or desktop) into the
 * version-1 contract. Tolerates pre-v2 summaries with missing scores/metrics.
 *
 * @param mixed $summary Raw summary from `ekwa_page_audit_rest_overview()`.
 * @return array|null
 */
function ekwa_qa_audit_format_pagespeed_device( $summary ) {
	if ( ! is_array( $summary ) ) {
		return null;
	}
	$raw_status = isset( $summary['status'] ) ? strtolower( (string) $summary['status'] ) : 'none';
	if ( 'pass' === $raw_status ) {
		$status = 'PASS';
	} elseif ( 'fail' === $raw_status ) {
		$status = 'FAIL';
	} else {
		return null;
	}

	$raw_scores  = isset( $summary['scores'] ) && is_array( $summary['scores'] ) ? $summary['scores'] : array();
	$raw_metrics = isset( $summary['metrics'] ) && is_array( $summary['metrics'] ) ? $summary['metrics'] : array();
	$raw_issues  = isset( $summary['issues'] ) && is_array( $summary['issues'] ) ? $summary['issues'] : array();
	$raw_failing = isset( $summary['failing'] ) && is_array( $summary['failing'] ) ? $summary['failing'] : array();

	$int_or_null = static function ( $arr, $key ) {
		return isset( $arr[ $key ] ) && is_numeric( $arr[ $key ] ) ? (int) round( (float) $arr[ $key ] ) : null;
	};
	$float_or_null = static function ( $arr, $key ) {
		return isset( $arr[ $key ] ) && is_numeric( $arr[ $key ] ) ? (float) $arr[ $key ] : null;
	};

	// Summary stores TBT in seconds (`ekwa_page_audit_metric_value()`); contract reports milliseconds.
	$tbt_s  = $float_or_null( $raw_metrics, 'tbt' );
	$tbt_ms = null !== $tbt_s ? (int) round( $tbt_s * 1000 ) : null;

	$failing_audits = array();
	foreach ( array( 'accessibility', 'seo', 'performance' ) as $cat ) {
		$cat_list = array();
		if ( isset( $raw_failing[ $cat ] ) && is_array( $raw_failing[ $cat ] ) ) {
			foreach ( $raw_failing[ $cat ] as $audit ) {
				if ( is_array( $audit ) && ( ! empty( $audit['id'] ) || ! empty( $audit['title'] ) ) ) {
					$cat_list[] = array(
						'id'    => isset( $audit['id'] ) ? (string) $audit['id'] : '',
						'title' => isset( $audit['title'] ) ? (string) $audit['title'] : '',
					);
				}
			}
		}
		$failing_audits[ $cat ] = $cat_list;
	}

	$issues = array();
	foreach ( $raw_issues as $issue ) {
		if ( is_scalar( $issue ) && '' !== (string) $issue ) {
			$issues[] = (string) $issue;
		}
	}

	return array(
		'status'         => $status,
		'tested_gmt'     => ekwa_qa_audit_gmt_from_timestamp( $summary['t'] ?? 0 ),
		'scores'         => array(
			'performance'    => $int_or_null( $raw_scores, 'performance' ),
			'accessibility'  => $int_or_null( $raw_scores, 'accessibility' ),
			'best_practices' => $int_or_null( $raw_scores, 'best-practices' ),
			'seo'            => $int_or_null( $raw_scores, 'seo' ),
		),
		'metrics'        => array(
			'fcp_s'  => $float_or_null( $raw_metrics, 'fcp' ),
			'lcp_s'  => $float_or_null( $raw_metrics, 'lcp' ),
			'cls'    => $float_or_null( $raw_metrics, 'cls' ),
			'tbt_ms' => $tbt_ms,
		),
		'issues'         => $issues,
		'failing_audits' => $failing_audits,
	);
}

/**
 * Derive a page's `seo.hidden_by` label when hidden from search engines, or null.
 *
 * @param bool   $hidden
 * @param mixed  $hidden_by_record `{reason, t}` from `_ekwa_site_audit_noindex` or null.
 * @param string $noindex          Raw `_yoast_wpseo_meta-robots-noindex` meta value.
 * @return string|null
 */
function ekwa_qa_audit_hidden_by( $hidden, $hidden_by_record, $noindex ) {
	if ( ! $hidden ) {
		return null;
	}
	if ( is_array( $hidden_by_record ) ) {
		$reason = isset( $hidden_by_record['reason'] ) ? trim( (string) $hidden_by_record['reason'] ) : '';
		return '' !== $reason ? 'site_audit:' . $reason : 'site_audit';
	}
	if ( '1' === (string) $noindex ) {
		return 'yoast';
	}
	return 'yoast_type_default';
}

/**
 * Build the `pages` section by combining `ekwa_site_audit_rest_content()` and
 * `ekwa_page_audit_rest_overview()`.
 *
 * @param array{broken_links:array|null,images_bad_alt:array|null,spelling:array|null} $problems
 * @return array
 */
function ekwa_qa_audit_pages( $problems ) {
	$content_raw  = function_exists( 'ekwa_site_audit_rest_content' )
		? ekwa_qa_audit_response_data( ekwa_site_audit_rest_content() )
		: array();
	$overview_raw = function_exists( 'ekwa_page_audit_rest_overview' )
		? ekwa_qa_audit_response_data( ekwa_page_audit_rest_overview() )
		: array();

	$yoast          = ! empty( $content_raw['yoast'] );
	$content_items  = isset( $content_raw['items'] ) && is_array( $content_raw['items'] ) ? $content_raw['items'] : array();
	$overview_items = isset( $overview_raw['items'] ) && is_array( $overview_raw['items'] ) ? $overview_raw['items'] : array();

	$overview_by_id = array();
	foreach ( $overview_items as $ov ) {
		if ( is_array( $ov ) && isset( $ov['id'] ) ) {
			$overview_by_id[ (int) $ov['id'] ] = $ov;
		}
	}

	// Order pages first, then posts, then any other public post types, preserving
	// each type's relative order from the screen.
	$by_bucket = array(
		'page'  => array(),
		'post'  => array(),
		'other' => array(),
	);
	$seen_ids  = array();
	foreach ( $content_items as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['id'] ) ) {
			continue;
		}
		$id              = (int) $item['id'];
		$seen_ids[ $id ] = true;
		$type            = isset( $item['type'] ) ? (string) $item['type'] : '';
		if ( 'page' === $type ) {
			$by_bucket['page'][] = $item;
		} elseif ( 'post' === $type ) {
			$by_bucket['post'][] = $item;
		} else {
			$by_bucket['other'][] = $item;
		}
	}

	// Defensive fallback: if a filter excluded page/post from site_audit_post_types
	// but overview still returned it, include it so nothing from overview is lost.
	foreach ( $overview_items as $ov ) {
		if ( ! is_array( $ov ) || ! isset( $ov['id'] ) ) {
			continue;
		}
		$id = (int) $ov['id'];
		if ( isset( $seen_ids[ $id ] ) ) {
			continue;
		}
		$post      = get_post( $id );
		$words     = 0;
		if ( $post && function_exists( 'ekwa_site_audit_content_state' ) ) {
			$st    = ekwa_site_audit_content_state( $post->post_content );
			$words = (int) $st['words'];
		}
		$edit      = isset( $ov['edit'] ) ? preg_replace( '/&ekwa_pa=1$/', '', (string) $ov['edit'] ) : '';
		$fallback  = array(
			'id'       => $id,
			'type'     => isset( $ov['type'] ) ? (string) $ov['type'] : '',
			'title'    => isset( $ov['title'] ) ? (string) $ov['title'] : '',
			'url'      => isset( $ov['url'] ) ? (string) $ov['url'] : '',
			'edit'     => $edit,
			'front'    => ! empty( $ov['front'] ),
			'kind'     => isset( $ov['kind'] ) ? (string) $ov['kind'] : '',
			'words'    => $words,
			'empty'    => ! empty( $ov['empty'] ),
			'soon'     => ! empty( $ov['soon'] ),
			'seoTitle' => '',
			'seoDesc'  => '',
			'noindex'  => '',
			'hidden'   => false,
			'hiddenBy' => null,
		);
		$bucket = 'page' === $fallback['type'] ? 'page' : ( 'post' === $fallback['type'] ? 'post' : 'other' );
		$by_bucket[ $bucket ][] = $fallback;
	}

	$ordered = array_merge( $by_bucket['page'], $by_bucket['post'], $by_bucket['other'] );

	$items  = array();
	$counts = array(
		'total'                    => 0,
		'pagespeed_fail'           => 0,
		'pagespeed_untested'       => 0,
		'needs_content'            => 0,
		'missing_seo_title'        => 0,
		'missing_meta_description' => 0,
		'hidden_from_search'       => 0,
	);

	foreach ( $ordered as $row ) {
		$id   = (int) $row['id'];
		$type = isset( $row['type'] ) ? (string) $row['type'] : '';
		$kind = isset( $row['kind'] ) ? (string) $row['kind'] : '';
		$ov   = isset( $overview_by_id[ $id ] ) ? $overview_by_id[ $id ] : null;

		if ( null !== $ov ) {
			$exclude_override = isset( $ov['exclude'] ) ? (string) $ov['exclude'] : '';
		} elseif ( function_exists( 'ekwa_site_audit_exclude_override' ) ) {
			$exclude_override = ekwa_site_audit_exclude_override( $id );
		} else {
			$exclude_override = '';
		}

		// Matches `isExcluded()` in assets/js/ekwa-page-audit-dashboard.js.
		$excluded = 'exclude' === $exclude_override || ( '' !== $kind && 'include' !== $exclude_override );

		$soon          = ! empty( $row['soon'] );
		$empty         = ! empty( $row['empty'] );
		$content_state = $soon ? 'coming_soon' : ( $empty ? 'empty' : 'ok' );
		$words         = isset( $row['words'] ) ? (int) $row['words'] : 0;

		$hidden = $yoast && ! empty( $row['hidden'] );
		if ( $yoast ) {
			$raw_title       = isset( $row['seoTitle'] ) ? trim( (string) $row['seoTitle'] ) : '';
			$raw_desc        = isset( $row['seoDesc'] ) ? trim( (string) $row['seoDesc'] ) : '';
			$title_set       = '' !== $raw_title;
			$description_set = '' !== $raw_desc;
			$seo_title       = $title_set ? $raw_title : null;
			$seo_desc        = $description_set ? $raw_desc : null;
		} else {
			$title_set       = null;
			$description_set = null;
			$seo_title       = null;
			$seo_desc        = null;
		}

		$mobile  = null !== $ov ? ekwa_qa_audit_format_pagespeed_device( $ov['mobile'] ?? null ) : null;
		$desktop = null !== $ov ? ekwa_qa_audit_format_pagespeed_device( $ov['desktop'] ?? null ) : null;

		$items[] = array(
			'id'                      => $id,
			'type'                    => $type,
			'title'                   => isset( $row['title'] ) ? (string) $row['title'] : '',
			'url'                     => isset( $row['url'] ) ? (string) $row['url'] : '',
			'edit_url'                => isset( $row['edit'] ) ? (string) $row['edit'] : '',
			'front_page'              => ! empty( $row['front'] ),
			'kind'                    => $kind,
			'excluded_from_pagespeed' => $excluded,
			'content'                 => array(
				'state' => $content_state,
				'words' => $words,
			),
			'seo'                     => array(
				'title'           => $seo_title,
				'title_set'       => $title_set,
				'description'     => $seo_desc,
				'description_set' => $description_set,
				'shown_in_search' => ! $hidden,
				'hidden_by'       => ekwa_qa_audit_hidden_by( $hidden, $row['hiddenBy'] ?? null, (string) ( $row['noindex'] ?? '' ) ),
			),
			'pagespeed'               => array(
				'mobile'  => $mobile,
				'desktop' => $desktop,
			),
			'problems'                => array(
				'broken_links'   => is_array( $problems['broken_links'] ) ? (int) ( $problems['broken_links'][ $id ] ?? 0 ) : null,
				'images_bad_alt' => is_array( $problems['images_bad_alt'] ) ? (int) ( $problems['images_bad_alt'][ $id ] ?? 0 ) : null,
				'spelling'       => is_array( $problems['spelling'] ) ? (int) ( $problems['spelling'][ $id ] ?? 0 ) : null,
			),
		);

		++$counts['total'];

		// PageSpeed totals match the dashboard: only non-excluded items tracked by overview.
		if ( null !== $ov && ! $excluded ) {
			if ( null === $mobile && null === $desktop ) {
				++$counts['pagespeed_untested'];
			} elseif ( ( null !== $mobile && 'FAIL' === $mobile['status'] ) || ( null !== $desktop && 'FAIL' === $desktop['status'] ) ) {
				++$counts['pagespeed_fail'];
			}
		}

		// Matches `noContent()` on the Content & SEO screen (blog posts page renders posts).
		if ( 'blog' !== $kind && ( $empty || $soon ) ) {
			++$counts['needs_content'];
		}
		if ( $yoast ) {
			if ( ! $title_set ) {
				++$counts['missing_seo_title'];
			}
			if ( ! $description_set ) {
				++$counts['missing_meta_description'];
			}
			if ( $hidden ) {
				++$counts['hidden_from_search'];
			}
		}
	}

	return array(
		'items'  => $items,
		'counts' => $counts,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 2. BROKEN LINKS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Build the `links` section and per-post broken-link counts from
 * `ekwa_site_audit_rest_links()`.
 *
 * @return array{section:array,by_post:array<int,int>}
 */
function ekwa_qa_audit_links() {
	$raw = function_exists( 'ekwa_site_audit_rest_links' )
		? ekwa_qa_audit_response_data( ekwa_site_audit_rest_links() )
		: array();

	$raw_links   = isset( $raw['links'] ) && is_array( $raw['links'] ) ? $raw['links'] : array();
	$raw_sources = isset( $raw['sources'] ) && is_array( $raw['sources'] ) ? $raw['sources'] : array();
	$raw_results = isset( $raw['results'] ) ? (array) $raw['results'] : array();

	$items   = array();
	$by_post = array();
	$counts  = array(
		'total'     => 0,
		'ok'        => 0,
		'broken'    => 0,
		'warn'      => 0,
		'redirect'  => 0,
		'unchecked' => 0,
	);

	foreach ( $raw_links as $l ) {
		if ( ! is_array( $l ) ) {
			continue;
		}
		$hash = isset( $l['h'] ) ? (string) $l['h'] : '';
		$pre  = isset( $l['pre'] ) && is_array( $l['pre'] ) ? $l['pre'] : null;
		$res  = null === $pre && '' !== $hash && isset( $raw_results[ $hash ] ) && is_array( $raw_results[ $hash ] ) ? $raw_results[ $hash ] : null;
		$info = null !== $pre ? $pre : $res;

		$raw_status = is_array( $info ) && ! empty( $info['s'] ) ? (string) $info['s'] : 'none';
		if ( in_array( $raw_status, array( 'ok', 'redirect', 'broken', 'warn' ), true ) ) {
			$status = $raw_status;
		} else {
			$status = 'unchecked';
		}

		$http_code    = is_array( $info ) && isset( $info['c'] ) && (int) $info['c'] > 0 ? (int) $info['c'] : null;
		$error        = is_array( $info ) && isset( $info['e'] ) && '' !== trim( (string) $info['e'] ) ? (string) $info['e'] : null;
		$redirects_to = is_array( $info ) && 'redirect' === $status && isset( $info['f'] ) && '' !== trim( (string) $info['f'] ) ? (string) $info['f'] : null;
		$suggested    = ! empty( $l['sub'] ) && ! empty( $l['alt'] ) ? (string) $l['alt'] : null;

		$found_in  = array();
		$seen_srcs = array();
		$raw_occ   = isset( $l['occ'] ) && is_array( $l['occ'] ) ? $l['occ'] : array();
		foreach ( $raw_occ as $occ ) {
			if ( ! is_array( $occ ) || empty( $occ['s'] ) ) {
				continue;
			}
			$skey = (string) $occ['s'];
			if ( isset( $seen_srcs[ $skey ] ) ) {
				continue;
			}
			$seen_srcs[ $skey ] = true;
			if ( isset( $raw_sources[ $skey ] ) && is_array( $raw_sources[ $skey ] ) ) {
				$found_in[] = ekwa_qa_audit_format_source( $raw_sources[ $skey ] );
			}
			if ( 'broken' === $status ) {
				$post_id = ekwa_qa_audit_source_post_id( $skey );
				if ( $post_id > 0 ) {
					$by_post[ $post_id ] = ( $by_post[ $post_id ] ?? 0 ) + 1;
				}
			}
		}

		$items[] = array(
			'url'           => isset( $l['u'] ) ? (string) $l['u'] : '',
			'kind'          => isset( $l['k'] ) ? (string) $l['k'] : 'link',
			'internal'      => ! empty( $l['internal'] ),
			'status'        => $status,
			'http_code'     => $http_code,
			'error'         => $error,
			'redirects_to'  => $redirects_to,
			'suggested_url' => $suggested,
			'found_in'      => $found_in,
			'occurrences'   => isset( $l['n'] ) ? (int) $l['n'] : count( $raw_occ ),
		);

		++$counts['total'];
		++$counts[ $status ];
	}

	return array(
		'section' => array(
			'checked_gmt' => ekwa_qa_audit_gmt_from_timestamp( $raw['checked'] ?? 0 ),
			'items'       => $items,
			'counts'      => $counts,
		),
		'by_post' => $by_post,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 3. IMAGE ALT TEXT
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Build the `images` section (problem images only in `items`; all four counts;
 * media library images without alt) and per-post bad-alt counts from
 * `ekwa_site_audit_rest_images()`.
 *
 * @return array{section:array,by_post:array<int,int>}
 */
function ekwa_qa_audit_images() {
	$raw = function_exists( 'ekwa_site_audit_rest_images' )
		? ekwa_qa_audit_response_data( ekwa_site_audit_rest_images() )
		: array();

	$raw_images  = isset( $raw['images'] ) && is_array( $raw['images'] ) ? $raw['images'] : array();
	$raw_sources = isset( $raw['sources'] ) && is_array( $raw['sources'] ) ? $raw['sources'] : array();
	$raw_counts  = isset( $raw['counts'] ) && is_array( $raw['counts'] ) ? $raw['counts'] : array();
	$raw_library = isset( $raw['library'] ) && is_array( $raw['library'] ) ? $raw['library'] : array();

	$grouped  = array();
	$seen_in  = array();
	$by_post  = array();

	foreach ( $raw_images as $img ) {
		if ( ! is_array( $img ) ) {
			continue;
		}
		$state = isset( $img['state'] ) ? (string) $img['state'] : 'ok';
		if ( 'ok' === $state ) {
			continue;
		}
		$src  = isset( $img['src'] ) ? (string) $img['src'] : '';
		$alt  = array_key_exists( 'alt', $img ) && null !== $img['alt'] ? (string) $img['alt'] : null;
		$skey = isset( $img['s'] ) ? (string) $img['s'] : '';

		$post_id = ekwa_qa_audit_source_post_id( $skey );
		if ( $post_id > 0 ) {
			$by_post[ $post_id ] = ( $by_post[ $post_id ] ?? 0 ) + 1;
		}

		$gkey = $src . '|' . $state . '|' . ( null === $alt ? "\0NULL" : $alt );
		if ( ! isset( $grouped[ $gkey ] ) ) {
			$grouped[ $gkey ] = array(
				'src'      => $src,
				'alt'      => $alt,
				'state'    => $state,
				'found_in' => array(),
			);
			$seen_in[ $gkey ] = array();
		}
		if ( '' !== $skey && ! isset( $seen_in[ $gkey ][ $skey ] ) && isset( $raw_sources[ $skey ] ) && is_array( $raw_sources[ $skey ] ) ) {
			$seen_in[ $gkey ][ $skey ]      = true;
			$grouped[ $gkey ]['found_in'][] = ekwa_qa_audit_format_source( $raw_sources[ $skey ] );
		}
	}

	$lib_items = array();
	$raw_lib   = isset( $raw_library['items'] ) && is_array( $raw_library['items'] ) ? $raw_library['items'] : array();
	foreach ( $raw_lib as $li ) {
		if ( ! is_array( $li ) || ! isset( $li['id'] ) ) {
			continue;
		}
		$lib_items[] = array(
			'id'       => (int) $li['id'],
			'title'    => isset( $li['title'] ) ? (string) $li['title'] : '',
			'url'      => isset( $li['full'] ) ? (string) $li['full'] : '',
			'edit_url' => isset( $li['edit'] ) ? (string) $li['edit'] : '',
			'used_on'  => isset( $li['uses'] ) ? (int) $li['uses'] : 0,
		);
	}

	return array(
		'section' => array(
			'items'               => array_values( $grouped ),
			'counts'              => array(
				'missing'  => (int) ( $raw_counts['missing'] ?? 0 ),
				'empty'    => (int) ( $raw_counts['empty'] ?? 0 ),
				'filename' => (int) ( $raw_counts['filename'] ?? 0 ),
				'ok'       => (int) ( $raw_counts['ok'] ?? 0 ),
			),
			'library_without_alt' => array(
				'total' => (int) ( $raw_library['total'] ?? count( $lib_items ) ),
				'items' => $lib_items,
			),
		),
		'by_post' => $by_post,
	);
}

// ═══════════════════════════════════════════════════════════════════════════════
// 4. SPELLING
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Build the `spelling` section (sources with at least one reported word after
 * the ignore list is applied) and per-post issue counts from
 * `ekwa_site_audit_rest_spelling()`.
 *
 * @return array{section:array,by_post:array<int,int>}
 */
function ekwa_qa_audit_spelling() {
	$raw = function_exists( 'ekwa_site_audit_rest_spelling' )
		? ekwa_qa_audit_response_data( ekwa_site_audit_rest_spelling() )
		: array();

	$raw_sources = isset( $raw['sources'] ) && is_array( $raw['sources'] ) ? $raw['sources'] : array();
	$raw_dict    = isset( $raw['dictionary'] ) && is_array( $raw['dictionary'] ) ? $raw['dictionary'] : array();

	$sources_total   = 0;
	$sources_checked = 0;
	$sources_stale   = 0;
	$items           = array();
	$by_post         = array();

	foreach ( $raw_sources as $src ) {
		if ( ! is_array( $src ) ) {
			continue;
		}
		++$sources_total;
		if ( ! isset( $src['result'] ) || ! is_array( $src['result'] ) ) {
			continue;
		}
		++$sources_checked;
		$result = $src['result'];
		$stale  = ! empty( $result['stale'] );
		if ( $stale ) {
			++$sources_stale;
		}

		$raw_issues = isset( $result['issues'] ) && is_array( $result['issues'] ) ? $result['issues'] : array();
		$words      = array();
		foreach ( $raw_issues as $issue ) {
			if ( ! is_array( $issue ) || empty( $issue['w'] ) ) {
				continue;
			}
			$words[] = array(
				'word'       => (string) $issue['w'],
				'suggestion' => isset( $issue['s'] ) ? (string) $issue['s'] : '',
				'context'    => isset( $issue['c'] ) ? (string) $issue['c'] : '',
			);
		}

		if ( ! $words ) {
			continue;
		}

		$formatted = ekwa_qa_audit_format_source( $src );
		$items[]   = array(
			'title'       => $formatted['title'],
			'type'        => $formatted['type'],
			'edit_url'    => $formatted['edit_url'],
			'view_url'    => $formatted['view_url'],
			'checked_gmt' => ekwa_qa_audit_gmt_from_timestamp( $result['t'] ?? 0 ),
			'stale'       => $stale,
			'words'       => $words,
		);

		$post_id = ekwa_qa_audit_source_post_id( (string) ( $src['key'] ?? '' ) );
		if ( $post_id > 0 ) {
			$by_post[ $post_id ] = count( $words );
		}
	}

	$ignore_list = array();
	foreach ( $raw_dict as $w ) {
		if ( is_scalar( $w ) && '' !== (string) $w ) {
			$ignore_list[] = (string) $w;
		}
	}

	return array(
		'section' => array(
			'sources_total'   => $sources_total,
			'sources_checked' => $sources_checked,
			'sources_stale'   => $sources_stale,
			'items'           => $items,
			'ignore_list'     => $ignore_list,
		),
		'by_post' => $by_post,
	);
}
