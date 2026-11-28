/**
 * EquaRent public site — progressive enhancement.
 * Click-to-load map (GDPR): the OpenStreetMap embed is injected only when the visitor clicks,
 * so nothing is requested from a third party on page load.
 */
( function () {
	'use strict';

	function loadMap( box ) {
		var lat = parseFloat( box.getAttribute( 'data-lat' ) );
		var lng = parseFloat( box.getAttribute( 'data-lng' ) );
		if ( isNaN( lat ) || isNaN( lng ) ) {
			return;
		}
		var d = 0.01;
		var bbox = ( lng - d ) + ',' + ( lat - d ) + ',' + ( lng + d ) + ',' + ( lat + d );
		var src = 'https://www.openstreetmap.org/export/embed.html?bbox=' + encodeURIComponent( bbox ) +
			'&layer=mapnik&marker=' + encodeURIComponent( lat + ',' + lng );
		var frame = document.createElement( 'iframe' );
		frame.className = 'equarent-map__frame';
		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'referrerpolicy', 'no-referrer' );
		frame.setAttribute( 'title', ( cfg() && cfg().i18n && cfg().i18n.map ) || 'OpenStreetMap' );
		frame.src = src;
		box.innerHTML = '';
		box.appendChild( frame );
	}

	function cfg() {
		return ( typeof window.equarentSite === 'object' && window.equarentSite ) ? window.equarentSite : { rest: '', i18n: {} };
	}

	function money( cents, currency ) {
		return ( ( parseInt( cents, 10 ) || 0 ) / 100 ).toFixed( 2 ) + ' ' + ( currency || '' );
	}

	// Format a Date in the visitor's front language (same locale the calendar uses), with a plain
	// fallback so a locale the browser does not know never breaks the line.
	function fmtDate( d ) {
		try {
			return d.toLocaleDateString( cfg().locale || undefined, { year: 'numeric', month: 'long', day: 'numeric' } );
		} catch ( e ) {
			var m = d.getMonth() + 1;
			var day = d.getDate();
			return d.getFullYear() + '-' + ( m < 10 ? '0' : '' ) + m + '-' + ( day < 10 ? '0' : '' ) + day;
		}
	}

	// The free-cancellation deadline line for a check-in (YYYY-MM-DD), or '' when it does not apply.
	// Shown only when: the owner turned the policy on; the stay is paid in full online (no meaning for a
	// no-payment request — nothing has been charged to refund); and the deadline (check-in minus N days)
	// has not already passed. The explicit `freeCancellation` flag keeps 0 days — free cancellation right
	// up to the check-in day — distinct from "off".
	function freeCancellationLine( checkin ) {
		if ( ! cfg().freeCancellation || ! cfg().pay ) { return ''; }
		var days = parseInt( cfg().freeCancellationDays, 10 ) || 0;
		if ( days < 0 ) { return ''; }
		var p = String( checkin || '' ).split( '-' );
		if ( 3 !== p.length ) { return ''; }
		var d = new Date( parseInt( p[ 0 ], 10 ), parseInt( p[ 1 ], 10 ) - 1, parseInt( p[ 2 ], 10 ) );
		if ( isNaN( d.getTime() ) ) { return ''; }
		d.setDate( d.getDate() - days );
		d.setHours( 0, 0, 0, 0 );
		var today = new Date();
		today.setHours( 0, 0, 0, 0 );
		if ( d < today ) { return ''; }
		var tpl = ( cfg().i18n && cfg().i18n.freeCancellation ) || 'Free cancellation until %s';
		return tpl.replace( '%s', fmtDate( d ) );
	}

	function reasonMessage( reason ) {
		var t = cfg().i18n || {};
		if ( 'unavailable' === reason ) { return t.unavailable; }
		if ( 'contact' === reason ) { return t.contact; }
		if ( 'quote:min_nights' === reason ) { return t.minNights; }
		if ( reason && reason.indexOf( 'quote:' ) === 0 ) { return t.quoteError; }
		if ( 'dates' === reason ) { return t.quoteError; }
		return t.genericError;
	}

	function post( path, body ) {
		return fetch( cfg().rest + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( body )
		} ).then( function ( r ) { return r.json(); } );
	}

	function initBooking( form ) {
		var quoteBox = form.querySelector( '[data-equarent-quote]' );
		var details = form.querySelector( '[data-equarent-details]' );
		var status = form.querySelector( '[data-equarent-status]' );
		var submit = form.querySelector( 'button[type="submit"]' );
		var t = cfg().i18n || {};

		function val( name ) {
			var el = form.querySelector( '[name="' + name + '"]' );
			return el ? el.value : '';
		}

		function renderQuote( q ) {
			var html = '';
			for ( var i = 0; i < q.lines.length; i++ ) {
				html += '<div class="equarent-book__line"><span>' + ( q.lines[ i ].label || '' ) + '</span><span>' + money( q.lines[ i ].amount, q.currency ) + '</span></div>';
			}
			html += '<div class="equarent-book__line equarent-book__line--total"><span>' + ( t.total || 'Total' ) + '</span><span>' + money( q.total, q.currency ) + '</span></div>';
			var cancelLine = freeCancellationLine( val( 'checkin' ) );
			if ( cancelLine ) {
				html += '<p class="equarent-book__cancel">' + cancelLine + '</p>';
			}
			quoteBox.innerHTML = html;
			quoteBox.hidden = false;
		}

		var busy = false;

		// Changing the dates after a quote (typing, or picking a new range in the calendar — which fires
		// 'change' on the inputs) sends the form back to the availability step, so the visitor re-checks
		// the new dates instead of booking against a stale quote.
		function resetToQuote() {
			if ( 'book' !== ( form.getAttribute( 'data-stage' ) || 'quote' ) ) {
				return;
			}
			form.setAttribute( 'data-stage', 'quote' );
			if ( details ) { details.hidden = true; }
			if ( quoteBox ) { quoteBox.hidden = true; }
			if ( status ) { status.textContent = ''; }
			if ( submit ) { submit.textContent = t.checkAvailability || 'Check availability'; }
		}
		[ 'checkin', 'checkout', 'guests' ].forEach( function ( name ) {
			var el = form.querySelector( '[name="' + name + '"]' );
			if ( el ) { el.addEventListener( 'change', resetToQuote ); }
		} );

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( busy ) {
				return;
			}
			status.textContent = '';
			var stage = form.getAttribute( 'data-stage' ) || 'quote';
			busy = true;
			if ( submit ) { submit.disabled = true; }
			function done() { busy = false; if ( submit ) { submit.disabled = false; } }

			if ( 'quote' === stage ) {
				post( 'quote', { checkin: val( 'checkin' ), checkout: val( 'checkout' ), guests: val( 'guests' ) } )
					.then( function ( q ) {
						done();
						if ( ! q || ! q.valid ) {
							status.textContent = ( q && 'min_nights' === q.reason ) ? t.minNights : t.quoteError;
							return;
						}
						renderQuote( q );
						details.hidden = false;
						form.setAttribute( 'data-stage', 'book' );
						// "Book and pay" when online full payment is active; plain "Book" for a no-payment request.
						if ( submit ) { submit.textContent = cfg().pay ? ( t.bookAndPay || 'Book and pay' ) : ( t.book || 'Book' ); }
					} )
					.catch( function () { done(); status.textContent = t.genericError; } );
				return;
			}

			var consentEl = form.querySelector( '[name="consent"]' );
			var termsEl = form.querySelector( '[name="terms_consent"]' );
			// Both consents are mandatory; enforced here (not via HTML `required`, which would break the
			// two-stage submit from the hidden details block) and re-checked server-side.
			var requiredConsent = form.querySelector( '[data-equarent-consent]' );
			if ( requiredConsent && ! requiredConsent.checked ) {
				done();
				status.textContent = t.consent || t.genericError;
				return;
			}
			if ( termsEl && ! termsEl.checked ) {
				done();
				status.textContent = t.terms || t.consent || t.genericError;
				return;
			}
			post( 'book', {
				checkin: val( 'checkin' ), checkout: val( 'checkout' ), guests: val( 'guests' ),
				name: val( 'name' ), email: val( 'email' ), phone: val( 'phone' ), message: val( 'message' ),
				consent: ( consentEl && consentEl.checked ) ? 1 : 0,
				terms_consent: ( termsEl && termsEl.checked ) ? 1 : 0
			} ).then( function ( res ) {
				done();
				if ( ! res || ! res.ok ) {
					status.textContent = reasonMessage( res ? res.reason : '' );
					if ( res && 'unavailable' === res.reason ) {
						// Dates were taken meanwhile: send the visitor back to re-quote.
						form.setAttribute( 'data-stage', 'quote' );
						details.hidden = true;
						quoteBox.hidden = true;
						if ( submit ) { submit.textContent = t.checkAvailability || 'Check availability'; }
					}
					return;
				}
				if ( res.pay_url ) {
					window.location.href = res.pay_url;
					return;
				}
				form.innerHTML = '<p class="equarent-book__done">' + ( t.booked || 'Booking reference:' ) + ' <strong>' + ( res.reference || '' ) + '</strong><br>' + ( t.pending || '' ) + '</p>';
			} ).catch( function () { done(); status.textContent = t.genericError; } );
		} );
	}

	function initGalleries() {
		var gals = document.querySelectorAll( '[data-equarent-gallery-mode]' );
		for ( var i = 0; i < gals.length; i++ ) {
			var mode = gals[ i ].getAttribute( 'data-equarent-gallery-mode' );
			if ( 'carousel' !== mode && 'fade' !== mode ) {
				continue;
			}
			( function ( gal, mode ) {
				var track = gal.querySelector( '.equarent-gallery__track' );
				var items = gal.querySelectorAll( '.equarent-gallery__item' );
				if ( items.length < 2 ) {
					return;
				}
				var idx = 0;
				function show( n ) {
					idx = ( n + items.length ) % items.length;
					if ( 'carousel' === mode ) {
						track.style.transform = 'translateX(-' + ( idx * 100 ) + '%)';
					} else {
						for ( var k = 0; k < items.length; k++ ) {
							items[ k ].classList.toggle( 'is-active', k === idx );
						}
					}
				}
				if ( 'fade' === mode ) {
					items[ 0 ].classList.add( 'is-active' );
				}
				var prev = gal.querySelector( '.equarent-gallery__prev' );
				var next = gal.querySelector( '.equarent-gallery__next' );
				if ( prev ) { prev.addEventListener( 'click', function () { show( idx - 1 ); } ); }
				if ( next ) { next.addEventListener( 'click', function () { show( idx + 1 ); } ); }
				var timer = setInterval( function () { show( idx + 1 ); }, 5000 );
				gal.addEventListener( 'mouseenter', function () { clearInterval( timer ); } );
			} )( gals[ i ], mode );
		}
	}

	function slider( root, trackSel, itemSel, prevSel, nextSel, fade ) {
		var track = root.querySelector( trackSel );
		var items = root.querySelectorAll( itemSel );
		if ( ! track || items.length < 2 ) {
			return;
		}
		var idx = 0;
		function show( n ) {
			idx = ( n + items.length ) % items.length;
			if ( fade ) {
				for ( var k = 0; k < items.length; k++ ) {
					items[ k ].classList.toggle( 'is-active', k === idx );
				}
			} else {
				track.style.transform = 'translateX(-' + ( idx * 100 ) + '%)';
			}
		}
		if ( fade ) { items[ 0 ].classList.add( 'is-active' ); }
		var p = root.querySelector( prevSel );
		var n = root.querySelector( nextSel );
		if ( p ) { p.addEventListener( 'click', function () { show( idx - 1 ); } ); }
		if ( n ) { n.addEventListener( 'click', function () { show( idx + 1 ); } ); }
		var timer = setInterval( function () { show( idx + 1 ); }, 6000 );
		root.addEventListener( 'mouseenter', function () { clearInterval( timer ); } );
	}

	function initReviewBand() {
		var bands = document.querySelectorAll( '[data-equarent-reviews-band]' );
		for ( var i = 0; i < bands.length; i++ ) {
			( function ( band ) {
				var track = band.querySelector( '.equarent-reviews__track' );
				if ( ! track ) { return; }
				// Only loop when the row actually overflows (otherwise it stays still).
				if ( track.scrollWidth > band.clientWidth + 4 ) {
					track.innerHTML = track.innerHTML + track.innerHTML; // duplicate for a seamless loop.
					band.classList.add( 'is-scrolling' );
				}
			} )( bands[ i ] );
		}
	}

	function initReviews() {
		initReviewBand();
		var forms = document.querySelectorAll( '[data-equarent-review="1"]' );
		var t = cfg().i18n || {};
		for ( var j = 0; j < forms.length; j++ ) {
			( function ( form ) {
				var status = form.querySelector( '.equarent-review-form__status' );
				form.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					function v( n ) { var el = form.querySelector( '[name="' + n + '"]' ); return el ? el.value : ''; }
					var ratingEl = form.querySelector( '[name="rating"]:checked' );
					var consentEl = form.querySelector( '[name="consent"]' );
					var showEl = form.querySelector( '[name="show_name"]' );
					if ( consentEl && ! consentEl.checked ) { status.textContent = t.reviewConsent || t.reviewError || ''; return; }
					post( 'review', {
						name: v( 'name' ),
						rating: ratingEl ? ratingEl.value : '',
						title: v( 'title' ),
						body: v( 'body' ),
						website: v( 'website' ),
						ref: v( 'ref' ),
						consent: consentEl && consentEl.checked ? '1' : '',
						show_name: ! showEl || showEl.checked ? '1' : '0'
					} )
						.then( function ( r ) {
							if ( r && r.ok ) {
								form.innerHTML = '<p class="equarent-review-form__done">' + ( t.reviewThanks || 'Thank you!' ) + '</p>';
							} else {
								status.textContent = t.reviewError || '';
							}
						} ).catch( function () { status.textContent = t.genericError || ''; } );
				} );
			} )( forms[ j ] );
		}
	}

	function initLightbox() {
		var triggers = document.querySelectorAll( '[data-equarent-lightbox]' );
		if ( ! triggers.length ) {
			return;
		}
		var box = document.createElement( 'div' );
		box.className = 'equarent-lightbox';
		box.hidden = true;
		box.innerHTML = '<button type="button" class="equarent-lightbox__close">×</button>'
			+ '<button type="button" class="equarent-lightbox__nav equarent-lightbox__prev"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>'
			+ '<img class="equarent-lightbox__img" alt="" />'
			+ '<button type="button" class="equarent-lightbox__nav equarent-lightbox__next"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg></button>';
		document.body.appendChild( box );
		// Localized accessible names (setAttribute escapes the value); English fallback if i18n is absent.
		var lbI18n = ( cfg() && cfg().i18n ) || {};
		box.querySelector( '.equarent-lightbox__close' ).setAttribute( 'aria-label', lbI18n.close || 'Close' );
		box.querySelector( '.equarent-lightbox__prev' ).setAttribute( 'aria-label', lbI18n.previous || 'Previous' );
		box.querySelector( '.equarent-lightbox__next' ).setAttribute( 'aria-label', lbI18n.next || 'Next' );
		var img = box.querySelector( '.equarent-lightbox__img' );
		var list = [];
		var pos = 0;
		function render() { img.src = list[ pos ] || ''; }
		function open( urls, i ) { list = urls; pos = i; box.hidden = false; render(); }
		function close() { box.hidden = true; img.src = ''; }
		function go( d ) { if ( ! list.length ) { return; } pos = ( pos + d + list.length ) % list.length; render(); }
		box.querySelector( '.equarent-lightbox__close' ).addEventListener( 'click', close );
		box.querySelector( '.equarent-lightbox__prev' ).addEventListener( 'click', function () { go( -1 ); } );
		box.querySelector( '.equarent-lightbox__next' ).addEventListener( 'click', function () { go( 1 ); } );
		box.addEventListener( 'click', function ( e ) { if ( e.target === box ) { close(); } } );
		document.addEventListener( 'keydown', function ( e ) {
			if ( box.hidden ) { return; }
			if ( 'Escape' === e.key ) { close(); } else if ( 'ArrowLeft' === e.key ) { go( -1 ); } else if ( 'ArrowRight' === e.key ) { go( 1 ); }
		} );
		for ( var i = 0; i < triggers.length; i++ ) {
			( function ( t ) {
				t.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					var gal = t.closest ? t.closest( '[data-equarent-gallery]' ) : null;
					var nodes = gal ? gal.querySelectorAll( '[data-equarent-lightbox]' ) : [ t ];
					var urls = [];
					var idx = 0;
					for ( var k = 0; k < nodes.length; k++ ) {
						urls.push( nodes[ k ].getAttribute( 'data-equarent-lightbox' ) );
						if ( nodes[ k ] === t ) { idx = k; }
					}
					open( urls, idx );
				} );
			} )( triggers[ i ] );
		}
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
		initGalleries();
		initReviews();
		initLightbox();
		var maps = document.querySelectorAll( '[data-equarent-map="1"]' );
		for ( var i = 0; i < maps.length; i++ ) {
			( function ( box ) {
				var btn = box.querySelector( '.equarent-map__load' );
				if ( btn ) {
					btn.addEventListener( 'click', function () {
						loadMap( box );
					} );
				}
			} )( maps[ i ] );
		}
		var books = document.querySelectorAll( '[data-equarent-book="1"]' );
		for ( var j = 0; j < books.length; j++ ) {
			initBooking( books[ j ] );
		}
	} );
} )();
