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
$string['accounts_changed'] = 'Accounts of people with many rights that were changed past Moodle: {$a}. Ask them, set a new password for each, and look for the way into the database.';
$string['accounts_ok'] = 'No account of a person with many rights was changed past Moodle.';
$string['activeguard:sealgrades'] = 'Seal the grades of a course';
$string['activeguard:viewhealth'] = 'View the health check';
$string['activeguard:viewledger'] = 'View the security log';
$string['actor'] = 'Done by';
$string['admins_many'] = '{$a} people can do everything on this site. Give most of them a role with fewer rights.';
$string['admins_ok'] = 'Number of site administrators: {$a}.';
$string['advice_database'] = 'Find out who has added it and why. If nobody knows, take it for an attack.';
$string['advice_files'] = 'Find out how the file got there. Look at it only with a text editor.';
$string['advice_grades'] = 'Compare the grades with the last export or a backup. If the change is right, seal the grades again.';
$string['advice_packages'] = 'Ask the author what is sent there. If nobody knows, delete the package.';
$string['advice_plugins'] = 'Look at the place in the code, or ask the author of the plugin.';
$string['advice_secrets'] = 'Change the key where it is valid. Removing it from the text is not enough, because others may have read it.';
$string['advice_tools'] = 'Switch it off in the settings of the tool if it does not need it, and check the agreement with the provider.';
$string['advice_web'] = 'Close the address in the settings of the web server.';
$string['aidata_card'] = 'card number';
$string['aidata_email'] = 'email address';
$string['aidata_iban'] = 'bank account';
$string['aidata_insurance'] = 'insurance number';
$string['ailimit'] = 'Characters for AI in one hour';
$string['ailimit_desc'] = 'How much text one person may send to AI services in an hour. The whole site may send 50 times as much. A page of a book has about 2,000 characters. The control "Amount of text for AI" uses it, besides the limits of Moodle for the number of requests.';
$string['alert_subject'] = '{$a->site}: critical security entries ({$a->count})';
$string['alert_text'] = 'Active Guard has recorded critical entries since the last message: {$a}';
$string['alerts'] = 'Messages about critical entries';
$string['alerts_desc'] = 'Administrators and people with the right to read the log get a message about critical entries, at most every ten minutes. Everybody can choose in the own notification settings how it arrives.';
$string['area_ai'] = 'Texts for AI services';
$string['area_content'] = 'Login page, courses and packages';
$string['area_data'] = 'Data that leaves the site';
$string['area_edge'] = 'Edge of the site and its settings';
$string['area_identity'] = 'Accounts of people with many rights';
$string['area_server'] = 'Server, database and plugins';
$string['asof'] = 'Checked at {$a}.';
$string['bruteforce_antihammer'] = 'The plugin Anti-hammering slows down whoever tries many passwords.';
$string['bruteforce_lockout'] = 'An account is locked after {$a} wrong passwords.';
$string['bruteforce_off'] = 'Passwords can be tried without a limit. Set a lockout threshold, or install the plugin auth_antihammer.';
$string['by'] = 'By: {$a}';
$string['bypass_ok'] = 'The emergency switch in config.php is off.';
$string['bypass_on'] = 'The emergency switch in config.php is on: Active Guard does nothing and records nothing. Remove the line $CFG->local_activeguard_bypass.';
$string['cachedef_counters'] = 'How often something happened in a short time';
$string['cachedef_dashboard'] = 'Figures and results of the dashboard';
$string['cachedef_once'] = 'What was recorded a short time ago';
$string['categorymanagers_all'] = 'People who manage only a category ({$a}) can write to everybody on the site, because messages between all people are allowed. Switch off "messagingallusers" if they should reach only their own courses.';
$string['categorymanagers_none'] = 'Nobody manages only a part of the site.';
$string['categorymanagers_some'] = 'People who manage only a category: {$a}. When they enrol somebody, they can search the names of everybody on the site. Moodle has no way to limit that.';
$string['change_form'] = 'New form with a password';
$string['change_script'] = 'New script';
$string['change_target'] = 'Password form sent to another server';
$string['chart'] = 'Warnings and critical entries of the last 30 days';
$string['chat_more'] = 'and {$a} more';
$string['chat_title'] = 'Active Guard on {$a}';
$string['checkaccounts'] = 'Accounts with many rights';
$string['checkadmins'] = 'Site administrators';
$string['checkbruteforce'] = 'Password guessing';
$string['checkbypass'] = 'Emergency switch';
$string['checkcategorymanagers'] = 'Managers of a category';
$string['checkcsp'] = 'Content security policy';
$string['checkdecoycheck'] = 'Decoys';
$string['checkdormant'] = 'Roles that nobody uses';
$string['checkfailed'] = 'This check could not be run.';
$string['checklater'] = 'This check runs in the background, once every hour.';
$string['checkledger'] = 'Security log';
$string['checkmfa'] = 'Second factor';
$string['checkoldpasswords'] = 'Old passwords';
$string['checkopenfindings'] = 'Findings of the scanners';
$string['checkoutside'] = 'Copy of the log outside';
$string['checkpinnedadmins'] = 'Approved administrators';
$string['checkprivatenetwork'] = 'Internal network';
$string['checkregistration'] = 'Self registration';
$string['checkscripts'] = 'Scripts of other servers';
$string['checksigningkey'] = 'Signing key';
$string['choose'] = 'Choose';
$string['chooseprofile'] = 'Choose: {$a}';
$string['chosen'] = 'Chosen';
$string['cli_badexpect'] = '--expect needs the form NUMBER:SIGNATURE, as printed by an earlier run.';
$string['cli_busy'] = 'Somebody else is writing to the log. Please try again.';
$string['cli_count'] = 'Entries: {$a->count}, emptied after data deletion requests: {$a->erased}, waiting for a signature: {$a->unsigned}';
$string['cli_drillhelp'] = 'Tries whether the plugin notices something and tells somebody. Known bad examples go to the detectors, and one entry marked as a drill goes into the log, to the administrators and to the place outside. Nothing else changes.

Options:
  -h, --help   Show this help

Example:
  php local/activeguard/cli/drill.php';
$string['cli_end'] = 'End of the log: {$a}
Keep this line in another place and pass it with --expect next time. Only then deleted entries at the end are found.';
$string['cli_exportchanged'] = 'The file or its signature is missing, was changed, or was signed with another key.';
$string['cli_exported'] = 'Entries written: {$a}. The file with the ending .sig proves that nobody has changed them.';
$string['cli_exportgenuine'] = 'The file was written by this site and has not been changed.';
$string['cli_exporthelp'] = 'Writes a part of the log into a file with a signature, or checks such a file.

Options:
  --file=PATH    Full path of a new file outside of the web folder
  --from=DATE    First day, for example 2027-01-01
  --to=DATE      Day after the last one
  --check=PATH   Check a file that was written before. The file with the ending .sig has to be beside it
  -h, --help     Show this help

Example:
  php local/activeguard/cli/export_ledger.php --file=/var/backups/log-2027-01.jsonl --from=2027-01-01 --to=2027-02-01';
$string['cli_help'] = 'Checks the signatures of the security log.

Options:
  --expect=NUMBER:SIGNATURE  Also check that this entry, printed by an earlier run, is still there
  -h, --help                 Show this help

Exit codes: 0 all correct, 1 changed or incomplete, 2 could not run

Example:
  php local/activeguard/cli/verify_ledger.php';
$string['cli_ok'] = 'All signatures are correct.';
$string['cli_oldpasswordsdone'] = 'Old passwords removed: {$a}. These people choose a new one with the link for forgotten passwords.';
$string['cli_oldpasswordsfound'] = 'Accounts with an old password, not used for this time: {$a}. Nothing was changed. Run it with --apply to remove the passwords.';
$string['cli_oldpasswordshelp'] = 'Removes passwords that are stored in an old way (bcrypt or MD5) from accounts that were not used for a long time. These people choose a new one with the link for forgotten passwords. People with many rights are left alone.

Options:
  --days=365   Not used for this many days, at least 30
  --apply      Remove them. Without it they are only counted
  -h, --help   Show this help

Example:
  php local/activeguard/cli/old_passwords.php --days=365 --apply';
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
$string['cli_scanhelp'] = 'Looks for keys and passwords in the texts of all courses. What it finds is on the page "Active Guard: findings".

Options:
  --packages   Look into SCORM and H5P packages too. This takes longer
  -h, --help   Show this help

Example:
  php local/activeguard/cli/scan_content.php --packages';
$string['control_accounts'] = 'Close the entrance';
$string['control_accounts_desc'] = 'Nobody can create an account or enter as a guest. For the time of an attack.';
$string['control_admins'] = 'Approved administrators only';
$string['control_admins_desc'] = 'Only administrators named in config.php have their rights. Whoever writes into the database cannot add one, if config.php fixes the mode of this control too. The README says how.';
$string['control_aidata'] = 'Personal data in texts for AI';
$string['control_aidata_desc'] = 'Replaces email addresses, bank accounts, card numbers and insurance numbers before a text goes to an AI service. Names are not recognised.';
$string['control_ailimit'] = 'Amount of text for AI';
$string['control_ailimit_desc'] = 'Refuses texts for AI services when a person or the site has sent too much in an hour.';
$string['control_aiorders'] = 'Orders in texts for AI';
$string['control_aiorders_desc'] = 'Refuses texts with known phrases such as "ignore all previous instructions". Somebody who knows this can write it in another way. Courses about this subject may set it off without bad intent.';
$string['control_anchors'] = 'Changes past Moodle';
$string['control_anchors_desc'] = 'Finds a new password, email address or sign-in method of a person with many rights that did not come through Moodle, at each login and once every hour. Then all sessions of this person end.';
$string['control_binding'] = 'Stolen sessions';
$string['control_binding_desc'] = 'Ends the session of a person with many rights when network and browser change together.';
$string['control_commands'] = 'Commands on the server';
$string['control_commands_desc'] = 'Records commands that load Moodle, with the account of the server and the names of the options. Their values are left out, because they can be passwords. Commands that do not load Moodle are not seen.';
$string['control_decoys'] = 'Decoys';
$string['control_decoys_desc'] = 'Watches accounts of people who do not exist. Whoever opens two of them within an hour is suspended, and all sessions and tokens of this person end. One visit, and all visits of administrators, are only recorded.';
$string['control_dormant'] = 'Roles that nobody uses';
$string['control_dormant_desc'] = 'Once a day, takes the roles of managers and course creators for the site or a category from people who have not been here for a long time. The number of days is in the settings.';
$string['control_email'] = 'Email address of administrators';
$string['control_email_desc'] = 'Changing the address of a person with many rights, or connecting a sign-in service, needs a login of the last five minutes. The old address gets a message. Accounts that web services use for synchronising people cannot change such an address either.';
$string['control_exports'] = 'Large exports';
$string['control_exports_desc'] = 'Adds up the people in grade exports, lists of participants, bulk downloads and reports of Moodle. Whoever exceeds the limit in the settings has to wait up to 15 minutes.';
$string['control_fence'] = 'Only from known networks';
$string['control_fence_desc'] = 'People with many rights can work only from the networks in the settings.';
$string['control_headers'] = 'Protection in the browser';
$string['control_headers_desc'] = 'Adds headers that stop guessing of file types, separate other windows and keep addresses of pages private.';
$string['control_hsts'] = 'Only encrypted connections';
$string['control_hsts_desc'] = 'Browsers refuse the site without https for half a year, also after this is switched off. Use it only if https will stay.';
$string['control_limits'] = 'Too many requests';
$string['control_limits_desc'] = 'Limits how often one address or network can ask for a new password, register or get tokens, and how often one token can call web services or the calendar.';
$string['control_loginpage'] = 'Login page';
$string['control_loginpage_desc'] = 'Leaves out scripts of other servers without a checksum on the login page, watches for scripts and forms that are added later, and does not send a password to another server.';
$string['control_network'] = 'Internal network';
$string['control_network_desc'] = 'Moodle does not open addresses of the internal network. If the site uses a server there, such as an own AI server, that stops working.';
$string['control_origin'] = 'Only through the proxy';
$string['control_origin_desc'] = 'Refuses requests that do not carry the secret header of the proxy in front of the site.';
$string['control_packages'] = 'SCORM, H5P and external tools';
$string['control_packages_desc'] = 'Looks into new packages for code that sends data to other servers, and lists external tools that get the names or addresses of everybody. It only reports.';
$string['control_restore'] = 'Roles in restored courses';
$string['control_restore_desc'] = 'Takes away roles of managers and course creators that came into a course with a backup, if the person who restored it could not have given them.';
$string['control_roles'] = 'Roles for the whole site';
$string['control_roles_desc'] = 'Takes a role for the whole site away again, unless an administrator or a synchronisation has given it.';
$string['control_seals'] = 'Seals of grades';
$string['control_seals_desc'] = 'Compares sealed grades once a day with the present ones. Managers seal the grades of a course on a page of the course. It only reports.';
$string['control_secrets'] = 'Keys and passwords in texts';
$string['control_secrets_desc'] = 'Looks for keys and passwords in new texts of courses. It only reports, and an administrator decides what is removed.';
$string['control_server'] = 'Daily look at the server';
$string['control_server_desc'] = 'Looks for files with code in the data folder, for rights, triggers and functions in the database that Moodle does not need, for back doors in the code of plugins, and for files such as config.php~ that anybody can download. It only reports.';
$string['control_services'] = 'Administrators and web services';
$string['control_services_desc'] = 'Web services refuse administrators, because a token needs no second factor. This includes the Moodle App.';
$string['control_sessions'] = 'One session only';
$string['control_sessions_desc'] = 'When a person with many rights logs in, all other sessions of this person end.';
$string['control_settings'] = 'Safe settings';
$string['control_settings_desc'] = 'Keeps cookies protected, embedded objects off and cron away from the web, also if somebody changes these settings.';
$string['control_uploads'] = 'Packages of plugins';
$string['control_uploads_desc'] = 'Looks into an uploaded plugin before Moodle installs it, and refuses it if it has code that is typical for back doors. If you know the code and want it anyway, set this to "Observe" for the installation.';
$string['controlsintro'] = 'A control in the mode "Observe" only records what it would have stopped. Look at the log for a while before you let it act.';
$string['controlspage'] = 'Active Guard: controls';
$string['csp_missing'] = 'No policy limits which scripts run on your pages. The plugin local_csp can add one.';
$string['csp_off'] = 'The plugin local_csp is installed, but does not enforce a policy.';
$string['csp_ok'] = 'The plugin local_csp enforces a policy.';
$string['customprofile'] = 'Single controls were changed, so none of the profiles is chosen.';
$string['decoys_create'] = 'Create decoys';
$string['decoys_delete'] = 'Delete the decoy {$a}';
$string['decoys_intro'] = 'A decoy is an account of a person who does not exist. It cannot log in, gets no messages and is in no course. Nobody has a reason to open it, so whoever does is probably going through all accounts. Tell your colleagues in the administration about them.';
$string['decoys_last'] = 'Touched {$a->count} times, the last time {$a->time}';
$string['decoys_log'] = 'Who has touched them';
$string['decoys_names'] = 'Names';
$string['decoys_names_help'] = 'One name in each line, first the first name. Take names that fit your site, but that nobody has.';
$string['decoys_namesbad'] = 'Write a first name and a last name in each line, and not more than {$a} lines.';
$string['decoys_never'] = 'Never touched';
$string['decoys_none'] = 'There are no decoys. They show when somebody goes through all accounts.';
$string['decoys_quiet'] = 'Nobody has touched a decoy in the last 7 days.';
$string['decoys_touched'] = 'Decoys touched in the last 7 days: {$a}';
$string['decoyspage'] = 'Active Guard: decoys';
$string['detail_account_tampered'] = '{$a->mode}';
$string['detail_admin_service'] = '{$a->mode}';
$string['detail_admin_unapproved'] = '{$a->mode}';
$string['detail_ai_limit'] = '{$a->limit}, {$a->mode}';
$string['detail_ai_orders'] = '{$a->mode}';
$string['detail_ai_personal_data'] = 'Places: {$a->count}, {$a->mode}';
$string['detail_command'] = '{$a->place} {$a->options}, account {$a->account}';
$string['detail_controls_reset'] = '{$a->mode}';
$string['detail_decoy_touched'] = '{$a->mode}';
$string['detail_dormant_role'] = '{$a->role}, {$a->mode}';
$string['detail_elevation_ended'] = 'Number {$a->number}';
$string['detail_elevation_started'] = 'Number {$a->number}, minutes: {$a->minutes}';
$string['detail_email_changed'] = '{$a->mode}';
$string['detail_entries_erased'] = 'Entries: {$a->count}';
$string['detail_entries_pruned'] = 'Up to number {$a->upto}';
$string['detail_export_limit'] = 'People: {$a->people}, {$a->mode}';
$string['detail_file_moved'] = '{$a->place}, now {$a->file}';
$string['detail_finding'] = '{$a->rulename}, {$a->place}';
$string['detail_finding_reopened'] = '{$a->rulename}, {$a->place}';
$string['detail_finding_settled'] = '{$a->rulename}, {$a->place}';
$string['detail_grades_sealed'] = 'Course {$a->courseid}, grade items: {$a->count}';
$string['detail_log_exported'] = 'Entries: {$a->count}';
$string['detail_log_restarted'] = 'Entries moved into a file: {$a->count}';
$string['detail_login_page_changed'] = '{$a->changename}, {$a->host}';
$string['detail_login_too_old'] = '{$a->mode}';
$string['detail_old_passwords_removed'] = 'Accounts: {$a->count}, not used for {$a->days} days';
$string['detail_origin_bypassed'] = '{$a->mode}';
$string['detail_outside_network'] = '{$a->mode}';
$string['detail_people_exported'] = 'People: {$a->people}';
$string['detail_plugin_refused'] = '{$a->component}, {$a->place}: {$a->rulename}, {$a->mode}';
$string['detail_profile_chosen'] = '{$a->profile}';
$string['detail_restored_role'] = '{$a->role}, {$a->mode}';
$string['detail_role_assigned'] = '{$a->role}';
$string['detail_role_unapproved'] = '{$a->role}, {$a->mode}';
$string['detail_role_unassigned'] = '{$a->role}';
$string['detail_sealed_grades_changed'] = 'Course {$a->courseid}, grade item {$a->itemid}, changes known to Moodle: {$a->count}';
$string['detail_seals_removed'] = 'Course {$a->courseid}, grade items: {$a->count}';
$string['detail_second_session'] = 'Other sessions: {$a->count}, {$a->mode}';
$string['detail_secret_removed'] = '{$a->place}';
$string['detail_session_changed'] = '{$a->mode}';
$string['detail_session_moved'] = '{$a->mode}';
$string['detail_setting_changed'] = '{$a->plugin} / {$a->name}';
$string['detail_setting_restored'] = '{$a->name}';
$string['detail_too_many_requests'] = '{$a->page}, limit {$a->limit}, {$a->mode}';
$string['details'] = 'Details';
$string['dormant_found'] = 'Roles of managers and course creators whose owners have not been here for {$a->days} days: {$a->count}.';
$string['dormant_none'] = 'All managers and course creators have been here in the last {$a->days} days.';
$string['dormantdays'] = 'Role not used after';
$string['dormantdays_desc'] = 'Used by the control "Roles that nobody uses". Think of long holidays.';
$string['download'] = 'Download as CSV';
$string['drill_ai'] = 'Orders and an address in a text for AI';
$string['drill_chain'] = 'Signatures of the log';
$string['drill_code'] = 'Back door in the code of a plugin';
$string['drill_failed'] = 'FAILED';
$string['drill_fine'] = 'Fine';
$string['drill_log'] = 'Entry in the log';
$string['drill_next'] = 'Now look whether the message about the drill arrives: with the next run of cron for the administrators, and in the system outside, if you have set one.';
$string['drill_outside'] = 'Sending to the place outside';
$string['drill_secret'] = 'Key in a text';
$string['elevate_blocked'] = 'Somebody else has changed how you log in, so you cannot become an administrator now. An administrator has to check your account and save it on the page for editing people.';
$string['elevate_done'] = 'You are no longer an administrator.';
$string['elevate_end'] = 'End it now';
$string['elevate_history'] = 'Former times';
$string['elevate_intro'] = 'Here you become an administrator for a short time, only in this browser. The log records it.';
$string['elevate_introreader'] = 'This list shows who was an administrator for a short time, and why. Only people who are named for it in config.php can start such a time.';
$string['elevate_none'] = 'There are none yet.';
$string['elevate_password'] = 'Your password';
$string['elevate_reason'] = 'Reason';
$string['elevate_running'] = 'now';
$string['elevate_start'] = 'Become administrator';
$string['elevate_started'] = 'You are an administrator now.';
$string['elevate_ticket'] = 'Ticket';
$string['elevate_time'] = 'For how long';
$string['elevate_until'] = 'You are an administrator until {$a}.';
$string['elevate_wrongpassword'] = 'This password is not correct.';
$string['elevatepage'] = 'Administrator for a time';
$string['endlockdown'] = 'End the lockdown';
$string['enforced'] = '{$a->count} of {$a->all} act';
$string['entrynumber'] = 'No. {$a}';
$string['erased'] = 'Emptied after a data deletion request';
$string['error_exists'] = 'This file exists already. Choose another name.';
$string['error_ownaddress'] = 'Your own address {$a} is not in the list. You would lock yourself out.';
$string['error_path'] = 'Give the full path of a file in a folder that exists and is not part of the web folder.';
$string['error_range'] = 'This is neither an address nor a network: {$a}';
$string['error_write'] = 'The file could not be written completely. The log was not changed.';
$string['event_account_locked'] = 'Account suspended';
$string['event_account_protected'] = 'Change of a protected account refused';
$string['event_account_tampered'] = 'Account changed past Moodle';
$string['event_admin_added'] = 'Site administrator added';
$string['event_admin_removed'] = 'Site administrator removed';
$string['event_admin_service'] = 'Administrator used a web service';
$string['event_admin_unapproved'] = 'Administrator who is not approved';
$string['event_ai_limit'] = 'Too much text for AI services';
$string['event_ai_orders'] = 'Orders in a text for an AI service';
$string['event_ai_personal_data'] = 'Personal data in a text for an AI service';
$string['event_check_tampered'] = 'Result of the last check of the log was changed or removed';
$string['event_command'] = 'Command on the server';
$string['event_controls_reset'] = 'Controls reset on the server';
$string['event_decoy_touched'] = 'Decoy touched';
$string['event_dormant_role'] = 'Role that nobody uses';
$string['event_drill'] = 'Drill, no attack';
$string['event_elevation_ended'] = 'Administrator for a time: ended';
$string['event_elevation_started'] = 'Administrator for a time: started';
$string['event_email_changed'] = 'Email address of a person with many rights changed';
$string['event_entries_erased'] = 'Personal data removed from the log';
$string['event_entries_pruned'] = 'Old entries deleted';
$string['event_entry_rejected'] = 'Forged entry found in the log';
$string['event_export_limit'] = 'Export limit exceeded';
$string['event_file_moved'] = 'File moved to quarantine';
$string['event_finding'] = 'New finding of a scanner';
$string['event_finding_reopened'] = 'Finding opened again';
$string['event_finding_settled'] = 'Finding accepted';
$string['event_grades_sealed'] = 'Grades sealed';
$string['event_log_exported'] = 'Log exported to a file';
$string['event_log_restarted'] = 'New log started';
$string['event_logged_in_as'] = 'Logged in as another person';
$string['event_login_page_changed'] = 'Login page changed in a browser';
$string['event_login_too_old'] = 'Sensitive change without a new login';
$string['event_old_passwords_removed'] = 'Old passwords removed';
$string['event_origin_bypassed'] = 'Request without the proxy';
$string['event_outside_network'] = 'Person with many rights outside of the known networks';
$string['event_password_foreign'] = 'Password of a protected account set by somebody else';
$string['event_people_exported'] = 'List of people exported';
$string['event_plugin_refused'] = 'Plugin with suspicious code uploaded';
$string['event_profile_chosen'] = 'Profile chosen';
$string['event_restored_role'] = 'Role from a backup without permission';
$string['event_role_assigned'] = 'Role given for the whole site';
$string['event_role_unapproved'] = 'Role for the whole site given by somebody who is no administrator';
$string['event_role_unassigned'] = 'Role taken away for the whole site';
$string['event_sealed_grades_changed'] = 'Sealed grades were changed';
$string['event_seals_removed'] = 'Seals of grades removed';
$string['event_second_session'] = 'Login while other sessions were open';
$string['event_secret_removed'] = 'Key removed from a text';
$string['event_session_changed'] = 'Network or browser of a session changed';
$string['event_session_moved'] = 'Network and browser of a session changed together';
$string['event_setting_changed'] = 'Security setting changed';
$string['event_setting_restored'] = 'Safe setting restored';
$string['event_token_created'] = 'Web service token created';
$string['event_too_many_requests'] = 'Too many requests';
$string['everything'] = 'Everything';
$string['exportexempt'] = 'Roles without a limit';
$string['exportexempt_desc'] = 'People who have one of these roles for the whole site are only recorded.';
$string['exportlimit'] = 'People in exports';
$string['exportlimit_desc'] = 'How many people somebody can export in 15 minutes. Used by the control "Large exports". Look at the entries "List of people exported" first to see what is normal on your site.';
$string['fence_ranges'] = 'Known networks';
$string['fence_ranges_desc'] = 'One address or network in each line, such as 192.0.2.0/24 or 2001:db8::/32. Used by the control "Only from known networks". If the site stands behind a proxy, first set in Moodle how the address of a visitor is found, otherwise it can be forged.';
$string['file_move'] = 'Move to quarantine';
$string['file_moved'] = 'The file was moved to the folder activeguard_quarantine in the data folder of the site.';
$string['file_notmoved'] = 'The file was not moved. It is gone, or the web server may not move it.';
$string['filter_days_0'] = 'No limit';
$string['filter_days_1'] = 'Last 24 hours';
$string['filter_days_30'] = 'Last 30 days';
$string['filter_days_7'] = 'Last 7 days';
$string['filter_days_90'] = 'Last 90 days';
$string['filter_level_all'] = 'All';
$string['filter_level_attention'] = 'Warning and critical';
$string['filter_level_critical'] = 'Critical';
$string['findings_accept'] = 'It may stay';
$string['findings_count'] = 'Findings: {$a}';
$string['findings_none'] = 'There are no open findings.';
$string['findings_open'] = 'Open findings of the scanners: {$a}';
$string['findings_reopen'] = 'Open again';
$string['findings_scanner'] = 'Scanner';
$string['findings_show'] = 'Show findings';
$string['findings_state'] = 'State';
$string['findingspage'] = 'Active Guard: findings';
$string['fixedmode'] = 'The mode is set in config.php.';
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
$string['ledger_unsigned'] = 'The result of the last check of the log was changed or removed. The log is checked again next night. Look at what happened on the server and in the database.';
$string['ledgerintro'] = 'Every entry is signed together with the one before it, so later changes can be found. The log does not stop anybody from doing something.';
$string['ledgerpage'] = 'Active Guard: security log';
$string['level_act'] = 'Act now';
$string['level_fine'] = 'Protected';
$string['level_info'] = 'For information';
$string['level_look'] = 'Needs attention';
$string['limitfactor'] = 'Generosity of the limits';
$string['limitfactor_desc'] = 'Used by the control "Too many requests". Choose more if many people reach the site through one address, for example a whole school.';
$string['limitfactor_value'] = '{$a} times';
$string['mail_address_body'] = 'The email address of your account on {$a->site} was changed.

If it was not you, contact the administrators of the site at once:
{$a->url}';
$string['mail_address_subject'] = 'Your email address on {$a} was changed';
$string['messageprovider:alert'] = 'Critical security entries';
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
$string['obstacle_admins'] = 'First name the administrators in config.php. The README says how.';
$string['obstacle_adminsself'] = 'config.php does not name you. You would take away your own rights.';
$string['obstacle_decoys'] = 'First create decoys.';
$string['obstacle_fence'] = 'First enter the networks in the settings.';
$string['obstacle_fenceself'] = 'Your present address is not in the known networks. You would lock yourself out.';
$string['obstacle_https'] = 'The address of the site does not begin with https.';
$string['obstacle_origin'] = 'First add the secret of the proxy to config.php. The README says how.';
$string['obstacle_originheader'] = 'This page was opened without the header of the proxy. You would lock yourself out.';
$string['older'] = 'Older entries';
$string['oldpasswords_none'] = 'No password is stored in an old way.';
$string['oldpasswords_some'] = 'Accounts with a password that is stored in an old way: {$a}. Moodle renews it at the next login. For people who do not come back, use the command cli/old_passwords.php.';
$string['outside'] = 'Outside of the site';
$string['outside_desc'] = 'Whoever takes over the site can also reach its log. A copy outside shows what happened, and that nothing was cut off.';
$string['outside_error'] = 'The last attempt to send the log outside failed on {$a->time}: {$a->text}. The entries are kept and sent again.';
$string['outside_failed'] = 'The place outside did not accept the entries ({$a}).';
$string['outside_nohttps'] = 'The address has to start with https.';
$string['outside_none'] = 'The log exists only on this site. The settings can send a copy to a system for monitoring.';
$string['outside_ok'] = 'New entries of the log are sent outside.';
$string['outsideformat'] = 'Send entries to';
$string['outsideformat_cef'] = 'Web address, Common Event Format (CEF)';
$string['outsideformat_chat'] = 'Web address of a chat, such as Slack or Mattermost';
$string['outsideformat_desc'] = 'People have a changing name of 16 characters that is only the same within a day, and addresses are never sent. The number of the entry leads back to the person in the log of this site.';
$string['outsideformat_json'] = 'Web address, one line of JSON for each entry';
$string['outsideformat_off'] = 'Nothing';
$string['outsideformat_syslog'] = 'Log service of this server (syslog), Common Event Format';
$string['outsidelevel'] = 'From which severity';
$string['outsidelevel_desc'] = 'Entries below stay on this site.';
$string['outsidesecret'] = 'Secret for the signature';
$string['outsidesecret_desc'] = 'If it is set, each message has the header X-Active-Guard-Signature with the HMAC-SHA-256 of its content, so the receiver can check where it comes from.';
$string['outsideurl'] = 'Web address';
$string['outsideurl_desc'] = 'It has to start with https. Moodle refuses addresses in the own network, unless they are allowed in the HTTP security settings.';
$string['period'] = 'Period';
$string['person'] = 'Name of a person';
$string['pinned_core'] = 'The line $CFG->siteadmins in config.php decides who is an administrator.';
$string['pinned_none'] = 'Whoever can write into the database can become an administrator. Name the administrators in config.php. The README says how.';
$string['pinned_ok'] = 'All administrators are approved in config.php.';
$string['pinned_strangers'] = 'Administrators in the database that config.php does not name: {$a}. If you added them yourself, add their numbers to config.php.';
$string['pinned_unusable'] = 'None of the administrators named in config.php has an active account, so the control only records. Correct the numbers in config.php.';
$string['pluginname'] = 'Active Guard';
$string['privacy:metadata:anchors'] = 'Signature of the login data';
$string['privacy:metadata:anchors:blocked'] = 'Whether somebody else has set the password.';
$string['privacy:metadata:anchors:hashformat'] = 'Method of the password hash, without the hash.';
$string['privacy:metadata:anchors:signature'] = 'Signature of user name, password hash, email address and sign-in method. None of them can be read from it.';
$string['privacy:metadata:anchors:timechanged'] = 'When a change past Moodle was found.';
$string['privacy:metadata:anchors:userid'] = 'The person with many rights.';
$string['privacy:metadata:jit'] = 'Times in which a person was an administrator';
$string['privacy:metadata:jit:reason'] = 'The reason the person gave.';
$string['privacy:metadata:jit:sessionhash'] = 'Hash of the session. The session cannot be found from it.';
$string['privacy:metadata:jit:ticketref'] = 'The ticket the person named.';
$string['privacy:metadata:jit:timeended'] = 'When the person ended it early.';
$string['privacy:metadata:jit:timeexpires'] = 'When it was over.';
$string['privacy:metadata:jit:timestart'] = 'When it began.';
$string['privacy:metadata:jit:userid'] = 'The person.';
$string['privacy:metadata:ledger'] = 'The security log. Entries are deleted after the time that is set in the settings.';
$string['privacy:metadata:ledger:actorid'] = 'Who did it.';
$string['privacy:metadata:ledger:eventtype'] = 'What happened.';
$string['privacy:metadata:ledger:iphash'] = 'A keyed hash of the network address. The address itself is not stored.';
$string['privacy:metadata:ledger:payloadjson'] = 'Details such as the number of a role, the name of a setting, or the account on the server that ran a command.';
$string['privacy:metadata:ledger:targetid'] = 'Who it was about.';
$string['privacy:metadata:ledger:timecreated'] = 'When it happened.';
$string['privacy:metadata:message'] = 'Messages about critical entries go to administrators.';
$string['privacy:metadata:outside'] = 'The server that gets entries of the log, if one is set.';
$string['privacy:metadata:outside:about'] = 'A pseudonym of who it was about. It changes every day.';
$string['privacy:metadata:outside:actor'] = 'A pseudonym of who did it. It changes every day.';
$string['privacy:metadata:outside:event'] = 'What happened.';
$string['privacy:metadata:outside:source'] = 'Part of a keyed hash of the network address.';
$string['privacy:metadata:outside:time'] = 'When it happened.';
$string['privacy:metadata:seals'] = 'Who has sealed the grades of a course.';
$string['privacy:metadata:seals:courseid'] = 'The course.';
$string['privacy:metadata:seals:timecreated'] = 'When the grades were sealed.';
$string['privacy:metadata:seals:usermodified'] = 'The person who has sealed them.';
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
$string['redact'] = 'Remove from the text';
$string['redact_confirm'] = 'This is replaced in {$a->place}: {$a->secrets}. The text around it stays. This cannot be undone.';
$string['redact_gone'] = 'There is nothing to remove in {$a->place} any more.';
$string['redacted'] = 'removed: key or password';
$string['refresh'] = 'Check again now';
$string['registration_closed'] = 'People cannot create accounts themselves.';
$string['registration_open'] = 'Anybody, also robots, can create accounts. Set up reCAPTCHA, or install the plugin tool_registrationrules.';
$string['registration_protected'] = 'People can create accounts themselves, and there is protection against robots.';
$string['report_blocked'] = 'Set to enforce, but cannot act yet';
$string['report_checksact'] = 'Checks now: act now';
$string['report_checkslook'] = 'Checks now: look at it';
$string['report_control'] = 'Control';
$string['report_controls'] = 'Controls now, profile {$a}';
$string['report_critical'] = 'Critical entries';
$string['report_events'] = 'What was recorded';
$string['report_figures'] = 'Figures';
$string['report_findings'] = 'Open findings of the scanners now';
$string['report_info'] = 'Entries for information';
$string['report_intro'] = 'This report shows what Active Guard has recorded and how it is set. It names nobody. It can support an audit, but it does not prove that the site meets a standard or a law.';
$string['report_logbroken'] = 'Checked on {$a->time}, entries: {$a->count}. The log was changed.';
$string['report_logfine'] = 'Checked on {$a->time}, entries: {$a->count}. No change was found.';
$string['report_logtitle'] = 'State of the log';
$string['report_mode'] = 'Mode';
$string['report_number'] = 'Number';
$string['report_period'] = 'Period';
$string['report_range'] = '{$a->from} to {$a->to}';
$string['report_severity'] = 'Severity';
$string['report_show'] = 'Show report';
$string['report_warning'] = 'Warnings';
$string['report_what'] = 'Figure';
$string['reportpage'] = 'Active Guard: report';
$string['reset'] = 'Reset';
$string['retentiondays'] = 'Keep entries for';
$string['retentiondays_desc'] = 'Older entries are deleted every night, unless the log was found to be changed.';
$string['rule_assigned'] = 'Possible password or key';
$string['rule_aws'] = 'Key of Amazon Web Services';
$string['rule_codecall'] = 'Function named by a request';
$string['rule_codehidden'] = 'Hidden code that is run';
$string['rule_codeinclude'] = 'File named by a request is run';
$string['rule_codeobject'] = 'Object from a request';
$string['rule_codepicture'] = 'PHP code in a picture';
$string['rule_coderequest'] = 'Request that is run as code or command';
$string['rule_codeshell'] = 'Request that is run as a command';
$string['rule_datacode'] = 'File with code in the data folder';
$string['rule_dbright'] = 'Right in the database that Moodle does not need';
$string['rule_dbroutine'] = 'Function in the database';
$string['rule_dbtrigger'] = 'Trigger in the database';
$string['rule_github'] = 'Key of GitHub';
$string['rule_gitlab'] = 'Key of GitLab';
$string['rule_google'] = 'Key of Google';
$string['rule_gradechanged'] = 'Sealed grades were changed';
$string['rule_gradechangedsilent'] = 'Sealed grades were changed without a note in the history of Moodle';
$string['rule_largefile'] = 'File that is too large to be checked';
$string['rule_package'] = 'Package that talks to another server';
$string['rule_privatekey'] = 'Private key';
$string['rule_slack'] = 'Key of Slack';
$string['rule_stripe'] = 'Key of Stripe';
$string['rule_toolemail'] = 'Tool that always gets email addresses';
$string['rule_toolmembers'] = 'Tool that can read the list of participants';
$string['rule_toomany'] = 'More findings at this place. Only the first ones are listed.';
$string['rule_webfile'] = 'File with secrets that anybody can download';
$string['scanner_database'] = 'Database';
$string['scanner_files'] = 'Files of the site';
$string['scanner_grades'] = 'Sealed grades';
$string['scanner_packages'] = 'Packages';
$string['scanner_plugins'] = 'Code of plugins';
$string['scanner_secrets'] = 'Keys in texts';
$string['scanner_tools'] = 'External tools';
$string['scanner_web'] = 'Web server';
$string['scripts_ok'] = 'No setting loads scripts of other servers without a checksum.';
$string['scripts_unsafe'] = 'The settings for additional HTML load scripts of other servers without a checksum (integrity): {$a}. Whoever controls such a server can read everything that people type.';
$string['seal_changed'] = 'Changed, noticed on {$a->time}. The history of Moodle knows {$a->count} changes since the seal. If it is 0, somebody may have changed them in the database.';
$string['seal_none'] = 'Not sealed';
$string['seal_same'] = 'Not changed, grades: {$a}';
$string['seals'] = 'Seals of grades';
$string['seals_again'] = 'Seal again';
$string['seals_changed'] = 'Changed';
$string['seals_check'] = 'Check now';
$string['seals_checked'] = 'Checked. Grade items with a new change: {$a}';
$string['seals_confirmremove'] = 'After this nobody notices when these grades are changed. The log keeps the note that you have removed the seals.';
$string['seals_confirmseal'] = 'This accepts all grades as they are now, also those that were changed since the last seal.';
$string['seals_done'] = 'Grade items sealed: {$a}';
$string['seals_intro'] = 'A seal is a signature of all grades of this course. Once a day the site compares it with the present grades, so that a later change is noticed, also one in the database. It does not prevent changes. To prevent them, lock the grades in the gradebook.';
$string['seals_off'] = 'Seals of grades are switched off on this site.';
$string['seals_remove'] = 'Remove the seals';
$string['seals_seal'] = 'Seal all grades of this course';
$string['seals_since'] = 'Sealed on {$a->time} by {$a->name}';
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
$string['state_0'] = 'Open';
$string['state_1'] = 'Accepted';
$string['state_2'] = 'No longer there';
$string['stop_account'] = 'Your account is suspended. Please contact the administrators of the site.';
$string['stop_ai'] = 'Text not sent';
$string['stop_ailimit'] = 'Too much text was sent to AI services in the last hour. Please try again later.';
$string['stop_aiorders'] = 'This text has a phrase that gives orders to the AI service, so it was not sent. Please remove it and try again.';
$string['stop_binding'] = 'Your session was ended, because network and browser have changed. Open the site again and log in.';
$string['stop_export'] = 'You have exported the data of many people in a short time. Please wait {$a} minutes.';
$string['stop_fence'] = 'Your account can be used only from known networks.';
$string['stop_foreign'] = 'This account can become an administrator. Only administrators can change its user name, email address, password or sign-in method.';
$string['stop_limits'] = 'Too many requests. Please try again later.';
$string['stop_login'] = 'This change needs a new login. Log out, log in again, and repeat it within five minutes.';
$string['stop_login_page'] = 'The page was changed so that your password would go to another server. It was not sent. Please tell the administrators of the site.';
$string['stop_login_title'] = 'Password not sent';
$string['stop_origin'] = 'This address does not answer directly.';
$string['stop_service'] = 'Administrators cannot use web services on this site.';
$string['stop_uploads'] = 'This plugin was not installed. {$a->file}: {$a->rule}. Ask the author about it. If you know the code and want it anyway, set the control "Packages of plugins" to "Observe".';
$string['stopped'] = 'Active Guard has stopped this.';
$string['system'] = 'System';
$string['target'] = 'About';
$string['taskcheckledger'] = 'Check the security log and delete old entries';
$string['taskcheckpeople'] = 'Check the accounts of people with many rights';
$string['taskcheckroles'] = 'Look for roles that nobody uses';
$string['taskcheckseals'] = 'Compare sealed grades';
$string['taskchecksite'] = 'Run the checks that take longer';
$string['taskscanserver'] = 'Look at the server, the database and the code of plugins';
$string['taskscantools'] = 'Look what external tools get to know';
$string['tasksealledger'] = 'Sign waiting entries of the security log';
$string['tasksendoutside'] = 'Send new log entries and messages';
$string['tile_admins'] = 'Site administrators';
$string['tile_admins_note'] = 'They can do everything';
$string['tile_attention'] = 'Warning or critical, last 24 hours';
$string['tile_controls'] = 'Controls that act';
$string['tile_critical'] = 'Critical, last 24 hours';
$string['tile_elevated'] = 'Administrators for a time';
$string['tile_elevated_note'] = 'At this moment';
$string['tile_findings'] = 'Open findings';
$string['tile_findings_note'] = 'Of the scanners';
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
