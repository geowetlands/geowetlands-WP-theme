/**
 * Native WordPress Media Library multi-image picker & sorter
 * for the GEO Wetlands Front Page Hero Satellite Imagery Carousel.
 */
( function ( wp ) {
	'use strict';

	function escapeHtml( str ) {
		return String( str || '' )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function initHeroGalleryBox( container ) {
		const listEl = container.querySelector( '[data-gw-hero-list]' );
		const inputEl = container.querySelector( '[data-gw-hero-ids]' );
		const addBtn = container.querySelector( '[data-gw-hero-add]' );
		const clearBtn = container.querySelector( '[data-gw-hero-clear]' );
		const emptyEl = container.querySelector( '[data-gw-hero-empty]' );

		if ( ! listEl || ! inputEl || ! addBtn ) {
			return;
		}

		let mediaFrame = null;

		function syncHiddenInput() {
			const items = listEl.querySelectorAll( '[data-attachment-id]' );
			const ids = [];
			items.forEach( function ( item ) {
				const id = parseInt( item.getAttribute( 'data-attachment-id' ) || '0', 10 );
				if ( id > 0 ) {
					ids.push( id );
				}
			} );
			inputEl.value = ids.join( ',' );
			if ( emptyEl ) {
				emptyEl.hidden = ids.length > 0;
			}
			if ( clearBtn ) {
				clearBtn.hidden = ids.length === 0;
			}
		}

		function appendSlideCard( att ) {
			const id = parseInt( att.id, 10 );
			if ( ! id || listEl.querySelector( '[data-attachment-id="' + id + '"]' ) ) {
				return;
			}

			let thumbUrl = att.url || '';
			if ( att.sizes ) {
				if ( att.sizes.medium && att.sizes.medium.url ) {
					thumbUrl = att.sizes.medium.url;
				} else if ( att.sizes.thumbnail && att.sizes.thumbnail.url ) {
					thumbUrl = att.sizes.thumbnail.url;
				}
			}

			const caption = att.caption || '';
			const title = att.title || ( '#' + id );

			const card = document.createElement( 'div' );
			card.className = 'gw-hero-admin-item';
			card.setAttribute( 'data-attachment-id', String( id ) );
			card.innerHTML =
				'<div class="gw-hero-admin-item__thumb">' +
					'<img src="' + escapeHtml( thumbUrl ) + '" alt="" />' +
				'</div>' +
				'<div class="gw-hero-admin-item__meta">' +
					'<strong class="gw-hero-admin-item__title">' + escapeHtml( title ) + '</strong>' +
					'<span class="gw-hero-admin-item__caption">' +
						( caption
							? escapeHtml( caption )
							: '<em>No caption set (optional — edit in Media Library)</em>' ) +
					'</span>' +
				'</div>' +
				'<div class="gw-hero-admin-item__actions">' +
					'<button type="button" class="button button-small" data-gw-move="-1" aria-label="Move earlier">←</button>' +
					'<button type="button" class="button button-small" data-gw-move="1" aria-label="Move later">→</button>' +
					'<button type="button" class="button button-small gw-hero-admin-item__remove" data-gw-remove aria-label="Remove image">×</button>' +
				'</div>';

			listEl.appendChild( card );
		}

		addBtn.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( ! wp || ! wp.media ) {
				return;
			}

			if ( mediaFrame ) {
				mediaFrame.open();
				return;
			}

			mediaFrame = wp.media( {
				title: 'Select Satellite Background Images',
				button: {
					text: 'Add to Hero Carousel',
				},
				library: {
					type: 'image',
				},
				multiple: true,
			} );

			mediaFrame.on( 'select', function () {
				const selection = mediaFrame.state().get( 'selection' );
				selection.each( function ( attachment ) {
					appendSlideCard( attachment.toJSON() );
				} );
				syncHiddenInput();
			} );

			mediaFrame.open();
		} );

		if ( clearBtn ) {
			clearBtn.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				listEl.innerHTML = '';
				syncHiddenInput();
			} );
		}

		listEl.addEventListener( 'click', function ( event ) {
			const removeBtn = event.target.closest( '[data-gw-remove]' );
			if ( removeBtn ) {
				event.preventDefault();
				const card = removeBtn.closest( '[data-attachment-id]' );
				if ( card ) {
					card.remove();
					syncHiddenInput();
				}
				return;
			}

			const moveBtn = event.target.closest( '[data-gw-move]' );
			if ( moveBtn ) {
				event.preventDefault();
				const dir = parseInt( moveBtn.getAttribute( 'data-gw-move' ) || '0', 10 );
				const card = moveBtn.closest( '[data-attachment-id]' );
				if ( ! card ) {
					return;
				}
				if ( dir < 0 && card.previousElementSibling ) {
					listEl.insertBefore( card, card.previousElementSibling );
					syncHiddenInput();
				} else if ( dir > 0 && card.nextElementSibling ) {
					listEl.insertBefore( card.nextElementSibling, card );
					syncHiddenInput();
				}
			}
		} );

		syncHiddenInput();
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-gw-hero-gallery-box]' ).forEach( initHeroGalleryBox );
	} );
}( window.wp ) );
