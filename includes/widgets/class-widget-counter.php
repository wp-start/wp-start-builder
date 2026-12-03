<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

class Widget_Counter extends Abstract_Widget {

	public function type(): string { return 'counter'; }
	public function title(): string { return __( 'Counter', 'wp-start-builder' ); }
	public function category(): string { return 'Marketing'; }
	public function icon(): string { return 'chart'; }

	public function controls(): array {
		return [
			'end' => [
				'type'    => 'number',
				'label'   => __( 'Target Number', 'wp-start-builder' ),
				'default' => 1000,
				'group'   => 'content',
			],
			'start' => [
				'type'    => 'number',
				'label'   => __( 'Start Number', 'wp-start-builder' ),
				'default' => 0,
				'group'   => 'content',
			],
			'duration' => [
				'type'    => 'number',
				'label'   => __( 'Duration (ms)', 'wp-start-builder' ),
				'default' => 2000,
				'group'   => 'content',
			],
			'prefix' => [
				'type'    => 'text',
				'label'   => __( 'Prefix', 'wp-start-builder' ),
				'default' => '',
				'group'   => 'content',
			],
			'suffix' => [
				'type'    => 'text',
				'label'   => __( 'Suffix', 'wp-start-builder' ),
				'default' => '+',
				'group'   => 'content',
			],
			'label' => [
				'type'    => 'text',
				'label'   => __( 'Label', 'wp-start-builder' ),
				'default' => 'Happy Customers',
				'group'   => 'content',
			],
		];
	}

	public function render( array $content, string $inner_html, array $node ): string {
		$end      = (float) ( $content['end'] ?? 0 );
		$start    = (float) ( $content['start'] ?? 0 );
		$duration = max( 0, (int) ( $content['duration'] ?? 2000 ) );
		$prefix   = esc_html( $content['prefix'] ?? '' );
		$suffix   = esc_html( $content['suffix'] ?? '' );
		$label    = esc_html( $content['label'] ?? '' );

		return sprintf(
			'<div class="wpsb-counter"><div class="wpsb-counter__number"><span class="wpsb-counter__prefix">%1$s</span>'
			. '<span class="wpsb-counter__value" data-wpsb-counter data-start="%2$s" data-end="%3$s" data-duration="%4$d">%5$s</span>'
			. '<span class="wpsb-counter__suffix">%6$s</span></div><div class="wpsb-counter__label">%7$s</div></div>',
			$prefix,
			esc_attr( (string) $start ),
			esc_attr( (string) $end ),
			$duration,
			esc_html( (string) $start ),
			$suffix,
			$label
		);
	}
}
