#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MODULES=(
  "status-banner/status_banner"
  "status-box/status_box"
  "technitium-box/technitium_box"
  "problem-box/problem_box"
)

for command in php node python3 pwsh; do
  if ! command -v "$command" >/dev/null 2>&1; then
    printf 'Missing required command: %s\n' "$command" >&2
    exit 127
  fi
done

python3 -c 'import yaml' >/dev/null 2>&1 || {
  printf 'Missing Python dependency: PyYAML. Run python3 -m pip install -r requirements-dev.txt\n' >&2
  exit 127
}

for module in "${MODULES[@]}"; do
  module_root="$ROOT/modules/$module"
  while IFS= read -r -d '' file; do
    php -l "$file"
  done < <(find "$module_root" -type f -name '*.php' -print0)
  node --check "$module_root/assets/js/class.widget.js"
done

for module in "${MODULES[@]}"; do
  slug="${module%%/*}"
  module_id="${module##*/}"
  MODULE_ROOT="$ROOT/modules/$module" php "$ROOT/modules/$slug/tests/test_backend.php"
  MODULE_ROOT="$ROOT/modules/$module" node "$ROOT/modules/$slug/tests/test_widget.js"
done

python3 "$ROOT/scripts/test_technitium_template.py"
pwsh -NoLogo -NoProfile -File "$ROOT/agent-installers/windows/tests/test-installer.ps1"
python3 "$ROOT/scripts/build_releases.py"

printf 'All validation checks passed.\n'
