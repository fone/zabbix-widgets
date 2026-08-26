# Problem Box

A compact active-problems list for Zabbix 7.4 dashboards. It shows the host as a sub-label, the problem name, a severity-colored edge, and an optional link to the host's filtered native Problems view.

Problem Box is intentionally simpler than Zabbix's stock Problems widget. It omits time, duration, acknowledgement, and update columns for wallboards where the current problem and affected host are the important parts.

![Problem Box preview](../../assets/problem-box.png)

## Status contract

The controller first resolves enabled, monitored, non-dependent triggers in the selected scope, then queries unresolved and unsuppressed root problems for those trigger IDs. This excludes disabled-trigger orphans, recently resolved events, symptom events, and dependency-suppressed cascades.

## Installation

1. Download `problem_box-v0.2.0-zabbix-7.4.13.zip` from the matching GitHub release.
2. Extract it into `/usr/share/zabbix/ui/modules/`.
3. In Zabbix, open **Administration > General > Modules** and select **Scan directory**.
4. Enable **Problem Box** and add it to a dashboard.

The release ZIP contains one top-level `problem_box/` directory.

## Configuration

- Scope by host or host group.
- Optionally override the displayed title.
- Set the minimum severity.
- Set the maximum visible rows. The header count still reports the full filtered problem total.
- Toggle links to each host's filtered native Problems view.

An empty scope renders **not configured**, never a misleading green/clear state.

## License

[MIT](../../LICENSE) © 2026 Adam Potter
