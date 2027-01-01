<?php
/**
 * SolveBeam IBAN Field for Gravity Forms
 *
 * @author    SolveBeam
 * @copyright 2027 SolveBeam
 * @license   GPL-2.0-or-later
 * @package   SolveBeam\GravityFormsIbanField
 *
 * @wordpress-plugin
 * Plugin Name:       SolveBeam IBAN Field for Gravity Forms
 * Plugin URI:        https://www.solvebeam.com/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/
 * Description:       Adds an IBAN field to Gravity Forms that checks the country, length, format and check digits, and stores every IBAN in the same way.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.4
 * Requires Plugins:  gravityforms
 * Author:            SolveBeam
 * Author URI:        https://www.solvebeam.com/
 * Text Domain:       solvebeam-iban-field-for-gravity-forms
 * Domain Path:       /languages/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub URI:        https://github.com/solvebeam/solvebeam-iban-field-for-gravity-forms
 */

declare(strict_types=1);

namespace SolveBeam\GravityFormsIbanField;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function (): void {
	$autoload_path = __DIR__ . '/vendor/autoload_packages.php';

	if ( \file_exists( $autoload_path ) ) {
		require_once $autoload_path;
	}

	Plugin::instance( __FILE__ );
} )();
