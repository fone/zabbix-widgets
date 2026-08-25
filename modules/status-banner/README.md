# Status Banner

A wide Zabbix dashboard banner that changes color based on the worst unresolved problem for one host or host group.

![Status Banner preview](../../assets/status-banner.png)

## Features

- Host or host-group scope
- Optional custom title
- Configurable minimum severity
- Active problem count
- Worst trigger name
- Regular and thin visual modes
- High and Disaster pulse animation
- Centered pulse-safe layout
- Explicit gray state when no scope is configured

## Severity colors

| Severity | Color |
|---|---|
| Operational | Green |
| Not classified | Gray |
| Information | Blue |
| Warning | Yellow |
| Average | Orange |
| High | Red-orange |
| Disaster | Red |

## Install from source

Copy `status_banner/` into:

```text
/usr/share/zabbix/ui/modules/status_banner
```

Then scan and enable the module in **Administration > General > Modules**.

## Tested version

Zabbix 7.4.13
