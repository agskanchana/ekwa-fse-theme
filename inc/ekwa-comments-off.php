<?php
/**
 * Comments are off.
 *
 * Ekwa sites do not take comments: the forms only collected spam. So nothing
 * on the site accepts a comment or a pingback, nothing shows one, and the
 * admin screens for them are out of the menu — whatever a post's own
 * "Allow comments" says.
 *
 *  - Nothing is deleted or changed in the database. Comments already there are
 *    kept, and wp-admin/edit-comments.php still opens by its address.
 *  - Editor notes stay (WordPress 6.9+). WordPress stores them as comments,
 *    but they are messages between the people editing a page: they do not ask
 *    comments_open(), and their REST route stays for everyone logged in.
 *  - WooCommerce product reviews stay: products keep the shop's own setting.
 *
 * A site that does want comments keeps them with one line in its child theme:
 *     add_filter( 'ekwa_comments_off', '__return_false' );
 *
 * @package ekwa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether comments are off, on the whole site or for one post.
 *
 * @param int|WP_Post|null $post The post being asked about, if any.
 * @return bool
 */
function ekwa_comments_off( $post = null ) {
	if ( ! apply_filters( 'ekwa_comments_off', true ) ) {
		return false;
	}
	return ! $post || 'product' !== get_post_type( $post );
}

/**
 * No post takes comments or pingbacks: the form, the REST route, XML-RPC and
 * wp-comments-post.php all ask this.
 *
 * @param bool             $open Whether the post takes them.
 * @param int|WP_Post|null $post Post ID.
 * @return bool
 */
function ekwa_comments_closed( $open, $post = null ) {
	return ekwa_comments_off( $post ) ? false : $open;
}
add_filter( 'comments_open', 'ekwa_comments_closed', 99, 2 );
add_filter( 'pings_open', 'ekwa_comments_closed', 99, 2 );

/**
 * Every post has no comments to show. With comments closed and none to count,
 * WordPress' own comments block prints nothing at all.
 *
 * @param int|string $count Number of comments.
 * @param int        $post  Post ID.
 * @return int|string
 */
function ekwa_comments_none( $count, $post = 0 ) {
	return ekwa_comments_off( $post ) ? 0 : $count;
}
add_filter( 'get_comments_number', 'ekwa_comments_none', 99, 2 );

/**
 * The list a classic comments template prints.
 *
 * @param array $comments Comments of the post.
 * @param int   $post     Post ID.
 * @return array
 */
function ekwa_comments_list_none( $comments, $post = 0 ) {
	return ekwa_comments_off( $post ) ? array() : $comments;
}
add_filter( 'comments_array', 'ekwa_comments_list_none', 99, 2 );

/**
 * Two blocks print comments without asking whether they are open: the list of
 * the newest ones, and a bare "0".
 *
 * @param string|null $html  What to print instead of the block.
 * @param array       $block Parsed block.
 * @return string|null
 */
function ekwa_comments_hide_blocks( $html, $block ) {
	$names = array( 'core/latest-comments', 'core/post-comments-count' );
	if ( in_array( $block['blockName'] ?? '', $names, true ) && ekwa_comments_off() ) {
		return '';
	}
	return $html;
}
add_filter( 'pre_render_block', 'ekwa_comments_hide_blocks', 10, 2 );

/**
 * No post type offers comments, so the editor has no Discussion panel and the
 * lists have no comments column.
 */
function ekwa_comments_drop_support() {
	if ( ! ekwa_comments_off() ) {
		return;
	}
	foreach ( get_post_types_by_support( array( 'comments', 'trackbacks' ), 'or' ) as $type ) {
		if ( 'product' !== $type ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	}
}
add_action( 'wp_loaded', 'ekwa_comments_drop_support' );

/** The Comments screen leaves the admin menu… */
function ekwa_comments_admin_menu() {
	if ( ekwa_comments_off() ) {
		remove_menu_page( 'edit-comments.php' );
	}
}
add_action( 'admin_menu', 'ekwa_comments_admin_menu', 999 );

/**
 * …and the bar at the top.
 *
 * @param WP_Admin_Bar $bar The bar.
 */
function ekwa_comments_admin_bar( $bar ) {
	if ( ekwa_comments_off() ) {
		$bar->remove_node( 'comments' );
	}
}
add_action( 'admin_bar_menu', 'ekwa_comments_admin_bar', 999 );

/** The two places the Dashboard screen mentions them. */
function ekwa_comments_dashboard_css() {
	if ( ekwa_comments_off() ) {
		echo '<style>#dashboard_right_now .comment-count,#dashboard_right_now .comment-mod-count,#dashboard_activity #latest-comments{display:none}</style>' . "\n";
	}
}
add_action( 'admin_head-index.php', 'ekwa_comments_dashboard_css' );

/**
 * No link to a comments feed in the page's head.
 *
 * @param bool $show Whether WordPress prints it.
 * @return bool
 */
function ekwa_comments_no_feed_link( $show ) {
	return ekwa_comments_off() ? false : $show;
}
add_filter( 'feed_links_show_comments_feed', 'ekwa_comments_no_feed_link', 99 );

/** A comments feed's address leads to the page it belonged to. */
function ekwa_comments_feed_redirect() {
	if ( ! is_comment_feed() || ! ekwa_comments_off( is_singular() ? get_queried_object_id() : null ) ) {
		return;
	}
	$to = is_singular() ? get_permalink( get_queried_object_id() ) : '';
	wp_safe_redirect( $to ? $to : home_url( '/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'ekwa_comments_feed_redirect', 1 );

/**
 * Visitors cannot read old comments through the REST API either. Everyone
 * logged in keeps the route: the editor's notes live there.
 *
 * @param array $endpoints REST routes.
 * @return array
 */
function ekwa_comments_rest_hide( $endpoints ) {
	if ( is_user_logged_in() || ! ekwa_comments_off() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/comments' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'ekwa_comments_rest_hide' );
