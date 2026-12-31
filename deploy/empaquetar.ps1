# Arma el paquete de deploy en deploy\salida\. Con -Subir, además lo sube.
#   powershell -ExecutionPolicy Bypass -File deploy\empaquetar.ps1 -Subir
param(
    [switch]$Subir,
    [string]$Servidor = 'cotiza-hosting'
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

$tar = 'C:\Windows\System32\tar.exe'
$scp = 'C:\Windows\System32\OpenSSH\scp.exe'

function Frenar([string]$mensaje) {
    Write-Host "`nFRENADO: $mensaje" -ForegroundColor Red
    exit 1
}

function Correr([string]$que, [scriptblock]$comando) {
    Write-Host "`n== $que" -ForegroundColor Cyan
    & $comando
    if ($LASTEXITCODE -ne 0) { Frenar "falló: $que" }
}

function Ver-Cambios {
    $cambios = git status --porcelain
    if ($LASTEXITCODE -ne 0) { Frenar 'git status falló.' }
    $cambios
}

if (Test-Path 'public\hot') {
    Frenar 'está corriendo "npm run dev" (existe public\hot). Frenalo con Ctrl+C y probá de nuevo.'
}

$cambios = Ver-Cambios
if ($cambios) {
    $cambios | Write-Host
    Frenar 'hay cambios sin commitear. El paquete sale del último commit.'
}
Write-Host 'Último commit:' -ForegroundColor Cyan
git log -1 --format='%h  %ad  %s' --date=format:'%d/%m/%Y %H:%M'

Correr 'npm ci' { npm ci }
Correr 'npm run build' { npm run build }

# Paleta, manifest, offline.html y sw.js se commitean: el build no puede cambiarlos.
foreach ($generado in 'resources/pdf/paleta.json', 'public/manifest.webmanifest', 'public/offline.html', 'public/sw.js') {
    git ls-files --error-unmatch $generado | Out-Null
    if ($LASTEXITCODE -ne 0) { Frenar "$generado no está commiteado." }
}
$cambios = Ver-Cambios
if ($cambios) {
    $cambios | Write-Host
    Frenar 'el build cambió archivos commiteados. Revisalos, commitealos y empaquetá de nuevo.'
}

$commit = (git rev-parse --short HEAD).Trim()
$nombre = "cotiza-$commit.tar.gz"
$paquete = "deploy/salida/$nombre"
$base = 'deploy/salida/base.tar'
New-Item -ItemType Directory -Force 'deploy/salida' | Out-Null

# El código del commit más los assets compilados. Sin vendor ni node_modules.
Correr 'git archive' { git archive --format=tar -o $base HEAD }
Correr 'comprimir' { & $tar -czf $paquete "@$base" public/build }
Remove-Item $base

$hash = (Get-FileHash $paquete -Algorithm SHA256).Hash.ToLower()
[IO.File]::WriteAllText((Join-Path (Get-Location) "$paquete.sha256"), "$hash  $nombre`n")

$megas = [math]::Round((Get-Item $paquete).Length / 1MB, 1)
Write-Host "`nPaquete listo: $paquete ($megas MB)" -ForegroundColor Green

if ($Subir) {
    Correr "subir a $Servidor" {
        & $scp -o BatchMode=yes -o IdentitiesOnly=yes $paquete "$paquete.sha256" "${Servidor}:cotiza/paquetes/"
    }
    Write-Host "Subido a ~/cotiza/paquetes/" -ForegroundColor Green
}
else {
    Write-Host 'Para subirlo:'
    Write-Host "& $scp -o BatchMode=yes -o IdentitiesOnly=yes $paquete $paquete.sha256 ${Servidor}:cotiza/paquetes/"
}

Write-Host "`nNombre del paquete (se usa en el ensayo y en el deploy): $nombre" -ForegroundColor Yellow
