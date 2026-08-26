# Technitium Box

A responsive Zabbix 7.4 dashboard tile for one Technitium DNS Server host.

The widget reads item history already collected by Zabbix. It does not call the Technitium API from the browser. Tile color and problem count come from the host's enabled, monitored, non-dependent trigger state, keeping the dashboard aligned with Zabbix alerting.

## Requirements

- Zabbix 7.4. Tested against 7.4.13.
- The companion [Technitium DNS template](../../templates/technitium-dns/) linked to the selected host.
- A valid Technitium API token configured in the template macro `{$TECHNITIUM.TOKEN}`.

## Displayed data

Each enabled toggle resolves a fixed item key on the selected host:

| Stat | Item key |
|---|---|
| Queries | `technitium.lasthour.queries` |
| SERVFAIL | `technitium.lasthour.serverfail` |
| Recursive | `technitium.lasthour.recursive` |
| Clients | `technitium.lasthour.clients` |
| Cached | `technitium.cached` |
| NXDOMAIN | `technitium.nxdomain` |
| Blocked | `technitium.blocked` |
| Dropped | `technitium.dropped` |
| Version | `technitium.version` |
| Update available | `technitium.update.available` |

Missing enabled items render as `n/a` instead of failing silently.

## Installation

1. Download `technitium_box-v0.6.0-zabbix-7.4.13.zip` from the matching GitHub release.
2. Extract it into `/usr/share/zabbix/ui/modules/`.
3. In Zabbix, open **Administration > General > Modules** and select **Scan directory**.
4. Enable **Technitium Box**.
5. Import and configure the companion template before adding the widget to a dashboard.

The release ZIP contains one top-level `technitium_box/` directory.

## Configuration

- Select one host.
- Optionally override the displayed title.
- Toggle the statistics to show.
- Optionally show the installed version and update-available flag.
- Set the minimum problem severity, problem-count visibility, and High/Disaster pulse.

## License

[MIT](../../LICENSE) © 2026 Adam Potter
