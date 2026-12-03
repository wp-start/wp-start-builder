<?php
/**
 * Fresh form tokens for cached pages + rate limiting.
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Post_Types;
use WPStart\Builder\Rest;
use WPStart\Builder\Security;

/**
 * Form token endpoint and submission rate limiting.
 */
class FormTokenTest extends WP_UnitTestCase {

	/** @var int */
	private $page_id;

	public function set_up() {
		parent::set_up();
		do_action( 'rest_api_init' );
		$this->page_id = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$tree = Security::sanitize_tree(
			array(
				array(
					'type'     => 'form',
					'id'       => 'contact1',
					'settings' => array( 'content' => array() ),
				),
			)
		);
		Post_Types::save_tree( $this->page_id, $tree, '' );
		wp_set_current_user( 0 );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.' . wp_rand( 1, 250 );
	}

	private function token_request( string $form_id, int $post_id ) {
		$request = new WP_REST_Request( 'GET', '/' . Rest::NS . '/form-token' );
		$request->set_param( 'form_id', $form_id );
		$request->set_param( 'post_id', $post_id );
		return rest_get_server()->dispatch( $request );
	}

	private function submit( string $nonce ) {
		$request = new WP_REST_Request( 'POST', '/' . Rest::NS . '/form' );
		$request->set_param( 'form_id', 'contact1' );
		$request->set_param( 'post_id', $this->page_id );
		$request->set_param( '_nonce', $nonce );
		$request->set_param( 'wpsb_hp', 'bot' ); // Honeypot path: no mail/DB side effects.
		return rest_get_server()->dispatch( $request );
	}

	public function test_token_endpoint_returns_valid_uncacheable_nonce() {
		$response = $this->token_request( 'contact1', $this->page_id );
		$this->assertSame( 200, $response->get_status() );
		$data = $response->get_data();
		$this->assertTrue( $data['success'] );
		$this->assertSame( 1, wp_verify_nonce( $data['token'], 'wpstart_builder_form_contact1' ) );
		$this->assertStringContainsString( 'no-store', $response->get_headers()['Cache-Control'] );
	}

	public function test_token_refused_for_unknown_form() {
		$this->assertSame( 404, $this->token_request( 'nope', $this->page_id )->get_status() );
	}

	public function test_token_refused_for_private_post() {
		wp_update_post( array( 'ID' => $this->page_id, 'post_status' => 'private' ) );
		$this->assertSame( 404, $this->token_request( 'contact1', $this->page_id )->get_status() );
	}

	public function test_stale_nonce_is_rejected_and_fresh_token_is_accepted() {
		$this->assertSame( 403, $this->submit( 'expired-or-foreign' )->get_status() );
		$token = $this->token_request( 'contact1', $this->page_id )->get_data()['token'];
		$this->assertSame( 200, $this->submit( $token )->get_status() );
	}

	public function test_submissions_are_rate_limited() {
		add_filter( 'wpstart_builder_form_rate_limit', static fn() => 2 );
		$token = wp_create_nonce( 'wpstart_builder_form_contact1' );
		$this->assertSame( 200, $this->submit( $token )->get_status() );
		$this->assertSame( 200, $this->submit( $token )->get_status() );
		$this->assertSame( 429, $this->submit( $token )->get_status() );
	}
}
