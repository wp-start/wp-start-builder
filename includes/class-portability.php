<?php
/**
 * Content portability: keep `post_content` in sync with the builder design and
 * detect when the two have diverged.
 *
 * Sync strategy (see docs/adr/0002-content-portability.md):
 * - Every builder save writes a block-markup snapshot (Block_Serializer) to
 *   `post_content` and records a sync stamp: schema version, the hash of the
 *   markup we wrote, and the time.
 * - The first conversion of a page that already has content stores a WordPress
 *   revision of the original first, plus a copy in post meta, so it can be
 *   restored from the Revisions screen.
 * - If `post_content` no longer matches the stamp hash, someone edited the page
 *   outside the builder (block editor, REST, another plugin). The page is then
 *   "diverged":
 *     · the front end shows the newer `post_content`, not the older design;
 *     · a builder save is refused with HTTP 409 unless the user explicitly
 *       confirms the overwrite (a revision of their block edits is kept).
 *
 * @package WPStartBuilder
 */

namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Post content sync + conflict detection.
 */
class Portability {

	const META_SYNC     = '_wpstart_builder_sync';
	const META_ORIGINAL = '_wpstart_builder_original_content';

	/** Sync states. */
	const STATE_NONE     = 'none';     // Never synced (legacy design, or not a builder page).
	const STATE_SYNCED   = 'synced';   // post_content is exactly what we last wrote.
	const STATE_DIVERGED = 'diverged'; // post_content was changed elsewhere since.

	/** Post types whose designs are portable (public content). */
	public static function portable_post_types(): array {
		return (array) apply_filters( 'wpstart_builder_portable_post_types', Post_Types::builder_post_types() );
	}

	public static function hash( string $content ): string {
		return md5( str_replace( "\r\n", "\n", trim( $content ) ) );
	}

	/** Current sync state of a post. */
	public static function state( int $post_id ): string {
		$stamp = get_post_meta( $post_id, self::META_SYNC, true );
		if ( ! is_array( $stamp ) || empty( $stamp['hash'] ) ) {
			return self::STATE_NONE;
		}
		$current = (string) get_post_field( 'post_content', $post_id, 'raw' );
		return hash_equals( (string) $stamp['hash'], self::hash( $current ) ) ? self::STATE_SYNCED : self::STATE_DIVERGED;
	}

	public static function is_diverged( int $post_id ): bool {
		return self::STATE_DIVERGED === self::state( $post_id );
	}

	/**
	 * Write the portable snapshot of a tree to post_content.
	 *
	 * @param int   $post_id  Post ID.
	 * @param array $tree     Sanitized tree.
	 * @param bool  $revision Create a WordPress revision (manual saves). Autosaves
	 *                        pass false so they do not flood the revision list.
	 * @return array{written:bool,stats:array,state:string}
	 */
	public static function sync( int $post_id, array $tree, bool $revision = true ): array {
		$post = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, self::portable_post_types(), true ) ) {
			return array( 'written' => false, 'stats' => array(), 'state' => self::STATE_NONE );
		}

		$serializer = new Block_Serializer( Plugin::instance()->renderer, current_user_can( 'unfiltered_html' ) );
		$markup     = $serializer->serialize( $tree );

		// First conversion: preserve whatever the page held before.
		$first = ! metadata_exists( 'post', $post_id, self::META_SYNC );
		if ( $first && '' !== trim( (string) $post->post_content ) ) {
			if ( ! metadata_exists( 'post', $post_id, self::META_ORIGINAL ) ) {
				add_post_meta( $post_id, self::META_ORIGINAL, wp_slash( $post->post_content ), true );
			}
			if ( wp_revisions_enabled( $post ) ) {
				_wp_put_post_revision( $post );
			}
		}

		// wp_update_post runs the usual content filters (kses for users without
		// unfiltered_html) and creates a regular WordPress revision.
		if ( ! $revision ) {
			remove_action( 'post_updated', 'wp_save_post_revision', 10 );
		}
		$result = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => wp_slash( $markup ),
			),
			true
		);
		if ( ! $revision ) {
			add_action( 'post_updated', 'wp_save_post_revision', 10, 1 );
		}
		if ( is_wp_error( $result ) ) {
			return array( 'written' => false, 'stats' => $serializer->stats, 'state' => self::state( $post_id ) );
		}

		// Hash what was actually stored (filters may have altered the markup).
		$stored = (string) get_post_field( 'post_content', $post_id, 'raw' );
		update_post_meta(
			$post_id,
			self::META_SYNC,
			array(
				'schema' => Block_Serializer::SCHEMA_VERSION,
				'hash'   => self::hash( $stored ),
				'time'   => time(),
				'stats'  => $serializer->stats,
			)
		);

		return array( 'written' => true, 'stats' => $serializer->stats, 'state' => self::STATE_SYNCED );
	}
}
