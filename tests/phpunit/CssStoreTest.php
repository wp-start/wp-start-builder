<?php
/**
 * CSS cache writes must work outside wp-admin (front end / REST).
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Plugin;

/**
 * Regression: FS_CHMOD_FILE is undefined on non-admin requests.
 */
class CssStoreTest extends WP_UnitTestCase {

	public function test_write_and_delete_page_css() {
		$store = Plugin::instance()->css_store;
		$this->assertTrue( $store->write_page( 4242, '.x{color:red}' ) );
		$this->assertNotSame( '', $store->page_url( 4242 ) );
		$store->delete_page( 4242 );
		$uploads = wp_upload_dir();
		$this->assertFileDoesNotExist( trailingslashit( $uploads['basedir'] ) . 'wp-start-builder/page-4242.css' );
	}
}
