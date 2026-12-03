// @ts-check
/**
 * Milestone 1 smoke test: the plugin is active, the visual editor boots
 * without JavaScript errors, a design saves through the REST API and renders
 * on the front end.
 *
 * Credentials are wp-env's documented local defaults (admin / password) for
 * the throw-away CI environment.
 */
const { test, expect } = require( '@playwright/test' );
const { execFileSync } = require( 'node:child_process' );

const WP_ENV = [ '--yes', '@wordpress/env@12.3.0' ];

function wpCli( args ) {
	return execFileSync( 'npx', [ ...WP_ENV, 'run', 'cli', 'wp', ...args ], { encoding: 'utf8' } ).trim();
}

async function login( page ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'password' );
	await page.click( '#wp-submit' );
	await expect( page ).toHaveURL( /wp-admin/ );
}

test( 'plugin is active and listed under its own name', async ( { page } ) => {
	await login( page );
	await page.goto( '/wp-admin/plugins.php' );
	const row = page.locator( 'tr[data-slug="wp-start-builder"]' );
	await expect( row ).toHaveClass( /active/ );
	await expect( row ).toContainText( 'WP-Start Builder' );
} );

test( 'editor boots, saves a design and the front end renders it', async ( { page } ) => {
	const postId = wpCli( [ 'post', 'create', '--post_type=page', '--post_status=publish', '--post_title=E2E Smoke', '--porcelain' ] ).split( /\s+/ ).pop();
	expect( postId ).toMatch( /^\d+$/ );

	const errors = [];
	page.on( 'pageerror', ( err ) => errors.push( err.message ) );
	page.on( 'console', ( msg ) => msg.type() === 'error' && errors.push( msg.text() ) );

	await login( page );
	await page.goto( `/?wpstart_builder_editor=${ postId }` );
	await expect( page.locator( '#wpstart-app' ) ).toBeVisible();
	await expect( page.locator( '#wpstart-canvas-frame' ) ).toBeVisible();

	const result = await page.evaluate( async ( id ) => {
		const boot = window.WPSTART_BUILDER_BOOT;
		const tree = [ {
			type: 'section',
			id: 'e2esec',
			settings: { content: {} },
			children: [ { type: 'heading', id: 'e2ehead', settings: { content: { text: 'Hello from WP-Start Builder E2E', tag: 'h2' } } } ],
		} ];
		const res = await fetch( boot.restUrl + '/save', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': boot.restNonce },
			body: JSON.stringify( { post_id: Number( id ), tree } ),
		} );
		return { status: res.status, body: await res.json() };
	}, postId );
	expect( result.status, JSON.stringify( result.body ) ).toBe( 200 );

	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByRole( 'heading', { name: 'Hello from WP-Start Builder E2E' } ) ).toBeVisible();

	expect( errors, errors.join( '\n' ) ).toEqual( [] );
} );
