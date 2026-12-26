import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { testsCli, wpCli } from './utils/debug-log';

// Org pain suite, admin-visual (QUALITY §2 visual layer, SPEC §12 "right-to-left"): screenshots of
// Tools → Launch Checklist in left-to-right and right-to-left. The right-to-left page is made by a
// test-only mu-plugin (tests/e2e/fixtures/rtl.php) because the dev stack has no right-to-left
// language installed; it is copied in for this spec only and removed afterwards. The baselines are
// written by visual-baselines.yml (bin/check --baselines), not committed by hand. Any change to the
// screen's layout moves them (#47's link spacing did), so that PR carries the `update-baselines` label.
const FIXTURE = 'plugins/performant-launch-checklist/tests/e2e/fixtures/rtl.php';
const MU_PLUGIN = 'wp-content/mu-plugins/perflaunch-rtl.php';
const SCREEN = { path: 'tools.php', query: 'page=performant-launch-checklist' };

// Read an option's value from the site under test, with WP-CLI's trailing newline removed.
function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

// Quote a value for the shell that runs WP-CLI, so an original value with a quote restores exactly.
function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } '${ value.replace( /'/g, `'\\''` ) }'` );
}

function installRtlFixture(): void {
	testsCli( `mkdir -p wp-content/mu-plugins && cp wp-content/${ FIXTURE } ${ MU_PLUGIN }` );
}

function removeRtlFixture(): void {
	testsCli( `rm -f ${ MU_PLUGIN }` );
}

test.describe( 'Admin Screen, visual', () => {
	let originalPublic = '';
	let originalTagline = '';

	test.beforeAll( () => {
		originalPublic = readOption( 'blog_public' );
		originalTagline = readOption( 'blogdescription' );
	} );

	test.beforeEach( () => {
		// A fixed state, so the rows are the same on every run (QUALITY §8.1). Nothing else is masked.
		setOption( 'blog_public', '0' );
		setOption( 'blogdescription', 'A test site' );
	} );

	test.afterEach( () => {
		removeRtlFixture();
	} );

	test.afterAll( () => {
		if ( originalPublic ) {
			setOption( 'blog_public', originalPublic );
		}
		setOption( 'blogdescription', originalTagline );
	} );

	test( 'the screen, left-to-right', async ( { admin, page } ) => {
		await admin.visitAdminPage( SCREEN.path, SCREEN.query );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
		await expect( page ).toHaveScreenshot( 'launch-checklist-ltr.png', { fullPage: true, animations: 'disabled' } );
	} );

	test( 'the screen, right-to-left', async ( { admin, page } ) => {
		installRtlFixture();
		await admin.visitAdminPage( SCREEN.path, SCREEN.query );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'dir', 'rtl' );
		await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
		await expect( page ).toHaveScreenshot( 'launch-checklist-rtl.png', { fullPage: true, animations: 'disabled' } );
	} );
} );
