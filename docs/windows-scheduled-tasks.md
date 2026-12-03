# Windows scheduled tasks (XAMPP)

From an elevated PowerShell prompt in the project directory, register the daily
risk recalculation, overdue-milestone check, and Messenger worker:

```powershell
.\scripts\windows\register-tasks.ps1
```

The script defaults to `C:\xampp\php\php.exe`. To use another XAMPP installation:

```powershell
.\scripts\windows\register-tasks.ps1 -PhpPath 'D:\xampp\php\php.exe'
```

The two maintenance commands run daily at 02:00 and 02:15. Their output is
appended to `var\log\windows-scheduled-commands.log`. The Messenger worker starts
when the registering user logs in and is configured to restart after failures.
It requires the `async` transport in `MESSENGER_TRANSPORT_DSN` to be configured
and reachable; failed messages use the configured failure transport.

To inspect or remove these tasks, use Windows Task Scheduler or these commands:

```powershell
Get-ScheduledTask -TaskName 'PFE Compass*'
Unregister-ScheduledTask -TaskName 'PFE Compass Risk Recalculation' -Confirm:$false
Unregister-ScheduledTask -TaskName 'PFE Compass Overdue Milestones' -Confirm:$false
Unregister-ScheduledTask -TaskName 'PFE Compass Messenger Worker' -Confirm:$false
```

The worker runs under the registering account, so it only runs while that
account is logged in. Use a dedicated Windows service account if it must remain
active without an interactive login.
