#!/usr/bin/env bash
FILE="$1"
case "$FILE" in
  .env|.env.production|render.yaml|database/migrations/*)
    echo "BLOCKED: Protected path ($FILE). Request explicit approval first." >&2
    exit 2
    ;;
esac
exit 0
