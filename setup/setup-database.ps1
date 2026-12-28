<#
  Sets up PlaySphere on this computer. Run it once, in a terminal inside the project folder:

      powershell -ExecutionPolicy Bypass -File setup\setup-database.ps1

  Add -CheckOnly to look at everything and change nothing.

  What it does, after showing a summary and asking you:
    1. creates the new databases "playsphere_laravel" and "playsphere_laravel_test"
    2. creates the MySQL user "playsphere_app", which can only use these two databases, with a random password
    3. writes the file .env with that password (it is never shown and never goes to Git)
    4. creates the tables, adds games, heroes and articles, and copies the player accounts from the backup file

  What it never does: change, empty or delete an existing database, or overwrite an existing .env.
#>
param(
    [string]$MysqlHost = '127.0.0.1',
    [int]$Port = 3306,
    [string]$RootUser = 'root',
    [System.Security.SecureString]$RootPassword,
    [string]$MysqlExe = '',
    [string]$PlayerBackup = '',
    [switch]$WithoutPlayers,
    [switch]$CheckOnly,  # look at everything, change nothing
    [switch]$Yes         # do not ask before the changes, for automatic tests
)
$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
Set-Location $project

$script:started = $false
function Stop-Setup([string]$Text) {
    Write-Host ''
    Write-Host "STOPPED: $Text" -ForegroundColor Red
    if ($script:started) { Write-Host 'PlaySphere is only partly set up. docs\TROUBLESHOOTING.md, "The setup stopped half way", explains how to start again.' -ForegroundColor Yellow }
    else { Write-Host 'Nothing was changed.' }
    exit 1
}
function Write-Step([string]$Text) { Write-Host ''; Write-Host "== $Text" -ForegroundColor Cyan }

# ---------- everything is checked before anything is changed ----------
Write-Step 'Checking this computer'
if (Test-Path '.env') { Stop-Setup 'The file .env exists already, so PlaySphere is set up already. docs\TROUBLESHOOTING.md, "The setup stopped half way", explains how to start again.' }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { Stop-Setup 'PHP was not found. Open the terminal of Laragon, or add PHP to PATH.' }
$version = php -r 'echo PHP_VERSION_ID;'
if ([int]$version -lt 80300) { Stop-Setup 'PHP 8.3 or newer is needed.' }
# single quotes inside: Windows PowerShell drops double quotes when it starts another program
$missing = php -r "foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'exif', 'fileinfo', 'dom', 'curl'] as `$e) if (!extension_loaded(`$e)) echo `$e, ' ';"
if ($missing) { Stop-Setup "These PHP extensions are missing: $missing" }
if (-not (Test-Path 'vendor\autoload.php')) { Stop-Setup 'The PHP packages are missing. Run "composer install" first.' }
if (-not (Test-Path 'public\build\manifest.json')) { Stop-Setup 'The styles of the admin side are missing. Run "npm install" and "npm run build" first.' }

if (-not $MysqlExe) {
    $found = Get-Command mysql -ErrorAction SilentlyContinue
    if ($found) { $MysqlExe = $found.Source }
    else { $MysqlExe = Get-ChildItem 'D:\laragon\bin\mysql\*\bin\mysql.exe', 'C:\laragon\bin\mysql\*\bin\mysql.exe' -ErrorAction SilentlyContinue | Select-Object -Last 1 -ExpandProperty FullName }
}
if (-not $MysqlExe -or -not (Test-Path $MysqlExe)) { Stop-Setup 'mysql.exe was not found. Add -MysqlExe "path\to\mysql.exe" to the command.' }

if (-not $WithoutPlayers) {
    if (-not $PlayerBackup) {
        $PlayerBackup = Get-ChildItem (Join-Path (Split-Path -Parent $project) 'PlaySphere-Backups\player-database-*.sql') -ErrorAction SilentlyContinue | Sort-Object Name | Select-Object -Last 1 -ExpandProperty FullName
    }
    if (-not $PlayerBackup -or -not (Test-Path $PlayerBackup)) { Stop-Setup 'The backup file with the player accounts was not found. Add -PlayerBackup "path\to\file.sql", or -WithoutPlayers to start without accounts.' }
    Write-Host "Player accounts come from: $PlayerBackup"
}

if ($null -eq $RootPassword) { $RootPassword = Read-Host "Password of the MySQL user `"$RootUser`" (press Enter if it has none)" -AsSecureString }
$plain = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($RootPassword))

# the password goes through the environment of this one process, not through the command line
function Invoke-Mysql([string]$Sql) {
    $env:MYSQL_PWD = $plain
    try { $answer = $Sql | & $MysqlExe --no-defaults "--host=$MysqlHost" "--port=$Port" "--user=$RootUser" --batch --skip-column-names }
    finally { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
    if ($LASTEXITCODE -ne 0) { Stop-Setup 'MySQL did not accept this. Is MySQL started, and is the password right? The message above says more.' }
    return $answer
}

$serverVersion = Invoke-Mysql 'SELECT VERSION();'
Write-Host "PHP $(php -r 'echo PHP_VERSION;'), MySQL $serverVersion"
if ($serverVersion -match 'MariaDB' -or [int]($serverVersion.Split('.')[0]) -lt 8) { Stop-Setup 'MySQL 8 is needed. MariaDB and older versions do not know the text sorting that PlaySphere uses.' }
if ([int](Invoke-Mysql "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema IN ('playsphere_laravel','playsphere_laravel_test');") -gt 0) {
    Stop-Setup 'The database "playsphere_laravel" is there already and has tables. docs\TROUBLESHOOTING.md, "The setup stopped half way", explains what to do.'
}
$userExists = [int](Invoke-Mysql "SELECT COUNT(*) FROM mysql.user WHERE user = 'playsphere_app';") -gt 0
$others = @(Invoke-Mysql "SELECT schema_name FROM information_schema.schemata WHERE schema_name NOT IN ('mysql','information_schema','performance_schema','sys','playsphere_laravel','playsphere_laravel_test');")

# ---------- what is going to happen ----------
Write-Step 'What the setup will do'
Write-Host "  MySQL server:    ${MysqlHost}:$Port"
Write-Host '  New databases:   playsphere_laravel (32 tables) and playsphere_laravel_test (only for tests)'
Write-Host "  MySQL user:      playsphere_app, for these two databases only$(if ($userExists) { '. It exists already and gets a new password' })"
Write-Host '  New file:        .env in this folder, with the password of that user'
Write-Host "  Player accounts: $(if ($WithoutPlayers) { 'none' } else { 'copied from the backup file above, which stays as it is' })"
Write-Host "  Not touched:     $(if ($others) { $others -join ', ' } else { 'there are no other databases' })"

if ($CheckOnly) { Write-Host ''; Write-Host 'Check finished. Everything is ready and nothing was changed.' -ForegroundColor Green; exit 0 }
if (-not $Yes -and (Read-Host 'Type yes to start') -ne 'yes') { Stop-Setup 'You did not type yes.' }
$script:started = $true

# ---------- databases and user ----------
Write-Step 'Creating the databases and the limited MySQL user'
$bytes = New-Object byte[] 24
[Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$password = -join ($bytes | ForEach-Object { $_.ToString('x2') })
$sql = @'
CREATE DATABASE IF NOT EXISTS `playsphere_laravel` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE IF NOT EXISTS `playsphere_laravel_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
'@
foreach ($from in 'localhost', '127.0.0.1') {
    # the app itself can create and change tables but not delete one; only the test database is thrown away
    $sql += @"

CREATE USER IF NOT EXISTS 'playsphere_app'@'$from' IDENTIFIED BY '$password';
ALTER USER 'playsphere_app'@'$from' IDENTIFIED BY '$password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON ``playsphere\_laravel``.* TO 'playsphere_app'@'$from';
GRANT ALL PRIVILEGES ON ``playsphere\_laravel\_test``.* TO 'playsphere_app'@'$from';
"@
}
Invoke-Mysql $sql | Out-Null
$plain = $null
Write-Host 'Done.'

Write-Step 'Writing .env'
$settings = [IO.File]::ReadAllText("$project\.env.example")
$settings = $settings -replace '(?m)^DB_HOST=.*$', "DB_HOST=$MysqlHost" -replace '(?m)^DB_PORT=.*$', "DB_PORT=$Port" -replace '(?m)^DB_PASSWORD=.*$', "DB_PASSWORD=$password"
[IO.File]::WriteAllText("$project\.env", $settings, (New-Object Text.UTF8Encoding $false))
$password = $null
Write-Host 'Done. It holds the new password and is ignored by Git.'

function Invoke-Artisan {
    php artisan @args
    if ($LASTEXITCODE -ne 0) { Stop-Setup "`"php artisan $($args[0])`" did not finish. The message above says why." }
}
Invoke-Artisan key:generate --force

Write-Step 'Creating the tables and adding games, heroes and articles'
Invoke-Artisan migrate --force
Invoke-Artisan db:seed --force

if (-not $WithoutPlayers) {
    Write-Step 'Copying the player accounts from the backup file'
    Invoke-Artisan players:import $PlayerBackup
}

Write-Host ''
Write-Host 'PlaySphere is ready.' -ForegroundColor Green
Write-Host '  1. Create your administrator account:  php artisan admin:create-super'
Write-Host '  2. Start PlaySphere:                   double-click start-playsphere.bat'
Write-Host '  3. Open http://127.0.0.1:8001 (players) and http://127.0.0.1:8001/admin (administrators)'
