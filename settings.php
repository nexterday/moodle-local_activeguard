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
 * Adds the pages and the settings to the site administration.
 *
 * @package    local_activeguard
 * @copyright  2026 Nexterday {@link https://github.com/Nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The security category exists only for people who may configure the site.
$parent = $ADMIN->locate('security') ? 'security' : 'root';
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_health',
    new lang_string('healthpage', 'local_activeguard'),
    new moodle_url('/local/activeguard/status.php'),
    'local/activeguard:viewhealth'
));
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_controls',
    new lang_string('controlspage', 'local_activeguard'),
    new moodle_url('/local/activeguard/controls.php'),
    'moodle/site:config'
));
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_findings',
    new lang_string('findingspage', 'local_activeguard'),
    new moodle_url('/local/activeguard/findings.php'),
    'moodle/site:config'
));
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_decoys',
    new lang_string('decoyspage', 'local_activeguard'),
    new moodle_url('/local/activeguard/decoys.php'),
    'moodle/site:config'
));
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_ledger',
    new lang_string('ledgerpage', 'local_activeguard'),
    new moodle_url('/local/activeguard/ledger.php'),
    'local/activeguard:viewledger'
));
$ADMIN->add($parent, new admin_externalpage(
    'local_activeguard_report',
    new lang_string('reportpage', 'local_activeguard'),
    new moodle_url('/local/activeguard/report.php'),
    ['local/activeguard:viewledger', 'local/activeguard:viewhealth']
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_activeguard', new lang_string('pluginname', 'local_activeguard'));
    $settings->add(new admin_setting_configcheckbox(
        'local_activeguard/recording',
        new lang_string('recording', 'local_activeguard'),
        new lang_string('recording_desc', 'local_activeguard'),
        1
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/retentiondays',
        new lang_string('retentiondays', 'local_activeguard'),
        new lang_string('retentiondays_desc', 'local_activeguard'),
        365,
        [
            90 => new lang_string('numdays', '', 90),
            180 => new lang_string('numdays', '', 180),
            365 => new lang_string('numdays', '', 365),
            730 => new lang_string('numdays', '', 730),
            0 => new lang_string('keepforever', 'local_activeguard'),
        ]
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/dormantdays',
        new lang_string('dormantdays', 'local_activeguard'),
        new lang_string('dormantdays_desc', 'local_activeguard'),
        45,
        [
            30 => new lang_string('numdays', '', 30),
            45 => new lang_string('numdays', '', 45),
            90 => new lang_string('numdays', '', 90),
            180 => new lang_string('numdays', '', 180),
            365 => new lang_string('numdays', '', 365),
        ]
    ));
    $settings->add(new \local_activeguard\admin\setting_ranges(
        'local_activeguard/fence_ranges',
        new lang_string('fence_ranges', 'local_activeguard'),
        new lang_string('fence_ranges_desc', 'local_activeguard'),
        '',
        PARAM_TEXT
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/limitfactor',
        new lang_string('limitfactor', 'local_activeguard'),
        new lang_string('limitfactor_desc', 'local_activeguard'),
        1,
        array_combine([1, 2, 5, 10], array_map(
            static fn(int $factor): string => get_string('limitfactor_value', 'local_activeguard', $factor),
            [1, 2, 5, 10]
        ))
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/exportlimit',
        new lang_string('exportlimit', 'local_activeguard'),
        new lang_string('exportlimit_desc', 'local_activeguard'),
        2000,
        array_combine([500, 1000, 2000, 5000, 10000, 50000], [500, 1000, 2000, 5000, 10000, 50000])
    ));
    $settings->add(new admin_setting_pickroles(
        'local_activeguard/exportexempt',
        new lang_string('exportexempt', 'local_activeguard'),
        new lang_string('exportexempt_desc', 'local_activeguard'),
        []
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/ailimit',
        new lang_string('ailimit', 'local_activeguard'),
        new lang_string('ailimit_desc', 'local_activeguard'),
        300000,
        [50000 => '50,000', 100000 => '100,000', 300000 => '300,000', 1000000 => '1,000,000']
    ));
    $settings->add(new admin_setting_heading(
        'local_activeguard/outside',
        new lang_string('outside', 'local_activeguard'),
        new lang_string('outside_desc', 'local_activeguard')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_activeguard/alerts',
        new lang_string('alerts', 'local_activeguard'),
        new lang_string('alerts_desc', 'local_activeguard'),
        1
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/outsideformat',
        new lang_string('outsideformat', 'local_activeguard'),
        new lang_string('outsideformat_desc', 'local_activeguard'),
        'off',
        \local_activeguard\local\outside\forwarder::formats()
    ));
    $settings->add(new admin_setting_configtext(
        'local_activeguard/outsideurl',
        new lang_string('outsideurl', 'local_activeguard'),
        new lang_string('outsideurl_desc', 'local_activeguard'),
        '',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'local_activeguard/outsidesecret',
        new lang_string('outsidesecret', 'local_activeguard'),
        new lang_string('outsidesecret_desc', 'local_activeguard'),
        ''
    ));
    $settings->add(new admin_setting_configselect(
        'local_activeguard/outsidelevel',
        new lang_string('outsidelevel', 'local_activeguard'),
        new lang_string('outsidelevel_desc', 'local_activeguard'),
        \local_activeguard\local\severity::WARNING,
        \local_activeguard\local\severity::options()
    ));
    $ADMIN->add('localplugins', $settings);
}
