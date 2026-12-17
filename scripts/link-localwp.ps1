param(
  [string]$SitePath = ""
)

$ErrorActionPreference = "Stop"
$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$PluginSrc = Join-Path $RepoRoot "wordpress\lf-headless"
$EnvFile = Join-Path $RepoRoot ".env.local"

if (-not (Test-Path $PluginSrc)) {
  Write-Error "No existe el plugin en: $PluginSrc"
}

if (-not $SitePath) {
  $SitesJson = Join-Path $env:APPDATA "Local\sites.json"
  if (Test-Path $SitesJson) {
    $raw = Get-Content $SitesJson -Raw | ConvertFrom-Json
    $sites = @($raw.PSObject.Properties | ForEach-Object { $_.Value } | Where-Object { $_.path })
    if ($sites.Count -eq 1) {
      $site = $sites[0]
      $SitePath = $site.path
      Write-Host "Sitio detectado en LocalWP: $($site.name) ($($site.domain)) -> $SitePath" -ForegroundColor Cyan
    } elseif ($sites.Count -gt 1) {
      Write-Host "Hay varios sitios en LocalWP:" -ForegroundColor Yellow
      foreach ($s in $sites) {
        Write-Host "  - $($s.name) ($($s.domain)): $($s.path)"
      }
      Write-Error "Pasa el parametro -SitePath '<ruta-del-sitio>' para elegir uno."
    }
  }
}

if (-not $SitePath) {
  Write-Host ""
  Write-Host "Aun no se detecto ningun sitio creado en LocalWP." -ForegroundColor Yellow
  Write-Host "1. Abre LocalWP y crea un sitio (ej. libertarian-cms, dominio libertarian-cms.local, Nginx + PHP 8.2/8.3 + MariaDB)."
  Write-Host "2. Vuelve a ejecutar: powershell -ExecutionPolicy Bypass -File scripts/link-localwp.ps1"
  exit 1
}

$ExpandedSitePath = [IO.Path]::GetFullPath(($SitePath -replace "^~", $env:USERPROFILE))
$PluginsDir = Join-Path $ExpandedSitePath "app\public\wp-content\plugins"
$TargetLink = Join-Path $PluginsDir "lf-headless"

if (-not (Test-Path $PluginsDir)) {
  Write-Error "No se encontro wp-content\plugins en: $PluginsDir"
}

if (Test-Path $TargetLink) {
  $item = Get-Item $TargetLink -Force
  if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) {
    Write-Host "Junction ya existe: $TargetLink -> $($item.Target)" -ForegroundColor Green
  } else {
    Write-Error "Ya existe una carpeta real en $TargetLink. Muevela o eliminala antes de enlazar."
  }
} else {
  cmd /c mklink /J "`"$TargetLink`"" "`"$PluginSrc`""
  if ($LASTEXITCODE -ne 0) { Write-Error "Fallo al crear junction." }
  Write-Host "Junction creado: $TargetLink -> $PluginSrc" -ForegroundColor Green
}

if (Test-Path $EnvFile) {
  $envLines = Get-Content $EnvFile
  $secrets = @{}
  foreach ($line in $envLines) {
    if ($line -match '^(WP_API_SECRET|WP_REVALIDATE_SECRET)=(.+)$') {
      $secrets[$Matches[1]] = $Matches[2].Trim()
    }
  }
  Write-Host ""
  Write-Host "Siguiente paso dentro de WP Admin:" -ForegroundColor Cyan
  Write-Host "  1. Activa los plugins: WPGraphQL, Polylang, wp-graphql-polylang, SCF/ACF, WPGraphQL for ACF, SEO y 'LF Headless CMS'."
  Write-Host "  2. Configura Polylang con idiomas 'es' (por defecto) y 'en'."
  Write-Host "  3. Ajustes -> Enlaces permanentes -> Nombre de la entrada (/%postname%/)."
  Write-Host "  4. Ajustes -> LF Headless -> copia WP_API_SECRET y WP_REVALIDATE_SECRET desde .env.local."
  if ($secrets['WP_API_SECRET']) {
    Write-Host "     (Secrets ya generados en .env.local; no es necesario inventarlos)." -ForegroundColor DarkGray
  }
}
