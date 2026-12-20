#!/usr/bin/env bash

# Creates an application from skeleton/spider-app against this checkout of the
# framework and proves the package boundary: the post-create step writes .env,
# the HTTP and console entry points run with a read-only vendor/ directory,
# nothing is written into vendor/, and a framework update leaves application
# files unchanged.

set -euo pipefail

repo_root=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
work_dir=$(mktemp -d)
server_pid=''
cleanup() {
    if [[ -n "$server_pid" ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    chmod -R u+w "$work_dir" 2>/dev/null || true
    rm -rf -- "$work_dir"
}
trap cleanup EXIT

package_dir="$work_dir/package"
app_dir="$work_dir/app"
mkdir "$package_dir"
git -C "$repo_root" archive HEAD | tar -xf - -C "$package_dir"
cp -R "$repo_root/skeleton/spider-app" "$app_dir"
rm -rf "$app_dir/vendor" "$app_dir/.env"

cd "$app_dir"
composer config repositories.framework \
    '{"type":"path","url":"../package","options":{"symlink":false,"versions":{"yeoblyv/spider":"1.0.0"}}}'
composer update --no-dev --no-interaction --prefer-dist
composer run-script post-create-project-cmd

if ! grep -Eq '^APP_KEY=[A-Za-z0-9+/]{43}=$' .env; then
    echo 'The post-create step did not write a 32-byte APP_KEY to .env.' >&2
    exit 1
fi

# Runtime state lives outside vendor/; make vendor/ read-only to prove it.
chmod -R a-w vendor
stamp="$work_dir/stamp"
touch "$stamp"
sleep 1

php bin/spider route:cache
php bin/spider route:clear

port=$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0"); $n = stream_socket_get_name($s, false); fclose($s); echo substr($n, strrpos($n, ":") + 1);')
APP_ENV=prod APP_DEBUG=false LOG_LEVEL=warning php -S "127.0.0.1:$port" -t Public Public/index.php >"$work_dir/server.log" 2>&1 &
server_pid=$!
for _ in $(seq 1 50); do
    if curl -s -o /dev/null "http://127.0.0.1:$port/api/v1/health"; then
        break
    fi
    sleep 0.2
done
status=$(curl -s -o "$work_dir/health.json" -w '%{http_code}' "http://127.0.0.1:$port/api/v1/health")
kill "$server_pid"
wait "$server_pid" 2>/dev/null || true
server_pid=''
if [[ "$status" != 200 ]]; then
    echo "GET /api/v1/health returned $status." >&2
    cat "$work_dir/server.log" >&2
    exit 1
fi

if [[ -n "$(find vendor -newer "$stamp" -print -quit)" ]]; then
    echo 'Something was written into vendor/ at runtime.' >&2
    find vendor -newer "$stamp" >&2
    exit 1
fi

checksum() {
    find Private/App Private/Configs .env -type f -print0 | sort -z | xargs -0 cat | php -r 'echo hash("sha256", stream_get_contents(STDIN));'
}
before=$(checksum)
chmod -R u+w vendor
composer update yeoblyv/spider --no-dev --no-interaction --prefer-dist
after=$(checksum)
if [[ "$before" != "$after" ]]; then
    echo 'Application files changed during a framework update.' >&2
    exit 1
fi

echo 'Skeleton create-project check passed.'
