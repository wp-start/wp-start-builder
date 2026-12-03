<?php
/**
 * WP-Start Builder uninstall routine.
 *
 * Runs only when the plugin is deleted from the WordPress admin.
 *
 * Default: KEEP all user data (designs, templates, popups, global blocks,
 * global styles, revisions, form submissions). Only the regenerable CSS cache
 * is removed. Full removal happens only when the site owner explicitly enabled
 * "Remove all data" in WP-Start Builder → Settings.
 *
 * Legacy Open Builder data (`_openb_*`, `openb_*`) is never touched here.
 *
 * @package WPStartBuilder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! function_exists( 'wpstart_builder_uninstall_cache_dir' ) ) {
	/**
	 * Remove the regenerable CSS cache directory.
	 */
	function wpstart_builder_uninstall_cache_dir() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . 'wp-start-builder';
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( (array) glob( $dir . '/*.css' ) as $file ) {
			wp_delete_file( $file );
		}
		// Only remove the directory when nothing else is left in it.
		if ( count( (array) scandir( $dir ) ) > 2 ) {
			return;
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- uninstall cleanup of our own cache dir.
	}
}

if ( ! function_exists( 'wpstart_builder_uninstall_delete_all' ) ) {
	/**
	 * Delete every piece of WP-Start Builder data on the current site.
	 */
	function wpstart_builder_uninstall_delete_all() {
		global $wpdb;

		// Builder-owned posts (and their meta, via wp_delete_post).
		$post_types = array( 'wpstart_tpl', 'wpstart_popup', 'wpstart_block' );
		foreach ( $post_types as $post_type ) {
			$ids = get_posts(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'any',
					'fields'         => 'ids',
					'posts_per_page' => -1,
					'no_found_rows'  => true,
				)
			);
			foreach ( $ids as $id ) {
				wp_delete_post( (int) $id, true );
			}
		}

		// Builder meta on regular posts/pages.
		$meta_keys = array(
			'_wpstart_builder_tree',
			'_wpstart_builder_enabled',
			'_wpstart_builder_compiled_css',
			'_wpstart_builder_page_settings',
			'_wpstart_builder_revisions',
		);
		foreach ( $meta_keys as $key ) {
			delete_metadata( 'post', 0, $key, '', true );
		}
		delete_metadata( 'user', 0, 'wpstart_builder_content_only', '', true );

		$options = array(
			'wpstart_builder_global_styles',
			'wpstart_builder_custom_css',
			'wpstart_builder_breakpoints',
			'wpstart_builder_templates_site_wide',
			'wpstart_builder_delete_data_on_uninstall',
			'wpstart_builder_ob_migration',
			'wpstart_builder_ob_moved_posts',
		);
		foreach ( $options as $option ) {
			delete_option( $option );
		}

		$table = $wpdb->prefix . 'wpstart_builder_form_entries';
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table name from $wpdb->prefix; explicit opt-in removal.
	}
}

if ( ! function_exists( 'wpstart_builder_uninstall_site' ) ) {
	/**
	 * Uninstall one site.
	 */
	function wpstart_builder_uninstall_site() {
		wpstart_builder_uninstall_cache_dir();
		if ( get_option( 'wpstart_builder_delete_data_on_uninstall', false ) ) {
			wpstart_builder_uninstall_delete_all();
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $wpstart_builder_site_id ) {
		switch_to_blog( $wpstart_builder_site_id );
		wpstart_builder_uninstall_site();
		restore_current_blog();
	}
} else {
	wpstart_builder_uninstall_site();
}
