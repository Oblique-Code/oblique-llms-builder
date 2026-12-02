<?php
/**
 * Importer Class
 *
 * Parses sitemap XML and extracts URLs for import.
 * Includes response validation and security hardening.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Importer
 */
class Oblique_Llms_Importer {

	/**
	 * Maximum allowed response body size (2 MB).
	 *
	 * @var int
	 */
	const OBLIQUE_MAX_BODY_SIZE = 2097152;

	/**
	 * Import URLs from a sitemap.
	 *
	 * @param string $oblique_sitemap_url Sitemap URL. Defaults to /sitemap.xml.
	 * @return array Array of URL items or error.
	 */
	public function oblique_from_sitemap( $oblique_sitemap_url = '' ) {

		if ( empty( $oblique_sitemap_url ) ) {
			$oblique_sitemap_url = home_url( '/sitemap.xml' );
		}

		// wp_safe_remote_get() rejects private/reserved hosts (SSRF) and unsafe ports.
		$oblique_response = wp_safe_remote_get(
			$oblique_sitemap_url,
			array(
				'timeout'             => 15,
				'redirection'         => 2,
				'limit_response_size' => self::OBLIQUE_MAX_BODY_SIZE + 1,
			)
		);

		if ( is_wp_error( $oblique_response ) ) {
			return array( 'error' => $oblique_response->get_error_message() );
		}

		// Validate HTTP status code.
		$oblique_status = wp_remote_retrieve_response_code( $oblique_response );
		if ( 200 !== $oblique_status ) {
			return array(
				'error' => sprintf(
					/* translators: %d = HTTP status code. */
					__( 'Sitemap returned HTTP %d. Expected 200 OK.', 'oblique-llms-builder' ),
					$oblique_status
				),
			);
		}

		// Validate content type — must be XML.
		$oblique_content_type = wp_remote_retrieve_header( $oblique_response, 'content-type' );
		if ( ! empty( $oblique_content_type ) && false === strpos( $oblique_content_type, 'xml' ) && false === strpos( $oblique_content_type, 'text/plain' ) ) {
			return array( 'error' => __( 'Response is not valid XML. Check the sitemap URL.', 'oblique-llms-builder' ) );
		}

		$oblique_body = wp_remote_retrieve_body( $oblique_response );

		// Validate body is not empty.
		if ( empty( $oblique_body ) ) {
			return array( 'error' => __( 'Sitemap returned an empty response.', 'oblique-llms-builder' ) );
		}

		// Enforce body size limit (prevent memory exhaustion).
		if ( strlen( $oblique_body ) > self::OBLIQUE_MAX_BODY_SIZE ) {
			return array( 'error' => __( 'Sitemap is too large (max 2 MB). Use a sub-sitemap URL instead.', 'oblique-llms-builder' ) );
		}

		$oblique_xml = $this->oblique_parse_xml( $oblique_body );

		if ( ! $oblique_xml ) {
			return array( 'error' => __( 'Could not parse sitemap XML. Verify the URL returns valid XML.', 'oblique-llms-builder' ) );
		}

		$oblique_urls      = array();
		$oblique_site_host = wp_parse_url( home_url(), PHP_URL_HOST );

		// Standard sitemap.
		foreach ( $oblique_xml->url as $oblique_entry ) {
			$oblique_loc = (string) $oblique_entry->loc;

			// Only accept URLs from the same domain.
			if ( ! $this->oblique_is_same_domain( $oblique_loc, $oblique_site_host ) ) {
				continue;
			}

			$oblique_urls[] = array(
				'id'      => 'item_' . wp_rand(),
				'url'     => esc_url_raw( $oblique_loc ),
				'label'   => $this->oblique_url_to_label( $oblique_loc ),
				'summary' => '',
			);
		}

		// Sitemap index — grab first child sitemap (only from same domain).
		if ( empty( $oblique_urls ) && isset( $oblique_xml->sitemap ) ) {
			$oblique_child_url = (string) $oblique_xml->sitemap[0]->loc;

			// Validate child sitemap is on the same domain.
			if ( $this->oblique_is_same_domain( $oblique_child_url, $oblique_site_host ) ) {
				$oblique_child_response = wp_safe_remote_get(
					$oblique_child_url,
					array(
						'timeout'             => 15,
						'redirection'         => 2,
						'limit_response_size' => self::OBLIQUE_MAX_BODY_SIZE + 1,
					)
				);

				if ( ! is_wp_error( $oblique_child_response ) && 200 === wp_remote_retrieve_response_code( $oblique_child_response ) ) {
					$oblique_child_body = wp_remote_retrieve_body( $oblique_child_response );

					if ( strlen( $oblique_child_body ) <= self::OBLIQUE_MAX_BODY_SIZE ) {
						$oblique_child_xml = $this->oblique_parse_xml( $oblique_child_body );

						if ( $oblique_child_xml ) {
							foreach ( $oblique_child_xml->url as $oblique_entry ) {
								$oblique_loc = (string) $oblique_entry->loc;

								if ( ! $this->oblique_is_same_domain( $oblique_loc, $oblique_site_host ) ) {
									continue;
								}

								$oblique_urls[] = array(
									'id'      => 'item_' . wp_rand(),
									'url'     => esc_url_raw( $oblique_loc ),
									'label'   => $this->oblique_url_to_label( $oblique_loc ),
									'summary' => '',
								);
							}
						}
					}
				}
			}
		}

		if ( empty( $oblique_urls ) ) {
			return array( 'error' => __( 'No valid URLs found in the sitemap.', 'oblique-llms-builder' ) );
		}

		return array_slice( $oblique_urls, 0, 50 );
	}

	/**
	 * Parse sitemap XML safely.
	 *
	 * External entities are never substituted (no LIBXML_NOENT) and network
	 * access is disabled (LIBXML_NONET), which prevents XXE on every supported
	 * PHP/libxml version without the deprecated libxml_disable_entity_loader().
	 * DOCTYPEs are rejected outright: sitemaps never need one.
	 *
	 * @param string $oblique_body Raw XML.
	 * @return SimpleXMLElement|false Parsed document, or false on failure.
	 */
	private function oblique_parse_xml( $oblique_body ) {
		if ( false !== stripos( $oblique_body, '<!DOCTYPE' ) ) {
			return false;
		}

		$oblique_use_errors = libxml_use_internal_errors( true );
		$oblique_xml        = simplexml_load_string( $oblique_body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $oblique_use_errors );

		return $oblique_xml;
	}

	/**
	 * Check if a URL belongs to the same domain.
	 *
	 * @param string $oblique_url  URL to check.
	 * @param string $oblique_host Expected host.
	 * @return bool True if domains match.
	 */
	private function oblique_is_same_domain( $oblique_url, $oblique_host ) {
		$oblique_url_host = wp_parse_url( $oblique_url, PHP_URL_HOST );
		return ! empty( $oblique_url_host ) && strtolower( $oblique_url_host ) === strtolower( $oblique_host );
	}

	/**
	 * Convert a URL to a human-readable label.
	 *
	 * @param string $oblique_url The URL to convert.
	 * @return string Formatted label.
	 */
	private function oblique_url_to_label( $oblique_url ) {
		$oblique_path = trim( wp_parse_url( $oblique_url, PHP_URL_PATH ), '/' );

		if ( empty( $oblique_path ) ) {
			return __( 'Home', 'oblique-llms-builder' );
		}

		$oblique_parts = explode( '/', $oblique_path );
		$oblique_slug  = end( $oblique_parts );
		return ucwords( str_replace( array( '-', '_' ), ' ', $oblique_slug ) );
	}
}
