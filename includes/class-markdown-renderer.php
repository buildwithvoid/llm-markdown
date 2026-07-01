<?php
/**
 * Builds complete Markdown documents for posts.
 *
 * @package LLM_Markdown_Output
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders a full Markdown document for a singular post.
 */
class LLM_Markdown_Output_Renderer {

	/**
	 * Plugin settings.
	 *
	 * @var LLM_Markdown_Output_Settings
	 */
	private LLM_Markdown_Output_Settings $settings;

	/**
	 * HTML to Markdown converter.
	 *
	 * @var LLM_Markdown_Output_HTML_To_Markdown
	 */
	private LLM_Markdown_Output_HTML_To_Markdown $converter;

	/**
	 * Constructor.
	 *
	 * @param LLM_Markdown_Output_Settings $settings Plugin settings.
	 */
	public function __construct( LLM_Markdown_Output_Settings $settings ) {
		$this->settings  = $settings;
		$this->converter = new LLM_Markdown_Output_HTML_To_Markdown();
	}

	/**
	 * Render Markdown for a post.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render( WP_Post $post ): string {
		$lines   = array();
		$lines[] = '# ' . $this->plain_text( get_the_title( $post ) );
		$lines[] = 'Source: ' . get_permalink( $post );
		$lines[] = 'Published: ' . $this->format_date( $post->post_date_gmt );
		$lines[] = 'Modified: ' . $this->format_date( $post->post_modified_gmt );

		if ( $this->settings->should_include_excerpt() ) {
			$excerpt = $this->get_excerpt_text( $post );
			if ( '' !== $excerpt ) {
				$lines[] = '## Excerpt';
				$lines[] = $excerpt;
			}
		}

		$lines[] = '## Content';
		$lines[] = $this->get_content_markdown( $post );

		if ( $this->settings->should_include_metadata() ) {
			$metadata = $this->build_metadata( $post );

			/**
			 * Filter metadata lines before they are appended.
			 *
			 * @param string[] $metadata Metadata lines (without heading).
			 * @param WP_Post  $post     The post object.
			 */
			$metadata = apply_filters( 'llm_markdown_output_metadata', $metadata, $post );

			if ( ! empty( $metadata ) ) {
				$lines[] = '## Metadata';
				$lines   = array_merge( $lines, $metadata );
			}
		}

		$markdown = implode( "\n", $lines );

		return $this->normalize_whitespace( $markdown );
	}

	/**
	 * Get filtered post content as Markdown.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function get_content_markdown( WP_Post $post ): string {
		$previous_post = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for the_content filters.

		setup_postdata( $post );

		$html = apply_filters( 'the_content', $post->post_content );

		/**
		 * Filter HTML content before Markdown conversion.
		 *
		 * @param string  $html Filtered HTML content.
		 * @param WP_Post $post The post object.
		 */
		$html = apply_filters( 'llm_markdown_output_content_html', $html, $post );

		$markdown = $this->converter->convert( $html );

		wp_reset_postdata();

		if ( $previous_post instanceof WP_Post ) {
			$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		} else {
			unset( $GLOBALS['post'] );
		}

		return $this->normalize_whitespace( $markdown );
	}

	/**
	 * Build metadata bullet lines.
	 *
	 * @param WP_Post $post Post object.
	 * @return string[]
	 */
	private function build_metadata( WP_Post $post ): array {
		$lines = array();

		$type_object = get_post_type_object( $post->post_type );
		$type_label  = $type_object ? $type_object->labels->singular_name : $post->post_type;
		$lines[]     = '- Type: ' . $this->plain_text( $type_label );

		if ( $this->settings->should_include_author() ) {
			$author = get_the_author_meta( 'display_name', (int) $post->post_author );
			if ( '' !== $author ) {
				$lines[] = '- Author: ' . $this->plain_text( $author );
			}
		}

		if ( $this->settings->should_include_taxonomies() ) {
			$categories = $this->get_term_list( $post, 'category' );
			if ( '' !== $categories ) {
				$lines[] = '- Categories: ' . $categories;
			}

			$tags = $this->get_term_list( $post, 'post_tag' );
			if ( '' !== $tags ) {
				$lines[] = '- Tags: ' . $tags;
			}
		}

		return $lines;
	}

	/**
	 * Get comma-separated term names for a taxonomy.
	 *
	 * @param WP_Post $post     Post object.
	 * @param string  $taxonomy Taxonomy slug.
	 */
	private function get_term_list( WP_Post $post, string $taxonomy ): string {
		$terms = get_the_terms( $post, $taxonomy );

		if ( ! is_array( $terms ) || empty( $terms ) ) {
			return '';
		}

		$names = array_map(
			static function ( WP_Term $term ): string {
				return $term->name;
			},
			$terms
		);

		return implode( ', ', array_map( array( $this, 'plain_text' ), $names ) );
	}

	/**
	 * Get excerpt text for a post.
	 *
	 * @param WP_Post $post Post object.
	 */
	private function get_excerpt_text( WP_Post $post ): string {
		$excerpt = trim( (string) $post->post_excerpt );

		if ( '' === $excerpt ) {
			$excerpt = wp_trim_words( wp_strip_all_tags( $post->post_content ), 55, '...' );
		} else {
			$excerpt = wp_strip_all_tags( $excerpt );
		}

		return $this->plain_text( $excerpt );
	}

	/**
	 * Format a GMT datetime as YYYY-MM-DD.
	 *
	 * @param string $datetime_gmt GMT datetime string.
	 */
	private function format_date( string $datetime_gmt ): string {
		if ( '' === $datetime_gmt || '0000-00-00 00:00:00' === $datetime_gmt ) {
			return '';
		}

		$timestamp = strtotime( $datetime_gmt . ' UTC' );

		if ( false === $timestamp ) {
			return '';
		}

		return gmdate( 'Y-m-d', $timestamp );
	}

	/**
	 * Decode entities and normalize text for Markdown output.
	 *
	 * @param string $text Input text.
	 */
	private function plain_text( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = wp_strip_all_tags( $text );
		$text = preg_replace( '/\s+/u', ' ', $text );

		return trim( (string) $text );
	}

	/**
	 * Collapse excessive blank lines and ensure UTF-8.
	 *
	 * @param string $markdown Markdown text.
	 */
	private function normalize_whitespace( string $markdown ): string {
		$markdown = str_replace( array( "\r\n", "\r" ), "\n", $markdown );
		$markdown = preg_replace( "/\n{3,}/", "\n\n", $markdown );
		$markdown = trim( $markdown );

		if ( ! mb_check_encoding( $markdown, 'UTF-8' ) ) {
			$markdown = mb_convert_encoding( $markdown, 'UTF-8', 'UTF-8' );
		}

		return $markdown . "\n";
	}
}
