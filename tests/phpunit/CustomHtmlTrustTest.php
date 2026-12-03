<?php
/**
 * Custom HTML sanitization follows the SAVING user, not the viewer.
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Plugin;
use WPStart\Builder\Security;

/**
 * Stored-XSS / privilege-escalation regression tests for the Custom HTML widget.
 */
class CustomHtmlTrustTest extends WP_UnitTestCase {

	const PAYLOAD = '<p>hi</p><script>window.x=1</script>';

	private function node( array $extra = array() ): array {
		return array_replace_recursive(
			array(
				'type'     => 'html',
				'id'       => 'h1',
				'settings' => array( 'content' => array( 'html' => self::PAYLOAD ) ),
			),
			$extra
		);
	}

	private function render( array $tree ): string {
		return Plugin::instance()->renderer->render_tree( $tree );
	}

	private function as_role( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	public function test_admin_saved_html_is_trusted_and_rendered_raw_for_visitors() {
		if ( ! current_user_can( 'unfiltered_html' ) && is_multisite() ) {
			$this->markTestSkipped( 'Single-site admin capability required.' );
		}
		$this->as_role( 'administrator' );
		$tree = Security::sanitize_tree( array( $this->node() ) );
		$this->assertTrue( $tree[0]['settings']['trust']['html'] );

		wp_set_current_user( 0 ); // Anonymous visitor.
		$this->assertStringContainsString( '<script>window.x=1</script>', $this->render( $tree ) );
	}

	public function test_author_saved_html_is_filtered_even_when_admin_views() {
		$this->as_role( 'author' );
		$tree = Security::sanitize_tree( array( $this->node() ) );
		$this->assertFalse( $tree[0]['settings']['trust']['html'] );
		$this->assertStringNotContainsString( '<script', $tree[0]['settings']['content']['html'] );

		$this->as_role( 'administrator' ); // Viewer capability must not matter.
		$this->assertStringNotContainsString( '<script', $this->render( $tree ) );
	}

	public function test_client_cannot_forge_trust_marker() {
		$this->as_role( 'author' );
		$tree = Security::sanitize_tree( array( $this->node( array( 'settings' => array( 'trust' => array( 'html' => true ) ) ) ) ) );
		$this->assertFalse( $tree[0]['settings']['trust']['html'] );
	}

	public function test_unsanitized_tree_without_marker_is_filtered_at_render() {
		// A tree that reached storage without passing sanitize_tree (e.g. a
		// future import bug) has no trust marker and must still be filtered.
		$this->as_role( 'administrator' );
		$this->assertStringNotContainsString( '<script', $this->render( array( $this->node() ) ) );
	}

	public function test_dynamic_binding_is_filtered_even_for_trusted_node() {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'evil', '<img src=x onerror=alert(1)><b>ok</b>' );
		$this->go_to( get_permalink( $post_id ) );
		$GLOBALS['post'] = get_post( $post_id );
		setup_postdata( $GLOBALS['post'] );

		$this->as_role( 'administrator' );
		$tree = Security::sanitize_tree(
			array(
				$this->node(
					array(
						'settings' => array(
							'dynamic' => array( 'html' => array( 'source' => 'post_meta', 'key' => 'evil' ) ),
						),
					)
				),
			)
		);
		$html = $this->render( $tree );
		$this->assertStringNotContainsString( 'onerror', $html );
		wp_reset_postdata();
	}
}
