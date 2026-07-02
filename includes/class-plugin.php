<?php
/**
 * Main plugin bootstrap.
 *
 * @package LLM_Markdown_Output
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bootstraps hooks, detects Markdown requests, and adds head links.
 */
class LLM_Markdown_Output_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Settings handler.
	 *
	 * @var LLM_Markdown_Output_Settings
	 */
	private LLM_Markdown_Output_Settings $settings;

	/**
	 * Markdown renderer.
	 *
	 * @var LLM_Markdown_Output_Renderer
	 */
	private LLM_Markdown_Output_Renderer $renderer;

	/**
	 * Get singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings = new LLM_Markdown_Output_Settings();
		$this->renderer = new LLM_Markdown_Output_Renderer( $this->settings );

		add_action( 'template_redirect', array( $this, 'maybe_serve_markdown' ), 0 );
		add_action( 'wp_head', array( $this, 'maybe_output_head_tags' ), 1 );
	}

	/**
	 * Serve Markdown when a valid request is detected.
	 */
	public function maybe_serve_markdown(): void {
		if ( ! $this->settings->is_globally_enabled() ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$explicit = $this->is_explicit_markdown_request();
		$accept   = $this->is_accept_markdown_request();

		if ( ! $explicit && ! $accept ) {
			return;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post ) {
			if ( $explicit ) {
				$this->abort_markdown_request();
			}
			return;
		}

		if ( ! $this->can_serve_markdown_for_post( $post ) ) {
			if ( $explicit ) {
				$this->abort_markdown_request();
			}
			return;
		}

		/**
		 * Filter whether Markdown output is enabled for a specific post.
		 *
		 * @param bool    $enabled Whether Markdown output is enabled.
		 * @param WP_Post $post    The post object.
		 */
		$enabled = apply_filters( 'llm_markdown_output_enabled', true, $post );

		if ( ! $enabled ) {
			if ( $explicit ) {
				$this->abort_markdown_request();
			}
			return;
		}

		$markdown = $this->renderer->render( $post );

		/**
		 * Filter the final Markdown document.
		 *
		 * @param string  $markdown The Markdown document.
		 * @param WP_Post $post     The post object.
		 */
		$markdown = apply_filters( 'llm_markdown_output_markdown', $markdown, $post );

		/**
		 * Fires immediately before Markdown output is sent.
		 *
		 * @param WP_Post $post     The post object.
		 * @param string  $markdown The Markdown document.
		 */
		do_action( 'llm_markdown_output_before_send', $post, $markdown );

		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/markdown; charset=UTF-8' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markdown response body.
		echo $markdown;
		exit;
	}

	/**
	 * Output discovery tags in the document head.
	 */
	public function maybe_output_head_tags(): void {
		if ( ! $this->settings->is_globally_enabled() ) {
			return;
		}

		if ( ! is_singular() ) {
			return;
		}

		$post = get_queried_object();

		if ( ! $post instanceof WP_Post || ! $this->can_serve_markdown_for_post( $post ) ) {
			return;
		}

		$enabled = apply_filters( 'llm_markdown_output_enabled', true, $post );

		if ( ! $enabled ) {
			return;
		}

		if ( $this->settings->is_alternate_link_enabled() ) {
			$alternate_url = $this->get_markdown_url( $post );
			$title         = __( 'LLM-friendly render of this document in the Markdown format', 'llm-markdown-output' );

			if ( $this->settings->is_data_hint_enabled() ) {
				printf(
					'<link data-llm-hint="%s" href="%s" rel="alternate" title="%s" type="text/markdown">' . "\n",
					esc_attr( $this->settings->get_data_hint_text() ),
					esc_url( $alternate_url ),
					esc_attr( $title )
				);
			} else {
				printf(
					'<link href="%s" rel="alternate" title="%s" type="text/markdown">' . "\n",
					esc_url( $alternate_url ),
					esc_attr( $title )
				);
			}
		}
	}

	/**
	 * Whether the request explicitly asks for Markdown via query string.
	 */
	private function is_explicit_markdown_request(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public content negotiation.
		$output_format = isset( $_GET['output_format'] ) ? sanitize_key( wp_unslash( $_GET['output_format'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public content negotiation.
		$format = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : '';

		return 'md' === $output_format || 'md' === $format;
	}

	/**
	 * Whether the Accept header requests Markdown.
	 */
	private function is_accept_markdown_request(): bool {
		if ( ! $this->settings->is_accept_header_enabled() ) {
			return false;
		}

		if ( $this->is_explicit_markdown_request() ) {
			return false;
		}

		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';

		if ( '' === $accept ) {
			return false;
		}

		return (bool) preg_match( '/\btext\/markdown\b/i', $accept );
	}

	/**
	 * Determine whether Markdown may be served for a post.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function can_serve_markdown_for_post( WP_Post $post ): bool {
		if ( ! is_post_publicly_viewable( $post ) ) {
			return false;
		}

		if ( post_password_required( $post ) ) {
			return false;
		}

		if ( 'publish' !== $post->post_status ) {
			return false;
		}

		$post_type_object = get_post_type_object( $post->post_type );

		if ( ! $post_type_object || ! $post_type_object->public ) {
			return false;
		}

		$supported = $this->settings->get_enabled_post_types();

		/**
		 * Filter supported post types for Markdown output.
		 *
		 * @param string[] $supported Post type names.
		 */
		$supported = apply_filters( 'llm_markdown_output_supported_post_types', $supported );

		return in_array( $post->post_type, $supported, true );
	}

	/**
	 * Build canonical Markdown URL for a post.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function get_markdown_url( WP_Post $post ): string {
		return add_query_arg( 'output_format', 'md', get_permalink( $post ) );
	}

	/**
	 * Abort with 404 when Markdown was explicitly requested but unavailable.
	 */
	private function abort_markdown_request(): void {
		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();

		$template = get_404_template();

		if ( $template ) {
			include $template;
		}

		exit;
	}
}
