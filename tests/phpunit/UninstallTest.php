<?php
/**
 * Uninstall keeps user data unless the owner opted in to deletion.
 *
 * @package WPStartBuilder
 */

/**
 * Safe uninstall behaviour.
 */
class UninstallTest extends WP_UnitTestCase {

	/** @var int */
	private $page_id;

	/** @var int */
	private $template_id;

	public function set_up() {
		parent::set_up();
		$this->page_id     = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->template_id = self::factory()->post->create( array( 'post_type' => 'wpstart_tpl' ) );
		update_post_meta( $this->page_id, '_wpstart_builder_tree', '[]' );
		update_option( 'wpstart_builder_global_styles', array( 'colors' => array() ) );
		update_post_meta( $this->page_id, '_openb_tree', '[]' ); // Legacy data must never be touched.
	}

	private function run_uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-start-builder/wp-start-builder.php' );
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';
	}

	public function test_default_uninstall_keeps_all_user_data() {
		delete_option( 'wpstart_builder_delete_data_on_uninstall' );
		$this->run_uninstall();
		$this->assertSame( '[]', get_post_meta( $this->page_id, '_wpstart_builder_tree', true ) );
		$this->assertNotNull( get_post( $this->template_id ) );
		$this->assertNotFalse( get_option( 'wpstart_builder_global_styles' ) );
	}

	public function test_opt_in_uninstall_removes_builder_data_only() {
		update_option( 'wpstart_builder_delete_data_on_uninstall', true );
		$this->run_uninstall();
		$this->assertSame( '', get_post_meta( $this->page_id, '_wpstart_builder_tree', true ) );
		$this->assertNull( get_post( $this->template_id ) );
		$this->assertFalse( get_option( 'wpstart_builder_global_styles' ) );
		$this->assertNotNull( get_post( $this->page_id ), 'The page itself is never deleted.' );
		$this->assertSame( '[]', get_post_meta( $this->page_id, '_openb_tree', true ), 'Legacy Open Builder data untouched.' );
	}
}
