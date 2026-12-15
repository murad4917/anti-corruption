( function ( $ ) {
	'use strict';

	const allowedExtensions = [ 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt' ];

	function getControl() {
		const box = $( '#anre-integrity-manual-files' );
		return {
			box: box,
			input: box.find( '.anre-integrity-manual-files-value' ),
			list: box.find( '.anre-integrity-manual-files-list' )
		};
	}

	function getSelectedIds( input ) {
		return input.val().split( ',' ).map( function ( id ) {
			return parseInt( id, 10 );
		} ).filter( Number.isInteger );
	}

	function updateValue( control ) {
		const ids = control.list.children( 'li' ).map( function () {
			return parseInt( $( this ).attr( 'data-attachment-id' ), 10 );
		} ).get().filter( Number.isInteger );
		control.input.val( ids.join( ',' ) ).trigger( 'change' );
	}

	$( document ).on( 'click', '.anre-integrity-manual-file-add', function ( event ) {
		event.preventDefault();
		const control = getControl();
		const frame = wp.media( {
			title: 'Add best-practice downloads',
			button: { text: 'Add selected files' },
			multiple: true
		} );

		frame.on( 'open', function () {
			const selection = frame.state().get( 'selection' );
			getSelectedIds( control.input ).forEach( function ( id ) {
				const attachment = wp.media.attachment( id );
				attachment.fetch();
				selection.add( attachment );
			} );
		} );

		frame.on( 'select', function () {
			const selection = frame.state().get( 'selection' ).toArray();
			const existingIds = getSelectedIds( control.input );

			selection.forEach( function ( attachment ) {
				const url = attachment.get( 'url' ) || '';
				const extension = url.split( '?' )[0].split( '.' ).pop().toLowerCase();
				if ( ! allowedExtensions.includes( extension ) || existingIds.includes( attachment.id ) ) {
					return;
				}

				const name = attachment.get( 'title' ) || attachment.get( 'filename' ) || url.split( '/' ).pop();
				const item = $( '<li>' ).attr( 'data-attachment-id', attachment.id );
				$( '<span>' ).text( name ).appendTo( item );
				$( '<button type="button" class="button-link-delete anre-integrity-manual-file-remove">Remove</button>' ).appendTo( item );
				control.list.append( item );
				existingIds.push( attachment.id );
			} );

			updateValue( control );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.anre-integrity-manual-file-remove', function ( event ) {
		event.preventDefault();
		const control = getControl();
		$( this ).closest( 'li' ).remove();
		updateValue( control );
	} );
}( jQuery ) );
