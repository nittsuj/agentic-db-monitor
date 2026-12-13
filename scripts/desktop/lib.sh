#!/usr/bin/env bash
# Shared checks for setup-macos.sh and setup-linux.sh. Not meant to be run on its own.

MIN_PHP="8.4.1"
# The locked nette/schema and nette/utils allow PHP up to 8.5, so 8.6 and newer are refused.
MAX_PHP_EXCLUSIVE="8.6.0"
MIN_NODE=22
PHP_EXTENSIONS=(pdo_sqlite sqlite3 mbstring openssl curl zip fileinfo tokenizer dom xml)
# Only needed to monitor a database of that kind, so a missing one is a warning, not a failure.
DRIVER_EXTENSIONS=(pdo_mysql:MySQL pdo_pgsql:PostgreSQL)

GREEN=$'\033[32m'
YELLOW=$'\033[33m'
CYAN=$'\033[36m'
RESET=$'\033[0m'

# Read by the setup script that sources this file.
# shellcheck disable=SC2034
CHECK_ONLY=0
# shellcheck disable=SC2034
SKIP_PROJECT=0
MISSING=()
OPTIONAL=()

# shellcheck disable=SC2034
parse_args() {
    for arg in "$@"; do
        case "$arg" in
            --check) CHECK_ONLY=1 ;;
            --skip-project) SKIP_PROJECT=1 ;;
            -h|--help) sed -n '2,/^set -eo/p' "$0" | sed 's/^# \{0,1\}//; /^set -eo/d; /^No -u:/d'; exit 0 ;;
            *) echo "Unknown option: $arg" >&2; exit 2 ;;
        esac
    done
}

ok()   { echo "  ${GREEN}[ok]${RESET}      $1"; }
miss() { echo "  ${YELLOW}[missing]${RESET} $1"; }
opt()  { echo "  ${YELLOW}[optional]${RESET} $1"; }
step() { echo -e "\n${CYAN}==> $1${RESET}"; }
has()  { command -v "$1" >/dev/null 2>&1; }

needs() {
    local item
    for item in "${MISSING[@]}"; do [[ "$item" == "$1" ]] && return 0; done
    return 1
}

needs_php_ext() {
    local item
    for item in "${MISSING[@]}"; do [[ "$item" == php-ext:* ]] && return 0; done
    [[ ${#OPTIONAL[@]} -gt 0 ]]
}

# True when version $1 >= version $2. Plain bash: not every macOS `sort` has -V.
version_ge() {
    local -a a b
    local i x y
    IFS=. read -ra a <<<"$1"
    IFS=. read -ra b <<<"$2"
    for i in 0 1 2; do
        x="${a[i]:-0}"; y="${b[i]:-0}"
        x="${x//[!0-9]/}"; y="${y//[!0-9]/}"
        (( ${x:-0} > ${y:-0} )) && return 0
        (( ${x:-0} < ${y:-0} )) && return 1
    done
    return 0
}

check_common_tools() {
    OPTIONAL=()
    if has php; then
        local version
        version="$(php -r 'echo PHP_VERSION;' 2>/dev/null || true)"
        if version_ge "${version%%-*}" "$MIN_PHP" && ! version_ge "${version%%-*}" "$MAX_PHP_EXCLUSIVE"; then
            ok "PHP $version"
            local modules ext
            modules="$(php -m 2>/dev/null | tr '[:upper:]' '[:lower:]')"
            for ext in "${PHP_EXTENSIONS[@]}"; do
                if ! grep -qx "$ext" <<<"$modules"; then
                    miss "PHP extension $ext"
                    MISSING+=("php-ext:$ext")
                fi
            done
            local pair
            for pair in "${DRIVER_EXTENSIONS[@]}"; do
                ext="${pair%%:*}"
                if ! grep -qx "$ext" <<<"$modules"; then
                    opt "PHP extension $ext: needed only to monitor ${pair#*:} databases"
                    OPTIONAL+=("$ext")
                fi
            done
        else
            miss "PHP $MIN_PHP up to 8.5 (found $version)"
            MISSING+=("php")
        fi
    else
        miss "PHP $MIN_PHP up to 8.5"
        MISSING+=("php")
    fi

    if has composer; then ok "Composer"; else miss "Composer"; MISSING+=("composer"); fi

    if has node; then
        local major
        major="$(node -v | sed 's/^v//; s/\..*//')"
        if (( major >= MIN_NODE )); then ok "Node.js $(node -v), npm $(npm -v 2>/dev/null || echo '?')"
        else miss "Node.js $MIN_NODE or newer (found v$major)"; MISSING+=("node"); fi
    else
        miss "Node.js $MIN_NODE or newer"
        MISSING+=("node")
    fi

    if has git; then ok "Git"; else miss "Git"; MISSING+=("git"); fi
    if has ssh; then ok "OpenSSH client (for SSH tunnels)"; else miss "OpenSSH client (only needed for databases behind SSH)"; MISSING+=("ssh"); fi
}

report_and_exit() {
    if [[ ${#MISSING[@]} -eq 0 ]]; then
        echo -e "\n${GREEN}Everything the desktop app needs is installed.${RESET}"
        if [[ ${#OPTIONAL[@]} -gt 0 ]]; then echo "${YELLOW}Optional, for some database types: ${OPTIONAL[*]}${RESET}"; fi
        exit 0
    fi
    echo -e "\n${YELLOW}Missing: ${MISSING[*]}${RESET}"
    exit 1
}

exit_if_still_missing() {
    local blocking=() item
    for item in "${MISSING[@]}"; do [[ "$item" != "ssh" ]] && blocking+=("$item"); done
    if [[ ${#blocking[@]} -gt 0 ]]; then
        echo -e "\n${YELLOW}Still missing: ${blocking[*]}. Open a new terminal (so PATH is reloaded) and run this script again.${RESET}"
        exit 1
    fi
}

prepare_project() {
    step "Preparing the project in $ROOT"
    cd "$ROOT" || exit 1
    composer install --no-interaction
    [[ -f .env ]] || cp .env.example .env
    # Only a new .env gets a key: replacing APP_KEY makes the encrypted
    # database passwords and AI API keys already saved unreadable.
    if ! grep -qE '^APP_KEY=.+' .env; then php artisan key:generate --no-interaction; fi
    [[ -f database/database.sqlite ]] || touch database/database.sqlite
    php artisan migrate --force --no-interaction
    npm ci
    npm run build
    php artisan native:install --force --no-interaction
}
