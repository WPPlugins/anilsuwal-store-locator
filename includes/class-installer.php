<?php
/**
 * Activation, deactivation and per-site install.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the geo index table and keeps it at the current schema version.
 *
 * Install runs lazily on `init` per site, so it also covers multisite
 * network activation and sites created later.
 */
class Installer {

	const DB_VERSION        = '1';
	const DB_VERSION_OPTION = 'multstlo_db_version';

	/**
	 * Activation hook.
	 *
	 * @param bool $network_wide Whether the plugin is being network activated.
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			// Install on the first 100 sites now. Any other site installs itself on its next page load.
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 100,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::install();
				restore_current_blog();
			}
			return;
		}

		self::install();
		Post_Types::register();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation hook. Never deletes data.
	 */
	public static function deactivate() {
		unregister_post_type( Post_Types::POST_TYPE );
		flush_rewrite_rules();
	}

	/**
	 * Installs or upgrades the current site when needed.
	 */
	public static function maybe_install() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Creates the table, fills it from existing stores and schedules a rewrite flush.
	 */
	public static function install() {
		Geo_Index::create_table();
		Geo_Index::rebuild();
		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );

		// Soft flush: WordPress rebuilds the rules on the next request, after the post type is registered.
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Drops the geo table when a multisite site is deleted.
	 *
	 * @param string[] $tables Tables to drop.
	 * @return string[]
	 */
	public static function drop_tables_on_site_delete( $tables ) {
		$tables[] = Geo_Index::table();
		return $tables;
	}
}
