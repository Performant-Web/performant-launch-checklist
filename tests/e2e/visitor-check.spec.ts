import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import { isOffSite, outboundLogger, outboundRequests, wpCli } from './utils/debug-log';

// Flow 9 (v0.3, SPEC §7 "Visitor check", DECISIONS row 136): pick one published page, press
// "Check what a visitor sees", read the two lines (home page and the picked page), reload, and the
// same lines show without a new request. The lab may refuse loopback requests, so the spec asserts
// the lines exist and their states are allowed words, not that the pages pass.
const OURS = 'plugins/performant-launch-checklist/';
const ALLOWED_STATES = [ 'Pass', 'Fix', 'Could not check', 'Expected' ];

test.describe( 'Visitor check, flow 9', () => {
	test.describe.configure( { timeout: 200_000 } );

	let pageId = 0;
	let pageLink = '';

	test.beforeAll( async ( { requestUtils } ) => {
		wpCli( 'option delete perflaunch_visitor_check' );
		const created = await requestUtils.createPage( { title: 'Visitor check page', content: 'Seen by a visitor.', status: 'publish' } );
		pageId = created.id;
		pageLink = created.link;
		outboundLogger( 'on' );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		outboundLogger( 'off' );
		wpCli( 'option delete perflaunch_visitor_check' );
		await requestUtils.rest( { method: 'DELETE', path: `/wp/v2/pages/${ pageId }`, params: { force: true } } );
	} );

	test( 'pick a page, press Check, see two lines, and see them again after a reload', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
		await expect( page.locator( 'p', { hasText: 'Not checked yet.' } ) ).toBeVisible();

		// Pick the page by its address, Save, and the field shows its id.
		await page.locator( '#perflaunch-page-0' ).fill( pageLink );
		await page.locator( 'form:has(#perflaunch-page-0) #submit' ).click();
		await expect( page.locator( '#perflaunch-page-0' ) ).toHaveValue( String( pageId ) );

		// Press Check. The requests it makes are the site's own; the spec reads them after the run.
		outboundRequests();
		await page.locator( '#perflaunch-visitor-check' ).click();
		await expect( page.locator( 'p', { hasText: /^Last checked:/ } ) ).toBeVisible( { timeout: 60_000 } );

		const rows = page.locator( 'xpath=//h2[contains(., "What a visitor sees")]/following-sibling::ul[1]/li' );
		await expect( rows ).toHaveCount( 2 );
		await expect( rows.nth( 0 ) ).toContainText( 'Home page' );
		await expect( rows.nth( 1 ) ).toContainText( 'Visitor check page' );
		for ( const state of await rows.locator( 'strong' ).allTextContents() ) {
			expect( ALLOWED_STATES, `state "${ state }" is one of the allowed words` ).toContain( state );
		}

		const siteHost = new URL( pageLink ).host;
		const sent = outboundRequests();
		expect(
			sent.filter( ( request ) => isOffSite( request.url, siteHost ) ),
			'requests made by Check go to the site\'s own host only'
		).toEqual( [] );

		// Reload: the stored result shows again, and our files ask for nothing.
		outboundRequests();
		await page.reload();
		await expect( rows ).toHaveCount( 2 );
		await expect( rows.nth( 0 ) ).toContainText( 'Home page' );
		await expect( rows.nth( 1 ) ).toContainText( 'Visitor check page' );
		const afterReload = outboundRequests().filter( ( request ) => request.callers.some( ( file ) => file.startsWith( OURS ) ) );
		expect( afterReload, 'the reload made no request from our files' ).toEqual( [] );
	} );
} );
