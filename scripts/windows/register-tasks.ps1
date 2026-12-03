[CmdletBinding()]
param(
    [string] $PhpPath = $(if ($env:XAMPP_PHP) { $env:XAMPP_PHP } else { 'C:\xampp\php\php.exe' })
)

$ErrorActionPreference = 'Stop'
$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..\..')).Path
$consolePath = Join-Path $projectPath 'bin\console'
$invokeScript = Join-Path $PSScriptRoot 'invoke-console-command.ps1'
$powerShellPath = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe'

if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw "PHP executable not found: $PhpPath"
}
if (-not (Test-Path -LiteralPath $consolePath -PathType Leaf)) {
    throw "Symfony console not found: $consolePath"
}

$settings = New-ScheduledTaskSettingsSet `
    -MultipleInstances IgnoreNew `
    -StartWhenAvailable `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1) `
    -ExecutionTimeLimit (New-TimeSpan -Hours 1)

foreach ($job in @(
    @{ Name = 'PFE Compass Risk Recalculation'; Command = 'app:risk:recalculate'; At = '2:00AM' },
    @{ Name = 'PFE Compass Overdue Milestones'; Command = 'app:milestones:mark-overdue'; At = '2:15AM' }
)) {
    $arguments = '-NoProfile -NonInteractive -ExecutionPolicy Bypass -File "{0}" -Command "{1}" -PhpPath "{2}"' -f `
        $invokeScript, $job.Command, $PhpPath
    $action = New-ScheduledTaskAction -Execute $powerShellPath -Argument $arguments
    $trigger = New-ScheduledTaskTrigger -Daily -At $job.At

    Register-ScheduledTask `
        -TaskName $job.Name `
        -Action $action `
        -Trigger $trigger `
        -Settings $settings `
        -Description "Runs $($job.Command) for PFE Compass." `
        -Force | Out-Null
}

$workerAction = New-ScheduledTaskAction `
    -Execute $PhpPath `
    -Argument ('"{0}" messenger:consume async --memory-limit=128M --no-interaction' -f $consolePath) `
    -WorkingDirectory $projectPath
$workerTrigger = New-ScheduledTaskTrigger -AtLogOn
$workerSettings = New-ScheduledTaskSettingsSet `
    -MultipleInstances IgnoreNew `
    -StartWhenAvailable `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1) `
    -ExecutionTimeLimit ([TimeSpan]::Zero)

Register-ScheduledTask `
    -TaskName 'PFE Compass Messenger Worker' `
    -Action $workerAction `
    -Trigger $workerTrigger `
    -Settings $workerSettings `
    -Description 'Consumes the PFE Compass async Messenger transport while the user is logged in.' `
    -Force | Out-Null

Write-Host 'Registered daily risk and milestone tasks, and the Messenger worker task.'
