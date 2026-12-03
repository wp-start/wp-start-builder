<?php
/**
 * Plugin Name:       WP-Start Builder
 * Plugin URI:        https://github.com/wp-start/wp-start-builder
 * Description:       Free, open-source visual website builder: live drag-and-drop editor, theme builder, popups, forms and dynamic data, with portable content.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            WP-Start
 * Author URI:        https://wp-start.nl/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-start-builder
 *
 * WP-Start Builder is based on Open Builder (https://github.com/shaksphere/open-builder),
 * Copyright (C) 2026 Open Builder contributors, GPL-2.0-or-later. See CREDITS.md.
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSTART_BUILDER_VERSION', '0.1.0' );
define( 'WPSTART_BUILDER_FILE', __FILE__ );
define( 'WPSTART_BUILDER_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSTART_BUILDER_URL', plugin_dir_url( __FILE__ ) );
define( 'WPSTART_BUILDER_MIN_PHP', '8.0' );

// Hard stop on unsupported PHP rather than fataling on modern syntax.
if ( version_compare( PHP_VERSION, WPSTART_BUILDER_MIN_PHP, '<' ) ) {
	add_action( 'admin_notices', function () {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: 1: required PHP version, 2: current PHP version */
				__( 'WP-Start Builder requires PHP %1$s or higher. You are running %2$s.', 'wp-start-builder' ),
				WPSTART_BUILDER_MIN_PHP,
				PHP_VERSION
			) )
		);
	} );
	return;
}

require_once WPSTART_BUILDER_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, [ '\WPStart\Builder\Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ '\WPStart\Builder\Plugin', 'deactivate' ] );

add_action( 'plugins_loaded', function () {
	\WPStart\Builder\Plugin::instance()->boot();
} );
