Set fso = CreateObject("Scripting.FileSystemObject")
SyncDir = fso.GetParentFolderName(WScript.ScriptFullName)
WatchScript = fso.BuildPath(SyncDir, "watch.ps1")
Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File """ & WatchScript & """", 0, False
