<?php
/**
 * Store details shown on the single store page.
 *
 * Override by copying to yourtheme/anilsuwal-store-locator/single-store-details.php.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 *
 * @var array $args {
 *     @type array  $store      Store data from multstlo_get_store().
 *     @type array  $hours      Opening hours rows (empty when hidden or not set).
 *     @type array  $holidays   Upcoming holiday hours, each with date_text, label and text (empty when hidden or not set).
 *     @type array  $settings   Plugin settings.
 *     @type string $directions Directions URL (empty when hidden).
 *     @type string $back_url   Link back to the locator page, or empty.
 *     @type string $style      Inline CSS custom properties.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$multstlo_store    = $args['store'];
$multstlo_settings = $args['settings'];
$multstlo_has_map  = $multstlo_settings['single_show_map'] && null !== $multstlo_store['lat'] && null !== $multstlo_store['lng'];
$multstlo_contact  = $multstlo_settings['single_show_contact'];
?>
<div class="multstlo-single <?php echo esc_attr( \anilsuwal16\anilsuwalstorelocator\Appearance::classes() ); ?><?php echo $multstlo_has_map ? '' : ' multstlo-single-no-map'; ?>" style="<?php echo esc_attr( $args['style'] ); ?>">
	<?php
	/**
	 * Fires at the start of the store details.
	 *
	 * @param array $store Store data.
	 */
	do_action( 'multstlo_before_store_details', $multstlo_store );
	?>

	<?php if ( $args['back_url'] ) : ?>
		<p class="multstlo-back"><a href="<?php echo esc_url( $args['back_url'] ); ?>">&larr; <?php esc_html_e( 'Back to store locator', 'anilsuwal-store-locator' ); ?></a></p>
	<?php endif; ?>

	<div class="multstlo-single-grid">
		<div class="multstlo-single-info">
			<?php if ( 'active' !== $multstlo_store['status'] ) : ?>
				<p class="multstlo-badge multstlo-badge-<?php echo esc_attr( $multstlo_store['status'] ); ?>"><?php echo esc_html( $multstlo_store['status_label'] ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== $multstlo_store['address'] ) : ?>
				<h2 class="multstlo-single-heading"><?php esc_html_e( 'Address', 'anilsuwal-store-locator' ); ?></h2>
				<address class="multstlo-single-address">
					<?php
					$multstlo_lines = array_filter(
						array(
							$multstlo_store['street'],
							trim( implode( ' ', array_filter( array( $multstlo_store['city'], $multstlo_store['state'], $multstlo_store['zip'] ) ) ) ),
							$multstlo_store['country'],
						)
					);
					echo implode( '<br>', array_map( 'esc_html', $multstlo_lines ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each line is escaped.
					?>
				</address>
			<?php endif; ?>

			<?php if ( $multstlo_contact && ( $multstlo_store['phone'] || $multstlo_store['email'] || $multstlo_store['website'] ) ) : ?>
				<h2 class="multstlo-single-heading"><?php esc_html_e( 'Contact', 'anilsuwal-store-locator' ); ?></h2>
				<ul class="multstlo-single-contact">
					<?php if ( $multstlo_store['phone'] ) : ?>
						<li><span class="multstlo-label"><?php esc_html_e( 'Phone:', 'anilsuwal-store-locator' ); ?></span> <a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $multstlo_store['phone'] ) ); ?>"><?php echo esc_html( $multstlo_store['phone'] ); ?></a></li>
					<?php endif; ?>
					<?php if ( $multstlo_store['email'] ) : ?>
						<li><span class="multstlo-label"><?php esc_html_e( 'Email:', 'anilsuwal-store-locator' ); ?></span> <a href="<?php echo esc_url( 'mailto:' . $multstlo_store['email'] ); ?>"><?php echo esc_html( $multstlo_store['email'] ); ?></a></li>
					<?php endif; ?>
					<?php if ( $multstlo_store['website'] ) : ?>
						<li><span class="multstlo-label"><?php esc_html_e( 'Website:', 'anilsuwal-store-locator' ); ?></span> <a href="<?php echo esc_url( $multstlo_store['website'] ); ?>" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $multstlo_store['website'] ) ) ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $args['directions'] || ( $multstlo_contact && ( $multstlo_store['phone'] || $multstlo_store['email'] || $multstlo_store['whatsapp'] ) ) ) : ?>
				<div class="multstlo-actions">
					<?php if ( $args['directions'] ) : ?>
						<a class="multstlo-button" href="<?php echo esc_url( $args['directions'] ); ?>" data-multstlo-directions="
						<?php
						echo esc_attr(
							wp_json_encode(
								array(
									'lat' => $multstlo_store['lat'],
									'lng' => $multstlo_store['lng'],
								)
							)
						);
						?>
														" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'anilsuwal-store-locator' ); ?><span class="multstlo-sr-only"> <?php esc_html_e( '(opens in a new tab)', 'anilsuwal-store-locator' ); ?></span></a>
					<?php endif; ?>
					<?php if ( $multstlo_contact && $multstlo_store['phone'] ) : ?>
						<a class="multstlo-button multstlo-button-secondary" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $multstlo_store['phone'] ) ); ?>"><?php esc_html_e( 'Call', 'anilsuwal-store-locator' ); ?></a>
					<?php endif; ?>
					<?php if ( $multstlo_contact && $multstlo_store['email'] ) : ?>
						<a class="multstlo-button multstlo-button-secondary" href="<?php echo esc_url( 'mailto:' . $multstlo_store['email'] ); ?>"><?php esc_html_e( 'Email', 'anilsuwal-store-locator' ); ?></a>
					<?php endif; ?>
					<?php if ( $multstlo_contact && $multstlo_store['whatsapp'] ) : ?>
						<a class="multstlo-button multstlo-button-secondary" href="<?php echo esc_url( 'https://wa.me/' . \anilsuwal16\anilsuwalstorelocator\Store::whatsapp_digits( $multstlo_store['whatsapp'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'anilsuwal-store-locator' ); ?><span class="multstlo-sr-only"> <?php esc_html_e( '(opens in a new tab)', 'anilsuwal-store-locator' ); ?></span></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $multstlo_store['custom_fields'] ) : ?>
				<dl class="multstlo-single-fields">
					<?php foreach ( $multstlo_store['custom_fields'] as $multstlo_field ) : ?>
						<dt><?php echo esc_html( $multstlo_field['label'] ); ?></dt>
						<dd><?php echo esc_html( $multstlo_field['value'] ); ?></dd>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</div>

		<?php if ( $multstlo_has_map ) : ?>
			<div class="multstlo-single-map-wrap">
				<div
					class="multstlo-single-map"
					role="region"
					aria-label="<?php esc_attr_e( 'Store location map', 'anilsuwal-store-locator' ); ?>"
					data-multstlo-single="
					<?php
					echo esc_attr(
						wp_json_encode(
							array(
								'lat'     => $multstlo_store['lat'],
								'lng'     => $multstlo_store['lng'],
								'name'    => $multstlo_store['name'],
								'address' => $multstlo_store['address'],
							)
						)
					);
					?>
										"
				></div>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( $args['hours'] ) : ?>
		<h2 class="multstlo-single-heading"><?php esc_html_e( 'Opening hours', 'anilsuwal-store-locator' ); ?></h2>
		<table class="multstlo-hours">
			<tbody>
				<?php foreach ( $args['hours'] as $multstlo_row ) : ?>
					<tr class="multstlo-hours-<?php echo esc_attr( $multstlo_row['key'] ); ?>">
						<th scope="row"><?php echo esc_html( $multstlo_row['day'] ); ?></th>
						<td><?php echo esc_html( $multstlo_row['text'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php if ( ! empty( $args['holidays'] ) ) : ?>
		<h2 class="multstlo-single-heading"><?php esc_html_e( 'Holiday hours', 'anilsuwal-store-locator' ); ?></h2>
		<table class="multstlo-hours multstlo-holidays">
			<tbody>
				<?php foreach ( $args['holidays'] as $multstlo_row ) : ?>
					<tr>
						<th scope="row">
							<?php echo esc_html( $multstlo_row['date_text'] ); ?>
							<?php if ( '' !== $multstlo_row['label'] ) : ?>
								<span class="multstlo-holiday-name"><?php echo esc_html( $multstlo_row['label'] ); ?></span>
							<?php endif; ?>
						</th>
						<td><?php echo esc_html( $multstlo_row['text'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<?php
	/**
	 * Fires at the end of the store details.
	 *
	 * @param array $store Store data.
	 */
	do_action( 'multstlo_after_store_details', $multstlo_store );
	?>
</div>
