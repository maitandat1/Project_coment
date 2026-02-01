SMTP testing

This project supports sending alert emails via PHPMailer if the following environment variables are set:

- ALERT_EMAIL - recipient address for alerts
- SMTP_HOST - SMTP host (e.g. localhost)
- SMTP_PORT - SMTP port (e.g. 1025 for debug server)
- SMTP_USER - optional username
- SMTP_PASS - optional password

Local debug option (recommended for tests):

1. Ensure Python 3 is installed and on PATH.
2. Start a debug SMTP server: `powershell -File tests/start_debug_smtp.ps1`
   - The debug server prints received emails to its stdout (does not deliver them).
3. Export environment variables in your shell, for example:
   - Windows PowerShell: `$env:ALERT_EMAIL = "devnull@example.test"; $env:SMTP_HOST = "localhost"; $env:SMTP_PORT = "1025"`
4. Run the email test: `C:\xampp\php\php.exe tests\test_send_mail.php`

Notes:
- If `ALERT_EMAIL` is not set the test will be skipped.
- If you have an actual SMTP server, set `SMTP_HOST`/`SMTP_PORT`/`SMTP_USER`/`SMTP_PASS` appropriately.
- Tests will log email send attempts to `logs/app.log`.