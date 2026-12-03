<?php
namespace WPStart\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end output. When a post is built with WP-Start Builder we replace its
 * content with the rendered tree and print the compiled (cached) CSS in the
 * head. Form JS is enqueued only when needed.
 */
class Frontend {

	/** @var Renderer */
	private $renderer;

	/** @var int[] posts whose CSS we still need to print */
	private $queued_css = [];

	/** Fallback flags set during enqueue() when a CSS file couldn't be produced. */
	private $inline_global = false;
	private $inline_page   = 0;

	public function __construct( Renderer $renderer ) {
		$this->renderer = $renderer;
	}

	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue' ] );
		add_filter( 'the_content', [ $this, 'filter_content' ], 9 );
		add_action( 'wp_head', [ $this, 'print_css' ], 20 );

		// Page settings: body classes, page CSS/background, and gated custom JS.
		add_filter( 'body_class', [ $this, 'page_body_classes' ] );
		add_action( 'wp_head', [ $this, 'print_page_css' ], 21 );
		add_action( 'wp_footer', [ $this, 'print_page_js' ], 99 );

		// Site-wide custom CSS, printed on every front-end page.
		add_action( 'wp_head', [ $this, 'print_global_custom_css' ], 22 );

		// Per-page SEO meta — deferred entirely when a dedicated SEO plugin runs.
		add_action( 'wp_head', [ $this, 'print_seo_meta' ], 1 );
		add_filter( 'document_title_parts', [ $this, 'seo_title_parts' ] );

		// Remove a post's cached CSS file when it's deleted.
		add_action( 'before_delete_post', function ( $post_id ) {
			Plugin::instance()->css_store->delete_page( (int) $post_id );
		} );
	}

	/** Page settings for the current singular request, or [] if none. */
	private function current_page_settings(): array {
		if ( ! is_singular() ) {
			return [];
		}
		return Post_Types::get_page_settings( get_queried_object_id() );
	}

	public function page_body_classes( array $classes ): array {
		// Mark builder-enabled singular pages so full-bleed/overflow CSS applies.
		if ( is_singular() && Post_Types::is_enabled( get_queried_object_id() ) ) {
			$classes[] = 'wpstart-built';
		}
		$page = $this->current_page_settings();
		if ( empty( $page ) ) {
			return $classes;
		}
		if ( ! empty( $page['layout'] ) && 'default' !== $page['layout'] ) {
			$classes[] = 'wpstart-layout-' . sanitize_html_class( $page['layout'] );
		}
		if ( ! empty( $page['hide_title'] ) ) {
			$classes[] = 'wpstart-hide-title';
		}
		if ( ! empty( $page['body_classes'] ) ) {
			foreach ( preg_split( '/\s+/', $page['body_classes'] ) as $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}
		return array_filter( $classes );
	}

	public function print_page_css(): void {
		$page = $this->current_page_settings();
		if ( empty( $page ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		$css = '';

		if ( ! empty( $page['background'] ) ) {
			$css .= sprintf( 'body.postid-%d{background:%s;}', (int) $post_id, $page['background'] );
		}
		if ( ! empty( $page['content_width'] ) ) {
			$css .= sprintf( '.postid-%d .wpsb-root{--wpsb-container:%s;}', (int) $post_id, $page['content_width'] );
		}
		if ( ! empty( $page['hide_title'] ) ) {
			// Best-effort across common themes; CSS-only so it never errors.
			$css .= '.wpstart-hide-title .entry-title,.wpstart-hide-title .page-title,.wpstart-hide-title .wp-block-post-title{display:none!important;}';
		}
		// Page custom CSS (already sanitized at save time).
		if ( ! empty( $page['custom_css'] ) ) {
			$css .= $page['custom_css'];
		}

		if ( '' !== $css ) {
			printf( "<style id=\"wpstart-page-%d\">%s</style>\n", (int) $post_id, wp_strip_all_tags( $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS context: compiled from whitelisted values / sanitize_custom_css (rejects '</style'); tags stripped.
		}
	}

	public function print_page_js(): void {
		$page = $this->current_page_settings();
		// Only emit JS that was saved by a user with unfiltered_html.
		if ( empty( $page['custom_js'] ) || empty( $page['js_allowed'] ) ) {
			return;
		}
		// Saved by a user with unfiltered_html (js_allowed); printed via core API.
		wp_print_inline_script_tag( $page['custom_js'], [ 'id' => 'wpstart-page-js-' . (int) get_queried_object_id() ] );
	}

	/** Print the site-wide custom CSS (sanitized at save time) in the head. */
	public function print_global_custom_css(): void {
		if ( is_admin() ) {
			return;
		}
		$css = Plugin::instance()->global_styles->get_custom_css();
		if ( '' !== trim( $css ) ) {
			printf( "<style id=\"wpstart-global-custom-css\">%s</style>\n", wp_strip_all_tags( $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS context: compiled from whitelisted values / sanitize_custom_css (rejects '</style'); tags stripped.
		}
	}

	/**
	 * Whether a dedicated SEO plugin is active. When one is, we output nothing
	 * and let it own the document title and meta to avoid duplicate/clashing tags.
	 */
	public static function seo_plugin_active(): bool {
		return defined( 'WPSEO_VERSION' )            // Yoast SEO
			|| defined( 'RANK_MATH_VERSION' )        // Rank Math
			|| class_exists( 'RankMath' )
			|| defined( 'AIOSEO_VERSION' )           // All in One SEO
			|| defined( 'SEOPRESS_VERSION' );        // SEOPress
	}

	/** SEO settings for the current singular request, or [] if none/deferred. */
	private function current_seo(): array {
		if ( self::seo_plugin_active() || ! is_singular() ) {
			return [];
		}
		$page = Post_Types::get_page_settings( get_queried_object_id() );
		return is_array( $page ) ? $page : [];
	}

	/** Override the document title with the per-page SEO title when set. */
	public function seo_title_parts( $parts ) {
		$seo = $this->current_seo();
		if ( ! empty( $seo['seo_title'] ) && is_array( $parts ) ) {
			$parts['title'] = $seo['seo_title'];
		}
		return $parts;
	}

	/** Print per-page meta description + Open Graph tags (when no SEO plugin). */
	public function print_seo_meta(): void {
		$seo = $this->current_seo();
		if ( empty( $seo ) ) {
			return;
		}
		$post_id     = get_queried_object_id();
		$title       = ! empty( $seo['seo_title'] ) ? $seo['seo_title'] : get_the_title( $post_id );
		$description = (string) ( $seo['seo_description'] ?? '' );
		$og_image    = (string) ( $seo['seo_og_image'] ?? '' );
		if ( '' === $og_image ) {
			$thumb = get_the_post_thumbnail_url( $post_id, 'large' );
			if ( $thumb ) {
				$og_image = $thumb;
			}
		}

		if ( '' !== $description ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
		}
		printf( "<meta property=\"og:type\" content=\"article\">\n" );
		printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( $title ) );
		printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( get_permalink( $post_id ) ) );
		if ( '' !== $description ) {
			printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $description ) );
		}
		if ( '' !== $og_image ) {
			printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $og_image ) );
			printf( "<meta name=\"twitter:card\" content=\"summary_large_image\">\n" );
		}
	}

	public function enqueue(): void {
		wp_register_style( 'wpstart-frontend', WPSTART_BUILDER_URL . 'assets/css/frontend.css', [], WPSTART_BUILDER_VERSION );
		wp_register_script( 'wpstart-frontend', WPSTART_BUILDER_URL . 'assets/js/frontend.js', [], WPSTART_BUILDER_VERSION, true );

		$post_id          = is_singular() ? get_queried_object_id() : 0;
		$singular_enabled = $post_id && Post_Types::is_enabled( $post_id ) && ! Portability::is_diverged( $post_id );
		$theme_builder    = Plugin::instance()->theme_builder && Plugin::instance()->theme_builder->applies_to_request();

		if ( ! $singular_enabled && ! $theme_builder ) {
			return;
		}

		wp_enqueue_style( 'wpstart-frontend' );
		wp_enqueue_script( 'wpstart-frontend' );
		wp_localize_script( 'wpstart-frontend', 'WPSTART_BUILDER_FRONT', [
			'restUrl' => esc_url_raw( rest_url( Rest::NS ) ),
			'postId'  => $post_id,
		] );

		// Cached CSS files: the global brand/base file site-wide, and the
		// per-page node CSS. Each falls back to inline (see print_css) if the
		// file can't be produced.
		$store = Plugin::instance()->css_store;

		$global_url = $store->global_url();
		if ( '' !== $global_url ) {
			wp_enqueue_style( 'wpstart-global', $global_url, [ 'wpstart-frontend' ], null );
		} else {
			$this->inline_global = true;
		}

		if ( $singular_enabled ) {
			$page_url = $store->page_url( $post_id );
			if ( '' !== $page_url ) {
				wp_enqueue_style( 'wpstart-page-' . $post_id, $page_url, [ 'wpstart-frontend' ], null );
			} else {
				$this->inline_page = $post_id;
			}
		}
	}

	public function filter_content( string $content ): string {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post_id = get_the_ID();
		if ( ! $post_id || ! Post_Types::is_enabled( $post_id ) ) {
			return $content;
		}

		// Edited outside the builder since the last sync: the newer post_content
		// wins on the front end until the design is saved again.
		if ( Portability::is_diverged( $post_id ) ) {
			return $content;
		}

		$tree = Post_Types::get_tree( $post_id );
		if ( empty( $tree ) ) {
			return $content;
		}

		$this->queued_css[] = $post_id;
		// Renderer output is built from sanitized data and escaped per widget.
		return $this->renderer->render_tree( $tree );
	}

	/**
	 * Inline-CSS fallback. Only runs when enqueue() couldn't produce a cached
	 * file (e.g. uploads not writable). The common path emits nothing here
	 * because the CSS is served from real, cacheable stylesheet files.
	 */
	public function print_css(): void {
		// Page file unavailable → inline the full, self-contained compiled CSS.
		if ( $this->inline_page ) {
			$post_id = (int) $this->inline_page;
			$css = get_post_meta( $post_id, Post_Types::META_CSS, true );
			if ( '' === $css ) {
				$css = $this->renderer->compile_css( Post_Types::get_tree( $post_id ), Plugin::instance()->global_styles );
			}
			if ( '' !== $css ) {
				printf( "<style id=\"wpstart-styles-%d\">%s</style>\n", (int) $post_id, wp_strip_all_tags( $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS context: compiled from whitelisted values / sanitize_custom_css (rejects '</style'); tags stripped.
			}
			return; // Full inline already includes the global vars.
		}

		// Page used a file but the global file failed → inline just the globals.
		if ( $this->inline_global ) {
			$css = Plugin::instance()->css_store->global_css();
			if ( '' !== $css ) {
				printf( "<style id=\"wpstart-global-inline\">%s</style>\n", wp_strip_all_tags( $css ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS context: compiled from whitelisted values; tags stripped.
			}
		}
	}
}
