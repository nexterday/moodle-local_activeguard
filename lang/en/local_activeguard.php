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

$string['about'] = 'About: {$a}';
$string['aboutpeople'] = 'About {$a} people';
$string['activeguard:viewhealth'] = 'View the health check';
$string['activeguard:viewledger'] = 'View the security log';
$string['actor'] = 'Done by';
$string['admins_many'] = '{$a} people can do everything on this site. Give most of them a role with fewer rights.';
$string['admins_ok'] = 'Number of site administrators: {$a}.';
$string['area_edge'] = 'Edge of the site and its settings';
$string['asof'] = 'Checked at {$a}.';
$string['bruteforce_antihammer'] = 'The plugin Anti-hammering slows down whoever tries many passwords.';
$string['bruteforce_lockout'] = 'An account is locked after {$a} wrong passwords.';
$string['bruteforce_off'] = 'Passwords can be tried without a limit. Set a lockout threshold, or install the plugin auth_antihammer.';
$string['by'] = 'By: {$a}';
$string['bypass_ok'] = 'The emergency switch in config.php is off.';
$string['bypass_on'] = 'The emergency switch in config.php is on: Active Guard does nothing and records nothing. Remove the line $CFG->local_activeguard_bypass.';
$string['cachedef_dashboard'] = 'Figures and results of the dashboard';
$string['cachedef_once'] = 'What was recorded a short time ago';
$string['chart'] = 'Warnings and critical entries of the last 30 days';
$string['checkadmins'] = 'Site administrators';
$string['checkbruteforce'] = 'Password guessing';
$string['checkbypass'] = 'Emergency switch';
$string['checkcsp'] = 'Content security policy';
$string['checkfailed'] = 'This check could not be run.';
$string['checklater'] = 'This check runs in the background, once every hour.';
$string['checkledger'] = 'Security log';
$string['checkmfa'] = 'Second factor';
$string['checkprivatenetwork'] = 'Internal network';
$string['checkregistration'] = 'Self registration';
$string['checksigningkey'] = 'Signing key';
$string['choose'] = 'Choose';
$string['chooseprofile'] = 'Choose: {$a}';
$string['chosen'] = 'Chosen';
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
$string['cli_resethelp'] = 'Lets people back in when Active Guard has locked them out.

Options:
  --observe    All controls only record what they would do
  --off        All controls are switched off
  -h, --help   Show this help

If this command does not work either, add this line to config.php:
  $CFG->local_activeguard_bypass = true;

Example:
  php local/activeguard/cli/reset_guard.php --observe';
$string['cli_resetobserve'] = 'All controls only record now. Nobody is stopped.';
$string['cli_resetoff'] = 'All controls are switched off.';
$string['cli_restarted'] = 'Entries moved into the file: {$a}. The new log begins with a record of it.';
$string['cli_restarthelp'] = 'Moves the whole security log into a file and starts a new one, after the log was found to be changed.

Options:
  --file=PATH   Full path of a new file outside of the web folder. Keep it as evidence
  -h, --help    Show this help

Example:
  php local/activeguard/cli/restart_ledger.php --file=/root/activeguard-log.jsonl';
$string['control_accounts'] = 'Close the entrance';
$string['control_accounts_desc'] = 'Nobody can create an account or enter as a guest. For the time of an attack.';
$string['control_headers'] = 'Protection in the browser';
$string['control_headers_desc'] = 'Adds headers that stop guessing of file types, separate other windows and keep addresses of pages private.';
$string['control_hsts'] = 'Only encrypted connections';
$string['control_hsts_desc'] = 'Browsers refuse the site without https for half a year, also after this is switched off. Use it only if https will stay.';
$string['control_network'] = 'Internal network';
$string['control_network_desc'] = 'Moodle does not open addresses of the internal network. If the site uses a server there, such as an own AI server, that stops working.';
$string['control_origin'] = 'Only through the proxy';
$string['control_origin_desc'] = 'Refuses requests that do not carry the secret header of the proxy in front of the site.';
$string['control_settings'] = 'Safe settings';
$string['control_settings_desc'] = 'Keeps cookies protected, embedded objects off and cron away from the web, also if somebody changes these settings.';
$string['controlsintro'] = 'A control in the mode "Observe" only records what it would have stopped. Look at the log for a while before you let it act.';
$string['controlspage'] = 'Active Guard: controls';
$string['csp_missing'] = 'No policy limits which scripts run on your pages. The plugin local_csp can add one.';
$string['csp_off'] = 'The plugin local_csp is installed, but does not enforce a policy.';
$string['csp_ok'] = 'The plugin local_csp enforces a policy.';
$string['customprofile'] = 'Single controls were changed, so none of the profiles is chosen.';
$string['detail_controls_reset'] = '{$a->mode}';
$string['detail_entries_erased'] = 'Entries: {$a->count}';
$string['detail_entries_pruned'] = 'Up to number {$a->upto}';
$string['detail_log_restarted'] = 'Entries moved into a file: {$a->count}';
$string['detail_origin_bypassed'] = '{$a->mode}';
$string['detail_profile_chosen'] = '{$a->profile}';
$string['detail_role_assigned'] = '{$a->role}';
$string['detail_role_unassigned'] = '{$a->role}';
$string['detail_setting_changed'] = '{$a->plugin} / {$a->name}';
$string['detail_setting_restored'] = '{$a->name}';
$string['details'] = 'Details';
$string['download'] = 'Download as CSV';
$string['endlockdown'] = 'End the lockdown';
$string['enforced'] = '{$a->count} of {$a->all} act';
$string['entrynumber'] = 'No. {$a}';
$string['erased'] = 'Emptied after a data deletion request';
$string['error_exists'] = 'This file exists already. Choose another name.';
$string['error_path'] = 'Give the full path of a file in a folder that exists and is not part of the web folder.';
$string['error_write'] = 'The file could not be written completely. The log was not changed.';
$string['event_admin_added'] = 'Site administrator added';
$string['event_admin_removed'] = 'Site administrator removed';
$string['event_controls_reset'] = 'Controls reset on the server';
$string['event_entries_erased'] = 'Personal data removed from the log';
$string['event_entries_pruned'] = 'Old entries deleted';
$string['event_entry_rejected'] = 'Forged entry found in the log';
$string['event_log_exported'] = 'Security log downloaded';
$string['event_log_restarted'] = 'New log started';
$string['event_logged_in_as'] = 'Logged in as another person';
$string['event_origin_bypassed'] = 'Request without the proxy';
$string['event_profile_chosen'] = 'Profile chosen';
$string['event_role_assigned'] = 'Role given for the whole site';
$string['event_role_unassigned'] = 'Role taken away for the whole site';
$string['event_setting_changed'] = 'Security setting changed';
$string['event_setting_restored'] = 'Safe setting restored';
$string['event_token_created'] = 'Web service token created';
$string['everything'] = 'Everything';
$string['filter_days_0'] = 'No limit';
$string['filter_days_1'] = 'Last 24 hours';
$string['filter_days_30'] = 'Last 30 days';
$string['filter_days_7'] = 'Last 7 days';
$string['filter_days_90'] = 'Last 90 days';
$string['filter_level_all'] = 'All';
$string['filter_level_attention'] = 'Warning and critical';
$string['filter_level_critical'] = 'Critical';
$string['headline_act'] = 'Something needs to be solved now.';
$string['headline_fine'] = 'Everything that was checked is in order.';
$string['headline_look'] = 'Some things need your attention.';
$string['healthintro'] = 'The list contains the checks of Active Guard and those of Moodle itself. It shows settings and cannot prove that a site is secure.';
$string['healthpage'] = 'Active Guard: dashboard';
$string['ingroup'] = 'All entries of this kind in the hour from {$a}.';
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
$string['mode_0'] = 'Off';
$string['mode_1'] = 'Observe';
$string['mode_2'] = 'Enforce';
$string['newest'] = 'Newest entries';
$string['nextstep'] = 'Next: {$a}';
$string['noentries'] = 'There are no entries for this choice.';
$string['notenforced'] = 'Saved, but these controls cannot act yet: {$a}. The page says what is missing.';
$string['nothingtodo'] = 'Nothing needs your attention.';
$string['number'] = 'No.';
$string['obstacle_https'] = 'The address of the site does not begin with https.';
$string['obstacle_origin'] = 'First add the secret of the proxy to config.php. The README says how.';
$string['obstacle_originheader'] = 'This page was opened without the header of the proxy. You would lock yourself out.';
$string['older'] = 'Older entries';
$string['period'] = 'Period';
$string['person'] = 'Name of a person';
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
$string['profile_balanced'] = 'Balanced';
$string['profile_balanced_desc'] = 'For everyday use. What rarely disturbs anybody acts, the rest only records.';
$string['profile_custom'] = 'Own choice';
$string['profile_lockdown'] = 'Emergency lockdown';
$string['profile_lockdown_desc'] = 'During an attack. Nearly everything acts, and the entrance for new people is closed.';
$string['profile_observe'] = 'Observe';
$string['profile_observe_desc'] = 'Nothing is stopped. Good for the first weeks.';
$string['profile_strict'] = 'Strict';
$string['profile_strict_desc'] = 'For exams and sites with a high risk. People with many rights notice it.';
$string['recording'] = 'Record security events';
$string['recording_desc'] = 'Writes changes of administrators, roles for the whole site, security settings and web service tokens into the signed log.';
$string['refresh'] = 'Check again now';
$string['registration_closed'] = 'People cannot create accounts themselves.';
$string['registration_open'] = 'Anybody, also robots, can create accounts. Set up reCAPTCHA, or install the plugin tool_registrationrules.';
$string['registration_protected'] = 'People can create accounts themselves, and there is protection against robots.';
$string['reset'] = 'Reset';
$string['retentiondays'] = 'Keep entries for';
$string['retentiondays_desc'] = 'Older entries are deleted every night, unless the log was found to be changed.';
$string['severity'] = 'Severity';
$string['severity_0'] = 'Information';
$string['severity_1'] = 'Warning';
$string['severity_2'] = 'Critical';
$string['show'] = 'Show entries';
$string['showdone'] = 'In order or for information: {$a}';
$string['showmore'] = 'Show more: {$a}';
$string['signature'] = 'Signature';
$string['signingkey_ok'] = 'The key that signs the log is in config.php.';
$string['signingkey_short'] = 'The key in config.php is too short and is not used. It needs at least {$a} characters.';
$string['signingkey_stored'] = 'The key that signs the log is stored in the database, encrypted with the key file of the site. Better: put an own key into config.php. The README says how.';
$string['signingkey_unreadable'] = 'The key that signs the log cannot be read, so nothing is recorded. This happens when a site was moved without the folder "secret" of its data folder. Restore that folder, or put an own key into config.php.';
$string['solve'] = 'Open page';
$string['solvename'] = 'Open page: {$a}';
$string['stop_origin'] = 'This address does not answer directly.';
$string['stopped'] = 'Active Guard has stopped this.';
$string['system'] = 'System';
$string['target'] = 'About';
$string['taskcheckledger'] = 'Check the security log and delete old entries';
$string['taskchecksite'] = 'Run the checks that take longer';
$string['tasksealledger'] = 'Sign waiting entries of the security log';
$string['tile_admins'] = 'Site administrators';
$string['tile_admins_note'] = 'They can do everything';
$string['tile_attention'] = 'Warning or critical, last 24 hours';
$string['tile_controls'] = 'Controls that act';
$string['tile_critical'] = 'Critical, last 24 hours';
$string['tile_profile'] = 'Profile: {$a}';
$string['tile_tokens'] = 'Web service tokens';
$string['tile_tokens_note'] = 'Including those of the Moodle App';
$string['tile_week'] = 'Last 7 days: {$a}';
$string['times'] = '{$a} times';
$string['todo'] = 'What to do next';
$string['toowide'] = 'This name fits too many people. Please enter more of it.';
$string['unknownuser'] = 'Deleted user ({$a})';
$string['waiting'] = 'Not signed yet';
$string['whathappened'] = 'What happened';
$string['when'] = 'Time';
