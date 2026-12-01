<?php
/**
 * Plugin Name:       Multiple Store Locator
 * Description:       A full store locator built on Leaflet and OpenStreetMap. No Google API key, no map billing.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Anil Suwal
 * Author URI:        https://profiles.wordpress.org/anilsuwal16/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       anilsuwal-store-locator
 * Domain Path:       /languages
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MULTSTLO_VERSION', '1.0.0' );
define( 'MULTSTLO_FILE', __FILE__ );
define( 'MULTSTLO_PATH', plugin_dir_path( __FILE__ ) );
define( 'MULTSTLO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader for the anilsuwal16\anilsuwalstorelocator namespace.
 *
 * For example, anilsuwal16\anilsuwalstorelocator\Admin\Store_List maps to includes/admin/class-store-list.php.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'anilsuwal16\\anilsuwalstorelocator\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class = array_pop( $parts );
		$dir   = '';

		foreach ( $parts as $part ) {
			$dir .= strtolower( str_replace( '_', '-', $part ) ) . '/';
		}

		$file = MULTSTLO_PATH . 'includes/' . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

require_once MULTSTLO_PATH . 'includes/functions.php';

register_activation_hook( __FILE__, array( 'anilsuwal16\\anilsuwalstorelocator\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'anilsuwal16\\anilsuwalstorelocator\\Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'anilsuwal16\\anilsuwalstorelocator\\Plugin', 'instance' ) );
