/**
 * EquaSuite Content Client — vanilla, local script only (no external JS).
 *
 * Per-widget context (product/slot/locale/optin/fallback) lives on each
 * container's data-equasuite-cc-* attributes, so several host plugins can mount on the
 * same page without a shared global leaking between them. The site-global config
 * (window.EQUASUITE_CC) only carries the same-origin proxy URL, nonce and timeouts.
 *
 * Remote HTML is injected via innerHTML and NEVER evaluated as code (innerHTML
 * does not execute <script>); it decorates, it does not command.
 */
( function () {
	'use strict';
	var CFG = window.EQUASUITE_CC || {};

	function fetchConsume( kind, product, slot, locale, timeoutMs ) {
		// CFG.rest may already carry a query string on plain-permalink sites
		// (e.g. ?rest_route=/equasuite-cc/v1/consume); join with '&' in that case.
		var qs = 'kind=' + encodeURIComponent( kind )
			+ '&product_id=' + encodeURIComponent( product )
			+ '&slot=' + encodeURIComponent( slot )
			+ '&locale=' + encodeURIComponent( locale );
		var url = CFG.rest + ( CFG.rest.indexOf( '?' ) >= 0 ? '&' : '?' ) + qs;
		var ctrl = ( 'AbortController' in window ) ? new AbortController() : null;
		var timer = ctrl ? window.setTimeout( function () { ctrl.abort(); }, timeoutMs ) : null;
		return window.fetch( url, {
			headers: { 'X-WP-Nonce': CFG.nonce, 'Accept': 'application/json' },
			credentials: 'same-origin',
			signal: ctrl ? ctrl.signal : undefined
		} ).then( function ( r ) {
			if ( timer ) { window.clearTimeout( timer ); }
			return r.ok ? r.json() : null;
		} ).catch( function () {
			if ( timer ) { window.clearTimeout( timer ); }
			return null;
		} );
	}

	function attr( el, name ) { return el.getAttribute( name ) || ''; }

	function refreshBanner( el ) {
		var product = attr( el, 'data-equasuite-cc-product' );
		var slot = attr( el, 'data-equasuite-cc-slot' );
		var locale = attr( el, 'data-equasuite-cc-locale' );
		fetchConsume( 'banner', product, slot, locale, CFG.bannerMs || 2500 ).then( function ( data ) {
			if ( ! data ) { return; } // failure/timeout → keep current state
			var showing = el.classList.contains( 'is-shown' );
			if ( 'content' === data.status && data.html ) {
				if ( showing ) {
					var inner = el.querySelector( '.equasuite-cc-banner__inner' );
					if ( inner ) {
						inner.classList.add( 'is-fading' );
						window.setTimeout( function () {
							inner.innerHTML = data.html;
							inner.classList.remove( 'is-fading' );
						}, 220 );
						return;
					}
				}
				el.innerHTML = '<div class="equasuite-cc-banner__inner">' + data.html + '</div>';
				el.classList.add( 'is-shown' );
			} else if ( 'empty' === data.status && showing ) {
				el.classList.remove( 'is-shown' );
				window.setTimeout( function () { el.innerHTML = ''; }, 220 );
			}
		} );
	}

	function loadShowcase( el ) {
		var product = attr( el, 'data-equasuite-cc-product' );
		var slot = attr( el, 'data-equasuite-cc-slot' );
		var locale = attr( el, 'data-equasuite-cc-locale' );
		var body = el.querySelector( '.equasuite-cc-showcase__body' );
		function fallback() {
			el.classList.remove( 'is-loading' );
			if ( body ) {
				body.innerHTML = '<p class="equasuite-cc-showcase__fallback">' + escapeText( attr( el, 'data-equasuite-cc-fallback' ) ) + '</p>';
			}
		}
		if ( '1' !== attr( el, 'data-equasuite-cc-optin' ) ) { fallback(); return; }
		fetchConsume( 'showcase', product, slot, locale, CFG.pageMs || 10000 ).then( function ( data ) {
			el.classList.remove( 'is-loading' ); // the clock always cedes
			if ( data && 'content' === data.status && data.html ) {
				if ( body ) { body.innerHTML = data.html; }
			} else {
				fallback();
			}
		} );
	}

	function escapeText( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s;
		return d.innerHTML;
	}

	function init() {
		var banners = document.querySelectorAll( '.equasuite-cc-banner[data-equasuite-cc-kind="banner"]' );
		for ( var i = 0; i < banners.length; i++ ) {
			if ( '1' === attr( banners[ i ], 'data-equasuite-cc-optin' ) ) { refreshBanner( banners[ i ] ); }
		}
		var pages = document.querySelectorAll( '.equasuite-cc-showcase[data-equasuite-cc-kind="showcase"]' );
		for ( var j = 0; j < pages.length; j++ ) { loadShowcase( pages[ j ] ); }
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
