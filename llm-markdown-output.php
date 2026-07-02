<?php
/**
 * Plugin Name:       LLM Markdown Output
 * Plugin URI:        https://github.com/buildwithvoid/llm-markdown
 * Description:       Exposes clean Markdown versions of public singular content for LLMs and agents.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            VOID Technology ApS
 * Author URI:        https://void.dk
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       llm-markdown-output
 * Domain Path:       /languages
 *
 * @package LLM_Markdown_Output
 */

defined( 'ABSPATH' ) || exit;

define( 'LLM_MARKDOWN_OUTPUT_VERSION', '1.0.0' );
define( 'LLM_MARKDOWN_OUTPUT_FILE', __FILE__ );
define( 'LLM_MARKDOWN_OUTPUT_DIR', plugin_dir_path( __FILE__ ) );

require_once LLM_MARKDOWN_OUTPUT_DIR . 'includes/class-html-to-markdown.php';
require_once LLM_MARKDOWN_OUTPUT_DIR . 'includes/class-markdown-renderer.php';
require_once LLM_MARKDOWN_OUTPUT_DIR . 'includes/class-settings.php';
require_once LLM_MARKDOWN_OUTPUT_DIR . 'includes/class-plugin.php';

/**
 * Load plugin text domain for translations.
 */
function llm_markdown_output_load_textdomain(): void {
	load_plugin_textdomain(
		'llm-markdown-output',
		false,
		dirname( plugin_basename( LLM_MARKDOWN_OUTPUT_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'llm_markdown_output_load_textdomain' );

/**
 * Bootstrap the plugin.
 */
function llm_markdown_output_init(): void {
	LLM_Markdown_Output_Plugin::instance();
}
add_action( 'plugins_loaded', 'llm_markdown_output_init' );
