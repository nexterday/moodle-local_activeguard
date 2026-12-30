<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Listing for the Moodle Marketplace

## Name

Active Guard: security dashboard, audit log and hardening

## Short summary

Security plugin for Moodle 4.5 to 5.3: a dashboard of weak settings, a signed audit log of administrator changes, and 29 controls against account takeover, data export and unsafe plugins. Each one can observe before it acts.

## Description

### Who changed that setting?

A new administrator appears, a password was reset, a participant list of the whole school was downloaded. Moodle can answer some of these questions, if somebody knows where to look and the log was not changed. Active Guard collects them in one place and tells you when something needs a decision.

It is made for administrators who are not security specialists. Each point says what is wrong and links to the page where you can change it.

### Start by watching

After the installation nothing is blocked. Every control records what it would have stopped. After a week or two you see what is normal on your site and choose a profile: Balanced for everyday use, Strict for exam periods, or Emergency lockdown during an attack. If you lock yourself out, one command on the server or one line in config.php opens the site again.

### What it covers

- Administrators: only people named in config.php keep their rights. Others can become an administrator for 15 to 120 minutes, with a reason and their password.
- Accounts: changes made directly in the database, stolen sessions, logins from unknown networks, roles that nobody uses.
- Data: limits for large exports, and decoy accounts that nobody has a reason to open.
- Courses: roles hidden in backups, passwords in texts, SCORM and H5P packages that talk to other servers, and later changes of sealed grades.
- Server: uploaded plugins with code typical for back doors, triggers in the database, files that anybody can download.
- Texts for the AI features of Moodle: email addresses and account numbers are replaced before they leave the site.

### A log that shows if it was changed

Entries are signed one after the other. A nightly check finds entries that were changed, removed or added by hand. You can send a copy to a log server or a chat, without names. For audits there is a printable report that names nobody.

### Large sites

Lists are filtered, grouped and paged. They were tried with a million entries and 100,000 people.

### Roles and privacy

Only administrators change controls. Two capabilities open the dashboard and the log for other people, for example a data protection officer. Managers can seal the grades of a course.

The plugin stores who did what and when, and a keyed hash of the network address. Entries are deleted after a year; you can change the time. The privacy tools of Moodle export and empty the entries of a person. Nothing is sent to other servers unless you enter an address. Names and network addresses are left out then.

### Before you use it

- This is a beta version. Try it on a copy of your site first, and leave the profile on Observe for a while.
- Scanners look for known patterns. They miss some things and sometimes report harmless ones.
- The plugin does not make a site compliant with a law or standard, and it does not replace updates, backups or a second factor.
- Limits for passwords on the login page and a content security policy come from Moodle or from other plugins. The dashboard says when they are missing.

## Tags

security, audit log, hardening, administrator, privacy, monitoring, access control, compliance report

## Links

- Source code: https://github.com/Nexterday/moodle-local_activeguard
- Documentation: https://github.com/Nexterday/moodle-local_activeguard#readme
- Issue tracker: https://github.com/Nexterday/moodle-local_activeguard/issues

## Screenshots

`dashboard.png`, `controls.png`, `log.png`, `findings.png`, `seals.png`, `report.png` in `docs/screenshots`.
