<?php
/**
 * Customization page with live preview.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Appearance;
use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multiple Store Locator → Customization: colors, typography, shapes, buttons,
 * and markers, with a live preview that uses the real frontend
 * stylesheet inside an isolated frame.
 */
class Customize_Page {

	const SLUG         = 'multstlo-customize';
	const RESET_ACTION = 'multstlo_reset_customization';

	/**
	 * Hook suffix returned by add_submenu_page().
	 *
	 * @var string
	 */
	public static $hook_suffix = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 15 );
		add_action( 'admin_post_' . self::RESET_ACTION, array( __CLASS__, 'reset' ) );
	}

	/**
	 * Page URL.
	 *
	 * @return string
	 */
	public static function url() {
		return add_query_arg(
			array(
				'post_type' => Post_Types::POST_TYPE,
				'page'      => self::SLUG,
			),
			admin_url( 'edit.php' )
		);
	}

	/**
	 * Adds the submenu right after Settings.
	 */
	public static function menu() {
		self::$hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=' . Post_Types::POST_TYPE,
			__( 'Multiple Store Locator Customization', 'anilsuwal-store-locator' ),
			__( 'Customization', 'anilsuwal-store-locator' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Setting keys on this page.
	 *
	 * @return string[]
	 */
	public static function keys() {
		$keys = array();
		foreach ( Settings::fields() as $key => $field ) {
			if ( in_array( 'customize', (array) $field['tab'], true ) ) {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * Resets every Customization setting to its default.
	 */
	public static function reset() {
		check_admin_referer( self::RESET_ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'anilsuwal-store-locator' ), '', array( 'response' => 403 ) );
		}

		$defaults = Settings::defaults();
		$values   = array();
		foreach ( self::keys() as $key ) {
			$values[ $key ] = $defaults[ $key ];
		}

		// Saved through the normal sanitize callback.
		update_option( Settings::OPTION, $values );

		wp_safe_redirect( add_query_arg( 'multstlo_reset', '1', self::url() ) );
		exit;
	}

	/**
	 * A color input with an "automatic / theme" checkbox next to it.
	 *
	 * @param string $color_key Color setting.
	 * @param string $auto_key  Checkbox setting.
	 * @return string
	 */
	private static function color_with_auto( $color_key, $auto_key ) {
		return '<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-x-4 tw-gap-y-2">'
			. Settings_Page::color( $color_key )
			. Settings_Page::checkbox( $auto_key )
			. '</div>';
	}

	/**
	 * Section wrapper start.
	 *
	 * @param string $id    Section ID.
	 * @param string $title Heading.
	 */
	private static function section_start( $id, $title ) {
		printf(
			'<section id="%1$s" class="tw-border tw-border-solid tw-border-wp-line tw-bg-white" aria-labelledby="%1$s-title"><h2 id="%1$s-title" class="tw-m-0 tw-border-0 tw-border-b tw-border-solid tw-border-wp-line-2 tw-px-3.5 tw-py-2.5 tw-text-wp-base tw-font-semibold">%2$s</h2><div class="tw-px-3.5 tw-pb-1">',
			esc_attr( 'multstlo-customize-' . $id ),
			esc_html( $title )
		);
	}

	/**
	 * Section wrapper end.
	 */
	private static function section_end() {
		echo '</div></section>';
	}

	/**
	 * Renders the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$reset  = ! empty( $_GET['multstlo_reset'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$radius = (int) Settings::get( 'radius' );
		?>
		<div class="wrap">
			<div class="tw-flex tw-flex-col tw-gap-4">
				<div class="tw-flex tw-flex-col tw-gap-1">
					<h1 class="tw-m-0 tw-p-0"><?php esc_html_e( 'Customization', 'anilsuwal-store-locator' ); ?></h1>
					<p class="tw-m-0 tw-text-wp-sm tw-text-wp-muted"><?php esc_html_e( 'Change how the store locator and store pages look. The preview updates as you go; click Save Changes to publish.', 'anilsuwal-store-locator' ); ?></p>
				</div>

				<?php settings_errors(); ?>
				<?php if ( $reset ) : ?>
					<div class="notice notice-success is-dismissible tw-m-0"><p><?php esc_html_e( 'Customization reset to the defaults.', 'anilsuwal-store-locator' ); ?></p></div>
				<?php endif; ?>

				<div class="tw-grid tw-grid-cols-1 tw-items-start tw-gap-5 xl:tw-grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
					<form method="post" action="options.php" id="multstlo-customize-form" class="tw-flex tw-min-w-0 tw-flex-col tw-gap-4">
						<?php settings_fields( Settings::GROUP ); ?>
						<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_tab]" value="customize">

						<?php
						self::section_start( 'colors', __( 'Colors', 'anilsuwal-store-locator' ) );
						Settings_Page::row( __( 'Primary', 'anilsuwal-store-locator' ), Settings_Page::color( 'primary_color' ), Settings_Page::description( 'primary_color' ), '', false, 'primary-color', true );
						Settings_Page::row(
							__( 'Buttons', 'anilsuwal-store-locator' ),
							'<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-x-5 tw-gap-y-2">' . Settings_Page::color( 'button_color', __( 'Background', 'anilsuwal-store-locator' ) ) . Settings_Page::color( 'button_text_color', __( 'Text', 'anilsuwal-store-locator' ) ) . '</div>',
							'',
							'',
							false,
							'button-colors',
							true
						);
						Settings_Page::row( __( 'Text', 'anilsuwal-store-locator' ), self::color_with_auto( 'text_color', 'inherit_text_color' ), '', '', false, 'text-color', true );
						Settings_Page::row( __( 'Result cards', 'anilsuwal-store-locator' ), self::color_with_auto( 'card_color', 'card_color_auto' ), '', '', false, 'card-color', true );
						Settings_Page::row( __( 'Borders', 'anilsuwal-store-locator' ), self::color_with_auto( 'border_color', 'border_color_auto' ), '', '', true, 'border-color', true );
						self::section_end();

						self::section_start( 'typography', __( 'Typography', 'anilsuwal-store-locator' ) );
						Settings_Page::row( __( 'Font', 'anilsuwal-store-locator' ), Settings_Page::select( 'font_family' ), __( 'The theme font matches the rest of your site.', 'anilsuwal-store-locator' ), 'font_family', false, '', true );
						Settings_Page::row( __( 'Text size', 'anilsuwal-store-locator' ), Settings_Page::select( 'font_size' ), '', 'font_size', false, '', true );
						Settings_Page::row( __( 'Store names', 'anilsuwal-store-locator' ), Settings_Page::select( 'title_weight' ), '', 'title_weight', true, '', true );
						self::section_end();

						self::section_start( 'shape', __( 'Shape and layout', 'anilsuwal-store-locator' ) );
						Settings_Page::row(
							__( 'Corner radius', 'anilsuwal-store-locator' ),
							sprintf(
								'<div class="tw-flex tw-items-center tw-gap-3 tw-pt-1"><input type="range" id="multstlo-radius" name="%1$s" value="%2$d" min="0" max="24" step="1" class="tw-w-[220px] tw-max-w-full" aria-describedby="multstlo-radius-value"><output id="multstlo-radius-value" for="multstlo-radius" class="tw-tabular-nums" data-multstlo-radius-output>%2$dpx</output></div>',
								esc_attr( Settings::OPTION . '[radius]' ),
								(int) $radius
							),
							'',
							'radius',
							false,
							'',
							true
						);
						Settings_Page::row( __( 'Result cards', 'anilsuwal-store-locator' ), Settings_Page::radio( 'card_style', true ), '', '', false, 'card-style', true );
						Settings_Page::row( __( 'Spacing', 'anilsuwal-store-locator' ), Settings_Page::radio( 'density', true ), '', '', true, 'density', true );
						self::section_end();

						self::section_start( 'buttons', __( 'Buttons and links', 'anilsuwal-store-locator' ) );
						Settings_Page::row( __( 'Buttons', 'anilsuwal-store-locator' ), Settings_Page::radio( 'button_style', true ), '', '', false, 'button-style', true );
						Settings_Page::row( __( 'Result links', 'anilsuwal-store-locator' ), Settings_Page::radio( 'action_style', true ), __( 'Directions, Call, Email and the other links under each result.', 'anilsuwal-store-locator' ), '', true, 'action-style', true );
						self::section_end();

						self::section_start( 'markers', __( 'Map markers', 'anilsuwal-store-locator' ) );
						Settings_Page::row( __( 'Color', 'anilsuwal-store-locator' ), Settings_Page::color( 'marker_color' ), '', '', false, 'marker-color', true );
						Settings_Page::row( __( 'Shape', 'anilsuwal-store-locator' ), Settings_Page::radio( 'marker_style', true ), '', '', false, 'marker-style', true );
						Settings_Page::row( __( 'Size', 'anilsuwal-store-locator' ), Settings_Page::radio( 'marker_size', true ), '', '', false, 'marker-size', true );
						Settings_Page::row( __( 'Clusters', 'anilsuwal-store-locator' ), Settings_Page::checkboxes( array( 'cluster_color' ) ), '', '', true, 'clusters', true );
						self::section_end();
						?>

						<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3">
							<?php submit_button( __( 'Save Changes', 'anilsuwal-store-locator' ), 'primary', 'submit', false ); ?>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', self::RESET_ACTION, admin_url( 'admin-post.php' ) ), self::RESET_ACTION ) ); ?>" data-multstlo-reset><?php esc_html_e( 'Reset to defaults', 'anilsuwal-store-locator' ); ?></a>
						</div>
					</form>

					<aside class="tw-flex tw-min-w-0 tw-flex-col tw-border tw-border-solid tw-border-wp-line tw-bg-white xl:tw-sticky xl:tw-top-12" aria-labelledby="multstlo-preview-title">
						<div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-2 tw-border-0 tw-border-b tw-border-solid tw-border-wp-line-2 tw-px-3.5 tw-py-2">
							<h2 id="multstlo-preview-title" class="tw-m-0 tw-text-wp-base tw-font-semibold"><?php esc_html_e( 'Live preview', 'anilsuwal-store-locator' ); ?></h2>
							<div class="tw-flex tw-flex-wrap tw-gap-2">
								<div class="tw-inline-flex" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'anilsuwal-store-locator' ); ?>">
									<button type="button" class="button button-small" data-multstlo-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'anilsuwal-store-locator' ); ?></button>
									<button type="button" class="button button-small" data-multstlo-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'anilsuwal-store-locator' ); ?></button>
								</div>
								<div class="tw-inline-flex" role="group" aria-label="<?php esc_attr_e( 'Preview page background', 'anilsuwal-store-locator' ); ?>">
									<button type="button" class="button button-small" data-multstlo-scheme="light" aria-pressed="true"><?php esc_html_e( 'Light page', 'anilsuwal-store-locator' ); ?></button>
									<button type="button" class="button button-small" data-multstlo-scheme="dark" aria-pressed="false"><?php esc_html_e( 'Dark page', 'anilsuwal-store-locator' ); ?></button>
								</div>
							</div>
						</div>
						<div class="tw-relative tw-overflow-hidden tw-bg-wp-subtle" data-multstlo-preview-stage>
							<iframe id="multstlo-preview-frame" title="<?php esc_attr_e( 'Live preview of the store locator', 'anilsuwal-store-locator' ); ?>" class="tw-block tw-border-0 tw-bg-white" tabindex="-1"></iframe>
						</div>
						<p class="tw-m-0 tw-px-3.5 tw-py-2 tw-text-wp-xs tw-text-wp-muted"><?php esc_html_e( 'Sample stores on a placeholder map. Your theme\'s font and page background may differ.', 'anilsuwal-store-locator' ); ?></p>
					</aside>
				</div>
			</div>
		</div>

		<template id="multstlo-preview-markup">
			<?php self::preview_markup(); ?>
		</template>
		<?php
	}

	/**
	 * Sample locator markup for the preview. Same classes as the frontend.
	 */
	private static function preview_markup() {
		$unit   = 'mi' === Settings::get( 'distance_unit' ) ? __( 'mi', 'anilsuwal-store-locator' ) : __( 'km', 'anilsuwal-store-locator' );
		$stores = array(
			array(
				'name'     => 'Thamel Store',
				'distance' => '0.8',
				'address'  => 'Thamel Marg, Kathmandu 44600, Nepal',
				/* translators: %s: today's opening hours. */
				'hours'    => sprintf( __( 'Today: %s', 'anilsuwal-store-locator' ), '10:00 am – 7:00 pm' ),
				'status'   => '',
				'field'    => array( __( 'Parking', 'anilsuwal-store-locator' ), 'Street parking' ),
				'active'   => true,
			),
			array(
				'name'     => 'Patan Branch',
				'distance' => '4.6',
				'address'  => 'Mangal Bazar, Lalitpur 44700, Nepal',
				/* translators: %s: today's opening hours. */
				'hours'    => sprintf( __( 'Today: %s', 'anilsuwal-store-locator' ), '9:00 am – 6:00 pm' ),
				'status'   => '',
				'field'    => null,
				'active'   => false,
			),
			array(
				'name'     => 'Bhaktapur Outlet',
				'distance' => '12',
				'address'  => 'Durbar Square, Bhaktapur 44800, Nepal',
				'hours'    => __( 'Closed today', 'anilsuwal-store-locator' ),
				'status'   => __( 'Temporarily closed', 'anilsuwal-store-locator' ),
				'field'    => null,
				'active'   => false,
			),
		);
		?>
		<div class="multstlo-locator multstlo-layout-list_left" data-multstlo-preview-root>
			<form class="multstlo-search">
				<div class="multstlo-field multstlo-field-address">
					<label for="preview-address"><?php esc_html_e( 'Location', 'anilsuwal-store-locator' ); ?></label>
					<div class="multstlo-input-group">
						<input type="search" id="preview-address" class="multstlo-input" value="Kathmandu">
						<button type="button" class="multstlo-locate" aria-label="<?php esc_attr_e( 'Use my location', 'anilsuwal-store-locator' ); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm8.94 3A9 9 0 0 0 13 3.06V1h-2v2.06A9 9 0 0 0 3.06 11H1v2h2.06A9 9 0 0 0 11 20.94V23h2v-2.06A9 9 0 0 0 20.94 13H23v-2h-2.06zM12 19a7 7 0 1 1 0-14 7 7 0 0 1 0 14z"/></svg></button>
					</div>
				</div>
				<div class="multstlo-field multstlo-field-radius">
					<label for="preview-radius"><?php esc_html_e( 'Radius', 'anilsuwal-store-locator' ); ?></label>
					<select id="preview-radius" class="multstlo-select"><option><?php echo esc_html( '25 ' . $unit ); ?></option></select>
				</div>
				<div class="multstlo-field multstlo-field-category">
					<label for="preview-category"><?php esc_html_e( 'Category', 'anilsuwal-store-locator' ); ?></label>
					<select id="preview-category" class="multstlo-select"><option><?php esc_html_e( 'All categories', 'anilsuwal-store-locator' ); ?></option></select>
				</div>
				<div class="multstlo-field multstlo-field-submit">
					<button type="button" class="multstlo-button"><?php esc_html_e( 'Search', 'anilsuwal-store-locator' ); ?></button>
				</div>
			</form>
			<div class="multstlo-body">
				<div class="multstlo-results">
					<div class="multstlo-results-header">
						<p class="multstlo-status">
							<?php
							/* translators: %d: number of stores. */
							echo esc_html( sprintf( __( 'Stores found: %d', 'anilsuwal-store-locator' ), 3 ) );
							?>
						</p>
					</div>
					<ol class="multstlo-list">
						<?php foreach ( $stores as $store ) : ?>
							<li class="multstlo-item<?php echo $store['active'] ? ' is-active' : ''; ?>">
								<div class="multstlo-item-head">
									<h3 class="multstlo-item-title"><button type="button" class="multstlo-item-name"><?php echo esc_html( $store['name'] ); ?></button></h3>
									<span class="multstlo-distance"><?php echo esc_html( $store['distance'] . ' ' . $unit ); ?></span>
								</div>
								<?php if ( $store['status'] ) : ?>
									<span class="multstlo-badge multstlo-badge-temporarily_closed"><?php echo esc_html( $store['status'] ); ?></span>
								<?php endif; ?>
								<p class="multstlo-item-address"><?php echo esc_html( $store['address'] ); ?></p>
								<p class="multstlo-item-hours"><?php echo esc_html( $store['hours'] ); ?></p>
								<?php if ( $store['field'] ) : ?>
									<dl class="multstlo-item-fields"><div><dt><?php echo esc_html( $store['field'][0] ); ?></dt><dd><?php echo esc_html( $store['field'][1] ); ?></dd></div></dl>
								<?php endif; ?>
								<div class="multstlo-actions">
									<a class="multstlo-action" href="#"><?php esc_html_e( 'Directions', 'anilsuwal-store-locator' ); ?></a>
									<a class="multstlo-action" href="#"><?php esc_html_e( 'Call', 'anilsuwal-store-locator' ); ?></a>
									<a class="multstlo-action" href="#"><?php esc_html_e( 'Store details', 'anilsuwal-store-locator' ); ?></a>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
					<button type="button" class="multstlo-button multstlo-load-more"><?php esc_html_e( 'Load more', 'anilsuwal-store-locator' ); ?></button>
				</div>
				<div class="multstlo-map-wrap">
					<div class="multstlo-map multstlo-preview-map leaflet-container">
						<div class="leaflet-top leaflet-left">
							<div class="leaflet-control-zoom leaflet-bar leaflet-control">
								<a class="leaflet-control-zoom-in" href="#" role="button" aria-label="<?php esc_attr_e( 'Zoom in', 'anilsuwal-store-locator' ); ?>">+</a>
								<a class="leaflet-control-zoom-out" href="#" role="button" aria-label="<?php esc_attr_e( 'Zoom out', 'anilsuwal-store-locator' ); ?>">−</a>
							</div>
						</div>
						<span class="multstlo-preview-marker multstlo-marker is-active" data-multstlo-preview-marker style="left:38%;top:42%"></span>
						<span class="multstlo-preview-marker multstlo-marker" data-multstlo-preview-marker style="left:58%;top:66%"></span>
						<span class="multstlo-preview-marker multstlo-marker" data-multstlo-preview-marker style="left:24%;top:72%"></span>
						<div class="multstlo-preview-cluster marker-cluster marker-cluster-small" style="left:72%;top:26%"><div><span>4</span></div></div>
						<div class="leaflet-popup multstlo-preview-popup" style="left:38%;top:42%">
							<div class="leaflet-popup-content-wrapper">
								<div class="leaflet-popup-content">
									<div class="multstlo-popup">
										<p class="multstlo-popup-title"><a href="#">Thamel Store</a></p>
										<p class="multstlo-popup-address">Thamel Marg, Kathmandu 44600, Nepal</p>
										<div class="multstlo-actions"><a class="multstlo-action" href="#"><?php esc_html_e( 'Directions', 'anilsuwal-store-locator' ); ?></a><a class="multstlo-action" href="#"><?php esc_html_e( 'Call', 'anilsuwal-store-locator' ); ?></a></div>
									</div>
								</div>
							</div>
							<div class="leaflet-popup-tip-container"><div class="leaflet-popup-tip"></div></div>
						</div>
						<div class="leaflet-bottom leaflet-right"><div class="leaflet-control-attribution leaflet-control"><?php esc_html_e( 'Placeholder map', 'anilsuwal-store-locator' ); ?></div></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Data for admin-customize.js.
	 *
	 * @return array
	 */
	public static function script_data() {
		$vendor = MULTSTLO_URL . 'assets/vendor/';
		return array(
			'styles'  => array(
				$vendor . 'leaflet/leaflet.css?ver=1.9.4',
				$vendor . 'leaflet-markercluster/MarkerCluster.css?ver=1.5.3',
				$vendor . 'leaflet-markercluster/MarkerCluster.Default.css?ver=1.5.3',
				MULTSTLO_URL . 'assets/css/frontend.css?ver=' . MULTSTLO_VERSION,
			),
			'fonts'   => Appearance::font_stacks(),
			'sizes'   => Appearance::font_sizes(),
			'lang'    => get_bloginfo( 'language' ),
			'rtl'     => is_rtl(),
			'confirm' => __( 'Reset every Customization setting to its default?', 'anilsuwal-store-locator' ),
		);
	}
}
