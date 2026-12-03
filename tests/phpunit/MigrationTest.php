<?php
/**
 * Open Builder → WP-Start Builder data migration.
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Migration;

/**
 * Migration is non-destructive, idempotent and rewrites renamed identifiers.
 */
class MigrationTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Migration::STATE_OPTION );
		delete_option( Migration::MOVED_OPTION );
		delete_transient( Migration::LOCK );
	}

	public function test_no_legacy_data_is_skipped() {
		$this->assertSame( 'skipped', Migration::run_batch()['status'] );
	}

	public function test_migrates_pages_templates_and_options() {
		$legacy_tree = wp_json_encode(
			array(
				array(
					'type'     => 'heading',
					'id'       => 'a1',
					'settings' => array(
						'style'    => array( 'color' => 'var(--ob-color-primary)' ),
						'advanced' => array( 'custom_css' => '.ob-heading__text{color:red}' ),
					),
				),
			)
		);
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_post_meta( $page, '_openb_tree', wp_slash( $legacy_tree ) );
		update_post_meta( $page, '_openb_enabled', true );

		$tpl = self::factory()->post->create( array( 'post_type' => 'post' ) );
		set_post_type( $tpl, 'openb_template' );
		update_post_meta( $tpl, '_openb_template_type', 'header' );

		update_option( 'openb_global_styles', array( 'css' => 'body{color:var(--ob-color-text)}' ) );

		$state = Migration::run_batch();
		$this->assertSame( 'done', $state['status'] );

		$new_tree = get_post_meta( $page, '_wpstart_builder_tree', true );
		$this->assertStringContainsString( 'var(--wpsb-color-primary)', $new_tree );
		$this->assertStringContainsString( '.wpsb-heading__text', $new_tree );
		$this->assertSame( $legacy_tree, get_post_meta( $page, '_openb_tree', true ), 'Legacy meta kept.' );
		$this->assertNotEmpty( get_post_meta( $page, '_wpstart_builder_enabled', true ) );

		$this->assertSame( 'wpstart_tpl', get_post_type( $tpl ), 'Template re-typed with a stable ID.' );
		$this->assertSame( 'header', get_post_meta( $tpl, '_wpstart_builder_template_type', true ) );
		$this->assertSame( array( $tpl => 'openb_template' ), get_option( Migration::MOVED_OPTION ) );

		$this->assertSame( 'body{color:var(--wpsb-color-text)}', get_option( 'wpstart_builder_global_styles' )['css'] );
	}

	public function test_does_not_overwrite_designs_already_edited_in_wp_start_builder() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_post_meta( $page, '_openb_tree', '[{"old":1}]' );
		update_post_meta( $page, '_wpstart_builder_tree', '[{"new":1}]' );
		Migration::run_batch();
		$this->assertSame( '[{"new":1}]', get_post_meta( $page, '_wpstart_builder_tree', true ) );
	}

	public function test_is_idempotent() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		update_post_meta( $page, '_openb_tree', '[]' );
		Migration::run_batch();
		$first = get_post_meta( $page, '_wpstart_builder_tree' );
		delete_option( Migration::STATE_OPTION );
		Migration::run_batch();
		$this->assertSame( $first, get_post_meta( $page, '_wpstart_builder_tree' ), 'No duplicate meta rows.' );
	}
}
