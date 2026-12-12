<#
  Starts the local environment of CommonSight on Windows in one step (doc/DEVELOPMENT.md): web server with the
  frontend, PHP backend and scheduler, with frontend and backend built from the working tree and installed as a new
  release. The PowerShell counterpart of start.sh.

    .\dev\start.ps1 [port] [-Data]

    port       port of the web server (remembered in dev\.env, default 8090)
    -Data      fetch all layers now instead of waiting for the scheduler; done anyway on the first start

  Stop it with .\dev\dev.ps1 down; the other commands are in .\dev\dev.ps1 (up: start without building).
#>
param(
    [Parameter(Position = 0)][ValidatePattern('^\d*$')][string]$Port = '',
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

# The first start has no data yet: it fills the layers at once.
if (-not (Test-Path (Join-Path $Dev 'run/commonsight/current'))) { $Data = $true }

if ($Port -ne '') { Invoke-Dev up $Port } else { Invoke-Dev up }
Invoke-Dev deploy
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
