import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { testsCli, wpCli } from './utils/debug-log';

// The Dashboard notice (SPEC §7 "v0.3 scope"): one main flow, shown, dismissed, gone. The 30-day
// return, staging, the ignored check and the editor are unit-tested, not here (DECISIONS row 111 (6)).

const FORCED_TYPE_FILE = 'wp-content/perflaunch-test-environment-type.txt';
const META_KEY = 'perflaunch_dismissed_noindex_notice';
const NOTICE_TEXT = 'This site is asking search engines to stay away.';
const DISMISS = 'Dismiss for 30 days';
const SLOW_PAGE_MS = 30_000;

// Quote a value for the shell that runs WP-CLI, so an original value with a quote restores exactly.
function quote( value: string ): string {
	return `'${ value.replace( /'/g, `'\\''` ) }'`;
}

function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } ${ quote( value ) }` );
}

// Remove this notice's user meta from every administrator, so each run starts undismissed.
function clearDismissals(): void {
	wpCli(
		`eval 'foreach ( get_users( array( "role" => "administrator", "fields" => "ID" ) ) as $id ) { delete_user_meta( $id, "${ META_KEY }" ); }'`
	);
}

// Test-only probe (tests/e2e/fixtures/environment-type-probe.php): `on` copies it into the tests
// site's mu-plugins, `off` removes it. The notice only shows on a production site, so the type is forced.
function environmentProbe( action: 'on' | 'off' ): void {
	testsCli(
		action === 'on'
			? 'mkdir -p wp-content/mu-plugins && cp wp-content/plugins/performant-launch-checklist/tests/e2e/fixtures/environment-type-probe.php wp-content/mu-plugins/perflaunch-environment-type.php'
			: 'rm -f wp-content/mu-plugins/perflaunch-environment-type.php'
	);
}

function forceEnvironmentType( type: string ): void {
	testsCli( type ? `printf '%s' ${ quote( type ) } > ${ FORCED_TYPE_FILE }` : `rm -f ${ FORCED_TYPE_FILE }` );
}

function noticeLocator( page: Page ) {
	return page.locator( '.notice-warning', { hasText: NOTICE_TEXT } );
}

test.describe( 'Dashboard notice, shown, dismissed, gone', () => {
	let originalPublic = '';

	test.beforeAll( () => {
		originalPublic = readOption( 'blog_public' );
		wpCli( 'option delete perflaunch_ignored' );
	} );

	test.beforeEach( () => {
		clearDismissals();
		environmentProbe( 'on' );
		forceEnvironmentType( 'production' );
		setOption( 'blog_public', '0' );
	} );

	test.afterAll( () => {
		clearDismissals();
		wpCli( 'option delete perflaunch_ignored' );
		forceEnvironmentType( '' );
		environmentProbe( 'off' );
		if ( originalPublic ) {
			setOption( 'blog_public', originalPublic );
		}
	} );

	test( 'the notice shows on the Dashboard, stays off other screens, and stays dismissed', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'index.php' );
		const notice = noticeLocator( page );
		await expect( notice ).toBeVisible();
		await expect( notice.getByRole( 'link', { name: 'Settings → Reading' } ) ).toHaveAttribute( 'href', /options-reading\.php$/ );
		await expect( notice.getByRole( 'link', { name: 'See the launch checklist' } ) ).toHaveAttribute( 'href', /page=performant-launch-checklist/ );

		await admin.visitAdminPage( 'edit.php' );
		await expect( noticeLocator( page ) ).toHaveCount( 0 );

		await admin.visitAdminPage( 'index.php' );
		await expect( noticeLocator( page ) ).toBeVisible();
		// The form posts to admin-post.php, which stores the dismissal and redirects (303) to the
		// Dashboard. The Dashboard loads slowly on the sandbox (its feeds can't reach the internet), so
		// the click does not wait for navigation. Wait for the POST and the redirected GET instead:
		// the URL is already index.php before the click, so a URL check alone proves nothing.
		const posted = page.waitForResponse(
			( response ) => response.request().method() === 'POST' && response.url().includes( 'admin-post.php' ),
			{ timeout: SLOW_PAGE_MS }
		);
		const reloaded = page.waitForResponse(
			( response ) => response.request().method() === 'GET' && /wp-admin\/index\.php/.test( response.url() ) && response.ok(),
			{ timeout: SLOW_PAGE_MS }
		);
		await noticeLocator( page ).getByRole( 'button', { name: DISMISS } ).click( { noWaitAfter: true } );
		await posted;
		await reloaded;
		await expect( page.locator( 'h1', { hasText: 'Dashboard' } ) ).toBeVisible( { timeout: SLOW_PAGE_MS } );
		await expect( noticeLocator( page ) ).toHaveCount( 0, { timeout: SLOW_PAGE_MS } );

		await page.reload( { timeout: SLOW_PAGE_MS } );
		await expect( page.locator( 'h1', { hasText: 'Dashboard' } ) ).toBeVisible( { timeout: SLOW_PAGE_MS } );
		await expect( noticeLocator( page ) ).toHaveCount( 0 );
	} );
} );
