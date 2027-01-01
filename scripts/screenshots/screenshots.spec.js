/**
 * Screenshots for the README and the website.
 *
 * The numbers match the `== Screenshots ==` section in `readme.txt`. The raw
 * screenshots go to `build/screenshots`, `frame.js` frames them into
 * `.wordpress-org`. The demo data comes from `seed.php`.
 */
const path = require( 'path' );
const { test } = require( '@wordpress/e2e-test-utils-playwright' );
const {
	isolatePlugin,
	restorePlugins,
	setUserLocale,
	seed,
	seedState,
	visitAdminPage,
	hideNotices,
	settle,
} = require( './wp' );

const root = path.join( __dirname, '../..' );

const screenshotPath = ( number ) =>
	path.join( root, 'build/screenshots', `screenshot-${ number }.png` );

test.describe( 'Screenshots', () => {
	let state = {};

	let pluginChanges = null;

	test.beforeAll( async ( { requestUtils, baseURL } ) => {
		/*
		 * `wp-env` of this project and the site of `WP_BASE_URL` must be
		 * the same site, before anything is changed.
		 */
		const { home } = seedState();

		if ( new URL( home ).origin !== new URL( baseURL ).origin ) {
			throw new Error(
				`\`wp-env\` runs on ${ home }, but \`WP_BASE_URL\` is ${ baseURL }. Run \`WP_BASE_URL=${ home } npm run screenshots\`.`
			);
		}

		pluginChanges = await isolatePlugin( requestUtils );

		seed( 'seed' );

		state = seedState();

		// Admin in English, `seed.php` does the same for the site.
		await setUserLocale( requestUtils, 'en_US' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		seed( 'clean' );

		if ( null !== pluginChanges ) {
			await restorePlugins( requestUtils, pluginChanges );
		}

		// Back to the site language.
		await setUserLocale( requestUtils, '' );
	} );

	test( '1. Form with a message', async ( { page, baseURL } ) => {
		await page.goto(
			new URL( `?gf_page=preview&id=${ state.form_id }`, baseURL ).href
		);

		await page
			.locator( `#input_${ state.form_id }_1` )
			.fill( 'Emma de Vries' );
		await page
			.locator( `#input_${ state.form_id }_2` )
			.fill( 'NL19 ABNA 0417 1643 00' );
		await page.locator( `#gform_submit_button_${ state.form_id }` ).click();
		await page.locator( '.gfield_validation_message' ).waitFor();

		// Only the form, without the bar and the tools of the preview.
		await page.addStyleTag( {
			content: `
				#wpadminbar, #preview_top, #preview_hdr, #preview_note, #browser_size_info, #helper_legend_container { display: none !important; }
				body { margin: 0 !important; padding: 48px !important; background: #fff !important; }
				#preview_form_container { width: 700px !important; max-width: none !important; margin: 0 auto !important; padding: 0 !important; border: 0 !important; }
			`,
		} );
		await page.setViewportSize( { width: 900, height: 560 } );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 1 ) } );
	} );

	test( '2. Field in the form editor', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_edit_forms&id=${ state.form_id }`
		);
		await hideNotices( page );

		await page.locator( '#field_2' ).click();
		// The form editor scrolls the sidebar itself first.
		await settle( page );
		await page
			.locator( '.solvebeam_iban_countries_setting' )
			.evaluate( ( setting ) =>
				setting.scrollIntoView( { block: 'center' } )
			);
		await settle( page );

		await page.screenshot( { path: screenshotPath( 2 ) } );
	} );

	test( '3. Entries', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_entries&id=${ state.form_id }`
		);
		await hideNotices( page );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 3 ) } );
	} );

	test( '4. Entry', async ( { page, baseURL } ) => {
		await visitAdminPage(
			page,
			baseURL,
			`page=gf_entries&view=entry&id=${ state.form_id }&lid=${ state.entry_id }`
		);
		await hideNotices( page );
		await settle( page );

		await page.screenshot( { path: screenshotPath( 4 ) } );
	} );
} );
