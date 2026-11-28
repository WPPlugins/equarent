/**
 * EquaRent admin — progressive enhancement.
 * Tabs for the "My property" screen. Without JS, every panel stays visible (the
 * form degrades to a single scrollable page), so nothing is ever unreachable.
 */
( function () {
	'use strict';

	function initTabs( form ) {
		var tabs = form.querySelectorAll( '[data-equarent-tab]' );
		var panels = form.querySelectorAll( '[data-equarent-panel]' );
		if ( ! tabs.length || ! panels.length ) {
			return;
		}

		function activate( id ) {
			var i;
			for ( i = 0; i < tabs.length; i++ ) {
				var onTab = tabs[ i ].getAttribute( 'data-equarent-tab' ) === id;
				tabs[ i ].classList.toggle( 'is-active', onTab );
				tabs[ i ].setAttribute( 'aria-selected', onTab ? 'true' : 'false' );
			}
			for ( i = 0; i < panels.length; i++ ) {
				panels[ i ].hidden = panels[ i ].getAttribute( 'data-equarent-panel' ) !== id;
			}
		}

		for ( var i = 0; i < tabs.length; i++ ) {
			( function ( tab ) {
				tab.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					activate( tab.getAttribute( 'data-equarent-tab' ) );
				} );
			} )( tabs[ i ] );
		}

		activate( tabs[ 0 ].getAttribute( 'data-equarent-tab' ) );
	}

	function initCopy() {
		var btn = document.querySelector( '[data-equarent-copy]' );
		var src = document.querySelector( '[data-equarent-copy-text]' );
		if ( ! btn || ! src ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			var text = src.getAttribute( 'data-equarent-copy-text' ) || src.textContent;
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text );
			} else {
				var ta = document.createElement( 'textarea' );
				ta.value = text;
				document.body.appendChild( ta );
				ta.select();
				try { document.execCommand( 'copy' ); } catch ( e ) {}
				document.body.removeChild( ta );
			}
			var label = btn.textContent;
			btn.textContent = '✓';
			setTimeout( function () { btn.textContent = label; }, 1500 );
		} );
	}

	/** Controls marked [data-equarent-autosubmit] submit their form on change. */
	function initAutosubmit() {
		var nodes = document.querySelectorAll( '[data-equarent-autosubmit]' );
		for ( var i = 0; i < nodes.length; i++ ) {
			nodes[ i ].addEventListener( 'change', function () {
				if ( this.form ) {
					this.form.submit();
				}
			} );
		}
	}

	/** Email template preview: fetch the rendered HTML and show it in a modal. */
	function initEmailPreview() {
		var modal = document.querySelector( '[data-equarent-modal]' );
		if ( ! modal ) {
			return;
		}
		var body = modal.querySelector( '[data-equarent-modal-body]' );
		var subj = modal.querySelector( '[data-equarent-modal-subject]' );

		function open() { modal.hidden = false; }
		function close() { modal.hidden = true; if ( body ) { body.innerHTML = ''; } }

		var closers = modal.querySelectorAll( '[data-equarent-modal-close]' );
		for ( var i = 0; i < closers.length; i++ ) {
			closers[ i ].addEventListener( 'click', close );
		}
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! modal.hidden ) { close(); }
		} );

		var buttons = document.querySelectorAll( '[data-equarent-preview-email]' );
		for ( var j = 0; j < buttons.length; j++ ) {
			buttons[ j ].addEventListener( 'click', function () {
				var btn = this;
				var naMsg = ( window.equarentAdmin && window.equarentAdmin.i18n && window.equarentAdmin.i18n.previewUnavailable ) || 'Preview unavailable.';
				var fd = new FormData();
				fd.append( 'action', 'equarent_preview_email' );
				fd.append( 'key', btn.getAttribute( 'data-key' ) );
				fd.append( 'lang', btn.getAttribute( 'data-lang' ) );
				fd.append( '_ajax_nonce', btn.getAttribute( 'data-nonce' ) );
				if ( subj ) { subj.textContent = '…'; }
				if ( body ) { body.innerHTML = ''; }
				open();
				fetch( btn.getAttribute( 'data-ajax' ), { method: 'POST', credentials: 'same-origin', body: fd } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						if ( res && res.success && res.data ) {
							if ( subj ) { subj.textContent = res.data.subject || ''; }
							if ( body ) { body.innerHTML = res.data.html || ''; }
						} else if ( body ) {
							body.textContent = naMsg;
						}
					} )
					.catch( function () { if ( body ) { body.textContent = naMsg; } } );
			} );
		}
	}

	/** Per-language content groups: language pills switch panels + live completion dot. */
	function initContentPills() {
		var groups = document.querySelectorAll( '[data-equarent-i18n-group]' );
		for ( var g = 0; g < groups.length; g++ ) {
			( function ( group ) {
				var pills = group.querySelector( '[data-equarent-langpills]' );
				if ( ! pills ) {
					return;
				}
				var tabs = pills.querySelectorAll( '.equarent-lang-tab' );
				var panels = group.querySelectorAll( '.equarent-lang-panel' );

				function show( lang ) {
					for ( var i = 0; i < panels.length; i++ ) {
						panels[ i ].hidden = panels[ i ].getAttribute( 'data-lang' ) !== lang;
					}
					for ( var j = 0; j < tabs.length; j++ ) {
						tabs[ j ].classList.toggle( 'is-active', tabs[ j ].getAttribute( 'data-lang' ) === lang );
					}
				}
				function recompute( lang ) {
					var panel = group.querySelector( '.equarent-lang-panel[data-lang="' + lang + '"]' );
					if ( ! panel ) { return; }
					var fields = panel.querySelectorAll( 'input[type="text"], textarea' );
					var complete = fields.length > 0;
					for ( var i = 0; i < fields.length; i++ ) {
						if ( ! fields[ i ].value.trim() ) { complete = false; break; }
					}
					var tab = pills.querySelector( '.equarent-lang-tab[data-lang="' + lang + '"]' );
					var dot = tab ? tab.querySelector( '[data-equarent-dot]' ) : null;
					if ( dot ) { dot.classList.toggle( 'is-default', ! complete ); }
				}

				for ( var t = 0; t < tabs.length; t++ ) {
					( function ( tab ) {
						tab.addEventListener( 'click', function () { show( tab.getAttribute( 'data-lang' ) ); } );
					} )( tabs[ t ] );
				}
				for ( var p = 0; p < panels.length; p++ ) {
					( function ( panel ) {
						panel.addEventListener( 'input', function () { recompute( panel.getAttribute( 'data-lang' ) ); } );
					} )( panels[ p ] );
				}
			} )( groups[ g ] );
		}
	}

	/** Forms carrying data-equarent-confirm ask the operator to confirm before they submit. */
	function initConfirmForms() {
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target;
			if ( ! form || ! form.getAttribute ) {
				return;
			}
			var msg = form.getAttribute( 'data-equarent-confirm' );
			if ( msg && ! window.confirm( msg ) ) {
				e.preventDefault();
			}
		} );
	}

	/** Read-only inputs carrying data-equarent-select-on-focus select all their text when focused. */
	function initSelectOnFocus() {
		document.addEventListener( 'focus', function ( e ) {
			var el = e.target;
			if ( el && el.hasAttribute && el.hasAttribute( 'data-equarent-select-on-focus' ) && el.select ) {
				el.select();
			}
		}, true );
	}

	/** Reviews: the eye button reveals/hides the full review row. */
	function initReviewPeek() {
		var btns = document.querySelectorAll( '[data-equarent-peek]' );
		for ( var i = 0; i < btns.length; i++ ) {
			btns[ i ].addEventListener( 'click', function () {
				var row = this.closest( 'tr' );
				var peek = row ? row.nextElementSibling : null;
				if ( peek && peek.classList.contains( 'equarent-rev-peek' ) ) {
					peek.hidden = ! peek.hidden;
				}
			} );
		}
	}

	/**
	 * Per-user permanent dismissal of the admin banners (content bar + welcome bar). One delegated
	 * listener: on a click of a "Hide" control it POSTs the dismissal (action + nonce) to admin-ajax
	 * and hides the bar. Replaces the inline scripts that used to be printed next to each banner.
	 */
	function initBannerDismiss() {
		document.addEventListener( 'click', function ( e ) {
			var t = e.target;
			if ( ! t || ! t.closest ) {
				return;
			}
			var bars = [
				{ btn: '.equarent-contentbar__hide[data-equarent-cbdismiss]', attr: 'data-equarent-cbdismiss', box: '.equarent-contentbar', action: 'equarent_dismiss_content_banner' },
				{ btn: '.equarent-welcomebar__hide[data-equarent-dismiss]', attr: 'data-equarent-dismiss', box: '.equarent-welcomebar', action: 'equarent_dismiss_incite' }
			];
			for ( var i = 0; i < bars.length; i++ ) {
				var b = t.closest( bars[ i ].btn );
				if ( ! b ) {
					continue;
				}
				e.preventDefault();
				var box = b.closest( bars[ i ].box );
				var f = new FormData();
				f.append( 'action', bars[ i ].action );
				f.append( '_ajax_nonce', b.getAttribute( 'data-nonce' ) );
				fetch( b.getAttribute( bars[ i ].attr ), { method: 'POST', credentials: 'same-origin', body: f } );
				if ( box ) {
					box.style.display = 'none';
				}
				return;
			}
		} );
	}

	/** Pricing: reveal the "days before check-in" field only while free cancellation is switched on. */
	function initCancellationToggle() {
		var toggle = document.querySelector( '[data-equarent-cancel-toggle]' );
		var days = document.querySelector( '[data-equarent-cancel-days]' );
		if ( ! toggle || ! days ) {
			return;
		}
		function sync() { days.hidden = ! toggle.checked; }
		toggle.addEventListener( 'change', sync );
		sync();
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var form = document.querySelector( '.equarent-form' );
		if ( form ) {
			initTabs( form );
		}
		initReviewPeek();
		initCopy();
		initAutosubmit();
		initEmailPreview();
		initContentPills();
		initConfirmForms();
		initSelectOnFocus();
		initBannerDismiss();
		initCancellationToggle();
	} );
} )();
