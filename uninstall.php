<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Data is removed only when "Delete all stores, categories and settings when
 * the plugin is deleted" is turned on (Stores > Settings > Advanced).
 * Otherwise stores and settings are kept, so reinstalling restores everything.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes this plugin's data from the current site when the user opted in.
 */
function multstlo_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'multstlo_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$store_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'multstlo_store' ) );
	foreach ( $store_ids as $store_id ) {
		wp_delete_post( (int) $store_id, true );
	}

	foreach ( array( 'multstlo_category', 'multstlo_tag' ) as $taxonomy ) {
		// The taxonomy is not registered during uninstall, so register it to let wp_delete_term() work.
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, 'multstlo_store' );
		}
		$term_ids = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( is_array( $term_ids ) ) {
			foreach ( $term_ids as $term_id ) {
				wp_delete_term( (int) $term_id, $taxonomy );
			}
		}
	}

	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}multstlo_geo" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange

	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_multstlo_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_multstlo_' ) . '%'
		)
	);
	// phpcs:enable

	delete_option( 'multstlo_settings' );
	delete_option( 'multstlo_db_version' );
	delete_option( 'multstlo_cache_version' );

	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'multstlo' );
	}
}

if ( is_multisite() ) {
	$multstlo_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $multstlo_site_ids as $multstlo_site_id ) {
		switch_to_blog( (int) $multstlo_site_id );
		multstlo_uninstall_site();
		restore_current_blog();
	}
} else {
	multstlo_uninstall_site();
}
