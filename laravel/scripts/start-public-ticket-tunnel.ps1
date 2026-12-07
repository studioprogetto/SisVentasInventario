param(
    [switch]$InstallAtLogon,
    [switch]$RemoveLogonStart
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$TaskName = 'StudioProgetto-Public-Tickets'

if ($RemoveLogonStart) {
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue
    Write-Output 'Se quitó el inicio automático del túnel.'
    exit 0
}

if ($InstallAtLogon) {
    $PowerShellExe = Join-Path $PSHOME 'powershell.exe'
    $Arguments = "-NoLogo -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$PSCommandPath`""
    $Action = New-ScheduledTaskAction -Execute $PowerShellExe -Argument $Arguments -WorkingDirectory $ProjectRoot
    $Trigger = New-ScheduledTaskTrigger -AtLogOn -User "$env:USERDOMAIN\$env:USERNAME"
    $Settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit ([TimeSpan]::Zero) -MultipleInstances IgnoreNew -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1)
    Register-ScheduledTask -TaskName $TaskName -Action $Action -Trigger $Trigger -Settings $Settings -Description 'Mantiene disponible la pantalla de tickets de Studio & Progetto mediante Cloudflare Quick Tunnel.' -Force | Out-Null
    Write-Output 'Inicio automático actualizado. El túnel reintentará si Cloudflare limita una solicitud.'
    exit 0
}

$Cloudflared = Get-Command cloudflared -ErrorAction SilentlyContinue
if (-not $Cloudflared) {
    $Candidates = @(
        (Join-Path $env:ProgramFiles 'cloudflared\cloudflared.exe'),
        'C:\Program Files (x86)\cloudflared\cloudflared.exe',
        (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Links\cloudflared.exe')
    ) | Where-Object { $_ -and (Test-Path -LiteralPath $_) }
    if ($Candidates) { $CloudflaredPath = [string]($Candidates | Select-Object -First 1) }
    else { throw 'No se encontró cloudflared. Instálalo desde Cloudflare o con winget (Cloudflare.cloudflared).' }
} else { $CloudflaredPath = $Cloudflared.Source }
if (-not (Test-Path -LiteralPath $CloudflaredPath -PathType Leaf)) { throw "No se puede acceder a cloudflared: $CloudflaredPath" }

$Php = Get-Command php -ErrorAction SilentlyContinue
if ($Php) { $PhpPath = $Php.Source }
elseif (Test-Path -LiteralPath 'C:\xampp\php\php.exe') { $PhpPath = 'C:\xampp\php\php.exe' }
else { throw 'No se encontró PHP. Verifica XAMPP en C:\xampp.' }

$RuntimeDirectory = Join-Path $ProjectRoot 'storage\framework'
New-Item -ItemType Directory -Path $RuntimeDirectory -Force | Out-Null
$TunnelLog = Join-Path $RuntimeDirectory 'cloudflare-ticket-tunnel.log'
$TunnelErrorLog = Join-Path $RuntimeDirectory 'cloudflare-ticket-tunnel-error.log'
$ServerLog = Join-Path $RuntimeDirectory 'ticket-display-server.log'
$ServerErrorLog = Join-Path $RuntimeDirectory 'ticket-display-server-error.log'
$PublicUrlFile = Join-Path $RuntimeDirectory 'ticket-public-url.txt'
$StartupLog = Join-Path $RuntimeDirectory 'ticket-tunnel-startup.log'
$ServerPort = 8010
$Server = $null
$StartedServer = $false
$Tunnel = $null
$BackoffSeconds = 15

function Write-StartupLog([string]$Message) {
    Add-Content -LiteralPath $StartupLog -Value "$(Get-Date -Format o) $Message" -Encoding utf8
}

function Test-LocalServer {
    try {
        $null = Invoke-WebRequest -Uri "http://127.0.0.1:$ServerPort/up" -TimeoutSec 3 -UseBasicParsing
        return $true
    } catch { return $false }
}

function Ensure-LocalServer {
    if (Test-LocalServer) { return }
    if ($script:Server -and -not $script:Server.HasExited) {
        Stop-Process -Id $script:Server.Id -Force -ErrorAction SilentlyContinue
    }
    $script:Server = Start-Process -FilePath $PhpPath -ArgumentList @('artisan','serve','--host=127.0.0.1',"--port=$ServerPort") -WorkingDirectory $ProjectRoot -PassThru -WindowStyle Hidden -RedirectStandardOutput $ServerLog -RedirectStandardError $ServerErrorLog
    $script:StartedServer = $true
    for ($index = 0; $index -lt 40; $index++) {
        Start-Sleep -Milliseconds 500
        if ($script:Server.HasExited) { throw "Laravel se detuvo al iniciar. Revisa $ServerLog" }
        if (Test-LocalServer) { return }
    }
    throw "Laravel no respondió en http://127.0.0.1:$ServerPort. Revisa $ServerLog"
}

function Remove-PublicUrl {
    Remove-Item -LiteralPath $PublicUrlFile -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath "$PublicUrlFile.tmp" -Force -ErrorAction SilentlyContinue
}

function Set-PublicUrl([string]$Url) {
    Set-Content -LiteralPath "$PublicUrlFile.tmp" -Value $Url -Encoding ascii
    Move-Item -LiteralPath "$PublicUrlFile.tmp" -Destination $PublicUrlFile -Force
}

Remove-PublicUrl
Write-StartupLog "Supervisor iniciado. cloudflared: $CloudflaredPath"

try {
    while ($true) {
        try {
            Ensure-LocalServer
            Set-Content -LiteralPath $TunnelLog -Value '' -Encoding utf8
            Set-Content -LiteralPath $TunnelErrorLog -Value '' -Encoding utf8
            $Tunnel = Start-Process -FilePath $CloudflaredPath -ArgumentList @('tunnel','--no-autoupdate','--url',"http://127.0.0.1:$ServerPort") -PassThru -WindowStyle Hidden -RedirectStandardOutput $TunnelLog -RedirectStandardError $TunnelErrorLog
            Write-StartupLog "Quick Tunnel iniciado (PID $($Tunnel.Id)); esperando una URL pública."

            $PublicBase = $null
            for ($index = 0; $index -lt 180; $index++) {
                Start-Sleep -Seconds 1
                if ($Tunnel.HasExited) { break }
                $Content = (Get-Content -LiteralPath $TunnelLog -Raw -ErrorAction SilentlyContinue) + (Get-Content -LiteralPath $TunnelErrorLog -Raw -ErrorAction SilentlyContinue)
                if ($Content -match 'https://[a-z0-9-]+\.trycloudflare\.com') {
                    $PublicBase = $Matches[0]
                    break
                }
            }

            if (-not $PublicBase) {
                $ErrorDetail = Get-Content -LiteralPath $TunnelErrorLog -Raw -ErrorAction SilentlyContinue
                if (-not $ErrorDetail) { $ErrorDetail = Get-Content -LiteralPath $TunnelLog -Raw -ErrorAction SilentlyContinue }
                if ($Tunnel -and -not $Tunnel.HasExited) { Stop-Process -Id $Tunnel.Id -Force -ErrorAction SilentlyContinue }
                Write-StartupLog "Cloudflare aún no entregó URL pública. $($ErrorDetail.Trim())"
            } else {
                Set-PublicUrl $PublicBase
                Write-StartupLog "URL pública activa: $PublicBase"
                $BackoffSeconds = 15
                while (-not $Tunnel.HasExited) {
                    Start-Sleep -Seconds 10
                    if (-not (Test-LocalServer)) {
                        Write-StartupLog 'Laravel dejó de responder; se reiniciará el túnel y el servidor local.'
                        Stop-Process -Id $Tunnel.Id -Force -ErrorAction SilentlyContinue
                        break
                    }
                }
                Write-StartupLog 'El proceso del túnel terminó; se retirará su URL y se intentará de nuevo.'
            }
        } catch {
            Write-StartupLog ("Error de inicio: " + $_.Exception.Message)
        } finally {
            Remove-PublicUrl
            if ($Tunnel -and -not $Tunnel.HasExited) { Stop-Process -Id $Tunnel.Id -Force -ErrorAction SilentlyContinue }
            $Tunnel = $null
        }

        Write-StartupLog "Nuevo intento en $BackoffSeconds segundos."
        Start-Sleep -Seconds $BackoffSeconds
        $BackoffSeconds = [Math]::Min(300, $BackoffSeconds * 2)
    }
} finally {
    Remove-PublicUrl
    if ($Tunnel -and -not $Tunnel.HasExited) { Stop-Process -Id $Tunnel.Id -Force -ErrorAction SilentlyContinue }
    if ($StartedServer -and $Server -and -not $Server.HasExited) { Stop-Process -Id $Server.Id -Force -ErrorAction SilentlyContinue }
    Write-StartupLog 'Supervisor detenido.'
}
