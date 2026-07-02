<?php
/**
 * Uninstall cleanup.
 *
 * @package LLM_Markdown_Output
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'llm_markdown_output_settings' );
