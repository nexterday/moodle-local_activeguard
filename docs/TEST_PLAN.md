<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Test plan

| Tester | Date | Plugin version | Moodle, PHP, database | Browser |
|---|---|---|---|---|
| | | | | |

## Setup

- Moodle 4.5 (PHP 8.1 to 8.3) or 5.3 (PHP 8.3 or 8.4) with MariaDB or PostgreSQL, cron running, developer debugging on.
- Install the plugin and leave its settings as they are.

| Test user | Rights | Used for |
|---|---|---|
| `admin` | Site administrator | Most cases |
| `sara` | System role "Auditor" with only `local/activeguard:viewhealth` | Refused access |
| `tom` | None | Target of changes |
| `ann`, first name `<b>Ann</b>`, last name `Q & A` | None | Output of names. Moodle cleans such a first name in its form, so set it in the database |

## Automatic tests

Run these in the Moodle folder:

```bash
vendor/bin/phpunit --testsuite local_activeguard_testsuite
vendor/bin/phpunit --filter 'local_activeguard.ledger_test'
vendor/bin/behat --config <behat data folder>/behatrun/behat/behat.yml --tags=@local_activeguard
```

A pass ends with `OK (...)`, or with all scenarios passed and none skipped. The unit tests cover every way of changing the log listed
under TP-20 to TP-26.

## Smoke test

- [ ] TP-01 *Site administration > Security* lists the health check and the security log
- [ ] TP-02 The health check opens without a PHP message, and entries that need attention come first
- [ ] TP-03 "Open page" at "Password guessing" leads to the page with the lockout threshold
- [ ] TP-04 The log is empty right after the installation
- [ ] TP-05 Making `tom` a site administrator gives a critical entry "Site administrator added" about him
- [ ] TP-06 Taking it away again gives "Site administrator removed"
- [ ] TP-07 `php local/activeguard/cli/verify_ledger.php` says that all signatures are correct
- [ ] TP-08 `tom` gets no access to `/local/activeguard/status.php` or `/local/activeguard/ledger.php`

## Recording

- [ ] TP-10 Give `tom` the role Manager for the whole site, then in one course. Only the first is recorded.
- [ ] TP-11 Change *Force users to log in*, then the theme. Only the first is recorded, with its name and without the value.
- [ ] TP-12 Use "Log in as" for `tom`. The entry names `admin` and `tom`.
- [ ] TP-13 Create a web service token for `tom`. The entry does not contain the token.
- [ ] TP-14 Make `ann` an administrator. The log shows `<b>Ann</b> Q & A` as text, neither bold nor with `&amp;`.
- [ ] TP-15 Switch recording off, change a setting, switch it on. The change in between is missing, and the health check says so while it is off.

## Manipulation, each time on a copy of the database

- [ ] TP-20 Change `actorid` of an entry. The command names its number, exit code 1.
- [ ] TP-21 Delete an entry in the middle. The command reports the one after it.
- [ ] TP-22 Note the end of the log, delete the last entry. Without `--expect` all is correct, with it the entry is reported.
- [ ] TP-23 Insert a row with an empty `seq` and run the task "Sign waiting entries". It becomes "Forged entry found in the log".
- [ ] TP-24 Put a key into `config.php` and change a setting. Older and new entries are correct. Remove the line: the new ones cannot be checked.
- [ ] TP-25 After TP-20, run the nightly task. It deletes nothing, and the health check shows "Act now".
- [ ] TP-26 Run the nightly task, delete the last two entries, and run it twice more. The health check shows "Act now" each time.

## Rights and privacy

- [ ] TP-30 `sara` opens the health check at its address, sees no button to the log, and is refused there.
- [ ] TP-31 Export the data of `tom` in *Privacy and policies*. The entries do not name `admin`.
- [ ] TP-32 Delete the data of `tom`. His entries say "Emptied after a data deletion request", and the command still finds everything correct.

## Failures

- [ ] TP-40 Rename the folder `secret` in the data folder. The health check says that the key cannot be read, and settings can still be saved.
- [ ] TP-41 Set `$CFG->local_activeguard_bypass = true;`. Nothing is recorded, and the health check shows it.
- [ ] TP-42 Set a key of 10 characters. The health check says that it is too short, and the stored key is used.

## Appearance

- [ ] TP-50 Both pages at widths of 390, 768 and 1366 pixels, in light and dark mode: nothing is cut off, and only the table scrolls sideways.
- [ ] TP-51 Both pages can be used with the keyboard alone.

## Real test

On a running site with at least 100,000 entries and 50 people: open both pages, filter by severity, open the last page, and run the
command and the nightly task. Note the times and the memory. Pages should open within 2 seconds, and memory must not grow with the
number of entries.

| Figure | Value | Version, setup |
|---|---|---|
| Signing 100,000 waiting entries | 22 s | 0.1.0, Moodle 5.3, PHP 8.3, MariaDB 11.4 in memory, 30 December 2026 |
| Checking 100,000 entries | 1.3 s, 69 MB | the same |
| 8 processes, 150 entries each | no gap, all signed | the same |

## Finding the cause of a fault

- Nothing is recorded: is recording on, is the emergency switch off, what does "Signing key" say, is there a developer message
  "local_activeguard could not record an event"?
- "Not signed yet" stays: did the task `\local_activeguard\task\seal_ledger` run?
- The log is called incomplete: run the command, note the number and the reason, and compare with a backup of the database.

A report needs the versions, the output of the command without its last line, and the steps.
