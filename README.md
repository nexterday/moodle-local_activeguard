<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Active Guard

Security overview, signed log and protective controls for Moodle administrators.

Active Guard helps the people who run a Moodle site to protect it. It shows in plain words where the site is weak and links to the page
where this can be changed. It keeps a log of important changes, such as a new administrator. It also has 29 controls against common
attacks.

At first every control only watches. Administrators see what it would have done, and decide later whether it may act.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/figure-1-dark.svg"><img src="docs/images/figure-1-light.svg" width="100%" alt="Figure 1. A log with four entries, each signed and linked to the one before it: new administrator, setting changed, log in as, large export. The second entry was edited afterwards. Its signature does not match, and the nightly check reports it."></picture>

*Figure 1. Each log entry is signed together with the one before it. An entry that is changed later is found by the nightly check.*

> [!IMPORTANT]
> This is a beta version. It has not been in daily use on a real site, and nobody outside of the project has audited it. Try it on a
> copy of your site first.

## Design

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-design-dark.svg"><img src="docs/images/table-design-light.svg" width="100%" alt="Observe first, act later: A new control must not lock people out. Cost: No protection until you switch it on. Sign every entry: Changes made in the database become visible. Cost: Whoever has the key and the database can forge it. Name permanent administrators in a file: A change in the database alone gives no rights. Cost: Somebody must edit config.php. Emergency switch and command: There is a way back in after a lockout. Cost: It also stops the protection."></picture>

Four profiles set all controls at once: Observe, Balanced, Strict and Emergency lockdown. The
[reference](docs/reference.md#controls) lists what each control does.

## Limits

- Somebody with full access to the web server can forge the log.
- A log that was cut off at its end still looks correct. Keep a copy, or the last signature, on another system.
- The controls start after Moodle has connected to its database. A flood of requests must be stopped by the web server.
- The scanners know patterns. They miss some faults and sometimes report harmless code.
- A dashboard without red points does not prove that a site is secure. The plugin does not make a site compliant with a law.

The [complete list of limits](docs/reference.md#limits) is longer and worth reading before use.

## Evidence

Version 1.0.0-beta1 passes 149 unit tests on Moodle 4.5 to 5.3, and 7 browser scenarios with accessibility checks. With 1,000,000 log
entries and 100,000 people, each view of the log opened in under 0.2 seconds.[^1]

Not tested: MySQL, and sites with several web servers. [All figures](docs/reference.md#quality) are in the reference, and the
[test plan](docs/TEST_PLAN.md) says how to repeat them.

## Operation

1. Install a [release](https://github.com/nexterday/moodle-local_activeguard/releases) under *Site administration > Plugins >
   Install plugins*. Moodle's background tasks (cron) must be running.
2. Add at least the signing key to [`config.php`](docs/reference.md#lines-for-configphp), and keep a copy of it.
3. Look at the log for a week or two. Then choose the profile **Balanced**.

If somebody is locked out, `php local/activeguard/cli/reset_guard.php --observe` sets all controls back to watching.

The log stores who did what and when, for 365 days by default. Nothing leaves the site unless you enter an address. Tell people in your
privacy policy that a security log exists.

Further reading: [reference with screenshots](docs/reference.md), [changes](CHANGELOG.md), [support](SUPPORT.md),
[contributing](CONTRIBUTING.md), [security policy](SECURITY.md).

[^1]: On one computer with the database in memory. A real server is slower.

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_activeguard/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_activeguard/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_activeguard?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_activeguard/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
