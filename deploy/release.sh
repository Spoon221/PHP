#!/usr/bin/env bash
set -euo pipefail
umask 027

revision=${1:-}
[[ $revision =~ ^[0-9a-f]{40}$ ]] || exit 64
base=/var/www/php-console-deploy
legacy=/var/www/php-console
release="$base/releases/$revision"
archive="$base/incoming/$revision.tar.gz"
domain=php-ipogorenko.178-72-166-157.sslip.io
exec 9> "$base/deploy.lock"
flock -w 300 9
test -f "$archive"
previous=$(readlink -f "$base/current")

if [[ $previous == "$release" ]]; then
    echo "Commit $revision is already deployed."
    exit 0
fi
if [[ -e $release ]]; then
    mv "$release" "$base/releases/failed-$revision-$(date -u +%Y%m%dT%H%M%SZ)-$$"
fi

mkdir "$release"
python3 - "$archive" "$release" <<'PY'
import sys
import tarfile
with tarfile.open(sys.argv[1], 'r:gz') as archive:
    archive.extractall(sys.argv[2], filter='data')
PY
test -f "$release/vendor/autoload.php"
test -f "$release/public/build/manifest.json"
test ! -e "$release/.env"
test ! -e "$release/storage"
ln -s "$legacy/.env" "$release/.env"
ln -s "$legacy/storage" "$release/storage"
mkdir -p "$release/bootstrap/cache"
chmod 2770 "$release/bootstrap/cache"
printf '%s\n' "$revision" > "$release/REVISION"

php -r '$source = new SQLite3($argv[1], SQLITE3_OPEN_READONLY); $backup = new SQLite3($argv[2]); if (!$source->backup($backup)) { exit(1); }' \
    "$legacy/database/database.sqlite" "$base/backups/$(date -u +%Y%m%dT%H%M%SZ)-$revision.sqlite"

cd "$release"
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction

ln -sfn "$release" "$base/current.next"
mv -Tf "$base/current.next" "$base/current"
rollback() {
    ln -sfn "$previous" "$base/current.rollback"
    mv -Tf "$base/current.rollback" "$base/current"
    sudo /usr/bin/systemctl reload php8.5-fpm
    echo 'Health check failed; previous application release restored. Database backup retained.' >&2
}
if ! sudo /usr/bin/systemctl reload php8.5-fpm; then
    rollback
    exit 1
fi
if ! curl --fail --silent --show-error --retry 4 --retry-delay 2 --retry-all-errors \
    --max-time 15 --resolve "$domain:443:127.0.0.1" "https://$domain/up" > /dev/null; then
    rollback
    exit 1
fi
if ! curl --fail --silent --show-error --max-time 15 \
    --resolve "$domain:443:127.0.0.1" "https://$domain/login" > /dev/null; then
    rollback
    exit 1
fi
rm -f "$archive"
echo "Deployed $revision to https://$domain/"
