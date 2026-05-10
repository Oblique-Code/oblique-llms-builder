<?php
/**
 * Sanitizer Class
 *
 * Input sanitization helpers for section data.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Sanitizer
 */
class Oblique_Llms_Sanitizer {

	/**
	 * Sanitize an array of sections.
	 *
	 * @param mixed $oblique_raw Raw section data.
	 * @return array Sanitized sections.
	 */
	public static function oblique_sections( $oblique_raw ) {

		if ( ! is_array( $oblique_raw ) ) {
			return array();
		}

		$oblique_clean = array();

		foreach ( $oblique_raw as $oblique_section ) {

			if ( ! is_array( $oblique_section ) ) {
				continue;
			}

			$oblique_items     = array();
			$oblique_raw_items = isset( $oblique_section['items'] ) && is_array( $oblique_section['items'] )
				? $oblique_section['items']
				: array();

			foreach ( $oblique_raw_items as $oblique_item ) {
				if ( ! is_array( $oblique_item ) ) {
					continue;
				}
				$oblique_items[] = array(
					'id'      => sanitize_key( isset( $oblique_item['id'] ) ? $oblique_item['id'] : uniqid( 'item_' ) ),
					'url'     => esc_url_raw( isset( $oblique_item['url'] ) ? $oblique_item['url'] : '' ),
					'label'   => sanitize_text_field( isset( $oblique_item['label'] ) ? $oblique_item['label'] : '' ),
					'summary' => sanitize_textarea_field( isset( $oblique_item['summary'] ) ? $oblique_item['summary'] : '' ),
				);
			}

			$oblique_priority = isset( $oblique_section['priority'] ) ? $oblique_section['priority'] : 'medium';
			if ( ! in_array( $oblique_priority, array( 'high', 'medium', 'low' ), true ) ) {
				$oblique_priority = 'medium';
			}

			$oblique_clean[] = array(
				'id'       => sanitize_key( isset( $oblique_section['id'] ) ? $oblique_section['id'] : uniqid( 'section_' ) ),
				'title'    => sanitize_text_field( isset( $oblique_section['title'] ) ? $oblique_section['title'] : '' ),
				'priority' => $oblique_priority,
				'items'    => $oblique_items,
			);
		}

		return $oblique_clean;
	}
}
