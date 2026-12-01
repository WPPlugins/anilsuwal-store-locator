<?php
/**
 * Single store page.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the map, address, contact details and hours to store pages.
 *
 * Uses the_content so it works with classic and block themes. Themes that
 * want full control can add single-multstlo_store.php, or override
 * templates/single-store-details.php.
 */
class Single_Store {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'add_details' ), 20 );
	}

	/**
	 * Appends or prepends the details block.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function add_details( $content ) {
		if ( ! is_singular( Post_Types::POST_TYPE ) || ! is_main_query() || doing_action( 'wp_head' ) ) {
			return $content;
		}

		// Block themes before WordPress 6.4 render post content outside the loop.
		$is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
		if ( ! in_the_loop() && ! $is_block_theme ) {
			return $content;
		}

		if ( get_queried_object_id() !== get_the_ID() || post_password_required() ) {
			return $content;
		}

		$details = self::render( get_the_ID() );

		/**
		 * Filters where the details go: "before" or "after" the store description.
		 *
		 * @param string $position Position.
		 */
		$position = apply_filters( 'multstlo_single_details_position', 'before' );

		return 'after' === $position ? $content . $details : $details . $content;
	}

	/**
	 * Renders the details for a store.
	 *
	 * @param int $post_id Store ID.
	 * @return string
	 */
	public static function render( $post_id ) {
		$store = Store::get( $post_id );
		if ( ! $store ) {
			return '';
		}

		Frontend::enqueue();

		$settings   = Settings::all();
		$directions = '';
		if ( $settings['single_show_directions'] && null !== $store['lat'] && null !== $store['lng'] ) {
			$directions = Store::directions_url( $store['lat'], $store['lng'] );
		}

		$back_url = '';
		$page_id  = (int) $settings['locator_page'];
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			$back_url = (string) get_permalink( $page_id );
		}

		/**
		 * Filters the single store details HTML.
		 *
		 * @param string $html  HTML.
		 * @param array  $store Store data.
		 */
		return apply_filters(
			'multstlo_single_store_html',
			multstlo_get_template_html(
				'single-store-details.php',
				array(
					'store'      => $store,
					'hours'      => $settings['single_show_hours'] ? Store::hours_rows( $store['hours'] ) : array(),
					'holidays'   => $settings['single_show_hours'] ? $store['special_hours'] : array(),
					'settings'   => $settings,
					'directions' => $directions,
					'back_url'   => $back_url,
					'style'      => Frontend::style_vars(),
				)
			),
			$store
		);
	}
}
