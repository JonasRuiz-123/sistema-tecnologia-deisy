param(
    [ValidateSet("status", "start", "stop", "pause", "resume", "sync-now", "install-startup", "uninstall-startup")]
    [string]$Action = "status"
)

$SyncDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RepoPath = (Get-Item (Split-Path -Parent (Split-Path -Parent $SyncDir))).FullName
$StateRoot = if ($env:LOCALAPPDATA) { Join-Path $env:LOCALAPPDATA "SistemaFondasGitSync" } else { Join-Path $env:TEMP "SistemaFondasGitSync" }
if (-not (Test-Path $StateRoot)) { New-Item -ItemType Directory -Path $StateRoot -Force | Out-Null }

$PidFile = Join-Path $StateRoot "watcher.pid"
$PauseFile = Join-Path $StateRoot "PAUSED"
$LogFile = Join-Path $StateRoot "sync.log"
$VbsPath = Join-Path $SyncDir "launch_watcher.vbs"
$SyncScript = Join-Path $SyncDir "sync.ps1"
$ShortcutPath = Join-Path ([Environment]::GetFolderPath('Startup')) "SistemaFondasGitHubSync.lnk"

function Get-WatcherProcess {
    if (Test-Path $PidFile) {
        $pidVal = 0
        if ([int]::TryParse((Get-Content $PidFile -ErrorAction SilentlyContinue | Select-Object -First 1), [ref]$pidVal)) {
            $proc = Get-Process -Id $pidVal -ErrorAction SilentlyContinue
            if ($proc) { return $proc }
        }
    }
    return $null
}

switch ($Action) {
    "status" {
        $proc = Get-WatcherProcess
        $paused = Test-Path $PauseFile
        $startup = Test-Path $ShortcutPath
        Write-Output "Repo:    $RepoPath"
        Write-Output "Watcher: $(if ($proc) { "RUNNING (PID $($proc.Id))" } else { 'STOPPED' })"
        Write-Output "Startup: $startup"
        Write-Output "Paused:  $paused"
        if (Test-Path $LogFile) {
            Write-Output "--- Ultimos registros ---"
            Get-Content $LogFile -Tail 10
        }
    }
    "start" {
        $proc = Get-WatcherProcess
        if ($proc) {
            Write-Output "El monitor ya esta corriendo (PID $($proc.Id))."
        } else {
            Start-Process -FilePath "wscript.exe" -ArgumentList "`"$VbsPath`"" -WindowStyle Hidden
            for ($i = 0; $i -lt 10; $i++) {
                Start-Sleep -Seconds 1
                $proc = Get-WatcherProcess
                if ($proc) { break }
            }
            Write-Output "Monitor iniciado: $(if ($proc) { "PID $($proc.Id)" } else { 'verifique sync.log' })"
        }
    }
    "stop" {
        $proc = Get-WatcherProcess
        if ($proc) {
            Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
            Remove-Item $PidFile -Force -ErrorAction SilentlyContinue
            Write-Output "Monitor detenido (PID $($proc.Id))."
        } else {
            Write-Output "El monitor no estaba corriendo."
        }
    }
    "pause" {
        [System.IO.File]::WriteAllText($PauseFile, (Get-Date -Format o))
        Write-Output "Sincronizacion automatica PAUSADA."
    }
    "resume" {
        if (Test-Path $PauseFile) { Remove-Item $PauseFile -Force }
        Write-Output "Sincronizacion automatica REANUDADA."
    }
    "sync-now" {
        & $SyncScript -RepoPath $RepoPath -Source "manual"
        if (Test-Path $LogFile) { Get-Content $LogFile -Tail 5 }
    }
    "install-startup" {
        $shell = New-Object -ComObject WScript.Shell
        $sc = $shell.CreateShortcut($ShortcutPath)
        $sc.TargetPath = "wscript.exe"
        $sc.Arguments = "`"$VbsPath`""
        $sc.WorkingDirectory = $SyncDir
        $sc.WindowStyle = 7
        $sc.Save()
        Write-Output "Inicio automatico configurado en: $ShortcutPath"
    }
    "uninstall-startup" {
        if (Test-Path $ShortcutPath) {
            Remove-Item $ShortcutPath -Force
            Write-Output "Inicio automatico eliminado."
        } else {
            Write-Output "No habia acceso directo configurado."
        }
    }
}
