=== SolveBeam IBAN Field for Gravity Forms ===
Contributors: solvebeam, remcotolsma
Tags: gravity forms, iban, sepa, bank account, validation
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds an IBAN field to Gravity Forms that checks every IBAN and stores it in the same way.

== Description ==

This plugin adds an IBAN field to Gravity Forms. A typing error in an IBAN is found while the visitor is still on the page, and every IBAN is stored in the same way.

* Checks the country, the length, the format and the check digits.
* Accepts an IBAN from all countries, from SEPA countries only, or from the countries you select.
* Accepts spaces, dots, dashes and lower case, and stores the IBAN without spaces and in capitals.
* Shows the IBAN in groups of four characters in the form, the entries and emails with all fields.
* Works with the Gravity Forms settings for required fields, no duplicates, conditional logic and custom validation messages.
* Checks the IBAN on your own server, without an external service.

The plugin checks if an IBAN is correct, not if the account exists or who owns it.

== Gravity Forms ==

This plugin is an add-on for [Gravity Forms](https://www.gravityforms.com/) and does nothing without it. Gravity Forms is a premium plugin that is sold separately, version 2.9.5 or higher is required.

This plugin is developed by SolveBeam and is not affiliated with or endorsed by Gravity Forms.

== Subscription ==

The code is open source, and a [yearly subscription](https://www.solvebeam.com/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/) pays for use, development and support. The GPL applies with or without a subscription.

== Installation ==

1. Install and activate [Gravity Forms](https://www.gravityforms.com/).
2. Upload the plugin folder to `/wp-content/plugins/` and activate the plugin.
3. Edit a form and add the IBAN field, in the group with advanced fields.
4. Choose in the field settings from which countries an IBAN is accepted.

== Frequently Asked Questions ==

= Does the plugin work with Gravity Forms IBAN Validation by Pronamic? =

Yes. Text fields with the CSS class `gf-iban-validation` keep working. Activate this plugin and deactivate Gravity Forms IBAN Validation, your forms do not have to change.

= Does the plugin check if the account exists? =

No. It checks if the IBAN is correct. Only a bank can tell if the account exists and who owns it.

= Which countries are supported? =

All countries that use the IBAN, 124 country codes in total. Choose in the field settings which countries you accept.

= How is the IBAN stored? =

Without spaces and in capitals, for example `NL91ABNA0417164300`. Exports, feeds and the merge tag of the field contain this value. The entries and the `{all_fields}` merge tag show it in groups of four characters.

= Does the plugin send data to another service? =

No.

== Screenshots ==

1. The form shows right away which IBAN is not correct.
2. The IBAN field in the form editor, with the accepted countries.
3. Every IBAN in the entry list looks the same.
4. The IBAN in the entry, in groups of four characters.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
