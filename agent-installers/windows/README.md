# Zabbix Agent 2 installer for Windows

Unattended PowerShell installer for Zabbix Agent 2 on Windows. It is designed for local administration, endpoint-management tooling, or PowerShell remoting without opening installer windows or automatically restarting the machine.

Author: **Adam Potter**

License: [MIT](../../LICENSE)

## What it does

1. Builds an official Zabbix CDN URL for the selected agent version, or accepts an explicit MSI URL.
2. Requires HTTPS unless explicitly overridden.
3. Downloads the MSI into a process-specific temporary directory.
4. Verifies the built-in SHA-256 pin for the default 7.4.13 package, or an explicitly supplied hash.
5. Verifies the MSI Authenticode signature and Zabbix SIA publisher identity by default.
6. Runs `msiexec` silently with `/qn` and `/norestart`.
7. Configures `Server`, `ServerActive`, and `Hostname` through MSI properties.
8. Verifies that the Zabbix Agent 2 service is running.
9. Reads `zabbix_agent2.conf` and verifies the installed values.
10. Removes temporary files after success or retains them after failure for troubleshooting.

## Requirements

- 64-bit Windows with Windows PowerShell 5.1 or PowerShell 7
- An elevated Administrator session
- Network access to the MSI URL
- A Zabbix server or proxy address
- A Zabbix frontend host name that exactly matches the `Hostname` value

The default package is Zabbix Agent 2 **7.4.13** for 64-bit Windows with OpenSSL.

## Preview the operation

Use PowerShell's built-in `-WhatIf` support to validate parameters and view the resolved MSI URL without downloading or changing anything:

```powershell
.\install-zabbix-agent2.ps1 `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01' `
    -WhatIf
```

## Standard installation

Use the same server or proxy for passive and active checks:

```powershell
.\install-zabbix-agent2.ps1 `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01'
```

`ServerActive` defaults to `Server`. Provide both when the passive and active targets differ:

```powershell
.\install-zabbix-agent2.ps1 `
    -Server 'passive-proxy.example.net' `
    -ServerActive 'active-proxy.example.net:10051' `
    -Hostname 'WEB-01'
```

## Active checks only

Disable passive checks and prevent the installer from opening a local firewall exception:

```powershell
.\install-zabbix-agent2.ps1 `
    -ServerActive 'active-proxy.example.net:10051' `
    -Hostname 'APP-02' `
    -DisablePassiveChecks
```

## PowerShell remoting

When Windows computer names match the corresponding Zabbix host names:

```powershell
$computers = 'WEB-01', 'WEB-02', 'APP-01'
Invoke-Command `
    -ComputerName $computers `
    -FilePath .\install-zabbix-agent2.ps1 `
    -ArgumentList 'monitoring.example.net'
```

When names do not match, invoke each host with an explicit `-Hostname` value.

## Pin a package hash

For tightly controlled deployments, calculate or obtain the expected SHA-256 and provide it with `-MsiSha256`:

```powershell
.\install-zabbix-agent2.ps1 `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01' `
    -MsiSha256 '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef'
```

The installation stops before `msiexec` if the downloaded file does not match.

## Parameters

| Parameter | Purpose |
|---|---|
| `Server` | Passive-check server or proxy allowlist. Required unless passive checks are disabled. |
| `ServerActive` | Server or proxy used for active checks. Defaults to `Server`. |
| `Hostname` | Exact Zabbix frontend host name. Defaults to the Windows computer name. |
| `AgentVersion` | Version used to construct the official CDN URL. Default: `7.4.13`. |
| `MsiUrl` | Optional custom MSI URL. HTTPS is required by default. |
| `MsiSha256` | Optional expected SHA-256 value. The default 7.4.13 CDN package has a built-in pin. |
| `DisablePassiveChecks` | Sets `STARTAGENTS=0` and skips the firewall rule. |
| `SkipFirewallRule` | Passes `SKIP=fw` to the MSI. |
| `KeepInstallerFiles` | Keeps the downloaded MSI and verbose MSI log after success. |
| `AllowInsecureDownload` | Allows an HTTP MSI URL. Avoid unless a controlled environment requires it. |
| `SkipSignatureCheck` | Disables Authenticode verification. Avoid unless a controlled package pipeline requires it. |
| `WhatIf` | Prints the plan without downloading or changing the machine. |

## Troubleshooting

The script writes a verbose MSI log inside a temporary directory named like:

```text
%TEMP%\ZabbixAgent2Install-<process-id>\zabbix_agent2_install.log
```

On failure, the directory is retained and printed in the warning output. On success, it is removed unless `-KeepInstallerFiles` was supplied.

Common failure causes:

- The PowerShell session is not elevated.
- `Hostname` does not exactly match the Zabbix frontend host name.
- The server or proxy is unreachable from the Windows machine.
- A proxy, TLS-inspection product, or mirror changes the MSI signature.
- A custom `MsiSha256` does not match the downloaded package.

## Tests

From the repository root:

```powershell
pwsh -NoProfile -File agent-installers/windows/tests/test-installer.ps1
```

The tests validate syntax, `-WhatIf`, default URL construction, active-only configuration, HTTPS enforcement, hash validation, and MSI-property injection guards without installing software.

## References

- [Zabbix 7.4 Windows MSI installation](https://www.zabbix.com/documentation/7.4/en/manual/installation/install_from_packages/win_msi)
- [Official Zabbix download directory](https://cdn.zabbix.com/zabbix/binaries/stable/7.4/)
