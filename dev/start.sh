#!/usr/bin/env bash
# Starts the local environment of CommonSight in one step (doc/DEVELOPMENT.md): web server with the frontend, PHP
# backend and scheduler.
#
#   ./dev/start.sh [port] [--deploy] [--data]
#
#   port       port of the web server (remembered in dev/.env, default 8090)
#   --deploy   build frontend and backend from the working tree and install them as a new release;
#              done anyway when no release is installed yet
#   --data     fetch all layers now instead of waiting for the scheduler; done anyway on the first start
#
# Stop it with ./dev/dev.sh down; the other commands are in ./dev/dev.sh.

set -euo pipefail

readonly DEV="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

port=""
deploy=false
data=false
for arg in "$@"; do
    case "$arg" in
        --deploy) deploy=true ;;
        --data) data=true ;;
        -h | --help) sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) [[ "$arg" =~ ^[0-9]+$ && -z "$port" ]] || { sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//' >&2; exit 1; }
           port="$arg" ;;
    esac
done

command -v docker >/dev/null || { printf '✗ docker not found (doc/DEVELOPMENT.md, requirements)\n' >&2; exit 1; }

# Without a release the web server has nothing to deliver: the first start builds and installs one and fills it with data.
if [[ ! -e "$DEV/run/commonsight/current" ]]; then
    deploy=true
    data=true
fi

"$DEV/dev.sh" up $port
if $deploy; then "$DEV/dev.sh" deploy; fi
if $data; then
    printf '→ Fetching all layers\n'
    # A source that is down fails its layer, not the start: the state is shown below.
    "$DEV/dev.sh" update-data || printf '→ Some layers could not be fetched (./dev/dev.sh status)\n'
fi

printf '→ CommonSight: http://localhost:%s/\n' "$(sed -n 's/^CS_HTTP_PORT=//p' "$DEV/.env" 2>/dev/null | grep . || echo 8090)"
