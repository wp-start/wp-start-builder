// @ts-check
/**
 * Milestone 1 smoke test: plugin active, editor boots without JS errors, a
 * design saves through the REST API and renders on the front end.
 */
const { test, expect } = require( '@playwright/test' );
const { wpCliValue, login, saveTree } = require( './utils/wp' );

test( 'plugin is active and listed under its own name', async ( { page } ) => {
	await login( page );
	await page.goto( '/wp-admin/plugins.php' );
	const row = page.locator( 'tr[data-slug="wp-start-builder"]' );
	await expect( row ).toHaveClass( /active/ );
	await expect( row ).toContainText( 'WP-Start Builder' );
} );

test( 'editor boots, saves a design and the front end renders it', async ( { page } ) => {
	const postId = wpCliValue( [ 'post', 'create', '--post_type=page', '--post_status=publish', '--post_title=E2E Smoke', '--porcelain' ] );
	expect( postId ).toMatch( /^\d+$/ );

	const errors = [];
	page.on( 'pageerror', ( err ) => errors.push( err.message ) );
	page.on( 'console', ( msg ) => msg.type() === 'error' && errors.push( msg.text() ) );

	await login( page );
	await page.goto( `/?wpstart_builder_editor=${ postId }` );
	await expect( page.locator( '#wpstart-app' ) ).toBeVisible();
	await expect( page.locator( '#wpstart-canvas-frame' ) ).toBeVisible();

	const tree = [ {
		type: 'section', id: 'e2esec', settings: { content: {} },
		children: [ { type: 'heading', id: 'e2ehead', settings: { content: { text: 'Hello from WP-Start Builder E2E', tag: 'h2' } } } ],
	} ];
	const result = await saveTree( page, postId, tree );
	expect( result.status, JSON.stringify( result.body ) ).toBe( 200 );

	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByRole( 'heading', { name: 'Hello from WP-Start Builder E2E' } ) ).toBeVisible();

	expect( errors, errors.join( '\n' ) ).toEqual( [] );
} );
