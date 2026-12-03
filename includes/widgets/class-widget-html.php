<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Custom HTML widget. Sanitization follows the capability of the user who
 * SAVED the content (like core's Custom HTML block): authors with
 * `unfiltered_html` keep raw markup, everyone else is filtered to the post
 * ruleset at save time and again at render time. PHP is never executed.
 */
class Widget_Html extends Abstract_Widget {

	public function type(): string { return 'html'; }
	public function title(): string { return __( 'Custom HTML', 'wp-start-builder' ); }
	public function category(): string { return 'Advanced'; }
	public function icon(): string { return 'code'; }

	public function controls(): array {
		return [
			'html' => [
				'type'    => 'html',
				'label'   => __( 'HTML', 'wp-start-builder' ),
				'default' => '<div>Custom HTML</div>',
				'group'   => 'content',
			],
		];
	}

	/**
	 * Output the markup. Raw output requires BOTH:
	 *  - the node was saved by a user with `unfiltered_html` (trust marker set
	 *    server-side in Security::sanitize_settings), and
	 *  - the field is not bound to dynamic data (post meta / ACF values can be
	 *    written by lower-privileged users, e.g. inside a query loop).
	 * Otherwise the markup is filtered through wp_kses_post(). The capability
	 * of the visitor viewing the page is deliberately irrelevant.
	 */
	public function render( array $content, string $inner_html, array $node ): string {
		$html      = (string) $this->val( $content, 'html', '' );
		$trusted   = ! empty( $node['settings']['trust']['html'] );
		$is_bound  = ! empty( $node['settings']['dynamic']['html'] );
		if ( $trusted && ! $is_bound ) {
			return $html;
		}
		return wp_kses_post( $html );
	}
}
