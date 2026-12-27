import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { testsCli, wpCli } from './utils/debug-log';

// SPEC §8 flow 8: a check added through the perflaunch_checks filter shows its row, counts in the
// top line, and can be ignored and un-ignored. The fixture is a test-only must-use plugin.

const FIXTURE = 'plugins/performant-launch-checklist/tests/e2e/fixtures/custom-check.php';
const MU_PLUGIN = 'wp-content/mu-plugins/perflaunch-custom-check.php';
const ID = 'e2e-extra';

function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } '${ value.replace( /'/g, `'\\''` ) }'` );
}

function extraRow( page: Page ) {
	return page.locator( 'table.widefat tbody tr', { has: page.locator( 'td:first-child', { hasText: /^E2E extra check$/ } ) } );
}

async function headlineCount( page: Page ): Promise< number > {
	const headline = ( await page.locator( '.wrap h2' ).first().textContent() ) ?? '';
	const match = headline.match( /^(\d+) things? to fix$/ );
	return match ? Number( match[ 1 ] ) : 0;
}

test.describe( 'An added check: row, count, ignore', () => {
	test.beforeAll( () => {
		testsCli( `mkdir -p wp-content/mu-plugins && cp wp-content/${ FIXTURE } ${ MU_PLUGIN }` );
		wpCli( 'option delete perflaunch_ignored' );
		wpCli( 'option delete perflaunch_e2e_extra' );
	} );

	test.afterAll( () => {
		testsCli( `rm -f ${ MU_PLUGIN }` );
		wpCli( 'option delete perflaunch_ignored' );
		wpCli( 'option delete perflaunch_e2e_extra' );
	} );

	test( 'an added check shows its row, counts in the top line, and can be ignored and un-ignored', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
		const baseline = await headlineCount( page );

		// The check answers fix: its row shows the label, the word, the cause and the link.
		setOption( 'perflaunch_e2e_extra', 'fix' );
		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
		const row = extraRow( page );
		await expect( row ).toHaveCount( 1 );
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Fix' );
		await expect( row.locator( 'td:nth-child(3)' ) ).toHaveText( 'Set the e2e extra option to something other than fix.' );
		await expect( row.getByRole( 'link', { name: 'General settings' } ) ).toHaveAttribute( 'href', /options-general\.php$/ );
		expect( await headlineCount( page ) ).toBe( baseline + 1 );

		// "Ignore this one": the row reads Ignored, the count drops back, and the id is stored.
		await row.getByRole( 'button', { name: 'Ignore this one' } ).click();
		await expect( page ).toHaveURL( /tools\.php\?page=performant-launch-checklist$/ );
		await expect( extraRow( page ).locator( 'td:nth-child(2)' ) ).toHaveText( 'Ignored' );
		expect( await headlineCount( page ) ).toBe( baseline );
		expect( wpCli( 'option get perflaunch_ignored --format=json' ) ).toContain( `"${ ID }"` );

		// "Stop ignoring": the row is a fix again and the count includes it.
		await extraRow( page ).getByRole( 'button', { name: 'Stop ignoring' } ).click();
		await expect( page ).toHaveURL( /tools\.php\?page=performant-launch-checklist$/ );
		await expect( extraRow( page ).locator( 'td:nth-child(2)' ) ).toHaveText( 'Fix' );
		expect( await headlineCount( page ) ).toBe( baseline + 1 );

		// The fixture goes: no row, and the stale id stays on the ignore list.
		await extraRow( page ).getByRole( 'button', { name: 'Ignore this one' } ).click();
		await expect( page ).toHaveURL( /tools\.php\?page=performant-launch-checklist$/ );
		testsCli( `rm -f ${ MU_PLUGIN }` );
		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
		await expect( extraRow( page ) ).toHaveCount( 0 );
		expect( wpCli( 'option get perflaunch_ignored --format=json' ) ).toContain( `"${ ID }"` );
	} );
} );
