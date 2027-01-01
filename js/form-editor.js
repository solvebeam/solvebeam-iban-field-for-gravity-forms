/* global jQuery, SetFieldProperty */

// The setting for the accepted countries in the form editor.
( ( $ ) => {
	const countries = document.getElementById( 'solvebeam-iban-countries' );
	const list = document.getElementById( 'solvebeam-iban-country-codes' );

	if ( ! countries || ! list ) {
		return;
	}

	const checkboxes = [ ...list.querySelectorAll( 'input' ) ];

	const toggle = () => {
		list.style.display = 'selected' === countries.value ? '' : 'none';
	};

	countries.addEventListener( 'change', () => {
		SetFieldProperty( 'ibanCountries', countries.value );
		toggle();
	} );

	list.addEventListener( 'change', () => {
		SetFieldProperty(
			'ibanCountryCodes',
			checkboxes
				.filter( ( { checked } ) => checked )
				.map( ( { value } ) => value )
		);
	} );

	$( document ).on( 'gform_load_field_settings', ( event, field ) => {
		const codes = field.ibanCountryCodes ?? [];

		countries.value = field.ibanCountries ?? '';

		checkboxes.forEach( ( checkbox ) => {
			checkbox.checked = codes.includes( checkbox.value );
		} );

		toggle();
	} );
} )( jQuery );
