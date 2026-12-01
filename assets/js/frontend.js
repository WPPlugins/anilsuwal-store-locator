/**
 * Multiple Store Locator frontend.
 *
 * No build step and no jQuery. Needs Leaflet (and Leaflet.markercluster when
 * clustering is on), both bundled with the plugin.
 */
( function () {
	'use strict';

	var data = window.multstloData;
	var L = window.L;

	if ( ! data || ! L || ! window.multstloMarkers ) {
		return;
	}

	var i18n = data.i18n || {};
	var CONSENT_KEY = 'multstlo_consent';
	var consentGiven = false;
	var consentQueue = [];

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	function esc( value ) {
		return String( null === value || undefined === value ? '' : value ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function format( str ) {
		var args = arguments;
		var next = 1;
		return String( str ).replace( /%(\d+)\$[sd]|%[sd]/g, function ( match, position ) {
			var index = position ? parseInt( position, 10 ) : next++;
			return undefined !== args[ index ] ? args[ index ] : '';
		} );
	}

	function parseJSON( value ) {
		try {
			return JSON.parse( value || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	}

	function safeUrl( url ) {
		return /^(https?:|mailto:|tel:)/i.test( String( url || '' ) ) ? String( url ) : '';
	}

	function telHref( phone ) {
		return 'tel:' + String( phone ).replace( /[^0-9+]/g, '' );
	}

	function unitLabel() {
		return 'mi' === data.unit ? i18n.mi : i18n.km;
	}

	function formatNumber( value, decimals ) {
		var lang = document.documentElement.lang || undefined;
		try {
			return new Intl.NumberFormat( lang, { maximumFractionDigits: decimals } ).format( value );
		} catch ( e ) {
			return String( Math.round( value * Math.pow( 10, decimals ) ) / Math.pow( 10, decimals ) );
		}
	}

	function formatDistance( distance ) {
		return formatNumber( distance, distance < 10 ? 1 : 0 ) + ' ' + unitLabel();
	}

	function toQuery( params ) {
		return Object.keys( params )
			.filter( function ( key ) {
				return null !== params[ key ] && undefined !== params[ key ] && '' !== params[ key ];
			} )
			.map( function ( key ) {
				return encodeURIComponent( key ) + '=' + encodeURIComponent( params[ key ] );
			} )
			.join( '&' );
	}

	function endpoint( path, params ) {
		var url = data.restUrl + path;
		var query = toQuery( params );
		return query ? url + ( -1 === url.indexOf( '?' ) ? '?' : '&' ) + query : url;
	}

	function isAppleDevice() {
		var ua = navigator.userAgent || '';
		return /iPhone|iPad|iPod/.test( ua ) || ( /Macintosh/.test( ua ) && navigator.maxTouchPoints > 1 );
	}

	function directionsProvider() {
		if ( 'auto' === data.directions ) {
			return isAppleDevice() ? 'apple' : 'google';
		}
		return data.directions;
	}

	function directionsUrl( store, origin ) {
		var dest = store.lat + ',' + store.lng;
		var from = origin ? origin.lat + ',' + origin.lng : '';

		switch ( directionsProvider() ) {
			case 'apple':
				return 'https://maps.apple.com/?daddr=' + encodeURIComponent( dest ) + ( from ? '&saddr=' + encodeURIComponent( from ) : '' );
			case 'osm':
				return 'https://www.openstreetmap.org/directions?route=' + encodeURIComponent( from ) + '%3B' + encodeURIComponent( dest );
			default:
				return 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent( dest ) + ( from ? '&origin=' + encodeURIComponent( from ) : '' );
		}
	}

	var DAY_KEYS = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ];

	/** Weekday key (mon…sun) in the site's timezone. */
	function todayKey() {
		var tz = data.timezone || {};
		if ( tz.name ) {
			try {
				var name = new Intl.DateTimeFormat( 'en-US', { timeZone: tz.name, weekday: 'short' } ).format( new Date() );
				return name.slice( 0, 3 ).toLowerCase();
			} catch ( e ) {
				// Fall back to the offset below.
			}
		}
		var shifted = new Date( Date.now() + ( tz.offset || 0 ) * 60000 );
		return DAY_KEYS[ shifted.getUTCDay() ];
	}

	/** Today's date (YYYY-MM-DD) in the site's timezone. */
	function todayDate() {
		var tz = data.timezone || {};
		if ( tz.name ) {
			try {
				var parts = {};
				new Intl.DateTimeFormat( 'en-US', { timeZone: tz.name, year: 'numeric', month: '2-digit', day: '2-digit' } )
					.formatToParts( new Date() )
					.forEach( function ( part ) {
						parts[ part.type ] = part.value;
					} );
				return parts.year + '-' + parts.month + '-' + parts.day;
			} catch ( e ) {
				// Fall back to the offset below.
			}
		}
		return new Date( Date.now() + ( tz.offset || 0 ) * 60000 ).toISOString().slice( 0, 10 );
	}

	/** Holiday hours for today, or null. */
	function specialToday( store ) {
		var today = todayDate();
		var rows = store.special_hours || [];
		for ( var i = 0; i < rows.length; i++ ) {
			if ( rows[ i ].date === today ) {
				return rows[ i ];
			}
		}
		return null;
	}

	function hoursToday( store ) {
		var special = specialToday( store );
		if ( special ) {
			if ( special.closed ) {
				return special.label ? format( i18n.closedHoliday, special.label ) : i18n.closedToday;
			}
			return special.label ? format( i18n.todayHoliday, special.text, special.label ) : format( i18n.today, special.text );
		}

		var text = store.hours_text || {};
		var day = store.hours && store.hours[ todayKey() ];
		if ( ! text[ todayKey() ] ) {
			return '';
		}
		if ( ! day || day.closed || ! day.open || ! day.close ) {
			return i18n.closedToday;
		}
		return format( i18n.today, text[ todayKey() ] );
	}

	function whenVisible( element, callback ) {
		if ( ! data.lazyLoad || ! ( 'IntersectionObserver' in window ) ) {
			callback();
			return;
		}
		var observer = new IntersectionObserver(
			function ( entries ) {
				if ( entries.some( function ( entry ) { return entry.isIntersecting; } ) ) {
					observer.disconnect();
					callback();
				}
			},
			{ rootMargin: '200px 0px' }
		);
		observer.observe( element );
	}

	/* ---------------------------------------------------------------------
	 * Consent
	 * ------------------------------------------------------------------ */

	function hasConsent() {
		if ( ! data.consent || ! data.consent.required || consentGiven ) {
			return true;
		}
		try {
			return '1' === window.localStorage.getItem( CONSENT_KEY );
		} catch ( e ) {
			return false;
		}
	}

	function giveConsent() {
		consentGiven = true;
		try {
			window.localStorage.setItem( CONSENT_KEY, '1' );
		} catch ( e ) {
			// Storage blocked: consent lasts for this page view.
		}
		consentQueue.splice( 0 ).forEach( function ( callback ) {
			callback();
		} );
	}

	function onConsent( callback ) {
		if ( hasConsent() ) {
			callback();
		} else {
			consentQueue.push( callback );
		}
	}

	function renderConsent( container ) {
		var box = document.createElement( 'div' );
		var text = document.createElement( 'p' );
		var button = document.createElement( 'button' );

		box.className = 'multstlo-consent';
		text.textContent = data.consent.text;
		button.type = 'button';
		button.className = 'multstlo-button';
		button.textContent = data.consent.button;
		button.addEventListener( 'click', giveConsent );

		box.appendChild( text );
		box.appendChild( button );
		container.appendChild( box );

		return box;
	}

	/* ---------------------------------------------------------------------
	 * Map building blocks
	 * ------------------------------------------------------------------ */

	function markerIcon() {
		var shape = window.multstloMarkers.build( data.markerStyle, data.markerColor, data.markerSize );
		return L.divIcon( {
			className: 'multstlo-marker multstlo-marker-' + shape.style,
			html: shape.html,
			iconSize: [ shape.width, shape.height ],
			iconAnchor: shape.anchor,
			popupAnchor: shape.popup,
			tooltipAnchor: [ shape.width / 2, -shape.height / 2 ],
		} );
	}

	function createMap( element, options ) {
		var gesture = 'gesture' === data.scrollBehavior;
		var map = L.map( element, {
			center: options.center,
			zoom: options.zoom,
			zoomControl: false !== data.zoomControl,
			scrollWheelZoom: 'zoom' === data.scrollBehavior,
			dragging: ! ( gesture && L.Browser.mobile ),
		} );

		var tiles = data.tiles || {};
		var tileOptions = { attribution: tiles.attribution, maxZoom: tiles.maxZoom || 19 };
		if ( tiles.subdomains ) {
			tileOptions.subdomains = tiles.subdomains;
		}
		L.tileLayer( tiles.url, tileOptions ).addTo( map );

		if ( data.fullscreen ) {
			new FullscreenControl( { target: options.fullscreenTarget || element } ).addTo( map );
		}

		setupScrollBehavior( map, element );

		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( function () {
				map.invalidateSize();
			} ).observe( element );
		}

		return map;
	}

	/**
	 * Scroll lock and gesture handling.
	 *
	 * Gesture mode: the page scrolls normally; Ctrl/⌘ + scroll zooms the map.
	 * On phones and tablets one finger scrolls the page and two fingers move
	 * and zoom the map.
	 */
	function setupScrollBehavior( map, container ) {
		var mode = data.scrollBehavior;
		if ( 'zoom' === mode ) {
			return;
		}

		var hint = document.createElement( 'div' );
		var timer = null;
		var isMac = /Mac|iPhone|iPad|iPod/.test( navigator.platform || navigator.userAgent || '' );

		hint.className = 'multstlo-map-hint';
		hint.setAttribute( 'aria-hidden', 'true' );
		container.appendChild( hint );

		function show( text ) {
			hint.textContent = text;
			hint.classList.add( 'is-visible' );
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				hint.classList.remove( 'is-visible' );
			}, 1400 );
		}

		if ( 'lock' === mode ) {
			map.on( 'click', function () {
				map.scrollWheelZoom.enable();
			} );
			container.addEventListener( 'mouseleave', function () {
				map.scrollWheelZoom.disable();
			} );
			container.addEventListener(
				'wheel',
				function () {
					if ( ! map.scrollWheelZoom.enabled() ) {
						show( i18n.scrollLock );
					}
				},
				{ passive: true }
			);
			return;
		}

		// Capture phase runs before Leaflet's own wheel handler on the same container.
		container.addEventListener(
			'wheel',
			function ( event ) {
				if ( event.ctrlKey || event.metaKey ) {
					event.preventDefault();
					if ( ! map.scrollWheelZoom.enabled() ) {
						map.scrollWheelZoom.enable();
					}
				} else {
					if ( map.scrollWheelZoom.enabled() ) {
						map.scrollWheelZoom.disable();
					}
					show( isMac ? i18n.gestureScrollMac : i18n.gestureScroll );
				}
			},
			{ capture: true, passive: false }
		);

		if ( L.Browser.mobile ) {
			container.addEventListener(
				'touchmove',
				function ( event ) {
					if ( 1 === event.touches.length ) {
						show( i18n.gestureTouch );
					}
				},
				{ passive: true }
			);
		}
	}

	/**
	 * Fullscreen button. Falls back to a fixed-position overlay where the
	 * Fullscreen API is missing (for example iPhone Safari).
	 */
	var FullscreenControl = L.Control.extend( {
		options: { position: 'topleft', target: null },

		onAdd: function ( map ) {
			var self = this;
			var wrap = L.DomUtil.create( 'div', 'leaflet-bar multstlo-fullscreen' );
			var button = L.DomUtil.create( 'button', 'multstlo-fullscreen-button', wrap );

			this._map = map;
			this._button = button;
			this._target = this.options.target || map.getContainer();
			this._pseudo = false;

			button.type = 'button';
			button.innerHTML =
				'<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 4h6v2H6v4H4V4zm10 0h6v6h-2V6h-4V4zM4 14h2v4h4v2H4v-6zm14 0h2v6h-6v-2h4v-4z"/></svg>';
			this._update();

			L.DomEvent.disableClickPropagation( wrap );
			L.DomEvent.on( button, 'click', function ( event ) {
				L.DomEvent.preventDefault( event );
				self.toggle();
			} );

			this._onChange = function () {
				self._update();
				map.invalidateSize();
			};
			this._onKey = function ( event ) {
				if ( 'Escape' === event.key && self._pseudo ) {
					self.toggle();
				}
			};
			document.addEventListener( 'fullscreenchange', this._onChange );
			document.addEventListener( 'webkitfullscreenchange', this._onChange );
			document.addEventListener( 'keydown', this._onKey );

			return wrap;
		},

		onRemove: function () {
			document.removeEventListener( 'fullscreenchange', this._onChange );
			document.removeEventListener( 'webkitfullscreenchange', this._onChange );
			document.removeEventListener( 'keydown', this._onKey );
		},

		isActive: function () {
			var current = document.fullscreenElement || document.webkitFullscreenElement;
			return this._pseudo || current === this._target;
		},

		toggle: function () {
			var target = this._target;
			var request = target.requestFullscreen || target.webkitRequestFullscreen;
			var exit = document.exitFullscreen || document.webkitExitFullscreen;

			if ( this.isActive() ) {
				if ( this._pseudo ) {
					this._pseudo = false;
					target.classList.remove( 'multstlo-pseudo-fullscreen' );
					document.documentElement.classList.remove( 'multstlo-no-scroll' );
					this._onChange();
				} else if ( exit ) {
					exit.call( document );
				}
				return;
			}

			if ( request ) {
				var result = request.call( target );
				if ( result && result.catch ) {
					result.catch( this._pseudoOn.bind( this ) );
				}
			} else {
				this._pseudoOn();
			}
		},

		_pseudoOn: function () {
			this._pseudo = true;
			this._target.classList.add( 'multstlo-pseudo-fullscreen' );
			document.documentElement.classList.add( 'multstlo-no-scroll' );
			this._onChange();
		},

		_update: function () {
			var label = this.isActive() ? i18n.exitFullscreen : i18n.fullscreen;
			this._button.setAttribute( 'aria-label', label );
			this._button.setAttribute( 'title', label );
			this._button.setAttribute( 'aria-pressed', this.isActive() ? 'true' : 'false' );
		},
	} );

	/* ---------------------------------------------------------------------
	 * Locator
	 * ------------------------------------------------------------------ */

	function Locator( root ) {
		this.root = root;
		this.config = parseJSON( root.getAttribute( 'data-multstlo-config' ) );
		this.form = root.querySelector( '[data-multstlo-form]' );
		this.list = root.querySelector( '[data-multstlo-list]' );
		this.statusEl = root.querySelector( '[data-multstlo-status]' );
		this.moreButton = root.querySelector( '[data-multstlo-more]' );
		this.sortSelect = root.querySelector( '[data-multstlo-sort]' );
		this.locateButton = root.querySelector( '[data-multstlo-locate]' );
		this.mapEl = root.querySelector( '[data-multstlo-map]' );

		this.map = null;
		this.layer = null;
		this.markers = {};
		this.items = {};
		this.stores = [];
		this.query = null;
		this.offset = 0;
		this.origin = null;
		this.geoOrigin = null;
		this.originMarker = null;
		this.requestId = 0;

		this.bind();
		whenVisible( root, this.start.bind( this ) );
	}

	Locator.prototype.bind = function () {
		var self = this;

		if ( this.form ) {
			this.form.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				self.submit();
			} );

			var address = this.form.elements.address;
			if ( address ) {
				address.addEventListener( 'input', function () {
					self.geoOrigin = null;
				} );
			}
		}

		if ( this.locateButton ) {
			this.locateButton.addEventListener( 'click', function () {
				self.locate();
			} );
		}

		if ( this.sortSelect ) {
			this.sortSelect.addEventListener( 'change', function () {
				if ( self.query ) {
					self.search( self.query );
				}
			} );
		}

		if ( this.moreButton ) {
			this.moreButton.addEventListener( 'click', function () {
				self.search( self.query || {}, true );
			} );
		}
	};

	Locator.prototype.start = function () {
		var self = this;

		if ( this.mapEl ) {
			if ( hasConsent() ) {
				this.initMap();
			} else {
				var box = renderConsent( this.mapEl );
				onConsent( function () {
					box.parentNode.removeChild( box );
					self.initMap();
				} );
			}
		}

		if ( 'none' === data.initialLoad ) {
			this.setStatus( i18n.enterLocation );
		} else {
			this.search( {} );
		}
	};

	Locator.prototype.initMap = function () {
		var self = this;

		this.map = createMap( this.mapEl, {
			center: this.config.center || [ 20, 0 ],
			zoom: this.config.zoom || 2,
			fullscreenTarget: this.mapEl.parentNode,
		} );

		this.layer = data.clustering && L.markerClusterGroup
			? L.markerClusterGroup( { showCoverageOnHover: false, spiderfyOnMaxZoom: true } )
			: L.layerGroup();
		this.layer.addTo( this.map );

		this.map.on( 'popupclose', function () {
			self.setActive( null );
		} );

		this.renderMarkers( this.stores );
		this.renderOrigin();
		this.fit();
	};

	Locator.prototype.formParams = function () {
		var params = {};
		if ( ! this.form ) {
			return params;
		}
		var fields = this.form.elements;
		if ( fields.radius ) {
			params.radius = fields.radius.value;
		}
		if ( fields.keyword ) {
			params.keyword = fields.keyword.value.trim();
		}
		if ( fields.category && '0' !== fields.category.value ) {
			params.category = fields.category.value;
		}
		return params;
	};

	Locator.prototype.submit = function () {
		var params = this.formParams();
		var address = this.form && this.form.elements.address ? this.form.elements.address.value.trim() : '';

		if ( address ) {
			params.address = address;
		} else if ( this.geoOrigin ) {
			params.lat = this.geoOrigin.lat;
			params.lng = this.geoOrigin.lng;
		}

		this.search( params );
	};

	Locator.prototype.locate = function () {
		var self = this;

		if ( ! navigator.geolocation ) {
			this.setStatus( i18n.locateFailed );
			return;
		}

		if ( ! hasConsent() ) {
			this.setStatus( i18n.locateNeedsMap );
			var consentButton = this.root.querySelector( '.multstlo-consent button' );
			if ( consentButton ) {
				consentButton.focus();
			}
			return;
		}

		this.setStatus( i18n.locating );
		this.locateButton.disabled = true;

		navigator.geolocation.getCurrentPosition(
			function ( position ) {
				self.locateButton.disabled = false;
				self.geoOrigin = { lat: position.coords.latitude, lng: position.coords.longitude };
				if ( self.form && self.form.elements.address ) {
					self.form.elements.address.value = '';
				}
				var params = self.formParams();
				params.lat = self.geoOrigin.lat;
				params.lng = self.geoOrigin.lng;
				self.search( params );
			},
			function () {
				self.locateButton.disabled = false;
				self.setStatus( i18n.locateFailed );
			},
			{ enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 }
		);
	};

	Locator.prototype.search = function ( params, append ) {
		var self = this;
		var query = {};
		var id = ++this.requestId;

		params = params || {};
		Object.keys( params ).forEach( function ( key ) {
			query[ key ] = params[ key ];
		} );

		query.category = this.config.category || query.category || '';
		query.radius = query.radius || this.config.radius;
		query.sort = this.sortSelect ? this.sortSelect.value : this.config.sort;
		query.per_page = this.config.perPage;
		query.offset = append ? this.offset : 0;
		if ( this.config.lang ) {
			query.lang = this.config.lang;
		}

		this.query = params;
		this.setBusy( true );
		if ( ! append ) {
			this.setStatus( i18n.searching );
		}

		window
			.fetch( endpoint( 'search', query ), { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( response ) {
				return response.json().then( function ( body ) {
					return { ok: response.ok, body: body };
				} );
			} )
			.then( function ( result ) {
				if ( id !== self.requestId ) {
					return;
				}
				self.setBusy( false );
				if ( ! result.ok ) {
					if ( ! append ) {
						self.clear();
					}
					self.setStatus( result.body && result.body.message ? result.body.message : i18n.error );
					return;
				}
				self.handleResults( result.body || {}, params, query, append );
			} )
			.catch( function () {
				if ( id !== self.requestId ) {
					return;
				}
				self.setBusy( false );
				self.setStatus( i18n.error );
			} );
	};

	Locator.prototype.handleResults = function ( body, params, query, append ) {
		var self = this;
		var stores = body.stores || [];
		var firstNew = null;

		if ( ! append ) {
			this.clear();
			this.origin = body.origin || null;

			// Reuse the geocoded point for sorting and "Load more" instead of geocoding again.
			if ( this.origin && params.address ) {
				var next = {};
				Object.keys( params ).forEach( function ( key ) {
					if ( 'address' !== key ) {
						next[ key ] = params[ key ];
					}
				} );
				next.lat = this.origin.lat;
				next.lng = this.origin.lng;
				this.query = next;
			}
		}

		stores.forEach( function ( store ) {
			var item = self.renderItem( store );
			self.list.appendChild( item );
			self.items[ store.id ] = item;
			if ( ! firstNew ) {
				firstNew = item;
			}
		} );

		this.stores = this.stores.concat( stores );
		this.offset = query.offset + stores.length;
		this.renderMarkers( stores );

		if ( ! append ) {
			this.renderOrigin();
			this.fit();
		}

		if ( this.moreButton ) {
			this.moreButton.hidden = ! body.has_more;
		}

		if ( ! this.stores.length ) {
			this.setStatus( i18n.none );
		} else if ( body.fallback ) {
			this.setStatus( format( i18n.fallback, formatNumber( parseFloat( query.radius ), 1 ), unitLabel() ) );
		} else {
			this.setStatus( format( i18n.found, this.stores.length ) );
		}

		if ( append && firstNew ) {
			var button = firstNew.querySelector( '.multstlo-item-name' );
			if ( button ) {
				button.focus();
			}
		}
	};

	Locator.prototype.clear = function () {
		this.stores = [];
		this.items = {};
		this.markers = {};
		this.offset = 0;
		this.list.innerHTML = '';
		if ( this.layer ) {
			this.layer.clearLayers();
		}
		if ( this.moreButton ) {
			this.moreButton.hidden = true;
		}
	};

	Locator.prototype.renderItem = function ( store ) {
		var self = this;
		var show = data.show || {};
		var item = document.createElement( 'li' );
		var html = '';
		var name = esc( store.name );
		var today = show.hoursToday ? hoursToday( store ) : '';
		var fields = ( store.custom_fields || [] ).filter( function ( field ) {
			return false !== field.list;
		} );

		item.className = 'multstlo-item multstlo-status-' + esc( store.status );
		item.setAttribute( 'data-id', store.id );

		html += '<div class="multstlo-item-head">';
		html += '<h3 class="multstlo-item-title"><button type="button" class="multstlo-item-name" aria-label="' + esc( format( i18n.showStoreOnMap, store.name ) ) + '">' + name + '</button></h3>';
		if ( show.distance && null !== store.distance && undefined !== store.distance ) {
			html += '<span class="multstlo-distance">' + esc( formatDistance( store.distance ) ) + '</span>';
		}
		html += '</div>';

		if ( show.status && 'active' !== store.status ) {
			html += '<span class="multstlo-badge multstlo-badge-' + esc( store.status ) + '">' + esc( store.status_label ) + '</span>';
		}
		if ( show.address && store.address ) {
			html += '<p class="multstlo-item-address">' + esc( store.address ) + '</p>';
		}
		if ( today ) {
			html += '<p class="multstlo-item-hours">' + esc( today ) + '</p>';
		}
		if ( fields.length ) {
			html += '<dl class="multstlo-item-fields">';
			fields.forEach( function ( field ) {
				html += '<div><dt>' + esc( field.label ) + '</dt><dd>' + esc( field.value ) + '</dd></div>';
			} );
			html += '</dl>';
		}

		var actions = this.actionsHtml( store, true );
		if ( actions ) {
			html += '<div class="multstlo-actions">' + actions + '</div>';
		}
		item.innerHTML = html;

		item.querySelector( '.multstlo-item-name' ).addEventListener( 'click', function () {
			self.showStore( store.id );
		} );
		item.addEventListener( 'mouseenter', function () {
			self.highlight( store.id, true );
		} );
		item.addEventListener( 'mouseleave', function () {
			self.highlight( store.id, false );
		} );
		item.addEventListener( 'focusin', function () {
			self.highlight( store.id, true );
		} );
		item.addEventListener( 'focusout', function () {
			self.highlight( store.id, false );
		} );

		return item;
	};

	/**
	 * Action links. The list shows every enabled action; popups show
	 * directions and call only, to stay compact.
	 */
	Locator.prototype.actionsHtml = function ( store, full ) {
		var links = [];
		var newTab = '<span class="multstlo-sr-only"> ' + esc( i18n.opensNewTab ) + '</span>';
		var show = data.show || {};

		if ( show.directions && null !== store.lat && null !== store.lng ) {
			links.push( '<a class="multstlo-action multstlo-action-directions" href="' + esc( directionsUrl( store, this.origin ) ) + '" target="_blank" rel="noopener">' + esc( i18n.directions ) + newTab + '</a>' );
		}
		if ( show.phone && store.phone ) {
			links.push( '<a class="multstlo-action multstlo-action-call" href="' + esc( telHref( store.phone ) ) + '">' + esc( i18n.call ) + '</a>' );
		}
		if ( full && show.email && store.email ) {
			links.push( '<a class="multstlo-action multstlo-action-email" href="mailto:' + esc( store.email ) + '">' + esc( i18n.email ) + '</a>' );
		}
		if ( full && show.whatsapp && store.whatsapp ) {
			links.push( '<a class="multstlo-action multstlo-action-whatsapp" href="https://wa.me/' + esc( String( store.whatsapp ).replace( /\D/g, '' ) ) + '" target="_blank" rel="noopener">' + esc( i18n.whatsapp ) + newTab + '</a>' );
		}
		if ( full && show.website && safeUrl( store.website ) ) {
			links.push( '<a class="multstlo-action multstlo-action-website" href="' + esc( safeUrl( store.website ) ) + '" target="_blank" rel="noopener">' + esc( i18n.website ) + newTab + '</a>' );
		}
		if ( full && data.linkPages && safeUrl( store.url ) ) {
			links.push( '<a class="multstlo-action multstlo-action-details" href="' + esc( safeUrl( store.url ) ) + '">' + esc( i18n.details ) + '<span class="multstlo-sr-only">: ' + esc( store.name ) + '</span></a>' );
		}

		return links.join( '' );
	};

	Locator.prototype.popupHtml = function ( store ) {
		var show = data.show || {};
		var title = esc( store.name );
		var today = show.hoursToday ? hoursToday( store ) : '';

		if ( data.linkPages && safeUrl( store.url ) ) {
			title = '<a href="' + esc( safeUrl( store.url ) ) + '">' + title + '</a>';
		}

		var html = '<div class="multstlo-popup"><p class="multstlo-popup-title">' + title + '</p>';
		if ( show.status && 'active' !== store.status ) {
			html += '<span class="multstlo-badge multstlo-badge-' + esc( store.status ) + '">' + esc( store.status_label ) + '</span>';
		}
		if ( show.address && store.address ) {
			html += '<p class="multstlo-popup-address">' + esc( store.address ) + '</p>';
		}
		if ( show.phone && store.phone ) {
			html += '<p class="multstlo-popup-phone"><a href="' + esc( telHref( store.phone ) ) + '">' + esc( store.phone ) + '</a></p>';
		}
		if ( today ) {
			html += '<p class="multstlo-popup-hours">' + esc( today ) + '</p>';
		}
		if ( show.distance && null !== store.distance && undefined !== store.distance ) {
			html += '<p class="multstlo-popup-distance">' + esc( format( i18n.away, formatDistance( store.distance ) ) ) + '</p>';
		}
		( store.custom_fields || [] ).forEach( function ( field ) {
			if ( field.popup ) {
				html += '<p class="multstlo-popup-field"><strong>' + esc( field.label ) + ':</strong> ' + esc( field.value ) + '</p>';
			}
		} );

		var actions = this.actionsHtml( store, false );
		if ( actions ) {
			html += '<div class="multstlo-actions">' + actions + '</div>';
		}
		return html + '</div>';
	};

	Locator.prototype.renderMarkers = function ( stores ) {
		var self = this;
		if ( ! this.map ) {
			return;
		}

		var icon = markerIcon();
		var added = [];

		stores.forEach( function ( store ) {
			if ( null === store.lat || null === store.lng || self.markers[ store.id ] ) {
				return;
			}
			var marker = L.marker( [ store.lat, store.lng ], {
				icon: icon,
				title: store.name,
				alt: store.name,
				keyboard: true,
				riseOnHover: true,
			} );
			marker.bindPopup( function () {
				return self.popupHtml( store );
			}, { maxWidth: 280 } );
			marker.on( 'click', function () {
				self.selectItem( store.id );
			} );
			self.markers[ store.id ] = marker;
			added.push( marker );
		} );

		if ( this.layer.addLayers ) {
			this.layer.addLayers( added );
		} else {
			added.forEach( function ( marker ) {
				self.layer.addLayer( marker );
			} );
		}
	};

	Locator.prototype.renderOrigin = function () {
		if ( ! this.map ) {
			return;
		}
		if ( this.originMarker ) {
			this.map.removeLayer( this.originMarker );
			this.originMarker = null;
		}
		if ( ! this.origin ) {
			return;
		}

		var color = window.getComputedStyle( this.root ).getPropertyValue( '--multstlo-primary' ).trim() || '#2271b1';
		this.originMarker = L.circleMarker( [ this.origin.lat, this.origin.lng ], {
			radius: 8,
			color: '#fff',
			weight: 3,
			fillColor: color,
			fillOpacity: 1,
			interactive: true,
		} )
			.bindTooltip( this.origin.label ? this.origin.label : i18n.yourLocation )
			.addTo( this.map );
	};

	Locator.prototype.fit = function () {
		if ( ! this.map || ! data.fitBounds ) {
			return;
		}

		var points = [];
		this.stores.forEach( function ( store ) {
			if ( null !== store.lat && null !== store.lng ) {
				points.push( [ store.lat, store.lng ] );
			}
		} );
		if ( this.origin ) {
			points.push( [ this.origin.lat, this.origin.lng ] );
		}

		if ( 1 === points.length ) {
			this.map.setView( points[ 0 ], 14 );
		} else if ( points.length > 1 ) {
			this.map.fitBounds( L.latLngBounds( points ), { padding: [ 32, 32 ], maxZoom: 15 } );
		}
	};

	Locator.prototype.showStore = function ( id ) {
		var self = this;
		var marker = this.markers[ id ];

		this.setActive( id );

		if ( ! this.map || ! marker ) {
			return;
		}

		if ( this.layer.zoomToShowLayer ) {
			this.layer.zoomToShowLayer( marker, function () {
				marker.openPopup();
				self.setActive( id );
			} );
		} else {
			this.map.setView( marker.getLatLng(), Math.max( this.map.getZoom(), 14 ) );
			marker.openPopup();
		}
	};

	Locator.prototype.selectItem = function ( id ) {
		var item = this.items[ id ];
		this.setActive( id );
		if ( ! item ) {
			return;
		}

		// Scroll inside the list only, so the map does not jump out of view.
		if ( this.list.scrollHeight > this.list.clientHeight + 1 ) {
			var top = item.offsetTop - this.list.offsetTop;
			this.list.scrollTo ? this.list.scrollTo( { top: top - 8, behavior: 'smooth' } ) : ( this.list.scrollTop = top - 8 );
		}
	};

	Locator.prototype.setActive = function ( id ) {
		var self = this;
		Object.keys( this.items ).forEach( function ( key ) {
			var active = String( key ) === String( id );
			self.items[ key ].classList.toggle( 'is-active', active );
		} );
		Object.keys( this.markers ).forEach( function ( key ) {
			self.toggleMarkerClass( self.markers[ key ], String( key ) === String( id ) );
		} );
	};

	Locator.prototype.highlight = function ( id, on ) {
		var marker = this.markers[ id ];
		if ( ! marker ) {
			return;
		}
		this.toggleMarkerClass( marker, on || ( this.items[ id ] && this.items[ id ].classList.contains( 'is-active' ) ) );
		marker.setZIndexOffset( on ? 1000 : 0 );
	};

	Locator.prototype.toggleMarkerClass = function ( marker, on ) {
		var element = marker.getElement ? marker.getElement() : null;
		if ( element ) {
			element.classList.toggle( 'is-active', !! on );
		}
	};

	Locator.prototype.setStatus = function ( text ) {
		if ( this.statusEl ) {
			this.statusEl.textContent = text || '';
		}
	};

	Locator.prototype.setBusy = function ( busy ) {
		this.root.classList.toggle( 'is-loading', busy );
		this.list.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
		if ( this.moreButton ) {
			this.moreButton.disabled = busy;
		}
	};

	/* ---------------------------------------------------------------------
	 * Single store map
	 * ------------------------------------------------------------------ */

	function initSingle( element ) {
		var info = parseJSON( element.getAttribute( 'data-multstlo-single' ) );
		if ( 'number' !== typeof info.lat || 'number' !== typeof info.lng ) {
			return;
		}

		function draw() {
			var map = createMap( element, { center: [ info.lat, info.lng ], zoom: info.zoom || 15 } );
			L.marker( [ info.lat, info.lng ], { icon: markerIcon(), title: info.name, alt: info.name, keyboard: true } )
				.bindPopup( '<div class="multstlo-popup"><p class="multstlo-popup-title">' + esc( info.name ) + '</p>' + ( info.address ? '<p class="multstlo-popup-address">' + esc( info.address ) + '</p>' : '' ) + '</div>' )
				.addTo( map );
		}

		whenVisible( element, function () {
			if ( hasConsent() ) {
				draw();
				return;
			}
			var box = renderConsent( element );
			onConsent( function () {
				box.parentNode.removeChild( box );
				draw();
			} );
		} );
	}

	/* ---------------------------------------------------------------------
	 * Boot
	 * ------------------------------------------------------------------ */

	function boot( scope ) {
		var context = scope && scope.querySelectorAll ? scope : document;

		Array.prototype.forEach.call( context.querySelectorAll( '.multstlo-locator' ), function ( element ) {
			if ( ! element.multstloLocator ) {
				element.multstloLocator = new Locator( element );
			}
		} );

		// Store pages: with "Detect device", send Apple devices to Apple Maps.
		Array.prototype.forEach.call( context.querySelectorAll( '[data-multstlo-directions]' ), function ( link ) {
			var point = parseJSON( link.getAttribute( 'data-multstlo-directions' ) );
			if ( 'auto' === data.directions && 'number' === typeof point.lat ) {
				link.href = directionsUrl( point, null );
			}
		} );

		Array.prototype.forEach.call( context.querySelectorAll( '.multstlo-single-map' ), function ( element ) {
			if ( ! element.multstloReady ) {
				element.multstloReady = true;
				initSingle( element );
			}
		} );
	}

	window.multstloBoot = boot;

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			boot();
		} );
	} else {
		boot();
	}

	// Elementor editor and popups render widgets after page load.
	function hookElementor() {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/multstlo_store_locator.default', function ( $scope ) {
				boot( $scope && $scope[ 0 ] ? $scope[ 0 ] : document );
			} );
		}
	}
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		hookElementor();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hookElementor );
	}
} )();
