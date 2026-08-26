# Technitium DNS Template for Zabbix 7.4

Companion Zabbix template for the [Technitium Box](../../modules/technitium-box/) widget.

It polls Technitium DNS Server's dashboard and update APIs through Zabbix HTTP agent items, exposes the `technitium.*` item-key contract used by the widget, and includes resolver health triggers.

## Import

1. In Zabbix, open **Data collection > Templates**.
2. Select **Import**.
3. Import `technitium_dns_zabbix_7.4.yaml`.
4. Link **Technitium DNS** to the target host.
5. Set the `{$TECHNITIUM.TOKEN}` macro on the template or host. Use a protected secret macro when configuring the value in Zabbix.
6. Adjust `{$TECHNITIUM.SCHEME}` and `{$TECHNITIUM.PORT}` if the API is not available at `http://<host>:5380`.

## Macros

| Macro | Default | Purpose |
|---|---:|---|
| `{$TECHNITIUM.TOKEN}` | empty | Technitium API token. Required. |
| `{$TECHNITIUM.SCHEME}` | `http` | API scheme. Use `https` when TLS is enabled. |
| `{$TECHNITIUM.PORT}` | `5380` | Web console/API port. |
| `{$TECHNITIUM.NODATA}` | `15m` | No-data trigger window. |
| `{$TECHNITIUM.QUERIES.MIN}` | `5` | Minimum expected queries in the last hour. |
| `{$TECHNITIUM.RECURSIVE.ENABLED}` | `1` | Set to `0` on authoritative-only hosts. |
| `{$TECHNITIUM.RECURSIVE.MIN}` | `1` | Minimum expected recursive queries per hour. |
| `{$TECHNITIUM.SERVFAIL.WARN}` | `50` | Warning threshold for hourly server failures. |
| `{$TECHNITIUM.SERVFAIL.HIGH}` | `200` | High threshold for hourly server failures. |
| `{$TECHNITIUM.UPDATE.CHECK.INTERVAL}` | `12h` | Update-check polling interval. |

## Security note

The API token appears in each HTTP agent URL because that is how the Technitium endpoint accepts authentication. Store the macro as a secret in Zabbix and restrict template export access. Do not commit an exported template containing a real token.

## Trigger behavior

- No LastHour query data raises a High problem.
- Low query volume raises a Warning and depends on the no-data trigger.
- SERVFAIL warning and high ranges do not overlap.
- Recursion-stalled detection can be disabled for authoritative-only hosts.
- Available software updates raise an Information problem.

## License

[MIT](../../LICENSE) © 2026 Adam Potter
