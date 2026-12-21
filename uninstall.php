<?php
/**
 * Uninstall script for Oblique LLMs.txt Builder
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

/**
 * Delete this plugin's options for the current site.
 *
 * @return void
 */
function oblique_llms_delete_site_options() {
	foreach ( array( 'oblique_llms_sections', 'oblique_llms_site_title', 'oblique_llms_site_desc', 'oblique_llms_cache', 'oblique_llms_version', 'oblique_llms_full_enabled', 'oblique_llms_full_cache' ) as $oblique_llms_option ) {
		delete_option( $oblique_llms_option );
	}
	delete_transient( 'oblique_llms_cache_fresh' );
	delete_transient( 'oblique_llms_full_cache_fresh' );
}

if ( is_multisite() ) {
	// Every site in the network keeps its own llms.txt settings.
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $oblique_llms_site_id ) {
		switch_to_blog( $oblique_llms_site_id );
		oblique_llms_delete_site_options();
		restore_current_blog();
	}
} else {
	oblique_llms_delete_site_options();
}
