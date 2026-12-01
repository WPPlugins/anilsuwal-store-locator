<?php
/**
 * Help Center page with the FAQ.
 *
 * @package anilsuwal16\anilsuwalstorelocator
 */

namespace anilsuwal16\anilsuwalstorelocator\Admin;

use anilsuwal16\anilsuwalstorelocator\Post_Types;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multiple Store Locator → Help Center: a searchable FAQ grouped by topic, built from
 * what the plugin does today, with links into the matching admin screens.
 */
class Help_Page {

	const SLUG = 'multstlo-help';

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
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
	}

	/**
	 * Page URL.
	 *
	 * @param string $faq Optional FAQ ID to open.
	 * @return string
	 */
	public static function url( $faq = '' ) {
		$url = add_query_arg(
			array(
				'post_type' => Post_Types::POST_TYPE,
				'page'      => self::SLUG,
			),
			admin_url( 'edit.php' )
		);
		return $faq ? $url . '#faq-' . $faq : $url;
	}

	/**
	 * Adds the submenu after Tools.
	 */
	public static function menu() {
		self::$hook_suffix = (string) add_submenu_page(
			'edit.php?post_type=' . Post_Types::POST_TYPE,
			__( 'Multiple Store Locator Help Center', 'anilsuwal-store-locator' ),
			__( 'Help Center', 'anilsuwal-store-locator' ),
			'edit_posts',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * A link to an admin screen.
	 *
	 * @param string $url  URL.
	 * @param string $text Link text.
	 * @return string
	 */
	private static function link( $url, $text ) {
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/**
	 * HTML allowed in answers.
	 *
	 * @return array
	 */
	private static function allowed_html() {
		return array(
			'a'      => array(
				'href'   => array(),
				'target' => array(),
				'rel'    => array(),
			),
			'code'   => array(),
			'strong' => array(),
			'em'     => array(),
			'kbd'    => array(),
			'br'     => array(),
			'ul'     => array(),
			'li'     => array(),
		);
	}

	/**
	 * FAQ grouped by topic.
	 *
	 * @return array<string,array{title:string,items:array<string,array{q:string,a:string}>}>
	 */
	public static function faqs() {
		$type     = Post_Types::POST_TYPE;
		$all      = admin_url( 'edit.php?post_type=' . $type );
		$new      = admin_url( 'post-new.php?post_type=' . $type );
		$missing  = add_query_arg( Store_List::COORDS_VAR, 'missing', $all );
		$tools    = Tools_Page::url();
		$settings = static function ( $tab, $text ) {
			return self::link( Settings_Page::url( $tab ), $text );
		};

		$faqs = array(
			'getting-started' => array(
				'title' => __( 'Getting started', 'anilsuwal-store-locator' ),
				'items' => array(
					'add-locator' => array(
						'q' => __( 'How do I add the store locator to a page?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the Tools page. */
						'a' => sprintf( __( 'Use any of these: the <strong>Multiple Store Locator</strong> block in the block editor, the <strong>Multiple Store Locator</strong> widget in Elementor, or the shortcode <code>[anilsuwal_store_locator]</code> in any page or post. %s lists every option with examples.', 'anilsuwal-store-locator' ), self::link( $tools, __( 'Tools', 'anilsuwal-store-locator' ) ) ),
					),
					'api-key'     => array(
						'q' => __( 'Do I need a Google Maps API key or a paid map account?', 'anilsuwal-store-locator' ),
						'a' => __( 'No. The map uses Leaflet, which is bundled with the plugin, and free map tiles from OpenStreetMap, CARTO or Esri. Addresses are looked up with OpenStreetMap Nominatim. There is no API key and no billing.', 'anilsuwal-store-locator' ),
					),
					'add-store'   => array(
						'q' => __( 'How do I add a store?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the Add New Store screen. */
						'a' => sprintf( __( 'Go to %s. Enter the name and address, click <strong>Get coordinates from address</strong>, check the pin on the map, then click <strong>Publish</strong>. Contact details, opening hours, categories, brands and a store image are optional.', 'anilsuwal-store-locator' ), self::link( $new, __( 'Multiple Store Locator › Add New Store', 'anilsuwal-store-locator' ) ) ),
					),
					'shortcode'   => array(
						'q' => __( 'Which shortcode options are there?', 'anilsuwal-store-locator' ),
						'a' => __( '<ul><li><code>category="retail"</code>: show only one category (use its slug)</li><li><code>radius="25"</code>: the starting search radius</li><li><code>layout="list-left"</code> or <code>layout="list-below"</code></li><li><code>height="600"</code>: map height in pixels, or a CSS length such as <code>70vh</code></li><li><code>zoom="10"</code>: the starting zoom, from 1 to 19</li><li><code>store="123"</code>: a map of a single store</li></ul>If another plugin already uses <code>[anilsuwal_store_locator]</code>, use <code>[anilsuwal_store_locator]</code>. It takes the same options.', 'anilsuwal-store-locator' ),
					),
					'customize'   => array(
						'q' => __( 'How do I change the colors and style to match my site?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the Customization page. */
						'a' => sprintf( __( 'Open %s. Pick colors for links, buttons, text, result cards and borders (or let them follow your theme), the font, text size and corner radius, card and button styles, and the marker shape. The preview updates as you change things, with desktop, mobile, light and dark views. Click <strong>Save Changes</strong> to publish, or <strong>Reset to defaults</strong> to start over.', 'anilsuwal-store-locator' ), self::link( Customize_Page::url(), __( 'Multiple Store Locator › Customization', 'anilsuwal-store-locator' ) ) ),
					),
					'store-limit' => array(
						'q' => __( 'Is there a limit on the number of stores?', 'anilsuwal-store-locator' ),
						'a' => __( 'No. Add as many stores as you need. Searches use an indexed table, so they stay fast with thousands of stores.', 'anilsuwal-store-locator' ),
					),
				),
			),

			'stores'          => array(
				'title' => __( 'Stores and locations', 'anilsuwal-store-locator' ),
				'items' => array(
					'missing-store' => array(
						'q' => __( 'Why doesn\'t a store show on the map or in search results?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the stores without coordinates. */
						'a' => sprintf( __( 'A store must be <strong>published</strong> and have <strong>coordinates</strong>. Stores without coordinates show <em>Missing · Geocode</em> in the Coordinates column: %s. Open the store, click <strong>Get coordinates from address</strong> or place the pin on the map, then update the store.', 'anilsuwal-store-locator' ), self::link( $missing, __( 'see stores without coordinates', 'anilsuwal-store-locator' ) ) ),
					),
					'bulk-geocode'  => array(
						'q' => __( 'How do I add coordinates to many stores at once?', 'anilsuwal-store-locator' ),
						/* translators: 1: link to All Stores, 2: link to the Tools page. */
						'a' => sprintf( __( 'Click <strong>Geocode missing stores</strong> on %1$s or in %2$s. Each address is looked up in turn (Nominatim allows one request per second) and the progress is shown as it goes. Stores that cannot be found are skipped, so you can fix their address or place the pin by hand. A store saved without coordinates is also looked up automatically.', 'anilsuwal-store-locator' ), self::link( $all, __( 'All Stores', 'anilsuwal-store-locator' ) ), self::link( $tools, __( 'Tools › Geocoding', 'anilsuwal-store-locator' ) ) ),
					),
					'pin'           => array(
						'q' => __( 'The pin is in the wrong place. How do I fix it?', 'anilsuwal-store-locator' ),
						'a' => __( 'On the store\'s edit screen, drag the pin or click the map where the store is. The Latitude and Longitude fields update as you move it. Click <strong>Update</strong> to save.', 'anilsuwal-store-locator' ),
					),
					'hours'         => array(
						'q' => __( 'How do opening hours work?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the WordPress General Settings screen. */
						'a' => sprintf( __( 'Set an opening and closing time for each day, or tick <strong>Closed</strong>. A day without times also counts as closed, and leaving every day empty hides opening hours for that store. <strong>Copy the first day to every day</strong> saves typing. For public holidays and other one-off dates, add them under <strong>Holiday hours</strong>: each date is either closed or has its own hours, and replaces the weekly hours on that day. "Today\'s hours" in the results use the site timezone from %s.', 'anilsuwal-store-locator' ), self::link( admin_url( 'options-general.php' ), __( 'Settings › General', 'anilsuwal-store-locator' ) ) ),
					),
					'statuses'      => array(
						'q' => __( 'What do the store statuses do?', 'anilsuwal-store-locator' ),
						'a' => __( 'A store can be <strong>Active</strong>, <strong>Temporarily closed</strong> or <strong>Coming soon</strong>. Closed and coming-soon stores still appear on the map and in results, with a badge so visitors know. You can filter All Stores by status and export one status at a time.', 'anilsuwal-store-locator' ),
					),
					'custom-fields' => array(
						'q' => __( 'Can I add my own fields, like Parking or Payment methods?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › Store Fields. */
						'a' => sprintf( __( 'Yes, up to three text fields. Name them in %s and choose whether each one shows in the results list and in map popups. Then fill them in on each store, in the <strong>Additional fields</strong> box. They always show on store pages.', 'anilsuwal-store-locator' ), $settings( 'fields', __( 'Settings › Store Fields', 'anilsuwal-store-locator' ) ) ),
					),
					'categories'    => array(
						'q' => __( 'What is the difference between categories and brands?', 'anilsuwal-store-locator' ),
						'a' => __( 'Categories can have subcategories (for example Retail › Outlet) and power the category filter visitors see; choosing a category also finds its subcategories. Brands are simple labels, like tags. Both appear in the REST API and in CSV exports.', 'anilsuwal-store-locator' ),
					),
					'export'        => array(
						'q' => __( 'Can I export or copy stores?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Tools › Export stores. */
						'a' => sprintf( __( '%s downloads a CSV file of every store, or of one store status. It opens in Excel, Numbers and Google Sheets. <strong>Duplicate</strong>, under a store\'s name on All Stores, creates a draft copy with the same details. Importing from CSV is not available in this version.', 'anilsuwal-store-locator' ), self::link( $tools, __( 'Tools › Export stores', 'anilsuwal-store-locator' ) ) ),
					),
				),
			),

			'map-search'      => array(
				'title' => __( 'Map and search', 'anilsuwal-store-locator' ),
				'items' => array(
					'search-how'   => array(
						'q' => __( 'How does the visitor search work?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › Search & Results. */
						'a' => sprintf( __( 'Visitors type an address, city or ZIP code, or click <strong>Use my location</strong>. The address is looked up on your server and cached, and stores inside the chosen radius are listed by distance. Searching without a location lists stores by name. If no store is inside the radius, the nearest store is shown instead; you can turn that off in %s.', 'anilsuwal-store-locator' ), $settings( 'search', __( 'Settings › Search & Results', 'anilsuwal-store-locator' ) ) ),
					),
					'list-below'   => array(
						'q' => __( 'Why does the list appear under the map instead of beside it?', 'anilsuwal-store-locator' ),
						/* translators: 1: link to Settings › Map, 2: link to Settings › Search & Results. */
						'a' => sprintf( __( 'The list sits beside the map only when the locator is at least 720px wide; narrower, it stacks under the map, as it does on phones. Set <strong>Locator width</strong> to Wide or Full width in %1$s, or give the Multiple Store Locator block wide or full alignment. Also check <strong>Layout</strong> in %2$s.', 'anilsuwal-store-locator' ), $settings( 'map', __( 'Settings › Map', 'anilsuwal-store-locator' ) ), $settings( 'search', __( 'Settings › Search & Results', 'anilsuwal-store-locator' ) ) ),
					),
					'map-style'    => array(
						'q' => __( 'How do I change the map style or the marker color?', 'anilsuwal-store-locator' ),
						/* translators: 1: link to Settings › Map, 2: link to Customization. */
						'a' => sprintf( __( 'In %1$s, pick OSM Standard, Carto Light, Carto Dark or Esri Imagery. The map height, default center (with <strong>Pick on map</strong>), default zoom, clustering, zoom controls and fullscreen button are there too. Marker color, shape (pin, circle or dot) and size, and cluster colors, are in %2$s.', 'anilsuwal-store-locator' ), $settings( 'map', __( 'Settings › Map', 'anilsuwal-store-locator' ) ), self::link( Customize_Page::url(), __( 'Customization', 'anilsuwal-store-locator' ) ) ),
					),
					'scroll-zoom'  => array(
						'q' => __( 'Why doesn\'t the map zoom when I scroll over it?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › Map. */
						'a' => sprintf( __( 'That is gesture handling. It lets visitors scroll the page past the map. Hold <kbd>Ctrl</kbd> (<kbd>⌘</kbd> on a Mac) while scrolling to zoom, or use two fingers on a phone. Turn it off, or use <strong>Lock scroll-wheel zoom</strong> instead, under Map behaviour in %s.', 'anilsuwal-store-locator' ), $settings( 'map', __( 'Settings › Map', 'anilsuwal-store-locator' ) ) ),
					),
					'use-location' => array(
						'q' => __( '"Use my location" doesn\'t work.', 'anilsuwal-store-locator' ),
						'a' => __( 'Browsers share a visitor\'s location only on secure (<code>https://</code>) sites, and only after the visitor allows it. Check that your site uses HTTPS and that location isn\'t blocked in the browser. When map consent is on, the visitor needs to click <strong>Show map</strong> first.', 'anilsuwal-store-locator' ),
					),
					'countries'    => array(
						'q' => __( 'Searches find places in the wrong country.', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › General. */
						'a' => sprintf( __( 'Limit address lookups to your countries with <strong>Restrict search to countries</strong> in %s, using two-letter codes such as <code>np, in</code> or <code>us</code>.', 'anilsuwal-store-locator' ), $settings( 'general', __( 'Settings › General', 'anilsuwal-store-locator' ) ) ),
					),
					'result-count' => array(
						'q' => __( 'How do I change how many results are shown?', 'anilsuwal-store-locator' ),
						/* translators: 1: link to Settings › Search & Results, 2: link to Settings › General. */
						'a' => sprintf( __( '<strong>Results per load</strong> in %1$s sets how many stores appear before the <strong>Load more</strong> button. <strong>Max results</strong> in %2$s caps a single search. The distance unit and radius choices are in Settings › General as well.', 'anilsuwal-store-locator' ), $settings( 'search', __( 'Settings › Search & Results', 'anilsuwal-store-locator' ) ), $settings( 'general', __( 'Settings › General', 'anilsuwal-store-locator' ) ) ),
					),
					'one-category' => array(
						'q' => __( 'Can I show only one category, or a map of a single store?', 'anilsuwal-store-locator' ),
						'a' => __( 'Yes. <code>[anilsuwal_store_locator category="your-category-slug"]</code>, or the Category option in the block or the Elementor widget, shows only that category and hides the category filter. <code>[anilsuwal_store_locator store="123"]</code> shows a map of one store; each store\'s edit screen shows its own shortcode.', 'anilsuwal-store-locator' ),
					),
					'directions'   => array(
						'q' => __( 'Which app opens for directions?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › General. */
						'a' => sprintf( __( 'Choose Google Maps, Apple Maps, OpenStreetMap or <strong>Detect device</strong> (Apple Maps on iPhone and iPad, Google Maps elsewhere) in %s. When the visitor searched first, the search location is used as the starting point.', 'anilsuwal-store-locator' ), $settings( 'general', __( 'Settings › General', 'anilsuwal-store-locator' ) ) ),
					),
				),
			),

			'pages-seo'       => array(
				'title' => __( 'Store pages and SEO', 'anilsuwal-store-locator' ),
				'items' => array(
					'store-pages' => array(
						'q' => __( 'Does each store get its own page?', 'anilsuwal-store-locator' ),
						/* translators: 1: link to Settings › Store Pages & SEO, 2: link to Settings › General. */
						'a' => sprintf( __( 'Yes, at <code>example.com/stores/store-name/</code> by default, with the map, address, contact buttons, opening hours and a link back to your locator. Change the URL base, choose what the page shows, or turn store pages off in %1$s. Pick the page the back link goes to under <strong>Locator page</strong> in %2$s.', 'anilsuwal-store-locator' ), $settings( 'pages', __( 'Settings › Store Pages & SEO', 'anilsuwal-store-locator' ) ), $settings( 'general', __( 'Settings › General', 'anilsuwal-store-locator' ) ) ),
					),
					'not-found'   => array(
						'q' => __( 'Store pages show "Page not found".', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the Permalinks settings screen. */
						'a' => sprintf( __( 'Open %s and click <strong>Save Changes</strong> once to refresh the site\'s URLs. This also happens automatically when you change the store URL base.', 'anilsuwal-store-locator' ), self::link( admin_url( 'options-permalink.php' ), __( 'Settings › Permalinks', 'anilsuwal-store-locator' ) ) ),
					),
					'schema'      => array(
						'q' => __( 'Is there SEO markup and sitemap support?', 'anilsuwal-store-locator' ),
						'a' => __( 'Each store page includes LocalBusiness JSON-LD with the name, address, coordinates, phone and URL. Store pages are added to the WordPress sitemap and work with the Yoast SEO and Rank Math sitemaps. Both can be turned off in Settings › Store Pages & SEO.', 'anilsuwal-store-locator' ),
					),
				),
			),

			'privacy'         => array(
				'title' => __( 'Privacy and performance', 'anilsuwal-store-locator' ),
				'items' => array(
					'gdpr'     => array(
						'q' => __( 'Is the plugin GDPR friendly?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › Privacy. */
						'a' => sprintf( __( 'Turn on <strong>Map consent</strong> in %s, and the map tiles and "Use my location" wait until the visitor clicks <strong>Show map</strong>. Address searches go through your server, so visitors\' IP addresses are not sent to Nominatim. The plugin also adds suggested text to the WordPress privacy policy guide.', 'anilsuwal-store-locator' ), $settings( 'privacy', __( 'Settings › Privacy', 'anilsuwal-store-locator' ) ) ),
					),
					'services' => array(
						'q' => __( 'Which external services does the plugin use?', 'anilsuwal-store-locator' ),
						'a' => __( 'Map tiles from OpenStreetMap, CARTO or Esri, loaded by the visitor\'s browser. OpenStreetMap Nominatim for address lookups, called from your server. Google Maps, Apple Maps, OpenStreetMap and WhatsApp only when a visitor clicks those links. Each service is listed with its terms and privacy policy in the plugin\'s readme.txt.', 'anilsuwal-store-locator' ),
					),
					'speed'    => array(
						'q' => __( 'Will it slow down my site?', 'anilsuwal-store-locator' ),
						'a' => __( 'By default, the plugin\'s CSS and JavaScript load only on pages that show the locator or a store page (Settings › Advanced), the map loads only when it scrolls into view, and search results and address lookups are cached. Leaflet is bundled, so nothing loads from a CDN.', 'anilsuwal-store-locator' ),
					),
					'outdated' => array(
						'q' => __( 'Search results look out of date.', 'anilsuwal-store-locator' ),
						/* translators: 1: link to Tools › Caches, 2: link to Settings › Advanced. */
						'a' => sprintf( __( 'Results are cached for 12 hours by default and cleared automatically whenever a store changes. To clear them now, use %1$s. While testing, set <strong>Cache search results</strong> to 0 in %2$s.', 'anilsuwal-store-locator' ), self::link( $tools, __( 'Tools › Caches', 'anilsuwal-store-locator' ) ), $settings( 'advanced', __( 'Settings › Advanced', 'anilsuwal-store-locator' ) ) ),
					),
				),
			),

			'developers'      => array(
				'title' => __( 'Customizing and troubleshooting', 'anilsuwal-store-locator' ),
				'items' => array(
					'look'      => array(
						'q' => __( 'Can I change how the locator or store pages look?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to the Customization page. */
						'a' => sprintf( __( 'Most changes need no code: %s has colors, fonts, corner radius, card and button styles and marker shapes, with a live preview. For other tweaks, add CSS in WordPress itself (Appearance › Customize › Additional CSS, or Styles in the Site Editor). For full control, copy <code>locator.php</code> or <code>single-store-details.php</code> from the plugin\'s <code>templates</code> folder to <code>your-theme/anilsuwal-store-locator/</code> and edit the copy, or add a <code>single-multstlo_store.php</code> template to your theme.', 'anilsuwal-store-locator' ), self::link( Customize_Page::url(), __( 'Customization', 'anilsuwal-store-locator' ) ) ),
					),
					'api'       => array(
						'q' => __( 'Is there an API for developers?', 'anilsuwal-store-locator' ),
						'a' => __( 'Yes, a read-only REST API: <code>/wp-json/anilsuwal-store-locator/v1/stores</code>, <code>/stores/{id}</code> and <code>/search</code> (by address or coordinates, with radius, category and keyword). Filters such as <code>multstlo_store_data</code>, <code>multstlo_search_args</code> and <code>multstlo_schema</code> change the plugin\'s behaviour from your own code.', 'anilsuwal-store-locator' ),
					),
					'ajax'      => array(
						'q' => __( 'The locator doesn\'t start inside a popup, tab or AJAX-loaded area.', 'anilsuwal-store-locator' ),
						'a' => __( 'Call <code>window.multstloBoot( container )</code> after the content is added to the page. Elementor widgets and popups are handled automatically.', 'anilsuwal-store-locator' ),
					),
					'translate' => array(
						'q' => __( 'Can I translate the plugin or use it on a multilingual site?', 'anilsuwal-store-locator' ),
						'a' => __( 'Yes. The plugin is translation-ready and supports right-to-left languages. With WPML or Polylang, stores, categories and brands can be translated, and searches show stores in the visitor\'s language.', 'anilsuwal-store-locator' ),
					),
					'multisite' => array(
						'q' => __( 'Does it work on multisite?', 'anilsuwal-store-locator' ),
						'a' => __( 'Yes. Each site has its own stores and settings, and network activation sets up every site.', 'anilsuwal-store-locator' ),
					),
					'uninstall' => array(
						'q' => __( 'What happens to my stores if I delete the plugin?', 'anilsuwal-store-locator' ),
						/* translators: %s: link to Settings › Advanced. */
						'a' => sprintf( __( 'They are kept, so reinstalling brings everything back. To remove all stores, categories, brands and settings when the plugin is deleted, turn on <strong>Uninstall</strong> in %s first.', 'anilsuwal-store-locator' ), $settings( 'advanced', __( 'Settings › Advanced', 'anilsuwal-store-locator' ) ) ),
					),
				),
			),
		);

		/**
		 * Filters the Help Center FAQ.
		 *
		 * Each group has a title and items keyed by a unique ID (used for #faq-{id} links).
		 * Each item has q (question, plain text) and a (answer, limited HTML).
		 *
		 * @param array $faqs FAQ groups keyed by ID.
		 */
		return apply_filters( 'multstlo_help_faqs', $faqs );
	}

	/**
	 * Renders the page.
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$faqs    = self::faqs();
		$total   = 0;
		$allowed = self::allowed_html();
		foreach ( $faqs as $group ) {
			$total += count( $group['items'] );
		}
		$box  = 'tw-flex tw-flex-col tw-border tw-border-solid tw-border-wp-line tw-bg-white';
		$head = 'tw-m-0 tw-border-0 tw-border-b tw-border-solid tw-border-wp-line-2 tw-px-3.5 tw-py-2.5 tw-text-wp-base tw-font-semibold';
		?>
		<div class="wrap">
			<div class="tw-flex tw-flex-col tw-gap-4">
				<div class="tw-flex tw-flex-col tw-gap-1">
					<h1 class="tw-m-0 tw-p-0"><?php esc_html_e( 'Help Center', 'anilsuwal-store-locator' ); ?></h1>
					<p class="tw-m-0 tw-text-wp-sm tw-text-wp-muted">
						<?php
						/* translators: %s: plugin version. */
						echo esc_html( sprintf( __( 'Answers to common questions about Multiple Store Locator %s.', 'anilsuwal-store-locator' ), MULTSTLO_VERSION ) );
						?>
					</p>
				</div>

				<div class="tw-grid tw-grid-cols-1 tw-items-start tw-gap-5 lg:tw-grid-cols-[minmax(0,1fr)_280px]">
					<div class="tw-flex tw-min-w-0 tw-flex-col tw-gap-4">

						<div class="<?php echo esc_attr( $box ); ?> tw-gap-2 tw-p-3.5" role="search">
							<label for="multstlo-faq-search" class="tw-text-wp-sm tw-font-semibold tw-text-wp-ink"><?php esc_html_e( 'Search the FAQ', 'anilsuwal-store-locator' ); ?></label>
							<div class="tw-flex tw-flex-wrap tw-items-center tw-gap-2">
								<input type="search" id="multstlo-faq-search" class="tw-min-w-0 tw-flex-1 tw-px-2 tw-py-1.5" placeholder="<?php esc_attr_e( 'For example: coordinates, layout, consent', 'anilsuwal-store-locator' ); ?>" autocomplete="off" data-multstlo-faq-search>
								<button type="button" class="button" data-multstlo-faq-toggle="open"><?php esc_html_e( 'Expand all', 'anilsuwal-store-locator' ); ?></button>
								<button type="button" class="button" data-multstlo-faq-toggle="close"><?php esc_html_e( 'Collapse all', 'anilsuwal-store-locator' ); ?></button>
							</div>
							<p class="tw-m-0 tw-text-wp-xs tw-text-wp-muted" role="status" aria-live="polite" data-multstlo-faq-count data-total="<?php echo esc_attr( (string) $total ); ?>">
								<?php
								/* translators: %d: number of questions. */
								echo esc_html( sprintf( _n( '%d question', '%d questions', $total, 'anilsuwal-store-locator' ), $total ) );
								?>
							</p>
						</div>

						<?php foreach ( $faqs as $group_id => $group ) : ?>
							<section id="<?php echo esc_attr( 'faq-group-' . $group_id ); ?>" class="<?php echo esc_attr( $box ); ?>" data-multstlo-faq-group aria-labelledby="<?php echo esc_attr( 'faq-group-title-' . $group_id ); ?>">
								<h2 id="<?php echo esc_attr( 'faq-group-title-' . $group_id ); ?>" class="<?php echo esc_attr( $head ); ?>"><?php echo esc_html( $group['title'] ); ?></h2>
								<div class="tw-flex tw-flex-col">
									<?php foreach ( $group['items'] as $item_id => $item ) : ?>
										<details id="<?php echo esc_attr( 'faq-' . $item_id ); ?>" class="tw-border-0 tw-border-t tw-border-solid tw-border-wp-line-3 first:tw-border-t-0" data-multstlo-faq-item>
											<summary class="tw-cursor-pointer tw-px-3.5 tw-py-3 tw-text-wp-sm tw-font-semibold tw-text-wp-ink hover:tw-text-wp-blue focus-visible:tw-shadow-wp-selected"><?php echo esc_html( $item['q'] ); ?></summary>
											<div class="multstlo-faq-answer tw-px-3.5 tw-pb-3.5 tw-text-wp-sm tw-leading-relaxed tw-text-wp-body"><?php echo wp_kses( $item['a'], $allowed ); ?></div>
										</details>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endforeach; ?>

						<p class="tw-m-0 tw-border tw-border-solid tw-border-wp-line tw-bg-white tw-p-3.5 tw-text-wp-sm" data-multstlo-faq-empty hidden>
							<?php esc_html_e( 'No questions match your search. Try another word, or ask on the support forum.', 'anilsuwal-store-locator' ); ?>
						</p>
					</div>

					<aside class="tw-flex tw-flex-col tw-gap-4 lg:tw-sticky lg:tw-top-12">
						<section class="<?php echo esc_attr( $box ); ?>" aria-labelledby="multstlo-help-topics">
							<h2 id="multstlo-help-topics" class="<?php echo esc_attr( $head ); ?>"><?php esc_html_e( 'Topics', 'anilsuwal-store-locator' ); ?></h2>
							<ul class="tw-m-0 tw-flex tw-list-none tw-flex-col tw-gap-1.5 tw-p-3.5 tw-text-wp-sm">
								<?php foreach ( $faqs as $group_id => $group ) : ?>
									<li class="tw-m-0 tw-flex tw-justify-between tw-gap-2">
										<a href="<?php echo esc_url( '#faq-group-' . $group_id ); ?>"><?php echo esc_html( $group['title'] ); ?></a>
										<span class="tw-text-wp-muted"><?php echo esc_html( number_format_i18n( count( $group['items'] ) ) ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>

						<section class="<?php echo esc_attr( $box ); ?>" aria-labelledby="multstlo-help-links">
							<h2 id="multstlo-help-links" class="<?php echo esc_attr( $head ); ?>"><?php esc_html_e( 'Quick links', 'anilsuwal-store-locator' ); ?></h2>
							<ul class="tw-m-0 tw-flex tw-list-none tw-flex-col tw-gap-1.5 tw-p-3.5 tw-text-wp-sm">
								<li class="tw-m-0"><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . Post_Types::POST_TYPE ) ); ?>"><?php esc_html_e( 'Add New Store', 'anilsuwal-store-locator' ); ?></a></li>
								<li class="tw-m-0"><a href="<?php echo esc_url( Settings_Page::url() ); ?>"><?php esc_html_e( 'Settings', 'anilsuwal-store-locator' ); ?></a></li>
								<li class="tw-m-0"><a href="<?php echo esc_url( Customize_Page::url() ); ?>"><?php esc_html_e( 'Customization: colors and styles', 'anilsuwal-store-locator' ); ?></a></li>
								<li class="tw-m-0"><a href="<?php echo esc_url( Tools_Page::url() ); ?>"><?php esc_html_e( 'Tools: shortcode, export, geocoding', 'anilsuwal-store-locator' ); ?></a></li>
								<li class="tw-m-0"><a href="<?php echo esc_url( add_query_arg( Store_List::COORDS_VAR, 'missing', admin_url( 'edit.php?post_type=' . Post_Types::POST_TYPE ) ) ); ?>"><?php esc_html_e( 'Stores without coordinates', 'anilsuwal-store-locator' ); ?></a></li>
							</ul>
						</section>

						<section class="<?php echo esc_attr( $box ); ?>" aria-labelledby="multstlo-help-support">
							<h2 id="multstlo-help-support" class="<?php echo esc_attr( $head ); ?>"><?php esc_html_e( 'Still stuck?', 'anilsuwal-store-locator' ); ?></h2>
							<div class="tw-flex tw-flex-col tw-gap-2 tw-p-3.5 tw-text-wp-sm">
								<span><?php esc_html_e( 'Ask on the support forum. Copy your system info from Tools and include it in your post.', 'anilsuwal-store-locator' ); ?></span>
								<div class="tw-flex tw-flex-wrap tw-gap-2">
									<a class="button button-primary" href="https://wordpress.org/support/plugin/anilsuwal-store-locator/" target="_blank" rel="noopener"><?php esc_html_e( 'Support forum', 'anilsuwal-store-locator' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'anilsuwal-store-locator' ); ?></span></a>
									<a class="button" href="<?php echo esc_url( Tools_Page::url() ); ?>"><?php esc_html_e( 'System info', 'anilsuwal-store-locator' ); ?></a>
								</div>
							</div>
						</section>
					</aside>
				</div>
			</div>
		</div>
		<?php
	}
}
