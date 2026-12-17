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
 * Admin settings and report page for tool_largefiles.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use core_admin\local\settings\filesize;
use tool_largefiles\local\manager;

$ADMIN->add('reports', new admin_externalpage(
    'tool_largefiles',
    new lang_string('pluginname', 'tool_largefiles'),
    new moodle_url('/admin/tool/largefiles/index.php'),
    'tool/largefiles:view'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('tool_largefiles_settings', new lang_string('settings', 'tool_largefiles'));

    if ($ADMIN->fulltree) {
        $settings->add(new filesize(
            'tool_largefiles/threshold',
            new lang_string('threshold', 'tool_largefiles'),
            new lang_string('threshold_desc', 'tool_largefiles'),
            manager::DEFAULT_THRESHOLD,
            filesize::UNIT_MB
        ));

        $settings->add(new admin_setting_configtext(
            'tool_largefiles/reportlimit',
            new lang_string('reportlimit', 'tool_largefiles'),
            new lang_string('reportlimit_desc', 'tool_largefiles'),
            manager::DEFAULT_REPORT_LIMIT,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configcheckbox(
            'tool_largefiles/reporttoadmins',
            new lang_string('reporttoadmins', 'tool_largefiles'),
            new lang_string('reporttoadmins_desc', 'tool_largefiles'),
            1
        ));
    }

    $ADMIN->add('tools', $settings);
}
