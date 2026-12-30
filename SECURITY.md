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

- Changing controls, findings and decoys needs `moodle/site:config`. The dashboard, the log and the report have capabilities of their
  own, which no role has by default. Every change needs the session key.
- The signing key, the emergency switch, the approved administrators, the people who may become an administrator and the secret of the
  proxy count only when they stand in `config.php`. A value in the database is ignored.
- Once a key stands in `config.php`, entries signed with the stored key are reported as forged.
- Values of settings, tokens, options of commands and network addresses are never written into the log.
- A fault of a control never stops a page. It is reported to the developer log, and the request goes on.
- No control suspends or removes the last administrator with a usable account, and `cli/reset_guard.php` lets people back in.

What the plugin cannot do is described under "Limits" in the [README](README.md).
