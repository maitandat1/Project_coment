# tests/setup_environment.ps1
# Quick setup helper for Windows/XAMPP: checks PHP, MySQL, Apache and can import schema
Param(
    [switch]$ImportSchema,
    [string]$MySQLUser = 'root',
    [string]$MySQLPass = ''
)

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
Write-Host "Project root: $projectRoot"

# Check PHP
$phpPath = 'C:\xampp\php\php.exe'
if (Test-Path $phpPath) {
    Write-Host "Found PHP: $phpPath" -ForegroundColor Green
} else {
    Write-Warning "PHP not found at $phpPath. Ensure XAMPP is installed and PHP path is correct."
}

# Check Apache (port 80) and MySQL (port 3306)
function Test-PortOpen($host, $port) {
    try { $r = Test-NetConnection -ComputerName $host -Port $port -WarningAction SilentlyContinue; return $r.TcpTestSucceeded } catch { return $false }
}
$apacheUp = Test-PortOpen 'localhost' 80
$mysqlUp = Test-PortOpen 'localhost' 3306

if ($apacheUp) { Write-Host "Apache appears to be running on port 80" -ForegroundColor Green } else { Write-Warning "Apache not reachable on port 80" }
if ($mysqlUp) { Write-Host "MySQL appears to be running on port 3306" -ForegroundColor Green } else { Write-Warning "MySQL not reachable on port 3306" }

if (-not $apacheUp -or -not $mysqlUp) {
    Write-Host "If you're using XAMPP, open XAMPP Control Panel and start Apache and MySQL." -ForegroundColor Yellow
    Write-Host "You can try to start Apache/MySQL from this script (requires admin)." -ForegroundColor Yellow
    $tryStart = Read-Host "Attempt to start Apache & MySQL now? (y/N)"
    if ($tryStart -match '^[yY]') {
        $xamppCtrl = 'C:\xampp\xampp-control.exe'
        if (Test-Path $xamppCtrl) {
            Write-Host "Launching XAMPP Control Panel..."; Start-Process -FilePath $xamppCtrl; Start-Sleep -Seconds 2
            Write-Host "Wait and re-run this script after starting services."; exit
        }
        # fallback: try starting daemons (may require admin)
        $httpd = 'C:\xampp\apache\bin\httpd.exe'
        $mysqld = 'C:\xampp\mysql\bin\mysqld.exe'
        if (Test-Path $httpd) { Start-Process -FilePath $httpd -ArgumentList '-k start' -Verb RunAs; Write-Host "Attempted to start Apache" }
        if (Test-Path $mysqld) { Start-Process -FilePath $mysqld -Verb RunAs; Write-Host "Attempted to start MySQL" }
        Start-Sleep -Seconds 3
        $apacheUp = Test-PortOpen 'localhost' 80
        $mysqlUp = Test-PortOpen 'localhost' 3306
    }
}

if ($mysqlUp -and $ImportSchema) {
    Write-Host "Importing DB schema (db/schema.sql) using mysql.exe..." -ForegroundColor Green
    $mysqlExe = 'C:\xampp\mysql\bin\mysql.exe'
    if (-not (Test-Path $mysqlExe)) { Write-Warning "mysql.exe not found at $mysqlExe, ensure XAMPP installed"; exit }
    $schemaFile = Join-Path $projectRoot 'db\schema.sql'
    if (-not (Test-Path $schemaFile)) { Write-Warning "Schema file not found: $schemaFile"; exit }
    $cmd = "`"$mysqlExe`" -u $MySQLUser" + (if ($MySQLPass -ne '') { " -p$MySQLPass" } else { "" }) + " < `"$schemaFile`""
    Write-Host "Executing: $cmd"
    # Use cmd.exe to support redirection
    Start-Process -FilePath cmd.exe -ArgumentList "/c", $cmd -Wait -NoNewWindow
    Write-Host "Schema import attempted. Check DB 'company_forum' and tables." -ForegroundColor Green
}

Write-Host "Environment checks complete. Next steps:" -ForegroundColor Cyan
Write-Host " - Ensure Apache & MySQL are running in XAMPP Control Panel" -ForegroundColor Cyan
Write-Host " - Run: C:\xampp\php\php.exe tests\run_all.php  (or use tests/run_all.php to run tests)" -ForegroundColor Cyan
Write-Host " - If using E2E tests, set BASE_URL env var in PowerShell: `\$env:BASE_URL='http://localhost/Project%20coment'`" -ForegroundColor Cyan
Write-Host " - To import schema run this script with -ImportSchema switch (requires mysql.exe accessible)" -ForegroundColor Cyan
