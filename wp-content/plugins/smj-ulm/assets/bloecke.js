/**
 * Editor-Oberfläche der Blöcke "Offene Anmeldungen", "Termine", "Kalender abonnieren" und "Instagram".
 * Die Vorschau kommt vom Server (ServerSideRender), daher ist kein Build-Schritt nötig.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'smj/aktionen', {
		apiVersion: 3,
		title: 'Offene Anmeldungen',
		description: 'Zeigt alle Anmeldungen, die gerade offen sind. Geschlossene verschwinden automatisch.',
		icon: 'clipboard',
		category: 'widgets',
		supports: { align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Einstellungen' },
						el( TextControl, {
							label: 'Überschrift',
							value: props.attributes.ueberschrift,
							onChange: function ( v ) {
								props.setAttributes( { ueberschrift: v } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'smj/aktionen', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'smj/anmeldebanner', {
		apiVersion: 3,
		title: 'Anmelde-Banner',
		description: 'Weist auf die wichtigste offene Anmeldung hin und verschwindet nach Anmeldeschluss.',
		icon: 'megaphone',
		category: 'widgets',
		supports: { align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Banner' },
						el( TextControl, {
							label: 'Text nach dem Namen',
							value: props.attributes.zusatz,
							onChange: function ( v ) {
								props.setAttributes( { zusatz: v } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'smj/anmeldebanner', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'smj/termine', {
		apiVersion: 3,
		title: 'Termine',
		description: 'Die nächsten Termine aus dem SMJ-Kalender.',
		icon: 'calendar-alt',
		category: 'widgets',
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Termine' },
						el( RangeControl, { label: 'Anzahl', min: 1, max: 100, value: a.anzahl, onChange: set( 'anzahl' ) } ),
						el( RangeControl, { label: 'Zeitraum in Monaten', min: 1, max: 24, value: a.monate, onChange: set( 'monate' ) } ),
						el( TextControl, {
							label: 'Kategorien',
							help: '„Teilnehmer“ = nur öffentliche Termine (Standard). „Zeltlager&Teilnehmer“ heißt: beide Kategorien. „*“ zeigt alle, auch interne Leitertermine.',
							value: a.kategorien,
							onChange: set( 'kategorien' ),
						} ),
						el( ToggleControl, { label: 'Nach Monaten gliedern', checked: a.nachMonat, onChange: set( 'nachMonat' ) } ),
						el( TextControl, { label: 'Link „Alle Termine“', type: 'url', value: a.alleLink, onChange: set( 'alleLink' ) } ),
						el( TextControl, { label: 'Link „Kalender abonnieren“', type: 'url', value: a.aboLink, onChange: set( 'aboLink' ) } )
					)
				),
				el( ServerSideRender, { block: 'smj/termine', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'smj/kalender-abo', {
		apiVersion: 3,
		title: 'Kalender abonnieren',
		description: 'Buttons, um den öffentlichen SMJ-Kalender auf iPhone, Android oder im PC zu abonnieren.',
		icon: 'calendar',
		category: 'widgets',
		supports: { align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Kalender-Abo' },
						el( TextControl, { label: 'Überschrift', value: a.ueberschrift, onChange: set( 'ueberschrift' ) } ),
						el( TextControl, { label: 'Text', value: a.text, onChange: set( 'text' ) } ),
						el( TextControl, { label: 'Link zur Anleitung (optional)', type: 'url', value: a.anleitung, onChange: set( 'anleitung' ) } )
					)
				),
				el( ServerSideRender, { block: 'smj/kalender-abo', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );

	wp.blocks.registerBlockType( 'smj/instagram', {
		apiVersion: 3,
		title: 'Instagram',
		description: 'Vorschau der neuesten Beiträge. Sie lädt aus Datenschutzgründen erst nach einem Klick.',
		icon: 'instagram',
		category: 'widgets',
		supports: { align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			var a = props.attributes;
			var bilder = a.bilder || [];
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Instagram' },
						el( TextControl, { label: 'Profilname', value: a.profil, onChange: set( 'profil' ) } ),
						el( TextControl, { label: 'Überschrift', value: a.ueberschrift, onChange: set( 'ueberschrift' ) } ),
						el( TextControl, { label: 'Text', value: a.text, onChange: set( 'text' ) } ),
						el(
							wp.blockEditor.MediaUploadCheck,
							null,
							el( wp.blockEditor.MediaUpload, {
								allowedTypes: [ 'image' ],
								multiple: true,
								gallery: true,
								value: bilder.map( function ( b ) {
									return b.id;
								} ),
								onSelect: function ( media ) {
									props.setAttributes( {
										bilder: media.map( function ( m ) {
											return { id: m.id };
										} ),
									} );
								},
								render: function ( o ) {
									return el( wp.components.Button, { variant: 'secondary', onClick: o.open }, bilder.length ? 'Bilder ändern (' + bilder.length + ')' : 'Vorschaubilder auswählen (6, optional)' );
								},
							} )
						)
					)
				),
				el( ServerSideRender, { block: 'smj/instagram', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
