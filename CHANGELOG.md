<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Changelog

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
