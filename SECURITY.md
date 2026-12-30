<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Security

Please report security problems privately through GitHub's
[private vulnerability reporting](https://github.com/Nexterday/moodle-local_activeguard/security/advisories/new), not in public issues.

Only the latest release is supported with security fixes.

## Design notes

- Both pages only read. They need `local/activeguard:viewhealth` or `local/activeguard:viewledger` in the system context, which no
  role has by default.
- The signing key and the emergency switch count only when they stand in `config.php`. A value in the database is ignored.
- Once a key stands in `config.php`, entries signed with the stored key are reported as forged.
- Values of settings, tokens and network addresses are never written into the log.
- A fault while recording never stops the action of the person.

What the log cannot prove is described under "Limits" in the [README](README.md).
