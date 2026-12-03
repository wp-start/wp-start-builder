<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

class Widget_Button extends Abstract_Widget {

	public function type(): string { return 'button'; }
	public function title(): string { return __( 'Button', 'wp-start-builder' ); }
	public function category(): string { return 'Basic'; }
	public function icon(): string { return 'button'; }

	public function controls(): array {
		return [
			'text' => [
				'type'    => 'text',
				'label'   => __( 'Label', 'wp-start-builder' ),
				'default' => 'Click Here',
				'group'   => 'content',
			],
			'url' => [
				'type'    => 'url',
				'label'   => __( 'Link', 'wp-start-builder' ),
				'default' => '#',
				'group'   => 'content',
			],
			'target' => [
				'type'    => 'toggle',
				'label'   => __( 'Open in new tab', 'wp-start-builder' ),
				'default' => false,
				'group'   => 'content',
			],
			'style' => [
				'type'    => 'select',
				'label'   => __( 'Style', 'wp-start-builder' ),
				'choices' => [ 'primary' => 'Primary', 'secondary' => 'Secondary', 'outline' => 'Outline' ],
				'default' => 'primary',
				'group'   => 'content',
			],
		];
	}

	public function render( array $content, string $inner_html, array $node ): string {
		$label   = esc_html( $this->val( $content, 'text', '' ) );
		$url     = (string) $this->val( $content, 'url', '#' );
		$target  = $this->val( $content, 'target', false ) ? '_blank' : '';
		$variant = $this->val( $content, 'style', 'primary' );
		$variant = in_array( $variant, [ 'primary', 'secondary', 'outline' ], true ) ? $variant : 'primary';

		$rel = '_blank' === $target ? ' target="_blank" rel="noopener noreferrer"' : '';

		return sprintf(
			'<a class="wpsb-button wpsb-button--%1$s" href="%2$s"%3$s>%4$s</a>',
			esc_attr( $variant ),
			esc_url( $url ),
			$rel,
			$label
		);
	}
}
