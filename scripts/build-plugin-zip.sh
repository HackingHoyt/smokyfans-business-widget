#!/usr/bin/env bash
set -euo pipefail

PLUGIN_SLUG="smokyfans-business-widget"
ZIP_NAME="${PLUGIN_SLUG}.zip"
DIST_DIR="dist"
STAGE_DIR="${DIST_DIR}/${PLUGIN_SLUG}"
ZIP_PATH="${DIST_DIR}/${ZIP_NAME}"

required_files=(
  "smokyfans-business-widget.php"
  "assets/smokyfans-business-widget.css"
  "README.md"
)

for file in "${required_files[@]}"; do
  if [[ ! -f "$file" ]]; then
    echo "Error: required file is missing: $file" >&2
    exit 1
  fi
done

rm -rf "$STAGE_DIR"
mkdir -p "$STAGE_DIR/assets"

cp "smokyfans-business-widget.php" "$STAGE_DIR/"
cp "assets/smokyfans-business-widget.css" "$STAGE_DIR/assets/"
cp "README.md" "$STAGE_DIR/"

rm -f "$ZIP_PATH"
(
  cd "$DIST_DIR"
  zip -rq "$ZIP_NAME" "$PLUGIN_SLUG"
)

rm -rf "$STAGE_DIR"

echo "Built plugin ZIP: $ZIP_PATH"
