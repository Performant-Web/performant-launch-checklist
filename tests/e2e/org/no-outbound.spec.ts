import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { isOffSite, outboundLogger, outboundRequests, runDueCron, wpCli } from '../utils/debug-log';
import { mainFlow, setPluginStatus } from '../utils/main-flow';

// Org pain suite, no-outbound (QUALITY §3, SPEC §13 "No outside connections"): with
// default settings, activating the plugin, the main flow (log in, edit a page, open our screen once there is one) and
// the due cron events make no outbound request from our files; loopbacks to the site itself are
// allowed. The test-only mu-plugin tests/e2e/fixtures/outbound-logger.php notes every
// pre_http_request with its call stack. On the front end, the browser asks no other host with the
// plugin active than it does with the plugin inactive.
const OURS = 'plugins/performant-launch-checklist/';

test.describe( 'Org pain suite: no outbound requests', () => {
	test.describe.configure( { timeout: 300_000 } );

	let frontEnd: string[] = [];
	let postId = 0;

	test.beforeAll( async ( { requestUtils } ) => {
		const post = await requestUtils.createPost( { title: 'No outbound post', content: 'Read.', status: 'publish' } );
		postId = post.id;
		frontEnd = [ '/', new URL( post.link ).pathname + new URL( post.link ).search, '/?p=999999999' ];
		outboundLogger( 'on' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		outboundLogger( 'off' );
		wpCli( 'option delete perflaunch_visitor_check' );
		await setPluginStatus( requestUtils, 'active' );
		await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/posts/${ postId }`, params: { force: true } } );
		await requestUtils.deleteAllPages();
	} );

	test( 'activation, the main flow and cron send nothing off the site from our files', async ( { browser, page, admin, editor, requestUtils } ) => {
		await setPluginStatus( requestUtils, 'inactive' );
		outboundRequests();

		await setPluginStatus( requestUtils, 'active' );
		await mainFlow( { browser, page, admin, editor, requestUtils } );
		runDueCron();

		const requests = outboundRequests();
		console.table( requests.map( ( request ) => ( { url: request.url, loopback: request.loopback } ) ) );
		const ours = requests.filter( ( request ) => ! request.loopback && request.callers.some( ( file ) => file.startsWith( OURS ) ) );
		expect( ours, 'outbound requests made from our files (SPEC §13)' ).toEqual( [] );
	} );

	test( 'pressing Check sends requests to the site\'s own host only (SPEC §6.2, flow 9)', async ( { admin, page, requestUtils, baseURL } ) => {
		const site = new URL( baseURL ?? 'http://localhost' ).host;
		await setPluginStatus( requestUtils, 'active' );
		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );

		// Loopbacks to the site itself are allowed after Check; any other host fails the spec.
		outboundRequests();
		await page.locator( '#perflaunch-visitor-check' ).click();
		await expect( page.locator( 'p', { hasText: /^Last checked:/ } ) ).toBeVisible( { timeout: 60_000 } );

		const requests = outboundRequests();
		console.table( requests.map( ( request ) => ( { url: request.url, loopback: request.loopback } ) ) );
		expect(
			requests.filter( ( request ) => isOffSite( request.url, site ) ),
			'requests made by pressing Check, to a host other than the site\'s own'
		).toEqual( [] );
	} );

	test( 'the off-site filter reports example.org and allows the site\'s own address (self-check, no network)', async ( { baseURL } ) => {
		const site = new URL( baseURL ?? 'http://localhost' ).host;
		expect( isOffSite( `${ baseURL ?? 'http://localhost' }/wp-admin/admin-ajax.php`, site ), 'the site\'s own address is allowed' ).toBe( false );
		expect( isOffSite( 'https://example.org/', site ), 'example.org is reported as off the site' ).toBe( true );
	} );

	test( 'front-end pages ask no other host than they do without us', async ( { browser, requestUtils, baseURL } ) => {
		const site = new URL( baseURL ?? 'http://localhost' ).host;

		/** Every request the front-end pages make to a host other than the site's, as `path → url`. */
		const elsewhere = async (): Promise< string[] > => {
			const visitor = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
			const page = await visitor.newPage();
			const found: string[] = [];
			page.on( 'request', ( request ) => {
				const url = new URL( request.url() );
				if ( /^https?:$/.test( url.protocol ) && url.host !== site ) {
					found.push( `${ new URL( page.url() ).pathname } → ${ request.url() }` );
				}
			} );
			for ( const path of frontEnd ) {
				await page.goto( path, { waitUntil: 'load' } );
			}
			await visitor.close();
			return found;
		};

		// Core and the theme may ask other hosts (Gravatar for the author's avatar): that isn't ours.
		await setPluginStatus( requestUtils, 'inactive' );
		const without = new Set( await elsewhere() );
		await setPluginStatus( requestUtils, 'active' );
		const added = ( await elsewhere() ).filter( ( request ) => ! without.has( request ) );
		expect( added, 'front-end requests to other hosts that only happen with the plugin active' ).toEqual( [] );
	} );
} );
