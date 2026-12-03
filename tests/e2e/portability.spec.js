// @ts-check
/**
 * Milestone 2: content survives deactivation.
 *
 * 1. Design and publish a page.  2. Re-open and change it.  3. View it.
 * 4. Deactivate the builder.  5. Content + basic layout still render, and the
 *    block editor loads every block as valid.  6. Re-activate and edit again.
 */
const { test, expect } = require( '@playwright/test' );
const { wpCli, wpCliValue, login, saveTree } = require( './utils/wp' );

test.describe.configure( { mode: 'serial' } );

const design = ( headline ) => [ {
	type: 'section', id: 'psec', settings: { content: {} },
	children: [
		{ type: 'heading', id: 'phead', settings: { content: { text: headline, tag: 'h1' } } },
		{ type: 'text', id: 'ptext', settings: { content: { text: 'Portable paragraph with <strong>bold</strong> text.' } } },
		{ type: 'button', id: 'pbtn', settings: { content: { text: 'Book a call', url: 'https://example.com/book' } } },
		{
			type: 'columns', id: 'pcols', settings: { content: {} },
			children: [
				{ type: 'column', id: 'pc1', settings: { content: {} }, children: [ { type: 'heading', id: 'pc1h', settings: { content: { text: 'Left column', tag: 'h3' } } } ] },
				{ type: 'column', id: 'pc2', settings: { content: {} }, children: [ { type: 'icon_list', id: 'pc2l', settings: { content: { items: [ { text: 'First point' }, { text: 'Second point' } ] } } } ] },
			],
		},
		{ type: 'spacer', id: 'psp', settings: { content: { height: '32px' } } },
		{ type: 'divider', id: 'pdiv', settings: { content: {} } },
		{ type: 'pricing_table', id: 'pprice', settings: { content: {} } },
	],
} ];

let postId;

test.afterAll( () => {
	// Leave the environment as we found it, even when a step failed.
	try { wpCli( [ 'plugin', 'activate', 'wp-start-builder' ] ); } catch ( e ) {}
} );

test( 'design, re-edit and view', async ( { page } ) => {
	postId = wpCliValue( [ 'post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Portability', '--post_content=<!-- wp:paragraph --><p>Original content before the builder</p><!-- /wp:paragraph -->', '--porcelain' ] );
	await login( page );
	await page.goto( `/?wpstart_builder_editor=${ postId }` );
	await expect( page.locator( '#wpstart-app' ) ).toBeVisible();

	let res = await saveTree( page, postId, design( 'First version' ) );
	expect( res.status, JSON.stringify( res.body ) ).toBe( 200 );
	expect( res.body.sync.written ).toBe( true );

	res = await saveTree( page, postId, design( 'Portable headline' ) );
	expect( res.status ).toBe( 200 );

	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByRole( 'heading', { name: 'Portable headline', level: 1 } ) ).toBeVisible();
} );

test( 'content and layout survive deactivation; blocks are valid', async ( { page } ) => {
	wpCli( [ 'plugin', 'deactivate', 'wp-start-builder' ] );

	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByRole( 'heading', { name: 'Portable headline', level: 1 } ) ).toBeVisible();
	await expect( page.getByText( 'Portable paragraph with' ) ).toBeVisible();
	await expect( page.getByRole( 'link', { name: 'Book a call' } ) ).toHaveAttribute( 'href', 'https://example.com/book' );
	await expect( page.getByRole( 'heading', { name: 'Left column', level: 3 } ) ).toBeVisible();
	await expect( page.getByText( 'Second point' ) ).toBeVisible();
	// Scope to the post content: block themes also use columns in their footer.
	const content = page.locator( '.wp-block-post-content, .entry-content' ).first();
	await expect( content.locator( '.wp-block-columns' ) ).toHaveCount( 1 );
	await expect( content.locator( '.wp-block-columns > .wp-block-column' ) ).toHaveCount( 2 );
	// Columns still lay out side by side using core's own CSS.
	await page.setViewportSize( { width: 1280, height: 900 } );
	const cols = content.locator( '.wp-block-columns > .wp-block-column' );
	const a = await cols.nth( 0 ).boundingBox();
	const b = await cols.nth( 1 ).boundingBox();
	expect( a && b && Math.abs( a.y - b.y ) < 5 && b.x > a.x ).toBeTruthy();
	await expect( page.getByText( 'Original content before the builder' ) ).toHaveCount( 0 );

	// Every block loads as valid in the block editor (no "unexpected content").
	await login( page );
	await page.goto( `/wp-admin/post.php?post=${ postId }&action=edit` );
	await page.waitForFunction( () => window.wp && wp.data && wp.data.select( 'core/block-editor' ).getBlocks().length > 0, null, { timeout: 30_000 } );
	const report = await page.evaluate( () => {
		const out = [];
		const walk = ( blocks ) => blocks.forEach( ( b ) => {
			out.push( { name: b.name, isValid: b.isValid } );
			walk( b.innerBlocks );
		} );
		walk( wp.data.select( 'core/block-editor' ).getBlocks() );
		return out;
	} );
	const invalid = report.filter( ( b ) => ! b.isValid );
	expect( invalid, JSON.stringify( report ) ).toEqual( [] );
	expect( report.map( ( b ) => b.name ) ).toEqual( expect.arrayContaining( [ 'core/group', 'core/heading', 'core/paragraph', 'core/buttons', 'core/columns', 'core/list', 'core/spacer', 'core/separator', 'core/html' ] ) );
} );

test( 'original content is restorable from revisions', async () => {
	const revisions = wpCli( [ 'post', 'list', '--post_type=revision', '--post_status=inherit', `--post_parent=${ postId }`, '--fields=post_content', '--format=json' ] );
	expect( revisions ).toContain( 'Original content before the builder' );
} );

test( 're-activate and continue editing the design', async ( { page } ) => {
	wpCli( [ 'plugin', 'activate', 'wp-start-builder' ] );
	await login( page );
	await page.goto( `/?wpstart_builder_editor=${ postId }` );
	await expect( page.locator( '#wpstart-app' ) ).toBeVisible();
	const tree = await page.evaluate( () => window.WPSTART_BUILDER_BOOT.tree );
	expect( JSON.stringify( tree ) ).toContain( 'Portable headline' );

	const res = await saveTree( page, postId, design( 'Edited after reactivation' ) );
	expect( res.status, JSON.stringify( res.body ) ).toBe( 200 );
	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByRole( 'heading', { name: 'Edited after reactivation', level: 1 } ) ).toBeVisible();
	await expect( page.locator( '.wpsb-root' ) ).toHaveCount( 1 ); // Full-fidelity builder render again.
} );

test( 'block-editor edits are not overwritten by a stale design', async ( { page } ) => {
	wpCli( [ 'post', 'update', postId, '--post_content=<!-- wp:paragraph --><p>Changed in Gutenberg</p><!-- /wp:paragraph -->' ] );
	await page.goto( `/?page_id=${ postId }` );
	await expect( page.getByText( 'Changed in Gutenberg' ) ).toBeVisible();

	await login( page );
	await page.goto( `/?wpstart_builder_editor=${ postId }` );
	const res = await saveTree( page, postId, design( 'Stale design' ) );
	expect( res.status ).toBe( 409 );
	expect( res.body.code ).toBe( 'content_diverged' );
} );
