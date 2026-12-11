#!/usr/bin/env bash
set -euo pipefail

# Print only the host path, so test account credentials stay in the runner's private directory.
fixture_dir="$(mktemp -d "${RUNNER_TEMP:?}/kolabriva-fixture-XXXXXXXX")"
docker compose run --rm --no-deps --user "$(id -u):$(id -g)" -e APP_ENV=testing \
  -v "$PWD/tests/load:/qa:ro" -v "$fixture_dir:/qa-results" \
  migrate php -d sys_temp_dir=/qa-results /qa/prepare.php "$@" >&2
fixture="$(find "$fixture_dir" -maxdepth 1 -type f -name 'kolabriva-qa-*' -print -quit)"
test -s "$fixture"
printf '%s\n' "$fixture"
