<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Contributing

Bug reports, ideas and pull requests are welcome. Please open an issue before you start on something larger.

- Follow the Moodle coding style. `moodle-plugin-ci phpcs --max-warnings 0` and `phpdoc` must pass.
- Add or update tests: `vendor/bin/phpunit --testsuite local_activeguard_testsuite` and `--tags=@local_activeguard`.
- A change to the signatures needs a test for each way to manipulate the log, and must keep existing logs correct.
- Nothing may be written into the log that is a secret or a text of a person.
- Put every text for users in the language file, sorted alphabetically. Keep it short and plain.

What to try by hand is in the [test plan](docs/TEST_PLAN.md). Every fixed bug adds or changes a case there.

## Another check

Add a class to `classes/check/`, its name as `check<name>` to the language file, and the class to `health::own_checks()`.

## Another control

Add it to `classes/local/control/registry.php` with its mode in each profile, and `control_<id>` and `control_<id>_desc` to the language
file. Ask `policy::mode('<id>')` in the code. It has to record while it observes, and must never lock out the last administrator.

## Another event

Add it to `db/events.php` and `classes/observer.php`, and its text as `event_<type>` to the language file. Raise `version.php`.

## Releases

Update [CHANGELOG.md](CHANGELOG.md) and `version.php` in the same pull request. When it is merged, the release
workflow creates the tag, the zip and the GitHub release.
