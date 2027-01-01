<?php
/**
 * Demo data for the screenshots.
 *
 * Creates a page with a form and a few fictitious entries. Nothing here sends
 * email or talks to another server.
 *
 * Usage, through `wp-env`:
 *
 *     wp eval-file scripts/screenshots/seed.php seed
 *     wp eval-file scripts/screenshots/seed.php clean
 *     wp eval-file scripts/screenshots/seed.php state
 *
 * The IDs and the previous option values are remembered in the
 * `solvebeam_iban_screenshots` option, `clean` removes and restores it all.
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

namespace SolveBeam\GravityFormsIbanField\Screenshots;

use GFAPI;
use GFFormDisplay;
use GFFormsModel;
use WP_CLI;

/**
 * Seed state: the IDs the screenshots need and the previous option values.
 *
 * @return array<string, mixed>
 */
function get_state(): array {
	$state = \get_option( 'solvebeam_iban_screenshots', [] );

	return \is_array( $state ) ? $state : [];
}

/**
 * Seed the form, the page and the entries.
 *
 * @return void
 */
function seed(): void {
	if ( ! \class_exists( 'GFAPI' ) ) {
		WP_CLI::error( 'Gravity Forms is not active.' );
	}

	\add_filter( 'pre_wp_mail', '__return_false' );

	$options = [
		'blogname'                   => 'Example',
		'gform_pending_installation' => 0,
		'rg_gforms_message'          => '',
		// Screenshots in English, `.wp-env.json` sets the site to Dutch.
		'WPLANG'                     => '',
	];

	$state = [ 'options' => [] ];

	foreach ( $options as $name => $value ) {
		$state['options'][ $name ] = \get_option( $name, null );

		\update_option( $name, $value );
	}

	$form_id = GFAPI::add_form(
		[
			'title'                => 'Direct debit',
			'labelPlacement'       => 'top_label',
			'descriptionPlacement' => 'below',
			'validationPlacement'  => 'below',
			'validationSummary'    => false,
			'button'               => [
				'type' => 'text',
				'text' => 'Sign up',
			],
			'fields'               => [
				[
					'id'         => 1,
					'type'       => 'text',
					'label'      => 'Account holder',
					'isRequired' => true,
					'size'       => 'large',
				],
				[
					'id'            => 2,
					'type'          => 'solvebeam_iban',
					'label'         => 'IBAN',
					'isRequired'    => true,
					'size'          => 'large',
					'description'   => 'Enter the IBAN of the account for the direct debit.',
					'ibanCountries' => 'sepa',
				],
			],
		]
	);

	if ( \is_wp_error( $form_id ) ) {
		WP_CLI::error( $form_id );
	}

	$state['form_id'] = $form_id;
	$state['page_id'] = \wp_insert_post(
		[
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Direct debit',
			'post_content' => \sprintf( '<!-- wp:shortcode -->[gravityform id="%d" title="false"]<!-- /wp:shortcode -->', $form_id ),
		]
	);

	GFFormsModel::update_grid_column_meta( $form_id, [ '1', '2', 'date_created' ] );

	$entries = [
		[ 'Emma de Vries', 'nl91 abna 0417 1643 00' ],
		[ 'Lucas Jansen', 'NL20INGB0001234567' ],
		[ 'Sophie Peeters', 'BE68 5390 0754 7034' ],
		[ 'Daan Visser', 'NL44.RABO.0123.4567.89' ],
		[ 'Julia Weber', 'DE89370400440532013000' ],
	];

	WP_CLI::log( \sprintf( '%d entries to add.', \count( $entries ) ) );

	foreach ( $entries as $index => $values ) {
		// Gravity Forms caches the submission of a form within a request.
		GFFormDisplay::$submission = [];

		$_POST = [];

		$result = GFAPI::submit_form(
			$form_id,
			[
				'input_1' => $values[0],
				'input_2' => $values[1],
			]
		);

		if ( \is_wp_error( $result ) || empty( $result['is_valid'] ) ) {
			WP_CLI::error( \sprintf( 'Entry %d (%s) is not valid: %s', $index + 1, $values[0], \wp_json_encode( $result ) ) );
		}

		$entry_id = (int) $result['entry_id'];

		// Spread the entries over the last days, the newest first.
		$date = \gmdate( 'Y-m-d H:i:s', \time() - ( \count( $entries ) - $index ) * 7 * \HOUR_IN_SECONDS );

		GFAPI::update_entry_property( $entry_id, 'date_created', $date );
		GFAPI::update_entry_property( $entry_id, 'source_url', \get_permalink( $state['page_id'] ) );
		// An address for documentation, instead of the one of this computer.
		GFAPI::update_entry_property( $entry_id, 'ip', '203.0.113.7' );

		$state['entry_id'] = $entry_id;

		WP_CLI::log( \sprintf( '[%d/%d] Entry %d (%s): added', $index + 1, \count( $entries ), $entry_id, $values[0] ) );
	}

	\update_option( 'solvebeam_iban_screenshots', $state, false );

	WP_CLI::success( \sprintf( 'Seeded form %d with %d entries.', $form_id, \count( $entries ) ) );
}

/**
 * Remove the demo data and restore the options.
 *
 * @return void
 */
function clean(): void {
	$state = get_state();

	if ( \array_key_exists( 'form_id', $state ) && \class_exists( 'GFAPI' ) ) {
		// Also deletes the entries of the form.
		GFAPI::delete_form( (int) $state['form_id'] );
	}

	if ( \array_key_exists( 'page_id', $state ) ) {
		\wp_delete_post( (int) $state['page_id'], true );
	}

	foreach ( $state['options'] ?? [] as $name => $value ) {
		if ( null === $value ) {
			\delete_option( $name );

			continue;
		}

		\update_option( $name, $value );
	}

	\delete_option( 'solvebeam_iban_screenshots' );

	WP_CLI::success( 'Removed the demo data.' );
}

/**
 * Run the command.
 *
 * @param array<int, string> $arguments Arguments.
 * @return void
 */
function run( array $arguments ): void {
	switch ( $arguments[0] ?? '' ) {
		case 'state':
			// One line of JSON, for `seedState()` in `wp.js`.
			WP_CLI::line( (string) \wp_json_encode( \array_merge( get_state(), [ 'home' => \home_url() ] ) ) );

			return;
		case 'seed':
			// Start clean, so seeding twice does not duplicate the data.
			clean();
			seed();

			return;
		case 'clean':
			clean();

			return;
		default:
			WP_CLI::error( 'Usage: wp eval-file seed.php <seed|clean|state>' );
	}
}

run( $args );
