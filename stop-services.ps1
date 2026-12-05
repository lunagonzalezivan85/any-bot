# MariaDB (3306) se deja corriendo: puede ser compartida con otros proyectos (XAMPP).
$appPort = 8080
$envFile = Join-Path $PSScriptRoot '.env'
if ((Test-Path $envFile) -and ((Get-Content $envFile -Raw) -match "app\.baseURL\s*=\s*'?https?://[^:/']+:(\d+)")) {
    $appPort = [int]$Matches[1]
}

foreach ($p in @($appPort, 3101, 3102, 3103)) {
    $conns = Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue
    foreach ($c in $conns) {
        Stop-Process -Id $c.OwningProcess -Force -ErrorAction SilentlyContinue
    }
}
Write-Host 'Servicios detenidos.'
