<?php
/**
 * Generator Class
 *
 * Builds llms.txt markdown from saved section data.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Generator
 */
class Oblique_Llms_Generator {

	/**
	 * Build the llms.txt markdown output.
	 *
	 * @return string Generated markdown.
	 */
	public function oblique_build() {

		// Check cache first.
		$oblique_cached = get_option( 'oblique_llms_cache', '' );
		if ( ! empty( $oblique_cached ) ) {
			return $oblique_cached;
		}

		$oblique_title    = get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) );
		$oblique_desc     = get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) );
		$oblique_sections = json_decode( get_option( 'oblique_llms_sections', '[]' ), true );

		if ( ! is_array( $oblique_sections ) ) {
			$oblique_sections = array();
		}

		$oblique_output = '# ' . $oblique_title . "\n";

		if ( ! empty( $oblique_desc ) ) {
			$oblique_output .= '> ' . $oblique_desc . "\n";
		}

		$oblique_output .= "\n";

		// Priority order: high first.
		$oblique_priority_order = array( 'high', 'medium', 'low' );

		usort(
			$oblique_sections,
			function ( $oblique_a, $oblique_b ) use ( $oblique_priority_order ) {
				$oblique_pa = array_search( $oblique_a['priority'], $oblique_priority_order, true );
				$oblique_pb = array_search( $oblique_b['priority'], $oblique_priority_order, true );
				return $oblique_pa - $oblique_pb;
			}
		);

		foreach ( $oblique_sections as $oblique_section ) {
			$oblique_output .= '## ' . esc_html( $oblique_section['title'] ) . "\n";

			if ( ! empty( $oblique_section['items'] ) && is_array( $oblique_section['items'] ) ) {
				foreach ( $oblique_section['items'] as $oblique_item ) {
					$oblique_label   = esc_html( $oblique_item['label'] );
					$oblique_url     = esc_url( $oblique_item['url'] );
					$oblique_summary = esc_html( $oblique_item['summary'] );

					if ( ! empty( $oblique_summary ) ) {
						$oblique_output .= '- [' . $oblique_label . '](' . $oblique_url . '): ' . $oblique_summary . "\n";
					} else {
						$oblique_output .= '- [' . $oblique_label . '](' . $oblique_url . ")\n";
					}
				}
			}

			$oblique_output .= "\n";
		}

		// Cache the output.
		update_option( 'oblique_llms_cache', $oblique_output, false );

		return $oblique_output;
	}

	/**
	 * Clear the cached markdown.
	 *
	 * @return void
	 */
	public function oblique_clear_cache() {
		delete_option( 'oblique_llms_cache' );
	}
}
