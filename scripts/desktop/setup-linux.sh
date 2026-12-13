#!/usr/bin/env bash
# Installs what the Agentic DB Monitor desktop app (NativePHP) needs on Linux,
# then prepares the project so `composer native:dev` and `composer native:build:linux` work.
#
# Supports apt (Debian, Ubuntu, Mint), dnf (Fedora, RHEL) and pacman (Arch, Manjaro).
# Checks first and only installs what is missing:
#   - PHP 8.3+ with the extensions the app uses, and Composer
#     (from the distribution when it is new enough, otherwise from php.new)
#   - Node.js 22+ and npm (from NodeSource when the distribution's is too old)
#   - Git, curl, unzip, OpenSSH client (used for SSH tunnels)
#   - Electron's runtime libraries (GTK 3, NSS, ALSA, GBM, libnotify, XScrnSaver)
#   - libfuse2, to run the AppImage, and fakeroot/dpkg/rpm to build .deb/.rpm packages
# Then, unless --skip-project is given: composer install, npm ci, .env, app key,
# SQLite database, migrations, frontend build and the Electron project (native:install).
#
# Usage:
#   bash scripts/desktop/setup-linux.sh --check        # report only
#   bash scripts/desktop/setup-linux.sh                # install and prepare the project
#   bash scripts/desktop/setup-linux.sh --skip-project # install tools only
# No -u: macOS ships bash 3.2, where an empty array counts as unbound.
set -eo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
# shellcheck source=scripts/desktop/lib.sh
source "$ROOT/scripts/desktop/lib.sh"

parse_args "$@"

if [[ "$(uname -s)" != "Linux" ]]; then
    echo "This script is for Linux. Use setup-macos.sh or setup-windows.ps1 instead." >&2
    exit 1
fi

SUDO=""
if [[ "$(id -u)" != "0" ]]; then SUDO="sudo"; fi

if has apt-get; then PM="apt"
elif has dnf; then PM="dnf"
elif has pacman; then PM="pacman"
else PM=""; fi

# Electron and AppImage runtime libraries, plus packaging tools, per package
# manager. Worked out at every check, not once: on a fresh system the apt
# lists only exist after the install step has run apt-get update.
# Ubuntu 24.04 and Debian 13 renamed some libraries with a t64 suffix (the
# 64-bit time_t transition); ask for whichever name this release knows.
apt_t64() {
    if apt-cache show "$1t64" >/dev/null 2>&1 || dpkg-query -W "$1t64" >/dev/null 2>&1; then
        echo "$1t64"
    else
        echo "$1"
    fi
}

set_system_packages() {
    case "$PM" in
        apt)
            SYSTEM_PKGS=(git curl unzip ca-certificates openssh-client "$(apt_t64 libgtk-3-0)" libnss3 libxss1 "$(apt_t64 libasound2)" libgbm1 libnotify4 libxtst6 libsecret-1-0 xdg-utils "$(apt_t64 libfuse2)" fakeroot dpkg rpm)
            ;;
        dnf)
            SYSTEM_PKGS=(git curl unzip ca-certificates openssh-clients gtk3 nss libXScrnSaver alsa-lib mesa-libgbm libnotify libXtst libsecret xdg-utils fuse-libs fakeroot dpkg rpm-build)
            ;;
        pacman)
            SYSTEM_PKGS=(git curl unzip ca-certificates openssh gtk3 nss libxss alsa-lib mesa libnotify libxtst libsecret xdg-utils fuse2 fakeroot dpkg rpm-tools)
            ;;
        *)
            SYSTEM_PKGS=()
            ;;
    esac
}

pkg_installed() {
    case "$PM" in
        # No pipe into grep -q: with pipefail, grep quitting early can fail the check for an installed package.
        apt) [[ "$(dpkg-query -W -f='${Status}' "$1" 2>/dev/null)" == "install ok installed" ]] ;;
        dnf) rpm -q "$1" >/dev/null 2>&1 ;;
        pacman) pacman -Qi "$1" >/dev/null 2>&1 ;;
        *) return 0 ;;
    esac
}

MISSING_PKGS=()
check_system_packages() {
    MISSING_PKGS=()
    set_system_packages
    if [[ -z "$PM" ]]; then
        miss "a supported package manager (apt, dnf or pacman); install Electron's libraries by hand"
        return
    fi
    local pkg
    for pkg in "${SYSTEM_PKGS[@]}"; do
        pkg_installed "$pkg" || MISSING_PKGS+=("$pkg")
    done
    if [[ ${#MISSING_PKGS[@]} -eq 0 ]]; then ok "System libraries for Electron, AppImage and packaging ($PM)"
    else miss "System packages: ${MISSING_PKGS[*]}"; MISSING+=("system-packages"); fi
}

install_system_packages() {
    [[ ${#MISSING_PKGS[@]} -eq 0 ]] && return
    case "$PM" in
        apt) $SUDO apt-get update && $SUDO apt-get install -y "${MISSING_PKGS[@]}" ;;
        dnf) $SUDO dnf install -y "${MISSING_PKGS[@]}" ;;
        pacman) $SUDO pacman -Sy --needed --noconfirm "${MISSING_PKGS[@]}" ;;
    esac
}

# The distribution's PHP is used when it is 8.3 or newer; otherwise php.new
# installs a current PHP with Composer for this user.
install_php() {
    local candidate=""
    case "$PM" in
        apt) candidate="$(apt-cache policy php-cli 2>/dev/null | awk '/Candidate:/ {print $2}' | sed 's/^[0-9]*://; s/[+~-].*//')" ;;
        dnf) candidate="$(dnf info php-cli 2>/dev/null | awk -F': ' '/^Version/ {print $2; exit}')" ;;
        pacman) candidate="$(pacman -Si php 2>/dev/null | awk -F': ' '/^Version/ {print $2}' | sed 's/-.*//')" ;;
    esac

    if [[ -n "$candidate" ]] && version_ge "$candidate" "$MIN_PHP"; then
        echo "  installing PHP $candidate from $PM..."
        case "$PM" in
            apt) $SUDO apt-get install -y php-cli php-sqlite3 php-mysql php-pgsql php-mbstring php-curl php-zip php-xml php-intl php-bcmath composer ;;
            dnf) $SUDO dnf install -y php-cli php-pdo php-mysqlnd php-pgsql php-mbstring php-xml php-intl php-bcmath php-process composer ;;
            # Arch ships the extensions with php but leaves some disabled in php.ini.
            pacman)
                $SUDO pacman -S --needed --noconfirm php php-sqlite php-pgsql composer
                for ext in pdo_sqlite sqlite3 pdo_mysql pdo_pgsql zip iconv; do
                    $SUDO sed -i "s/^;extension=${ext}$/extension=${ext}/" /etc/php/php.ini
                done
                ;;
        esac
    else
        echo "  the $PM PHP is older than $MIN_PHP; installing PHP 8.4 and Composer with php.new..."
        /bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.4)"
        export PATH="$HOME/.config/herd-lite/bin:$PATH"
    fi
}

install_node() {
    local candidate=""
    case "$PM" in
        apt) candidate="$(apt-cache policy nodejs 2>/dev/null | awk '/Candidate:/ {print $2}' | sed 's/^[0-9]*://; s/\..*//')" ;;
        dnf) candidate="$(dnf info nodejs 2>/dev/null | awk -F': ' '/^Version/ {print $2; exit}' | sed 's/^[0-9]*://; s/\..*//')" ;;
        pacman) candidate="$(pacman -Si nodejs 2>/dev/null | awk -F': ' '/^Version/ {print $2}' | sed 's/\..*//')" ;;
    esac

    if [[ "$candidate" =~ ^[0-9]+$ ]] && (( candidate >= MIN_NODE )); then
        case "$PM" in
            apt) $SUDO apt-get install -y nodejs npm ;;
            dnf) $SUDO dnf install -y nodejs npm ;;
            pacman) $SUDO pacman -S --needed --noconfirm nodejs npm ;;
        esac
    else
        echo "  the $PM Node.js is older than $MIN_NODE; adding the NodeSource 22.x repository..."
        case "$PM" in
            apt) curl -fsSL https://deb.nodesource.com/setup_22.x | $SUDO -E bash - && $SUDO apt-get install -y nodejs ;;
            dnf) curl -fsSL https://rpm.nodesource.com/setup_22.x | $SUDO bash - && $SUDO dnf install -y nodejs ;;
            *) echo "  install Node.js $MIN_NODE+ by hand (for example with nvm), then run this script again." >&2; exit 1 ;;
        esac
    fi
}

check_all() {
    MISSING=()
    check_common_tools
    check_system_packages
}

step "Checking tools"
check_all

if [[ "$CHECK_ONLY" == "1" ]]; then
    report_and_exit
fi

if [[ ${#MISSING[@]} -gt 0 || ${#OPTIONAL[@]} -gt 0 ]]; then
    step "Installing missing tools"
    if [[ -z "$PM" ]]; then
        echo "No apt, dnf or pacman found. Install the items marked missing by hand." >&2
        exit 1
    fi
    install_system_packages
    if needs php || needs_php_ext || needs composer; then install_php; fi
    if needs node; then install_node; fi

    hash -r
    step "Checking again"
    check_all
    exit_if_still_missing
fi

if [[ "$SKIP_PROJECT" == "1" ]]; then
    echo -e "\n${GREEN}Tools are ready.${RESET}"
    exit 0
fi

prepare_project
echo -e "\n${GREEN}Done.${RESET} Run the desktop app with:  composer native:dev"
echo "Build an AppImage and .deb with:   composer native:build:linux"
