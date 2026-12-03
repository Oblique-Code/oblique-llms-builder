<?php
/**
 * Auto-Generator Class
 *
 * Queries WordPress content (post types, taxonomies, archives, authors)
 * and builds llms.txt sections automatically.
 *
 * @package Oblique_LLMs_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Oblique_Llms_Autogen
 */
class Oblique_Llms_Autogen {

	/**
	 * Maximum posts to return per post type in the exclusion picker.
	 *
	 * @var int
	 */
	const OBLIQUE_POSTS_PER_TYPE = 200;

	/**
	 * Whether a post must stay out of llms.txt and llms-full.txt.
	 *
	 * Excluded: anything not published, password-protected posts, and posts
	 * marked noindex in Yoast SEO, Rank Math, SEOPress, The SEO Framework or
	 * All in One SEO. Content hidden from search engines is not advertised to AI.
	 *
	 * @param WP_Post|int $oblique_post Post object or ID.
	 * @return bool True when the post must be left out.
	 */
	public static function oblique_is_excluded_post( $oblique_post ) {
		$oblique_post = get_post( $oblique_post );
		if ( ! $oblique_post || 'publish' !== $oblique_post->post_status || post_password_required( $oblique_post ) || '' !== $oblique_post->post_password ) {
			return true;
		}

		$oblique_id        = $oblique_post->ID;
		$oblique_rank_math = get_post_meta( $oblique_id, 'rank_math_robots', true );
		$oblique_noindex   = '1' === get_post_meta( $oblique_id, '_yoast_wpseo_meta-robots-noindex', true )
			|| ( is_array( $oblique_rank_math ) && in_array( 'noindex', $oblique_rank_math, true ) )
			|| 'yes' === get_post_meta( $oblique_id, '_seopress_robots_index', true )
			|| '1' === get_post_meta( $oblique_id, '_genesis_noindex', true )
			|| self::oblique_aioseo_noindex( $oblique_post );

		/**
		 * Filters whether a post is left out of llms.txt and llms-full.txt.
		 *
		 * @param bool    $oblique_noindex Whether the post is excluded (noindex).
		 * @param WP_Post $oblique_post    The post.
		 */
		return (bool) apply_filters( 'oblique_llms_exclude_post', $oblique_noindex, $oblique_post );
	}

	/**
	 * All in One SEO (v4+) keeps robots settings in its own table; read them
	 * through its API when it is active.
	 *
	 * @param WP_Post $oblique_post The post.
	 * @return bool
	 */
	private static function oblique_aioseo_noindex( $oblique_post ) {
		if ( ! function_exists( 'aioseo' ) || ! class_exists( '\\AIOSEO\\Plugin\\Common\\Models\\Post' ) ) {
			return false;
		}
		$oblique_meta = \AIOSEO\Plugin\Common\Models\Post::getPost( $oblique_post->ID );
		return is_object( $oblique_meta ) && ! empty( $oblique_meta->robots_noindex ) && empty( $oblique_meta->robots_default );
	}

	/**
	 * Get all public post types with labels.
	 *
	 * `suggested` marks content people visit (types offered in navigation menus and
	 * in search), so builder templates and similar internal types are not selected
	 * by default. Suggested types come first.
	 *
	 * @return array Array of post types [ { slug, label, count, suggested } ].
	 */
	public function oblique_get_post_types() {
		$oblique_types  = get_post_types( array( 'public' => true ), 'objects' );
		$oblique_result = array();

		foreach ( $oblique_types as $oblique_type ) {
			// Skip attachments — they are not useful for llms.txt.
			if ( 'attachment' === $oblique_type->name ) {
				continue;
			}

			$oblique_count = wp_count_posts( $oblique_type->name );

			$oblique_result[] = array(
				'slug'      => $oblique_type->name,
				'label'     => $oblique_type->labels->name,
				'count'     => isset( $oblique_count->publish ) ? (int) $oblique_count->publish : 0,
				'suggested' => (bool) $oblique_type->show_in_nav_menus && ! $oblique_type->exclude_from_search,
			);
		}

		usort(
			$oblique_result,
			static function ( $oblique_a, $oblique_b ) {
				return (int) $oblique_b['suggested'] - (int) $oblique_a['suggested'];
			}
		);

		return $oblique_result;
	}

	/**
	 * Get all public taxonomies with term counts.
	 *
	 * @return array Array of taxonomies [ { slug, label, count } ].
	 */
	public function oblique_get_taxonomies() {
		$oblique_taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
		$oblique_result     = array();

		foreach ( $oblique_taxonomies as $oblique_tax ) {
			// Skip post formats.
			if ( 'post_format' === $oblique_tax->name ) {
				continue;
			}

			$oblique_count = wp_count_terms( array( 'taxonomy' => $oblique_tax->name ) );

			$oblique_result[] = array(
				'slug'  => $oblique_tax->name,
				'label' => $oblique_tax->labels->name,
				'count' => is_numeric( $oblique_count ) ? (int) $oblique_count : 0,
			);
		}

		return $oblique_result;
	}

	/**
	 * Get authors who have published posts.
	 *
	 * @return array Array of authors [ { id, name, count, url } ].
	 */
	public function oblique_get_authors() {
		$oblique_users  = get_users(
			array(
				// Author archive pages list blog posts only, so authors with only
				// pages (or other post types) would link to an empty page.
				'has_published_posts' => array( 'post' ),
				'orderby'             => 'display_name',
				'order'               => 'ASC',
			)
		);
		$oblique_result = array();

		foreach ( $oblique_users as $oblique_user ) {
			$oblique_result[] = array(
				'id'    => $oblique_user->ID,
				'name'  => $oblique_user->display_name,
				'count' => count_user_posts( $oblique_user->ID, 'post', true ),
				'url'   => get_author_posts_url( $oblique_user->ID ),
			);
		}

		return $oblique_result;
	}

	/**
	 * Get published posts for a given post type (for exclusion picker).
	 *
	 * @param string $oblique_post_type Post type slug.
	 * @return array Array of posts [ { id, title, url } ].
	 */
	public function oblique_get_posts_for_type( $oblique_post_type ) {

		$oblique_allowed_types = get_post_types( array( 'public' => true ) );
		if ( ! isset( $oblique_allowed_types[ $oblique_post_type ] ) ) {
			return array();
		}

		$oblique_query = new WP_Query(
			array(
				'post_type'      => $oblique_post_type,
				'post_status'    => 'publish',
				'posts_per_page' => self::OBLIQUE_POSTS_PER_TYPE,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$oblique_result = array();

		foreach ( $oblique_query->posts as $oblique_post ) {
			$oblique_result[] = array(
				'id'    => $oblique_post->ID,
				'title' => $oblique_post->post_title,
				'url'   => get_permalink( $oblique_post->ID ),
			);
		}

		wp_reset_postdata();

		return $oblique_result;
	}

	/**
	 * Generate sections from WordPress content based on config.
	 *
	 * @param array $oblique_config Generation configuration.
	 * @return array Array of sections ready for the builder.
	 */
	public function oblique_generate( $oblique_config ) {

		$oblique_post_types       = isset( $oblique_config['post_types'] ) && is_array( $oblique_config['post_types'] )
			? $oblique_config['post_types'] : array();
		$oblique_taxonomies       = isset( $oblique_config['taxonomies'] ) && is_array( $oblique_config['taxonomies'] )
			? $oblique_config['taxonomies'] : array();
		$oblique_include_archives = ! empty( $oblique_config['include_archives'] );
		$oblique_include_authors  = ! empty( $oblique_config['include_authors'] );
		$oblique_excluded_posts   = isset( $oblique_config['excluded_posts'] ) && is_array( $oblique_config['excluded_posts'] )
			? array_map( 'absint', $oblique_config['excluded_posts'] ) : array();

		$oblique_sections = array();

		// Generate sections for each selected post type.
		foreach ( $oblique_post_types as $oblique_type_slug ) {
			$oblique_section = $this->oblique_build_post_type_section( $oblique_type_slug, $oblique_excluded_posts );
			if ( $oblique_section ) {
				$oblique_sections[] = $oblique_section;
			}
		}

		// Generate taxonomy sections.
		if ( ! empty( $oblique_taxonomies ) ) {
			foreach ( $oblique_taxonomies as $oblique_tax_slug ) {
				$oblique_section = $this->oblique_build_taxonomy_section( $oblique_tax_slug );
				if ( $oblique_section ) {
					$oblique_sections[] = $oblique_section;
				}
			}
		}

		// Generate archives section.
		if ( $oblique_include_archives ) {
			$oblique_section = $this->oblique_build_archives_section();
			if ( $oblique_section ) {
				$oblique_sections[] = $oblique_section;
			}
		}

		// Generate authors section.
		if ( $oblique_include_authors ) {
			$oblique_section = $this->oblique_build_authors_section();
			if ( $oblique_section ) {
				$oblique_sections[] = $oblique_section;
			}
		}

		return $oblique_sections;
	}

	/**
	 * Build a section for a post type.
	 *
	 * @param string $oblique_type_slug Post type slug.
	 * @param array  $oblique_excluded  Array of excluded post IDs.
	 * @return array|null Section array or null if empty.
	 */
	private function oblique_build_post_type_section( $oblique_type_slug, $oblique_excluded = array() ) {

		$oblique_type_obj = get_post_type_object( $oblique_type_slug );
		if ( ! $oblique_type_obj || ! $oblique_type_obj->public ) {
			return null;
		}

		$oblique_args = array(
			'post_type'      => $oblique_type_slug,
			'post_status'    => 'publish',
			'posts_per_page' => self::OBLIQUE_POSTS_PER_TYPE,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'has_password'   => false,
			'no_found_rows'  => true,
		);

		$oblique_query = new WP_Query( $oblique_args );
		$oblique_items = array();

		// Normalise excluded IDs to integers for strict comparison.
		$oblique_excluded_ids = array_map( 'absint', $oblique_excluded );

		foreach ( $oblique_query->posts as $oblique_post ) {
			// Skip excluded posts via PHP-side filter (avoids slow post__not_in query).
			if ( ! empty( $oblique_excluded_ids ) && in_array( (int) $oblique_post->ID, $oblique_excluded_ids, true ) ) {
				continue;
			}

			// Password-protected and noindex content never goes into llms.txt.
			if ( self::oblique_is_excluded_post( $oblique_post ) ) {
				continue;
			}

			$oblique_items[] = array(
				'id'      => 'item_' . $oblique_post->ID,
				'url'     => get_permalink( $oblique_post->ID ),
				'label'   => self::oblique_plain( $oblique_post->post_title ),
				'summary' => self::oblique_plain( $this->oblique_get_excerpt( $oblique_post ) ),
			);
		}

		wp_reset_postdata();

		if ( empty( $oblique_items ) ) {
			return null;
		}

		return array(
			'id'       => 'section_' . $oblique_type_slug . '_' . time(),
			'title'    => $oblique_type_obj->labels->name,
			'priority' => 'page' === $oblique_type_slug ? 'high' : 'medium',
			'items'    => $oblique_items,
		);
	}

	/**
	 * Build a section for a taxonomy.
	 *
	 * @param string $oblique_tax_slug Taxonomy slug.
	 * @return array|null Section array or null if empty.
	 */
	private function oblique_build_taxonomy_section( $oblique_tax_slug ) {

		$oblique_tax_obj = get_taxonomy( $oblique_tax_slug );
		if ( ! $oblique_tax_obj || ! $oblique_tax_obj->public ) {
			return null;
		}

		$oblique_terms = get_terms(
			array(
				'taxonomy'   => $oblique_tax_slug,
				'hide_empty' => true,
				'number'     => 100,
			)
		);

		if ( is_wp_error( $oblique_terms ) || empty( $oblique_terms ) ) {
			return null;
		}

		$oblique_items = array();
		foreach ( $oblique_terms as $oblique_term ) {
			$oblique_items[] = array(
				'id'      => 'item_term_' . $oblique_term->term_id,
				'url'     => get_term_link( $oblique_term ),
				'label'   => self::oblique_plain( $oblique_term->name ),
				'summary' => $oblique_term->description ? self::oblique_plain( wp_trim_words( $oblique_term->description, 15, '…' ) ) : '',
			);
		}

		if ( empty( $oblique_items ) ) {
			return null;
		}

		return array(
			'id'       => 'section_tax_' . $oblique_tax_slug . '_' . time(),
			'title'    => $oblique_tax_obj->labels->name,
			'priority' => 'low',
			'items'    => $oblique_items,
		);
	}

	/**
	 * Build a section for date-based archives.
	 *
	 * @return array|null Section array or null if empty.
	 */
	private function oblique_build_archives_section() {

		// Monthly date archives exist for blog posts; other post types (pages,
		// most custom types) have none, so always build them from 'post'.
		$oblique_type = 'post';

		$oblique_archives = wp_get_archives(
			array(
				'type'      => 'monthly',
				'limit'     => 24,
				'format'    => 'custom',
				'echo'      => false,
				'post_type' => $oblique_type,
				'before'    => '',
				'after'     => '|',
			)
		);

		if ( empty( $oblique_archives ) ) {
			return null;
		}

		$oblique_items = array();

		// Parse the archive links from the HTML output.
		if ( preg_match_all( "/<a[^>]+href=['\"]([^'\"]+)['\"][^>]*>([^<]+)<\/a>/i", $oblique_archives, $oblique_matches, PREG_SET_ORDER ) ) {
			foreach ( $oblique_matches as $oblique_match ) {
				$oblique_items[] = array(
					'id'      => 'item_archive_' . wp_rand(),
					'url'     => esc_url_raw( $oblique_match[1] ),
					'label'   => wp_strip_all_tags( $oblique_match[2] ),
					'summary' => '',
				);
			}
		}

		if ( empty( $oblique_items ) ) {
			return null;
		}

		return array(
			'id'       => 'section_archives_' . time(),
			'title'    => __( 'Archives', 'oblique-llms-builder' ),
			'priority' => 'low',
			'items'    => $oblique_items,
		);
	}

	/**
	 * Build a section for author pages.
	 *
	 * @return array|null Section array or null if empty.
	 */
	private function oblique_build_authors_section() {

		$oblique_authors = $this->oblique_get_authors();

		if ( empty( $oblique_authors ) ) {
			return null;
		}

		$oblique_items = array();
		foreach ( $oblique_authors as $oblique_author ) {
			$oblique_items[] = array(
				'id'      => 'item_author_' . $oblique_author['id'],
				'url'     => $oblique_author['url'],
				'label'   => $oblique_author['name'],
				'summary' => sprintf(
					/* translators: %d = number of posts. */
					__( '%d published posts', 'oblique-llms-builder' ),
					$oblique_author['count']
				),
			);
		}

		if ( empty( $oblique_items ) ) {
			return null;
		}

		return array(
			'id'       => 'section_authors_' . time(),
			'title'    => __( 'Authors', 'oblique-llms-builder' ),
			'priority' => 'low',
			'items'    => $oblique_items,
		);
	}

	/**
	 * Plain text for the editor: tags removed and HTML entities (such as &amp;) decoded,
	 * the same way the generator writes the file.
	 *
	 * @param string $oblique_text Text that may contain markup or entities.
	 * @return string
	 */
	private static function oblique_plain( $oblique_text ) {
		return html_entity_decode( wp_strip_all_tags( (string) $oblique_text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Get a trimmed excerpt/summary for a post.
	 *
	 * @param WP_Post $oblique_post The post object.
	 * @return string Trimmed excerpt.
	 */
	private function oblique_get_excerpt( $oblique_post ) {
		if ( ! empty( $oblique_post->post_excerpt ) ) {
			return wp_trim_words( $oblique_post->post_excerpt, 15, '…' );
		}

		if ( ! empty( $oblique_post->post_content ) ) {
			return wp_trim_words( wp_strip_all_tags( $oblique_post->post_content ), 15, '…' );
		}

		return '';
	}
}
