$ErrorActionPreference = 'Stop'
Set-StrictMode -Version 2.0

$InstallerPath = Join-Path $PSScriptRoot '..\install-zabbix-agent2.ps1'
$InstallerPath = (Resolve-Path -LiteralPath $InstallerPath).Path

function Assert-True {
    param(
        [Parameter(Mandatory = $true)]
        [bool]$Condition,

        [Parameter(Mandatory = $true)]
        [string]$Message
    )

    if (-not $Condition) {
        throw $Message
    }
}

function Assert-Error {
    param(
        [Parameter(Mandatory = $true)]
        [scriptblock]$Action,

        [Parameter(Mandatory = $true)]
        [string]$ExpectedMessage
    )

    try {
        & $Action
    }
    catch {
        Assert-True -Condition ($_.Exception.Message -like "*$ExpectedMessage*") `
            -Message "Expected error containing '$ExpectedMessage' but received '$($_.Exception.Message)'."
        return
    }

    throw "Expected action to throw an error containing '$ExpectedMessage'."
}

$tokens = $null
$parseErrors = $null
[void][System.Management.Automation.Language.Parser]::ParseFile(
    $InstallerPath,
    [ref]$tokens,
    [ref]$parseErrors
)
Assert-True -Condition ($parseErrors.Count -eq 0) `
    -Message "PowerShell parser found errors: $($parseErrors -join '; ')"

$plan = & $InstallerPath `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01' `
    -AgentVersion '7.4.13' `
    -WhatIf *>&1 | Out-String

Assert-True -Condition ($plan -like '*https://cdn.zabbix.com/zabbix/binaries/stable/7.4/7.4.13/zabbix_agent2-7.4.13-windows-amd64-openssl.msi*') `
    -Message 'Default MSI URL was not constructed correctly.'
Assert-True -Condition ($plan -like '*ServerActive   : monitoring.example.net*') `
    -Message 'ServerActive did not default to Server.'
Assert-True -Condition ($plan -like '*SHA-256 pin    : configured*') `
    -Message 'The default 7.4.13 package did not use its built-in SHA-256 pin.'
Assert-True -Condition ($plan -like '*no download, installation, service, firewall, or file changes were made*') `
    -Message 'WhatIf did not report its no-change contract.'

$unexpectedWorkspace = Join-Path ([IO.Path]::GetTempPath()) "ZabbixAgent2Install-$PID"
Assert-True -Condition (-not (Test-Path -LiteralPath $unexpectedWorkspace)) `
    -Message 'WhatIf created an installer workspace.'

$alternateVersionPlan = & $InstallerPath `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01' `
    -AgentVersion '7.2.11' `
    -WhatIf *>&1 | Out-String
Assert-True -Condition ($alternateVersionPlan -like '*stable/7.2/7.2.11/zabbix_agent2-7.2.11-windows-amd64-openssl.msi*') `
    -Message 'Alternate AgentVersion did not select its matching major/minor release line.'
Assert-True -Condition ($alternateVersionPlan -like '*SHA-256 pin    : not supplied*') `
    -Message 'An unknown package version incorrectly received a built-in hash pin.'

$activeOnlyPlan = & $InstallerPath `
    -ServerActive 'proxy.example.net:10051' `
    -Hostname 'APP-02' `
    -DisablePassiveChecks `
    -WhatIf *>&1 | Out-String
Assert-True -Condition ($activeOnlyPlan -like '*Server         : (passive checks disabled)*') `
    -Message 'Active-only plan did not report disabled passive checks.'

Assert-Error -ExpectedMessage 'must use HTTPS' -Action {
    & $InstallerPath `
        -Server 'monitoring.example.net' `
        -Hostname 'WEB-01' `
        -MsiUrl 'http://downloads.example.net/agent.msi' `
        -WhatIf | Out-Null
}

Assert-Error -ExpectedMessage 'must use HTTP or HTTPS' -Action {
    & $InstallerPath `
        -Server 'monitoring.example.net' `
        -Hostname 'WEB-01' `
        -MsiUrl 'file:///C:/Temp/agent.msi' `
        -AllowInsecureDownload `
        -WhatIf | Out-Null
}

$credentialUrl = 'https://user:password' + '@' + 'downloads.example.net/agent.msi'
Assert-Error -ExpectedMessage 'must not contain embedded credentials' -Action {
    & $InstallerPath `
        -Server 'monitoring.example.net' `
        -Hostname 'WEB-01' `
        -MsiUrl $credentialUrl `
        -WhatIf | Out-Null
}

$queryStringPlan = & $InstallerPath `
    -Server 'monitoring.example.net' `
    -Hostname 'WEB-01' `
    -MsiUrl 'https://downloads.example.net/agent.msi?token=sensitive-value' `
    -WhatIf *>&1 | Out-String
Assert-True -Condition ($queryStringPlan -notlike '*sensitive-value*') `
    -Message 'WhatIf exposed the MSI URL query string.'

Assert-Error -ExpectedMessage '64-character hexadecimal' -Action {
    & $InstallerPath `
        -Server 'monitoring.example.net' `
        -Hostname 'WEB-01' `
        -MsiSha256 'not-a-sha256' `
        -WhatIf | Out-Null
}

Assert-Error -ExpectedMessage 'quote or line break' -Action {
    & $InstallerPath `
        -Server 'monitoring.example.net" BAD=1' `
        -Hostname 'WEB-01' `
        -WhatIf | Out-Null
}

Assert-Error -ExpectedMessage 'Server is required' -Action {
    & $InstallerPath `
        -ServerActive 'proxy.example.net' `
        -Hostname 'WEB-01' `
        -WhatIf | Out-Null
}

Write-Output 'Windows Zabbix Agent 2 installer tests passed.'
