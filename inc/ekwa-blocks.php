<?php
/**
 * Ekwa Theme Blocks.
 *
 * Block registration and server-side render callbacks.
 *
 * @package ekwa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve a block's source directory, preferring the active child theme.
 *
 * Any Ekwa block can be overridden by copying blocks/<slug>/ into the child
 * theme: when the child holds that folder's block.json, the block registers from
 * the child copy — so its block.json (attributes/supports) plus its style.css,
 * view.js and editor JS (resolved child-first in ekwa_inline_read() and the
 * editor-script registration) survive parent-theme updates. The parent's
 * render_callback is always kept, so dynamic blocks' server output stays
 * parent-controlled. Blocks with no child copy are unaffected.
 *
 * @param string $slug Block folder name, e.g. 'ekwa-button'.
 * @return string Absolute path to the block directory to register.
 */
function ekwa_block_dir( $slug ) {
	if ( get_stylesheet_directory() !== get_template_directory() ) {
		$child = get_stylesheet_directory() . '/blocks/' . $slug;
		if ( file_exists( $child . '/block.json' ) ) {
			return $child;
		}
	}
	return get_template_directory() . '/blocks/' . $slug;
}

/**
 * Register custom blocks and their editor scripts.
 */
function ekwa_register_blocks() {
	wp_register_script(
		'ekwa-conditional-editor',
		get_theme_file_uri( 'assets/js/ekwa-conditional-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-data' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-conditional' ),
		array(
			'render_callback' => 'ekwa_render_conditional_block',
		)
	);

	// Google Map block.
	wp_register_script(
		'ekwa-map-editor',
		get_theme_file_uri( 'assets/js/ekwa-map-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-map-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-map' ),
		array(
			'render_callback' => 'ekwa_render_map_block',
		)
	);

	// Elfsight Review block (platform.js is loaded on first user interaction).
	wp_register_script(
		'ekwa-elfsight-review-editor',
		get_theme_file_uri( 'assets/js/ekwa-elfsight-review-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-elfsight-review-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-elfsight-review' ),
		array(
			'render_callback' => 'ekwa_render_elfsight_review_block',
		)
	);

	// The full Font Awesome icon list for every icon picker (generated from the
	// bundled all.min.css + webfonts) and its search helper. Registered here
	// on init so the admin pickers (ekwa-admin-js) can depend on it too.
	wp_register_script(
		'ekwa-fa-icon-data',
		get_template_directory_uri() . '/assets/fontawesome/icons.js',
		array(),
		filemtime( get_template_directory() . '/assets/fontawesome/icons.js' ),
		true
	);
	wp_register_script(
		'ekwa-icon-library',
		get_template_directory_uri() . '/assets/js/ekwa-icon-library.js',
		array( 'ekwa-fa-icon-data' ),
		filemtime( get_template_directory() . '/assets/js/ekwa-icon-library.js' ),
		true
	);

	// Icon block (standalone FA icon element).
	wp_register_script(
		'ekwa-icon-editor',
		get_theme_file_uri( 'assets/js/ekwa-icon-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-link-source-control', 'ekwa-inline-style-control', 'ekwa-icon-library' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-icon-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-icon' ),
		array(
			'render_callback' => 'ekwa_render_icon_block',
		)
	);

	// Inline FA icon format (inserted into RichText blocks via toolbar).
	wp_register_script(
		'ekwa-icon-format',
		get_theme_file_uri( 'assets/js/ekwa-icon-format.js' ),
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-icon-library' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	// Inline Appointment Link format (RichText equivalent of the block-level
	// Link Source "Appointment URL" option — see ekwa-appointment-link-format.js).
	// Depends on ekwa-link-source-control so the ekwaBlockData localization
	// (appointmentUrl, for the editor-preview href) is guaranteed to have
	// loaded first.
	wp_register_script(
		'ekwa-appointment-link-format',
		get_theme_file_uri( 'assets/js/ekwa-appointment-link-format.js' ),
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-link-source-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-appointment-link-format.js' ) ),
		true
	);

	// Phone number block.
	wp_register_script(
		'ekwa-phone-editor',
		get_theme_file_uri( 'assets/js/ekwa-phone-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-phone' ),
		array(
			'render_callback' => 'ekwa_render_phone_block',
		)
	);

	// Address block.
	wp_register_script(
		'ekwa-address-editor',
		get_theme_file_uri( 'assets/js/ekwa-address-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-address' ),
		array(
			'render_callback' => 'ekwa_render_address_block',
		)
	);

	// Working Hours block.
	wp_register_script(
		'ekwa-hours-editor',
		get_theme_file_uri( 'assets/js/ekwa-hours-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-hours' ),
		array(
			'render_callback' => 'ekwa_render_hours_block',
		)
	);

	// Copyright block.
	wp_register_script(
		'ekwa-copyright-editor',
		get_theme_file_uri( 'assets/js/ekwa-copyright-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-copyright' ),
		array(
			'render_callback' => 'ekwa_render_copyright_block',
		)
	);

	// SVG Logo block — renders the SVG markup stored in Settings → Branding.
	wp_register_script(
		'ekwa-svg-logo-editor',
		get_theme_file_uri( 'assets/js/ekwa-svg-logo-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-svg-logo' ),
		array(
			'render_callback' => 'ekwa_render_svg_logo_block',
		)
	);

	// Inline SVG block — arbitrary sanitized SVG markup (Mockup Converter target).
	wp_register_script(
		'ekwa-svg-editor',
		get_theme_file_uri( 'assets/js/ekwa-svg-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-svg-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-svg' ),
		array(
			'render_callback' => 'ekwa_render_svg_block',
		)
	);

	// Social Icons block.
	wp_register_script(
		'ekwa-social-editor',
		get_theme_file_uri( 'assets/js/ekwa-social-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'wp-api-fetch' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-social' ),
		array(
			'render_callback' => 'ekwa_render_social_block',
		)
	);

	// Sitemap block.
	wp_register_script(
		'ekwa-sitemap-editor',
		get_theme_file_uri( 'assets/js/ekwa-sitemap-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-sitemap' ),
		array(
			'render_callback' => 'ekwa_render_sitemap_block',
		)
	);

	// Search block.
	wp_register_script(
		'ekwa-search-editor',
		get_theme_file_uri( 'assets/js/ekwa-search-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-search' ),
		array(
			'render_callback' => 'ekwa_render_search_block',
		)
	);

	// Scroll-to-top block.
	wp_register_script(
		'ekwa-scroll-top-editor',
		get_theme_file_uri( 'assets/js/ekwa-scroll-top-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-scroll-top' ),
		array(
			'render_callback' => 'ekwa_render_scroll_top_block',
		)
	);

	// Hamburger menu block (mobile off-canvas nav).
	wp_register_script(
		'ekwa-hamburger-menu-editor',
		get_theme_file_uri( 'assets/js/ekwa-hamburger-menu-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-hamburger-menu' ),
		array(
			'render_callback' => 'ekwa_render_hamburger_menu_block',
		)
	);

	// Header menu block (multi-level desktop nav with optional mega menus).
	wp_register_script(
		'ekwa-header-menu-editor',
		get_theme_file_uri( 'assets/js/ekwa-header-menu-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-header-menu-editor.js' ) ),
		true
	);
	// Front-end CSS/JS for this block is inlined on render — see
	// inc/ekwa-inline-assets.php (blocks/ekwa-header-menu/style.css + view.js).

	register_block_type(
		ekwa_block_dir( 'ekwa-header-menu' ),
		array(
			'render_callback' => 'ekwa_render_header_menu_block',
		)
	);

	// Inner page banner block — DEPRECATED, hidden from the inserter (see
	// blocks/ekwa-inner-banner/block.json). Still registered, and still rendering
	// exactly as before, so every existing page and template keeps working; the
	// replacement is the ekwa/page-banner family registered below.
	wp_register_script(
		'ekwa-inner-banner-editor',
		get_theme_file_uri( 'assets/js/ekwa-inner-banner-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-inner-banner' ),
		array(
			'render_callback' => 'ekwa_render_inner_banner_block',
		)
	);

	// Page banner family — the composable replacement for ekwa/inner-banner.
	// Render callbacks live in inc/ekwa-page-banner.php.
	wp_register_script(
		'ekwa-page-banner-editor',
		get_theme_file_uri( 'assets/js/ekwa-page-banner-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-i18n', 'ekwa-custom-attributes-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-page-banner-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-page-banner' ),
		array(
			'render_callback' => 'ekwa_render_page_banner_block',
		)
	);

	wp_register_script(
		'ekwa-banner-title-editor',
		get_theme_file_uri( 'assets/js/ekwa-banner-title-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'ekwa-custom-attributes-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-banner-title-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-banner-title' ),
		array(
			'render_callback' => 'ekwa_render_banner_title_block',
		)
	);

	wp_register_script(
		'ekwa-breadcrumb-editor',
		get_theme_file_uri( 'assets/js/ekwa-breadcrumb-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'ekwa-custom-attributes-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-breadcrumb-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-breadcrumb' ),
		array(
			'render_callback' => 'ekwa_render_breadcrumb_block',
		)
	);

	// Custom field block (ACF / post meta). See inc/ekwa-field-block.php.
	wp_register_script(
		'ekwa-field-editor',
		get_theme_file_uri( 'assets/js/ekwa-field-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'ekwa-custom-attributes-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-field-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-field' ),
		array(
			'render_callback' => 'ekwa_render_field_block',
		)
	);

	// Page title block (conditional).
	wp_register_script(
		'ekwa-page-title-editor',
		get_theme_file_uri( 'assets/js/ekwa-page-title-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-page-title' ),
		array(
			'render_callback' => 'ekwa_render_page_title_block',
		)
	);

	// Phone dropdown block.
	wp_register_script(
		'ekwa-phone-dropdown-editor',
		get_theme_file_uri( 'assets/js/ekwa-phone-dropdown-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-phone-dropdown' ),
		array(
			'render_callback' => 'ekwa_render_phone_dropdown_block',
		)
	);

	// Address dropdown block.
	wp_register_script(
		'ekwa-address-dropdown-editor',
		get_theme_file_uri( 'assets/js/ekwa-address-dropdown-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-address-dropdown' ),
		array(
			'render_callback' => 'ekwa_render_address_dropdown_block',
		)
	);

	// Mobile dock block (floating bottom bar).
	wp_register_script(
		'ekwa-mobile-dock-editor',
		get_theme_file_uri( 'assets/js/ekwa-mobile-dock-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-mobile-dock' ),
		array(
			'render_callback' => 'ekwa_render_mobile_dock_block',
		)
	);

	// Shared link-source Inspector helper (used by ekwa-link, ekwa-button, ekwa-card-link).
	// wp-block-editor: the "Media File" source opens the media library picker.
	wp_register_script(
		'ekwa-link-source-control',
		get_theme_file_uri( 'assets/js/ekwa-link-source-control.js' ),
		array( 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-html-entities', 'wp-block-editor' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-link-source-control.js' ) ),
		true
	);

	// Shared custom-HTML-attributes Inspector helper (used by ekwa-div, ekwa-text).
	wp_register_script(
		'ekwa-custom-attributes-control',
		get_theme_file_uri( 'assets/js/ekwa-custom-attributes-control.js' ),
		array( 'wp-element', 'wp-components', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-custom-attributes-control.js' ) ),
		true
	);

	// Shared carousel Inspector helper: arrow position, offset, pair gap and
	// custom SVG icons, used by ekwa-carousel and ekwa-related-articles so both
	// blocks expose the same options over the same .ekwa-carousel markup.
	wp_register_script(
		'ekwa-carousel-controls',
		get_theme_file_uri( 'assets/js/ekwa-carousel-controls.js' ),
		array( 'wp-element', 'wp-components', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-carousel-controls.js' ) ),
		true
	);

	// Shared Inline Style Inspector helper (ekwa-link, ekwa-text, ekwa-icon,
	// ekwa-image, ekwa-figure). Holds the mockup's own style attribute, which
	// the converter carries over instead of discarding.
	wp_register_script(
		'ekwa-inline-style-control',
		get_theme_file_uri( 'assets/js/ekwa-inline-style-control.js' ),
		array( 'wp-element', 'wp-components', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-inline-style-control.js' ) ),
		true
	);
	wp_localize_script(
		'ekwa-link-source-control',
		'ekwaBlockData',
		array(
			'appointmentUrl'  => ekwa_get_appointment_url(),
			'apptSettingsUrl' => admin_url( 'themes.php?page=ekwa-settings' ),
		)
	);

	// Card link block (linked card wrapper with InnerBlocks).
	wp_register_script(
		'ekwa-card-link-editor',
		get_theme_file_uri( 'assets/js/ekwa-card-link-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-link-source-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-card-link-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-card-link' ),
		array(
			'render_callback' => 'ekwa_render_card_link_block',
		)
	);

	// Section block (semantic section wrapper with bg image + overlay).
	wp_register_script(
		'ekwa-section-editor',
		get_theme_file_uri( 'assets/js/ekwa-section-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-section' ),
		array(
			'render_callback' => 'ekwa_render_section_block',
		)
	);

	// Container block (centered max-width wrapper).
	wp_register_script(
		'ekwa-container-editor',
		get_theme_file_uri( 'assets/js/ekwa-container-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-container' ),
		array(
			'render_callback' => 'ekwa_render_container_block',
		)
	);

	// Flex block (flexbox container).
	wp_register_script(
		'ekwa-flex-editor',
		get_theme_file_uri( 'assets/js/ekwa-flex-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-flex' ),
		array(
			'render_callback' => 'ekwa_render_flex_block',
		)
	);

	// Grid block (CSS Grid with responsive breakpoints).
	wp_register_script(
		'ekwa-grid-editor',
		get_theme_file_uri( 'assets/js/ekwa-grid-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-grid' ),
		array(
			'render_callback' => 'ekwa_render_grid_block',
		)
	);

	// Carousel block (responsive, ADA-compliant).
	// Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php
	// (blocks/ekwa-carousel/style.css + view.js; also pulled in by
	// ekwa/related-articles in carousel mode).
	wp_register_script(
		'ekwa-carousel-editor',
		get_theme_file_uri( 'assets/js/ekwa-carousel-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-carousel-controls' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-carousel-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-carousel' ),
		array(
			'render_callback' => 'ekwa_render_carousel_block',
		)
	);

	// Button block (clean <a> or <button>).
	wp_register_script(
		'ekwa-button-editor',
		get_theme_file_uri( 'assets/js/ekwa-button-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-link-source-control', 'ekwa-custom-attributes-control', 'ekwa-inline-style-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-button-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-button' ),
		array(
			'render_callback' => 'ekwa_render_button_block',
		)
	);

	// Button Group block (flex wrapper for buttons).
	wp_register_script(
		'ekwa-button-group-editor',
		get_theme_file_uri( 'assets/js/ekwa-button-group-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-button-group' ),
		array(
			'render_callback' => 'ekwa_render_button_group_block',
		)
	);

	// Text block (inline text element — <span>, <small>, etc.).
	wp_register_script(
		'ekwa-text-editor',
		get_theme_file_uri( 'assets/js/ekwa-text-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-custom-attributes-control', 'ekwa-inline-style-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-text-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-text' ),
		array(
			'render_callback' => 'ekwa_render_text_block',
		)
	);

	// Image block (clean <img> — no figure wrapper).
	wp_register_script(
		'ekwa-image-editor',
		get_theme_file_uri( 'assets/js/ekwa-image-editor.js' ),
		// wp-data: the Lightbox panel reads the block's parents to warn about a
		// lightbox image nested inside an ekwa/div that renders as <a>.
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-api-fetch', 'wp-data', 'ekwa-inline-style-control', 'ekwa-link-source-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-image-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-image' ),
		array(
			'render_callback' => 'ekwa_render_image_block',
		)
	);

	// Div block (clean wrapper — any HTML tag, no layout styles).
	wp_register_script(
		'ekwa-div-editor',
		get_theme_file_uri( 'assets/js/ekwa-div-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-data', 'ekwa-link-source-control', 'ekwa-custom-attributes-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-div-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-div' ),
		array(
			'render_callback' => 'ekwa_render_div_block',
		)
	);

	// Figure block (clean <figure> wrapper for image + caption).
	wp_register_script(
		'ekwa-figure-editor',
		get_theme_file_uri( 'assets/js/ekwa-figure-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-custom-attributes-control', 'ekwa-inline-style-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-figure-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-figure' ),
		array(
			'render_callback' => 'ekwa_render_figure_block',
		)
	);

	// Video block (clean <video> — no figure wrapper).
	wp_register_script(
		'ekwa-video-editor',
		get_theme_file_uri( 'assets/js/ekwa-video-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-inline-style-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-video-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-video' ),
		array(
			'render_callback' => 'ekwa_render_video_block',
		)
	);

	// Link block (clean <a> — no button styles).
	wp_register_script(
		'ekwa-link-editor',
		get_theme_file_uri( 'assets/js/ekwa-link-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'ekwa-link-source-control', 'ekwa-custom-attributes-control', 'ekwa-inline-style-control' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-link-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-link' ),
		array(
			'render_callback' => 'ekwa_render_link_block',
		)
	);

	// FAQ block (collapsible Q&A list with FAQPage schema markup).
	wp_register_script(
		'ekwa-faq-editor',
		get_theme_file_uri( 'assets/js/ekwa-faq-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-faq-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-faq' ),
		array(
			'render_callback' => 'ekwa_render_faq_block',
		)
	);

	// FAQ Item child block.
	wp_register_script(
		'ekwa-faq-item-editor',
		get_theme_file_uri( 'assets/js/ekwa-faq-item-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-faq-item-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-faq-item' ),
		array(
			'render_callback' => 'ekwa_render_faq_item_block',
		)
	);

	// FAQ Container block (content-style FAQ: separate question + answer children).
	wp_register_script(
		'ekwa-faq-container-editor',
		get_theme_file_uri( 'assets/js/ekwa-faq-container-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-faq-container-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-faq-container' ),
		array(
			'render_callback' => 'ekwa_render_faq_container_block',
		)
	);

	// FAQ Question child block.
	wp_register_script(
		'ekwa-faq-question-editor',
		get_theme_file_uri( 'assets/js/ekwa-faq-question-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-faq-question-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-faq-question' ),
		array(
			'render_callback' => 'ekwa_render_faq_question_block',
		)
	);

	// FAQ Answer child block.
	wp_register_script(
		'ekwa-faq-answer-editor',
		get_theme_file_uri( 'assets/js/ekwa-faq-answer-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-faq-answer-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-faq-answer' ),
		array(
			'render_callback' => 'ekwa_render_faq_answer_block',
		)
	);

	// Policy Pages block (fetches a remote policy page from policies.ekwa.com,
	// substituting practice values from Ekwa Settings).
	wp_register_script(
		'ekwa-policy-pages-editor',
		get_theme_file_uri( 'assets/js/ekwa-policy-pages-editor.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		filemtime( get_theme_file_path( 'assets/js/ekwa-policy-pages-editor.js' ) ),
		true
	);

	register_block_type(
		ekwa_block_dir( 'ekwa-policy-pages' ),
		array(
			'render_callback' => 'ekwa_render_policy_pages_block',
		)
	);

	// ── Blog Blocks ─────────────────────────────────────────────────────────

	$blog_blocks = array(
		'back-to-category' => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-server-side-render' ) ),
		'read-time'        => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ) ),
		'share-button'     => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ) ),
		'toc'              => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ) ),
		'related-articles' => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'ekwa-carousel-controls' ) ),
		'load-more'        => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ) ),
		'recent-posts'     => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ) ),
		'categories'       => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ) ),
		'related-posts'    => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ) ),
		'reveal'           => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ) ),
		'reveal-hidden'    => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n' ) ),
		'load-more-rows'   => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ) ),
		'load-more-row'    => array( 'deps' => array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n' ) ),
	);

	foreach ( $blog_blocks as $slug => $config ) {
		$handle = 'ekwa-' . $slug . '-editor';
		wp_register_script(
			$handle,
			get_theme_file_uri( 'assets/js/' . $handle . '.js' ),
			$config['deps'],
			filemtime( get_theme_file_path( 'assets/js/' . $handle . '.js' ) ),
			true
		);
		register_block_type(
			ekwa_block_dir( 'ekwa-' . $slug ),
			array(
				'render_callback' => 'ekwa_render_' . str_replace( '-', '_', $slug ) . '_block',
			)
		);
	}
}
add_action( 'init', 'ekwa_register_blocks' );

/**
 * Enqueue editor-only assets: inline format script + picker CSS.
 * The ekwa-editor-css style is also registered via add_editor_style() in
 * functions.php so it loads inside the FSE iframe canvas too.
 */
function ekwa_enqueue_editor_assets() {
	wp_enqueue_script( 'ekwa-icon-format' );
	wp_enqueue_script( 'ekwa-appointment-link-format' );
	wp_enqueue_style(
		'ekwa-editor-css',
		get_template_directory_uri() . '/assets/css/ekwa-editor.css',
		array(),
		wp_get_theme()->get( 'Version' )
	);

	// CodeMirror for the ekwa/div "Section CSS" panel — the same bundled code
	// editor WP uses for Customizer Custom CSS (line numbers, CSS highlighting).
	// Returns false when the user disabled syntax highlighting in their
	// profile; the block then falls back to the plain textarea.
	$code_editor_settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
	$code_editor_global   = 'window.ekwaDivCodeEditor = '
		. wp_json_encode( array( 'settings' => $code_editor_settings ) ) . ';';

	// Attached to both handles that read the global: whichever of the two loads
	// is enough, and the assignment is idempotent when both do.
	foreach ( array( 'ekwa-div-editor', 'ekwa-page-banner-editor' ) as $handle ) {
		wp_add_inline_script( $handle, $code_editor_global, 'before' );
	}
}
add_action( 'enqueue_block_editor_assets', 'ekwa_enqueue_editor_assets' );


/**
 * Server-side render callback for the ekwa/conditional block.
 *
 * Evaluates every condition in order. Returns empty string on the first
 * failing condition so inner block markup is never sent to the browser.
 *
 * Conditions (evaluated in this order):
 *   1. Page visibility   – show/hide on specific page IDs
 *   2. Content type      – post, page, front page, archive, search, 404,
 *                          has related articles (ekwa_related_articles_found)…
 *   3. Device type       – mobile / desktop (wp_is_mobile)
 *   4. User state        – logged-in / logged-out  (+optional role filter)
 *   5. Ad tracking       – adward_number cookie or ?ads URL param
 *   6. Schedule          – site-timezone date-time range
 *   7. Days of week      – restrict to specific days (site timezone)
 *
 * @param  array  $attrs   Block attributes.
 * @param  string $content Rendered InnerBlocks HTML.
 * @return string          $content if conditions pass, '' otherwise.
 */
function ekwa_render_conditional_block( $attrs, $content ) {

	// Attribute defaults.
	$page_visibility   = $attrs['pageVisibility']  ?? 'everywhere';
	$selected_page_ids = array_map( 'intval', $attrs['selectedPageIds'] ?? array() );
	$content_type      = $attrs['contentType']     ?? 'all';
	$device_type       = $attrs['deviceType']      ?? 'all';
	$user_state        = $attrs['userState']        ?? 'all';
	$user_roles        = $attrs['userRoles']        ?? array();
	$ad_tracking_rule  = $attrs['adTracking']       ?? 'all';
	$schedule_enabled  = $attrs['scheduleEnabled']  ?? false;
	$schedule_from     = $attrs['scheduleFrom']     ?? '';
	$schedule_to       = $attrs['scheduleTo']       ?? '';
	$days_of_week      = $attrs['daysOfWeek']       ?? array();

	/* ------------------------------------------------------------------
	 * 1. Page Visibility
	 * ------------------------------------------------------------------ */
	if ( 'show_on' === $page_visibility && ! empty( $selected_page_ids ) ) {
		if ( ! is_page( $selected_page_ids ) ) {
			return '';
		}
	} elseif ( 'hide_on' === $page_visibility && ! empty( $selected_page_ids ) ) {
		if ( is_page( $selected_page_ids ) ) {
			return '';
		}
	}

	/* ------------------------------------------------------------------
	 * 2. Content Type
	 * ------------------------------------------------------------------ */
	switch ( $content_type ) {
		case 'posts_only':
			if ( ! is_singular( 'post' ) ) { return ''; }
			break;
		case 'pages_only':
			if ( ! is_page() ) { return ''; }
			break;
		case 'front_page':
			if ( ! is_front_page() ) { return ''; }
			break;
		case 'archive':
			if ( ! is_archive() ) { return ''; }
			break;
		case 'search':
			if ( ! is_search() ) { return ''; }
			break;
		case '404':
			if ( ! is_404() ) { return ''; }
			break;
		case 'hide_on_posts':
			if ( is_singular( 'post' ) ) { return ''; }
			break;
		case 'hide_on_pages':
			if ( is_page() ) { return ''; }
			break;
		case 'cornerstone_only':
			if ( ! is_singular() ) { return ''; }
			if ( '1' !== (string) get_post_meta( get_the_ID(), '_yoast_wpseo_is_cornerstone', true ) ) { return ''; }
			break;
		case 'cornerstone_or_posts':
			$is_post        = is_singular( 'post' );
			$is_cornerstone = is_singular() && '1' === (string) get_post_meta( get_the_ID(), '_yoast_wpseo_is_cornerstone', true );
			if ( ! $is_post && ! $is_cornerstone ) { return ''; }
			break;
		case 'has_related_articles':
			if ( null === ekwa_related_articles_found() ) { return ''; }
			break;
	}

	/* ------------------------------------------------------------------
	 * 3. Device Type
	 * ------------------------------------------------------------------ */
	if ( 'all' !== $device_type ) {
		$is_mobile = wp_is_mobile();
		if ( 'mobile_only'  === $device_type && ! $is_mobile ) { return ''; }
		if ( 'desktop_only' === $device_type &&   $is_mobile ) { return ''; }
	}

	/* ------------------------------------------------------------------
	 * 4. User State / Roles
	 * ------------------------------------------------------------------ */
	if ( 'logged_in' === $user_state ) {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		// Optional: restrict to specific roles.
		if ( ! empty( $user_roles ) ) {
			$current_user = wp_get_current_user();
			if ( empty( array_intersect( $user_roles, (array) $current_user->roles ) ) ) {
				return '';
			}
		}
	} elseif ( 'logged_out' === $user_state ) {
		if ( is_user_logged_in() ) {
			return '';
		}
	}

	/* ------------------------------------------------------------------
	 * 5. Ad Tracking
	 *    Active when: adward_number cookie is set  OR  ?ads in URL.
	 * ------------------------------------------------------------------ */
	if ( 'all' !== $ad_tracking_rule ) {
		$is_tracking = (
			isset( $_COOKIE['adward_number'] ) ||
			isset( $_GET['ads'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		);
		if ( 'tracking_only'      === $ad_tracking_rule && ! $is_tracking ) { return ''; }
		if ( 'hide_when_tracking' === $ad_tracking_rule &&   $is_tracking ) { return ''; }
	}

	/* ------------------------------------------------------------------
	 * 6. Schedule (site timezone)
	 * ------------------------------------------------------------------ */
	if ( $schedule_enabled ) {
		try {
			$tz  = wp_timezone();
			$now = new DateTime( 'now', $tz );

			if ( $schedule_from ) {
				$from = new DateTime( $schedule_from, $tz );
				if ( $now < $from ) { return ''; }
			}
			if ( $schedule_to ) {
				$to = new DateTime( $schedule_to, $tz );
				if ( $now > $to ) { return ''; }
			}
		} catch ( Exception $e ) {
			// Invalid date string — skip schedule check rather than hiding content.
		}
	}

	/* ------------------------------------------------------------------
	 * 7. Days of Week (site timezone, empty = all days)
	 * ------------------------------------------------------------------ */
	if ( ! empty( $days_of_week ) ) {
		$today = wp_date( 'l' ); // e.g. 'Monday'
		if ( ! in_array( $today, $days_of_week, true ) ) {
			return '';
		}
	}

	/* All conditions passed — output the inner blocks. */
	return $content;
}

/**
 * Server-side render callback for the ekwa/map block.
 *
 * Extracts the src from the saved iframe embed code, validates it is a
 * legitimate Google Maps URL, then outputs a clean, full-width iframe.
 * filter:none is applied so no theme stylesheet can accidentally make it grey.
 *
 * @param  array $attrs  Block attributes (embedCode, height).
 * @return string        HTML output or empty string when no valid src is found.
 */
function ekwa_render_map_block( $attrs ) {
	$embed_code = isset( $attrs['embedCode'] ) ? $attrs['embedCode'] : '';
	$height     = isset( $attrs['height'] )    ? absint( $attrs['height'] ) : 450;
	$colorful   = isset( $attrs['colorful'] )  ? (bool) $attrs['colorful'] : true;
	$filter     = $colorful ? 'none' : 'grayscale(100%)';

	if ( empty( $embed_code ) ) {
		return '';
	}

	// Pull the src attribute out of the raw iframe string.
	if ( ! preg_match( '/src=["\']([^"\']+)["\']/i', $embed_code, $matches ) ) {
		return '';
	}

	$src = esc_url( $matches[1] );

	// Accept Google Maps embed URLs only (security: prevent arbitrary iframe injection).
	if ( ! preg_match( '#^https://www\.google\.com/maps/#', $src ) ) {
		return '';
	}

	$lazy_map  = isset( $attrs['lazyLoad'] ) ? (bool) $attrs['lazyLoad'] : true;
	$lazy_mode = function_exists( 'ekwa_perf_lazy_mode' ) ? ekwa_perf_lazy_mode() : 'native';

	// lazysizes mode + per-block toggle on → use data-src so the iframe
	// doesn't connect to Google until the wrapper enters the viewport.
	// Native mode → loading="lazy". Off → eager.
	if ( $lazy_map && $lazy_mode === 'lazysizes' ) {
		$class_attr   = ' class="lazyload"';
		$src_attrs    = 'src="about:blank" data-src="' . esc_url( $src ) . '"';
		$loading_attr = '';
	} else {
		$class_attr   = '';
		$src_attrs    = 'src="' . esc_url( $src ) . '"';
		$loading_attr = $lazy_map ? ' loading="lazy"' : ' loading="eager"';
	}

	return sprintf(
		'<div class="ekwa-map-wrapper" style="width:100%%;overflow:hidden;">' .
		'<iframe%s %s width="100%%" height="%d" ' .
		'style="border:0;display:block;width:100%%;filter:%s;-webkit-filter:%s;" ' .
		'allowfullscreen=""%s ' .
		'referrerpolicy="no-referrer-when-downgrade" ' .
		'title="%s"></iframe>' .
		'</div>',
		$class_attr,
		$src_attrs,
		$height,
		$filter,
		$filter,
		$loading_attr,
		esc_attr__( 'Google Map', 'ekwa' )
	);
}

/**
 * Server-side render callback for the ekwa/elfsight-review block.
 *
 * Parses the pasted Elfsight embed code, validates the script src against
 * an allowlist, and defers platform.js until the visitor's first interaction
 * (mousemove, scroll, keyboard, touch, or click) via a tiny inline loader —
 * see assets/js/ekwa-elfsight-review.js. No lazysizes dependency.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_elfsight_review_block( $attrs ) {
	$embed = isset( $attrs['embedCode'] ) ? (string) $attrs['embedCode'] : '';
	if ( '' === trim( $embed ) ) {
		return '';
	}

	// Extract the script src from the pasted snippet.
	if ( ! preg_match( '/<script[^>]+src=["\']([^"\']+)["\']/i', $embed, $script_match ) ) {
		return '';
	}
	$script_src = $script_match[1];

	// Security: only allow scripts from the official Elfsight CDN.
	if ( ! preg_match( '#^https://elfsightcdn\.com/#', $script_src ) ) {
		return '';
	}

	// Extract the elfsight-app-{uuid} class from the widget div.
	if ( ! preg_match( '/class=["\'](elfsight-app-[a-f0-9-]+)["\']/i', $embed, $app_match ) ) {
		return '';
	}
	$app_class = $app_match[1];

	// Queue the interaction loader (printed once, deduped, just before </body>).
	ekwa_inline_queue_script( 'assets/js/ekwa-elfsight-review.js' );

	// The loader injects the script at data-elfsight-src on first interaction;
	// data-elfsight-app-lazy keeps Elfsight's own in-view init afterwards.
	return sprintf(
		'<div class="ekwa-elfsight-review" data-elfsight-src="%s">'
		. '<div class="%s" data-elfsight-app-lazy></div>'
		. '</div>',
		esc_url( $script_src ),
		esc_attr( $app_class )
	);
}

/**
 * Server-side render callback for the ekwa/icon block.
 *
 * Outputs: <div class="way-icon"><i class="fa-solid fa-bolt" aria-hidden="true"></i></div>
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_icon_block( $attrs ) {
	$icon_class    = sanitize_text_field( isset( $attrs['iconClass'] )    ? $attrs['iconClass']    : 'fa-solid fa-star' );
	$wrapper_class = isset( $attrs['wrapperClass'] ) ? sanitize_text_field( $attrs['wrapperClass'] ) : 'way-icon';
	$size          = isset( $attrs['size'] ) ? absint( $attrs['size'] ) : 0;
	$color         = sanitize_text_field( isset( $attrs['color'] ) ? $attrs['color'] : '' );
	$align_raw     = isset( $attrs['align'] ) ? $attrs['align'] : '';
	$anchor        = isset( $attrs['anchor'] ) ? sanitize_html_class( $attrs['anchor'] ) : '';
	$url           = ekwa_resolve_block_link_url( $attrs );
	$link_target   = isset( $attrs['linkTarget'] ) ? sanitize_text_field( $attrs['linkTarget'] ) : '';
	$link_rel      = isset( $attrs['linkRel'] )    ? sanitize_text_field( $attrs['linkRel'] )    : '';

	$align = in_array( $align_raw, array( 'left', 'center', 'right' ), true ) ? $align_raw : '';

	$icon_style = '';
	if ( $size )  { $icon_style .= 'font-size:' . $size . 'px;'; }
	if ( $color ) { $icon_style .= 'color:' . esc_attr( $color ) . ';'; }

	// The anchor belongs on the outermost element this block emits. With a
	// wrapper class that's the <div> (below); without one — the shape the
	// converter produces for a bare mockup <i> — it has to ride on the <a> or
	// the <i> itself, or the id is silently dropped.
	$anchor_attr = $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
	$outer_taken = false;

	$icon_attrs  = ' class="' . esc_attr( $icon_class ) . '" aria-hidden="true"';
	$icon_attrs .= ekwa_render_inline_style_attr( $attrs, $icon_style );
	if ( $anchor_attr && '' === $wrapper_class && ! $url ) {
		$icon_attrs .= $anchor_attr;
		$outer_taken = true;
	}

	$icon_html = '<i' . $icon_attrs . '></i>';

	if ( $url ) {
		$target_attr = ( '_blank' === $link_target ) ? ' target="_blank"' : '';
		$rel_parts   = array();
		if ( '_blank' === $link_target ) {
			$rel_parts[] = 'noopener';
			$rel_parts[] = 'noreferrer';
		}
		if ( $link_rel ) {
			$rel_parts[] = $link_rel;
		}
		$rel_attr  = $rel_parts ? ' rel="' . esc_attr( implode( ' ', array_unique( $rel_parts ) ) ) . '"' : '';
		$link_id   = ( $anchor_attr && '' === $wrapper_class ) ? $anchor_attr : '';
		if ( $link_id ) { $outer_taken = true; }
		$icon_html = '<a href="' . esc_url( $url ) . '"' . $link_id . $target_attr . $rel_attr . '>' . $icon_html . '</a>';
	}

	// No wrapper div when wrapperClass is empty — output bare <i> element.
	if ( $wrapper_class === '' ) {
		return $icon_html;
	}

	$wrapper_attrs  = ' class="' . esc_attr( $wrapper_class ) . '"';
	if ( $anchor && ! $outer_taken ) { $wrapper_attrs .= $anchor_attr; }
	if ( $align )   { $wrapper_attrs .= ' style="text-align:' . esc_attr( $align ) . ';"'; }

	return '<div' . $wrapper_attrs . '>' . $icon_html . '</div>';
}

/**
 * Server-side render callback for the ekwa/phone block.
 *
 * Delegates to the shortcode function so rendering logic stays in one place.
 *
 * @param array $attrs Block attributes (camelCase from block.json).
 * @return string
 */
function ekwa_render_phone_block( $attrs ) {
	$shortcode_atts = array(
		'type'         => isset( $attrs['type'] )        ? $attrs['type']                                          : 'new',
		'location'     => isset( $attrs['location'] )    ? $attrs['location']                                      : 1,
		'prefix'       => isset( $attrs['prefix'] )      ? $attrs['prefix']                                        : '',
		'show_prefix'  => isset( $attrs['showPrefix'] )  ? ( $attrs['showPrefix'] ? 'true' : 'false' )             : 'true',
		'show_icon'    => isset( $attrs['showIcon'] )    ? ( $attrs['showIcon'] ? 'true' : 'false' )               : 'true',
		'icon_class'   => isset( $attrs['iconClass'] )   ? $attrs['iconClass']                                     : 'fa-solid fa-phone',
		'country_code' => isset( $attrs['countryCode'] ) ? $attrs['countryCode']                                   : '',
	);

	$html = ekwa_phone_shortcode( $shortcode_atts );
	if ( '' === $html ) {
		return '';
	}

	// Merge editor-supplied Additional CSS class(es) and HTML anchor into the wrapper
	// span. The shortcode itself can't know about them, so we splice them in here.
	$extra_class = isset( $attrs['className'] ) ? trim( (string) $attrs['className'] ) : '';
	$anchor      = isset( $attrs['anchor'] )    ? sanitize_html_class( (string) $attrs['anchor'] ) : '';

	if ( '' !== $extra_class ) {
		$html = preg_replace(
			'/class="ekwa-phone-number"/',
			'class="ekwa-phone-number ' . esc_attr( $extra_class ) . '"',
			$html,
			1
		);
	}
	if ( '' !== $anchor ) {
		$html = preg_replace(
			'/<span class="ekwa-phone-number/',
			'<span id="' . esc_attr( $anchor ) . '" class="ekwa-phone-number',
			$html,
			1
		);
	}

	return $html;
}

/**
 * Server-side render callback for the ekwa/address block.
 *
 * Delegates to the shortcode function so rendering logic stays in one place.
 *
 * @param array $attrs Block attributes (camelCase from block.json).
 * @return string
 */
function ekwa_render_address_block( $attrs ) {
	$shortcode_atts = array(
		'location'   => isset( $attrs['location'] )  ? $attrs['location']                                    : 1,
		'mode'       => isset( $attrs['mode'] )       ? $attrs['mode']                                        : 'full',
		'label'      => isset( $attrs['label'] )      ? $attrs['label']                                       : '',
		'aria_label' => isset( $attrs['ariaLabel'] )  ? $attrs['ariaLabel']                                   : '',
		'show_icon'  => isset( $attrs['showIcon'] )   ? ( $attrs['showIcon'] ? 'true' : 'false' )             : 'true',
		'icon_class' => isset( $attrs['iconClass'] )  ? $attrs['iconClass']                                   : 'fa-solid fa-location-dot',
		'new_tab'    => isset( $attrs['newTab'] )     ? ( $attrs['newTab'] ? 'true' : 'false' )               : 'true',
	);
	return ekwa_address_shortcode( $shortcode_atts );
}

/**
 * Server-side render callback for the ekwa/hours block.
 *
 * @param array $attrs Block attributes (camelCase from block.json).
 * @return string
 */
function ekwa_render_hours_block( $attrs ) {
	$shortcode_atts = array(
		'location'     => isset( $attrs['location'] )    ? $attrs['location']                                        : 1,
		'group'        => isset( $attrs['group'] )        ? $attrs['group']                                          : 'none',
		'show_closed'  => isset( $attrs['showClosed'] )   ? ( $attrs['showClosed']  ? 'true' : 'false' )            : 'true',
		'short_days'   => isset( $attrs['shortDays'] )    ? ( $attrs['shortDays']   ? 'true' : 'false' )            : 'false',
		'show_notes'   => isset( $attrs['showNotes'] )    ? ( $attrs['showNotes']   ? 'true' : 'false' )            : 'true',
		'closed_label' => isset( $attrs['closedLabel'] )  ? $attrs['closedLabel']                                   : 'Closed',
	);
	return ekwa_hours_shortcode( $shortcode_atts );
}

/**
 * Server-side render callback for the ekwa/copyright block.
 *
 * @return string
 */
function ekwa_render_copyright_block() {
	return ekwa_copyright_shortcode();
}

/**
 * Server-side render callback for the ekwa/svg-logo block.
 *
 * Outputs the SVG markup stored in Settings → Branding inline (not as <img>),
 * wrapped in a link to the home page (or a custom URL) by default.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_svg_logo_block( $attrs ) {
	$svg = function_exists( 'ekwa_sanitize_svg_markup' )
		? ekwa_sanitize_svg_markup( get_option( 'ekwa_svg_logo_markup', '' ) )
		: '';

	if ( '' === $svg ) {
		// Nudge editors to configure it; render nothing on the front end.
		if ( current_user_can( 'edit_theme_options' ) ) {
			return '<span class="ekwa-svg-logo ekwa-svg-logo--empty" style="display:inline-block;padding:8px 12px;border:1px dashed #b3b3b3;color:#555;font-size:13px;">'
				. esc_html__( 'Add your logo SVG markup at Settings → Ekwa → Branding.', 'ekwa' )
				. '</span>';
		}
		return '';
	}

	$link_to_home = ! isset( $attrs['linkToHome'] ) || (bool) $attrs['linkToHome'];
	$custom_url   = isset( $attrs['customUrl'] ) ? trim( (string) $attrs['customUrl'] ) : '';
	$aria_label   = isset( $attrs['ariaLabel'] ) ? trim( (string) $attrs['ariaLabel'] ) : '';
	$max_width    = isset( $attrs['maxWidth'] ) ? absint( $attrs['maxWidth'] ) : 0;

	$style = $max_width > 0 ? '--ekwa-logo-max:' . $max_width . 'px;' : '';

	$wrapper = get_block_wrapper_attributes( array(
		'class' => 'ekwa-svg-logo',
		'style' => $style,
	) );

	if ( $link_to_home || '' !== $custom_url ) {
		$href  = '' !== $custom_url ? esc_url( $custom_url ) : esc_url( home_url( '/' ) );
		$label = '' !== $aria_label
			? $aria_label
			: ( '' !== $custom_url ? '' : get_bloginfo( 'name' ) );
		$aria  = '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '';
		return '<a href="' . $href . '"' . $aria . ' ' . $wrapper . '>' . $svg . '</a>';
	}

	$aria = '' !== $aria_label ? ' role="img" aria-label="' . esc_attr( $aria_label ) . '"' : '';
	return '<span' . $aria . ' ' . $wrapper . '>' . $svg . '</span>';
}

/**
 * Server-side render callback for the ekwa/svg block.
 *
 * Outputs arbitrary inline SVG, sanitized on every render (scripts and
 * event handlers stripped), with className/anchor/width/height/aria merged
 * onto the root <svg> element — no wrapper, clean markup.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_svg_block( $attrs ) {
	$raw = isset( $attrs['svg'] ) ? (string) $attrs['svg'] : '';
	$svg = function_exists( 'ekwa_sanitize_svg_markup' ) ? ekwa_sanitize_svg_markup( $raw ) : '';
	if ( '' === trim( $svg ) || false === stripos( $svg, '<svg' ) ) {
		return '';
	}

	$class  = trim( 'ekwa-svg ' . ( isset( $attrs['className'] ) ? (string) $attrs['className'] : '' ) );
	$width  = isset( $attrs['width'] ) ? trim( (string) $attrs['width'] ) : '';
	$height = isset( $attrs['height'] ) ? trim( (string) $attrs['height'] ) : '';
	$aria   = isset( $attrs['ariaLabel'] ) ? trim( (string) $attrs['ariaLabel'] ) : '';
	$anchor = isset( $attrs['anchor'] ) ? trim( (string) $attrs['anchor'] ) : '';

	$style = '';
	if ( '' !== $width ) {
		$style .= 'width:' . $width . ';';
	}
	if ( '' !== $height ) {
		$style .= 'height:' . $height . ';';
	}

	return preg_replace_callback(
		'/<svg\b([^>]*)>/i',
		function ( $m ) use ( $class, $style, $aria, $anchor ) {
			$svg_attrs = $m[1];

			if ( preg_match( '/\bclass="([^"]*)"/i', $svg_attrs, $cm ) ) {
				$svg_attrs = str_replace( $cm[0], 'class="' . esc_attr( trim( $cm[1] . ' ' . $class ) ) . '"', $svg_attrs );
			} else {
				$svg_attrs .= ' class="' . esc_attr( $class ) . '"';
			}

			if ( '' !== $style ) {
				// Author-set size wins over the mockup's inline style.
				$svg_attrs = preg_replace( '/\sstyle="[^"]*"/i', '', $svg_attrs );
				$svg_attrs .= ' style="' . esc_attr( $style ) . '"';
			}

			if ( '' !== $anchor ) {
				$svg_attrs = preg_replace( '/\sid="[^"]*"/i', '', $svg_attrs );
				$svg_attrs .= ' id="' . esc_attr( $anchor ) . '"';
			}

			if ( '' !== $aria ) {
				$svg_attrs .= ' role="img" aria-label="' . esc_attr( $aria ) . '"';
			} elseif ( false === stripos( $svg_attrs, 'aria-' ) && false === stripos( $svg_attrs, 'role=' ) ) {
				$svg_attrs .= ' aria-hidden="true"';
			}

			return '<svg' . $svg_attrs . '>';
		},
		$svg,
		1
	);
}

/**
 * Server-side render callback for the ekwa/social block.
 *
 * Mirrors the [ekwa_social] shortcode output but adds per-icon colour and
 * size support via block attributes.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_social_block( $attrs ) {
	$show_share       = isset( $attrs['showShare'] )       ? (bool) $attrs['showShare']  : true;
	$icon_size        = isset( $attrs['iconSize'] )        ? absint( $attrs['iconSize'] ) : 0;
	$icon_color       = isset( $attrs['iconColor'] )       ? sanitize_hex_color( $attrs['iconColor'] ) : '';
	$icon_colors      = ( isset( $attrs['iconColors'] ) && is_array( $attrs['iconColors'] ) )
		? $attrs['iconColors']
		: array();
	// Share button icon colour: explicit value wins, then falls back to global colour.
	$share_icon_color = isset( $attrs['shareIconColor'] ) ? sanitize_hex_color( $attrs['shareIconColor'] ) : '';
	if ( ! $share_icon_color ) {
		$share_icon_color = $icon_color;
	}

	$links = get_option( 'ekwa_social', array() );
	if ( empty( $links ) || ! is_array( $links ) ) {
		return '';
	}

	static $instance = 0;
	$instance++;
	$uid   = 'ekwa-soc-blk-' . $instance;
	$js_fn = 'ekwaSocBlkToggle' . $instance;

	/* Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php. */
	$out = '';

	$permalink = urlencode( (string) get_permalink() );
	$title     = urlencode( (string) get_the_title() );

	$out .= '<div id="' . esc_attr( $uid ) . '" class="ekwa-social-icons"><div class="social-media">';

	foreach ( $links as $idx => $link ) {
		$link = wp_parse_args( $link, array( 'name' => '', 'link' => '', 'icon' => '' ) );
		if ( empty( $link['link'] ) ) {
			continue;
		}

		$label = ! empty( $link['name'] ) ? esc_attr( $link['name'] ) : esc_attr__( 'Social Media', 'ekwa' );

		// Per-icon colour overrides global colour.
		$color = '';
		if ( ! empty( $icon_colors[ $idx ] ) ) {
			$color = sanitize_hex_color( $icon_colors[ $idx ] );
		} elseif ( $icon_color ) {
			$color = $icon_color;
		}

		$icon_style = '';
		if ( $icon_size ) { $icon_style .= 'font-size:' . $icon_size . 'px;'; }
		if ( $color )     { $icon_style .= 'color:' . esc_attr( $color ) . ';'; }

		$out .= '<a class="sm-icons" aria-label="' . $label . '" rel="noopener noreferrer" target="_blank" href="' . esc_url( $link['link'] ) . '">';
		if ( ! empty( $link['icon'] ) ) {
			$style_attr = $icon_style ? ' style="' . esc_attr( $icon_style ) . '"' : '';
			$out .= '<i class="' . esc_attr( $link['icon'] ) . '"' . $style_attr . '></i>';
		}
		$out .= '</a>';
	}

	if ( $show_share ) {
		$share_icon_style = '';
		if ( $icon_size )        { $share_icon_style .= 'font-size:' . $icon_size . 'px;'; }
		if ( $share_icon_color ) { $share_icon_style .= 'color:' . esc_attr( $share_icon_color ) . ';'; }
		$share_icon_attr = $share_icon_style ? ' style="' . esc_attr( $share_icon_style ) . '"' : '';

		$out .= '<button class="addthis" aria-label="' . esc_attr__( 'Toggle Share', 'ekwa' ) . '" onclick="' . esc_js( $js_fn ) . '()" type="button">'
			. '<i class="fa-solid fa-share-nodes"' . $share_icon_attr . '></i>'
			. '<span class="hide">' . esc_html__( 'Share', 'ekwa' ) . '</span>'
			. '<div id="share-toggle-' . esc_attr( $uid ) . '" class="share-toggle">'
			. '<a aria-label="' . esc_attr__( 'Share on Facebook', 'ekwa' ) . '" class="share-facebook" rel="noopener noreferrer"'
			. ' href="https://www.facebook.com/sharer/sharer.php?u=' . $permalink . '&amp;t=' . $title . '"'
			. ' onclick="window.open(this.href,\'\',\'menubar=no,toolbar=no,resizable=yes,scrollbars=yes,height=300,width=600\');return false;"'
			. ' target="_blank"><i class="fa-brands fa-facebook-f"></i></a>'
			. '<a aria-label="' . esc_attr__( 'Share on X / Twitter', 'ekwa' ) . '" class="share-twit" rel="noopener noreferrer"'
			. ' href="https://twitter.com/share?url=' . $permalink . '&amp;text=' . $title . '"'
			. ' onclick="window.open(this.href,\'\',\'menubar=no,toolbar=no,resizable=yes,scrollbars=yes,height=300,width=600\');return false;"'
			. ' target="_blank"><i class="fa-brands fa-x-twitter"></i></a>'
			. '<a aria-label="' . esc_attr__( 'Share on Pinterest', 'ekwa' ) . '" class="share-pinterest" rel="noopener noreferrer"'
			. ' href="https://www.pinterest.com/pin/create/button/?url=' . $permalink . '"'
			. ' target="_blank"><i class="fa-brands fa-pinterest-p"></i></a>'
			. '</div>'
			. '</button>';

		$out .= '<script>function ' . esc_js( $js_fn ) . '(){'
			. 'var el=document.getElementById("share-toggle-' . esc_js( $uid ) . '");'
			. 'if(el){el.classList.toggle("active");}'
			. '}</script>';
	}

	$out .= '</div></div>';
	return $out;
}

/**
 * Server-side render callback for the ekwa/sitemap block.
 *
 * Outputs a collapsible, hierarchical page tree with "Collapse All / Expand All"
 * controls. Toggle behaviour is handled by a small vanilla-JS snippet injected
 * inline — no jQuery required. Can pull from all published pages (default) or
 * from a WordPress nav menu when useMenu is true.
 *
 * @param array $attrs Block attributes.
 * @return string HTML output.
 */
function ekwa_render_sitemap_block( $attrs ) {

	/* ---- Attribute parsing ---- */
	$title           = sanitize_text_field( $attrs['title']           ?? '' );
	$columns         = max( 1, min( 4, absint( $attrs['columns']      ?? 1 ) ) );
	$sort_by         = sanitize_key( $attrs['sortBy']                 ?? 'menu_order' );
	$sort_order      = strtoupper( $attrs['sortOrder']                ?? 'ASC' );
	$exclude_raw     = $attrs['excludeIds']                           ?? '';
	$show_desc       = (bool) ( $attrs['showDescription']             ?? false );
	$show_date       = (bool) ( $attrs['showDate']                    ?? false );
	$show_controls   = (bool) ( $attrs['showControls']                ?? true );
	$start_collapsed = (bool) ( $attrs['startCollapsed']              ?? true );
	$use_menu        = (bool) ( $attrs['useMenu']                     ?? true );
	$menu_slug       = sanitize_text_field( $attrs['menuSlug']        ?? 'sitemap' );
	$link_color      = sanitize_hex_color( $attrs['linkColor']        ?? '' );
	$ctrl_color      = sanitize_hex_color( $attrs['controlColor']     ?? '' );
	$anchor          = sanitize_html_class( $attrs['anchor']          ?? '' );

	$valid_sort = array( 'menu_order', 'title', 'date', 'modified', 'ID' );
	if ( ! in_array( $sort_by, $valid_sort, true ) ) {
		$sort_by = 'menu_order';
	}
	$sort_order = in_array( $sort_order, array( 'ASC', 'DESC' ), true ) ? $sort_order : 'ASC';

	/* ---- Build normalised tree ---- */
	$tree = $use_menu
		? ekwa_sitemap_menu_tree( $menu_slug )
		: ekwa_sitemap_page_tree( $sort_by, $sort_order, $exclude_raw );

	if ( empty( $tree ) ) {
		return '';
	}

	/* ---- Shared CSS — printed once per page ---- */
	global $ekwa_sitemap_css_done;
	$out = '';
	if ( empty( $ekwa_sitemap_css_done ) ) {
		$ekwa_sitemap_css_done = true;
		$out .= '<style id="ekwa-sitemap-css">'
			/* Controls (Collapse All | Expand All) */
			. '.ekwa-sitemap__controls{margin-bottom:12px;font-weight:700}'
			. '.ekwa-sitemap__controls a{'
			. 'color:var(--ekwa-sm-ctrl,var(--ekwa-sm-link,inherit));'
			. 'text-decoration:none;cursor:pointer}'
			. '.ekwa-sitemap__controls a:hover{text-decoration:underline}'
			. '.ekwa-sitemap__title{margin-bottom:16px}'
			/* Lists — dotted vertical line via background-image (border-left is unreliable across themes) */
			. '.ekwa-sitemap__list,.ekwa-sitemap__children{'
			. 'list-style:none!important;margin:0;'
			. 'margin-left:8px;padding-left:18px;position:relative;'
			. 'background-image:linear-gradient(to bottom,#888 50%,transparent 50%);'
			. 'background-size:1px 4px;'
			. 'background-repeat:repeat-y;'
			. 'background-position:0 0}'
			/* Item row */
			. '.ekwa-sitemap__item{'
			. 'position:relative;padding:2px 0;line-height:1.8}'
			/* Horizontal dotted connector from the vertical line to the row */
			. '.ekwa-sitemap__list>.ekwa-sitemap__item::before,'
			. '.ekwa-sitemap__children>.ekwa-sitemap__item::before{'
			. 'content:"";position:absolute;left:-18px;top:.95em;'
			. 'width:18px;height:1px;'
			. 'background-image:linear-gradient(to right,#888 50%,transparent 50%);'
			. 'background-size:4px 1px;background-repeat:repeat-x}'
			/* Mask the trailing piece of vertical line below the last item\'s centre */
			. '.ekwa-sitemap__list>.ekwa-sitemap__item:last-child::after,'
			. '.ekwa-sitemap__children>.ekwa-sitemap__item:last-child::after{'
			. 'content:"";position:absolute;left:-19px;top:calc(.95em + 1px);bottom:0;'
			. 'width:3px;background:#fff;z-index:1}'
			/* Inner row: toggle (or spacer) + link */
			. '.ekwa-sitemap__item-inner{'
			. 'display:inline-flex;align-items:center;gap:4px;'
			. 'padding-right:2px;position:relative}'
			/* +/- toggle box (classic treeview look) */
			. '.ekwa-sitemap__toggle{'
			. 'display:inline-flex;align-items:center;justify-content:center;'
			. 'width:13px;height:13px;min-width:13px;'
			. 'border:1px solid #888;background:#fff;color:#333;'
			. 'font-size:11px;line-height:1;cursor:pointer;padding:0;'
			. 'font-family:monospace;font-weight:700;flex-shrink:0;'
			. 'border-radius:0;margin-right:4px}'
			. '.ekwa-sitemap__toggle:hover{background:#f0f0f0}'
			/* Link styling */
			. '.ekwa-sitemap__link{'
			. 'color:var(--ekwa-sm-link,inherit);text-decoration:none}'
			. '.ekwa-sitemap__link:hover{text-decoration:underline}'
			/* Description / date */
			. '.ekwa-sitemap__desc{'
			. 'font-size:.85em;color:#666;margin:0 0 2px 19px;'
			. 'padding:0;line-height:1.4}'
			. '.ekwa-sitemap__date{'
			. 'font-size:.8em;color:#999;margin-left:4px}'
			. '</style>';
	}

	/* ---- Unique wrapper ID ---- */
	static $sm_n = 0;
	++$sm_n;
	$uid = $anchor ?: 'ekwa-sitemap-' . $sm_n;

	/* ---- Wrapper opening tag ---- */
	$wrapper_class = 'ekwa-sitemap';
	if ( $columns > 1 ) {
		$wrapper_class .= ' ekwa-sitemap--cols-' . $columns;
	}
	$wrapper_style = '';
	if ( $link_color ) {
		$wrapper_style .= '--ekwa-sm-link:' . esc_attr( $link_color ) . ';';
	}
	if ( $ctrl_color ) {
		$wrapper_style .= '--ekwa-sm-ctrl:' . esc_attr( $ctrl_color ) . ';';
	}

	$out .= '<nav id="' . esc_attr( $uid ) . '"'
		. ' class="' . esc_attr( $wrapper_class ) . '"'
		. ( $wrapper_style ? ' style="' . $wrapper_style . '"' : '' )
		. ' aria-label="' . esc_attr__( 'Site Map', 'ekwa' ) . '">';

	if ( $title ) {
		$out .= '<h2 class="ekwa-sitemap__title">' . esc_html( $title ) . '</h2>';
	}

	if ( $show_controls ) {
		$out .= '<div class="ekwa-sitemap__controls">'
			. '<a class="ekwa-sitemap__btn-collapse" href="#">'
			. esc_html__( 'Collapse All', 'ekwa' )
			. '</a>'
			. ' | '
			. '<a class="ekwa-sitemap__btn-expand" href="#">'
			. esc_html__( 'Expand All', 'ekwa' )
			. '</a>'
			. '</div>';
	}

	/* ---- Recursive renderer (unlimited depth) ---- */
	$render = null;
	$render = function ( $nodes ) use ( &$render, $show_desc, $show_date ) {
		$html = '';
		foreach ( $nodes as $node ) {
			$has_kids = ! empty( $node['children'] );
			$html    .= '<li class="ekwa-sitemap__item'
				. ( $has_kids ? ' ekwa-sitemap__item--has-children' : '' )
				. '">';

			/* Inner row: (toggle injected by JS) + link + optional date */
			$html .= '<span class="ekwa-sitemap__item-inner">'
				. '<a class="ekwa-sitemap__link" href="' . esc_url( $node['url'] ) . '">'
				. esc_html( $node['title'] )
				. '</a>';

			if ( $show_date && ! empty( $node['date_display'] ) ) {
				$html .= '<time class="ekwa-sitemap__date"'
					. ' datetime="' . esc_attr( $node['date_iso'] ) . '">'
					. esc_html( $node['date_display'] )
					. '</time>';
			}

			$html .= '</span>';

			/* Optional description (below the row) */
			if ( $show_desc && ! empty( $node['excerpt'] ) ) {
				$html .= '<p class="ekwa-sitemap__desc">'
					. esc_html( $node['excerpt'] )
					. '</p>';
			}

			if ( $has_kids ) {
				$html .= '<ul class="ekwa-sitemap__children">';
				$html .= $render( $node['children'] );
				$html .= '</ul>';
			}

			$html .= '</li>';
		}
		return $html;
	};

	$out .= '<ul class="ekwa-sitemap__list">';
	$out .= $render( $tree );
	$out .= '</ul>';

	/* Column styles (scoped to this instance) */
	if ( $columns > 1 ) {
		$out .= '<style>'
			. '#' . esc_attr( $uid ) . '>.ekwa-sitemap__list{'
			. 'columns:' . $columns . ';column-gap:2em}'
			. '#' . esc_attr( $uid ) . '>.ekwa-sitemap__list>.ekwa-sitemap__item{'
			. 'break-inside:avoid;page-break-inside:avoid}'
			. '</style>';
	}

	$out .= '</nav>';

	/* ---- Inline JS: collapsible tree + controls ---- */
	$sc = $start_collapsed ? 'true' : 'false';

	$out .= '<script>(function(id,sc){'

		/* Locate root */
		. 'var root=document.getElementById(id);if(!root)return;'

		/* Add toggle button to every item that has children */
		. 'root.querySelectorAll(".ekwa-sitemap__item--has-children").forEach(function(li){'
		. 'var inner=li.querySelector(":scope>.ekwa-sitemap__item-inner");'
		. 'var ul=li.querySelector(":scope>.ekwa-sitemap__children");'
		. 'if(!inner||!ul)return;'
		. 'var btn=document.createElement("button");'
		. 'btn.className="ekwa-sitemap__toggle";btn.type="button";'
		. 'if(sc){'
		. 'ul.style.display="none";'
		. 'btn.textContent="+";btn.setAttribute("aria-expanded","false");'
		. '}else{'
		. 'btn.textContent="\u2212";btn.setAttribute("aria-expanded","true");'
		. '}'
		. 'btn.addEventListener("click",function(e){'
		. 'e.preventDefault();'
		. 'var open=ul.style.display!=="none";'
		. 'ul.style.display=open?"none":"";'
		. 'btn.textContent=open?"+":"\u2212";'
		. 'btn.setAttribute("aria-expanded",open?"false":"true");'
		. '});'
		. 'inner.insertBefore(btn,inner.firstChild);'
		. '});'

		/* Collapse All */
		. 'var ca=root.querySelector(".ekwa-sitemap__btn-collapse");'
		. 'if(ca)ca.addEventListener("click",function(e){'
		. 'e.preventDefault();'
		. 'root.querySelectorAll(".ekwa-sitemap__children")'
		. '.forEach(function(u){u.style.display="none";});'
		. 'root.querySelectorAll(".ekwa-sitemap__toggle")'
		. '.forEach(function(b){b.textContent="+";b.setAttribute("aria-expanded","false");});'
		. '});'

		/* Expand All */
		. 'var ea=root.querySelector(".ekwa-sitemap__btn-expand");'
		. 'if(ea)ea.addEventListener("click",function(e){'
		. 'e.preventDefault();'
		. 'root.querySelectorAll(".ekwa-sitemap__children")'
		. '.forEach(function(u){u.style.display="";});'
		. 'root.querySelectorAll(".ekwa-sitemap__toggle")'
		. '.forEach(function(b){b.textContent="\u2212";b.setAttribute("aria-expanded","true");});'
		. '});'

		. '})(' . wp_json_encode( $uid ) . ',' . $sc . ');</script>';

	return $out;
}

/**
 * Build a normalised tree from published WordPress pages.
 *
 * Each node: [ title, url, excerpt, date_display, date_iso, children[] ]
 *
 * @param string $sort_by    get_pages sort_column value.
 * @param string $sort_order ASC or DESC.
 * @param string $exclude_raw Comma-separated page IDs to exclude.
 * @return array
 */
function ekwa_sitemap_page_tree( $sort_by, $sort_order, $exclude_raw ) {
	$exclude = array();
	if ( $exclude_raw ) {
		$exclude = array_values(
			array_filter( array_map( 'absint', array_map( 'trim', explode( ',', $exclude_raw ) ) ) )
		);
	}

	$sort_column = ( 'menu_order' === $sort_by ) ? 'menu_order,post_title' : $sort_by;

	$pages = get_pages(
		array(
			'sort_column'  => $sort_column,
			'sort_order'   => $sort_order,
			'hierarchical' => true,
			'exclude'      => $exclude,
			'post_status'  => 'publish',
		)
	);

	if ( empty( $pages ) ) {
		return array();
	}

	$exclude_set = array_flip( $exclude );

	$build = null;
	$build = function ( $pages, $parent_id ) use ( &$build, $exclude_set ) {
		$nodes = array();
		foreach ( $pages as $page ) {
			if ( (int) $page->post_parent !== $parent_id ) {
				continue;
			}
			if ( isset( $exclude_set[ $page->ID ] ) ) {
				continue;
			}
			$nodes[] = array(
				'title'        => $page->post_title,
				'url'          => get_permalink( $page->ID ),
				'excerpt'      => $page->post_excerpt,
				'date_display' => get_the_modified_date( '', $page ),
				'date_iso'     => get_the_modified_date( 'c', $page ),
				'children'     => $build( $pages, $page->ID ),
			);
		}
		return $nodes;
	};

	return $build( $pages, 0 );
}

/**
 * Build a normalised tree from a WordPress nav menu.
 *
 * @param string $menu_slug Menu slug or location slug.
 * @return array
 */
function ekwa_sitemap_menu_tree( $menu_slug ) {
	// Accept both menu slugs and registered theme location slugs.
	$menu_obj = wp_get_nav_menu_object( $menu_slug );

	if ( ! $menu_obj ) {
		// Fall back to a theme location.
		$locations = get_nav_menu_locations();
		if ( isset( $locations[ $menu_slug ] ) ) {
			$menu_obj = wp_get_nav_menu_object( $locations[ $menu_slug ] );
		}
	}

	if ( ! $menu_obj ) {
		return array();
	}

	$items = wp_get_nav_menu_items( $menu_obj->term_id );
	if ( empty( $items ) ) {
		return array();
	}

	// Index items by parent ID up-front so we don't re-scan the list per level.
	$children_of = array();
	foreach ( $items as $item ) {
		$children_of[ (int) $item->menu_item_parent ][] = $item;
	}

	$build = null;
	$build = function ( $parent_id ) use ( &$build, $children_of ) {
		if ( empty( $children_of[ $parent_id ] ) ) {
			return array();
		}
		$nodes = array();
		foreach ( $children_of[ $parent_id ] as $item ) {
			$node = array(
				'title'        => $item->title,
				'url'          => $item->url,
				'excerpt'      => '',
				'date_display' => '',
				'date_iso'     => '',
				'children'     => $build( (int) $item->ID ),
			);

			/*
			 * If the menu item links to a page and has no explicit menu
			 * children, auto-include that page's child pages so deep page
			 * trees show up without having to add every page to the menu.
			 */
			if ( empty( $node['children'] ) && isset( $item->object ) && 'page' === $item->object ) {
				$node['children'] = ekwa_sitemap_page_children_recursive( (int) $item->object_id );
			}

			$nodes[] = $node;
		}
		return $nodes;
	};

	return $build( 0 );
}

/**
 * Recursively build a child-page tree for a given parent page ID.
 *
 * Used by the menu tree to auto-populate descendants when a menu item points
 * to a page that has child pages but those children aren't in the nav menu.
 *
 * @param int $parent_id Parent page ID.
 * @return array
 */
function ekwa_sitemap_page_children_recursive( $parent_id ) {
	if ( $parent_id <= 0 ) {
		return array();
	}

	$children = get_pages( array(
		'parent'      => $parent_id,
		'sort_column' => 'menu_order,post_title',
		'sort_order'  => 'ASC',
		'post_status' => 'publish',
	) );

	if ( empty( $children ) ) {
		return array();
	}

	$nodes = array();
	foreach ( $children as $child ) {
		$nodes[] = array(
			'title'        => $child->post_title,
			'url'          => get_permalink( $child->ID ),
			'excerpt'      => '',
			'date_display' => '',
			'date_iso'     => '',
			'children'     => ekwa_sitemap_page_children_recursive( $child->ID ),
		);
	}
	return $nodes;
}

/**
 * Server-side render callback for the ekwa/search block.
 *
 * Outputs a small search-icon trigger button. Clicking the button opens a
 * full-screen modal overlay with a search form. The modal, its styles, and
 * the open/close JavaScript are all emitted inline — no external assets needed.
 * A single shared CSS block is printed once per page via a global flag.
 *
 * @param array $attrs Block attributes.
 * @return string HTML output.
 */
function ekwa_render_search_block( $attrs ) {

	$icon_size       = absint( $attrs['iconSize']       ?? 20 );
	$icon_color      = sanitize_hex_color( $attrs['iconColor']     ?? '' );
	$button_bg       = sanitize_hex_color( $attrs['buttonBg']      ?? '' );
	$placeholder     = sanitize_text_field( $attrs['placeholder']  ?? 'Type to search...' );
	$btn_label       = sanitize_text_field( $attrs['buttonLabel']  ?? 'Search' );
	$overlay_bg      = $attrs['overlayBg']                         ?? 'rgba(15,23,42,0.85)';
	$overlay_blur    = (bool) ( $attrs['overlayBlur']              ?? true );
	$search_btn_bg   = sanitize_hex_color( $attrs['searchBtnBg']   ?? '' );
	$search_btn_col  = sanitize_hex_color( $attrs['searchBtnColor'] ?? '' );
	$anchor          = sanitize_html_class( $attrs['anchor']       ?? '' );

	// Sanitise the overlay background — allow rgba/hsla but strip anything suspicious.
	$overlay_bg = preg_replace( '/[^a-zA-Z0-9%(),.\s#]/', '', $overlay_bg );

	/* Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php. */
	$out = '';

	/*
	 * Single shared overlay: the first instance registers the wp_footer
	 * output, all subsequent instances just render a trigger button.
	 */
	static $shared_overlay_registered = false;

	/* ---- CSS custom properties scoped to this instance ---- */
	$instance_style = '';
	if ( $search_btn_bg  ) { $instance_style .= '--ekwa-srch-btn-bg:' . esc_attr( $search_btn_bg ) . ';'; }
	if ( $search_btn_col ) { $instance_style .= '--ekwa-srch-btn-col:' . esc_attr( $search_btn_col ) . ';'; }

	/* ---- Trigger button ---- */
	$btn_style = '';
	if ( $button_bg   ) { $btn_style .= 'background:' . esc_attr( $button_bg ) . ';'; }
	if ( $icon_color  ) { $btn_style .= 'color:' . esc_attr( $icon_color ) . ';'; }

	// Extra classes ride along on the wrapper. A mockup's search trigger is
	// usually positioned by its own class (`.search-icon`), which the converter
	// carries over as className — dropping it left the block unstyled where the
	// mockup put it.
	$extra_class   = isset( $attrs['className'] ) ? trim( sanitize_text_field( $attrs['className'] ) ) : '';
	$wrapper_class = trim( 'ekwa-search-block ' . $extra_class );

	$wrapper_attrs = ' class="' . esc_attr( $wrapper_class ) . '"';
	if ( $anchor ) {
		$wrapper_attrs .= ' id="' . esc_attr( $anchor ) . '"';
	}
	if ( $instance_style ) {
		$wrapper_attrs .= ' style="' . esc_attr( $instance_style ) . '"';
	}

	$out .= '<div' . $wrapper_attrs . '>';

	$out .= '<button'
		. ' class="ekwa-search-trigger"'
		. ' type="button"'
		. ' aria-label="' . esc_attr__( 'Open Search', 'ekwa' ) . '"'
		. ' aria-expanded="false"'
		. ( $btn_style ? ' style="' . esc_attr( $btn_style ) . '"' : '' )
		. '>';

	// Inline SVG magnifying-glass icon — scales with iconSize.
	$sz = $icon_size;
	$ic = $icon_color ? ' fill="' . esc_attr( $icon_color ) . '"' : ' fill="currentColor"';
	$out .= '<svg xmlns="http://www.w3.org/2000/svg" width="' . $sz . '" height="' . $sz . '" viewBox="0 0 24 24" aria-hidden="true"' . $ic . '>'
		. '<path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>'
		. '</svg>';

	$out .= '</button>';
	$out .= '</div>'; // .ekwa-search-block

	/*
	 * Overlay modal — rendered via wp_footer so it sits at the <body> level
	 * and is never hidden by a parent container (e.g. display:none on a
	 * header template part at a certain breakpoint).  Registered once.
	 */
	if ( ! $shared_overlay_registered ) {
		$shared_overlay_registered = true;

		$bg_style = 'background:' . esc_attr( $overlay_bg ) . ';';
		if ( $overlay_blur ) {
			$bg_style .= 'backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);';
		}

		$search_url = esc_url( home_url( '/' ) );
		$ph         = $placeholder;
		$bl         = $btn_label;

		add_action( 'wp_footer', function () use ( $bg_style, $search_url, $ph, $bl ) {
			echo '<div id="ekwa-search-overlay-1" class="ekwa-search-overlay" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'ekwa' ) . '">';
			echo '<div class="ekwa-search-overlay__bg" style="' . esc_attr( $bg_style ) . '" aria-hidden="true"></div>';
			echo '<div class="ekwa-search-overlay__box">';
			echo '<button class="ekwa-search-overlay__close" type="button" aria-label="' . esc_attr__( 'Close Search', 'ekwa' ) . '">&#x2715;</button>';
			echo '<form class="ekwa-search-overlay__form" role="search" method="get" action="' . $search_url . '">';
			echo '<input id="ekwa-search-input-1" class="ekwa-search-overlay__input" type="search" name="s" placeholder="' . esc_attr( $ph ) . '" autocomplete="off" aria-label="' . esc_attr__( 'Search', 'ekwa' ) . '"/>';
			echo '<button class="ekwa-search-overlay__submit" type="submit">' . esc_html( $bl ) . '</button>';
			echo '</form></div></div>';
		} );
	}

	return $out;
}

/* ------------------------------------------------------------------ */
/* Scroll-to-top block                                                 */
/* ------------------------------------------------------------------ */

/**
 * Server-side render callback for ekwa/scroll-top.
 *
 * Outputs a fixed-position button that appears after the user scrolls past a
 * configurable threshold and smoothly scrolls the page back to the top.
 */
function ekwa_render_scroll_top_block( $attributes ) {
	$icon_size   = absint( $attributes['iconSize'] ?? 20 );
	$btn_size    = absint( $attributes['buttonSize'] ?? 48 );
	$icon_color  = sanitize_hex_color( $attributes['iconColor'] ?? '' ) ?: '#ffffff';
	$btn_bg      = sanitize_hex_color( $attributes['buttonBg'] ?? '' ) ?: '#0073aa';
	$radius      = absint( $attributes['borderRadius'] ?? 8 );
	$bottom      = absint( $attributes['offsetBottom'] ?? 30 );
	$right       = absint( $attributes['offsetRight'] ?? 30 );
	$threshold   = absint( $attributes['scrollThreshold'] ?? 300 );

	$is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

	/* Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php. */

	/* In the editor, render inline and always visible so the preview is useful. */
	$editor_style = $is_editor
		? 'position:static;opacity:1;visibility:visible;'
		: 'bottom:' . $bottom . 'px;right:' . $right . 'px;';

	/* ---- Button markup — data-threshold for the external JS ---- */
	$out = '<button'
		. ' class="ekwa-scroll-top-btn' . ( $is_editor ? ' is-visible' : '' ) . '"'
		. ' aria-label="' . esc_attr__( 'Scroll to top', 'ekwa' ) . '"'
		. ' data-threshold="' . $threshold . '"'
		. ' style="'
			. $editor_style
			. 'width:' . $btn_size . 'px;'
			. 'height:' . $btn_size . 'px;'
			. 'border-radius:' . $radius . 'px;'
			. 'background:' . esc_attr( $btn_bg ) . ';'
			. 'color:' . esc_attr( $icon_color ) . ';'
		. '">'
		. '<svg xmlns="http://www.w3.org/2000/svg" width="' . $icon_size . '" height="' . $icon_size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'
			. '<polyline points="18 15 12 9 6 15"></polyline>'
		. '</svg>'
		. '</button>';

	return $out;
}

/**
 * REST endpoint: GET /ekwa/v1/social-links
 *
 * Returns the name + icon of each saved social link so the block editor can
 * render per-icon colour pickers with meaningful labels.
 * Restricted to users who can edit posts.
 */
add_action( 'rest_api_init', function () {
	register_rest_route(
		'ekwa/v1',
		'/social-links',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => function () {
				$links = get_option( 'ekwa_social', array() );
				if ( ! is_array( $links ) ) {
					return rest_ensure_response( array() );
				}
				$safe = array();
				foreach ( $links as $link ) {
					$safe[] = array(
						'name' => sanitize_text_field( $link['name'] ?? '' ),
						'icon' => sanitize_text_field( $link['icon'] ?? '' ),
					);
				}
				return rest_ensure_response( $safe );
			},
			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
		)
	);
} );


/**
 * Server-side render callback for the ekwa/hamburger-menu block.
 *
 * Outputs a hamburger button + hidden mobile nav that mmenu-light initialises on.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_hamburger_menu_block( $attrs ) {
	$icon_size = isset( $attrs['iconSize'] ) ? absint( $attrs['iconSize'] ) : 24;
	$bar_h     = max( 2, round( $icon_size / 8 ) );
	$bar_gap   = max( 3, round( $icon_size / 5 ) );

	// Load mmenu-light only when this block is present. In deferred mode the
	// library is injected on first interaction (see inc/ekwa-perf-head.php);
	// otherwise it's enqueued normally.
	if ( function_exists( 'ekwa_perf_defer_mmenu_enabled' ) && ekwa_perf_defer_mmenu_enabled() ) {
		ekwa_perf_mmenu_mark_needed();
	} else {
		wp_enqueue_style(
			'mmenu-light',
			get_template_directory_uri() . '/assets/mmenu-light/mmenu-light.css',
			array(),
			'3.2.2'
		);
		wp_enqueue_script(
			'mmenu-light',
			get_template_directory_uri() . '/assets/mmenu-light/mmenu-light.js',
			array(),
			'3.2.2',
			true
		);
	}

	// Emit per-site mmenu color overrides as CSS custom properties.
	$mmenu_color_map = array(
		'--ekwa-mmenu-bg'           => get_option( 'ekwa_mmenu_bg', '' ),
		'--ekwa-mmenu-text'         => get_option( 'ekwa_mmenu_text', '' ),
		'--ekwa-mmenu-icon'         => get_option( 'ekwa_mmenu_icon', '' ),
		'--ekwa-mmenu-divider'      => get_option( 'ekwa_mmenu_divider', '' ),
		'--ekwa-mmenu-navbar-bg'    => get_option( 'ekwa_mmenu_navbar_bg', '' ),
		'--ekwa-mmenu-navbar-text'  => get_option( 'ekwa_mmenu_navbar_text', '' ),
	);
	$mmenu_css = '';
	foreach ( $mmenu_color_map as $var_name => $var_value ) {
		if ( '' !== $var_value ) {
			$mmenu_css .= $var_name . ':' . $var_value . ';';
		}
	}
	// mmenu-light fades its divider lines and sub-page header (opacity .15 /
	// .4). A color someone picked is meant to be seen, so those draw at full
	// strength — only when set, leaving the faded defaults alone otherwise.
	// (The sub-page header is full strength by default since 3.5.19 — see
	// blocks/ekwa-hamburger-menu/style.css; the variable is still printed.)
	if ( '' !== $mmenu_color_map['--ekwa-mmenu-divider'] ) {
		$mmenu_css .= '--ekwa-mmenu-divider-opacity:1;';
	}
	if ( '' !== $mmenu_color_map['--ekwa-mmenu-navbar-bg'] || '' !== $mmenu_color_map['--ekwa-mmenu-navbar-text'] ) {
		$mmenu_css .= '--ekwa-mmenu-navbar-opacity:1;';
	}

	/* Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php. */
	$out = '';

	if ( '' !== $mmenu_css ) {
		if ( function_exists( 'ekwa_perf_defer_mmenu_enabled' ) && ekwa_perf_defer_mmenu_enabled() ) {
			// Deferred mode never enqueues the mmenu-light stylesheet, so an
			// inline style attached to it would never print. Ship the
			// variables with the block instead.
			$out .= '<style id="ekwa-mmenu-colors">:root{' . $mmenu_css . '}</style>';
		} else {
			wp_add_inline_style( 'mmenu-light', ':root{' . $mmenu_css . '}' );
		}
	}

	// ── Hamburger button ────────────────────────────────────────
	$out .= '<button class="ekwa-hamburger-btn"'
		. ' aria-controls="ekwa-mobile-nav" aria-expanded="false"'
		. ' aria-label="' . esc_attr__( 'Open Menu', 'ekwa' ) . '">';
	for ( $i = 0; $i < 3; $i++ ) {
		$out .= '<span class="ekwa-hamburger-bar" style="width:'
			. $icon_size . 'px;height:' . $bar_h . 'px;'
			. ( $i < 2 ? 'margin-bottom:' . $bar_gap . 'px' : '' )
			. '"></span>';
	}
	$out .= '</button>';

	// ── Mobile nav (rendered from wp_nav_menu) ──────────────────
	if ( has_nav_menu( 'mobile' ) ) {
		ob_start();
		wp_nav_menu( array(
			'theme_location'  => 'mobile',
			'container'       => 'nav',
			'container_id'    => 'ekwa-mobile-nav',
			'container_class' => 'ekwa-mobile-nav',
			'walker'          => new Ekwa_Mobile_Menu_Walker(),
			'fallback_cb'     => false,
			'depth'           => 3,
		) );
		$out .= ob_get_clean();
	}

	return $out;
}


/**
 * Server-side render callback for the ekwa/header-menu block.
 *
 * Builds a multi-level desktop nav from the menu assigned to the
 * "Main Menu" theme location. Top-level items flagged as mega menus
 * expand into a columnar grid; other items render as nested flyouts.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_header_menu_block( $attrs ) {
	// The mockup's own class names, applied alongside the canonical ones so a
	// converted header renders with the exact selectors its stylesheet targets.
	$nav = ekwa_render_main_nav( 'main_menu', array(
		'classMap'  => function_exists( 'ekwa_header_menu_sanitize_class_map' )
			? ekwa_header_menu_sanitize_class_map( $attrs['classMap'] ?? array() )
			: array(),
		'caretTag'  => ( isset( $attrs['caretTag'] ) && 'i' === $attrs['caretTag'] ) ? 'i' : 'span',
		'wrapLabel' => ! isset( $attrs['wrapLabel'] ) || (bool) $attrs['wrapLabel'],
		'navLabel'  => isset( $attrs['navLabel'] ) ? sanitize_text_field( $attrs['navLabel'] ) : '',
	) );

	if ( '' === $nav ) {
		if ( current_user_can( 'edit_theme_options' ) ) {
			return '<div class="ekwa-header-menu-empty" style="padding:8px 12px;border:1px dashed #b3b3b3;color:#555;font-size:14px;">'
				. esc_html__( 'Assign a menu to the "Main Menu" location at Appearance → Menus to populate this block.', 'ekwa' )
				. '</div>';
		}
		return '';
	}

	$alignment_map = array(
		'left'          => 'flex-start',
		'center'        => 'center',
		'right'         => 'flex-end',
		'space-between' => 'space-between',
	);
	$align_value = isset( $alignment_map[ $attrs['alignment'] ?? '' ] )
		? $alignment_map[ $attrs['alignment'] ]
		: 'center';

	$gap     = isset( $attrs['itemGap'] ) ? max( 0, (int) $attrs['itemGap'] ) : 24;
	$sub_min = isset( $attrs['submenuMinWidth'] ) ? max( 120, (int) $attrs['submenuMinWidth'] ) : 220;

	$style = sprintf(
		'--ekwa-header-align:%s;--ekwa-header-gap:%dpx;--ekwa-submenu-minw:%dpx;',
		esc_attr( $align_value ),
		$gap,
		$sub_min
	);

	$wrapper_attrs = get_block_wrapper_attributes( array(
		'class' => 'ekwa-header-menu-wrap',
		'style' => $style,
	) );

	return '<div ' . $wrapper_attrs . '>' . $nav . '</div>';
}


/**
 * Sanitize a user-pasted SVG string for safe inline output.
 *
 * Allows only the tags/attributes needed for simple icon SVGs. Strips
 * <script>, event handlers, and external xlink:href values.
 *
 * @param string $svg
 * @return string Sanitized SVG, or '' when nothing valid remains.
 */
function ekwa_sanitize_dock_svg( $svg ) {
	$svg = is_string( $svg ) ? trim( $svg ) : '';
	if ( '' === $svg || stripos( $svg, '<svg' ) === false ) {
		return '';
	}

	$attrs_common = array(
		'class'            => true,
		'fill'             => true,
		'stroke'           => true,
		'stroke-width'     => true,
		'stroke-linecap'   => true,
		'stroke-linejoin'  => true,
		'stroke-miterlimit'=> true,
		'stroke-dasharray' => true,
		'opacity'          => true,
		'transform'        => true,
		'style'            => true,
	);

	$allowed = array(
		'svg' => array_merge( $attrs_common, array(
			'xmlns'       => true,
			'xmlns:xlink' => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'preserveaspectratio' => true,
			'aria-hidden' => true,
			'role'        => true,
			'focusable'   => true,
		) ),
		'g'      => array_merge( $attrs_common, array( 'id' => true ) ),
		'title'  => array(),
		'desc'   => array(),
		'defs'   => array(),
		'path'   => array_merge( $attrs_common, array( 'd' => true ) ),
		'circle' => array_merge( $attrs_common, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
		'ellipse'=> array_merge( $attrs_common, array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ) ),
		'rect'   => array_merge( $attrs_common, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true ) ),
		'line'   => array_merge( $attrs_common, array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ) ),
		'polyline' => array_merge( $attrs_common, array( 'points' => true ) ),
		'polygon'  => array_merge( $attrs_common, array( 'points' => true ) ),
		'linearGradient' => array_merge( $attrs_common, array( 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'gradientunits' => true ) ),
		'radialGradient' => array_merge( $attrs_common, array( 'id' => true, 'cx' => true, 'cy' => true, 'r' => true, 'fx' => true, 'fy' => true, 'gradientunits' => true ) ),
		'stop'   => array_merge( $attrs_common, array( 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ) ),
		'use'    => array_merge( $attrs_common, array( 'href' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true ) ),
	);

	$clean = wp_kses( $svg, $allowed );

	// Defense-in-depth: drop any remaining on* event attrs and javascript: URIs.
	$clean = preg_replace( '/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $clean );
	$clean = preg_replace( '/(href|xlink:href)\s*=\s*("|\')\s*javascript:[^"\']*\2/i', '', $clean );

	return ( stripos( $clean, '<svg' ) === false ) ? '' : $clean;
}

/**
 * Server-side render callback for the ekwa/mobile-dock block.
 *
 * Floating bottom dock for mobile: Call, Book, Scroll Up, Services, Find Us.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_mobile_dock_block( $attrs ) {
	$locations  = get_option( 'ekwa_locations', array() );
	$appt_type  = get_option( 'ekwa_appt_type', 'page' );
	$adsense    = get_option( 'ekwa_adsense_number', '' );

	// Determine appointment link via shared resolver.
	$appt_link = ekwa_get_appointment_url();
	if ( ! $appt_link ) {
		$appt_link   = '#';
		$appt_target = '';
	} elseif ( 'url' === $appt_type ) {
		$appt_target = ' target="_blank" rel="noopener"';
	} else {
		$appt_target = '';
	}

	// Build phone data per location.
	$phone_data          = array();
	$total_phones        = 0;
	$has_both_types      = false;
	foreach ( $locations as $i => $loc ) {
		$pn  = isset( $loc['phone_new'] )      ? $loc['phone_new']      : '';
		$pe  = isset( $loc['phone_existing'] )  ? $loc['phone_existing']  : '';
		$dir = isset( $loc['direction'] )       ? $loc['direction']       : '';

		$city = '';
		$parts = array();
		// Ekwa Settings saves the street as `street`; `street_address` is
		// still read for any row that carries that older key instead.
		$street = ! empty( $loc['street'] ) ? $loc['street'] : ( $loc['street_address'] ?? '' );
		if ( ! empty( $loc['city'] ) )           { $city = $loc['city']; }
		if ( ! empty( $street ) )                { $parts[] = $street; }
		if ( ! empty( $loc['city'] ) )           { $parts[] = $loc['city']; }
		if ( ! empty( $loc['state'] ) )          { $parts[] = $loc['state']; }
		if ( ! empty( $loc['zip'] ) )            { $parts[] = $loc['zip']; }
		$address = implode( ', ', $parts );

		if ( $pn ) { $total_phones++; }
		if ( $pe ) { $total_phones++; }
		if ( $pn && $pe ) { $has_both_types = true; }

		$phone_data[] = array(
			'city'     => $city ?: 'Location ' . ( $i + 1 ),
			'new'      => $pn,
			'existing' => $pe,
			'dir'      => $dir,
			'address'  => $address,
		);
	}

	// Ad tracking override.
	$is_ad = ( isset( $_COOKIE['adward_number'] ) || isset( $_GET['ads'] ) );

	if ( $is_ad && $adsense ) {
		$needs_call_popup = false;
		$single_phone     = ekwa_mobile_number( $adsense );
	} else {
		$needs_call_popup = ( count( $phone_data ) > 1 ) || ( count( $phone_data ) === 1 && $has_both_types );
		$single_phone     = '';
		if ( ! $needs_call_popup && $total_phones === 1 ) {
			foreach ( $phone_data as $d ) {
				if ( $d['existing'] ) { $single_phone = ekwa_mobile_number( $d['existing'] ); break; }
				if ( $d['new'] )      { $single_phone = ekwa_mobile_number( $d['new'] );      break; }
			}
		}
	}

	$needs_loc_popup  = count( $phone_data ) > 1;
	$single_direction = '';
	if ( ! $needs_loc_popup && ! empty( $phone_data[0]['dir'] ) ) {
		$single_direction = $phone_data[0]['dir'];
	}

	// An action with nothing behind it (no number, no booking link, no map
	// link — e.g. a site still being set up) is left out instead of drawn as
	// a dead "tel:", "#" or empty link / an empty popup. Sites with the data
	// render exactly as before. Opt out (show all five, as before 3.5.25):
	//   add_filter( 'ekwa_mobile_dock_hide_unavailable', '__return_false' );
	$show_call  = true;
	$show_book  = true;
	$show_find  = true;
	if ( apply_filters( 'ekwa_mobile_dock_hide_unavailable', true ) ) {
		$any_phone = false;
		$any_place = false;
		foreach ( $phone_data as $d ) {
			if ( $d['new'] || $d['existing'] ) { $any_phone = true; }
			if ( $d['dir'] && $d['address'] )  { $any_place = true; }
		}
		$show_call = $needs_call_popup ? $any_phone : ( '' !== (string) $single_phone );
		$show_book = '#' !== $appt_link;
		$show_find = $needs_loc_popup ? $any_place : ( '' !== (string) $single_direction );
	}

	$bid = 'ekwa-mobile-dock';

	// Ensure mmenu-light is available for the services drawer. In deferred mode
	// it loads on first interaction; otherwise enqueue it (dedupes with the
	// hamburger block on the shared 'mmenu-light' handle).
	if ( function_exists( 'ekwa_perf_defer_mmenu_enabled' ) && ekwa_perf_defer_mmenu_enabled() ) {
		ekwa_perf_mmenu_mark_needed();
	} else {
		wp_enqueue_style(
			'mmenu-light',
			get_template_directory_uri() . '/assets/mmenu-light/mmenu-light.css',
			array(),
			'3.2.2'
		);
		wp_enqueue_script(
			'mmenu-light',
			get_template_directory_uri() . '/assets/mmenu-light/mmenu-light.js',
			array(),
			'3.2.2',
			true
		);
	}

	/* Front-end CSS/JS is inlined on render — see inc/ekwa-inline-assets.php. */
	// ── HTML ─────────────────────────────────────────────────────
	// <nav> landmark so the dock's quick actions are reachable via
	// landmark navigation (screen readers / rotor).
	$html  = '<nav class="ekwa-mobile-dock" aria-label="' . esc_attr__( 'Quick actions', 'ekwa' ) . '">';
	$html .= '<div class="dock-wrap">';

	// Default SVG icons.
	$default_phone    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
	$default_calendar = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';
	$default_arrow_up = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
	$default_services = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2z"/><path d="M12 8v8M8 12h8"/></svg>';
	$default_pin      = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
	$svg_chevron      = '<svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>';

	// Per-button override: sanitized SVG from attributes, falling back to default.
	$svg_phone    = ekwa_sanitize_dock_svg( $attrs['iconCall']     ?? '' ) ?: $default_phone;
	$svg_calendar = ekwa_sanitize_dock_svg( $attrs['iconBook']     ?? '' ) ?: $default_calendar;
	$svg_arrow_up = ekwa_sanitize_dock_svg( $attrs['iconUp']       ?? '' ) ?: $default_arrow_up;
	$svg_services = ekwa_sanitize_dock_svg( $attrs['iconServices'] ?? '' ) ?: $default_services;
	$svg_pin      = ekwa_sanitize_dock_svg( $attrs['iconFindUs']   ?? '' ) ?: $default_pin;

	// 1. Call
	if ( $show_call ) {
		if ( $needs_call_popup ) {
			$html .= '<button type="button" class="dock-item call-item" data-popup="call-popup-' . $bid . '" aria-label="Call">';
		} else {
			$html .= '<a href="tel:' . esc_attr( $single_phone ) . '" class="dock-item call-item" aria-label="Call">';
		}
		$html .= $svg_phone . '<span class="dock-label">Call</span>';
		$html .= $needs_call_popup ? '</button>' : '</a>';
	}

	// 2. Book
	if ( $show_book ) {
		$html .= '<a href="' . esc_url( $appt_link ) . '" class="dock-item book-item" aria-label="Book"' . $appt_target . '>';
		$html .= $svg_calendar . '<span class="dock-label">Book</span></a>';
	}

	if ( $show_call || $show_book ) {
		$html .= '<span class="dock-divider"></span>';
	}

	// 3. Scroll Up (FAB)
	$html .= '<button type="button" class="dock-item scroll-up-item" aria-label="Scroll up">';
	$html .= $svg_arrow_up . '<span class="dock-label">Up</span></button>';

	$html .= '<span class="dock-divider"></span>';

	// 4. Services
	$html .= '<button type="button" class="dock-item services-item" aria-label="Services" aria-controls="ekwa-mobile-services-nav" aria-expanded="false">';
	$html .= $svg_services . '<span class="dock-label">Services</span></button>';

	// 5. Find Us
	if ( $show_find ) {
		if ( $needs_loc_popup ) {
			$html .= '<button type="button" class="dock-item findus-item" data-popup="location-popup-' . $bid . '" aria-label="Find Us">';
		} else {
			$html .= '<a href="' . esc_url( $single_direction ) . '" class="dock-item findus-item" target="_blank" rel="noopener" aria-label="Find Us">';
		}
		$html .= $svg_pin . '<span class="dock-label">Find Us</span>';
		$html .= $needs_loc_popup ? '</button>' : '</a>';
	}

	$html .= '</div>'; // .dock-wrap
	$html .= '</nav>'; // .ekwa-mobile-dock

	// ── Mobile Services nav (mmenu-light drawer) ───────────────────
	if ( has_nav_menu( 'mobile_services' ) ) {
		ob_start();
		wp_nav_menu( array(
			'theme_location'  => 'mobile_services',
			'container'       => 'nav',
			'container_id'    => 'ekwa-mobile-services-nav',
			'container_class' => 'ekwa-mobile-nav ekwa-mobile-services-nav',
			'walker'          => new Ekwa_Mobile_Menu_Walker(),
			'fallback_cb'     => false,
			'depth'           => 3,
		) );
		$html .= ob_get_clean();
	}

	// ── Call popup ──────────────────────────────────────────────
	if ( $needs_call_popup && $show_call ) {
		$html .= '<div class="ekwa-dock-popup" id="call-popup-' . esc_attr( $bid ) . '">';
		$html .= '<div class="popup-content"><div class="popup-header">';
		$html .= '<div class="popup-title">Call Us</div>';
		$html .= '<button type="button" class="popup-close" aria-label="Close">&times;</button>';
		$html .= '</div><div class="popup-body">';

		$li = 0;
		foreach ( $phone_data as $loc ) {
			if ( ! $loc['new'] && ! $loc['existing'] ) { continue; }
			$aid   = 'call-acc-' . $bid . '-' . $li;
			$first = ( 0 === $li );

			$html .= '<div class="location-accordion">';
			if ( count( $phone_data ) > 1 ) {
				$html .= '<button type="button" class="accordion-header' . ( $first ? ' active' : '' )
					. '" data-accordion="' . esc_attr( $aid ) . '">'
					. '<div class="location-name">' . esc_html( $loc['city'] ) . '</div>'
					. $svg_chevron . '</button>';
			}
			$html .= '<div class="accordion-body' . ( $first ? ' active' : '' ) . '" id="' . esc_attr( $aid ) . '">';
			$html .= '<div class="accordion-content">';
			if ( $loc['new'] ) {
				$tel = ekwa_mobile_number( $loc['new'] );
				$html .= '<div class="phone-item"><span class="phone-label">New Patients</span>'
					. '<a href="tel:' . esc_attr( $tel ) . '" class="phone-link">'
					. '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>'
					. esc_html( $loc['new'] ) . '</a></div>';
			}
			if ( $loc['existing'] ) {
				$tel = ekwa_mobile_number( $loc['existing'] );
				$html .= '<div class="phone-item"><span class="phone-label">Existing Patients</span>'
					. '<a href="tel:' . esc_attr( $tel ) . '" class="phone-link">'
					. '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>'
					. esc_html( $loc['existing'] ) . '</a></div>';
			}
			$html .= '</div></div></div>'; // .accordion-content, .accordion-body, .location-accordion
			$li++;
		}

		$html .= '</div></div></div>'; // .popup-body, .popup-content, .ekwa-dock-popup
	}

	// ── Location popup ──────────────────────────────────────────
	if ( $needs_loc_popup && $show_find ) {
		$html .= '<div class="ekwa-dock-popup" id="location-popup-' . esc_attr( $bid ) . '">';
		$html .= '<div class="popup-content"><div class="popup-header">';
		$html .= '<div class="popup-title">Find Us</div>';
		$html .= '<button type="button" class="popup-close" aria-label="Close">&times;</button>';
		$html .= '</div><div class="popup-body">';

		$li = 0;
		foreach ( $phone_data as $loc ) {
			if ( ! $loc['dir'] || ! $loc['address'] ) { continue; }
			$aid   = 'loc-acc-' . $bid . '-' . $li;
			$first = ( 0 === $li );

			$html .= '<div class="location-accordion">';
			$html .= '<button type="button" class="accordion-header' . ( $first ? ' active' : '' )
				. '" data-accordion="' . esc_attr( $aid ) . '">'
				. '<div class="location-name">' . esc_html( $loc['city'] ) . '</div>'
				. $svg_chevron . '</button>';
			$html .= '<div class="accordion-body' . ( $first ? ' active' : '' ) . '" id="' . esc_attr( $aid ) . '">';
			$html .= '<div class="accordion-content"><div class="address-item">';
			$html .= '<a href="' . esc_url( $loc['dir'] ) . '" class="address-link" target="_blank" rel="noopener">'
				. '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">'
				. '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>'
				. '<span>' . esc_html( $loc['address'] ) . '</span></a>';
			$html .= '</div></div></div></div>'; // .address-item, .accordion-content, .accordion-body, .location-accordion
			$li++;
		}

		$html .= '</div></div></div>'; // .popup-body, .popup-content, .ekwa-dock-popup
	}

	return $html;
}


/**
 * Server-side render callback for the ekwa/address-dropdown block.
 *
 * Shows a "Directions" button. If there is a single location, it links
 * directly.  If there are multiple locations, clicking opens a dropdown
 * listing every location's address with its direction link.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_address_dropdown_block( $attrs ) {
	$label      = sanitize_text_field( $attrs['label']     ?? 'Directions' );
	$icon_class = sanitize_text_field( $attrs['iconClass'] ?? 'fa-solid fa-location-dot' );
	$show_icon  = (bool) ( $attrs['showIcon'] ?? true );

	$locations = get_option( 'ekwa_locations', array() );
	if ( empty( $locations ) || ! is_array( $locations ) ) {
		return '';
	}

	// Build location data.
	$items = array();
	foreach ( $locations as $i => $loc ) {
		$loc = wp_parse_args( $loc, array(
			'street' => '', 'city' => '', 'state' => '', 'zip' => '', 'direction' => '',
		) );

		$city_line = trim( implode( ', ', array_filter( array( $loc['city'], $loc['state'] ) ) ) );
		if ( $loc['zip'] ) {
			$city_line = trim( $city_line . ' ' . $loc['zip'] );
		}
		$full = trim( implode( ', ', array_filter( array( $loc['street'], $city_line ) ) ) );
		$dir  = $loc['direction'];

		if ( $full && $dir ) {
			$items[] = array(
				'city'    => $loc['city'] ?: ( 'Location ' . ( $i + 1 ) ),
				'address' => $full,
				'dir'     => $dir,
			);
		}
	}
	if ( empty( $items ) ) {
		return '';
	}

	$icon_html = '';
	if ( $show_icon && $icon_class ) {
		$icon_html = '<i class="' . esc_attr( $icon_class ) . '" aria-hidden="true"></i> ';
	}

	$out = '';

	// Always show the dropdown, even for a single location.
	static $inst = 0;
	$inst++;
	$uid = 'ekwa-addr-dd-' . $inst;

	$out .= '<div class="ekwa-addr-dd" id="' . esc_attr( $uid ) . '">';

	// Trigger button.
	$out .= '<button class="ekwa-addr-dd__trigger" type="button"'
		. ' aria-expanded="false" aria-controls="' . esc_attr( $uid ) . '-panel">'
		. $icon_html . '<span>' . esc_html( $label ) . '</span>'
		. '<svg class="ekwa-addr-dd__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>'
		. '</button>';

	// Dropdown panel.
	$out .= '<div class="ekwa-addr-dd__panel" id="' . esc_attr( $uid ) . '-panel">';

	foreach ( $items as $item ) {
		$out .= '<div class="ekwa-addr-dd__location">';
		$out .= '<div class="ekwa-addr-dd__city">'
			. '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> '
			. esc_html( $item['city'] )
			. '</div>';
		$out .= '<a href="' . esc_url( $item['dir'] ) . '" class="ekwa-addr-dd__link"'
			. ' target="_blank" rel="noopener noreferrer"'
			. ' aria-label="' . esc_attr( sprintf( __( 'Get directions to %s', 'ekwa' ), $item['address'] ) ) . '">'
			. '<i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> '
			. esc_html( $item['address'] )
			. '</a>';
		$out .= '</div>';
	}

	$out .= '</div>'; // .panel
	$out .= '</div>'; // .ekwa-addr-dd

	return $out;
}


/**
 * Server-side render callback for the ekwa/phone-dropdown block.
 *
 * Shows a "Call Us" button.  Clicking opens a dropdown listing every
 * location's new-patient and existing-patient phone numbers.
 *
 * Ad-tracking override: when the adward_number cookie or ?ads query param
 * is present, the dropdown is replaced by a single direct tel: link to
 * the adsense number.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_phone_dropdown_block( $attrs ) {
	$label      = sanitize_text_field( $attrs['label']     ?? 'Call Us' );
	$icon_class = sanitize_text_field( $attrs['iconClass'] ?? 'fa-solid fa-phone' );
	$show_icon  = (bool) ( $attrs['showIcon'] ?? true );

	$locations = get_option( 'ekwa_locations', array() );
	$adsense   = get_option( 'ekwa_adsense_number', '' );

	$icon_html = '';
	if ( $show_icon && $icon_class ) {
		$icon_html = '<i class="' . esc_attr( $icon_class ) . '" aria-hidden="true"></i> ';
	}

	// ── Ad-tracking override — direct link, no dropdown ─────────
	$is_ad = ( isset( $_COOKIE['adward_number'] ) || isset( $_GET['ads'] ) );

	if ( $is_ad && $adsense ) {
		$tel = ekwa_mobile_number( $adsense );
		return '<a href="tel:' . esc_attr( $tel ) . '" class="ekwa-phone-dd__trigger ekwa-phone-dd__trigger--link">'
			. $icon_html . '<span>' . esc_html( $label ) . '</span>'
			. ' <span class="ekwa-phone-dd__number">' . esc_html( $adsense ) . '</span>'
			. '</a>';
	}

	// ── Build phone data per location ───────────────────────────
	$items = array();
	foreach ( $locations as $i => $loc ) {
		$loc = wp_parse_args( $loc, array(
			'phone_new' => '', 'phone_existing' => '', 'city' => '',
		) );
		$pn = $loc['phone_new'];
		$pe = $loc['phone_existing'];

		if ( $pn || $pe ) {
			$items[] = array(
				'city'     => $loc['city'] ?: ( 'Location ' . ( $i + 1 ) ),
				'new'      => $pn,
				'existing' => $pe,
			);
		}
	}
	if ( empty( $items ) ) {
		return '';
	}

	// If only one location with only one phone type, render a direct link.
	if ( count( $items ) === 1 && ( ! $items[0]['new'] || ! $items[0]['existing'] ) ) {
		$phone = $items[0]['new'] ?: $items[0]['existing'];
		$tel   = ekwa_mobile_number( $phone );
		return '<a href="tel:' . esc_attr( $tel ) . '" class="ekwa-phone-dd__trigger ekwa-phone-dd__trigger--link">'
			. $icon_html . '<span>' . esc_html( $label ) . '</span>'
			. '</a>';
	}

	// ── Dropdown ────────────────────────────────────────────────
	static $inst = 0;
	$inst++;
	$uid = 'ekwa-phone-dd-' . $inst;

	$out  = '<div class="ekwa-phone-dd" id="' . esc_attr( $uid ) . '">';
	$out .= '<button class="ekwa-phone-dd__trigger" type="button"'
		. ' aria-expanded="false" aria-controls="' . esc_attr( $uid ) . '-panel">'
		. $icon_html . '<span>' . esc_html( $label ) . '</span>'
		. '<svg class="ekwa-phone-dd__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>'
		. '</button>';

	$out .= '<div class="ekwa-phone-dd__panel" id="' . esc_attr( $uid ) . '-panel">';

	$multi = ( count( $items ) > 1 );

	foreach ( $items as $item ) {
		$out .= '<div class="ekwa-phone-dd__location">';

		// City header (always show when multiple, optional for single).
		if ( $multi ) {
			$out .= '<div class="ekwa-phone-dd__city">'
				. '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> '
				. esc_html( $item['city'] )
				. '</div>';
		}

		if ( $item['new'] ) {
			$tel = ekwa_mobile_number( $item['new'] );
			$out .= '<a href="tel:' . esc_attr( $tel ) . '" class="ekwa-phone-dd__link">'
				. '<i class="fa-solid fa-phone" aria-hidden="true"></i>'
				. '<span class="ekwa-phone-dd__info">'
				. '<span class="ekwa-phone-dd__label">New Patients</span>'
				. '<span class="ekwa-phone-dd__num">' . esc_html( $item['new'] ) . '</span>'
				. '</span></a>';
		}
		if ( $item['existing'] ) {
			$tel = ekwa_mobile_number( $item['existing'] );
			$out .= '<a href="tel:' . esc_attr( $tel ) . '" class="ekwa-phone-dd__link">'
				. '<i class="fa-solid fa-user-check" aria-hidden="true"></i>'
				. '<span class="ekwa-phone-dd__info">'
				. '<span class="ekwa-phone-dd__label">Existing Patients</span>'
				. '<span class="ekwa-phone-dd__num">' . esc_html( $item['existing'] ) . '</span>'
				. '</span></a>';
		}

		$out .= '</div>';
	}

	$out .= '</div>'; // .panel
	$out .= '</div>'; // .ekwa-phone-dd

	return $out;
}


/* ====================================================================
 * Inner Page Banner + Conditional Page Title
 * ==================================================================== */

/**
 * 1×1 transparent GIF.
 *
 * Stands in for the ≤480px <source> when a banner is set to drop its background
 * on phones (ekwa/page-banner's bgMobile="hide"). `display:none` alone would not
 * do: a browser fetches whichever <source> its media queries select whether or
 * not CSS ends up painting it, so hiding the layer still costs the phone the
 * download. Pointing the breakpoint at a data URI means there is no request.
 */
const EKWA_BANNER_BLANK_GIF = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

/**
 * Look up the current page's menu-item title from the header menu location.
 *
 * Prefers the "main_menu" theme location (used by the Ekwa Header Menu block)
 * and falls back to "primary" for backwards compatibility. Returns the title
 * of the item whose object_id matches the given post ID.
 *
 * @param int $post_id The current post/page ID.
 * @return string Menu item title, or empty string if not found.
 */
function ekwa_get_menu_name_for_page( $post_id ) {
	$locations = get_nav_menu_locations();

	$candidates = array();
	if ( ! empty( $locations['main_menu'] ) ) {
		$candidates[] = $locations['main_menu'];
	}
	if ( ! empty( $locations['primary'] ) && ! in_array( $locations['primary'], $candidates, true ) ) {
		$candidates[] = $locations['primary'];
	}
	if ( empty( $candidates ) ) {
		return '';
	}

	foreach ( $candidates as $menu_id ) {
		$menu_items = wp_get_nav_menu_items( $menu_id );
		if ( empty( $menu_items ) || ! is_array( $menu_items ) ) {
			continue;
		}
		foreach ( $menu_items as $item ) {
			if ( 'post_type' === $item->type && (int) $item->object_id === (int) $post_id ) {
				return $item->title;
			}
		}
	}

	return '';
}

/**
 * Determine the banner heading mode for the current page.
 *
 * Returns an array:
 *   'mode'       => 'same' | 'different'
 *   'page_title' => The full page title (string).
 *   'menu_name'  => The menu item title (string), empty if page not in menu.
 *
 * "same"      — menu name equals page title (or page is not in the menu).
 *               Banner shows the page title as <h1>.
 * "different" — menu name differs from page title.
 *               Banner shows the menu name (non-h tag), page title shown separately.
 *
 * @return array
 */
function ekwa_inner_banner_heading_data() {
	$post_id    = get_the_ID();
	$page_title = get_the_title( $post_id );
	$menu_name  = ekwa_get_menu_name_for_page( $post_id );

	if ( '' === $menu_name || strtolower( trim( $menu_name ) ) === strtolower( trim( $page_title ) ) ) {
		return array(
			'mode'       => 'same',
			'page_title' => $page_title,
			'menu_name'  => $menu_name,
		);
	}

	return array(
		'mode'       => 'different',
		'page_title' => $page_title,
		'menu_name'  => $menu_name,
	);
}


/**
 * Resolve the inner-banner background's art-direction ladder.
 *
 * Single source of truth for which file each viewport gets. Both the rendered
 * <picture> (ekwa_inner_banner_bg_picture()) and the <head> preload
 * (ekwa_perf_emit_hero_preloads()) build from this, so the preloaded file is
 * always byte-for-byte the file the browser ends up painting.
 *
 * That mattered: the preload used to be a plain srcset + `imagesizes="100vw"`,
 * which the browser resolves by multiplying the viewport by the device pixel
 * ratio, while <picture> resolves by media query alone. On a DPR-3 phone the
 * preload picked the 1536w file and the <picture> painted the 768w one — a
 * wasted download competing for bandwidth, and the real LCP image discovered
 * late by the parser instead of by the preload scanner.
 *
 * @param int   $thumb_id Featured image attachment id.
 * @param array $opts     Optional. {
 *     @type string $mobile How the ≤480px rung behaves.
 *                          'crop' (default) — the ~480w crop, i.e. the ladder as
 *                              it has always been.
 *                          'full' — drop the rung entirely so phones fall through
 *                              to the next one up.
 *                          'hide' — replace the rung with a 1×1 data URI so phones
 *                              download nothing at all (see EKWA_BANNER_BLANK_GIF).
 *                          Set by ekwa/page-banner; the legacy ekwa/inner-banner
 *                          and the <head> preload pass nothing and keep the
 *                          original ladder exactly.
 * }
 * @return array{rungs:array<int,array{max:int,url:string}>,full:array{url:string,width:int,height:int}}|null
 *               Rungs ordered smallest-first; null when the attachment is unresolved.
 */
function ekwa_inner_banner_bg_sources( $thumb_id, $opts = array() ) {
	$mobile = isset( $opts['mobile'] ) ? (string) $opts['mobile'] : 'crop';
	$full = wp_get_attachment_image_src( $thumb_id, 'full' );
	if ( ! $full || empty( $full[0] ) ) {
		return null;
	}

	// Serve WebP companions when the browser advertises support; the render_block
	// filter that swaps <img> URLs doesn't touch <source>, so we resolve here.
	$use_webp = function_exists( 'ekwa_webp_is_enabled' ) && ekwa_webp_is_enabled()
		&& function_exists( 'ekwa_webp_browser_supports' ) && ekwa_webp_browser_supports()
		&& function_exists( 'ekwa_webp_url_for' );
	$swap = static function ( $url ) use ( $use_webp ) {
		return $use_webp ? ekwa_webp_url_for( $url ) : $url;
	};

	// Viewport breakpoint → registered size (smallest first). ekwa-banner-mobile
	// is our ~480w crop (registered in ekwa_setup()) that fills the gap between
	// WordPress' default 300w and 768w. Until it's been generated for a given
	// image, the is_intermediate guard below skips it and the ≤480 viewport
	// falls through to the next rung (768w) — the same as before this size
	// existed — so a page is always valid; regeneration just improves phones.
	$ladder = array(
		480  => 'ekwa-banner-mobile', // ~480w — phones
		1024 => 'medium_large',       // ~768w — tablets
		1600 => 'large',              // ~1024w — laptops
	);

	// "Same image everywhere on phones" — drop the 480 rung so ≤480px falls
	// through to the next one up, which is exactly how the ladder behaved before
	// ekwa-banner-mobile existed.
	if ( 'full' === $mobile ) {
		unset( $ladder[480] );
	}

	$rungs = array();
	foreach ( $ladder as $max => $size ) {
		$img = wp_get_attachment_image_src( $thumb_id, $size );
		// [3] = is_intermediate: false means WP returned the full image (size
		// disabled or original smaller) — skip so we never ship full to a phone.
		if ( ! $img || empty( $img[3] ) ) {
			continue;
		}
		$rungs[] = array(
			'max' => (int) $max,
			'url' => (string) $swap( $img[0] ),
		);
	}

	// "No background on phones". Hiding the layer in CSS is not enough — a browser
	// fetches whichever <source> its media queries select whether or not CSS ends
	// up painting it, so the phone still pays for the download. Pointing the ≤480
	// breakpoint at a 1×1 data URI means there is no request at all. Emitted
	// unconditionally (not only when the crop exists), or ≤480 would fall through
	// to the 768w rung and download exactly what we're trying to avoid.
	if ( 'hide' === $mobile ) {
		$rungs = array_values( array_filter(
			$rungs,
			static function ( $rung ) {
				return $rung['max'] > 480;
			}
		) );
		array_unshift( $rungs, array( 'max' => 480, 'url' => EKWA_BANNER_BLANK_GIF ) );
	}

	return array(
		'rungs' => $rungs,
		'full'  => array(
			'url'    => (string) $swap( $full[0] ),
			'width'  => isset( $full[1] ) ? (int) $full[1] : 0,
			'height' => isset( $full[2] ) ? (int) $full[2] : 0,
		),
	);
}


/**
 * Responsive <picture> background for the inner banner.
 *
 * Art-directs the featured image by viewport so phones and tablets download a
 * small variant instead of the full image. Unlike srcset+sizes — which the
 * browser scales up by device-pixel-ratio (why a ~400px phone was pulling the
 * 768w file) — <picture> media queries pick a specific file per breakpoint,
 * DPR-independent. WebP is served when the browser advertises support (Accept
 * header), with the original JPG/PNG as fallback (same model as ekwa/div; the
 * response already carries Vary: Accept). Emitted as the LCP image: eager +
 * fetchpriority=high.
 *
 * Breakpoints map to WordPress' default sizes; each <source> is emitted only
 * when a real intermediate file exists, so a disabled/absent size falls through
 * to the next-larger source instead of pointing a small breakpoint at the full.
 *
 * @param int   $thumb_id Featured image attachment id.
 * @param array $opts     Optional. Passed through to ekwa_inner_banner_bg_sources()
 *                        ('mobile'), plus 'class' to override the <img> class —
 *                        ekwa/page-banner uses its own BEM prefix. Defaults keep
 *                        the legacy ekwa/inner-banner output byte-identical.
 * @return string <picture> markup, or '' when the attachment is unresolved.
 */
function ekwa_inner_banner_bg_picture( $thumb_id, $opts = array() ) {
	// 'sources': a ready-made ladder (ekwa/page-banner's mobile layouts build
	// their own); otherwise the shared ladder, as always.
	$sources = isset( $opts['sources'] ) && is_array( $opts['sources'] )
		? $opts['sources']
		: ekwa_inner_banner_bg_sources( $thumb_id, $opts );
	if ( ! $sources ) {
		return '';
	}

	$img_class = ! empty( $opts['class'] ) ? (string) $opts['class'] : 'ekwa-inner-banner__bg';

	$out = '<picture>';
	foreach ( $sources['rungs'] as $rung ) {
		// esc_url() drops data: URIs (it isn't in the allowed protocol list), and
		// the "no background on phones" rung is exactly that — so escape the two
		// kinds of source with the escaper each one needs.
		$src = 0 === strpos( $rung['url'], 'data:' )
			? esc_attr( $rung['url'] )
			: esc_url( $rung['url'] );
		$out .= '<source media="(max-width: ' . (int) $rung['max'] . 'px)"'
			. ' srcset="' . $src . '">';
	}

	// Default fallback <img> = full original, carrying the attachment's alt
	// text (empty when the media library entry has none, which browsers/AT
	// treat as decorative) + LCP hints. data-ekwa-no-webp stops the
	// render_block filter re-swapping a URL we've already resolved above.
	//
	// decoding defaults to "sync", not "async", regardless of the global
	// Performance setting: this image is the inner page's LCP element, and
	// decoding=async lets the browser paint a frame *without* it, pushing the
	// LCP paint into a later frame (PageSpeed's "element render delay" subpart).
	// The async default stays right for the ordinary in-content images it was
	// written for — it's only wrong for the one image the page is measured on.
	//
	// Filterable because sync decoding is main-thread work: on a large banner it
	// can show up as Total Blocking Time, so it's a real trade (earlier LCP paint
	// vs. a busier main thread) worth being able to A/B per site rather than a
	// setting that's obviously right in both directions.
	$decoding = apply_filters( 'ekwa_inner_banner_decoding', 'sync', $thumb_id );
	$decoding = in_array( $decoding, array( 'sync', 'async', 'auto' ), true ) ? $decoding : 'sync';

	$full = $sources['full'];
	$alt  = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
	$out .= '<img class="' . esc_attr( $img_class ) . '" src="' . esc_url( $full['url'] ) . '" alt="' . esc_attr( $alt ) . '"';
	if ( $full['width'] )  { $out .= ' width="' . $full['width'] . '"'; }
	if ( $full['height'] ) { $out .= ' height="' . $full['height'] . '"'; }
	$out .= ' loading="eager" fetchpriority="high" decoding="' . esc_attr( $decoding ) . '"';
	$out .= ' data-ekwa-no-webp="1">';
	$out .= '</picture>';

	return $out;
}


/**
 * Server-side render callback for the ekwa/inner-banner block.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_inner_banner_block( $attrs ) {
	$is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;
	$is_real = is_page() && ! is_front_page();

	// Outside the editor (e.g. archives, front page), bail out.
	if ( ! $is_real && ! $is_rest ) {
		return '';
	}

	$overlay_opacity  = isset( $attrs['overlayOpacity'] ) ? absint( $attrs['overlayOpacity'] ) : 50;
	$min_height       = isset( $attrs['minHeight'] )      ? absint( $attrs['minHeight'] )      : 200;
	$show_breadcrumbs = (bool) ( $attrs['showBreadcrumbs'] ?? true );
	$aria_label       = isset( $attrs['ariaLabel'] )      ? trim( (string) $attrs['ariaLabel'] ) : '';

	// Resolve heading data and featured image.
	$bg_url   = '';
	$thumb_id = 0;
	if ( $is_real ) {
		$post_id   = get_the_ID();
		$data      = ekwa_inner_banner_heading_data();
		$is_sample = false;

		// The featured image is emitted below as a responsive <picture> (not a
		// CSS background) so it's LCP-discoverable, art-directed per breakpoint,
		// WebP-served with a fallback, and carries fetchpriority=high — none of
		// which a CSS background-image can do. See ekwa_inner_banner_bg_picture().
		$thumb_id = has_post_thumbnail( $post_id ) ? (int) get_post_thumbnail_id( $post_id ) : 0;
		$bg_url   = $thumb_id ? (string) wp_get_attachment_image_url( $thumb_id, 'full' ) : '';
	} else {
		// Editor-only template preview — no real post context.
		$data = array(
			'mode'       => 'different',
			'page_title' => __( 'Sample Page Title', 'ekwa' ),
			'menu_name'  => __( 'Menu Name', 'ekwa' ),
		);
		$is_sample = true;
	}

	// Min-height only — the featured image is an <img> layer, not a CSS
	// background (see the ekwa-inner-banner__bg <img> emitted below).
	$inline = 'min-height:' . $min_height . 'px;';

	// Build wrapper classes — keep our base hook + a flag when a bg image is present.
	$extra_classes = array( 'ekwa-inner-banner' );
	if ( $bg_url ) {
		$extra_classes[] = 'ekwa-inner-banner--has-bg';
	}
	if ( $is_sample ) {
		$extra_classes[] = 'ekwa-inner-banner--editor-preview';
	}

	// get_block_wrapper_attributes() merges:
	//   • is-style-{name} from the registered style variations
	//   • has-{slug}-background-color / has-{slug}-color / has-background / has-text-color
	//   • inline color styles when the user picks a custom hex
	//   • the user's "Additional CSS classes"
	$wrapper_attrs = get_block_wrapper_attributes( array(
		'class' => implode( ' ', $extra_classes ),
		'style' => $inline,
	) );

	// Optional custom aria-label turns the banner into a labelled landmark region.
	$aria_attr = '' !== $aria_label ? ' aria-label="' . esc_attr( $aria_label ) . '"' : '';

	$out  = '<section ' . $wrapper_attrs . $aria_attr . '>';

	// Featured-image background layer — responsive <picture>, art-directed so
	// phones/tablets fetch a small variant instead of the full image; WebP with
	// a JPG/PNG fallback; eager + fetchpriority=high for the LCP. Decorative.
	if ( $thumb_id ) {
		$out .= ekwa_inner_banner_bg_picture( $thumb_id );
	}

	// Overlay (only when bg image is present and opacity > 0).
	if ( $bg_url && $overlay_opacity > 0 ) {
		$out .= '<div class="ekwa-inner-banner__overlay" style="opacity:' . ( $overlay_opacity / 100 ) . '"></div>';
	}

	$out .= '<div class="ekwa-inner-banner__content">';

	// Heading logic — same as before. For the editor preview we always render
	// the "different" path so users see how the menu-name layout looks.
	if ( 'same' === $data['mode'] ) {
		$out .= '<h1 class="ekwa-inner-banner__heading">' . esc_html( $data['page_title'] ) . '</h1>';
	} else {
		$out .= '<p class="ekwa-inner-banner__heading">' . esc_html( $data['menu_name'] ) . '</p>';
	}

	// Breadcrumbs.
	if ( $show_breadcrumbs ) {
		$out .= '<nav class="ekwa-inner-banner__breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'ekwa' ) . '">';
		if ( $is_sample ) {
			$out .= '<span><a href="#">' . esc_html__( 'Home', 'ekwa' ) . '</a>'
				. ' &raquo; <span>' . esc_html( $data['page_title'] ) . '</span></span>';
		} elseif ( function_exists( 'yoast_breadcrumb' ) ) {
			$out .= yoast_breadcrumb( '<span>', '</span>', false );
		} elseif ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
			ob_start();
			rank_math_the_breadcrumbs();
			$out .= ob_get_clean();
		} else {
			$out .= '<span><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'ekwa' ) . '</a>'
				. ' &raquo; <span>' . esc_html( get_the_title() ) . '</span></span>';
		}
		$out .= '</nav>';
	}

	$out .= '</div>'; // .content
	$out .= '</section>';

	return $out;
}


/**
 * Server-side render callback for the ekwa/page-title block.
 *
 * Only renders the page title (<h1>) when the menu name differs from
 * the page title — because in that case the banner shows the shorter
 * menu name and the full title needs to appear below the banner.
 *
 * When menu name equals page title (or page is not in the menu), the
 * banner already contains the <h1>, so this block outputs nothing.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_page_title_block( $attrs ) {
	if ( ! is_page() || is_front_page() ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<div class="ekwa-page-title" style="opacity:.5"><h1>Page Title (conditional)</h1></div>';
		}
		return '';
	}

	$data = ekwa_inner_banner_heading_data();

	// Only show when menu name differs from page title.
	if ( 'different' !== $data['mode'] ) {
		return '';
	}

	return '<div class="ekwa-page-title"><h1 class="ekwa-page-title__heading">'
		. esc_html( $data['page_title'] )
		. '</h1></div>';
}

/**
 * Server-side render callback for the ekwa/card-link block.
 *
 * Renders the card as an <a> tag wrapping InnerBlocks content.
 * Falls back to a <div> when no URL is provided.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_card_link_block( $attrs, $content ) {
	$url     = ekwa_resolve_block_link_url( $attrs );
	$new_tab = ! empty( $attrs['newTab'] );
	$rel_val = isset( $attrs['rel'] )    ? sanitize_text_field( $attrs['rel'] ) : '';

	$extra_attrs = array( 'class' => 'ekwa-card-link' );

	$wrapper_attrs = get_block_wrapper_attributes( $extra_attrs );

	if ( ! $url ) {
		return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
	}

	$target_attr = $new_tab ? ' target="_blank"' : '';
	$rel_parts   = array();
	if ( $new_tab ) {
		$rel_parts[] = 'noopener';
		$rel_parts[] = 'noreferrer';
	}
	if ( $rel_val ) {
		$rel_parts[] = $rel_val;
	}
	$rel_attr = $rel_parts ? ' rel="' . esc_attr( implode( ' ', array_unique( $rel_parts ) ) ) . '"' : '';

	return '<a href="' . esc_url( $url ) . '"' . $target_attr . $rel_attr . ' ' . $wrapper_attrs . '>'
		. $content
		. '</a>';
}


/**
 * Permissive color sanitizer for FAQ CSS variables.
 *
 * Accepts hex (#abc / #aabbcc / #aabbccdd), rgb()/rgba(), hsl()/hsla(),
 * and var(--token) values. Anything else is stripped — this prevents
 * style-attribute injection while supporting theme palette tokens that
 * the block editor sometimes returns as CSS custom properties.
 *
 * @param string $value Raw color value from block attribute.
 * @return string Safe color string, or '' if none of the patterns match.
 */
function ekwa_faq_sanitize_color( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';
	if ( '' === $value ) {
		return '';
	}
	if ( preg_match( '/^#([a-f0-9]{3,4}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $value ) ) {
		return $value;
	}
	if ( preg_match( '/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/-]+\)$/i', $value ) ) {
		return $value;
	}
	if ( preg_match( '/^var\(\s*--[a-z0-9_-]+(\s*,\s*[^()]+)?\s*\)$/i', $value ) ) {
		return $value;
	}
	return '';
}

/**
 * Expand read-only text shortcodes for FAQ schema without consuming IDs or
 * once-per-request assets from other shortcode callbacks.
 *
 * @param string $text Question or rendered answer HTML.
 * @return string
 */
function ekwa_faq_schema_do_shortcode( $text ) {
	global $shortcode_tags;

	if ( false === strpos( $text, '[' ) ) {
		return $text;
	}

	$safe_callbacks = array(
		'ekwa_phone_shortcode',
		'ekwa_address_shortcode',
		'ekwa_copyright_shortcode',
		'ekwa_hours_shortcode',
		'ekwa_related_articles_heading_shortcode',
	);
	$skip_stateful = static function ( $output, $tag, $atts, $matches ) use ( &$shortcode_tags, $safe_callbacks ) {
		if ( false !== $output || in_array( $shortcode_tags[ $tag ] ?? null, $safe_callbacks, true ) ) {
			return $output;
		}
		return $matches[0];
	};

	add_filter( 'pre_do_shortcode_tag', $skip_stateful, PHP_INT_MAX, 4 );
	try {
		return do_shortcode( $text );
	} finally {
		remove_filter( 'pre_do_shortcode_tag', $skip_stateful, PHP_INT_MAX );
	}
}

/**
 * Escape shortcode delimiters inside JSON strings while preserving arrays.
 *
 * @param string $schema_json Encoded FAQ schema.
 * @return string
 */
function ekwa_faq_schema_escape_brackets( $schema_json ) {
	$escaped_json = preg_replace_callback(
		'/"[^"\\\\]*+(?:\\\\.[^"\\\\]*+)*+"/',
		static function ( $matches ) {
			return str_replace( array( '[', ']' ), array( '\u005B', '\u005D' ), $matches[0] );
		},
		$schema_json
	);

	return null !== $escaped_json ? $escaped_json : $schema_json;
}

/**
 * Server-side render callback for the ekwa/faq block.
 *
 * Wraps inner ekwa/faq-item blocks in a <div class="ekwa-faq"> with custom
 * CSS variables for color overrides, plus data attributes consumed by the
 * frontend toggle JS. When emitSchema is enabled, walks the parsed inner
 * blocks to build a FAQPage JSON-LD <script> tag in the same output.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content Rendered InnerBlocks HTML.
 * @param object $block   WP_Block instance (used to walk parsed inner blocks).
 * @return string
 */
function ekwa_render_faq_block( $attrs, $content, $block = null ) {
	$accent      = isset( $attrs['accentColor'] )   ? ekwa_faq_sanitize_color( $attrs['accentColor'] )   : '';
	$q_color     = isset( $attrs['questionColor'] ) ? ekwa_faq_sanitize_color( $attrs['questionColor'] ) : '';
	$a_color     = isset( $attrs['answerColor'] )   ? ekwa_faq_sanitize_color( $attrs['answerColor'] )   : '';
	$item_bg     = isset( $attrs['itemBg'] )        ? ekwa_faq_sanitize_color( $attrs['itemBg'] )        : '';
	$accordion   = ! empty( $attrs['accordion'] );
	$first_open  = ! empty( $attrs['firstOpen'] );
	$emit_schema = ! isset( $attrs['emitSchema'] ) || ! empty( $attrs['emitSchema'] );

	$style_parts = array();
	if ( $accent )  { $style_parts[] = '--ekwa-faq-accent:'   . $accent;  }
	if ( $q_color ) { $style_parts[] = '--ekwa-faq-q-color:'  . $q_color; }
	if ( $a_color ) { $style_parts[] = '--ekwa-faq-a-color:'  . $a_color; }
	if ( $item_bg ) { $style_parts[] = '--ekwa-faq-item-bg:'  . $item_bg; }

	$extra = array( 'class' => 'ekwa-faq' );
	if ( $style_parts ) {
		$extra['style'] = implode( ';', $style_parts ) . ';';
	}
	if ( $accordion ) {
		$extra['data-accordion'] = '1';
	}
	if ( $first_open ) {
		$extra['data-first-open'] = '1';
	}
	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	// Build FAQPage JSON-LD by walking the parsed inner blocks.
	$schema_html = '';
	if ( $emit_schema && $block && ! empty( $block->parsed_block['innerBlocks'] ) ) {
		$entities = array();
		foreach ( $block->parsed_block['innerBlocks'] as $inner ) {
			if ( 'ekwa/faq-item' !== $inner['blockName'] ) {
				continue;
			}
			$question = isset( $inner['attrs']['question'] ) ? wp_strip_all_tags( ekwa_faq_schema_do_shortcode( $inner['attrs']['question'] ) ) : '';
			$question = trim( html_entity_decode( $question, ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $question ) {
				continue;
			}

			// Render the inner blocks of the faq-item to get the answer HTML.
			$answer_html = '';
			if ( ! empty( $inner['innerBlocks'] ) ) {
				foreach ( $inner['innerBlocks'] as $child ) {
					$answer_html .= render_block( $child );
				}
			} else {
				$answer_html = isset( $inner['innerHTML'] ) ? $inner['innerHTML'] : '';
			}

			$answer_text = trim( wp_strip_all_tags( ekwa_faq_schema_do_shortcode( $answer_html ) ) );
			$answer_text = preg_replace( '/\s+/', ' ', $answer_text );
			if ( '' === $answer_text ) {
				continue;
			}

			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer_text,
				),
			);
		}

		if ( $entities ) {
			$schema = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $entities,
			);
			// JSON_HEX_TAG writes < and > as hex escapes, so no string can end
			// the <script> early; the JSON parses to exactly the same data.
			$schema_json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
			// Keep later shortcode passes out of strings while preserving array brackets.
			$schema_json = ekwa_faq_schema_escape_brackets( $schema_json );
			$schema_html = '<script type="application/ld+json">'
				. $schema_json
				. '</script>';
		}
	}

	return '<div ' . $wrapper_attrs . '>' . $content . '</div>' . $schema_html;
}


/**
 * Server-side render callback for the ekwa/faq-item block.
 *
 * Renders <details>/<summary> so the block works without JavaScript;
 * the frontend script enhances it (single-open accordion, smooth toggle).
 *
 * @param array  $attrs   Block attributes.
 * @param string $content Rendered InnerBlocks HTML (the answer).
 * @return string
 */
function ekwa_render_faq_item_block( $attrs, $content ) {
	$question     = isset( $attrs['question'] ) ? wp_kses( $attrs['question'], array(
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
	) ) : '';
	$default_open = ! empty( $attrs['defaultOpen'] );

	$extra = array( 'class' => 'ekwa-faq__item' );
	if ( $default_open ) {
		$extra['class'] .= ' is-default-open';
	}
	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	$open_attr = $default_open ? ' open' : '';

	$html  = '<details ' . $wrapper_attrs . $open_attr . '>';
	$html .= '<summary class="ekwa-faq__q">';
	$html .= '<span class="ekwa-faq__q-text">' . $question . '</span>';
	$html .= '<span class="ekwa-faq__icon" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>';
	$html .= '</summary>';
	$html .= '<div class="ekwa-faq__a">' . $content . '</div>';
	$html .= '</details>';

	return $html;
}


/**
 * Server-side render callback for the ekwa/policy-pages block.
 *
 * Outputs a placeholder div + an inline fetch script that pulls a rendered
 * policy page from the central policies.ekwa.com endpoint, substituting
 * practice values from the Ekwa Settings page.
 *
 * Mapping from the legacy template-parts/default-blocks/policy-pages/block.php:
 *   - practise_name        → ekwa_practice_name option
 *   - email_address        → ekwa_email option
 *   - country              → ekwa_country option
 *   - adsense_number       → ekwa_adsense_number option (used when ad-tracking)
 *   - call_tracking_number → first location's `phone_new` (closest equivalent)
 *   - get_location(*)      → first row of the ekwa_locations option
 *   - get_field('select-policy-page') → block attribute `policyPageId`
 *
 * Phone selection follows the existing ad-tracking convention used elsewhere
 * in the theme (adward_number cookie or ?ads URL param → adsense number).
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_policy_pages_block( $attrs ) {
	$policy_id = isset( $attrs['policyPageId'] ) ? sanitize_text_field( $attrs['policyPageId'] ) : '';
	if ( '' === $policy_id ) {
		// Authors editing the page see the editor preview; on the front-end,
		// emit nothing so a half-configured block doesn't ship an empty
		// fetch to the policies API.
		if ( current_user_can( 'edit_posts' ) ) {
			return '<p><em>' . esc_html__( 'Policy Pages: choose a policy in the block sidebar.', 'ekwa' ) . '</em></p>';
		}
		return '';
	}

	$practice_name = (string) get_option( 'ekwa_practice_name', '' );
	$email         = (string) get_option( 'ekwa_email', '' );
	$country       = (string) get_option( 'ekwa_country', '' );
	$adsense       = (string) get_option( 'ekwa_adsense_number', '' );
	$locations     = get_option( 'ekwa_locations', array() );

	$first = is_array( $locations ) && ! empty( $locations ) ? (array) $locations[0] : array();
	$first = wp_parse_args( $first, array(
		'street' => '', 'city' => '', 'state' => '', 'zip' => '',
		'phone_new' => '', 'phone_existing' => '',
	) );

	// Ad-tracking override matches phone-dropdown convention.
	$is_ad = ( isset( $_COOKIE['adward_number'] ) || isset( $_GET['ads'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$phone = ( $is_ad && $adsense ) ? $adsense : $first['phone_new'];

	// Build the upstream URL. Use http_build_query (NOT add_query_arg) because
	// add_query_arg does not URL-encode the values it is given. The street
	// address frequently contains a "#" (e.g. "... Pkwy #150"); left unencoded
	// that "#" starts a URL fragment in the browser's fetch(), so everything
	// after it (city/state/zip/email) is silently dropped from the request.
	// PHP_QUERY_RFC3986 encodes "#" as %23, spaces as %20, etc.
	// `bussiness_name` is a typo in the upstream API contract — keep it.
	$params = array(
		'id'             => $policy_id,
		'bussiness_name' => $practice_name,
		'phone'          => $phone,
		'country'        => $country,
		'domain'         => home_url(),
		'address'        => $first['street'],
		'city'           => $first['city'],
		'state'          => $first['state'],
		'zip'            => $first['zip'],
		'email'          => $email,
	);
	$url = 'https://policies.ekwa.com/wp-json/ws/v1/policy_page?'
		. http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );

	// Unique container id so multiple instances on a page don't collide.
	$uid = 'ekwa-policy-' . wp_generate_uuid4();

	$wrapper_attrs = get_block_wrapper_attributes( array( 'class' => 'ekwa-policy-pages' ) );

	// The last copy the server fetched (refreshed in the background, never
	// during this render), so the legal text is in the page even when the
	// policy service is slow or unreachable, or JavaScript doesn't run.
	$copy = ekwa_policy_pages_server_copy( $url, $policy_id );

	$html  = '<div ' . $wrapper_attrs . '>';
	$html .= '<div id="' . esc_attr( $uid ) . '">';
	if ( '' !== $copy ) {
		$html .= $copy;
	} else {
		$html .= '<noscript><p class="ekwa-policy-pages__status">'
			. esc_html__( 'This policy needs JavaScript to load. Please enable JavaScript or contact us for a copy.', 'ekwa' )
			. '</p></noscript>';
	}
	$html .= '</div>';

	// The browser still asks the service for the current version and swaps it
	// in. A plain GET (no Content-Type header, so no CORS preflight), a bounded
	// wait, and only a successful response with policy HTML replaces anything.
	// When it fails and there is no server copy, a visible message says so.
	$html .= '<script>(function(){';
	$html .= 'var c=document.getElementById(' . wp_json_encode( $uid ) . ');';
	$html .= 'if(!c)return;';
	$html .= 'var u=' . wp_json_encode( $url ) . ',has=' . ( '' !== $copy ? 'true' : 'false' ) . ';';
	$html .= 'var L=' . wp_json_encode( array(
		'loading' => __( 'Loading the policy…', 'ekwa' ),
		'failed'  => __( 'The policy could not be loaded right now.', 'ekwa' ),
		'retry'   => __( 'Try again', 'ekwa' ),
	) ) . ';';
	$html .= 'function say(t,retry){var p=document.createElement("p");p.className="ekwa-policy-pages__status";p.setAttribute("role","status");p.textContent=t;';
	$html .= 'if(retry){var b=document.createElement("button");b.type="button";b.className="ekwa-policy-pages__retry";b.textContent=L.retry;b.addEventListener("click",load);p.appendChild(document.createTextNode(" "));p.appendChild(b);}';
	$html .= 'c.innerHTML="";c.appendChild(p);}';
	$html .= 'function load(){';
	$html .= 'if(!has)say(L.loading,false);';
	$html .= 'var ac=window.AbortController?new AbortController():null,done=false;';
	$html .= 'var tm=setTimeout(function(){if(ac)ac.abort();fail(new Error("timeout"));},15000);';
	$html .= 'function fail(e){if(done)return;done=true;clearTimeout(tm);if(window.console)console.log("ekwa-policy-pages error",e);if(!has)say(L.failed,true);}';
	$html .= 'fetch(u,ac?{signal:ac.signal}:{})';
	$html .= '.then(function(r){if(!r.ok)throw new Error("HTTP "+r.status);return r.text();})';
	$html .= '.then(function(t){var h=t;try{h=JSON.parse(t);}catch(e){}';
	$html .= 'if(typeof h!=="string"||/<(?:html|head|body)[\s>]|<!doctype/i.test(h)||h.replace(/<[^>]*>/g,"").trim().length<200)throw new Error("unexpected response");';
	$html .= 'if(done)return;done=true;clearTimeout(tm);c.innerHTML=h;has=true;})';
	$html .= '.catch(fail);}';
	$html .= 'load();';
	$html .= '})();</script>';
	$html .= '</div>';

	return $html;
}

/**
 * The cached copy of a policy for the Policy Pages block, or ''.
 *
 * Copies live in one transient (90 days, renewed on every refresh), keyed by
 * the request URL — the URL carries the practice details and the phone (the
 * tracking number for ad visitors), so only a copy fetched for exactly this
 * URL is ever served; after a settings change the page has no copy until the
 * background refresh fetches one (the browser still loads it meanwhile).
 * A copy older than a day, or a missing one, is refreshed by a one-off cron
 * event; a failed refresh keeps the old copy and waits an hour before trying
 * again. Nothing is fetched during the render itself.
 *
 * Opt out (browser-only loading, as before 3.5.16):
 *   add_filter( 'ekwa_policy_pages_server_copy', '__return_false' );
 *
 * @param string $url       Policy service URL, as the browser requests it.
 * @param string $policy_id The block's policy id.
 * @return string Policy HTML (kses-filtered when it was stored) or ''.
 */
function ekwa_policy_pages_server_copy( $url, $policy_id ) {
	if ( ! apply_filters( 'ekwa_policy_pages_server_copy', true, $policy_id ) ) {
		return '';
	}

	$cache = get_transient( 'ekwa_policy_pages_cache' );
	$cache = is_array( $cache ) ? $cache : array();
	$key   = md5( $url );
	$entry = isset( $cache[ $key ] ) && is_array( $cache[ $key ] ) ? $cache[ $key ] : array();

	$fetched = (int) ( $entry['fetched'] ?? 0 );
	$tried   = (int) ( $entry['tried'] ?? 0 );
	$due     = ( time() - $fetched > DAY_IN_SECONDS ) && ( time() - $tried > HOUR_IN_SECONDS );

	// Queue the refresh from front-end views only (not editor previews or REST).
	$front = ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! wp_doing_cron();
	if ( $due && $front ) {
		$args = array( (string) $url, (string) $policy_id );
		if ( ! wp_next_scheduled( 'ekwa_policy_pages_refresh', $args ) ) {
			wp_schedule_single_event( time(), 'ekwa_policy_pages_refresh', $args );
		}
	}

	return (string) ( $entry['html'] ?? '' ); // Stored kses-filtered.
}

/**
 * Whether a response from the policy service is a policy worth showing.
 *
 * The service answers with the policy as a JSON-encoded HTML fragment. A
 * whole HTML document (a maintenance page, a captive portal, a host's error
 * page sent with 200) or a short message is not a policy and never replaces
 * a stored copy. Mirrored in the block's inline script.
 *
 * @param string $html Candidate policy HTML.
 * @return bool
 */
function ekwa_policy_pages_is_policy( $html ) {
	$html = (string) $html;
	if ( preg_match( '/<(?:html|head|body)[\s>]|<!doctype/i', $html ) ) {
		return false;
	}
	return strlen( trim( wp_strip_all_tags( $html ) ) ) >= 200;
}

/**
 * Fetch a policy from the policy service and store it (cron callback).
 *
 * Accepts what the browser accepts: a JSON-encoded HTML string or raw HTML,
 * from a 2xx response, that passes ekwa_policy_pages_is_policy(). Anything
 * else (an error or maintenance page, a JSON object, a short message, an
 * empty body, a timeout) leaves the stored copy as it is and only notes the
 * attempt.
 *
 * @param string $url       Policy service URL.
 * @param string $policy_id The block's policy id.
 * @return bool Whether a new copy was stored.
 */
function ekwa_policy_pages_refresh( $url, $policy_id = '' ) {
	$url = (string) $url;
	if ( 0 !== strpos( $url, 'https://policies.ekwa.com/wp-json/ws/v1/policy_page?' ) ) {
		return false;
	}

	$html     = '';
	$response = wp_remote_get( $url, array(
		'timeout'     => 10,
		'redirection' => 3,
		'headers'     => array( 'Accept' => 'application/json, text/html;q=0.9' ),
	) );
	if ( ! is_wp_error( $response ) ) {
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code >= 200 && $code < 300 && '' !== trim( $body ) ) {
			$decoded = json_decode( $body, true );
			if ( is_string( $decoded ) ) {
				$html = $decoded;
			} elseif ( null === $decoded && JSON_ERROR_NONE !== json_last_error() ) {
				$html = $body; // Raw HTML, as the browser also accepts.
			}
			if ( ! ekwa_policy_pages_is_policy( $html ) ) {
				$html = '';
			}
		}
	}

	$cache = get_transient( 'ekwa_policy_pages_cache' );
	$cache = is_array( $cache ) ? $cache : array();
	$key   = md5( $url );
	$entry = isset( $cache[ $key ] ) && is_array( $cache[ $key ] ) ? $cache[ $key ] : array();

	$entry['id']    = (string) $policy_id;
	$entry['tried'] = time();
	if ( '' !== $html ) {
		// Scripts and style blocks go whole (kses alone would leave their text).
		$entry['html']    = wp_kses_post( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $html ) );
		$entry['fetched'] = time();
	}
	unset( $cache[ $key ] );
	$cache[ $key ] = $entry; // Most recently touched last.

	// Keep the newest 20 (practice details change, old keys are left behind).
	if ( count( $cache ) > 20 ) {
		$cache = array_slice( $cache, -20, null, true );
	}

	// A cache, not site data: a transient, kept long past the daily refresh so
	// the last good copy survives an outage of the policy service.
	set_transient( 'ekwa_policy_pages_cache', $cache, 90 * DAY_IN_SECONDS );

	return '' !== $html;
}
add_action( 'ekwa_policy_pages_refresh', 'ekwa_policy_pages_refresh', 10, 2 );


/**
 * Server-side render callback for the ekwa/section block.
 *
 * Outputs a semantic HTML tag (section, header, footer, etc.) with optional
 * background image, overlay, and inner container.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_section_block( $attrs, $content ) {
	$tag             = isset( $attrs['tagName'] )        ? sanitize_key( $attrs['tagName'] ) : 'section';
	$container_width = isset( $attrs['containerWidth'] ) ? sanitize_text_field( $attrs['containerWidth'] ) : '';
	$bg_url          = isset( $attrs['bgImageUrl'] )     ? esc_url( $attrs['bgImageUrl'] ) : '';
	$bg_size         = isset( $attrs['bgSize'] )         ? sanitize_text_field( $attrs['bgSize'] ) : 'cover';
	$bg_position     = isset( $attrs['bgPosition'] )     ? sanitize_text_field( $attrs['bgPosition'] ) : '50% 50%';
	$bg_fixed        = ! empty( $attrs['bgFixed'] );
	$overlay_color   = isset( $attrs['overlayColor'] )   ? sanitize_text_field( $attrs['overlayColor'] ) : '';
	$overlay_opacity = isset( $attrs['overlayOpacity'] )  ? absint( $attrs['overlayOpacity'] ) : 50;

	$allowed_tags = array( 'section', 'div', 'header', 'footer', 'main', 'aside', 'article', 'nav' );
	if ( ! in_array( $tag, $allowed_tags, true ) ) {
		$tag = 'section';
	}

	// Build inline styles for background image.
	$bg_styles = '';
	if ( $bg_url ) {
		$bg_styles .= 'background-image:url(' . esc_url( $bg_url ) . ');';
		$bg_styles .= 'background-size:' . esc_attr( $bg_size ) . ';';
		$bg_styles .= 'background-position:' . esc_attr( $bg_position ) . ';';
		if ( $bg_fixed ) {
			$bg_styles .= 'background-attachment:fixed;';
		}
	}

	$extra = array( 'class' => 'ekwa-section' );
	if ( $bg_styles ) {
		$extra['style'] = $bg_styles;
	}
	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	// Overlay.
	$overlay_html = '';
	if ( $overlay_color ) {
		$opacity      = max( 0, min( 100, $overlay_opacity ) ) / 100;
		$overlay_html = '<div class="ekwa-section__overlay" style="background:'
			. esc_attr( $overlay_color ) . ';opacity:' . esc_attr( $opacity )
			. ';" aria-hidden="true"></div>';
	}

	// Inner container.
	$open  = '<div class="ekwa-section__inner">';
	$close = '</div>';
	if ( $container_width ) {
		$open  = '<div class="ekwa-section__container" style="max-width:'
			. esc_attr( $container_width ) . ';">';
		$close = '</div>';
	}

	return '<' . $tag . ' ' . $wrapper_attrs . '>'
		. $overlay_html
		. $open . $content . $close
		. '</' . $tag . '>';
}


/**
 * Server-side render callback for the ekwa/container block.
 *
 * Outputs a centered <div> with configurable max-width.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_container_block( $attrs, $content ) {
	$max_width = isset( $attrs['maxWidth'] ) ? sanitize_text_field( $attrs['maxWidth'] ) : '1280px';

	$extra = array(
		'class' => 'ekwa-container',
		'style' => 'max-width:' . esc_attr( $max_width ) . ';margin-left:auto;margin-right:auto;',
	);

	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
}


/**
 * Server-side render callback for the ekwa/flex block.
 *
 * Outputs a flexbox container with configurable direction, alignment, and wrap.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_flex_block( $attrs, $content ) {
	$tag             = isset( $attrs['tagName'] )        ? sanitize_key( $attrs['tagName'] ) : 'div';
	$direction       = isset( $attrs['direction'] )      ? sanitize_text_field( $attrs['direction'] ) : 'row';
	$justify_content = isset( $attrs['justifyContent'] ) ? sanitize_text_field( $attrs['justifyContent'] ) : 'flex-start';
	$align_items     = isset( $attrs['alignItems'] )     ? sanitize_text_field( $attrs['alignItems'] ) : 'center';
	$wrap            = isset( $attrs['wrap'] )            ? sanitize_text_field( $attrs['wrap'] ) : 'wrap';

	$allowed_tags = array( 'div', 'nav', 'header', 'footer', 'aside' );
	if ( ! in_array( $tag, $allowed_tags, true ) ) {
		$tag = 'div';
	}

	$style  = 'display:flex;';
	$style .= 'flex-direction:' . esc_attr( $direction ) . ';';
	$style .= 'justify-content:' . esc_attr( $justify_content ) . ';';
	$style .= 'align-items:' . esc_attr( $align_items ) . ';';
	$style .= 'flex-wrap:' . esc_attr( $wrap ) . ';';

	$extra = array(
		'class' => 'ekwa-flex',
		'style' => $style,
	);

	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	return '<' . $tag . ' ' . $wrapper_attrs . '>' . $content . '</' . $tag . '>';
}


/**
 * Server-side render callback for the ekwa/grid block.
 *
 * Outputs a CSS Grid container with data attributes for responsive breakpoints.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_grid_block( $attrs, $content ) {
	$columns        = isset( $attrs['columns'] )       ? absint( $attrs['columns'] ) : 3;
	$column_widths  = isset( $attrs['columnWidths'] )  ? sanitize_text_field( $attrs['columnWidths'] ) : '';
	$tablet_columns = isset( $attrs['tabletColumns'] ) ? absint( $attrs['tabletColumns'] ) : 2;
	$mobile_columns = isset( $attrs['mobileColumns'] ) ? absint( $attrs['mobileColumns'] ) : 1;

	$grid_template = $column_widths ? $column_widths : 'repeat(' . $columns . ', 1fr)';

	$style = 'display:grid;grid-template-columns:' . esc_attr( $grid_template ) . ';';

	$extra = array(
		'class' => 'ekwa-grid',
		'style' => $style,
	);

	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	$data_attrs = ' data-tablet-cols="' . esc_attr( $tablet_columns ) . '"'
		. ' data-mobile-cols="' . esc_attr( $mobile_columns ) . '"';

	return '<div ' . $wrapper_attrs . $data_attrs . '>' . $content . '</div>';
}


/**
 * Before WordPress core builds an ekwa/carousel block's default $content (by
 * rendering every inner block once), unhook the CSS/JS inliner so that pass
 * produces no side effects. ekwa_render_carousel_block() ignores $content and
 * re-renders each inner block itself to wrap it in .ekwa-carousel__item — re-adding
 * the filter there (see its first line) means that second, KEPT render is the only
 * one the inliner ever sees.
 *
 * Without this, the inliner's per-request dedupe (ekwa_inline_mark_emitted())
 * would mark each inner block's CSS as already emitted during core's discarded
 * first pass, so the manually re-rendered copy that actually reaches the page
 * would silently lose its <style> tag — e.g. an ekwa/youtube-video slide loses
 * .ekwa-video-embed's CSS and collapses to unstyled markup. Its JS still queues
 * fine either way, since ekwa_inline_queue_script() dedupes into a footer-printed
 * array rather than depending on which render pass survives.
 *
 * @param mixed $pre_render Existing filter value (passed through unchanged).
 * @param array $parsed_block
 * @return mixed
 */
function ekwa_carousel_unhook_inliner_for_prerender( $pre_render, $parsed_block ) {
	if ( isset( $parsed_block['blockName'] ) && 'ekwa/carousel' === $parsed_block['blockName'] ) {
		remove_filter( 'render_block', 'ekwa_inline_block_assets', 10 );
	}
	return $pre_render;
}
add_filter( 'pre_render_block', 'ekwa_carousel_unhook_inliner_for_prerender', 10, 2 );

/**
 * Whether the blocks rendering right now are inside core's discarded first pass
 * over an ekwa/carousel's inner blocks (see ekwa_carousel_unhook_inliner_for_prerender()).
 *
 * Anything a block emits only once per page behind a static flag must not spend
 * that flag in this pass: the output is thrown away, so the copy that reaches the
 * page would go out without it. ekwa_video_transcript_assets_once() checks this —
 * otherwise a transcript video inside a carousel (or after one) gets a toggle with
 * no script or style, and the button does nothing.
 *
 * A depth, not a flag, so a carousel nested in a carousel's slides stays in the
 * discarded pass until the outer one's own render callback runs.
 *
 * @param int $delta +1 entering the pass, -1 leaving it, 0 to only read.
 * @return bool True while the output being rendered will be discarded.
 */
function ekwa_carousel_discarded_render( $delta = 0 ) {
	static $depth = 0;
	$depth = max( 0, $depth + (int) $delta );
	return $depth > 0;
}

/**
 * Enter the discarded pass for an ekwa/carousel that core is about to render.
 *
 * Runs last and only when no filter short-circuited the render, so every entry
 * is matched by ekwa_render_carousel_block() leaving it.
 *
 * @param mixed $pre_render Existing filter value (passed through unchanged).
 * @param array $parsed_block
 * @return mixed
 */
function ekwa_carousel_enter_discarded_render( $pre_render, $parsed_block ) {
	if ( null === $pre_render && isset( $parsed_block['blockName'] ) && 'ekwa/carousel' === $parsed_block['blockName'] ) {
		ekwa_carousel_discarded_render( 1 );
	}
	return $pre_render;
}
add_filter( 'pre_render_block', 'ekwa_carousel_enter_discarded_render', PHP_INT_MAX, 2 );

/**
 * Build the inner markup of a carousel arrow button.
 *
 * With no custom markup this returns the original Font Awesome chevron, so
 * every existing carousel renders exactly as before. Custom SVG is sanitized
 * (ekwa_sanitize_svg_markup strips scripts and event handlers) and returns ''
 * when the input isn't an SVG at all — either way we fall back to the chevron
 * rather than emitting a button with nothing in it.
 *
 * The icon is wrapped in an aria-hidden span: the button already carries its
 * own aria-label, so a <title> inside pasted markup must not be announced too.
 *
 * @param string $custom    Raw SVG markup from the prevIcon/nextIcon attribute.
 * @param string $direction 'prev' or 'next' — selects the default chevron.
 * @return string
 */
function ekwa_carousel_arrow_icon( $custom, $direction ) {
	$svg = function_exists( 'ekwa_sanitize_svg_markup' )
		? ekwa_sanitize_svg_markup( $custom )
		: '';

	if ( '' !== $svg ) {
		return '<span class="ekwa-carousel__arrow-icon" aria-hidden="true">' . $svg . '</span>';
	}

	$chevron = ( 'prev' === $direction ) ? 'fa-chevron-left' : 'fa-chevron-right';

	return '<i class="fa-solid ' . $chevron . '" aria-hidden="true"></i>';
}

/**
 * Server-side render callback for the ekwa/carousel block.
 *
 * Each top-level inner block becomes a slide. Frontend script + style are
 * auto-enqueued by WP via the block.json viewScript / style handles, so they
 * load only on pages where the carousel is actually used.
 *
 * @param array    $attrs Block attributes.
 * @param string   $content InnerBlocks HTML (unused — we render slides from block tree).
 * @param WP_Block $block   Parsed block, gives us the inner block array.
 * @return string
 */
function ekwa_render_carousel_block( $attrs, $content, $block ) {
	// Restore the inliner (see ekwa_carousel_unhook_inliner_for_prerender()) before
	// we do the one render pass whose output is actually kept.
	add_filter( 'render_block', 'ekwa_inline_block_assets', 10, 2 );
	// Core's discarded pass over the inner blocks is over; the slides below are kept.
	ekwa_carousel_discarded_render( -1 );

	$desktop      = isset( $attrs['desktopItems'] )     ? max( 1, absint( $attrs['desktopItems'] ) )     : 3;
	$tablet       = isset( $attrs['tabletItems'] )      ? max( 1, absint( $attrs['tabletItems'] ) )      : 2;
	$mobile       = isset( $attrs['mobileItems'] )      ? max( 1, absint( $attrs['mobileItems'] ) )      : 1;
	$tablet_bp    = isset( $attrs['tabletBreakpoint'] ) ? max( 1, absint( $attrs['tabletBreakpoint'] ) ) : 992;
	$mobile_bp    = isset( $attrs['mobileBreakpoint'] ) ? max( 1, absint( $attrs['mobileBreakpoint'] ) ) : 600;
	$show_arrows  = ! empty( $attrs['showArrows'] );
	$show_dots    = ! empty( $attrs['showDots'] );

	// Where the prev/next buttons sit. "inside" is the original behaviour —
	// overlaying the slide edges — so existing carousels are unaffected.
	$arrow_positions = array(
		'inside', 'outside',
		'top-left', 'top-center', 'top-right',
		'bottom-left', 'bottom-center', 'bottom-right',
	);
	$arrow_pos    = isset( $attrs['arrowPosition'] ) && in_array( $attrs['arrowPosition'], $arrow_positions, true )
		? $attrs['arrowPosition']
		: 'inside';
	$arrow_gap    = isset( $attrs['arrowGap'] )    ? max( 0, absint( $attrs['arrowGap'] ) )    : 12;
	$arrow_offset = isset( $attrs['arrowOffset'] ) ? max( 0, absint( $attrs['arrowOffset'] ) ) : 16;

	// Optional author-supplied arrow icons. Empty (the default) keeps the
	// built-in chevrons — see ekwa_carousel_arrow_icon().
	$prev_icon    = isset( $attrs['prevIcon'] ) ? (string) $attrs['prevIcon'] : '';
	$next_icon    = isset( $attrs['nextIcon'] ) ? (string) $attrs['nextIcon'] : '';

	$autoplay     = ! empty( $attrs['autoplay'] );
	$autoplay_int = isset( $attrs['autoplayInterval'] ) ? max( 500, absint( $attrs['autoplayInterval'] ) ) : 5000;
	$loop         = ! empty( $attrs['loop'] );
	$gap          = isset( $attrs['gap'] )   ? absint( $attrs['gap'] )   : 20;
	$speed        = isset( $attrs['speed'] ) ? max( 50, absint( $attrs['speed'] ) ) : 350;
	$aria_label   = isset( $attrs['ariaLabel'] ) ? sanitize_text_field( $attrs['ariaLabel'] ) : '';

	// Render each top-level inner block individually so each becomes one slide.
	$slides = '';
	if ( $block instanceof WP_Block && ! empty( $block->parsed_block['innerBlocks'] ) ) {
		foreach ( $block->parsed_block['innerBlocks'] as $inner ) {
			$slides .= '<div class="ekwa-carousel__item">' . render_block( $inner ) . '</div>';
		}
	}

	if ( '' === $slides ) {
		return '';
	}

	$data  = ' data-desktop-items="' . esc_attr( $desktop ) . '"';
	$data .= ' data-tablet-items="'  . esc_attr( $tablet )  . '"';
	$data .= ' data-mobile-items="'  . esc_attr( $mobile )  . '"';
	$data .= ' data-tablet-bp="'     . esc_attr( $tablet_bp ) . '"';
	$data .= ' data-mobile-bp="'     . esc_attr( $mobile_bp ) . '"';
	$data .= ' data-show-arrows="'   . ( $show_arrows ? 'true' : 'false' ) . '"';
	$data .= ' data-show-dots="'     . ( $show_dots   ? 'true' : 'false' ) . '"';
	$data .= ' data-autoplay="'      . ( $autoplay    ? 'true' : 'false' ) . '"';
	$data .= ' data-autoplay-interval="' . esc_attr( $autoplay_int ) . '"';
	$data .= ' data-loop="'          . ( $loop ? 'true' : 'false' ) . '"';
	$data .= ' data-gap="'           . esc_attr( $gap ) . '"';
	$data .= ' data-speed="'         . esc_attr( $speed ) . '"';

	// Only claim the space a position reserves when the arrows are drawn at all.
	$root_class = 'ekwa-carousel' . ( $show_arrows ? ' ekwa-carousel--arrows-' . $arrow_pos : '' );
	$root_style = sprintf(
		'--ekwa-arrow-gap:%dpx;--ekwa-arrow-offset:%dpx;',
		$arrow_gap,
		$arrow_offset
	);

	$wrapper_attrs = get_block_wrapper_attributes( array(
		'class'      => $root_class,
		'style'      => $root_style,
		'aria-label' => $aria_label ? $aria_label : __( 'Carousel', 'ekwa' ),
	) );

	$html  = '<div ' . $wrapper_attrs . $data . '>';
	$html .=   '<div class="ekwa-carousel__viewport">';
	$html .=     '<div class="ekwa-carousel__track">' . $slides . '</div>';
	$html .=   '</div>';

	if ( $show_arrows ) {
		// The arrows live in a wrapper so the corner positions can lay them out
		// as a pair. For the inside/outside positions the wrapper is inert
		// (static, no box), leaving each arrow positioned against the carousel
		// exactly as before. The wrapper is also what a converted Owl carousel
		// maps its `.owl-nav` class onto.
		$html .= '<div class="ekwa-carousel__nav">';
		$html .= '<button type="button" class="ekwa-carousel__arrow ekwa-carousel__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'ekwa' ) . '">' . ekwa_carousel_arrow_icon( $prev_icon, 'prev' ) . '</button>';
		$html .= '<button type="button" class="ekwa-carousel__arrow ekwa-carousel__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'ekwa' ) . '">' . ekwa_carousel_arrow_icon( $next_icon, 'next' ) . '</button>';
		$html .= '</div>';
	}

	if ( $show_dots ) {
		// role="group" (not "tablist"): the dots are slide-picker buttons in the
		// basic APG carousel pattern, not tabs controlling tabpanels. "tablist"
		// requires role="tab" children, which these <button>s are not — that
		// mismatch is what Lighthouse flags. "group" keeps the labeled grouping
		// without imposing required child roles.
		$html .= '<div class="ekwa-carousel__dots" role="group" aria-label="' . esc_attr__( 'Slide pagination', 'ekwa' ) . '"></div>';
	}

	$html .= '<div class="ekwa-carousel__sr-status" aria-live="polite" aria-atomic="true"></div>';
	$html .= '</div>';

	return $html;
}


/**
 * Resolve a block's link URL from its attributes.
 *
 * Three sources, controlled by the linkType attribute:
 *   - 'external'    → uses the url attribute as-is
 *   - 'internal'    → uses get_permalink( pageId ) for the chosen page/post
 *   - 'appointment' → uses ekwa_get_appointment_url()
 *
 * Caller is responsible for esc_url() on output.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_resolve_block_link_url( $attrs ) {
	$type = isset( $attrs['linkType'] ) ? sanitize_key( $attrs['linkType'] ) : 'external';

	if ( 'appointment' === $type ) {
		return ekwa_get_appointment_url();
	}
	if ( 'internal' === $type ) {
		$pid = isset( $attrs['pageId'] ) ? absint( $attrs['pageId'] ) : 0;
		if ( ! $pid ) {
			return '';
		}
		$link = get_permalink( $pid );
		return $link ? $link : '';
	}
	if ( 'media' === $type ) {
		// Prefer re-resolving from the attachment id so a moved or re-uploaded
		// file still links correctly; fall back to the URL stored at pick time
		// when the attachment is gone, rather than silently emitting nothing.
		$mid = isset( $attrs['mediaFileId'] ) ? absint( $attrs['mediaFileId'] ) : 0;
		if ( $mid ) {
			$link = wp_get_attachment_url( $mid );
			if ( $link ) {
				return $link;
			}
		}
		return isset( $attrs['mediaUrl'] ) ? (string) $attrs['mediaUrl'] : '';
	}
	return isset( $attrs['url'] ) ? (string) $attrs['url'] : '';
}


/**
 * Resolve <a class="ekwa-appointment-link"> hrefs to the live appointment URL.
 *
 * The RichText counterpart to the linkType==='appointment' branch above —
 * see ekwa-appointment-link-format.js. That format writes the appointment
 * URL into href only as an editor-preview convenience; the value baked into
 * saved content is never trusted on the front end, so it can't go stale when
 * the appointment URL setting changes. Runs on every block's rendered HTML
 * (paragraphs, headings, list items, anywhere RichText can carry a link), so
 * it opens with a cheap strpos() to skip the regex on the common case of no
 * such link being present.
 *
 * @param string $block_content Rendered block HTML.
 * @return string
 */
function ekwa_resolve_appointment_link_format( $block_content ) {
	if ( false === strpos( $block_content, 'ekwa-appointment-link' ) ) {
		return $block_content;
	}

	$appt_url = ekwa_get_appointment_url();

	return preg_replace_callback(
		'/<a\b[^>]*\bclass="[^"]*\bekwa-appointment-link\b[^"]*"[^>]*>/i',
		function ( $m ) use ( $appt_url ) {
			$tag = $m[0];
			return preg_match( '/\bhref="[^"]*"/i', $tag )
				? preg_replace( '/\bhref="[^"]*"/i', 'href="' . esc_attr( $appt_url ) . '"', $tag, 1 )
				: preg_replace( '/^<a\b/i', '<a href="' . esc_attr( $appt_url ) . '"', $tag, 1 );
		},
		$block_content
	);
}
add_filter( 'render_block', 'ekwa_resolve_appointment_link_format' );


/**
 * Server-side render callback for the ekwa/button block.
 *
 * Outputs a single <a> or <button> element with variant and size classes.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_button_block( $attrs ) {
	$text          = isset( $attrs['text'] )         ? $attrs['text'] : '';
	$url           = ekwa_resolve_block_link_url( $attrs );
	$new_tab       = ! empty( $attrs['newTab'] );
	$rel_val       = isset( $attrs['rel'] )          ? sanitize_text_field( $attrs['rel'] ) : '';
	$html_tag      = isset( $attrs['htmlTag'] )      ? sanitize_key( $attrs['htmlTag'] ) : 'a';
	$variant       = isset( $attrs['variant'] )      ? sanitize_key( $attrs['variant'] ) : 'filled';
	$size          = isset( $attrs['size'] )         ? sanitize_key( $attrs['size'] ) : 'default';
	$icon_class    = isset( $attrs['iconClass'] )    ? sanitize_text_field( $attrs['iconClass'] ) : '';
	$icon_position = isset( $attrs['iconPosition'] ) ? sanitize_key( $attrs['iconPosition'] ) : 'left';

	if ( ! in_array( $html_tag, array( 'a', 'button' ), true ) ) {
		$html_tag = 'a';
	}

	$classes = 'ekwa-btn ekwa-btn--' . $variant;
	if ( 'default' !== $size ) {
		$classes .= ' ekwa-btn--' . $size;
	}

	$extra = array( 'class' => $classes );

	// Handed to get_block_wrapper_attributes() rather than printed separately —
	// this block's supports (border radius, colors, spacing) already produce a
	// style attribute, and a second one would be invalid HTML. Core joins the
	// two with a space, so the trailing semicolon is required; it also puts the
	// supports LAST, which means a radius the author set in the Border panel
	// deliberately overrides the one carried over from the mockup.
	$inline_style = ekwa_inline_style_value( $attrs );
	if ( '' !== $inline_style ) {
		$extra['style'] = $inline_style . ';';
	}

	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	// Icon element.
	$icon_html = '';
	if ( $icon_class ) {
		$icon_html = '<i class="' . esc_attr( $icon_class ) . '" aria-hidden="true"></i>';
	}

	$content = '';
	if ( 'left' === $icon_position && $icon_html ) {
		$content .= $icon_html;
	}
	$content .= esc_html( $text );
	if ( 'right' === $icon_position && $icon_html ) {
		$content .= $icon_html;
	}

	if ( 'a' === $html_tag ) {
		$target_attr = $new_tab ? ' target="_blank"' : '';
		$rel_parts   = array();
		if ( $new_tab ) {
			$rel_parts[] = 'noopener';
			$rel_parts[] = 'noreferrer';
		}
		if ( $rel_val ) {
			$rel_parts[] = $rel_val;
		}
		$rel_attr = $rel_parts ? ' rel="' . esc_attr( implode( ' ', array_unique( $rel_parts ) ) ) . '"' : '';

		return '<a href="' . ( $url ? esc_url( $url ) : '#' ) . '"' . $target_attr . $rel_attr
			. ' ' . $wrapper_attrs . ekwa_render_custom_attributes( $attrs ) . '>' . $content . '</a>';
	}

	return '<button type="button" ' . $wrapper_attrs . ekwa_render_custom_attributes( $attrs ) . '>' . $content . '</button>';
}


/**
 * Server-side render callback for the ekwa/button-group block.
 *
 * Outputs a flex wrapper for button children.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_button_group_block( $attrs, $content ) {
	$justify_content = isset( $attrs['justifyContent'] ) ? sanitize_text_field( $attrs['justifyContent'] ) : 'flex-start';
	$direction       = isset( $attrs['direction'] )      ? sanitize_text_field( $attrs['direction'] ) : 'row';

	$style  = 'display:flex;flex-wrap:wrap;';
	$style .= 'justify-content:' . esc_attr( $justify_content ) . ';';
	$style .= 'flex-direction:' . esc_attr( $direction ) . ';';

	$extra = array(
		'class' => 'ekwa-button-group',
		'style' => $style,
	);

	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
}


/**
 * Server-side render callback for the ekwa/text block.
 *
 * Outputs a single inline element (<span>, <small>, <strong>, etc.).
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_text_block( $attrs ) {
	$tag        = isset( $attrs['tagName'] )   ? sanitize_key( $attrs['tagName'] ) : 'span';
	$text       = isset( $attrs['text'] )      ? $attrs['text'] : '';
	$class_name = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor     = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] ) : '';

	$allowed_tags = array( 'span', 'small', 'strong', 'b', 'em', 'i', 'u', 'mark', 'time', 'label', 'sup', 'sub' );
	if ( ! in_array( $tag, $allowed_tags, true ) ) {
		$tag = 'span';
	}

	$html = '<' . $tag;
	if ( $class_name ) { $html .= ' class="' . esc_attr( $class_name ) . '"'; }
	if ( $anchor )     { $html .= ' id="' . esc_attr( $anchor ) . '"'; }
	$html .= ekwa_render_inline_style_attr( $attrs );
	$html .= ekwa_render_custom_attributes( $attrs );
	$html .= '>' . esc_html( $text ) . '</' . $tag . '>';

	return $html;
}

/**
 * Render the `customAttributes` block attribute as HTML attribute markup.
 *
 * Allows blocks to expose passthrough attributes for client-side scripts
 * (counters, sliders, analytics hooks, ARIA wiring) without baking each
 * one into block.json. Restricted to a safe allowlist so authors can't
 * inject `style`, `onclick`, or other risky attributes via the converter.
 *
 * @param array $attrs Block attributes.
 * @return string Leading-space-prefixed attribute markup, or empty string.
 */
function ekwa_render_custom_attributes( $attrs ) {
	if ( empty( $attrs['customAttributes'] ) || ! is_array( $attrs['customAttributes'] ) ) {
		return '';
	}

	// Mirrors ekwa_mc_extract_custom_attributes()'s allowlist — start/reversed/
	// value are an ordered list's numbering, which ekwa/div now renders since
	// <ol>/<li> convert to it.
	$static_allowed = array( 'role', 'title', 'tabindex', 'lang', 'dir', 'start', 'reversed', 'value' );
	$out = '';

	foreach ( $attrs['customAttributes'] as $name => $value ) {
		$name = strtolower( (string) $name );
		$ok   = preg_match( '/^(?:data|aria)-[a-z0-9_-]+$/', $name )
		        || in_array( $name, $static_allowed, true );
		if ( ! $ok ) {
			continue;
		}

		if ( is_bool( $value ) ) {
			$value = $value ? 'true' : 'false';
		} elseif ( is_array( $value ) || is_object( $value ) || null === $value ) {
			continue;
		}

		$out .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
	}

	return $out;
}

/**
 * Render the `inlineStyle` block attribute as a ready-to-print ` style="…"`.
 *
 * The converter fills this from the mockup's own `style` attribute (see
 * ekwa_mc_style_attr()) and the block sidebar exposes it as "Inline Style", so
 * a `border-radius` the designer put on a CTA survives into the live page
 * instead of being dropped on the floor.
 *
 * @param array  $attrs  Block attributes.
 * @param string $prefix Declarations the block computed itself (object-fit,
 *                       icon size/color…). They come first, so a conflicting
 *                       property in inlineStyle wins — last declaration
 *                       standing, which is what an author editing the field
 *                       expects.
 * @return string Leading-space-prefixed attribute markup, or empty string.
 */
function ekwa_render_inline_style_attr( $attrs, $prefix = '' ) {
	$style = ekwa_inline_style_value( $attrs );
	$parts = array();
	foreach ( array( $prefix, $style ) as $chunk ) {
		$chunk = trim( (string) $chunk, " \t\n\r;" );
		if ( '' !== $chunk ) {
			$parts[] = $chunk;
		}
	}

	return $parts ? ' style="' . esc_attr( implode( ';', $parts ) ) . '"' : '';
}

/**
 * The block's `inlineStyle` as a clean CSS declaration string ('' when unset).
 *
 * Split out from ekwa_render_inline_style_attr() for blocks that can't print
 * their own style attribute — ekwa/button hands its value to
 * get_block_wrapper_attributes() so it merges with the block-supports style
 * instead of emitting a second, invalid `style=""`.
 *
 * @param array $attrs Block attributes.
 * @return string CSS declarations without a trailing semicolon.
 */
function ekwa_inline_style_value( $attrs ) {
	$style = isset( $attrs['inlineStyle'] ) ? (string) $attrs['inlineStyle'] : '';
	if ( '' === $style ) {
		return '';
	}

	// kses-escapes the string on save for users without `unfiltered_html`, which
	// turns an `&` inside a url() into `&amp;` — same fix as scopedCss.
	if ( function_exists( 'ekwa_css_decode_entities' ) ) {
		$style = ekwa_css_decode_entities( $style );
	}
	$style = trim( $style, " \t\n\r;" );

	// The converter never writes a url(javascript:…) and kses has already been
	// over anything a non-admin saved, but this string lands verbatim in a style
	// attribute, so refuse the one payload that matters.
	if ( preg_match( '/(?:javascript|vbscript)\s*:|expression\s*\(/i', $style ) ) {
		return '';
	}

	return $style;
}

/**
 * Every block that carries an `inlineStyle` attribute.
 *
 * The converter and the AI repair pass both need to know which blocks can hold
 * a carried-over `style`, so the list lives in one place.
 *
 * @return string[]
 */
function ekwa_inline_style_blocks() {
	$ekwa = array(
		'ekwa/div', 'ekwa/link', 'ekwa/button', 'ekwa/text',
		'ekwa/icon', 'ekwa/image', 'ekwa/figure', 'ekwa/video',
	);
	$core = function_exists( 'ekwa_core_inline_style_blocks' ) ? ekwa_core_inline_style_blocks() : array();

	/**
	 * Filter the blocks that support the Ekwa inline-style passthrough.
	 *
	 * @param string[] $blocks Block names.
	 */
	return (array) apply_filters( 'ekwa_inline_style_blocks', array_merge( $ekwa, $core ) );
}


/**
 * A width/height field as whole pixels, or 0 when it isn't one.
 *
 * The ekwa/image fields take free text ("600", "600px", "100%", "auto"); only
 * plain pixel values describe a size other code can do arithmetic with.
 *
 * @param mixed $value Attribute value.
 * @return int
 */
function ekwa_image_px( $value ) {
	return preg_match( '/^\s*(\d+)\s*(?:px)?\s*$/i', (string) $value, $m ) ? (int) $m[1] : 0;
}

/**
 * The `sizes` attribute for an ekwa/image srcset, from its width field.
 *
 * Shared with the hero <link rel=preload> (ekwa_perf_emit_hero_preloads) so
 * the preload picks the same file the <img> does. A width that isn't pixels
 * ("100%", "auto") says nothing about the rendered size, so it falls back to
 * 100vw — read as a number, "100%" used to claim a 100px slot and the browser
 * downloaded the smallest file in the srcset.
 *
 * @param mixed $width Width field value.
 * @return string
 */
function ekwa_image_sizes_attr( $width ) {
	$w = ekwa_image_px( $width );
	return $w > 0 ? '(max-width: ' . $w . 'px) 100vw, ' . $w . 'px' : '100vw';
}

/**
 * Server-side render callback for the ekwa/image block.
 *
 * Outputs a clean <img> tag with no figure wrapper. Builds attributes
 * manually (like ekwa/icon) to avoid get_block_wrapper_attributes()
 * injecting wp-block-* classes.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_image_block( $attrs ) {
	$src         = isset( $attrs['src'] )        ? esc_url( $attrs['src'] ) : '';
	$alt         = isset( $attrs['alt'] )        ? esc_attr( $attrs['alt'] ) : '';
	$width       = isset( $attrs['width'] )      ? esc_attr( $attrs['width'] ) : '';
	$height      = isset( $attrs['height'] )     ? esc_attr( $attrs['height'] ) : '';
	$media_id    = isset( $attrs['mediaId'] )    ? (int) $attrs['mediaId'] : 0;
	$hero        = ! empty( $attrs['hero'] );
	$loading     = isset( $attrs['loading'] )    ? esc_attr( $attrs['loading'] ) : 'lazy';
	$object_fit  = isset( $attrs['objectFit'] )  ? esc_attr( $attrs['objectFit'] ) : '';
	$anchor      = isset( $attrs['anchor'] )     ? sanitize_html_class( $attrs['anchor'] ) : '';
	$class_name  = isset( $attrs['className'] )  ? sanitize_text_field( $attrs['className'] ) : '';
	// Link Source (external / internal page / media file / appointment). Content
	// saved before the source control existed only has `linkUrl`, so fall back
	// to it while the block is still in external mode and no URL has been set —
	// the same backward-compat shim ekwa/div uses for its legacy `href`.
	$resolve_attrs = $attrs;
	if ( empty( $resolve_attrs['url'] ) && ! empty( $resolve_attrs['linkUrl'] )
		&& ( ! isset( $resolve_attrs['linkType'] ) || 'external' === $resolve_attrs['linkType'] ) ) {
		$resolve_attrs['url'] = $resolve_attrs['linkUrl'];
	}
	$resolved    = ekwa_resolve_block_link_url( $resolve_attrs );
	$link_url    = $resolved ? esc_url( $resolved ) : '';
	$link_blank  = ! empty( $attrs['linkNewTab'] );
	$no_webp     = ! empty( $attrs['disableWebp'] );
	$lightbox    = ! empty( $attrs['lightbox'] );
	// Legacy: lightboxSrc was a second URL field in the Lightbox panel before
	// Link Settings became the single place a URL is entered. No UI writes it
	// any more; it is still read so content saved back then keeps working.
	$lb_src      = isset( $attrs['lightboxSrc'] )     ? esc_url( $attrs['lightboxSrc'] ) : '';
	$lb_group    = isset( $attrs['lightboxGroup'] )   ? (string) $attrs['lightboxGroup'] : '';
	$lb_caption  = isset( $attrs['lightboxCaption'] ) ? (string) $attrs['lightboxCaption'] : '';

	if ( ! $src ) {
		return '';
	}

	// Auto width/height from attachment metadata (opt-in) to reserve the slot and
	// avoid layout shift when the block stored no explicit dimensions.
	if ( $media_id && ( '' === $width || '' === $height ) && get_option( 'ekwa_perf_image_dimensions', 0 ) ) {
		$meta = wp_get_attachment_metadata( $media_id );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			if ( '' === $width )  { $width  = (string) (int) $meta['width']; }
			if ( '' === $height ) { $height = (string) (int) $meta['height']; }
		}
	}

	// Hero overrides loading; otherwise honor the legacy loading attr.
	if ( $hero ) {
		$loading = 'eager';
	}

	// Resolve responsive srcset/sizes from the attached media when enabled.
	$srcset = '';
	$sizes  = '';
	if ( $media_id && function_exists( 'ekwa_perf_srcset_enabled' ) && ekwa_perf_srcset_enabled() ) {
		$srcset = wp_get_attachment_image_srcset( $media_id, 'full' );
		if ( $srcset ) {
			$sizes = ekwa_image_sizes_attr( $width );
		}
	}

	$lazy_mode      = function_exists( 'ekwa_perf_lazy_mode' ) ? ekwa_perf_lazy_mode() : 'native';
	$decoding_async = function_exists( 'ekwa_perf_decoding_async_enabled' ) ? ekwa_perf_decoding_async_enabled() : true;
	$use_lazysizes  = ( $lazy_mode === 'lazysizes' && ! $hero );

	// Keep the image's proportions when it's narrower than its width attribute.
	// width/height are printed so the browser reserves the slot before the file
	// arrives, but CSS that caps the width (a child theme's
	// `img { max-width: 100% }`) without releasing the height leaves the height
	// attribute in charge: a 900×600 image in a 400px column renders 400×600,
	// stretched. data-ekwa-image hooks the zero-specificity `height: auto` in
	// blocks/ekwa-image/style.css. Not when Object Fit is set — there
	// width × height is a deliberate box the image is cropped into.
	$responsive = '' === $object_fit;

	$style = '';
	if ( $object_fit ) {
		$style = 'object-fit:' . $object_fit . ';';
	}

	// The image's real proportions, where the width/height attributes can't
	// carry them:
	// - fields that aren't two pixel numbers ("100%", "auto", a width alone).
	//   WordPress still adds sizes="auto" to the lazy <img> — it only checks
	//   that a width attribute exists — and for sizes=auto the browser applies
	//   `contain: size`: the file's own ratio is ignored and the height falls
	//   back to core's contain-intrinsic-size, 1500px. Taken from the
	//   attachment, so a Media Library image always has one.
	// - lazysizes mode: the placeholder is a 1×1 GIF, whose square shape would
	//   set the height until the real file swaps in.
	$w_px  = ekwa_image_px( $width );
	$h_px  = ekwa_image_px( $height );
	$ratio = '';
	if ( $w_px && $h_px ) {
		if ( $use_lazysizes ) {
			$ratio = $w_px . '/' . $h_px;
		}
	} elseif ( $media_id ) {
		$meta = wp_get_attachment_metadata( $media_id );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
			$ratio = (int) $meta['width'] . '/' . (int) $meta['height'];
		}
	}
	if ( $responsive && '' !== $ratio ) {
		$style .= '--ekwa-ratio:' . $ratio . ';';
	}

	// Build the class list — append `lazyload` when lazysizes mode is active.
	$classes = $class_name;
	if ( $use_lazysizes ) {
		$classes = trim( $classes . ' lazyload' );
	}

	$html = '<img';
	if ( $classes ) { $html .= ' class="' . esc_attr( $classes ) . '"'; }

	if ( $use_lazysizes ) {
		// 1×1 transparent GIF placeholder so the slot renders immediately.
		$html .= ' src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="';
		$html .= ' data-src="' . $src . '"';
		if ( $srcset ) {
			$html .= ' data-srcset="' . esc_attr( $srcset ) . '"';
		}
	} else {
		$html .= ' src="' . $src . '"';
		if ( $srcset ) {
			$html .= ' srcset="' . esc_attr( $srcset ) . '"';
		}
	}

	$html .= ' alt="' . $alt . '"';
	if ( $sizes )   { $html .= ' sizes="' . esc_attr( $sizes ) . '"'; }
	if ( $width )   { $html .= ' width="' . $width . '"'; }
	if ( $height )  { $html .= ' height="' . $height . '"'; }

	// Lazy / loading attribute. lazysizes mode opts out of native lazy entirely.
	if ( ! $use_lazysizes && $lazy_mode !== 'off' && $loading ) {
		$html .= ' loading="' . $loading . '"';
	}

	if ( $decoding_async ) { $html .= ' decoding="async"'; }

	if ( $hero ) {
		$html .= ' fetchpriority="high"';
	} elseif ( $use_lazysizes ) {
		// No `loading` attribute was emitted just above, and that attribute is the
		// only signal wp_get_loading_optimization_attributes() reads to tell that
		// an image is deferred. Without it, core sees a normal <img> with real
		// dimensions, decides it's the first large in-viewport image, and stamps
		// fetchpriority="high" on a tag whose src is a placeholder GIF — silently
		// overriding the author's "Hero image (above the fold)" toggle being OFF.
		// "auto" is the browser default, so it changes nothing about the fetch; it
		// exists purely to tell core "may or may not be in the viewport — hands
		// off". @see ekwa_perf_mark_lazy_for_core()
		$html .= ' fetchpriority="auto"';
	}
	$html .= ekwa_render_inline_style_attr( $attrs, $style );
	if ( $anchor )         { $html .= ' id="' . esc_attr( $anchor ) . '"'; }
	if ( $no_webp )        { $html .= ' data-ekwa-no-webp="1"'; }
	if ( $responsive )     { $html .= ' data-ekwa-image'; }
	$html .= '>';

	// SEO/no-JS fallback so crawlers and JS-disabled clients still see the image.
	if ( $use_lazysizes ) {
		$fallback = '<img src="' . $src . '"';
		if ( $srcset ) { $fallback .= ' srcset="' . esc_attr( $srcset ) . '"'; }
		if ( $sizes )  { $fallback .= ' sizes="' . esc_attr( $sizes ) . '"'; }
		$fallback .= ' alt="' . $alt . '"';
		if ( $width )  { $fallback .= ' width="' . $width . '"'; }
		if ( $height ) { $fallback .= ' height="' . $height . '"'; }
		if ( $no_webp ) { $fallback .= ' data-ekwa-no-webp="1"'; }
		if ( $responsive ) { $fallback .= ' data-ekwa-image'; }
		$fallback .= ' loading="lazy">';
		// Stamped so core's later content-tags passes don't lazysize the copy
		// and nest it in another <noscript>. @see ekwa_perf_noscript_fallback()
		$html .= function_exists( 'ekwa_perf_noscript_fallback' )
			? ekwa_perf_noscript_fallback( $fallback )
			: '<noscript>' . $fallback . '</noscript>';
	}

	// One link, one field. Link Settings says WHERE the image points; the
	// lightbox toggle says whether that opens in an overlay or navigates. With
	// no link set, the lightbox opens the image itself, so switching it on is
	// still a single click. `lightboxSrc` is only consulted for content saved
	// while it was still a separate field.
	if ( $lightbox ) {
		$lb_href = $link_url ? $link_url : ( $lb_src ? $lb_src : $src );
		if ( $lb_href ) {
			$link_html = '<a href="' . $lb_href . '"'
				. ekwa_lightbox_trigger_attrs( $lb_group, $lb_caption );
			// The <img>'s alt normally names the link. When the image is marked
			// decorative (empty alt) the link would have no accessible name at
			// all, so give the control its own label.
			if ( '' === $alt ) {
				$link_html .= ' aria-label="' . esc_attr__( 'View larger image', 'ekwa' ) . '"';
			}
			$link_html .= '>' . $html . '</a>';
			$html = $link_html;
		}
	} elseif ( $link_url ) {
		$link_html = '<a href="' . $link_url . '"';
		if ( $link_blank ) {
			$link_html .= ' target="_blank" rel="noopener noreferrer"';
		}
		$link_html .= '>' . $html . '</a>';
		$html = $link_html;
	}

	return $html;
}


/**
 * Server-side render callback for the ekwa/div block.
 *
 * Outputs a clean wrapper element with only the user's classes and children.
 * Supports div, section, header, footer, nav, main, aside, article, ul, li.
 * No layout styles, no inner wrappers, no forced classes.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_div_block( $attrs, $content ) {
	$tag          = isset( $attrs['tagName'] )         ? sanitize_key( $attrs['tagName'] ) : 'div';
	$class_name   = isset( $attrs['className'] )       ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor       = isset( $attrs['anchor'] )          ? sanitize_html_class( $attrs['anchor'] ) : '';
	$bg_image     = isset( $attrs['backgroundImage'] ) ? esc_url( $attrs['backgroundImage'] ) : '';
	$inline_style = isset( $attrs['inlineStyle'] )     ? $attrs['inlineStyle'] : '';
	$scoped_css   = isset( $attrs['scopedCss'] )       ? (string) $attrs['scopedCss'] : '';

	// WordPress kses-escapes every string block attribute on save for users
	// without `unfiltered_html`, which turns a child combinator into "&gt;" and
	// an "&" in a url() into "&amp;" — the rules then silently stop matching.
	// Restore them here so the CSS works regardless of who saved the page.
	if ( function_exists( 'ekwa_css_decode_entities' ) ) {
		$scoped_css   = ekwa_css_decode_entities( $scoped_css );
		$inline_style = ekwa_css_decode_entities( $inline_style );
	}

	// Serve the WebP companion for the background when the browser advertises
	// support — mirrors the ekwa/image URL swap. Browsers that don't send an
	// `image/webp` Accept header keep the original JPG/PNG (graceful fallback),
	// and the response already carries `Vary: Accept` from the WebP module.
	if ( $bg_image
		&& function_exists( 'ekwa_webp_is_enabled' ) && ekwa_webp_is_enabled()
		&& function_exists( 'ekwa_webp_browser_supports' ) && ekwa_webp_browser_supports()
		&& function_exists( 'ekwa_webp_url_for' ) ) {
		$bg_image = ekwa_webp_url_for( $bg_image );
	}

	// Resolve href via the shared link-source helper. For external mode, fall
	// back to the legacy `href` attribute when `url` is empty (backward-compat
	// with content saved before the Link Source control was added).
	$resolve_attrs = $attrs;
	if ( empty( $resolve_attrs['url'] ) && ! empty( $resolve_attrs['href'] )
		&& ( ! isset( $resolve_attrs['linkType'] ) || 'external' === $resolve_attrs['linkType'] ) ) {
		$resolve_attrs['url'] = $resolve_attrs['href'];
	}
	$resolved_href = ekwa_resolve_block_link_url( $resolve_attrs );
	$href          = $resolved_href ? esc_url( $resolved_href ) : '';
	$target        = isset( $attrs['target'] ) ? sanitize_text_field( $attrs['target'] ) : '';
	$rel           = isset( $attrs['rel'] )    ? sanitize_text_field( $attrs['rel'] ) : '';

	$allowed = array(
		'div', 'section', 'header', 'footer', 'nav', 'main', 'aside', 'article', 'ul', 'ol', 'li', 'a', 'p',
		'span', 'small', 'strong', 'b', 'em', 'i', 'u', 'mark', 'time', 'label', 'sup', 'sub',
		'figcaption', 'button',
	);
	if ( ! in_array( $tag, $allowed, true ) ) {
		$tag = 'div';
	}

	// Lazy backgrounds: when the per-block toggle is on (default true) and a
	// bg image is set, defer the `background-image` declaration to JS via
	// data-bg + the ekwa-lazy-bg class. The IntersectionObserver shim is inlined
	// on demand (once per request) so pages without lazy-bg divs ship zero JS.
	$lazy_bg_attr = isset( $attrs['lazyBg'] ) ? (bool) $attrs['lazyBg'] : true;
	// A high-priority (LCP) background is preloaded in <head> with
	// fetchpriority="high" (see ekwa_perf_emit_hero_preloads), so it must paint
	// immediately on render — lazy-loading it would defeat the preload entirely.
	$preload_bg   = ! empty( $attrs['preloadBg'] );
	$lazy_bg      = $bg_image && $lazy_bg_attr && ! $preload_bg;

	// Build style string from background image + any extra inline styles.
	$style_parts = array();
	if ( $bg_image && ! $lazy_bg ) {
		$style_parts[] = "background-image:url('" . $bg_image . "')";
	}
	if ( $inline_style ) {
		$style_parts[] = rtrim( $inline_style, '; ' );
	}
	$style = implode( ';', $style_parts );

	if ( $lazy_bg ) {
		$class_name = trim( $class_name . ' ekwa-lazy-bg' );
	}

	// Lightbox is only meaningful on an <a> — it needs an href to open. Any
	// other tag ignores the flag rather than emitting a trigger class on an
	// element GLightbox could never resolve a source for.
	$lightbox = ! empty( $attrs['lightbox'] ) && 'a' === $tag;

	$html = '<' . $tag;
	if ( $lightbox ) {
		$html .= ekwa_lightbox_trigger_attrs(
			isset( $attrs['lightboxGroup'] )   ? (string) $attrs['lightboxGroup']   : '',
			isset( $attrs['lightboxCaption'] ) ? (string) $attrs['lightboxCaption'] : '',
			$class_name
		);
	} elseif ( $class_name ) {
		$html .= ' class="' . esc_attr( $class_name ) . '"';
	}
	if ( $anchor )     { $html .= ' id="' . esc_attr( $anchor ) . '"'; }
	if ( $style )      { $html .= ' style="' . esc_attr( $style ) . '"'; }
	if ( $lazy_bg )    { $html .= ' data-bg="' . esc_attr( $bg_image ) . '"'; }
	if ( $tag === 'a' ) {
		$html .= ' href="' . ( $href ? $href : '#' ) . '"';
		if ( $target ) { $html .= ' target="' . esc_attr( $target ) . '"'; }
		if ( $rel )    { $html .= ' rel="' . esc_attr( $rel ) . '"'; }
	}
	// A <button> inside a form defaults to type="submit" — mockup buttons are
	// almost always UI triggers (dropdown toggles, search), so default them to
	// "button" unless the author set a type via customAttributes.
	if ( 'button' === $tag && empty( $attrs['customAttributes']['type'] ) ) {
		$html .= ' type="button"';
	}
	$html .= ekwa_render_custom_attributes( $attrs );
	$html .= '>' . $content . '</' . $tag . '>';

	// Self-contained section CSS (AI Block Builder): inline the block's scoped
	// stylesheet once per request, only where the block renders. Deduped by the
	// CSS hash so the same section's CSS is emitted at most once per page.
	if ( '' !== trim( $scoped_css ) && ! is_admin() && function_exists( 'ekwa_inline_get_style_inline' ) ) {
		$html = ekwa_inline_get_style_inline( $scoped_css, 'scoped-' . md5( $scoped_css ) ) . $html;
	}

	// Queue the lazy-bg IntersectionObserver shim once, printed before </body>.
	if ( $lazy_bg ) {
		ekwa_inline_queue_script( 'assets/js/ekwa-lazy-bg.js' );
	}

	return $html;
}

/**
 * Server-side render callback for the ekwa/figure block.
 *
 * Outputs <figure class="..." id="..."> wrapping the inner blocks. Pairs
 * naturally with ekwa/image (the <img>) and ekwa/text with tagName=figcaption
 * (the caption).
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML.
 * @return string
 */
function ekwa_render_figure_block( $attrs, $content ) {
	$class_name = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor     = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] )    : '';

	$html = '<figure';
	if ( $class_name ) { $html .= ' class="' . esc_attr( $class_name ) . '"'; }
	if ( $anchor )     { $html .= ' id="' . esc_attr( $anchor ) . '"'; }
	$html .= ekwa_render_inline_style_attr( $attrs );
	$html .= ekwa_render_custom_attributes( $attrs );
	$html .= '>' . $content . '</figure>';

	return $html;
}


/**
 * Server-side render callback for the ekwa/video block.
 *
 * Outputs a clean <video> element with <source> child.
 * No figure wrapper, no wp-block-video class.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_video_block( $attrs ) {
	$src         = isset( $attrs['src'] )       ? esc_url( $attrs['src'] ) : '';
	$poster      = isset( $attrs['poster'] )    ? esc_url( $attrs['poster'] ) : '';
	$class_name  = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor      = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] ) : '';
	$autoplay    = ! empty( $attrs['autoplay'] );
	$loop        = ! empty( $attrs['loop'] );
	$muted       = ! empty( $attrs['muted'] );
	$playsinline = ! empty( $attrs['playsinline'] );
	$controls    = ! empty( $attrs['controls'] );

	if ( ! $src ) {
		return '';
	}

	// High fetch priority, for a video above the fold. Browsers ignore
	// fetchpriority on <video>, so it goes where the page actually waits: the
	// poster — what PageSpeed measures as the LCP — gets a
	// <link rel=preload fetchpriority=high> just before the element, and the
	// video file is fetched up front (preload="auto"). Lazy loading would defeat
	// both, so it is skipped for this video.
	$priority       = ! empty( $attrs['fetchPriorityHigh'] );
	// The video FILE's own switch (separate from the poster's above, off by
	// default): fetchpriority="high" on the <video> element plus
	// preload="auto". Chromium/Firefox/Safari do not act on fetchpriority on
	// media elements yet, so preload="auto" is the part that has an effect
	// today — the file starts downloading when the parser reaches the tag
	// instead of when playback needs it. Like the poster switch, it skips lazy
	// loading. Absent (every block saved before it existed) = off = unchanged.
	$video_priority = ! empty( $attrs['videoFetchPriorityHigh'] );
	$lazy           = ! empty( $attrs['lazyLoad'] ) && ! $priority && ! $video_priority;
	$lazy_mode      = function_exists( 'ekwa_perf_lazy_mode' ) ? ekwa_perf_lazy_mode() : 'native';
	$use_lazysizes  = $lazy && $lazy_mode === 'lazysizes';

	// lazysizes pattern (with unveilhooks) handles autoplay correctly: the
	// <source src> stays empty until the wrapper enters the viewport, then
	// gets injected and autoplay fires once the file loads.
	$classes = $class_name;
	if ( $use_lazysizes ) {
		$classes = trim( $classes . ' lazyload' );
	}

	$video = '<video';
	if ( $classes )     { $video .= ' class="' . esc_attr( $classes ) . '"'; }
	if ( $anchor )      { $video .= ' id="' . esc_attr( $anchor ) . '"'; }
	$video .= ekwa_render_inline_style_attr( $attrs );
	if ( $autoplay )    { $video .= ' autoplay'; }
	if ( $loop )        { $video .= ' loop'; }
	if ( $muted )       { $video .= ' muted'; }
	if ( $playsinline ) { $video .= ' playsinline'; }
	if ( $controls )    { $video .= ' controls'; }
	if ( $video_priority ) { $video .= ' fetchpriority="high"'; }
	if ( $poster ) {
		// data-poster lets unveilhooks defer the poster image too.
		$video .= $use_lazysizes
			? ' data-poster="' . $poster . '"'
			: ' poster="' . $poster . '"';
	}
	if ( $use_lazysizes ) {
		// unveilhooks injects `src` on the <video> itself when unveiled.
		// `data-src` on inner <source> is NOT processed, so we put the URL
		// here and drop the <source> child entirely.
		$video .= ' data-src="' . $src . '"';
	} elseif ( $priority || $video_priority ) {
		$video .= ' preload="auto"';
	} elseif ( $lazy && ! $autoplay ) {
		// Native lazy fallback: preload="none" only honored when autoplay is off.
		$video .= ' preload="none"';
	}
	$video .= '>';
	if ( ! $use_lazysizes ) {
		$video .= '<source src="' . $src . '" type="video/mp4">';
	}
	$video .= '</video>';

	if ( $priority && $poster ) {
		$video = '<link rel="preload" as="image" href="' . $poster . '" fetchpriority="high">' . $video;
	}

	// No transcript → identical to the legacy output.
	$transcript = isset( $attrs['transcript'] ) ? trim( (string) $attrs['transcript'] ) : '';
	if ( '' === $transcript ) {
		return $video;
	}

	// Transcript present → wrap with toggle button + collapsible panel.
	static $vt_counter = 0;
	$vt_counter++;
	$panel_id = 'ekwa-vt-' . $vt_counter;

	$show_label = isset( $attrs['transcriptShowLabel'] ) && $attrs['transcriptShowLabel'] !== ''
		? $attrs['transcriptShowLabel'] : 'Video Transcript';
	$hide_label = isset( $attrs['transcriptHideLabel'] ) && $attrs['transcriptHideLabel'] !== ''
		? $attrs['transcriptHideLabel'] : 'Hide Transcript';
	$icon_class = isset( $attrs['transcriptIcon'] ) ? trim( (string) $attrs['transcriptIcon'] ) : '';

	// Split plain-text transcript into <p> paragraphs on blank lines.
	$paragraphs = preg_split( '/\n\s*\n/', $transcript );
	$panel_html = '';
	foreach ( $paragraphs as $p ) {
		$p = trim( $p );
		if ( '' === $p ) { continue; }
		// Preserve single line breaks within a paragraph.
		$panel_html .= '<p>' . nl2br( esc_html( $p ) ) . '</p>';
	}

	// Author-chosen icon still wins; the chevron is the default affordance rather
	// than rendering the bar with nothing on the right.
	$icon_html = $icon_class
		? '<i class="ekwa-video-transcript-icon ' . esc_attr( $icon_class ) . '" aria-hidden="true"></i>'
		: ekwa_video_transcript_chevron();

	$wrap  = '<div class="ekwa-video-transcript-wrap">';
	$wrap .= $video;
	$wrap .= '<button type="button" class="ekwa-video-transcript-toggle"'
		. ' aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '"'
		. ' data-show-label="' . esc_attr( $show_label ) . '"'
		. ' data-hide-label="' . esc_attr( $hide_label ) . '">'
		. '<span class="ekwa-video-transcript-label">' . esc_html( $show_label ) . '</span>'
		. $icon_html
		. '</button>';
	$wrap .= '<div class="ekwa-video-transcript-panel" id="' . esc_attr( $panel_id ) . '" hidden>'
		. $panel_html . '</div>';
	$wrap .= '</div>';

	$wrap .= ekwa_video_transcript_assets_once();

	return $wrap;
}

/**
 * The transcript toggle's chevron, as inline SVG.
 *
 * Inline rather than a Font Awesome <i> so the affordance never depends on the
 * icon font having loaded, and so it rotates predictably on expand. Hidden from
 * assistive tech and removed from the tab order: the button's accessible name
 * must stay exactly its visible label (WCAG 2.5.3), and decorative art must not
 * add to it.
 *
 * @return string
 */
function ekwa_video_transcript_chevron() {
	return '<svg class="ekwa-video-transcript-icon" width="18" height="18" viewBox="0 0 24 24"'
		. ' fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"'
		. ' stroke-linejoin="round" aria-hidden="true" focusable="false">'
		. '<path d="m6 9 6 6 6-6"></path></svg>';
}

/**
 * Emit the shared toggle JS + minimal CSS for the video transcript feature
 * exactly once per page (the first time a transcript-enabled video renders).
 *
 * @return string Script + style markup on first call, empty string after.
 */
function ekwa_video_transcript_assets_once() {
	static $emitted = false;
	if ( $emitted ) {
		return '';
	}
	// Inside a carousel, core first renders the slides into output it discards;
	// emitting there would leave the kept copy with a dead toggle. Leave the flag
	// unspent so the kept render emits the assets.
	if ( ekwa_carousel_discarded_render() ) {
		return '';
	}
	$emitted = true;

	// Full-width bar sitting flush under the video: uppercase accent-coloured label
	// on the left, chevron on the right, rotating 180deg while the panel is open.
	// Emitted verbatim with no build step, so preset custom properties carry
	// literal fallbacks.
	//
	// The label is styled with text-transform, NOT rewritten in the DOM. WCAG 2.5.3
	// (Label in Name) compares case-insensitively, so rendering "VIDEO TRANSCRIPT"
	// while the text node stays "Video Transcript" is safe — and the accessible name
	// keeps coming from the visible text, with no aria-label to drift out of sync
	// when the JS swaps in the hide-label.
	$css = '.ekwa-video-transcript-wrap{border-radius:10px;overflow:hidden;}'
		. '.ekwa-video-transcript-toggle{display:flex;align-items:center;justify-content:space-between;gap:1em;'
			. 'width:100%;box-sizing:border-box;margin:0;padding:16px 24px;border:0;text-align:left;cursor:pointer;'
			. 'font-family:inherit;background:var(--wp--preset--color--white,#fff);}'
		. '.ekwa-video-transcript-label{text-transform:uppercase;letter-spacing:.12em;font-size:.8125rem;'
			. 'font-weight:600;line-height:1.4;color:var(--wp--preset--color--accent,#f5a623);}'
		. '.ekwa-video-transcript-icon{flex-shrink:0;color:var(--wp--preset--color--gray-700,#374151);'
			. 'transition:transform .25s ease;}'
		. '.ekwa-video-transcript-toggle[aria-expanded="true"] .ekwa-video-transcript-icon{transform:rotate(180deg);}'
		. '.ekwa-video-transcript-toggle:focus-visible'
			. '{outline:2px solid var(--wp--preset--color--primary,#1a6ef5);outline-offset:-2px;}'
		. '.ekwa-video-transcript-panel{max-height:280px;overflow-y:auto;padding:0 24px 20px;'
			. 'background:var(--wp--preset--color--white,#fff);}'
		. '.ekwa-video-transcript-panel[hidden]{display:none;}'
		// ekwa/video nests the <video> inside .wrap, so the wrap is already the card;
		// square the media off so it meets the bar cleanly.
		. '.ekwa-video-transcript-wrap>video{display:block;width:100%;border-radius:0;}';

	$js = '(function(){'
		. 'document.addEventListener("click",function(e){'
		. 'var b=e.target.closest(".ekwa-video-transcript-toggle");if(!b)return;'
		. 'e.preventDefault();'
		. 'var id=b.getAttribute("aria-controls");var p=id?document.getElementById(id):null;if(!p)return;'
		. 'var l=b.querySelector(".ekwa-video-transcript-label");'
		. 'var open=b.getAttribute("aria-expanded")==="true";'
		. 'b.setAttribute("aria-expanded",open?"false":"true");'
		. 'if(open){p.setAttribute("hidden","");}else{p.removeAttribute("hidden");}'
		. 'if(l){l.textContent=open?b.getAttribute("data-show-label"):b.getAttribute("data-hide-label");}'
		. '});'
		. '})();';

	return '<style id="ekwa-video-transcript-style">' . $css . '</style>'
		. '<script id="ekwa-video-transcript-script">' . $js . '</script>';
}


/**
 * Server-side render callback for the ekwa/link block.
 *
 * Outputs a clean <a> element with only the user's classes.
 * No ekwa-btn classes, no variant/size logic.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content InnerBlocks HTML (if used with inner blocks).
 * @return string
 */
function ekwa_render_link_block( $attrs, $content = '' ) {
	$resolved   = ekwa_resolve_block_link_url( $attrs );
	$url        = $resolved ? esc_url( $resolved ) : '#';
	$text       = isset( $attrs['text'] )      ? $attrs['text'] : '';
	$new_tab    = ! empty( $attrs['newTab'] );
	$rel_val    = isset( $attrs['rel'] )       ? sanitize_text_field( $attrs['rel'] ) : '';
	$class_name = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor     = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] ) : '';

	$html = '<a href="' . $url . '"';
	if ( $class_name ) { $html .= ' class="' . esc_attr( $class_name ) . '"'; }
	if ( $anchor )     { $html .= ' id="' . esc_attr( $anchor ) . '"'; }
	if ( $new_tab ) {
		$rel_parts = 'noopener noreferrer';
		if ( $rel_val ) {
			$rel_parts .= ' ' . esc_attr( $rel_val );
		}
		$html .= ' target="_blank" rel="' . $rel_parts . '"';
	} elseif ( $rel_val ) {
		$html .= ' rel="' . esc_attr( $rel_val ) . '"';
	}
	$html .= ekwa_render_inline_style_attr( $attrs );
	$html .= ekwa_render_custom_attributes( $attrs );
	$html .= '>' . ( $content ? $content : esc_html( $text ) ) . '</a>';

	return $html;
}

// ═══════════════════════════════════════════════════════════════════════════════
// BLOG BLOCK RENDER CALLBACKS
// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Render: ekwa/back-to-category.
 */
function ekwa_render_back_to_category_block() {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="ekwa-back-to-category"><a href="#">← Back to [Category] Page</a></div>';
	}

	if ( ! get_the_ID() || get_post_type() !== 'post' ) {
		return '';
	}

	$categories = get_the_category();
	if ( empty( $categories ) ) {
		return '';
	}

	// "Featured" buckets aren't real destination pages — a post filed under one
	// links back to the home page instead of a category archive.
	$featured_slugs = array( 'featured', 'featured-articles', 'featured-article' );
	$excluded       = array_merge( array( 'uncategorized' ), $featured_slugs );
	$filtered       = array_filter( $categories, function ( $cat ) use ( $excluded ) {
		return ! in_array( strtolower( $cat->slug ), $excluded, true );
	} );

	if ( empty( $filtered ) ) {
		// No real category left. If the post is in a featured bucket, send readers
		// back to the home page rather than hiding the link entirely.
		foreach ( $categories as $cat ) {
			if ( in_array( strtolower( $cat->slug ), $featured_slugs, true ) ) {
				return '<div class="ekwa-back-to-category">'
					. '<a href="' . esc_url( home_url( '/' ) ) . '" class="ekwa-back-link">'
					. '<i class="fa-solid fa-arrow-left" aria-hidden="true"></i> '
					. esc_html__( 'Back to home page', 'ekwa' )
					. '</a>'
					. '</div>';
			}
		}
		return '';
	}

	$primary  = reset( $filtered );
	$page_url = home_url( '/' . $primary->slug . '/' );

	return '<div class="ekwa-back-to-category">'
		. '<a href="' . esc_url( $page_url ) . '" class="ekwa-back-link">'
		. '<i class="fa-solid fa-arrow-left" aria-hidden="true"></i> '
		. esc_html( sprintf( __( 'Back to %s', 'ekwa' ), $primary->name ) )
		. '</a>'
		. '</div>';
}

/**
 * Render: ekwa/read-time.
 */
function ekwa_render_read_time_block( $attrs ) {
	$wpm     = absint( $attrs['wordsPerMinute'] ?? 200 );
	$post_id = get_the_ID();

	if ( ! $post_id ) {
		return '';
	}

	$content    = get_post_field( 'post_content', $post_id );
	$word_count = str_word_count( wp_strip_all_tags( $content ) );
	$minutes    = max( 1, (int) ceil( $word_count / $wpm ) );

	return '<span class="ekwa-read-time">'
		. '<i class="fa-regular fa-clock" aria-hidden="true"></i> '
		. esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'ekwa' ), $minutes ) )
		. '</span>';
}

/**
 * Render: ekwa/share-button.
 *
 * DoneForMeSocial's embed.js needs a global jQuery `$` and an #sm-buttons
 * element, neither of which this block's pages reliably have, so the buttons
 * often never appeared. blocks/ekwa-share-button/view.js (inlined via the
 * asset map) fetches the same widget into this container instead — after the
 * page has loaded, or on the first scroll/interaction when loadOn is
 * "interaction". The container keeps its class; only data attributes are new.
 *
 * @param array $attrs Block attributes.
 * @return string
 */
function ekwa_render_share_button_block( $attrs = array() ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="ekwa-share-button"><i class="fa-solid fa-share-nodes"></i> Share</div>';
	}

	/**
	 * Filter the URL the share widget's markup is fetched from.
	 *
	 * @param string $src Default: DoneForMeSocial's share-buttons endpoint.
	 */
	$src  = (string) apply_filters( 'ekwa_share_button_source', 'https://www.doneformesocial.com/sm-share-buttons/' );
	$load = ( isset( $attrs['loadOn'] ) && 'interaction' === $attrs['loadOn'] ) ? 'interaction' : 'load';

	// The asset map queues view.js too; queueing here as well covers a render
	// that bypasses the render_block filter (the queue dedupes).
	if ( function_exists( 'ekwa_inline_queue_script' ) ) {
		ekwa_inline_queue_script( 'blocks/ekwa-share-button/view.js' );
	}

	return '<div class="ekwa-share-button" data-ekwa-share-src="' . esc_url( $src ) . '" data-ekwa-share-load="' . esc_attr( $load ) . '"></div>';
}

/**
 * Render: ekwa/toc.
 */
function ekwa_render_toc_block( $attrs ) {
	$title = $attrs['title'] ?? __( 'Table of Contents', 'ekwa' );

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<nav class="ekwa-toc"><p class="ekwa-toc__title"><i class="fa-solid fa-bookmark"></i> ' . esc_html( $title ) . '</p><p style="color:#9ca3af;font-size:12px;">Auto-generated from headings.</p></nav>';
	}

	$post_id = get_the_ID();

	// No post context — nothing to render.
	if ( ! $post_id ) {
		return '';
	}

	// Parse rendered content to find headings.
	$raw_content = get_post_field( 'post_content', $post_id );
	$content     = ekwa_toc_add_heading_ids( do_blocks( $raw_content ), true );

	// Match all H2/H3 headings (with or without existing IDs).
	$headings = array();
	$used_ids = array();
	if ( preg_match_all( '/<h([23])([^>]*)>(.*?)<\/h[23]>/si', $content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $m ) {
			$level = (int) $m[1];
			$attrs_str = $m[2];
			$text  = wp_strip_all_tags( $m[3] );

			// Extract id if present.
			$id = '';
			if ( preg_match( '/\bid=["\']([^"\']+)["\']/', $attrs_str, $id_match ) ) {
				$id = $id_match[1];
			}
			// Generate id if missing.
			if ( empty( $id ) ) {
				$id = sanitize_title( $text );
				if ( empty( $id ) ) {
					$id = 'heading-' . count( $headings );
				}
				$base = $id;
				$n = 2;
				while ( in_array( $id, $used_ids, true ) ) {
					$id = $base . '-' . $n++;
				}
			}
			$used_ids[] = $id;

			$headings[] = array(
				'level' => $level,
				'id'    => $id,
				'text'  => $text,
			);
		}
	}

	$has_toc = count( $headings ) >= 2;

	$html = '';

	// Render TOC only if enough headings.
	if ( $has_toc ) {
		wp_enqueue_script(
			'ekwa-toc',
			get_template_directory_uri() . '/assets/js/ekwa-toc.js',
			array(),
			filemtime( get_template_directory() . '/assets/js/ekwa-toc.js' ),
			true
		);

		$html .= '<nav class="ekwa-toc">';
		$html .= '<p class="ekwa-toc__title"><i class="fa-solid fa-bookmark" aria-hidden="true"></i> ' . esc_html( $title ) . '</p>';
		$html .= '<ul class="ekwa-toc__list">';

		$in_sub = false;
		foreach ( $headings as $h ) {
			if ( $h['level'] === 3 ) {
				if ( ! $in_sub ) {
					$html .= '<ul class="ekwa-toc__sublist">';
					$in_sub = true;
				}
				$html .= '<li><a href="#' . esc_attr( $h['id'] ) . '" class="ekwa-toc__link">' . esc_html( $h['text'] ) . '</a></li>';
			} else {
				if ( $in_sub ) {
					$html .= '</ul>';
					$in_sub = false;
				}
				$html .= '<li><a href="#' . esc_attr( $h['id'] ) . '" class="ekwa-toc__link">' . esc_html( $h['text'] ) . '</a></li>';
			}
		}
		if ( $in_sub ) {
			$html .= '</ul>';
		}

		$html .= '</ul></nav>';
	}

	return $html;
}

/**
 * Render: ekwa/recent-posts.
 *
 * Sidebar widget listing the latest published posts (excludes the current post).
 */
function ekwa_render_recent_posts_block( $attrs ) {
	$count = absint( $attrs['count'] ?? 5 );
	$title = $attrs['title'] ?? __( 'Recent Posts', 'ekwa' );
	$tag   = preg_match( '/^h[2-6]$/', $attrs['headingLevel'] ?? 'h2' ) ? $attrs['headingLevel'] : 'h2';

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="ekwa-sidebar-widget"><' . $tag . ' class="ekwa-sidebar-widget__title">' . esc_html( $title ) . '</' . $tag . '><p style="color:#9ca3af;font-size:12px;">Latest posts list (rendered on front-end).</p></div>';
	}

	$args = array(
		'posts_per_page' => $count,
		'post_status'    => 'publish',
	);
	if ( get_the_ID() ) {
		$args['post__not_in'] = array( get_the_ID() );
	}
	$recent = get_posts( $args );
	if ( ! $recent ) {
		return '';
	}

	$html  = '<div class="ekwa-sidebar-widget ekwa-sidebar-widget--recent">';
	$html .= '<' . $tag . ' class="ekwa-sidebar-widget__title">' . esc_html( $title ) . '</' . $tag . '>';
	$html .= '<ul class="ekwa-recent-posts">';
	foreach ( $recent as $rp ) {
		$thumb = get_the_post_thumbnail( $rp->ID, 'thumbnail', array(
			'class'   => 'ekwa-recent-posts__thumb',
			'loading' => 'lazy',
		) );
		$html .= '<li class="ekwa-recent-posts__item">';
		$html .= '<a href="' . esc_url( get_permalink( $rp->ID ) ) . '" class="ekwa-recent-posts__link">';
		$html .= $thumb;
		$html .= '<span class="ekwa-recent-posts__info">';
		$html .= '<span class="ekwa-recent-posts__name">' . esc_html( get_the_title( $rp->ID ) ) . '</span>';
		$html .= '<span class="ekwa-recent-posts__date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> ' . esc_html( get_the_date( 'M j, Y', $rp->ID ) ) . '</span>';
		$html .= '</span>';
		$html .= '</a>';
		$html .= '</li>';
	}
	$html .= '</ul></div>';
	return $html;
}

/**
 * Render: ekwa/categories.
 *
 * Sidebar widget listing post categories (skips uncategorized + featured slugs).
 */
function ekwa_render_categories_block( $attrs ) {
	$title = $attrs['title'] ?? __( 'Categories', 'ekwa' );
	$tag   = preg_match( '/^h[2-6]$/', $attrs['headingLevel'] ?? 'h2' ) ? $attrs['headingLevel'] : 'h2';

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="ekwa-sidebar-widget"><' . $tag . ' class="ekwa-sidebar-widget__title">' . esc_html( $title ) . '</' . $tag . '><p style="color:#9ca3af;font-size:12px;">Category list (rendered on front-end).</p></div>';
	}

	$excluded_slugs = array( 'uncategorized', 'featured', 'featured-articles' );
	$cats = get_categories( array(
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	$cats = array_filter( $cats, function ( $c ) use ( $excluded_slugs ) {
		return ! in_array( strtolower( $c->slug ), $excluded_slugs, true );
	} );
	if ( ! $cats ) {
		return '';
	}

	$html  = '<div class="ekwa-sidebar-widget ekwa-sidebar-widget--cats">';
	$html .= '<' . $tag . ' class="ekwa-sidebar-widget__title">' . esc_html( $title ) . '</' . $tag . '>';
	$html .= '<ul class="ekwa-categories">';
	foreach ( $cats as $cat ) {
		$html .= '<li class="ekwa-categories__item">';
		$html .= '<a href="' . esc_url( get_category_link( $cat->term_id ) ) . '"><i class="fa-regular fa-folder" aria-hidden="true"></i> ' . esc_html( $cat->name ) . '</a>';
		$html .= '<span class="ekwa-categories__count">' . $cat->count . '</span>';
		$html .= '</li>';
	}
	$html .= '</ul></div>';
	return $html;
}

/**
 * Render: ekwa/related-articles.
 *
 * On a singular page, looks up the category whose slug matches the page slug
 * and shows matching posts. On the front page / blog home, falls back to the
 * configured featured-articles category so the same block doubles as a
 * "Featured Articles" section. Hidden on single posts, archives, search, 404.
 *
 * With showLatest on (opt-in, default off), the slug matching is skipped: the
 * block lists the newest posts wherever it is placed (excluding the post being
 * read), with the "latest" heading labels and an ekwa-related--latest wrapper.
 *
 * The heading pluralises by post count, and switches to the "featured" labels
 * when the matched category equals the configured featured slug.
 *
 * Layout is either a sliding carousel or a simple responsive grid based on the
 * useCarousel toggle. In carousel mode the block emits the same .ekwa-carousel
 * markup as ekwa/carousel and shares its stylesheet and view script, so it
 * offers the same navigation, autoplay and arrow-position options.
 */
function ekwa_render_related_articles_block( $attrs ) {
	$use_carousel  = ! isset( $attrs['useCarousel'] ) ? true : (bool) $attrs['useCarousel'];
	$count         = max( 1, absint( $attrs['count'] ?? 6 ) );
	$desktop       = absint( $attrs['desktopItems'] ?? 3 );
	$tablet        = absint( $attrs['tabletItems'] ?? 2 );
	$mobile        = absint( $attrs['mobileItems'] ?? 1 );
	$tablet_bp     = max( 1, absint( $attrs['tabletBreakpoint'] ?? 992 ) );
	$mobile_bp     = max( 1, absint( $attrs['mobileBreakpoint'] ?? 600 ) );
	$show_arrows   = ! empty( $attrs['showArrows'] );
	$loop          = ! empty( $attrs['loop'] );
	$autoplay      = ! empty( $attrs['autoplay'] );
	$autoplay_int  = max( 500, absint( $attrs['autoplayInterval'] ?? 5000 ) );
	$speed         = max( 50, absint( $attrs['speed'] ?? 350 ) );
	$show_dots     = ! empty( $attrs['showDots'] );
	$aria_label    = sanitize_text_field( $attrs['ariaLabel'] ?? '' );
	$heading_level = preg_match( '/^h[1-6]$/', $attrs['headingLevel'] ?? 'h2' ) ? $attrs['headingLevel'] : 'h2';
	$singular      = $attrs['singularLabel']         ?? __( 'Related article',  'ekwa' );
	$plural        = $attrs['pluralLabel']           ?? __( 'Related articles', 'ekwa' );
	$f_singular    = $attrs['featuredSingularLabel'] ?? __( 'Featured article',  'ekwa' );
	$f_plural      = $attrs['featuredPluralLabel']   ?? __( 'Featured articles', 'ekwa' );
	$featured_slug = sanitize_title( $attrs['featuredCategorySlug'] ?? 'featured-articles' );
	$hide_heading  = ! empty( $attrs['hideHeading'] );
	// Opt-in "latest posts" mode: skip the slug → category matching and list the
	// newest posts wherever the block is placed. Off (absent) = the original
	// slug-based behaviour, unchanged.
	$show_latest   = ! empty( $attrs['showLatest'] );

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		if ( $show_latest ) {
			return '<div class="ekwa-related"><p style="color:#9ca3af;">'
				. esc_html( sprintf(
					/* translators: %d: number of posts the block lists. */
					_n( 'Renders on the front-end: the latest post.', 'Renders on the front-end: the %d latest posts.', $count, 'ekwa' ),
					$count
				) )
				. '</p></div>';
		}
		return '<div class="ekwa-related"><p style="color:#9ca3af;">'
			. esc_html__( 'Renders on the front-end. On pages: posts whose category slug matches the page slug. On the front page / blog home: posts in the featured-articles category.', 'ekwa' )
			. '</p></div>';
	}

	if ( $show_latest ) {
		$latest_query = array(
			'post_type'           => 'post',
			'posts_per_page'      => $count,
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
		);
		// On a blog post, don't list the post being read.
		if ( is_singular( 'post' ) ) {
			$latest_query['post__not_in'] = array( get_queried_object_id() );
		}
		$posts = get_posts( $latest_query );
		if ( empty( $posts ) ) {
			return '';
		}

		$l_singular   = $attrs['latestSingularLabel'] ?? __( 'Latest article', 'ekwa' );
		$l_plural     = $attrs['latestPluralLabel']   ?? __( 'Latest articles', 'ekwa' );
		$heading_text = ( count( $posts ) === 1 ) ? $l_singular : $l_plural;
		$wrap_open    = '<div class="ekwa-related ekwa-related--latest">';
	} else {
		// Allow on singular pages and on front page / blog home only.
		if ( ! is_page() && ! is_front_page() && ! is_home() ) {
			return '';
		}

		// Page slug → category, with a featured-slug fallback for front page / home.
		$term = ekwa_related_posts_resolve_category( $featured_slug );
		if ( ! $term ) {
			return '';
		}

		$posts = get_posts( array(
			'post_type'      => 'post',
			'posts_per_page' => $count,
			'cat'            => $term->term_id,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );
		if ( empty( $posts ) ) {
			return '';
		}

		// Heading: featured slug match uses featured labels, otherwise generic related labels.
		$is_featured  = ( $term->slug === $featured_slug );
		if ( $is_featured ) {
			$heading_text = ( count( $posts ) === 1 ) ? $f_singular : $f_plural;
		} else {
			$heading_text = ( count( $posts ) === 1 ) ? $singular : $plural;
		}

		$wrap_open = '<div class="ekwa-related" data-category="' . esc_attr( $term->slug ) . '">';
	}

	$heading_html = $hide_heading
		? ''
		: '<' . $heading_level . ' class="ekwa-related__title">' . esc_html( $heading_text ) . '</' . $heading_level . '>';

	$wrap_close = '</div>';

	// Each card uses the editable "Post item template" (Settings → Related Posts)
	// so this block honours the same token template as ekwa/related-posts.
	$template = (string) get_option( 'ekwa_related_posts_template', '' );
	if ( '' === trim( $template ) ) {
		$template = ekwa_related_posts_default_template();
	}

	// Blog stylesheet (card styles) and, in carousel mode, the carousel
	// bundle are inlined on render — see inc/ekwa-inline-assets.php.

	// ── Grid mode ─────────────────────────────────────────────────────
	if ( ! $use_carousel ) {
		$grid_html = '<div class="ekwa-related__grid" data-desktop-items="' . $desktop . '" data-tablet-items="' . $tablet . '" data-mobile-items="' . $mobile . '">';
		foreach ( $posts as $p ) {
			$grid_html .= ekwa_related_posts_render_template( $template, $p->ID );
		}
		$grid_html .= '</div>';

		return $wrap_open . $heading_html . $grid_html . $wrap_close;
	}

	// ── Carousel mode ─────────────────────────────────────────────────

	// Gap between items so cards don't visually touch. The attribute supplies
	// the value; the long-standing filter still gets the last word.
	$item_gap = absint( apply_filters( 'ekwa_related_articles_gap', absint( $attrs['gap'] ?? 20 ) ) );

	// Where the prev/next buttons sit — the same eight placements ekwa/carousel
	// offers, rendered by the same stylesheet. arrowPosition supersedes the
	// original arrowsOutside toggle but deliberately has no block.json default,
	// so posts saved before it existed keep the arrangement they had: outside
	// unless the author had switched the toggle off. arrowOffset likewise falls
	// back to the legacy arrowSpacing.
	$arrow_positions = array(
		'inside', 'outside',
		'top-left', 'top-center', 'top-right',
		'bottom-left', 'bottom-center', 'bottom-right',
	);
	$arrow_pos = isset( $attrs['arrowPosition'] ) && in_array( $attrs['arrowPosition'], $arrow_positions, true )
		? $attrs['arrowPosition']
		: ( ( isset( $attrs['arrowsOutside'] ) && ! $attrs['arrowsOutside'] ) ? 'inside' : 'outside' );
	$arrow_offset = isset( $attrs['arrowOffset'] ) ? absint( $attrs['arrowOffset'] ) : absint( $attrs['arrowSpacing'] ?? 12 );
	$arrow_gap    = absint( $attrs['arrowGap'] ?? 12 );

	// Optional author-supplied arrow icons; empty keeps the built-in chevrons.
	$prev_icon = (string) ( $attrs['prevIcon'] ?? '' );
	$next_icon = (string) ( $attrs['nextIcon'] ?? '' );

	$data_attrs = ' data-desktop-items="' . $desktop . '"'
	            . ' data-tablet-items="' . $tablet . '"'
	            . ' data-mobile-items="' . $mobile . '"'
	            . ' data-tablet-bp="' . $tablet_bp . '"'
	            . ' data-mobile-bp="' . $mobile_bp . '"'
	            . ' data-show-arrows="' . ( $show_arrows ? 'true' : 'false' ) . '"'
	            . ' data-show-dots="' . ( $show_dots ? 'true' : 'false' ) . '"'
	            . ' data-autoplay="' . ( $autoplay ? 'true' : 'false' ) . '"'
	            . ' data-autoplay-interval="' . $autoplay_int . '"'
	            . ' data-loop="' . ( $loop ? 'true' : 'false' ) . '"'
	            . ' data-gap="' . $item_gap . '"'
	            . ' data-speed="' . $speed . '"'
	            . ' data-page-mode="true"';

	// The non-default positions reserve their own space with padding, so the
	// arrows never overlap card content. Only claim that space when the arrows
	// are actually rendered.
	$carousel_class = 'ekwa-carousel';
	$carousel_style = '';
	if ( $show_arrows ) {
		$carousel_class .= ' ekwa-carousel--arrows-' . $arrow_pos;
		$carousel_style  = ' style="--ekwa-arrow-gap:' . $arrow_gap . 'px;--ekwa-arrow-offset:' . $arrow_offset . 'px;"';
	}

	$html  = $wrap_open;
	$html .= $heading_html;
	$html .= '<div class="' . $carousel_class . '"' . $carousel_style . $data_attrs
	       . ' aria-label="' . esc_attr( $aria_label ? $aria_label : __( 'Carousel', 'ekwa' ) ) . '">';
	$html .= '<div class="ekwa-carousel__viewport">';
	$html .= '<div class="ekwa-carousel__track">';
	foreach ( $posts as $p ) {
		$html .= '<div class="ekwa-carousel__item">';
		$html .= ekwa_related_posts_render_template( $template, $p->ID );
		$html .= '</div>';
	}
	$html .= '</div>'; // track
	$html .= '</div>'; // viewport
	if ( $show_arrows ) {
		// The __nav wrapper is what the corner positions lay out as a pair; it
		// stays inert for the inside/outside positions.
		$html .= '<div class="ekwa-carousel__nav">';
		$html .= '<button type="button" class="ekwa-carousel__arrow ekwa-carousel__arrow--prev" aria-label="' . esc_attr__( 'Previous slide', 'ekwa' ) . '">' . ekwa_carousel_arrow_icon( $prev_icon, 'prev' ) . '</button>';
		$html .= '<button type="button" class="ekwa-carousel__arrow ekwa-carousel__arrow--next" aria-label="' . esc_attr__( 'Next slide', 'ekwa' ) . '">' . ekwa_carousel_arrow_icon( $next_icon, 'next' ) . '</button>';
		$html .= '</div>';
	}
	if ( $show_dots ) {
		$html .= '<div class="ekwa-carousel__dots" role="group" aria-label="' . esc_attr__( 'Slide pagination', 'ekwa' ) . '"></div>';
	}
	$html .= '<div class="ekwa-carousel__sr-status" aria-live="polite" aria-atomic="true"></div>';
	$html .= '</div>'; // carousel
	$html .= $wrap_close;

	return $html;
}

/**
 * Render: ekwa/load-more.
 */
function ekwa_render_load_more_block( $attrs ) {
	$pagination_type = $attrs['paginationType'] ?? 'load-more';
	$button_text     = $attrs['buttonText'] ?? __( 'Load More', 'ekwa' );
	$loading_text    = $attrs['loadingText'] ?? __( 'Loading...', 'ekwa' );
	$no_more_text    = $attrs['noMoreText'] ?? __( 'No more posts', 'ekwa' );
	$prev_text       = $attrs['prevText'] ?? __( 'Prev', 'ekwa' );
	$next_text       = $attrs['nextText'] ?? __( 'Next', 'ekwa' );

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		if ( 'numbered' === $pagination_type ) {
			return '<div class="ekwa-load-more" data-pagination-type="numbered" style="text-align:center;padding:16px;">'
				. '<nav class="ekwa-load-more__pagination" aria-label="' . esc_attr__( 'Post navigation', 'ekwa' ) . '"></nav>'
				. '</div>';
		}
		return '<div class="ekwa-load-more" style="text-align:center;padding:16px;"><button class="ekwa-load-more__btn" disabled>' . esc_html( $button_text ) . '</button></div>';
	}

	wp_enqueue_script(
		'ekwa-load-more',
		get_template_directory_uri() . '/assets/js/ekwa-load-more.js',
		array(),
		filemtime( get_template_directory() . '/assets/js/ekwa-load-more.js' ),
		true
	);

	wp_localize_script( 'ekwa-load-more', 'ekwaLoadMore', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
	) );

	if ( 'numbered' === $pagination_type ) {
		return '<div class="ekwa-load-more" data-pagination-type="numbered" data-prev-text="' . esc_attr( $prev_text ) . '" data-next-text="' . esc_attr( $next_text ) . '">'
			. '<nav class="ekwa-load-more__pagination" aria-label="' . esc_attr__( 'Post navigation', 'ekwa' ) . '"></nav>'
			. '</div>';
	}

	return '<div class="ekwa-load-more" data-pagination-type="load-more" data-loading-text="' . esc_attr( $loading_text ) . '" data-no-more-text="' . esc_attr( $no_more_text ) . '">'
		. '<button class="ekwa-load-more__btn">' . esc_html( $button_text ) . '</button>'
		. '</div>';
}

/**
 * Default HTML template for ekwa/related-posts post items. Tokens like
 * {{title}}, {{date}}, {{featured_image}}, {{permalink}}, {{excerpt}}, etc.
 * are replaced per post. Users can override this in Ekwa Settings → Related Posts.
 */
function ekwa_related_posts_default_template() {
	return "<article class=\"article-card\">\n"
		 . "\t<div class=\"article-img\">\n"
		 . "\t\t<a href=\"{{permalink}}\">{{featured_image}}</a>\n"
		 . "\t\t<span class=\"article-date\">{{date}}</span>\n"
		 . "\t</div>\n"
		 . "\t<div class=\"article-body\">\n"
		 . "\t\t<h3 class=\"wp-block-heading\"><a href=\"{{permalink}}\">{{title}}</a></h3>\n"
		 . "\t\t<p>{{excerpt}}</p>\n"
		 . "\t\t<a href=\"{{permalink}}\" class=\"btn btn-dark btn-sm\">Continue Reading</a>\n"
		 . "\t</div>\n"
		 . "</article>";
}

/**
 * Replace {{token}} placeholders inside the post-item template.
 *
 * Supported tokens:
 *   {{title}} {{title_attr}} {{permalink}}
 *   {{featured_image}}              — <img> at medium_large
 *   {{featured_image:size}}         — <img> at the named size (thumbnail|medium|medium_large|large|full)
 *   {{featured_image_url}}          — URL at large
 *   {{featured_image_url:size}}     — URL at named size
 *   {{date}}                        — uses Ekwa Settings date format
 *   {{date:format}}                 — custom PHP date() format
 *   {{excerpt}}                     — uses Ekwa Settings excerpt length
 *   {{excerpt:N}}                   — N-word excerpt
 *   {{author}} {{author_url}}
 *   {{categories}}                  — comma-separated linked category list
 *   {{categories:exclude=slug-a,slug-b}} — same, omitting the given category slugs
 *   {{read_time}}                   — minutes read
 */

/**
 * Build the comma-separated linked category list for a post.
 *
 * @param int   $post_id       Post ID.
 * @param array $exclude_slugs Category slugs (lowercase) to leave out.
 * @return string HTML.
 */
function ekwa_related_posts_category_links( $post_id, $exclude_slugs = array() ) {
	$cats = get_the_category( $post_id );
	if ( ! $cats ) {
		return '';
	}

	if ( $exclude_slugs ) {
		$cats = array_filter( $cats, function ( $cat ) use ( $exclude_slugs ) {
			return ! in_array( strtolower( $cat->slug ), $exclude_slugs, true );
		} );
	}

	$cat_links = array();
	foreach ( $cats as $cat ) {
		$cat_links[] = '<a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a>';
	}

	return implode( ', ', $cat_links );
}

function ekwa_related_posts_render_template( $template, $post_id ) {
	$default_format = get_option( 'ekwa_related_posts_date_format', 'M j, Y' );
	$default_words  = absint( get_option( 'ekwa_related_posts_excerpt_words', 22 ) );
	if ( $default_words < 1 ) { $default_words = 22; }

	$replacements = array();

	// Static tokens.
	$replacements['{{title}}']              = esc_html( get_the_title( $post_id ) );
	$replacements['{{title_attr}}']         = esc_attr( get_the_title( $post_id ) );
	$replacements['{{permalink}}']          = esc_url( get_permalink( $post_id ) );
	$replacements['{{author}}']             = esc_html( get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) ) );
	$replacements['{{author_url}}']         = esc_url( get_author_posts_url( get_post_field( 'post_author', $post_id ) ) );
	$replacements['{{featured_image}}']     = get_the_post_thumbnail( $post_id, 'medium_large', array( 'loading' => 'lazy' ) );
	$replacements['{{featured_image_url}}'] = esc_url( get_the_post_thumbnail_url( $post_id, 'large' ) ?: '' );
	$replacements['{{date}}']               = esc_html( get_the_date( $default_format, $post_id ) );

	// Excerpt at default length.
	$raw_excerpt = get_the_excerpt( $post_id );
	$replacements['{{excerpt}}'] = esc_html( wp_trim_words( $raw_excerpt, $default_words, '&hellip;' ) );

	// Read time.
	$content    = get_post_field( 'post_content', $post_id );
	$word_count = str_word_count( wp_strip_all_tags( $content ) );
	$minutes    = max( 1, (int) ceil( $word_count / 200 ) );
	$replacements['{{read_time}}'] = esc_html( sprintf( _n( '%d min read', '%d min read', $minutes, 'ekwa' ), $minutes ) );

	// Categories (linked).
	$replacements['{{categories}}'] = ekwa_related_posts_category_links( $post_id );

	// Apply static tokens.
	$out = strtr( $template, $replacements );

	// Parametrized tokens: {{date:format}}, {{excerpt:N}}, {{featured_image:size}}, {{featured_image_url:size}}.
	$out = preg_replace_callback(
		'/\{\{(date|excerpt|featured_image|featured_image_url|categories):([^}]+)\}\}/',
		function ( $m ) use ( $post_id ) {
			$key = $m[1];
			$arg = trim( $m[2] );
			switch ( $key ) {
				case 'date':
					return esc_html( get_the_date( $arg, $post_id ) );
				case 'excerpt':
					$n = absint( $arg );
					if ( $n < 1 ) { $n = 22; }
					return esc_html( wp_trim_words( get_the_excerpt( $post_id ), $n, '&hellip;' ) );
				case 'featured_image':
					return get_the_post_thumbnail( $post_id, $arg, array( 'loading' => 'lazy' ) );
				case 'featured_image_url':
					return esc_url( get_the_post_thumbnail_url( $post_id, $arg ) ?: '' );
				case 'categories':
					$exclude_slugs = array();
					if ( preg_match( '/^exclude=(.+)$/i', $arg, $em ) ) {
						$exclude_slugs = array_map( 'sanitize_title', array_map( 'trim', explode( ',', $em[1] ) ) );
					}
					return ekwa_related_posts_category_links( $post_id, $exclude_slugs );
			}
			return '';
		},
		$out
	);

	return $out;
}

/**
 * Resolve the category to use for ekwa/related-posts based on current context.
 * Returns a WP_Term or null.
 */
function ekwa_related_posts_resolve_category( $featured_slug ) {
	// Single page: use page slug as category slug.
	if ( is_page() ) {
		$page = get_queried_object();
		if ( $page && ! empty( $page->post_name ) ) {
			$term = get_term_by( 'slug', $page->post_name, 'category' );
			if ( $term && ! is_wp_error( $term ) ) {
				return $term;
			}
		}
	}

	// Front page or home: use the configured featured-articles slug.
	if ( is_front_page() || is_home() ) {
		$term = get_term_by( 'slug', $featured_slug, 'category' );
		if ( $term && ! is_wp_error( $term ) ) {
			return $term;
		}
	}

	return null;
}

/**
 * What ekwa/related-articles has to list on the current request, without
 * rendering it. Shared by the [related_articles_heading] shortcode and the
 * ekwa/conditional "has_related_articles" content type, so the three agree.
 *
 * Same resolution as the block: on a page, the category whose slug matches the
 * page slug (page "bridges" → category "bridges"); on the front page / blog
 * home, the featured-articles category. Counts the posts the block would list —
 * published, child categories included — up to two: enough to tell one from
 * several.
 *
 * @param string $featured_slug Category used on the front page / blog home.
 * @return array|null { term: WP_Term, featured: bool, plural: bool }, or null
 *                    when there is nothing to list.
 */
function ekwa_related_articles_found( $featured_slug = 'featured-articles' ) {
	$featured_slug = sanitize_title( $featured_slug );

	$term = ekwa_related_posts_resolve_category( $featured_slug );
	if ( ! $term ) {
		return null;
	}

	$ids = get_posts( array(
		'post_type'      => 'post',
		'posts_per_page' => 2,
		'cat'            => $term->term_id,
		'fields'         => 'ids',
	) );
	if ( empty( $ids ) ) {
		return null;
	}

	return array(
		'term'     => $term,
		'featured' => ( $term->slug === $featured_slug ),
		'plural'   => count( $ids ) > 1,
	);
}

/**
 * Render: ekwa/related-posts.
 *
 * Pulls posts from the category whose slug matches the current page's slug
 * (or the configured featured slug on home/front-page). Each post is rendered
 * using the template stored in Ekwa Settings → Related Posts; tokens like
 * {{title}}, {{featured_image}}, {{date}} are replaced per post.
 */
function ekwa_render_related_posts_block( $attrs ) {
	$heading_level    = preg_match( '/^h[1-6]$/', $attrs['headingLevel'] ?? 'h2' ) ? $attrs['headingLevel'] : 'h2';
	$singular         = $attrs['singularLabel']         ?? __( 'Related article',  'ekwa' );
	$plural           = $attrs['pluralLabel']           ?? __( 'Related articles', 'ekwa' );
	$f_singular       = $attrs['featuredSingularLabel'] ?? __( 'Featured article',  'ekwa' );
	$f_plural         = $attrs['featuredPluralLabel']   ?? __( 'Featured articles', 'ekwa' );
	$featured_slug    = sanitize_title( $attrs['featuredCategorySlug'] ?? 'featured-articles' );
	$count            = max( 1, absint( $attrs['count'] ?? 3 ) );
	$hide_heading     = ! empty( $attrs['hideHeading'] );

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '<div class="ekwa-related-posts"><p style="color:#9ca3af;">Renders on the front-end based on the current page slug.</p></div>';
	}

	$term = ekwa_related_posts_resolve_category( $featured_slug );
	if ( ! $term ) {
		return '';
	}

	$posts = get_posts( array(
		'post_type'      => 'post',
		'posts_per_page' => $count,
		'cat'            => $term->term_id,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
	if ( empty( $posts ) ) {
		return '';
	}

	// Heading: featured-slug match uses the featured labels, otherwise generic related labels.
	$is_featured_ctx = ( $term->slug === $featured_slug );
	if ( $is_featured_ctx ) {
		$heading_text = ( count( $posts ) === 1 ) ? $f_singular : $f_plural;
	} else {
		$heading_text = ( count( $posts ) === 1 ) ? $singular : $plural;
	}

	// The blog stylesheet (article-card styles) is inlined on render — see
	// inc/ekwa-inline-assets.php.

	$template = (string) get_option( 'ekwa_related_posts_template', '' );
	if ( '' === trim( $template ) ) {
		$template = ekwa_related_posts_default_template();
	}

	$items_html = '';
	foreach ( $posts as $p ) {
		$items_html .= ekwa_related_posts_render_template( $template, $p->ID );
	}

	$html  = '<section class="ekwa-related-posts" data-category="' . esc_attr( $term->slug ) . '">';
	if ( ! $hide_heading ) {
		$html .= '<' . $heading_level . ' class="ekwa-related-posts__heading">' . esc_html( $heading_text ) . '</' . $heading_level . '>';
	}
	$html .= '<div class="ekwa-related-posts__grid">' . $items_html . '</div>';
	$html .= '</section>';

	return $html;
}

/**
 * Render: ekwa/reveal.
 *
 * Wraps the saved inner blocks in a <div class="reveal"> and appends the
 * trigger <a> at the bottom. The shared front-end JS in assets/js/ekwa-blocks.js
 * handles the open/close animation by toggling .is-open on the wrapper.
 */
function ekwa_render_reveal_block( $attrs, $content ) {
	$trigger_text  = isset( $attrs['triggerText'] )    ? wp_strip_all_tags( $attrs['triggerText'] ) : __( 'Learn More', 'ekwa' );
	$close_text    = isset( $attrs['closeText'] )      ? wp_strip_all_tags( $attrs['closeText'] )   : '';
	$btn_class     = isset( $attrs['buttonClassName'] )? sanitize_text_field( $attrs['buttonClassName'] ) : 'btn btn-dark';
	$align         = isset( $attrs['alignButton'] )    ? $attrs['alignButton']                       : 'center';
	$hide_after    = ! empty( $attrs['hideAfterReveal'] );
	$user_class    = isset( $attrs['className'] )      ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor        = isset( $attrs['anchor'] )         ? sanitize_html_class( $attrs['anchor'] )    : '';

	if ( ! in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
		$align = 'center';
	}

	$wrap_classes = trim( 'reveal ' . $user_class . ( $hide_after ? ' reveal--hide-after' : '' ) );

	$html  = '<div class="' . esc_attr( $wrap_classes ) . '"';
	if ( $anchor ) {
		$html .= ' id="' . esc_attr( $anchor ) . '"';
	}
	$html .= '>';
	$html .= $content;
	$html .= '<div class="reveal-trigger-wrap" style="text-align:' . esc_attr( $align ) . ';">';
	$html .= '<a href="#" class="reveal-trigger ' . esc_attr( $btn_class ) . '" role="button"';
	if ( '' !== $close_text ) {
		$html .= ' data-reveal-close-text="' . esc_attr( $close_text ) . '"';
	}
	$html .= '>' . esc_html( $trigger_text ) . '</a>';
	$html .= '</div>';
	$html .= '</div>';

	return $html;
}

/**
 * Render: ekwa/reveal-hidden.
 *
 * Wraps inner blocks in a <div class="reveal-hidden">. Hidden by default on
 * the front-end via CSS; expanded by ekwa-blocks.js when its parent .reveal
 * receives an .is-open class.
 */
function ekwa_render_reveal_hidden_block( $attrs, $content ) {
	$user_class = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor     = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] )    : '';

	$classes = trim( 'reveal-hidden ' . $user_class );

	$html = '<div class="' . esc_attr( $classes ) . '"';
	if ( $anchor ) {
		$html .= ' id="' . esc_attr( $anchor ) . '"';
	}
	$html .= '>' . $content . '</div>';

	return $html;
}

/**
 * Render: ekwa/load-more-row.
 *
 * A single row wrapper inside ekwa/load-more-rows. The fixed
 * `class="ekwa-lmr__row"` (no wrapper attributes) lets the parent reliably mark
 * rows beyond the visible count as hidden.
 *
 * @param array  $attrs   Block attributes (none).
 * @param string $content Inner blocks HTML.
 * @return string
 */
function ekwa_render_load_more_row_block( $attrs, $content ) {
	return '<div class="ekwa-lmr__row">' . $content . '</div>';
}

/**
 * Render: ekwa/load-more-rows.
 *
 * Shows the first `visibleRows` rows and marks the rest hidden server-side (so
 * there's no flash); view.js reveals them `batchSize` at a time when the Load
 * More button is clicked. The button is omitted when nothing is hidden.
 *
 * @param array  $attrs   Block attributes.
 * @param string $content Inner rows HTML (from ekwa/load-more-row children).
 * @return string
 */
function ekwa_render_load_more_rows_block( $attrs, $content ) {
	$visible      = isset( $attrs['visibleRows'] ) ? max( 0, (int) $attrs['visibleRows'] ) : 2;
	$batch        = isset( $attrs['batchSize'] )   ? max( 1, (int) $attrs['batchSize'] )   : 1;
	$button_text  = isset( $attrs['buttonText'] )  ? wp_strip_all_tags( $attrs['buttonText'] ) : __( 'Load More', 'ekwa' );
	$btn_class    = isset( $attrs['buttonClassName'] ) ? sanitize_text_field( $attrs['buttonClassName'] ) : 'btn btn-dark';
	$align        = isset( $attrs['alignButton'] ) ? $attrs['alignButton'] : 'center';
	$hide_done    = ! isset( $attrs['hideWhenDone'] ) || (bool) $attrs['hideWhenDone'];
	$user_class   = isset( $attrs['className'] ) ? sanitize_text_field( $attrs['className'] ) : '';
	$anchor       = isset( $attrs['anchor'] )    ? sanitize_html_class( $attrs['anchor'] )    : '';

	if ( ! in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
		$align = 'center';
	}

	// Mark every row beyond the visible count as hidden (no flash on load).
	$index  = 0;
	$marked = preg_replace_callback(
		'/<div class="ekwa-lmr__row"/',
		function () use ( &$index, $visible ) {
			$is_hidden = $index >= $visible;
			$index++;
			return $is_hidden
				? '<div class="ekwa-lmr__row is-hidden" hidden'
				: '<div class="ekwa-lmr__row"';
		},
		(string) $content
	);
	$total        = $index;
	$hidden_count = max( 0, $total - $visible );

	$wrap_class = trim( 'ekwa-lmr ' . $user_class );

	$html  = '<div class="' . esc_attr( $wrap_class ) . '"';
	if ( $anchor ) {
		$html .= ' id="' . esc_attr( $anchor ) . '"';
	}
	$html .= ' data-batch="' . esc_attr( $batch ) . '"';
	if ( $hide_done ) {
		$html .= ' data-hide-when-done="1"';
	}
	$html .= '>';
	$html .= '<div class="ekwa-lmr__track">' . $marked . '</div>';

	// Button only when there's something to reveal.
	if ( $hidden_count > 0 ) {
		$html .= '<div class="ekwa-lmr__more" style="text-align:' . esc_attr( $align ) . ';">';
		$html .= '<button type="button" class="ekwa-lmr__btn ' . esc_attr( $btn_class ) . '">' . esc_html( $button_text ) . '</button>';
		$html .= '</div>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * Collector for FAQPage schema entities across all ekwa/faq-container
 * blocks rendered during the current request. Aggregated and emitted as
 * ONE <script type="application/ld+json"> in wp_footer to avoid the
 * "Duplicate field FAQPage" error when a page contains multiple
 * containers.
 *
 * @param array|null $push  Optional entity to append.
 * @return array            The current collected entities.
 */
function ekwa_faq_container_schema_collector( $push = null ) {
	static $entities = array();
	if ( is_array( $push ) ) {
		$entities[] = $push;
	}
	return $entities;
}

/**
 * Reduce an answer's rendered HTML to the subset Google supports inside
 * FAQPage acceptedAnswer.text: paragraphs, lists, links, basic formatting.
 * Drops images, videos, iframes, scripts, and any layout markup so the
 * schema text stays clean and the structure (e.g. list bullets) survives.
 */
function ekwa_faq_clean_answer_html( $html ) {
	$allowed = array(
		'p'      => array(),
		'br'     => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'a'      => array(
			'href'   => true,
			'rel'    => true,
			'target' => true,
		),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'u'      => array(),
		'h2'     => array(),
		'h3'     => array(),
		'h4'     => array(),
		'h5'     => array(),
		'h6'     => array(),
	);

	$clean = wp_kses( $html, $allowed );
	$clean = preg_replace( '/[ \t\r\n]+/', ' ', $clean );
	$clean = preg_replace( '/>\s+</', '><', $clean );
	return trim( $clean );
}

/**
 * Render: ekwa/faq-container.
 *
 * Renders the inner question/answer siblings inside a wrapper and, when
 * enabled, pushes its Q+A pair into the page-level FAQPage collector.
 * The collector is emitted once in wp_footer.
 */
function ekwa_render_faq_container_block( $attrs, $content, $block = null ) {
	$emit_schema = ! isset( $attrs['emitSchema'] ) || ! empty( $attrs['emitSchema'] );

	$wrapper_attrs = get_block_wrapper_attributes( array( 'class' => 'ekwa-faq-container' ) );

	if ( $emit_schema && $block && ! empty( $block->parsed_block['innerBlocks'] ) ) {
		$pending_q    = null;
		$inner_blocks = $block->parsed_block['innerBlocks'];

		foreach ( $inner_blocks as $inner ) {
			$name = isset( $inner['blockName'] ) ? $inner['blockName'] : '';

			if ( 'ekwa/faq-question' === $name ) {
				$question_raw = isset( $inner['attrs']['content'] ) ? $inner['attrs']['content'] : '';
				$question     = trim( html_entity_decode( wp_strip_all_tags( ekwa_faq_schema_do_shortcode( $question_raw ) ), ENT_QUOTES, 'UTF-8' ) );
				$pending_q    = '' !== $question ? $question : null;
				continue;
			}

			if ( 'ekwa/faq-answer' === $name && null !== $pending_q ) {
				$answer_html = '';
				if ( ! empty( $inner['innerBlocks'] ) ) {
					foreach ( $inner['innerBlocks'] as $child ) {
						$answer_html .= render_block( $child );
					}
				} else {
					$answer_html = isset( $inner['innerHTML'] ) ? $inner['innerHTML'] : '';
				}

				$answer_text = ekwa_faq_clean_answer_html( ekwa_faq_schema_do_shortcode( $answer_html ) );

				if ( '' !== $answer_text ) {
					ekwa_faq_container_schema_collector( array(
						'@type'          => 'Question',
						'name'           => $pending_q,
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $answer_text,
						),
					) );
				}

				$pending_q = null;
			}
		}
	}

	return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
}

/**
 * Emit one combined FAQPage JSON-LD <script> in the footer if any
 * ekwa/faq-container blocks contributed entities this request.
 */
function ekwa_emit_faq_container_schema() {
	$entities = ekwa_faq_container_schema_collector();
	if ( empty( $entities ) ) {
		return;
	}

	$schema = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);

	// JSON_HEX_TAG: see ekwa_render_faq_block() — same data, safe inside <script>.
	echo '<script type="application/ld+json">'
		. wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG )
		. '</script>';
}
add_action( 'wp_footer', 'ekwa_emit_faq_container_schema', 99 );

/**
 * Render: ekwa/faq-question.
 *
 * Outputs the chosen <hN> with optional text-align and bold/italic inline.
 */
function ekwa_render_faq_question_block( $attrs, $content ) {
	$level = isset( $attrs['level'] ) ? (int) $attrs['level'] : 2;
	if ( $level < 2 || $level > 6 ) {
		$level = 2;
	}
	$tag = 'h' . $level;

	$text_align = isset( $attrs['textAlign'] ) ? $attrs['textAlign'] : '';
	$allowed_alignments = array( 'left', 'center', 'right' );
	if ( ! in_array( $text_align, $allowed_alignments, true ) ) {
		$text_align = '';
	}

	$question = isset( $attrs['content'] ) ? wp_kses(
		$attrs['content'],
		array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
		)
	) : '';

	$extra = array( 'class' => 'ekwa-faq-container__q' );
	if ( $text_align ) {
		$extra['style'] = 'text-align:' . $text_align . ';';
	}
	$wrapper_attrs = get_block_wrapper_attributes( $extra );

	return '<' . $tag . ' ' . $wrapper_attrs . '>' . $question . '</' . $tag . '>';
}

/**
 * Render: ekwa/faq-answer.
 *
 * Wraps the inner answer content in a styled div.
 */
function ekwa_render_faq_answer_block( $attrs, $content ) {
	$wrapper_attrs = get_block_wrapper_attributes( array( 'class' => 'ekwa-faq-container__a' ) );
	return '<div ' . $wrapper_attrs . '>' . $content . '</div>';
}
