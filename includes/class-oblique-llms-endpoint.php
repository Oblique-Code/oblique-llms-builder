<?php
/**
 * Endpoint Class
 *
 * Registers the /llms.txt rewrite rule and serves the generated markdown.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Endpoint
 */
class Oblique_Llms_Endpoint {

	/**
	 * Register rewrite rule and hooks.
	 *
	 * @return void
	 */
	public static function oblique_init() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?oblique_llms=1', 'top' );
		add_filter( 'query_vars', array( __CLASS__, 'oblique_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'oblique_serve_file' ) );
	}

	/**
	 * Register custom query var.
	 *
	 * @param array $oblique_vars Existing query vars.
	 * @return array Modified query vars.
	 */
	public static function oblique_query_vars( $oblique_vars ) {
		$oblique_vars[] = 'oblique_llms';
		return $oblique_vars;
	}

	/**
	 * Serve llms.txt content.
	 *
	 * @return void
	 */
	public static function oblique_serve_file() {
		if ( ! get_query_var( 'oblique_llms' ) ) {
			return;
		}

		$oblique_generator = new Oblique_Llms_Generator();
		$oblique_output    = $oblique_generator->oblique_build();

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text markdown output.
		echo $oblique_output;
		exit;
	}

	/**
	 * Flush rewrite rules on activation/deactivation.
	 *
	 * @return void
	 */
	public static function oblique_flush_rewrite() {
		self::oblique_init();
		flush_rewrite_rules();
	}
}

add_action( 'init', array( 'Oblique_Llms_Endpoint', 'oblique_init' ) );
