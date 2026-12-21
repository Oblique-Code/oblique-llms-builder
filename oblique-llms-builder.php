<?php
/**
 * Plugin Name:       Oblique LLMs.txt Builder
 * Plugin URI:        https://github.com/Oblique-Code/oblique-llms-builder
 * Description:       Create and manage your llms.txt visually: drag-and-drop sections, auto-generate from your content, import your sitemap, and serve /llms.txt to AI assistants and AI search engines.
 * Version:           1.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Oblique Code
 * Author URI:        https://obliquecode.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       oblique-llms-builder
 * Domain Path:       /languages
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

define( 'OBLIQUE_LLMS_VERSION', '1.0.1' );
define( 'OBLIQUE_LLMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'OBLIQUE_LLMS_URL', plugin_dir_url( __FILE__ ) );
define( 'OBLIQUE_LLMS_BASENAME', plugin_basename( __FILE__ ) );

require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-endpoint.php';
require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-generator.php';
require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-importer.php';
require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-autogen.php';
require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-admin.php';
require_once OBLIQUE_LLMS_PATH . 'includes/class-oblique-llms-sanitizer.php';

register_activation_hook( __FILE__, array( 'Oblique_Llms_Endpoint', 'oblique_flush_rewrite' ) );
register_deactivation_hook( __FILE__, array( 'Oblique_Llms_Endpoint', 'oblique_deactivate' ) );

/**
 * Add settings link to plugin row.
 */
add_filter( 'plugin_action_links_' . OBLIQUE_LLMS_BASENAME, 'oblique_llms_action_links' );

/**
 * Insert Builder link into plugin action links.
 *
 * @param array $oblique_links Existing links.
 * @return array Modified links.
 */
function oblique_llms_action_links( $oblique_links ) {
	$oblique_builder_link = '<a href="' . esc_url( admin_url( 'admin.php?page=oblique-llms-builder' ) ) . '">'
		. esc_html__( 'Open builder', 'oblique-llms-builder' ) . '</a>';
	array_unshift( $oblique_links, $oblique_builder_link );
	return $oblique_links;
}
