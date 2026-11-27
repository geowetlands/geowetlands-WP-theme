/**
 * Progressive Enhancement ES Module for `geowetlands/hero-banner`.
 *
 * Smoothly crossfades background satellite imagery slides every N seconds
 * (default 30s), updates optional Media Library caption credits, supports
 * accessible dot navigation & Pause/Play toggle, and respects `prefers-reduced-motion`.
 */

function initHeroCarousel( hero ) {
	const slides = Array.from( hero.querySelectorAll( '[data-gw-hero-slide]' ) );
	if ( slides.length <= 1 ) {
		return;
	}

	const dots = Array.from( hero.querySelectorAll( '[data-gw-hero-dot]' ) );
	const pauseBtn = hero.querySelector( '[data-gw-hero-pause]' );
	const pauseIcon = hero.querySelector( '[data-gw-pause-icon]' );
	const captionWrap = hero.querySelector( '[data-gw-hero-caption]' );
	const captionText = hero.querySelector( '[data-gw-hero-caption-text]' );

	const intervalMs = Math.max(
		5000,
		parseInt( hero.getAttribute( 'data-interval-ms' ) || '30000', 10 )
	);

	const prefersReducedMotion =
		window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	let activeIndex = 0;
	let isPaused = Boolean( prefersReducedMotion );
	let timerId = null;

	const updatePauseUi = () => {
		if ( ! pauseBtn ) {
			return;
		}
		pauseBtn.setAttribute( 'aria-pressed', isPaused ? 'true' : 'false' );
		pauseBtn.setAttribute(
			'aria-label',
			isPaused
				? 'Play satellite background rotation'
				: 'Pause satellite background rotation'
		);
		if ( pauseIcon ) {
			pauseIcon.textContent = isPaused ? '▶' : '❚❚';
		}
	};

	const showSlide = ( nextIndex ) => {
		activeIndex = ( ( nextIndex % slides.length ) + slides.length ) % slides.length;

		slides.forEach( ( slide, idx ) => {
			slide.classList.toggle( 'is-active', idx === activeIndex );
		} );

		dots.forEach( ( dot, idx ) => {
			const current = idx === activeIndex;
			dot.classList.toggle( 'is-active', current );
			if ( current ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
		} );

		if ( captionWrap && captionText ) {
			const nextCaption = slides[ activeIndex ].getAttribute( 'data-caption' ) || '';
			captionText.textContent = nextCaption;
			captionWrap.classList.toggle( 'is-empty', nextCaption === '' );
		}
	};

	const stopTimer = () => {
		if ( timerId ) {
			window.clearInterval( timerId );
			timerId = null;
		}
	};

	const startTimer = () => {
		stopTimer();
		if ( isPaused || document.visibilityState === 'hidden' ) {
			return;
		}
		timerId = window.setInterval( () => {
			showSlide( activeIndex + 1 );
		}, intervalMs );
	};

	if ( pauseBtn ) {
		pauseBtn.addEventListener( 'click', () => {
			isPaused = ! isPaused;
			updatePauseUi();
			if ( isPaused ) {
				stopTimer();
			} else {
				startTimer();
			}
		} );
	}

	dots.forEach( ( dot ) => {
		dot.addEventListener( 'click', () => {
			const idx = parseInt( dot.getAttribute( 'data-gw-hero-dot' ) || '0', 10 );
			showSlide( idx );
			startTimer();
		} );
	} );

	document.addEventListener( 'visibilitychange', () => {
		if ( document.visibilityState === 'hidden' ) {
			stopTimer();
		} else {
			startTimer();
		}
	} );

	updatePauseUi();
	startTimer();
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', () => {
		document.querySelectorAll( '[data-gw-hero-carousel]' ).forEach( initHeroCarousel );
	} );
} else {
	document.querySelectorAll( '[data-gw-hero-carousel]' ).forEach( initHeroCarousel );
}
