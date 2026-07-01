<?php
/**
 * Converts HTML content to Markdown.
 *
 * @package LLM_Markdown_Output
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lightweight HTML-to-Markdown converter using DOMDocument.
 */
class LLM_Markdown_Output_HTML_To_Markdown {

	/**
	 * Tags stripped entirely (including children).
	 *
	 * @var string[]
	 */
	private const STRIP_TAGS = array(
		'script',
		'style',
		'noscript',
		'iframe',
		'object',
		'embed',
		'form',
		'input',
		'button',
		'select',
		'textarea',
		'nav',
		'header',
		'footer',
		'aside',
		'menu',
		'svg',
		'canvas',
		'audio',
		'video',
	);

	/**
	 * Convert HTML string to Markdown.
	 *
	 * @param string $html HTML content.
	 */
	public function convert( string $html ): string {
		$html = trim( $html );

		if ( '' === $html ) {
			return '';
		}

		$document = $this->load_html( $html );

		if ( null === $document ) {
			return $this->fallback_plain_text( $html );
		}

		$root = $this->get_root_element( $document );

		if ( ! $root ) {
			return $this->fallback_plain_text( $html );
		}

		$markdown = $this->convert_node( $root );
		$markdown = $this->decode_entities( $markdown );
		$markdown = $this->finalize_markdown( $markdown );

		return trim( $markdown );
	}

	/**
	 * Load HTML into a DOMDocument with UTF-8 support.
	 *
	 * @param string $html HTML content.
	 */
	private function load_html( string $html ): ?DOMDocument {
		$previous = libxml_use_internal_errors( true );

		$document = new DOMDocument( '1.0', 'UTF-8' );
		$wrapped    = '<?xml encoding="UTF-8"><div id="llm-md-root">' . $html . '</div>';
		$loaded     = $document->loadHTML(
			$wrapped,
			LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING
		);

		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		return $loaded ? $document : null;
	}

	/**
	 * Get the root element containing content nodes.
	 *
	 * @param DOMDocument $document Loaded document.
	 */
	private function get_root_element( DOMDocument $document ): ?DOMElement {
		$root = $document->getElementById( 'llm-md-root' );

		if ( $root instanceof DOMElement ) {
			return $root;
		}

		$body = $document->getElementsByTagName( 'body' )->item( 0 );

		return $body instanceof DOMElement ? $body : null;
	}

	/**
	 * Convert a DOM node to Markdown.
	 *
	 * @param DOMNode $node DOM node.
	 */
	private function convert_node( DOMNode $node ): string {
		if ( XML_TEXT_NODE === $node->nodeType ) {
			return $this->normalize_inline_text( $node->textContent );
		}

		if ( XML_COMMENT_NODE === $node->nodeType ) {
			return '';
		}

		if ( ! $node instanceof DOMElement ) {
			return $this->convert_children( $node );
		}

		$tag = strtolower( $node->tagName );

		if ( in_array( $tag, self::STRIP_TAGS, true ) ) {
			return '';
		}

		switch ( $tag ) {
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				return $this->convert_heading( $node, (int) substr( $tag, 1 ) );

			case 'p':
				return $this->convert_block( $node );

			case 'br':
				return "\n";

			case 'hr':
				return "\n\n---\n\n";

			case 'a':
				return $this->convert_link( $node );

			case 'strong':
			case 'b':
				return $this->wrap_inline( $node, '**', '**' );

			case 'em':
			case 'i':
				return $this->wrap_inline( $node, '*', '*' );

			case 'code':
				if ( $this->is_inside_pre( $node ) ) {
					return $this->convert_children( $node );
				}
				return '`' . trim( $node->textContent ) . '`';

			case 'pre':
				return $this->convert_pre( $node );

			case 'blockquote':
				return $this->convert_blockquote( $node );

			case 'ul':
				return $this->convert_list( $node, false );

			case 'ol':
				return $this->convert_list( $node, true );

			case 'li':
				return $this->convert_children( $node );

			case 'table':
				return $this->convert_table( $node );

			case 'img':
				return $this->convert_image( $node );

			case 'div':
			case 'section':
			case 'article':
			case 'main':
			case 'figure':
			case 'figcaption':
			case 'span':
				return $this->convert_block_children( $node );

			case 'dl':
			case 'dt':
			case 'dd':
				return $this->convert_block_children( $node );

			default:
				return $this->convert_children( $node );
		}
	}

	/**
	 * Convert child nodes.
	 *
	 * @param DOMNode $node Parent node.
	 */
	private function convert_children( DOMNode $node ): string {
		$output = '';

		foreach ( $node->childNodes as $child ) {
			$output .= $this->convert_node( $child );
		}

		return $output;
	}

	/**
	 * Convert block-level children with spacing.
	 *
	 * @param DOMElement $node Parent element.
	 */
	private function convert_block_children( DOMElement $node ): string {
		$parts = array();

		foreach ( $node->childNodes as $child ) {
			$part = trim( $this->convert_node( $child ) );
			if ( '' !== $part ) {
				$parts[] = $part;
			}
		}

		if ( empty( $parts ) ) {
			return '';
		}

		return implode( "\n\n", $parts ) . "\n\n";
	}

	/**
	 * Convert a paragraph-like block.
	 *
	 * @param DOMElement $node Block element.
	 */
	private function convert_block( DOMElement $node ): string {
		$content = trim( $this->convert_children( $node ) );

		if ( '' === $content ) {
			return '';
		}

		return $content . "\n\n";
	}

	/**
	 * Convert a heading element.
	 *
	 * @param DOMElement $node Heading element.
	 * @param int        $level Heading level 1-6.
	 */
	private function convert_heading( DOMElement $node, int $level ): string {
		$content = trim( $this->convert_children( $node ) );

		if ( '' === $content ) {
			return '';
		}

		$level = max( 1, min( 6, $level ) );

		return str_repeat( '#', $level ) . ' ' . $content . "\n\n";
	}

	/**
	 * Convert an anchor element.
	 *
	 * @param DOMElement $node Anchor element.
	 */
	private function convert_link( DOMElement $node ): string {
		$href = trim( (string) $node->getAttribute( 'href' ) );
		$text = trim( $this->convert_children( $node ) );

		if ( '' === $text ) {
			$text = $href;
		}

		if ( '' === $href ) {
			return $text;
		}

		$href = $this->decode_entities( $href );
		$text = $this->escape_markdown_link_text( $text );

		return '[' . $text . '](' . $href . ')';
	}

	/**
	 * Wrap inline content with markers.
	 *
	 * @param DOMElement $node Parent element.
	 * @param string     $before Opening marker.
	 * @param string     $after Closing marker.
	 */
	private function wrap_inline( DOMElement $node, string $before, string $after ): string {
		$content = trim( $this->convert_children( $node ) );

		if ( '' === $content ) {
			return '';
		}

		return $before . $content . $after;
	}

	/**
	 * Convert a pre/code block.
	 *
	 * @param DOMElement $node Pre element.
	 */
	private function convert_pre( DOMElement $node ): string {
		$code_node = null;

		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof DOMElement && 'code' === strtolower( $child->tagName ) ) {
				$code_node = $child;
				break;
			}
		}

		$content = $code_node instanceof DOMElement ? $code_node->textContent : $node->textContent;
		$content = rtrim( str_replace( array( "\r\n", "\r" ), "\n", $content ), "\n" );

		return "\n\n```\n" . $content . "\n```\n\n";
	}

	/**
	 * Convert a blockquote.
	 *
	 * @param DOMElement $node Blockquote element.
	 */
	private function convert_blockquote( DOMElement $node ): string {
		$content = trim( $this->convert_children( $node ) );

		if ( '' === $content ) {
			return '';
		}

		$lines = preg_split( "/\r\n|\r|\n/", $content );
		$lines = array_map(
			static function ( string $line ): string {
				return '> ' . $line;
			},
			array_filter( $lines, static fn( string $line ): bool => '' !== trim( $line ) )
		);

		return implode( "\n", $lines ) . "\n\n";
	}

	/**
	 * Convert ordered or unordered lists.
	 *
	 * @param DOMElement $node List element.
	 * @param bool       $ordered Whether the list is ordered.
	 */
	private function convert_list( DOMElement $node, bool $ordered ): string {
		$items  = array();
		$index  = 1;

		foreach ( $node->childNodes as $child ) {
			if ( ! $child instanceof DOMElement || 'li' !== strtolower( $child->tagName ) ) {
				continue;
			}

			$item_content = trim( $this->convert_list_item( $child ) );

			if ( '' === $item_content ) {
				continue;
			}

			$prefix = $ordered ? ( $index . '. ' ) : '- ';
			$items[] = $prefix . $item_content;
			++$index;
		}

		if ( empty( $items ) ) {
			return '';
		}

		return implode( "\n", $items ) . "\n\n";
	}

	/**
	 * Convert list item content, preserving nested lists.
	 *
	 * @param DOMElement $node List item element.
	 */
	private function convert_list_item( DOMElement $node ): string {
		$parts = array();

		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof DOMElement ) {
				$tag = strtolower( $child->tagName );
				if ( in_array( $tag, array( 'ul', 'ol' ), true ) ) {
					$nested = trim( $this->convert_list( $child, 'ol' === $tag ) );
					if ( '' !== $nested ) {
						$parts[] = "\n" . $this->indent_nested_list( $nested );
					}
					continue;
				}
			}

			$part = trim( $this->convert_node( $child ) );
			if ( '' !== $part ) {
				$parts[] = $part;
			}
		}

		return trim( implode( ' ', $parts ) );
	}

	/**
	 * Indent nested list lines.
	 *
	 * @param string $markdown Nested list Markdown.
	 */
	private function indent_nested_list( string $markdown ): string {
		$lines = preg_split( "/\r\n|\r|\n/", trim( $markdown ) );

		return implode(
			"\n",
			array_map(
				static function ( string $line ): string {
					return '  ' . $line;
				},
				$lines
			)
		);
	}

	/**
	 * Convert an HTML table to Markdown.
	 *
	 * @param DOMElement $node Table element.
	 */
	private function convert_table( DOMElement $node ): string {
		$rows = array();

		/** @var DOMElement $section */
		foreach ( $node->getElementsByTagName( 'tr' ) as $section ) {
			$cells = array();

			foreach ( $section->childNodes as $cell ) {
				if ( ! $cell instanceof DOMElement ) {
					continue;
				}

				$tag = strtolower( $cell->tagName );
				if ( ! in_array( $tag, array( 'th', 'td' ), true ) ) {
					continue;
				}

				$cells[] = trim( preg_replace( '/\s+/u', ' ', $this->convert_children( $cell ) ) );
			}

			if ( ! empty( $cells ) ) {
				$rows[] = $cells;
			}
		}

		if ( empty( $rows ) ) {
			return '';
		}

		$column_count = max( array_map( 'count', $rows ) );
		$markdown     = array();

		foreach ( $rows as $row_index => $row ) {
			$row = array_pad( $row, $column_count, '' );
			$markdown[] = '| ' . implode( ' | ', array_map( array( $this, 'escape_table_cell' ), $row ) ) . ' |';

			if ( 0 === $row_index ) {
				$markdown[] = '| ' . implode( ' | ', array_fill( 0, $column_count, '---' ) ) . ' |';
			}
		}

		return implode( "\n", $markdown ) . "\n\n";
	}

	/**
	 * Escape pipe characters in table cells.
	 *
	 * @param string $cell Cell content.
	 */
	private function escape_table_cell( string $cell ): string {
		return str_replace( '|', '\\|', $cell );
	}

	/**
	 * Convert an image element.
	 *
	 * @param DOMElement $node Image element.
	 */
	private function convert_image( DOMElement $node ): string {
		$src = trim( (string) $node->getAttribute( 'src' ) );
		$alt = trim( (string) $node->getAttribute( 'alt' ) );

		if ( '' === $src ) {
			return '';
		}

		$src = $this->decode_entities( $src );
		$alt = $this->escape_markdown_link_text( $this->decode_entities( $alt ) );

		return '![' . $alt . '](' . $src . ')';
	}

	/**
	 * Whether a node is inside a pre element.
	 *
	 * @param DOMNode $node DOM node.
	 */
	private function is_inside_pre( DOMNode $node ): bool {
		$parent = $node->parentNode;

		while ( $parent instanceof DOMElement ) {
			if ( 'pre' === strtolower( $parent->tagName ) ) {
				return true;
			}
			$parent = $parent->parentNode;
		}

		return false;
	}

	/**
	 * Normalize inline text nodes.
	 *
	 * @param string $text Text content.
	 */
	private function normalize_inline_text( string $text ): string {
		$text = $this->decode_entities( $text );
		$text = preg_replace( '/[ \t]+/u', ' ', $text );

		return $text ?? '';
	}

	/**
	 * Decode HTML entities.
	 *
	 * @param string $text Input text.
	 */
	private function decode_entities( string $text ): string {
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Escape characters that break Markdown link text.
	 *
	 * @param string $text Link text.
	 */
	private function escape_markdown_link_text( string $text ): string {
		return str_replace( array( '[', ']' ), array( '\\[', '\\]' ), $text );
	}

	/**
	 * Normalize line endings and collapse excessive blank lines.
	 *
	 * @param string $markdown Markdown text.
	 */
	private function finalize_markdown( string $markdown ): string {
		$markdown = str_replace( array( "\r\n", "\r" ), "\n", $markdown );
		$lines    = explode( "\n", $markdown );
		$lines    = array_map( static fn( string $line ): string => rtrim( $line ), $lines );
		$markdown = implode( "\n", $lines );
		$markdown = preg_replace( "/\n{3,}/", "\n\n", $markdown );

		return trim( (string) $markdown );
	}

	/**
	 * Fallback when DOM parsing fails.
	 *
	 * @param string $html Raw HTML.
	 */
	private function fallback_plain_text( string $html ): string {
		$text = wp_strip_all_tags( $html );
		$text = $this->decode_entities( $text );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( (string) $text );
	}
}
