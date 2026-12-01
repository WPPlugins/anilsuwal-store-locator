<?php
/**
 * Store search.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Radius search with Haversine distance in SQL and a bounding-box prefilter.
 */
class Search {

	const EARTH_RADIUS_KM = 6371.0088;
	const EARTH_RADIUS_MI = 3958.7613;

	/**
	 * Runs a search.
	 *
	 * @param array $args {
	 *     Search arguments.
	 *
	 *     @type float|null $lat      Origin latitude.
	 *     @type float|null $lng      Origin longitude.
	 *     @type float      $radius   Radius in the configured unit.
	 *     @type string     $category Category slug or ID.
	 *     @type string     $keyword  Store name search.
	 *     @type int        $limit    Page size.
	 *     @type int        $offset   Offset.
	 *     @type string     $sort     distance or name.
	 *     @type string     $lang     Language code for multilingual sites.
	 * }
	 * @return array
	 */
	public static function run( array $args ) {
		$args = self::normalize( $args );

		$cached = Cache::get( 'search|' . wp_json_encode( $args ) );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$has_origin = null !== $args['lat'];
		$result     = array(
			'stores'   => array(),
			'has_more' => false,
			'fallback' => false,
			'unit'     => $args['unit'],
		);

		if ( $args['limit'] > 0 ) {
			$rows = self::query( $args, $args['limit'] + 1, true );

			if ( count( $rows ) > $args['limit'] ) {
				array_pop( $rows );
				$result['has_more'] = $args['offset'] + $args['limit'] < $args['max'];
			}

			if ( ! $rows && $has_origin && 0 === $args['offset'] && Settings::get( 'nearest_fallback' ) ) {
				$rows = self::query( array_merge( $args, array( 'sort' => 'distance' ) ), 1, false );

				$result['fallback'] = ! empty( $rows );
			}

			$result['stores'] = self::hydrate( $rows );
		}

		/**
		 * Filters search results before they are cached and returned.
		 *
		 * @param array $result Result with stores, has_more, fallback and unit.
		 * @param array $args   Normalized search arguments.
		 */
		$result = apply_filters( 'multstlo_search_results', $result, $args );

		Cache::set( 'search|' . wp_json_encode( $args ), $result );

		return $result;
	}

	/**
	 * Fills in defaults and clamps every argument.
	 *
	 * @param array $args Raw arguments.
	 * @return array
	 */
	public static function normalize( array $args ) {
		$settings = Settings::all();

		$args = wp_parse_args(
			$args,
			array(
				'lat'      => null,
				'lng'      => null,
				'radius'   => $settings['default_radius'],
				'category' => '',
				'keyword'  => '',
				'limit'    => $settings['results_per_page'],
				'offset'   => 0,
				'sort'     => $settings['default_sort'],
				'lang'     => '',
			)
		);

		$lat = is_numeric( $args['lat'] ) ? (float) $args['lat'] : null;
		$lng = is_numeric( $args['lng'] ) ? (float) $args['lng'] : null;
		if ( null === $lat || null === $lng || abs( $lat ) > 90 || abs( $lng ) > 180 ) {
			$lat = null;
			$lng = null;
		}

		$max    = max( 1, (int) $settings['max_results'] );
		$offset = max( 0, (int) $args['offset'] );
		$limit  = min( 100, max( 1, (int) $args['limit'] ) );
		$limit  = max( 0, min( $limit, $max - $offset ) );
		$radius = (float) $args['radius'];
		$radius = $radius > 0 ? min( $radius, 20000.0 ) : (float) $settings['default_radius'];
		$sort   = in_array( $args['sort'], array( 'distance', 'name' ), true ) ? $args['sort'] : 'distance';
		$cat    = sanitize_title( (string) $args['category'] );
		$cat    = '0' === $cat ? '' : $cat;

		if ( null === $lat ) {
			$sort = 'name';
		}

		/**
		 * Filters normalized search arguments.
		 *
		 * @param array $args Search arguments.
		 */
		return apply_filters(
			'multstlo_search_args',
			array(
				'lat'      => null === $lat ? null : round( $lat, 6 ),
				'lng'      => null === $lng ? null : round( $lng, 6 ),
				'radius'   => $radius,
				'unit'     => 'mi' === $settings['distance_unit'] ? 'mi' : 'km',
				'category' => $cat,
				'keyword'  => mb_substr( sanitize_text_field( (string) $args['keyword'] ), 0, 100 ),
				'limit'    => $limit,
				'offset'   => $offset,
				'max'      => $max,
				'sort'     => $sort,
				'lang'     => sanitize_key( (string) $args['lang'] ),
			)
		);
	}

	/**
	 * Runs the SQL query.
	 *
	 * @param array $args         Normalized arguments.
	 * @param int   $limit        Row limit.
	 * @param bool  $apply_radius Restrict to the radius. False finds the nearest stores anywhere.
	 * @return array<int,object> Rows with post_id, distance.
	 */
	private static function query( array $args, $limit, $apply_radius ) {
		global $wpdb;

		$has_origin = null !== $args['lat'];

		// Placeholders and their values are collected in SQL order: SELECT, WHERE, outer WHERE, LIMIT.
		$select_params = array();
		$where         = array( 'p.post_type = %s', "p.post_status = 'publish'", "p.post_password = ''" );
		$where_params  = array( Post_Types::POST_TYPE );
		$outer_where   = '';
		$outer_params  = array();
		$distance_sql  = 'NULL';

		if ( $has_origin ) {
			$earth = 'mi' === $args['unit'] ? self::EARTH_RADIUS_MI : self::EARTH_RADIUS_KM;

			// Haversine: 2R * asin( sqrt( sin²(Δφ/2) + cos φ1 * cos φ2 * sin²(Δλ/2) ) ).
			$distance_sql  = '( %f * ASIN( LEAST( 1, SQRT( POWER( SIN( RADIANS( g.lat - %f ) / 2 ), 2 ) + COS( RADIANS( %f ) ) * COS( RADIANS( g.lat ) ) * POWER( SIN( RADIANS( g.lng - %f ) / 2 ), 2 ) ) ) ) )';
			$select_params = array( 2 * $earth, $args['lat'], $args['lat'], $args['lng'] );

			if ( $apply_radius ) {
				$box = self::bounding_box( $args['lat'], $args['lng'], $args['radius'], $earth );

				$where[]        = 'g.lat BETWEEN %f AND %f';
				$where_params[] = $box['min_lat'];
				$where_params[] = $box['max_lat'];

				if ( null !== $box['min_lng'] ) {
					$where[]        = 'g.lng BETWEEN %f AND %f';
					$where_params[] = $box['min_lng'];
					$where_params[] = $box['max_lng'];
				}

				$outer_where    = 'WHERE t.distance <= %f';
				$outer_params[] = $args['radius'];
			}
		}

		if ( '' !== $args['keyword'] ) {
			$where[]        = 'p.post_title LIKE %s';
			$where_params[] = '%' . $wpdb->esc_like( $args['keyword'] ) . '%';
		}

		if ( '' !== $args['category'] ) {
			$tt_ids = self::category_tt_ids( $args['category'] );
			if ( ! $tt_ids ) {
				return array();
			}
			// Integers from category_tt_ids(), passed through absint().
			$where[] = "p.ID IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr WHERE tr.term_taxonomy_id IN (" . implode( ',', $tt_ids ) . ') )';
		}

		/**
		 * Filters extra SQL conditions for the search query.
		 *
		 * Each entry must be a complete condition that is already prepared with
		 * $wpdb->prepare(). It can reference the posts table as `p` and the geo
		 * table as `g`.
		 *
		 * @param string[] $conditions Extra conditions.
		 * @param array    $args       Normalized search arguments.
		 */
		$extra = (array) apply_filters( 'multstlo_search_where', array(), $args );
		foreach ( $extra as $condition ) {
			if ( is_string( $condition ) && '' !== trim( $condition ) ) {
				$where[] = '( ' . $condition . ' )';
			}
		}

		// Whitelisted ORDER BY; no user input.
		$order = ( $has_origin && 'distance' === $args['sort'] ) ? 't.distance ASC, t.post_title ASC' : 't.post_title ASC, t.post_id ASC';

		$params = array_merge(
			$select_params,
			$where_params,
			$outer_params,
			array( (int) $limit, $apply_radius ? (int) $args['offset'] : 0 )
		);

		$sql = "SELECT t.post_id, t.distance FROM (
				SELECT g.post_id, p.post_title, {$distance_sql} AS distance
				FROM {$wpdb->prefix}multstlo_geo g
				INNER JOIN {$wpdb->posts} p ON p.ID = g.post_id
				WHERE " . implode( ' AND ', $where ) . "
			) AS t
			{$outer_where}
			ORDER BY {$order}
			LIMIT %d OFFSET %d";

		// $sql holds only $wpdb table names, a whitelisted ORDER BY and placeholders; every value is bound by prepare().
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom table; results are cached by Cache.
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Bounding box around a point. Longitude limits are null when the box crosses a pole or the antimeridian.
	 *
	 * @param float $lat    Latitude.
	 * @param float $lng    Longitude.
	 * @param float $radius Radius.
	 * @param float $earth  Earth radius in the same unit.
	 * @return array
	 */
	public static function bounding_box( $lat, $lng, $radius, $earth ) {
		$lat_delta = rad2deg( $radius / $earth );
		$min_lat   = $lat - $lat_delta;
		$max_lat   = $lat + $lat_delta;
		$min_lng   = null;
		$max_lng   = null;

		if ( $min_lat > -90 && $max_lat < 90 ) {
			$lng_delta = rad2deg( asin( min( 1, sin( $radius / $earth ) / cos( deg2rad( $lat ) ) ) ) );
			if ( $lng - $lng_delta >= -180 && $lng + $lng_delta <= 180 ) {
				$min_lng = $lng - $lng_delta;
				$max_lng = $lng + $lng_delta;
			}
		}

		return array(
			'min_lat' => max( -90, $min_lat ),
			'max_lat' => min( 90, $max_lat ),
			'min_lng' => $min_lng,
			'max_lng' => $max_lng,
		);
	}

	/**
	 * Term taxonomy IDs for a category and its children.
	 *
	 * @param string $category Slug or ID.
	 * @return int[]
	 */
	private static function category_tt_ids( $category ) {
		$term = is_numeric( $category )
			? get_term( (int) $category, Post_Types::CATEGORY )
			: get_term_by( 'slug', $category, Post_Types::CATEGORY );

		if ( ! $term || is_wp_error( $term ) ) {
			return array();
		}

		$term_ids = array_merge( array( (int) $term->term_id ), array_map( 'intval', (array) get_term_children( $term->term_id, Post_Types::CATEGORY ) ) );

		$tt_ids = get_terms(
			array(
				'taxonomy'   => Post_Types::CATEGORY,
				'include'    => $term_ids,
				'hide_empty' => false,
				'fields'     => 'tt_ids',
			)
		);

		return is_array( $tt_ids ) ? array_values( array_filter( array_map( 'absint', $tt_ids ) ) ) : array();
	}

	/**
	 * Loads store data for result rows, keeping the row order.
	 *
	 * @param array $rows Rows with post_id and distance.
	 * @return array
	 */
	private static function hydrate( array $rows ) {
		if ( ! $rows ) {
			return array();
		}

		$ids = array_map(
			static function ( $row ) {
				return (int) $row->post_id;
			},
			$rows
		);

		// Prime post, meta and term caches in one go.
		$posts = get_posts(
			array(
				'post_type'      => Post_Types::POST_TYPE,
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
				'no_found_rows'  => true,
			)
		);

		$by_id = array();
		foreach ( $posts as $post ) {
			$by_id[ $post->ID ] = $post;
		}

		$stores = array();
		foreach ( $rows as $row ) {
			$id = (int) $row->post_id;
			if ( ! isset( $by_id[ $id ] ) ) {
				continue;
			}
			$store = Store::get( $by_id[ $id ] );
			if ( ! $store ) {
				continue;
			}
			$store['distance'] = null === $row->distance ? null : round( (float) $row->distance, 2 );
			$stores[]          = $store;
		}

		return $stores;
	}
}
