/**
 * EquaRent admin — footer builder.
 * Add/remove columns and items (text / image / legal / language-switcher), with
 * type-conditional fields and a WordPress media picker for image items. Field
 * names are nested arrays (fcol[ci][items][ii][...]); indices only need to be
 * unique, so new ones use a running counter.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var root = document.querySelector( '[data-equarent-footer]' );
		if ( ! root ) {
			return;
		}
		var colTpl = document.getElementById( 'equarent-footer-col-tpl' );
		var itemTpl = document.getElementById( 'equarent-footer-item-tpl' );
		var addColBtn = document.querySelector( '[data-faddcol]' );
		var seq = 1000;

		var FIELDS = {
			text: [ 'label', 'url', 'target' ],
			image: [ 'image', 'url', 'target' ],
			legal: [ 'legal', 'label', 'target' ],
			switcher: [],
			html: [ 'html' ],
		};

		function applyType( item ) {
			var sel = item.querySelector( '[data-ftype]' );
			if ( ! sel ) {
				return;
			}
			var show = FIELDS[ sel.value ] || [];
			var fields = item.querySelectorAll( '[data-ffield]' );
			for ( var i = 0; i < fields.length; i++ ) {
				var key = fields[ i ].getAttribute( 'data-ffield' );
				fields[ i ].style.display = show.indexOf( key ) >= 0 ? '' : 'none';
			}
		}

		function initItem( item ) {
			var sel = item.querySelector( '[data-ftype]' );
			if ( sel ) {
				sel.addEventListener( 'change', function () { applyType( item ); } );
			}
			applyType( item );
			var rm = item.querySelector( '[data-fitem-remove]' );
			if ( rm ) {
				rm.addEventListener( 'click', function () { item.parentNode.removeChild( item ); } );
			}
		}

		function addItem( col ) {
			var ci = col.getAttribute( 'data-ci' );
			var ii = seq++;
			var html = itemTpl.innerHTML.replace( /__CI__/g, ci ).replace( /__II__/g, String( ii ) );
			var wrap = document.createElement( 'div' );
			wrap.innerHTML = html.trim();
			var el = wrap.firstElementChild;
			col.querySelector( '[data-fitems]' ).appendChild( el );
			initItem( el );
		}

		/**
		 * HTML5 drag-reorder of direct children matching itemSel (dragged via handleSel),
		 * within one container. axis 'y' (stacked items) or 'x' (columns). Reorder-only
		 * (within the same container), so the submitted array order follows the DOM.
		 */
		function sortable( container, handleSel, itemSel, axis ) {
			var dragged = null;
			container.addEventListener( 'dragstart', function ( e ) {
				var h = e.target.closest ? e.target.closest( handleSel ) : null;
				if ( ! h ) { return; }
				dragged = h.closest( itemSel );
				if ( ! dragged ) { return; }
				e.dataTransfer.effectAllowed = 'move';
				try { e.dataTransfer.setData( 'text/plain', 'x' ); } catch ( _e ) {}
				setTimeout( function () { if ( dragged ) { dragged.classList.add( 'is-dragging' ); } }, 0 );
			} );
			container.addEventListener( 'dragend', function () {
				if ( dragged ) { dragged.classList.remove( 'is-dragging' ); dragged = null; }
			} );
			container.addEventListener( 'dragover', function ( e ) {
				if ( ! dragged || ! dragged.matches( itemSel ) || dragged.parentNode !== container ) { return; }
				e.preventDefault();
				var pos = 'x' === axis ? e.clientX : e.clientY;
				var sibs = [];
				var kids = container.children;
				for ( var i = 0; i < kids.length; i++ ) {
					if ( kids[ i ] !== dragged && kids[ i ].matches && kids[ i ].matches( itemSel ) ) { sibs.push( kids[ i ] ); }
				}
				var after = null;
				for ( var j = 0; j < sibs.length; j++ ) {
					var r = sibs[ j ].getBoundingClientRect();
					var mid = 'x' === axis ? r.left + r.width / 2 : r.top + r.height / 2;
					if ( pos < mid ) { after = sibs[ j ]; break; }
				}
				if ( after ) { container.insertBefore( dragged, after ); } else { container.appendChild( dragged ); }
			} );
		}

		function initCol( col ) {
			var add = col.querySelector( '[data-fadditem]' );
			if ( add ) {
				add.addEventListener( 'click', function () { addItem( col ); } );
			}
			var rm = col.querySelector( '[data-fcol-remove]' );
			if ( rm ) {
				rm.addEventListener( 'click', function () { col.parentNode.removeChild( col ); } );
			}
			var items = col.querySelectorAll( '[data-fitem]' );
			for ( var i = 0; i < items.length; i++ ) {
				initItem( items[ i ] );
			}
			var itemsBox = col.querySelector( '[data-fitems]' );
			if ( itemsBox ) {
				sortable( itemsBox, '[data-fdrag]', '[data-fitem]', 'y' );
			}
		}

		function addColumn() {
			var ci = seq++;
			var html = colTpl.innerHTML.replace( /__CI__/g, String( ci ) );
			var wrap = document.createElement( 'div' );
			wrap.innerHTML = html.trim();
			var el = wrap.firstElementChild;
			root.appendChild( el );
			initCol( el );
		}

		function pickImage( box ) {
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			var fI18n = ( window.equarentAdmin && window.equarentAdmin.i18n ) || {};
			var frame = window.wp.media( { title: fI18n.footerImage || 'Footer image', button: { text: fI18n.useImage || 'Use this image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var id = box.querySelector( '[data-equarent-image-id]' );
				var preview = box.querySelector( '[data-equarent-image-preview]' );
				var rm = box.querySelector( '[data-equarent-image-remove]' );
				if ( id ) { id.value = a.id; }
				if ( preview ) {
					var url = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
					preview.innerHTML = '<img src="' + url + '" alt="" style="max-height:40px;width:auto;border-radius:6px;" />';
				}
				if ( rm ) { rm.hidden = false; }
			} );
			frame.open();
		}

		// Image select/remove via delegation (works for dynamically added items).
		root.addEventListener( 'click', function ( e ) {
			var sel = e.target.closest ? e.target.closest( '[data-equarent-image-select]' ) : null;
			var rm = e.target.closest ? e.target.closest( '[data-equarent-image-remove]' ) : null;
			if ( sel ) {
				e.preventDefault();
				pickImage( sel.closest( '[data-equarent-image]' ) );
			} else if ( rm ) {
				e.preventDefault();
				var box = rm.closest( '[data-equarent-image]' );
				var id = box.querySelector( '[data-equarent-image-id]' );
				var preview = box.querySelector( '[data-equarent-image-preview]' );
				if ( id ) { id.value = '0'; }
				if ( preview ) { preview.innerHTML = ''; }
				rm.hidden = true;
			}
		} );

		if ( addColBtn ) {
			addColBtn.addEventListener( 'click', addColumn );
		}
		var cols = root.querySelectorAll( '[data-fcol]' );
		for ( var i = 0; i < cols.length; i++ ) {
			initCol( cols[ i ] );
		}
		// Columns reorder within the grid (horizontal).
		sortable( root, '[data-fcoldrag]', '[data-fcol]', 'x' );
	} );
} )();
