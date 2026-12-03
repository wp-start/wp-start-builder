<?php
/**
 * PHPUnit bootstrap for WordPress integration tests (wp-env "tests-cli").
 *
 * @package WPStartBuilder
 */

$wpsb_tests_dir = getenv( 'WP_TESTS_DIR' ) ? getenv( 'WP_TESTS_DIR' ) : '/wordpress-phpunit';

require_once dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $wpsb_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__, 2 ) . '/wp-start-builder.php';
	}
);

require $wpsb_tests_dir . '/includes/bootstrap.php';
