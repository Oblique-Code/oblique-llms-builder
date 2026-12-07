<?php
/**
 * Integration tests: what reaches /llms.txt and /llms-full.txt.
 *
 * Run inside a test WordPress with the plugin active:
 *   wp eval-file tests/integration/test-visibility.php
 * Exits with status 1 when a check fails. Creates its own posts; never run it on a live site.
 *
 * @package Oblique_LLMs_Builder
 */

// phpcs:disable -- test script, not shipped in the plugin.

$GLOBALS['ollms_failures'] = 0;
$GLOBALS['ollms_checks']   = 0;

function ollms_check( $ok, $message ) {
	$GLOBALS['ollms_checks']++;
	if ( $ok ) {
		echo "  ok    {$message}\n";
	} else {
		$GLOBALS['ollms_failures']++;
		echo "  FAIL  {$message}\n";
	}
}

function ollms_listed( $output, $label ) {
	return false !== strpos( $output, '[' . $label . ']' );
}

function ollms_fresh() {
	( new Oblique_Llms_Generator() )->oblique_clear_cache();
	return new Oblique_Llms_Generator();
}

function ollms_post( $args ) {
	$id = wp_insert_post( array_merge( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '' ), $args ), true );
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, $id->get_error_message() . "\n" );
		exit( 1 );
	}
	return $id;
}

// A stand-in for WooCommerce, which is not installed in the test site.
if ( ! post_type_exists( 'product' ) ) {
	register_post_type( 'product', array( 'public' => true, 'label' => 'Products', 'rewrite' => array( 'slug' => 'product' ) ) );
	register_taxonomy( 'product_visibility', 'product', array( 'public' => false ) );
	flush_rewrite_rules( false );
}

echo "Fixtures\n";
$ids = array(
	'public'   => ollms_post( array( 'post_title' => 'Ollms about us', 'post_name' => 'ollms-about', 'post_content' => '<h2>Contact Us</h2><p>Questions?</p> [gallery ids="1"] We roast every Monday &amp; ship Tuesday.' ) ),
	'private'  => ollms_post( array( 'post_title' => 'Staff handbook', 'post_name' => 'ollms-handbook', 'post_content' => 'PRIVATE-BODY' ) ),
	'password' => ollms_post( array( 'post_title' => 'Wholesale', 'post_name' => 'ollms-wholesale', 'post_content' => 'PASSWORD-BODY' ) ),
	'draft'    => ollms_post( array( 'post_type' => 'post', 'post_title' => 'Unreleased', 'post_name' => 'ollms-unreleased', 'post_content' => 'DRAFT-BODY' ) ),
	'trashed'  => ollms_post( array( 'post_title' => 'Old promo', 'post_name' => 'ollms-promo', 'post_content' => 'TRASHED-BODY' ) ),
	'noindex'  => ollms_post( array( 'post_type' => 'post', 'post_title' => 'Noindex post', 'post_name' => 'ollms-noindex', 'post_content' => 'NOINDEX-BODY' ) ),
	'product'  => ollms_post( array( 'post_type' => 'product', 'post_title' => 'Hidden product', 'post_name' => 'ollms-hidden-product', 'post_content' => 'HIDDEN-PRODUCT-BODY' ) ),
);
$ids['child'] = ollms_post( array( 'post_title' => 'Team', 'post_name' => 'ollms-team', 'post_parent' => $ids['private'], 'post_content' => 'CHILD-BODY' ) );

// Links are saved while every page is public, then visibility changes: the
// files must follow the current status, not the status at save time.
$urls = array();
foreach ( $ids as $key => $id ) {
	$urls[ $key ] = get_permalink( $id );
}
$items = array();
foreach ( array( 'public' => 'PUBLIC', 'private' => 'PRIVATE', 'password' => 'PASSWORD', 'draft' => 'DRAFT', 'trashed' => 'TRASHED', 'noindex' => 'NOINDEX', 'product' => 'HIDDEN-PRODUCT', 'child' => 'CHILD-OF-PRIVATE' ) as $key => $label ) {
	$items[] = array( 'id' => 'i_' . $key, 'url' => $urls[ $key ], 'label' => $label, 'summary' => 'summary of ' . $label );
}
$items[] = array( 'id' => 'i_plain', 'url' => home_url( '/?page_id=' . $ids['private'] ), 'label' => 'PRIVATE-PLAIN', 'summary' => '' );
$items[] = array( 'id' => 'i_home', 'url' => home_url( '/' ), 'label' => 'HOME', 'summary' => '' );
$items[] = array( 'id' => 'i_ext', 'url' => 'https://example.org/partner/', 'label' => 'EXTERNAL', 'summary' => '' );
update_option( 'oblique_llms_sections', wp_json_encode( array( array( 'id' => 's1', 'title' => 'Test', 'priority' => 'high', 'items' => $items ) ) ), false );
update_option( 'oblique_llms_full_enabled', '1' );

wp_update_post( array( 'ID' => $ids['private'], 'post_status' => 'private' ) );
wp_update_post( array( 'ID' => $ids['password'], 'post_password' => 'secret' ) );
wp_update_post( array( 'ID' => $ids['draft'], 'post_status' => 'draft' ) );
wp_trash_post( $ids['trashed'] );
update_post_meta( $ids['noindex'], '_yoast_wpseo_meta-robots-noindex', '1' );
wp_set_object_terms( $ids['product'], array( 'exclude-from-catalog', 'exclude-from-search' ), 'product_visibility' );
echo "  created " . count( $ids ) . " posts, saved " . count( $items ) . " links\n";

echo "\nllms.txt lists only public pages\n";
$llms = ollms_fresh()->oblique_build();
foreach ( array( 'PUBLIC', 'CHILD-OF-PRIVATE', 'HOME', 'EXTERNAL' ) as $label ) {
	ollms_check( ollms_listed( $llms, $label ), "lists {$label}" );
}
foreach ( array( 'PRIVATE', 'PRIVATE-PLAIN', 'PASSWORD', 'DRAFT', 'TRASHED', 'NOINDEX', 'HIDDEN-PRODUCT' ) as $label ) {
	ollms_check( ! ollms_listed( $llms, $label ), "leaves out {$label}" );
}

echo "\nllms-full.txt lists only public pages and their text\n";
$full = ollms_fresh()->oblique_build_full();
ollms_check( false !== strpos( $full, 'We roast every Monday & ship Tuesday.' ), 'includes the public page body, entities decoded' );
ollms_check( false === strpos( $full, '[gallery' ), 'removes shortcodes from bodies' );
foreach ( array( 'PRIVATE-BODY', 'PASSWORD-BODY', 'DRAFT-BODY', 'TRASHED-BODY', 'NOINDEX-BODY', 'HIDDEN-PRODUCT-BODY' ) as $text ) {
	ollms_check( false === strpos( $full, $text ), "leaves out {$text}" );
}
foreach ( array( 'PRIVATE', 'PASSWORD', 'DRAFT', 'TRASHED', 'NOINDEX', 'HIDDEN-PRODUCT' ) as $label ) {
	ollms_check( false === strpos( $full, 'summary of ' . $label ), "leaves out the summary of {$label}" );
}

echo "\nMembers-only content\n";
$restrict = static function ( $restricted, $post ) use ( $ids ) {
	return (int) $post->ID === $ids['public'] ? true : $restricted;
};
add_filter( 'oblique_llms_restricted_post', $restrict, 10, 2 );
$full = ollms_fresh()->oblique_build_full();
ollms_check( ollms_listed( $full, 'PUBLIC' ), 'keeps the link to a members-only page' );
ollms_check( false === strpos( $full, 'We roast every Monday' ), 'leaves out the members-only text' );
remove_filter( 'oblique_llms_restricted_post', $restrict, 10 );

echo "\nThe cached files follow visibility changes\n";
$generator = ollms_fresh();
$generator->oblique_build();
wp_update_post( array( 'ID' => $ids['public'], 'post_status' => 'private' ) );
ollms_check( ! ollms_listed( $generator->oblique_build(), 'PUBLIC' ), 'made private: left out' );
wp_update_post( array( 'ID' => $ids['public'], 'post_status' => 'publish' ) );
ollms_check( ollms_listed( $generator->oblique_build(), 'PUBLIC' ), 'published again: listed' );
wp_update_post( array( 'ID' => $ids['public'], 'post_password' => 'x' ) );
ollms_check( ! ollms_listed( $generator->oblique_build(), 'PUBLIC' ), 'password added: left out' );
wp_update_post( array( 'ID' => $ids['public'], 'post_password' => '' ) );
update_post_meta( $ids['public'], 'rank_math_robots', array( 'noindex' ) );
ollms_check( ! ollms_listed( $generator->oblique_build(), 'PUBLIC' ), 'set to noindex: left out' );
delete_post_meta( $ids['public'], 'rank_math_robots' );
ollms_check( ollms_listed( $generator->oblique_build(), 'PUBLIC' ), 'noindex removed: listed' );
wp_set_object_terms( $ids['product'], array(), 'product_visibility' );
ollms_check( ollms_listed( $generator->oblique_build(), 'HIDDEN-PRODUCT' ), 'product made visible: listed' );
wp_set_object_terms( $ids['product'], array( 'exclude-from-catalog', 'exclude-from-search' ), 'product_visibility' );
ollms_check( ! ollms_listed( $generator->oblique_build(), 'HIDDEN-PRODUCT' ), 'product hidden again: left out' );

echo "\nAuto Generate\n";
if ( ! function_exists( 'wc_get_page_id' ) ) {
	$GLOBALS['ollms_cart_id'] = ollms_post( array( 'post_title' => 'Cart', 'post_name' => 'ollms-cart', 'post_content' => '[woocommerce_cart]' ) );
	function wc_get_page_id( $page ) {
		return 'cart' === $page ? $GLOBALS['ollms_cart_id'] : -1;
	}
}
$sections = ( new Oblique_Llms_Autogen() )->oblique_generate( array( 'post_types' => array( 'page', 'post', 'product' ) ) );
$generated = array();
foreach ( $sections as $section ) {
	foreach ( $section['items'] as $item ) {
		$generated[ $item['label'] ] = $item['summary'];
	}
}
ollms_check( isset( $generated['Ollms about us'] ), 'includes a public page' );
ollms_check( isset( $generated['Ollms about us'] ) && false !== strpos( $generated['Ollms about us'], 'Contact Us Questions?' ), 'keeps words apart when removing tags' );
ollms_check( isset( $generated['Ollms about us'] ) && false === strpos( $generated['Ollms about us'], '[' ), 'removes shortcodes from summaries' );
ollms_check( isset( $generated['Ollms about us'] ) && false !== strpos( $generated['Ollms about us'], '&' ) && false === strpos( $generated['Ollms about us'], '&amp;' ), 'decodes entities in summaries' );
ollms_check( ! isset( $generated['Cart'] ), 'leaves out the shop cart page' );
foreach ( array( 'Staff handbook', 'Wholesale', 'Unreleased', 'Old promo', 'Noindex post', 'Hidden product' ) as $title ) {
	ollms_check( ! isset( $generated[ $title ] ), "leaves out {$title}" );
}
ollms_check( isset( $generated['Team'] ), 'includes a published child of a private page' );

echo "\nSaved input is cleaned\n";
$clean = Oblique_Llms_Sanitizer::oblique_sections(
	array(
		array(
			'id'       => 'x"><script>',
			'title'    => '<b>Bold</b> title',
			'priority' => 'urgent',
			'items'    => array(
				array( 'id' => 'a', 'url' => 'javascript:alert(1)', 'label' => '<img src=x onerror=alert(1)>Label', 'summary' => "<script>x</script>Line 1\nLine 2" ),
			),
		),
	)
);
ollms_check( '' === $clean[0]['items'][0]['url'], 'drops javascript: URLs' );
ollms_check( false === strpos( $clean[0]['items'][0]['label'] . $clean[0]['title'] . $clean[0]['items'][0]['summary'], '<' ), 'strips HTML from text' );
ollms_check( 'medium' === $clean[0]['priority'], 'replaces an unknown priority with medium' );
ollms_check( (bool) preg_match( '/^[a-z0-9_-]*$/', $clean[0]['id'] ), 'reduces ids to safe characters' );

echo "\nMarkdown stays well-formed\n";
update_option(
	'oblique_llms_sections',
	wp_json_encode(
		array(
			array( 'id' => 's', 'title' => 'Edge', 'priority' => 'high', 'items' => array( array( 'id' => 'e', 'url' => 'https://example.org/a (b)', 'label' => 'Brackets [x]', 'summary' => '' ) ) ),
		)
	),
	false
);
$llms = ollms_fresh()->oblique_build();
ollms_check( false !== strpos( $llms, 'Brackets \\[x\\]' ), 'escapes square brackets in link text' );
ollms_check( false !== strpos( $llms, '%28b%29' ), 'encodes parentheses in URLs' );

echo "\nSitemap parsing is safe\n";
$parse = new ReflectionMethod( 'Oblique_Llms_Importer', 'oblique_parse_xml' );
$parse->setAccessible( true );
$xxe = '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><urlset><url><loc>&e;</loc></url></urlset>';
ollms_check( false === $parse->invoke( new Oblique_Llms_Importer(), $xxe ), 'rejects sitemaps with a DOCTYPE (XXE)' );
ollms_check( false !== $parse->invoke( new Oblique_Llms_Importer(), '<urlset><url><loc>' . home_url( '/a/' ) . '</loc></url></urlset>' ), 'parses a normal sitemap' );

// Leave the site as it was.
foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}
if ( isset( $GLOBALS['ollms_cart_id'] ) ) {
	wp_delete_post( $GLOBALS['ollms_cart_id'], true );
}
delete_option( 'oblique_llms_sections' );
delete_option( 'oblique_llms_full_enabled' );
( new Oblique_Llms_Generator() )->oblique_clear_cache();

printf( "\n%d checks, %d failed\n", $GLOBALS['ollms_checks'], $GLOBALS['ollms_failures'] );
exit( $GLOBALS['ollms_failures'] ? 1 : 0 );
