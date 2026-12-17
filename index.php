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
 * Large files report.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_reportbuilder\system_report_factory;
use tool_largefiles\local\manager;
use tool_largefiles\reportbuilder\local\systemreports\large_files;

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('tool_largefiles', '', null, '', ['pagelayout' => 'report']);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'tool_largefiles'));

echo html_writer::tag('p', get_string('reportintro', 'tool_largefiles', display_size(manager::get_threshold())));

$report = system_report_factory::create(large_files::class, context_system::instance());
echo $report->output();

echo $OUTPUT->footer();
