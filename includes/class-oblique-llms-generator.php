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
	 * A cached file is served only while its marker exists. Markers expire after an
	 * hour, because membership plugins can change who may read a page without
	 * touching the page itself. Files cached by an older version have no marker, so
	 * an update rebuilds them.
	 *
	 * @param string $oblique_option Cache option name.
	 * @return string Cached file, or '' when it must be rebuilt.
	 */
	private static function oblique_cached( $oblique_option ) {
		return get_transient( $oblique_option . '_fresh' ) ? (string) get_option( $oblique_option, '' ) : '';
	}

	/**
	 * Cache a built file.
	 *
	 * @param string $oblique_option Cache option name.
	 * @param string $oblique_output Built file.
	 * @return void
	 */
	private static function oblique_store( $oblique_option, $oblique_output ) {
		update_option( $oblique_option, $oblique_output, false );
		set_transient( $oblique_option . '_fresh', 1, HOUR_IN_SECONDS );
	}

	/**
	 * Build the llms.txt markdown output.
	 *
	 * @return string Generated markdown.
	 */
	public function oblique_build() {

		// Check cache first.
		$oblique_cached = self::oblique_cached( 'oblique_llms_cache' );
		if ( ! empty( $oblique_cached ) ) {
			return $oblique_cached;
		}

		$oblique_title    = get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) );
		$oblique_desc     = get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) );
		$oblique_sections = json_decode( get_option( 'oblique_llms_sections', '[]' ), true );

		if ( ! is_array( $oblique_sections ) ) {
			$oblique_sections = array();
		}

		$oblique_output = '# ' . self::oblique_line( $oblique_title ) . "\n";

		// Every line of a multi-line description stays inside the blockquote.
		$oblique_desc = trim( (string) $oblique_desc );
		if ( '' !== $oblique_desc ) {
			foreach ( preg_split( '/\R/', $oblique_desc ) as $oblique_desc_line ) {
				$oblique_output .= rtrim( '> ' . trim( $oblique_desc_line ) ) . "\n";
			}
		}

		$oblique_output .= "\n";

		// Priority order: high first.
		$oblique_priority_order = array( 'high', 'medium', 'low' );

		usort(
			$oblique_sections,
			function ( $oblique_a, $oblique_b ) use ( $oblique_priority_order ) {
				$oblique_pa = array_search( isset( $oblique_a['priority'] ) ? $oblique_a['priority'] : 'medium', $oblique_priority_order, true );
				$oblique_pb = array_search( isset( $oblique_b['priority'] ) ? $oblique_b['priority'] : 'medium', $oblique_priority_order, true );
				return ( false === $oblique_pa ? 1 : $oblique_pa ) - ( false === $oblique_pb ? 1 : $oblique_pb );
			}
		);

		foreach ( $oblique_sections as $oblique_section ) {
			$oblique_section_title = self::oblique_line( isset( $oblique_section['title'] ) ? $oblique_section['title'] : '' );
			if ( '' === $oblique_section_title ) {
				continue;
			}
			$oblique_output .= '## ' . $oblique_section_title . "\n";

			if ( ! empty( $oblique_section['items'] ) && is_array( $oblique_section['items'] ) ) {
				foreach ( $oblique_section['items'] as $oblique_item ) {
					// llms.txt is served as text/plain Markdown, so values are written
					// as text (sanitized on save), never HTML-escaped: "&" must stay "&".
					$oblique_url = esc_url_raw( isset( $oblique_item['url'] ) ? $oblique_item['url'] : '' );
					// Pages that are private, protected, unpublished or noindex now are
					// left out, whatever their status was when the link was saved.
					$oblique_post = '' !== $oblique_url ? Oblique_Llms_Autogen::oblique_url_post( $oblique_url ) : null;
					if ( '' === $oblique_url || ( $oblique_post && Oblique_Llms_Autogen::oblique_is_excluded_post( $oblique_post ) ) ) {
						continue;
					}
					$oblique_label   = self::oblique_link_text( isset( $oblique_item['label'] ) && '' !== $oblique_item['label'] ? $oblique_item['label'] : $oblique_url );
					$oblique_url     = str_replace( array( ' ', '(', ')' ), array( '%20', '%28', '%29' ), $oblique_url );
					$oblique_summary = self::oblique_summary( $oblique_item, $oblique_post );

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
		self::oblique_store( 'oblique_llms_cache', $oblique_output );

		return $oblique_output;
	}

	/**
	 * Maximum characters of body text per page in llms-full.txt.
	 *
	 * @var int
	 */
	const OBLIQUE_FULL_MAX_CHARS = 20000;

	/**
	 * Build llms-full.txt: the same structure as llms.txt, with the full text
	 * of every linked page on this site underneath its link.
	 *
	 * @return string Generated markdown.
	 */
	public function oblique_build_full() {
		$oblique_cached = self::oblique_cached( 'oblique_llms_full_cache' );
		if ( ! empty( $oblique_cached ) ) {
			return $oblique_cached;
		}

		$oblique_title    = get_option( 'oblique_llms_site_title', get_bloginfo( 'name' ) );
		$oblique_desc     = trim( (string) get_option( 'oblique_llms_site_desc', get_bloginfo( 'description' ) ) );
		$oblique_sections = $this->oblique_sorted_sections();

		$oblique_output = '# ' . self::oblique_line( $oblique_title ) . "\n";
		if ( '' !== $oblique_desc ) {
			foreach ( preg_split( '/\R/', $oblique_desc ) as $oblique_desc_line ) {
				$oblique_output .= rtrim( '> ' . trim( $oblique_desc_line ) ) . "\n";
			}
		}
		$oblique_output .= "\n";

		$oblique_seen = array();

		foreach ( $oblique_sections as $oblique_section ) {
			$oblique_section_title = self::oblique_line( isset( $oblique_section['title'] ) ? $oblique_section['title'] : '' );
			if ( '' === $oblique_section_title ) {
				continue;
			}
			$oblique_output .= '## ' . $oblique_section_title . "\n\n";

			$oblique_items = ! empty( $oblique_section['items'] ) && is_array( $oblique_section['items'] ) ? $oblique_section['items'] : array();
			foreach ( $oblique_items as $oblique_item ) {
				$oblique_url = esc_url_raw( isset( $oblique_item['url'] ) ? $oblique_item['url'] : '' );
				if ( '' === $oblique_url ) {
					continue;
				}
				$oblique_label = self::oblique_link_text( isset( $oblique_item['label'] ) && '' !== $oblique_item['label'] ? $oblique_item['label'] : $oblique_url );
				$oblique_link  = '[' . $oblique_label . '](' . str_replace( array( ' ', '(', ')' ), array( '%20', '%28', '%29' ), $oblique_url ) . ')';

				// Only pages and posts on this site have a body we can include.
				$oblique_post = Oblique_Llms_Autogen::oblique_url_post( $oblique_url );
				if ( $oblique_post && Oblique_Llms_Autogen::oblique_is_excluded_post( $oblique_post ) ) {
					// Not public now: neither the link nor its summary is listed.
					continue;
				}
				$oblique_post_id = $oblique_post ? (int) $oblique_post->ID : 0;
				if ( ! $oblique_post_id || isset( $oblique_seen[ $oblique_post_id ] ) ) {
					$oblique_summary = self::oblique_summary( $oblique_item, $oblique_post );
					$oblique_output .= '- ' . $oblique_link . ( '' !== $oblique_summary ? ': ' . $oblique_summary : '' ) . "\n\n";
					continue;
				}
				$oblique_seen[ $oblique_post_id ] = true;

				$oblique_output .= '### ' . $oblique_link . "\n\n";
				// Members-only content: the link and summary, never the body.
				$oblique_body    = Oblique_Llms_Autogen::oblique_is_restricted_post( $oblique_post ) ? '' : self::oblique_post_text( $oblique_post );
				$oblique_output .= ( '' !== $oblique_body ? $oblique_body : self::oblique_summary( $oblique_item, $oblique_post ) ) . "\n\n";
			}
		}

		$oblique_output = rtrim( $oblique_output ) . "\n";
		self::oblique_store( 'oblique_llms_full_cache', $oblique_output );

		return $oblique_output;
	}

	/**
	 * Sections ordered by priority (high, medium, low), as stored.
	 *
	 * @return array
	 */
	private function oblique_sorted_sections() {
		$oblique_sections = json_decode( get_option( 'oblique_llms_sections', '[]' ), true );
		if ( ! is_array( $oblique_sections ) ) {
			return array();
		}
		$oblique_order = array( 'high', 'medium', 'low' );
		usort(
			$oblique_sections,
			function ( $oblique_a, $oblique_b ) use ( $oblique_order ) {
				$oblique_pa = array_search( isset( $oblique_a['priority'] ) ? $oblique_a['priority'] : 'medium', $oblique_order, true );
				$oblique_pb = array_search( isset( $oblique_b['priority'] ) ? $oblique_b['priority'] : 'medium', $oblique_order, true );
				return ( false === $oblique_pa ? 1 : $oblique_pa ) - ( false === $oblique_pb ? 1 : $oblique_pb );
			}
		);
		return $oblique_sections;
	}

	/**
	 * A post's body as readable plain text with paragraph breaks kept.
	 *
	 * Shortcodes are removed rather than run (no side effects while serving a
	 * text file), together with any text they enclose. Only core blocks are kept:
	 * third-party blocks are left out with their contents, because membership
	 * plugins use blocks to hide parts of a public page. HTML is stripped.
	 *
	 * @param WP_Post|null $oblique_post The post.
	 * @return string
	 */
	private static function oblique_post_text( $oblique_post ) {
		if ( ! $oblique_post instanceof WP_Post ) {
			return '';
		}
		$oblique_html = strip_shortcodes( self::oblique_core_markup( $oblique_post->post_content ) );
		$oblique_html = preg_replace( '#<(br|hr)\s*/?>#i', "\n", $oblique_html );
		$oblique_html = preg_replace( '#<li[^>]*>#i', "\n- ", $oblique_html );
		$oblique_html = preg_replace( '#</li>#i', '', $oblique_html );
		$oblique_html = preg_replace( '#</(p|div|h[1-6]|ul|ol|blockquote|pre|table|tr|figure)>#i', "\n\n", $oblique_html );
		$oblique_text = html_entity_decode( wp_strip_all_tags( $oblique_html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$oblique_text = preg_replace( '/[ \t]+/u', ' ', $oblique_text );
		$oblique_text = preg_replace( '/ *\n */u', "\n", $oblique_text );
		$oblique_text = trim( preg_replace( '/\n{3,}/', "\n\n", $oblique_text ) );

		if ( function_exists( 'mb_strlen' ) && mb_strlen( $oblique_text ) > self::OBLIQUE_FULL_MAX_CHARS ) {
			$oblique_text = rtrim( mb_substr( $oblique_text, 0, self::OBLIQUE_FULL_MAX_CHARS ) ) . '…';
		}
		return $oblique_text;
	}

	/**
	 * A link's summary. On a members-only page, a summary copied from the page's
	 * own text is left out: version 1.0.0 saved those, and a page can become
	 * members-only after its summary was generated. Hand-written ones are kept.
	 *
	 * @param array        $oblique_item Saved link.
	 * @param WP_Post|null $oblique_post The post it points to, if any.
	 * @return string One line of text.
	 */
	private static function oblique_summary( $oblique_item, $oblique_post ) {
		$oblique_summary = self::oblique_line( isset( $oblique_item['summary'] ) ? $oblique_item['summary'] : '' );
		if ( '' === $oblique_summary || ! $oblique_post || ! Oblique_Llms_Autogen::oblique_is_restricted_post( $oblique_post ) ) {
			return $oblique_summary;
		}
		$oblique_needle = self::oblique_letters( $oblique_summary );
		$oblique_copied = '' !== $oblique_needle && (
			false !== strpos( self::oblique_letters( self::oblique_post_text( $oblique_post ) ), $oblique_needle )
			|| self::oblique_letters( Oblique_Llms_Autogen::oblique_text_summary( $oblique_post->post_content ) ) === $oblique_needle
		);
		return $oblique_copied ? '' : $oblique_summary;
	}

	/**
	 * Letters and digits only, to compare texts whatever their spacing and punctuation.
	 *
	 * @param string $oblique_text Text.
	 * @return string
	 */
	private static function oblique_letters( $oblique_text ) {
		return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', self::oblique_line( $oblique_text ) );
	}

	/**
	 * Post content with only core blocks kept (and classic, non-block content).
	 *
	 * @param string $oblique_content Post content.
	 * @return string
	 */
	private static function oblique_core_markup( $oblique_content ) {
		if ( ! has_blocks( $oblique_content ) ) {
			return $oblique_content;
		}
		return self::oblique_core_blocks_html( parse_blocks( $oblique_content ) );
	}

	/**
	 * Rebuild block HTML, skipping every block outside the core/ namespace and
	 * passing nested blocks through the same filter.
	 *
	 * @param array $oblique_blocks Parsed blocks.
	 * @return string
	 */
	private static function oblique_core_blocks_html( $oblique_blocks ) {
		$oblique_html = '';
		foreach ( $oblique_blocks as $oblique_block ) {
			$oblique_name = $oblique_block['blockName'];
			if ( null === $oblique_name ) {
				// Classic HTML between blocks.
				$oblique_html .= $oblique_block['innerHTML'];
				continue;
			}
			if ( 0 !== strpos( $oblique_name, 'core/' ) ) {
				continue;
			}
			// Hidden in the editor (WordPress 6.9+): visitors never see it.
			if ( isset( $oblique_block['attrs']['metadata']['blockVisibility'] ) && false === $oblique_block['attrs']['metadata']['blockVisibility'] ) {
				continue;
			}
			$oblique_index = 0;
			foreach ( $oblique_block['innerContent'] as $oblique_chunk ) {
				if ( is_string( $oblique_chunk ) ) {
					$oblique_html .= $oblique_chunk;
				} elseif ( isset( $oblique_block['innerBlocks'][ $oblique_index ] ) ) {
					$oblique_html .= self::oblique_core_blocks_html( array( $oblique_block['innerBlocks'][ $oblique_index ] ) );
					++$oblique_index;
				}
			}
		}
		return $oblique_html;
	}

	/**
	 * Collapse a value onto one plain-text line (Markdown lists and headings are line-based).
	 *
	 * @param string $oblique_text Raw text.
	 * @return string Single-line text.
	 */
	private static function oblique_line( $oblique_text ) {
		$oblique_text = html_entity_decode( wp_strip_all_tags( (string) $oblique_text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $oblique_text ) );
	}

	/**
	 * Text for a Markdown link: one line, with square brackets escaped.
	 *
	 * @param string $oblique_text Raw text.
	 * @return string Link text.
	 */
	private static function oblique_link_text( $oblique_text ) {
		return str_replace( array( '[', ']' ), array( '\\[', '\\]' ), self::oblique_line( $oblique_text ) );
	}

	/**
	 * Clear the cached markdown.
	 *
	 * @return void
	 */
	public function oblique_clear_cache() {
		delete_option( 'oblique_llms_cache' );
		delete_option( 'oblique_llms_full_cache' );
	}

	/**
	 * Clear the cache when a site setting the output depends on changes
	 * (default title/description, site address, permalink structure).
	 *
	 * @return void
	 */
	public static function oblique_clear_cache_on_settings_change() {
		delete_option( 'oblique_llms_cache' );
		delete_option( 'oblique_llms_full_cache' );
	}

	/**
	 * Content changed: both files may list a post that is no longer public (or
	 * llms-full.txt may hold an old body), so both are rebuilt on the next request.
	 *
	 * @return void
	 */
	public static function oblique_clear_full_cache() {
		delete_option( 'oblique_llms_cache' );
		delete_option( 'oblique_llms_full_cache' );
	}

	/**
	 * A post's noindex setting changed in an SEO plugin.
	 *
	 * @param int    $oblique_meta_id  Meta ID (unused).
	 * @param int    $oblique_post_id  Post ID (unused).
	 * @param string $oblique_meta_key Meta key.
	 * @return void
	 */
	public static function oblique_clear_cache_on_meta( $oblique_meta_id, $oblique_post_id, $oblique_meta_key ) {
		if ( in_array( $oblique_meta_key, array( '_yoast_wpseo_meta-robots-noindex', 'rank_math_robots', '_seopress_robots_index', '_genesis_noindex' ), true ) ) {
			self::oblique_clear_full_cache();
		}
	}

	/**
	 * A WooCommerce product's catalog visibility changed.
	 *
	 * @param int    $oblique_object_id Object ID (unused).
	 * @param array  $oblique_terms     Terms (unused).
	 * @param array  $oblique_tt_ids    Term taxonomy IDs (unused).
	 * @param string $oblique_taxonomy  Taxonomy.
	 * @return void
	 */
	public static function oblique_clear_cache_on_terms( $oblique_object_id, $oblique_terms, $oblique_tt_ids, $oblique_taxonomy ) {
		if ( 'product_visibility' === $oblique_taxonomy ) {
			self::oblique_clear_full_cache();
		}
	}
}

add_action( 'before_delete_post', array( 'Oblique_Llms_Autogen', 'oblique_forget_post' ) );

foreach ( array( 'blogname', 'blogdescription', 'home', 'siteurl', 'permalink_structure' ) as $oblique_llms_watched_option ) {
	add_action( 'update_option_' . $oblique_llms_watched_option, array( 'Oblique_Llms_Generator', 'oblique_clear_cache_on_settings_change' ) );
}
unset( $oblique_llms_watched_option );

foreach ( array( 'save_post', 'transition_post_status', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $oblique_llms_content_hook ) {
	add_action( $oblique_llms_content_hook, array( 'Oblique_Llms_Generator', 'oblique_clear_full_cache' ) );
}
unset( $oblique_llms_content_hook );

foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $oblique_llms_meta_hook ) {
	add_action( $oblique_llms_meta_hook, array( 'Oblique_Llms_Generator', 'oblique_clear_cache_on_meta' ), 10, 3 );
}
unset( $oblique_llms_meta_hook );

add_action( 'set_object_terms', array( 'Oblique_Llms_Generator', 'oblique_clear_cache_on_terms' ), 10, 4 );
