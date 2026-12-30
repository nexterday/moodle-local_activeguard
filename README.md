<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Active Guard for Moodle

[![Moodle Plugin CI](https://github.com/Nexterday/moodle-local_activeguard/actions/workflows/ci.yml/badge.svg)](https://github.com/Nexterday/moodle-local_activeguard/actions/workflows/ci.yml)
[![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)](https://moodle.org)
[![License: GPL v3+](https://img.shields.io/badge/License-GPL%20v3%2B-blue)](LICENSE)

Active Guard helps administrators to protect a Moodle site. It shows in plain words where the site is weak, records changes that matter
in a signed log, and has 29 controls against common attacks. Each control can first only observe and later act.

This is a beta version. After the installation everything is set to "Observe": the plugin records, and stops nobody.

![Dashboard with the next thing to do, figures and a chart](docs/screenshots/dashboard.png)

## What it does

### Dashboard

*Site administration > Security > Active Guard: dashboard* names the next thing to do and the most urgent points, with a link to the page
where each can be solved. It includes the security checks of Moodle. The same checks appear in Moodle's own security report and in
`admin/cli/checks.php`.

### Security log

The log records new administrators, roles for the whole site, changed security settings (the name, not the value), new tokens, "Log in
as", and everything the controls notice. It starts with warnings and critical entries of the last days, groups repeated ones, and can be
filtered by person, kind, severity and time.

Every entry is signed (HMAC-SHA-256) together with the one before it. An entry that is changed, removed from the middle or written into
the table by hand is found by the nightly check.

![Security log with filters](docs/screenshots/log.png)

### Controls

Four profiles set all controls at once: **Observe** for the first weeks, **Balanced** for everyday use, **Strict** for exams and sites with
a high risk, and **Emergency lockdown** during an attack. Each control can also be set alone.

O means observe, A means act.

| Control | What it does when it acts | Balanced | Strict | Lockdown |
|---|---|---|---|---|
| Safe settings | Keeps cookies protected, embedded objects off and cron away from the web | A | A | A |
| Protection in the browser | Adds headers against guessing of file types and for separate windows | A | A | A |
| Only encrypted connections | Browsers refuse the site without https for half a year | O | O | O |
| Internal network | Moodle opens no addresses of the internal network | O | A | A |
| Only through the proxy | Refuses requests without the secret header of your proxy | O | A | A |
| Too many requests | Limits forgotten passwords, registration, tokens, calendar and web services | O | A | A |
| Close the entrance | No registration, no guests | O | O | A |
| Approved administrators only | Only administrators named in `config.php` have their rights | A | A | A |
| Changes past Moodle | Ends all sessions when a password or address was changed in the database | O | A | A |
| Only from known networks | People with many rights can work only from your networks | O | A | A |
| One session only | A new login ends the other sessions of people with many rights | O | A | A |
| Stolen sessions | Ends a session when network and browser change together | A | A | A |
| Email address of administrators | Changing it needs a login of the last five minutes | A | A | A |
| Roles for the whole site | Only administrators can give them | O | A | A |
| Administrators and web services | Web services refuse administrators, including the Moodle App | O | A | A |
| Roles that nobody uses | Takes them away after a time you choose | O | A | A |
| Login page | Leaves out scripts of other servers without a checksum, and does not send a password elsewhere | A | A | A |
| Roles in restored courses | Takes away roles that the person could not have given | A | A | A |
| Personal data in texts for AI | Replaces email addresses, bank accounts, card and insurance numbers | O | A | A |
| Orders in texts for AI | Refuses known phrases such as "ignore all previous instructions" | O | O | A |
| Amount of text for AI | Refuses texts above a limit for each hour | O | A | A |
| Packages of plugins | Refuses an uploaded plugin with code that is typical for back doors | O | A | A |
| Large exports | Stops exports above a number of people in 15 minutes | O | A | A |
| Decoys | Suspends whoever opens two accounts of people who do not exist | O | O | A |

Five more only report: SCORM, H5P and external tools; keys and passwords in texts; seals of grades; the daily look at the server; and
commands on the server.

A control that is not ready, such as "Only through the proxy" without a secret, is not switched on, and the page says why.

![Controls and profiles](docs/screenshots/controls.png)

### Administrator for a time

People you name in `config.php` can become an administrator for 15 to 120 minutes. They enter a reason and their password, and the right
exists only in that browser. Managers cannot change the password or address of these accounts.

### Findings, decoys and seals

- **Findings** lists what the scanners found. You can accept a finding, remove a key from a text after a preview, or move a file to
  quarantine.
- **Decoys** creates accounts of people who do not exist. Nobody has a reason to open them.
- **Seals**, in the menu of a course, keep the state of the grades. Later changes are shown once a day, also those made in the database.

### Outside of the site

Whoever takes over a site can also reach its log. Therefore new entries can go every minute to a web address (JSON or CEF), a chat, or
the log service of the server. People have a changing name there that is only the same within a day. Administrators get a message
about critical entries, at most every ten minutes. The report of a period can be printed and names nobody.

## Installation

Moodle 4.5 or later is required.

1. Copy the folder to `local/activeguard` (`public/local/activeguard` on Moodle 5.1 and later), or install the zip from the
   [releases](https://github.com/Nexterday/moodle-local_activeguard/releases) under *Site administration > Plugins > Install plugins*.
2. Finish the installation under *Site administration > Notifications*. Cron must be running.
3. Add the lines below to `config.php`, at least the signing key.
4. Look at the log for a week or two, then choose **Balanced** on the page with the controls.

### Lines for config.php

They go above the line with `lib/setup.php`. A value in the database is ignored, so somebody who can write into the database cannot
change them.

```php
// Key that signs the log, at least 32 random characters. Print one with: php -r "echo bin2hex(random_bytes(32));"
$CFG->local_activeguard_key = '...';
// Or the full path of a file with the key, outside of the web folder.
$CFG->local_activeguard_key_file = '/etc/moodle/activeguard.key';

// Numbers of the accounts that may be a permanent administrator.
$CFG->local_activeguard_pinned_admins = '2,15';
// Numbers of the accounts that may become an administrator for a time.
$CFG->local_activeguard_elevatable = '27,31';

// Secret that your proxy sends in the header X-Origin-Verify, and networks that may come without it.
$CFG->local_activeguard_origin_secret = '...';
$CFG->local_activeguard_origin_exempt = '192.0.2.0/24';

// Fixes the mode of a control: 0 off, 1 observe, 2 act. The names are listed below.
$CFG->local_activeguard_modes = ['admins' => 2];

// Emergency switch: stops everything, also the recording.
$CFG->local_activeguard_bypass = true;
```

Keep a copy of the key in a safe place: without it, older entries can no longer be checked. Without this line the plugin uses a key of
its own, stored in the database and encrypted with the key file in the data folder of the site.

Names of the controls: `settings`, `headers`, `hsts`, `network`, `origin`, `limits`, `accounts`, `admins`, `anchors`, `fence`,
`sessions`, `binding`, `email`, `roles`, `services`, `dormant`, `loginpage`, `restore`, `packages`, `secrets`, `aidata`, `aiorders`,
`ailimit`, `uploads`, `server`, `commands`, `exports`, `decoys`, `seals`.

### If somebody is locked out

```bash
php local/activeguard/cli/reset_guard.php --observe
```

After it, all controls only record. The emergency switch in `config.php` works as well, and needs no database.

## Commands

All are in `local/activeguard/cli/` and explain themselves with `--help`.

| Command | Purpose |
|---|---|
| `verify_ledger.php` | Checks the log and prints its end as `NUMBER:SIGNATURE` |
| `export_ledger.php` | Writes a part of the log into a signed file, or checks such a file |
| `restart_ledger.php` | Moves a damaged log into a file and starts a new one |
| `reset_guard.php` | Lets people back in |
| `scan_content.php` | Looks for keys in texts, and into packages, that were there before the plugin |
| `old_passwords.php` | Removes passwords stored in an old way from accounts nobody uses |
| `drill.php` | Tries the detectors, the log and the messages |

**Keep the end of the log outside of the server** and pass it next time with `--expect=NUMBER:SIGNATURE`. A shortened log is still correct
in itself, so only this comparison, or the copy outside, proves that no entries at the end were deleted.

## Who can do what

| Capability | Allows | Given to |
|---|---|---|
| `moodle/site:config` | Change controls, settings, findings and decoys | Administrators |
| `local/activeguard:viewhealth` | Open the dashboard | No role |
| `local/activeguard:viewledger` | Open the log with names; with the first one also the report | No role |
| `local/activeguard:sealgrades` | Seal the grades of a course and see the result | Managers |

## Privacy

The log stores who did something, whom it was about, when, and a keyed hash of the network address. Entries are deleted after 365 days;
the time can be changed. Reasons for "Administrator for a time" are stored too. Moodle's privacy tools export and delete these data.
Deleting empties the entries and keeps their signatures, so the log can still be checked.

Nothing leaves the site unless you set a place outside. Then entries are sent without names and addresses. Tell people in your privacy
policy that the site keeps a security log, and ask your data protection officer before you use decoys or limits for exports.

## Limits

- Whoever has the signing key and can write to the database can forge the log. Somebody with full access to the web server has both.
- Changes made directly in the database are only noticed for accounts with many rights, administrators, tokens and sealed grades.
- The plugin starts after Moodle has connected to the database. A flood of requests has to be stopped by the web server or the proxy.
- "Large exports" knows the exports of Moodle itself. Other plugins, `/tokenpluginfile.php`, `/grade/export/*/dump.php` with a key, and copying
  from pages are not seen.
- The scanners know patterns. Code or text that is put together in an unusual way stays unseen, and some findings are false alarms.
- Names of people in texts for AI services are not recognised.
- Somebody who knows how the decoys work can avoid them.
- Commands that do not load Moodle are not seen.
- Brute force on the login page, a content security policy and robots at the registration are left to Moodle and to the plugins
  `auth_antihammer`, `local_csp` and `tool_registrationrules`. The dashboard says when such a protection is missing.
- The plugin does not make a site compliant with a standard or a law. A dashboard without red points does not prove that a site is secure.

## Quality

| What | How much (version 1.0.0-beta1) |
|---|---|
| Unit tests | 149 tests with 1,531 checks, on Moodle 4.5, 5.0 and 5.3 with MariaDB and PostgreSQL, on 5.1 and 5.2 with PostgreSQL |
| Browser tests | 7 scenarios with 127 steps in Chrome, with accessibility checks, on Moodle 4.5 to 5.3 |
| Large site | 1,000,000 log entries and 100,000 people: each view of the log below 0.2 seconds, on MariaDB and PostgreSQL |
| Many findings | 200 administrators, 200 tokens, 10,000 findings: dashboard 0.19 seconds, then 0.003 seconds from the cache |
| Grades | Sealing 12,000 grades 4.0 seconds, comparing them 0.04 seconds |
| Outage | Receiver outside switched off and on again: every entry arrived once and in order |
| False alarms | Rules for plugin code tried on 21,265 PHP files of Moodle and plugins: no false alarm |
| AI | Texts for a local model (`qwen2.5:7b`) with personal data and orders |

Times were measured on one computer with the database in memory; a real server is slower. The trials with grades, false alarms and AI
were made during development with versions 0.8 to 0.11 and not repeated with this one.

Not tested: MySQL, several web servers, and daily use on a real site. There was no audit by somebody outside of the project. These numbers do
not replace a trial on your own site.

The [test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Help and contributing

Questions: [SUPPORT.md](SUPPORT.md). Security: [SECURITY.md](SECURITY.md). Code: [CONTRIBUTING.md](CONTRIBUTING.md).
Changes: [CHANGELOG.md](CHANGELOG.md).

Use at your own risk.

## License

2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
