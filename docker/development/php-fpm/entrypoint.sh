#!/bin/sh
set -e

if [ -f bin/console ] && [ -d vendor ]; then
    php bin/console cache:clear --no-warmup 2>/dev/null || true
fi

exec "$@"
