$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$php = (Get-Command php).Source
$logDir = Join-Path $root 'writable\logs'
New-Item -ItemType Directory -Force -Path $logDir | Out-Null

# Puerto de la app: el de app.baseURL en .env (8080 si no hay)
$appPort = 8080
$envFile = Join-Path $root '.env'
if ((Test-Path $envFile) -and ((Get-Content $envFile -Raw) -match "app\.baseURL\s*=\s*'?https?://[^:/']+:(\d+)")) {
    $appPort = [int]$Matches[1]
}

# MariaDB: instalación standalone 13.1 o la de XAMPP
$mariaCandidates = @(
    @{ exe = 'C:\Program Files\MariaDB 13.1\bin\mariadbd.exe'; args = '--defaults-file="C:\Program Files\MariaDB 13.1\data\my.ini"' },
    @{ exe = 'C:\xampp\mysql\bin\mysqld.exe'; args = '--defaults-file="C:\xampp\mysql\bin\my.ini" --standalone' }
)
$maria = $mariaCandidates | Where-Object { Test-Path $_.exe } | Select-Object -First 1

function Ensure-Port($port, $action) {
    $up = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
    if (-not $up) {
        & $action
    }
}

# 1. MariaDB (3306)
Ensure-Port 3306 {
    if (-not $maria) { throw 'MariaDB no encontrada (ni MariaDB 13.1 ni XAMPP).' }
    Start-Process -FilePath $maria.exe -ArgumentList $maria.args -WindowStyle Hidden
}

# 2. PHP / CodeIgniter 4 (php -S directo: `spark serve` relanza el server en otro puerto si se le mata)
Ensure-Port $appPort {
    $rewrite = Join-Path $root 'vendor\codeigniter4\framework\system\rewrite.php'
    Start-Process -FilePath $php -ArgumentList '-S',"localhost:$appPort",'-t','public',"`"$rewrite`"" -WorkingDirectory $root -WindowStyle Hidden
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
    Start-Process -FilePath 'node' -ArgumentList 'src/index.js' -WorkingDirectory (Join-Path $root 'services\agents') -WindowStyle Hidden
}

Start-Sleep -Seconds 3

foreach ($p in @(3306, $appPort, 3101, 3102, 3103)) {
    $up = [bool](Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue)
    Write-Host "PORT_${p}_UP=$up"
}
