import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from './utils/debug-log';

const DEFAULT_TAGLINE = 'Just another WordPress site';

// Read an option's value from the site under test, with the trailing newline of WP-CLI removed.
function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

// Quote a value for the shell that runs WP-CLI, so an original value with a quote restores exactly.
function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } '${ value.replace( /'/g, `'\\''` ) }'` );
}

test.describe( 'Admin Screen, fixed state', () => {
	let originalPublic = '';
	let originalTagline = '';

	test.beforeAll( () => {
		originalPublic = readOption( 'blog_public' );
		originalTagline = readOption( 'blogdescription' );
	} );

	test.afterAll( () => {
		if ( originalPublic ) {
			setOption( 'blog_public', originalPublic );
		}
		setOption( 'blogdescription', originalTagline );
	} );

	test( 'an administrator sees eleven rows and a top line that matches the fixes', async ( { admin, page } ) => {
		// Search engines discouraged and the default tagline: both are "Fix" on every run.
		setOption( 'blog_public', '0' );
		setOption( 'blogdescription', DEFAULT_TAGLINE );

		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );

		await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
		await expect( page.locator( 'table.widefat tbody tr' ) ).toHaveCount( 11 );

		const fixes = await page.locator( 'table.widefat tbody tr td:nth-child(2)', { hasText: /^Fix$/ } ).count();
		expect( fixes ).toBeGreaterThanOrEqual( 2 );
		const headline = ( await page.locator( '.wrap h2' ).first().textContent() ) ?? '';
		expect( headline ).toBe( `${ fixes } things to fix` );
		await expect( page.getByText( /WordPress reports this site as|No environment type is set/ ) ).toBeVisible();
	} );
} );
