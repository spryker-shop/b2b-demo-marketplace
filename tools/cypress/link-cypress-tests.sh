#!/usr/bin/env bash
# Links tests/cypress-tests to the Composer-installed spryker/cypress-tests package.
# Run by the Composer post-install/post-update scripts. CI does not use it: it checks out the locked commit itself.
set -euo pipefail

cd "$(dirname "$0")/../.."

PACKAGE_PATH="vendor/spryker/cypress-tests"
LINK_PATH="tests/cypress-tests"

# A --no-dev install has no cypress-tests package to link.
if [ ! -d "${PACKAGE_PATH}" ]; then
    exit 0
fi

if [ -e "${LINK_PATH}" ] && [ ! -L "${LINK_PATH}" ]; then
    echo "WARNING: ${LINK_PATH} is a directory left over from the former composer-installers-extender setup, so it is NOT updated with ${PACKAGE_PATH}. Remove it and re-run 'composer install' to link the installed package." >&2
    exit 0
fi

ln -sfn "../${PACKAGE_PATH}" "${LINK_PATH}"
