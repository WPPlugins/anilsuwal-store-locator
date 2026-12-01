<?php
/**
 * Elementor widget.
 *
 * Loaded only after Elementor has loaded, from Elementor::register_widget().
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Integrations;

use anilsuwal16\anilsuwalstorelocator\Frontend;
use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Settings;
use Elementor\Controls_Manager;
use Elementor\Widget_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multiple Store Locator widget with the same options as the shortcode.
 */
class Elementor_Widget extends Widget_Base {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'multstlo_store_locator';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Multiple Store Locator', 'anilsuwal-store-locator' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-google-maps';
	}

	/**
	 * Widget categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'store', 'locator', 'map', 'locations', 'leaflet' );
	}

	/**
	 * Scripts the widget needs.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'multstlo-frontend' );
	}

	/**
	 * Styles the widget needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'multstlo-frontend' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$categories = array( '' => __( 'All categories (visitor can choose)', 'anilsuwal-store-locator' ) );
		$terms      = get_terms(
			array(
				'taxonomy'   => Post_Types::CATEGORY,
				'hide_empty' => false,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[ $term->slug ] = $term->name;
			}
		}

		$radii = array( '' => __( 'Default', 'anilsuwal-store-locator' ) );
		$unit  = 'mi' === Settings::get( 'distance_unit' ) ? __( 'mi', 'anilsuwal-store-locator' ) : __( 'km', 'anilsuwal-store-locator' );
		foreach ( Settings::radius_options() as $radius ) {
			$radii[ (string) $radius ] = $radius . ' ' . $unit;
		}

		$this->start_controls_section(
			'multstlo_section',
			array(
				'label' => __( 'Multiple Store Locator', 'anilsuwal-store-locator' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'category',
			array(
				'label'   => __( 'Category', 'anilsuwal-store-locator' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $categories,
				'default' => '',
			)
		);

		$this->add_control(
			'radius',
			array(
				'label'   => __( 'Default radius', 'anilsuwal-store-locator' ),
				'type'    => Controls_Manager::SELECT,
				'options' => $radii,
				'default' => '',
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'anilsuwal-store-locator' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array_merge( array( '' => __( 'Default', 'anilsuwal-store-locator' ) ), Settings::layouts() ),
				'default' => '',
			)
		);

		$this->add_control(
			'height',
			array(
				'label'       => __( 'Map height', 'anilsuwal-store-locator' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => (string) Settings::get( 'map_height' ),
				'default'     => '',
			)
		);

		$this->add_control(
			'zoom',
			array(
				'label'   => __( 'Default zoom', 'anilsuwal-store-locator' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 19,
				'default' => '',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Frontend output.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();

		$html = Frontend::render(
			array(
				'category' => isset( $settings['category'] ) ? (string) $settings['category'] : '',
				'radius'   => isset( $settings['radius'] ) ? (string) $settings['radius'] : '',
				'layout'   => isset( $settings['layout'] ) ? (string) $settings['layout'] : '',
				'height'   => isset( $settings['height'] ) ? (string) $settings['height'] : '',
				'zoom'     => isset( $settings['zoom'] ) ? (string) $settings['zoom'] : '',
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by templates/locator.php, which escapes every value.
	}
}
