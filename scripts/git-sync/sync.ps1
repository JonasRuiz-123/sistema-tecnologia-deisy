param(
    [string]$RepoPath = "",
    [string]$Remote = "origin",
    [string]$Branch = "main",
    [string]$Source = "manual",
    [switch]$PullOnly,
    [switch]$DryRun
)

$ErrorActionPreference = "Continue"

if ([string]::IsNullOrWhiteSpace($RepoPath)) {
    $RepoPath = (Get-Item (Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path))).FullName
}

$StateRoot = if ($env:LOCALAPPDATA) { Join-Path $env:LOCALAPPDATA "SistemaFondasGitSync" } else { Join-Path $env:TEMP "SistemaFondasGitSync" }
if (-not (Test-Path $StateRoot)) {
    New-Item -ItemType Directory -Path $StateRoot -Force | Out-Null
}

$LogFile = Join-Path $StateRoot "sync.log"
$PauseFile = Join-Path $StateRoot "PAUSED"

function Write-SyncLog {
    param([string]$Message, [string]$Level = "INFO")
    $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    $line = "[$ts] [$Level] [$Source] $Message"
    try {
        if (Test-Path $LogFile) {
            if ((Get-Item $LogFile).Length -gt 1048576) {
                $backup = "$LogFile.1"
                if (Test-Path $backup) { Remove-Item $backup -Force -ErrorAction SilentlyContinue }
                Move-Item $LogFile $backup -Force -ErrorAction SilentlyContinue
            }
        }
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

function Invoke-Git {
    param([string[]]$GitArgs)
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = "git"
    $psi.WorkingDirectory = $RepoPath
    $psi.UseShellExecute = $false
    $psi.CreateNoWindow = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $psi.StandardOutputEncoding = [System.Text.Encoding]::UTF8
    $psi.StandardErrorEncoding = [System.Text.Encoding]::UTF8

    $escapedArgs = $GitArgs | ForEach-Object {
        if ($_ -match '[\s"]') { '"' + ($_ -replace '"', '\"') + '"' } else { $_ }
    }
    $psi.Arguments = $escapedArgs -join " "

    $proc = New-Object System.Diagnostics.Process
    $proc.StartInfo = $psi
    [void]$proc.Start()
    $stdoutTask = $proc.StandardOutput.ReadToEndAsync()
    $stderrTask = $proc.StandardError.ReadToEndAsync()
    $proc.WaitForExit()

    return [PSCustomObject]@{
        ExitCode = $proc.ExitCode
        StdOut   = ($stdoutTask.GetAwaiter().GetResult() -replace "`r`n", "`n").TrimEnd("`n")
        StdErr   = ($stderrTask.GetAwaiter().GetResult() -replace "`r`n", "`n").TrimEnd("`n")
    }
}

if (Test-Path $PauseFile) {
    Write-SyncLog "Sincronizacion pausada (archivo PAUSED presente)." "INFO"
    exit 0
}

if (-not (Test-Path (Join-Path $RepoPath ".git"))) {
    Write-SyncLog "No se encontro repositorio Git en $RepoPath" "ERROR"
    exit 1
}

$mutex = New-Object System.Threading.Mutex($false, "Local\SistemaFondasGitHubAutoSync")
$acquired = $false

try {
    $acquired = $mutex.WaitOne(30000)
    if (-not $acquired) {
        Write-SyncLog "Timeout esperando bloqueo de sincronizacion; otra ejecucion esta en curso." "WARN"
        exit 0
    }

    if ((Test-Path (Join-Path $RepoPath ".git\MERGE_HEAD")) -or
        (Test-Path (Join-Path $RepoPath ".git\rebase-merge")) -or
        (Test-Path (Join-Path $RepoPath ".git\rebase-apply"))) {
        Write-SyncLog "Hay un merge o rebase en progreso; se omite sincronizacion automatica." "WARN"
        exit 0
    }

    $branchRes = Invoke-Git @("rev-parse", "--abbrev-ref", "HEAD")
    if ($branchRes.ExitCode -ne 0 -or $branchRes.StdOut.Trim() -ne $Branch) {
        Write-SyncLog "Rama actual '$($branchRes.StdOut.Trim())' distinta de '$Branch'; se omite." "WARN"
        exit 0
    }

    if (-not $PullOnly -and -not $DryRun) {
        $phpBin = Find-PhpCli
        $schemaScript = Join-Path $RepoPath "scripts\export_schema.php"
        if ($phpBin -and (Test-Path $schemaScript)) {
            $psiSchema = New-Object System.Diagnostics.ProcessStartInfo
            $psiSchema.FileName = $phpBin
            $psiSchema.Arguments = "`"$schemaScript`""
            $psiSchema.WorkingDirectory = $RepoPath
            $psiSchema.UseShellExecute = $false
            $psiSchema.CreateNoWindow = $true
            $psiSchema.RedirectStandardOutput = $true
            $psiSchema.RedirectStandardError = $true
            $procSchema = New-Object System.Diagnostics.Process
            $procSchema.StartInfo = $psiSchema
            [void]$procSchema.Start()
            $schemaErr = $procSchema.StandardError.ReadToEnd()
            $procSchema.WaitForExit()
            if ($procSchema.ExitCode -ne 0) {
                Write-SyncLog "Aviso export_schema.php (codigo $($procSchema.ExitCode)): $($schemaErr.Trim())" "WARN"
            }
        }
    }

    $statusRes = Invoke-Git @("status", "--porcelain")
    if ($statusRes.ExitCode -ne 0) {
        Write-SyncLog "Error en git status: $($statusRes.StdErr)" "ERROR"
        exit 1
    }

    $hasLocalChanges = -not [string]::IsNullOrWhiteSpace($statusRes.StdOut)

    if ($PullOnly -and $hasLocalChanges) {
        Write-SyncLog "Hay cambios locales pendientes; pull-only diferido." "INFO"
        exit 0
    }

    if ($hasLocalChanges -and -not $PullOnly) {
        $lines = $statusRes.StdOut -split "`n" | Where-Object { $_.Trim() -ne "" }
        $paths = @()
        foreach ($l in $lines) {
            if ($l.Length -ge 4) {
                $p = $l.Substring(3).Trim().Trim('"')
                if ($p -match ' -> (.+)$') { $p = $Matches[1].Trim('"') }
                $paths += $p
            }
        }
        $previewCount = [Math]::Min(3, $paths.Count)
        $preview = ($paths[0..($previewCount - 1)]) -join ", "
        if ($paths.Count -gt 3) { $preview += " (+$($paths.Count - 3) mas)" }
        $stamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
        $commitMsg = "auto-sync ($Source): $preview [$stamp]"

        if ($DryRun) {
            Write-SyncLog "[DryRun] Se haria commit: $commitMsg" "INFO"
        } else {
            $addRes = Invoke-Git @("add", "-A")
            if ($addRes.ExitCode -ne 0) {
                Write-SyncLog "Error en git add -A: $($addRes.StdErr)" "ERROR"
                exit 1
            }

            $diffCached = Invoke-Git @("diff", "--cached", "--quiet")
            if ($diffCached.ExitCode -eq 1) {
                $commitRes = Invoke-Git @("commit", "-m", $commitMsg)
                if ($commitRes.ExitCode -ne 0) {
                    Write-SyncLog "Error en git commit: $($commitRes.StdErr) $($commitRes.StdOut)" "ERROR"
                    exit 1
                }
                Write-SyncLog "Commit creado: $commitMsg" "INFO"
            }
        }
    }

    $fetchRes = Invoke-Git @("fetch", $Remote, $Branch)
    if ($fetchRes.ExitCode -ne 0) {
        Write-SyncLog "Error en git fetch $Remote $Branch`: $($fetchRes.StdErr)" "ERROR"
        exit 1
    }

    $behindRes = Invoke-Git @("rev-list", "--count", "HEAD..$Remote/$Branch")
    $behind = 0
    if ($behindRes.ExitCode -eq 0) { [void][int]::TryParse($behindRes.StdOut.Trim(), [ref]$behind) }

    if ($behind -gt 0) {
        if ($DryRun) {
            Write-SyncLog "[DryRun] Hay $behind commit(s) nuevos en $Remote/$Branch." "INFO"
        } else {
            $pullRes = Invoke-Git @("pull", "--rebase", "--autostash", $Remote, $Branch)
            if ($pullRes.ExitCode -ne 0) {
                [void](Invoke-Git @("rebase", "--abort"))
                Write-SyncLog "Conflicto al integrar cambios remotos; rebase abortado. $($pullRes.StdErr)" "ERROR"
                exit 1
            }
            Write-SyncLog "Integrados $behind commit(s) desde $Remote/$Branch." "INFO"
        }
    }

    $aheadRes = Invoke-Git @("rev-list", "--count", "$Remote/$Branch..HEAD")
    $ahead = 0
    if ($aheadRes.ExitCode -eq 0) { [void][int]::TryParse($aheadRes.StdOut.Trim(), [ref]$ahead) }

    if ($ahead -gt 0) {
        if ($DryRun) {
            $pushDry = Invoke-Git @("push", "--dry-run", $Remote, $Branch)
            Write-SyncLog "[DryRun] Push simulado ($ahead commit(s)): exit=$($pushDry.ExitCode)" "INFO"
        } else {
            $pushRes = Invoke-Git @("push", $Remote, $Branch)
            if ($pushRes.ExitCode -ne 0) {
                Write-SyncLog "Error en git push $Remote $Branch`: $($pushRes.StdErr)" "ERROR"
                exit 1
            }
            Write-SyncLog "Push exitoso a $Remote/$Branch ($ahead commit(s))." "INFO"
        }
    } elseif ($DryRun) {
        $pushDry = Invoke-Git @("push", "--dry-run", $Remote, $Branch)
        Write-SyncLog "[DryRun] Repositorio al dia con $Remote/$Branch (dry-run exit=$($pushDry.ExitCode))." "INFO"
    }
}
finally {
    if ($acquired) {
        try { $mutex.ReleaseMutex() } catch {}
    }
    $mutex.Dispose()
}

exit 0
