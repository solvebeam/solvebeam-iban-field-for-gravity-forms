/**
 * Shows an IBAN in capitals and groups of four characters as soon as the
 * visitor leaves the field. The server checks the IBAN.
 */
document.addEventListener( 'focusout', ( { target } ) => {
	if ( ! target.matches?.( 'input[data-solvebeam-iban]' ) ) {
		return;
	}

	const value = target.value.replace( /[\s.-]/g, '' ).toUpperCase();

	// Anything that does not look like an IBAN stays as it was typed.
	if ( ! /^[A-Z]{2}\d{2}[A-Z\d]+$/.test( value ) ) {
		return;
	}

	const formatted = value.match( /.{1,4}/g ).join( ' ' );

	if ( formatted === target.value ) {
		return;
	}

	target.value = formatted;

	// For conditional logic and other scripts that follow the value.
	target.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	target.dispatchEvent( new Event( 'change', { bubbles: true } ) );
} );
