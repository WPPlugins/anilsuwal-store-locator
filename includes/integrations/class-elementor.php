<?php
/**
 * Elementor integration.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Multiple Store Locator widget when Elementor is active.
 */
class Elementor {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
	}

	/**
	 * Registers the widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public static function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once __DIR__ . '/class-elementor-widget.php';

		$widgets_manager->register( new Elementor_Widget() );
	}
}
