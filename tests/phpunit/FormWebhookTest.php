<?php
/**
 * SSRF protection for form webhooks.
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Forms;

/**
 * Webhook delivery must only reach public http(s) endpoints.
 */
class FormWebhookTest extends WP_UnitTestCase {

	/** @var array|null Captured outbound request. */
	private $captured;

	public function set_up() {
		parent::set_up();
		$this->captured = null;
		add_filter( 'pre_http_request', array( $this, 'capture' ), 10, 3 );
	}

	public function capture( $pre, $args, $url ) {
		$this->captured = array( 'args' => $args, 'url' => $url );
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'cookies'  => array(),
		);
	}

	private function send( string $url ): void {
		$forms  = new ReflectionClass( Forms::class );
		$method = $forms->getMethod( 'send_webhook' );
		$method->setAccessible( true );
		$method->invoke( $forms->newInstanceWithoutConstructor(), $url, 'f1', 1, array( 'name' => array( 'value' => 'x' ) ) );
	}

	public function unsafe_urls(): array {
		return array(
			'loopback v4'          => array( 'http://127.0.0.1/hook' ),
			'loopback alt'         => array( 'http://127.1.2.3/hook' ),
			'localhost name'       => array( 'http://localhost/hook' ),
			'private 10/8'         => array( 'http://10.0.0.5/hook' ),
			'private 172.16/12'    => array( 'http://172.16.0.1/hook' ),
			'private 192.168/16'   => array( 'http://192.168.1.1/hook' ),
			'cloud metadata'       => array( 'http://169.254.169.254/latest/meta-data/' ),
			'zero address'         => array( 'http://0.0.0.0/hook' ),
			'ipv6 loopback'        => array( 'http://[::1]/hook' ),
			'ipv6 unique local'    => array( 'http://[fd00::1]/hook' ),
			'ipv4-mapped ipv6'     => array( 'http://[::ffff:127.0.0.1]/hook' ),
			'file scheme'          => array( 'file:///etc/passwd' ),
			'gopher scheme'        => array( 'gopher://example.com/' ),
			'ftp scheme'           => array( 'ftp://example.com/file' ),
			'javascript scheme'    => array( 'javascript:alert(1)' ),
			'empty'                => array( '' ),
			'not a url'            => array( 'not a url' ),
			'credentials in url'   => array( 'http://user:pass@127.0.0.1/hook' ),
			'non-standard port'    => array( 'http://example.com:22/hook' ),
		);
	}

	/**
	 * @dataProvider unsafe_urls
	 */
	public function test_unsafe_url_is_never_requested( string $url ) {
		$failed = 0;
		add_action(
			'wpstart_builder_form_webhook_failed',
			static function () use ( &$failed ) {
				++$failed;
			}
		);
		$this->send( $url );
		$this->assertNull( $this->captured, "No HTTP request may be made for {$url}" );
		$this->assertSame( 1, $failed, 'The failure hook fires so site owners can log it.' );
	}

	/**
	 * @dataProvider unsafe_urls
	 */
	public function test_unsafe_url_validator( string $url ) {
		$this->assertFalse( Forms::is_safe_webhook_url( $url ) );
	}

	public function test_public_url_uses_safe_api_without_redirects() {
		$this->send( 'https://example.com/hook' );
		$this->assertIsArray( $this->captured, 'A public https URL is delivered.' );
		$this->assertTrue( $this->captured['args']['reject_unsafe_urls'], 'Uses wp_safe_remote_post().' );
		$this->assertSame( 0, $this->captured['args']['redirection'], 'Redirects are not followed.' );
	}
}
