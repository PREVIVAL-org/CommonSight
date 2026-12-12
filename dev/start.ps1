<#
  Starts the local environment of CommonSight on Windows in one step (doc/DEVELOPMENT.md): web server with the
  frontend, PHP backend and scheduler. The PowerShell counterpart of start.sh.

    .\dev\start.ps1 [port] [-Deploy] [-Data]

    port       port of the web server (remembered in dev\.env, default 8090)
    -Deploy    build frontend and backend from the working tree and install them as a new release;
               done anyway when no release is installed yet
    -Data      fetch all layers now instead of waiting for the scheduler; done anyway on the first start

  Stop it with .\dev\dev.ps1 down; the other commands are in .\dev\dev.ps1.
#>
param(
    [Parameter(Position = 0)][ValidatePattern('^\d*$')][string]$Port = '',
    [switch]$Deploy,
    [switch]$Data
)

Set-StrictMode -Version 3
$ErrorActionPreference = 'Stop'

$Dev = $PSScriptRoot
$DevScript = Join-Path $Dev 'dev.ps1'

# A step of dev.ps1; it ends with exit code 1 when it fails.
function Invoke-Dev {
    & $DevScript @args
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

# Without a release the web server has nothing to deliver: the first start builds and installs one and fills it with data.
if (-not (Test-Path (Join-Path $Dev 'run/commonsight/current'))) {
    $Deploy = $true
    $Data = $true
}

if ($Port -ne '') { Invoke-Dev up $Port } else { Invoke-Dev up }
if ($Deploy) { Invoke-Dev deploy }
if ($Data) {
    Write-Host '-> Fetching all layers'
    # A source that is down fails its layer, not the start.
    & $DevScript update-data
    if ($LASTEXITCODE -ne 0) { Write-Host '-> Some layers could not be fetched (.\dev\dev.ps1 status)' }
}

$shown = '8090'
$envFile = Join-Path $Dev '.env'
if (Test-Path $envFile) {
    foreach ($line in Get-Content $envFile) {
        if ($line -match '^CS_HTTP_PORT=(\d+)$') { $shown = $Matches[1] }
    }
}
Write-Host "-> CommonSight: http://localhost:$shown/"
