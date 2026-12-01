<?php
/**
 * Search result cache.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Versioned cache for search results.
 *
 * Uses the object cache when a persistent one is installed, otherwise transients.
 * Any store, term or settings change bumps the version, so old entries are
 * never read again and expire on their own.
 */
class Cache {

	const VERSION_OPTION = 'multstlo_cache_version';
	const GROUP          = 'multstlo';

	/**
	 * Whether a flush is queued for shutdown.
	 *
	 * @var bool
	 */
	private static $flush_queued = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'save_post_' . Post_Types::POST_TYPE, array( __CLASS__, 'schedule_flush' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'on_status_change' ), 10, 3 );
		add_action( 'set_object_terms', array( __CLASS__, 'on_terms_change' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_meta_change' ), 10, 3 );
		add_action( 'update_option_' . Settings::OPTION, array( __CLASS__, 'schedule_flush' ) );

		foreach ( array( Post_Types::CATEGORY, Post_Types::TAG ) as $taxonomy ) {
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'schedule_flush' ) );
			add_action( 'delete_' . $taxonomy, array( __CLASS__, 'schedule_flush' ) );
		}
	}

	/**
	 * Flushes when a store is published, unpublished or trashed.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 */
	public static function on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && Post_Types::POST_TYPE === $post->post_type ) {
			self::schedule_flush();
		}
	}

	/**
	 * Flushes when a store's terms change.
	 *
	 * @param int    $object_id Object ID.
	 * @param array  $terms     Terms.
	 * @param array  $tt_ids    Term taxonomy IDs.
	 * @param string $taxonomy  Taxonomy.
	 */
	public static function on_terms_change( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( in_array( $taxonomy, array( Post_Types::CATEGORY, Post_Types::TAG ), true ) ) {
			self::schedule_flush();
		}
	}

	/**
	 * Flushes when store meta changes (for example through the REST API).
	 *
	 * @param int|int[] $meta_id   Meta ID(s).
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 */
	public static function on_meta_change( $meta_id, $object_id, $meta_key ) {
		if ( 0 === strpos( (string) $meta_key, Store::META_PREFIX ) && Post_Types::POST_TYPE === get_post_type( $object_id ) ) {
			self::schedule_flush();
		}
	}

	/**
	 * Queues one version bump for the end of the request.
	 */
	public static function schedule_flush() {
		if ( self::$flush_queued ) {
			return;
		}
		self::$flush_queued = true;
		add_action( 'shutdown', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Invalidates all cached searches now.
	 */
	public static function flush() {
		self::$flush_queued = false;
		update_option( self::VERSION_OPTION, str_replace( '.', '', uniqid( '', true ) ), true );
	}

	/**
	 * Cache lifetime in seconds. Zero means caching is off.
	 *
	 * @return int
	 */
	public static function ttl() {
		return max( 0, (int) Settings::get( 'cache_hours' ) ) * HOUR_IN_SECONDS;
	}

	/**
	 * Reads a cached value.
	 *
	 * @param string $key Unversioned key.
	 * @return mixed False on miss.
	 */
	public static function get( $key ) {
		if ( ! self::ttl() ) {
			return false;
		}
		$key = self::key( $key );
		return wp_using_ext_object_cache() ? wp_cache_get( $key, self::GROUP ) : get_transient( $key );
	}

	/**
	 * Stores a value.
	 *
	 * @param string $key   Unversioned key.
	 * @param mixed  $value Value.
	 */
	public static function set( $key, $value ) {
		$ttl = self::ttl();
		if ( ! $ttl ) {
			return;
		}
		$key = self::key( $key );
		if ( wp_using_ext_object_cache() ) {
			wp_cache_set( $key, $value, self::GROUP, $ttl );
		} else {
			set_transient( $key, $value, $ttl );
		}
	}

	/**
	 * Versioned key.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function key( $key ) {
		return 'multstlo_s_' . md5( get_option( self::VERSION_OPTION, '1' ) . '|' . $key );
	}
}
