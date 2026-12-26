import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { wpCli } from '../utils/debug-log';
import { OUR_SCREEN } from '../utils/main-flow';

// Org pain suite, accessibility (QUALITY §3, SPEC §12): axe-core on our screen in light and dark, failing
// on any violation of impact serious or critical, and a keyboard-only pass of ignoring a fix.
//
// axe-core is injected from node_modules (the dev image's copy), not through @axe-core/playwright:
// calling axe.run() ourselves is all the wrapper would do here. Only our part of the page is checked
// (#wpbody-content, without core's admin bar, menu and footer). Nothing inside it is excluded today; a
// core violation there would be excluded by selector, with its core ticket.
const AXE = require.resolve( 'axe-core/axe.min.js' );
const TAGS = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const FAIL_ON = [ 'serious', 'critical' ];
const WRAPPER = [ '#wpbody-content' ];
const SCREEN_PATH = OUR_SCREEN ?? '/wp-admin/tools.php?page=performant-launch-checklist';

type Violation = { id: string; impact: string | null; help: string; nodes: string[] };

async function axeViolations( page: Page ): Promise< Violation[] > {
	await page.addScriptTag( { path: AXE } );
	return page.evaluate( async ( { tags, selectors } ) => {
		// @ts-expect-error axe is the global the injected script defines.
		const results = await window.axe.run( { include: selectors.map( ( s: string ) => [ s ] ) }, { runOnly: { type: 'tag', values: tags } } );
		return results.violations.map( ( v: { id: string; impact: string | null; help: string; nodes: { target: string[] }[] } ) => ( {
			id: v.id,
			impact: v.impact,
			help: v.help,
			nodes: v.nodes.map( ( node ) => node.target.join( ' ' ) ),
		} ) );
	}, { tags: TAGS, selectors: WRAPPER } );
}

async function expectAccessible( page: Page, name: string ): Promise< void > {
	const violations = await axeViolations( page );
	await test.info().attach( `axe-${ name }`, { body: JSON.stringify( violations, null, '\t' ), contentType: 'application/json' } );
	const blocking = violations.filter( ( v ) => FAIL_ON.includes( v.impact ?? '' ) );
	expect( blocking, `serious or critical axe violations on ${ name }` ).toEqual( [] );
}

function searchEnginesRow( page: Page ) {
	return page.locator( 'table.widefat tbody tr', { has: page.locator( 'td:first-child', { hasText: /^Search engines$/ } ) } );
}

test.describe( 'Org pain suite: accessibility', () => {
	let originalPublic = '';

	test.beforeAll( () => {
		originalPublic = wpCli( 'option get blog_public' ).trim();
		wpCli( 'option delete perflaunch_ignored' );
		// noindex is a fix on this site.
		wpCli( 'option update blog_public 0' );
	} );

	test.afterAll( () => {
		wpCli( 'option delete perflaunch_ignored' );
		wpCli( `option update blog_public ${ originalPublic || '1' }` );
	} );

	for ( const scheme of [ 'light', 'dark' ] as const ) {
		test( `our screen has no serious or critical axe violation, ${ scheme }`, async ( { admin, page } ) => {
			await page.emulateMedia( { colorScheme: scheme } );
			await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
			await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
			await expectAccessible( page, `screen-${ scheme }` );
		} );
	}

	test( 'keyboard only: Tab reaches the Search engines row in order, and Enter ignores it', async ( { page } ) => {
		await page.goto( SCREEN_PATH );
		const row = searchEnginesRow( page );
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Fix' );

		// Start at the heading: make it focusable for the test only, then Tab on from there.
		await page.evaluate( () => {
			const heading = document.querySelector< HTMLElement >( '.wrap h1' );
			heading?.setAttribute( 'tabindex', '-1' );
			heading?.focus();
		} );

		const reached: string[] = [];
		for ( let i = 0; i < 60 && reached.length < 3; i++ ) {
			await page.keyboard.press( 'Tab' );
			const inRow = await row.locator( ':focus' ).count();
			if ( inRow ) {
				reached.push( ( await row.locator( ':focus' ).evaluate( ( el ) => ( el.textContent || ( el as HTMLInputElement ).value || '' ).trim() ) ) );
			}
		}
		expect( reached.length, 'three controls in the row' ).toBe( 3 );
		expect( reached[ 1 ] ).toBe( 'Learn more' );
		expect( reached[ 2 ] ).toBe( 'Ignore this one' );
		await expect( row.getByRole( 'button', { name: 'Ignore this one' } ) ).toBeFocused();

		await page.keyboard.press( 'Enter' );
		await expect( row.locator( 'td:nth-child(2)' ) ).toHaveText( 'Ignored' );
	} );
} );
