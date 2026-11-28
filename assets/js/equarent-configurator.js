/**
 * EquaRent — site structure configurator (Preact + htm, vendored, no build step).
 * Build the site as pages, drag elements into each page, and arrange the menu.
 */
( function () {
	'use strict';

	if ( ! window.preact || ! window.preactHooks || ! window.htm || ! window.equarentConfig ) {
		return;
	}

	var h = window.preact.h;
	var render = window.preact.render;
	var useState = window.preactHooks.useState;
	var html = window.htm.bind( h );
	var cfg = window.equarentConfig;
	var t = cfg.i18n || {};
	var drag = null; // { kind:'new'|'move', type, p, s }

	// A section is either a plain type string, or { type, params } for layout primitives.
	function secType( entry ) { return ( entry && 'object' === typeof entry ) ? entry.type : entry; }
	function defaultParams( type ) {
		if ( 'spacer' === type ) { return { height: 48 }; }
		if ( 'separator' === type ) { return { style: 'solid', thickness: 1, width: 100, color: '' }; }
		return null;
	}
	function makeSection( type ) { var p = defaultParams( type ); return p ? { type: type, params: p } : type; }

	function labelFor( type ) {
		for ( var i = 0; i < cfg.types.length; i++ ) {
			if ( cfg.types[ i ].type === type ) {
				return cfg.types[ i ].label;
			}
		}
		return type;
	}

	function sluggify( s ) {
		return String( s || '' ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' );
	}

	function App() {
		var ps = useState( ( cfg.structure.pages || [] ).map( function ( p ) {
			return { title: p.title, slug: p.slug, sections: ( p.sections || [] ).slice() };
		} ) );
		var pages = ps[ 0 ];
		var setPages = ps[ 1 ];
		var ms = useState( ( cfg.structure.menu || [] ).slice() );
		var menu = ms[ 0 ];
		var setMenu = ms[ 1 ];
		var ss = useState( '' );
		var status = ss[ 0 ];
		var setStatus = ss[ 1 ];

		function commitPages( n ) { setPages( n.slice() ); }
		function clonePages() { return pages.map( function ( p ) { return { title: p.title, slug: p.slug, sections: p.sections.slice() }; } ); }

		function uniqueSlug( base ) {
			var slug = sluggify( base ) || 'page';
			var exists = {};
			pages.forEach( function ( p ) { exists[ p.slug ] = true; } );
			var s = slug;
			var k = 2;
			while ( exists[ s ] ) { s = slug + '-' + k; k++; }
			return s;
		}

		function addPage() {
			var n = clonePages();
			n.push( { title: t.newPage || 'New page', slug: uniqueSlug( 'new-page' ), sections: [] } );
			commitPages( n );
		}
		function removePage( i ) { var n = clonePages(); n.splice( i, 1 ); commitPages( n ); }
		function movePage( i, d ) { var j = i + d; if ( j < 0 || j >= pages.length ) { return; } var n = clonePages(); var tmp = n[ i ]; n[ i ] = n[ j ]; n[ j ] = tmp; commitPages( n ); }
		function setTitle( i, v ) { var n = clonePages(); n[ i ].title = v; commitPages( n ); }
		function removeSection( pi, si ) { var n = clonePages(); n[ pi ].sections.splice( si, 1 ); commitPages( n ); }

		function setSectionParam( pi, si, key, val ) {
			var n = clonePages();
			var s = n[ pi ].sections[ si ];
			if ( ! s || 'object' !== typeof s ) { return; }
			var params = {};
			for ( var k in s.params ) { if ( Object.prototype.hasOwnProperty.call( s.params, k ) ) { params[ k ] = s.params[ k ]; } }
			params[ key ] = val;
			n[ pi ].sections[ si ] = { type: s.type, params: params };
			commitPages( n );
		}

		function sectionControls( entry, pi, si ) {
			if ( ! entry || 'object' !== typeof entry ) { return ''; }
			var p = entry.params || {};
			if ( 'spacer' === entry.type ) {
				return html`<div class="equarent-sc__params">
					<label>${ t.spacerHeight } <input type="number" min="8" max="400" value=${ p.height } onInput=${ function ( e ) { setSectionParam( pi, si, 'height', parseInt( e.target.value, 10 ) || 0 ); } } /> px</label>
				</div>`;
			}
			if ( 'separator' === entry.type ) {
				return html`<div class="equarent-sc__params">
					<label>${ t.sepStyle } <select value=${ p.style } onChange=${ function ( e ) { setSectionParam( pi, si, 'style', e.target.value ); } }>
						<option value="solid">${ t.sepSolid }</option>
						<option value="dashed">${ t.sepDashed }</option>
						<option value="dotted">${ t.sepDotted }</option>
						<option value="double">${ t.sepDouble }</option>
					</select></label>
					<label>${ t.sepThickness } <input type="number" min="1" max="12" value=${ p.thickness } onInput=${ function ( e ) { setSectionParam( pi, si, 'thickness', parseInt( e.target.value, 10 ) || 1 ); } } /> px</label>
					<label>${ t.sepWidth } <input type="number" min="10" max="100" value=${ p.width } onInput=${ function ( e ) { setSectionParam( pi, si, 'width', parseInt( e.target.value, 10 ) || 100 ); } } /> %</label>
					<label>${ t.sepColor } <input type="color" value=${ p.color || '#dddddd' } onInput=${ function ( e ) { setSectionParam( pi, si, 'color', e.target.value ); } } /></label>
				</div>`;
			}
			return '';
		}

		function dropOnPage( pi, beforeSi ) {
			if ( ! drag ) { return; }
			var n = clonePages();
			var type;
			if ( 'new' === drag.kind ) {
				type = makeSection( drag.type );
			} else {
				type = n[ drag.p ].sections[ drag.s ];
				n[ drag.p ].sections.splice( drag.s, 1 );
				if ( drag.p === pi && null !== beforeSi && drag.s < beforeSi ) { beforeSi--; }
			}
			if ( null === beforeSi || beforeSi < 0 || beforeSi > n[ pi ].sections.length ) {
				n[ pi ].sections.push( type );
			} else {
				n[ pi ].sections.splice( beforeSi, 0, type );
			}
			drag = null;
			commitPages( n );
		}

		function commitMenu( n ) { setMenu( n.slice() ); }
		function addPageLink() { var f = pages[ 0 ]; commitMenu( menu.concat( [ { kind: 'page', label: f ? f.title : ( t.menuPage || 'Page' ), target: f ? f.slug : '' } ] ) ); }
		function addUrlLink() { commitMenu( menu.concat( [ { kind: 'url', label: t.menuLink || 'Link', target: 'https://' } ] ) ); }
		function removeMenu( i ) { var n = menu.slice(); n.splice( i, 1 ); commitMenu( n ); }
		function moveMenu( i, d ) { var j = i + d; if ( j < 0 || j >= menu.length ) { return; } var n = menu.slice(); var tmp = n[ i ]; n[ i ] = n[ j ]; n[ j ] = tmp; commitMenu( n ); }
		function setMenuField( i, k, v ) { var n = menu.slice(); var o = {}; o.kind = n[ i ].kind; o.label = n[ i ].label; o.target = n[ i ].target; o[ k ] = v; n[ i ] = o; commitMenu( n ); }

		function save() {
			setStatus( '…' );
			fetch( cfg.rest + 'structure', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
				body: JSON.stringify( { structure: { pages: pages, menu: menu } } )
			} ).then( function ( r ) { return r.json(); } )
				.then( function ( d ) { setStatus( d && d.ok ? t.saved : t.error ); } )
				.catch( function () { setStatus( t.error ); } );
		}

		return html`
			<div class="equarent-sc">
				<details class="equarent-sc__section" open=${ true }>
				<summary class="equarent-sc__section-sum">${ t.pages }</summary>
				<div class="equarent-sc__main">
					<div class="equarent-sc__pages">
						${ pages.map( function ( p, pi ) {
							// Each page is a collapsible accordion: its summary shows the page name; the body holds
							// the editor. `open` is a CONSTANT literal (uncontrolled after mount) so Preact never
							// force-toggles it while the visitor types into a field — which would collapse it and
							// steal focus. A `key` keeps each page's open/closed state with the right page.
							return html`<details key=${ p.slug || ( 'page-' + pi ) } class="equarent-sc__page-acc" open=${ true }>
								<summary class="equarent-sc__page-sum">${ ( p.title && p.title.trim() ) ? p.title : ( t.addPage || 'Page' ) }</summary>
								<div class="equarent-sc__page">
								<div class="equarent-sc__page-head">
									<input type="text" value=${ p.title } onInput=${ function ( e ) { setTitle( pi, e.target.value ); } } />
									<span class="equarent-sc__btns">
										<button type="button" class="button" onClick=${ function () { movePage( pi, -1 ); } }>↑</button>
										<button type="button" class="button" onClick=${ function () { movePage( pi, 1 ); } }>↓</button>
										<button type="button" class="button-link delete" onClick=${ function () { removePage( pi ); } }>${ t.remove }</button>
									</span>
								</div>
								<div class="equarent-sc__zone" onDragOver=${ function ( e ) { e.preventDefault(); } } onDrop=${ function ( e ) { e.preventDefault(); dropOnPage( pi, null ); } }>
									${ p.sections.length === 0 ? html`<p class="equarent-sc__hint">${ t.emptyHint }</p>` : '' }
									${ p.sections.map( function ( entry, si ) {
										var type = secType( entry );
										return html`<div class="equarent-sc__sec" draggable=${ true }
											onDragStart=${ function () { drag = { kind: 'move', p: pi, s: si }; } }
											onDragOver=${ function ( e ) { e.preventDefault(); } }
											onDrop=${ function ( e ) { e.preventDefault(); e.stopPropagation(); dropOnPage( pi, si ); } }>
											<div class="equarent-sc__sec-head">
												<span>${ labelFor( type ) }</span>
												<button type="button" class="equarent-sc__x" onClick=${ function () { removeSection( pi, si ); } }>×</button>
											</div>
											${ sectionControls( entry, pi, si ) }
										</div>`;
									} ) }
								</div>
								</div>
							</details>`;
						} ) }
						<button type="button" class="button" onClick=${ addPage }>+ ${ t.addPage }</button>
					</div>
					<div class="equarent-sc__palette">
						<h3>${ t.palette }</h3>
						${ cfg.types.map( function ( x ) {
							return html`<div class="equarent-sc__chip" draggable=${ true } onDragStart=${ function () { drag = { kind: 'new', type: x.type }; } }>${ x.label }</div>`;
						} ) }
					</div>
				</div>
				</details>

				<details class="equarent-sc__section" open=${ true }>
				<summary class="equarent-sc__section-sum">${ t.menu }</summary>
				<div class="equarent-sc__menu">
					${ menu.map( function ( m, i ) {
						return html`<div class="equarent-sc__mi">
							<span class="equarent-sc__btns">
								<button type="button" class="button" onClick=${ function () { moveMenu( i, -1 ); } }>↑</button>
								<button type="button" class="button" onClick=${ function () { moveMenu( i, 1 ); } }>↓</button>
							</span>
							<input type="text" value=${ m.label } onInput=${ function ( e ) { setMenuField( i, 'label', e.target.value ); } } placeholder=${ t.label } />
							${ 'page' === m.kind
								? html`<select value=${ m.target } onChange=${ function ( e ) { setMenuField( i, 'target', e.target.value ); } }>${ pages.map( function ( p ) { return html`<option value=${ p.slug }>${ p.title }</option>`; } ) }</select>`
								: html`<input type="url" value=${ m.target } onInput=${ function ( e ) { setMenuField( i, 'target', e.target.value ); } } placeholder=${ t.url } />` }
							<button type="button" class="button-link delete" onClick=${ function () { removeMenu( i ); } }>${ t.remove }</button>
						</div>`;
					} ) }
					<p>
						<button type="button" class="button" onClick=${ addPageLink }>+ ${ t.addLink }</button>
						<button type="button" class="button" onClick=${ addUrlLink }>+ ${ t.addUrl }</button>
					</p>
				</div>
				</details>

				<p class="equarent-sc__actions">
					<button type="button" class="button button-primary button-hero" onClick=${ save }>${ t.save }</button>
					<span class="equarent-cfg__status">${ status }</span>
				</p>
			</div>`;
	}

	var mount = document.getElementById( 'equarent-configurator' );
	if ( mount ) {
		mount.innerHTML = '';
		render( h( App ), mount );
	}
} )();
