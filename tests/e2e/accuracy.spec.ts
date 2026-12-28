import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { wpCli } from './utils/debug-log';

// Accuracy audit (QUALITY §1, §9): each row below is compared with WordPress's own answer. The
// expected state is computed here from the option's value and SPEC §7's rule, never from our PHP.

const DEFAULT_TAGLINE = 'Just another WordPress site';

function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

// Quote a value for the shell that runs WP-CLI, so an original value with a quote restores exactly.
function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } '${ value.replace( /'/g, `'\\''` ) }'` );
}

// WordPress's own answer for a PHP expression, through WP-CLI.
function wpEval( php: string ): string {
	return wpCli( `eval '${ php.replace( /'/g, `'\\''` ) }'` ).trim();
}

type Rule = {
	label: string;
	option: string;
	passing: string;
	failing: string;
	expected: ( value: string ) => string;
};

// SPEC §7, check 1: `blog_public` is `0` is a fix, unless the environment is staging, local or
// development, where it reads "Expected".
function searchEnginesState( value: string ): string {
	if ( value !== '0' ) {
		return 'Pass';
	}
	const type = wpEval( 'echo wp_get_environment_type();' );
	return [ 'staging', 'local', 'development' ].includes( type ) ? 'Expected' : 'Fix';
}

// SPEC §7, check 3: the tagline equals the default in English or in the site's language.
function taglineState( value: string ): string {
	const tagline = value.trim();
	const translated = wpEval( `echo translate( "${ DEFAULT_TAGLINE }" );` );
	return tagline !== '' && [ DEFAULT_TAGLINE, translated ].includes( tagline ) ? 'Fix' : 'Pass';
}

// SPEC §7, check 7: an empty (plain) permalink structure is a fix.
function permalinksState( value: string ): string {
	return value === '' ? 'Fix' : 'Pass';
}

const RULES: Rule[] = [
	{ label: 'Search engines', option: 'blog_public', passing: '1', failing: '0', expected: searchEnginesState },
	{ label: 'Tagline', option: 'blogdescription', passing: 'Hand-made bread, baked daily', failing: DEFAULT_TAGLINE, expected: taglineState },
	{ label: 'Permalinks', option: 'permalink_structure', passing: '/%postname%/', failing: '', expected: permalinksState },
];

const OPTIONS = RULES.map( ( rule ) => rule.option );

async function rowState( page: Page, label: string ): Promise< string > {
	const row = page.locator( 'table.widefat tbody tr' ).filter( {
		has: page.locator( 'td:first-child', { hasText: new RegExp( `^${ label }$` ) } ),
	} );
	await expect( row ).toHaveCount( 1 );
	return ( ( await row.locator( 'td:nth-child(2)' ).textContent() ) ?? '' ).trim();
}

test.describe( 'Admin Screen, accuracy against WordPress', () => {
	const originals: Record< string, string > = {};

	test.beforeEach( () => {
		for ( const option of OPTIONS ) {
			originals[ option ] = readOption( option );
		}
	} );

	test.afterEach( () => {
		for ( const option of OPTIONS ) {
			setOption( option, originals[ option ] );
		}
		for ( const option of OPTIONS ) {
			expect( readOption( option ), `${ option } is restored` ).toBe( originals[ option ] );
		}
	} );

	for ( const rule of RULES ) {
		test( `the ${ rule.label } row matches wp option get ${ rule.option }`, async ( { admin, page } ) => {
			for ( const value of [ rule.passing, rule.failing ] ) {
				setOption( rule.option, value );
				const actual = readOption( rule.option );
				expect( actual, `${ rule.option } was set` ).toBe( value );

				await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
				expect( await rowState( page, rule.label ), `${ rule.label } with ${ rule.option } = "${ actual }"` ).toBe(
					rule.expected( actual )
				);
			}
		} );
	}
} );
