/**
 * Interactive filtering and selection count updates for GEO Wetlands relationship meta boxes.
 */
( function () {
	'use strict';

	function updatePanelState( panel ) {
		const checkboxes = panel.querySelectorAll( 'input[type="checkbox"]' );
		const countEl = panel.querySelector( '[data-gw-rel-count]' );
		let selectedCount = 0;

		checkboxes.forEach( function ( checkbox ) {
			const row = checkbox.closest( '[data-gw-rel-item]' );
			if ( checkbox.checked ) {
				selectedCount += 1;
				if ( row ) {
					row.classList.add( 'is-selected' );
				}
			} else if ( row ) {
				row.classList.remove( 'is-selected' );
			}
		} );

		if ( countEl ) {
			countEl.textContent = selectedCount + ' selected';
		}
	}

	function initRelationshipPanel( panel ) {
		const searchInput = panel.querySelector( '[data-gw-rel-search]' );
		const clearBtn = panel.querySelector( '[data-gw-rel-clear]' );
		const items = panel.querySelectorAll( '[data-gw-rel-item]' );

		panel.addEventListener( 'change', function ( event ) {
			if ( event.target && event.target.matches( 'input[type="checkbox"]' ) ) {
				updatePanelState( panel );
			}
		} );

		if ( searchInput ) {
			searchInput.addEventListener( 'input', function () {
				const term = searchInput.value.trim().toLowerCase();
				items.forEach( function ( item ) {
					const title = item.getAttribute( 'data-title' ) || '';
					item.hidden = term !== '' && title.indexOf( term ) === -1;
				} );
			} );
		}

		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', function () {
				panel.querySelectorAll( 'input[type="checkbox"]' ).forEach( function ( cb ) {
					cb.checked = false;
				} );
				updatePanelState( panel );
			} );
		}

		updatePanelState( panel );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-gw-rel-panel]' ).forEach( initRelationshipPanel );
	} );
}() );
