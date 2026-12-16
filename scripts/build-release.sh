#!/bin/sh
set -eu

root=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
staging=$(mktemp -d)
trap 'rm -rf "$staging"' EXIT

cp -R "$root/QuickMailboxSync" "$staging/"
cp "$root/README.md" "$root/LICENSE" "$root/CHANGELOG.md" "$staging/QuickMailboxSync/"
(
    cd "$staging"
    zip -qr quick-mailbox-sync.zip QuickMailboxSync
)
mkdir -p "$root/dist"
mv "$staging/quick-mailbox-sync.zip" "$root/dist/quick-mailbox-sync.zip"
printf '%s\n' "$root/dist/quick-mailbox-sync.zip"
