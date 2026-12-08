#!/usr/bin/env bash
#
# Puts spryker/api-platform-tests at tests/api-platform-tests/, at the ref .tests-version pins.
#
# Usage:
#   tools/fetch-api-platform-tests.sh              fetch the pinned ref; skip with a notice without a token
#   tools/fetch-api-platform-tests.sh --required   fetch the pinned ref; fail without a token
#   tools/fetch-api-platform-tests.sh --check-pin  fail unless the pin is a full 40-character commit SHA
#
# Environment:
#   API_PLATFORM_TESTS_TOKEN   read token for the private repository (CI: an organization secret)
#   API_PLATFORM_TESTS_SOURCE  a local checkout to link instead of fetching (local development);
#                              the pin is ignored and edits there are picked up without a re-fetch
#   GITHUB_OUTPUT              set by GitHub Actions: the script writes fetched=true|false to it
#
# A fork PR or a customer clone has no token: there the script prints a warning and exits 0, so the
# API Platform suites are skipped rather than failed. CI of this repository passes --required
# everywhere else, so a missing secret can never silently drop the suites.

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PIN_FILE="$ROOT_DIR/.tests-version"
PIN_KEY='api-platform-tests'
TARGET_DIR="$ROOT_DIR/tests/api-platform-tests"
REPOSITORY='github.com/spryker/api-platform-tests.git'

mode="${1:-}"

case "$mode" in
    ''|--required|--check-pin) ;;
    *)
        echo "error: unknown option '${mode}'; expected --required or --check-pin" >&2
        exit 2
        ;;
esac

report_fetched() {
    if [ -n "${GITHUB_OUTPUT:-}" ]; then
        echo "fetched=$1" >> "$GITHUB_OUTPUT"
    fi
}

pin="$(sed -n "s/^${PIN_KEY}=//p" "$PIN_FILE" | tr -d '[:space:]')"

if [ -z "$pin" ]; then
    echo "error: .tests-version has no '${PIN_KEY}=' line" >&2
    exit 1
fi

if [ "$mode" = '--check-pin' ]; then
    if [[ "$pin" =~ ^[0-9a-f]{40}$ ]]; then
        echo "${PIN_KEY} is pinned to ${pin}"
        exit 0
    fi

    echo "error: .tests-version: '${PIN_KEY}=${pin}' must name a full 40-character commit SHA before merging to master" >&2
    exit 1
fi

if [ -n "${API_PLATFORM_TESTS_SOURCE:-}" ]; then
    source_dir="$(cd "$API_PLATFORM_TESTS_SOURCE" && pwd)"

    # A real directory there may hold edits made in a fetched clone; replacing it is left to the user.
    if [ -e "$TARGET_DIR" ] && [ ! -L "$TARGET_DIR" ]; then
        echo "error: tests/api-platform-tests is a directory, not a link; remove it before linking ${source_dir}" >&2
        exit 1
    fi

    ln -sfn "$source_dir" "$TARGET_DIR"
    echo "tests/api-platform-tests links to the local checkout ${source_dir} (pin '${pin}' ignored)"
    report_fetched true
    exit 0
fi

if [ -z "${API_PLATFORM_TESTS_TOKEN:-}" ]; then
    if [ "$mode" = '--required' ]; then
        echo "error: API_PLATFORM_TESTS_TOKEN is not set, so spryker/api-platform-tests cannot be fetched" >&2
        exit 1
    fi

    message="API_PLATFORM_TESTS_TOKEN is not set, so spryker/api-platform-tests is not fetched"
    if [ -e "$TARGET_DIR" ]; then
        message="${message}; the existing tests/api-platform-tests is left as it is and still runs"
    else
        message="${message} and its suites are skipped"
    fi

    if [ -n "${GITHUB_ACTIONS:-}" ]; then
        echo "::warning::${message}"
    else
        echo "warning: ${message}"
    fi

    report_fetched false
    exit 0
fi

rm -rf "$TARGET_DIR"
mkdir -p "$TARGET_DIR"
cd "$TARGET_DIR"

git init -q
git fetch -q --depth 1 "https://x-access-token:${API_PLATFORM_TESTS_TOKEN}@${REPOSITORY}" "$pin"
git checkout -q --detach FETCH_HEAD

echo "tests/api-platform-tests is spryker/api-platform-tests at $(git rev-parse HEAD) (pin '${pin}')"
report_fetched true
