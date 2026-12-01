<?php
/**
 * REST API.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

use WP_Error;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only public endpoints plus editor-only geocode endpoints.
 *
 * The public endpoints only return published stores without a password.
 *
 * GET  /anilsuwal-store-locator/v1/stores
 * GET  /anilsuwal-store-locator/v1/stores/{id}
 * GET  /anilsuwal-store-locator/v1/search
 * POST /anilsuwal-store-locator/v1/geocode (requires edit_posts)
 * POST /anilsuwal-store-locator/v1/geocode-next (requires edit_posts)
 */
class Rest_Api {

	const NAMESPACE_V1 = 'anilsuwal-store-locator/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers routes.
	 */
	public static function register_routes() {
		self::register_bulk_geocode_route();

		register_rest_route(
			self::NAMESPACE_V1,
			'/stores',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_stores' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => 100,
					),
					'category' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => array( __CLASS__, 'sanitize_slug' ),
					),
					'search'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/stores/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_store' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'lat'      => array(
						'type'    => 'number',
						'minimum' => -90,
						'maximum' => 90,
					),
					'lng'      => array(
						'type'    => 'number',
						'minimum' => -180,
						'maximum' => 180,
					),
					'address'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'radius'   => array(
						'type'    => 'number',
						'minimum' => 0,
						'maximum' => 20000,
					),
					'category' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => array( __CLASS__, 'sanitize_slug' ),
					),
					'keyword'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
					),
					'offset'   => array(
						'type'    => 'integer',
						'default' => 0,
						'minimum' => 0,
					),
					'sort'     => array(
						'type' => 'string',
						'enum' => array( 'distance', 'name' ),
					),
					'lang'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/geocode',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'geocode' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'street'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'city'    => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'state'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'zip'     => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'country' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Registers the editor-only bulk geocoding route.
	 */
	private static function register_bulk_geocode_route() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/geocode-next',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'geocode_next' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'skip' => array(
						'type'    => 'array',
						'items'   => array( 'type' => 'integer' ),
						'default' => array(),
					),
				),
			)
		);
	}

	/**
	 * POST /geocode-next: geocodes the next store that has no coordinates.
	 *
	 * The client calls this in a loop and sends back every ID it has seen, so a
	 * store that cannot be geocoded is not tried twice in one run. Requests to
	 * Nominatim stay at least one second apart (Geocoder::wait_for_slot()).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function geocode_next( WP_REST_Request $request ) {
		$skip = array_map( 'absint', (array) $request['skip'] );
		$ids  = self::editable_missing_ids( $skip );

		if ( ! $ids ) {
			return new WP_REST_Response(
				array(
					'done'   => true,
					'counts' => Geo_Index::counts(),
				)
			);
		}

		// The capability check happened in editable_missing_ids(), before any store data is read.
		$id     = $ids[0];
		$result = array(
			'done'      => false,
			'id'        => $id,
			'name'      => html_entity_decode( get_the_title( $id ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
			'remaining' => count( $ids ) - 1,
		);

		$parts = array();
		foreach ( array_keys( Store::address_fields() ) as $field ) {
			$parts[ $field ] = (string) Store::meta( $id, $field );
		}

		if ( '' === implode( '', $parts ) ) {
			$result['status'] = 'no_address';
		} else {
			$point = Geocoder::geocode_address( $parts );
			if ( is_wp_error( $point ) ) {
				$result['status']  = 'not_found';
				$result['message'] = $point->get_error_message();
			} else {
				update_post_meta( $id, Store::meta_key( 'lat' ), (string) $point['lat'] );
				update_post_meta( $id, Store::meta_key( 'lng' ), (string) $point['lng'] );
				$result['status'] = 'found';
			}
		}

		$result['counts'] = Geo_Index::counts();

		return new WP_REST_Response( $result );
	}

	/**
	 * IDs of stores without coordinates that the current user can edit.
	 *
	 * Stores the user cannot edit are dropped here, so geocode_next() never
	 * returns their ID or title.
	 *
	 * @param int[] $skip Store IDs to leave out.
	 * @return int[]
	 */
	private static function editable_missing_ids( array $skip ) {
		$ids = Geo_Index::missing_ids( $skip );
		if ( ! $ids ) {
			return array();
		}

		// One query for every post, instead of one per capability check.
		_prime_post_caches( $ids, false, false );

		return array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return current_user_can( 'edit_post', $id );
				}
			)
		);
	}

	/**
	 * Sanitizes a slug argument.
	 *
	 * Don't pass sanitize_title() directly: REST calls sanitize callbacks with
	 * ( $value, $request, $param ), and its second parameter is a fallback value.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_slug( $value ) {
		return is_scalar( $value ) ? sanitize_title( (string) $value ) : '';
	}

	/**
	 * GET /stores
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function get_stores( WP_REST_Request $request ) {
		$args = array(
			'post_type'      => Post_Types::POST_TYPE,
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => (int) $request['per_page'],
			'paged'          => (int) $request['page'],
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( '' !== $request['search'] ) {
			$args['s'] = $request['search'];
		}

		if ( '' !== $request['category'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Optional filter.
				array(
					'taxonomy' => Post_Types::CATEGORY,
					'field'    => 'slug',
					'terms'    => $request['category'],
				),
			);
		}

		/**
		 * Filters the WP_Query arguments for GET /stores.
		 *
		 * @param array           $args    Query arguments.
		 * @param WP_REST_Request $request Request.
		 */
		$query = new WP_Query( apply_filters( 'multstlo_rest_stores_query_args', $args, $request ) );

		$stores = array();
		foreach ( $query->posts as $post ) {
			$store = Store::get( $post );
			if ( $store ) {
				$stores[] = $store;
			}
		}

		$response = new WP_REST_Response( $stores );
		$response->header( 'X-WP-Total', (string) (int) $query->found_posts );
		$response->header( 'X-WP-TotalPages', (string) (int) $query->max_num_pages );

		return $response;
	}

	/**
	 * GET /stores/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function get_store( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );

		if ( ! $post || Post_Types::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return new WP_Error( 'multstlo_store_not_found', __( 'Store not found.', 'anilsuwal-store-locator' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( Store::get( $post ) );
	}

	/**
	 * GET /search
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function search( WP_REST_Request $request ) {
		$origin = null;

		if ( null !== $request['lat'] && null !== $request['lng'] ) {
			$origin = array(
				'lat'   => (float) $request['lat'],
				'lng'   => (float) $request['lng'],
				'label' => '',
			);
		} elseif ( '' !== $request['address'] ) {
			$origin = Geocoder::geocode( $request['address'], true );
			if ( is_wp_error( $origin ) ) {
				return $origin;
			}
		}

		$args = array(
			'lat'      => $origin ? $origin['lat'] : null,
			'lng'      => $origin ? $origin['lng'] : null,
			'category' => $request['category'],
			'keyword'  => $request['keyword'],
			'offset'   => (int) $request['offset'],
			'lang'     => $request['lang'],
		);

		if ( null !== $request['radius'] ) {
			$args['radius'] = (float) $request['radius'];
		}
		if ( null !== $request['per_page'] ) {
			$args['limit'] = (int) $request['per_page'];
		}
		if ( null !== $request['sort'] ) {
			$args['sort'] = $request['sort'];
		}

		$result           = Search::run( $args );
		$result['origin'] = $origin;

		return new WP_REST_Response( $result );
	}

	/**
	 * POST /geocode
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function geocode( WP_REST_Request $request ) {
		$result = Geocoder::geocode_address(
			array(
				'street'  => $request['street'],
				'city'    => $request['city'],
				'state'   => $request['state'],
				'zip'     => $request['zip'],
				'country' => $request['country'],
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( $result );
	}
}
