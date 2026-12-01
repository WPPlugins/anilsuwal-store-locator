<?php
/**
 * Multiple Store Locator block.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers a dynamic block that renders the same output as the shortcode.
 */
class Block {

	const NAME = 'anilsuwal-store-locator/store-locator';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 30 );
	}

	/**
	 * Registers the block from block.json.
	 */
	public static function register() {
		$block = register_block_type(
			MULTSTLO_PATH . 'blocks/store-locator',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);

		if ( ! $block ) {
			return;
		}

		$handle = generate_block_asset_handle( self::NAME, 'editorScript' );

		wp_set_script_translations( $handle, 'anilsuwal-store-locator', MULTSTLO_PATH . 'languages' );

		$settings = Settings::all();
		$data     = array(
			'radii'    => Settings::radius_options(),
			'radius'   => (float) $settings['default_radius'],
			'unit'     => $settings['distance_unit'],
			'layouts'  => Settings::layouts(),
			'layout'   => $settings['layout'],
			'height'   => $settings['map_height'],
			'zoom'     => (int) $settings['default_zoom'],
			'taxonomy' => Post_Types::CATEGORY,
		);

		wp_add_inline_script( $handle, 'window.multstloBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Server-side render.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$atts = array(
			'category' => isset( $attributes['category'] ) ? (string) $attributes['category'] : '',
			'radius'   => ! empty( $attributes['radius'] ) ? (string) $attributes['radius'] : '',
			'layout'   => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : '',
			'height'   => isset( $attributes['height'] ) ? (string) $attributes['height'] : '',
			'zoom'     => ! empty( $attributes['zoom'] ) ? (string) $attributes['zoom'] : '',
		);

		return sprintf(
			'<div %1$s>%2$s</div>',
			get_block_wrapper_attributes(),
			Frontend::render( $atts, true )
		);
	}
}
