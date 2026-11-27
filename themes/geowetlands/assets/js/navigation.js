/**
 * Accessible Header Search Modal controller for GEO Wetlands theme.
 *
 * Uses native HTML `<dialog>` with focus management, Escape key support,
 * and outside-backdrop click dismissal.
 */
( function () {
	'use strict';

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

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initSearchModal );
	} else {
		initSearchModal();
	}
}() );
