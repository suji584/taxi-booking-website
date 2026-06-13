
# tunnel_loop.ps1 - Keeps localhost.run tunnel alive with auto-restart
$urlFile  = "$PSScriptRoot\tunnel_url.txt"
$logFile  = "$PSScriptRoot\tunnel_loop.log"

"[$(Get-Date)] Tunnel loop started." | Tee-Object -FilePath $logFile -Append

while ($true) {
    "[$(Get-Date)] Starting tunnel..." | Tee-Object -FilePath $logFile -Append

    # Clear old output
    "" | Set-Content -Path "$PSScriptRoot\tunnel_raw.txt"

    $proc = Start-Process -FilePath "ssh" `
        -ArgumentList "-o","StrictHostKeyChecking=no","-o","ServerAliveInterval=20","-o","ServerAliveCountMax=5","-R","80:localhost:80","nokey@localhost.run" `
        -NoNewWindow -PassThru -RedirectStandardOutput "$PSScriptRoot\tunnel_raw.txt" -RedirectStandardError "$PSScriptRoot\tunnel_err.txt"

    # Wait for URL to appear (check every 2 seconds, up to 20 seconds)
    $found = $false
    for ($i = 0; $i -lt 10; $i++) {
        Start-Sleep -Seconds 2
        if (Test-Path "$PSScriptRoot\tunnel_raw.txt") {
            $raw = Get-Content "$PSScriptRoot\tunnel_raw.txt" -Raw
            if ($raw -match "https://([a-z0-9]+\.lhr\.life)") {
                $url = "https://$($Matches[1])"
                "[$(Get-Date)] LIVE URL: $url" | Tee-Object -FilePath $logFile -Append
                $url | Set-Content -Path $urlFile
                $found = $true
                break
            }
        }
    }

    if (-not $found) {
        "[$(Get-Date)] WARNING: Could not find URL in output." | Tee-Object -FilePath $logFile -Append
    }

    # Wait for process to exit (tunnel dropped)
    $proc.WaitForExit()
    "[$(Get-Date)] Tunnel dropped. Restarting in 3 seconds..." | Tee-Object -FilePath $logFile -Append
    Start-Sleep -Seconds 3
}
