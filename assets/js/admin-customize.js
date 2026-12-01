/**
 * Multiple Store Locator → Customization: live preview.
 *
 * The preview is an isolated frame that loads the real frontend stylesheet,
 * so WordPress admin styles cannot change how it looks. Form values are
 * turned into the same CSS custom properties and classes that
 * anilsuwal16\anilsuwalstorelocator\Appearance outputs on the frontend.
 */
( function () {
	'use strict';

	var cfg = window.multstloCustomize;
	var markers = window.multstloMarkers;
	var form = document.getElementById( 'multstlo-customize-form' );
	var frame = document.getElementById( 'multstlo-preview-frame' );
	var template = document.getElementById( 'multstlo-preview-markup' );
	var stage = document.querySelector( '[data-multstlo-preview-stage]' );

	if ( ! cfg || ! markers || ! form || ! frame || ! template || ! stage ) {
		return;
	}

	var DEVICES = {
		desktop: { width: 1100, height: 620 },
		mobile: { width: 390, height: 1240 },
	};
	var MODIFIERS = /\bmultstlo-(cards|buttons|actions|density)-[a-z]+\b|\bmultstlo-cluster-primary\b/g;
	var PREVIEW_CSS = [
		'html,body{margin:0}',
		'body{padding:24px;font:16px/1.55 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}',
		'body.is-light{background:#fff;color:#1d2327}',
		'body.is-dark{background:#1d2327;color:#f0f0f1}',
		'.multstlo-locator{margin:0}',
		'.multstlo-preview-map{background-color:#eef0e8;background-image:linear-gradient(#dfe3d6 1px,transparent 1px),linear-gradient(90deg,#dfe3d6 1px,transparent 1px);background-size:40px 40px}',
		'.multstlo-preview-map:before{content:"";position:absolute;left:0;right:0;top:55%;height:14px;background:#fff;border-top:1px solid #d0d3c8;border-bottom:1px solid #d0d3c8}',
		'.multstlo-preview-map:after{content:"";position:absolute;top:0;bottom:0;left:46%;width:12px;background:#fff;border-left:1px solid #d0d3c8;border-right:1px solid #d0d3c8}',
		'.multstlo-preview-marker{position:absolute;z-index:500;display:block;line-height:0}',
		'.multstlo-preview-cluster{position:absolute;z-index:500;width:40px;height:40px;transform:translate(-50%,-50%)}',
		'.multstlo-preview-popup{position:absolute;z-index:700;margin:0;width:240px}',
		'.multstlo-preview-map a,.multstlo-locator button{pointer-events:none}',
	].join( '' );

	var device = 'desktop';
	var scheme = 'light';
	var doc = null;
	var root = null;

	function value( name ) {
		var el = form.elements[ 'multstlo_settings[' + name + ']' ];
		if ( ! el ) {
			return '';
		}
		if ( 'checkbox' === el.type ) {
			return el.checked;
		}
		return el.value;
	}

	function frameHtml() {
		var links = cfg.styles
			.map( function ( href ) {
				return '<link rel="stylesheet" href="' + href.replace( /"/g, '&quot;' ) + '">';
			} )
			.join( '' );
		return '<!doctype html><html lang="' + ( cfg.lang || 'en' ) + '" dir="' + ( cfg.rtl ? 'rtl' : 'ltr' ) + '"><head><meta charset="utf-8">' +
			links + '<style>' + PREVIEW_CSS + '</style></head>' +
			'<body class="is-' + scheme + '">' + template.innerHTML + '</body></html>';
	}

	function setVar( name, val ) {
		if ( null === val || '' === val || undefined === val ) {
			root.style.removeProperty( name );
		} else {
			root.style.setProperty( name, val );
		}
	}

	function apply() {
		var output = form.querySelector( '[data-multstlo-radius-output]' );
		if ( output ) {
			output.textContent = value( 'radius' ) + 'px';
		}

		// Color swatches that show their hex value keep it in sync.
		Array.prototype.forEach.call( form.querySelectorAll( 'input[data-multstlo-color]' ), function ( input ) {
			var label = form.querySelector( '[data-multstlo-hex="' + input.id + '"]' );
			if ( label && /^#[0-9a-f]{3,8}$/i.test( label.textContent.trim() ) ) {
				label.textContent = input.value;
			}
		} );
		if ( ! root ) {
			return;
		}

		setVar( '--multstlo-primary', value( 'primary_color' ) );
		setVar( '--multstlo-button', value( 'button_color' ) );
		setVar( '--multstlo-button-text', value( 'button_text_color' ) );
		setVar( '--multstlo-radius', value( 'radius' ) + 'px' );
		setVar( '--multstlo-font-size', cfg.sizes[ value( 'font_size' ) ] || '100%' );
		setVar( '--multstlo-title-weight', value( 'title_weight' ) );
		setVar( '--multstlo-text', value( 'inherit_text_color' ) ? null : value( 'text_color' ) );
		setVar( '--multstlo-card', value( 'card_color_auto' ) ? null : value( 'card_color' ) );
		setVar( '--multstlo-border', value( 'border_color_auto' ) ? null : value( 'border_color' ) );
		setVar( '--multstlo-font', cfg.fonts[ value( 'font_family' ) ] || null );
		setVar( '--multstlo-map-height', '420px' );

		var classes = root.className.replace( MODIFIERS, '' ).replace( /\s+/g, ' ' ).trim();
		classes += ' multstlo-cards-' + value( 'card_style' ) + ' multstlo-buttons-' + value( 'button_style' ) +
			' multstlo-actions-' + value( 'action_style' ) + ' multstlo-density-' + value( 'density' );
		if ( value( 'cluster_color' ) ) {
			classes += ' multstlo-cluster-primary';
		}
		root.className = classes;

		var shape = markers.build( value( 'marker_style' ), value( 'marker_color' ), value( 'marker_size' ) );
		Array.prototype.forEach.call( root.querySelectorAll( '[data-multstlo-preview-marker]' ), function ( marker ) {
			var active = marker.classList.contains( 'is-active' );
			marker.className = 'multstlo-preview-marker multstlo-marker multstlo-marker-' + shape.style + ( active ? ' is-active' : '' );
			marker.innerHTML = shape.html;
			marker.style.transform = 'translate(' + -shape.anchor[ 0 ] + 'px,' + -shape.anchor[ 1 ] + 'px)';
		} );
		var popup = root.querySelector( '.multstlo-preview-popup' );
		if ( popup ) {
			// Like Leaflet: the tip sits at the marker point plus the icon's popup anchor.
			popup.style.transform = 'translate(-50%, calc(-100% + ' + shape.popup[ 1 ] + 'px))';
		}
	}

	function scale() {
		var size = DEVICES[ device ];
		var available = stage.clientWidth;
		var ratio = Math.min( 1, available / size.width );

		frame.style.width = size.width + 'px';
		frame.style.height = size.height + 'px';
		frame.style.transformOrigin = 'top left';
		frame.style.transform = 'scale(' + ratio + ')';
		frame.style.marginLeft = Math.max( 0, Math.round( ( available - size.width * ratio ) / 2 ) ) + 'px';
		stage.style.height = Math.round( size.height * ratio ) + 'px';
	}

	function pressed( attribute, current ) {
		Array.prototype.forEach.call( document.querySelectorAll( '[' + attribute + ']' ), function ( button ) {
			button.setAttribute( 'aria-pressed', button.getAttribute( attribute ) === current ? 'true' : 'false' );
			button.classList.toggle( 'button-primary', button.getAttribute( attribute ) === current );
		} );
	}

	frame.addEventListener( 'load', function () {
		doc = frame.contentDocument;
		root = doc ? doc.querySelector( '[data-multstlo-preview-root]' ) : null;
		apply();
	} );
	frame.srcdoc = frameHtml();

	form.addEventListener( 'input', apply );
	form.addEventListener( 'change', apply );

	Array.prototype.forEach.call( document.querySelectorAll( '[data-multstlo-device]' ), function ( button ) {
		button.addEventListener( 'click', function () {
			device = button.getAttribute( 'data-multstlo-device' );
			pressed( 'data-multstlo-device', device );
			scale();
		} );
	} );

	Array.prototype.forEach.call( document.querySelectorAll( '[data-multstlo-scheme]' ), function ( button ) {
		button.addEventListener( 'click', function () {
			scheme = button.getAttribute( 'data-multstlo-scheme' );
			pressed( 'data-multstlo-scheme', scheme );
			if ( doc && doc.body ) {
				doc.body.className = 'is-' + scheme;
			}
		} );
	} );

	var reset = document.querySelector( '[data-multstlo-reset]' );
	if ( reset ) {
		reset.addEventListener( 'click', function ( event ) {
			if ( ! window.confirm( cfg.confirm ) ) {
				event.preventDefault();
			}
		} );
	}

	pressed( 'data-multstlo-device', device );
	pressed( 'data-multstlo-scheme', scheme );
	scale();
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( scale ).observe( stage );
	} else {
		window.addEventListener( 'resize', scale );
	}
} )();
