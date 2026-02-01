# tests/start_debug_smtp.ps1
# Starts a Python debugging SMTP server on port 1025 (if Python3 is available)
# Usage: .\start_debug_smtp.ps1

$port = 1025
Write-Host "Attempting to start SMTP debug server on localhost:$port"
$py = Get-Command python -ErrorAction SilentlyContinue
if (-not $py) { $py = Get-Command python3 -ErrorAction SilentlyContinue }
if (-not $py) { Write-Host "Python not found on PATH. Install Python 3 to use this script."; exit 1 }

# Start Python smtpd debug server in background
$command = "$($py.Path) -u -c \"import smtpd, asyncore; smtpd.DebuggingServer(('localhost', $port), None); asyncore.loop()\""
Write-Host "Running: $command"
Start-Process -NoNewWindow -FilePath $py.Path -ArgumentList @('-u','-c','"import smtpd, asyncore; smtpd.DebuggingServer((\'localhost\',$port), None); asyncore.loop()"') -PassThru | Out-Null
Write-Host "SMTP debug server started on localhost:$port (check output in the process console). Use Ctrl-C in that console to stop it."