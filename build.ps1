<#
    CS Kunena SEO - plugin builder

    Copyright (C) 2026 Cybersalt. All rights reserved.
    License: GNU General Public License version 2 or later

    Writes integrity.json, then zips plg_system_cskunenaseo into
    plg_system_cskunenaseo_v<version>_<YYYYMMDD>_<HHMM>.zip in the repo root.

    NEVER use Compress-Archive here. It produces archives without directory entries,
    which Joomla's installer rejects with "Unexpected token '<' ... is not valid JSON".
#>

$ErrorActionPreference = 'Stop'

$repoRoot  = $PSScriptRoot
$pluginDir = Join-Path $repoRoot 'plg_system_cskunenaseo'
$manifest  = Join-Path $pluginDir 'cskunenaseo.xml'
$sevenZip  = 'C:\Program Files\7-Zip\7z.exe'
$items     = @('cskunenaseo.xml', 'script.php', 'integrity.json', 'services', 'src', 'media', 'language')

if (-not (Test-Path $sevenZip)) {
    throw "7-Zip not found at $sevenZip. Install it or edit the path in build.ps1."
}

[xml]$xml = Get-Content $manifest -Raw -Encoding UTF8
$version  = [string]$xml.extension.version

if ([string]::IsNullOrWhiteSpace($version)) {
    throw 'Could not read <version> from cskunenaseo.xml.'
}

# Shipped-file integrity list (Joomla-Brain INTEGRITY-CHECK.md). Prefer the
# submodule copy; fall back to a sibling Joomla-Brain checkout.
$integrityTool = @(
    (Join-Path $repoRoot '.joomla-brain\tools\integrity\New-IntegrityList.ps1'),
    (Join-Path (Split-Path $repoRoot -Parent) 'Joomla-Brain\tools\integrity\New-IntegrityList.ps1')
) | Where-Object { Test-Path $_ } | Select-Object -First 1

if (-not $integrityTool) {
    throw 'Joomla-Brain tools/integrity not found (run: git submodule update --init).'
}

& $integrityTool -ExtensionDir $pluginDir

$stamp   = Get-Date -Format 'yyyyMMdd_HHmm'
$zipName = "plg_system_cskunenaseo_v${version}_${stamp}.zip"
$zipPath = Join-Path $repoRoot $zipName

if (Test-Path $zipPath) {
    Remove-Item $zipPath -Force
}

Push-Location $pluginDir
try {
    & $sevenZip a -tzip $zipPath @items | Out-Null

    if ($LASTEXITCODE -ne 0) {
        throw "7-Zip exited with code $LASTEXITCODE."
    }
}
finally {
    Pop-Location
}

Write-Host ''
Write-Host "Built: $zipPath" -ForegroundColor Green
Write-Host "SHA-256: $((Get-FileHash $zipPath -Algorithm SHA256).Hash.ToLower())"
Write-Host ''
Write-Host 'Archive contents (look for D.... directory entries):' -ForegroundColor Cyan
& $sevenZip l $zipPath
