<?php
/**
 * Frontend assets and the locator shortcode.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers assets, renders the locator and loads assets only where needed.
 */
class Frontend {

	const SHORTCODE = 'anilsuwal_store_locator';

	/**
	 * Instance counter for unique element IDs.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ), 20 );
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	/**
	 * Registers the [anilsuwal_store_locator] shortcode.
	 */
	public static function register_shortcodes() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Registers styles and scripts. Nothing is enqueued here.
	 */
	public static function register_assets() {
		$vendor = MULTSTLO_URL . 'assets/vendor/';

		wp_register_style( 'multstlo-leaflet', $vendor . 'leaflet/leaflet.css', array(), '1.9.4' );
		wp_register_script( 'multstlo-leaflet', $vendor . 'leaflet/leaflet.js', array(), '1.9.4', true );

		wp_register_style( 'multstlo-markercluster', $vendor . 'leaflet-markercluster/MarkerCluster.css', array( 'multstlo-leaflet' ), '1.5.3' );
		wp_register_style( 'multstlo-markercluster-default', $vendor . 'leaflet-markercluster/MarkerCluster.Default.css', array( 'multstlo-markercluster' ), '1.5.3' );
		wp_register_script( 'multstlo-markercluster', $vendor . 'leaflet-markercluster/leaflet.markercluster.js', array( 'multstlo-leaflet' ), '1.5.3', true );

		wp_register_style( 'multstlo-frontend', MULTSTLO_URL . 'assets/css/frontend.css', array( 'multstlo-leaflet', 'multstlo-markercluster-default' ), MULTSTLO_VERSION );
		wp_register_script( 'multstlo-markers', MULTSTLO_URL . 'assets/js/markers.js', array(), MULTSTLO_VERSION, true );
		wp_register_script( 'multstlo-frontend', MULTSTLO_URL . 'assets/js/frontend.js', array( 'multstlo-leaflet', 'multstlo-markercluster', 'multstlo-markers' ), MULTSTLO_VERSION, true );

		wp_add_inline_script( 'multstlo-frontend', 'window.multstloData = ' . wp_json_encode( self::script_data() ) . ';', 'before' );
	}

	/**
	 * Global data for frontend.js.
	 *
	 * @return array
	 */
	public static function script_data() {
		$settings = Settings::all();

		$data = array(
			'restUrl'        => esc_url_raw( rest_url( Rest_Api::NAMESPACE_V1 . '/' ) ),
			'tiles'          => Tile_Styles::current(),
			'unit'           => $settings['distance_unit'],
			'markerColor'    => $settings['marker_color'],
			'markerStyle'    => $settings['marker_style'],
			'markerSize'     => $settings['marker_size'],
			'clustering'     => (bool) $settings['clustering'],
			'zoomControl'    => (bool) $settings['zoom_control'],
			'scrollBehavior' => Settings::scroll_behavior(),
			'fullscreen'     => (bool) $settings['fullscreen'],
			'lazyLoad'       => (bool) $settings['lazy_load'],
			'fitBounds'      => (bool) $settings['fit_bounds'],
			'initialLoad'    => $settings['initial_load'],
			'linkPages'      => (bool) $settings['single_pages'],
			'directions'     => $settings['directions_provider'],
			'timezone'       => self::timezone(),
			'show'           => array(
				'address'    => (bool) $settings['show_address'],
				'distance'   => (bool) $settings['show_distance'],
				'phone'      => (bool) $settings['show_phone'],
				'email'      => (bool) $settings['show_email'],
				'hoursToday' => (bool) $settings['show_hours_today'],
				'directions' => (bool) $settings['show_directions'],
				'whatsapp'   => (bool) $settings['show_whatsapp'],
				'website'    => (bool) $settings['show_website'],
				'status'     => (bool) $settings['show_status_badge'],
			),
			'consent'        => array(
				'required' => (bool) $settings['require_consent'],
				'text'     => $settings['consent_text'],
				'button'   => $settings['consent_button'],
			),
			'i18n'           => array(
				'km'               => __( 'km', 'anilsuwal-store-locator' ),
				'mi'               => __( 'mi', 'anilsuwal-store-locator' ),
				/* translators: %d: number of stores. */
				'found'            => __( 'Stores found: %d', 'anilsuwal-store-locator' ),
				'none'             => __( 'No stores found. Try a larger radius or a different location.', 'anilsuwal-store-locator' ),
				/* translators: 1: radius, 2: unit. */
				'fallback'         => __( 'No stores within %1$s %2$s. Here is the nearest store.', 'anilsuwal-store-locator' ),
				'searching'        => __( 'Searching…', 'anilsuwal-store-locator' ),
				'error'            => __( 'Something went wrong. Please try again.', 'anilsuwal-store-locator' ),
				'enterLocation'    => __( 'Enter a location, or use your current location.', 'anilsuwal-store-locator' ),
				'locating'         => __( 'Finding your location…', 'anilsuwal-store-locator' ),
				'locateFailed'     => __( 'We could not get your location. Check your browser\'s location permission, or type an address instead.', 'anilsuwal-store-locator' ),
				'locateNeedsMap'   => __( 'Load the map first to use your location.', 'anilsuwal-store-locator' ),
				'yourLocation'     => __( 'Your location', 'anilsuwal-store-locator' ),
				'searchLocation'   => __( 'Search location', 'anilsuwal-store-locator' ),
				'directions'       => __( 'Directions', 'anilsuwal-store-locator' ),
				'call'             => __( 'Call', 'anilsuwal-store-locator' ),
				'email'            => __( 'Email', 'anilsuwal-store-locator' ),
				'whatsapp'         => __( 'WhatsApp', 'anilsuwal-store-locator' ),
				'website'          => __( 'Website', 'anilsuwal-store-locator' ),
				'details'          => __( 'Store details', 'anilsuwal-store-locator' ),
				'showOnMap'        => __( 'Show on map', 'anilsuwal-store-locator' ),
				/* translators: %s: store name. */
				'showStoreOnMap'   => __( 'Show %s on the map', 'anilsuwal-store-locator' ),
				/* translators: %s: distance with unit, for example "3.2 km". */
				'away'             => __( '%s away', 'anilsuwal-store-locator' ),
				'opensNewTab'      => __( '(opens in a new tab)', 'anilsuwal-store-locator' ),
				'fullscreen'       => __( 'View fullscreen', 'anilsuwal-store-locator' ),
				'exitFullscreen'   => __( 'Exit fullscreen', 'anilsuwal-store-locator' ),
				'gestureScroll'    => __( 'Use Ctrl + scroll to zoom the map', 'anilsuwal-store-locator' ),
				'gestureScrollMac' => __( 'Use ⌘ + scroll to zoom the map', 'anilsuwal-store-locator' ),
				'gestureTouch'     => __( 'Use two fingers to move the map', 'anilsuwal-store-locator' ),
				'scrollLock'       => __( 'Click the map to zoom with the scroll wheel', 'anilsuwal-store-locator' ),
				'loadingMap'       => __( 'Loading map…', 'anilsuwal-store-locator' ),
				/* translators: %s: today's opening hours, for example "9:00 am – 5:30 pm". */
				'today'            => __( 'Today: %s', 'anilsuwal-store-locator' ),
				'closedToday'      => __( 'Closed today', 'anilsuwal-store-locator' ),
				/* translators: 1: today's opening hours, 2: holiday name, for example "Christmas Eve". */
				'todayHoliday'     => __( 'Today: %1$s (%2$s)', 'anilsuwal-store-locator' ),
				/* translators: %s: holiday name, for example "Christmas Day". */
				'closedHoliday'    => __( 'Closed today (%s)', 'anilsuwal-store-locator' ),
				'mapLabel'         => __( 'Store map', 'anilsuwal-store-locator' ),
			),
		);

		/**
		 * Filters the global data passed to the frontend script.
		 *
		 * @param array $data Script data.
		 */
		return apply_filters( 'multstlo_frontend_data', $data );
	}

	/**
	 * Site timezone for "Today's hours": an IANA name when the site uses one,
	 * plus the current UTC offset in minutes as a fallback.
	 *
	 * @return array{name:string,offset:int}
	 */
	private static function timezone() {
		$name = (string) get_option( 'timezone_string' );
		return array(
			'name'   => $name,
			'offset' => (int) round( (float) get_option( 'gmt_offset', 0 ) * 60 ),
		);
	}

	/**
	 * Enqueues assets in the head when the current post contains the locator.
	 * Rendering enqueues them as well, so widgets and builders still work.
	 */
	public static function maybe_enqueue() {
		if ( ! Settings::get( 'conditional_assets' ) ) {
			self::enqueue();
			return;
		}

		if ( is_singular( Post_Types::POST_TYPE ) ) {
			self::enqueue();
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_post();
		if ( ! $post ) {
			return;
		}

		if (
			has_shortcode( $post->post_content, self::SHORTCODE )
			|| has_block( Block::NAME, $post )
		) {
			self::enqueue();
		}
	}

	/**
	 * Enqueues the locator assets.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'multstlo-frontend' );
		wp_enqueue_script( 'multstlo-frontend' );
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		return self::render( is_array( $atts ) ? $atts : array() );
	}

	/**
	 * Renders a locator.
	 *
	 * @param array $atts     category, radius, layout, height, zoom, store.
	 * @param bool  $in_block Rendered by the block, which handles its own alignment.
	 * @return string
	 */
	public static function render( array $atts, $in_block = false ) {
		$settings = Settings::all();

		$atts = shortcode_atts(
			array(
				'category' => '',
				'radius'   => '',
				'layout'   => '',
				'height'   => '',
				'zoom'     => '',
				'store'    => '',
			),
			$atts,
			self::SHORTCODE
		);

		$height = Settings::sanitize_css_length( $atts['height'] );
		$height = '' !== $height ? $height : Settings::map_height_css();

		if ( '' !== $atts['store'] ) {
			return self::render_store_map( absint( $atts['store'] ), $height, $atts['zoom'] );
		}

		$layouts  = Settings::layouts();
		$layout   = str_replace( '-', '_', sanitize_key( $atts['layout'] ) );
		$layout   = isset( $layouts[ $layout ] ) ? $layout : $settings['layout'];
		$zoom     = is_numeric( $atts['zoom'] ) ? min( 19, max( 1, (int) $atts['zoom'] ) ) : (int) $settings['default_zoom'];
		$radii    = Settings::radius_options();
		$radius   = is_numeric( $atts['radius'] ) && (float) $atts['radius'] > 0 ? (float) $atts['radius'] : (float) $settings['default_radius'];
		$category = sanitize_title( $atts['category'] );

		if ( ! in_array( $radius, $radii, true ) ) {
			$radii[] = $radius;
			sort( $radii );
		}

		if ( '' !== $category && ! term_exists( $category, Post_Types::CATEGORY ) ) {
			$category = '';
		}

		++self::$instance;
		$id = 'multstlo-locator-' . self::$instance;

		$config = array(
			'center'   => array( (float) $settings['default_lat'], (float) $settings['default_lng'] ),
			'zoom'     => $zoom,
			'radius'   => $radius,
			'category' => $category,
			'perPage'  => (int) $settings['results_per_page'],
			'sort'     => $settings['default_sort'],
			'lang'     => Multilingual::current_language(),
		);

		/**
		 * Filters the per-locator config passed to the frontend script.
		 *
		 * @param array $config Config.
		 * @param array $atts   Shortcode attributes.
		 */
		$config = apply_filters( 'multstlo_locator_config', $config, $atts );

		$style = self::style_vars() . '--multstlo-map-height:' . $height . ';';

		self::enqueue();

		$categories = '';
		if ( '' === $category && $settings['show_category_filter'] ) {
			// Hide the dropdown when there are no categories at all.
			$categories = wp_dropdown_categories(
				array(
					'taxonomy'          => Post_Types::CATEGORY,
					'name'              => 'category',
					'id'                => $id . '-category',
					'class'             => 'multstlo-select',
					'show_option_all'   => __( 'All categories', 'anilsuwal-store-locator' ),
					'hierarchical'      => true,
					'hide_empty'        => true,
					'value_field'       => 'slug',
					'echo'              => false,
					'orderby'           => 'name',
					'hide_if_empty'     => true,
					'option_none_value' => '',
				)
			);
		}

		$width_classes = array(
			'wide' => 'alignwide',
			'full' => 'alignfull',
		);
		$width_class   = ( ! $in_block && isset( $width_classes[ $settings['locator_width'] ] ) ) ? $width_classes[ $settings['locator_width'] ] : '';

		$html = multstlo_get_template_html(
			'locator.php',
			array(
				'id'         => $id,
				'width'      => trim( $width_class . ' ' . Appearance::classes() ),
				'layout'     => $layout,
				'style'      => $style,
				'config'     => $config,
				'radii'      => $radii,
				'radius'     => $radius,
				'unit'       => 'mi' === $settings['distance_unit'] ? __( 'mi', 'anilsuwal-store-locator' ) : __( 'km', 'anilsuwal-store-locator' ),
				'categories' => $categories,
				'settings'   => $settings,
			)
		);

		/**
		 * Filters the locator HTML.
		 *
		 * @param string $html HTML.
		 * @param array  $atts Shortcode attributes.
		 */
		return apply_filters( 'multstlo_locator_html', $html, $atts );
	}

	/**
	 * Inline CSS custom properties from the Customization settings.
	 *
	 * @return string
	 */
	public static function style_vars() {
		return Appearance::style_attribute();
	}

	/**
	 * Map of a single store, for [anilsuwal_store_locator store="123"].
	 *
	 * @param int    $store_id Store ID.
	 * @param string $height   CSS height.
	 * @param string $zoom     Zoom attribute.
	 * @return string
	 */
	private static function render_store_map( $store_id, $height, $zoom ) {
		$store = Store::get( $store_id );
		if ( ! $store || null === $store['lat'] || null === $store['lng'] || 'publish' !== get_post_status( $store_id ) || post_password_required( $store_id ) ) {
			return '';
		}

		self::enqueue();

		$data = array(
			'lat'     => $store['lat'],
			'lng'     => $store['lng'],
			'name'    => $store['name'],
			'address' => $store['address'],
			'zoom'    => is_numeric( $zoom ) ? min( 19, max( 1, (int) $zoom ) ) : 15,
		);

		return sprintf(
			'<div class="multstlo-single multstlo-store-embed %5$s" style="%1$s"><div class="multstlo-single-map" style="block-size:%2$s" role="region" aria-label="%3$s" data-multstlo-single="%4$s"></div></div>',
			esc_attr( self::style_vars() ),
			esc_attr( $height ),
			/* translators: %s: store name. */
			esc_attr( sprintf( __( 'Map of %s', 'anilsuwal-store-locator' ), $store['name'] ) ),
			esc_attr( wp_json_encode( $data ) ),
			esc_attr( Appearance::classes() )
		);
	}
}
