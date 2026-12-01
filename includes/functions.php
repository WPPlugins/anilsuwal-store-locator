<?php
/**
 * Public helper functions.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds a template, letting the theme override it.
 *
 * Themes can copy any file from the plugin's templates/ folder to
 * yourtheme/anilsuwal-store-locator/ and edit it there.
 *
 * @param string $name Template file name, for example locator.php.
 * @return string Absolute path.
 */
function multstlo_locate_template( $name ) {
	$name = ltrim( (string) $name, '/' );

	/**
	 * Filters the theme folder searched for template overrides.
	 *
	 * @param string $path Folder name relative to the theme.
	 */
	$theme_path = trailingslashit( apply_filters( 'multstlo_template_path', 'anilsuwal-store-locator' ) );

	$template = locate_template( array( $theme_path . $name ) );
	if ( ! $template ) {
		$template = MULTSTLO_PATH . 'templates/' . $name;
	}

	/**
	 * Filters the resolved template path.
	 *
	 * @param string $template Absolute path.
	 * @param string $name     Template name.
	 */
	return apply_filters( 'multstlo_locate_template', $template, $name );
}

/**
 * Renders a template to a string.
 *
 * @param string $name Template file name.
 * @param array  $vars Variables passed to the template as $args.
 * @return string
 */
function multstlo_get_template_html( $name, array $vars = array() ) {
	$template = multstlo_locate_template( $name );
	if ( ! is_readable( $template ) ) {
		return '';
	}

	$args = $vars;
	ob_start();
	include $template;
	return (string) ob_get_clean();
}

/**
 * Store data for a post.
 *
 * @param int|WP_Post $post Store post or ID.
 * @return array|null
 */
function multstlo_get_store( $post ) {
	return \anilsuwal16\anilsuwalstorelocator\Store::get( $post );
}

/**
 * Renders a store locator. Same options as the shortcode.
 *
 * @param array $atts category, radius, layout, height, zoom.
 * @return string
 */
function multstlo_render_locator( array $atts = array() ) {
	return \anilsuwal16\anilsuwalstorelocator\Frontend::render( $atts );
}
