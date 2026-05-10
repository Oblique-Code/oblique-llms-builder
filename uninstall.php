<?php
/**
 * Uninstall script for Oblique LLMs Builder
 *
 * Runs when the plugin is deleted from WordPress.
 * Removes all stored options.
 *
 * @package Oblique_LLMs_Builder
 */

// Prevent direct access.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'oblique_llms_sections' );
delete_option( 'oblique_llms_site_title' );
delete_option( 'oblique_llms_site_desc' );
delete_option( 'oblique_llms_cache' );
delete_option( 'oblique_llms_version' );
