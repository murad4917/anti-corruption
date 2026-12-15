( function () {
	'use strict';

	const carousel = document.querySelector( '[data-anre-hero-carousel]' );
	if ( ! carousel ) {
		return;
	}

	const slides = Array.from( carousel.querySelectorAll( '[data-anre-hero-slide]' ) );
	const controls = carousel.querySelector( '[data-anre-hero-controls]' );
	const indicators = carousel.querySelector( '[data-anre-hero-indicators]' );
	const toggle = carousel.querySelector( '[data-anre-hero-toggle]' );
	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	let activeIndex = Math.max( 0, slides.findIndex( function ( slide ) {
		return slide.classList.contains( 'is-active' );
	} ) );
	let isPaused = reducedMotion.matches;
	let timer = null;

	if ( ! slides.length ) {
		return;
	}

	function activeVideo() {
		return slides[ activeIndex ].querySelector( 'video' );
	}

	function updateToggle() {
		if ( ! toggle ) {
			return;
		}

		const english = isPaused ? 'Play' : 'Pause';
		const amharic = isPaused ? 'አጫውት' : 'አቁም';
		const englishAria = isPaused ? 'Play slideshow' : 'Pause slideshow';
		const amharicAria = isPaused ? 'ስላይድ ሾውን አጫውት' : 'ስላይድ ሾውን አቁም';
		const label = toggle.querySelector( '[data-anre-english][data-anre-amharic]' );

		toggle.setAttribute( 'aria-pressed', String( isPaused ) );
		toggle.setAttribute( 'data-anre-aria-english', englishAria );
		toggle.setAttribute( 'data-anre-aria-amharic', amharicAria );
		toggle.setAttribute( 'aria-label', document.documentElement.lang === 'am' ? amharicAria : englishAria );
		if ( label ) {
			label.setAttribute( 'data-anre-english', english );
			label.setAttribute( 'data-anre-amharic', amharic );
			label.textContent = document.documentElement.lang === 'am' ? amharic : english;
		}
	}

	function playActiveVideo() {
		const video = activeVideo();
		if ( ! video ) {
			return;
		}

		if ( isPaused || document.hidden ) {
			video.pause();
			return;
		}

		const playResult = video.play();
		if ( playResult && typeof playResult.catch === 'function' ) {
			playResult.catch( function ( error ) {
				console.warn( 'The hero background video could not start.', error );
			} );
		}
	}

	function scheduleNext() {
		window.clearTimeout( timer );
		timer = null;
		if ( slides.length < 2 || isPaused || document.hidden ) {
			return;
		}
		timer = window.setTimeout( function () {
			setActiveSlide( activeIndex + 1 );
		}, 7000 );
	}

	function setActiveSlide( index ) {
		activeIndex = ( index + slides.length ) % slides.length;
		slides.forEach( function ( slide, slideIndex ) {
			const isActive = slideIndex === activeIndex;
			slide.classList.toggle( 'is-active', isActive );
			slide.setAttribute( 'aria-hidden', String( ! isActive ) );
			const video = slide.querySelector( 'video' );
			if ( video && ! isActive ) {
				video.pause();
			}
		} );

		if ( indicators ) {
			indicators.querySelectorAll( 'button' ).forEach( function ( indicator, indicatorIndex ) {
				if ( indicatorIndex === activeIndex ) {
					indicator.setAttribute( 'aria-current', 'true' );
				} else {
					indicator.removeAttribute( 'aria-current' );
				}
			} );
		}

		playActiveVideo();
		scheduleNext();
	}

	function setPaused( paused ) {
		isPaused = paused;
		updateToggle();
		playActiveVideo();
		scheduleNext();
	}

	if ( indicators && slides.length > 1 ) {
		slides.forEach( function ( slide, index ) {
			const button = document.createElement( 'button' );
			const english = 'Show slide ' + ( index + 1 );
			const amharic = 'ስላይድ ' + ( index + 1 ) + 'ን አሳይ';
			button.type = 'button';
			button.className = 'anre-hero-indicator';
			button.setAttribute( 'data-anre-aria-english', english );
			button.setAttribute( 'data-anre-aria-amharic', amharic );
			button.setAttribute( 'aria-label', document.documentElement.lang === 'am' ? amharic : english );
			if ( index === activeIndex ) {
				button.setAttribute( 'aria-current', 'true' );
			}
			button.addEventListener( 'click', function () {
				setActiveSlide( index );
			} );
			indicators.appendChild( button );
		} );
	}

	const previous = carousel.querySelector( '[data-anre-hero-previous]' );
	const next = carousel.querySelector( '[data-anre-hero-next]' );
	if ( previous ) {
		previous.addEventListener( 'click', function () {
			setActiveSlide( activeIndex - 1 );
		} );
	}
	if ( next ) {
		next.addEventListener( 'click', function () {
			setActiveSlide( activeIndex + 1 );
		} );
	}
	if ( toggle ) {
		toggle.addEventListener( 'click', function () {
			setPaused( ! isPaused );
		} );
	}

	document.addEventListener( 'visibilitychange', function () {
		playActiveVideo();
		scheduleNext();
	} );
	reducedMotion.addEventListener( 'change', function ( event ) {
		if ( event.matches ) {
			setPaused( true );
		}
	} );

	if ( controls && slides.length < 2 && ! activeVideo() ) {
		controls.hidden = true;
	}

	updateToggle();
	playActiveVideo();
	scheduleNext();
}() );
