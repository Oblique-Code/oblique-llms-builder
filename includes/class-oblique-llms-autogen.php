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
	 * Excluded: anything not published (private, draft, scheduled, trashed),
	 * password-protected posts, posts of a type that is no longer public,
	 * WooCommerce products with "Hidden" visibility, and posts marked noindex in
	 * Yoast SEO, Rank Math, SEOPress, The SEO Framework or All in One SEO.
	 * Content hidden from search engines is not advertised to AI.
	 *
	 * @param WP_Post|int $oblique_post Post object or ID.
	 * @return bool True when the post must be left out.
	 */
	public static function oblique_is_excluded_post( $oblique_post ) {
		$oblique_post = get_post( $oblique_post );
		if ( ! $oblique_post || 'publish' !== $oblique_post->post_status || '' !== $oblique_post->post_password || ! is_post_publicly_viewable( $oblique_post ) ) {
			return true;
		}

		// WooCommerce products set to "Hidden" catalog visibility.
		if ( 'product' === $oblique_post->post_type && taxonomy_exists( 'product_visibility' )
			&& has_term( 'exclude-from-catalog', 'product_visibility', $oblique_post )
			&& has_term( 'exclude-from-search', 'product_visibility', $oblique_post ) ) {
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
	 * The post a saved link on this site points to, if any.
	 *
	 * WordPress's url_to_postid() only finds posts the public can see, so a page saved while
	 * it was public and later made private, drafted, scheduled or trashed would
	 * not be found. Those are looked up by slug and matched against the address
	 * they had while public, so they can be left out.
	 *
	 * @param string $oblique_url Saved link.
	 * @return WP_Post|null
	 */
	public static function oblique_url_post( $oblique_url ) {
		$oblique_url = (string) $oblique_url;
		if ( self::oblique_host( $oblique_url ) !== self::oblique_host( home_url() ) ) {
			return null;
		}

		$oblique_id = url_to_postid( $oblique_url );
		if ( $oblique_id ) {
			return get_post( $oblique_id );
		}

		// Plain links (?p=, ?page_id=), which non-public posts also use.
		$oblique_id = self::oblique_query_id( $oblique_url );
		if ( $oblique_id ) {
			return get_post( $oblique_id );
		}

		$oblique_path = trim( (string) wp_parse_url( $oblique_url, PHP_URL_PATH ), '/' );
		if ( '' === $oblique_path ) {
			return null;
		}
		$oblique_parts = explode( '/', $oblique_path );
		$oblique_slug  = sanitize_title( rawurldecode( (string) end( $oblique_parts ) ) );
		if ( '' === $oblique_slug ) {
			return null;
		}

		$oblique_candidates = get_posts(
			array(
				'post_type'     => array_values( get_post_types( array( 'public' => true ) ) ),
				// Every other status, including ones added by plugins (such as "archived").
				'post_status'   => array_values( array_diff( get_post_stati(), array( 'publish', 'inherit', 'auto-draft' ) ) ),
				'post_name__in' => array( $oblique_slug, $oblique_slug . '__trashed' ),
				'numberposts'   => 10,
			)
		);
		foreach ( $oblique_candidates as $oblique_candidate ) {
			// The address it would have if it were published.
			if ( self::oblique_same_url( self::oblique_public_permalink( $oblique_candidate ), $oblique_url ) ) {
				return $oblique_candidate;
			}
		}

		return null;
	}

	/**
	 * Whether a saved link must be left out of llms.txt: it points to a post on
	 * this site that is not public (see oblique_is_excluded_post()).
	 *
	 * @param string $oblique_url Saved link.
	 * @return bool
	 */
	public static function oblique_is_hidden_url( $oblique_url ) {
		$oblique_post = self::oblique_url_post( $oblique_url );
		return $oblique_post && self::oblique_is_excluded_post( $oblique_post );
	}

	/**
	 * The address a post has, or would have, while published.
	 *
	 * @param WP_Post $oblique_post The post.
	 * @return string
	 */
	private static function oblique_public_permalink( $oblique_post ) {
		$oblique_public              = clone $oblique_post;
		$oblique_public->post_status = 'publish';
		$oblique_public->post_name   = preg_replace( '/__trashed$/', '', $oblique_post->post_name );
		return (string) get_permalink( $oblique_public );
	}

	/**
	 * A post is about to be deleted for good: remove its saved links. Afterwards
	 * nothing would show that they pointed to a page that was not public, so a
	 * trashed page would be listed again once the trash is emptied.
	 *
	 * @param int $oblique_post_id Post ID.
	 * @return void
	 */
	public static function oblique_forget_post( $oblique_post_id ) {
		$oblique_post = get_post( $oblique_post_id );
		if ( ! $oblique_post || ! is_post_type_viewable( $oblique_post->post_type ) ) {
			return;
		}
		$oblique_sections = json_decode( get_option( 'oblique_llms_sections', '[]' ), true );
		if ( ! is_array( $oblique_sections ) ) {
			return;
		}

		// The path identifies the post only if it is its own: not with plain
		// permalinks, for the front page, for a draft without a slug (its address
		// is the parent or archive page), or when a live page uses the same address.
		// Otherwise only the ID in a link can identify it.
		$oblique_permalink = self::oblique_public_permalink( $oblique_post );
		$oblique_owner     = self::oblique_url_post( $oblique_permalink );
		$oblique_by_path   = '' !== preg_replace( '/__trashed$/', '', $oblique_post->post_name )
			&& false === strpos( $oblique_permalink, '?' )
			&& ! self::oblique_same_url( $oblique_permalink, home_url( '/' ) )
			&& ( ! $oblique_owner || (int) $oblique_owner->ID === (int) $oblique_post->ID );
		$oblique_changed   = false;

		foreach ( $oblique_sections as $oblique_key => $oblique_section ) {
			if ( empty( $oblique_section['items'] ) || ! is_array( $oblique_section['items'] ) ) {
				continue;
			}
			$oblique_kept = array();
			foreach ( $oblique_section['items'] as $oblique_item ) {
				$oblique_url = isset( $oblique_item['url'] ) ? (string) $oblique_item['url'] : '';
				if ( ! ( $oblique_by_path && self::oblique_same_url( $oblique_permalink, $oblique_url ) )
					&& self::oblique_query_id( $oblique_url ) !== (int) $oblique_post->ID ) {
					$oblique_kept[] = $oblique_item;
				}
			}
			if ( count( $oblique_kept ) !== count( $oblique_section['items'] ) ) {
				$oblique_sections[ $oblique_key ]['items'] = $oblique_kept;
				$oblique_changed                           = true;
			}
		}

		if ( $oblique_changed ) {
			update_option( 'oblique_llms_sections', wp_json_encode( $oblique_sections ), false );
		}
	}

	/**
	 * The post ID in a plain link on this site (?p=, ?page_id=, ?attachment_id=), or 0.
	 *
	 * @param string $oblique_url Link.
	 * @return int
	 */
	private static function oblique_query_id( $oblique_url ) {
		if ( self::oblique_host( $oblique_url ) !== self::oblique_host( home_url() ) ) {
			return 0;
		}
		parse_str( (string) wp_parse_url( $oblique_url, PHP_URL_QUERY ), $oblique_query );
		foreach ( array( 'p', 'page_id', 'attachment_id' ) as $oblique_key ) {
			if ( ! empty( $oblique_query[ $oblique_key ] ) && is_scalar( $oblique_query[ $oblique_key ] ) ) {
				return absint( $oblique_query[ $oblique_key ] );
			}
		}
		return 0;
	}

	/**
	 * A URL's host in lower case, without "www.": WordPress treats both as the same site.
	 *
	 * @param string $oblique_url URL.
	 * @return string
	 */
	private static function oblique_host( $oblique_url ) {
		return (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $oblique_url, PHP_URL_HOST ) ) );
	}

	/**
	 * Compare two URLs by host and path, ignoring scheme, case of the host and a trailing slash.
	 *
	 * @param string $oblique_a First URL.
	 * @param string $oblique_b Second URL.
	 * @return bool
	 */
	private static function oblique_same_url( $oblique_a, $oblique_b ) {
		$oblique_norm = static function ( $oblique_url ) {
			return self::oblique_host( $oblique_url ) . '/' . trim( rawurldecode( (string) wp_parse_url( $oblique_url, PHP_URL_PATH ) ), '/' );
		};
		return $oblique_norm( $oblique_a ) === $oblique_norm( $oblique_b );
	}

	/**
	 * Whether a published post's content is restricted to members, so its text
	 * must not go into llms-full.txt or become a link summary. The link itself
	 * stays in llms.txt, like the public teaser a membership site shows.
	 *
	 * Always checked as a logged-out visitor, whoever is signed in: Auto Generate
	 * runs for an admin, who can see members-only pages, and some membership
	 * plugins decide access per user. Checks MemberPress, Paid Memberships Pro,
	 * WooCommerce Memberships and Restrict Content (Pro).
	 *
	 * @param WP_Post $oblique_post The post.
	 * @return bool
	 */
	public static function oblique_is_restricted_post( $oblique_post ) {
		$oblique_id   = (int) $oblique_post->ID;
		$oblique_user = get_current_user_id();
		if ( $oblique_user ) {
			wp_set_current_user( 0 );
		}

		$oblique_restricted = ( class_exists( 'MeprRule' ) && method_exists( 'MeprRule', 'is_locked' ) && MeprRule::is_locked( $oblique_post ) )
			|| ( function_exists( 'pmpro_has_membership_access' ) && ! pmpro_has_membership_access( $oblique_id ) )
			|| ( function_exists( 'wc_memberships_is_post_content_restricted' ) && wc_memberships_is_post_content_restricted( $oblique_id ) )
			|| ( function_exists( 'rcp_is_restricted_content' ) && rcp_is_restricted_content( $oblique_id ) );

		if ( $oblique_user ) {
			wp_set_current_user( $oblique_user );
		}

		/**
		 * Filters whether a post's full text is left out of llms-full.txt because
		 * it is for members only. Use it for membership plugins not checked here.
		 *
		 * @param bool    $oblique_restricted Whether the content is restricted.
		 * @param WP_Post $oblique_post       The post.
		 */
		return (bool) apply_filters( 'oblique_llms_restricted_post', $oblique_restricted, $oblique_post );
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
				'has_password'   => false,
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
		$oblique_utility_ids  = self::oblique_utility_page_ids();

		foreach ( $oblique_query->posts as $oblique_post ) {
			// Skip excluded posts via PHP-side filter (avoids slow post__not_in query).
			if ( ! empty( $oblique_excluded_ids ) && in_array( (int) $oblique_post->ID, $oblique_excluded_ids, true ) ) {
				continue;
			}

			// Password-protected and noindex content never goes into llms.txt.
			if ( self::oblique_is_excluded_post( $oblique_post ) ) {
				continue;
			}

			// Shop utility pages are of no use to AI assistants.
			if ( in_array( (int) $oblique_post->ID, $oblique_utility_ids, true ) ) {
				continue;
			}

			$oblique_items[] = array(
				'id'      => 'item_' . $oblique_post->ID,
				'url'     => get_permalink( $oblique_post->ID ),
				'label'   => self::oblique_plain( $oblique_post->post_title ),
				// Members-only pages are listed, but their text never becomes the summary.
				'summary' => self::oblique_is_restricted_post( $oblique_post ) ? '' : self::oblique_plain( $this->oblique_get_excerpt( $oblique_post ) ),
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
		return self::oblique_text_summary( '' !== trim( $oblique_post->post_excerpt ) ? $oblique_post->post_excerpt : $oblique_post->post_content );
	}

	/**
	 * The first 15 words of an excerpt or post content.
	 *
	 * @param string $oblique_source Excerpt or post content.
	 * @return string
	 */
	public static function oblique_text_summary( $oblique_source ) {
		if ( '' === trim( (string) $oblique_source ) ) {
			return '';
		}

		// Shortcodes are removed, not run; tags become spaces so words stay apart.
		$oblique_text = strip_shortcodes( excerpt_remove_blocks( $oblique_source ) );
		$oblique_text = wp_strip_all_tags( preg_replace( '/<[^>]+>/', ' ', $oblique_text ) );

		return wp_trim_words( $oblique_text, 15, '…' );
	}

	/**
	 * WooCommerce cart, checkout and account pages.
	 *
	 * @return int[]
	 */
	private static function oblique_utility_page_ids() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array();
		}
		$oblique_ids = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $oblique_page ) {
			$oblique_id = (int) wc_get_page_id( $oblique_page );
			if ( $oblique_id > 0 ) {
				$oblique_ids[] = $oblique_id;
			}
		}
		return $oblique_ids;
	}
}
