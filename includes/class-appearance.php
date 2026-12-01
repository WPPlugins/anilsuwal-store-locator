<?php
/**
 * Appearance: turns the Customization settings into CSS.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One place that maps Customization settings to CSS custom properties
 * and modifier classes. The frontend, store pages and the live
 * preview all read from here so they always match.
 */
class Appearance {

	/**
	 * Font stacks by setting value. "inherit" uses the theme font.
	 *
	 * @return array<string,string>
	 */
	public static function font_stacks() {
		return array(
			'system' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
			'serif'  => 'Georgia, "Times New Roman", Times, serif',
		);
	}

	/**
	 * Text sizes by setting value.
	 *
	 * @return array<string,string>
	 */
	public static function font_sizes() {
		return array(
			'small'  => '90%',
			'medium' => '100%',
			'large'  => '110%',
		);
	}

	/**
	 * CSS custom properties for a locator or store page.
	 *
	 * @param array|null $settings Settings (defaults to the saved ones).
	 * @return array<string,string> Property name => value.
	 */
	public static function vars( $settings = null ) {
		$settings = is_array( $settings ) ? $settings : Settings::all();
		$sizes    = self::font_sizes();
		$stacks   = self::font_stacks();

		$vars = array(
			'--multstlo-primary'      => $settings['primary_color'],
			'--multstlo-button'       => $settings['button_color'],
			'--multstlo-button-text'  => $settings['button_text_color'],
			'--multstlo-radius'       => max( 0, min( 24, (int) $settings['radius'] ) ) . 'px',
			'--multstlo-font-size'    => isset( $sizes[ $settings['font_size'] ] ) ? $sizes[ $settings['font_size'] ] : '100%',
			'--multstlo-title-weight' => (string) (int) $settings['title_weight'],
		);

		if ( ! $settings['inherit_text_color'] ) {
			$vars['--multstlo-text'] = $settings['text_color'];
		}
		if ( ! $settings['card_color_auto'] ) {
			$vars['--multstlo-card'] = $settings['card_color'];
		}
		if ( ! $settings['border_color_auto'] ) {
			$vars['--multstlo-border'] = $settings['border_color'];
		}
		if ( isset( $stacks[ $settings['font_family'] ] ) ) {
			$vars['--multstlo-font'] = $stacks[ $settings['font_family'] ];
		}

		/**
		 * Filters the CSS custom properties set on the locator and store pages.
		 *
		 * @param array $vars     Property name => value.
		 * @param array $settings Settings.
		 */
		return apply_filters( 'multstlo_style_vars', $vars, $settings );
	}

	/**
	 * Custom properties as an inline style string.
	 *
	 * @param array|null $settings Settings.
	 * @return string
	 */
	public static function style_attribute( $settings = null ) {
		$style = '';
		foreach ( self::vars( $settings ) as $name => $value ) {
			$style .= $name . ':' . $value . ';';
		}
		return $style;
	}

	/**
	 * Modifier classes for card, button, link, density and cluster styles.
	 *
	 * @param array|null $settings Settings.
	 * @return string Space-separated classes.
	 */
	public static function classes( $settings = null ) {
		$settings = is_array( $settings ) ? $settings : Settings::all();

		$classes = array(
			'multstlo-cards-' . sanitize_html_class( $settings['card_style'] ),
			'multstlo-buttons-' . sanitize_html_class( $settings['button_style'] ),
			'multstlo-actions-' . sanitize_html_class( $settings['action_style'] ),
			'multstlo-density-' . sanitize_html_class( $settings['density'] ),
		);
		if ( $settings['cluster_color'] ) {
			$classes[] = 'multstlo-cluster-primary';
		}

		return implode( ' ', $classes );
	}
}
