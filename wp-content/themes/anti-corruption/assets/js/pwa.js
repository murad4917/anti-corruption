( function () {
	'use strict';

	const installButton = document.querySelector( '#anre-install-button' );
	const installDialog = document.querySelector( '#anre-install-dialog' );
	const closeButton = installDialog && installDialog.querySelector( '.anre-install-dialog-close' );
	const dialogAction = installDialog && installDialog.querySelector( '#anre-install-dialog-action' );
	const dismissButton = installDialog && installDialog.querySelector( '.anre-install-dialog-dismiss' );
	const firstInstallStep = installDialog && installDialog.querySelector( '.anre-install-steps li' );
	const promptStorageKey = 'anre-integrity-install-prompt-seen';
	let deferredInstallPrompt = null;
	let previousFocus = null;

	if ( 'serviceWorker' in navigator && window.anreIntegrityPwa ) {
		navigator.serviceWorker.register( window.anreIntegrityPwa.serviceWorkerUrl, {
			scope: window.anreIntegrityPwa.scope,
			updateViaCache: 'none'
		} ).catch( function ( error ) {
			console.warn( 'Could not register the Anti-corruption offline worker.', error );
		} );
	}

	if ( ! installButton || ! installDialog || typeof installDialog.showModal !== 'function' ) {
		return;
	}

	const isInstalled = window.matchMedia( '(display-mode: standalone)' ).matches || navigator.standalone === true;
	const isAppleMobile = /iPhone|iPad|iPod/.test( navigator.userAgent ) || ( navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1 );
	installButton.hidden = isInstalled || ( ! isAppleMobile && ! deferredInstallPrompt );

	function hasSeenInstallPrompt() {
		try {
			return window.localStorage.getItem( promptStorageKey ) === '1';
		} catch ( error ) {
			console.warn( 'Could not check the app prompt preference in this browser.', error );
			return false;
		}
	}

	function rememberInstallPrompt() {
		try {
			window.localStorage.setItem( promptStorageKey, '1' );
		} catch ( error ) {
			console.warn( 'Could not save the app prompt preference in this browser.', error );
		}
	}

	function setDialogActionMode( canInstall ) {
		const englishLabel = canInstall ? 'Install app' : 'Show install steps';
		const amharicLabel = canInstall ? 'መተግበሪያውን ይጫኑ' : 'የመጫኛ መመሪያዎችን ይመልከቱ';
		dialogAction.setAttribute( 'data-anre-english', englishLabel );
		dialogAction.setAttribute( 'data-anre-amharic', amharicLabel );
		dialogAction.textContent = document.documentElement.lang === 'am' ? amharicLabel : englishLabel;
	}

	function showInstallInstructions() {
		previousFocus = document.activeElement;
		setDialogActionMode( Boolean( deferredInstallPrompt ) );
		installDialog.showModal();
		closeButton.focus();
	}

	dialogAction.addEventListener( 'click', function () {
		if ( ! deferredInstallPrompt ) {
			firstInstallStep.focus();
			return;
		}

		deferredInstallPrompt.prompt();
		deferredInstallPrompt.userChoice.then( function ( choice ) {
			deferredInstallPrompt = null;
			if ( 'accepted' === choice.outcome ) {
				rememberInstallPrompt();
				installDialog.close();
				installButton.hidden = true;
				return;
			}
			setDialogActionMode( false );
		} ).catch( function ( error ) {
			console.warn( 'The app installation prompt could not be completed.', error );
			deferredInstallPrompt = null;
			setDialogActionMode( false );
		} );
	} );

	installButton.addEventListener( 'click', function () {
		showInstallInstructions();
	} );

	closeButton.addEventListener( 'click', function () {
		installDialog.close();
	} );

	dismissButton.addEventListener( 'click', function () {
		installDialog.close();
	} );

	installDialog.addEventListener( 'close', function () {
		rememberInstallPrompt();
		if ( previousFocus && typeof previousFocus.focus === 'function' ) {
			previousFocus.focus();
		}
	} );

	window.addEventListener( 'beforeinstallprompt', function ( event ) {
		event.preventDefault();
		deferredInstallPrompt = event;
		installButton.hidden = false;
		setDialogActionMode( true );
	} );

	window.addEventListener( 'appinstalled', function () {
		deferredInstallPrompt = null;
		installButton.hidden = true;
		rememberInstallPrompt();
		if ( installDialog.open ) {
			installDialog.close();
		}
	} );

	document.addEventListener( 'anre-language-change', function () {
		setDialogActionMode( Boolean( deferredInstallPrompt ) );
	} );

	if ( ! isInstalled && ( document.body.classList.contains( 'home' ) || document.body.classList.contains( 'front-page' ) ) && ! hasSeenInstallPrompt() ) {
		window.setTimeout( function () {
			if ( ! installDialog.open ) {
				showInstallInstructions();
			}
		}, 900 );
	}
}() );
