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
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?oblique_llms=full', 'top' );

		// Refresh rewrite rules once after an update that adds a rule.
		if ( get_option( 'oblique_llms_version' ) !== OBLIQUE_LLMS_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'oblique_llms_version', OBLIQUE_LLMS_VERSION );
		}
		add_filter( 'query_vars', array( __CLASS__, 'oblique_query_vars' ) );
		// Priority 0: answer before redirect_canonical() (priority 10), which would
		// otherwise 301 /llms.txt to /llms.txt/ on trailing-slash permalink structures.
		add_action( 'template_redirect', array( __CLASS__, 'oblique_serve_file' ), 0 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'oblique_no_canonical_redirect' ) );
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
	 * Never canonical-redirect the llms.txt request.
	 *
	 * @param string|false $oblique_redirect_url Redirect target WordPress chose.
	 * @return string|false
	 */
	public static function oblique_no_canonical_redirect( $oblique_redirect_url ) {
		return get_query_var( 'oblique_llms' ) ? false : $oblique_redirect_url;
	}

	/**
	 * Serve llms.txt content.
	 *
	 * @return void
	 */
	public static function oblique_serve_file() {
		$oblique_which = get_query_var( 'oblique_llms' );
		if ( ! $oblique_which ) {
			return;
		}

		// Build as a logged-out visitor: the cached files are public, so nothing a
		// signed-in user (such as an admin) can see may decide what goes in them.
		wp_set_current_user( 0 );

		$oblique_generator = new Oblique_Llms_Generator();
		if ( 'full' === $oblique_which ) {
			if ( ! self::oblique_full_enabled() ) {
				// Switched off: a real 404, not the home page.
				global $wp_query;
				$wp_query->set_404();
				status_header( 404 );
				nocache_headers();
				return;
			}
			$oblique_output = $oblique_generator->oblique_build_full();
		} else {
			$oblique_output = $oblique_generator->oblique_build();
		}

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		// Short, so a page made private drops out of shared caches quickly.
		header( 'Cache-Control: public, max-age=600' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text markdown output.
		echo $oblique_output;
		exit;
	}

	/**
	 * Public URL of the generated file.
	 *
	 * With plain permalinks the rewrite rule is not used, so link to the query
	 * var form, which works on every site.
	 *
	 * @param string $oblique_which 'index' for llms.txt, 'full' for llms-full.txt.
	 * @return string URL.
	 */
	public static function oblique_url( $oblique_which = 'index' ) {
		$oblique_full = 'full' === $oblique_which;
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( $oblique_full ? '/llms-full.txt' : '/llms.txt' );
		}
		return add_query_arg( 'oblique_llms', $oblique_full ? 'full' : '1', home_url( '/' ) );
	}

	/**
	 * Whether /llms-full.txt is switched on.
	 *
	 * @return bool
	 */
	public static function oblique_full_enabled() {
		return '1' === get_option( 'oblique_llms_full_enabled', '0' );
	}

	/**
	 * Whether a physical llms.txt file in the site root would be served instead.
	 *
	 * @return bool
	 */
	public static function oblique_has_static_file() {
		return file_exists( trailingslashit( ABSPATH ) . 'llms.txt' );
	}

	/**
	 * Activation: register the /llms.txt rule, then flush.
	 *
	 * @return void
	 */
	public static function oblique_flush_rewrite() {
		self::oblique_init();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: remove the rule added on `init` this request, then flush,
	 * so /llms.txt stops resolving once the plugin is off.
	 *
	 * @return void
	 */
	public static function oblique_deactivate() {
		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite ) {
			unset( $wp_rewrite->extra_rules_top['^llms\.txt$'], $wp_rewrite->extra_rules_top['^llms-full\.txt$'] );
		}
		flush_rewrite_rules();
	}
}

add_action( 'init', array( 'Oblique_Llms_Endpoint', 'oblique_init' ) );
