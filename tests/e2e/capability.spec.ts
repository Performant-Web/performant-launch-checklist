import { test, expect, type RequestUtils } from '@wordpress/e2e-test-utils-playwright';

// A fixed login, so the suite leaves nothing behind and needs no clock (QUALITY §8.1 item 4).
const LOGIN = 'perflaunch-editor';
const PASSWORD = 'Editor-pass-1!';
const EMAIL = 'perflaunch-editor@example.test';

type RestUser = { id: number; username: string };

async function findEditors( requestUtils: RequestUtils ): Promise< RestUser[] > {
	const users: RestUser[] = await requestUtils.rest( {
		method: 'GET',
		path: '/wp/v2/users',
		params: { search: LOGIN, context: 'edit' },
	} );
	return users.filter( ( user ) => user.username === LOGIN );
}

async function deleteEditors( requestUtils: RequestUtils ): Promise< void > {
	for ( const user of await findEditors( requestUtils ) ) {
		await requestUtils.rest( {
			method: 'DELETE',
			path: `/wp/v2/users/${ user.id }`,
			params: { force: true, reassign: 1 },
		} );
	}
}

test.describe( 'an editor on the Launch Checklist screen', () => {
	test.beforeAll( async ( { requestUtils } ) => {
		await deleteEditors( requestUtils );
		await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users',
			data: { username: LOGIN, email: EMAIL, password: PASSWORD, roles: [ 'editor' ] },
		} );
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await deleteEditors( requestUtils );
		expect( await findEditors( requestUtils ) ).toEqual( [] );
	} );

	test( 'has no menu item and is not allowed on the screen', async ( { browser } ) => {
		const context = await browser.newContext( { storageState: { cookies: [], origins: [] } } );
		const editor = await context.newPage();
		await editor.goto( '/wp-login.php' );
		await editor.locator( '#user_login' ).fill( LOGIN );
		await editor.locator( '#user_pass' ).fill( PASSWORD );
		await editor.locator( '#wp-submit' ).click();
		await expect( editor.locator( '#wpadminbar' ) ).toBeAttached();

		await expect( editor.locator( '#adminmenu a[href*="page=performant-launch-checklist"]' ) ).toHaveCount( 0 );
		await editor.goto( '/wp-admin/tools.php?page=performant-launch-checklist' );
		await expect( editor.getByText( /not allowed to access this page/ ) ).toBeVisible();
		await context.close();
	} );
} );
