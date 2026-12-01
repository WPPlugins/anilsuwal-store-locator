<?php
/**
 * Settings page.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Settings;
use anilsuwal16\anilsuwalstorelocator\Tile_Styles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tabbed settings screen. Field definitions and sanitizing live in Settings;
 * this class only lays the fields out as rows (label column + controls).
 *
 * Styles are Tailwind utilities (tw- prefix) compiled into assets/css/admin.css.
 */
class Settings_Page {

	const SLUG = 'multstlo-settings';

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
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $tab Optional tab.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$args = array(
			'post_type' => Post_Types::POST_TYPE,
			'page'      => self::SLUG,
		);
		if ( $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'edit.php' ) );
	}

	/**
	 * Adds the submenu.
	 */
	public static function menu() {
		self::$hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=' . Post_Types::POST_TYPE,
			__( 'Multiple Store Locator Settings', 'anilsuwal-store-locator' ),
			__( 'Settings', 'anilsuwal-store-locator' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function current_tab() {
		$tabs = Settings::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Renders the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = self::current_tab();
		?>
		<div class="wrap">
			<div class="tw-flex tw-flex-col tw-gap-4">
				<h1 class="tw-m-0 tw-p-0"><?php esc_html_e( 'Multiple Store Locator Settings', 'anilsuwal-store-locator' ); ?></h1>
				<?php settings_errors(); ?>

				<nav class="tw-flex tw-flex-wrap tw-gap-1 tw-border-0 tw-border-b tw-border-solid tw-border-wp-line" aria-label="<?php esc_attr_e( 'Settings sections', 'anilsuwal-store-locator' ); ?>">
					<?php foreach ( Settings::tabs() as $tab => $label ) : ?>
						<?php $active = $tab === $current; ?>
						<a
							href="<?php echo esc_url( self::url( $tab ) ); ?>"
							class="tw--mb-px tw-border tw-border-solid tw-border-wp-line tw-px-3.5 tw-py-2 tw-text-wp-base tw-no-underline focus:tw-shadow-wp-selected <?php echo $active ? 'tw-border-b-white tw-bg-white tw-font-semibold tw-text-wp-ink' : 'tw-bg-wp-line-2 tw-text-wp-body hover:tw-bg-wp-subtle hover:tw-text-wp-ink'; ?>"
							<?php echo $active ? 'aria-current="page"' : ''; ?>
						><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>

				<form method="post" action="options.php" class="tw-flex tw-flex-col tw-gap-4">
					<?php settings_fields( Settings::GROUP ); ?>
					<input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[_tab]" value="<?php echo esc_attr( $current ); ?>">

					<section class="tw-border tw-border-solid tw-border-wp-line tw-bg-white tw-px-5 tw-pb-2 tw-pt-1">
						<?php call_user_func( array( __CLASS__, 'tab_' . $current ) ); ?>
					</section>

					<div><?php submit_button( __( 'Save Changes', 'anilsuwal-store-locator' ), 'primary', 'submit', false ); ?></div>
				</form>
			</div>
		</div>
		<?php
	}

	// Tabs.

	/**
	 * General tab.
	 */
	private static function tab_general() {
		self::row( __( 'Distance unit', 'anilsuwal-store-locator' ), self::radio( 'distance_unit', true ), '', 'distance_unit' );
		self::row( __( 'Radius options', 'anilsuwal-store-locator' ), self::text( 'radius_options', 'tw-w-[260px]', str_replace( ',', ', ', (string) Settings::get( 'radius_options' ) ) ), self::description( 'radius_options' ), 'radius_options' );
		self::row( __( 'Default radius', 'anilsuwal-store-locator' ), self::radius_select(), '', 'default_radius' );
		self::row( __( 'Max results', 'anilsuwal-store-locator' ), self::number( 'max_results', 'tw-w-[90px]' ), '', 'max_results' );
		self::row( __( 'Restrict search to countries', 'anilsuwal-store-locator' ), self::text( 'countries', 'tw-w-[360px] tw-max-w-full', str_replace( ',', ', ', (string) Settings::get( 'countries' ) ) ), self::description( 'countries' ), 'countries' );
		self::row( __( '"Get directions" opens', 'anilsuwal-store-locator' ), self::radio( 'directions_provider', false ), '', 'directions_provider' );
		self::row( __( 'Locator page', 'anilsuwal-store-locator' ), self::page_select( 'locator_page' ), self::description( 'locator_page' ), 'locator_page', true );
	}

	/**
	 * Map tab.
	 */
	private static function tab_map() {
		self::row( __( 'Map tiles', 'anilsuwal-store-locator' ), self::tile_cards(), __( 'No API key needed.', 'anilsuwal-store-locator' ), 'tile_style' );

		$center = '<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">'
			. self::number( 'default_lat', 'tw-w-[110px]', __( 'Latitude', 'anilsuwal-store-locator' ) )
			. self::number( 'default_lng', 'tw-w-[110px]', __( 'Longitude', 'anilsuwal-store-locator' ) )
			. '<button type="button" class="button" data-multstlo-pick aria-expanded="false" aria-controls="multstlo-pick-map">' . esc_html__( 'Pick on map', 'anilsuwal-store-locator' ) . '</button>'
			. '</div>'
			. '<div id="multstlo-pick-map" class="tw-mt-2 tw-h-[280px] tw-max-w-[560px] tw-rounded-wp-field tw-border tw-border-solid tw-border-wp-line" data-multstlo-pick-map hidden></div>';
		self::row( __( 'Default center', 'anilsuwal-store-locator' ), $center, '', '', false, 'default-center' );

		self::row(
			__( 'Default zoom', 'anilsuwal-store-locator' ),
			self::number( 'default_zoom', 'tw-w-[70px]' ) . ' <span class="tw-ml-1 tw-text-wp-xs tw-text-wp-muted">' . esc_html__( '1 (world) – 19 (street)', 'anilsuwal-store-locator' ) . '</span>',
			'',
			'default_zoom'
		);
		self::row( __( 'Map height', 'anilsuwal-store-locator' ), self::number( 'map_height', 'tw-w-[90px]' ) . ' <span>px</span>', '', 'map_height' );
		self::row( __( 'Locator width', 'anilsuwal-store-locator' ), self::select( 'locator_width' ), self::description( 'locator_width' ), 'locator_width' );
		self::row( __( 'Marker color', 'anilsuwal-store-locator' ), self::color( 'marker_color' ), '', 'marker_color' );
		self::row(
			__( 'Map behaviour', 'anilsuwal-store-locator' ),
			self::checkboxes( array( 'clustering', 'zoom_control', 'fullscreen', 'gesture_handling', 'scroll_lock', 'lazy_load', 'fit_bounds' ) ),
			__( 'Gesture handling takes priority over scroll lock when both are on.', 'anilsuwal-store-locator' ),
			'',
			true,
			'map-behaviour'
		);
	}

	/**
	 * Search & Results tab.
	 */
	private static function tab_search() {
		self::row( __( 'Layout', 'anilsuwal-store-locator' ), self::layout_cards(), '', '', false, 'layout' );
		self::row( __( 'Search controls', 'anilsuwal-store-locator' ), self::checkboxes( array( 'show_geolocation', 'show_category_filter', 'show_keyword_search', 'show_radius', 'show_sort' ) ), '', '', false, 'search-controls' );
		self::row( __( 'Default sort', 'anilsuwal-store-locator' ), self::select( 'default_sort' ), '', 'default_sort' );
		self::row(
			__( 'Results per load', 'anilsuwal-store-locator' ),
			self::number( 'results_per_page', 'tw-w-[70px]' ) . ' <span class="tw-ml-1 tw-text-wp-xs tw-text-wp-muted">' . esc_html__( 'then a "Load more" button', 'anilsuwal-store-locator' ) . '</span>',
			'',
			'results_per_page'
		);
		self::row( __( 'No results', 'anilsuwal-store-locator' ), self::checkboxes( array( 'nearest_fallback' ) ), '', '', false, 'no-results' );
		self::row(
			__( 'Popup and list show', 'anilsuwal-store-locator' ),
			self::checkboxes( array( 'show_address', 'show_distance', 'show_phone', 'show_email', 'show_hours_today', 'show_directions', 'show_whatsapp', 'show_website', 'show_status_badge' ), true ),
			'',
			'',
			false,
			'display'
		);

		self::row(
			__( 'Colors and fonts', 'anilsuwal-store-locator' ),
			'<a class="button" href="' . esc_url( Customize_Page::url() ) . '">' . esc_html__( 'Open Customization', 'anilsuwal-store-locator' ) . '</a>',
			__( 'Colors, fonts, card and button styles and marker shapes, with a live preview.', 'anilsuwal-store-locator' ),
			'',
			true,
			'colors'
		);
	}

	/**
	 * Store Pages & SEO tab.
	 */
	private static function tab_pages() {
		self::row( __( 'Store pages', 'anilsuwal-store-locator' ), self::checkboxes( array( 'single_pages' ) ), '', '', false, 'store-pages' );

		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$base = '<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-1">'
			. '<span class="tw-text-wp-xs tw-text-wp-muted">' . esc_html( $host . untrailingslashit( $path ) . '/' ) . '</span>'
			. self::text( 'store_slug', 'tw-w-[140px]' )
			. '<span class="tw-text-wp-xs tw-text-wp-muted">' . esc_html__( '/store-name/', 'anilsuwal-store-locator' ) . '</span>'
			. '</div>';
		self::row( __( 'URL base', 'anilsuwal-store-locator' ), $base, '', 'store_slug' );

		self::row( __( 'Page shows', 'anilsuwal-store-locator' ), self::checkboxes( array( 'single_show_map', 'single_show_contact', 'single_show_hours', 'single_show_directions' ) ), '', '', false, 'page-shows' );
		self::row( __( 'Schema', 'anilsuwal-store-locator' ), self::checkboxes( array( 'schema' ) ), __( 'Name, address, coordinates, phone and URL.', 'anilsuwal-store-locator' ), '', false, 'schema' );
		self::row( __( 'Sitemaps', 'anilsuwal-store-locator' ), self::checkboxes( array( 'sitemap' ) ), '', '', true, 'sitemaps' );
	}

	/**
	 * Store Fields tab.
	 */
	private static function tab_fields() {
		$html = '<div class="tw-flex tw-flex-col tw-gap-2.5">';
		for ( $i = 1; $i <= 3; $i++ ) {
			$html .= '<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3">'
				/* translators: %d: field number. */
				. self::text( 'custom_field_' . $i, 'tw-w-[220px]', null, sprintf( __( 'Field %d label', 'anilsuwal-store-locator' ), $i ) )
				. self::checkbox( 'custom_field_' . $i . '_list' )
				. self::checkbox( 'custom_field_' . $i . '_popup' )
				. '</div>';
		}
		$html .= '</div>';

		self::row(
			__( 'Additional fields', 'anilsuwal-store-locator' ),
			$html,
			__( 'Up to 3 text fields, such as "Parking". Fill in a label to turn a field on, or clear it to turn it off. Values are edited on each store.', 'anilsuwal-store-locator' ),
			'',
			true,
			'additional-fields'
		);
	}

	/**
	 * Privacy tab.
	 */
	private static function tab_privacy() {
		self::row( __( 'Map consent', 'anilsuwal-store-locator' ), self::checkboxes( array( 'require_consent' ) ), __( 'Nothing is sent to the tile server until then.', 'anilsuwal-store-locator' ), '', false, 'map-consent' );
		self::row( __( 'Consent message', 'anilsuwal-store-locator' ), self::textarea( 'consent_text', 'tw-h-[60px] tw-w-[460px] tw-max-w-full' ), '', 'consent_text' );
		self::row(
			__( 'Location', 'anilsuwal-store-locator' ),
			'<label class="tw-text-wp-sm"><input type="checkbox" checked disabled> ' . esc_html__( 'Ask for location only when "Use my location" is clicked', 'anilsuwal-store-locator' ) . '</label>',
			__( 'Always on: the browser asks for permission only after the visitor clicks the button.', 'anilsuwal-store-locator' ),
			'',
			false,
			'location'
		);

		$services = '<div class="tw-flex tw-flex-col tw-gap-1">'
			. '<span>' . esc_html__( 'Map tiles (OpenStreetMap, CARTO or Esri): visitor\'s browser, on every map view', 'anilsuwal-store-locator' ) . '</span>'
			. '<span>' . esc_html__( 'Nominatim geocoding: visitor searches and admin "Get coordinates", sent from this server', 'anilsuwal-store-locator' ) . '</span>'
			. '<span class="tw-text-wp-xs tw-text-wp-muted">' . esc_html__( 'Also listed in readme.txt and the privacy policy guide.', 'anilsuwal-store-locator' ) . '</span>'
			. '</div>';
		self::row( __( 'External services', 'anilsuwal-store-locator' ), $services, '', '', true );
	}

	/**
	 * Advanced tab.
	 */
	private static function tab_advanced() {
		self::row( __( 'Geocoding contact email', 'anilsuwal-store-locator' ), self::email( 'geocoder_email', 'tw-w-[280px] tw-max-w-full' ), self::description( 'geocoder_email' ), 'geocoder_email' );
		self::row(
			__( 'Cache search results', 'anilsuwal-store-locator' ),
			self::number( 'cache_hours', 'tw-w-[70px]' ) . ' <span>' . esc_html__( 'hours', 'anilsuwal-store-locator' ) . '</span>',
			__( 'Cleared automatically when a store changes. 0 turns caching off.', 'anilsuwal-store-locator' ),
			'cache_hours'
		);
		self::row( __( 'Assets', 'anilsuwal-store-locator' ), self::checkboxes( array( 'conditional_assets' ) ), '', '', false, 'assets' );
		self::row( __( 'Uninstall', 'anilsuwal-store-locator' ), self::checkboxes( array( 'delete_data' ) ), '', '', true, 'uninstall' );
	}

	// Layout helpers.

	/**
	 * Prints one settings row: a label column and a controls column.
	 *
	 * @param string $label    Row label.
	 * @param string $controls Escaped controls HTML.
	 * @param string $hint     Plain-text hint under the controls.
	 * @param string $field    Setting key whose input the label points to, or '' for a group.
	 * @param bool   $last     Last row in the panel (no divider).
	 * @param string $group_id ID suffix for grouped controls.
	 * @param bool   $compact  Narrow label column (two-column screens).
	 */
	public static function row( $label, $controls, $hint = '', $field = '', $last = false, $group_id = '', $compact = false ) {
		$label_id = 'multstlo-row-' . ( $field ? $field : $group_id );
		$columns  = $compact ? 'md:tw-grid-cols-[140px_minmax(0,1fr)] tw-gap-x-4 tw-py-3' : 'md:tw-grid-cols-[220px_minmax(0,1fr)] tw-gap-x-5 tw-py-3.5';
		?>
		<div class="tw-grid tw-grid-cols-1 tw-items-start tw-gap-y-2 tw-text-wp-sm <?php echo esc_attr( $columns ); ?> <?php echo $last ? '' : 'tw-border-0 tw-border-b tw-border-solid tw-border-wp-line-3'; ?>">
			<?php if ( $field ) : ?>
				<label id="<?php echo esc_attr( $label_id ); ?>" for="<?php echo esc_attr( 'multstlo-' . $field ); ?>" class="tw-pt-1.5 tw-font-semibold tw-text-wp-ink"><?php echo esc_html( $label ); ?></label>
			<?php else : ?>
				<span id="<?php echo esc_attr( $label_id ); ?>" class="tw-pt-1.5 tw-font-semibold tw-text-wp-ink"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
			<div <?php echo $field ? '' : 'role="group" aria-labelledby="' . esc_attr( $label_id ) . '"'; ?>>
				<?php echo $controls; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts by the helpers below. ?>
				<?php if ( $hint ) : ?>
					<p class="tw-mb-0 tw-mt-1 tw-text-wp-xs tw-text-wp-muted"><?php echo esc_html( $hint ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Field description from the schema.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function description( $key ) {
		$fields = Settings::fields();
		return isset( $fields[ $key ]['description'] ) ? $fields[ $key ]['description'] : '';
	}

	/**
	 * Input name for a setting.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function name( $key ) {
		return Settings::OPTION . '[' . $key . ']';
	}

	/**
	 * Text input.
	 *
	 * @param string      $key        Setting key.
	 * @param string      $classes    Width classes.
	 * @param string|null $value      Display value (defaults to the saved value).
	 * @param string      $aria_label Accessible label when there is no visible one.
	 * @return string
	 */
	public static function text( $key, $classes = '', $value = null, $aria_label = '' ) {
		return sprintf(
			'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="%4$s"%5$s>',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( null === $value ? (string) Settings::get( $key ) : $value ),
			esc_attr( $classes ),
			$aria_label ? ' aria-label="' . esc_attr( $aria_label ) . '"' : ''
		);
	}

	/**
	 * Email input.
	 *
	 * @param string $key     Setting key.
	 * @param string $classes Width classes.
	 * @return string
	 */
	private static function email( $key, $classes = '' ) {
		return sprintf(
			'<input type="email" id="%1$s" name="%2$s" value="%3$s" class="%4$s" placeholder="admin@example.com">',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) Settings::get( $key ) ),
			esc_attr( $classes )
		);
	}

	/**
	 * Number input.
	 *
	 * @param string $key        Setting key.
	 * @param string $classes    Width classes.
	 * @param string $aria_label Accessible label when there is no visible one.
	 * @return string
	 */
	public static function number( $key, $classes = '', $aria_label = '' ) {
		$fields = Settings::fields();
		$field  = $fields[ $key ];
		return sprintf(
			'<input type="number" id="%1$s" name="%2$s" value="%3$s" class="%4$s" min="%5$s" max="%6$s" step="%7$s"%8$s>',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) Settings::get( $key ) ),
			esc_attr( $classes ),
			esc_attr( isset( $field['min'] ) ? (string) $field['min'] : '' ),
			esc_attr( isset( $field['max'] ) ? (string) $field['max'] : '' ),
			esc_attr( isset( $field['step'] ) ? (string) $field['step'] : '1' ),
			$aria_label ? ' aria-label="' . esc_attr( $aria_label ) . '"' : ''
		);
	}

	/**
	 * Textarea.
	 *
	 * @param string $key     Setting key.
	 * @param string $classes Size classes.
	 * @return string
	 */
	public static function textarea( $key, $classes = '' ) {
		return sprintf(
			'<textarea id="%1$s" name="%2$s" class="%3$s">%4$s</textarea>',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( $classes ),
			esc_textarea( (string) Settings::get( $key ) )
		);
	}

	/**
	 * Select from the field's options.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function select( $key ) {
		$fields = Settings::fields();
		$value  = (string) Settings::get( $key );
		$html   = sprintf( '<select id="%1$s" name="%2$s">', esc_attr( 'multstlo-' . $key ), esc_attr( self::name( $key ) ) );
		foreach ( $fields[ $key ]['options'] as $option => $label ) {
			$html .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $option ), selected( $value, (string) $option, false ), esc_html( $label ) );
		}
		return $html . '</select>';
	}

	/**
	 * Radio buttons.
	 *
	 * @param string $key    Setting key.
	 * @param bool   $inline One line instead of stacked.
	 * @return string
	 */
	public static function radio( $key, $inline ) {
		$fields = Settings::fields();
		$value  = (string) Settings::get( $key );
		$html   = '<div id="' . esc_attr( 'multstlo-' . $key ) . '" class="tw-flex ' . ( $inline ? 'tw-flex-row tw-flex-wrap tw-gap-4 tw-pt-1.5' : 'tw-flex-col tw-gap-1.5 tw-pt-1.5' ) . '">';
		foreach ( $fields[ $key ]['options'] as $option => $label ) {
			$html .= sprintf(
				'<label><input type="radio" name="%1$s" value="%2$s"%3$s> %4$s</label>',
				esc_attr( self::name( $key ) ),
				esc_attr( $option ),
				checked( $value, (string) $option, false ),
				esc_html( $label )
			);
		}
		return $html . '</div>';
	}

	/**
	 * One checkbox with its label text.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function checkbox( $key ) {
		$fields = Settings::fields();
		return sprintf(
			'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> %4$s</label>',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			checked( (bool) Settings::get( $key ), true, false ),
			esc_html( isset( $fields[ $key ]['text'] ) ? $fields[ $key ]['text'] : '' )
		);
	}

	/**
	 * A group of checkboxes.
	 *
	 * @param string[] $keys   Setting keys.
	 * @param bool     $inline Wrap across the row instead of stacking.
	 * @return string
	 */
	public static function checkboxes( array $keys, $inline = false ) {
		$html = '<div class="tw-flex tw-pt-1.5 ' . ( $inline ? 'tw-flex-row tw-flex-wrap tw-gap-x-4 tw-gap-y-1.5' : 'tw-flex-col tw-gap-1.5' ) . '">';
		foreach ( $keys as $key ) {
			$html .= self::checkbox( $key );
		}
		return $html . '</div>';
	}

	/**
	 * Native color input with its hex value.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Visible label after the swatch, or '' to show the hex only.
	 * @return string
	 */
	public static function color( $key, $label = '' ) {
		$value = (string) Settings::get( $key );
		return sprintf(
			'<label class="tw-inline-flex tw-items-center tw-gap-2"><input type="color" id="%1$s" name="%2$s" value="%3$s" class="tw-h-8 tw-w-10 tw-cursor-pointer tw-p-0.5" data-multstlo-color%4$s><span data-multstlo-hex="%1$s">%5$s</span></label>',
			esc_attr( 'multstlo-' . $key ),
			esc_attr( self::name( $key ) ),
			esc_attr( $value ),
			$label ? '' : ' aria-label="' . esc_attr( self::field_label( $key ) ) . '"',
			esc_html( $label ? $label : $value )
		);
	}

	/**
	 * Schema label of a field.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function field_label( $key ) {
		$fields = Settings::fields();
		return isset( $fields[ $key ]['label'] ) ? $fields[ $key ]['label'] : $key;
	}

	/**
	 * Default radius dropdown built from the radius options.
	 *
	 * @return string
	 */
	private static function radius_select() {
		$value = (float) Settings::get( 'default_radius' );
		$radii = Settings::radius_options();
		if ( ! in_array( $value, $radii, true ) ) {
			$radii[] = $value;
			sort( $radii );
		}
		$unit = 'mi' === Settings::get( 'distance_unit' ) ? __( 'mi', 'anilsuwal-store-locator' ) : __( 'km', 'anilsuwal-store-locator' );

		$html = sprintf( '<select id="multstlo-default_radius" name="%s">', esc_attr( self::name( 'default_radius' ) ) );
		foreach ( $radii as $radius ) {
			$html .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $radius ),
				selected( $value, $radius, false ),
				esc_html( number_format_i18n( $radius, floor( $radius ) === $radius ? 0 : 1 ) . ' ' . $unit )
			);
		}
		return $html . '</select>';
	}

	/**
	 * Page dropdown.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private static function page_select( $key ) {
		return (string) wp_dropdown_pages(
			array(
				'name'              => esc_attr( self::name( $key ) ),
				'id'                => esc_attr( 'multstlo-' . $key ),
				'selected'          => (int) Settings::get( $key ),
				'show_option_none'  => esc_html__( '— Select a page —', 'anilsuwal-store-locator' ),
				'option_none_value' => '0',
				'echo'              => false,
			)
		);
	}

	/**
	 * Map tile choice as preview cards.
	 *
	 * @return string
	 */
	private static function tile_cards() {
		$value = (string) Settings::get( 'tile_style' );
		$html  = '<div class="tw-flex tw-flex-wrap tw-gap-2.5">';
		foreach ( Tile_Styles::all() as $id => $style ) {
			$swatch = isset( $style['swatch'] ) && sanitize_hex_color( $style['swatch'] ) ? $style['swatch'] : '#eef0e8';
			$html  .= sprintf(
				'<label class="%1$s"><span class="tw-block tw-h-[60px] tw-rounded-sm" style="background:%2$s" aria-hidden="true"></span><span><input type="radio" name="%3$s" value="%4$s"%5$s> %6$s</span></label>',
				esc_attr( self::card_classes( 'tw-w-[130px]' ) ),
				esc_attr( $swatch ),
				esc_attr( self::name( 'tile_style' ) ),
				esc_attr( $id ),
				checked( $value, $id, false ),
				esc_html( $style['label'] )
			);
		}
		return $html . '</div>';
	}

	/**
	 * Layout choice as preview cards.
	 *
	 * @return string
	 */
	private static function layout_cards() {
		$value    = (string) Settings::get( 'layout' );
		$previews = array(
			'list_left'  => '<span class="tw-flex tw-h-[60px] tw-gap-1" aria-hidden="true"><span class="tw-w-[35%] tw-bg-wp-line-2"></span><span class="tw-flex-1 tw-bg-wp-map-park"></span></span>',
			'list_below' => '<span class="tw-flex tw-h-[60px] tw-flex-col tw-gap-1" aria-hidden="true"><span class="tw-flex-1 tw-bg-wp-map-park"></span><span class="tw-h-[18px] tw-bg-wp-line-2"></span></span>',
		);

		$html = '<div class="tw-flex tw-flex-wrap tw-gap-2.5">';
		foreach ( Settings::layouts() as $id => $label ) {
			$html .= sprintf(
				'<label class="%1$s">%2$s<span><input type="radio" name="%3$s" value="%4$s"%5$s> %6$s</span></label>',
				esc_attr( self::card_classes( 'tw-w-[170px]' ) ),
				isset( $previews[ $id ] ) ? $previews[ $id ] : '',
				esc_attr( self::name( 'layout' ) ),
				esc_attr( $id ),
				checked( $value, $id, false ),
				esc_html( $label )
			);
		}
		return $html . '</div>';
	}

	/**
	 * Classes for a selectable preview card.
	 *
	 * @param string $width Width class.
	 * @return string
	 */
	private static function card_classes( $width ) {
		return $width . ' tw-flex tw-cursor-pointer tw-flex-col tw-gap-1.5 tw-rounded-wp-field tw-border tw-border-solid tw-border-wp-line tw-bg-white tw-p-2 tw-text-wp-xs hover:tw-border-wp-field focus-within:tw-shadow-wp-selected has-[:checked]:tw-border-wp-blue has-[:checked]:tw-shadow-wp-selected';
	}
}
