/* Admin: marker image media picker + colour pickers on the settings page. */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.dama-color' ).wpColorPicker();

		var frame;
		$( '#dama-marker-select' ).on( 'click', function ( e ) {
			e.preventDefault();
			if ( frame ) { frame.open(); return; }
			frame = wp.media( {
				title: 'Select marker image',
				button: { text: 'Use this image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var att = frame.state().get( 'selection' ).first().toJSON();
				$( '#dama_marker_url' ).val( att.url );
				$( '#dama-marker-preview' ).html(
					'<img src="' + att.url + '" style="max-height:60px;border:1px solid #ddd;padding:4px;background:#fff;">'
				);
			} );
			frame.open();
		} );

		$( '#dama-marker-clear' ).on( 'click', function ( e ) {
			e.preventDefault();
			$( '#dama_marker_url' ).val( '' );
			$( '#dama-marker-preview' ).html( '<em>No image selected — built-in teardrop marker is used.</em>' );
		} );
	} );
} )( jQuery );
