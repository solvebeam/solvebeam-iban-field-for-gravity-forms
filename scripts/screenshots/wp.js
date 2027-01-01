/**
 * WordPress helpers for the screenshots.
 *
 * They run Playwright against `wp-env` with the fixtures of
 * `@wordpress/e2e-test-utils-playwright`.
 */
const path = require( 'path' );
const { execFileSync } = require( 'child_process' );

const root = path.join( __dirname, '../..' );

// The build, not the `-dev` source, so the screenshots show what is released.
const plugin =
	'solvebeam-iban-field-for-gravity-forms/solvebeam-iban-field-for-gravity-forms';

// Plugins that stay active, the others in `.wp-env.json` clutter the admin.
const keepActive = [
	plugin,
	'gravityforms/gravityforms',
	'solvebeam-quick-login-for-wp-env/solvebeam-quick-login-for-wp-env',
];

/*
 * The seed script is not part of the build, so run it from the `-dev`
 * mapping of the source in `.wp-env.json`.
 */
const seedFile =
	'wp-content/plugins/solvebeam-iban-field-for-gravity-forms-dev/scripts/screenshots/seed.php';

/**
 * Set the status of a plugin.
 *
 * @param {Object} requestUtils Request utils.
 * @param {string} slug         Plugin, for example `gravityforms/gravityforms`.
 * @param {string} status       Status, `active` or `inactive`.
 * @return {Promise<Object>} Plugin.
 */
function setPluginStatus( requestUtils, slug, status ) {
	return requestUtils.rest( {
		method: 'POST',
		path: `/wp/v2/plugins/${ slug }`,
		data: { status },
	} );
}

/**
 * Activate a plugin, if it is installed.
 *
 * @param {Object} requestUtils Request utils.
 * @param {string} slug         Plugin, for example `gravityforms/gravityforms`.
 * @return {Promise<boolean>} False if the plugin is not installed.
 */
async function activatePlugin( requestUtils, slug ) {
	try {
		await setPluginStatus( requestUtils, slug, 'active' );
	} catch ( error ) {
		if ( 'rest_plugin_not_found' === error.code ) {
			return false;
		}

		throw error;
	}

	return true;
}

/**
 * Deactivate the other plugins and activate Gravity Forms and the add-on.
 *
 * The other plugins go first: the `-dev` source and the build can't be
 * active at the same time.
 *
 * @param {Object} requestUtils Request utils.
 * @return {Promise<{deactivated: string[], activated: string[]}>} What changed, for `restorePlugins()`.
 */
async function isolatePlugin( requestUtils ) {
	const plugins = await requestUtils.rest( {
		path: '/wp/v2/plugins',
		params: { status: 'active' },
	} );

	const active = plugins.map( ( item ) =>
		item.plugin.replace( /\.php$/, '' )
	);

	const deactivated = active.filter(
		( item ) => ! keepActive.includes( item )
	);

	for ( const item of deactivated ) {
		await setPluginStatus( requestUtils, item, 'inactive' );
	}

	const activated = [];

	for ( const item of [ 'gravityforms/gravityforms', plugin ] ) {
		if ( active.includes( item ) ) {
			continue;
		}

		if ( ! ( await activatePlugin( requestUtils, item ) ) ) {
			throw new Error(
				item === plugin
					? `Plugin ${ item } not found, run \`composer build\` first.`
					: `Plugin ${ item } not found, it comes from the private \`pronamic/gravityforms\` repository.`
			);
		}

		activated.push( item );
	}

	return { deactivated, activated };
}

/**
 * Restore the plugins that `isolatePlugin()` changed.
 *
 * @param {Object}   requestUtils        Request utils.
 * @param {Object}   changes             Changes of `isolatePlugin()`.
 * @param {string[]} changes.deactivated Deactivated plugins.
 * @param {string[]} changes.activated   Activated plugins.
 * @return {Promise<void>}
 */
async function restorePlugins( requestUtils, { deactivated, activated } ) {
	for ( const item of [ ...activated ].reverse() ) {
		await setPluginStatus( requestUtils, item, 'inactive' );
	}

	for ( const item of deactivated ) {
		await activatePlugin( requestUtils, item );
	}
}

/**
 * Set the admin language of the current user.
 *
 * @param {Object} requestUtils Request utils.
 * @param {string} locale       Locale, empty for the site language.
 * @return {Promise<void>}
 */
async function setUserLocale( requestUtils, locale ) {
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/users/me',
		data: { locale },
	} );
}

/**
 * Run the seed script with WP-CLI in `wp-env`.
 *
 * @param {string} command Command, see `scripts/screenshots/seed.php`.
 * @return {string} Output.
 */
function seed( command ) {
	return execFileSync(
		'npx',
		[ 'wp-env', 'run', 'cli', 'wp', 'eval-file', seedFile, command ],
		{
			cwd: root,
			encoding: 'utf8',
			maxBuffer: 64 * 1024 * 1024,
			stdio: [ 'ignore', 'pipe', 'pipe' ],
		}
	);
}

/**
 * Seed state: the site URL and the IDs of the demo data.
 *
 * @return {Object} State.
 */
function seedState() {
	// PHP notices and the `wp-env` status lines surround the JSON.
	const line = seed( 'state' )
		.split( '\n' )
		.find( ( item ) => /^\{.*\}$/.test( item.trim() ) );

	if ( undefined === line ) {
		throw new Error( 'No seed state, is `wp-env` running?' );
	}

	return JSON.parse( line );
}

/**
 * Open an admin page.
 *
 * `wp-env` displays PHP notices, Gravity Forms can trigger one before the
 * HTML starts, which also puts the browser in quirks mode. So remove
 * everything before the doctype, and don't use `admin.visitAdminPage()`,
 * which fails on PHP notices.
 *
 * @param {import('@playwright/test').Page} page    Page.
 * @param {string}                          baseURL Base URL.
 * @param {string}                          query   Query of `wp-admin/admin.php`.
 * @return {Promise<void>}
 */
async function visitAdminPage( page, baseURL, query ) {
	const url = new URL( `wp-admin/admin.php?${ query }`, baseURL ).href;

	await page.route( url, async ( route ) => {
		const response = await route.fetch();

		const body = await response.text();

		await route.fulfill( {
			response,
			body: body.slice( Math.max( 0, body.indexOf( '<!DOCTYPE' ) ) ),
		} );
	} );

	await page.goto( url );
}

/**
 * Hide admin notices and pointers, and undo the space Gravity Forms keeps
 * for its hidden notice bar.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<void>}
 */
async function hideNotices( page ) {
	await page.addStyleTag( {
		content: `
			#wpbody-content :is( .notice, div.error, div.updated, .update-nag ),
			.gf-notice-container,
			.wp-pointer {
				display: none !important;
			}

			#adminmenuback,
			#adminmenuwrap {
				margin-top: 0 !important;
			}
		`,
	} );
}

/**
 * Give fonts and scripts a moment to finish rendering.
 *
 * @param {import('@playwright/test').Page} page Page.
 * @return {Promise<void>}
 */
async function settle( page ) {
	await page.evaluate( () => document.fonts.ready );
	await page.waitForTimeout( 1000 );
}

module.exports = {
	plugin,
	isolatePlugin,
	restorePlugins,
	setUserLocale,
	seed,
	seedState,
	visitAdminPage,
	hideNotices,
	settle,
};
