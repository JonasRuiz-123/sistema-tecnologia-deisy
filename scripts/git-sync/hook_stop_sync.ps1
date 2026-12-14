$ErrorActionPreference = "Continue"
$SyncDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RepoPath = (Get-Item (Split-Path -Parent (Split-Path -Parent $SyncDir))).FullName
$RepoName = Split-Path -Leaf $RepoPath
$SyncScript = Join-Path $SyncDir "sync.ps1"

try {
    $rawInput = [Console]::In.ReadToEnd()
    $shouldRun = $true

    if (-not [string]::IsNullOrWhiteSpace($rawInput)) {
        try {
            $payload = $rawInput | ConvertFrom-Json
            $pathsText = ""
            if ($payload.cwd) { $pathsText += $payload.cwd + ";" }
            if ($payload.workspacePaths) { $pathsText += ($payload.workspacePaths -join ";") }
            if ($pathsText -and ($pathsText -notmatch [Regex]::Escape($RepoName)) -and ($pathsText -notmatch "sistematecnologia")) {
                $shouldRun = $false
            }
        } catch {}
    }

    if ($shouldRun -and (Test-Path $SyncScript)) {
        & $SyncScript -RepoPath $RepoPath -Source "antigravity-hook" *> $null
    }
} catch {}

[Console]::Out.WriteLine("{}")
exit 0
