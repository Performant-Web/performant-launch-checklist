import { test, expect, type RequestUtils } from '@wordpress/e2e-test-utils-playwright';
import type { Browser, Page } from '@playwright/test';
import { securityProbe, wpCli } from '../utils/debug-log';
import { setPluginStatus, OUR_SCREEN } from '../utils/main-flow';
import { submitLoginForm } from '../utils/login';

// Org pain suite, security (QUALITY §3, SPEC §13): every entry point of ours refuses anonymous users,
// subscribers and requests without a valid nonce, and nothing changes. An empty plugin has none. The
// PR that adds one (a REST route, an admin-ajax or admin-post action) lists it here and adds its
// refusals: anonymous, a subscriber with their own valid nonce, and the administrator with a missing
// or wrong one. tests/e2e/fixtures/security-probe.php lists our hooks and routes, and gives a user's
// own nonce for an action (`nonce_for`).
const REST: string[] = [];
const AJAX: string[] = [];
const ADMIN_POST: string[] = [
	'admin_post_perflaunch_dismiss_noindex_notice',
	'admin_post_perflaunch_ignore',
	'admin_post_perflaunch_keep_data',
	'admin_post_perflaunch_unignore',
	'admin_post_perflaunch_visitor_check',
	'admin_post_perflaunch_visitor_pages',
];

const KEEP_DATA = 'perflaunch_keep_data';
const IGNORE = 'perflaunch_ignore';
const UNIGNORE = 'perflaunch_unignore';
// A check id the Registry knows. The nonce for these two actions is bound to it (IgnoreAction::nonce_action).
const CHECK = 'noindex';
const IGNORED_OPTION = 'perflaunch_ignored';

type Probe = { ajax: string[]; admin_post: string[]; rest: string[]; nonce: string };

test.describe( 'Org pain suite: our entry points', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		securityProbe( 'on' );
	} );

	test.afterAll( () => securityProbe( 'off' ) );

	test( 'are the ones this spec checks', async ( { page } ) => {
		const response = await page.request.get( '/wp-admin/admin-ajax.php?action=e2e_security_probe' );
		expect( response.status(), 'the security probe answers' ).toBe( 200 );
		const found = ( await response.json() ) as Probe;
		expect( found.rest, 'REST routes of ours (add them to this spec)' ).toEqual( REST );
		expect( found.ajax, 'admin-ajax actions of ours (add them to this spec)' ).toEqual( AJAX );
		expect( found.admin_post, 'admin-post actions of ours (add them to this spec)' ).toEqual( ADMIN_POST );
	} );
} );

/** Post the keep-data form, ticked, with this nonce (or none). */
async function postKeepData( page: Page, nonce: string | null ) {
	const form: Record< string, string > = { action: KEEP_DATA, [ KEEP_DATA ]: '1' };
	if ( nonce !== null ) {
		form._wpnonce = nonce;
	}
	return page.request.post( '/wp-admin/admin-post.php', { form, maxRedirects: 0 } );
}

/** Whether the administrator's screen shows the box ticked. */
async function keepDataTicked( page: Page ): Promise< boolean > {
	await page.goto( OUR_SCREEN ?? '' );
	return page.locator( `input[name="${ KEEP_DATA }"]` ).isChecked();
}

async function subscriberPage( browser: Browser, requestUtils: RequestUtils ) {
	const login = `subscriber${ Date.now() }`;
	const password = 'Subscriber-pass-1!';
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/users',
		data: { username: login, email: `${ login }@example.test`, password, roles: [ 'subscriber' ] },
	} );
	const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
	const page = await context.newPage();
	await submitLoginForm( page, login, password );
	return page;
}

test.describe( 'Org pain suite: admin-post.php?action=perflaunch_keep_data', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await setPluginStatus( requestUtils, 'active' );
		securityProbe( 'on' );
	} );

	test.afterAll( () => securityProbe( 'off' ) );

	test( 'refuses anonymous users, subscribers, and a missing or wrong nonce, and stores nothing', async ( {
		page,
		browser,
		requestUtils,
	} ) => {
		expect( await keepDataTicked( page ), 'unticked before' ).toBe( false );

		const anonymous = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const anonymousResponse = await anonymous.request.post( '/wp-admin/admin-post.php', {
			form: { action: KEEP_DATA, [ KEEP_DATA ]: '1' },
			maxRedirects: 0,
		} );
		expect( anonymousResponse.status(), 'anonymous' ).toBeGreaterThanOrEqual( 400 );
		await anonymous.close();

		const subscriber = await subscriberPage( browser, requestUtils );
		const probe = await subscriber.request.get(
			`/wp-admin/admin-ajax.php?action=e2e_security_probe&nonce_for=${ KEEP_DATA }`
		);
		const { nonce } = ( await probe.json() ) as Probe;
		expect( nonce, 'the subscriber has a nonce of their own' ).not.toBe( '' );
		expect( ( await postKeepData( subscriber, nonce ) ).status(), 'subscriber with their own nonce' ).toBe( 403 );
		await subscriber.context().close();

		expect( ( await postKeepData( page, null ) ).status(), 'administrator, missing nonce' ).toBe( 403 );
		expect( ( await postKeepData( page, 'wrong-nonce' ) ).status(), 'administrator, wrong nonce' ).toBe( 403 );

		expect( await keepDataTicked( page ), 'still unticked after' ).toBe( false );
	} );
} );

/** Post an ignore or stop-ignoring form for one check, with this nonce (or none). */
async function postIgnoreForm( page: Page, action: string, nonce: string | null ) {
	const form: Record< string, string > = { action, check: CHECK };
	if ( nonce !== null ) {
		form._wpnonce = nonce;
	}
	return page.request.post( '/wp-admin/admin-post.php', { form, maxRedirects: 0 } );
}

/** The ignore list as stored: empty when the option does not exist. */
function storedIgnoreList(): string {
	return wpCli( `option get ${ IGNORED_OPTION } --format=json` ).trim();
}

for ( const [ action, startsWith ] of [
	[ IGNORE, '' ],
	[ UNIGNORE, `["${ CHECK }"]` ],
] ) {
	test.describe( `Org pain suite: admin-post.php?action=${ action }`, () => {
		test.beforeAll( async ( { requestUtils } ) => {
			await setPluginStatus( requestUtils, 'active' );
			securityProbe( 'on' );
		} );

		test.afterAll( () => {
			securityProbe( 'off' );
			wpCli( `option delete ${ IGNORED_OPTION }` );
		} );

		test( 'refuses anonymous users, subscribers, and a missing or wrong nonce, and stores nothing', async ( {
			page,
			browser,
			requestUtils,
		} ) => {
			wpCli( `option delete ${ IGNORED_OPTION }` );
			if ( startsWith ) {
				wpCli( `option update ${ IGNORED_OPTION } '${ startsWith }' --format=json` );
			}
			const before = storedIgnoreList();

			const anonymous = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
			const anonymousResponse = await anonymous.request.post( '/wp-admin/admin-post.php', {
				form: { action, check: CHECK },
				maxRedirects: 0,
			} );
			expect( anonymousResponse.status(), 'anonymous' ).toBeGreaterThanOrEqual( 400 );
			await anonymous.close();

			const subscriber = await subscriberPage( browser, requestUtils );
			const probe = await subscriber.request.get(
				`/wp-admin/admin-ajax.php?action=e2e_security_probe&nonce_for=${ action }_${ CHECK }`
			);
			const { nonce } = ( await probe.json() ) as Probe;
			expect( nonce, 'the subscriber has a nonce of their own' ).not.toBe( '' );
			expect( ( await postIgnoreForm( subscriber, action, nonce ) ).status(), 'subscriber with their own nonce' ).toBe( 403 );
			await subscriber.context().close();

			expect( ( await postIgnoreForm( page, action, null ) ).status(), 'administrator, missing nonce' ).toBe( 403 );
			expect( ( await postIgnoreForm( page, action, 'wrong-nonce' ) ).status(), 'administrator, wrong nonce' ).toBe( 403 );

			expect( storedIgnoreList(), 'the ignore list is unchanged' ).toBe( before );
		} );
	} );
}

/** Post a form with this nonce (or none) to admin-post.php. */
async function postForm( page: Page, form: Record< string, string >, nonce: string | null ) {
	const data = nonce === null ? form : { ...form, _wpnonce: nonce };
	return page.request.post( '/wp-admin/admin-post.php', { form: data, maxRedirects: 0 } );
}

// The Dashboard notice's dismissal (#125) and the visitor check's two posts (#133). What each one
// would store is read back, so a refused post is shown to change nothing.
const VISITOR_OPTION = 'perflaunch_visitor_check';
const DISMISS_META = 'perflaunch_dismissed_noindex_notice';
const FORMS: Array< { action: string; form: Record< string, string >; stored: () => string } > = [
	{
		action: 'perflaunch_dismiss_noindex_notice',
		form: {},
		stored: () => wpCli( `user meta get 1 ${ DISMISS_META } --format=json` ).trim(),
	},
	{
		action: 'perflaunch_visitor_check',
		form: {},
		stored: () => wpCli( `option get ${ VISITOR_OPTION } --format=json` ).trim(),
	},
	{
		action: 'perflaunch_visitor_pages',
		form: { 'perflaunch_pages[]': '1' },
		stored: () => wpCli( `option get ${ VISITOR_OPTION } --format=json` ).trim(),
	},
];

for ( const { action, form, stored } of FORMS ) {
	test.describe( `Org pain suite: admin-post.php?action=${ action }`, () => {
		test.beforeAll( async ( { requestUtils } ) => {
			await setPluginStatus( requestUtils, 'active' );
			securityProbe( 'on' );
		} );

		test.afterAll( () => {
			securityProbe( 'off' );
			wpCli( `option delete ${ VISITOR_OPTION }` );
			wpCli( `user meta delete 1 ${ DISMISS_META }` );
		} );

		test( 'refuses anonymous users, subscribers, and a missing or wrong nonce, and stores nothing', async ( {
			page,
			browser,
			requestUtils,
		} ) => {
			wpCli( `option delete ${ VISITOR_OPTION }` );
			wpCli( `user meta delete 1 ${ DISMISS_META }` );
			const before = stored();
			const fields = { action, ...form };

			const anonymous = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
			const anonymousResponse = await anonymous.request.post( '/wp-admin/admin-post.php', {
				form: fields,
				maxRedirects: 0,
			} );
			expect( anonymousResponse.status(), 'anonymous' ).toBeGreaterThanOrEqual( 400 );
			await anonymous.close();

			const subscriber = await subscriberPage( browser, requestUtils );
			const probe = await subscriber.request.get(
				`/wp-admin/admin-ajax.php?action=e2e_security_probe&nonce_for=${ action }`
			);
			const { nonce } = ( await probe.json() ) as Probe;
			expect( nonce, 'the subscriber has a nonce of their own' ).not.toBe( '' );
			expect( ( await postForm( subscriber, fields, nonce ) ).status(), 'subscriber with their own nonce' ).toBe( 403 );
			await subscriber.context().close();

			expect( ( await postForm( page, fields, null ) ).status(), 'administrator, missing nonce' ).toBe( 403 );
			expect( ( await postForm( page, fields, 'wrong-nonce' ) ).status(), 'administrator, wrong nonce' ).toBe( 403 );

			expect( stored(), 'nothing is stored' ).toBe( before );
		} );
	} );
}
