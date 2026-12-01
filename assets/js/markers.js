/**
 * Multiple Store Locator marker shapes.
 *
 * Shared by the frontend map (frontend.js) and the Customization preview
 * (admin-customize.js) so both draw exactly the same markers.
 *
 * window.multstloMarkers.build( style, color, size ) → { html, width, height, anchor, popup }
 */
( function () {
	'use strict';

	var SCALE = { small: 0.8, medium: 1, large: 1.25 };

	function safeColor( color ) {
		return /^#[0-9a-f]{3,8}$/i.test( color || '' ) ? color : '#2271b1';
	}

	function build( style, color, size ) {
		var scale = SCALE[ size ] || 1;
		var fill = safeColor( color );
		var w;
		var h;
		var svg;

		if ( 'circle' === style ) {
			w = Math.round( 26 * scale );
			h = w;
			svg = '<svg viewBox="0 0 26 26" width="' + w + '" height="' + h + '" aria-hidden="true" focusable="false">' +
				'<circle cx="13" cy="13" r="11" fill="' + fill + '" stroke="#fff" stroke-width="3"/>' +
				'<circle cx="13" cy="13" r="4" fill="#fff"/></svg>';
			return { html: svg, width: w, height: h, anchor: [ w / 2, h / 2 ], popup: [ 0, -h / 2 ], style: 'circle' };
		}

		if ( 'dot' === style ) {
			w = Math.round( 16 * scale );
			h = w;
			svg = '<svg viewBox="0 0 16 16" width="' + w + '" height="' + h + '" aria-hidden="true" focusable="false">' +
				'<circle cx="8" cy="8" r="6.5" fill="' + fill + '" stroke="#fff" stroke-width="2.5"/></svg>';
			return { html: svg, width: w, height: h, anchor: [ w / 2, h / 2 ], popup: [ 0, -h / 2 ], style: 'dot' };
		}

		w = Math.round( 30 * scale );
		h = Math.round( 42 * scale );
		svg = '<svg viewBox="0 0 30 42" width="' + w + '" height="' + h + '" aria-hidden="true" focusable="false">' +
			'<path d="M15 1C7.3 1 1 7.2 1 14.9 1 25.3 15 41 15 41s14-15.7 14-26.1C29 7.2 22.7 1 15 1z" fill="' + fill + '" stroke="#fff" stroke-width="2"/>' +
			'<circle cx="15" cy="15" r="5" fill="#fff"/></svg>';
		return { html: svg, width: w, height: h, anchor: [ w / 2, h - 1 ], popup: [ 0, -( h - 6 ) ], style: 'pin' };
	}

	window.multstloMarkers = { build: build };
} )();
