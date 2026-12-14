param(
    [string]$RepoPath = "",
    [int]$DebounceSeconds = 5,
    [int]$RemotePollSeconds = 60
)

$ErrorActionPreference = "Continue"
$SyncDir = Split-Path -Parent $MyInvocation.MyCommand.Path
if ([string]::IsNullOrWhiteSpace($RepoPath)) {
    $RepoPath = (Get-Item (Split-Path -Parent (Split-Path -Parent $SyncDir))).FullName
}
$SyncScript = Join-Path $SyncDir "sync.ps1"

$StateRoot = if ($env:LOCALAPPDATA) { Join-Path $env:LOCALAPPDATA "SistemaFondasGitSync" } else { Join-Path $env:TEMP "SistemaFondasGitSync" }
if (-not (Test-Path $StateRoot)) {
    New-Item -ItemType Directory -Path $StateRoot -Force | Out-Null
}
$LogFile = Join-Path $StateRoot "sync.log"
$PidFile = Join-Path $StateRoot "watcher.pid"
$PauseFile = Join-Path $StateRoot "PAUSED"

function Write-WatcherLog {
    param([string]$Message, [string]$Level = "INFO")
    $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    $line = "[$ts] [$Level] [watcher] $Message"
    try {
        [System.IO.File]::AppendAllText($LogFile, $line + [Environment]::NewLine, [System.Text.UTF8Encoding]::new($false))
    } catch {}
}

function Find-PhpCli {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd -and (Test-Path $cmd.Source)) { return $cmd.Source }
    foreach ($candidate in @("C:\xampp\php\php.exe", "D:\xampp\php\php.exe")) {
        if (Test-Path $candidate) { return $candidate }
    }
    return $null
}

$watcherMutex = New-Object System.Threading.Mutex($false, "Local\SistemaFondasGitHubWatcher")
$hasLock = $false
try {
    $hasLock = $watcherMutex.WaitOne(0)
} catch [System.Threading.AbandonedMutexException] {
    $hasLock = $true
}

if (-not $hasLock) { exit 0 }

$fsw = $null
$subs = @()

try {
    [System.IO.File]::WriteAllText($PidFile, $PID.ToString(), [System.Text.UTF8Encoding]::new($false))
    Write-WatcherLog "Monitor iniciado (PID=$PID) observando $RepoPath" "INFO"

    $fsw = New-Object System.IO.FileSystemWatcher
    $fsw.Path = $RepoPath
    $fsw.Filter = "*"
    $fsw.IncludeSubdirectories = $true
    $fsw.NotifyFilter = [System.IO.NotifyFilters]::FileName -bor
                        [System.IO.NotifyFilters]::DirectoryName -bor
                        [System.IO.NotifyFilters]::LastWrite -bor
                        [System.IO.NotifyFilters]::Size
    $fsw.InternalBufferSize = 65536

    $state = [hashtable]::Synchronized(@{
        Pending       = $false
        LastChangeUtc = [DateTime]::UtcNow
        LastPollUtc   = [DateTime]::UtcNow
    })

    $ignorePattern = '(\\.git(\\|$)|\\logs(\\|$)|\\backups(\\|$)|\\uploads\\(reposos|adjuntos)(\\|$)|\\.idea(\\|$)|\\.env$|\.bak$|\.rota$|~$|\.tmp$)'

    $action = {
        param($sender, $e)
        $path = $e.FullPath
        if ($path -and ($path -notmatch $Event.MessageData.Pattern)) {
            $Event.MessageData.State.Pending = $true
            $Event.MessageData.State.LastChangeUtc = [DateTime]::UtcNow
        }
    }

    $msgData = @{
        State   = $state
        Pattern = $ignorePattern
    }

    $subs += Register-ObjectEvent -InputObject $fsw -EventName "Changed" -Action $action -MessageData $msgData
    $subs += Register-ObjectEvent -InputObject $fsw -EventName "Created" -Action $action -MessageData $msgData
    $subs += Register-ObjectEvent -InputObject $fsw -EventName "Deleted" -Action $action -MessageData $msgData
    $subs += Register-ObjectEvent -InputObject $fsw -EventName "Renamed" -Action $action -MessageData $msgData

    $fsw.EnableRaisingEvents = $true

    while ($true) {
        Start-Sleep -Seconds 1

        if (Test-Path $PauseFile) { continue }

        $now = [DateTime]::UtcNow

        if ($state.Pending -and (($now - $state.LastChangeUtc).TotalSeconds -ge $DebounceSeconds)) {
            $state.Pending = $false
            & $SyncScript -RepoPath $RepoPath -Source "watcher" | Out-Null
            $state.LastPollUtc = [DateTime]::UtcNow
            continue
        }

        if (-not $state.Pending -and (($now - $state.LastPollUtc).TotalSeconds -ge $RemotePollSeconds)) {
            $state.LastPollUtc = $now
            $phpBin = Find-PhpCli
            $schemaScript = Join-Path $RepoPath "scripts\export_schema.php"
            if ($phpBin -and (Test-Path $schemaScript)) {
                & $phpBin $schemaScript *> $null
            }
            if (-not $state.Pending) {
                & $SyncScript -RepoPath $RepoPath -Source "remote-poll" -PullOnly | Out-Null
            }
        }
    }
}
finally {
    if ($fsw) {
        $fsw.EnableRaisingEvents = $false
        $fsw.Dispose()
    }
    foreach ($s in $subs) {
        if ($s) {
            Unregister-Event -SubscriptionId $s.SubscriptionId -ErrorAction SilentlyContinue
            Remove-Job -Id $s.Id -Force -ErrorAction SilentlyContinue
        }
    }
    if (Test-Path $PidFile) { Remove-Item $PidFile -Force -ErrorAction SilentlyContinue }
    Write-WatcherLog "Monitor detenido (PID=$PID)." "INFO"
    try { $watcherMutex.ReleaseMutex() } catch {}
    $watcherMutex.Dispose()
}
