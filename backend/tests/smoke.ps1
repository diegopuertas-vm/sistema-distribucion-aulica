param([string]$Base = 'http://localhost:8080/sistema-distribucion-aulica/backend/public/index.php')
$ErrorActionPreference = 'Stop'
foreach ($test in @(@('health', 0), @('periodos', 1), @('aulas', 8), @('encuentros&periodo=1', 22))) {
    $r = Invoke-RestMethod -Uri "$($Base)?route=$($test[0])"
    if (-not $r.success) { throw "Error: $($test[0])" }
    if ($test[1] -gt 0 -and @($r.data).Count -ne $test[1]) { throw "Cantidad inesperada: $($test[0])" }
    if ($test[0] -eq 'health' -and $r.data.database -ne 'ok') { throw 'Base no disponible' }
    Write-Host "OK: $($test[0])"
}
$r = Invoke-RestMethod -Uri "$($Base)?route=contexto&periodo=1"
if (-not $r.success -or @($r.data.encuentros).Count -ne 22) { throw 'Contexto incorrecto' }
Write-Host 'OK: contexto'
