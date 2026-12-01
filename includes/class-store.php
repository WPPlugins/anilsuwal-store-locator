<?php
/**
 * Store data model.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads, formats and sanitizes store data.
 */
class Store {

	const META_PREFIX = '_multstlo_';

	/**
	 * Most holiday hour dates kept per store.
	 */
	const MAX_SPECIAL_HOURS = 60;

	/**
	 * Meta key for a field.
	 *
	 * @param string $field Field name.
	 * @return string
	 */
	public static function meta_key( $field ) {
		return self::META_PREFIX . $field;
	}

	/**
	 * Address fields in display order.
	 *
	 * @return array<string,string>
	 */
	public static function address_fields() {
		return array(
			'street'  => __( 'Street address', 'anilsuwal-store-locator' ),
			'city'    => __( 'City', 'anilsuwal-store-locator' ),
			'state'   => __( 'State / Region', 'anilsuwal-store-locator' ),
			'zip'     => __( 'ZIP / Postal code', 'anilsuwal-store-locator' ),
			'country' => __( 'Country', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Contact fields.
	 *
	 * @return array<string,string>
	 */
	public static function contact_fields() {
		return array(
			'phone'    => __( 'Phone', 'anilsuwal-store-locator' ),
			'email'    => __( 'Email', 'anilsuwal-store-locator' ),
			'website'  => __( 'Website', 'anilsuwal-store-locator' ),
			'whatsapp' => __( 'WhatsApp number', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Store statuses.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			'active'             => __( 'Active', 'anilsuwal-store-locator' ),
			'temporarily_closed' => __( 'Temporarily closed', 'anilsuwal-store-locator' ),
			'coming_soon'        => __( 'Coming soon', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Days of the week, starting on the site's first day of the week.
	 *
	 * @return array<string,string>
	 */
	public static function days() {
		$days = array(
			'sun' => __( 'Sunday', 'anilsuwal-store-locator' ),
			'mon' => __( 'Monday', 'anilsuwal-store-locator' ),
			'tue' => __( 'Tuesday', 'anilsuwal-store-locator' ),
			'wed' => __( 'Wednesday', 'anilsuwal-store-locator' ),
			'thu' => __( 'Thursday', 'anilsuwal-store-locator' ),
			'fri' => __( 'Friday', 'anilsuwal-store-locator' ),
			'sat' => __( 'Saturday', 'anilsuwal-store-locator' ),
		);

		$start = (int) get_option( 'start_of_week', 1 );
		if ( $start > 0 && $start < 7 ) {
			$days = array_slice( $days, $start, null, true ) + array_slice( $days, 0, $start, true );
		}

		return $days;
	}

	/**
	 * Raw meta value.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $field   Field name.
	 * @return mixed
	 */
	public static function meta( $post_id, $field ) {
		return get_post_meta( $post_id, self::meta_key( $field ), true );
	}

	/**
	 * Full store data, as used by the REST API, the map and the templates.
	 *
	 * @param int|WP_Post $post Store post or ID.
	 * @return array|null Null when the post is not a store.
	 */
	public static function get( $post ) {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post || Post_Types::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$id      = (int) $post->ID;
		$charset = get_bloginfo( 'charset' );
		$status  = (string) self::meta( $id, 'status' );
		$labels  = self::statuses();
		$status  = isset( $labels[ $status ] ) ? $status : 'active';
		$lat     = self::meta( $id, 'lat' );
		$lng     = self::meta( $id, 'lng' );

		$data = array(
			'id'            => $id,
			'name'          => html_entity_decode( get_the_title( $post ), ENT_QUOTES, $charset ),
			'url'           => Settings::get( 'single_pages' ) ? get_permalink( $post ) : '',
			'street'        => (string) self::meta( $id, 'street' ),
			'city'          => (string) self::meta( $id, 'city' ),
			'state'         => (string) self::meta( $id, 'state' ),
			'zip'           => (string) self::meta( $id, 'zip' ),
			'country'       => (string) self::meta( $id, 'country' ),
			'lat'           => '' === $lat ? null : (float) $lat,
			'lng'           => '' === $lng ? null : (float) $lng,
			'phone'         => (string) self::meta( $id, 'phone' ),
			'email'         => (string) self::meta( $id, 'email' ),
			'website'       => (string) self::meta( $id, 'website' ),
			'whatsapp'      => (string) self::meta( $id, 'whatsapp' ),
			'status'        => $status,
			'status_label'  => $labels[ $status ],
			'categories'    => self::terms( $id, Post_Types::CATEGORY ),
			'tags'          => self::terms( $id, Post_Types::TAG ),
			'hours'         => self::sanitize_hours( self::meta( $id, 'hours' ) ),
			'special_hours' => self::upcoming_special_hours( self::sanitize_special_hours( self::meta( $id, 'special_hours' ) ) ),
			'custom_fields' => array(),
			'thumbnail'     => (string) get_the_post_thumbnail_url( $post, 'medium' ),
		);

		$data['address']    = self::format_address( $data );
		$data['hours_text'] = self::hours_by_day( $data['hours'] );

		foreach ( Settings::custom_fields() as $number => $field ) {
			$value = (string) self::meta( $id, 'custom_' . $number );
			if ( '' !== $value ) {
				$data['custom_fields'][] = array(
					'label' => $field['label'],
					'value' => $value,
					'list'  => $field['list'],
					'popup' => $field['popup'],
				);
			}
		}

		/**
		 * Filters the data for one store.
		 *
		 * @param array   $data Store data.
		 * @param WP_Post $post Store post.
		 */
		return apply_filters( 'multstlo_store_data', $data, $post );
	}

	/**
	 * Terms as id/name/slug arrays.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $taxonomy Taxonomy.
	 * @return array
	 */
	private static function terms( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$charset = get_bloginfo( 'charset' );

		return array_map(
			static function ( $term ) use ( $charset ) {
				return array(
					'id'   => (int) $term->term_id,
					'name' => html_entity_decode( $term->name, ENT_QUOTES, $charset ),
					'slug' => $term->slug,
				);
			},
			$terms
		);
	}

	/**
	 * One-line address.
	 *
	 * @param array $data Store data with address fields.
	 * @return string
	 */
	public static function format_address( array $data ) {
		$locality = trim(
			implode(
				' ',
				array_filter(
					array(
						isset( $data['state'] ) ? $data['state'] : '',
						isset( $data['zip'] ) ? $data['zip'] : '',
					)
				)
			)
		);

		$parts = array_filter(
			array(
				isset( $data['street'] ) ? $data['street'] : '',
				isset( $data['city'] ) ? $data['city'] : '',
				$locality,
				isset( $data['country'] ) ? $data['country'] : '',
			)
		);

		/**
		 * Filters the one-line store address.
		 *
		 * @param string $address Address.
		 * @param array  $data    Store data.
		 */
		return apply_filters( 'multstlo_formatted_address', implode( ', ', $parts ), $data );
	}

	/**
	 * Directions URL for the configured provider.
	 *
	 * @param float      $lat    Destination latitude.
	 * @param float      $lng    Destination longitude.
	 * @param array|null $origin Optional origin with lat and lng.
	 * @return string
	 */
	public static function directions_url( $lat, $lng, $origin = null ) {
		$provider = (string) Settings::get( 'directions_provider' );
		$dest     = rawurlencode( $lat . ',' . $lng );
		$from     = is_array( $origin ) ? rawurlencode( $origin['lat'] . ',' . $origin['lng'] ) : '';

		switch ( $provider ) {
			case 'apple':
				$url = 'https://maps.apple.com/?daddr=' . $dest . ( $from ? '&saddr=' . $from : '' );
				break;
			case 'osm':
				$url = 'https://www.openstreetmap.org/directions?route=' . ( $from ? $from : '' ) . '%3B' . $dest;
				break;
			default:
				$url = 'https://www.google.com/maps/dir/?api=1&destination=' . $dest . ( $from ? '&origin=' . $from : '' );
		}

		/**
		 * Filters the directions URL.
		 *
		 * @param string     $url      URL.
		 * @param string     $provider Provider ID.
		 * @param float      $lat      Destination latitude.
		 * @param float      $lng      Destination longitude.
		 * @param array|null $origin   Origin.
		 */
		return apply_filters( 'multstlo_directions_url', $url, $provider, $lat, $lng, $origin );
	}

	/**
	 * Whether any opening hours are set.
	 *
	 * @param array $hours Sanitized hours.
	 * @return bool
	 */
	public static function has_hours( array $hours ) {
		foreach ( $hours as $day ) {
			if ( ! empty( $day['closed'] ) || '' !== $day['open'] || '' !== $day['close'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Display text for one day, for example "9:00 am – 5:30 pm" or "Closed".
	 *
	 * @param array $day Day with closed, open and close.
	 * @return string
	 */
	public static function format_day( array $day ) {
		if ( ! empty( $day['closed'] ) || empty( $day['open'] ) || empty( $day['close'] ) ) {
			return __( 'Closed', 'anilsuwal-store-locator' );
		}

		$format = (string) get_option( 'time_format', 'g:i a' );
		$utc    = new \DateTimeZone( 'UTC' );
		$open   = wp_date( $format, (int) strtotime( '1970-01-01 ' . $day['open'] . ' UTC' ), $utc );
		$close  = wp_date( $format, (int) strtotime( '1970-01-01 ' . $day['close'] . ' UTC' ), $utc );

		/* translators: 1: opening time, 2: closing time. */
		return sprintf( __( '%1$s – %2$s', 'anilsuwal-store-locator' ), $open, $close );
	}

	/**
	 * Display text per day key (mon…sun). Empty when no hours are set.
	 *
	 * @param array $hours Sanitized hours.
	 * @return array<string,string>
	 */
	public static function hours_by_day( array $hours ) {
		if ( ! self::has_hours( $hours ) ) {
			return array();
		}
		$text = array();
		foreach ( $hours as $key => $day ) {
			$text[ $key ] = self::format_day( $day );
		}
		return $text;
	}

	/**
	 * Opening hours as display rows, in week order.
	 *
	 * @param array $hours Sanitized hours.
	 * @return array<int,array{key:string,day:string,text:string}> Empty when no hours are set.
	 */
	public static function hours_rows( array $hours ) {
		if ( ! self::has_hours( $hours ) ) {
			return array();
		}

		$rows = array();
		foreach ( self::days() as $key => $label ) {
			$rows[] = array(
				'key'  => $key,
				'day'  => $label,
				'text' => self::format_day( isset( $hours[ $key ] ) ? $hours[ $key ] : array() ),
			);
		}

		return $rows;
	}

	/**
	 * Sanitizes the opening hours array.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public static function sanitize_hours( $value ) {
		$value = is_array( $value ) ? $value : array();
		$clean = array();

		foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $day ) {
			$row = isset( $value[ $day ] ) && is_array( $value[ $day ] ) ? $value[ $day ] : array();

			$clean[ $day ] = array(
				'closed' => ! empty( $row['closed'] ),
				'open'   => self::sanitize_time( isset( $row['open'] ) ? $row['open'] : '' ),
				'close'  => self::sanitize_time( isset( $row['close'] ) ? $row['close'] : '' ),
			);
		}

		return $clean;
	}

	/**
	 * Sanitizes holiday hours: dates that have their own hours or are closed,
	 * such as public holidays. Rows without a valid date are dropped, each date
	 * is kept once (the last row wins) and the list is sorted by date. A date
	 * without both times counts as closed, as it does for weekly hours.
	 *
	 * @param mixed $value Raw value.
	 * @return array<int,array{date:string,label:string,closed:bool,open:string,close:string}>
	 */
	public static function sanitize_special_hours( $value ) {
		$value = is_array( $value ) ? $value : array();
		$clean = array();

		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$date = self::sanitize_date( isset( $row['date'] ) ? $row['date'] : '' );
			if ( '' === $date ) {
				continue;
			}

			$open  = self::sanitize_time( isset( $row['open'] ) ? $row['open'] : '' );
			$close = self::sanitize_time( isset( $row['close'] ) ? $row['close'] : '' );
			$label = isset( $row['label'] ) && is_scalar( $row['label'] ) ? sanitize_text_field( (string) $row['label'] ) : '';

			$clean[ $date ] = array(
				'date'   => $date,
				'label'  => function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 80 ) : substr( $label, 0, 80 ),
				'closed' => ! empty( $row['closed'] ) || '' === $open || '' === $close,
				'open'   => $open,
				'close'  => $close,
			);
		}

		ksort( $clean );

		return array_slice( array_values( $clean ), 0, self::MAX_SPECIAL_HOURS );
	}

	/**
	 * Holiday hours from today on (in the site's timezone), with display text.
	 *
	 * @param array $rows Sanitized holiday hours.
	 * @return array<int,array{date:string,label:string,closed:bool,open:string,close:string,text:string,date_text:string}>
	 */
	public static function upcoming_special_hours( array $rows ) {
		$today  = self::today();
		$format = (string) get_option( 'date_format', 'F j, Y' );
		$utc    = new \DateTimeZone( 'UTC' );
		$out    = array();

		foreach ( $rows as $row ) {
			if ( $row['date'] < $today ) {
				continue;
			}
			$row['text']      = self::format_day( $row );
			$row['date_text'] = wp_date( $format, (int) strtotime( $row['date'] . ' 12:00:00 UTC' ), $utc );
			$out[]            = $row;
		}

		return $out;
	}

	/**
	 * Today's date (Y-m-d) in the site's timezone.
	 *
	 * @return string
	 */
	public static function today() {
		return (string) wp_date( 'Y-m-d', time() );
	}

	/**
	 * Sanitizes a Y-m-d date.
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_date( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Sanitizes a HH:MM time.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_time( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ? $value : '';
	}

	/**
	 * Keeps digits, spaces and + ( ) - . in phone numbers.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_phone( $value ) {
		$value = is_string( $value ) ? $value : '';
		return trim( (string) preg_replace( '/[^0-9+()\-.\s]/', '', sanitize_text_field( $value ) ) );
	}

	/**
	 * Sanitizes a latitude.
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_lat( $value ) {
		return self::sanitize_coordinate( $value, 90 );
	}

	/**
	 * Sanitizes a longitude.
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty string when invalid.
	 */
	public static function sanitize_lng( $value ) {
		return self::sanitize_coordinate( $value, 180 );
	}

	/**
	 * Sanitizes a coordinate within +/- $limit.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $limit Absolute limit.
	 * @return string
	 */
	private static function sanitize_coordinate( $value, $limit ) {
		$value = is_scalar( $value ) ? str_replace( ',', '.', trim( (string) $value ) ) : '';
		if ( '' === $value || ! is_numeric( $value ) ) {
			return '';
		}
		$number = (float) $value;
		if ( $number < -$limit || $number > $limit ) {
			return '';
		}
		return rtrim( rtrim( sprintf( '%.7F', $number ), '0' ), '.' );
	}

	/**
	 * Sanitizes the store status.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_status( $value ) {
		$value = is_string( $value ) ? sanitize_key( $value ) : '';
		return array_key_exists( $value, self::statuses() ) ? $value : 'active';
	}

	/**
	 * Digits-only number for wa.me links.
	 *
	 * @param string $number Phone number.
	 * @return string
	 */
	public static function whatsapp_digits( $number ) {
		return (string) preg_replace( '/\D/', '', (string) $number );
	}
}
