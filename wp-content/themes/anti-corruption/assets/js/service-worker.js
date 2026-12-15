'use strict';

const CACHE_NAME = 'anre-integrity-static-v14';
const themeUri = new URL( __ANRE_THEME_URI__ );

self.addEventListener( 'install', function ( event ) {
	event.waitUntil( self.skipWaiting() );
} );

self.addEventListener( 'activate', function ( event ) {
	event.waitUntil(
		caches.keys().then( function ( cacheNames ) {
			return Promise.all( cacheNames.map( function ( cacheName ) {
				if ( cacheName.startsWith( 'anre-integrity-static-' ) && cacheName !== CACHE_NAME ) {
					return caches.delete( cacheName );
				}
			} ) );
		} ).then( function () {
			return self.clients.claim();
		} )
	);
} );

self.addEventListener( 'fetch', function ( event ) {
	const request = event.request;
	const requestUrl = new URL( request.url );
	const themePath = themeUri.pathname.endsWith( '/' ) ? themeUri.pathname : themeUri.pathname + '/';
	const isThemeAsset = request.method === 'GET' &&
		requestUrl.origin === themeUri.origin &&
		requestUrl.pathname.startsWith( themePath ) &&
		/\.(?:css|js|png|svg|woff2?)$/i.test( requestUrl.pathname );

	if ( ! isThemeAsset ) {
		return;
	}

	event.respondWith(
		caches.match( request ).then( function ( cachedResponse ) {
			if ( cachedResponse ) {
				return cachedResponse;
			}

			return fetch( request ).then( function ( response ) {
				if ( response.ok && response.type === 'basic' ) {
					const responseCopy = response.clone();
					return caches.open( CACHE_NAME ).then( function ( cache ) {
						return cache.put( request, responseCopy ).then( function () {
							return response;
						} );
					} ).catch( function ( error ) {
						console.warn( 'Could not cache a public theme asset.', error );
						return response;
					} );
				}
				return response;
			} );
		} )
	);
} );
