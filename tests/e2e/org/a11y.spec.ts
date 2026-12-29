import type { Page } from '@playwright/test';
import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { testsCli, wpCli } from '../utils/debug-log';
import { OUR_SCREEN } from '../utils/main-flow';

// Org pain suite, accessibility (QUALITY §3, SPEC §12): axe-core on our screen and on the Dashboard
// notice, in light and dark, failing on any violation of impact serious or critical, and keyboard-only
// passes that reach each control in order with a visible focus ring. Ignoring a fix and the visitor
// check's page picker are exercised; the visitor check itself is seeded, never run, so no request is sent.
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
const FORCED_TYPE_FILE = 'wp-content/perflaunch-test-environment-type.txt';
const NOTICE_TEXT = 'This site is asking search engines to stay away.';
// The Dashboard loads slowly on the sandbox (its feeds can't reach the internet): see dashboard-notice.spec.ts.
const SLOW_PAGE_MS = 30_000;
const PICKER_FIELDS = [ 0, 1, 2, 3, 4 ].map( ( i ) => `perflaunch-page-${ i }` );
// The focus-ring predicate, shared by the keyboard passes and the self-check: the focused element shows a
// ring if it has an outline or a box-shadow. Kept as one expression string so both use the same code.
const FOCUS_RING_VISIBLE = `( () => { const s = getComputedStyle( document.activeElement ); return ( s.outlineStyle !== 'none' && parseFloat( s.outlineWidth ) > 0 ) || s.boxShadow !== 'none'; } )()`;
const NO_FOCUS_RING_CSS = ':focus { outline: none !important; box-shadow: none !important; }';

type Violation = { id: string; impact: string | null; help: string; nodes: string[] };
type Stop = { label: string; visible: boolean };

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

// Quote for the shell that runs WP-CLI; the values here are the spec's own constants.
function quote( value: string ): string {
	return `'${ value.replace( /'/g, `'\\''` ) }'`;
}

// A stored visitor result for the home page, so the section shows its lines without a request.
function seedVisitorResult(): void {
	const stored = {
		pages: [ 0 ],
		ran_at: Math.floor( Date.now() / 1000 ),
		results: [ { id: 0, status: 200, noindex: false, mixed: false } ],
	};
	wpCli( `option update perflaunch_visitor_check ${ quote( JSON.stringify( stored ) ) } --format=json` );
}

// Test-only probe (tests/e2e/fixtures/environment-type-probe.php): the notice shows on production only.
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

// Focus the element named by the selector (made focusable for the test only), then Tab on, and record
// each stop whose label is one of the wanted labels, stopping when the last one is reached.
async function tabStops( page: Page, startAt: () => void, wanted: string[] ): Promise< Stop[] > {
	await page.evaluate( startAt );

	const stops: Stop[] = [];
	for ( let i = 0; i < 150 && stops.length < wanted.length; i++ ) {
		await page.keyboard.press( 'Tab' );
		const label = await page.evaluate( () => {
			const el = document.activeElement as HTMLElement | null;
			if ( ! el ) {
				return null;
			}
			const form = el.closest( 'form' );
			let text = ( el.textContent || '' ).trim() || el.id || ( el as HTMLInputElement ).value || '';
			if ( el.id && el.id.startsWith( 'perflaunch-' ) ) {
				text = el.id;
			}
			if ( el.getAttribute( 'type' ) === 'submit' && form?.querySelector( 'input[name="perflaunch_pages[]"]' ) ) {
				text = 'pages-save';
			}
			return text;
		} );
		if ( label && wanted.includes( label ) && stops.at( -1 )?.label !== label ) {
			stops.push( { label, visible: await page.evaluate( FOCUS_RING_VISIBLE ) } );
		}
	}
	return stops;
}

test.describe( 'Org pain suite: accessibility', () => {
	let originalPublic = '';

	test.beforeAll( () => {
		originalPublic = wpCli( 'option get blog_public' ).trim();
		wpCli( 'option delete perflaunch_ignored' );
		// noindex is a fix on this site.
		wpCli( 'option update blog_public 0' );
		seedVisitorResult();
	} );

	test.afterAll( () => {
		wpCli( 'option delete perflaunch_ignored' );
		wpCli( 'option delete perflaunch_visitor_check' );
		wpCli( `option update blog_public ${ originalPublic || '1' }` );
	} );

	for ( const scheme of [ 'light', 'dark' ] as const ) {
		test( `our screen, with a stored visitor result, has no serious or critical axe violation, ${ scheme }`, async ( { admin, page } ) => {
			await page.emulateMedia( { colorScheme: scheme } );
			await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
			await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
			await expect( page.locator( 'h2', { hasText: 'What a visitor sees' } ) ).toBeVisible();
			await expectAccessible( page, `screen-${ scheme }` );
		} );
	}

	test( 'keyboard only: Tab reaches the Search engines row in order, and Enter ignores it', async ( { page } ) => {
		await page.goto( SCREEN_PATH );
		const row = page.locator( 'table.widefat tbody tr', { has: page.locator( 'td:first-child', { hasText: /^Search engines$/ } ) } );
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

	test( 'keyboard only: the visitor section reaches Check, the five page fields and Save, each with a focus ring', async ( { page } ) => {
		await page.goto( SCREEN_PATH );
		await expect( page.locator( 'h2', { hasText: 'What a visitor sees' } ) ).toBeVisible();

		const wanted = [ 'perflaunch-visitor-check', ...PICKER_FIELDS, 'pages-save' ];
		const stops = await tabStops(
			page,
			() => {
				const heading = [ ...document.querySelectorAll< HTMLElement >( 'h2' ) ].find( ( h ) => h.textContent?.includes( 'What a visitor sees' ) );
				heading?.setAttribute( 'tabindex', '-1' );
				heading?.focus();
			},
			wanted
		);

		expect( stops.map( ( s ) => s.label ), 'Tab order of the visitor section' ).toEqual( wanted );
		for ( const stop of stops ) {
			expect( stop.visible, `focus ring on ${ stop.label }` ).toBe( true );
		}
	} );

	// Self-check for the predicate above: it must be true for a focused control with its ring, and false once
	// the ring is removed. Otherwise the keyboard passes could pass while checking nothing.
	test( 'focus-ring self-check: the predicate is true with the default ring and false once the ring is removed', async ( { page } ) => {
		await page.goto( SCREEN_PATH );
		const check = page.locator( '#perflaunch-visitor-check' );
		await expect( check ).toBeVisible();
		await check.focus();
		expect( await page.evaluate( FOCUS_RING_VISIBLE ), 'default focus ring on Check' ).toBe( true );

		await page.addStyleTag( { content: NO_FOCUS_RING_CSS } );
		expect( await page.evaluate( FOCUS_RING_VISIBLE ), 'focus ring with outline and box-shadow removed' ).toBe( false );
	} );

	test.describe( 'Dashboard notice', () => {
		test.beforeAll( () => {
			environmentProbe( 'on' );
			testsCli( `printf '%s' 'production' > ${ FORCED_TYPE_FILE }` );
		} );

		// The keyboard test above ignores the noindex check, which would hide the notice: start each test from none ignored.
		test.beforeEach( () => {
			wpCli( 'option delete perflaunch_ignored' );
			wpCli( `eval 'foreach ( get_users( array( "role" => "administrator", "fields" => "ID" ) ) as $id ) { delete_user_meta( $id, "perflaunch_dismissed_noindex_notice" ); }'` );
		} );

		test.afterAll( () => {
			wpCli( `eval 'foreach ( get_users( array( "role" => "administrator", "fields" => "ID" ) ) as $id ) { delete_user_meta( $id, "perflaunch_dismissed_noindex_notice" ); }'` );
			testsCli( `rm -f ${ FORCED_TYPE_FILE }` );
			environmentProbe( 'off' );
		} );

		for ( const scheme of [ 'light', 'dark' ] as const ) {
			test( `the Dashboard with the notice shown has no serious or critical axe violation, ${ scheme }`, async ( { admin, page } ) => {
				await page.emulateMedia( { colorScheme: scheme } );
				await admin.visitAdminPage( 'index.php' );
				await expect( page.locator( '.notice-warning', { hasText: NOTICE_TEXT } ) ).toBeVisible( { timeout: SLOW_PAGE_MS } );
				await expectAccessible( page, `dashboard-${ scheme }` );
			} );
		}

		test( 'keyboard only: the notice reaches its two links and Dismiss, each with a focus ring', async ( { admin, page } ) => {
			await admin.visitAdminPage( 'index.php' );
			const notice = page.locator( '.notice-warning', { hasText: NOTICE_TEXT } );
			await expect( notice ).toBeVisible( { timeout: SLOW_PAGE_MS } );

			const wanted = [ 'Settings → Reading', 'See the launch checklist', 'Learn more', 'Dismiss for 30 days' ];
			const stops = await tabStops(
				page,
				() => {
					const heading = document.querySelector< HTMLElement >( '.wrap h1' );
					heading?.setAttribute( 'tabindex', '-1' );
					heading?.focus();
				},
				wanted
			);

			expect( stops.map( ( s ) => s.label ), 'Tab order of the notice' ).toEqual( wanted );
			for ( const stop of stops ) {
				expect( stop.visible, `focus ring on ${ stop.label }` ).toBe( true );
			}
		} );
	} );
} );
