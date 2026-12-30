<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Changelog

## 0.11.0 - Unreleased

- Accounts that can become an administrator are protected from managers: user name, email address, sign-in method and password. "Administrator for a time" asks for the password, and is not possible after somebody else has set it.
- The last permanent administrator cannot be removed during a time as administrator.
- Changes past Moodle are also looked for at each login.
- Decoys: an account is suspended after the second decoy within an hour, not after the first. Pictures and frames in texts do not count.
- `$CFG->local_activeguard_modes` in config.php fixes the mode of controls.
- A list of approved administrators without a usable account no longer locks out everybody.
- The result of the last check of the log is signed, and switching the recording off is recorded.
- Limits for requests count single addresses, and a whole network with ten times as much.
- Pages for settings show the stored values, so that saving does not make the values of a control permanent.
- Tokens that an administrator creates are recorded. Moodle has no event for them, so until now they were missing.
- Files for the token of a web service are guarded like calls of web services.
- Texts and packages with many findings are shortened to ten.
- Service accounts that use web services keep their roles. Deleting a course with sealed grades is not reported as a change.

## 0.10.0 - Unreleased

- New entries of the log can be sent outside every minute: to a web address as JSON or CEF, to a chat, or to the log service of the server. People have a name that changes every day.
- Messages to administrators about critical entries, at most every ten minutes.
- Report of a period that can be printed and names nobody.
- `cli/export_ledger.php` writes a part of the log into a signed file and checks such a file.
- `cli/drill.php` tries the detectors, the log and the messages without changing the site.

## 0.9.0 - Unreleased

- An uploaded plugin is looked at before Moodle installs it, and refused if it has code that is typical for back doors.
- Daily look at the server: files with code in the data folder, rights, triggers and functions in the database, code of installed plugins, and files such as `config.php~` that anybody can download.
- Files with code in the data folder can be moved to a quarantine folder from the page with the findings.
- Commands on the server are recorded, without the values of their options.

## 0.8.0 - Unreleased

- Texts for the AI services of Moodle: email addresses, bank accounts, card and insurance numbers are replaced, known phrases with orders are refused, and the amount of text in an hour is limited.
- Seals of grades: a page in each course for managers, and a daily comparison that also notices changes in the database.
- Check for passwords that are stored in an old way, and `cli/old_passwords.php` to remove them from accounts nobody uses.
- The signing key can stand in a file outside of the web folder (`$CFG->local_activeguard_key_file`).

## 0.7.0 - Unreleased

- Login page: scripts of other servers without a checksum are left out, scripts and forms that are added later are reported, and a password is not sent to another server.
- Roles of managers and course creators that came into a course with a backup are taken away, if the person could not have given them.
- Scanners for keys and passwords in texts, for SCORM and H5P packages that talk to other servers, and for external tools that get the data of everybody.
- Page with all findings: accept them, or remove a key from a text after a preview.
- Command `cli/scan_content.php` for texts and packages that were there before.

## 0.6.0 - Unreleased

- Limits for requests: forgotten passwords, registration, tokens, calendar export and web services.
- Decoys: accounts of people who do not exist, with a page to create them. Whoever opens one is recorded, or suspended.
- Meter for exports: adds up the people in lists that somebody takes out of the site, and stops at a limit.

## 0.5.0 - Unreleased

- Administrator for a time: people named in `config.php` get the rights for 15 to 120 minutes, after a new login and with a reason, only in one browser. Nothing is written into the list of administrators.
- Once a day, a control finds roles of managers and course creators whose owners no longer come.
- Checks for unused roles and for managers of categories.

## 0.4.0 - Unreleased

- Controls for the accounts of administrators and people with other far-reaching rights: administrators named in `config.php`, known networks, one session only, stolen sessions, changes of the email address, roles for the whole site, web services.
- Every hour, a comparison finds login data that was changed directly in the database.
- Two more checks: approved administrators, and accounts with many rights.

## 0.3.0 - Unreleased

- Page with all controls. Each can be off, observe or enforce. The profiles Balanced, Strict and Emergency lockdown set them together.
- Safe settings, headers for browsers, internal network, access only through the proxy, closed entrance.
- `cli/reset_guard.php` lets people in again, `cli/restart_ledger.php` moves a damaged log into a file and starts a new one.

## 0.2.0 - Unreleased

- Dashboard with figures, a chart of 30 days and at most five things to do next. The rest opens on demand.
- The log starts with warnings and critical entries of the last week. Filters for severity, period, kind, person and number.
- The same thing done again and again takes one line with a count.
- Download of the filtered log as CSV.
- Checks that open pages of the site run in the background.

## 0.1.0 - Unreleased

First version. It watches and records, and does not block anything yet.

- Health check with nine own checks and those of Moodle, the most urgent first.
- Signed security log of administrators, roles for the whole site, security settings, web service tokens and "log in as".
- Nightly check of the log, deletion of old entries, and a command for checking on the server.
- Signing key and emergency switch in `config.php`.
