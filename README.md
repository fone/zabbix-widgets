# Zabbix Widgets

Community dashboard widgets for Zabbix, built and maintained by **Adam Potter**.

These modules provide reusable status-focused dashboard components that work with hosts and host groups. They use active Zabbix problems rather than a synthetic item value, so the displayed state follows monitored trigger health.

## Widgets

| Widget | Purpose | Current version |
|---|---|---:|
| [Status Banner](modules/status-banner/) | Wide status strip for service, site, host, or host-group health | 0.5.2 |
| [Status Box](modules/status-box/) | Responsive rectangular status card inspired by Honeycomb-style dashboard cells | 0.1.1 |

## Preview

### Status Banner

![Status Banner](assets/status-banner.png)

### Status Box

![Status Box](assets/status-box.png)

## Compatibility

- Tested against **Zabbix 7.4.13**
- PHP syntax and integration tests run against PHP 8.3
- Other Zabbix 7.4 releases may work, but are not yet verified

## Installation

1. Download the widget ZIP from the matching GitHub release.
2. Copy it to the Zabbix frontend server.
3. Extract it into the frontend modules directory:

```bash
cd /usr/share/zabbix/ui/modules
unzip /tmp/status_banner-v0.5.2-zabbix-7.4.13.zip
# or
unzip /tmp/status_box-v0.1.1-zabbix-7.4.13.zip
```

4. Set safe ownership and permissions:

```bash
chown -R root:root status_banner status_box
find status_banner status_box -type d -exec chmod 755 {} \;
find status_banner status_box -type f -exec chmod 644 {} \;
```

5. In Zabbix, open **Administration > General > Modules**.
6. Select **Scan directory**.
7. Enable the new widget module.
8. Add the widget to a dashboard.

Existing dashboard widget configuration is stored by Zabbix and survives module file upgrades.

## How status is calculated

Both widgets:

1. Resolve the selected host or host group to monitored, non-dependent triggers.
2. Query unresolved root problems for those triggers.
3. Exclude recently resolved events and symptom events.
4. Apply the configured minimum severity.
5. Display the worst remaining severity and active problem count.

## Development

```text
modules/
  status-banner/
    status_banner/   # installable Zabbix module
    tests/
  status-box/
    status_box/      # installable Zabbix module
    tests/
scripts/
  build_releases.py
```

Run the complete local validation:

```bash
./scripts/validate.sh
```

Build release ZIPs:

```bash
python3 scripts/build_releases.py
```

Artifacts are written to `dist/` with the correct top-level module directory.

## License

[MIT](LICENSE) © 2026 Adam Potter
