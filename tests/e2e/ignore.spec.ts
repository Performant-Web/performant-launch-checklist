import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { wpCli } from './utils/debug-log';

// SPEC §8 flow 3: ignore a fix, then stop ignoring it. Plain form posts, no script needed.

function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } '${ value.replace( /'/g, `'\\''` ) }'` );
}

function searchEnginesRow( page: Page ) {
	return page.locator( 'table.widefat tbody tr', { has: page.locator( 'td:first-child', { hasText: /^Search engines$/ } ) } );
}

async function headlineCount( page: Page ): Promise< number > {
	const headline = ( await page.locator( '.wrap h2' ).first().textContent() ) ?? '';
	const match = headline.match( /^(\d+) things? to fix$/ );
	return match ? Number( match[ 1 ] ) : 0;
}

test.describe( 'Ignore this one, Stop ignoring', () => {
	let originalPublic = '';
	let originalTagline = '';

	test.beforeAll( () => {
		originalPublic = readOption( 'blog_public' );
		originalTagline = readOption( 'blogdescription' );
		wpCli( 'option delete perflaunch_ignored' );
	} );

	test.afterAll( () => {
		wpCli( 'option delete perflaunch_ignored' );
		if ( originalPublic ) {
			setOption( 'blog_public', originalPublic );
		}
		setOption( 'blogdescription', originalTagline );
	} );

	test( 'an administrator ignores Search engines and then stops ignoring it', async ( { admin, page } ) => {
		// Two fixes on every run, so the top line still counts after one is ignored.
		setOption( 'blog_public', '0' );
		setOption( 'blogdescription', 'Just another WordPress site' );

		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
		const row = searchEnginesRow( page );
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Fix' );
		const before = await headlineCount( page );
		expect( before ).toBeGreaterThanOrEqual( 2 );

		await row.getByRole( 'button', { name: 'Ignore this one' } ).click();
		await expect( page ).toHaveURL( /tools\.php\?page=performant-launch-checklist$/ );
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Ignored' );
		await expect( row.getByRole( 'button', { name: 'Stop ignoring' } ) ).toBeVisible();
		expect( await headlineCount( page ) ).toBe( before - 1 );

		await row.getByRole( 'button', { name: 'Stop ignoring' } ).click();
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Fix' );
		await expect( row.getByRole( 'button', { name: 'Ignore this one' } ) ).toBeVisible();
		expect( await headlineCount( page ) ).toBe( before );
	} );
} );
