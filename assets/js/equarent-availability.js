/**
 * EquaRent — front availability calendar.
 *
 * Renders a month calendar (green = free, grey = taken/past) above the booking form's date inputs so a
 * visitor sees open dates at a glance instead of guessing. It reads the PUBLIC, read-only occupied
 * feed GET /equarent/v1/availability (which returns ONLY date strings — no guest data) once per
 * widget, then paints the cells client-side and lets the visitor page month by month. Clicking a free
 * day fills the form's check-in then check-out inputs (rejecting a range that spans a taken night) and
 * fires input/change so the existing quote flow picks the dates up with no page reload.
 *
 * Enqueued by the booking section when it renders, so the asset ships only where the booking widget
 * appears. It reuses window.equarentSite.rest (localised by the site script it depends on). Vanilla,
 * no framework, progressive-enhancement: with the feed unreachable it simply renders every day free.
 * Markup matches the .equarent-availcal styles in equarent-site.css.
 */
( function () {
	'use strict';

	function cfg() {
		return ( typeof window.equarentSite === 'object' && window.equarentSite ) ? window.equarentSite : { rest: '', i18n: {} };
	}

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function ymd( d ) {
		return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() );
	}

	function parseYmd( s ) {
		var p = ( s || '' ).split( '-' );
		return new Date( parseInt( p[ 0 ], 10 ), parseInt( p[ 1 ], 10 ) - 1, parseInt( p[ 2 ], 10 ) );
	}

	function fire( el, type ) {
		var ev;
		try {
			ev = new Event( type, { bubbles: true } );
		} catch ( e ) {
			ev = document.createEvent( 'Event' );
			ev.initEvent( type, true, true );
		}
		el.dispatchEvent( ev );
	}

	function monthLabel( year, month, locale ) {
		var d = new Date( year, month, 1 );
		try {
			return d.toLocaleDateString( locale || undefined, { month: 'long', year: 'numeric' } );
		} catch ( e ) {
			return ( month + 1 ) + '/' + year;
		}
	}

	// Short weekday names, Monday-first, in the front locale.
	function weekdayNames( locale ) {
		var out  = [];
		var base = new Date( 2024, 0, 1 ); // 2024-01-01 is a Monday.
		for ( var i = 0; i < 7; i++ ) {
			var d = new Date( base.getTime() );
			d.setDate( base.getDate() + i );
			var name;
			try {
				name = d.toLocaleDateString( locale || undefined, { weekday: 'short' } );
			} catch ( e ) {
				name = [ 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su' ][ i ];
			}
			out.push( name );
		}
		return out;
	}

	function initCalendar( root ) {
		var rest = cfg().rest;
		if ( ! rest ) {
			return;
		}
		var property = root.getAttribute( 'data-property' ) || '';
		var locale   = root.getAttribute( 'data-locale' ) || '';
		var labels   = {
			available:   root.getAttribute( 'data-label-available' ) || 'Available',
			unavailable: root.getAttribute( 'data-label-unavailable' ) || 'Unavailable',
			prev:        root.getAttribute( 'data-label-prev' ) || 'Previous',
			next:        root.getAttribute( 'data-label-next' ) || 'Next'
		};

		var today = new Date();
		today.setHours( 0, 0, 0, 0 );
		var todayStr   = ymd( today );
		var firstMonth = new Date( today.getFullYear(), today.getMonth(), 1 );
		var maxOffset  = 11; // page up to a year ahead.

		// Fetch a wide window (today … +12 months) up front, within the server's ~400-day clamp, so
		// paging through months never needs a second request.
		var windowEnd = new Date( today.getFullYear(), today.getMonth() + 12, 1 );
		var url = rest + 'availability?from=' + encodeURIComponent( todayStr ) + '&to=' + encodeURIComponent( ymd( windowEnd ) );
		if ( property ) {
			url += '&property=' + encodeURIComponent( property );
		}

		var taken       = {};
		var monthOffset = 0;
		var weekdays    = weekdayNames( locale );
		var form        = root.closest ? root.closest( '[data-equarent-book]' ) : null;
		var selIn       = '';
		var selOut      = '';

		function setInput( name, value ) {
			var el = form ? form.querySelector( '[name="' + name + '"]' ) : null;
			if ( el ) {
				el.value = value;
				fire( el, 'input' );
				fire( el, 'change' );
			}
		}

		// True when any night of the stay [a, b) is taken (b exclusive — the checkout day is free).
		function rangeHasTaken( a, b ) {
			var d = parseYmd( a );
			var e = parseYmd( b );
			while ( d < e ) {
				if ( taken[ ymd( d ) ] ) {
					return true;
				}
				d.setDate( d.getDate() + 1 );
			}
			return false;
		}

		function onPick( ds ) {
			if ( taken[ ds ] || ds < todayStr ) {
				return;
			}
			if ( ! selIn || selOut || ds <= selIn ) {
				selIn  = ds;
				selOut = '';
				setInput( 'checkin', ds );
			} else if ( rangeHasTaken( selIn, ds ) ) {
				selIn  = ds;
				selOut = '';
				setInput( 'checkin', ds );
			} else {
				selOut = ds;
				setInput( 'checkout', ds );
			}
			render();
		}

		function render() {
			root.innerHTML = '';
			var year  = firstMonth.getFullYear();
			var month = firstMonth.getMonth() + monthOffset;
			var view  = new Date( year, month, 1 );
			year  = view.getFullYear();
			month = view.getMonth();

			var head = document.createElement( 'div' );
			head.className = 'equarent-availcal__head';

			var prev = document.createElement( 'button' );
			prev.type = 'button';
			prev.className = 'equarent-availcal__nav equarent-availcal__nav--prev';
			prev.setAttribute( 'aria-label', labels.prev );
			prev.innerHTML = '&lsaquo;';
			prev.disabled = monthOffset <= 0;
			prev.addEventListener( 'click', function () {
				if ( monthOffset > 0 ) { monthOffset--; render(); }
			} );
			head.appendChild( prev );

			var title = document.createElement( 'div' );
			title.className = 'equarent-availcal__title';
			title.textContent = monthLabel( year, month, locale );
			head.appendChild( title );

			var next = document.createElement( 'button' );
			next.type = 'button';
			next.className = 'equarent-availcal__nav equarent-availcal__nav--next';
			next.setAttribute( 'aria-label', labels.next );
			next.innerHTML = '&rsaquo;';
			next.disabled = monthOffset >= maxOffset;
			next.addEventListener( 'click', function () {
				if ( monthOffset < maxOffset ) { monthOffset++; render(); }
			} );
			head.appendChild( next );

			root.appendChild( head );

			var grid = document.createElement( 'div' );
			grid.className = 'equarent-availcal__grid';

			for ( var w = 0; w < 7; w++ ) {
				var wd = document.createElement( 'span' );
				wd.className = 'equarent-availcal__wd';
				wd.textContent = weekdays[ w ];
				grid.appendChild( wd );
			}

			var first = new Date( year, month, 1 );
			var lead  = ( first.getDay() + 6 ) % 7; // Monday-first leading blanks.
			for ( var b = 0; b < lead; b++ ) {
				var blank = document.createElement( 'span' );
				blank.className = 'equarent-availcal__cell equarent-availcal__cell--blank';
				grid.appendChild( blank );
			}

			var daysInMonth = new Date( year, month + 1, 0 ).getDate();
			for ( var day = 1; day <= daysInMonth; day++ ) {
				var ds   = ymd( new Date( year, month, day ) );
				var cell = document.createElement( 'span' );
				cell.className = 'equarent-availcal__cell';
				cell.textContent = String( day );
				if ( ds === todayStr ) {
					cell.className += ' is-today';
				}
				if ( ds < todayStr || taken[ ds ] ) {
					cell.className += ' is-unavailable';
					cell.setAttribute( 'aria-label', day + ' — ' + labels.unavailable );
				} else {
					cell.setAttribute( 'role', 'button' );
					cell.setAttribute( 'tabindex', '0' );
					cell.setAttribute( 'aria-label', day + ' — ' + labels.available );
					cell.className += ' is-available';
					if ( ds === selIn || ds === selOut ) {
						cell.className += ' is-selected';
					} else if ( selIn && selOut && ds > selIn && ds < selOut ) {
						cell.className += ' in-range';
					}
					( function ( pick, node ) {
						node.addEventListener( 'click', function () { onPick( pick ); } );
						node.addEventListener( 'keydown', function ( e ) {
							if ( 'Enter' === e.key || ' ' === e.key || 'Spacebar' === e.key ) {
								e.preventDefault();
								onPick( pick );
							}
						} );
					} )( ds, cell );
				}
				grid.appendChild( cell );
			}

			root.appendChild( grid );
		}

		// Paint a free calendar immediately, then refine once the occupied feed answers.
		render();
		fetch( url, { headers: { 'Accept': 'application/json' } } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( data ) {
				var list = ( data && data.unavailable ) ? data.unavailable : [];
				for ( var i = 0; i < list.length; i++ ) {
					taken[ list[ i ] ] = true;
				}
				render();
			} )
			.catch( function () { /* feed unreachable: leave the all-free calendar in place. */ } );
	}

	// Run now when the DOM is already parsed (scripts loaded with defer, or injected by a page
	// builder after DOMContentLoaded has fired — e.g. Kubio), otherwise wait for the event.
	function onReady( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	onReady( function () {
		var cals = document.querySelectorAll( '[data-equarent-availability-calendar]' );
		for ( var i = 0; i < cals.length; i++ ) {
			initCalendar( cals[ i ] );
		}
	} );
} )();
