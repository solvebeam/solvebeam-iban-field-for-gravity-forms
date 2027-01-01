<?php
/**
 * IBAN field
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsIbanField;

use GF_Field;
use GF_Field_Text;
use WP_HTML_Tag_Processor;

/**
 * IBAN field class
 *
 * @property string|null        $ibanCountries    Accepted countries: `sepa`, `selected`, or empty for all.
 * @property array<string>|null $ibanCountryCodes Accepted country codes, if `$ibanCountries` is `selected`.
 */
final class IbanField extends GF_Field_Text {
	/**
	 * Type.
	 *
	 * @var string
	 */
	public $type = 'solvebeam_iban';

	/**
	 * Get the field title in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return \esc_attr__( 'IBAN', 'solvebeam-iban-field-for-gravity-forms' );
	}

	/**
	 * Get the field description in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_field_description() {
		return \esc_attr__( 'Allows users to enter an IBAN, which is checked before the form is submitted.', 'solvebeam-iban-field-for-gravity-forms' );
	}

	/**
	 * Get the field icon in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--credit-card';
	}

	/**
	 * Get the field button in the form editor.
	 *
	 * @return array<string, string>
	 */
	public function get_form_editor_button() {
		return [
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title(),
		];
	}

	/**
	 * Get the field settings in the form editor.
	 *
	 * @return array<int, string>
	 */
	public function get_form_editor_field_settings() {
		return [
			'conditional_logic_field_setting',
			'prepopulate_field_setting',
			'error_message_setting',
			'label_setting',
			'label_placement_setting',
			'admin_label_setting',
			'size_setting',
			'rules_setting',
			'visibility_setting',
			'duplicate_setting',
			'default_value_setting',
			'placeholder_setting',
			'description_setting',
			'css_class_setting',
			'solvebeam_iban_countries_setting',
		];
	}

	/**
	 * Get the script with the default values for a new field in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		return \sprintf(
			'function SetDefaultValues_%s( field ) { field.label = %s; return field; }',
			$this->type,
			\wp_json_encode( $this->get_form_editor_field_title() )
		);
	}

	/**
	 * Get the field input.
	 *
	 * @param array<string, mixed>      $form  Form.
	 * @param mixed                     $value Value.
	 * @param array<string, mixed>|null $entry Entry.
	 * @return string
	 */
	public function get_field_input( $form, $value = '', $entry = null ) {
		$processor = new WP_HTML_Tag_Processor( parent::get_field_input( $form, self::format( $value ), $entry ) );

		if ( $processor->next_tag( 'input' ) ) {
			$processor->set_attribute( 'data-solvebeam-iban', true );
			$processor->set_attribute( 'autocapitalize', 'characters' );
			$processor->set_attribute( 'autocomplete', 'off' );
			$processor->set_attribute( 'spellcheck', 'false' );
		}

		return $processor->get_updated_html();
	}

	/**
	 * Get the `aria-describedby` attribute.
	 *
	 * The text field refers to a hint that only exists for post tags.
	 *
	 * @param array<int, string> $extra_ids Extra IDs.
	 * @return string
	 */
	public function get_aria_describedby( $extra_ids = [] ) {
		return GF_Field::get_aria_describedby( $extra_ids );
	}

	/**
	 * Validate.
	 *
	 * @param mixed                $value Value.
	 * @param array<string, mixed> $form  Form.
	 * @return void
	 */
	public function validate( $value, $form ) {
		if ( ! \is_string( $value ) || '' === \trim( $value ) ) {
			return;
		}

		$iban = Iban::try_from( $value );

		if ( null === $iban ) {
			$this->fail( \__( 'Please enter a valid IBAN.', 'solvebeam-iban-field-for-gravity-forms' ) );

			return;
		}

		if ( ! \in_array( $iban->get_country_code(), $this->get_accepted_country_codes(), true ) ) {
			$this->fail( \__( 'An IBAN from this country is not accepted.', 'solvebeam-iban-field-for-gravity-forms' ) );
		}
	}

	/**
	 * Get the value for the entry list.
	 *
	 * @param mixed                $value    Value.
	 * @param array<string, mixed> $entry    Entry.
	 * @param string               $field_id Field ID.
	 * @param array<mixed>         $columns  Columns.
	 * @param array<string, mixed> $form     Form.
	 * @return string
	 */
	public function get_value_entry_list( $value, $entry, $field_id, $columns, $form ) {
		return parent::get_value_entry_list( self::format( $value ), $entry, $field_id, $columns, $form );
	}

	/**
	 * Get the value for the entry detail page and the `{all_fields}` merge tag.
	 *
	 * @param mixed  $value    Value.
	 * @param mixed  $entry    Entry, or the currency in older versions of Gravity Forms.
	 * @param bool   $use_text Use the choice text.
	 * @param string $format   Format: `html`, `text` or `url`.
	 * @param string $media    Media: `screen` or `email`.
	 * @return string
	 */
	public function get_value_entry_detail( $value, $entry = [], $use_text = false, $format = 'html', $media = 'screen' ) {
		return parent::get_value_entry_detail( self::format( $value ), $entry, $use_text, $format, $media );
	}

	/**
	 * Sanitize the field settings.
	 *
	 * @return void
	 */
	public function sanitize_settings() {
		parent::sanitize_settings();

		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Gravity Forms field properties.
		$this->ibanCountries    = \in_array( $this->ibanCountries, [ 'sepa', 'selected' ], true ) ? $this->ibanCountries : '';
		$this->ibanCountryCodes = \array_values( \array_intersect( Iban::get_country_codes(), (array) $this->ibanCountryCodes ) );
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}

	/**
	 * Get the accepted country codes.
	 *
	 * @return array<int, string>
	 */
	private function get_accepted_country_codes(): array {
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Gravity Forms field properties.
		if ( 'sepa' === $this->ibanCountries ) {
			return Iban::get_sepa_country_codes();
		}

		if ( 'selected' === $this->ibanCountries && [] !== (array) $this->ibanCountryCodes ) {
			return \array_values( (array) $this->ibanCountryCodes );
		}
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		return Iban::get_country_codes();
	}

	/**
	 * Fail the validation, with the custom message of the field if it has one.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function fail( string $message ): void {
		$this->failed_validation = true;

		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Gravity Forms field property.
		$this->validation_message = empty( $this->errorMessage ) ? \esc_html( $message ) : $this->errorMessage;
	}

	/**
	 * Format a value in groups of four characters, other values than a valid IBAN stay as they are.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	private static function format( mixed $value ): mixed {
		if ( ! \is_string( $value ) ) {
			return $value;
		}

		return Iban::try_from( $value )?->format() ?? $value;
	}
}
