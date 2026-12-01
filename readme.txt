=== Multiple Store Locator ===
Contributors: anilsuwal16
Tags: store locator, map, leaflet, openstreetmap, locations
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A full store locator on Leaflet and OpenStreetMap. No Google API key, no map billing, no store limit.

== Description ==

Multiple Store Locator adds a searchable map of your stores to any page. Visitors search by address or ZIP code, or use their current location, and see the nearest stores on the map and in a list beside it.

The map runs on [Leaflet](https://leafletjs.com/) and OpenStreetMap, so you don't need a Google Maps API key or a billing account. Everything is free, with no store limit.

= Features =

* Unlimited stores with address, phone, email, website, opening hours, categories and brands
* Holiday hours: close a store or change its hours on specific dates, such as public holidays
* Get coordinates from the address, or place the pin on a map
* Search by address, ZIP code or the visitor's location, with radius and category filters
* A results list that stays in sync with the map, with marker clustering and directions links
* A page for each store with a map, contact details and opening hours
* A Customization page with a live preview for colors, fonts, card styles and markers
* Add the locator with a block, a shortcode or an Elementor widget
* Optional consent before map tiles load
* Translation-ready, with RTL support

== External services ==

This plugin relies on the third-party services below to show maps, turn addresses into coordinates and open directions. It does not send data anywhere else, and it has no tracking or analytics.

You can delay all map tile requests until the visitor agrees: turn on Multiple Store Locator > Settings > Privacy > Map consent. The plugin also adds suggested text to Settings > Privacy > Policy Guide.

= OpenStreetMap tile server =

Map images for the "OSM Standard" style come from tile.openstreetmap.org, run by the OpenStreetMap Foundation. They are requested by the visitor's browser whenever a map is shown: the store locator, store pages and the map in the store edit screen. The tile server receives the visitor's IP address, browser details (user agent and referring page) and the map area being viewed.

* Tile usage policy: https://operations.osmfoundation.org/policies/tiles/
* Terms of use: https://osmfoundation.org/wiki/Terms_of_Use
* Privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

= CARTO basemaps =

Used only when you choose the "Carto Light" or "Carto Dark" map style. The visitor's browser requests map images from basemaps.cartocdn.com, run by CARTO, and sends the same information as above.

* Terms of service: https://carto.com/legal
* Privacy policy: https://carto.com/privacy

= Esri World Imagery =

Used only when you choose the "Esri Imagery" map style. The visitor's browser requests satellite images from server.arcgisonline.com, run by Esri, and sends the same information as above.

* Terms of use: https://www.esri.com/en-us/legal/terms/full-master-agreement
* Privacy policy: https://www.esri.com/en-us/privacy/overview

= OpenStreetMap Nominatim (geocoding) =

Nominatim, run by the OpenStreetMap Foundation, turns addresses into coordinates. Your server, not the visitor's browser, sends the request to nominatim.openstreetmap.org:

* when you click "Get coordinates from address" on a store, or save a store without coordinates. The store's address is sent.
* when you click "Geocode missing stores" on All Stores or in Tools. The address of each store without coordinates is sent, one per second.
* when a visitor searches for an address, city or ZIP code. The text they typed is sent. The visitor's IP address is not sent.

Each request also sends your site's address (in the User-Agent and Referer headers), your site language, the optional country restriction and, if you add one in Settings > Advanced, your contact email. Results are cached on your server for 30 days (failed lookups for 1 day), requests are spaced at least one second apart, and each visitor is limited to 20 uncached lookups every 10 minutes.

* Usage policy: https://operations.osmfoundation.org/policies/nominatim/
* Terms of use: https://osmfoundation.org/wiki/Terms_of_Use
* Privacy policy: https://osmfoundation.org/wiki/Privacy_Policy

= Directions: Google Maps, Apple Maps, OpenStreetMap =

The "Directions" and "Get directions" links open Google Maps, Apple Maps or OpenStreetMap, as chosen in Settings > General ("Detect device" opens Apple Maps on iPhone and iPad and Google Maps elsewhere). Nothing is sent until the visitor clicks a link. The link contains the store's coordinates and, if the visitor searched first, their search location.

* Google Maps: terms https://policies.google.com/terms, privacy https://policies.google.com/privacy
* Apple Maps: terms https://www.apple.com/legal/internet-services/maps/terms-en.html, privacy https://www.apple.com/legal/privacy/
* OpenStreetMap: terms https://osmfoundation.org/wiki/Terms_of_Use, privacy https://osmfoundation.org/wiki/Privacy_Policy

= WhatsApp =

The "WhatsApp" button opens wa.me, run by WhatsApp (Meta), with the store's WhatsApp number. Nothing is sent until the visitor clicks it.

* Terms of service: https://www.whatsapp.com/legal/terms-of-service
* Privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Third-party libraries ==

These libraries are bundled in `assets/vendor/`. The readable source files ship next to the minified ones.

* Leaflet 1.9.4, BSD 2-Clause License, https://github.com/Leaflet/Leaflet
* Leaflet.markercluster 1.5.3, MIT License, https://github.com/Leaflet/Leaflet.markercluster

== Installation ==

1. Upload the `anilsuwal-store-locator` folder to `/wp-content/plugins/`, or install the plugin from Plugins > Add New.
2. Activate the plugin.
3. Go to Multiple Store Locator > Add New Store and add your first store. Fill in the address and click "Get coordinates from address", or place the pin on the map.
4. Add the "Multiple Store Locator" block, the Elementor widget, or the `[anilsuwal_store_locator]` shortcode to a page.
5. Adjust the map, search and layout options in Multiple Store Locator > Settings. Multiple Store Locator > Tools shows every way to add the locator.

== Frequently Asked Questions ==

= Do I need a Google Maps API key? =

No. The plugin uses Leaflet with free map tiles from OpenStreetMap, CARTO or Esri.

= Why doesn't my store show up on the map? =

A store needs coordinates. Click "Geocode missing stores" on the store list or in Multiple Store Locator > Tools, or open the store and click "Get coordinates from address".

= Is the plugin GDPR-friendly? =

Turn on Multiple Store Locator > Settings > Privacy > Map consent. Map tiles and location lookups then wait until the visitor agrees. Address searches go through your server, so the visitor's IP address is not sent to Nominatim.

== Screenshots ==

1. The store locator after an address search. Results are sorted by distance, and the popup shows the address, phone, today's hours and a directions link.
2. On phones, the map and the results list stack in one column.
3. Each store gets its own page with a map, contact buttons, custom fields, weekly opening hours and holiday hours.
4. All Stores shows each store's address, category, status and coordinates. Stores without coordinates can be geocoded in one click.
5. Editing a store: get coordinates from the address, or drag the pin on the map.
6. Customization: colors, fonts, card and button styles, with a live preview.
7. Settings, grouped in tabs: distance unit, radius options, directions provider, map, search, store pages and more.
8. Tools: every way to add the locator, CSV export, geocoding progress, caches and system info.

== Changelog ==

= 1.0.1 =
* New: Holiday hours. Close a store or give it different hours on specific dates. They show in the locator's "Today" line and on the store page.
* New: Holiday hours column in the CSV export.
* Fix: The "Export CSV" button on All Stores showed "The link you followed has expired" instead of downloading the file.

= 1.0.0 =
* First release.
