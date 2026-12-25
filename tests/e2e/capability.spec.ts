import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test( 'an editor has no menu item and is not allowed on the screen', async ( { page, requestUtils, browser } ) => {
	const login = `editor${ Date.now() }`;
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/users',
		data: { username: login, email: `${ login }@example.test`, password: 'Editor-pass-1!', roles: [ 'editor' ] },
	} );
	const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
	const editor = await context.newPage();
	await editor.goto( '/wp-login.php' );
	await editor.locator( '#user_login' ).fill( login );
	await editor.locator( '#user_pass' ).fill( 'Editor-pass-1!' );
	await editor.locator( '#wp-submit' ).click();
	await expect( editor.locator( '#wpadminbar' ) ).toBeAttached();

	await expect( editor.locator( '#adminmenu a[href*="page=performant-launch-checklist"]' ) ).toHaveCount( 0 );
	await editor.goto( '/wp-admin/tools.php?page=performant-launch-checklist' );
	await expect( editor.getByText( /not allowed to access this page/ ) ).toBeVisible();
	await context.close();
	void page;
} );
