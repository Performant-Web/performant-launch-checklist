import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { clearDebugLog, readDebugLog, testsCli, wpCli } from '../utils/debug-log';
import { OUR_SCREEN } from '../utils/main-flow';

// Org pain suite, text domain (QUALITY §3, SPEC §12 "site language other than English"): with the site
// in German, opening the admin and our screen logs no early text-domain loading notice for our text
// domain. The plugin ships no German translation yet, so "translated" is checked on core's own strings
// (the Tools menu label); the heading assertion applies once a translation exists.
const DOMAIN = 'performant-launch-checklist';
const LOCALE = 'de_DE';
const SCREEN_PATH = OUR_SCREEN ?? '/wp-admin/tools.php?page=performant-launch-checklist';

test.describe( 'Org pain suite: text domain in a non-English locale', () => {
	let originalLocale = '';

	test.beforeAll( () => {
		originalLocale = testsCli( 'wp option get WPLANG 2>/dev/null || true' ).trim();
		wpCli( `language core install ${ LOCALE }` );
		wpCli( `site switch-language ${ LOCALE }` );
	} );

	test.afterAll( () => {
		wpCli( originalLocale ? `site switch-language ${ originalLocale }` : 'option update WPLANG ""' );
	} );

	test( 'no early text-domain notice of ours with a German site', async ( { page } ) => {
		clearDebugLog();

		await page.goto( '/wp-admin/index.php' );
		await expect( page.locator( '#adminmenu' ), 'core strings are German' ).toContainText( 'Werkzeuge' );
		await page.goto( SCREEN_PATH );
		await expect( page.locator( '#wpbody-content' ) ).toBeVisible();

		const early = readDebugLog()
			.split( '\n' )
			.filter( ( line ) => line.includes( '_load_textdomain_just_in_time' ) && line.includes( DOMAIN ) );
		expect( early, 'early text-domain loading notices from our text domain' ).toEqual( [] );
	} );
} );
