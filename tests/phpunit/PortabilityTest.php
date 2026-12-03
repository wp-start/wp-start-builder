<?php
/**
 * Content portability: block serialization, sync and conflict detection.
 *
 * @package WPStartBuilder
 */

use WPStart\Builder\Block_Serializer;
use WPStart\Builder\Plugin;
use WPStart\Builder\Portability;
use WPStart\Builder\Post_Types;
use WPStart\Builder\Rest;
use WPStart\Builder\Security;

/**
 * Serializer output must be valid, parseable block markup that keeps content.
 */
class PortabilityTest extends WP_UnitTestCase {

	/** @var int */
	private $page_id;

	public function set_up() {
		parent::set_up();
		do_action( 'rest_api_init' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->page_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => '<!-- wp:paragraph --><p>Original theme content</p><!-- /wp:paragraph -->',
			)
		);
	}

	private function tree(): array {
		return Security::sanitize_tree(
			array(
				array(
					'type'     => 'section',
					'id'       => 's1',
					'settings' => array( 'content' => array() ),
					'children' => array(
						array( 'type' => 'heading', 'id' => 'h1', 'settings' => array( 'content' => array( 'text' => 'Fish & Chips', 'tag' => 'h1' ) ) ),
						array( 'type' => 'text', 'id' => 't1', 'settings' => array( 'content' => array( 'text' => 'Some <strong>bold</strong> text' ) ) ),
						array( 'type' => 'button', 'id' => 'b1', 'settings' => array( 'content' => array( 'text' => 'Contact us', 'url' => 'https://example.com/contact' ) ) ),
						array(
							'type'     => 'columns',
							'id'       => 'c1',
							'settings' => array( 'content' => array() ),
							'children' => array(
								array( 'type' => 'column', 'id' => 'col1', 'settings' => array( 'content' => array() ), 'children' => array(
									array( 'type' => 'heading', 'id' => 'h2', 'settings' => array( 'content' => array( 'text' => 'Left', 'tag' => 'h3' ) ) ),
								) ),
								array( 'type' => 'column', 'id' => 'col2', 'settings' => array( 'content' => array() ), 'children' => array(
									array( 'type' => 'pricing_table', 'id' => 'p1', 'settings' => array( 'content' => array() ) ),
								) ),
							),
						),
						array( 'type' => 'form', 'id' => 'f1', 'settings' => array( 'content' => array() ) ),
					),
				),
			)
		);
	}

	private function block_names( array $blocks ): array {
		$names = array();
		foreach ( $blocks as $b ) {
			if ( $b['blockName'] ) {
				$names[] = $b['blockName'];
			}
			$names = array_merge( $names, $this->block_names( $b['innerBlocks'] ) );
		}
		return $names;
	}

	public function test_serializer_maps_to_core_blocks() {
		$serializer = new Block_Serializer( Plugin::instance()->renderer, true );
		$markup     = $serializer->serialize( $this->tree() );
		$names      = $this->block_names( parse_blocks( $markup ) );

		foreach ( array( 'core/group', 'core/heading', 'core/paragraph', 'core/buttons', 'core/button', 'core/columns', 'core/column' ) as $expected ) {
			$this->assertContains( $expected, $names, "Missing {$expected}" );
		}
		$this->assertStringContainsString( '<h1 class="wp-block-heading">Fish &amp; Chips</h1>', $markup, 'Heading text escaped.' );
		$this->assertStringContainsString( '<strong>bold</strong>', $markup );
		$this->assertStringContainsString( 'href="https://example.com/contact"', $markup );
		$this->assertSame( 1, $serializer->stats['omitted'], 'Form omitted from the portable copy.' );
		$this->assertGreaterThanOrEqual( 1, $serializer->stats['snapshot'], 'Pricing table became a static HTML snapshot.' );
	}

	public function test_mapped_and_omitted_types_are_real_widgets() {
		foreach ( array_merge( Block_Serializer::MAPPED, Block_Serializer::OMIT ) as $type ) {
			$this->assertTrue( \WPStart\Builder\Widgets::is_registered( $type ), "Serializer references unknown widget type '{$type}'." );
		}
	}

	public function test_icon_list_becomes_core_list() {
		$tree   = Security::sanitize_tree( array( array( 'type' => 'icon_list', 'id' => 'l1', 'settings' => array( 'content' => array( 'items' => array( array( 'text' => 'One' ), array( 'text' => 'Two' ) ) ) ) ) ) );
		$markup = ( new Block_Serializer( Plugin::instance()->renderer, true ) )->serialize( $tree );
		$this->assertStringContainsString( '<!-- wp:list -->', $markup );
		$this->assertStringContainsString( '<li>Two</li>', $markup );
	}

	public function test_portable_markup_renders_without_the_builder() {
		$serializer = new Block_Serializer( Plugin::instance()->renderer, true );
		$html       = do_blocks( $serializer->serialize( $this->tree() ) );
		$this->assertStringContainsString( '<h1 class="wp-block-heading">Fish &amp; Chips</h1>', $html );
		$this->assertStringContainsString( 'Contact us', $html );
		$this->assertStringNotContainsString( 'wpsb-form', $html );
	}

	public function test_snapshot_strips_scripts_for_untrusted_users() {
		$serializer = new Block_Serializer( Plugin::instance()->renderer, false );
		$tree       = array( array( 'type' => 'html', 'id' => 'x', 'settings' => array( 'content' => array( 'html' => '<b>ok</b><script>alert(1)</script>' ), 'trust' => array( 'html' => true ) ) ) );
		$markup     = $serializer->serialize( $tree );
		$this->assertStringNotContainsString( '<script', $markup );
		$this->assertStringContainsString( '<b>ok</b>', $markup );
	}

	public function test_first_sync_preserves_original_content_and_revision() {
		$before = count( wp_get_post_revisions( $this->page_id ) );
		Portability::sync( $this->page_id, $this->tree() );

		$this->assertStringContainsString( 'Original theme content', get_post_meta( $this->page_id, Portability::META_ORIGINAL, true ) );
		$revisions = wp_get_post_revisions( $this->page_id );
		$this->assertGreaterThan( $before, count( $revisions ) );
		$contents = wp_list_pluck( $revisions, 'post_content' );
		$this->assertNotEmpty( array_filter( $contents, static fn( $c ) => false !== strpos( $c, 'Original theme content' ) ), 'Original content restorable from Revisions.' );
		$this->assertSame( Portability::STATE_SYNCED, Portability::state( $this->page_id ) );
		$this->assertStringContainsString( '<!-- wp:heading', get_post_field( 'post_content', $this->page_id ) );
	}

	public function test_block_editor_edit_is_detected_and_not_overwritten() {
		Post_Types::save_tree( $this->page_id, $this->tree(), '' );
		Portability::sync( $this->page_id, $this->tree() );

		// Someone edits the page in Gutenberg.
		wp_update_post( array( 'ID' => $this->page_id, 'post_content' => '<!-- wp:paragraph --><p>Edited in Gutenberg</p><!-- /wp:paragraph -->' ) );
		$this->assertSame( Portability::STATE_DIVERGED, Portability::state( $this->page_id ) );

		// Front end shows the newer block content, not the stale design.
		$this->go_to( get_permalink( $this->page_id ) );
		$this->assertTrue( have_posts() );
		the_post();
		$this->assertStringContainsString( 'Edited in Gutenberg', apply_filters( 'the_content', get_the_content() ) );

		// A builder save is refused without explicit confirmation…
		$request = new WP_REST_Request( 'POST', '/' . Rest::NS . '/save' );
		$request->set_param( 'post_id', $this->page_id );
		$request->set_param( 'tree', $this->tree() );
		$response = rest_get_server()->dispatch( $request );
		$this->assertSame( 409, $response->get_status() );
		$this->assertStringContainsString( 'Edited in Gutenberg', get_post_field( 'post_content', $this->page_id ) );

		// …and allowed with it, keeping the Gutenberg version as a revision.
		$request->set_param( 'overwrite_content', true );
		$this->assertSame( 200, rest_get_server()->dispatch( $request )->get_status() );
		$this->assertSame( Portability::STATE_SYNCED, Portability::state( $this->page_id ) );
		$contents = wp_list_pluck( wp_get_post_revisions( $this->page_id ), 'post_content' );
		$this->assertNotEmpty( array_filter( $contents, static fn( $c ) => false !== strpos( $c, 'Edited in Gutenberg' ) ) );
	}

	public function test_autosave_sync_does_not_create_revisions() {
		Portability::sync( $this->page_id, $this->tree() );
		$count = count( wp_get_post_revisions( $this->page_id ) );
		$tree  = $this->tree();
		$tree[0]['children'][0]['settings']['content']['text'] = 'Changed';
		Portability::sync( $this->page_id, $tree, false );
		$this->assertCount( $count, wp_get_post_revisions( $this->page_id ) );
		$this->assertStringContainsString( 'Changed', get_post_field( 'post_content', $this->page_id ) );
	}
}
