# Zabbix Widgets

Community dashboard widgets and deployment utilities for Zabbix, built and maintained by **Adam Potter**.

These modules provide clean, glanceable status components for Zabbix dashboards. Problem-aware widgets read the same trigger state used by Zabbix alerting instead of inventing a second health calculation.

## Widgets

| Widget | Purpose | Scope | Version |
|---|---|---|---:|
| [Status Banner](modules/status-banner/) | Wide banner colored by the worst active problem | Host or group | 0.5.2 |
| [Status Box](modules/status-box/) | Responsive tile colored by the worst active problem | Host or group | 0.1.1 |
| [Technitium Box](modules/technitium-box/) | DNS statistics, problem color, and version for Technitium DNS Server | Single host | 0.6.0 |
| [Problem Box](modules/problem-box/) | Simplified active-problems list with host links | Host or group | 0.2.0 |

The Technitium Box requires the companion [Technitium DNS template](templates/technitium-dns/).

## Agent installers

| Platform | Utility | Purpose | Version |
|---|---|---|---|
| Windows | [Zabbix Agent 2 installer](agent-installers/windows/) | Silent, verified MSI installation for local or remote PowerShell deployment | 1.0.0 |

The Windows installer validates the official MSI signature, prevents automatic restarts, verifies the resulting service and configuration, and supports a no-change `-WhatIf` preview.

## Preview

### Status Banner

![Status Banner](assets/status-banner.png)

### Status Box

![Status Box](assets/status-box.png)

### Problem Box

![Problem Box](assets/problem-box.png)

## Compatibility

- Designed for Zabbix **7.4**
- Existing Status Banner and Status Box releases were tested against Zabbix **7.4.13**
- CI syntax, controller, rendering, manifest, template, and packaging checks run with PHP 8.3, Node.js, and Python
- Other Zabbix versions may work, but are not verified

## Installation

Download the ZIP for one widget from its matching GitHub release, then extract it into the Zabbix frontend module directory.

```bash
cd /usr/share/zabbix/ui/modules
unzip /tmp/status_banner-v0.5.2-zabbix-7.4.13.zip
unzip /tmp/status_box-v0.1.1-zabbix-7.4.13.zip
unzip /tmp/technitium_box-v0.6.0-zabbix-7.4.13.zip
unzip /tmp/problem_box-v0.2.0-zabbix-7.4.13.zip
```

Set safe ownership and permissions, adjusting the service account for your distribution:

```bash
chown -R root:root status_banner status_box technitium_box problem_box
find status_banner status_box technitium_box problem_box -type d -exec chmod 755 {} \;
find status_banner status_box technitium_box problem_box -type f -exec chmod 644 {} \;
```

Then:

1. Open **Administration > General > Modules** in Zabbix.
2. Select **Scan directory**.
3. Enable each installed module.
4. Add the widgets to a dashboard.

Existing dashboard widget configuration is stored by Zabbix and survives module file upgrades. After upgrading JavaScript or CSS, hard-refresh the browser or use a private window because the Zabbix frontend caches assets aggressively.

For Technitium Box, import and configure the companion template before adding the widget.

## One source of truth

The four widgets use a trigger-first problem query:

1. Resolve enabled, monitored, non-dependent triggers in the selected host or group scope.
2. Query unresolved root problems for those trigger IDs.
3. Exclude suppressed, recently resolved, and symptom events.
4. Apply the configured minimum severity.
5. Derive the count and worst severity from that same filtered event set.

This avoids phantom counts from problems left behind after a trigger is disabled and avoids lighting up for dependency-suppressed cascades.

Technitium Box reads `technitium.*` items already collected by Zabbix. It never calls the Technitium API from the dashboard browser. The template item keys are the contract between the template and widget.

## Repository layout

```text
modules/
  status-banner/
  status-box/
  technitium-box/
  problem-box/
templates/
  technitium-dns/
agent-installers/
  windows/
scripts/
  validate.sh
  build_releases.py
  test_technitium_template.py
```

Each widget directory contains the exact installable module plus tests and module-specific documentation. Release ZIPs contain exactly one top-level module directory.

## Development

Run the complete local validation:

```bash
./scripts/validate.sh
```

Build deterministic release ZIPs:

```bash
python3 scripts/build_releases.py
```

Artifacts and SHA-256 checksums are written to `dist/`.

## Attribution

Built on the Zabbix module framework. The responsive-card approach was informed by the MIT-licensed [`host_overview` and `banner` widgets](https://github.com/obviousaichicken/zabbix_widgets).

## License

[MIT](LICENSE) © 2026 Adam Potter
