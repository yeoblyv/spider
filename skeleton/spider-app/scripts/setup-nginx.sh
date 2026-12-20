#!/usr/bin/env bash
# Temporary: superseded by spin once it ships.
#
# Renders deploy/nginx/spider.conf.template for the local machine and
# installs it into nginx's own configuration directory. The rendered file
# is never part of this repository - only the template is.
#
# Usage:
#   scripts/setup-nginx.sh [domain] [port]
#
# Examples:
#   scripts/setup-nginx.sh                 # spider.test on port 80
#   scripts/setup-nginx.sh spider.local 8080
#
# Optional environment overrides, for setups the auto-detection misses:
#   PHP_FPM_SOCK   fastcgi_pass target, e.g. unix:/path/to.sock or 127.0.0.1:9000
#   NGINX_CONF_DIR directory nginx auto-includes server blocks from

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TEMPLATE="${PROJECT_ROOT}/deploy/nginx/spider.conf.template"

DOMAIN="${1:-spider.test}"
PORT="${2:-80}"

if [[ ! -f "${TEMPLATE}" ]]; then
    echo "Template not found: ${TEMPLATE}" >&2
    exit 1
fi

if [[ -z "${NGINX_CONF_DIR:-}" ]]; then
    if command -v brew >/dev/null 2>&1; then
        NGINX_CONF_DIR="$(brew --prefix)/etc/nginx/servers"
        LOG_DIR="$(brew --prefix)/var/log/nginx"
    elif [[ -d /etc/nginx/conf.d ]]; then
        NGINX_CONF_DIR="/etc/nginx/conf.d"
        LOG_DIR="/var/log/nginx"
    else
        echo "Could not locate an nginx configuration directory automatically." >&2
        echo "Set NGINX_CONF_DIR yourself and re-run, e.g.:" >&2
        echo "  NGINX_CONF_DIR=/path/to/nginx/servers scripts/setup-nginx.sh" >&2
        exit 1
    fi
else
    LOG_DIR="${LOG_DIR:-/var/log/nginx}"
fi
mkdir -p "${NGINX_CONF_DIR}"

if [[ -z "${PHP_FPM_SOCK:-}" ]]; then
    if command -v brew >/dev/null 2>&1; then
        CANDIDATE="$(brew --prefix)/var/run/php-fpm.sock"
        # A guessed path is worthless if nothing is actually listening on it -
        # verify it is a live socket before trusting it.
        [[ -S "${CANDIDATE}" ]] || CANDIDATE=""
    else
        CANDIDATE="$(find /run/php -maxdepth 1 -name '*.sock' 2>/dev/null | head -1)"
    fi
    if [[ -n "${CANDIDATE}" ]]; then
        PHP_FPM_SOCK="unix:${CANDIDATE}"
    else
        PHP_FPM_SOCK="127.0.0.1:9000"
        echo "Warning: no live PHP-FPM socket found, falling back to ${PHP_FPM_SOCK}." >&2
        echo "Check 'brew services list' and php-fpm's www.conf 'listen' directive," >&2
        echo "or override with: PHP_FPM_SOCK=unix:/path/to.sock scripts/setup-nginx.sh" >&2
    fi
elif [[ "${PHP_FPM_SOCK}" != unix:* && "${PHP_FPM_SOCK}" != *:* ]]; then
    PHP_FPM_SOCK="unix:${PHP_FPM_SOCK}"
fi

OUT_FILE="${NGINX_CONF_DIR}/${DOMAIN}.conf"

sed \
    -e "s|{{SERVER_NAME}}|${DOMAIN}|g" \
    -e "s|{{HTTP_PORT}}|${PORT}|g" \
    -e "s|{{PROJECT_ROOT}}|${PROJECT_ROOT}|g" \
    -e "s|{{ACCESS_LOG}}|${LOG_DIR}/${DOMAIN}-access.log|g" \
    -e "s|{{ERROR_LOG}}|${LOG_DIR}/${DOMAIN}-error.log|g" \
    -e "s|{{FASTCGI_PASS}}|${PHP_FPM_SOCK}|g" \
    "${TEMPLATE}" > "${OUT_FILE}"

echo "Wrote ${OUT_FILE}"

if [[ -f /etc/hosts ]] && ! grep -qs "127\.0\.0\.1[[:space:]]\+${DOMAIN}" /etc/hosts; then
    echo "${DOMAIN} is not in /etc/hosts yet. Add it with:"
    echo "  echo '127.0.0.1 ${DOMAIN}' | sudo tee -a /etc/hosts"
fi

if command -v nginx >/dev/null 2>&1; then
    nginx -t
    echo "Config is valid. Reload nginx with:"
    if command -v brew >/dev/null 2>&1; then
        if [[ "${PORT}" -lt 1024 ]]; then
            echo "  sudo brew services restart nginx   # port ${PORT} is privileged, needs root"
        else
            echo "  brew services restart nginx"
        fi
    else
        echo "  sudo nginx -s reload"
    fi
fi
