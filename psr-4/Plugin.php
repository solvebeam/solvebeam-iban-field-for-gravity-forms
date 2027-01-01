<?php
/**
 * Plugin
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsIbanField;

use GF_Field;
use GF_Field_Address;
use GF_Fields;
use GFAPI;
use GFForms;

/**
 * Plugin class
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Return instance of this class.
	 *
	 * @param string $plugin_file The plugin file.
	 * @return self A single instance of this class.
	 */
	public static function instance( string $plugin_file ): self {
		self::$instance ??= new self( $plugin_file );

		return self::$instance;
	}

	/**
	 * Construct.
	 *
	 * @param string $plugin_file The plugin file.
	 */
	private function __construct(
		/**
		 * Plugin file.
		 */
		private readonly string $plugin_file
	) {
		\add_action( 'gform_loaded', $this->gform_loaded( ... ) );
		\add_action( 'gform_enqueue_scripts', $this->gform_enqueue_scripts( ... ) );
		\add_action( 'gform_field_standard_settings', $this->gform_field_standard_settings( ... ) );
		\add_action( 'admin_enqueue_scripts', $this->admin_enqueue_scripts( ... ) );

		\add_filter( 'gform_noconflict_scripts', $this->gform_noconflict_scripts( ... ) );
		\add_filter( 'gform_tooltips', $this->gform_tooltips( ... ) );
		\add_filter( 'gform_field_validation', $this->gform_field_validation( ... ), 10, 4 );
		\add_filter( 'gform_value_pre_duplicate_check', $this->gform_value_pre_duplicate_check( ... ), 10, 2 );
		\add_filter( 'gform_save_field_value', $this->gform_save_field_value( ... ), 10, 3 );
	}

	/**
	 * Register the field type.
	 *
	 * @return void
	 */
	private function gform_loaded(): void {
		GF_Fields::register( new IbanField() );
	}

	/**
	 * Enqueue the script that formats the IBAN, only for forms with an IBAN field.
	 *
	 * @param array<string, mixed> $form Form.
	 * @return void
	 */
	private function gform_enqueue_scripts( array $form ): void {
		if ( [] === GFAPI::get_fields_by_type( $form, [ 'solvebeam_iban' ] ) ) {
			return;
		}

		$this->enqueue_script( 'solvebeam-iban-field', 'js/iban-field.js' );
	}

	/**
	 * Enqueue the script for the field settings in the form editor.
	 *
	 * @return void
	 */
	private function admin_enqueue_scripts(): void {
		if ( ! \class_exists( 'GFForms' ) || 'form_editor' !== GFForms::get_page() ) {
			return;
		}

		$this->enqueue_script( 'solvebeam-iban-field-form-editor', 'js/form-editor.js', [ 'jquery', 'gform_form_editor' ] );
	}

	/**
	 * Keep the script in the form editor if the no-conflict mode of Gravity Forms is on.
	 *
	 * @param array<int, string> $scripts Script handles.
	 * @return array<int, string>
	 */
	private function gform_noconflict_scripts( array $scripts ): array {
		$scripts[] = 'solvebeam-iban-field-form-editor';

		return $scripts;
	}

	/**
	 * Enqueue a script of this plugin.
	 *
	 * @param non-empty-string             $handle       Handle.
	 * @param string                       $path         Path in the plugin.
	 * @param array<int, non-empty-string> $dependencies Dependencies.
	 * @return void
	 */
	private function enqueue_script( string $handle, string $path, array $dependencies = [] ): void {
		\wp_enqueue_script(
			$handle,
			\plugins_url( $path, $this->plugin_file ),
			$dependencies,
			(string) \filemtime( \plugin_dir_path( $this->plugin_file ) . $path ),
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);
	}

	/**
	 * Show the setting for the accepted countries, below the field description.
	 *
	 * @param int $position Position.
	 * @return void
	 */
	private function gform_field_standard_settings( int $position ): void {
		if ( 50 !== $position ) {
			return;
		}

		$countries = $this->get_country_names();

		require __DIR__ . '/../admin/field-setting-countries.php';
	}

	/**
	 * Get the names of the countries that use the IBAN.
	 *
	 * @return array<string, string> Country names by country code.
	 */
	private function get_country_names(): array {
		$address_field = new GF_Field_Address();

		$names = $address_field->get_default_countries();

		$countries = [];

		foreach ( Iban::get_country_codes() as $code ) {
			$countries[ $code ] = (string) ( $names[ $code ] ?? $code );
		}

		\uasort( $countries, static fn( string $a, string $b ): int => \strcasecmp( \remove_accents( $a ), \remove_accents( $b ) ) );

		return $countries;
	}

	/**
	 * Add the tooltip of the setting.
	 *
	 * @param array<string, string> $tooltips Tooltips.
	 * @return array<string, string>
	 */
	private function gform_tooltips( array $tooltips ): array {
		$tooltips['solvebeam_iban_countries'] = \sprintf(
			'<strong>%s</strong>%s',
			\esc_html__( 'Accepted countries', 'solvebeam-iban-field-for-gravity-forms' ),
			\esc_html__( 'Choose from which countries an IBAN is accepted. Choose SEPA if you collect by SEPA direct debit, for example.', 'solvebeam-iban-field-for-gravity-forms' )
		);

		return $tooltips;
	}

	/**
	 * Validate fields with the `gf-iban-validation` CSS class.
	 *
	 * @link https://docs.gravityforms.com/gform_field_validation/
	 * @param array<string, mixed> $result Validation result.
	 * @param mixed                $value  Value.
	 * @param mixed                $form   Form.
	 * @param mixed                $field  Field.
	 * @return array<string, mixed>
	 */
	private function gform_field_validation( array $result, mixed $value, mixed $form, mixed $field ): array {
		if ( ! $this->has_css_class( $field ) || empty( $result['is_valid'] ) ) {
			return $result;
		}

		if ( \in_array( $value, [ null, '', [] ], true ) ) {
			return $result;
		}

		if ( ! \is_string( $value ) || null === Iban::try_from( $value ) ) {
			$result['is_valid'] = false;

			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Gravity Forms field property.
			$result['message'] = empty( $field->errorMessage ) ? \esc_html__( 'Please enter a valid IBAN.', 'solvebeam-iban-field-for-gravity-forms' ) : $field->errorMessage;
		}

		return $result;
	}

	/**
	 * Compare an IBAN with the existing entries in the way it is stored.
	 *
	 * @param mixed $value Value.
	 * @param mixed $field Field.
	 * @return mixed
	 */
	private function gform_value_pre_duplicate_check( mixed $value, mixed $field ): mixed {
		return $this->normalize( $value, $field );
	}

	/**
	 * Store an IBAN without spaces and in capitals.
	 *
	 * @link https://docs.gravityforms.com/gform_save_field_value/
	 * @param mixed $value Value.
	 * @param mixed $entry Entry.
	 * @param mixed $field Field, Gravity Forms can pass `null`, for example through `GFAPI::update_entry_field()`.
	 * @return mixed
	 */
	private function gform_save_field_value( mixed $value, mixed $entry, mixed $field ): mixed {
		return $this->normalize( $value, $field );
	}

	/**
	 * Normalize the value of an IBAN field, other values than a valid IBAN stay as they are.
	 *
	 * @param mixed $value Value.
	 * @param mixed $field Field.
	 * @return mixed
	 */
	private function normalize( mixed $value, mixed $field ): mixed {
		if ( ! \is_string( $value ) ) {
			return $value;
		}

		if ( ! $field instanceof IbanField && ! $this->has_css_class( $field ) ) {
			return $value;
		}

		return Iban::try_from( $value )->value ?? $value;
	}

	/**
	 * Check if a field of another type has the `gf-iban-validation` CSS class.
	 *
	 * This is how the Gravity Forms IBAN Validation plugin by Pronamic works.
	 *
	 * @param mixed $field Field.
	 * @return bool
	 */
	private function has_css_class( mixed $field ): bool {
		if ( ! $field instanceof GF_Field || $field instanceof IbanField ) {
			return false;
		}

		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Gravity Forms field property.
		$css_class = $field->cssClass;

		return \is_string( $css_class ) && \str_contains( $css_class, 'gf-iban-validation' );
	}
}
