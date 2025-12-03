#!/usr/bin/env sh
# Run Pa11y for all public pages and save JSON results to logs/
# Usage: PA11Y_TIMEOUT=120000 ./scripts/run-all-pa11y.sh

: "${PA11Y_TIMEOUT:=120000}"

PAGES="index.php login.php signup.php verify.php reset-password.php dashboard.php tasks.php projects.php profile.php"

set -eu

mkdir -p logs

for page in $PAGES; do
  name=$(echo "$page" | sed 's/\.php$//')
  echo "Running Pa11y for $page (timeout=${PA11Y_TIMEOUT}ms) -> logs/pa11y-${name}.json"
  docker compose run --rm -e PA11Y_TIMEOUT="$PA11Y_TIMEOUT" tests sh -c "run-pa11y http://web/$page > /app/logs/pa11y-${name}.json || true"
done

echo "All done. Review logs/*.json for the Pa11y reports."
