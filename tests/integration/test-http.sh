#!/usr/bin/env bash
# HTTP tests against a running test site: headers, the llms-full.txt switch,
# and members-only content when a signed-in admin requests the file first.
# Usage: tests/integration/test-http.sh <wordpress-dir> <base-url>
# Responses are captured before checking them: with pipefail, "curl | grep -q"
# can fail when grep stops reading early.
set -uo pipefail

WP_DIR="$1"
BASE="$2"
FAILED=0
CHECKS=0
wp() { command wp --path="$WP_DIR" "$@"; }
check() {
	CHECKS=$((CHECKS + 1))
	if [ "$1" = 0 ]; then echo "  ok    $2"; else echo "  FAIL  $2"; FAILED=$((FAILED + 1)); fi
}

PAGE_ID=$(wp post create --post_type=page --post_status=publish --post_title="HTTP test page" --post_name=ollms-http --post_content="MEMBERS-ONLY body." --porcelain)
URL=$(wp post url "$PAGE_ID")
wp option update oblique_llms_sections "[{\"id\":\"s\",\"title\":\"Test\",\"priority\":\"high\",\"items\":[{\"id\":\"i\",\"url\":\"$URL\",\"label\":\"HTTP-PAGE\",\"summary\":\"\"}]}]" >/dev/null
wp option update oblique_llms_full_enabled 0 >/dev/null
wp eval '( new Oblique_Llms_Generator() )->oblique_clear_cache();'

echo "Headers"
HEADERS=$(curl -s -D - -o /dev/null "$BASE/llms.txt")
grep -q " 200" <<<"$HEADERS"; check $? "/llms.txt answers 200"
grep -qi "^content-type: text/plain; charset=utf-8" <<<"$HEADERS"; check $? "served as text/plain"
grep -qi "^x-content-type-options: nosniff" <<<"$HEADERS"; check $? "sends nosniff"
grep -qi "^x-robots-tag: noindex" <<<"$HEADERS"; check $? "sends X-Robots-Tag: noindex"
grep -qi "^cache-control: public, max-age=600" <<<"$HEADERS"; check $? "caches for 10 minutes"
LLMS=$(curl -s "$BASE/llms.txt")
grep -q "\[HTTP-PAGE\]" <<<"$LLMS"; check $? "lists the saved page"

echo "llms-full.txt switch"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/llms-full.txt")
[ "$STATUS" = 404 ]; check $? "404 while switched off (got $STATUS)"
wp option update oblique_llms_full_enabled 1 >/dev/null
STATUS=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/llms-full.txt")
[ "$STATUS" = 200 ]; check $? "200 once switched on (got $STATUS)"

echo "Members-only content, admin requests first"
mkdir -p "$WP_DIR/wp-content/mu-plugins"
cat > "$WP_DIR/wp-content/mu-plugins/ollms-test-membership.php" <<'PHP'
<?php
// Test only: the page is for members, as a membership plugin would decide.
add_filter( 'oblique_llms_restricted_post', function ( $restricted, $post ) {
	return 'ollms-http' === $post->post_name ? ! is_user_logged_in() : $restricted;
}, 10, 2 );
PHP
wp eval '( new Oblique_Llms_Generator() )->oblique_clear_cache();'
ADMIN_ID=$(wp user list --role=administrator --field=ID | head -n 1)
COOKIE=$(wp eval "echo LOGGED_IN_COOKIE . '=' . rawurlencode( wp_generate_auth_cookie( $ADMIN_ID, time() + 600, 'logged_in' ) );")
HOME_HTML=$(curl -s -b "$COOKIE" "$BASE/")
grep -q "<body[^>]*logged-in" <<<"$HOME_HTML"; check $? "the test admin cookie signs in"
ADMIN_FULL=$(curl -s -b "$COOKIE" "$BASE/llms-full.txt")
grep -q "MEMBERS-ONLY" <<<"$ADMIN_FULL"; [ $? != 0 ]; check $? "admin request: members-only text left out"
OUT=$(curl -s "$BASE/llms-full.txt")
grep -q "MEMBERS-ONLY" <<<"$OUT"; [ $? != 0 ]; check $? "visitor, from the cache: members-only text left out"
grep -q "\[HTTP-PAGE\]" <<<"$OUT"; check $? "visitor: the link is still listed"

rm -f "$WP_DIR/wp-content/mu-plugins/ollms-test-membership.php"
wp post delete "$PAGE_ID" --force >/dev/null
wp option delete oblique_llms_sections oblique_llms_full_enabled >/dev/null 2>&1
wp eval '( new Oblique_Llms_Generator() )->oblique_clear_cache();'

echo
echo "$CHECKS checks, $FAILED failed"
[ "$FAILED" = 0 ]
