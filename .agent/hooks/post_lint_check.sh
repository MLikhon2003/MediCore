#!/usr/bin/env bash
FILE="$1"
if [[ "$FILE" == *.php ]]; then
  php -l "$FILE" >/dev/null || exit 1
  ./vendor/bin/pint --test "$FILE" || exit 1
fi
exit 0
