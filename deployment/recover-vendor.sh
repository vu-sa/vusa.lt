#!/bin/sh
set -eu

cd "${1:?Usage: recover-vendor.sh SITE_DIR}"

if [ -f vendor/autoload.php ]; then
    exit 0
fi

if [ -f vendor.new/vendor/autoload.php ] && [ -s vendor.new/commit ] \
    && git checkout --detach --force "$(cat vendor.new/commit)"; then
    vendor_source=vendor.new/vendor
elif [ -f vendor.old/autoload.php ] && [ -s storage/framework/vendor-old-commit ] \
    && git checkout --detach --force "$(cat storage/framework/vendor-old-commit)"; then
    vendor_source=vendor.old
else
    echo 'Cannot recover vendor: no usable vendor directory with a matching commit.' >&2
    exit 1
fi

rm -rf vendor
rm -f bootstrap/cache/*.php
mv "$vendor_source" vendor
