<?php
/**
 * Admin Class
 *
 * Admin page registration, asset enqueuing, and AJAX handlers.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Admin
 */
class Oblique_Llms_Admin {

	/**
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	public static function oblique_init() {
		add_action( 'admin_menu', array( __CLASS__, 'oblique_add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'oblique_enqueue_assets' ) );
		add_action( 'wp_ajax_oblique_llms_save_sections', array( __CLASS__, 'oblique_ajax_save' ) );
		add_action( 'wp_ajax_oblique_llms_import_sitemap', array( __CLASS__, 'oblique_ajax_import' ) );
		add_action( 'wp_ajax_oblique_llms_reset_sections', array( __CLASS__, 'oblique_ajax_reset' ) );
	}

	/**
	 * Register admin menu page.
	 *
	 * @return void
	 */
	public static function oblique_add_menu() {
		add_menu_page(
			__( 'LLMs Builder', 'oblique-llms-builder' ),
			__( 'LLMs Builder', 'oblique-llms-builder' ),
			'manage_options',
			'oblique-llms-builder',
			array( __CLASS__, 'oblique_render_page' ),
			'dashicons-text-page',
			79
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $oblique_hook Current admin page hook.
	 * @return void
	 */
	public static function oblique_enqueue_assets( $oblique_hook ) {
		if ( 'toplevel_page_oblique-llms-builder' !== $oblique_hook ) {
			return;
		}

		wp_enqueue_script(
			'oblique-llms-sortable',
			OBLIQUE_LLMS_URL . 'assets/sortable.min.js',
			array(),
			'1.15.0',
			true
		);

		wp_enqueue_script(
			'oblique-llms-admin',
			OBLIQUE_LLMS_URL . 'assets/oblique-llms-admin.js',
			array( 'oblique-llms-sortable', 'jquery' ),
			OBLIQUE_LLMS_VERSION,
			true
		);

		wp_localize_script(
			'oblique-llms-admin',
			'obliqueLlmsVars',
			array(
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'oblique_llms_nonce' ),
				'sections'   => json_decode( get_option( 'oblique_llms_sections', '[]' ), true ),
				'site_title' => get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) ),
				'site_desc'  => get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) ),
				'llms_url'   => home_url( '/llms.txt' ),
				'i18n'       => array(
					'confirmReset' => __( 'Reset all sections? This cannot be undone.', 'oblique-llms-builder' ),
					'saved'        => __( 'Saved', 'oblique-llms-builder' ),
					'saving'       => __( 'Saving…', 'oblique-llms-builder' ),
					'importing'    => __( 'Importing…', 'oblique-llms-builder' ),
				),
			)
		);

		wp_enqueue_style(
			'oblique-llms-admin',
			OBLIQUE_LLMS_URL . 'assets/oblique-llms-admin.css',
			array(),
			OBLIQUE_LLMS_VERSION
		);
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public static function oblique_render_page() {
		include OBLIQUE_LLMS_PATH . 'views/admin-page.php';
	}

	/**
	 * AJAX: Save sections.
	 *
	 * @return void
	 */
	public static function oblique_ajax_save() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		$oblique_raw_json = isset( $_POST['sections'] ) ? sanitize_text_field( wp_unslash( $_POST['sections'] ) ) : '[]';
		$oblique_raw_sections = json_decode( $oblique_raw_json, true );

		if ( ! is_array( $oblique_raw_sections ) ) {
			$oblique_raw_sections = array();
		}

		$oblique_clean = Oblique_Llms_Sanitizer::oblique_sections( $oblique_raw_sections );

		update_option( 'oblique_llms_sections', wp_json_encode( $oblique_clean ), false );
		update_option(
			'oblique_llms_site_title',
			sanitize_text_field( isset( $_POST['site_title'] ) ? wp_unslash( $_POST['site_title'] ) : '' )
		);
		update_option(
			'oblique_llms_site_desc',
			sanitize_textarea_field( isset( $_POST['site_desc'] ) ? wp_unslash( $_POST['site_desc'] ) : '' )
		);

		// Clear cache so generator rebuilds on next request.
		$oblique_generator = new Oblique_Llms_Generator();
		$oblique_generator->oblique_clear_cache();

		wp_send_json_success( __( 'Saved.', 'oblique-llms-builder' ) );
	}

	/**
	 * AJAX: Import from sitemap.
	 *
	 * Security: validates scheme, domain match, and blocks SSRF vectors.
	 *
	 * @return void
	 */
	public static function oblique_ajax_import() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		$oblique_sitemap_url = '';
		if ( isset( $_POST['sitemap_url'] ) ) {
			$oblique_sitemap_url = esc_url_raw( wp_unslash( $_POST['sitemap_url'] ) );
		}

		// Validate URL is not empty.
		if ( empty( $oblique_sitemap_url ) ) {
			wp_send_json_error( __( 'Sitemap URL is required.', 'oblique-llms-builder' ) );
		}

		// 1. Scheme check — only http and https allowed.
		$oblique_scheme = wp_parse_url( $oblique_sitemap_url, PHP_URL_SCHEME );
		if ( ! in_array( $oblique_scheme, array( 'http', 'https' ), true ) ) {
			wp_send_json_error( __( 'Invalid URL scheme. Only http and https are allowed.', 'oblique-llms-builder' ) );
		}

		// 2. Domain match — sitemap must be on the same domain as the site.
		$oblique_site_host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$oblique_sitemap_host = wp_parse_url( $oblique_sitemap_url, PHP_URL_HOST );

		if ( empty( $oblique_sitemap_host ) || strtolower( $oblique_sitemap_host ) !== strtolower( $oblique_site_host ) ) {
			wp_send_json_error(
				sprintf(
					/* translators: %s = the site domain. */
					__( 'Sitemap URL must be on your own domain (%s). Cross-domain imports are not allowed.', 'oblique-llms-builder' ),
					esc_html( $oblique_site_host )
				)
			);
		}

		// 3. SSRF protection — block internal/private IP addresses.
		$oblique_resolved_ip = gethostbyname( $oblique_sitemap_host );
		if ( self::oblique_is_private_ip( $oblique_resolved_ip ) ) {
			wp_send_json_error( __( 'URL resolves to an internal IP address. Import blocked for security.', 'oblique-llms-builder' ) );
		}

		// 4. File extension check — only .xml allowed.
		$oblique_path = wp_parse_url( $oblique_sitemap_url, PHP_URL_PATH );
		if ( ! empty( $oblique_path ) && ! preg_match( '/\.xml$/i', $oblique_path ) ) {
			wp_send_json_error( __( 'Invalid sitemap URL. Only .xml files are accepted.', 'oblique-llms-builder' ) );
		}

		// All checks passed — proceed with import.
		$oblique_importer = new Oblique_Llms_Importer();
		$oblique_urls     = $oblique_importer->oblique_from_sitemap( $oblique_sitemap_url );

		if ( isset( $oblique_urls['error'] ) ) {
			wp_send_json_error( $oblique_urls['error'] );
		}

		wp_send_json_success( $oblique_urls );
	}

	/**
	 * Check if an IP address is private/internal (SSRF protection).
	 *
	 * @param string $oblique_ip IP address to check.
	 * @return bool True if the IP is private/reserved.
	 */
	private static function oblique_is_private_ip( $oblique_ip ) {
		// If gethostbyname returns the hostname itself, DNS resolution failed.
		if ( ! filter_var( $oblique_ip, FILTER_VALIDATE_IP ) ) {
			return true;
		}

		$oblique_private_ranges = array(
			FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
		);

		// Returns false if the IP is private or reserved — meaning it IS private.
		if ( ! filter_var( $oblique_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return true;
		}

		return false;
	}

	/**
	 * AJAX: Reset all sections.
	 *
	 * @return void
	 */
	public static function oblique_ajax_reset() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		delete_option( 'oblique_llms_sections' );
		delete_option( 'oblique_llms_cache' );

		wp_send_json_success( __( 'Reset complete.', 'oblique-llms-builder' ) );
	}
}

add_action( 'init', array( 'Oblique_Llms_Admin', 'oblique_init' ) );
