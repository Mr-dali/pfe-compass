[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('app:risk:recalculate', 'app:milestones:mark-overdue')]
    [string] $Command,

    [string] $PhpPath = $(if ($env:XAMPP_PHP) { $env:XAMPP_PHP } else { 'C:\xampp\php\php.exe' })
)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..\..')).Path
$consolePath = Join-Path $projectPath 'bin\console'

if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw "PHP executable not found: $PhpPath"
}
if (-not (Test-Path -LiteralPath $consolePath -PathType Leaf)) {
    throw "Symfony console not found: $consolePath"
}

$logDirectory = Join-Path $projectPath 'var\log'
New-Item -ItemType Directory -Path $logDirectory -Force | Out-Null
$logPath = Join-Path $logDirectory 'windows-scheduled-commands.log'
Add-Content -LiteralPath $logPath -Value "[$(Get-Date -Format o)] Starting $Command"

Push-Location $projectPath
try {
    & $PhpPath $consolePath $Command --no-interaction *>> $logPath
    $exitCode = $LASTEXITCODE
}
finally {
    Pop-Location
}

Add-Content -LiteralPath $logPath -Value "[$(Get-Date -Format o)] Finished $Command with exit code $exitCode"
exit $exitCode
