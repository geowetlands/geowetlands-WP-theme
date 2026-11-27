/**
 * Block Editor registration and InspectorControls for GEO Wetlands Core dynamic blocks.
 *
 * Uses WordPress global `wp.*` packages (`wp-blocks`, `wp-element`, `wp-components`,
 * `wp-block-editor`, `wp-server-side-render`, `wp-i18n`) so zero JS build step is required.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element ) {
		return;
	}

	const el = wp.element.createElement;
	const __ = wp.i18n ? wp.i18n.__ : function ( s ) { return s; };
	const registerBlockType = wp.blocks.registerBlockType;
	const useBlockProps = wp.blockEditor ? wp.blockEditor.useBlockProps : function () { return {}; };
	const InspectorControls = wp.blockEditor ? wp.blockEditor.InspectorControls : null;
	const PanelBody = wp.components ? wp.components.PanelBody : null;
	const RangeControl = wp.components ? wp.components.RangeControl : null;
	const TextControl = wp.components ? wp.components.TextControl : null;
	const ToggleControl = wp.components ? wp.components.ToggleControl : null;
	const SelectControl = wp.components ? wp.components.SelectControl : null;
	const ServerSideRender = wp.serverSideRender || null;

	function makeServerBlockEdit( blockName, renderInspector ) {
		return function Edit( props ) {
			const blockProps = useBlockProps();
			const children = [];

			if ( renderInspector && InspectorControls && PanelBody ) {
				children.push(
					el(
						InspectorControls,
						{ key: 'inspector' },
						el(
							PanelBody,
							{ title: __( 'Block Settings', 'geowetlands-core' ), initialOpen: true },
							renderInspector( props )
						)
					)
				);
			}

			if ( ServerSideRender ) {
				children.push(
					el( ServerSideRender, {
						key: 'ssr',
						block: blockName,
						attributes: props.attributes,
					} )
				);
			} else {
				children.push(
					el( 'p', { key: 'fallback' }, blockName )
				);
			}

			return el( 'div', blockProps, children );
		};
	}

	registerBlockType( 'geowetlands/kb-explorer', {
		edit: makeServerBlockEdit( 'geowetlands/kb-explorer', function ( props ) {
			const attrs = props.attributes;
			return [
				el( RangeControl, {
					key: 'perPage',
					label: __( 'Resources per page', 'geowetlands-core' ),
					value: attrs.perPage || 12,
					min: 3,
					max: 36,
					onChange: function ( val ) {
						props.setAttributes( { perPage: val } );
					},
				} ),
				el( SelectControl, {
					key: 'defaultResourceType',
					label: __( 'Default Resource Type pre-filter', 'geowetlands-core' ),
					value: attrs.defaultResourceType || '',
					options: [
						{ label: __( 'All Resource Types', 'geowetlands-core' ), value: '' },
						{ label: __( 'Dataset', 'geowetlands-core' ), value: 'dataset' },
						{ label: __( 'Methodology', 'geowetlands-core' ), value: 'methodology' },
						{ label: __( 'Case Study', 'geowetlands-core' ), value: 'case-study' },
						{ label: __( 'Course', 'geowetlands-core' ), value: 'course' },
						{ label: __( 'Software', 'geowetlands-core' ), value: 'software' },
					],
					onChange: function ( val ) {
						props.setAttributes( { defaultResourceType: val } );
					},
				} ),
				el( ToggleControl, {
					key: 'showPartnerFilter',
					label: __( 'Show Contributing Partner filter', 'geowetlands-core' ),
					checked: attrs.showPartnerFilter !== false,
					onChange: function ( val ) {
						props.setAttributes( { showPartnerFilter: Boolean( val ) } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/kb-overview', {
		edit: makeServerBlockEdit( 'geowetlands/kb-overview', function ( props ) {
			return [
				el( RangeControl, {
					key: 'itemsPerType',
					label: __( 'Recent items per category', 'geowetlands-core' ),
					value: props.attributes.itemsPerType || 3,
					min: 1,
					max: 6,
					onChange: function ( val ) {
						props.setAttributes( { itemsPerType: val } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/upcoming-events', {
		edit: makeServerBlockEdit( 'geowetlands/upcoming-events', function ( props ) {
			return [
				el( RangeControl, {
					key: 'limit',
					label: __( 'Maximum events to show', 'geowetlands-core' ),
					value: props.attributes.limit || 3,
					min: 1,
					max: 12,
					onChange: function ( val ) {
						props.setAttributes( { limit: val } );
					},
				} ),
				el( ToggleControl, {
					key: 'showArchiveLink',
					label: __( 'Show link to Events archive', 'geowetlands-core' ),
					checked: props.attributes.showArchiveLink !== false,
					onChange: function ( val ) {
						props.setAttributes( { showArchiveLink: Boolean( val ) } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/events-archive', {
		edit: makeServerBlockEdit( 'geowetlands/events-archive', function ( props ) {
			return [
				el( RangeControl, {
					key: 'pastLimit',
					label: __( 'Maximum past events to display', 'geowetlands-core' ),
					value: props.attributes.pastLimit || 24,
					min: 4,
					max: 50,
					onChange: function ( val ) {
						props.setAttributes( { pastLimit: val } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/coordination-committee', {
		edit: makeServerBlockEdit( 'geowetlands/coordination-committee', function ( props ) {
			return [
				el( ToggleControl, {
					key: 'showDirectoryCtas',
					label: __( 'Show Partners & Projects directory callout', 'geowetlands-core' ),
					checked: props.attributes.showDirectoryCtas !== false,
					onChange: function ( val ) {
						props.setAttributes( { showDirectoryCtas: Boolean( val ) } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/latest-posts', {
		edit: makeServerBlockEdit( 'geowetlands/latest-posts', function ( props ) {
			return [
				el( RangeControl, {
					key: 'postsToShow',
					label: __( 'Articles to show', 'geowetlands-core' ),
					value: props.attributes.postsToShow || 3,
					min: 1,
					max: 9,
					onChange: function ( val ) {
						props.setAttributes( { postsToShow: val } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	[ 'resource-details', 'partner-details', 'project-details' ].forEach( function ( slug ) {
		registerBlockType( 'geowetlands/' + slug, {
			edit: makeServerBlockEdit( 'geowetlands/' + slug, null ),
			save: function () {
				return null;
			},
		} );
	} );

	registerBlockType( 'geowetlands/event-details', {
		edit: makeServerBlockEdit( 'geowetlands/event-details', null ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/cpt-card-meta', {
		edit: makeServerBlockEdit( 'geowetlands/cpt-card-meta', null ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/hero-banner', {
		edit: makeServerBlockEdit( 'geowetlands/hero-banner', function ( props ) {
			const attrs = props.attributes;
			return [
				el( TextControl, {
					key: 'eyebrow',
					label: __( 'Eyebrow Label', 'geowetlands-core' ),
					value: attrs.eyebrow || '',
					onChange: function ( val ) {
						props.setAttributes( { eyebrow: val } );
					},
				} ),
				el( TextControl, {
					key: 'heading',
					label: __( 'Main Headline', 'geowetlands-core' ),
					value: attrs.heading || '',
					onChange: function ( val ) {
						props.setAttributes( { heading: val } );
					},
				} ),
				el( TextControl, {
					key: 'lead',
					label: __( 'Lead Description', 'geowetlands-core' ),
					value: attrs.lead || '',
					onChange: function ( val ) {
						props.setAttributes( { lead: val } );
					},
				} ),
				el( TextControl, {
					key: 'searchPlaceholder',
					label: __( 'Search Input Placeholder', 'geowetlands-core' ),
					value: attrs.searchPlaceholder || '',
					onChange: function ( val ) {
						props.setAttributes( { searchPlaceholder: val } );
					},
				} ),
				el( TextControl, {
					key: 'searchButtonLabel',
					label: __( 'Search Button Label', 'geowetlands-core' ),
					value: attrs.searchButtonLabel || '',
					onChange: function ( val ) {
						props.setAttributes( { searchButtonLabel: val } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );

	registerBlockType( 'geowetlands/fluent-contact-box', {
		edit: makeServerBlockEdit( 'geowetlands/fluent-contact-box', function ( props ) {
			return [
				el( RangeControl, {
					key: 'formId',
					label: __( 'Fluent Forms Form ID', 'geowetlands-core' ),
					value: props.attributes.formId || 1,
					min: 1,
					max: 100,
					onChange: function ( val ) {
						props.setAttributes( { formId: val } );
					},
				} ),
				el( TextControl, {
					key: 'fallbackEmail',
					label: __( 'Fallback Contact Email', 'geowetlands-core' ),
					value: props.attributes.fallbackEmail || 'secretariat@geowetlands.org',
					onChange: function ( val ) {
						props.setAttributes( { fallbackEmail: val } );
					},
				} ),
			];
		} ),
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
