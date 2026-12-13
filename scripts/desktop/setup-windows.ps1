<#
.SYNOPSIS
    Installs what the Agentic DB Monitor desktop app (NativePHP) needs on Windows,
    then prepares the project so `composer native:dev` and `composer native:build:win` work.

.DESCRIPTION
    Checks first and only installs what is missing:
      - PHP 8.4.1 to 8.5 with the extensions the app uses, and Composer (via php.new)
      - Node.js 22+ and npm (via winget, or Chocolatey where winget is missing)
      - Git (via winget or Chocolatey)
      - OpenSSH client, used for SSH tunnels to remote databases (Windows feature)
    Then, unless -SkipProject is given: composer install, npm ci, .env, app key,
    SQLite database, migrations, frontend build and the Electron project (native:install).

.PARAMETER Check
    Only report what is present and what is missing. Installs nothing.

.PARAMETER SkipProject
    Install the tools but do not touch the project.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\desktop\setup-windows.ps1 -Check
    powershell -ExecutionPolicy Bypass -File scripts\desktop\setup-windows.ps1
#>
param(
    [switch]$Check,
    [switch]$SkipProject
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Resolve-Path (Join-Path $PSScriptRoot '..\..')

$MinPhp = [version]'8.4.1'
# The locked nette/schema and nette/utils allow PHP up to 8.5, so 8.6 and newer are refused.
$MaxPhpExclusive = [version]'8.6.0'
$MinNode = 22
$PhpExtensions = @('pdo_sqlite', 'sqlite3', 'mbstring', 'openssl', 'curl', 'zip', 'fileinfo', 'tokenizer', 'dom', 'xml', 'intl')
# Only needed to monitor a database of that kind, so a missing one is a warning, not a failure.
$DriverExtensions = [ordered]@{ pdo_mysql = 'MySQL'; pdo_pgsql = 'PostgreSQL' }

$missing = New-Object System.Collections.Generic.List[string]
$optional = New-Object System.Collections.Generic.List[string]

function Write-Ok($text)   { Write-Host "  [ok]      $text" -ForegroundColor Green }
function Write-Miss($text) { Write-Host "  [missing] $text" -ForegroundColor Yellow }
function Write-Opt($text)  { Write-Host "  [optional] $text" -ForegroundColor DarkYellow }
function Write-Step($text) { Write-Host "`n==> $text" -ForegroundColor Cyan }

function Test-Command($name) {
    return $null -ne (Get-Command $name -ErrorAction SilentlyContinue)
}

function Update-SessionPath {
    $machine = [Environment]::GetEnvironmentVariable('Path', 'Machine')
    $user = [Environment]::GetEnvironmentVariable('Path', 'User')
    $env:Path = "$machine;$user"
}

function Get-PhpVersion {
    if (-not (Test-Command 'php')) { return $null }
    $raw = (& php -r 'echo PHP_VERSION;' 2>$null)
    if (-not $raw) { return $null }
    return [version]($raw -replace '[^0-9.].*$', '')
}

function Get-NodeMajor {
    if (-not (Test-Command 'node')) { return $null }
    $raw = (& node -v 2>$null)
    if (-not $raw) { return $null }
    return [int](($raw.TrimStart('v')).Split('.')[0])
}

function Test-Tools {
    $script:missing.Clear()
    $script:optional.Clear()

    $php = Get-PhpVersion
    if ($php -and $php -ge $MinPhp -and $php -lt $MaxPhpExclusive) {
        Write-Ok "PHP $php"
        $modules = (& php -m) | ForEach-Object { $_.Trim().ToLower() }
        foreach ($ext in $PhpExtensions) {
            if ($modules -contains $ext) { continue }
            Write-Miss "PHP extension $ext"
            $script:missing.Add("php-ext:$ext")
        }
        foreach ($ext in $DriverExtensions.Keys) {
            if ($modules -contains $ext) { continue }
            Write-Opt "PHP extension ${ext}: needed only to monitor $($DriverExtensions[$ext]) databases"
            $script:optional.Add($ext)
        }
    } else {
        Write-Miss "PHP $MinPhp up to 8.5$(if ($php) { " (found $php)" })"
        $script:missing.Add('php')
    }

    if (Test-Command 'composer') { Write-Ok 'Composer' } else { Write-Miss 'Composer'; $script:missing.Add('composer') }

    $node = Get-NodeMajor
    if ($node -and $node -ge $MinNode) { Write-Ok "Node.js $(& node -v), npm $(& npm -v)" }
    else { Write-Miss "Node.js $MinNode or newer$(if ($node) { " (found v$node)" })"; $script:missing.Add('node') }

    if (Test-Command 'git') { Write-Ok 'Git' } else { Write-Miss 'Git'; $script:missing.Add('git') }

    if (Test-Command 'ssh') { Write-Ok 'OpenSSH client (for SSH tunnels)' }
    else { Write-Miss 'OpenSSH client (only needed for databases behind SSH)'; $script:missing.Add('ssh') }
}

# Uncomments (or adds) extension=<name> in php.ini when the extension's DLL is
# present. Static PHP builds, such as php.new's, have no DLLs to load.
# A relative extension_dir ("ext", the default) is relative to php.exe, not to
# the current folder, and a PHP without a loaded php.ini gets one made from
# php.ini-production next to php.exe.
function Enable-PhpExtensions($names) {
    $phpDir = Split-Path -Parent (Get-Command php).Source
    $ini = (& php -r 'echo php_ini_loaded_file();')
    if (-not $ini) {
        $template = Join-Path $phpDir 'php.ini-production'
        if (-not (Test-Path $template)) {
            Write-Host "  no php.ini is loaded and $template is missing; cannot enable extensions." -ForegroundColor Yellow
            return
        }
        $ini = Join-Path $phpDir 'php.ini'
        Copy-Item $template $ini
        Add-Content -Path $ini -Value "`r`nextension_dir = `"$(Join-Path $phpDir 'ext')`"`r`n" -Encoding ascii
        Write-Host "  created $ini from php.ini-production"
    }
    $extDir = (& php -r 'echo ini_get("extension_dir");')
    if (-not [System.IO.Path]::IsPathRooted($extDir)) { $extDir = Join-Path $phpDir $extDir }
    foreach ($name in $names) {
        $dll = Join-Path $extDir "php_$name.dll"
        if (-not (Test-Path $dll)) {
            Write-Host "  $name cannot be enabled: this PHP build has no $dll." -ForegroundColor Yellow
            Write-Host '    Use a PHP build that ships it, such as Laravel Herd or windows.php.net (Thread Safe x64 zip).'
            continue
        }
        $content = Get-Content $ini -Raw
        if ($content -match "(?m)^\s*;\s*extension\s*=\s*(php_)?$name(\.dll)?\s*$") {
            $content = [regex]::Replace($content, "(?m)^\s*;\s*(extension\s*=\s*(php_)?$name(\.dll)?)\s*$", '$1')
        } else {
            $content += "`r`nextension=$name`r`n"
        }
        Set-Content -Path $ini -Value $content -Encoding ascii
        Write-Host "  enabled $name in $ini"
    }
}

# PHP on Windows ships without CA certificates, so HTTPS from PHP (cURL error 60)
# fails until curl.cainfo points at a bundle; native:install needs it to
# download NativePHP's PHP binary. Composer is not affected: it brings its own.
# Uses the bundle curl.se publishes from Mozilla's list.
function Set-PhpCaBundle {
    $current = (& php -r 'echo ini_get("curl.cainfo");')
    if ($current -and (Test-Path $current)) { return }
    $ini = (& php -r 'echo php_ini_loaded_file();')
    if (-not $ini) {
        Write-Host '  no php.ini is loaded; cannot set a CA bundle for PHP.' -ForegroundColor Yellow
        return
    }
    $phpDir = Split-Path -Parent (Get-Command php).Source
    $bundle = Join-Path $phpDir 'cacert.pem'
    if (-not (Test-Path $bundle)) {
        Invoke-WebRequest -Uri 'https://curl.se/ca/cacert.pem' -OutFile $bundle -UseBasicParsing
    }
    Add-Content -Path $ini -Value "`r`ncurl.cainfo = `"$bundle`"`r`nopenssl.cafile = `"$bundle`"`r`n" -Encoding ascii
    Write-Host "  set curl.cainfo and openssl.cafile to $bundle"
}

# $ErrorActionPreference does not stop on a failing program (composer, npm, php):
# check its exit code instead, so a failed step is not followed by the next one.
# No param block on purpose: a plain function hands every token, "--force" too,
# to the program in $args instead of treating it as one of its own parameters.
function Invoke-Native {
    $command = $args[0]
    # Always an array: with a single argument, "$command, $rest = $args" makes
    # $rest a string, and splatting a string passes it one character at a time
    # ("npm ci" became "npm c i").
    $rest = @($args | Select-Object -Skip 1)
    & $command @rest
    if ($LASTEXITCODE -ne 0) { throw "$command $($rest -join ' ') failed with exit code $LASTEXITCODE." }
}

# winget where it exists (Windows 10 1809+ and 11); Chocolatey otherwise, as on
# Windows Server and older Windows 10 installs that never got App Installer.
function Install-WithWinget($id, $chocoId, $label) {
    if (Test-Command 'winget') {
        Write-Host "  installing $label with winget ($id)..."
        winget install --id $id --exact --silent --accept-package-agreements --accept-source-agreements
    } elseif (Test-Command 'choco') {
        Write-Host "  winget not found; installing $label with Chocolatey ($chocoId)..."
        choco install $chocoId -y --no-progress
    } else {
        throw "Neither winget nor Chocolatey is available. Install $label by hand, then run this script again."
    }
}

Write-Step 'Checking tools'
Test-Tools

if ($Check) {
    if ($missing.Count -eq 0) {
        Write-Host "`nEverything the desktop app needs is installed." -ForegroundColor Green
        if ($optional.Count -gt 0) { Write-Host "Optional, for some database types: $($optional -join ', ')" -ForegroundColor DarkYellow }
        exit 0
    }
    Write-Host "`nMissing: $($missing -join ', ')" -ForegroundColor Yellow
    exit 1
}

if ($missing.Count -gt 0 -or $optional.Count -gt 0) {
    Write-Step 'Installing missing tools'

    if ($missing.Contains('php') -or $missing.Contains('composer')) {
        # php.new installs PHP and Composer for the current user, no admin rights needed.
        Write-Host '  installing PHP 8.4 and Composer with php.new...'
        [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072
        Invoke-Expression ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.4'))
    }
    $extensions = @($missing | Where-Object { $_ -like 'php-ext:*' } | ForEach-Object { $_.Substring(8) }) + @($optional)
    if ($extensions.Count -gt 0 -and -not $missing.Contains('php')) { Enable-PhpExtensions $extensions }

    if ($missing.Contains('node')) { Install-WithWinget 'OpenJS.NodeJS.LTS' 'nodejs-lts' 'Node.js LTS' }
    if ($missing.Contains('git')) { Install-WithWinget 'Git.Git' 'git' 'Git' }
    if ($missing.Contains('ssh')) {
        $isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
        if ($isAdmin) {
            Add-WindowsCapability -Online -Name 'OpenSSH.Client~~~~0.0.1.0' | Out-Null
        } else {
            Write-Host '  OpenSSH client needs an administrator shell. Run this once as administrator:' -ForegroundColor Yellow
            Write-Host "    Add-WindowsCapability -Online -Name 'OpenSSH.Client~~~~0.0.1.0'"
        }
    }

    Update-SessionPath
    Write-Step 'Checking again'
    Test-Tools

    $blocking = $missing | Where-Object { $_ -ne 'ssh' }
    if ($blocking) {
        Write-Host "`nStill missing: $($blocking -join ', '). Open a new terminal (so PATH is reloaded) and run this script again." -ForegroundColor Yellow
        exit 1
    }
}

if ($SkipProject) { Write-Host "`nTools are ready." -ForegroundColor Green; exit 0 }

Write-Step "Preparing the project in $ProjectRoot"
Set-PhpCaBundle
Push-Location $ProjectRoot
try {
    Invoke-Native composer install --no-interaction
    if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
    # Only a new .env gets a key: replacing APP_KEY makes the encrypted
    # database passwords and AI API keys already saved unreadable.
    if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=.+' -Quiet)) { Invoke-Native php artisan key:generate --no-interaction }
    if (-not (Test-Path 'database\database.sqlite')) { New-Item -ItemType File 'database\database.sqlite' | Out-Null }
    Invoke-Native php artisan migrate --force --no-interaction
    Invoke-Native npm ci
    Invoke-Native npm run build
    Invoke-Native php artisan native:install --force --no-interaction
} finally {
    Pop-Location
}

Write-Host "`nDone. Run the desktop app with:  composer native:dev" -ForegroundColor Green
Write-Host 'Build a Windows installer with:   composer native:build:win' -ForegroundColor Green
