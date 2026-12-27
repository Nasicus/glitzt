#!/usr/bin/env bash
# Creates <name>.gif.webp next to every GIF in a folder (skips existing ones).
# public/assets/.htaccess serves them to browsers that support WebP.
# Usage: scripts/litz-webp.sh <folder>   (needs ffmpeg)
set -euo pipefail

convert_litz() {
  local out="$1.webp" tmp="$1.tmp.webp"
  [ -e "$out" ] && return
  if ! ffmpeg -v error -nostdin -y -threads 2 -i "$1" -c:v libwebp_anim -q:v 60 -loop 0 "$tmp"; then
    rm -f "$tmp"
    echo "FAILED $1" >&2
    return 1
  fi
  if [ "$(stat -c%s "$tmp")" -lt "$(stat -c%s "$1")" ]; then
    mv "$tmp" "$out"
    echo "$(basename "$1"): $(stat -c%s "$1") -> $(stat -c%s "$out")"
  else
    rm "$tmp"
    echo "$(basename "$1"): WebP not smaller, skipped"
  fi
}
export -f convert_litz

find "${1:?folder missing}" -maxdepth 1 -name '*.gif' -print0 |
  xargs -0 -P 4 -I{} bash -c 'convert_litz "$1"' _ {}
