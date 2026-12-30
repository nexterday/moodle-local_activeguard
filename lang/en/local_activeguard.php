<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English texts.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activeguard:viewhealth'] = 'View the health check';
$string['activeguard:viewledger'] = 'View the security log';
$string['actor'] = 'Done by';
$string['admins_many'] = '{$a} people can do everything on this site. Give most of them a role with fewer rights.';
$string['admins_ok'] = 'Number of site administrators: {$a}.';
$string['bruteforce_antihammer'] = 'The plugin Anti-hammering slows down whoever tries many passwords.';
$string['bruteforce_lockout'] = 'An account is locked after {$a} wrong passwords.';
$string['bruteforce_off'] = 'Passwords can be tried without a limit. Set a lockout threshold, or install the plugin auth_antihammer.';
$string['bypass_ok'] = 'The emergency switch in config.php is off.';
$string['bypass_on'] = 'The emergency switch in config.php is on: Active Guard does nothing and records nothing. Remove the line $CFG->local_activeguard_bypass.';
$string['checkadmins'] = 'Site administrators';
$string['checkbruteforce'] = 'Password guessing';
$string['checkbypass'] = 'Emergency switch';
$string['checkcsp'] = 'Content security policy';
$string['checkfailed'] = 'This check could not be run.';
$string['checkledger'] = 'Security log';
$string['checkmfa'] = 'Second factor';
$string['checkprivatenetwork'] = 'Internal network';
$string['checkregistration'] = 'Self registration';
$string['checksigningkey'] = 'Signing key';
$string['cli_badexpect'] = '--expect needs the form NUMBER:SIGNATURE, as printed by an earlier run.';
$string['cli_busy'] = 'Somebody else is writing to the log. Please try again.';
$string['cli_count'] = 'Entries: {$a->count}, emptied after data deletion requests: {$a->erased}, waiting for a signature: {$a->unsigned}';
$string['cli_end'] = 'End of the log: {$a}
Keep this line in another place and pass it with --expect next time. Only then deleted entries at the end are found.';
$string['cli_help'] = 'Checks the signatures of the security log.

Options:
  --expect=NUMBER:SIGNATURE  Also check that this entry, printed by an earlier run, is still there
  -h, --help                 Show this help

Exit codes: 0 all correct, 1 changed or incomplete, 2 could not run

Example:
  php local/activeguard/cli/verify_ledger.php';
$string['cli_ok'] = 'All signatures are correct.';
$string['cli_problem'] = 'Entry {$a->seq}: {$a->text}';
$string['counts'] = 'Act now: {$a->act}. Needs attention: {$a->look}. Protected: {$a->fine}.';
$string['csp_missing'] = 'No policy limits which scripts run on your pages. The plugin local_csp can add one.';
$string['csp_off'] = 'The plugin local_csp is installed, but does not enforce a policy.';
$string['csp_ok'] = 'The plugin local_csp enforces a policy.';
$string['entries'] = 'Entries: {$a}';
$string['erased'] = 'Emptied after a data deletion request';
$string['event_admin_added'] = 'Site administrator added';
$string['event_admin_removed'] = 'Site administrator removed';
$string['event_entries_erased'] = 'Personal data removed from the log';
$string['event_entries_pruned'] = 'Old entries deleted';
$string['event_entry_rejected'] = 'Forged entry found in the log';
$string['event_logged_in_as'] = 'Logged in as another person';
$string['event_role_assigned'] = 'Role given for the whole site';
$string['event_role_unassigned'] = 'Role taken away for the whole site';
$string['event_setting_changed'] = 'Security setting changed';
$string['event_token_created'] = 'Web service token created';
$string['headline_act'] = 'Something needs to be solved now.';
$string['headline_fine'] = 'Everything that was checked is in order.';
$string['headline_look'] = 'Some things need your attention.';
$string['healthintro'] = 'The list contains the checks of Active Guard and those of Moodle itself, the most urgent first. It shows settings and cannot prove that a site is secure.';
$string['healthpage'] = 'Active Guard: health check';
$string['keepforever'] = 'Keep all entries';
$string['ledger_broken'] = 'The log was changed or is incomplete. Run cli/verify_ledger.php on the server for the details.';
$string['ledger_new'] = 'The log has not been checked yet. This happens every night.';
$string['ledger_off'] = 'Nothing is recorded. Switch the log on in the settings.';
$string['ledger_ok'] = 'The log is complete. Entries at the last check: {$a}.';
$string['ledger_old'] = 'The log was last checked on {$a}. Please check that cron is running.';
$string['ledger_shorter'] = 'Entries at the end of the log have disappeared since the last check.';
$string['ledgerintro'] = 'Every entry is signed together with the one before it, so later changes can be found. The log does not stop anybody from doing something.';
$string['ledgerpage'] = 'Active Guard: security log';
$string['level_act'] = 'Act now';
$string['level_fine'] = 'Protected';
$string['level_info'] = 'For information';
$string['level_look'] = 'Needs attention';
$string['mfa_nofactor'] = 'Multi-factor authentication is on, but no factor is enabled that people have to prove, such as an app or a security key.';
$string['mfa_off'] = 'A stolen password is enough to log in. Switch on multi-factor authentication, at least for administrators.';
$string['mfa_ok'] = 'Multi-factor authentication is on. Check in its settings who has to use it.';
$string['noentries'] = 'There are no entries.';
$string['number'] = 'No.';
$string['openledger'] = 'Open the security log';
$string['pluginname'] = 'Active Guard';
$string['privacy:metadata:ledger'] = 'The security log. Entries are deleted after the time that is set in the settings.';
$string['privacy:metadata:ledger:actorid'] = 'Who did it.';
$string['privacy:metadata:ledger:eventtype'] = 'What happened.';
$string['privacy:metadata:ledger:iphash'] = 'A keyed hash of the network address. The address itself is not stored.';
$string['privacy:metadata:ledger:payloadjson'] = 'Details such as the number of a role or the name of a setting.';
$string['privacy:metadata:ledger:targetid'] = 'Who it was about.';
$string['privacy:metadata:ledger:timecreated'] = 'When it happened.';
$string['privatenetwork_ok'] = 'Moodle refuses to open addresses of the internal network.';
$string['privatenetwork_open'] = 'People who can enter an address, for example of a file or a calendar, can make the server open these internal addresses: {$a}. Add their networks to the blocked hosts.';
$string['problem_brokenlink'] = 'does not continue from the entry before it';
$string['problem_changed'] = 'was changed';
$string['problem_endmissing'] = 'the expected entry is missing or different';
$string['problem_erasednorecord'] = 'was emptied without a record of it';
$string['problem_gap'] = 'entries before it are missing, or it exists twice';
$string['problem_startmissing'] = 'older entries were deleted without a record of it';
$string['problem_unknownkey'] = 'was signed with a key that is no longer available';
$string['problem_weakerkey'] = 'was signed with the stored key although the key in config.php was already in use';
$string['recording'] = 'Record security events';
$string['recording_desc'] = 'Writes changes of administrators, roles for the whole site, security settings and web service tokens into the signed log.';
$string['registration_closed'] = 'People cannot create accounts themselves.';
$string['registration_open'] = 'Anybody, also robots, can create accounts. Set up reCAPTCHA, or install the plugin tool_registrationrules.';
$string['registration_protected'] = 'People can create accounts themselves, and there is protection against robots.';
$string['retentiondays'] = 'Keep entries for';
$string['retentiondays_desc'] = 'Older entries are deleted every night, unless the log was found to be changed.';
$string['severity'] = 'Severity';
$string['severity_0'] = 'Information';
$string['severity_1'] = 'Warning';
$string['severity_2'] = 'Critical';
$string['signingkey_ok'] = 'The key that signs the log is in config.php.';
$string['signingkey_short'] = 'The key in config.php is too short and is not used. It needs at least {$a} characters.';
$string['signingkey_stored'] = 'The key that signs the log is stored in the database, encrypted with the key file of the site. Better: put an own key into config.php. The README says how.';
$string['signingkey_unreadable'] = 'The key that signs the log cannot be read, so nothing is recorded. This happens when a site was moved without the folder "secret" of its data folder. Restore that folder, or put an own key into config.php.';
$string['solve'] = 'Open page';
$string['solvename'] = 'Open page: {$a}';
$string['system'] = 'System';
$string['target'] = 'About';
$string['taskcheckledger'] = 'Check the security log and delete old entries';
$string['tasksealledger'] = 'Sign waiting entries of the security log';
$string['unknownuser'] = 'Deleted user ({$a})';
$string['upto'] = 'Up to number {$a}';
$string['waiting'] = 'Not signed yet';
$string['whathappened'] = 'What happened';
