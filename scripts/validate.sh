#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

for command in php node python3; do
  if ! command -v "$command" >/dev/null 2>&1; then
    echo "Missing required command: $command" >&2
    exit 127
  fi
done

find "$ROOT/modules" -path '*/status_*/*.php' -type f -print0 \
  | xargs -0 -n1 php -l

node --check "$ROOT/modules/status-banner/status_banner/assets/js/class.widget.js"
node --check "$ROOT/modules/status-box/status_box/assets/js/class.widget.js"

MODULE_ROOT="$ROOT/modules/status-banner/status_banner" \
  php "$ROOT/modules/status-banner/tests/test_backend.php"
MODULE_ROOT="$ROOT/modules/status-banner/status_banner" \
  node "$ROOT/modules/status-banner/tests/test_widget.js"

MODULE_ROOT="$ROOT/modules/status-box/status_box" \
  php "$ROOT/modules/status-box/tests/test_backend.php"
MODULE_ROOT="$ROOT/modules/status-box/status_box" \
  node "$ROOT/modules/status-box/tests/test_widget.js"

python3 "$ROOT/scripts/build_releases.py"

echo "All validation checks passed."
