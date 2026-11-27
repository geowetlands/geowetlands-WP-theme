/**
 * Progressive Enhancement ES Module for `geowetlands/kb-explorer`.
 *
 * Syncs filter controls with bookmarkable URL query parameters, fetches filtered
 * results via `/wp-json/geowetlands/v1/kb-resources`, cancels stale requests with
 * AbortController, and updates ARIA live regions, cards, and pagination cleanly.
 */

const FILTER_KEYS = [
	'q',
	'resource_type',
	'wetland_type',
	'region',
	'product_type',
	'partner',
	'sort',
];

/**
 * Escapes HTML special characters safely for DOM template strings.
 *
 * @param {string} value Raw string.
 * @return {string} Escaped string.
 */
function escapeHtml( value ) {
	const str = String( value ?? '' );
	return str
		.replace( /&/g, '&amp;' )
		.replace( /</g, '&lt;' )
		.replace( />/g, '&gt;' )
		.replace( /"/g, '&quot;' )
		.replace( /'/g, '&#039;' );
}

/**
 * Builds HTML for a single Knowledge Resource card matching server-side output.
 *
 * @param {Object} item    Resource payload from REST API.
 * @param {string} baseUrl Knowledge Base archive URL.
 * @return {string} Card markup.
 */
function renderCardHtml( item, baseUrl ) {
	const badges =
		Array.isArray( item.resource_types ) && item.resource_types.length > 0
			? item.resource_types
					.map(
						( rt ) =>
							`<span class="gw-badge gw-badge--resource gw-badge--${ escapeHtml(
								rt.slug
							) }" style="--gw-badge-bg: ${ escapeHtml( rt.color ) };">${ escapeHtml(
								rt.name
							) }</span>`
					)
					.join( '' )
			: '<span class="gw-badge gw-badge--resource">Resource</span>';

	const coverage = item.coverage
		? `<span class="gw-kb-card__coverage">${ escapeHtml( item.coverage ) }</span>`
		: '';

	const excerpt = item.excerpt
		? `<p class="gw-kb-card__excerpt">${ escapeHtml( item.excerpt ) }</p>`
		: '';

	const chips = [];
	const buildChipUrl = ( param, slug ) => {
		const url = new URL( baseUrl, window.location.origin );
		url.searchParams.set( param, slug );
		return url.toString();
	};

	( item.wetland_types || [] ).forEach( ( wt ) => {
		chips.push( { label: wt.name, url: buildChipUrl( 'wetland_type', wt.slug ) } );
	} );
	( item.regions || [] ).forEach( ( rg ) => {
		chips.push( { label: rg.name, url: buildChipUrl( 'region', rg.slug ) } );
	} );
	( item.product_types || [] ).forEach( ( pt ) => {
		chips.push( { label: pt.name, url: buildChipUrl( 'product_type', pt.slug ) } );
	} );

	const chipsHtml =
		chips.length > 0
			? `<ul class="gw-chip-list" aria-label="Resource classifications">${ chips
					.slice( 0, 5 )
					.map(
						( chip ) =>
							`<li><a class="gw-chip" href="${ escapeHtml( chip.url ) }">${ escapeHtml(
								chip.label
							) }</a></li>`
					)
					.join( '' ) }</ul>`
			: '';

	let footerMeta = '';
	if ( Array.isArray( item.partners ) && item.partners.length > 0 ) {
		const names = item.partners
			.slice( 0, 2 )
			.map( ( p ) => p.title )
			.join( ' · ' );
		const extra = item.partners.length > 2 ? ` +${ item.partners.length - 2 }` : '';
		footerMeta = `<span class="gw-kb-card__partners">${ escapeHtml( names + extra ) }</span>`;
	} else if ( item.license ) {
		footerMeta = `<span class="gw-kb-card__license">${ escapeHtml( item.license ) }</span>`;
	}

	const externalBtn = item.external_url
		? `<a class="gw-link-action gw-link-action--external" href="${ escapeHtml(
				item.external_url
		  ) }" target="_blank" rel="noopener noreferrer">Access <span aria-hidden="true">↗</span></a>`
		: '';

	return `
		<article class="gw-kb-card" data-resource-id="${ escapeHtml( item.id ) }">
			<div class="gw-kb-card__top">
				<div class="gw-kb-card__badges">${ badges }</div>
				${ coverage }
			</div>
			<h3 class="gw-kb-card__title">
				<a href="${ escapeHtml( item.link ) }">${ escapeHtml( item.title ) }</a>
			</h3>
			${ excerpt }
			${ chipsHtml }
			<div class="gw-kb-card__footer">
				<div class="gw-kb-card__meta">${ footerMeta }</div>
				<div class="gw-kb-card__actions">
					${ externalBtn }
					<a class="gw-link-action" href="${ escapeHtml(
						item.link
					) }">Details <span aria-hidden="true">→</span></a>
				</div>
			</div>
		</article>
	`;
}

/**
 * Builds pagination controls HTML.
 *
 * @param {number} currentPage Active 1-based page.
 * @param {number} totalPages  Total pages count.
 * @return {string} Pagination markup.
 */
function renderPaginationHtml( currentPage, totalPages ) {
	if ( totalPages <= 1 ) {
		return '';
	}

	const parts = [];
	if ( currentPage > 1 ) {
		parts.push(
			`<a class="gw-page-btn" href="#page-${ currentPage - 1 }" data-gw-page="${
				currentPage - 1
			}">← Previous</a>`
		);
	}

	for ( let p = 1; p <= totalPages; p += 1 ) {
		const isCurrent = p === currentPage;
		parts.push(
			`<a class="gw-page-btn${
				isCurrent ? ' is-current' : ''
			}" href="#page-${ p }" data-gw-page="${ p }"${
				isCurrent ? ' aria-current="page"' : ''
			}>${ p }</a>`
		);
	}

	if ( currentPage < totalPages ) {
		parts.push(
			`<a class="gw-page-btn" href="#page-${ currentPage + 1 }" data-gw-page="${
				currentPage + 1
			}">Next →</a>`
		);
	}

	return parts.join( '' );
}

/**
 * Initializes a single `geowetlands/kb-explorer` block instance.
 *
 * @param {HTMLElement} root Explorer root element.
 */
function initExplorer( root ) {
	const restUrl = root.getAttribute( 'data-rest-url' );
	const baseUrl = root.getAttribute( 'data-base-url' ) || window.location.pathname;
	const perPage = parseInt( root.getAttribute( 'data-per-page' ) || '12', 10 );

	const form = root.querySelector( '[data-gw-kb-form]' );
	const resultsWrap = root.querySelector( '[data-gw-kb-results-wrap]' );
	const grid = root.querySelector( '[data-gw-kb-grid]' );
	const countEl = root.querySelector( '[data-gw-kb-count]' );
	const clearBtn = root.querySelector( '[data-gw-kb-clear]' );
	const pagination = root.querySelector( '[data-gw-kb-pagination]' );
	const pills = root.querySelectorAll( '[data-gw-pill-type]' );

	if ( ! form || ! restUrl || ! grid ) {
		return;
	}

	let currentPage = 1;
	let activeController = null;
	let debounceTimer = null;

	const getStateFromForm = () => {
		const state = { kb_page: currentPage };
		FILTER_KEYS.forEach( ( key ) => {
			const input = form.querySelector( `[data-gw-filter="${ key }"]` );
			state[ key ] = input ? input.value.trim() : '';
		} );
		return state;
	};

	const syncPillsUi = ( selectedSlug ) => {
		pills.forEach( ( btn ) => {
			const slug = btn.getAttribute( 'data-gw-pill-type' ) || '';
			const active = slug === selectedSlug;
			btn.classList.toggle( 'is-active', active );
			btn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
		} );
	};

	const syncClearVisibility = ( state ) => {
		const hasActive = Boolean(
			state.q ||
				state.resource_type ||
				state.wetland_type ||
				state.region ||
				state.product_type ||
				state.partner
		);
		if ( clearBtn ) {
			clearBtn.classList.toggle( 'is-hidden', ! hasActive );
		}
	};

	const syncUrl = ( state, replace = false ) => {
		const url = new URL( window.location.href );
		FILTER_KEYS.forEach( ( key ) => {
			const val = state[ key ];
			if ( key === 'sort' && ( ! val || val === 'newest' ) ) {
				url.searchParams.delete( key );
			} else if ( val ) {
				url.searchParams.set( key, val );
			} else {
				url.searchParams.delete( key );
			}
		} );

		if ( state.kb_page && state.kb_page > 1 ) {
			url.searchParams.set( 'kb_page', String( state.kb_page ) );
		} else {
			url.searchParams.delete( 'kb_page' );
		}

		if ( replace ) {
			window.history.replaceState( state, '', url.toString() );
		} else {
			window.history.pushState( state, '', url.toString() );
		}
	};

	const applyStateToForm = ( params ) => {
		FILTER_KEYS.forEach( ( key ) => {
			const input = form.querySelector( `[data-gw-filter="${ key }"]` );
			if ( ! input ) {
				return;
			}
			const defaultVal = key === 'sort' ? 'newest' : '';
			input.value = params.get( key ) || defaultVal;
		} );
		currentPage = Math.max( 1, parseInt( params.get( 'kb_page' ) || '1', 10 ) );
		const rtInput = form.querySelector( '[data-gw-filter="resource_type"]' );
		syncPillsUi( rtInput ? rtInput.value : '' );
	};

	const fetchAndRender = async ( { updateHistory = true, replaceHistory = false } = {} ) => {
		const state = getStateFromForm();
		syncClearVisibility( state );

		if ( updateHistory ) {
			syncUrl( state, replaceHistory );
		}

		if ( activeController ) {
			activeController.abort();
		}
		activeController = new AbortController();

		if ( resultsWrap ) {
			resultsWrap.classList.add( 'is-loading' );
			resultsWrap.setAttribute( 'aria-busy', 'true' );
		}

		try {
			const reqUrl = new URL( restUrl, window.location.origin );
			FILTER_KEYS.forEach( ( key ) => {
				if ( state[ key ] ) {
					reqUrl.searchParams.set( key, state[ key ] );
				}
			} );
			reqUrl.searchParams.set( 'per_page', String( perPage ) );
			reqUrl.searchParams.set( 'page', String( state.kb_page || 1 ) );

			const res = await fetch( reqUrl.toString(), {
				method: 'GET',
				headers: { Accept: 'application/json' },
				signal: activeController.signal,
			} );

			if ( ! res.ok ) {
				throw new Error( `HTTP ${ res.status }` );
			}

			const data = await res.json();
			const items = Array.isArray( data.items ) ? data.items : [];
			const total = Number( data.total || 0 );
			const totalPages = Number( data.total_pages || 1 );
			const resolvedPage = Number( data.page || 1 );

			if ( countEl ) {
				const noun = total === 1 ? 'knowledge resource' : 'knowledge resources';
				countEl.textContent = `Showing ${ items.length } of ${ total } ${ noun }`;
			}

			if ( items.length > 0 ) {
				grid.innerHTML = items.map( ( item ) => renderCardHtml( item, baseUrl ) ).join( '' );
			} else {
				grid.innerHTML = `
					<div class="gw-empty-state">
						<h3>No matching knowledge resources found</h3>
						<p>Try broadening your search terms or clearing one or more taxonomy filters.</p>
						<a class="gw-btn gw-btn--outline" href="${ escapeHtml(
							baseUrl
						) }" data-gw-kb-reset-empty>Reset filters</a>
					</div>
				`;
			}

			if ( pagination ) {
				pagination.innerHTML = renderPaginationHtml( resolvedPage, totalPages );
				pagination.classList.toggle( 'is-hidden', totalPages <= 1 );
			}
		} catch ( err ) {
			if ( err && err.name === 'AbortError' ) {
				return;
			}
			if ( countEl ) {
				countEl.textContent = 'Unable to refresh resources right now. Please try again.';
			}
		} finally {
			if ( resultsWrap ) {
				resultsWrap.classList.remove( 'is-loading' );
				resultsWrap.setAttribute( 'aria-busy', 'false' );
			}
		}
	};

	const clearAllFilters = () => {
		FILTER_KEYS.forEach( ( key ) => {
			const input = form.querySelector( `[data-gw-filter="${ key }"]` );
			if ( input ) {
				input.value = key === 'sort' ? 'newest' : '';
			}
		} );
		currentPage = 1;
		syncPillsUi( '' );
		fetchAndRender( { updateHistory: true, replaceHistory: false } );
	};

	// Form submit (immediate search).
	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();
		if ( debounceTimer ) {
			window.clearTimeout( debounceTimer );
		}
		currentPage = 1;
		fetchAndRender( { updateHistory: true, replaceHistory: false } );
	} );

	// Keyword input (debounced).
	const qInput = form.querySelector( '[data-gw-filter="q"]' );
	if ( qInput ) {
		qInput.addEventListener( 'input', () => {
			if ( debounceTimer ) {
				window.clearTimeout( debounceTimer );
			}
			debounceTimer = window.setTimeout( () => {
				currentPage = 1;
				fetchAndRender( { updateHistory: true, replaceHistory: true } );
			}, 260 );
		} );
	}

	// Select dropdown changes.
	form.querySelectorAll( 'select[data-gw-filter]' ).forEach( ( select ) => {
		select.addEventListener( 'change', () => {
			currentPage = 1;
			fetchAndRender( { updateHistory: true, replaceHistory: false } );
		} );
	} );

	// Resource Type pills.
	pills.forEach( ( pill ) => {
		pill.addEventListener( 'click', () => {
			const slug = pill.getAttribute( 'data-gw-pill-type' ) || '';
			const rtInput = form.querySelector( '[data-gw-filter="resource_type"]' );
			if ( rtInput ) {
				rtInput.value = slug;
			}
			syncPillsUi( slug );
			currentPage = 1;
			fetchAndRender( { updateHistory: true, replaceHistory: false } );
		} );
	} );

	// Clear button & delegated empty-state reset / chip links / pagination.
	if ( clearBtn ) {
		clearBtn.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			clearAllFilters();
		} );
	}

	root.addEventListener( 'click', ( event ) => {
		const resetLink = event.target.closest( '[data-gw-kb-reset-empty]' );
		if ( resetLink ) {
			event.preventDefault();
			clearAllFilters();
			return;
		}

		const pageLink = event.target.closest( '[data-gw-page]' );
		if ( pageLink ) {
			event.preventDefault();
			const targetPage = parseInt( pageLink.getAttribute( 'data-gw-page' ) || '1', 10 );
			if ( targetPage >= 1 && targetPage !== currentPage ) {
				currentPage = targetPage;
				fetchAndRender( { updateHistory: true, replaceHistory: false } );
				root.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		}
	} );

	// Browser Back / Forward support.
	window.addEventListener( 'popstate', () => {
		applyStateToForm( new URLSearchParams( window.location.search ) );
		fetchAndRender( { updateHistory: false } );
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', () => {
		document.querySelectorAll( '[data-gw-kb-explorer]' ).forEach( initExplorer );
	} );
} else {
	document.querySelectorAll( '[data-gw-kb-explorer]' ).forEach( initExplorer );
}
