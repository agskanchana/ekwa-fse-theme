<?php
/**
 * Title: 404 — Back to Homepage button
 * Slug: ekwa/404-home-button
 * Inserter: no
 * Description: The 404 template's "Back to Homepage" button, linked to this site's home URL (a literal "/" left sub-folder installs).
 *
 * @package ekwa
 */

?>
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons">
	<!-- wp:button {"backgroundColor":"primary","textColor":"white","style":{"border":{"radius":"6px"}},"fontSize":"base"} -->
	<div class="wp-block-button has-custom-font-size has-base-font-size"><a class="wp-block-button__link has-white-color has-primary-background-color has-text-color has-background wp-element-button" style="border-radius:6px" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back to Homepage</a></div>
	<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
