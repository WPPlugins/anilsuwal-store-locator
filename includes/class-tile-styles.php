<?php
/**
 * Map tile styles.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free tile providers that need no API key.
 */
class Tile_Styles {

	/**
	 * All tile styles.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$osm = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

		$styles = array(
			'osm'          => array(
				'label'       => __( 'OSM Standard', 'anilsuwal-store-locator' ),
				'swatch'      => '#eef0e8',
				'url'         => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
				'attribution' => $osm,
				'subdomains'  => '',
				'max_zoom'    => 19,
			),
			'carto_light'  => array(
				'label'       => __( 'Carto Light', 'anilsuwal-store-locator' ),
				'swatch'      => '#f5f5f3',
				'url'         => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
				'attribution' => $osm . ' &copy; <a href="https://carto.com/attributions">CARTO</a>',
				'subdomains'  => 'abcd',
				'max_zoom'    => 20,
			),
			'carto_dark'   => array(
				'label'       => __( 'Carto Dark', 'anilsuwal-store-locator' ),
				'swatch'      => '#2b2d31',
				'url'         => 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png',
				'attribution' => $osm . ' &copy; <a href="https://carto.com/attributions">CARTO</a>',
				'subdomains'  => 'abcd',
				'max_zoom'    => 20,
			),
			'esri_imagery' => array(
				'label'       => __( 'Esri Imagery', 'anilsuwal-store-locator' ),
				'swatch'      => '#4e6b47',
				'url'         => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
				'attribution' => 'Tiles &copy; <a href="https://www.esri.com/">Esri</a> &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
				'subdomains'  => '',
				'max_zoom'    => 19,
			),
		);

		/**
		 * Filters the available tile styles.
		 *
		 * Each style needs: label, swatch (preview color in settings), url,
		 * attribution, subdomains and max_zoom.
		 *
		 * @param array $styles Tile styles keyed by ID.
		 */
		return apply_filters( 'multstlo_tile_styles', $styles );
	}

	/**
	 * The active tile style, ready for Leaflet.
	 *
	 * @return array
	 */
	public static function current() {
		$styles = self::all();
		$id     = (string) Settings::get( 'tile_style' );
		$style  = isset( $styles[ $id ] ) ? $styles[ $id ] : reset( $styles );

		// esc_url_raw() would strip the {z}/{x}/{y} placeholders, so only check the scheme.
		$url = preg_match( '#^https?://#i', (string) $style['url'] ) ? (string) $style['url'] : '';

		return array(
			'url'         => $url,
			'attribution' => wp_kses(
				$style['attribution'],
				array(
					'a' => array( 'href' => array() ),
				)
			),
			'subdomains'  => (string) $style['subdomains'],
			'maxZoom'     => (int) $style['max_zoom'],
		);
	}
}
