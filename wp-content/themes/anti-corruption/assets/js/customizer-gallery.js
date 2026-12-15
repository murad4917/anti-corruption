( function ( $ ) {
	'use strict';

	function renderPreview( control, attachments ) {
		const preview = control.find( '.anre-integrity-gallery-preview' );
		preview.empty();

		attachments.forEach( function ( attachment ) {
			const sizes = attachment.get( 'sizes' ) || {};
			const imageUrl = sizes.thumbnail ? sizes.thumbnail.url : attachment.get( 'url' );
			$( '<img>' )
				.attr( 'src', imageUrl )
				.attr( 'alt', attachment.get( 'alt' ) || '' )
				.appendTo( preview );
		} );
	}

	$( document ).on( 'click', '.anre-integrity-gallery-select', function ( event ) {
		event.preventDefault();

		const control = $( this ).closest( '.customize-control' );
		const input = control.find( '.anre-integrity-gallery-value' );
		const frame = wp.media( {
			title: 'Choose hero slideshow images',
			button: { text: 'Use selected images' },
			library: { type: 'image' },
			multiple: true
		} );

		frame.on( 'open', function () {
			const selection = frame.state().get( 'selection' );
			const ids = input.val().split( ',' ).filter( Boolean );

			selection.reset();
			ids.forEach( function ( id ) {
				const attachment = wp.media.attachment( id );
				attachment.fetch();
				selection.add( attachment );
			} );
		} );

		frame.on( 'select', function () {
			const attachments = frame.state().get( 'selection' ).toArray();
			const selected = attachments.slice( 0, 8 );
			input.val( selected.map( function ( attachment ) {
				return attachment.id;
			} ).join( ',' ) ).trigger( 'change' );
			renderPreview( control, selected );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.anre-integrity-gallery-clear', function ( event ) {
		event.preventDefault();
		const control = $( this ).closest( '.customize-control' );
		control.find( '.anre-integrity-gallery-value' ).val( '' ).trigger( 'change' );
		control.find( '.anre-integrity-gallery-preview' ).empty();
	} );

	function addVideoPicker() {
		const videoControl = $( '#customize-control-anre_integrity_hero_video' );
		const videoInput = videoControl.find( 'input' );
		if ( ! videoInput.length || videoControl.find( '.anre-integrity-video-select' ).length ) {
			return false;
		}

		const videoButton = $( '<button type="button" class="button button-secondary">Choose video</button>' );
		videoButton.addClass( 'anre-integrity-video-select' );
		videoInput.after( videoButton );
		videoButton.on( 'click', function ( event ) {
			event.preventDefault();
			const frame = wp.media( {
				title: 'Choose a hero background video',
				button: { text: 'Use this video' },
				library: { type: 'video' },
				multiple: false
			} );

			frame.on( 'select', function () {
				const attachment = frame.state().get( 'selection' ).first();
				if ( attachment ) {
					videoInput.val( attachment.get( 'url' ) ).trigger( 'change' );
				}
			} );

			frame.open();
		} );
		return true;
	}

	if ( ! addVideoPicker() ) {
		const videoControlObserver = new MutationObserver( function () {
			if ( addVideoPicker() ) {
				videoControlObserver.disconnect();
			}
		} );
		videoControlObserver.observe( document.body, { childList: true, subtree: true } );
	}
}( jQuery ) );
