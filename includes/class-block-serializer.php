<?php
/**
 * Content portability: serialize a builder tree to native block markup.
 *
 * The output is stored in `post_content` so a page stays readable, and as far
 * as possible laid out, when WP-Start Builder is deactivated or removed. While
 * the plugin is active the front end still renders the full-fidelity design
 * from the JSON tree. The block markup is a portable snapshot.
 *
 * Mapping policy (SCHEMA_VERSION 1):
 *  - Structural/text widgets → core blocks (group, columns/column, heading,
 *    paragraph, buttons/button, image, list/list-item, spacer, separator,
 *    embed, shortcode).
 *  - Other visual widgets → a core/html block holding the static HTML the
 *    renderer produces (filtered with wp_kses_post unless trusted).
 *  - Interactive widgets that cannot work without the plugin (forms) → omitted.
 *
 * All markup is built with core's serialize_block(), so the comment delimiters
 * and attribute JSON are produced by WordPress itself.
 *
 * @package WPStartBuilder
 */

namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Tree → block markup.
 */
class Block_Serializer {

	/** Bump when the mapping changes; stored with every sync. */
	const SCHEMA_VERSION = 1;

	/** Widget types mapped to native core blocks (kept in sync with the switch below; tested). */
	const MAPPED = array( 'section', 'column', 'columns', 'heading', 'text', 'button', 'image', 'icon_list', 'spacer', 'divider', 'video', 'shortcode', 'global_block' );

	/** Widgets that are dropped from the portable snapshot. */
	const OMIT = array( 'form', 'ofb_form' );

	/** @var Renderer */
	private $renderer;

	/** @var bool Whether raw HTML snapshots are allowed (saving user has unfiltered_html). */
	private $trusted;

	/** @var array Statistics of the last run: mapped / snapshot / omitted counts. */
	public $stats = array();

	public function __construct( Renderer $renderer, bool $trusted = false ) {
		$this->renderer = $renderer;
		$this->trusted  = $trusted;
	}

	/**
	 * Serialize a whole tree.
	 *
	 * @param array $tree Sanitized node tree.
	 * @return string Block markup.
	 */
	public function serialize( array $tree ): string {
		$this->stats = array( 'mapped' => 0, 'snapshot' => 0, 'omitted' => 0 );
		$blocks      = $this->nodes_to_blocks( $tree );
		return implode( "\n\n", array_map( 'serialize_block', $blocks ) );
	}

	/**
	 * @param array $nodes Nodes.
	 * @return array[] Parsed-block arrays.
	 */
	private function nodes_to_blocks( array $nodes ): array {
		$blocks = array();
		foreach ( $nodes as $node ) {
			foreach ( $this->node_to_blocks( (array) $node ) as $block ) {
				$blocks[] = $block;
			}
		}
		return $blocks;
	}

	/**
	 * One node can become zero, one or several blocks.
	 *
	 * @param array $node Node.
	 * @return array[]
	 */
	private function node_to_blocks( array $node ): array {
		$type    = (string) ( $node['type'] ?? '' );
		$content = (array) ( $node['settings']['content'] ?? array() );

		if ( in_array( $type, self::OMIT, true ) ) {
			++$this->stats['omitted'];
			return array();
		}

		// Dynamically bound fields are resolved to their current value: the
		// snapshot is static by definition.
		$dynamic = $node['settings']['dynamic'] ?? array();
		if ( ! empty( $dynamic ) && is_array( $dynamic ) ) {
			$content = Dynamic_Tags::apply( $type, $content, $dynamic );
		}

		$block = null;
		switch ( $type ) {
			case 'section':
				$block = $this->container( 'core/group', $node, array( 'tagName' => 'section', 'layout' => array( 'type' => 'constrained' ) ), 'section' );
				break;
			case 'column':
				$block = $this->container( 'core/group', $node, array( 'layout' => array( 'type' => 'constrained' ) ), 'div' );
				break;
			case 'columns':
				$block = $this->columns( $node );
				break;
			case 'heading':
				$block = $this->heading( $content, $node );
				break;
			case 'text':
				$block = $this->paragraph( $content, $node );
				break;
			case 'button':
				$block = $this->buttons( $content );
				break;
			case 'image':
				$block = $this->image( $content );
				break;
			case 'icon_list':
				$block = $this->list_block( $content );
				break;
			case 'spacer':
				$block = $this->spacer( $content );
				break;
			case 'divider':
				$block = $this->leaf( 'core/separator', array(), '<hr class="wp-block-separator has-alpha-channel-opacity"/>' );
				break;
			case 'video':
				$block = $this->embed( $content );
				break;
			case 'shortcode':
				$code  = trim( (string) ( $content['shortcode'] ?? '' ) );
				$block = '' === $code ? null : $this->leaf( 'core/shortcode', array(), esc_html( $code ) );
				break;
			case 'global_block':
				$id = (int) ( $content['block_id'] ?? 0 );
				if ( $id && Post_Types::CPT_BLOCK === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
					return $this->nodes_to_blocks( Post_Types::get_tree( $id ) );
				}
				return array();
		}

		if ( null !== $block ) {
			++$this->stats['mapped'];
			return array( $block );
		}
		return array( $this->snapshot( $node ) );
	}

	/** Build a parsed-block array for a leaf block. */
	private function leaf( string $name, array $attrs, string $html ): array {
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $html,
			'innerContent' => array( $html ),
		);
	}

	/**
	 * Build a parsed-block array for a wrapper with inner blocks.
	 *
	 * @param string  $name   Block name.
	 * @param array   $attrs  Attributes.
	 * @param string  $open   Opening HTML.
	 * @param string  $close  Closing HTML.
	 * @param array[] $inner  Inner blocks.
	 */
	private function wrapper( string $name, array $attrs, string $open, string $close, array $inner ): array {
		$inner_content = array( $open );
		foreach ( $inner as $i => $unused ) {
			$inner_content[] = null;
		}
		$inner_content[] = $close;
		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => $inner,
			'innerHTML'    => $open . $close,
			'innerContent' => $inner_content,
		);
	}

	private function container( string $name, array $node, array $attrs, string $tag ): array {
		$inner = $this->nodes_to_blocks( (array) ( $node['children'] ?? array() ) );
		$tag   = in_array( $tag, array( 'div', 'section', 'header', 'footer', 'main', 'article', 'aside' ), true ) ? $tag : 'div';
		return $this->wrapper( $name, $attrs, '<' . $tag . ' class="wp-block-group">', '</' . $tag . '>', $inner );
	}

	private function columns( array $node ): array {
		$cols = array();
		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			$inner  = ( 'column' === ( $child['type'] ?? '' ) )
				? $this->nodes_to_blocks( (array) ( $child['children'] ?? array() ) )
				: $this->node_to_blocks( (array) $child );
			$cols[] = $this->wrapper( 'core/column', array(), '<div class="wp-block-column">', '</div>', $inner );
		}
		return $this->wrapper( 'core/columns', array(), '<div class="wp-block-columns">', '</div>', $cols );
	}

	private function heading( array $content, array $node ): ?array {
		$text = trim( (string) ( $content['text'] ?? '' ) );
		if ( '' === $text ) {
			return null;
		}
		$tag   = strtolower( (string) ( $content['tag'] ?? 'h2' ) );
		$level = preg_match( '/^h([1-6])$/', $tag, $m ) ? (int) $m[1] : 2;
		$inner = esc_html( $text );
		$link  = (string) ( $content['link'] ?? '' );
		if ( '' !== $link ) {
			$inner = sprintf( '<a href="%s">%s</a>', esc_url( $link ), $inner );
		}
		$attrs = 2 === $level ? array() : array( 'level' => $level );
		return $this->leaf( 'core/heading', $attrs, sprintf( '<h%1$d class="wp-block-heading">%2$s</h%1$d>', $level, $inner ) );
	}

	private function paragraph( array $content, array $node ): ?array {
		$html = trim( wp_kses_post( (string) ( $content['text'] ?? '' ) ) );
		if ( '' === $html ) {
			return null;
		}
		// A paragraph may only hold phrasing content. Rich text with block-level
		// markup goes to the HTML snapshot instead.
		if ( preg_match( '#<(p|div|ul|ol|h[1-6]|blockquote|table|figure|pre|section)\b#i', $html ) ) {
			return null;
		}
		return $this->leaf( 'core/paragraph', array(), '<p>' . $html . '</p>' );
	}

	private function buttons( array $content ): ?array {
		$text = trim( (string) ( $content['text'] ?? '' ) );
		if ( '' === $text ) {
			return null;
		}
		$url    = (string) ( $content['url'] ?? '' );
		$target = ! empty( $content['target'] );
		$attrs  = $target ? array( 'linkTarget' => '_blank', 'rel' => 'noreferrer noopener' ) : array();
		$link   = sprintf(
			'<a class="wp-block-button__link wp-element-button"%s%s>%s</a>',
			'' !== $url ? ' href="' . esc_url( $url ) . '"' : '',
			$target ? ' target="_blank" rel="noreferrer noopener"' : '',
			esc_html( $text )
		);
		$button = $this->leaf( 'core/button', $attrs, '<div class="wp-block-button">' . $link . '</div>' );
		return $this->wrapper( 'core/buttons', array(), '<div class="wp-block-buttons">', '</div>', array( $button ) );
	}

	private function image( array $content ): ?array {
		$img = (array) ( $content['image'] ?? array() );
		$id  = (int) ( $img['id'] ?? 0 );
		$url = (string) ( $img['url'] ?? '' );
		if ( '' === $url && $id ) {
			$url = (string) wp_get_attachment_image_url( $id, 'full' );
		}
		if ( '' === $url ) {
			return null;
		}
		$alt   = (string) ( $content['alt'] ?? '' );
		$attrs = array( 'sizeSlug' => 'full', 'linkDestination' => 'none' );
		if ( $id ) {
			$attrs = array( 'id' => $id ) + $attrs;
		}
		$img_html = sprintf(
			'<img src="%s" alt="%s"%s/>',
			esc_url( $url ),
			esc_attr( $alt ),
			$id ? ' class="wp-image-' . $id . '"' : ''
		);
		$link = (string) ( $content['link'] ?? '' );
		if ( '' !== $link ) {
			$attrs['linkDestination'] = 'custom';
			$img_html                 = sprintf( '<a href="%s">%s</a>', esc_url( $link ), $img_html );
		}
		return $this->leaf( 'core/image', $attrs, '<figure class="wp-block-image size-full">' . $img_html . '</figure>' );
	}

	private function list_block( array $content ): ?array {
		$items = array();
		foreach ( (array) ( $content['items'] ?? array() ) as $item ) {
			$text = trim( (string) ( $item['text'] ?? '' ) );
			if ( '' === $text ) {
				continue;
			}
			$inner = esc_html( $text );
			$link  = (string) ( $item['link'] ?? '' );
			if ( '' !== $link ) {
				$inner = sprintf( '<a href="%s">%s</a>', esc_url( $link ), $inner );
			}
			$items[] = $this->leaf( 'core/list-item', array(), '<li>' . $inner . '</li>' );
		}
		if ( ! $items ) {
			return null;
		}
		return $this->wrapper( 'core/list', array(), '<ul class="wp-block-list">', '</ul>', $items );
	}

	private function spacer( array $content ): array {
		$height = trim( (string) ( $content['height'] ?? '' ) );
		if ( ! preg_match( '/^\d+(\.\d+)?(px|rem|em|vh)$/', $height ) ) {
			$height = preg_match( '/^\d+$/', $height ) ? $height . 'px' : '40px';
		}
		return $this->leaf(
			'core/spacer',
			array( 'height' => $height ),
			sprintf( '<div style="height:%s" aria-hidden="true" class="wp-block-spacer"></div>', esc_attr( $height ) )
		);
	}

	private function embed( array $content ): ?array {
		$url = esc_url_raw( (string) ( $content['url'] ?? '' ) );
		if ( '' === $url || ! preg_match( '#^https://(www\.)?(youtube\.com|youtu\.be|vimeo\.com)/#i', $url ) ) {
			return null;
		}
		return $this->leaf(
			'core/embed',
			array( 'url' => $url ),
			sprintf( "<figure class=\"wp-block-embed\"><div class=\"wp-block-embed__wrapper\">\n%s\n</div></figure>", esc_url( $url ) )
		);
	}

	/**
	 * Static HTML snapshot of a node (front-end render, no editor chrome).
	 */
	private function snapshot( array $node ): array {
		++$this->stats['snapshot'];
		$previous = Render_Context::$mode;
		Render_Context::set( Render_Context::MODE_FRONTEND );
		$html = $this->renderer->render_fragment( array( $node ) );
		Render_Context::set( $previous );

		// Strip scripts/styles and anything the saving user may not publish.
		$html = $this->trusted ? $html : wp_kses_post( $html );
		$html = trim( (string) preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $html ) );

		return $this->leaf( 'core/html', array(), $html );
	}
}
