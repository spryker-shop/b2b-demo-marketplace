#!/bin/bash

# Script to uninstall marketplace-specific frontend files from B2B Marketplace
#
# The Merchant Portal build tooling (the Angular toolchain, its lint and TypeScript configurations,
# the builder itself) ships inside spryker/zed-ui as the mp-zed-ui npm workspace. B2B mode keeps
# spryker/zed-ui installed because spryker/captcha requires it, so this script only removes the npm
# scripts that drive the workspace.
#
# Do not exclude the workspace from the npm workspaces (B2B Demo Shop does, with
# "!vendor/spryker/zed-ui"): the Storybook build of this project needs esbuild at the top of
# node_modules, and only the workspace's Angular toolchain puts it there. esbuild-register declares
# esbuild as a peer dependency, and .npmrc sets legacy-peer-deps, so npm does not install it otherwise.

set -e

echo "=========================================="
echo "Uninstalling Frontend Marketplace Files"
echo "=========================================="
echo ""

echo "Cleaning up package.json..."
if [ -f "package.json" ]; then
    cat > /tmp/cleanup_package_json.py << 'PYTHON_SCRIPT'
import json


def cleanup_package_json(file_path):
    """Remove Merchant Portal scripts from package.json"""
    with open(file_path, 'r') as f:
        package_data = json.load(f)

    scripts_removed = 0
    if 'scripts' in package_data:
        scripts_to_remove = [key for key in package_data['scripts'].keys() if key.startswith('mp:')]
        for script in scripts_to_remove:
            del package_data['scripts'][script]
            scripts_removed += 1

        # Also strip the Merchant Portal steps from postinstall: "mp:update:paths" and the steps that
        # run in the mp-zed-ui workspace. They prepare the Merchant Portal build, which B2B mode does
        # not run. The remaining steps (update:config for the Zed and Yves builders) must stay: they
        # generate the tsconfig files the Zed and Yves builds read.
        postinstall_markers = ('mp:update:paths', 'mp-zed-ui')
        postinstall = package_data['scripts'].get('postinstall', '')
        steps = [step.strip() for step in postinstall.split('&&') if step.strip()]
        kept_steps = [step for step in steps if not any(marker in step for marker in postinstall_markers)]
        if len(kept_steps) != len(steps):
            if kept_steps:
                package_data['scripts']['postinstall'] = ' && '.join(kept_steps)
            else:
                del package_data['scripts']['postinstall']
            scripts_removed += 1

    with open(file_path, 'w') as f:
        json.dump(package_data, f, indent=4)
        f.write('\n')

    print(f"  ✓ Removed {scripts_removed} Merchant Portal scripts")


if __name__ == '__main__':
    cleanup_package_json('package.json')
PYTHON_SCRIPT

    python3 /tmp/cleanup_package_json.py
    rm /tmp/cleanup_package_json.py
else
    echo "  ⚠ package.json not found (skipping)"
fi
echo "✓ package.json cleaned"
echo ""

echo "=========================================="
echo "Frontend Marketplace Uninstallation Complete"
echo "=========================================="
echo ""
echo "Next steps:"
echo "  1. Review changes"
echo "  2. Run uninstall-marketplace-modules.sh to remove the marketplace packages via composer"
echo ""
