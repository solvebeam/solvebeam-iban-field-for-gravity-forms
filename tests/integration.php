<?php
/**
 * Integration test with Gravity Forms
 *
 * Adds a form, submits it with valid and invalid values, and deletes it again.
 * Only for a local environment, `npm run test:integration` runs it in `wp-env`.
 * Without `strict_types`, because `wp eval-file` does not support it.
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

namespace SolveBeam\GravityFormsIbanField\Tests;

use GFAPI;
use GFCommon;
use GFFormDisplay;
use GFFormsModel;
use SolveBeam\GravityFormsIbanField\IbanField;
use WP_CLI;

if ( 'local' !== \wp_get_environment_type() ) {
	WP_CLI::error( 'Only for a local environment.' );
}

\add_filter( 'pre_wp_mail', '__return_true' );

// The messages below are in English, `.wp-env.json` sets the site to Dutch.
\switch_to_locale( 'en_US' );

$failures = 0;
$number   = 0;

$check = static function ( string $description, mixed $expected, mixed $actual ) use ( &$failures, &$number ): void {
	++$number;

	if ( $expected === $actual ) {
		WP_CLI::log( \sprintf( '[%d] OK: %s', $number, $description ) );

		return;
	}

	++$failures;

	WP_CLI::warning( \sprintf( '[%d] Failed: %s, expected %s, got %s', $number, $description, \wp_json_encode( $expected ), \wp_json_encode( $actual ) ) );
};

$submit = static function ( int $form_id, array $values ): array {
	// Within a request, Gravity Forms keeps the submission and the fields, with their validation result.
	GFFormDisplay::$submission = [];
	GFFormsModel::flush_current_forms();

	$_POST = [];

	$result = GFAPI::submit_form( $form_id, $values );

	if ( \is_wp_error( $result ) ) {
		WP_CLI::error( $result );
	}

	return $result;
};

$form_id = GFAPI::add_form(
	[
		'title'  => 'IBAN integration test',
		'fields' => [
			[
				'id'         => 1,
				'type'       => 'solvebeam_iban',
				'label'      => 'IBAN',
				'isRequired' => true,
			],
			[
				'id'            => 2,
				'type'          => 'solvebeam_iban',
				'label'         => 'SEPA',
				'ibanCountries' => 'sepa',
			],
			[
				'id'               => 3,
				'type'             => 'solvebeam_iban',
				'label'            => 'Netherlands',
				'ibanCountries'    => 'selected',
				'ibanCountryCodes' => [ 'NL' ],
				'errorMessage'     => 'Only Dutch.',
			],
			[
				'id'       => 4,
				'type'     => 'text',
				'label'    => 'CSS class',
				'cssClass' => 'wide gf-iban-validation',
			],
			[
				'id'           => 5,
				'type'         => 'solvebeam_iban',
				'label'        => 'Unique',
				'noDuplicates' => true,
			],
			[
				'id'    => 6,
				'type'  => 'text',
				'label' => 'Plain text',
			],
		],
	]
);

$form  = GFAPI::get_form( $form_id );
$valid = 'nl91 abna 0417 1643 00';

$check( 'Field type is registered', true, $form['fields'][0] instanceof IbanField );

$result = $submit( $form_id, [ 'input_1' => '' ] );
$check( 'Required field', [ 1 ], \array_keys( $result['validation_messages'] ?? [] ) );

$result = $submit( $form_id, [ 'input_1' => 'NL92 ABNA 0417 1643 00' ] );
$check( 'Wrong check digits', 'Please enter a valid IBAN.', $result['validation_messages'][1] ?? null );

$result = $submit( $form_id, [ 'input_1' => 'TR330006100519786457841326' ] );
$check( 'All countries', true, $result['is_valid'] );

$result = $submit(
	$form_id,
	[
		'input_1' => $valid,
		'input_2' => 'TR330006100519786457841326',
		'input_3' => 'BE68539007547034',
		'input_4' => 'NL92ABNA0417164300',
		'input_6' => 'NL92ABNA0417164300',
	]
);
$check( 'Outside SEPA', 'An IBAN from this country is not accepted.', $result['validation_messages'][2] ?? null );
$check( 'Custom message for another country', 'Only Dutch.', $result['validation_messages'][3] ?? null );
$check( 'CSS class', 'Please enter a valid IBAN.', $result['validation_messages'][4] ?? null );
$check( 'Plain text is left alone', false, isset( $result['validation_messages'][6] ) );

$result = $submit(
	$form_id,
	[
		'input_1' => $valid,
		'input_2' => 'BE68 5390 0754 7034',
		'input_3' => $valid,
		'input_4' => $valid,
		'input_5' => $valid,
		'input_6' => $valid,
	]
);
$check( 'Valid submission', [], $result['validation_messages'] ?? [] );

$entry = GFAPI::get_entry( $result['entry_id'] ?? 0 );
$check( 'Stored without spaces', 'NL91ABNA0417164300', $entry['1'] ?? null );
$check( 'CSS class stored without spaces', 'NL91ABNA0417164300', $entry['4'] ?? null );
$check( 'Plain text stored as typed', $valid, $entry['6'] ?? null );

$merge = static fn( string $text ): string => GFCommon::replace_variables( $text, $form, $entry, false, true, false, 'text' );
$check( 'Merge tag for other systems', 'NL91ABNA0417164300', $merge( '{IBAN:1}' ) );
$check( 'All fields in groups of four', true, \str_contains( $merge( '{all_fields}' ), 'NL91 ABNA 0417 1643 00' ) );
$check( 'Entry list in groups of four', 'NL91 ABNA 0417 1643 00', $form['fields'][0]->get_value_entry_list( $entry['1'], $entry, '1', [], $form ) );
$check( 'Export', 'NL91ABNA0417164300', $form['fields'][0]->get_value_export( $entry, '1' ) );

$result = $submit(
	$form_id,
	[
		'input_1' => $valid,
		'input_5' => 'NL91-ABNA-0417-1643-00',
	]
);
$check( 'Duplicate in another notation', [ 5 ], \array_keys( $result['validation_messages'] ?? [] ) );

GFAPI::update_entry_field( $entry['id'], '2', 'be68 5390 0754 7034' );
$check( 'Update through the API', 'BE68539007547034', GFAPI::get_entry( $entry['id'] )['2'] );

$html = $form['fields'][0]->get_field_input( $form, 'NL91ABNA0417164300' );
$check( 'Input shows groups of four', true, \str_contains( $html, 'NL91 ABNA 0417 1643 00' ) );
$check( 'Input escapes other values', false, \str_contains( $form['fields'][0]->get_field_input( $form, '"><script>' ), '<script>' ) );

GFAPI::delete_form( $form_id );

if ( $failures > 0 ) {
	WP_CLI::error( \sprintf( '%d of %d checks failed.', $failures, $number ) );
}

WP_CLI::success( \sprintf( '%d checks passed.', $number ) );
