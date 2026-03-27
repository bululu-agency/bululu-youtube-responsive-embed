#!/usr/bin/env bash

set -euo pipefail

PLUGIN_SLUG="bululu-youtube-responsive-embed"
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_DIR="${ROOT_DIR}/plugin"
DIST_DIR="${ROOT_DIR}/dist"
TMP_DIR="$(mktemp -d)"
PACKAGE_DIR="${TMP_DIR}/${PLUGIN_SLUG}"
ZIP_PATH="${DIST_DIR}/${PLUGIN_SLUG}.zip"

cleanup() {
  rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

if [[ ! -d "${PLUGIN_DIR}" ]]; then
  echo "Error: plugin directory not found at ${PLUGIN_DIR}"
  exit 1
fi

mkdir -p "${DIST_DIR}"
mkdir -p "${PACKAGE_DIR}"

# Copy plugin contents into a folder named with the plugin slug.
cp -R "${PLUGIN_DIR}/." "${PACKAGE_DIR}/"

# Remove OS and development leftovers if present.
rm -f "${PACKAGE_DIR}/.DS_Store"

(
  cd "${TMP_DIR}"
  zip -rq "${ZIP_PATH}" "${PLUGIN_SLUG}"
)

echo "Plugin ZIP created:"
echo "${ZIP_PATH}"
