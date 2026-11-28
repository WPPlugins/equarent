/**
 * EquaRent — admin notice anchor.
 *
 * EquaRent admin pages open `<div class="wrap equarent-admin">` with a logo header
 * (`.equarent-admin__head`) but no <h1> and no `.wp-header-end`, so WordPress's core
 * notice relocation (wp-admin/js/common.js) hoists admin notices INTO the first card —
 * the KEK back-up reminder then lands between the first block's title and its content.
 * We cannot add the anchor to the views' markup directly for every tab, so this script
 * inserts an `<hr class="wp-header-end">` right after the logo header. WordPress then
 * relocates every EquaRent notice to just below the header and above the cards.
 *
 * Runs synchronously (footer-enqueued, so the wrap is parsed) and again on
 * DOMContentLoaded, so the anchor is in place before core relocates the notices.
 */
( function () {
	function ensureAnchor() {
		var wrap = document.querySelector( '.wrap.equarent-admin' );
		if ( ! wrap ) {
			return;
		}
		if ( wrap.querySelector( '.wp-header-end' ) ) {
			return; // a page already provides its own anchor.
		}
		var hr = document.createElement( 'hr' );
		hr.className = 'wp-header-end';
		var head = wrap.querySelector( '.equarent-admin__head' );
		if ( head && head.parentNode === wrap ) {
			head.insertAdjacentElement( 'afterend', hr ); // just below the logo header, above the cards.
		} else {
			wrap.insertBefore( hr, wrap.firstChild );
		}
	}
	ensureAnchor();
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', ensureAnchor );
	}
}() );
