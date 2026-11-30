#!/usr/bin/env bash
set -Eeuo pipefail

release_id=${1:?A release identifier is required.}
if [[ ! "$release_id" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]; then
    echo 'Invalid release identifier.' >&2
    exit 1
fi

base=/var/www/cabinet
upload="$base/incoming/$release_id"
release="$base/releases/$release_id"
link="$base/.current-$release_id"
previous=''
switched=false

exec 9> "$base/.deploy.lock"
flock -w 180 9

finish() {
    local status=$?
    trap - EXIT
    if (( status != 0 )) && [[ "$switched" == true ]]; then
        echo 'Deployment failed; restoring the previous release.' >&2
        ln -s "$previous" "$link"
        mv -Tf "$link" "$base/current"
        echo "Restored $previous" >&2
    fi
    exit "$status"
}
trap finish EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
trap 'exit 129' HUP

if [[ ! -L "$base/current" ]]; then
    echo 'An initial release must be active before automatic deployments.' >&2
    exit 1
fi
previous=$(readlink -f "$base/current")
if [[ "$previous" != "$base/releases/"* || ! -f "$previous/public/index.php" ]]; then
    echo 'The current release target is invalid.' >&2
    exit 1
fi

cd "$upload"
sha256sum --check --status cabinet.tar.gz.sha256
mkdir "$release"
tar -xzf cabinet.tar.gz --no-same-owner -C "$release"
test -f "$release/public/index.php"
test -f "$release/vendor/autoload.php"

ln -s "$base/shared/.env" "$release/.env"
ln -s "$base/shared/storage" "$release/storage"
php8.4 /usr/local/bin/composer check-platform-reqs --no-dev --working-dir="$release"

ln -s "$release" "$link"
mv -Tf "$link" "$base/current"
switched=true

healthy=false
for attempt in {1..8}; do
    # PHP variables must reach the interpreter unchanged.
    # shellcheck disable=SC2016
    if curl --fail --silent --show-error --max-time 10 \
        --resolve cabinet.jojojackson.online:443:127.0.0.1 \
        https://cabinet.jojojackson.online/api/v1/products \
        | php8.4 -r '
            $body = json_decode(stream_get_contents(STDIN), true);
            exit(is_array($body)
                && isset($body["data"], $body["meta"]["total"])
                && is_array($body["data"]) ? 0 : 1);
        '; then
        healthy=true
        break
    fi
    echo "Health check attempt $attempt failed." >&2
    sleep 3
done

if [[ "$healthy" != true ]]; then
    exit 1
fi

switched=false
rm -f -- "$upload/cabinet.tar.gz" "$upload/cabinet.tar.gz.sha256" "$upload/release.sh" || true
rmdir "$upload" || true
echo "Deployed $release_id to https://cabinet.jojojackson.online"
