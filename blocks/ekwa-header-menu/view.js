/**
 * Ekwa Header Menu — keyboard / click-outside accessibility helper.
 *
 * Hover behaviour is handled in CSS. This script adds:
 *   - Keyboard support: ArrowDown / Enter opens a submenu; Escape closes it.
 *   - Tap support on touch devices that emulate hover poorly.
 *   - Click-outside dismissal.
 */
( function () {
	'use strict';

	function init( nav ) {
		var openClass = 'is-open';
		var topItems  = nav.querySelectorAll( '.ekwa-header-menu > .menu-item-has-children' );

		function closeAll( exceptItem ) {
			topItems.forEach( function ( item ) {
				if ( item !== exceptItem ) {
					item.classList.remove( openClass );
					var trigger = item.querySelector( ':scope > a' );
					if ( trigger ) {
						trigger.setAttribute( 'aria-expanded', 'false' );
					}
				}
			} );
		}

		topItems.forEach( function ( item ) {
			var trigger = item.querySelector( ':scope > a' );
			if ( ! trigger ) { return; }

			// Toggle on Enter/Space when the link is just '#'.
			trigger.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowDown' ) {
					e.preventDefault();
					item.classList.add( openClass );
					trigger.setAttribute( 'aria-expanded', 'true' );
					closeAll( item );
					var firstSubLink = item.querySelector( '.sub-menu a, .ekwa-megamenu a' );
					if ( firstSubLink ) { firstSubLink.focus(); }
				} else if ( e.key === 'Escape' ) {
					item.classList.remove( openClass );
					trigger.setAttribute( 'aria-expanded', 'false' );
					trigger.focus();
				}
			} );

			// Tap-to-toggle on touch when href is '#' — preserves real navigation otherwise.
			trigger.addEventListener( 'click', function ( e ) {
				var href = trigger.getAttribute( 'href' );
				if ( ! href || href === '#' ) {
					e.preventDefault();
					var willOpen = ! item.classList.contains( openClass );
					closeAll();
					item.classList.toggle( openClass, willOpen );
					trigger.setAttribute( 'aria-expanded', willOpen ? 'true' : 'false' );
				}
			} );
		} );

		// Escape key on any nested element closes the open dropdown.
		nav.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) {
				closeAll();
			}
		} );

		// Click outside closes everything.
		document.addEventListener( 'click', function ( e ) {
			if ( ! nav.contains( e.target ) ) {
				closeAll();
			}
		} );

		// A flyout that would run off the screen (a parent near the edge, a
		// narrow or zoomed window, right-to-left) opens towards the other side:
		// measured each time its parent is hovered or focused, outermost first,
		// so a flipped parent is taken into account for its children.
		var flipClass = 'ekwa-flyout-flip';
		// Where a flyout will sit once open: its box without the horizontal
		// part of the slide-in transforms (its own and its parent flyouts'),
		// which are mid-animation when it is measured.
		function settledRect( sub ) {
			var r  = sub.getBoundingClientRect();
			var tx = 0;
			for ( var el = sub; el && el !== nav; el = el.parentElement ) {
				var t = window.getComputedStyle( el ).transform;
				var m = t && t !== 'none' ? /^matrix(3d)?\(([^)]*)\)$/.exec( t ) : null;
				if ( m ) {
					var v = m[2].split( ',' );
					tx += parseFloat( v[ m[1] ? 12 : 4 ] ) || 0;
				}
			}
			return { left: r.left - tx, right: r.right - tx };
		}
		function place( li ) {
			var sub = li.querySelector( ':scope > .sub-menu' );
			if ( ! sub ) { return; }
			var vw  = document.documentElement.clientWidth || window.innerWidth;
			var rtl = window.getComputedStyle( li ).direction === 'rtl';
			li.classList.remove( flipClass );
			var a = settledRect( sub );
			var overA = rtl ? -a.left : a.right - vw;
			if ( overA <= 0 ) { return; }
			li.classList.add( flipClass );
			var b = settledRect( sub );
			var overB = rtl ? b.right - vw : -b.left;
			if ( overB > 0 && overA <= overB ) {
				li.classList.remove( flipClass ); // Neither side fits: keep the one that overflows less.
			}
		}
		var lastPlaced = null;
		function placeChain( target ) {
			var li = target && target.closest ? target.closest( '.menu-item-has-children' ) : null;
			if ( ! li || li === lastPlaced || ! nav.contains( li ) ) { return; }
			lastPlaced = li;
			var chain = [];
			while ( li && nav.contains( li ) ) {
				chain.unshift( li );
				li = li.parentElement ? li.parentElement.closest( '.menu-item-has-children' ) : null;
			}
			chain.forEach( place );
		}
		nav.addEventListener( 'mouseover', function ( e ) { placeChain( e.target ); } );
		nav.addEventListener( 'focusin', function ( e ) { lastPlaced = null; placeChain( e.target ); } );
		window.addEventListener( 'resize', function () { lastPlaced = null; } );

		// Flyouts open on :hover OR :focus-within (see style.css). After a click,
		// the focused link keeps its flyout open via :focus-within, so hovering a
		// sibling would open a second flyout while the first lingers — they
		// overlap. When the pointer moves onto a different menu link, drop the
		// stale focus so hover stays authoritative. Keyboard users never fire
		// mouseover, so focus navigation is unaffected.
		nav.addEventListener( 'mouseover', function ( e ) {
			var link = e.target && e.target.closest ? e.target.closest( 'a' ) : null;
			if ( ! link || ! nav.contains( link ) ) { return; }
			var active = document.activeElement;
			if ( active && active.tagName === 'A' && active !== link && nav.contains( active ) ) {
				active.blur();
			}
		} );
	}

	function bootstrap() {
		document.querySelectorAll( '.ekwa-header-nav' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )();
