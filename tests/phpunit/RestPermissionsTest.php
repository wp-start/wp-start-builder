<?php
/**
 * REST permission and sanitization tests (security baseline).
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Rest;
use WPStart\Builder\Security;

/**
 * Baseline security tests for the inherited Open Builder REST API.
 */
class RestPermissionsTest extends WP_UnitTestCase {

	/** @var int */
	private $page_id;

	public function set_up() {
		parent::set_up();
		do_action( 'rest_api_init' );
		$this->page_id = self::factory()->post->create( array( 'post_type' => 'page' ) );
	}

	private function save_request( array $tree ) {
		$request = new WP_REST_Request( 'POST', '/' . Rest::NS . '/save' );
		$request->set_param( 'post_id', $this->page_id );
		$request->set_param( 'tree', $tree );
		return rest_get_server()->dispatch( $request );
	}

	public function test_logged_out_user_cannot_save() {
		wp_set_current_user( 0 );
		$this->assertContains( $this->save_request( array() )->get_status(), array( 401, 403 ) );
	}

	public function test_subscriber_cannot_save() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 403, $this->save_request( array() )->get_status() );
	}

	public function test_contributor_cannot_save_others_page() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'contributor' ) ) );
		$this->assertSame( 403, $this->save_request( array() )->get_status() );
	}

	public function test_editor_can_save() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 200, $this->save_request( array() )->get_status() );
	}

	public function test_manage_routes_require_manage_capability() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$request = new WP_REST_Request( 'POST', '/' . Rest::NS . '/global-styles' );
		$this->assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );
	}

	public function test_form_submission_requires_valid_nonce() {
		wp_set_current_user( 0 );
		$request = new WP_REST_Request( 'POST', '/' . Rest::NS . '/form' );
		$request->set_param( 'form_id', 'abc' );
		$request->set_param( 'post_id', $this->page_id );
		$request->set_param( '_nonce', 'invalid' );
		$this->assertSame( 403, rest_get_server()->dispatch( $request )->get_status() );
	}

	public function test_html_control_strips_script_without_unfiltered_html() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$clean = Security::sanitize_control_value( '<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)>', 'html' );
		$this->assertStringNotContainsString( '<script', $clean );
		$this->assertStringNotContainsString( 'onerror', $clean );
		$this->assertStringContainsString( '<p>ok</p>', $clean );
	}

	public function test_sanitize_tree_drops_unknown_node_types() {
		$tree = Security::sanitize_tree(
			array(
				array( 'type' => 'definitely_not_a_widget', 'settings' => array() ),
			)
		);
		$this->assertSame( array(), $tree );
	}

	public function test_custom_css_cannot_break_out_of_style_tag() {
		$css = Security::sanitize_custom_css( 'body{color:red}</style><script>alert(1)</script>' );
		$this->assertStringNotContainsString( '</style', strtolower( $css ) );
		$this->assertStringNotContainsString( '<script', strtolower( $css ) );
	}
}
