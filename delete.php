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
 * Delete a large file, after confirmation.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use tool_largefiles\local\manager;

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = required_param('id', PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$pageurl = new moodle_url('/admin/tool/largefiles/delete.php');
admin_externalpage_setup('tool_largefiles', '', ['id' => $id], $pageurl, ['pagelayout' => 'admin']);
require_capability('tool/largefiles:delete', context_system::instance());

$returnurl = new moodle_url('/admin/tool/largefiles/index.php');
$file = manager::get_file($id);

if ($confirm && confirm_sesskey()) {
    $filename = $file->get_filename();
    manager::delete_file($file);
    redirect($returnurl, get_string('filedeleted', 'tool_largefiles', s($filename)), null, notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('delete'));

echo manager::render_file_details($file);

if ($file->get_component() === 'backup') {
    echo $OUTPUT->notification(get_string('deletewarningbackup', 'tool_largefiles'), notification::NOTIFY_WARNING);
} else if (!($file->get_component() === 'user' && $file->get_filearea() === 'draft')) {
    $warning = get_string('deletewarning', 'tool_largefiles', s($file->get_component()));
    echo $OUTPUT->notification($warning, notification::NOTIFY_WARNING);
}

echo $OUTPUT->confirm(
    get_string('deleteconfirm', 'tool_largefiles', s($file->get_filename())),
    new moodle_url('/admin/tool/largefiles/delete.php', ['id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
    $returnurl,
    ['type' => single_button::BUTTON_DANGER, 'continuestr' => get_string('delete')]
);

echo $OUTPUT->footer();
