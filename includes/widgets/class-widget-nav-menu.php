<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

class Widget_Nav_Menu extends Abstract_Widget {

	public function type(): string { return 'nav_menu'; }
	public function title(): string { return __( 'Nav Menu', 'wp-start-builder' ); }
	public function category(): string { return 'Dynamic'; }
	public function icon(): string { return 'columns'; }

	public function controls(): array {
		$menus = [ '' => __( '— Select —', 'wp-start-builder' ) ];
		if ( function_exists( 'wp_get_nav_menus' ) ) {
			foreach ( wp_get_nav_menus() as $menu ) {
				$menus[ (string) $menu->term_id ] = $menu->name;
			}
		}
		return [
			'menu' => [
				'type'    => 'select',
				'label'   => __( 'Menu', 'wp-start-builder' ),
				'choices' => $menus,
				'default' => '',
				'group'   => 'content',
			],
			'layout' => [
				'type'    => 'select',
				'label'   => __( 'Layout', 'wp-start-builder' ),
				'choices' => [ 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ],
				'default' => 'horizontal',
				'group'   => 'content',
			],
		];
	}

	public function render( array $content, string $inner_html, array $node ): string {
		$menu_id = absint( $content['menu'] ?? 0 );
		$layout  = ( $content['layout'] ?? 'horizontal' ) === 'vertical' ? 'vertical' : 'horizontal';

		if ( ! $menu_id ) {
			if ( Render_Context::is_editor() ) {
				return '<nav class="wpsb-nav wpsb-nav--' . $layout . ' wpsb-dynamic"><ul><li><a href="#">Menu Item</a></li><li><a href="#">Menu Item</a></li><li><a href="#">Menu Item</a></li></ul></nav>';
			}
			return '';
		}

		$menu = wp_nav_menu( [
			'menu'        => $menu_id,
			'container'   => 'nav',
			'container_class' => 'wpsb-nav wpsb-nav--' . $layout,
			'menu_class'  => 'wpsb-nav__list',
			'echo'        => false,
			'fallback_cb' => false,
			'depth'       => 2,
		] );

		return is_string( $menu ) ? $menu : '';
	}
}
