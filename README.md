<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Active Guard

Shows administrators where their Moodle site is weak, keeps a signed log of important changes, and can stop common attacks.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="An unknown account is written into the list of administrators in the database. In a usual Moodle it has all rights at once. With this plugin, switched on, it has no administrator rights, and the approved administrators get a message."></picture>

It is for the people who run a Moodle site. They find it under *Site administration > Security*: a dashboard that links to the page where each
weak point can be changed, the log, and 29 controls. The picture shows one control, *Approved administrators only*. It acts after you have
named the administrators and [switched it on](#set-it-up).

> [!IMPORTANT]
> This is a beta version. It has not been in daily use on a real site, and nobody outside of the project has audited it. Try it on a
> copy of your site first.

## What happens when ...

Five cases, drawn as short lists from the pages of the plugin. Names and numbers are examples.

### ... you have just installed it?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-1-dark.svg"><img src="docs/images/scene-1-light.svg" width="100%" alt="Three steps. After the installation all controls only observe, and nobody is stopped. After two weeks the log shows what they would have stopped. With the profile Balanced, the controls Login page and Stolen sessions act, while Large exports and One session only still observe."></picture>

**Administrator:** looks at the log, then chooses a profile: Observe, Balanced, Strict or Emergency lockdown.
[What each control does](docs/reference.md#controls)

### ... somebody changes the log?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-2-dark.svg"><img src="docs/images/scene-2-light.svg" width="100%" alt="Three steps. The log has four entries, each signed together with the one before it. Somebody changes the second entry in the database, and its signature no longer fits. The nightly check reports that the log was changed."></picture>

**Administrator:** sees it on the dashboard. A [command](docs/reference.md#commands) names the entry. Whoever has the key and the database can still
forge the log, so keep a copy on another system.

### ... somebody downloads the data of thousands of people?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-3-dark.svg"><img src="docs/images/scene-3-light.svg" width="100%" alt="Three steps. A person exports a list of 900 people. A second list makes 1,800 within 15 minutes, still below the limit of 2,000. The third would make 2,700. It is refused, and the person has to wait up to 15 minutes."></picture>

**Administrator:** gets a message. The profiles Strict and Emergency lockdown refuse the export. Observe and Balanced only
record it. The control can also be set alone.

### ... a grade is changed past Moodle?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-4-dark.svg"><img src="docs/images/scene-4-light.svg" width="100%" alt="Three steps. A manager seals the grades of a course. Somebody changes the grade of Cem in the database from 3.5 to 5.5. The daily comparison reports that the grades of this exam have changed."></picture>

**Manager:** seals the grades once they are final. **Administrator:** compares them with a backup. The plugin cannot say who it was, and it does
not put the old grade back. [Seals](docs/reference.md#findings-decoys-and-seals)

### ... a control locks an administrator out?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-5-dark.svg"><img src="docs/images/scene-5-light.svg" width="100%" alt="Three steps. An administrator works from an unknown network and is refused. A colleague runs the command reset_guard.php with the option observe on the server. All controls only watch again, and the administrator gets in."></picture>

**Somebody with access to the server** runs `php local/activeguard/cli/reset_guard.php --observe`. An
[emergency switch](docs/reference.md#lines-for-configphp) in `config.php` works as well.

## Limits

- Somebody with full access to the web server can forge the log.
- A log that was cut off at its end still looks correct. Keep a copy, or the last signature, on another system.
- The controls start after Moodle has connected to its database. A flood of requests must be stopped by the web server.
- The scanners know patterns. They miss some faults and sometimes report harmless code.
- A dashboard without red points does not prove that a site is secure. The plugin does not make a site compliant with a law.

The [complete list of limits](docs/reference.md#limits) is longer and worth reading before use.

## Set it up

1. Install a [release](https://github.com/nexterday/moodle-local_activeguard/releases) under *Site administration > Plugins >
   Install plugins*. Moodle's background tasks (cron) must be running.
2. Add at least the signing key to [`config.php`](docs/reference.md#lines-for-configphp), and keep a copy of it.
3. In the same place, name the administrators. If Moodle is behind a proxy, add its secret there too.
4. Look at the log for a week or two. Then choose the profile **Balanced**.

The log stores who did what and when, for 365 days by default. Nothing leaves the site unless you enter an address. Tell people in your
privacy policy that a security log exists.

## Evidence

Version 1.0.0-beta1 passes 149 unit tests on Moodle 4.5 to 5.3, and 7 browser scenarios with accessibility checks. With 1,000,000 log
entries and 100,000 people, each view of the log opened in under 0.2 seconds.[^1]

Not tested: MySQL, and sites with several web servers. [All figures](docs/reference.md#quality) are in the reference, and the
[test plan](docs/TEST_PLAN.md) says how to repeat them.

## Read more

| You want to | Page |
|:--|:--|
| See the pages and all controls | [Reference with screenshots](docs/reference.md) |
| Write the lines for `config.php` | [Lines to copy](docs/reference.md#lines-for-configphp) |
| Give somebody the right to read the log | [Who can do what](docs/reference.md#who-can-do-what) |
| Make somebody administrator for an hour | [Administrator for a time](docs/reference.md#administrator-for-a-time) |
| Know why it works like this | [Design](docs/reference.md#design), [personal data](docs/reference.md#privacy) |
| Get help, or join the work | [Support](SUPPORT.md), [contributing](CONTRIBUTING.md), [changes](CHANGELOG.md), [security policy](SECURITY.md) |

[^1]: On one computer with the database in memory. A real server is slower.

## Colophon

| Checks on `main` | Current release | Moodle | Licence |
|:--|:--|:--|:--|
| [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-local_activeguard/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_activeguard/actions/workflows/ci.yml) | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-local_activeguard?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-local_activeguard/releases) | 4.5 to 5.3 | [GNU GPL v3 or later](LICENSE) |

Copyright 2026 [Nexterday](https://github.com/nexterday). Provided without warranty. Use at your own risk.
