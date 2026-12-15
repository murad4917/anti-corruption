( function ( $ ) {
	'use strict';

	const allowedExtensions = [ 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt' ];
	const wrapperSelector = '.anre-integrity-best-practice-files';

	function getControl( button ) {
		const wrapper = $( button ).closest( wrapperSelector );
		return {
			input: wrapper.find( '.anre-integrity-best-practice-files-value' ),
			list: wrapper.find( '.anre-integrity-best-practice-files-list' )
		};
	}

	function selectedIds( input ) {
		return input.val().split( ',' ).map( function ( value ) {
			return parseInt( value, 10 );
		} ).filter( Number.isInteger );
	}

	function updateValue( control ) {
		const ids = control.list.children( 'li' ).map( function () {
			return parseInt( $( this ).attr( 'data-attachment-id' ), 10 );
		} ).get().filter( Number.isInteger );
		control.input.val( ids.join( ',' ) ).trigger( 'change' );
	}

	$( document ).on( 'click', '.anre-integrity-best-practice-file-add', function ( event ) {
		event.preventDefault();
		const control = getControl( this );
		const frame = wp.media( {
			title: 'Add best-practice files',
			button: { text: 'Add selected files' },
			library: {
				type: [
					'application/pdf',
					'application/msword',
					'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
					'application/vnd.ms-excel',
					'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
					'text/plain',
					'text/csv'
				]
			},
			multiple: true
		} );

		frame.on( 'open', function () {
			const selection = frame.state().get( 'selection' );
			selectedIds( control.input ).forEach( function ( id ) {
				const attachment = wp.media.attachment( id );
				attachment.fetch();
				selection.add( attachment );
			} );
		} );

		frame.on( 'select', function () {
			const selected = frame.state().get( 'selection' ).toArray();
			const existing = selectedIds( control.input );

			selected.forEach( function ( attachment ) {
				const url = attachment.get( 'url' ) || '';
				const extension = url.split( '?' )[0].split( '.' ).pop().toLowerCase();
				if ( ! allowedExtensions.includes( extension ) || existing.includes( attachment.id ) ) {
					return;
				}

				const label = attachment.get( 'title' ) || attachment.get( 'filename' ) || url.split( '/' ).pop();
				const item = $( '<li>' ).attr( 'data-attachment-id', attachment.id );
				$( '<span>' ).text( label ).appendTo( item );
				$( '<button type="button" class="button-link-delete anre-integrity-best-practice-file-remove">Remove</button>' ).appendTo( item );
				control.list.append( item );
				existing.push( attachment.id );
			} );

			updateValue( control );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.anre-integrity-best-practice-file-remove', function ( event ) {
		event.preventDefault();
		const control = getControl( this );
		$( this ).closest( 'li' ).remove();
		updateValue( control );
	} );
}( jQuery ) );
