<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Changelog

## 0.1.0 - Unreleased

First version. It watches and records, and does not block anything yet.

- Health check with nine own checks and those of Moodle, the most urgent first.
- Signed security log of administrators, roles for the whole site, security settings, web service tokens and "log in as".
- Nightly check of the log, deletion of old entries, and a command for checking on the server.
- Signing key and emergency switch in `config.php`.
