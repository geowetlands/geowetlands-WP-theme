/**
 * Accessible Header Search Modal & Scroll-Aware Header Controller for GEO Wetlands.
 *
 * - Manages native HTML `<dialog>` search modal with focus & Escape handling.
 * - Toggles `.is-scrolled` on `.gw-site-header` so hero-led pages bleed cleanly
 *   to `y = 0` while keeping crisp surface separation when scrolled.
 */
( function () {
	'use strict';

	function initHeaderScrollState() {
		const header = document.querySelector( '.gw-site-header' );
		if ( ! header ) {
			return;
		}

		let ticking = false;
		const update = function () {
			header.classList.toggle( 'is-scrolled', window.scrollY > 24 );
			ticking = false;
		};

		const onScroll = function () {
			if ( ! ticking ) {
				window.requestAnimationFrame( update );
				ticking = true;
			}
		};

		update();
		window.addEventListener( 'scroll', onScroll, { passive: true } );
	}

	function initSearchModal() {
		const dialog = document.getElementById( 'gw-search-dialog' );
		const openButtons = document.querySelectorAll( '[data-gw-search-open]' );
		const closeButtons = document.querySelectorAll( '[data-gw-search-close]' );

		if ( ! dialog || openButtons.length === 0 ) {
			return;
		}

		const searchInput = dialog.querySelector( 'input[type="search"]' );
		let lastTrigger = null;

		const setExpanded = function ( expanded ) {
			openButtons.forEach( function ( btn ) {
				btn.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
			} );
		};

		openButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				lastTrigger = btn;
				if ( typeof dialog.showModal === 'function' ) {
					dialog.showModal();
				} else {
					dialog.setAttribute( 'open', '' );
				}
				setExpanded( true );
				if ( searchInput ) {
					window.requestAnimationFrame( function () {
						searchInput.focus();
					} );
				}
			} );
		} );

		const closeDialog = function () {
			if ( typeof dialog.close === 'function' && dialog.open ) {
				dialog.close();
			} else {
				dialog.removeAttribute( 'open' );
			}
			setExpanded( false );
			if ( lastTrigger ) {
				lastTrigger.focus();
			}
		};

		closeButtons.forEach( function ( btn ) {
			btn.addEventListener( 'click', closeDialog );
		} );

		dialog.addEventListener( 'close', function () {
			setExpanded( false );
		} );

		dialog.addEventListener( 'click', function ( event ) {
			const rect = dialog.getBoundingClientRect();
			const clickedOutside =
				event.clientX < rect.left ||
				event.clientX > rect.right ||
				event.clientY < rect.top ||
				event.clientY > rect.bottom;
			if ( clickedOutside ) {
				closeDialog();
			}
		} );
	}

	function init() {
		initHeaderScrollState();
		initSearchModal();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
