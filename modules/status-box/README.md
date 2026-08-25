# Status Box

A responsive rectangular Zabbix status card for one host or host group. Its resizing behavior is inspired by Zabbix Honeycomb cells while its health state comes from active trigger problems.

![Status Box preview](../../assets/status-box.png)

## Features

- Host or host-group scope
- Optional custom title
- Configurable minimum severity
- Active problem count
- Worst trigger name
- Automatic regular, compact, and tiny layouts
- High and Disaster pulse animation
- Full pulse clearance at every tested size
- Explicit gray state when no scope is configured

The widget owns its internal padding and responds to Zabbix's resize hook. It reduces spacing and typography before hiding low-priority detail at very small dimensions.

## Install from source

Copy `status_box/` into:

```text
/usr/share/zabbix/ui/modules/status_box
```

Then scan and enable the module in **Administration > General > Modules**.

## Tested version

Zabbix 7.4.13
