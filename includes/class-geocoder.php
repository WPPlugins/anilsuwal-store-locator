<?php
/**
 * Nominatim geocoder.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns addresses into coordinates with OpenStreetMap Nominatim.
 *
 * Follows the Nominatim usage policy: results are cached on the server, requests
 * are spaced at least one second apart, and every request sends a User-Agent
 * that identifies the site.
 *
 * @link https://operations.osmfoundation.org/policies/nominatim/
 */
class Geocoder {

	const ENDPOINT       = 'https://nominatim.openstreetmap.org/search';
	const CACHE_TTL      = MONTH_IN_SECONDS;
	const MISS_TTL       = DAY_IN_SECONDS;
	const LOCK_KEY       = 'multstlo_nominatim_last';
	const VISITOR_LIMIT  = 20;
	const VISITOR_WINDOW = 600;

	/**
	 * Geocodes a free-text query, such as an address or ZIP code typed by a visitor.
	 *
	 * @param string $query      Query.
	 * @param bool   $rate_limit Apply the per-visitor limit on uncached lookups.
	 * @return array|WP_Error Array with lat, lng and label.
	 */
	public static function geocode( $query, $rate_limit = false ) {
		$query = trim( wp_strip_all_tags( (string) $query ) );
		if ( '' === $query ) {
			return new WP_Error( 'multstlo_empty_query', __( 'Enter a location to search.', 'anilsuwal-store-locator' ), array( 'status' => 400 ) );
		}

		$coordinates = self::parse_coordinates( $query );
		if ( $coordinates ) {
			return $coordinates;
		}

		return self::request(
			array( 'q' => mb_substr( $query, 0, 200 ) ),
			$rate_limit
		);
	}

	/**
	 * Geocodes a store address from its parts. Falls back to a free-text search.
	 *
	 * @param array $parts street, city, state, zip, country.
	 * @return array|WP_Error
	 */
	public static function geocode_address( array $parts ) {
		$parts = array_map(
			static function ( $value ) {
				return trim( sanitize_text_field( (string) $value ) );
			},
			wp_parse_args(
				$parts,
				array(
					'street'  => '',
					'city'    => '',
					'state'   => '',
					'zip'     => '',
					'country' => '',
				)
			)
		);

		if ( '' === implode( '', $parts ) ) {
			return new WP_Error( 'multstlo_empty_address', __( 'Fill in the address first.', 'anilsuwal-store-locator' ), array( 'status' => 400 ) );
		}

		$structured = array_filter(
			array(
				'street'     => $parts['street'],
				'city'       => $parts['city'],
				'state'      => $parts['state'],
				'postalcode' => $parts['zip'],
				'country'    => $parts['country'],
			)
		);

		$result = self::request( $structured, false, false );
		if ( ! is_wp_error( $result ) || 'multstlo_not_found' !== $result->get_error_code() ) {
			return $result;
		}

		return self::request( array( 'q' => Store::format_address( $parts ) ), false, false );
	}

	/**
	 * Accepts "lat, lng" input without calling the API.
	 *
	 * @param string $query Query.
	 * @return array|null
	 */
	private static function parse_coordinates( $query ) {
		if ( ! preg_match( '/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $query, $m ) ) {
			return null;
		}
		$lat = (float) $m[1];
		$lng = (float) $m[2];
		if ( abs( $lat ) > 90 || abs( $lng ) > 180 ) {
			return null;
		}
		return array(
			'lat'   => $lat,
			'lng'   => $lng,
			'label' => $query,
		);
	}

	/**
	 * Calls Nominatim with caching, spacing and an identifying User-Agent.
	 *
	 * @param array $params            Search parameters.
	 * @param bool  $rate_limit        Apply the per-visitor limit.
	 * @param bool  $restrict_countries Apply the country restriction setting.
	 * @return array|WP_Error
	 */
	private static function request( array $params, $rate_limit, $restrict_countries = true ) {
		$countries = $restrict_countries ? Settings::countries() : array();
		$language  = str_replace( '_', '-', determine_locale() );
		$cache_key = 'multstlo_geo_' . md5( wp_json_encode( array( $params, $countries, $language ) ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return empty( $cached['miss'] ) ? $cached : self::not_found();
		}

		if ( $rate_limit && ! self::visitor_allowed() ) {
			return new WP_Error( 'multstlo_rate_limited', __( 'Too many searches. Please wait a few minutes and try again.', 'anilsuwal-store-locator' ), array( 'status' => 429 ) );
		}

		$query = array_merge(
			$params,
			array(
				'format' => 'jsonv2',
				'limit'  => 1,
			)
		);

		if ( $countries ) {
			$query['countrycodes'] = implode( ',', $countries );
		}

		$email = (string) Settings::get( 'geocoder_email' );
		if ( is_email( $email ) ) {
			$query['email'] = $email;
		}

		/**
		 * Filters the Nominatim query parameters.
		 *
		 * @param array $query Query parameters.
		 */
		$query = apply_filters( 'multstlo_geocode_query', $query );

		self::wait_for_slot();

		$response = wp_safe_remote_get(
			add_query_arg( array_map( 'rawurlencode', $query ), self::ENDPOINT ),
			array(
				'timeout'    => 10,
				'user-agent' => self::user_agent(),
				'headers'    => array(
					'Accept'          => 'application/json',
					'Accept-Language' => $language,
					'Referer'         => home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'multstlo_geocode_failed', __( 'The geocoding service could not be reached. Please try again.', 'anilsuwal-store-locator' ), array( 'status' => 502 ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new WP_Error( 'multstlo_geocode_failed', __( 'The geocoding service returned an error. Please try again later.', 'anilsuwal-store-locator' ), array( 'status' => 502 ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || empty( $body[0]['lat'] ) || empty( $body[0]['lon'] ) ) {
			set_transient( $cache_key, array( 'miss' => true ), self::MISS_TTL );
			return self::not_found();
		}

		$result = array(
			'lat'   => (float) $body[0]['lat'],
			'lng'   => (float) $body[0]['lon'],
			'label' => isset( $body[0]['display_name'] ) ? sanitize_text_field( $body[0]['display_name'] ) : '',
		);

		/**
		 * Filters a geocoding result before it is cached.
		 *
		 * @param array $result Result with lat, lng and label.
		 * @param array $query  Query parameters.
		 */
		$result = apply_filters( 'multstlo_geocode_result', $result, $query );

		set_transient( $cache_key, $result, self::CACHE_TTL );

		return $result;
	}

	/**
	 * Not-found error.
	 *
	 * @return WP_Error
	 */
	private static function not_found() {
		return new WP_Error( 'multstlo_not_found', __( 'We could not find that location. Try a different address or ZIP code.', 'anilsuwal-store-locator' ), array( 'status' => 404 ) );
	}

	/**
	 * Keeps requests from this site at least one second apart.
	 */
	private static function wait_for_slot() {
		$last    = (float) get_transient( self::LOCK_KEY );
		$elapsed = microtime( true ) - $last;

		if ( $last > 0 && $elapsed >= 0 && $elapsed < 1 ) {
			usleep( (int) ceil( ( 1 - $elapsed ) * 1000000 ) );
		}

		set_transient( self::LOCK_KEY, (string) microtime( true ), MINUTE_IN_SECONDS );
	}

	/**
	 * Per-visitor limit on uncached lookups, so one visitor cannot use up the shared quota.
	 *
	 * @return bool
	 */
	private static function visitor_allowed() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'multstlo_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$count = (int) get_transient( $key );

		/**
		 * Filters how many uncached geocoding lookups one visitor may make in ten minutes.
		 *
		 * @param int $limit Limit.
		 */
		$limit = (int) apply_filters( 'multstlo_geocode_visitor_limit', self::VISITOR_LIMIT );

		if ( $count >= $limit ) {
			return false;
		}

		set_transient( $key, $count + 1, self::VISITOR_WINDOW );
		return true;
	}

	/**
	 * User-Agent that identifies this site, as Nominatim requires.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return sprintf( 'AnilSuwalStoreLocator/%s (WordPress; +%s)', MULTSTLO_VERSION, home_url( '/' ) );
	}
}
