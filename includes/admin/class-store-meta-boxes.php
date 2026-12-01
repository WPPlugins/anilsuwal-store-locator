<?php
/**
 * Store edit screen meta boxes.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Geocoder;
use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Settings;
use anilsuwal16\anilsuwalstorelocator\Store;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Location (address + map picker), Contact, Description, Opening hours and
 * Additional fields boxes, the store status in the Publish box, and the
 * per-store shortcode box.
 */
class Store_Meta_Boxes {

	const NONCE_ACTION = 'multstlo_save_store';
	const NONCE_NAME   = 'multstlo_store_nonce';

	/**
	 * Shared classes for a field label wrapping its input.
	 */
	const FIELD = 'tw-flex tw-flex-col tw-gap-1 tw-text-wp-sm tw-font-semibold tw-text-wp-ink';

	/**
	 * Shared classes for text inputs.
	 */
	const INPUT = 'tw-w-full tw-px-2 tw-py-1.5 tw-font-normal tw-leading-normal';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Post_Types::POST_TYPE, array( __CLASS__, 'add' ) );
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'render_status' ) );
		add_action( 'save_post_' . Post_Types::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'missing_coordinates_notice' ) );
	}

	/**
	 * Title placeholder.
	 *
	 * @param string  $text Placeholder.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		return Post_Types::POST_TYPE === $post->post_type ? __( 'Store name', 'anilsuwal-store-locator' ) : $text;
	}

	/**
	 * Adds the boxes.
	 */
	public static function add() {
		$type = Post_Types::POST_TYPE;

		add_meta_box( 'multstlo-location', __( 'Location', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_location' ), $type, 'normal', 'high' );
		add_meta_box( 'multstlo-contact', __( 'Contact', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_contact' ), $type, 'normal', 'high' );
		add_meta_box( 'multstlo-description', __( 'Description', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_description' ), $type, 'normal', 'high' );
		add_meta_box( 'multstlo-hours', __( 'Opening hours', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_hours' ), $type, 'normal', 'default' );
		add_meta_box( 'multstlo-special-hours', __( 'Holiday hours', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_special_hours' ), $type, 'normal', 'default' );

		if ( Settings::custom_fields() ) {
			add_meta_box( 'multstlo-custom', __( 'Additional fields', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_custom' ), $type, 'normal', 'default' );
		}

		add_meta_box( 'multstlo-shortcode', __( 'Shortcode for this store', 'anilsuwal-store-locator' ), array( __CLASS__, 'render_shortcode' ), $type, 'side', 'low' );
	}

	/**
	 * A labelled text input bound to a store meta field.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $field   Field name.
	 * @param string $label   Label.
	 * @param string $type    Input type.
	 * @param string $extra   Extra classes on the label.
	 * @param string $attrs   Extra input attributes (already escaped).
	 */
	private static function input( $post_id, $field, $label, $type = 'text', $extra = '', $attrs = '' ) {
		printf(
			'<label class="%1$s"><span>%2$s</span><input type="%3$s" id="%4$s" name="multstlo[%5$s]" value="%6$s" class="%7$s" %8$s></label>',
			esc_attr( trim( self::FIELD . ' ' . $extra ) ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( 'multstlo_' . $field ),
			esc_attr( $field ),
			esc_attr( (string) Store::meta( $post_id, $field ) ),
			esc_attr( self::INPUT ),
			$attrs // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Literal attributes from this class.
		);
	}

	/**
	 * Location box: address, geocoding and the map picker.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_location( $post ) {
		?>
		<div class="tw-flex tw-flex-col tw-gap-3 tw-pt-1.5">
			<div class="tw-grid tw-grid-cols-1 tw-gap-3 sm:tw-grid-cols-2">
				<?php
				self::input( $post->ID, 'street', __( 'Street address', 'anilsuwal-store-locator' ), 'text', 'sm:tw-col-span-2', 'autocomplete="street-address"' );
				self::input( $post->ID, 'city', __( 'City', 'anilsuwal-store-locator' ), 'text', '', 'autocomplete="address-level2"' );
				self::input( $post->ID, 'state', __( 'State / Region', 'anilsuwal-store-locator' ), 'text', '', 'autocomplete="address-level1"' );
				self::input( $post->ID, 'zip', __( 'ZIP / Postcode', 'anilsuwal-store-locator' ), 'text', '', 'autocomplete="postal-code"' );
				self::input( $post->ID, 'country', __( 'Country', 'anilsuwal-store-locator' ), 'text', '', 'autocomplete="country-name"' );
				?>
			</div>

			<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-3">
				<button type="button" class="button button-primary" id="multstlo-geocode"><?php esc_html_e( 'Get coordinates from address', 'anilsuwal-store-locator' ); ?></button>
				<span id="multstlo-geocode-status" class="tw-text-wp-xs tw-text-wp-muted" role="status" aria-live="polite"></span>
			</div>

			<div
				id="multstlo-map-picker"
				class="tw-relative tw-z-0 tw-h-[320px] tw-cursor-crosshair tw-overflow-hidden tw-rounded-wp-field tw-border tw-border-solid tw-border-wp-line tw-bg-wp-map"
				role="application"
				aria-label="<?php esc_attr_e( 'Map for setting the store location', 'anilsuwal-store-locator' ); ?>"
			></div>

			<div class="tw-grid tw-grid-cols-1 tw-items-end tw-gap-3 sm:tw-grid-cols-3">
				<?php
				self::input( $post->ID, 'lat', __( 'Latitude', 'anilsuwal-store-locator' ), 'text', '', 'inputmode="decimal"' );
				self::input( $post->ID, 'lng', __( 'Longitude', 'anilsuwal-store-locator' ), 'text', '', 'inputmode="decimal"' );
				?>
				<span class="tw-pb-1 tw-text-wp-xs tw-text-wp-muted"><?php esc_html_e( 'Drag the pin or click the map to fine-tune. The fields update as you move it.', 'anilsuwal-store-locator' ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Contact box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_contact( $post ) {
		echo '<div class="tw-grid tw-grid-cols-1 tw-gap-3 tw-pt-1.5 sm:tw-grid-cols-2">';
		self::input( $post->ID, 'phone', __( 'Phone', 'anilsuwal-store-locator' ), 'tel', '', 'autocomplete="tel"' );
		self::input( $post->ID, 'email', __( 'Email', 'anilsuwal-store-locator' ), 'email', '', 'autocomplete="email"' );
		self::input( $post->ID, 'website', __( 'Website', 'anilsuwal-store-locator' ), 'url', '', 'placeholder="https://"' );
		self::input( $post->ID, 'whatsapp', __( 'WhatsApp number', 'anilsuwal-store-locator' ), 'tel', '', 'placeholder="' . esc_attr__( 'With country code, e.g. +977 98XXXXXXXX', 'anilsuwal-store-locator' ) . '"' );
		echo '</div>';
	}

	/**
	 * Description box. The textarea is named "content", so WordPress saves it
	 * as the post content (shown on the store page).
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_description( $post ) {
		printf(
			'<div class="tw-pt-1.5"><textarea id="multstlo-description" name="content" rows="5" class="tw-h-[100px] tw-w-full tw-p-2 tw-text-wp-sm" aria-label="%1$s">%2$s</textarea></div>',
			esc_attr__( 'Store description', 'anilsuwal-store-locator' ),
			esc_textarea( $post->post_content )
		);
	}

	/**
	 * Opening hours box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_hours( $post ) {
		$hours = Store::sanitize_hours( Store::meta( $post->ID, 'hours' ) );
		$grid  = 'tw-grid tw-grid-cols-[minmax(90px,120px)_70px_minmax(110px,150px)_minmax(110px,150px)] tw-items-center tw-gap-3';
		?>
		<div class="multstlo-hours-table tw-flex tw-flex-col tw-pt-1">
			<div class="<?php echo esc_attr( $grid ); ?> tw-py-1.5 tw-text-wp-xs tw-font-semibold tw-text-wp-muted" aria-hidden="true">
				<span><?php esc_html_e( 'Day', 'anilsuwal-store-locator' ); ?></span>
				<span><?php esc_html_e( 'Closed', 'anilsuwal-store-locator' ); ?></span>
				<span><?php esc_html_e( 'Opens', 'anilsuwal-store-locator' ); ?></span>
				<span><?php esc_html_e( 'Closes', 'anilsuwal-store-locator' ); ?></span>
			</div>
			<?php foreach ( Store::days() as $day => $label ) : ?>
				<?php
				$row = $hours[ $day ];
				/* translators: %s: day of the week. */
				$closed_label = sprintf( __( 'Closed on %s', 'anilsuwal-store-locator' ), $label );
				/* translators: %s: day of the week. */
				$open_label = sprintf( __( '%s opening time', 'anilsuwal-store-locator' ), $label );
				/* translators: %s: day of the week. */
				$close_label = sprintf( __( '%s closing time', 'anilsuwal-store-locator' ), $label );
				?>
				<div class="<?php echo esc_attr( $grid ); ?> tw-border-0 tw-border-t tw-border-solid tw-border-wp-line-3 tw-py-1 tw-text-wp-sm" data-multstlo-day="<?php echo esc_attr( $day ); ?>" role="group" aria-label="<?php echo esc_attr( $label ); ?>">
					<span><?php echo esc_html( $label ); ?></span>
					<input
						type="checkbox"
						class="multstlo-closed-toggle"
						name="multstlo[hours][<?php echo esc_attr( $day ); ?>][closed]"
						value="1"
						<?php checked( $row['closed'] ); ?>
						aria-label="<?php echo esc_attr( $closed_label ); ?>"
					>
					<input
						type="time"
						class="tw-px-1.5 tw-py-1"
						name="multstlo[hours][<?php echo esc_attr( $day ); ?>][open]"
						value="<?php echo esc_attr( $row['open'] ); ?>"
						<?php disabled( $row['closed'] ); ?>
						aria-label="<?php echo esc_attr( $open_label ); ?>"
					>
					<input
						type="time"
						class="tw-px-1.5 tw-py-1"
						name="multstlo[hours][<?php echo esc_attr( $day ); ?>][close]"
						value="<?php echo esc_attr( $row['close'] ); ?>"
						<?php disabled( $row['closed'] ); ?>
						aria-label="<?php echo esc_attr( $close_label ); ?>"
					>
				</div>
			<?php endforeach; ?>
			<div class="tw-mt-2 tw-flex tw-flex-wrap tw-items-center tw-gap-3">
				<button type="button" class="button" id="multstlo-copy-hours"><?php esc_html_e( 'Copy the first day to every day', 'anilsuwal-store-locator' ); ?></button>
				<span class="tw-text-wp-xs tw-text-wp-muted"><?php esc_html_e( 'Leave every day empty to hide opening hours.', 'anilsuwal-store-locator' ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * Holiday hours box: dates with their own hours or a closure. Only today
	 * and later dates are listed, so past dates are dropped on the next save.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_special_hours( $post ) {
		$today = Store::today();
		$rows  = array_values(
			array_filter(
				Store::sanitize_special_hours( Store::meta( $post->ID, 'special_hours' ) ),
				static function ( $row ) use ( $today ) {
					return $row['date'] >= $today;
				}
			)
		);
		$grid  = 'tw-grid tw-grid-cols-[150px_minmax(120px,1fr)_60px_120px_120px_70px] tw-items-center tw-gap-3';
		?>
		<div class="multstlo-special-hours" data-multstlo-special-hours>
			<p class="tw-mt-1 tw-mb-2 tw-text-wp-sm tw-text-wp-muted"><?php esc_html_e( 'Different hours or a closure on specific dates, such as public holidays. On these dates they replace the weekly hours. Past dates are removed when you save.', 'anilsuwal-store-locator' ); ?></p>
			<div class="tw-overflow-x-auto">
				<div class="tw-min-w-[700px]">
					<div class="<?php echo esc_attr( $grid ); ?> tw-py-1.5 tw-text-wp-xs tw-font-semibold tw-text-wp-muted" aria-hidden="true" data-multstlo-special-head<?php echo $rows ? '' : ' hidden'; ?>>
						<span><?php esc_html_e( 'Date', 'anilsuwal-store-locator' ); ?></span>
						<span><?php esc_html_e( 'Name (optional)', 'anilsuwal-store-locator' ); ?></span>
						<span><?php esc_html_e( 'Closed', 'anilsuwal-store-locator' ); ?></span>
						<span><?php esc_html_e( 'Opens', 'anilsuwal-store-locator' ); ?></span>
						<span><?php esc_html_e( 'Closes', 'anilsuwal-store-locator' ); ?></span>
						<span></span>
					</div>
					<div data-multstlo-special-rows>
						<?php
						foreach ( $rows as $index => $row ) {
							self::special_hours_row( (string) $index, $row, $grid );
						}
						?>
					</div>
				</div>
			</div>
			<p class="tw-my-2 tw-text-wp-sm tw-text-wp-muted" data-multstlo-special-empty<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'No holiday hours yet.', 'anilsuwal-store-locator' ); ?></p>
			<button type="button" class="button" data-multstlo-special-add><?php esc_html_e( 'Add a date', 'anilsuwal-store-locator' ); ?></button>
			<template data-multstlo-special-template>
				<?php
				self::special_hours_row(
					'__index__',
					array(
						'date'   => '',
						'label'  => '',
						'closed' => true,
						'open'   => '',
						'close'  => '',
					),
					$grid
				);
				?>
			</template>
		</div>
		<?php
	}

	/**
	 * One row of the holiday hours box.
	 *
	 * @param string $index Row index in the field names.
	 * @param array  $row   Date, label, closed, open and close.
	 * @param string $grid  Grid classes shared with the header.
	 */
	private static function special_hours_row( $index, array $row, $grid ) {
		$name = 'multstlo[special_hours][' . $index . ']';
		?>
		<div class="<?php echo esc_attr( $grid ); ?> tw-border-0 tw-border-t tw-border-solid tw-border-wp-line-3 tw-py-1 tw-text-wp-sm" data-multstlo-special-row role="group" aria-label="<?php esc_attr_e( 'Holiday date', 'anilsuwal-store-locator' ); ?>">
			<input type="date" class="tw-px-1.5 tw-py-1" name="<?php echo esc_attr( $name . '[date]' ); ?>" value="<?php echo esc_attr( $row['date'] ); ?>" aria-label="<?php esc_attr_e( 'Date', 'anilsuwal-store-locator' ); ?>">
			<input type="text" class="tw-w-full tw-px-1.5 tw-py-1" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( $row['label'] ); ?>" maxlength="80" placeholder="<?php esc_attr_e( 'Christmas Day', 'anilsuwal-store-locator' ); ?>" aria-label="<?php esc_attr_e( 'Name (optional)', 'anilsuwal-store-locator' ); ?>">
			<input type="checkbox" class="multstlo-closed-toggle" name="<?php echo esc_attr( $name . '[closed]' ); ?>" value="1" <?php checked( $row['closed'] ); ?> aria-label="<?php esc_attr_e( 'Closed all day', 'anilsuwal-store-locator' ); ?>">
			<input type="time" class="tw-px-1.5 tw-py-1" name="<?php echo esc_attr( $name . '[open]' ); ?>" value="<?php echo esc_attr( $row['open'] ); ?>" <?php disabled( $row['closed'] ); ?> aria-label="<?php esc_attr_e( 'Opening time', 'anilsuwal-store-locator' ); ?>">
			<input type="time" class="tw-px-1.5 tw-py-1" name="<?php echo esc_attr( $name . '[close]' ); ?>" value="<?php echo esc_attr( $row['close'] ); ?>" <?php disabled( $row['closed'] ); ?> aria-label="<?php esc_attr_e( 'Closing time', 'anilsuwal-store-locator' ); ?>">
			<button type="button" class="button-link button-link-delete" data-multstlo-special-remove><?php esc_html_e( 'Remove', 'anilsuwal-store-locator' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Additional fields box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_custom( $post ) {
		echo '<div class="tw-grid tw-grid-cols-1 tw-gap-3 tw-pt-1.5 sm:tw-grid-cols-3">';
		foreach ( Settings::custom_fields() as $number => $field ) {
			self::input( $post->ID, 'custom_' . $number, $field['label'] );
		}
		echo '</div>';
		printf(
			'<p class="tw-mb-0 tw-mt-3 tw-text-wp-xs tw-text-wp-muted">%1$s <a href="%2$s">%3$s</a></p>',
			esc_html__( 'Define up to 3 fields in', 'anilsuwal-store-locator' ),
			esc_url( Settings_Page::url( 'fields' ) ),
			esc_html__( 'Settings › Store Fields', 'anilsuwal-store-locator' )
		);
	}

	/**
	 * Store status inside the Publish box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_status( $post ) {
		if ( ! $post instanceof WP_Post || Post_Types::POST_TYPE !== $post->post_type ) {
			return;
		}

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$status = Store::sanitize_status( Store::meta( $post->ID, 'status' ) );
		?>
		<div class="misc-pub-section tw-flex tw-flex-col tw-gap-1">
			<label for="multstlo_status" class="tw-font-semibold"><?php esc_html_e( 'Store status', 'anilsuwal-store-locator' ); ?></label>
			<select id="multstlo_status" name="multstlo[status]" class="tw-w-full">
				<?php foreach ( Store::statuses() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="tw-text-wp-xs tw-text-wp-muted"><?php esc_html_e( 'Closed and coming-soon stores still show on the map with a badge.', 'anilsuwal-store-locator' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Shortcode box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_shortcode( $post ) {
		printf(
			'<code class="tw-block tw-select-all tw-bg-wp-subtle tw-px-1.5 tw-py-1">[anilsuwal_store_locator store="%d"]</code><p class="tw-mb-0 tw-mt-2 tw-text-wp-xs tw-text-wp-muted">%s</p>',
			(int) $post->ID,
			esc_html__( 'Shows a map of just this store.', 'anilsuwal-store-locator' )
		);
	}

	/**
	 * Saves the boxes.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Values are sanitized by the callbacks registered in Post_Types::register_meta().
		$input = isset( $_POST['multstlo'] ) && is_array( $_POST['multstlo'] ) ? wp_unslash( $_POST['multstlo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$fields = array_merge(
			array_keys( Store::address_fields() ),
			array_keys( Store::contact_fields() ),
			array( 'status', 'lat', 'lng' )
		);
		foreach ( array_keys( Settings::custom_fields() ) as $number ) {
			$fields[] = 'custom_' . $number;
		}

		foreach ( $fields as $field ) {
			$value = isset( $input[ $field ] ) && is_scalar( $input[ $field ] ) ? (string) $input[ $field ] : '';
			update_post_meta( $post_id, Store::meta_key( $field ), $value );
		}

		$hours = isset( $input['hours'] ) && is_array( $input['hours'] ) ? $input['hours'] : array();
		update_post_meta( $post_id, Store::meta_key( 'hours' ), Store::sanitize_hours( $hours ) );

		$today   = Store::today();
		$special = isset( $input['special_hours'] ) && is_array( $input['special_hours'] ) ? $input['special_hours'] : array();
		$special = array_values(
			array_filter(
				Store::sanitize_special_hours( $special ),
				static function ( $row ) use ( $today ) {
					return $row['date'] >= $today;
				}
			)
		);
		if ( $special ) {
			update_post_meta( $post_id, Store::meta_key( 'special_hours' ), $special );
		} else {
			delete_post_meta( $post_id, Store::meta_key( 'special_hours' ) );
		}

		self::maybe_geocode( $post_id );

		/**
		 * Fires after a store's details are saved from the edit screen.
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post.
		 */
		do_action( 'multstlo_store_saved', $post_id, $post );
	}

	/**
	 * Looks up coordinates from the address when they are empty.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function maybe_geocode( $post_id ) {
		if ( '' !== (string) Store::meta( $post_id, 'lat' ) && '' !== (string) Store::meta( $post_id, 'lng' ) ) {
			return;
		}

		/**
		 * Filters whether to geocode a store on save when it has no coordinates.
		 *
		 * @param bool $geocode Default true.
		 * @param int  $post_id Post ID.
		 */
		if ( ! apply_filters( 'multstlo_geocode_on_save', true, $post_id ) ) {
			return;
		}

		$parts = array();
		foreach ( array_keys( Store::address_fields() ) as $field ) {
			$parts[ $field ] = (string) Store::meta( $post_id, $field );
		}
		if ( '' === implode( '', $parts ) ) {
			return;
		}

		$result = Geocoder::geocode_address( $parts );
		if ( is_wp_error( $result ) ) {
			return;
		}

		update_post_meta( $post_id, Store::meta_key( 'lat' ), (string) $result['lat'] );
		update_post_meta( $post_id, Store::meta_key( 'lng' ), (string) $result['lng'] );
	}

	/**
	 * Warns on the edit screen when a store cannot appear in searches.
	 */
	public static function missing_coordinates_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || Post_Types::POST_TYPE !== $screen->post_type ) {
			return;
		}

		$post = get_post();
		if ( ! $post || 'auto-draft' === $post->post_status ) {
			return;
		}

		if ( '' !== (string) Store::meta( $post->ID, 'lat' ) && '' !== (string) Store::meta( $post->ID, 'lng' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__( 'This store has no coordinates, so it will not appear on the map or in searches. Use "Get coordinates from address" or place the pin on the map, then update the store.', 'anilsuwal-store-locator' )
		);
	}
}
