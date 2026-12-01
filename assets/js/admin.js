/**
 * Multiple Store Locator admin: All Stores list, Settings and Tools screens.
 *
 * - "Geocode missing stores": geocodes one store per request until none are
 *   left (the server keeps Nominatim requests one second apart).
 * - Copy buttons, the "Export CSV" title button, "Pick on map" for the default
 *   map center, and live hex labels on color inputs.
 */
( function () {
	'use strict';

	var ui = window.multstloAdminUI;
	if ( ! ui ) {
		return;
	}

	var i18n = ui.i18n || {};

	function format( str ) {
		var args = arguments;
		var next = 1;
		return String( str ).replace( /%(\d+)\$[sd]|%[sd]/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) : next++;
			return undefined !== args[ index ] ? args[ index ] : '';
		} );
	}

	function speak( message ) {
		if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
			window.wp.a11y.speak( message );
		}
	}

	function each( selector, callback ) {
		Array.prototype.forEach.call( document.querySelectorAll( selector ), callback );
	}

	/* "Export CSV" next to "Add New Store" on the list screen ------------- */

	function addExportButton() {
		if ( 'list' !== ui.screen ) {
			return;
		}
		var addNew = document.querySelector( '.wrap .page-title-action' );
		if ( ! addNew || document.querySelector( '[data-multstlo-export]' ) ) {
			return;
		}
		var link = document.createElement( 'a' );
		link.className = 'page-title-action';
		link.href = ui.exportUrl;
		link.textContent = i18n.exportCsv;
		link.setAttribute( 'data-multstlo-export', '' );
		addNew.insertAdjacentElement( 'afterend', link );
	}

	/* Copy buttons -------------------------------------------------------- */

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try {
				document.execCommand( 'copy' );
				resolve();
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( area );
		} );
	}

	function initCopyButtons() {
		each( '[data-multstlo-copy]', function ( button ) {
			var original = button.textContent;
			button.addEventListener( 'click', function () {
				copyText( button.getAttribute( 'data-multstlo-copy' ) ).then( function () {
					button.textContent = i18n.copied;
					speak( i18n.copied );
					window.setTimeout( function () {
						button.textContent = original;
					}, 1500 );
				} );
			} );
		} );
	}

	/* Bulk geocoding ------------------------------------------------------ */

	function initBulkGeocode() {
		var buttons = document.querySelectorAll( '[data-multstlo-geocode-missing]' );
		if ( ! buttons.length || ! window.wp || ! window.wp.apiFetch ) {
			return;
		}

		var progress = document.querySelectorAll( '[data-multstlo-geocode-progress]' );
		var running = false;

		function report( text ) {
			Array.prototype.forEach.call( progress, function ( el ) {
				el.textContent = text;
			} );
		}

		function updateCounts( counts ) {
			if ( ! counts ) {
				return;
			}
			var withCoords = counts.total - counts.missing;
			var percent = counts.total ? Math.round( ( withCoords / counts.total ) * 100 ) : 100;
			each( '[data-multstlo-coords-count]', function ( el ) {
				el.textContent = format( i18n.coordsCount, withCoords, counts.total );
			} );
			each( '[data-multstlo-progress-fill]', function ( el ) {
				el.style.width = percent + '%';
			} );
			each( '[data-multstlo-progressbar]', function ( el ) {
				el.setAttribute( 'aria-valuenow', String( percent ) );
			} );
		}

		function run() {
			if ( running ) {
				return;
			}
			running = true;
			var seen = [];
			Array.prototype.forEach.call( buttons, function ( button ) {
				button.disabled = true;
			} );
			report( i18n.starting );

			function step() {
				window.wp
					.apiFetch( { path: ui.geocodeNextPath, method: 'POST', data: { skip: seen } } )
					.then( function ( result ) {
						updateCounts( result.counts );

						if ( result.done ) {
							var left = result.counts ? result.counts.missing : 0;
							var message = left ? format( i18n.done, left ) : i18n.allDone;
							report( message );
							speak( message );
							running = false;
							if ( 'list' === ui.screen ) {
								window.setTimeout( function () {
									window.location.reload();
								}, 1500 );
							}
							return;
						}

						seen.push( result.id );
						var template = 'found' === result.status ? i18n.found : 'no_address' === result.status ? i18n.noAddress : i18n.notFound;
						report( format( template, result.name, result.remaining ) );
						step();
					} )
					.catch( function () {
						report( i18n.failed );
						speak( i18n.failed );
						running = false;
						Array.prototype.forEach.call( buttons, function ( button ) {
							button.disabled = false;
						} );
					} );
			}

			step();
		}

		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', run );
		} );
	}

	/* Settings: color hex labels and "Pick on map" ------------------------ */

	function initColorInputs() {
		each( 'input[data-multstlo-color]', function ( input ) {
			var label = document.querySelector( '[data-multstlo-hex="' + input.id + '"]' );
			var isHex = label && /^#/.test( label.textContent.trim() );
			if ( ! isHex ) {
				return;
			}
			input.addEventListener( 'input', function () {
				label.textContent = input.value;
			} );
		} );
	}

	function initPickOnMap() {
		var button = document.querySelector( '[data-multstlo-pick]' );
		var mapEl = document.querySelector( '[data-multstlo-pick-map]' );
		var latInput = document.getElementById( 'multstlo-default_lat' );
		var lngInput = document.getElementById( 'multstlo-default_lng' );
		var zoomInput = document.getElementById( 'multstlo-default_zoom' );
		var L = window.L;

		if ( ! button || ! mapEl || ! latInput || ! lngInput || ! L ) {
			return;
		}

		var map = null;
		var marker = null;

		function setPoint( latlng ) {
			latInput.value = latlng.lat.toFixed( 6 ).replace( /\.?0+$/, '' );
			lngInput.value = latlng.lng.toFixed( 6 ).replace( /\.?0+$/, '' );
			if ( marker ) {
				marker.setLatLng( latlng );
			} else {
				marker = L.marker( latlng, { draggable: true } ).addTo( map );
				marker.on( 'dragend', function () {
					setPoint( marker.getLatLng() );
				} );
			}
		}

		button.addEventListener( 'click', function () {
			var open = mapEl.hasAttribute( 'hidden' );
			if ( ! open ) {
				mapEl.setAttribute( 'hidden', '' );
				button.textContent = i18n.pickOnMap;
				button.setAttribute( 'aria-expanded', 'false' );
				return;
			}

			mapEl.removeAttribute( 'hidden' );
			button.textContent = i18n.hideMap;
			button.setAttribute( 'aria-expanded', 'true' );

			if ( map ) {
				map.invalidateSize();
				return;
			}

			var tiles = ui.map.tiles || {};
			var lat = parseFloat( latInput.value );
			var lng = parseFloat( lngInput.value );
			var center = isNaN( lat ) || isNaN( lng ) ? ui.map.center : [ lat, lng ];
			var tileOptions = { attribution: tiles.attribution, maxZoom: tiles.maxZoom || 19 };
			if ( tiles.subdomains ) {
				tileOptions.subdomains = tiles.subdomains;
			}

			map = L.map( mapEl, { center: center, zoom: parseInt( zoomInput && zoomInput.value, 10 ) || ui.map.zoom || 2, scrollWheelZoom: false } );
			L.tileLayer( tiles.url, tileOptions ).addTo( map );
			marker = L.marker( center, { draggable: true } ).addTo( map );
			marker.on( 'dragend', function () {
				setPoint( marker.getLatLng() );
			} );
			map.on( 'click', function ( event ) {
				setPoint( event.latlng );
			} );
			map.on( 'zoomend', function () {
				if ( zoomInput ) {
					zoomInput.value = map.getZoom();
				}
			} );
		} );
	}

	/* Help Center: FAQ search, expand/collapse and #faq-… links ---------- */

	function initHelp() {
		var search = document.querySelector( '[data-multstlo-faq-search]' );
		if ( ! search ) {
			return;
		}

		var items = Array.prototype.slice.call( document.querySelectorAll( '[data-multstlo-faq-item]' ) );
		var groups = Array.prototype.slice.call( document.querySelectorAll( '[data-multstlo-faq-group]' ) );
		var count = document.querySelector( '[data-multstlo-faq-count]' );
		var empty = document.querySelector( '[data-multstlo-faq-empty]' );
		var total = items.length;
		var initialCount = count ? count.textContent : '';
		var timer = null;

		function filter() {
			var words = search.value.toLowerCase().trim().split( /\s+/ ).filter( Boolean );
			var shown = 0;

			items.forEach( function ( item ) {
				var text = item.textContent.toLowerCase();
				var match = words.every( function ( word ) {
					return -1 !== text.indexOf( word );
				} );
				item.hidden = ! match;
				if ( match ) {
					shown++;
				}
				// Open matches while searching so the answer is visible.
				item.open = words.length > 0 && match && shown <= 3;
			} );

			groups.forEach( function ( group ) {
				group.hidden = ! group.querySelector( '[data-multstlo-faq-item]:not([hidden])' );
			} );

			if ( empty ) {
				empty.hidden = shown > 0;
			}
			if ( count ) {
				count.textContent = words.length ? format( i18n.faqMatches, shown, total ) : initialCount;
			}
		}

		search.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( filter, 150 );
		} );

		each( '[data-multstlo-faq-toggle]', function ( button ) {
			button.addEventListener( 'click', function () {
				var open = 'open' === button.getAttribute( 'data-multstlo-faq-toggle' );
				items.forEach( function ( item ) {
					if ( ! item.hidden ) {
						item.open = open;
					}
				} );
			} );
		} );

		function openFromHash() {
			var id = window.location.hash.slice( 1 );
			if ( 0 !== id.indexOf( 'faq-' ) ) {
				return;
			}
			var target = document.getElementById( id );
			if ( target && 'DETAILS' === target.tagName ) {
				target.open = true;
				target.scrollIntoView( { block: 'start' } );
				var summary = target.querySelector( 'summary' );
				if ( summary ) {
					summary.focus();
				}
			}
		}

		window.addEventListener( 'hashchange', openFromHash );
		openFromHash();
	}

	function init() {
		initHelp();
		addExportButton();
		initCopyButtons();
		initBulkGeocode();
		initColorInputs();
		initPickOnMap();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
