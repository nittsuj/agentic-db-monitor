#!/usr/bin/env bash
# Installs what the Agentic DB Monitor desktop app (NativePHP) needs on macOS,
# then prepares the project so `composer native:dev` and `composer native:build:mac` work.
#
# Checks first and only installs what is missing:
#   - Xcode Command Line Tools (git, and the codesign/hdiutil tools electron-builder uses for .dmg)
#   - Homebrew
#   - PHP 8.4 (Homebrew php@8.4) with the extensions the app uses, and Composer
#   - Node.js 22+ and npm
#   - OpenSSH client (ships with macOS; used for SSH tunnels)
# Then, unless --skip-project is given: composer install, npm ci, .env, app key,
# SQLite database, migrations, frontend build and the Electron project (native:install).
#
# Usage:
#   bash scripts/desktop/setup-macos.sh --check        # report only
#   bash scripts/desktop/setup-macos.sh                # install and prepare the project
#   bash scripts/desktop/setup-macos.sh --skip-project # install tools only
# No -u: macOS ships bash 3.2, where an empty array counts as unbound.
set -eo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
# shellcheck source=scripts/desktop/lib.sh
source "$ROOT/scripts/desktop/lib.sh"

parse_args "$@"

if [[ "$(uname -s)" != "Darwin" ]]; then
    echo "This script is for macOS. Use setup-linux.sh or setup-windows.ps1 instead." >&2
    exit 1
fi

check_xcode() {
    if xcode-select -p >/dev/null 2>&1; then ok "Xcode Command Line Tools"; else miss "Xcode Command Line Tools"; MISSING+=("xcode"); fi
}

check_brew() {
    if has brew; then ok "Homebrew"; else miss "Homebrew"; MISSING+=("brew"); fi
}

step "Checking tools"
MISSING=()
check_xcode
check_brew
check_common_tools

if [[ "$CHECK_ONLY" == "1" ]]; then
    report_and_exit
fi

if [[ ${#MISSING[@]} -gt 0 || ${#OPTIONAL[@]} -gt 0 ]]; then
    step "Installing missing tools"

    if needs xcode; then
        echo "  starting the Xcode Command Line Tools installer; finish it in the dialog, then run this script again."
        xcode-select --install || true
        exit 1
    fi

    if needs brew; then
        /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
        # Apple silicon installs to /opt/homebrew, Intel to /usr/local.
        if [[ -x /opt/homebrew/bin/brew ]]; then eval "$(/opt/homebrew/bin/brew shellenv)"; else eval "$(/usr/local/bin/brew shellenv)"; fi
    fi

    # Composer first: its formula depends on the unversioned php, which would
    # otherwise be linked over the pinned version below.
    if needs composer; then brew install composer; fi
    # Homebrew's php is built with pdo_mysql, pdo_pgsql and pdo_sqlite. Pinned to
    # php@8.4: the unversioned formula moves to the newest PHP (8.6 by now),
    # which the locked dependencies refuse.
    if needs php || needs_php_ext || needs composer; then
        brew install php@8.4
        # Put php@8.4 on PATH in place of a newer brew php, if one is linked.
        brew unlink php >/dev/null 2>&1 || true
        brew link --overwrite --force php@8.4
    fi
    if needs node; then brew install node@22 && brew link --overwrite --force node@22; fi
    if needs git; then brew install git; fi
    if needs ssh; then brew install openssh; fi

    hash -r
    step "Checking again"
    MISSING=()
    check_xcode
    check_brew
    check_common_tools
    exit_if_still_missing
fi

if [[ "$SKIP_PROJECT" == "1" ]]; then
    echo -e "\n${GREEN}Tools are ready.${RESET}"
    exit 0
fi

prepare_project
echo -e "\n${GREEN}Done.${RESET} Run the desktop app with:  composer native:dev"
echo "Build a macOS installer with:      composer native:build:mac   (Apple silicon)"
echo "                                   composer native:build:mac-intel"
