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
	 * Menu icon: the plugin icon's document and spark in one color, so WordPress
	 * can tint it to match the admin color scheme.
	 *
	 * @var string
	 */
	const OBLIQUE_MENU_ICON_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" fill-rule="evenodd" d="M3.6 3.1 10.4 2.4 14 5.4l.95 9.5a1 1 0 0 1-.9 1.1l-8.6.9a1 1 0 0 1-1.1-.9L2.7 4.2a1 1 0 0 1 .9-1.1ZM5.3 6.6l.2 1.7 1.7-.2-.2-1.7Zm2.6-.3.15 1.3 4-.4-.15-1.3Zm-2.2 4 .13 1.3 1.2-.12-.13-1.3Zm2.4-.25.13 1.3 4.2-.43-.13-1.3Zm-2.1 3.3.13 1.3 1.2-.12-.13-1.3Zm2.4-.25.13 1.3 3.2-.33-.13-1.3Z"/><path fill="black" d="M16.2 1.2a.7.7 0 0 1 .7.7v.95l.82-.47a.7.7 0 1 1 .7 1.21l-.82.47.82.47a.7.7 0 1 1-.7 1.21l-.82-.47v.95a.7.7 0 1 1-1.4 0v-.95l-.82.47a.7.7 0 1 1-.7-1.21l.82-.47-.82-.47a.7.7 0 1 1 .7-1.21l.82.47V1.9a.7.7 0 0 1 .7-.7Z"/></svg>';

	/**
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	public static function oblique_init() {
		add_action( 'admin_menu', array( __CLASS__, 'oblique_add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'oblique_enqueue_assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'oblique_body_class' ) );
		add_action( 'wp_ajax_oblique_llms_save_sections', array( __CLASS__, 'oblique_ajax_save' ) );
		add_action( 'wp_ajax_oblique_llms_import_sitemap', array( __CLASS__, 'oblique_ajax_import' ) );
		add_action( 'wp_ajax_oblique_llms_reset_sections', array( __CLASS__, 'oblique_ajax_reset' ) );
		add_action( 'wp_ajax_oblique_llms_autogen_options', array( __CLASS__, 'oblique_ajax_autogen_options' ) );
		add_action( 'wp_ajax_oblique_llms_autogen_posts', array( __CLASS__, 'oblique_ajax_autogen_posts' ) );
		add_action( 'wp_ajax_oblique_llms_autogen_generate', array( __CLASS__, 'oblique_ajax_autogen_generate' ) );
	}

	/**
	 * Register admin menu page.
	 *
	 * @return void
	 */
	public static function oblique_add_menu() {
		add_menu_page(
			__( 'LLMs.txt Builder', 'oblique-llms-builder' ),
			__( 'LLMs.txt', 'oblique-llms-builder' ),
			'manage_options',
			'oblique-llms-builder',
			array( __CLASS__, 'oblique_render_page' ),
			'data:image/svg+xml;base64,' . base64_encode( self::OBLIQUE_MENU_ICON_SVG ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- data URI for the menu icon, as documented for add_menu_page().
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

		$oblique_sections = json_decode( get_option( 'oblique_llms_sections', '[]' ), true );
		if ( ! is_array( $oblique_sections ) ) {
			$oblique_sections = array();
		}

		wp_enqueue_script(
			'oblique-llms-sortable',
			OBLIQUE_LLMS_URL . 'assets/js/sortable.min.js',
			array(),
			'1.15.7',
			true
		);

		wp_enqueue_script(
			'oblique-llms-admin',
			OBLIQUE_LLMS_URL . 'assets/js/oblique-llms-admin.js',
			array( 'oblique-llms-sortable', 'jquery', 'wp-i18n' ),
			OBLIQUE_LLMS_VERSION,
			true
		);

		wp_localize_script(
			'oblique-llms-admin',
			'obliqueLlmsVars',
			array(
				'ajax_url'   => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'oblique_llms_nonce' ),
				'sections'   => $oblique_sections,
				'hidden'     => self::oblique_hidden_urls( $oblique_sections ),
				'site_title' => get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) ),
				'site_desc'  => get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) ),
				'llms_url'   => Oblique_Llms_Endpoint::oblique_url(),
			)
		);

		// Translations for strings in the script (translate.wordpress.org ships them as JSON).
		wp_set_script_translations( 'oblique-llms-admin', 'oblique-llms-builder', OBLIQUE_LLMS_PATH . 'languages' );

		wp_enqueue_style(
			'oblique-llms-admin',
			OBLIQUE_LLMS_URL . 'assets/css/oblique-llms-admin.css',
			array(),
			OBLIQUE_LLMS_VERSION
		);
	}

	/**
	 * Add a body class on the builder screen so its page background can be themed.
	 *
	 * @param string $oblique_classes Space-separated body classes.
	 * @return string
	 */
	public static function oblique_body_class( $oblique_classes ) {
		$oblique_screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $oblique_screen && 'toplevel_page_oblique-llms-builder' === $oblique_screen->id ) {
			$oblique_classes .= ' oblique-llms-screen';
		}
		return $oblique_classes;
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

		// The JSON is decoded, then every field is sanitized individually in
		// Oblique_Llms_Sanitizer (sanitize_text_field() on the raw JSON would strip
		// percent-encoded characters from URLs).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$oblique_raw_json     = isset( $_POST['sections'] ) ? wp_unslash( $_POST['sections'] ) : '[]';
		$oblique_raw_sections = is_string( $oblique_raw_json ) ? json_decode( $oblique_raw_json, true ) : array();

		if ( ! is_array( $oblique_raw_sections ) ) {
			$oblique_raw_sections = array();
		}

		$oblique_clean = Oblique_Llms_Sanitizer::oblique_sections( $oblique_raw_sections );

		update_option( 'oblique_llms_sections', wp_json_encode( $oblique_clean ), false );
		update_option(
			'oblique_llms_site_title',
			sanitize_text_field( isset( $_POST['site_title'] ) ? wp_unslash( $_POST['site_title'] ) : '' )
		);
		update_option( 'oblique_llms_full_enabled', ! empty( $_POST['full_enabled'] ) && '1' === $_POST['full_enabled'] ? '1' : '0', false );
		update_option(
			'oblique_llms_site_desc',
			sanitize_textarea_field( isset( $_POST['site_desc'] ) ? wp_unslash( $_POST['site_desc'] ) : '' )
		);

		// Clear cache so generator rebuilds on next request.
		$oblique_generator = new Oblique_Llms_Generator();
		$oblique_generator->oblique_clear_cache();

		wp_send_json_success( array( 'hidden' => self::oblique_hidden_urls( $oblique_clean ) ) );
	}

	/**
	 * Saved links that are left out of the served file because the page they point
	 * to is not public (private, protected, unpublished, noindex or hidden).
	 *
	 * @param array $oblique_sections Sections as saved.
	 * @return string[] URLs.
	 */
	private static function oblique_hidden_urls( $oblique_sections ) {
		$oblique_hidden = array();
		foreach ( $oblique_sections as $oblique_section ) {
			foreach ( ( isset( $oblique_section['items'] ) && is_array( $oblique_section['items'] ) ) ? $oblique_section['items'] : array() as $oblique_item ) {
				$oblique_url = isset( $oblique_item['url'] ) ? esc_url_raw( $oblique_item['url'] ) : '';
				if ( '' !== $oblique_url && ! in_array( $oblique_url, $oblique_hidden, true ) && Oblique_Llms_Autogen::oblique_is_hidden_url( $oblique_url ) ) {
					$oblique_hidden[] = $oblique_url;
				}
			}
		}
		return $oblique_hidden;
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

		// 3. File extension check — only .xml allowed. Private/reserved hosts are
		// rejected by wp_safe_remote_get() in the importer.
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
		( new Oblique_Llms_Generator() )->oblique_clear_cache();

		wp_send_json_success( __( 'Reset complete.', 'oblique-llms-builder' ) );
	}

	/**
	 * AJAX: Get auto-generate options (post types, taxonomies, authors).
	 *
	 * @return void
	 */
	public static function oblique_ajax_autogen_options() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		$oblique_autogen = new Oblique_Llms_Autogen();

		wp_send_json_success(
			array(
				'post_types' => $oblique_autogen->oblique_get_post_types(),
				'taxonomies' => $oblique_autogen->oblique_get_taxonomies(),
				'authors'    => $oblique_autogen->oblique_get_authors(),
			)
		);
	}

	/**
	 * AJAX: Get posts for a given post type (exclusion picker).
	 *
	 * @return void
	 */
	public static function oblique_ajax_autogen_posts() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		$oblique_post_type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : '';

		if ( empty( $oblique_post_type ) ) {
			wp_send_json_error( __( 'Post type is required.', 'oblique-llms-builder' ) );
		}

		$oblique_autogen = new Oblique_Llms_Autogen();
		$oblique_posts   = $oblique_autogen->oblique_get_posts_for_type( $oblique_post_type );

		wp_send_json_success( $oblique_posts );
	}

	/**
	 * AJAX: Run auto-generation and return sections.
	 *
	 * @return void
	 */
	public static function oblique_ajax_autogen_generate() {
		check_ajax_referer( 'oblique_llms_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'oblique-llms-builder' ) );
		}

		$oblique_config = array(
			'post_types'       => isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] )
				? array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) : array(),
			'taxonomies'       => isset( $_POST['taxonomies'] ) && is_array( $_POST['taxonomies'] )
				? array_map( 'sanitize_key', wp_unslash( $_POST['taxonomies'] ) ) : array(),
			'include_archives' => ! empty( $_POST['include_archives'] ),
			'include_authors'  => ! empty( $_POST['include_authors'] ),
			'excluded_posts'   => isset( $_POST['excluded_posts'] ) && is_array( $_POST['excluded_posts'] )
				? array_map( 'absint', wp_unslash( $_POST['excluded_posts'] ) ) : array(),
		);

		// If they didn't check any post types, but they did exclude some posts, automatically include those post types.
		if ( empty( $oblique_config['post_types'] ) && ! empty( $oblique_config['excluded_posts'] ) ) {
			foreach ( $oblique_config['excluded_posts'] as $oblique_pid ) {
				$oblique_pt = get_post_type( $oblique_pid );
				if ( $oblique_pt && ! in_array( $oblique_pt, $oblique_config['post_types'], true ) ) {
					$oblique_config['post_types'][] = $oblique_pt;
				}
			}
		}

		// Must select at least one content type.
		if ( empty( $oblique_config['post_types'] ) && empty( $oblique_config['taxonomies'] )
			&& ! $oblique_config['include_archives'] && ! $oblique_config['include_authors'] ) {
			wp_send_json_error( __( 'Please select at least one content type.', 'oblique-llms-builder' ) );
		}

		$oblique_autogen  = new Oblique_Llms_Autogen();
		$oblique_sections = $oblique_autogen->oblique_generate( $oblique_config );

		if ( empty( $oblique_sections ) ) {
			wp_send_json_error( __( 'No content found matching your selection.', 'oblique-llms-builder' ) );
		}

		wp_send_json_success( $oblique_sections );
	}
}

add_action( 'init', array( 'Oblique_Llms_Admin', 'oblique_init' ) );
