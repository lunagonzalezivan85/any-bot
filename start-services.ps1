$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$php = 'C:\Users\ILUNA\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
$mariadbd = 'C:\Program Files\MariaDB 13.1\bin\mariadbd.exe'
$mariaIni = 'C:\Program Files\MariaDB 13.1\data\my.ini'
$logDir = Join-Path $root 'writable\logs'
New-Item -ItemType Directory -Force -Path $logDir | Out-Null

function Ensure-Port($port, $action) {
    $up = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
    if (-not $up) {
        & $action
    }
}

# 1. MariaDB (3306)
Ensure-Port 3306 {
    Start-Process -FilePath $mariadbd -ArgumentList "--defaults-file=`"$mariaIni`"" -WindowStyle Hidden
}

# 2. PHP / CodeIgniter 4 (8080)
Ensure-Port 8080 {
    Start-Process -FilePath $php -ArgumentList 'spark','serve','--host','localhost','--port','8080' -WorkingDirectory $root -WindowStyle Hidden
}

# 3. Scraper Node (3101)
Ensure-Port 3101 {
    Start-Process -FilePath 'node' -ArgumentList 'src/index.js' -WorkingDirectory (Join-Path $root 'services\scraper') -WindowStyle Hidden
}

# 4. WhatsApp Baileys Node (3102)
Ensure-Port 3102 {
    Start-Process -FilePath 'node' -ArgumentList 'src/index.js' -WorkingDirectory (Join-Path $root 'services\whatsapp') -WindowStyle Hidden
}

# 5. Motor de agentes IA Node (3103)
Ensure-Port 3103 {
    Start-Process -FilePath 'node' -ArgumentList 'src/index.js' -WorkingDirectory (Join-Path $root 'servicesgents') -WindowStyle Hidden
}

Start-Sleep -Seconds 3

foreach ($p in @(3306, 8080, 3101, 3102, 3103)) {
    $up = [bool](Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue)
    Write-Host "PORT_${p}_UP=$up"
}
