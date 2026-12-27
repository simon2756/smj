/**
 * Instagram-Vorschau: lädt das Einbettungsfenster erst nach Zustimmung.
 */
( function () {
	'use strict';

	var MERKER = 'smj-instagram';

	// Der Speicher kann gesperrt sein (z. B. privates Fenster); dann wird jedes Mal gefragt.
	function merken( wert ) {
		try {
			if ( wert ) {
				window.localStorage.setItem( MERKER, 'ja' );
			} else {
				window.localStorage.removeItem( MERKER );
			}
		} catch ( e ) {}
	}

	function gemerkt() {
		try {
			return 'ja' === window.localStorage.getItem( MERKER );
		} catch ( e ) {
			return false;
		}
	}

	function init( block ) {
		var fenster = block.querySelector( '.smj-instagram__fenster' );
		var vorschau = block.querySelector( '.smj-instagram__vorschau' );
		var laden = block.querySelector( '.smj-instagram__laden' );
		var aus = block.querySelector( '.smj-instagram__aus' );
		var rahmen = null;

		function zeigen() {
			if ( rahmen ) {
				return;
			}
			rahmen = document.createElement( 'iframe' );
			rahmen.src = fenster.getAttribute( 'data-src' );
			rahmen.title = fenster.getAttribute( 'data-titel' );
			rahmen.loading = 'lazy';
			rahmen.className = 'smj-instagram__rahmen';
			vorschau.hidden = true;
			fenster.appendChild( rahmen );
			aus.hidden = false;
		}

		laden.addEventListener( 'click', function () {
			merken( true );
			zeigen();
			rahmen.focus();
		} );

		aus.addEventListener( 'click', function () {
			merken( false );
			rahmen.remove();
			rahmen = null;
			vorschau.hidden = false;
			aus.hidden = true;
			laden.focus();
		} );

		// Instagram meldet die Höhe seines Inhalts.
		window.addEventListener( 'message', function ( e ) {
			if ( ! rahmen || 'https://www.instagram.com' !== e.origin || e.source !== rahmen.contentWindow ) {
				return;
			}
			try {
				var daten = 'string' === typeof e.data ? JSON.parse( e.data ) : e.data;
				var hoehe = daten && 'MEASURE' === daten.type && daten.details ? parseInt( daten.details.height, 10 ) : 0;
				if ( hoehe > 200 && hoehe < 1500 ) {
					rahmen.style.height = hoehe + 'px';
				}
			} catch ( err ) {}
		} );

		if ( gemerkt() ) {
			zeigen();
		}
	}

	document.querySelectorAll( '.smj-instagram' ).forEach( init );
} )();
