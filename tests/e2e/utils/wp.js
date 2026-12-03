// @ts-check
/**
 * Shared helpers. Credentials are wp-env's documented local defaults
 * (admin / password) for the throw-away CI environment.
 */
const { expect } = require( '@playwright/test' );
const { execFileSync } = require( 'node:child_process' );

const WP_ENV = [ '--yes', '@wordpress/env@12.3.0' ];

function wpCli( args ) {
	return execFileSync( 'npx', [ ...WP_ENV, 'run', 'cli', 'wp', ...args ], { encoding: 'utf8' } ).trim();
}

/** Last non-empty line of wp-cli output (wp-env prints status lines too). */
function wpCliValue( args ) {
	return wpCli( args ).split( /\r?\n/ ).map( ( l ) => l.trim() ).filter( Boolean ).pop();
}

async function login( page ) {
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'password' );
	await page.click( '#wp-submit' );
	await expect( page ).toHaveURL( /wp-admin/ );
}

/** Save a tree through the builder REST API from inside the editor page. */
async function saveTree( page, postId, tree, extra = {} ) {
	return page.evaluate( async ( { id, tree: t, extra: x } ) => {
		const boot = window.WPSTART_BUILDER_BOOT;
		const res = await fetch( boot.restUrl + '/save', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': boot.restNonce },
			body: JSON.stringify( Object.assign( { post_id: Number( id ), tree: t, snapshot: true }, x ) ),
		} );
		return { status: res.status, body: await res.json() };
	}, { id: postId, tree, extra } );
}

module.exports = { wpCli, wpCliValue, login, saveTree };
