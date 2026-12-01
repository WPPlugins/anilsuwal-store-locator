<?php
/**
 * Tools & getting started page.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Cache;
use anilsuwal16\anilsuwalstorelocator\Geo_Index;
use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Rest_Api;
use anilsuwal16\anilsuwalstorelocator\Store;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How to add the locator, CSV export, bulk geocoding, caches and system info.
 */
class Tools_Page {

	const SLUG         = 'multstlo-tools';
	const CLEAR_ACTION = 'multstlo_clear_cache';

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
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_' . self::CLEAR_ACTION, array( __CLASS__, 'clear_cache' ) );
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
	 * Adds the submenu after Settings.
	 */
	public static function menu() {
		self::$hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=' . Post_Types::POST_TYPE,
			__( 'Multiple Store Locator Tools', 'anilsuwal-store-locator' ),
			__( 'Tools', 'anilsuwal-store-locator' ),
			'edit_posts',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Number of cached entries with a transient prefix. Null when a persistent
	 * object cache holds them (they cannot be counted).
	 *
	 * @param string $prefix Transient name prefix.
	 * @return int|null
	 */
	private static function count_transients( $prefix ) {
		global $wpdb;

		if ( wp_using_ext_object_cache() ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Counting this plugin's transients for display.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $prefix ) . '%'
			)
		);
	}

	/**
	 * Deletes transients with a prefix.
	 *
	 * @param string $prefix Transient name prefix.
	 */
	private static function delete_transients( $prefix ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Bulk delete of this plugin's own transients.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $prefix ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
			)
		);
	}

	/**
	 * Clear cache action.
	 */
	public static function clear_cache() {
		check_admin_referer( self::CLEAR_ACTION );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to clear caches.', 'anilsuwal-store-locator' ), '', array( 'response' => 403 ) );
		}

		$which = isset( $_GET['cache'] ) ? sanitize_key( wp_unslash( $_GET['cache'] ) ) : '';

		if ( 'search' === $which ) {
			Cache::flush();
			self::delete_transients( 'multstlo_s_' );
		} elseif ( 'geocode' === $which ) {
			self::delete_transients( 'multstlo_geo_' );
		}

		wp_safe_redirect( add_query_arg( 'multstlo_cleared', $which, self::url() ) );
		exit;
	}

	/**
	 * Clear-cache URL.
	 *
	 * @param string $which search or geocode.
	 * @return string
	 */
	private static function clear_url( $which ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::CLEAR_ACTION,
					'cache'  => $which,
				),
				admin_url( 'admin-post.php' )
			),
			self::CLEAR_ACTION
		);
	}

	/**
	 * System info rows.
	 *
	 * @return array<string,string>
	 */
	private static function system_info() {
		global $wp_version;

		return array(
			__( 'Plugin version', 'anilsuwal-store-locator' ) => MULTSTLO_VERSION,
			__( 'WordPress / PHP', 'anilsuwal-store-locator' ) => $wp_version . ' / ' . PHP_VERSION,
			__( 'Leaflet', 'anilsuwal-store-locator' )   => __( '1.9.4 (bundled)', 'anilsuwal-store-locator' ),
			__( 'REST API', 'anilsuwal-store-locator' )  => '/wp-json/' . Rest_Api::NAMESPACE_V1 . '/stores',
			__( 'Object cache', 'anilsuwal-store-locator' ) => wp_using_ext_object_cache() ? __( 'Detected (search results use it)', 'anilsuwal-store-locator' ) : __( 'Not detected (using transients)', 'anilsuwal-store-locator' ),
			__( 'Multisite', 'anilsuwal-store-locator' ) => is_multisite() ? __( 'Yes', 'anilsuwal-store-locator' ) : __( 'No', 'anilsuwal-store-locator' ),
		);
	}

	/**
	 * Box wrapper start.
	 *
	 * @param string $title   Heading.
	 * @param string $classes Extra classes.
	 */
	private static function box_start( $title, $classes = '' ) {
		printf(
			'<section class="tw-flex tw-flex-col tw-border tw-border-solid tw-border-wp-line tw-bg-white %1$s"><h2 class="tw-m-0 tw-border-0 tw-border-b tw-border-solid tw-border-wp-line-2 tw-px-3.5 tw-py-2.5 tw-text-wp-base tw-font-semibold">%2$s</h2>',
			esc_attr( $classes ),
			esc_html( $title )
		);
	}

	/**
	 * Renders the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$counts    = Geo_Index::counts();
		$with      = $counts['total'] - $counts['missing'];
		$percent   = $counts['total'] ? (int) round( $with / $counts['total'] * 100 ) : 100;
		$search_n  = self::count_transients( 'multstlo_s_' );
		$geocode_n = self::count_transients( 'multstlo_geo_' );
		$cleared   = isset( $_GET['multstlo_cleared'] ) ? sanitize_key( wp_unslash( $_GET['multstlo_cleared'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$code      = 'tw-border tw-border-solid tw-border-wp-line-2 tw-bg-wp-subtle tw-px-1.5 tw-py-0.5 tw-text-wp-xs';
		$cell      = 'tw-border-0 tw-border-t tw-border-solid tw-border-wp-line-3 tw-px-2 tw-py-1.5 tw-align-top tw-text-wp-xs';
		$info      = self::system_info();
		?>
		<div class="wrap">
			<div class="tw-flex tw-flex-col tw-gap-4">
				<h1 class="tw-m-0 tw-p-0"><?php esc_html_e( 'Multiple Store Locator Tools', 'anilsuwal-store-locator' ); ?></h1>

				<?php if ( in_array( $cleared, array( 'search', 'geocode' ), true ) ) : ?>
					<div class="notice notice-success is-dismissible tw-m-0"><p><?php echo 'search' === $cleared ? esc_html__( 'Search results cache cleared.', 'anilsuwal-store-locator' ) : esc_html__( 'Geocoding cache cleared.', 'anilsuwal-store-locator' ); ?></p></div>
				<?php endif; ?>

				<div class="tw-grid tw-grid-cols-1 tw-items-start tw-gap-4 lg:tw-grid-cols-2">

					<?php self::box_start( __( 'Add the locator to a page', 'anilsuwal-store-locator' ), 'lg:tw-col-span-2' ); ?>
						<div class="tw-grid tw-grid-cols-1 tw-gap-4 tw-p-3.5 tw-text-wp-sm md:tw-grid-cols-3">
							<div class="tw-flex tw-flex-col tw-gap-1.5">
								<strong><?php esc_html_e( 'Block editor', 'anilsuwal-store-locator' ); ?></strong>
								<span>
									<?php
									/* translators: %s: block name. */
									printf( esc_html__( 'Add the %s block to any page.', 'anilsuwal-store-locator' ), '<strong>' . esc_html__( 'Multiple Store Locator', 'anilsuwal-store-locator' ) . '</strong>' );
									?>
								</span>
							</div>
							<div class="tw-flex tw-flex-col tw-gap-1.5">
								<strong><?php esc_html_e( 'Shortcode', 'anilsuwal-store-locator' ); ?></strong>
								<span class="tw-flex tw-items-center tw-gap-2">
									<code class="<?php echo esc_attr( $code ); ?>">[anilsuwal_store_locator]</code>
									<button type="button" class="button button-small" data-multstlo-copy="[anilsuwal_store_locator]"><?php esc_html_e( 'Copy', 'anilsuwal-store-locator' ); ?></button>
								</span>
							</div>
							<div class="tw-flex tw-flex-col tw-gap-1.5">
								<strong><?php esc_html_e( 'Elementor', 'anilsuwal-store-locator' ); ?></strong>
								<span>
									<?php
									/* translators: %s: widget name. */
									printf( esc_html__( 'Search for the %s widget.', 'anilsuwal-store-locator' ), '<strong>' . esc_html__( 'Multiple Store Locator', 'anilsuwal-store-locator' ) . '</strong>' );
									?>
								</span>
							</div>
						</div>
						<div class="tw-px-3.5 tw-pb-3.5">
							<table class="tw-w-full tw-border-collapse">
								<thead>
									<tr>
										<th scope="col" class="<?php echo esc_attr( $cell ); ?> tw-border-t-0 tw-text-left tw-font-semibold tw-text-wp-muted"><?php esc_html_e( 'Attribute', 'anilsuwal-store-locator' ); ?></th>
										<th scope="col" class="<?php echo esc_attr( $cell ); ?> tw-border-t-0 tw-text-left tw-font-semibold tw-text-wp-muted"><?php esc_html_e( 'Example', 'anilsuwal-store-locator' ); ?></th>
										<th scope="col" class="<?php echo esc_attr( $cell ); ?> tw-border-t-0 tw-text-left tw-font-semibold tw-text-wp-muted"><?php esc_html_e( 'What it does', 'anilsuwal-store-locator' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php
									$attributes = array(
										array( '<code class="' . esc_attr( $code ) . '">category</code>', 'category="retail"', __( 'Show only one category', 'anilsuwal-store-locator' ) ),
										array( '<code class="' . esc_attr( $code ) . '">radius</code>', 'radius="25"', __( 'Starting search radius', 'anilsuwal-store-locator' ) ),
										array( '<code class="' . esc_attr( $code ) . '">layout</code>', 'layout="list-below"', __( 'list-left or list-below', 'anilsuwal-store-locator' ) ),
										array( '<code class="' . esc_attr( $code ) . '">height</code> / <code class="' . esc_attr( $code ) . '">zoom</code>', 'height="600" zoom="10"', __( 'Map size and starting zoom', 'anilsuwal-store-locator' ) ),
										array( '<code class="' . esc_attr( $code ) . '">store</code>', 'store="128"', __( 'Map of a single store', 'anilsuwal-store-locator' ) ),
									);
									foreach ( $attributes as $attribute ) :
										?>
										<tr>
											<td class="<?php echo esc_attr( $cell ); ?>"><?php echo wp_kses( $attribute[0], array( 'code' => array( 'class' => array() ) ) ); ?></td>
											<td class="<?php echo esc_attr( $cell ); ?>"><code class="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $attribute[1] ); ?></code></td>
											<td class="<?php echo esc_attr( $cell ); ?>"><?php echo esc_html( $attribute[2] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</section>

					<?php self::box_start( __( 'Export stores', 'anilsuwal-store-locator' ) ); ?>
						<form class="tw-flex tw-flex-col tw-gap-2.5 tw-p-3.5 tw-text-wp-sm" method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="<?php echo esc_attr( Store_List::EXPORT_ACTION ); ?>">
							<?php wp_nonce_field( Store_List::EXPORT_ACTION, '_wpnonce', false ); ?>
							<span><?php esc_html_e( 'Download every store as a CSV file: name, address, coordinates, contact, hours, categories, brands and additional fields.', 'anilsuwal-store-locator' ); ?></span>
							<label class="tw-flex tw-items-center tw-gap-2">
								<?php esc_html_e( 'Store status', 'anilsuwal-store-locator' ); ?>
								<select name="store_status">
									<option value=""><?php esc_html_e( 'All', 'anilsuwal-store-locator' ); ?></option>
									<?php foreach ( Store::statuses() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<div><button type="submit" class="button button-primary"><?php esc_html_e( 'Download CSV', 'anilsuwal-store-locator' ); ?></button></div>
						</form>
					</section>

					<?php self::box_start( __( 'Geocoding', 'anilsuwal-store-locator' ) ); ?>
						<div class="tw-flex tw-flex-col tw-gap-2.5 tw-p-3.5 tw-text-wp-sm" data-multstlo-geocode-box>
							<span>
								<strong data-multstlo-coords-count>
									<?php
									/* translators: 1: stores with coordinates, 2: total stores. */
									echo esc_html( sprintf( __( '%1$d of %2$d', 'anilsuwal-store-locator' ), $with, $counts['total'] ) );
									?>
								</strong>
								<?php esc_html_e( 'stores have coordinates.', 'anilsuwal-store-locator' ); ?>
							</span>
							<div class="tw-h-2 tw-overflow-hidden tw-rounded tw-bg-wp-canvas" role="progressbar" aria-label="<?php esc_attr_e( 'Stores geocoded', 'anilsuwal-store-locator' ); ?>" aria-valuenow="<?php echo esc_attr( (string) $percent ); ?>" aria-valuemin="0" aria-valuemax="100" data-multstlo-progressbar>
								<div class="tw-h-2 tw-bg-wp-green-bar tw-transition-all" style="width: <?php echo esc_attr( (string) $percent ); ?>%" data-multstlo-progress-fill></div>
							</div>
							<div class="tw-flex tw-flex-wrap tw-gap-2">
								<?php if ( $counts['missing'] ) : ?>
									<button type="button" class="button button-primary" data-multstlo-geocode-missing>
										<?php
										/* translators: %s: number of stores. */
										echo esc_html( sprintf( _n( 'Geocode %s missing store', 'Geocode %s missing stores', $counts['missing'], 'anilsuwal-store-locator' ), number_format_i18n( $counts['missing'] ) ) );
										?>
									</button>
									<a class="button" href="
									<?php
									echo esc_url(
										add_query_arg(
											array(
												'post_type' => Post_Types::POST_TYPE,
												Store_List::COORDS_VAR => 'missing',
											),
											admin_url( 'edit.php' )
										)
									);
									?>
															"><?php esc_html_e( 'View them', 'anilsuwal-store-locator' ); ?></a>
								<?php else : ?>
									<span class="tw-text-wp-green"><?php esc_html_e( '✓ Every store has coordinates.', 'anilsuwal-store-locator' ); ?></span>
								<?php endif; ?>
							</div>
							<span class="tw-text-wp-xs tw-text-wp-muted" data-multstlo-geocode-progress role="status" aria-live="polite"><?php esc_html_e( 'Runs at 1 request per second (Nominatim limit). Results are cached.', 'anilsuwal-store-locator' ); ?></span>
						</div>
					</section>

					<?php self::box_start( __( 'Caches', 'anilsuwal-store-locator' ) ); ?>
						<div class="tw-flex tw-flex-col tw-gap-2.5 tw-p-3.5 tw-text-wp-sm">
							<?php
							$caches = array(
								'search'  => array(
									__( 'Search results cache', 'anilsuwal-store-locator' ),
									null === $search_n ? null : sprintf(
										/* translators: %s: number of cached searches. */
										_n( '%s entry', '%s entries', $search_n, 'anilsuwal-store-locator' ),
										number_format_i18n( $search_n )
									),
								),
								'geocode' => array(
									__( 'Geocoding cache', 'anilsuwal-store-locator' ),
									null === $geocode_n ? null : sprintf(
										/* translators: %s: number of cached addresses. */
										_n( '%s address', '%s addresses', $geocode_n, 'anilsuwal-store-locator' ),
										number_format_i18n( $geocode_n )
									),
								),
							);
							foreach ( $caches as $key => $cache ) :
								?>
								<div class="tw-flex tw-items-center tw-justify-between tw-gap-3">
									<span>
										<?php
										echo esc_html( $cache[0] ) . ' · ';
										echo null === $cache[1]
											? esc_html__( 'in the object cache', 'anilsuwal-store-locator' )
											: esc_html( $cache[1] );
										?>
									</span>
									<?php if ( current_user_can( 'manage_options' ) ) : ?>
										<a class="button" href="<?php echo esc_url( self::clear_url( $key ) ); ?>"><?php esc_html_e( 'Clear', 'anilsuwal-store-locator' ); ?></a>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
							<span class="tw-text-wp-xs tw-text-wp-muted"><?php esc_html_e( 'Search results are cleared automatically when a store is saved.', 'anilsuwal-store-locator' ); ?></span>
						</div>
					</section>

					<?php self::box_start( __( 'System info', 'anilsuwal-store-locator' ) ); ?>
						<div class="tw-flex tw-flex-col tw-gap-2.5 tw-p-3.5 tw-text-wp-sm">
							<table class="tw-w-full tw-border-collapse">
								<tbody>
									<?php foreach ( $info as $label => $value ) : ?>
										<tr>
											<th scope="row" class="<?php echo esc_attr( $cell ); ?> tw-text-left tw-font-normal"><?php echo esc_html( $label ); ?></th>
											<td class="<?php echo esc_attr( $cell ); ?>"><?php echo esc_html( $value ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
							<?php
							$text = '';
							foreach ( $info as $label => $value ) {
								$text .= $label . ': ' . $value . "\n";
							}
							?>
							<div><button type="button" class="button" data-multstlo-copy="<?php echo esc_attr( trim( $text ) ); ?>"><?php esc_html_e( 'Copy system info', 'anilsuwal-store-locator' ); ?></button></div>
						</div>
					</section>
				</div>
			</div>
		</div>
		<?php
	}
}
