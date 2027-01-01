<?php
/**
 * IBAN
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsIbanField;

/**
 * IBAN class
 *
 * Immutable value object for a valid IBAN.
 */
final readonly class Iban {
	/**
	 * Construct.
	 *
	 * @param string $value IBAN in electronic format, without spaces.
	 */
	private function __construct(
		/**
		 * IBAN in electronic format, without spaces.
		 */
		public string $value
	) {
	}

	/**
	 * Create an IBAN from user input, such as `nl91 abna 0417 1643 00`.
	 *
	 * @param string $input Input.
	 * @return self|null IBAN, or null if the input is not a valid IBAN.
	 */
	public static function try_from( string $input ): ?self {
		$value = \strtoupper( \trim( $input ) );
		$value = (string) \preg_replace( '/^IBAN/', '', $value );
		$value = (string) \preg_replace( '/[^A-Z0-9]/', '', $value );

		$structure = self::get_structures()[ \substr( $value, 0, 2 ) ] ?? null;

		if ( null === $structure ) {
			return null;
		}

		if ( 1 !== \preg_match( self::get_pattern( $structure ), \substr( $value, 2 ) ) ) {
			return null;
		}

		if ( ! self::has_valid_check_digits( $value ) ) {
			return null;
		}

		return new self( $value );
	}

	/**
	 * Get the ISO 3166-1 alpha-2 country code.
	 *
	 * @return string
	 */
	public function get_country_code(): string {
		return \substr( $this->value, 0, 2 );
	}

	/**
	 * Get the IBAN in print format, in groups of four characters.
	 *
	 * @return string
	 */
	public function format(): string {
		return \implode( ' ', \str_split( $this->value, 4 ) );
	}

	/**
	 * Get the codes of all countries that use the IBAN.
	 *
	 * @return array<int, string>
	 */
	public static function get_country_codes(): array {
		return \array_keys( self::get_structures() );
	}

	/**
	 * Get the country codes in IBANs of the Single Euro Payments Area.
	 *
	 * Guernsey, Jersey and the Isle of Man use `GB`.
	 *
	 * @link https://www.europeanpaymentscouncil.eu/document-library/other/epc-list-sepa-scheme-countries
	 * @return array<int, string>
	 */
	public static function get_sepa_country_codes(): array {
		return \explode( ' ', 'AD AL AT AX BE BG BL CH CY CZ DE DK EE ES FI FR GB GF GI GP GR HR HU IE IS IT LI LT LU LV MC MD ME MF MK MQ MT NL NO PL PM PT RE RO RS SE SI SK SM VA YT' );
	}

	/**
	 * Get the regular expression for the part after the country code.
	 *
	 * @param string $structure Structure, see `get_structures()`.
	 * @return string
	 */
	private static function get_pattern( string $structure ): string {
		$pattern = (string) \preg_replace( '/(\d+)([nac])/', '[$2]{$1}', $structure );

		$pattern = \strtr(
			$pattern,
			[
				'[n]' => '[0-9]',
				'[a]' => '[A-Z]',
				'[c]' => '[A-Z0-9]',
			]
		);

		return '/^[0-9]{2}' . $pattern . '$/D';
	}

	/**
	 * Check the check digits with MOD 97-10, in steps to stay within the integer size.
	 *
	 * @param string $value IBAN in electronic format.
	 * @return bool
	 */
	private static function has_valid_check_digits( string $value ): bool {
		// `00`, `01` and `99` can pass the calculation, but are never issued: check digits run from 02 to 98.
		if ( \in_array( \substr( $value, 2, 2 ), [ '00', '01', '99' ], true ) ) {
			return false;
		}

		$remainder = 0;

		foreach ( \str_split( \substr( $value, 4 ) . \substr( $value, 0, 4 ) ) as $character ) {
			// The letters A to Z count as 10 to 35.
			$number = (int) \base_convert( $character, 36, 10 );

			$remainder = ( $remainder * ( $number > 9 ? 100 : 10 ) + $number ) % 97;
		}

		return 1 === $remainder;
	}

	/**
	 * Get the structure of the account number (BBAN) per country.
	 *
	 * Every part is a length with a type, as in the SWIFT IBAN Registry: `n` for
	 * digits, `a` for letters and `c` for both. Adjacent parts of the same type
	 * are combined. Countries that are not in the registry, but do issue IBANs,
	 * are included too.
	 *
	 * @link https://www.swift.com/standards/data-standards/iban-international-bank-account-number
	 * @return array<string, string>
	 */
	private static function get_structures(): array {
		return [
			'AD' => '8n12c',
			'AE' => '19n',
			'AL' => '8n16c',
			'AO' => '21n',
			'AT' => '16n',
			'AX' => '14n',
			'AZ' => '4a20c',
			'BA' => '16n',
			'BE' => '12n',
			'BF' => '2a22n',
			'BG' => '4a6n8c',
			'BH' => '4a14c',
			'BI' => '23n',
			'BJ' => '2a22n',
			'BL' => '10n11c2n',
			'BR' => '8c15n2c',
			'BY' => '4c4n16c',
			'CF' => '23n',
			'CG' => '23n',
			'CH' => '5n12c',
			'CI' => '2a22n',
			'CM' => '23n',
			'CR' => '18n',
			'CV' => '21n',
			'CY' => '8n16c',
			'CZ' => '20n',
			'DE' => '18n',
			'DJ' => '23n',
			'DK' => '14n',
			'DO' => '4c20n',
			'DZ' => '20n',
			'EE' => '16n',
			'EG' => '25n',
			'ES' => '20n',
			'FI' => '14n',
			'FK' => '2a12n',
			'FO' => '14n',
			'FR' => '10n11c2n',
			'GA' => '23n',
			'GB' => '4a14n',
			'GE' => '2a16n',
			'GF' => '10n11c2n',
			'GI' => '4a15c',
			'GL' => '14n',
			'GP' => '10n11c2n',
			'GQ' => '23n',
			'GR' => '7n16c',
			'GT' => '24c',
			'GW' => '2a22n',
			'HN' => '4a20c',
			'HR' => '17n',
			'HU' => '24n',
			'IE' => '4a14n',
			'IL' => '19n',
			'IQ' => '4a15n',
			'IR' => '22n',
			'IS' => '22n',
			'IT' => '1a10n12c',
			'JO' => '4a4n18c',
			'KM' => '10n11c2n',
			'KW' => '4a22c',
			'KZ' => '3n13c',
			'LB' => '4n20c',
			'LC' => '4a24c',
			'LI' => '5n12c',
			'LT' => '16n',
			'LU' => '3n13c',
			'LV' => '4a13c',
			'LY' => '21n',
			'MA' => '24n',
			'MC' => '10n11c2n',
			'MD' => '20c',
			'ME' => '18n',
			'MF' => '10n11c2n',
			'MG' => '23n',
			'MK' => '3n10c2n',
			'ML' => '2a22n',
			'MN' => '16n',
			'MQ' => '10n11c2n',
			'MR' => '23n',
			'MT' => '4a5n18c',
			'MU' => '4a19n3a',
			'MZ' => '21n',
			'NC' => '10n11c2n',
			'NE' => '2a22n',
			'NI' => '4a20n',
			'NL' => '4a10n',
			'NO' => '11n',
			'OM' => '3n16c',
			'PF' => '10n11c2n',
			'PK' => '4a16c',
			'PL' => '24n',
			'PM' => '10n11c2n',
			'PS' => '4a21c',
			'PT' => '21n',
			'QA' => '4a21c',
			'RE' => '10n11c2n',
			'RO' => '4a16c',
			'RS' => '18n',
			'RU' => '14n15c',
			'SA' => '2n18c',
			'SC' => '4a20n3a',
			'SD' => '14n',
			'SE' => '20n',
			'SI' => '15n',
			'SK' => '20n',
			'SM' => '1a10n12c',
			'SN' => '2a22n',
			'SO' => '19n',
			'ST' => '21n',
			'SV' => '4a20n',
			'TD' => '23n',
			'TF' => '10n11c2n',
			'TG' => '2a22n',
			'TL' => '19n',
			'TN' => '20n',
			'TR' => '6n16c',
			'UA' => '6n19c',
			'VA' => '18n',
			'VG' => '4a16n',
			'WF' => '10n11c2n',
			'XK' => '16n',
			'YE' => '4a4n18c',
			'YT' => '10n11c2n',
		];
	}
}
