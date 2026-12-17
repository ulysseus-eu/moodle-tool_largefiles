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
 * Notify the uploader and course teachers of a large file.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use tool_largefiles\form\notify_form;
use tool_largefiles\local\manager;

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$id = required_param('id', PARAM_INT);

$pageurl = new moodle_url('/admin/tool/largefiles/notify.php');
admin_externalpage_setup('tool_largefiles', '', ['id' => $id], $pageurl, ['pagelayout' => 'admin']);
require_capability('tool/largefiles:notify', context_system::instance());

$returnurl = new moodle_url('/admin/tool/largefiles/index.php');
$file = manager::get_file($id);
$recipients = manager::get_recipients($file);

$form = new notify_form(new moodle_url($pageurl, ['id' => $id]));
$form->set_data(['id' => $id]);

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($recipients && ($data = $form->get_data())) {
    $sent = manager::notify_owners($file, (string) $data->message, $USER);
    redirect($returnurl, get_string('notifysent', 'tool_largefiles', $sent), null, notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('notify', 'tool_largefiles'));

echo manager::render_file_details($file);

if (!$recipients) {
    echo $OUTPUT->notification(get_string('norecipients', 'tool_largefiles'), notification::NOTIFY_WARNING);
    echo $OUTPUT->continue_button($returnurl);
} else {
    echo html_writer::tag('p', get_string('notifyintro', 'tool_largefiles'));
    echo html_writer::alist(array_map(static fn(stdClass $user): string => s(fullname($user)), array_values($recipients)));
    $form->display();
}

echo $OUTPUT->footer();
