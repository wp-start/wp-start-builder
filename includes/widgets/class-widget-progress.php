<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

class Widget_Progress extends Abstract_Widget {

	public function type(): string { return 'progress'; }
	public function title(): string { return __( 'Progress Bar', 'wp-start-builder' ); }
	public function category(): string { return 'Marketing'; }
	public function icon(): string { return 'chart'; }

	public function controls(): array {
		return [
			'label' => [
				'type'    => 'text',
				'label'   => __( 'Label', 'wp-start-builder' ),
				'default' => 'Design',
				'group'   => 'content',
			],
			'percent' => [
				'type'    => 'number',
				'label'   => __( 'Percentage', 'wp-start-builder' ),
				'default' => 80,
				'group'   => 'content',
			],
			'show_percent' => [
				'type'    => 'toggle',
				'label'   => __( 'Show percentage', 'wp-start-builder' ),
				'default' => true,
				'group'   => 'content',
			],
			'color' => [
				'type'    => 'color',
				'label'   => __( 'Bar Color', 'wp-start-builder' ),
				'default' => 'var(--wpsb-color-primary)',
				'group'   => 'content',
			],
		];
	}

	public function render( array $content, string $inner_html, array $node ): string {
		$label   = esc_html( $content['label'] ?? '' );
		$percent = (float) ( $content['percent'] ?? 0 );
		$percent = max( 0, min( 100, $percent ) );
		$show    = ! empty( $content['show_percent'] );
		$color   = Security::sanitize_color( (string) ( $content['color'] ?? '' ) ) ?: 'var(--wpsb-color-primary,#2563eb)';

		$pct_label = $show ? sprintf( '<span class="wpsb-progress__percent">%s%%</span>', esc_html( (string) $percent ) ) : '';

		return sprintf(
			'<div class="wpsb-progress"><div class="wpsb-progress__head"><span class="wpsb-progress__label">%1$s</span>%2$s</div>'
			. '<div class="wpsb-progress__track" role="progressbar" aria-valuenow="%3$s" aria-valuemin="0" aria-valuemax="100">'
			. '<div class="wpsb-progress__fill" data-wpsb-progress data-percent="%3$s" style="width:0%%;background:%4$s"></div></div></div>',
			$label,
			$pct_label,
			esc_attr( (string) $percent ),
			esc_attr( $color )
		);
	}
}
