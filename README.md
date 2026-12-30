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

Active Guard shows administrators in plain words how well their Moodle site is protected, and keeps a signed log of
changes that matter for security.

**This is an early version (alpha).** It watches and records. It does not block, lock or change anything yet.

## Features

### Health check

*Site administration > Security > Active Guard: health check* lists the security checks of Moodle together with these, the
most urgent first:

| Check | What it looks at |
|---|---|
| Security log | Is recording on, was the log changed, does the nightly check run |
| Signing key | Is the key in `config.php`, long enough and readable |
| Emergency switch | Is it off |
| Site administrators | How many people can do everything |
| Second factor | Is a factor enabled that people have to prove |
| Password guessing | Account lockout of Moodle, or the plugin `auth_antihammer` |
| Internal network | Can people make the server open internal addresses or the credentials address of cloud servers |
| Content security policy | Is a policy enforced through the plugin `local_csp` |
| Self registration | Protection against robots, if registration is open |

The same checks appear in Moodle's own security report and in `admin/cli/checks.php`.

### Security log

*Site administration > Security > Active Guard: security log* records:

- new and former site administrators
- roles given or taken away for the whole site
- changed security settings (the name only, never the value)
- web service tokens created by a person
- logging in as another person

Every entry is signed (HMAC-SHA-256) together with the one before it. An entry that is changed, removed from the middle or
written into the table by hand is found by the nightly check and by the command below. The nightly check also remembers the end of the log.

## Installation

Moodle 4.5 or later is required.

1. Copy the folder to `local/activeguard` (`public/local/activeguard` on Moodle 5.1 and later), or install the zip from the
   [releases](https://github.com/Nexterday/moodle-local_activeguard/releases) under *Site administration > Plugins > Install plugins*.
2. Finish the installation under *Site administration > Notifications*. Cron must be running.
3. Recommended: put an own key into `config.php`, above the line with `lib/setup.php`:

```php
$CFG->local_activeguard_key = 'at least 32 random characters';
```

`php -r "echo bin2hex(random_bytes(32));"` prints a good one. Keep a copy in a safe place: without it, older entries
can no longer be checked. Without this line the plugin uses a key of its own, stored in the database and encrypted with the key
file in the data folder of the site.

### Emergency switch

```php
$CFG->local_activeguard_bypass = true;
```

With this line in `config.php` the plugin records nothing. The health check shows it in red until the line is gone.

## Checking the log on the server

```bash
php local/activeguard/cli/verify_ledger.php
```

The command prints the end of the log as `NUMBER:SIGNATURE`. **Keep that line outside of the server** and pass it next time with
`--expect=NUMBER:SIGNATURE`. A shorter log is still correct in itself, so only this comparison proves that no entries at the end
were deleted. Exit codes: 0 correct, 1 changed or incomplete, 2 could not run.

## Who can do what

No role has these capabilities by default, so only site administrators see the pages.

| Capability | Allows |
|---|---|
| `local/activeguard:viewhealth` | Open the health check, which shows where the site is weak |
| `local/activeguard:viewledger` | Open the security log with names |

## Privacy

The log stores who did something, whom it was about, when, and a keyed hash of the network address, not the address itself.
Entries are deleted after 365 days; the time can be changed. Moodle's privacy tools export and delete the data of a person. Deleting
empties the entries and keeps their signatures, so the log can still be checked. The plugin sends nothing to other servers.

## Limits

- Whoever has the signing key and can write to the database can forge the log. Somebody with full access to the web server has both.
- Changes made directly in the database are not recorded, because Moodle does not notice them.
- Entries written inside of a database transaction are signed a few minutes later by a task.
- A log that was found to be changed stays marked, and nothing is deleted from it any more. Starting a new log is not possible yet.
- The checks look at settings. A list without red entries does not prove that a site is secure, and the plugin does not make a
  site compliant with a standard or a law.

## Quality

| What | How much (version 0.1.0) |
|---|---|
| Unit tests | 38 tests with 147 checks, on Moodle 4.5 and 5.3, each with MariaDB and PostgreSQL |
| Browser tests | 3 scenarios with 36 steps in Chrome, with accessibility checks, on Moodle 4.5 and 5.3 |
| Trial on a running site | 100,000 log entries checked in 1.3 seconds with 69 MB of memory; 8 processes writing at the same time, log complete |

Not tested: MySQL, several web servers, daily use on a real site. These numbers do not replace a trial on your own site. The
[test plan](docs/TEST_PLAN.md) says how to repeat the tests.

## Help and contributing

Questions: [SUPPORT.md](SUPPORT.md). Security: [SECURITY.md](SECURITY.md). Code: [CONTRIBUTING.md](CONTRIBUTING.md).
Changes: [CHANGELOG.md](CHANGELOG.md).

Use at your own risk.

## License

2026 [Nexterday](https://github.com/Nexterday). GNU GPL v3 or later, see [LICENSE](LICENSE).
