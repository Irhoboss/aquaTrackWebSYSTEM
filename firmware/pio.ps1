# Use the project-local PlatformIO Core installed during setup, or one on PATH.
$taskRoot = Split-Path -Parent $PSScriptRoot
$taskPio = Join-Path $taskRoot '.tools\pio\Scripts\platformio.exe'
if (Test-Path -LiteralPath $taskPio) {
    $env:PLATFORMIO_CORE_DIR = Join-Path $taskRoot '.tools\platformio-core'
} else {
    $taskCommand = Get-Command pio -ErrorAction SilentlyContinue
    if (!$taskCommand) { throw 'Open the PlatformIO terminal in VS Code to install PlatformIO Core first.' }
    $taskPio = $taskCommand.Source
}
Push-Location $PSScriptRoot
try { & $taskPio @args }
finally { Pop-Location }
exit $LASTEXITCODE
