<?php
/**
 * Settings registry.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines every setting once: its tab, type, default and sanitization.
 * The settings page, the sanitize callback and the getters all read from here.
 */
class Settings {

	const OPTION = 'multstlo_settings';
	const GROUP  = 'multstlo_settings_group';

	/**
	 * Cached merged settings.
	 *
	 * @var array|null
	 */
	private static $settings = null;

	/**
	 * Cached field definitions.
	 *
	 * @var array|null
	 */
	private static $fields = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'on_update' ), 10, 2 );
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'reset' ) );
	}

	/**
	 * Registers the option with the Settings API.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Clears the in-memory cache.
	 */
	public static function reset() {
		self::$settings = null;
	}

	/**
	 * After a save: clear the cache and rebuild rewrite rules when store URLs changed.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 */
	public static function on_update( $old_value, $new_value ) {
		self::reset();

		$old_value = is_array( $old_value ) ? $old_value : array();
		$new_value = is_array( $new_value ) ? $new_value : array();
		foreach ( array( 'store_slug', 'single_pages' ) as $key ) {
			$before = isset( $old_value[ $key ] ) ? $old_value[ $key ] : null;
			$after  = isset( $new_value[ $key ] ) ? $new_value[ $key ] : null;
			if ( $before !== $after ) {
				// Soft flush: rebuilt on the next request, after the post type is registered again.
				delete_option( 'rewrite_rules' );
				break;
			}
		}
	}

	/**
	 * Settings tabs.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array(
			'general'  => __( 'General', 'anilsuwal-store-locator' ),
			'map'      => __( 'Map', 'anilsuwal-store-locator' ),
			'search'   => __( 'Search & Results', 'anilsuwal-store-locator' ),
			'pages'    => __( 'Store Pages & SEO', 'anilsuwal-store-locator' ),
			'fields'   => __( 'Store Fields', 'anilsuwal-store-locator' ),
			'privacy'  => __( 'Privacy', 'anilsuwal-store-locator' ),
			'advanced' => __( 'Advanced', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Field definitions.
	 *
	 * Types: checkbox, number, select, radio, text, textarea, color, email, page.
	 * The settings page decides how fields are grouped into rows.
	 *
	 * @return array<string,array>
	 */
	public static function fields() {
		if ( null !== self::$fields ) {
			return self::$fields;
		}

		$tile_options = array();
		foreach ( Tile_Styles::all() as $id => $style ) {
			$tile_options[ $id ] = $style['label'];
		}

		$fields = array(
			// General.
			'distance_unit'          => array(
				'tab'     => 'general',
				'type'    => 'radio',
				'label'   => __( 'Distance unit', 'anilsuwal-store-locator' ),
				'default' => 'km',
				'options' => array(
					'km' => __( 'Kilometres', 'anilsuwal-store-locator' ),
					'mi' => __( 'Miles', 'anilsuwal-store-locator' ),
				),
			),
			'radius_options'         => array(
				'tab'         => 'general',
				'type'        => 'text',
				'label'       => __( 'Radius options', 'anilsuwal-store-locator' ),
				'default'     => '5,10,25,50,100',
				'sanitize'    => array( __CLASS__, 'sanitize_number_list' ),
				'description' => __( 'Comma-separated values shown in the radius dropdown.', 'anilsuwal-store-locator' ),
			),
			'default_radius'         => array(
				'tab'     => 'general',
				'type'    => 'number',
				'label'   => __( 'Default radius', 'anilsuwal-store-locator' ),
				'default' => 25,
				'min'     => 1,
				'max'     => 20000,
				'step'    => 'any',
			),
			'max_results'            => array(
				'tab'     => 'general',
				'type'    => 'number',
				'label'   => __( 'Max results', 'anilsuwal-store-locator' ),
				'default' => 50,
				'min'     => 1,
				'max'     => 1000,
			),
			'countries'              => array(
				'tab'         => 'general',
				'type'        => 'text',
				'label'       => __( 'Restrict search to countries', 'anilsuwal-store-locator' ),
				'default'     => '',
				'sanitize'    => array( __CLASS__, 'sanitize_country_codes' ),
				'description' => __( 'Limits address lookups to these countries. Use two-letter country codes separated by commas, for example: np, in. Leave empty for worldwide.', 'anilsuwal-store-locator' ),
			),
			'directions_provider'    => array(
				'tab'     => 'general',
				'type'    => 'radio',
				'label'   => __( '"Get directions" opens', 'anilsuwal-store-locator' ),
				'default' => 'google',
				'options' => array(
					'google' => __( 'Google Maps', 'anilsuwal-store-locator' ),
					'apple'  => __( 'Apple Maps', 'anilsuwal-store-locator' ),
					'osm'    => __( 'OpenStreetMap', 'anilsuwal-store-locator' ),
					'auto'   => __( 'Detect device (Apple Maps on iOS)', 'anilsuwal-store-locator' ),
				),
			),
			'locator_page'           => array(
				'tab'         => 'general',
				'type'        => 'page',
				'label'       => __( 'Locator page', 'anilsuwal-store-locator' ),
				'default'     => 0,
				'description' => __( 'Used for "back to locator" links on store pages.', 'anilsuwal-store-locator' ),
			),

			// Map.
			'tile_style'             => array(
				'tab'     => 'map',
				'type'    => 'select',
				'label'   => __( 'Map tiles', 'anilsuwal-store-locator' ),
				'default' => 'osm',
				'options' => $tile_options,
			),
			'default_lat'            => array(
				'tab'     => 'map',
				'type'    => 'number',
				'label'   => __( 'Latitude', 'anilsuwal-store-locator' ),
				'default' => 20,
				'min'     => -90,
				'max'     => 90,
				'step'    => 'any',
			),
			'default_lng'            => array(
				'tab'     => 'map',
				'type'    => 'number',
				'label'   => __( 'Longitude', 'anilsuwal-store-locator' ),
				'default' => 0,
				'min'     => -180,
				'max'     => 180,
				'step'    => 'any',
			),
			'default_zoom'           => array(
				'tab'     => 'map',
				'type'    => 'number',
				'label'   => __( 'Default zoom', 'anilsuwal-store-locator' ),
				'default' => 2,
				'min'     => 1,
				'max'     => 19,
			),
			'map_height'             => array(
				'tab'     => 'map',
				'type'    => 'number',
				'label'   => __( 'Map height', 'anilsuwal-store-locator' ),
				'default' => 500,
				'min'     => 200,
				'max'     => 2000,
			),
			'locator_width'          => array(
				'tab'         => 'map',
				'type'        => 'select',
				'label'       => __( 'Locator width', 'anilsuwal-store-locator' ),
				'default'     => 'wide',
				'options'     => array(
					'wide'    => __( 'Wide (the theme\'s wide width)', 'anilsuwal-store-locator' ),
					'full'    => __( 'Full width', 'anilsuwal-store-locator' ),
					'content' => __( 'Content width (same as the text)', 'anilsuwal-store-locator' ),
				),
				'description' => __( 'The list sits beside the map only when the locator is at least 720px wide; narrower, it stacks under the map.', 'anilsuwal-store-locator' ),
			),
			'marker_color'           => array(
				'tab'     => array( 'map', 'customize' ),
				'type'    => 'color',
				'label'   => __( 'Marker color', 'anilsuwal-store-locator' ),
				'default' => '#2271b1',
			),
			'clustering'             => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Cluster nearby markers', 'anilsuwal-store-locator' ),
			),
			'zoom_control'           => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Show zoom controls', 'anilsuwal-store-locator' ),
			),
			'fullscreen'             => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Show fullscreen button', 'anilsuwal-store-locator' ),
			),
			'gesture_handling'       => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Gesture handling (Ctrl + scroll / two fingers to zoom)', 'anilsuwal-store-locator' ),
			),
			'scroll_lock'            => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'Lock scroll-wheel zoom', 'anilsuwal-store-locator' ),
			),
			'lazy_load'              => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Load the map only when it scrolls into view', 'anilsuwal-store-locator' ),
			),
			'fit_bounds'             => array(
				'tab'     => 'map',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Zoom the map to fit the results', 'anilsuwal-store-locator' ),
			),

			// Search & Results.
			'layout'                 => array(
				'tab'     => 'search',
				'type'    => 'select',
				'label'   => __( 'Layout', 'anilsuwal-store-locator' ),
				'default' => 'list_left',
				'options' => self::layouts(),
			),
			'show_geolocation'       => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( '"Use my location" button', 'anilsuwal-store-locator' ),
			),
			'show_category_filter'   => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Category dropdown', 'anilsuwal-store-locator' ),
			),
			'show_keyword_search'    => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Store-name search', 'anilsuwal-store-locator' ),
			),
			'show_radius'            => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Radius dropdown', 'anilsuwal-store-locator' ),
			),
			'show_sort'              => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( '"Sort by" dropdown', 'anilsuwal-store-locator' ),
			),
			'default_sort'           => array(
				'tab'     => 'search',
				'type'    => 'select',
				'label'   => __( 'Default sort', 'anilsuwal-store-locator' ),
				'default' => 'distance',
				'options' => array(
					'distance' => __( 'Distance', 'anilsuwal-store-locator' ),
					'name'     => __( 'Name', 'anilsuwal-store-locator' ),
				),
			),
			'results_per_page'       => array(
				'tab'     => 'search',
				'type'    => 'number',
				'label'   => __( 'Results per load', 'anilsuwal-store-locator' ),
				'default' => 10,
				'min'     => 1,
				'max'     => 100,
			),
			'nearest_fallback'       => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Show the nearest store instead', 'anilsuwal-store-locator' ),
			),
			'show_address'           => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Address', 'anilsuwal-store-locator' ),
			),
			'show_distance'          => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Distance', 'anilsuwal-store-locator' ),
			),
			'show_phone'             => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Phone', 'anilsuwal-store-locator' ),
			),
			'show_email'             => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'Email', 'anilsuwal-store-locator' ),
			),
			'show_hours_today'       => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Today\'s hours', 'anilsuwal-store-locator' ),
			),
			'show_directions'        => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Directions link', 'anilsuwal-store-locator' ),
			),
			'show_whatsapp'          => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'WhatsApp', 'anilsuwal-store-locator' ),
			),
			'show_website'           => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Website', 'anilsuwal-store-locator' ),
			),
			'show_status_badge'      => array(
				'tab'     => 'search',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Store status badge', 'anilsuwal-store-locator' ),
			),
			'initial_load'           => array(
				'tab'     => 'search',
				'type'    => 'select',
				'label'   => __( 'Before the first search', 'anilsuwal-store-locator' ),
				'default' => 'all',
				'options' => array(
					'all'  => __( 'Show stores straight away', 'anilsuwal-store-locator' ),
					'none' => __( 'Show an empty map until the visitor searches', 'anilsuwal-store-locator' ),
				),
			),

			// Store Pages & SEO.
			'single_pages'           => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Give each store its own page', 'anilsuwal-store-locator' ),
			),
			'store_slug'             => array(
				'tab'      => 'pages',
				'type'     => 'text',
				'label'    => __( 'URL base', 'anilsuwal-store-locator' ),
				'default'  => 'stores',
				'sanitize' => array( __CLASS__, 'sanitize_slug' ),
			),
			'single_show_map'        => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Map', 'anilsuwal-store-locator' ),
			),
			'single_show_contact'    => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Contact details', 'anilsuwal-store-locator' ),
			),
			'single_show_hours'      => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Opening hours', 'anilsuwal-store-locator' ),
			),
			'single_show_directions' => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Directions button', 'anilsuwal-store-locator' ),
			),
			'schema'                 => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Output LocalBusiness JSON-LD', 'anilsuwal-store-locator' ),
			),
			'sitemap'                => array(
				'tab'     => 'pages',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Include stores in sitemaps (WordPress, Yoast, Rank Math)', 'anilsuwal-store-locator' ),
			),

			// Privacy.
			'require_consent'        => array(
				'tab'     => 'privacy',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'Load the map only after the visitor clicks "Show map"', 'anilsuwal-store-locator' ),
			),
			'consent_text'           => array(
				'tab'     => 'privacy',
				'type'    => 'textarea',
				'label'   => __( 'Consent message', 'anilsuwal-store-locator' ),
				'default' => __( 'This map loads tiles from OpenStreetMap, which receives your IP address.', 'anilsuwal-store-locator' ),
			),
			'consent_button'         => array(
				'tab'     => 'privacy',
				'type'    => 'text',
				'label'   => __( 'Consent button text', 'anilsuwal-store-locator' ),
				'default' => __( 'Show map', 'anilsuwal-store-locator' ),
			),

			// Advanced.
			'geocoder_email'         => array(
				'tab'         => 'advanced',
				'type'        => 'email',
				'label'       => __( 'Geocoding contact email', 'anilsuwal-store-locator' ),
				'default'     => '',
				'description' => __( 'Nominatim asks for a contact for heavy use. Requests are limited to 1 per second.', 'anilsuwal-store-locator' ),
			),
			'cache_hours'            => array(
				'tab'     => 'advanced',
				'type'    => 'number',
				'label'   => __( 'Cache search results', 'anilsuwal-store-locator' ),
				'default' => 12,
				'min'     => 0,
				'max'     => 720,
			),
			'conditional_assets'     => array(
				'tab'     => 'advanced',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Load CSS and JS only on pages with the locator', 'anilsuwal-store-locator' ),
			),
			'delete_data'            => array(
				'tab'     => 'advanced',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'Delete all stores and settings when the plugin is deleted', 'anilsuwal-store-locator' ),
			),
		);

		// Customization (its own admin page).
		$fields = array_merge(
			$fields,
			array(
				'primary_color'      => array(
					'tab'         => 'customize',
					'type'        => 'color',
					'label'       => __( 'Primary', 'anilsuwal-store-locator' ),
					'default'     => '#2271b1',
					'description' => __( 'Links, distances, the active result and focus outlines.', 'anilsuwal-store-locator' ),
				),
				'button_color'       => array(
					'tab'     => 'customize',
					'type'    => 'color',
					'label'   => __( 'Buttons', 'anilsuwal-store-locator' ),
					'default' => '#2271b1',
				),
				'button_text_color'  => array(
					'tab'     => 'customize',
					'type'    => 'color',
					'label'   => __( 'Button text', 'anilsuwal-store-locator' ),
					'default' => '#ffffff',
				),
				'text_color'         => array(
					'tab'     => 'customize',
					'type'    => 'color',
					'label'   => __( 'Text', 'anilsuwal-store-locator' ),
					'default' => '#1d2327',
				),
				'inherit_text_color' => array(
					'tab'     => 'customize',
					'type'    => 'checkbox',
					'default' => true,
					'text'    => __( 'Use the theme\'s text color', 'anilsuwal-store-locator' ),
				),
				'card_color'         => array(
					'tab'     => 'customize',
					'type'    => 'color',
					'label'   => __( 'Result cards', 'anilsuwal-store-locator' ),
					'default' => '#ffffff',
				),
				'card_color_auto'    => array(
					'tab'     => 'customize',
					'type'    => 'checkbox',
					'default' => true,
					'text'    => __( 'Transparent (theme background)', 'anilsuwal-store-locator' ),
				),
				'border_color'       => array(
					'tab'     => 'customize',
					'type'    => 'color',
					'label'   => __( 'Borders', 'anilsuwal-store-locator' ),
					'default' => '#dcdcde',
				),
				'border_color_auto'  => array(
					'tab'     => 'customize',
					'type'    => 'checkbox',
					'default' => true,
					'text'    => __( 'Automatic (works on light and dark themes)', 'anilsuwal-store-locator' ),
				),
				'font_family'        => array(
					'tab'     => 'customize',
					'type'    => 'select',
					'label'   => __( 'Font', 'anilsuwal-store-locator' ),
					'default' => 'inherit',
					'options' => array(
						'inherit' => __( 'Theme font', 'anilsuwal-store-locator' ),
						'system'  => __( 'System sans-serif', 'anilsuwal-store-locator' ),
						'serif'   => __( 'System serif', 'anilsuwal-store-locator' ),
					),
				),
				'font_size'          => array(
					'tab'     => 'customize',
					'type'    => 'select',
					'label'   => __( 'Text size', 'anilsuwal-store-locator' ),
					'default' => 'medium',
					'options' => array(
						'small'  => __( 'Small', 'anilsuwal-store-locator' ),
						'medium' => __( 'Medium', 'anilsuwal-store-locator' ),
						'large'  => __( 'Large', 'anilsuwal-store-locator' ),
					),
				),
				'title_weight'       => array(
					'tab'     => 'customize',
					'type'    => 'select',
					'label'   => __( 'Store names', 'anilsuwal-store-locator' ),
					'default' => '700',
					'options' => array(
						'400' => __( 'Regular', 'anilsuwal-store-locator' ),
						'600' => __( 'Semibold', 'anilsuwal-store-locator' ),
						'700' => __( 'Bold', 'anilsuwal-store-locator' ),
					),
				),
				'radius'             => array(
					'tab'     => 'customize',
					'type'    => 'number',
					'label'   => __( 'Corner radius', 'anilsuwal-store-locator' ),
					'default' => 6,
					'min'     => 0,
					'max'     => 24,
				),
				'card_style'         => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Result cards', 'anilsuwal-store-locator' ),
					'default' => 'bordered',
					'options' => array(
						'bordered' => __( 'Bordered', 'anilsuwal-store-locator' ),
						'shadow'   => __( 'Shadow', 'anilsuwal-store-locator' ),
						'flat'     => __( 'Flat list', 'anilsuwal-store-locator' ),
					),
				),
				'density'            => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Spacing', 'anilsuwal-store-locator' ),
					'default' => 'comfortable',
					'options' => array(
						'comfortable' => __( 'Comfortable', 'anilsuwal-store-locator' ),
						'compact'     => __( 'Compact', 'anilsuwal-store-locator' ),
					),
				),
				'button_style'       => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Buttons', 'anilsuwal-store-locator' ),
					'default' => 'filled',
					'options' => array(
						'filled'  => __( 'Filled', 'anilsuwal-store-locator' ),
						'outline' => __( 'Outline', 'anilsuwal-store-locator' ),
					),
				),
				'action_style'       => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Result links', 'anilsuwal-store-locator' ),
					'default' => 'links',
					'options' => array(
						'links' => __( 'Underlined links', 'anilsuwal-store-locator' ),
						'pills' => __( 'Pill buttons', 'anilsuwal-store-locator' ),
					),
				),
				'marker_style'       => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Marker shape', 'anilsuwal-store-locator' ),
					'default' => 'pin',
					'options' => array(
						'pin'    => __( 'Pin', 'anilsuwal-store-locator' ),
						'circle' => __( 'Circle', 'anilsuwal-store-locator' ),
						'dot'    => __( 'Dot', 'anilsuwal-store-locator' ),
					),
				),
				'marker_size'        => array(
					'tab'     => 'customize',
					'type'    => 'radio',
					'label'   => __( 'Marker size', 'anilsuwal-store-locator' ),
					'default' => 'medium',
					'options' => array(
						'small'  => __( 'Small', 'anilsuwal-store-locator' ),
						'medium' => __( 'Medium', 'anilsuwal-store-locator' ),
						'large'  => __( 'Large', 'anilsuwal-store-locator' ),
					),
				),
				'cluster_color'      => array(
					'tab'     => 'customize',
					'type'    => 'checkbox',
					'default' => false,
					'text'    => __( 'Color clusters with the primary color', 'anilsuwal-store-locator' ),
				),
			)
		);

		// Store fields: up to three text fields, each with list and popup visibility.
		for ( $i = 1; $i <= 3; $i++ ) {
			$fields[ 'custom_field_' . $i ]            = array(
				'tab'     => 'fields',
				'type'    => 'text',
				/* translators: %d: field number. */
				'label'   => sprintf( __( 'Field %d label', 'anilsuwal-store-locator' ), $i ),
				'default' => '',
			);
			$fields[ 'custom_field_' . $i . '_list' ]  = array(
				'tab'     => 'fields',
				'type'    => 'checkbox',
				'default' => true,
				'text'    => __( 'Show in list', 'anilsuwal-store-locator' ),
			);
			$fields[ 'custom_field_' . $i . '_popup' ] = array(
				'tab'     => 'fields',
				'type'    => 'checkbox',
				'default' => false,
				'text'    => __( 'Show in popup', 'anilsuwal-store-locator' ),
			);
		}

		/**
		 * Filters the settings field definitions.
		 *
		 * @param array $fields Field definitions keyed by setting name.
		 */
		self::$fields = apply_filters( 'multstlo_settings_fields', $fields );

		return self::$fields;
	}

	/**
	 * Available layouts.
	 *
	 * @return array<string,string>
	 */
	public static function layouts() {
		return array(
			'list_left'  => __( 'List left of map', 'anilsuwal-store-locator' ),
			'list_below' => __( 'List below map', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array();
		foreach ( self::fields() as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}
		return $defaults;
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$settings ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();

			/**
			 * Filters the plugin settings.
			 *
			 * @param array $settings Settings merged with defaults.
			 */
			self::$settings = apply_filters( 'multstlo_settings', array_merge( self::defaults(), $saved ) );
		}
		return self::$settings;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Scroll behaviour for the map: gesture, lock or zoom.
	 *
	 * @return string
	 */
	public static function scroll_behavior() {
		if ( self::get( 'gesture_handling' ) ) {
			return 'gesture';
		}
		return self::get( 'scroll_lock' ) ? 'lock' : 'zoom';
	}

	/**
	 * Radius dropdown values.
	 *
	 * @return float[]
	 */
	public static function radius_options() {
		$values = array_filter( array_map( 'floatval', explode( ',', (string) self::get( 'radius_options' ) ) ) );
		if ( empty( $values ) ) {
			$values = array( 5, 10, 25, 50, 100 );
		}
		$values = array_values( array_unique( $values ) );
		sort( $values );
		return $values;
	}

	/**
	 * Allowed geocoding countries.
	 *
	 * @return string[]
	 */
	public static function countries() {
		$value = (string) self::get( 'countries' );
		return '' === $value ? array() : explode( ',', $value );
	}

	/**
	 * Active custom fields.
	 *
	 * @return array<int,array{label:string,list:bool,popup:bool}> Keyed by field number.
	 */
	public static function custom_fields() {
		$fields = array();
		for ( $i = 1; $i <= 3; $i++ ) {
			$label = trim( (string) self::get( 'custom_field_' . $i ) );
			if ( '' !== $label ) {
				$fields[ $i ] = array(
					'label' => $label,
					'list'  => (bool) self::get( 'custom_field_' . $i . '_list' ),
					'popup' => (bool) self::get( 'custom_field_' . $i . '_popup' ),
				);
			}
		}
		return $fields;
	}

	/**
	 * Store page base, for example "stores".
	 *
	 * @return string
	 */
	public static function store_slug() {
		$slug = (string) self::get( 'store_slug' );
		return '' !== $slug ? $slug : 'stores';
	}

	/**
	 * Map height as a CSS length.
	 *
	 * @return string
	 */
	public static function map_height_css() {
		return max( 200, (int) self::get( 'map_height' ) ) . 'px';
	}

	/**
	 * Sanitize callback for the option.
	 *
	 * Only the fields of the submitted tab are updated. Values from other tabs are kept.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$fields  = self::fields();
		$stored  = get_option( self::OPTION, array() );
		$stored  = is_array( $stored ) ? $stored : array();
		$output  = array_intersect_key( array_merge( self::defaults(), $stored ), $fields );
		$tab     = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$is_form = '' !== $tab;

		foreach ( $fields as $key => $field ) {
			if ( $is_form && ! in_array( $tab, (array) $field['tab'], true ) ) {
				continue;
			}

			if ( 'checkbox' === $field['type'] ) {
				if ( $is_form ) {
					$output[ $key ] = ! empty( $input[ $key ] );
				} elseif ( array_key_exists( $key, $input ) ) {
					$output[ $key ] = (bool) $input[ $key ];
				}
				continue;
			}

			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}

			$output[ $key ] = self::sanitize_field( $input[ $key ], $field );
		}

		return $output;
	}

	/**
	 * Sanitizes one value by field type.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Field definition.
	 * @return mixed
	 */
	private static function sanitize_field( $value, array $field ) {
		if ( is_array( $value ) ) {
			return $field['default'];
		}

		if ( isset( $field['sanitize'] ) && is_callable( $field['sanitize'] ) ) {
			$clean = call_user_func( $field['sanitize'], $value );
			return ( null === $clean || '' === $clean ) && '' !== $field['default'] ? $field['default'] : $clean;
		}

		switch ( $field['type'] ) {
			case 'number':
				if ( ! is_numeric( $value ) ) {
					return $field['default'];
				}
				$number = ( isset( $field['step'] ) && 'any' === $field['step'] ) ? (float) $value : (int) round( (float) $value );
				if ( isset( $field['min'] ) ) {
					$number = max( $field['min'], $number );
				}
				if ( isset( $field['max'] ) ) {
					$number = min( $field['max'], $number );
				}
				return $number;

			case 'select':
			case 'radio':
				$value = sanitize_key( $value );
				return array_key_exists( $value, $field['options'] ) ? $value : $field['default'];

			case 'page':
				$page_id = absint( $value );
				return ( $page_id && 'page' === get_post_type( $page_id ) ) ? $page_id : 0;

			case 'color':
				$color = sanitize_hex_color( $value );
				return $color ? $color : $field['default'];

			case 'email':
				return sanitize_email( $value );

			case 'textarea':
				return sanitize_textarea_field( $value );

			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Sanitizes a CSS length such as 500px, 70vh or 100%.
	 *
	 * @param string $value Raw value.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_css_length( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( is_numeric( $value ) ) {
			$value .= 'px';
		}
		return preg_match( '/^\d{1,4}(\.\d{1,2})?(px|vh|vw|em|rem|%)$/', $value ) ? $value : '';
	}

	/**
	 * Sanitizes a comma-separated list of positive numbers.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_number_list( $value ) {
		$numbers = array();
		foreach ( explode( ',', (string) $value ) as $part ) {
			$part = trim( $part );
			if ( is_numeric( $part ) && (float) $part > 0 && (float) $part <= 20000 ) {
				$numbers[] = 0.0 === fmod( (float) $part, 1 ) ? (string) (int) $part : (string) (float) $part;
			}
		}
		$numbers = array_unique( $numbers );
		sort( $numbers, SORT_NUMERIC );
		return implode( ',', $numbers );
	}

	/**
	 * Sanitizes a comma-separated list of ISO 3166-1 alpha-2 codes.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_country_codes( $value ) {
		$codes = array();
		foreach ( explode( ',', strtolower( (string) $value ) ) as $code ) {
			$code = trim( $code );
			if ( preg_match( '/^[a-z]{2}$/', $code ) ) {
				$codes[] = $code;
			}
		}
		return implode( ',', array_unique( $codes ) );
	}

	/**
	 * Sanitizes the store URL base.
	 *
	 * @param string $value Raw value.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_slug( $value ) {
		return sanitize_title( trim( (string) $value, " /\t\n\r\0\x0B" ) );
	}
}
