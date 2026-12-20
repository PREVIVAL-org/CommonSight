#!/usr/bin/env bash
# Packs the WoltLab package of the integration woltlab-thread (forum-package/) into the archive the forum's
# administrator installs (ACP: Pakete > Paket installieren):
#
#   plugins/integrations/woltlab-thread/tools/build-forum-package.sh   writes build/woltlab-thread/org.commonsight.woltlab.thread.tar
#
# The package is not part of the CommonSight release: it runs in the forum, not in CommonSight.

set -euo pipefail

readonly PLUGIN="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
readonly ROOT="$(cd "$PLUGIN/../../.." && pwd)"
readonly SOURCE="$PLUGIN/forum-package"
readonly TARGET="$ROOT/build/woltlab-thread"
readonly WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# Owner 0 for every entry, so the archive does not carry the builder's account.
pack() { tar --owner=0 --group=0 --numeric-owner --format=ustar -cf "$@"; }
# The entries of a files archive without "./" in front, as the forum installs them under their names.
pack_dir() { pack "$1" -C "$2" $(ls -A "$2"); }

pack_dir "$WORK/files.tar" "$SOURCE/files"
pack_dir "$WORK/files_wbb.tar" "$SOURCE/files_wbb"
cp -a "$SOURCE/package.xml" "$SOURCE/option.xml" "$SOURCE/fileDelete.xml" "$SOURCE/language" "$WORK/"

mkdir -p "$TARGET"
pack "$TARGET/org.commonsight.woltlab.thread.tar" -C "$WORK" package.xml option.xml fileDelete.xml language files.tar files_wbb.tar
echo "$TARGET/org.commonsight.woltlab.thread.tar"
