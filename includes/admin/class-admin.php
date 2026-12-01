<?php
/**
 * Admin assets and general hooks.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Rest_Api;
use anilsuwal16\anilsuwalstorelocator\Settings;
use anilsuwal16\anilsuwalstorelocator\Tile_Styles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin assets, the body class that scopes the Tailwind CSS, plugin links
 * and privacy policy text.
 */
class Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MULTSTLO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Which plugin screen is showing, if any.
	 *
	 * @return string list, edit, settings, customize, tools, help or an empty string.
	 */
	public static function current_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		if ( 'edit-' . Post_Types::POST_TYPE === $screen->id ) {
			return 'list';
		}
		if ( 'post' === $screen->base && Post_Types::POST_TYPE === $screen->post_type ) {
			return 'edit';
		}
		if ( '' !== Settings_Page::$hook_suffix && Settings_Page::$hook_suffix === $screen->id ) {
			return 'settings';
		}
		if ( '' !== Customize_Page::$hook_suffix && Customize_Page::$hook_suffix === $screen->id ) {
			return 'customize';
		}
		if ( '' !== Tools_Page::$hook_suffix && Tools_Page::$hook_suffix === $screen->id ) {
			return 'tools';
		}
		if ( '' !== Help_Page::$hook_suffix && Help_Page::$hook_suffix === $screen->id ) {
			return 'help';
		}
		return '';
	}

	/**
	 * Adds the class the admin stylesheet is scoped to.
	 *
	 * @param string $classes Space-separated body classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		$screen = self::current_screen();
		return $screen ? $classes . ' multstlo-admin multstlo-screen-' . $screen : $classes;
	}

	/**
	 * Loads admin assets on the plugin's screens only.
	 */
	public static function enqueue() {
		$screen = self::current_screen();
		if ( ! $screen ) {
			return;
		}

		wp_enqueue_style( 'multstlo-admin', MULTSTLO_URL . 'assets/css/admin.css', array(), MULTSTLO_VERSION );

		$needs_map = in_array( $screen, array( 'edit', 'settings' ), true );
		if ( $needs_map ) {
			wp_enqueue_style( 'multstlo-leaflet', MULTSTLO_URL . 'assets/vendor/leaflet/leaflet.css', array(), '1.9.4' );
			wp_register_script( 'multstlo-leaflet', MULTSTLO_URL . 'assets/vendor/leaflet/leaflet.js', array(), '1.9.4', true );
		}

		$map_config = array(
			'tiles'       => Tile_Styles::current(),
			'center'      => array( (float) Settings::get( 'default_lat' ), (float) Settings::get( 'default_lng' ) ),
			'zoom'        => (int) Settings::get( 'default_zoom' ),
			'markerColor' => (string) Settings::get( 'marker_color' ),
		);

		if ( 'edit' === $screen ) {
			wp_enqueue_script( 'multstlo-admin-store', MULTSTLO_URL . 'assets/js/admin-store.js', array( 'multstlo-leaflet', 'wp-api-fetch', 'wp-a11y' ), MULTSTLO_VERSION, true );
			wp_add_inline_script(
				'multstlo-admin-store',
				'window.multstloAdmin = ' . wp_json_encode(
					array_merge(
						$map_config,
						array(
							'geocodePath' => '/' . Rest_Api::NAMESPACE_V1 . '/geocode',
							'i18n'        => array(
								'geocoding' => __( 'Looking up the address…', 'anilsuwal-store-locator' ),
								/* translators: %s: matched address. */
								'foundAs'   => __( '✓ Found via Nominatim: %s', 'anilsuwal-store-locator' ),
								'error'     => __( 'Could not find coordinates for this address.', 'anilsuwal-store-locator' ),
								'moved'     => __( 'Pin moved. Update the store to save the new location.', 'anilsuwal-store-locator' ),
								'copied'    => __( 'Hours copied to every day.', 'anilsuwal-store-locator' ),
								'pinLabel'  => __( 'Store pin, draggable', 'anilsuwal-store-locator' ),
							),
						)
					)
				) . ';',
				'before'
			);
			return;
		}

		if ( 'customize' === $screen ) {
			wp_enqueue_script( 'multstlo-admin-customize', MULTSTLO_URL . 'assets/js/admin-customize.js', array( 'multstlo-markers' ), MULTSTLO_VERSION, true );
			wp_add_inline_script( 'multstlo-admin-customize', 'window.multstloCustomize = ' . wp_json_encode( Customize_Page::script_data() ) . ';', 'before' );
			return;
		}

		$deps = array( 'wp-api-fetch', 'wp-a11y' );
		if ( $needs_map ) {
			$deps[] = 'multstlo-leaflet';
		}

		wp_enqueue_script( 'multstlo-admin', MULTSTLO_URL . 'assets/js/admin.js', $deps, MULTSTLO_VERSION, true );
		wp_add_inline_script(
			'multstlo-admin',
			'window.multstloAdminUI = ' . wp_json_encode(
				array(
					'screen'          => $screen,
					'geocodeNextPath' => '/' . Rest_Api::NAMESPACE_V1 . '/geocode-next',
					'exportUrl'       => Store_List::export_url(),
					'map'             => $map_config,
					'i18n'            => array(
						'exportCsv'   => __( 'Export CSV', 'anilsuwal-store-locator' ),
						'copied'      => __( 'Copied', 'anilsuwal-store-locator' ),
						'copy'        => __( 'Copy', 'anilsuwal-store-locator' ),
						'starting'    => __( 'Starting…', 'anilsuwal-store-locator' ),
						/* translators: 1: store name, 2: number of stores left. */
						'found'       => __( '✓ %1$s · %2$d left', 'anilsuwal-store-locator' ),
						/* translators: 1: store name, 2: number of stores left. */
						'notFound'    => __( '✗ %1$s: address not found · %2$d left', 'anilsuwal-store-locator' ),
						/* translators: 1: store name, 2: number of stores left. */
						'noAddress'   => __( '✗ %1$s: no address · %2$d left', 'anilsuwal-store-locator' ),
						/* translators: %d: number of stores that still have no coordinates. */
						'done'        => __( 'Done. %d stores still have no coordinates; open them to fix the address or place the pin.', 'anilsuwal-store-locator' ),
						'allDone'     => __( 'Done. Every store has coordinates.', 'anilsuwal-store-locator' ),
						'failed'      => __( 'Geocoding stopped because of an error. Please try again.', 'anilsuwal-store-locator' ),
						'pickOnMap'   => __( 'Pick on map', 'anilsuwal-store-locator' ),
						'hideMap'     => __( 'Hide map', 'anilsuwal-store-locator' ),
						/* translators: 1: stores with coordinates, 2: total stores. */
						'coordsCount' => __( '%1$d of %2$d', 'anilsuwal-store-locator' ),
						/* translators: 1: questions shown, 2: all questions. */
						'faqMatches'  => __( 'Questions shown: %1$d of %2$d', 'anilsuwal-store-locator' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( Settings_Page::url() ),
				esc_html__( 'Settings', 'anilsuwal-store-locator' )
			),
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( Help_Page::url() ),
				esc_html__( 'Help Center', 'anilsuwal-store-locator' )
			)
		);
		return $links;
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p>' . esc_html__( 'Our store locator shows a map from a third-party tile server, such as OpenStreetMap, CARTO or Esri. When the map loads, your browser requests map images from that server, which receives your IP address and browser details.', 'anilsuwal-store-locator' ) . '</p>'
			. '<p>' . esc_html__( 'When you search for an address, the address you type is sent from our server to OpenStreetMap Nominatim to find its coordinates. Your IP address is not sent to Nominatim. Results are cached on our server.', 'anilsuwal-store-locator' ) . '</p>'
			. '<p>' . esc_html__( 'If you choose "Use my location", your browser shares your location with this site only to find nearby stores. It is not stored.', 'anilsuwal-store-locator' ) . '</p>';

		wp_add_privacy_policy_content( __( 'Multiple Store Locator', 'anilsuwal-store-locator' ), wp_kses_post( $content ) );
	}
}
