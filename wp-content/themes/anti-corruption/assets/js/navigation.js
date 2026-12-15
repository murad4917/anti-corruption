( function () {
	'use strict';

	const toggle = document.querySelector( '.anre-menu-toggle' );
	const navigation = document.querySelector( '#anre-primary-navigation' );
	const navigationLinks = navigation ? Array.from( navigation.querySelectorAll( 'a[href]' ) ) : [];
	const languageButtons = document.querySelectorAll( '[data-anre-language]' );
	const supportedLanguages = [ 'en', 'am' ];
	const storageKey = 'anre-integrity-language';
	const mobileNavigation = window.matchMedia( '(max-width: 1200px)' );
	const sectionLinks = navigationLinks.map( function ( link ) {
		const url = new URL( link.href, window.location.href );
		return url.origin === window.location.origin && url.pathname === window.location.pathname && url.hash
			? { link: link, section: document.getElementById( url.hash.slice( 1 ) ) }
			: null;
	} ).filter( function ( item ) {
		return item && item.section;
	} );

	function setCurrentSection( currentLink ) {
		sectionLinks.forEach( function ( item ) {
			const isCurrent = item.link === currentLink;
			item.link.classList.toggle( 'is-section-current', isCurrent );
			if ( isCurrent ) {
				item.link.setAttribute( 'aria-current', 'location' );
			} else if ( item.link.getAttribute( 'aria-current' ) === 'location' ) {
				item.link.removeAttribute( 'aria-current' );
			}
		} );
	}

	if ( sectionLinks.length ) {
		const initialHashLink = sectionLinks.find( function ( item ) {
			return item.link.hash === window.location.hash;
		} );
		if ( initialHashLink ) {
			setCurrentSection( initialHashLink.link );
		}

		if ( 'IntersectionObserver' in window ) {
			const sectionObserver = new IntersectionObserver( function ( entries ) {
				const visibleSections = entries.filter( function ( entry ) {
					return entry.isIntersecting;
				} ).sort( function ( first, second ) {
					return second.intersectionRatio - first.intersectionRatio;
				} );

				if ( visibleSections.length ) {
					const currentSection = visibleSections[0].target;
					const currentItem = sectionLinks.find( function ( item ) {
						return item.section === currentSection;
					} );
					if ( currentItem ) {
						setCurrentSection( currentItem.link );
					}
				}
			}, { rootMargin: '-18% 0px -65% 0px', threshold: [ 0, 0.1, 0.4 ] } );

			sectionLinks.forEach( function ( item ) {
				sectionObserver.observe( item.section );
			} );
		}
	}

	function setNavigationOpen( isOpen ) {
		if ( ! toggle || ! navigation ) {
			return;
		}

		const englishLabel = isOpen ? 'Close menu' : 'Menu';
		const amharicLabel = isOpen ? 'ምናሌን ዝጋ' : 'ምናሌ';
		const toggleLabel = toggle.querySelector( '[data-anre-english][data-anre-amharic]' );
		if ( toggleLabel ) {
			toggleLabel.setAttribute( 'data-anre-english', englishLabel );
			toggleLabel.setAttribute( 'data-anre-amharic', amharicLabel );
			toggleLabel.textContent = document.documentElement.lang === 'am' ? amharicLabel : englishLabel;
		}
		toggle.setAttribute( 'data-anre-aria-english', englishLabel );
		toggle.setAttribute( 'data-anre-aria-amharic', amharicLabel );
		toggle.setAttribute( 'aria-label', document.documentElement.lang === 'am' ? amharicLabel : englishLabel );
		toggle.setAttribute( 'aria-expanded', String( isOpen ) );
		navigation.classList.toggle( 'is-open', isOpen );
		navigation.setAttribute( 'aria-hidden', String( mobileNavigation.matches && ! isOpen ) );
	}

	function closeNavigation( returnFocus ) {
		if ( ! toggle || toggle.getAttribute( 'aria-expanded' ) !== 'true' ) {
			return;
		}

		setNavigationOpen( false );
		if ( returnFocus ) {
			toggle.focus();
		}
	}

	function setLanguage( language, persist ) {
		const selectedLanguage = supportedLanguages.includes( language ) ? language : 'en';
		const translationKey = selectedLanguage === 'am' ? 'amharic' : 'english';

		document.documentElement.lang = selectedLanguage;
		document.querySelectorAll( '[data-anre-english][data-anre-amharic]' ).forEach( function ( element ) {
			element.textContent = element.getAttribute( 'data-anre-' + translationKey );
		} );
		document.querySelectorAll( '[data-anre-aria-english][data-anre-aria-amharic]' ).forEach( function ( element ) {
			element.setAttribute( 'aria-label', element.getAttribute( 'data-anre-aria-' + translationKey ) );
		} );
		languageButtons.forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', String( button.dataset.anreLanguage === selectedLanguage ) );
		} );
		document.dispatchEvent( new CustomEvent( 'anre-language-change', { detail: { language: selectedLanguage } } ) );

		if ( persist ) {
			try {
				window.localStorage.setItem( storageKey, selectedLanguage );
			} catch ( error ) {
				console.warn( 'Could not save the selected language in this browser.', error );
			}
		}
	}

	let savedLanguage = 'en';
	try {
		savedLanguage = window.localStorage.getItem( storageKey ) || 'en';
	} catch ( error ) {
		console.warn( 'Could not load the saved language from this browser.', error );
	}
	setLanguage( savedLanguage, false );

	languageButtons.forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			setLanguage( button.dataset.anreLanguage, true );
		} );
	} );

	if ( toggle && navigation ) {
		setNavigationOpen( false );

		toggle.addEventListener( 'click', function () {
			const isExpanded = toggle.getAttribute( 'aria-expanded' ) === 'true';
			setNavigationOpen( ! isExpanded );
		} );

		navigation.addEventListener( 'click', function ( event ) {
			const link = event.target.closest( 'a' );
			if ( link ) {
				if ( sectionLinks.some( function ( item ) {
					return item.link === link;
				} ) ) {
					setCurrentSection( link );
				}
				closeNavigation( true );
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( mobileNavigation.matches && ! navigation.contains( event.target ) && ! toggle.contains( event.target ) ) {
				closeNavigation( false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' && mobileNavigation.matches ) {
				closeNavigation( true );
			}
		} );

		mobileNavigation.addEventListener( 'change', function ( event ) {
			if ( ! event.matches ) {
				navigation.classList.remove( 'is-open' );
				toggle.setAttribute( 'aria-expanded', 'false' );
				navigation.removeAttribute( 'aria-hidden' );
			} else {
				setNavigationOpen( false );
			}
		} );
	}
}() );
