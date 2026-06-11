/* Admin: look up coordinates from the address fields via OpenStreetMap Nominatim.
   Runs in the editor when adding/editing a Shop Provider. */
( function ( $ ) {
	'use strict';

	$( function () {
		var $btn = $( '#dama-geocode-btn' );
		if ( ! $btn.length ) { return; }
		var $status = $( '#dama-geo-status' );

		$btn.on( 'click', function () {
			var parts = [
				$( '#dama_address' ).val(),
				$( '#dama_postcode' ).val(),
				$( '#dama_city' ).val(),
				$( '#dama_country' ).val()
			].filter( function ( v ) { return v && v.trim(); } );

			if ( ! parts.length ) {
				$status.text( 'Enter an address, city or country first.' );
				return;
			}

			var query = parts.join( ', ' );
			$status.text( 'Searching…' );
			$btn.prop( 'disabled', true );

			var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' +
				encodeURIComponent( query );

			fetch( url, { headers: { 'Accept-Language': 'en' } } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( data ) {
					if ( data && data.length ) {
						$( '#dama_lat' ).val( parseFloat( data[ 0 ].lat ).toFixed( 6 ) );
						$( '#dama_lng' ).val( parseFloat( data[ 0 ].lon ).toFixed( 6 ) );
						$status.css( 'color', '#1a7f37' ).text(
							'Found: ' + data[ 0 ].lat + ', ' + data[ 0 ].lon + ' (' +
							( data[ 0 ].display_name || '' ).slice( 0, 70 ) + '…)'
						);
					} else {
						$status.css( 'color', '#b32d2e' ).text(
							'No match. Try a simpler query (e.g. just postcode + city) or enter coordinates manually.'
						);
					}
				} )
				.catch( function () {
					$status.css( 'color', '#b32d2e' ).text( 'Lookup failed. Check your connection or enter coordinates manually.' );
				} )
				.then( function () { $btn.prop( 'disabled', false ); } );
		} );
	} );
} )( jQuery );
