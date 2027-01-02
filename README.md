# SolveBeam IBAN Field for Gravity Forms

[![Latest release](https://img.shields.io/github/v/release/solvebeam/solvebeam-iban-field-for-gravity-forms?label=Release)](https://github.com/solvebeam/solvebeam-iban-field-for-gravity-forms/releases/latest)
[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![WordPress 7.0+](https://img.shields.io/badge/WordPress-7.0%2B-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

Adds an IBAN field to Gravity Forms that checks the country, length, format and check digits, and stores every IBAN in the same way.

[Download the latest version](https://github.com/solvebeam/solvebeam-iban-field-for-gravity-forms/releases/latest) or read more on [solvebeam.com](https://www.solvebeam.com/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/) (English) or [solvebeam.nl](https://www.solvebeam.nl/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/) (Dutch).

## Subscription

The code is open source, and a yearly subscription pays for use, development and support. It costs € 40 a year for one website, excluding VAT, and is available on [solvebeam.com](https://www.solvebeam.com/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/) and [solvebeam.nl](https://www.solvebeam.nl/wordpress/plugins/solvebeam-iban-field-for-gravity-forms/). The GPL applies with or without a subscription.

## Screenshots

| | |
|---|---|
| ![The form shows right away which IBAN is not correct](.wordpress-org/screenshot-1.png) | ![The IBAN field in the form editor, with the accepted countries](.wordpress-org/screenshot-2.png) |
| ![Every IBAN in the entry list looks the same](.wordpress-org/screenshot-3.png) | ![The IBAN in the entry, in groups of four characters](.wordpress-org/screenshot-4.png) |

## What it does

- Adds the field type **IBAN** to the advanced fields of Gravity Forms.
- Checks the country, the length, the format and the check digits (MOD 97-10) of an IBAN. This happens on your own server, no data goes to another service.
- Accepts an IBAN from all countries, from SEPA countries only, or from the countries you select.
- Accepts spaces, dots, dashes and lower case, and stores the IBAN without spaces and in capitals: `NL91ABNA0417164300`.
- Shows the IBAN in groups of four characters in the form, the entries and the `{all_fields}` merge tag: `NL91 ABNA 0417 1643 00`. The merge tag of the field itself, exports and feeds contain the stored value, which other systems expect.
- Works with the settings for required fields, no duplicates, conditional logic and custom validation messages.

The plugin checks if an IBAN is correct, not if the account exists or who owns it.

## Coming from Gravity Forms IBAN Validation

The [Gravity Forms IBAN Validation](https://www.pronamic.eu/plugins/gravityforms-iban-validation/) plugin by Pronamic checks text fields with the CSS class `gf-iban-validation`. This plugin does the same for those fields, so existing forms keep working without changes:

1. Activate this plugin.
2. Deactivate Gravity Forms IBAN Validation.

Use the IBAN field for new forms. Differences with the CSS class: a required field that is empty gets the message of Gravity Forms for required fields, and a custom validation message of the field is used.

## For developers

| | |
|---|---|
| Field type | `solvebeam_iban` |
| `ibanCountries` | `sepa`, `selected`, or empty for all countries |
| `ibanCountryCodes` | Array of country codes, for `selected` |

```php
GFAPI::add_form(
	[
		'title'  => 'Direct debit',
		'fields' => [
			[
				'id'            => 1,
				'type'          => 'solvebeam_iban',
				'label'         => 'IBAN',
				'isRequired'    => true,
				'ibanCountries' => 'sepa',
			],
		],
	]
);
```

The countries and formats come from the [SWIFT IBAN Registry](https://www.swift.com/standards/data-standards/iban-international-bank-account-number), with the countries that issue IBANs without being in it. They are in [`psr-4/Iban.php`](psr-4/Iban.php). The unit tests compare them with the [php-iban](https://github.com/globalcitizen/php-iban) library.

## Requirements

- PHP 8.4+
- WordPress 7.0+
- Gravity Forms 2.9.5+

## Installation

1. Install and activate [Gravity Forms](https://www.gravityforms.com/).
2. Download the ZIP file of the [latest release](https://github.com/solvebeam/solvebeam-iban-field-for-gravity-forms/releases/latest), upload it under **Plugins → Add Plugin → Upload Plugin** and activate the plugin.
3. Edit a form and add the **IBAN** field, in the group with advanced fields.
4. Choose in the field settings from which countries an IBAN is accepted.

## Development

Composer and Node.js are needed for development.

```sh
composer install
npm install
```

### Local environment (wp-env)

```sh
npx wp-env start
npx wp-env stop
```

The `.wp-env.json` maps the plugin twice into the WordPress environment:

| Mount path | Source | Purpose |
|---|---|---|
| `wp-content/plugins/solvebeam-iban-field-for-gravity-forms-dev` | `./` | Live development (including dev files) |
| `wp-content/plugins/solvebeam-iban-field-for-gravity-forms` | `./build/solvebeam-iban-field-for-gravity-forms/` | Built distribution version |

### Tests

```sh
composer run phpunit
npm run test:integration
```

The unit tests in [`tests/`](tests/) check the rules without WordPress. The integration test submits a form with Gravity Forms in `wp-env`, where one of the two versions of the plugin has to be active.

### Linting & analysis

```sh
composer run phpcs
composer run phpstan
composer run rector
npm run lint:js
```

### Screenshots

The screenshots in [`.wordpress-org/`](.wordpress-org/) are generated with [Playwright](https://playwright.dev/), see [`scripts/screenshots/`](scripts/screenshots/). They use the build and a demo form with fictitious data, which is removed afterwards.

```sh
composer run build
npx playwright install chromium
npx wp-env start
npm run screenshots
```

The numbers and titles match the `== Screenshots ==` section in [`readme.txt`](readme.txt). To adjust only the frame, run `npm run screenshots:frame`. If `wp-env` runs on another port than 8888, set `WP_BASE_URL`, for example `WP_BASE_URL=http://localhost:8898 npm run screenshots`.

### Build

```sh
composer run build
```

This creates `build/solvebeam-iban-field-for-gravity-forms.{version}.zip`, with only the files that are needed on a website.

### Translations

```sh
composer run make-pot
```

This updates the `.pot` and `.po` files in [`languages/`](languages/). The plugin is available in English and Dutch.

## Architecture & Conventions

This plugin follows the [SolveBeam Plugin Development Guidelines](https://github.com/solvebeam). Key conventions that may not be immediately obvious:

### Why `psr-4/` instead of `src/`

WordPress plugins typically contain PHP, JavaScript, CSS, and other assets. Using `src/` for only PHP files creates ambiguity about where non-PHP source files belong. The `psr-4/` directory makes the PSR-4 autoload root explicit and prevents accidental mixing of PHP and non-PHP sources.

### Strict typing in every file

Every PHP file must start with `declare(strict_types=1);` — no exceptions.

### Flat namespace architecture

All classes live directly under a single namespace (e.g. `SolveBeam\GravityFormsIbanField`). No sub-namespaces, no deep folder structure. Everything goes into `psr-4/` directly.

### Minimal visibility surface

- Classes → `final` wherever possible
- Properties → `private readonly` wherever possible
- Methods → `private` wherever possible
- Only expose what *must* be public

### Separate validation

`psr-4/Iban.php` knows nothing about WordPress or Gravity Forms: `Iban::try_from()` returns an IBAN or `null`. That makes the rules easy to test.

### Fully qualified function calls

Always call WordPress and built-in PHP functions with a fully qualified name (FQN), using a leading backslash. In namespaced code, this avoids namespace resolution and makes it clear that the global function is being called.

```php
\add_action( 'init', $this->init( ... ) );
\sprintf( 'Plugin: %s', $name );
```

### First-class callable syntax for hooks

Always use PHP 8.1+ first-class callable syntax for hook callbacks:

```php
// ✅ Correct
\add_action( 'init', $this->init( ... ) );

// ❌ Never use array syntax
\add_action( 'init', [ $this, 'init' ] );
```

### Comments

No redundant or obvious comments. Only add comments where the logic isn't self-evident.

### Distribution cleanliness

The `.distignore` file ensures development-only files (config files, build tooling, node_modules, etc.) are excluded from the production ZIP. A `.gitattributes` with `export-ignore` rules should be used to keep GitHub-generated ZIP archives clean as well.

## Directory Structure

```
solvebeam-iban-field-for-gravity-forms/
├── solvebeam-iban-field-for-gravity-forms.php   # Main plugin file (bootstrap)
├── psr-4/
│   ├── Plugin.php              # Singleton entry point, hooks and CSS class
│   ├── IbanField.php           # Gravity Forms field type
│   └── Iban.php                # Validation and formatting
├── admin/
│   └── field-setting-countries.php
├── js/
│   ├── form-editor.js          # Setting in the form editor
│   └── iban-field.js           # Groups of four characters in the form
├── languages/
├── tests/                      # Unit tests and integration test
├── scripts/
│   └── screenshots/            # Playwright screenshots
└── .wordpress-org/             # Icon and screenshots
```

## License

GPL-2.0-or-later

This plugin is developed by SolveBeam and is not affiliated with or endorsed by Gravity Forms.
