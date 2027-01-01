<?php
/**
 * Field setting for the accepted countries
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 *
 * @var array<string, string> $countries Country names by country code.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<li class="solvebeam_iban_countries_setting field_setting">
	<label for="solvebeam-iban-countries" class="section_label">
		<?php

		\esc_html_e( 'Accepted countries', 'solvebeam-iban-field-for-gravity-forms' );

		\gform_tooltip( 'solvebeam_iban_countries' );

		?>
	</label>

	<select id="solvebeam-iban-countries">
		<option value=""><?php \esc_html_e( 'All countries', 'solvebeam-iban-field-for-gravity-forms' ); ?></option>
		<option value="sepa"><?php \esc_html_e( 'SEPA countries', 'solvebeam-iban-field-for-gravity-forms' ); ?></option>
		<option value="selected"><?php \esc_html_e( 'Selected countries', 'solvebeam-iban-field-for-gravity-forms' ); ?></option>
	</select>

	<fieldset id="solvebeam-iban-country-codes" style="display: none; max-height: 220px; margin-top: 12px; overflow-y: auto;">
		<legend class="screen-reader-text"><?php \esc_html_e( 'Selected countries', 'solvebeam-iban-field-for-gravity-forms' ); ?></legend>

		<?php foreach ( $countries as $country_code => $country_name ) : ?>

			<div>
				<input type="checkbox" id="solvebeam-iban-country-<?php echo \esc_attr( $country_code ); ?>" value="<?php echo \esc_attr( $country_code ); ?>">
				<label for="solvebeam-iban-country-<?php echo \esc_attr( $country_code ); ?>" class="inline"><?php echo \esc_html( $country_name ); ?></label>
			</div>

		<?php endforeach; ?>
	</fieldset>
</li>
