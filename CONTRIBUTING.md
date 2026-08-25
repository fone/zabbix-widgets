# Contributing

Issues and pull requests are welcome.

## Before submitting a change

1. Keep each widget installable as a self-contained directory under its module folder.
2. Do not add customer names, hostnames, credentials, or environment-specific defaults.
3. Preserve the active-problem query contract unless the change is explicitly documented.
4. Add or update regression tests for behavior changes.
5. Run:

```bash
./scripts/validate.sh
python3 scripts/build_releases.py
```

## Versioning

Each widget has its own version in `manifest.json` and is released independently.

- Patch: fixes and metadata changes
- Minor: backward-compatible features
- Major: incompatible configuration or behavior changes

## Pull requests

Describe:

- What changed
- Why it changed
- Zabbix version tested
- Verification performed
- Screenshots for visual changes
