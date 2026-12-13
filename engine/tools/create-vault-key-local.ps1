# Windows PowerShell 5.1+; local operator only. No external dependencies.
# Use an existing private local directory that is not shared or cloud-synced.
# The resulting key file is secret: never upload it to GitHub or send it in chat.
param([Parameter(Mandatory=$true)][string]$PrivateDirectory)
$ErrorActionPreference = 'Stop'
$dir = Get-Item -LiteralPath $PrivateDirectory -ErrorAction Stop
if (-not $dir.PSIsContainer -or ($dir.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
    throw 'Select an existing private local directory, not a link.'
}
$target = Join-Path $dir.FullName 'creators-vault-key.local.php'
if (Test-Path -LiteralPath $target) { throw 'Existing key file: do not overwrite.' }
[byte[]]$bytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
$hex = -join ($bytes | ForEach-Object { $_.ToString('x2') })
$php = '<?php' + [Environment]::NewLine + 'if (!defined(''DF_INTERNAL'') || DF_INTERNAL !== true) { http_response_code(403); exit; }' + [Environment]::NewLine + "return ['key_hex' => '" + $hex + "'];" + [Environment]::NewLine
$stream = $null
$writer = $null
try {
    $stream = [System.IO.File]::Open($target,[System.IO.FileMode]::CreateNew,[System.IO.FileAccess]::Write,[System.IO.FileShare]::None)
    $writer = New-Object System.IO.StreamWriter($stream,(New-Object System.Text.UTF8Encoding($false)))
    $writer.Write($php)
    $writer.Flush()
} finally {
    if ($writer) { $writer.Dispose() } elseif ($stream) { $stream.Dispose() }
    [Array]::Clear($bytes,0,$bytes.Length)
    $hex = $null; $php = $null
}
Write-Host 'Private key file created. Keep a separate secure backup. Do not disclose its contents.'
