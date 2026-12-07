# Assured Home Nursing website

A one-page website with two enquiry forms that send email over SMTP.

## What you need to download

| Package | Used for | Needed on |
|---|---|---|
| PHP (tested with 8.4) | Running `send-mail.php` | Your computer, for testing. Web hosting usually provides it. |
| PHPMailer 7.4.1 | Sending email over SMTP | Already included in `PHPMailer/` |

There is nothing to install with npm or Composer. Fonts load from Google Fonts, so an internet connection is needed to see them.

## 1. Install PHP (Windows)

Open PowerShell and run:

```powershell
winget install --id PHP.PHP.8.4 --source winget
```

Close PowerShell, open it again, and check:

```powershell
php -v
```

## 2. Turn on the PHP extensions

The mail script needs `openssl`, and `mbstring` is recommended. This creates `php.ini` with both turned on. It leaves an existing `php.ini` unchanged.

```powershell
$dir = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Directory -Filter 'PHP.PHP.8.4*' | Select-Object -First 1).FullName
if (-not (Test-Path "$dir\php.ini")) {
  $ini = Get-Content "$dir\php.ini-development" -Raw
  $ini = $ini -replace '(?m)^;extension_dir = "ext"', 'extension_dir = "ext"'
  $ini = $ini -replace '(?m)^;extension=openssl', 'extension=openssl'
  $ini = $ini -replace '(?m)^;extension=mbstring', 'extension=mbstring'
  [IO.File]::WriteAllText("$dir\php.ini", $ini)
}
php -m
```

`openssl` and `mbstring` should appear in the list. If they don't, open `php.ini` and remove the `;` in front of those lines.
