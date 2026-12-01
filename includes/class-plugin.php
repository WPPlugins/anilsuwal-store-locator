<?php
/**
 * Main plugin bootstrap.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires every component to WordPress.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the plugin instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers hooks.
	 */
	private function __construct() {
		add_action( 'init', array( Installer::class, 'maybe_install' ), 1 );
		add_filter( 'wpmu_drop_tables', array( Installer::class, 'drop_tables_on_site_delete' ) );

		Settings::init();
		Post_Types::init();
		Geo_Index::init();
		Cache::init();
		Rest_Api::init();
		Frontend::init();
		Single_Store::init();
		Seo::init();
		Block::init();
		Multilingual::init();
		Integrations\Elementor::init();

		if ( is_admin() ) {
			Admin\Admin::init();
			Admin\Settings_Page::init();
			Admin\Customize_Page::init();
			Admin\Tools_Page::init();
			Admin\Help_Page::init();
			Admin\Store_Meta_Boxes::init();
			Admin\Store_List::init();
		}

		/**
		 * Fires after the plugin has loaded all of its components.
		 */
		do_action( 'multstlo_loaded' );
	}
}
