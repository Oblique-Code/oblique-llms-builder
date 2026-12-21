<?php
/**
 * Integration tests: ways private or members-only text could stay in the public
 * files after a change (updates, resets, deleted pages, restriction settings).
 *
 * Run inside a test WordPress: wp eval-file tests/integration/test-privacy.php
 * Never run it on a live site: it creates and deletes posts.
 *
 * @package Oblique_LLMs_Builder
 */

// phpcs:disable -- test script, not shipped in the plugin.

$GLOBALS['ollms_p_failures'] = 0;
$GLOBALS['ollms_p_checks']   = 0;

function ollms_p_check( $ok, $message ) {
	$GLOBALS['ollms_p_checks']++;
	$GLOBALS['ollms_p_failures'] += $ok ? 0 : 1;
	echo ( $ok ? '  ok    ' : '  FAIL  ' ) . $message . "\n";
}

function ollms_p_page( $title, $slug, $body ) {
	return wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $body ) );
}

function ollms_p_save( $links ) {
	$items = array();
	foreach ( $links as $label => $link ) {
		$items[] = array( 'id' => sanitize_key( $label ), 'url' => $link[0], 'label' => $label, 'summary' => $link[1] );
	}
	update_option( 'oblique_llms_sections', wp_json_encode( array( array( 'id' => 's', 'title' => 'Test', 'priority' => 'high', 'items' => $items ) ) ), false );
	( new Oblique_Llms_Generator() )->oblique_clear_cache();
}

function ollms_p_has( $text, $full = false ) {
	$generator = new Oblique_Llms_Generator();
	return false !== strpos( $full ? $generator->oblique_build_full() : $generator->oblique_build(), $text );
}

wp_set_current_user( 0 );
update_option( 'oblique_llms_full_enabled', '1' );

echo "Files cached before an update, or before a restriction outside the post changed\n";
$page = ollms_p_page( 'Cached', 'ollms-p-cached', 'Body.' );
ollms_p_save( array( 'CACHED' => array( get_permalink( $page ), '' ) ) );
// What 1.0.0 leaves behind: a cached file and nothing about its age.
delete_transient( 'oblique_llms_cache_fresh' );
delete_transient( 'oblique_llms_full_cache_fresh' );
update_option( 'oblique_llms_cache', 'OLD-INDEX', false );
update_option( 'oblique_llms_full_cache', 'OLD-FULL', false );
ollms_p_check( ! ollms_p_has( 'OLD-INDEX' ), 'llms.txt cached by an older version is rebuilt' );
ollms_p_check( ! ollms_p_has( 'OLD-FULL', true ), 'llms-full.txt cached by an older version is rebuilt' );
update_option( 'oblique_llms_cache', 'STILL-CACHED', false );
ollms_p_check( ollms_p_has( 'STILL-CACHED' ), 'a fresh file is still served from the cache' );

echo "\nSummaries taken from members-only text\n";
$secret = 'Members secret: the door code is 4821 and the yearly supplier price list follows here for everyone in the paid plan only.';
$member = ollms_p_page( 'Members', 'ollms-p-member', '<p>' . $secret . '</p>' );
$blocks = ollms_p_page( 'Members blocks', 'ollms-p-blocks', "<!-- wp:paragraph --><p>Alpha first words</p><!-- /wp:paragraph -->\n<!-- wp:image --><figure class=\"wp-block-image\"><img src=\"x.jpg\" alt=\"\"/><figcaption>Caption between</figcaption></figure><!-- /wp:image -->\n<!-- wp:paragraph --><p>omega last words</p><!-- /wp:paragraph -->" );
$open   = ollms_p_page( 'Open', 'ollms-p-open', '<p>Everyone can read this sentence on the open page.</p>' );
ollms_p_save( array(
	'MEMBER' => array( get_permalink( $member ), 'Members secret: the door code is 4821 and the yearly supplier price list follows here…' ),
	'BLOCKS' => array( get_permalink( $blocks ), 'Alpha first words omega last words' ),
	'OPEN'   => array( get_permalink( $open ), 'Everyone can read this sentence on the open page.' ),
	'HAND'   => array( home_url( '/ollms-p-member/?ref=1' ), 'A short description written by the site owner.' ),
) );
$restrict = static function ( $restricted, $post ) use ( $member, $blocks ) {
	return in_array( (int) $post->ID, array( $member, $blocks ), true ) ? true : $restricted;
};
add_filter( 'oblique_llms_restricted_post', $restrict, 10, 2 );
foreach ( array( 'llms.txt' => false, 'llms-full.txt' => true ) as $file => $is_full ) {
	ollms_p_check( ollms_p_has( '[MEMBER]', $is_full ), "{$file}: the members-only page is still linked" );
	ollms_p_check( ! ollms_p_has( '4821', $is_full ), "{$file}: a saved summary copied from members-only text is left out" );
	ollms_p_check( ! ollms_p_has( 'Alpha first', $is_full ), "{$file}: also when a skipped block sat between the words" );
	ollms_p_check( ollms_p_has( 'written by the site owner', $is_full ), "{$file}: a hand-written summary is kept" );
	ollms_p_check( ollms_p_has( 'Everyone can read', $is_full ), "{$file}: an open page keeps its summary" );
}
remove_filter( 'oblique_llms_restricted_post', $restrict, 10 );

echo "\nPages removed for good\n";
$gone = ollms_p_page( 'Gone', 'ollms-p-gone', 'Body.' );
$gone_url = get_permalink( $gone );
ollms_p_save( array( 'GONE' => array( $gone_url, 'GONE-SUMMARY' ), 'GONE-PLAIN' => array( home_url( '/?page_id=' . $gone ), '' ), 'HOME' => array( home_url( '/' ), '' ), 'KEPT' => array( get_permalink( $open ), '' ) ) );
wp_trash_post( $gone );
ollms_p_check( ! ollms_p_has( '[GONE]' ), 'in the trash: left out' );
wp_delete_post( $gone, true );
ollms_p_check( ! ollms_p_has( '[GONE]' ) && ! ollms_p_has( 'GONE-SUMMARY', true ), 'trash emptied: the link does not come back' );
ollms_p_check( ! ollms_p_has( '[GONE-PLAIN]' ), 'trash emptied: a plain ?page_id= link does not come back' );
ollms_p_check( ollms_p_has( '[HOME]' ) && ollms_p_has( '[KEPT]' ), 'other links stay' );

echo "\nDeleting drafts keeps links to live pages\n";
$live   = ollms_p_page( 'Live', 'ollms-p-live', 'Body.' );
$noslug = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => '', 'post_content' => 'x', 'post_parent' => $live ) );
$twin   = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Live', 'post_name' => 'ollms-p-live', 'post_content' => 'x' ) );
ollms_p_save( array( 'LIVE' => array( get_permalink( $live ), '' ) ) );
wp_delete_post( $noslug, true );
ollms_p_check( ollms_p_has( '[LIVE]' ), 'a child draft without a slug' );
ollms_p_save( array( 'LIVE' => array( get_permalink( $live ), '' ) ) );
wp_delete_post( $twin, true );
ollms_p_check( ollms_p_has( '[LIVE]' ), 'a draft with the same slug as the live page' );
wp_delete_post( $live, true );

echo "\nPlain permalinks: deleting a page keeps the home link\n";
$structure = get_option( 'permalink_structure' );
$GLOBALS['wp_rewrite']->set_permalink_structure( '' );
$plain = ollms_p_page( 'Plain', 'ollms-p-plain', 'Body.' );
ollms_p_save( array( 'PLAIN' => array( get_permalink( $plain ), '' ), 'HOME' => array( home_url( '/' ), '' ) ) );
wp_delete_post( $plain, true );
ollms_p_check( ! ollms_p_has( '[PLAIN]' ) && ollms_p_has( '[HOME]' ), 'only the deleted page is removed' );
$GLOBALS['wp_rewrite']->set_permalink_structure( $structure );

echo "\nOther ways to be private\n";
register_post_status( 'ollms_archived', array( 'public' => false, 'private' => true, 'label' => 'Archived' ) );
$archived = ollms_p_page( 'Archived', 'ollms-p-archived', 'Body.' );
$www      = ollms_p_page( 'WWW', 'ollms-p-www', 'Body.' );
$host     = wp_parse_url( home_url(), PHP_URL_HOST );
ollms_p_save( array( 'ARCHIVED' => array( get_permalink( $archived ), '' ), 'WWW' => array( str_replace( '//' . $host, '//www.' . $host, get_permalink( $www ) ), '' ) ) );
wp_update_post( array( 'ID' => $archived, 'post_status' => 'ollms_archived' ) );
wp_update_post( array( 'ID' => $www, 'post_status' => 'private' ) );
ollms_p_check( ! ollms_p_has( '[ARCHIVED]' ), 'a custom non-public status is left out' );
ollms_p_check( ! ollms_p_has( '[WWW]' ), 'a private page saved with the www address is left out' );

echo "\nBlocks hidden in the editor\n";
$hidden = ollms_p_page( 'Hidden block', 'ollms-p-hidden', "<!-- wp:paragraph --><p>SHOWN-BLOCK</p><!-- /wp:paragraph -->\n<!-- wp:paragraph {\"metadata\":{\"blockVisibility\":false}} --><p>HIDDEN-BLOCK</p><!-- /wp:paragraph -->\n<!-- wp:group {\"metadata\":{\"blockVisibility\":false}} --><div class=\"wp-block-group\"><!-- wp:paragraph --><p>HIDDEN-NESTED</p><!-- /wp:paragraph --></div><!-- /wp:group -->" );
ollms_p_save( array( 'HB' => array( get_permalink( $hidden ), '' ) ) );
ollms_p_check( ollms_p_has( 'SHOWN-BLOCK', true ), 'keeps visible blocks' );
ollms_p_check( ! ollms_p_has( 'HIDDEN-BLOCK', true ) && ! ollms_p_has( 'HIDDEN-NESTED', true ), 'leaves out blocks hidden in the editor' );

echo "\nRemove all sections\n";
ollms_p_has( 'SHOWN-BLOCK', true );
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );
$_REQUEST['nonce'] = wp_create_nonce( 'oblique_llms_nonce' );
add_filter( 'wp_doing_ajax', '__return_true' );
$stop = static function () {
	return static function () {
		throw new Exception( 'done' );
	};
};
add_filter( 'wp_die_ajax_handler', $stop );
ob_start();
try {
	Oblique_Llms_Admin::oblique_ajax_reset();
} catch ( Exception $e ) {
	unset( $e );
}
ob_end_clean();
remove_filter( 'wp_doing_ajax', '__return_true' );
wp_set_current_user( 0 );
ollms_p_check( ! ollms_p_has( '[HB]' ), 'llms.txt is emptied' );
ollms_p_check( ! ollms_p_has( 'SHOWN-BLOCK', true ), 'llms-full.txt is emptied too' );

foreach ( array( $page, $member, $blocks, $open, $archived, $www, $hidden ) as $id ) {
	wp_delete_post( $id, true );
}
delete_option( 'oblique_llms_sections' );
delete_option( 'oblique_llms_full_enabled' );
( new Oblique_Llms_Generator() )->oblique_clear_cache();

printf( "\n%d checks, %d failed\n", $GLOBALS['ollms_p_checks'], $GLOBALS['ollms_p_failures'] );
exit( $GLOBALS['ollms_p_failures'] ? 1 : 0 );
