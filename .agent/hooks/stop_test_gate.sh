#!/usr/bin/env bash
php artisan test --stop-on-failure || {
  echo "BLOCKED: PHPUnit test suite failed. Fix failing tests before finishing." >&2
  exit 1
}
exit 0
