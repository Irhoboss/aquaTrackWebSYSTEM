param([string]$Port = 'COM5', [string]$ApiUrl = 'http://127.0.0.1:8002/api/v1/readings')
$ErrorActionPreference = 'Stop'
$taskPython = Join-Path (Split-Path -Parent $PSScriptRoot) '.tools\pio\Scripts\python.exe'
if (!(Test-Path -LiteralPath $taskPython)) {
    throw 'Project-local Python is missing. Install Python and bridge/requirements.txt, then run bridge/usb_bridge.py.'
}
& $taskPython -u (Join-Path $PSScriptRoot 'bridge\usb_bridge.py') --port $Port --api-url $ApiUrl
exit $LASTEXITCODE
