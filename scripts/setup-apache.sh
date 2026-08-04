#!/usr/bin/env bash
# Temporary: superseded by spin once it ships.
#
# Renders deploy/apache/spider.conf.template for the local machine and
# wires it into the local Apache installation. The rendered virtual host is
# never part of this repository - only the template is.
#
# Usage:
#   scripts/setup-apache.sh [domain] [port]
#
# Examples:
#   scripts/setup-apache.sh                 # spider.test on port 80
#   scripts/setup-apache.sh spider.local 8080

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
TEMPLATE="${PROJECT_ROOT}/deploy/apache/spider.conf.template"

DOMAIN="${1:-spider.test}"
PORT="${2:-80}"

if [[ ! -f "${TEMPLATE}" ]]; then
    echo "Template not found: ${TEMPLATE}" >&2
    exit 1
fi

if command -v brew >/dev/null 2>&1; then
    LOG_DIR="$(brew --prefix)/var/log/httpd"
elif [[ -d /var/log/apache2 ]]; then
    LOG_DIR="/var/log/apache2"
else
    LOG_DIR="/var/log/httpd"
fi

RENDERED="$(mktemp)"
sed \
    -e "s|{{SERVER_NAME}}|${DOMAIN}|g" \
    -e "s|{{HTTP_PORT}}|${PORT}|g" \
    -e "s|{{PROJECT_ROOT}}|${PROJECT_ROOT}|g" \
    -e "s|{{ACCESS_LOG}}|${LOG_DIR}/${DOMAIN}-access.log|g" \
    -e "s|{{ERROR_LOG}}|${LOG_DIR}/${DOMAIN}-error.log|g" \
    "${TEMPLATE}" > "${RENDERED}"

MARKER="# --- spider: ${DOMAIN} ---"

if command -v brew >/dev/null 2>&1; then
    VHOSTS_FILE="$(brew --prefix)/etc/httpd/extra/httpd-vhosts.conf"
    if [[ -f "${VHOSTS_FILE}" ]] && ! grep -qs "${MARKER}" "${VHOSTS_FILE}"; then
        { echo ""; echo "${MARKER}"; cat "${RENDERED}"; } >> "${VHOSTS_FILE}"
        echo "Appended the virtual host to ${VHOSTS_FILE}"
    else
        echo "Wrote the virtual host to ${RENDERED}"
        echo "Append it to ${VHOSTS_FILE} yourself, or set VHOSTS_FILE and re-run."
    fi
    echo "Make sure httpd.conf includes that file (uncomment the matching 'Include .../extra/httpd-vhosts.conf' line) and that mod_rewrite is enabled."
    echo "Then restart Apache with: sudo brew services restart httpd"
elif [[ -d /etc/apache2/sites-available ]]; then
    OUT_FILE="/etc/apache2/sites-available/${DOMAIN}.conf"
    cp "${RENDERED}" "${OUT_FILE}"
    echo "Wrote ${OUT_FILE}"
    echo "Enable it with: sudo a2ensite ${DOMAIN} && sudo systemctl reload apache2"
else
    echo "Rendered virtual host is at ${RENDERED}"
    echo "Include it from your Apache configuration manually."
fi

if [[ -f /etc/hosts ]] && ! grep -qs "127\.0\.0\.1[[:space:]]\+${DOMAIN}" /etc/hosts; then
    echo "${DOMAIN} is not in /etc/hosts yet. Add it with:"
    echo "  echo '127.0.0.1 ${DOMAIN}' | sudo tee -a /etc/hosts"
fi
