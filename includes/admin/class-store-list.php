<?php
/**
 * All Stores screen: views, filters, columns, notices, Duplicate and CSV export.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Geo_Index;
use anilsuwal16\anilsuwalstorelocator\Post_Types;
use anilsuwal16\anilsuwalstorelocator\Settings;
use anilsuwal16\anilsuwalstorelocator\Store;
use WP_Post;
use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Additions to the store list table.
 */
class Store_List {

	const DUPLICATE_ACTION = 'multstlo_duplicate';
	const EXPORT_ACTION    = 'multstlo_export_csv';
	const STATUS_VAR       = 'multstlo_status';
	const COORDS_VAR       = 'multstlo_coords';

	/**
	 * Hooks.
	 */
	public static function init() {
		$type = Post_Types::POST_TYPE;

		add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( "views_edit-{$type}", array( __CLASS__, 'views' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ), 10, 2 );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_filters_to_query' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_action_' . self::DUPLICATE_ACTION, array( __CLASS__, 'duplicate' ) );
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( __CLASS__, 'export' ) );
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'tablenav' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	/**
	 * Whether the current screen is the store list.
	 *
	 * @return bool
	 */
	private static function is_list_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'edit-' . Post_Types::POST_TYPE === $screen->id;
	}

	// Columns.

	/**
	 * Columns: Name, Address, Category, Store status, Coordinates, Date.
	 *
	 * @param string[] $columns Columns.
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$category = 'taxonomy-' . Post_Types::CATEGORY;

		$new = array(
			'cb'               => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
			'title'            => __( 'Name', 'anilsuwal-store-locator' ),
			'multstlo_address' => __( 'Address', 'anilsuwal-store-locator' ),
			$category          => __( 'Category', 'anilsuwal-store-locator' ),
			'multstlo_status'  => __( 'Store status', 'anilsuwal-store-locator' ),
			'multstlo_coords'  => __( 'Coordinates', 'anilsuwal-store-locator' ),
			'date'             => isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'anilsuwal-store-locator' ),
		);

		// Keep columns added by other plugins (SEO plugins and so on) before Date.
		foreach ( $columns as $key => $label ) {
			if ( ! isset( $new[ $key ] ) ) {
				$date = $new['date'];
				unset( $new['date'] );
				$new[ $key ] = $label;
				$new['date'] = $date;
			}
		}

		return $new;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'multstlo_address':
				$data = array();
				foreach ( array_keys( Store::address_fields() ) as $field ) {
					$data[ $field ] = (string) Store::meta( $post_id, $field );
				}
				$address = Store::format_address( $data );
				echo '' !== $address
					? '<span class="tw-text-wp-body">' . esc_html( $address ) . '</span>'
					: '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'No address', 'anilsuwal-store-locator' ) . '</span>';
				break;

			case 'multstlo_status':
				$status = Store::sanitize_status( Store::meta( $post_id, 'status' ) );
				echo self::status_pill( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in status_pill().
				break;

			case 'multstlo_coords':
				$lat = (string) Store::meta( $post_id, 'lat' );
				$lng = (string) Store::meta( $post_id, 'lng' );
				if ( '' !== $lat && '' !== $lng ) {
					printf(
						'<span class="tw-tabular-nums tw-text-wp-green">%s, %s</span>',
						esc_html( number_format( (float) $lat, 4, '.', '' ) ),
						esc_html( number_format( (float) $lng, 4, '.', '' ) )
					);
				} else {
					printf(
						'<span class="tw-font-semibold tw-text-wp-red">%1$s · <a class="tw-text-wp-red" href="%2$s">%3$s</a></span>',
						esc_html__( 'Missing', 'anilsuwal-store-locator' ),
						esc_url( get_edit_post_link( $post_id, 'url' ) . '#multstlo-location' ),
						esc_html__( 'Geocode', 'anilsuwal-store-locator' )
					);
				}
				break;
		}
	}

	/**
	 * Rounded status pill.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function status_pill( $status ) {
		$labels  = Store::statuses();
		$classes = array(
			'active'             => 'tw-bg-wp-green-soft tw-text-wp-green',
			'temporarily_closed' => 'tw-bg-wp-red-soft tw-text-wp-red',
			'coming_soon'        => 'tw-bg-wp-blue-soft tw-text-wp-blue-dark',
		);
		$status  = isset( $labels[ $status ] ) ? $status : 'active';

		return sprintf(
			'<span class="tw-inline-block tw-whitespace-nowrap tw-rounded-[10px] tw-px-2 tw-py-0.5 tw-text-wp-xs %1$s">%2$s</span>',
			esc_attr( $classes[ $status ] ),
			esc_html( $labels[ $status ] )
		);
	}

	// Views and filters.

	/**
	 * Store counts per store status (all post statuses except trash).
	 *
	 * @return array<string,int>
	 */
	private static function status_counts() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Admin-only grouped count; WP_Query cannot group.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COALESCE( NULLIF( m.meta_value, '' ), 'active' ) AS store_status, COUNT(*) AS total
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
				WHERE p.post_type = %s AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
				GROUP BY store_status",
				Store::meta_key( 'status' ),
				Post_Types::POST_TYPE
			)
		);

		$counts = array_fill_keys( array_keys( Store::statuses() ), 0 );
		foreach ( (array) $rows as $row ) {
			$key             = isset( $counts[ $row->store_status ] ) ? $row->store_status : 'active';
			$counts[ $key ] += (int) $row->total;
		}
		return $counts;
	}

	/**
	 * Views: All | Active | Temporarily closed | Coming soon | Drafts (| Trash…).
	 *
	 * @param string[] $views Core views.
	 * @return string[]
	 */
	public static function views( $views ) {
		$current = self::current_filter( self::STATUS_VAR );
		$base    = add_query_arg( 'post_type', Post_Types::POST_TYPE, admin_url( 'edit.php' ) );
		$new     = array();

		if ( isset( $views['all'] ) ) {
			$new['all'] = $current ? preg_replace( '/\sclass="current"|\saria-current="page"/', '', $views['all'] ) : $views['all'];
		}

		foreach ( self::status_counts() as $status => $count ) {
			$labels         = Store::statuses();
			$is_current     = $current === $status;
			$new[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( add_query_arg( self::STATUS_VAR, $status, $base ) ),
				$is_current ? ' class="current" aria-current="page"' : '',
				esc_html( $labels[ $status ] ),
				esc_html( number_format_i18n( $count ) )
			);
		}

		// Keep the core post status views people need (drafts, pending, private, trash…), not "Published" and "Mine".
		foreach ( $views as $key => $view ) {
			if ( ! in_array( $key, array( 'all', 'publish', 'mine' ), true ) ) {
				$new[ $key ] = $current ? preg_replace( '/\sclass="current"|\saria-current="page"/', '', $view ) : $view;
			}
		}

		return $new;
	}

	/**
	 * Category, store status and coordinates dropdowns.
	 *
	 * @param string $post_type Post type.
	 * @param string $which     top or bottom.
	 */
	public static function filters( $post_type, $which = 'top' ) {
		if ( Post_Types::POST_TYPE !== $post_type || 'top' !== $which ) {
			return;
		}

		$category = self::current_filter( Post_Types::CATEGORY );
		wp_dropdown_categories(
			array(
				'taxonomy'        => Post_Types::CATEGORY,
				'name'            => Post_Types::CATEGORY,
				'id'              => 'multstlo-filter-category',
				'show_option_all' => __( 'All categories', 'anilsuwal-store-locator' ),
				'hide_empty'      => false,
				'hierarchical'    => true,
				'value_field'     => 'slug',
				'selected'        => $category,
				'orderby'         => 'name',
			)
		);

		$status = self::current_filter( self::STATUS_VAR );
		echo '<label for="multstlo-filter-status" class="screen-reader-text">' . esc_html__( 'Filter by store status', 'anilsuwal-store-locator' ) . '</label>';
		echo '<select name="' . esc_attr( self::STATUS_VAR ) . '" id="multstlo-filter-status">';
		echo '<option value="">' . esc_html__( 'All store statuses', 'anilsuwal-store-locator' ) . '</option>';
		foreach ( Store::statuses() as $key => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $key ), selected( $status, $key, false ), esc_html( $label ) );
		}
		echo '</select>';

		$coords = self::current_filter( self::COORDS_VAR );
		echo '<label for="multstlo-filter-coords" class="screen-reader-text">' . esc_html__( 'Filter by coordinates', 'anilsuwal-store-locator' ) . '</label>';
		echo '<select name="' . esc_attr( self::COORDS_VAR ) . '" id="multstlo-filter-coords">';
		echo '<option value="">' . esc_html__( 'All coordinates', 'anilsuwal-store-locator' ) . '</option>';
		printf( '<option value="missing"%1$s>%2$s</option>', selected( $coords, 'missing', false ), esc_html__( 'Missing coordinates', 'anilsuwal-store-locator' ) );
		printf( '<option value="set"%1$s>%2$s</option>', selected( $coords, 'set', false ), esc_html__( 'Has coordinates', 'anilsuwal-store-locator' ) );
		echo '</select>';
	}

	/**
	 * A sanitized filter value from the list screen URL.
	 *
	 * @param string $key Query arg.
	 * @return string
	 */
	private static function current_filter( $key ) {
		return isset( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
	}

	/**
	 * Applies the store status and coordinates filters to the list query.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function apply_filters_to_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || Post_Types::POST_TYPE !== $query->get( 'post_type' ) || ! self::is_list_screen() ) {
			return;
		}

		$meta_query = array();

		$status = self::current_filter( self::STATUS_VAR );
		if ( array_key_exists( $status, Store::statuses() ) ) {
			if ( 'active' === $status ) {
				$meta_query[] = array(
					'relation' => 'OR',
					array(
						'key'     => Store::meta_key( 'status' ),
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => Store::meta_key( 'status' ),
						'value'   => array( '', 'active' ),
						'compare' => 'IN',
					),
				);
			} else {
				$meta_query[] = array(
					'key'   => Store::meta_key( 'status' ),
					'value' => $status,
				);
			}
		}

		$coords = self::current_filter( self::COORDS_VAR );
		if ( 'missing' === $coords ) {
			$meta_query[] = array(
				'relation' => 'OR',
				array(
					'key'     => Store::meta_key( 'lat' ),
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => Store::meta_key( 'lat' ),
					'value' => '',
				),
			);
		} elseif ( 'set' === $coords ) {
			$meta_query[] = array(
				'key'     => Store::meta_key( 'lat' ),
				'value'   => '',
				'compare' => '!=',
			);
		}

		if ( $meta_query ) {
			$existing = $query->get( 'meta_query' );
			$query->set( 'meta_query', array_merge( is_array( $existing ) ? $existing : array(), array( 'relation' => 'AND' ), $meta_query ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin list filter.
		}
	}

	// Row actions and Duplicate.

	/**
	 * Adds Duplicate after Quick Edit: Edit | Quick Edit | Duplicate | Trash | View.
	 *
	 * @param string[] $actions Actions.
	 * @param WP_Post  $post    Post.
	 * @return string[]
	 */
	public static function row_actions( $actions, $post ) {
		if ( Post_Types::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_posts' ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::DUPLICATE_ACTION,
					'post'   => $post->ID,
				),
				admin_url( 'admin.php' )
			),
			self::DUPLICATE_ACTION . '_' . $post->ID
		);

		$link = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			/* translators: %s: store name. */
			esc_attr( sprintf( __( 'Duplicate “%s”', 'anilsuwal-store-locator' ), get_the_title( $post ) ) ),
			esc_html__( 'Duplicate', 'anilsuwal-store-locator' )
		);

		$ordered = array();
		foreach ( $actions as $key => $action ) {
			$ordered[ $key ] = $action;
			if ( 'inline hide-if-no-js' === $key ) {
				$ordered['multstlo_duplicate'] = $link;
			}
		}
		if ( ! isset( $ordered['multstlo_duplicate'] ) ) {
			$ordered = array_merge( array_slice( $ordered, 0, 1, true ), array( 'multstlo_duplicate' => $link ), array_slice( $ordered, 1, null, true ) );
		}

		return $ordered;
	}

	/**
	 * Clones a store as a draft, with its meta, terms and image.
	 */
	public static function duplicate() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;

		check_admin_referer( self::DUPLICATE_ACTION . '_' . $post_id );

		$post = get_post( $post_id );
		if ( ! $post || Post_Types::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Store not found.', 'anilsuwal-store-locator' ), '', array( 'response' => 404 ) );
		}
		if ( ! current_user_can( 'edit_posts' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this store.', 'anilsuwal-store-locator' ), '', array( 'response' => 403 ) );
		}

		$new_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $post->post_type,
					'post_status'  => 'draft',
					/* translators: %s: original store name. */
					'post_title'   => sprintf( __( '%s (copy)', 'anilsuwal-store-locator' ), $post->post_title ),
					'post_content' => $post->post_content,
					'post_excerpt' => $post->post_excerpt,
					'post_author'  => get_current_user_id(),
					'menu_order'   => $post->menu_order,
				)
			),
			true
		);

		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		foreach ( get_post_meta( $post_id ) as $key => $values ) {
			if ( 0 !== strpos( $key, Store::META_PREFIX ) && '_thumbnail_id' !== $key ) {
				continue;
			}
			foreach ( $values as $value ) {
				add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}

		foreach ( array( Post_Types::CATEGORY, Post_Types::TAG ) as $taxonomy ) {
			$terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( is_array( $terms ) ) {
				wp_set_object_terms( $new_id, $terms, $taxonomy );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'post'                => $new_id,
					'action'              => 'edit',
					'multstlo_duplicated' => 1,
				),
				admin_url( 'post.php' )
			)
		);
		exit;
	}

	// Notices and table navigation.

	/**
	 * Missing-coordinates notice on the list; "duplicated" notice on the edit screen.
	 */
	public static function notices() {
		if ( ! empty( $_GET['multstlo_duplicated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'Store duplicated. This copy is a draft.', 'anilsuwal-store-locator' )
			);
		}

		if ( ! self::is_list_screen() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$counts = Geo_Index::counts();
		if ( ! $counts['missing'] ) {
			return;
		}
		?>
		<div class="notice notice-warning multstlo-geocode-notice">
			<p class="tw-flex tw-flex-wrap tw-items-center tw-gap-3">
				<span>
					<strong>
						<?php
						/* translators: %s: number of stores. */
						echo esc_html( sprintf( _n( '%s store has no coordinates', '%s stores have no coordinates', $counts['missing'], 'anilsuwal-store-locator' ), number_format_i18n( $counts['missing'] ) ) );
						?>
					</strong>
					<?php esc_html_e( 'and won\'t show on the map.', 'anilsuwal-store-locator' ); ?>
				</span>
				<button type="button" class="button button-primary" data-multstlo-geocode-missing><?php esc_html_e( 'Geocode missing stores', 'anilsuwal-store-locator' ); ?></button>
				<span class="tw-text-wp-muted" data-multstlo-geocode-progress role="status" aria-live="polite"><?php esc_html_e( 'Uses Nominatim · 1 request per second', 'anilsuwal-store-locator' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Shortcode hint under the table.
	 *
	 * @param string $which top or bottom.
	 */
	public static function tablenav( $which ) {
		if ( 'bottom' !== $which || ! self::is_list_screen() ) {
			return;
		}
		printf(
			'<div class="alignleft actions tw-text-wp-sm tw-leading-[30px] tw-text-wp-muted">%1$s <code class="tw-border tw-border-solid tw-border-wp-line-2 tw-bg-white tw-px-1.5 tw-py-0.5">[anilsuwal_store_locator]</code></div>',
			esc_html__( 'Shortcode:', 'anilsuwal-store-locator' )
		);
	}

	// CSV export.

	/**
	 * Export URL, not HTML-escaped: the admin script sets it as a link's href.
	 * wp_nonce_url() would return "&amp;", which a script-set href keeps as is,
	 * so the nonce would never arrive. Escape it with esc_url() when printing it.
	 *
	 * @param string $store_status Optional store status filter.
	 * @return string
	 */
	public static function export_url( $store_status = '' ) {
		$url = add_query_arg( 'action', self::EXPORT_ACTION, admin_url( 'admin-post.php' ) );
		if ( $store_status ) {
			$url = add_query_arg( 'store_status', $store_status, $url );
		}
		return add_query_arg( '_wpnonce', wp_create_nonce( self::EXPORT_ACTION ), $url );
	}

	/**
	 * CSV columns.
	 *
	 * @return array<string,string> Column key => header.
	 */
	private static function export_columns() {
		$columns = array(
			'id'            => 'id',
			'name'          => 'name',
			'slug'          => 'slug',
			'post_status'   => 'post_status',
			'status'        => 'store_status',
			'street'        => 'street',
			'city'          => 'city',
			'state'         => 'state',
			'zip'           => 'zip',
			'country'       => 'country',
			'lat'           => 'lat',
			'lng'           => 'lng',
			'phone'         => 'phone',
			'email'         => 'email',
			'website'       => 'website',
			'whatsapp'      => 'whatsapp',
			'categories'    => 'categories',
			'brands'        => 'brands',
			'hours'         => 'hours',
			'holiday_hours' => 'holiday_hours',
			'description'   => 'description',
			'url'           => 'url',
		);

		foreach ( Settings::custom_fields() as $number => $field ) {
			$columns[ 'custom_' . $number ] = $field['label'];
		}

		/**
		 * Filters the CSV export columns.
		 *
		 * @param array $columns Column key => header.
		 */
		return apply_filters( 'multstlo_csv_export_columns', $columns );
	}

	/**
	 * Streams stores as CSV. Optional ?store_status= limits the export.
	 */
	public static function export() {
		check_admin_referer( self::EXPORT_ACTION );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to export stores.', 'anilsuwal-store-locator' ), '', array( 'response' => 403 ) );
		}

		$store_status = isset( $_GET['store_status'] ) ? sanitize_key( wp_unslash( $_GET['store_status'] ) ) : '';
		$store_status = array_key_exists( $store_status, Store::statuses() ) ? $store_status : '';

		$columns  = self::export_columns();
		$filename = 'stores-' . ( $store_status ? $store_status . '-' : '' ) . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming a download.
		if ( false === $out ) {
			exit;
		}

		// UTF-8 BOM so spreadsheet apps detect the encoding.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, array_values( $columns ), ',', '"', '\\' );

		// Fetch IDs in batches so large store lists stay within memory.
		$batch = 200;
		$page  = 1;
		do {
			$ids = get_posts(
				array(
					'post_type'      => Post_Types::POST_TYPE,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => $batch,
					'paged'          => $page,
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'fields'         => 'ids',
				)
			);

			foreach ( $ids as $id ) {
				if ( $store_status && Store::sanitize_status( Store::meta( (int) $id, 'status' ) ) !== $store_status ) {
					continue;
				}
				$row = self::export_row( (int) $id, $columns );
				fputcsv( $out, array_map( array( __CLASS__, 'csv_safe' ), $row ), ',', '"', '\\' );
			}

			++$page;
			$fetched = count( $ids );
		} while ( $fetched === $batch );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * One CSV row.
	 *
	 * @param int   $id      Store ID.
	 * @param array $columns Columns.
	 * @return array
	 */
	private static function export_row( $id, array $columns ) {
		$post  = get_post( $id );
		$store = Store::get( $post );
		$hours = array();

		foreach ( Store::sanitize_hours( Store::meta( $id, 'hours' ) ) as $day => $row ) {
			if ( $row['closed'] ) {
				$hours[] = $day . ' closed';
			} elseif ( '' !== $row['open'] && '' !== $row['close'] ) {
				$hours[] = $day . ' ' . $row['open'] . '-' . $row['close'];
			}
		}

		// For example "2026-12-25 closed (Christmas Day); 2026-12-24 10:00-14:00".
		$holidays = array();
		foreach ( Store::sanitize_special_hours( Store::meta( $id, 'special_hours' ) ) as $row ) {
			$holidays[] = $row['date'] . ' ' . ( $row['closed'] ? 'closed' : $row['open'] . '-' . $row['close'] ) . ( '' !== $row['label'] ? ' (' . $row['label'] . ')' : '' );
		}

		$values = array(
			'id'            => $id,
			'name'          => $store['name'],
			'slug'          => $post->post_name,
			'post_status'   => $post->post_status,
			'status'        => $store['status'],
			'street'        => $store['street'],
			'city'          => $store['city'],
			'state'         => $store['state'],
			'zip'           => $store['zip'],
			'country'       => $store['country'],
			'lat'           => (string) Store::meta( $id, 'lat' ),
			'lng'           => (string) Store::meta( $id, 'lng' ),
			'phone'         => $store['phone'],
			'email'         => $store['email'],
			'website'       => $store['website'],
			'whatsapp'      => $store['whatsapp'],
			'categories'    => implode( '|', wp_list_pluck( $store['categories'], 'name' ) ),
			'brands'        => implode( '|', wp_list_pluck( $store['tags'], 'name' ) ),
			'hours'         => implode( '; ', $hours ),
			'holiday_hours' => implode( '; ', $holidays ),
			'description'   => wp_strip_all_tags( $post->post_content ),
			'url'           => (string) get_permalink( $post ),
		);

		for ( $i = 1; $i <= 3; $i++ ) {
			$values[ 'custom_' . $i ] = (string) Store::meta( $id, 'custom_' . $i );
		}

		$row = array();
		foreach ( array_keys( $columns ) as $key ) {
			$row[] = isset( $values[ $key ] ) ? (string) $values[ $key ] : '';
		}

		/**
		 * Filters one CSV row.
		 *
		 * @param array $row     Values in column order.
		 * @param int   $id      Store ID.
		 * @param array $columns Columns.
		 */
		return apply_filters( 'multstlo_csv_export_row', $row, $id, $columns );
	}

	/**
	 * Stops spreadsheet apps from running cell values as formulas.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}
}
