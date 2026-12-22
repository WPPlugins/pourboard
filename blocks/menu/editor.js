/**
 * Editor side of the "PourBoard menu" block: a placeholder plus layout options.
 * The live menu is drawn on the published page (dynamic block, rendered in PHP).
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var data = window.PourBoardEditor || { boards: [], modes: [ 'menu' ], adminUrl: '' };
	var MODE_LABELS = { menu: __( 'Menu', 'pourboard' ), tv: __( 'TV wall (16:9)', 'pourboard' ) };

	blocks.registerBlockType( 'pourboard/menu', {
		edit: function ( props ) {
			var a = props.attributes;
			var board = data.boards.filter( function ( b ) {
				return b.id === a.board;
			} )[ 0 ] || data.boards[ 0 ];
			var controls = [
				el( components.SelectControl, {
					key: 'layout',
					label: __( 'Layout', 'pourboard' ),
					value: a.layout,
					options: [
						{ value: 'cards', label: __( 'Cards', 'pourboard' ) },
						{ value: 'compact', label: __( 'Compact list', 'pourboard' ) }
					],
					onChange: function ( v ) {
						props.setAttributes( { layout: v } );
					}
				} )
			];
			if ( data.boards.length > 1 ) {
				controls.unshift(
					el( components.SelectControl, {
						key: 'board',
						label: __( 'Board', 'pourboard' ),
						value: board ? board.id : '',
						options: data.boards.map( function ( b ) {
							return { value: b.id, label: b.title };
						} ),
						onChange: function ( v ) {
							props.setAttributes( { board: v } );
						}
					} )
				);
			}
			if ( data.modes.length > 1 ) {
				controls.push(
					el( components.SelectControl, {
						key: 'mode',
						label: __( 'Show as', 'pourboard' ),
						value: a.mode,
						options: data.modes.map( function ( m ) {
							return { value: m, label: MODE_LABELS[ m ] || m };
						} ),
						onChange: function ( v ) {
							props.setAttributes( { mode: v } );
						}
					} )
				);
			}
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null, el( components.PanelBody, { title: __( 'Menu', 'pourboard' ) }, controls ) ),
				el(
					components.Placeholder,
					{
						icon: 'list-view',
						label: board ? board.title : __( 'PourBoard menu', 'pourboard' ),
						instructions: __( 'Your live menu shows here on the published page. Edit drinks under PourBoard in the dashboard.', 'pourboard' )
					},
					data.adminUrl ? el( 'a', { href: data.adminUrl, target: '_blank', rel: 'noopener' }, __( 'Edit drinks', 'pourboard' ) ) : null
				)
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n ) );
