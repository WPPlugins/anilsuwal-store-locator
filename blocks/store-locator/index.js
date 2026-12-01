/**
 * Multiple Store Locator block editor UI.
 *
 * Written without a build step: it uses the wp.* globals directly.
 * The block is dynamic; the frontend markup comes from PHP.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var TextControl = wp.components.TextControl;
	var Placeholder = wp.components.Placeholder;
	var useSelect = wp.data.useSelect;
	var data = window.multstloBlock || {
		radii: [ 5, 10, 25, 50, 100 ],
		radius: 25,
		unit: 'km',
		layouts: {},
		layout: 'list_left',
		height: '500px',
		zoom: 2,
		taxonomy: 'multstlo_category',
	};

	function unitLabel() {
		return 'mi' === data.unit ? __( 'mi', 'anilsuwal-store-locator' ) : __( 'km', 'anilsuwal-store-locator' );
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps();

		var terms = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', data.taxonomy, { per_page: 100, hide_empty: false } );
		}, [] );

		var categoryOptions = [ { label: __( 'All categories (visitor can choose)', 'anilsuwal-store-locator' ), value: '' } ];
		( terms || [] ).forEach( function ( term ) {
			categoryOptions.push( { label: term.name, value: term.slug } );
		} );

		var radiusOptions = [
			{
				/* translators: %s: default radius with unit, for example "25 km". */
				label: sprintf( __( 'Default (%s)', 'anilsuwal-store-locator' ), data.radius + ' ' + unitLabel() ),
				value: 0,
			},
		];
		data.radii.forEach( function ( radius ) {
			radiusOptions.push( { label: radius + ' ' + unitLabel(), value: radius } );
		} );

		var layoutOptions = [ { label: __( 'Default', 'anilsuwal-store-locator' ), value: '' } ];
		Object.keys( data.layouts ).forEach( function ( key ) {
			layoutOptions.push( { label: data.layouts[ key ], value: key } );
		} );

		var summary = [];
		var category = ( terms || [] ).filter( function ( term ) {
			return term.slug === attributes.category;
		} )[ 0 ];
		summary.push( __( 'Category:', 'anilsuwal-store-locator' ) + ' ' + ( category ? category.name : __( 'All', 'anilsuwal-store-locator' ) ) );
		summary.push( __( 'Radius:', 'anilsuwal-store-locator' ) + ' ' + ( attributes.radius || data.radius ) + ' ' + unitLabel() );
		summary.push( __( 'Layout:', 'anilsuwal-store-locator' ) + ' ' + ( data.layouts[ attributes.layout || data.layout ] || '' ) );
		summary.push( __( 'Height:', 'anilsuwal-store-locator' ) + ' ' + ( attributes.height || data.height ) );

		return el(
			'div',
			blockProps,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Locator settings', 'anilsuwal-store-locator' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Category', 'anilsuwal-store-locator' ),
						help: __( 'Pick a category to show only those stores and hide the category filter.', 'anilsuwal-store-locator' ),
						value: attributes.category,
						options: categoryOptions,
						onChange: function ( value ) {
							setAttributes( { category: value } );
						},
					} ),
					el( SelectControl, {
						label: __( 'Default radius', 'anilsuwal-store-locator' ),
						value: attributes.radius,
						options: radiusOptions,
						onChange: function ( value ) {
							setAttributes( { radius: parseFloat( value ) || 0 } );
						},
					} ),
					el( SelectControl, {
						label: __( 'Layout', 'anilsuwal-store-locator' ),
						value: attributes.layout,
						options: layoutOptions,
						onChange: function ( value ) {
							setAttributes( { layout: value } );
						},
					} ),
					el( TextControl, {
						label: __( 'Map height', 'anilsuwal-store-locator' ),
						help: __( 'For example 500px or 70vh. Leave empty for the default.', 'anilsuwal-store-locator' ),
						value: attributes.height,
						placeholder: data.height,
						onChange: function ( value ) {
							setAttributes( { height: value } );
						},
					} ),
					el( RangeControl, {
						label: __( 'Default zoom', 'anilsuwal-store-locator' ),
						help: __( 'Used before any results are shown. 0 uses the global setting.', 'anilsuwal-store-locator' ),
						value: attributes.zoom,
						min: 0,
						max: 19,
						onChange: function ( value ) {
							setAttributes( { zoom: value || 0 } );
						},
					} )
				)
			),
			el(
				Placeholder,
				{
					icon: 'location-alt',
					label: __( 'Multiple Store Locator', 'anilsuwal-store-locator' ),
					instructions: __( 'The map and search appear on the published page. Change the options in the block settings.', 'anilsuwal-store-locator' ),
				},
				el(
					'ul',
					{ className: 'multstlo-block-summary' },
					summary.map( function ( line, index ) {
						return el( 'li', { key: index }, line );
					} )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'anilsuwal-store-locator/store-locator', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
