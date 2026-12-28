import { test, expect } from '@wordpress/e2e-test-utils-playwright';
import type { Page } from '@playwright/test';
import { testsCli, wpCli } from './utils/debug-log';

// Accuracy audit (QUALITY §1, §9): each row below is compared with WordPress's own answer. The
// expected state is computed here from the option's value and SPEC §7's rule, never from our PHP.

const DEFAULT_TAGLINE = 'Just another WordPress site';

// The environment types the Search engines row is checked under: one where it is only "Expected",
// one where it is a "Fix". The spec forces the type through the probe, so the run does not depend
// on the stack's own environment type.
const ENVIRONMENT_TYPES = [ 'staging', 'production' ];
const FORCED_TYPE_FILE = 'wp-content/perflaunch-test-environment-type.txt';

// Quote a value for the shell that runs WP-CLI, so an original value with a quote restores exactly.
function quote( value: string ): string {
	return `'${ value.replace( /'/g, `'\\''` ) }'`;
}

function readOption( name: string ): string {
	return wpCli( `option get ${ name }` ).trim();
}

function setOption( name: string, value: string ): void {
	wpCli( `option update ${ name } ${ quote( value ) }` );
}

// WordPress's own answer for a PHP expression, through WP-CLI.
function wpEval( php: string ): string {
	return wpCli( `eval '${ php.replace( /'/g, `'\\''` ) }'` ).trim();
}

// Test-only probe (tests/e2e/fixtures/environment-type-probe.php): `on` copies it into the tests
// site's mu-plugins, `off` removes it.
function environmentProbe( action: 'on' | 'off' ): void {
	testsCli(
		action === 'on'
			? 'mkdir -p wp-content/mu-plugins && cp wp-content/plugins/performant-launch-checklist/tests/e2e/fixtures/environment-type-probe.php wp-content/mu-plugins/perflaunch-environment-type.php'
			: 'rm -f wp-content/mu-plugins/perflaunch-environment-type.php'
	);
}

// The environment type the probe forces, or none when the file is empty ('').
function forceEnvironmentType( type: string ): void {
	testsCli( type ? `printf '%s' ${ quote( type ) } > ${ FORCED_TYPE_FILE }` : `rm -f ${ FORCED_TYPE_FILE }` );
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
function searchEnginesState( value: string, type: string ): string {
	if ( value !== '0' ) {
		return 'Pass';
	}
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
	{ label: 'Tagline', option: 'blogdescription', passing: 'Hand-made bread, baked daily', failing: DEFAULT_TAGLINE, expected: taglineState },
	{ label: 'Permalinks', option: 'permalink_structure', passing: '/%postname%/', failing: '', expected: permalinksState },
];

const OPTIONS = [ 'blog_public', ...RULES.map( ( rule ) => rule.option ) ];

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
		environmentProbe( 'on' );
	} );

	test.afterEach( () => {
		forceEnvironmentType( '' );
		environmentProbe( 'off' );
		for ( const option of OPTIONS ) {
			setOption( option, originals[ option ] );
		}
		for ( const option of OPTIONS ) {
			expect( readOption( option ), `${ option } is restored` ).toBe( originals[ option ] );
		}
		expect( testsCli( `test -e ${ FORCED_TYPE_FILE } && echo present || echo absent` ).trim(), 'forced type is removed' ).toBe( 'absent' );
	} );

	test( 'the Search engines row matches wp option get blog_public under each environment type', async ( { admin, page } ) => {
		for ( const type of ENVIRONMENT_TYPES ) {
			forceEnvironmentType( type );
			expect( wpEval( 'echo wp_get_environment_type();' ), 'environment type was set' ).toBe( type );

			for ( const value of [ '1', '0' ] ) {
				setOption( 'blog_public', value );
				const actual = readOption( 'blog_public' );
				expect( actual, 'blog_public was set' ).toBe( value );

				await admin.visitAdminPage( 'tools.php', 'page=performant-launch-checklist' );
				expect( await rowState( page, 'Search engines' ), `Search engines with blog_public = "${ actual }" on ${ type }` ).toBe(
					searchEnginesState( actual, type )
				);
			}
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
