/**
 * EquaRent admin — WordPress media library pickers (logo + photo gallery).
 * Each picker initialises independently so the gallery works on the property page even though
 * that page has no logo picker (and vice-versa).
 */
( function () {
	'use strict';

	function hasMedia() {
		return window.wp && window.wp.media;
	}

	// Translatable admin strings (localized on the equarent-admin script); English fallback if absent.
	function mI18n() {
		return ( window.equarentAdmin && window.equarentAdmin.i18n ) || {};
	}

	function initLogo() {
		var select = document.querySelector( '[data-equarent-logo-select]' );
		var field = document.querySelector( '[data-equarent-logo-id]' );
		var preview = document.querySelector( '[data-equarent-logo-preview]' );
		if ( ! select || ! field || ! preview || ! hasMedia() ) {
			return;
		}
		var remove = document.querySelector( '[data-equarent-logo-remove]' );
		var frame;

		select.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = window.wp.media( { title: mI18n().logo || 'Logo', button: { text: mI18n().useImage || 'Use this image' }, multiple: false } );
				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON();
					field.value = att.id;
					var url = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;
					preview.innerHTML = '<img src="' + url + '" alt="" style="max-height:80px;width:auto;" />';
					if ( remove ) { remove.hidden = false; }
				} );
			}
			frame.open();
		} );

		if ( remove ) {
			remove.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				field.value = '0';
				preview.innerHTML = '';
				remove.hidden = true;
			} );
		}
	}

	function initGallery() {
		var box = document.querySelector( '[data-equarent-gallery]' );
		if ( ! box || ! hasMedia() ) {
			return;
		}
		var thumbs = box.querySelector( '[data-equarent-gallery-thumbs]' );
		var input = box.querySelector( '[data-equarent-gallery-input]' );
		var add = box.querySelector( '[data-equarent-gallery-add]' );
		if ( ! thumbs || ! input || ! add ) {
			return;
		}
		var frame;

		function sync() {
			var ids = [];
			var nodes = thumbs.querySelectorAll( '.equarent-gthumb' );
			for ( var i = 0; i < nodes.length; i++ ) {
				ids.push( nodes[ i ].getAttribute( 'data-id' ) );
			}
			input.value = ids.join( ',' );
		}

		thumbs.addEventListener( 'click', function ( e ) {
			if ( e.target && e.target.hasAttribute( 'data-equarent-gallery-remove' ) ) {
				e.preventDefault();
				var item = e.target.closest( '.equarent-gthumb' );
				if ( item ) {
					item.parentNode.removeChild( item );
					sync();
				}
			}
		} );

		add.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			if ( ! frame ) {
				frame = window.wp.media( { title: mI18n().photos || 'Photos', button: { text: mI18n().addToGallery || 'Add to gallery' }, multiple: true } );
				frame.on( 'select', function () {
					frame.state().get( 'selection' ).each( function ( att ) {
						var a = att.toJSON();
						if ( thumbs.querySelector( '.equarent-gthumb[data-id="' + a.id + '"]' ) ) {
							return;
						}
						var url = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
						var span = document.createElement( 'span' );
						span.className = 'equarent-gthumb';
						span.setAttribute( 'data-id', a.id );
						span.innerHTML = '<img src="' + url + '" alt="" /><button type="button" class="equarent-gthumb__x" data-equarent-gallery-remove>&times;</button>';
						span.querySelector( '.equarent-gthumb__x' ).setAttribute( 'aria-label', mI18n().remove || 'Remove' );
						thumbs.appendChild( span );
					} );
					sync();
				} );
			}
			frame.open();
		} );
	}

	/**
	 * Generic single-image picker, usable on any screen and in multiple instances.
	 * Markup: a wrapper [data-equarent-image] containing
	 *   [data-equarent-image-id] (hidden input), [data-equarent-image-preview],
	 *   [data-equarent-image-select] (button), [data-equarent-image-remove] (button).
	 */
	function initImagePickers() {
		if ( ! hasMedia() ) {
			return;
		}
		var boxes = document.querySelectorAll( '[data-equarent-image]' );
		for ( var i = 0; i < boxes.length; i++ ) {
			( function ( box ) {
				var field = box.querySelector( '[data-equarent-image-id]' );
				var preview = box.querySelector( '[data-equarent-image-preview]' );
				var select = box.querySelector( '[data-equarent-image-select]' );
				var remove = box.querySelector( '[data-equarent-image-remove]' );
				if ( ! field || ! select ) {
					return;
				}
				var frame;
				select.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					if ( ! frame ) {
						frame = window.wp.media( { title: select.getAttribute( 'data-title' ) || mI18n().image || 'Image', button: { text: mI18n().useImage || 'Use this image' }, multiple: false } );
						frame.on( 'select', function () {
							var att = frame.state().get( 'selection' ).first().toJSON();
							field.value = att.id;
							if ( preview ) {
								var url = ( att.sizes && att.sizes.medium ) ? att.sizes.medium.url : att.url;
								preview.innerHTML = '<img src="' + url + '" alt="" style="max-height:120px;width:auto;border-radius:8px;" />';
							}
							if ( remove ) { remove.hidden = false; }
						} );
					}
					frame.open();
				} );
				if ( remove ) {
					remove.addEventListener( 'click', function ( e ) {
						e.preventDefault();
						field.value = '0';
						if ( preview ) { preview.innerHTML = ''; }
						remove.hidden = true;
					} );
				}
			} )( boxes[ i ] );
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initLogo();
		initGallery();
		initImagePickers();
	} );
} )();
