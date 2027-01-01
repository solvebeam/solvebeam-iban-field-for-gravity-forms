<?php
/**
 * Iban test
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsIbanField\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SolveBeam\GravityFormsIbanField\Iban;

/**
 * IBAN test class
 */
final class IbanTest extends TestCase {
	/**
	 * Test valid input.
	 *
	 * @param string $input  Input.
	 * @param string $value  Electronic format.
	 * @param string $format Print format.
	 * @return void
	 */
	#[DataProvider( 'provide_valid' )]
	public function test_valid( string $input, string $value, string $format ): void {
		$iban = Iban::try_from( $input );

		$this->assertNotNull( $iban );
		$this->assertSame( $value, $iban->value );
		$this->assertSame( $format, $iban->format() );
		$this->assertSame( \substr( $value, 0, 2 ), $iban->get_country_code() );
	}

	/**
	 * Provide valid input.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function provide_valid(): array {
		return [
			'electronic format' => [ 'NL91ABNA0417164300', 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'print format'      => [ 'NL91 ABNA 0417 1643 00', 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'lower case'        => [ ' nl91 abna 0417 1643 00 ', 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'dots and dashes'   => [ 'NL91.ABNA-0417-1643-00', 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'prefix'            => [ 'IBAN: NL91 ABNA 0417 1643 00', 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'no-break space'    => [ "NL91\u{00A0}ABNA\u{00A0}0417\u{00A0}1643\u{00A0}00", 'NL91ABNA0417164300', 'NL91 ABNA 0417 1643 00' ],
			'Belgium'           => [ 'BE68539007547034', 'BE68539007547034', 'BE68 5390 0754 7034' ],
			'longest'           => [ 'RU0204452560040702810412345678901', 'RU0204452560040702810412345678901', 'RU02 0445 2560 0407 0281 0412 3456 7890 1' ],
		];
	}

	/**
	 * Test invalid input.
	 *
	 * @param string $input Input.
	 * @return void
	 */
	#[DataProvider( 'provide_invalid' )]
	public function test_invalid( string $input ): void {
		$this->assertNull( Iban::try_from( $input ) );
	}

	/**
	 * Provide invalid input.
	 *
	 * @return array<string, array<int, string>>
	 */
	public static function provide_invalid(): array {
		return [
			'empty'              => [ '' ],
			'text'               => [ 'test' ],
			'wrong check digits' => [ 'NL92ABNA0417164300' ],
			'two swapped digits' => [ 'NL91ABNA0471164300' ],
			'too short'          => [ 'NL91ABNA041716430' ],
			'too long'           => [ 'NL91ABNA04171643000' ],
			'letters as digits'  => [ 'NL91ABNAO417164300' ],
			'unknown country'    => [ 'US91ABNA0417164300' ],
			'zeros'              => [ 'NL00ABNA0000000000' ],
			'old account number' => [ '417164300' ],
			'line break inside'  => [ "NL91ABNA0417164300\nNL91ABNA0417164300" ],
		];
	}

	/**
	 * Test that every country gives the same result as the php-iban library,
	 * which the Gravity Forms IBAN Validation plugin by Pronamic uses.
	 *
	 * @return void
	 */
	public function test_same_countries_as_php_iban(): void {
		// `AA` is for the "Internet IBAN", a proposal that no bank uses.
		$expected = \array_diff( \iban_countries(), [ 'AA' ] );

		\sort( $expected );

		$this->assertSame( $expected, Iban::get_country_codes() );

		foreach ( $expected as $country_code ) {
			$example = \iban_country_get_iban_example( $country_code );

			$this->assertSame( \verify_iban( $example ), null !== Iban::try_from( $example ), $example );

			foreach ( \array_keys( \str_split( $example ) ) as $position ) {
				foreach ( [ '0', '7', 'A', 'Z' ] as $character ) {
					$changed = \substr_replace( $example, $character, $position, 1 );

					$this->assertSame( \verify_iban( $changed ), null !== Iban::try_from( $changed ), $changed );
				}
			}
		}
	}

	/**
	 * Test the SEPA countries.
	 *
	 * @return void
	 */
	public function test_sepa_countries(): void {
		$expected = \array_filter( Iban::get_country_codes(), \iban_country_is_sepa( ... ) );

		$this->assertSame( \array_values( $expected ), Iban::get_sepa_country_codes() );
	}
}
