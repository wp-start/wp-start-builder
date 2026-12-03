<?php
/**
 * One-time, batched data migration from Open Builder to WP-Start Builder.
 *
 * Design (see docs/migration/identifier-map.md):
 * - Runs only when Open Builder data exists AND the Open Builder plugin is not
 *   active, so the two plugins never fight over the same records.
 * - Non-destructive for page data: `_openb_*` post meta is COPIED to
 *   `_wpstart_builder_*`; the originals stay so Open Builder can be reactivated.
 * - Builder-owned posts (templates, popups, global blocks) are re-typed in place
 *   so their IDs stay stable (global-block references and template conditions
 *   point at IDs). Their IDs are recorded so the move can be reverted.
 * - Stored CSS references to renamed classes/variables are rewritten.
 * - Idempotent and resumable: progress lives in an option; each run handles a
 *   bounded batch.
 *
 * @package WPStartBuilder
 */

namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Open Builder → WP-Start Builder migration.
 */
class Migration {

	const STATE_OPTION = 'wpstart_builder_ob_migration';
	const MOVED_OPTION = 'wpstart_builder_ob_moved_posts';
	const LOCK         = 'wpstart_builder_ob_migration_lock';
	const BATCH        = 100;

	/** Legacy post meta key → new key. */
	const META_MAP = array(
		'_openb_tree'            => '_wpstart_builder_tree',
		'_openb_enabled'         => '_wpstart_builder_enabled',
		'_openb_compiled_css'    => '_wpstart_builder_compiled_css',
		'_openb_page_settings'   => '_wpstart_builder_page_settings',
		'_openb_revisions'       => '_wpstart_builder_revisions',
		'_openb_popup_trigger'   => '_wpstart_builder_popup_trigger',
		'_openb_popup_frequency' => '_wpstart_builder_popup_frequency',
		'_openb_popup_display'   => '_wpstart_builder_popup_display',
		'_openb_template_type'   => '_wpstart_builder_template_type',
		'_openb_conditions'      => '_wpstart_builder_conditions',
	);

	/** Legacy option → new option. */
	const OPTION_MAP = array(
		'openb_global_styles'       => 'wpstart_builder_global_styles',
		'openb_custom_css'          => 'wpstart_builder_custom_css',
		'openb_breakpoints'         => 'wpstart_builder_breakpoints',
		'openb_templates_site_wide' => 'wpstart_builder_templates_site_wide',
	);

	/** Legacy post type → new post type. */
	const CPT_MAP = array(
		'openb_template' => 'wpstart_tpl',
		'openb_popup'    => 'wpstart_popup',
		'openb_block'    => 'wpstart_block',
	);

	const USER_META_MAP = array(
		'openb_content_only' => 'wpstart_builder_content_only',
	);

	/** Register the admin-side runner. */
	public function register_hooks(): void {
		add_action( 'admin_init', array( $this, 'maybe_run' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	/** True while the Open Builder plugin itself is loaded. */
	public static function legacy_plugin_active(): bool {
		return defined( 'OPENB_VERSION' ) || class_exists( '\OpenBuilder\Plugin', false );
	}

	/** Whether any Open Builder data exists on this site. */
	public static function has_legacy_data(): bool {
		global $wpdb;
		if ( false !== get_option( 'openb_global_styles', false ) ) {
			return true;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off detection.
		$found = $wpdb->get_var(
			$wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT 1", '_openb_tree' )
		);
		if ( $found ) {
			return true;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off detection.
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type IN (%s, %s, %s) LIMIT 1",
				'openb_template',
				'openb_popup',
				'openb_block'
			)
		);
	}

	/** Current state: pending | running | done | skipped. */
	public static function state(): array {
		$state = get_option( self::STATE_OPTION, array() );
		return wp_parse_args(
			is_array( $state ) ? $state : array(),
			array(
				'status'  => 'pending',
				'last_id' => 0,
				'posts'   => 0,
			)
		);
	}

	/** Admin runner: one bounded batch per admin request. */
	public function maybe_run(): void {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		$state = self::state();
		if ( in_array( $state['status'], array( 'done', 'skipped' ), true ) ) {
			return;
		}
		if ( self::legacy_plugin_active() ) {
			return; // Wait until Open Builder is deactivated; the notice explains.
		}
		self::run_batch();
	}

	/**
	 * Run one batch. Public so tests and WP-CLI can drive it.
	 *
	 * @return array Updated state.
	 */
	public static function run_batch(): array {
		$state = self::state();
		if ( 'pending' === $state['status'] && ! self::has_legacy_data() ) {
			$state['status'] = 'skipped';
			update_option( self::STATE_OPTION, $state, false );
			return $state;
		}
		if ( get_transient( self::LOCK ) ) {
			return $state;
		}
		set_transient( self::LOCK, 1, MINUTE_IN_SECONDS );

		if ( 'pending' === $state['status'] ) {
			self::migrate_options();
			self::migrate_user_meta();
			self::migrate_form_entries();
			$state['status'] = 'running';
		}

		$ids = self::next_post_ids( (int) $state['last_id'] );
		foreach ( $ids as $post_id ) {
			self::migrate_post( $post_id );
			$state['last_id'] = $post_id;
			++$state['posts'];
		}

		if ( count( $ids ) < self::BATCH ) {
			$state['status'] = 'done';
			if ( class_exists( __NAMESPACE__ . '\Plugin', false ) && isset( Plugin::instance()->css_store ) ) {
				Plugin::instance()->css_store->flush_all();
			}
		}

		update_option( self::STATE_OPTION, $state, false );
		delete_transient( self::LOCK );
		return $state;
	}

	/**
	 * Post IDs that carry legacy builder meta or a legacy post type.
	 *
	 * @param int $after Last processed ID.
	 * @return int[]
	 */
	private static function next_post_ids( int $after ): array {
		global $wpdb;
		$keys         = array_keys( self::META_MAP );
		$types        = array_keys( self::CPT_MAP );
		$key_holders  = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$type_holders = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$args         = array_merge( $keys, array( $after ), $types, array( $after, self::BATCH ) );

		// phpcs:disable WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- placeholders are generated above.
		$sql = $wpdb->prepare(
			"SELECT DISTINCT ID FROM (
				SELECT post_id AS ID FROM {$wpdb->postmeta} WHERE meta_key IN ( {$key_holders} ) AND post_id > %d
				UNION
				SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( {$type_holders} ) AND ID > %d
			) ids ORDER BY ID ASC LIMIT %d",
			$args
		);
		// phpcs:enable

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
		return array_map( 'intval', (array) $wpdb->get_col( $sql ) );
	}

	/**
	 * Copy one post's legacy meta and re-type builder-owned posts.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function migrate_post( int $post_id ): void {
		foreach ( self::META_MAP as $old => $new ) {
			if ( ! metadata_exists( 'post', $post_id, $old ) || metadata_exists( 'post', $post_id, $new ) ) {
				continue; // Nothing to copy, or already migrated / edited in WP-Start Builder.
			}
			$value = get_post_meta( $post_id, $old, true );
			$value = self::rewrite_value( $value );
			update_post_meta( $post_id, $new, is_string( $value ) ? wp_slash( $value ) : $value );
		}

		$type = get_post_type( $post_id );
		if ( isset( self::CPT_MAP[ $type ] ) ) {
			set_post_type( $post_id, self::CPT_MAP[ $type ] );
			$moved              = get_option( self::MOVED_OPTION, array() );
			$moved[ $post_id ]  = $type;
			update_option( self::MOVED_OPTION, $moved, false );
		}
	}

	/** Copy legacy options that have no new counterpart yet. */
	private static function migrate_options(): void {
		foreach ( self::OPTION_MAP as $old => $new ) {
			$value = get_option( $old, null );
			if ( null === $value || false !== get_option( $new, false ) ) {
				continue;
			}
			update_option( $new, self::rewrite_value( $value ) );
		}
	}

	/** Copy the per-user "content only" flag. */
	private static function migrate_user_meta(): void {
		foreach ( self::USER_META_MAP as $old => $new ) {
			$users = get_users(
				array(
					'meta_key' => $old, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off migration.
					'fields'   => 'ID',
				)
			);
			foreach ( $users as $user_id ) {
				if ( ! metadata_exists( 'user', (int) $user_id, $new ) ) {
					update_user_meta( (int) $user_id, $new, get_user_meta( (int) $user_id, $old, true ) );
				}
			}
		}
	}

	/** Copy form submissions into the new table (only when it is still empty). */
	private static function migrate_form_entries(): void {
		global $wpdb;
		$old = $wpdb->prefix . 'openb_form_entries';
		$new = Forms::table_name();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		if ( $old !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $old ) ) ) ) {
			return;
		}
		Forms::install_table();
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$new}`" ) > 0 ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb->prefix.
			return;
		}
		$wpdb->query( "INSERT INTO `{$new}` (id, form_id, post_id, data, ip, created_at) SELECT id, form_id, post_id, data, ip, created_at FROM `{$old}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb->prefix.
		// phpcs:enable
	}

	/**
	 * Rewrite renamed identifiers inside stored values (trees, CSS, settings).
	 *
	 * @param mixed $value Stored value.
	 * @return mixed
	 */
	public static function rewrite_value( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'rewrite_value' ), $value );
		}
		if ( ! is_string( $value ) ) {
			return $value;
		}
		return (string) preg_replace(
			array(
				'/--ob-/',
				'/(?<![\w-])\.ob-/',
				'/(?<![\w-])\.openb-/',
				'/\[data-ob-/',
			),
			array( '--wpsb-', '.wpsb-', '.wpstart-', '[data-wpsb-' ),
			$value
		);
	}

	/** Explain why migration is waiting, or report completion once. */
	public function notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$state = self::state();
		if ( self::legacy_plugin_active() && 'done' !== $state['status'] && self::has_legacy_data() ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html__( 'WP-Start Builder found Open Builder designs. Deactivate Open Builder to copy them into WP-Start Builder. Your Open Builder page data is kept.', 'wp-start-builder' )
			);
		}
	}
}
