<?php
/**
 * Store locator markup.
 *
 * Override by copying to yourtheme/anilsuwal-store-locator/locator.php.
 * Results are added by assets/js/frontend.js, which relies on the
 * data-multstlo-* attributes and the multstlo-* classes used below.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 *
 * @var array $args {
 *     @type string $id         Unique element ID.
 *     @type string $width      Width (alignwide/alignfull) and Customization classes.
 *     @type string $layout     list_left or list_below.
 *     @type string $style      Inline CSS custom properties.
 *     @type array  $config     Per-locator config for the script.
 *     @type float[] $radii     Radius options.
 *     @type float  $radius     Selected radius.
 *     @type string $unit       Unit label.
 *     @type string $categories Category dropdown HTML, or empty.
 *     @type array  $settings   Plugin settings.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$multstlo_results = static function () use ( $args ) {
	?>
	<div class="multstlo-results">
		<div class="multstlo-results-header">
			<p class="multstlo-status" data-multstlo-status role="status" aria-live="polite"></p>
			<?php if ( $args['settings']['show_sort'] ) : ?>
				<div class="multstlo-sort">
					<label for="<?php echo esc_attr( $args['id'] ); ?>-sort"><?php esc_html_e( 'Sort by', 'anilsuwal-store-locator' ); ?></label>
					<select id="<?php echo esc_attr( $args['id'] ); ?>-sort" class="multstlo-select" data-multstlo-sort>
						<option value="distance" <?php selected( $args['config']['sort'], 'distance' ); ?>><?php esc_html_e( 'Distance', 'anilsuwal-store-locator' ); ?></option>
						<option value="name" <?php selected( $args['config']['sort'], 'name' ); ?>><?php esc_html_e( 'Name', 'anilsuwal-store-locator' ); ?></option>
					</select>
				</div>
			<?php endif; ?>
		</div>
		<ol class="multstlo-list" data-multstlo-list aria-label="<?php esc_attr_e( 'Store results', 'anilsuwal-store-locator' ); ?>"></ol>
		<button type="button" class="multstlo-button multstlo-load-more" data-multstlo-more hidden><?php esc_html_e( 'Load more', 'anilsuwal-store-locator' ); ?></button>
	</div>
	<?php
};

$multstlo_map = static function () {
	?>
	<div class="multstlo-map-wrap">
		<div class="multstlo-map" data-multstlo-map role="region" aria-label="<?php esc_attr_e( 'Store map', 'anilsuwal-store-locator' ); ?>"></div>
	</div>
	<?php
};
?>
<div
	id="<?php echo esc_attr( $args['id'] ); ?>"
	class="multstlo-locator multstlo-layout-<?php echo esc_attr( $args['layout'] ); ?><?php echo $args['width'] ? ' ' . esc_attr( $args['width'] ) : ''; ?>"
	style="<?php echo esc_attr( $args['style'] ); ?>"
	data-multstlo-config="<?php echo esc_attr( wp_json_encode( $args['config'] ) ); ?>"
>
	<?php
	/**
	 * Fires before the locator search form.
	 *
	 * @param array $args Template arguments.
	 */
	do_action( 'multstlo_before_locator', $args );
	?>

	<form class="multstlo-search" data-multstlo-form role="search" aria-label="<?php esc_attr_e( 'Find a store', 'anilsuwal-store-locator' ); ?>" novalidate>
		<div class="multstlo-field multstlo-field-address">
			<label for="<?php echo esc_attr( $args['id'] ); ?>-address"><?php esc_html_e( 'Location', 'anilsuwal-store-locator' ); ?></label>
			<div class="multstlo-input-group">
				<input
					type="search"
					id="<?php echo esc_attr( $args['id'] ); ?>-address"
					name="address"
					class="multstlo-input"
					placeholder="<?php esc_attr_e( 'Address, city or ZIP code', 'anilsuwal-store-locator' ); ?>"
					autocomplete="off"
				>
				<?php if ( $args['settings']['show_geolocation'] ) : ?>
					<button type="button" class="multstlo-locate" data-multstlo-locate aria-label="<?php esc_attr_e( 'Use my location', 'anilsuwal-store-locator' ); ?>" title="<?php esc_attr_e( 'Use my location', 'anilsuwal-store-locator' ); ?>">
						<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zm8.94 3A9 9 0 0 0 13 3.06V1h-2v2.06A9 9 0 0 0 3.06 11H1v2h2.06A9 9 0 0 0 11 20.94V23h2v-2.06A9 9 0 0 0 20.94 13H23v-2h-2.06zM12 19a7 7 0 1 1 0-14 7 7 0 0 1 0 14z"/></svg>
					</button>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $args['settings']['show_keyword_search'] ) : ?>
			<div class="multstlo-field multstlo-field-keyword">
				<label for="<?php echo esc_attr( $args['id'] ); ?>-keyword"><?php esc_html_e( 'Store name', 'anilsuwal-store-locator' ); ?></label>
				<input type="search" id="<?php echo esc_attr( $args['id'] ); ?>-keyword" name="keyword" class="multstlo-input" autocomplete="off">
			</div>
		<?php endif; ?>

		<?php if ( $args['settings']['show_radius'] ) : ?>
			<div class="multstlo-field multstlo-field-radius">
				<label for="<?php echo esc_attr( $args['id'] ); ?>-radius"><?php esc_html_e( 'Radius', 'anilsuwal-store-locator' ); ?></label>
				<select id="<?php echo esc_attr( $args['id'] ); ?>-radius" name="radius" class="multstlo-select">
					<?php foreach ( $args['radii'] as $multstlo_radius ) : ?>
						<option value="<?php echo esc_attr( (string) $multstlo_radius ); ?>"<?php selected( (float) $multstlo_radius, (float) $args['radius'] ); ?>><?php echo esc_html( number_format_i18n( $multstlo_radius, floor( $multstlo_radius ) === $multstlo_radius ? 0 : 1 ) . ' ' . $args['unit'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php else : ?>
			<input type="hidden" name="radius" value="<?php echo esc_attr( (string) $args['radius'] ); ?>">
		<?php endif; ?>

		<?php if ( '' !== $args['categories'] ) : ?>
			<div class="multstlo-field multstlo-field-category">
				<label for="<?php echo esc_attr( $args['id'] ); ?>-category"><?php esc_html_e( 'Category', 'anilsuwal-store-locator' ); ?></label>
				<?php echo $args['categories']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by wp_dropdown_categories(). ?>
			</div>
		<?php endif; ?>

		<div class="multstlo-field multstlo-field-submit">
			<button type="submit" class="multstlo-button"><?php esc_html_e( 'Search', 'anilsuwal-store-locator' ); ?></button>
		</div>
	</form>

	<div class="multstlo-body">
		<?php
		if ( 'list_below' === $args['layout'] ) {
			$multstlo_map();
			$multstlo_results();
		} else {
			$multstlo_results();
			$multstlo_map();
		}
		?>
	</div>

	<?php
	/**
	 * Fires after the locator.
	 *
	 * @param array $args Template arguments.
	 */
	do_action( 'multstlo_after_locator', $args );
	?>
</div>
