<#
.SYNOPSIS
    Installs Zabbix Agent 2 silently on Windows.

.DESCRIPTION
    Downloads an official Zabbix Agent 2 MSI, validates its Authenticode
    signature, installs it without UI or an automatic restart, and verifies
    the Windows service and generated configuration.

    Built for unattended local execution or PowerShell remoting.

.NOTES
    Author: Adam Potter
    Version: 1.0.0
    License: MIT
#>

[Diagnostics.CodeAnalysis.SuppressMessageAttribute(
    'PSAvoidUsingWriteHost',
    '',
    Justification = 'Install progress must remain visible in local and remoting hosts.'
)]
[CmdletBinding(SupportsShouldProcess = $true, ConfirmImpact = 'Medium')]
param(
    # Passive-check server or proxy allowlist. Required unless passive checks
    # are disabled. ServerActive defaults to this value when omitted.
    [string]$Server = '',

    # Server or proxy used for active checks.
    [string]$ServerActive = '',

    # Must match the host name configured in the Zabbix frontend exactly.
    [ValidateNotNullOrEmpty()]
    [string]$Hostname = [Environment]::MachineName,

    # Version used to construct the official CDN URL when MsiUrl is omitted.
    [ValidatePattern('^\d+\.\d+\.\d+$')]
    [string]$AgentVersion = '7.4.13',

    # Optional MSI override for mirrors or a different package build.
    [string]$MsiUrl = '',

    # Optional expected SHA-256 for environments that pin package hashes.
    [string]$MsiSha256 = '',

    # Disable passive checks and the local listening port.
    [switch]$DisablePassiveChecks,

    # Prevent the MSI from creating a Windows Firewall exception.
    [switch]$SkipFirewallRule,

    # Retain the MSI and verbose installation log after a successful install.
    [switch]$KeepInstallerFiles,

    # Permit an HTTP download URL. HTTPS is required by default.
    [switch]$AllowInsecureDownload,

    # Skip Authenticode validation. Not recommended.
    [switch]$SkipSignatureCheck
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version 2.0

function Assert-SafeMsiValue {
    param(
        [Parameter(Mandatory = $true)]
        [string]$Name,

        [AllowEmptyString()]
        [string]$Value
    )

    if ($Value -match '["\r\n]') {
        throw "$Name contains a quote or line break and cannot be passed safely to msiexec."
    }
}

function Get-ZabbixConfigValue {
    param(
        [Parameter(Mandatory = $true)]
        [string[]]$Content,

        [Parameter(Mandatory = $true)]
        [string]$Name
    )

    $escapedName = [regex]::Escape($Name)
    $line = $Content |
        Where-Object { $_ -match "^\s*$escapedName\s*=" } |
        Select-Object -Last 1

    if ($null -eq $line) {
        return $null
    }

    return ($line -replace "^\s*$escapedName\s*=\s*", '').Trim()
}

function Add-MsiPropertyArgument {
    param(
        [Parameter(Mandatory = $true)]
        [System.Collections.Generic.List[string]]$Arguments,

        [Parameter(Mandatory = $true)]
        [string]$Name,

        [Parameter(Mandatory = $true)]
        [string]$Value
    )

    Assert-SafeMsiValue -Name $Name -Value $Value
    $Arguments.Add("$Name=`"$Value`"")
}

if ([string]::IsNullOrWhiteSpace($ServerActive)) {
    $ServerActive = $Server
}

if ([string]::IsNullOrWhiteSpace($ServerActive)) {
    throw 'ServerActive is required. Supply -Server or -ServerActive.'
}
if (-not $DisablePassiveChecks -and [string]::IsNullOrWhiteSpace($Server)) {
    throw 'Server is required when passive checks are enabled.'
}
if ([string]::IsNullOrWhiteSpace($Hostname)) {
    throw 'Hostname cannot be empty.'
}

Assert-SafeMsiValue -Name 'Server' -Value $Server
Assert-SafeMsiValue -Name 'ServerActive' -Value $ServerActive
Assert-SafeMsiValue -Name 'Hostname' -Value $Hostname

$usingOfficialDefaultUrl = [string]::IsNullOrWhiteSpace($MsiUrl)
if ($usingOfficialDefaultUrl) {
    $versionParts = $AgentVersion.Split('.')
    $releaseLine = "$($versionParts[0]).$($versionParts[1])"
    $MsiUrl = "https://cdn.zabbix.com/zabbix/binaries/stable/$releaseLine/$AgentVersion/zabbix_agent2-$AgentVersion-windows-amd64-openssl.msi"
}

$knownOfficialHashes = @{
    '7.4.13' = 'afa7bda5ed73cb99d1f81ca82bf7d8669c0f3332ee10bdaee328963e45b48569'
}
if ([string]::IsNullOrWhiteSpace($MsiSha256) -and
    $usingOfficialDefaultUrl -and
    $knownOfficialHashes.ContainsKey($AgentVersion)) {
    $MsiSha256 = $knownOfficialHashes[$AgentVersion]
}

[uri]$parsedMsiUrl = $null
if (-not [uri]::TryCreate($MsiUrl, [UriKind]::Absolute, [ref]$parsedMsiUrl)) {
    throw "MsiUrl is not a valid absolute URL: $MsiUrl"
}
if ($parsedMsiUrl.Scheme -notin @('https', 'http')) {
    throw 'MsiUrl must use HTTP or HTTPS.'
}
if ($parsedMsiUrl.Scheme -eq 'http' -and -not $AllowInsecureDownload) {
    throw 'MsiUrl must use HTTPS unless -AllowInsecureDownload is specified.'
}
if (-not [string]::IsNullOrEmpty($parsedMsiUrl.UserInfo)) {
    throw 'MsiUrl must not contain embedded credentials.'
}
if (-not [string]::IsNullOrWhiteSpace($MsiSha256) -and $MsiSha256 -notmatch '^[A-Fa-f0-9]{64}$') {
    throw 'MsiSha256 must be a 64-character hexadecimal SHA-256 value.'
}

Write-Host '==== Zabbix Agent 2 installation plan ===='
Write-Host "  Computer       : $([Environment]::MachineName)"
Write-Host "  Hostname       : $Hostname"
Write-Host "  Server         : $(if ($Server) { $Server } else { '(passive checks disabled)' })"
Write-Host "  ServerActive   : $ServerActive"
Write-Host "  Agent version  : $AgentVersion"
Write-Host "  MSI URL        : $($parsedMsiUrl.GetLeftPart([UriPartial]::Path))"
Write-Host "  SHA-256 pin    : $(if ($MsiSha256) { 'configured' } else { 'not supplied' })"

if (-not $PSCmdlet.ShouldProcess($Hostname, 'Download and install Zabbix Agent 2')) {
    Write-Host 'WhatIf: no download, installation, service, firewall, or file changes were made.'
    return
}

if ([Environment]::OSVersion.Platform -ne [PlatformID]::Win32NT) {
    throw 'This installer can only run on Windows.'
}
if (-not [Environment]::Is64BitOperatingSystem) {
    throw 'This installer requires 64-bit Windows because it deploys the amd64 package.'
}

$identity = [Security.Principal.WindowsIdentity]::GetCurrent()
$principal = New-Object Security.Principal.WindowsPrincipal($identity)
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Run this script from an elevated PowerShell session.'
}

# Windows PowerShell 5.1 may otherwise negotiate an obsolete TLS version.
[Net.ServicePointManager]::SecurityProtocol =
    [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12

$work = Join-Path $env:TEMP "ZabbixAgent2Install-$PID"
$msiPath = Join-Path $work 'zabbix_agent2.msi'
$msiLog = Join-Path $work 'zabbix_agent2_install.log'
$installSucceeded = $false

try {
    if (Test-Path -LiteralPath $work) {
        throw "Refusing to reuse an existing workspace: $work"
    }
    New-Item -ItemType Directory -Path $work | Out-Null

    $existing = Get-Service -Name 'Zabbix Agent 2' -ErrorAction SilentlyContinue
    if ($existing) {
        Write-Warning "Zabbix Agent 2 is already installed (status: $($existing.Status)). The MSI will upgrade or repair it."
    }

    Write-Host 'Downloading Zabbix Agent 2 MSI...'
    Invoke-WebRequest -Uri $parsedMsiUrl.AbsoluteUri -OutFile $msiPath -UseBasicParsing

    $downloaded = Get-Item -LiteralPath $msiPath -ErrorAction Stop
    if ($downloaded.Length -le 0) {
        throw "Downloaded MSI is empty: $msiPath"
    }

    if (-not [string]::IsNullOrWhiteSpace($MsiSha256)) {
        $actualHash = (Get-FileHash -LiteralPath $msiPath -Algorithm SHA256).Hash
        if ($actualHash -ine $MsiSha256) {
            throw "MSI SHA-256 mismatch. Expected $MsiSha256 but received $actualHash."
        }
        Write-Host 'MSI SHA-256 matches the expected value.'
    }

    if (-not $SkipSignatureCheck) {
        $signature = Get-AuthenticodeSignature -FilePath $msiPath
        if ($signature.Status -ne 'Valid') {
            throw "MSI Authenticode signature is not valid (status: $($signature.Status))."
        }
        if ($signature.SignerCertificate.Subject -notmatch '(?:^|,\s*)CN=Zabbix SIA(?:,|$)') {
            throw "MSI is validly signed, but not by the expected publisher. Signer: $($signature.SignerCertificate.Subject)"
        }
        Write-Host "MSI signature is valid: $($signature.SignerCertificate.Subject)"
    }

    $msiArguments = [System.Collections.Generic.List[string]]::new()
    $msiArguments.Add('/i')
    $msiArguments.Add("`"$msiPath`"")
    $msiArguments.Add('/qn')
    $msiArguments.Add('/norestart')
    $msiArguments.Add('/l*v')
    $msiArguments.Add("`"$msiLog`"")

    if (-not [string]::IsNullOrWhiteSpace($Server)) {
        Add-MsiPropertyArgument -Arguments $msiArguments -Name 'SERVER' -Value $Server
    }
    Add-MsiPropertyArgument -Arguments $msiArguments -Name 'SERVERACTIVE' -Value $ServerActive
    Add-MsiPropertyArgument -Arguments $msiArguments -Name 'HOSTNAME' -Value $Hostname

    if ($DisablePassiveChecks) {
        $msiArguments.Add('STARTAGENTS=0')
    }
    if ($SkipFirewallRule -or $DisablePassiveChecks) {
        $msiArguments.Add('SKIP=fw')
    }

    Write-Host 'Installing silently with automatic restart disabled...'
    $process = Start-Process -FilePath 'msiexec.exe' -ArgumentList $msiArguments -Wait -PassThru -NoNewWindow
    Write-Host "msiexec exit code: $($process.ExitCode)"

    if ($process.ExitCode -ne 0 -and $process.ExitCode -ne 3010) {
        throw "MSI installation failed with exit code $($process.ExitCode). See $msiLog"
    }
    if ($process.ExitCode -eq 3010) {
        Write-Warning 'Installation succeeded and Windows reports that a reboot is required. The reboot was suppressed.'
    }

    Write-Host 'Verifying the Windows service...'
    $service = $null
    for ($attempt = 1; $attempt -le 6; $attempt++) {
        Start-Sleep -Seconds 3
        $service = Get-Service -Name 'Zabbix Agent 2' -ErrorAction SilentlyContinue
        if ($service -and $service.Status -eq 'Running') {
            break
        }
        if ($service) {
            try {
                Start-Service -Name 'Zabbix Agent 2' -ErrorAction Stop
            }
            catch {
                Write-Verbose "Service start attempt $attempt failed: $($_.Exception.Message)"
            }
        }
    }

    $service = Get-Service -Name 'Zabbix Agent 2' -ErrorAction SilentlyContinue
    if (-not $service) {
        throw "Zabbix Agent 2 service was not registered. See $msiLog"
    }
    if ($service.Status -ne 'Running') {
        throw "Zabbix Agent 2 is installed but not running (status: $($service.Status)). See $msiLog"
    }

    $programFiles64 = if ($env:ProgramW6432) { $env:ProgramW6432 } else { $env:ProgramFiles }
    $configPath = Join-Path $programFiles64 'Zabbix Agent 2\zabbix_agent2.conf'
    if (-not (Test-Path -LiteralPath $configPath)) {
        throw "Expected configuration file was not found: $configPath"
    }

    $config = Get-Content -LiteralPath $configPath
    $actualHostname = Get-ZabbixConfigValue -Content $config -Name 'Hostname'
    $actualServerActive = Get-ZabbixConfigValue -Content $config -Name 'ServerActive'

    if ($actualHostname -cne $Hostname) {
        throw "Configured Hostname '$actualHostname' does not exactly match '$Hostname'."
    }
    if ($actualServerActive -ne $ServerActive) {
        throw "Configured ServerActive '$actualServerActive' does not match '$ServerActive'."
    }

    if (-not [string]::IsNullOrWhiteSpace($Server)) {
        $actualServer = Get-ZabbixConfigValue -Content $config -Name 'Server'
        if ($actualServer -ne $Server) {
            throw "Configured Server '$actualServer' does not match '$Server'."
        }
    }

    $installSucceeded = $true
    Write-Host 'Zabbix Agent 2 is installed, configured, and running.' -ForegroundColor Green
    Write-Host "Create or confirm the host '$Hostname' in Zabbix and link the appropriate Windows template."
}
finally {
    if ($installSucceeded -and -not $KeepInstallerFiles -and (Test-Path -LiteralPath $work)) {
        Remove-Item -LiteralPath $work -Recurse -Force -ErrorAction SilentlyContinue
    }
    elseif (-not $installSucceeded -and (Test-Path -LiteralPath $work)) {
        Write-Warning "Installation files and logs were retained for troubleshooting: $work"
    }
    elseif ($installSucceeded -and $KeepInstallerFiles) {
        Write-Host "Installer files retained: $work"
    }
}
