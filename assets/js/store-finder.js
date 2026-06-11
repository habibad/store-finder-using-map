/* global L, DAMA_SF_DATA */
( function () {
	'use strict';

	if ( typeof window.DAMA_SF_DATA === 'undefined' || typeof L === 'undefined' ) {
		return;
	}

	var DATA = window.DAMA_SF_DATA;
	var S = DATA.settings;
	var I18N = DATA.i18n;

	function esc( str ) {
		return String( str == null ? '' : str ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	// Build the Leaflet icon. Custom image if set, otherwise an inline SVG
	// teardrop in the brand accent colour.
	function buildIcon() {
		var w = S.markerWidth || 32;
		var h = S.markerHeight || 42;
		if ( S.markerUrl ) {
			return L.icon( {
				iconUrl: S.markerUrl,
				iconSize: [ w, h ],
				iconAnchor: [ w / 2, h ],
				popupAnchor: [ 0, -h + 6 ]
			} );
		}
		var accent = S.accent || '#8a1f2b';
		var svg =
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 32" width="' + w + '" height="' + h + '">' +
			'<path fill="' + accent + '" d="M12 0C5.4 0 0 5.4 0 12c0 8.4 12 20 12 20s12-11.6 12-20C24 5.4 18.6 0 12 0z"/>' +
			'<circle cx="12" cy="12" r="4.4" fill="#ffffff" fill-opacity=".85"/></svg>';
		return L.divIcon( {
			className: 'dama-sf-divicon',
			html: '<span class="dama-sf-pin">' + svg + '</span>',
			iconSize: [ w, h ],
			iconAnchor: [ w / 2, h ],
			popupAnchor: [ 0, -h + 6 ]
		} );
	}

	function popupHtml( p ) {
		var lines = '';
		if ( p.address ) { lines += '<p class="dama-sf-popup-line">' + esc( p.address ) + '</p>'; }
		var cityLine = [ p.postcode, p.city ].filter( Boolean ).join( ' ' );
		if ( cityLine ) { lines += '<p class="dama-sf-popup-line">' + esc( cityLine ) + '</p>'; }
		if ( p.country ) { lines += '<p class="dama-sf-popup-line">' + esc( p.country ) + '</p>'; }
		if ( p.phone ) { lines += '<p class="dama-sf-popup-line gap">' + esc( p.phone ) + '</p>'; }
		if ( p.email ) { lines += '<p class="dama-sf-popup-line"><a href="mailto:' + esc( p.email ) + '">' + esc( p.email ) + '</a></p>'; }
		if ( p.website ) {
			var disp = p.website.replace( /^https?:\/\//, '' ).replace( /\/$/, '' );
			lines += '<p class="dama-sf-popup-line"><a href="' + esc( p.website ) + '" target="_blank" rel="noopener">' + esc( disp ) + '</a></p>';
		}
		var btnTarget = p.website || p.permalink || '#';
		return '<div class="dama-sf-popup">' +
			'<p class="dama-sf-popup-name">' + esc( p.name ) + '</p>' +
			lines +
			'<a class="dama-sf-popup-btn" href="' + esc( btnTarget ) + '" target="_blank" rel="noopener">' + esc( I18N.viewFullMap ) + '</a>' +
			'</div>';
	}

	function retailerCard( p ) {
		var el = document.createElement( 'div' );
		el.className = 'dama-sf-retailer';
		el.setAttribute( 'data-id', p.id );
		var cityLine = [ p.postcode, p.city ].filter( Boolean ).join( ' ' );
		var html = '<h3 class="dama-sf-retailer-name">' + esc( p.name ) + '</h3>';
		if ( p.address ) { html += '<p class="dama-sf-retailer-line">' + esc( p.address ) + '</p>'; }
		if ( cityLine ) { html += '<p class="dama-sf-retailer-line">' + esc( cityLine ) + '</p>'; }
		if ( p.country ) { html += '<p class="dama-sf-retailer-line">' + esc( p.country ) + '</p>'; }
		if ( p.phone ) { html += '<p class="dama-sf-retailer-line">' + esc( p.phone ) + '</p>'; }
		if ( p.website ) {
			var disp = p.website.replace( /^https?:\/\//, '' ).replace( /\/$/, '' );
			html += '<a class="dama-sf-retailer-link" href="' + esc( p.website ) + '" target="_blank" rel="noopener">' + esc( disp ) + '</a>';
		}
		el.innerHTML = html;
		return el;
	}

	function initContainer( root ) {
		var mapEl = root.querySelector( '.dama-sf-map' );
		var listEl = root.querySelector( '.dama-sf-retailer-list' );
		if ( ! mapEl || ! listEl ) { return; }

		var providers = ( DATA.providers || [] ).filter( function ( p ) {
			return p.lat !== null && p.lng !== null && ! isNaN( p.lat ) && ! isNaN( p.lng );
		} );

		var map = L.map( mapEl, { scrollWheelZoom: false, zoomControl: true } )
			.setView( [ S.defaultLat, S.defaultLng ], S.defaultZoom );

		L.tileLayer( S.tileUrl, {
			attribution: S.tileAttr,
			subdomains: S.tileSub || 'abc',
			maxZoom: 19
		} ).addTo( map );

		var icon = buildIcon();
		var markersById = {};
		var cluster = ( typeof L.markerClusterGroup === 'function' )
			? L.markerClusterGroup( { showCoverageOnHover: false, maxClusterRadius: 45 } )
			: L.layerGroup();

		providers.forEach( function ( p ) {
			var m = L.marker( [ p.lat, p.lng ], { icon: icon } );
			m.bindPopup( popupHtml( p ), { closeButton: true, minWidth: 240, maxWidth: 260 } );
			m.on( 'click', function () { highlight( p.id ); } );
			markersById[ p.id ] = m;
			cluster.addLayer( m );
		} );
		map.addLayer( cluster );

		var currentList = [];

		function highlight( id ) {
			listEl.querySelectorAll( '.dama-sf-retailer' ).forEach( function ( c ) {
				c.classList.toggle( 'is-active', String( c.getAttribute( 'data-id' ) ) === String( id ) );
			} );
			var active = listEl.querySelector( '.dama-sf-retailer.is-active' );
			if ( active ) { active.scrollIntoView( { block: 'nearest', behavior: 'smooth' } ); }
		}

		function focusProvider( id ) {
			var m = markersById[ id ];
			if ( ! m ) { return; }
			highlight( id );
			var open = function () { m.openPopup(); };
			if ( cluster.zoomToShowLayer ) {
				cluster.zoomToShowLayer( m, open );
			} else {
				map.setView( m.getLatLng(), Math.max( map.getZoom(), 12 ) );
				open();
			}
		}

		function renderList( items ) {
			currentList = items;
			listEl.innerHTML = '';
			if ( ! items.length ) {
				var empty = document.createElement( 'p' );
				empty.className = 'dama-sf-empty';
				empty.textContent = I18N.noResults;
				listEl.appendChild( empty );
				return;
			}
			items.forEach( function ( p ) {
				var card = retailerCard( p );
				card.addEventListener( 'click', function ( e ) {
					if ( e.target.closest( 'a' ) ) { return; } // let links work
					focusProvider( p.id );
				} );
				listEl.appendChild( card );
			} );
		}

		function fitTo( items ) {
			if ( ! items.length ) {
				map.setView( [ S.defaultLat, S.defaultLng ], S.defaultZoom );
				return;
			}
			var latlngs = items.map( function ( p ) { return [ p.lat, p.lng ]; } );
			if ( latlngs.length === 1 ) {
				map.setView( latlngs[ 0 ], 12 );
			} else {
				map.fitBounds( L.latLngBounds( latlngs ).pad( 0.15 ) );
			}
			setTimeout( function () { map.invalidateSize(); }, 60 );
		}

		function applyFilter( country, region ) {
			var items = providers.filter( function ( p ) {
				if ( country && country !== '__all' && p.country !== country ) { return false; }
				if ( region && p.region !== region ) { return false; }
				return true;
			} );
			items.sort( function ( a, b ) { return a.name.localeCompare( b.name ); } );
			renderList( items );
			fitTo( items );
		}

		/* --- sidebar interactions --- */
		var countryButtons = root.querySelectorAll( '.dama-sf-country' );
		var regionButtons = root.querySelectorAll( '.dama-sf-region' );

		function clearActive() {
			countryButtons.forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
			regionButtons.forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
		}

		countryButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var country = btn.getAttribute( 'data-country' );
				var li = btn.closest( '.dama-sf-country-item' );

				clearActive();
				btn.classList.add( 'is-active' );

				// collapse other open countries, toggle this one's regions
				root.querySelectorAll( '.dama-sf-country-item.is-open' ).forEach( function ( other ) {
					if ( other !== li ) {
						other.classList.remove( 'is-open' );
						var t = other.querySelector( '.dama-sf-toggle' );
						if ( t ) { t.textContent = '+'; }
					}
				} );
				if ( li && li.classList.contains( 'has-regions' ) ) {
					li.classList.toggle( 'is-open' );
					var toggle = li.querySelector( '.dama-sf-toggle' );
					if ( toggle ) { toggle.textContent = li.classList.contains( 'is-open' ) ? '\u2212' : '+'; }
				}

				applyFilter( country, null );
			} );
		} );

		regionButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				clearActive();
				btn.classList.add( 'is-active' );
				// keep parent country marked active too
				var item = btn.closest( '.dama-sf-country-item' );
				if ( item ) {
					var parentBtn = item.querySelector( '.dama-sf-country' );
					if ( parentBtn ) { parentBtn.classList.add( 'is-active' ); }
				}
				applyFilter( btn.getAttribute( 'data-country' ), btn.getAttribute( 'data-region' ) );
			} );
		} );

		// initial render: all
		applyFilter( '__all', null );
		setTimeout( function () { map.invalidateSize(); }, 120 );
	}

	function boot() {
		document.querySelectorAll( '.dama-sf' ).forEach( initContainer );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
