import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test( 'an administrator sees ten rows and a top line that matches the fixes', async ( { admin, page } ) => {
	await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );

	await expect( page.getByRole( 'heading', { level: 1, name: 'Launch Checklist' } ) ).toBeVisible();
	await expect( page.locator( 'table.widefat tbody tr' ) ).toHaveCount( 10 );

	const fixes = await page.locator( 'table.widefat tbody tr td:nth-child(2)', { hasText: /^Fix$/ } ).count();
	const headline = ( await page.locator( '.wrap h2' ).first().textContent() ) ?? '';
	if ( fixes === 0 ) {
		expect( headline ).toMatch( /needs fixing/ );
	} else {
		expect( headline ).toBe( `${ fixes } ${ fixes === 1 ? 'thing' : 'things' } to fix` );
	}
	await expect( page.getByText( /WordPress reports this site as|No environment type is set/ ) ).toBeVisible();
} );
