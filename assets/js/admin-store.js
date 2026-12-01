/**
 * Store edit screen: map picker, geocoding, opening hours and holiday hours helpers.
 */
( function () {
	'use strict';

	var config = window.multstloAdmin;
	var L = window.L;

	if ( ! config ) {
		return;
	}

	var i18n = config.i18n || {};

	function byId( id ) {
		return document.getElementById( id );
	}

	function format( str, value ) {
		return String( str ).replace( '%s', value );
	}

	/* Map picker ---------------------------------------------------------- */

	function initMapPicker() {
		var mapEl = byId( 'multstlo-map-picker' );
		var latInput = byId( 'multstlo_lat' );
		var lngInput = byId( 'multstlo_lng' );
		var status = byId( 'multstlo-geocode-status' );
		var button = byId( 'multstlo-geocode' );

		if ( ! mapEl || ! latInput || ! lngInput || ! L ) {
			return;
		}

		var marker = null;
		var lat = parseFloat( latInput.value );
		var lng = parseFloat( lngInput.value );
		var hasPoint = ! isNaN( lat ) && ! isNaN( lng );

		var map = L.map( mapEl, {
			center: hasPoint ? [ lat, lng ] : config.center,
			zoom: hasPoint ? 15 : config.zoom,
			scrollWheelZoom: false,
		} );

		var tileOptions = { attribution: config.tiles.attribution, maxZoom: config.tiles.maxZoom || 19 };
		if ( config.tiles.subdomains ) {
			tileOptions.subdomains = config.tiles.subdomains;
		}
		L.tileLayer( config.tiles.url, tileOptions ).addTo( map );

		map.on( 'click', function () {
			map.scrollWheelZoom.enable();
		} );
		mapEl.addEventListener( 'mouseleave', function () {
			map.scrollWheelZoom.disable();
		} );

		var STATUS_CLASSES = {
			info: 'tw-text-wp-xs tw-text-wp-muted',
			success: 'tw-text-wp-xs tw-text-wp-green',
			error: 'tw-text-wp-xs tw-font-semibold tw-text-wp-danger',
		};

		function setStatus( text, type ) {
			status.textContent = text || '';
			status.className = STATUS_CLASSES[ type ] || STATUS_CLASSES.info;
		}

		var color = /^#[0-9a-f]{3,8}$/i.test( config.markerColor || '' ) ? config.markerColor : '#2271b1';
		var pinIcon = L.divIcon( {
			className: 'multstlo-admin-pin',
			html: '<svg width="34" height="48" viewBox="0 0 34 48" aria-hidden="true" focusable="false"><path d="M17 47C17 47 33 29 33 17A16 16 0 0 0 1 17C1 29 17 47 17 47Z" fill="' + color + '" stroke="#fff" stroke-width="2"></path><circle cx="17" cy="17" r="6" fill="#fff"></circle></svg>',
			iconSize: [ 34, 48 ],
			iconAnchor: [ 17, 47 ],
		} );

		function writeInputs( latlng ) {
			latInput.value = latlng.lat.toFixed( 7 ).replace( /\.?0+$/, '' );
			lngInput.value = latlng.lng.toFixed( 7 ).replace( /\.?0+$/, '' );
		}

		function placeMarker( latlng, pan ) {
			if ( ! marker ) {
				marker = L.marker( latlng, { icon: pinIcon, draggable: true, autoPan: true, keyboard: true, title: i18n.pinLabel } ).addTo( map );
				marker.on( 'dragend', function () {
					writeInputs( marker.getLatLng() );
					setStatus( i18n.moved, 'info' );
				} );
			} else {
				marker.setLatLng( latlng );
			}
			if ( pan ) {
				map.setView( latlng, Math.max( map.getZoom(), 15 ) );
			}
		}

		if ( hasPoint ) {
			placeMarker( L.latLng( lat, lng ), false );
		}

		map.on( 'click', function ( event ) {
			placeMarker( event.latlng, false );
			writeInputs( event.latlng );
			setStatus( i18n.moved, 'info' );
		} );

		function onInputChange() {
			var newLat = parseFloat( String( latInput.value ).replace( ',', '.' ) );
			var newLng = parseFloat( String( lngInput.value ).replace( ',', '.' ) );
			if ( ! isNaN( newLat ) && ! isNaN( newLng ) && Math.abs( newLat ) <= 90 && Math.abs( newLng ) <= 180 ) {
				placeMarker( L.latLng( newLat, newLng ), true );
			}
		}
		latInput.addEventListener( 'change', onInputChange );
		lngInput.addEventListener( 'change', onInputChange );

		if ( button ) {
			button.addEventListener( 'click', function () {
				var data = {};
				[ 'street', 'city', 'state', 'zip', 'country' ].forEach( function ( field ) {
					var input = byId( 'multstlo_' + field );
					data[ field ] = input ? input.value : '';
				} );

				button.disabled = true;
				setStatus( i18n.geocoding, 'info' );

				window.wp
					.apiFetch( { path: config.geocodePath, method: 'POST', data: data } )
					.then( function ( result ) {
						var latlng = L.latLng( result.lat, result.lng );
						placeMarker( latlng, true );
						writeInputs( latlng );
						setStatus( format( i18n.foundAs, result.label || ( result.lat + ', ' + result.lng ) ), 'success' );
					} )
					.catch( function ( error ) {
						setStatus( error && error.message ? error.message : i18n.error, 'error' );
					} )
					.then( function () {
						button.disabled = false;
					} );
			} );
		}

		// The map needs a resize when its box was collapsed or the layout changed.
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( function () {
				map.invalidateSize();
			} ).observe( mapEl );
		}
		if ( window.jQuery ) {
			window.jQuery( document ).on( 'postbox-toggled', function () {
				window.setTimeout( function () {
					map.invalidateSize();
				}, 50 );
			} );
		}
	}

	/* Opening hours ------------------------------------------------------- */

	function initHours() {
		var table = document.querySelector( '.multstlo-hours-table' );
		if ( ! table ) {
			return;
		}

		function sync( row ) {
			var closed = row.querySelector( '.multstlo-closed-toggle' );
			row.querySelectorAll( 'input[type="time"]' ).forEach( function ( input ) {
				input.disabled = closed.checked;
			} );
		}

		table.addEventListener( 'change', function ( event ) {
			if ( event.target.classList.contains( 'multstlo-closed-toggle' ) ) {
				sync( event.target.closest( '[data-multstlo-day]' ) );
			}
		} );

		var copy = byId( 'multstlo-copy-hours' );
		if ( copy ) {
			copy.addEventListener( 'click', function () {
				var rows = table.querySelectorAll( '[data-multstlo-day]' );
				if ( ! rows.length ) {
					return;
				}
				var first = rows[ 0 ];
				var times = first.querySelectorAll( 'input[type="time"]' );
				var closed = first.querySelector( '.multstlo-closed-toggle' ).checked;

				Array.prototype.forEach.call( rows, function ( row, index ) {
					if ( 0 === index ) {
						return;
					}
					var inputs = row.querySelectorAll( 'input[type="time"]' );
					inputs[ 0 ].value = times[ 0 ].value;
					inputs[ 1 ].value = times[ 1 ].value;
					row.querySelector( '.multstlo-closed-toggle' ).checked = closed;
					sync( row );
				} );

				if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
					window.wp.a11y.speak( i18n.copied );
				}
			} );
		}
	}

	/* Holiday hours ------------------------------------------------------- */

	function initSpecialHours() {
		var box = document.querySelector( '[data-multstlo-special-hours]' );
		if ( ! box ) {
			return;
		}

		var rows = box.querySelector( '[data-multstlo-special-rows]' );
		var template = box.querySelector( '[data-multstlo-special-template]' );
		var head = box.querySelector( '[data-multstlo-special-head]' );
		var empty = box.querySelector( '[data-multstlo-special-empty]' );
		var next = rows.children.length;

		function refresh() {
			var has = rows.children.length > 0;
			head.hidden = ! has;
			empty.hidden = has;
		}

		box.querySelector( '[data-multstlo-special-add]' ).addEventListener( 'click', function () {
			var html = template.innerHTML.replace( /__index__/g, String( next++ ) );
			rows.insertAdjacentHTML( 'beforeend', html );
			refresh();
			var date = rows.lastElementChild.querySelector( 'input[type="date"]' );
			if ( date ) {
				date.focus();
			}
		} );

		box.addEventListener( 'click', function ( event ) {
			var remove = event.target.closest( '[data-multstlo-special-remove]' );
			if ( ! remove ) {
				return;
			}
			remove.closest( '[data-multstlo-special-row]' ).remove();
			refresh();
			box.querySelector( '[data-multstlo-special-add]' ).focus();
		} );

		box.addEventListener( 'change', function ( event ) {
			if ( ! event.target.classList.contains( 'multstlo-closed-toggle' ) ) {
				return;
			}
			var closed = event.target.checked;
			event.target.closest( '[data-multstlo-special-row]' ).querySelectorAll( 'input[type="time"]' ).forEach( function ( input ) {
				input.disabled = closed;
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initMapPicker();
			initHours();
			initSpecialHours();
		} );
	} else {
		initMapPicker();
		initHours();
		initSpecialHours();
	}
} )();
