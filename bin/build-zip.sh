#!/usr/bin/env bash
# Build the installable plugin zip (what you upload to WordPress.org) into build/.
# Everything listed in .distignore is left out.
set -euo pipefail
cd "$(dirname "$0")/.."

SLUG="oblique-llms-builder"
VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' "$SLUG.php" | tr -d '[:space:]')"
STABLE="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt | tr -d '[:space:]')"
if [ "$VERSION" != "$STABLE" ]; then
	echo "Version mismatch: plugin header says $VERSION, readme.txt Stable tag says $STABLE." >&2
	exit 1
fi

rm -rf build && mkdir -p "build/$SLUG"
EXCLUDES=()
while IFS= read -r line; do
	[[ -z "$line" || "$line" == \#* ]] && continue
	EXCLUDES+=( "--exclude=${line}" )
done < .distignore
rsync -a "${EXCLUDES[@]}" ./ "build/$SLUG/"

( cd build && zip -qr "$SLUG-$VERSION.zip" "$SLUG" )
echo "Built build/$SLUG-$VERSION.zip"
( cd build && unzip -l "$SLUG-$VERSION.zip" | tail -n +4 | head -n -2 | awk '{print "  " $4}' )
