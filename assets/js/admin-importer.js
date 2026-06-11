/* Admin: drive the batched customer import (one AJAX call per small batch so
   the server can geocode without flooding Nominatim). */
( function ( $ ) {
	'use strict';

	$( function () {
		var C = window.DAMA_SF_IMPORT;
		if ( ! C ) { return; }

		var $start = $( '#dama-import-start' );
		var $wrap = $( '#dama-import-progress' );
		var $bar = $( '#dama-import-bar' );
		var $log = $( '#dama-import-log' );

		function logLines( lines ) {
			if ( ! lines || ! lines.length ) { return; }
			$log.append( lines.join( '\n' ) + '\n' );
			$log.scrollTop( $log.prop( 'scrollHeight' ) );
		}

		function batch( offset ) {
			$.post( C.ajax_url, {
				action: 'dama_sf_import_batch',
				nonce: C.nonce,
				offset: offset,
				batch: C.batch
			} ).done( function ( res ) {
				if ( ! res || ! res.success ) {
					logLines( [ '✗ Import error. Stopping.' ] );
					$start.prop( 'disabled', false ).text( 'Start / resume import' );
					return;
				}
				var d = res.data;
				var pct = d.total ? Math.round( ( d.done / d.total ) * 100 ) : 100;
				$bar.css( 'width', pct + '%' );
				logLines( d.log );

				if ( d.completed ) {
					logLines( [ '', 'Done. ' + d.total + ' records processed.' ] );
					$start.prop( 'disabled', false ).text( 'Re-run import' );
				} else {
					batch( d.next_offset );
				}
			} ).fail( function () {
				logLines( [ '✗ Network error. Click resume to continue.' ] );
				$start.prop( 'disabled', false ).text( 'Start / resume import' );
			} );
		}

		$start.on( 'click', function () {
			$start.prop( 'disabled', true ).text( 'Importing…' );
			$wrap.show();
			$log.text( '' );
			batch( 0 );
		} );
	} );
} )( jQuery );
