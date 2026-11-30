#!/usr/bin/env bash
set -euo pipefail
umask 027

if [[ ! ${SSH_ORIGINAL_COMMAND:-} =~ ^(upload|deploy)\ ([0-9a-f]{40})$ ]]; then
    echo 'Only upload <commit> and deploy <commit> are allowed.' >&2
    exit 64
fi

operation=${BASH_REMATCH[1]}
revision=${BASH_REMATCH[2]}
base=/var/www/php-console-deploy

if [[ $operation == upload ]]; then
    temporary=$(mktemp "$base/incoming/.upload.XXXXXXXX")
    trap 'rm -f "$temporary"' EXIT
    ulimit -f 524288
    cat > "$temporary"
    mv "$temporary" "$base/incoming/$revision.tar.gz"
else
    exec /usr/local/libexec/php-console-release "$revision"
fi
