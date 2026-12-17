#!/bin/bash
# Programming languages syntax highlighting for PmWiki
# Written by (c) Petko Yotov 2023-2026   www.pmwiki.org/Petko
#
# This updates the current HighlightJS files and listings
#
# This text is written for PmWiki; you can redistribute it and/or
# modify it under the terms of the GNU General Public License
# as published by the Free Software Foundation; either version 3
# of the License, or (at your option) any later version.
# See pmwiki.php for full details and lack of warranty.
#
# For Highlight.js, see lib/LICENSE

set -e

LIB_DIR="$(dirname "$0")/lib"
RES="$LIB_DIR/resources.txt"
URL_FMT="https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@{VERSION}/build/"
CUT_DIRS=4

# Get latest stable Highlight.js release from GitHub
VERSION=$(curl -fsSL \
  https://api.github.com/repos/highlightjs/highlight.js/releases/latest \
  | jq -r '.tag_name')
# Remove optional v prefix
VERSION="${VERSION#v}"

BASE_URL=$(echo -n "${URL_FMT}" | sed "s/{VERSION}/${VERSION}/")




# Show version and CDN URL
echo
echo "Latest Highlight.js version: $VERSION"
echo
echo "CDN URL: $BASE_URL"
echo

# Ask for confirmation
read -r -p "Download this version? [y/N] " CONFIRM

case "$CONFIRM" in
  y|Y|yes|YES)
    ;;
  *)
    echo "Aborted."
    exit 0
    ;;
esac

# Retrieve existing stylesheets and languages
echo "version=$VERSION" > $RES
lynx -listonly -dump "${BASE_URL}languages/" \
  | grep -Po '^.*/build/\Klanguages/.*\.min\.js' >> $RES
lynx -listonly -dump "${BASE_URL}styles/" \
  | grep -Po '^.*/build/\Kstyles/.*\.min\.css' >> $RES


# Generate temporary list of URLs
LIST=$(mktemp)
trap 'rm -f "$LIST"' EXIT

find "$LIB_DIR" -type f | sed -r "s#${LIB_DIR}/?##" > "$LIST"

# Download only new or modified files
wget --base="$BASE_URL" \
  --no-verbose \
  --force-directories \
  --no-host-directories \
  --cut-dirs=$CUT_DIRS \
  --directory-prefix="$LIB_DIR" \
  --input-file="$LIST"
#  --timestamping : Last-modified header missing -- time-stamps turned off.
echo
echo "Highlight.js $VERSION update completed."
