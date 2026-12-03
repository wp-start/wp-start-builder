<?php
/**
 * Form webhook must use the "safe" HTTP API (SSRF protection).
 *
 * @package WPStartBuilder
 */

/**
 * Checks that outbound webhook requests reject unsafe URLs.
 */
class FormWebhookTest extends WP_UnitTestCase {

	public function test_webhook_uses_safe_http_api() {
		$captured = null;
		add_filter(
			'pre_http_request',
			static function ( $pre, $args, $url ) use ( &$captured ) {
				$captured = $args;
				return array( 'response' => array( 'code' => 200 ), 'body' => '' );
			},
			10,
			3
		);

		$forms  = new ReflectionClass( OpenBuilder\Forms::class );
		$method = $forms->getMethod( 'send_webhook' );
		$method->setAccessible( true );
		$instance = $forms->newInstanceWithoutConstructor();
		$method->invoke( $instance, 'https://example.com/hook', 'f1', 1, array( 'name' => array( 'value' => 'x' ) ) );

		$this->assertIsArray( $captured );
		$this->assertTrue( $captured['reject_unsafe_urls'] );
	}

	public function test_webhook_to_loopback_is_rejected() {
		$this->assertFalse( wp_http_validate_url( 'http://127.0.0.1/hook' ) );
	}
}
