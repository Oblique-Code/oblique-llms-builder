<?php
/**
 * Integration tests with real membership plugins: members-only text must never
 * reach llms-full.txt, while the link stays listed in llms.txt.
 *
 * Each supported plugin is tested only when it is active, using that plugin's
 * own restriction settings, and reported as "skipped" otherwise, so the output
 * shows exactly which integrations were verified.
 *
 * Run inside a test WordPress: wp eval-file tests/integration/test-membership.php
 * Never run it on a live site: it creates and deletes posts.
 *
 * @package Oblique_LLMs_Builder
 */

// phpcs:disable -- test script, not shipped in the plugin.

$GLOBALS['ollms_m_failures'] = 0;
$GLOBALS['ollms_m_checks']   = 0;
$GLOBALS['ollms_m_tested']   = array();

function ollms_m_check( $ok, $message ) {
	$GLOBALS['ollms_m_checks']++;
	if ( $ok ) {
		echo "  ok    {$message}\n";
	} else {
		$GLOBALS['ollms_m_failures']++;
		echo "  FAIL  {$message}\n";
	}
}

function ollms_m_page( $title, $slug, $body ) {
	return wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '<p>' . $body . '</p>',
		)
	);
}

/**
 * Save the given pages as links, build both files as a logged-out visitor, and
 * check that restricted bodies are left out while every link stays listed.
 *
 * @param string $plugin     Plugin name for the output.
 * @param array  $restricted Page ID => unique body text, restricted by the plugin.
 * @param array  $open       Page ID => unique body text, not restricted.
 */
function ollms_m_assert_files( $plugin, $restricted, $open ) {
	$items = array();
	foreach ( $restricted + $open as $id => $text ) {
		$items[] = array( 'id' => 'i' . $id, 'url' => get_permalink( $id ), 'label' => 'LINK-' . $id, 'summary' => '' );
	}
	update_option( 'oblique_llms_sections', wp_json_encode( array( array( 'id' => 's', 'title' => 'Members', 'priority' => 'high', 'items' => $items ) ) ), false );

	wp_set_current_user( 0 );
	$generator = new Oblique_Llms_Generator();
	$generator->oblique_clear_cache();
	$llms = $generator->oblique_build();
	$full = $generator->oblique_build_full();

	foreach ( $restricted as $id => $text ) {
		ollms_m_check( false === strpos( $full, $text ), "{$plugin}: members-only text left out of llms-full.txt ({$text})" );
		ollms_m_check( false !== strpos( $llms, '[LINK-' . $id . ']' ), "{$plugin}: the members-only page is still linked in llms.txt" );
	}
	foreach ( $open as $id => $text ) {
		ollms_m_check( false !== strpos( $full, $text ), "{$plugin}: an unrestricted page keeps its text ({$text})" );
	}

	// Auto Generate runs while an admin is signed in, who can see members-only
	// pages: their text must still not become the link summary in llms.txt.
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	wp_set_current_user( (int) $admins[0] );
	$summaries = array();
	foreach ( ( new Oblique_Llms_Autogen() )->oblique_generate( array( 'post_types' => array( 'page' ) ) ) as $section ) {
		foreach ( $section['items'] as $item ) {
			$summaries[ $item['url'] ] = $item['summary'];
		}
	}
	foreach ( $restricted as $id => $text ) {
		$summary = isset( $summaries[ get_permalink( $id ) ] ) ? $summaries[ get_permalink( $id ) ] : null;
		ollms_m_check( null !== $summary && false === strpos( $summary, $text ), "{$plugin}: Auto Generate (as admin) lists the page without a members-only summary" );
	}
	foreach ( $open as $id => $text ) {
		$summary = isset( $summaries[ get_permalink( $id ) ] ) ? $summaries[ get_permalink( $id ) ] : '';
		ollms_m_check( false !== strpos( $summary, $text ), "{$plugin}: Auto Generate keeps the summary of an unrestricted page" );
	}
	ollms_m_check( (int) $admins[0] === get_current_user_id(), "{$plugin}: the signed-in user is unchanged afterwards" );
	wp_set_current_user( 0 );

	$GLOBALS['ollms_m_tested'][] = $plugin;
}

$cleanup = array();

echo "Restrict Content / Restrict Content Pro\n";
if ( function_exists( 'rcp_is_restricted_content' ) ) {
	$paid  = ollms_m_page( 'RCP paid', 'ollms-rcp-paid', 'RCP-PAID-ONLY text' );
	$role  = ollms_m_page( 'RCP role', 'ollms-rcp-role', 'RCP-ROLE-ONLY text' );
	$open  = ollms_m_page( 'RCP open', 'ollms-rcp-open', 'RCP-OPEN text' );
	// The settings the post editor's "Restrict this content" panel saves.
	update_post_meta( $paid, '_is_paid', 1 );
	update_post_meta( $role, 'rcp_user_level', array( 'Subscriber' ) );
	$cleanup = array_merge( $cleanup, array( $paid, $role, $open ) );
	ollms_m_check( rcp_is_restricted_content( $paid ) && rcp_is_restricted_content( $role ) && ! rcp_is_restricted_content( $open ), 'Restrict Content reports the fixtures as expected' );
	ollms_m_assert_files( 'Restrict Content', array( $paid => 'RCP-PAID-ONLY', $role => 'RCP-ROLE-ONLY' ), array( $open => 'RCP-OPEN' ) );
} else {
	echo "  skipped: not active\n";
}

echo "Paid Memberships Pro\n";
if ( function_exists( 'pmpro_has_membership_access' ) && isset( $GLOBALS['wpdb']->pmpro_membership_levels ) ) {
	global $wpdb;
	$wpdb->insert( $wpdb->pmpro_membership_levels, array( 'name' => 'Ollms test level', 'description' => '', 'confirmation' => '', 'initial_payment' => 0, 'billing_amount' => 0, 'cycle_number' => 0, 'cycle_period' => '', 'billing_limit' => 0, 'trial_amount' => 0, 'trial_limit' => 0, 'expiration_number' => 0, 'expiration_period' => '', 'allow_signups' => 1 ) );
	$level = (int) $wpdb->insert_id;
	$members = ollms_m_page( 'PMPro members', 'ollms-pmpro-members', 'PMPRO-MEMBERS-ONLY text' );
	$open    = ollms_m_page( 'PMPro open', 'ollms-pmpro-open', 'PMPRO-OPEN text' );
	// What "Require Membership" in the page editor saves.
	$wpdb->insert( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $level, 'page_id' => $members ) );
	$cleanup = array_merge( $cleanup, array( $members, $open ) );
	ollms_m_assert_files( 'Paid Memberships Pro', array( $members => 'PMPRO-MEMBERS-ONLY' ), array( $open => 'PMPRO-OPEN' ) );
	$wpdb->delete( $wpdb->pmpro_memberships_pages, array( 'membership_id' => $level ) );
	$wpdb->delete( $wpdb->pmpro_membership_levels, array( 'id' => $level ) );
} else {
	echo "  skipped: not active\n";
}

echo "Members-only blocks inside a public page\n";
// Membership plugins can hide part of a page with a block. The block's hidden
// text is stored in post_content, so llms-full.txt must leave third-party
// blocks out entirely, while keeping core blocks and nested core content.
$mixed = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Mixed page',
		'post_name'    => 'ollms-mixed',
		'post_content' => "<!-- wp:paragraph --><p>PUBLIC-INTRO text</p><!-- /wp:paragraph -->\n"
			. "<!-- wp:pmpro/membership {\"levels\":[\"1\"]} --><div class=\"wp-block-pmpro-membership\"><!-- wp:paragraph --><p>BLOCK-MEMBERS-ONLY text</p><!-- /wp:paragraph --></div><!-- /wp:pmpro/membership -->\n"
			. "<!-- wp:group --><div class=\"wp-block-group\"><!-- wp:paragraph --><p>NESTED-PUBLIC text</p><!-- /wp:paragraph --></div><!-- /wp:group -->\n"
			. '[restrict]SHORTCODE-MEMBERS-ONLY text[/restrict]',
	)
);
add_shortcode( 'restrict', '__return_empty_string' );
update_option( 'oblique_llms_sections', wp_json_encode( array( array( 'id' => 's', 'title' => 'Mixed', 'priority' => 'high', 'items' => array( array( 'id' => 'm', 'url' => get_permalink( $mixed ), 'label' => 'MIXED', 'summary' => '' ) ) ) ) ), false );
$generator = new Oblique_Llms_Generator();
$generator->oblique_clear_cache();
$full = $generator->oblique_build_full();
ollms_m_check( false !== strpos( $full, 'PUBLIC-INTRO' ), 'keeps text from core blocks' );
ollms_m_check( false !== strpos( $full, 'NESTED-PUBLIC' ), 'keeps text nested inside core blocks' );
ollms_m_check( false === strpos( $full, 'BLOCK-MEMBERS-ONLY' ), 'leaves out text inside a third-party (membership) block' );
ollms_m_check( false === strpos( $full, 'SHORTCODE-MEMBERS-ONLY' ), 'leaves out text inside a membership shortcode' );
$cleanup[] = $mixed;

echo "MemberPress\n";
echo class_exists( 'MeprRule' ) ? "  not automated yet: needs a MemberPress rule fixture\n" : "  skipped: not active\n";

echo "WooCommerce Memberships\n";
echo function_exists( 'wc_memberships_is_post_content_restricted' ) ? "  not automated yet: needs a membership plan fixture\n" : "  skipped: not active\n";

foreach ( $cleanup as $id ) {
	wp_delete_post( $id, true );
}
delete_option( 'oblique_llms_sections' );
( new Oblique_Llms_Generator() )->oblique_clear_cache();

printf( "\n%d checks, %d failed. Verified with: %s\n", $GLOBALS['ollms_m_checks'], $GLOBALS['ollms_m_failures'], $GLOBALS['ollms_m_tested'] ? implode( ', ', $GLOBALS['ollms_m_tested'] ) : 'none' );
exit( $GLOBALS['ollms_m_failures'] ? 1 : 0 );
