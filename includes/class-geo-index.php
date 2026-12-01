<?php
/**
 * Coordinate lookup table.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a small indexed table of store coordinates in sync with post meta.
 *
 * Postmeta stores numbers as strings, so it cannot use an index for a
 * bounding-box query. This table holds decimal lat/lng with a composite index.
 * Post meta stays the source of truth.
 */
class Geo_Index {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'remove' ) );
	}

	/**
	 * Table name for the current site.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'multstlo_geo';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function create_table() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
  post_id bigint(20) unsigned NOT NULL,
  lat decimal(10,7) NOT NULL,
  lng decimal(10,7) NOT NULL,
  PRIMARY KEY  (post_id),
  KEY lat_lng (lat,lng)
) {$charset};"
		);
	}

	/**
	 * Rebuilds the table from post meta.
	 */
	public static function rebuild() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom table; the name comes from $wpdb->prefix.
		$wpdb->query( "DELETE FROM {$wpdb->prefix}multstlo_geo" );
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->prefix}multstlo_geo (post_id, lat, lng)
				SELECT p.ID, CAST(mlat.meta_value AS DECIMAL(10,7)), CAST(mlng.meta_value AS DECIMAL(10,7))
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} mlat ON mlat.post_id = p.ID AND mlat.meta_key = %s
				INNER JOIN {$wpdb->postmeta} mlng ON mlng.post_id = p.ID AND mlng.meta_key = %s
				WHERE p.post_type = %s AND mlat.meta_value <> '' AND mlng.meta_value <> ''",
				Store::meta_key( 'lat' ),
				Store::meta_key( 'lng' ),
				Post_Types::POST_TYPE
			)
		);
		// phpcs:enable

		Cache::schedule_flush();
	}

	/**
	 * Syncs a store when its coordinates change.
	 *
	 * @param int|int[] $meta_id   Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 */
	public static function on_meta_change( $meta_id, $object_id, $meta_key ) {
		if ( Store::meta_key( 'lat' ) !== $meta_key && Store::meta_key( 'lng' ) !== $meta_key ) {
			return;
		}
		if ( Post_Types::POST_TYPE !== get_post_type( $object_id ) ) {
			return;
		}
		self::sync( (int) $object_id );
	}

	/**
	 * Writes one store's coordinates to the table, or removes the row.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function sync( $post_id ) {
		global $wpdb;

		$lat = Store::sanitize_lat( get_post_meta( $post_id, Store::meta_key( 'lat' ), true ) );
		$lng = Store::sanitize_lng( get_post_meta( $post_id, Store::meta_key( 'lng' ), true ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Custom table write.
		if ( '' === $lat || '' === $lng ) {
			$wpdb->delete( self::table(), array( 'post_id' => $post_id ), array( '%d' ) );
		} else {
			$wpdb->replace(
				self::table(),
				array(
					'post_id' => $post_id,
					'lat'     => $lat,
					'lng'     => $lng,
				),
				array( '%d', '%s', '%s' )
			);
		}
		// phpcs:enable

		Cache::schedule_flush();
	}

	/**
	 * Number of stores (any status except trash) and how many lack coordinates.
	 *
	 * @return array{total:int,missing:int}
	 */
	public static function counts() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Admin-only counts on the plugin's own table.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total, SUM( CASE WHEN g.post_id IS NULL THEN 1 ELSE 0 END ) AS missing
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->prefix}multstlo_geo g ON g.post_id = p.ID
				WHERE p.post_type = %s AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )",
				Post_Types::POST_TYPE
			)
		);

		return array(
			'total'   => $row ? (int) $row->total : 0,
			'missing' => $row ? (int) $row->missing : 0,
		);
	}

	/**
	 * Stores without coordinates, oldest first, skipping the given IDs.
	 *
	 * This does no capability check. Callers must filter the IDs before
	 * exposing anything about them.
	 *
	 * @param int[] $skip Store IDs to skip (already tried in this run).
	 * @return int[]
	 */
	public static function missing_ids( array $skip = array() ) {
		global $wpdb;

		$skip = array_values( array_filter( array_map( 'absint', $skip ) ) );
		if ( ! $skip ) {
			$skip = array( 0 ); // NOT IN () is invalid SQL; no post has ID 0.
		}
		$params = array_merge( array( Post_Types::POST_TYPE ), $skip );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Admin-only lookup on the plugin's own table.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->prefix}multstlo_geo g ON g.post_id = p.ID
				WHERE p.post_type = %s AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
				AND g.post_id IS NULL
				AND p.ID NOT IN (" . implode( ',', array_fill( 0, count( $skip ), '%d' ) ) . ')
				ORDER BY p.ID ASC',
				$params
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Removes a deleted store.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function remove( $post_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table write.
		$deleted = $wpdb->delete( self::table(), array( 'post_id' => (int) $post_id ), array( '%d' ) );
		if ( $deleted ) {
			Cache::schedule_flush();
		}
	}
}
