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

namespace tool_largefiles\task;

use core_user;
use moodle_url;
use stdClass;
use tool_largefiles\local\manager;

/**
 * Sends a summary of the large files of the site to the administrators.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class monthly_report extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskmonthlyreport', 'tool_largefiles');
    }

    /**
     * Build and send the report.
     */
    public function execute() {
        global $OUTPUT;

        $recipients = manager::get_report_recipients();
        if (!$recipients) {
            mtrace('No recipient for the large files report.');
            return;
        }

        $now = $this->get_time();
        $summary = manager::get_summary(manager::get_threshold(), strtotime('-1 month', $now), manager::get_report_limit());
        $data = self::export_for_template($summary);

        $sitename = format_string(get_site()->fullname);
        $subject = get_string('monthlyreportsubject', 'tool_largefiles', $sitename);
        $html = $OUTPUT->render_from_template('tool_largefiles/monthly_report', $data);
        $text = self::to_text($data);

        foreach ($recipients as $user) {
            $message = new \core\message\message();
            $message->component = 'tool_largefiles';
            $message->name = 'monthlyreport';
            $message->userfrom = core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $text;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = $html;
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $data['reporturl'];
            $message->contexturlname = get_string('pluginname', 'tool_largefiles');
            message_send($message);
        }
        mtrace('Large files report sent to ' . count($recipients) . ' users.');
    }

    /**
     * Time used as "now", which tests can override.
     *
     * @return int
     */
    protected function get_time(): int {
        return time();
    }

    /**
     * Data for the monthly_report template.
     *
     * @param stdClass $summary From {@see manager::get_summary}
     * @return array
     */
    public static function export_for_template(stdClass $summary): array {
        $top = [];
        foreach ($summary->top as $file) {
            $context = \context::instance_by_id($file->contextid, IGNORE_MISSING);
            $top[] = [
                'filename' => $file->filename,
                'size' => display_size($file->filesize),
                'location' => ($context ? $context->get_context_name() :
                    get_string('contextmissing', 'tool_largefiles', $file->contextid)),
                'component' => $file->component . ' / ' . $file->filearea,
            ];
        }

        $bycomponent = [];
        foreach ($summary->bycomponent as $row) {
            $bycomponent[] = [
                'component' => $row->component,
                'files' => (int) $row->files,
                'size' => display_size($row->total),
            ];
        }

        return [
            'summary' => get_string('monthlyreportsummary', 'tool_largefiles', (object) [
                'files' => $summary->files,
                'threshold' => display_size($summary->threshold),
                'total' => display_size($summary->total),
                'unique' => display_size($summary->unique),
                'newfiles' => $summary->newfiles,
                'newtotal' => display_size($summary->newtotal),
            ]),
            'hasfiles' => !empty($top),
            'top' => $top,
            'bycomponent' => $bycomponent,
            'reporturl' => (new moodle_url('/admin/tool/largefiles/index.php'))->out(false),
        ];
    }

    /**
     * Plain text version of the report.
     *
     * @param array $data From {@see export_for_template}
     * @return string
     */
    protected static function to_text(array $data): string {
        $lines = [$data['summary'], ''];
        if ($data['hasfiles']) {
            $lines[] = get_string('monthlyreportbycomponent', 'tool_largefiles');
            foreach ($data['bycomponent'] as $row) {
                $lines[] = "- {$row['component']}: {$row['files']} ({$row['size']})";
            }
            $lines[] = '';
            $lines[] = get_string('monthlyreporttop', 'tool_largefiles');
            foreach ($data['top'] as $file) {
                $lines[] = "- {$file['size']}  {$file['filename']}  {$file['location']} ({$file['component']})";
            }
        } else {
            $lines[] = get_string('nofiles', 'tool_largefiles');
        }
        $lines[] = '';
        $lines[] = $data['reporturl'];
        return implode("\n", $lines);
    }
}
