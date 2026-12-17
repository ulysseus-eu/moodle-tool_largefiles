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

namespace tool_largefiles\local;

use context;
use context_system;
use core_user;
use moodle_exception;
use moodle_url;
use stdClass;
use stored_file;
use tool_largefiles\event\file_deleted;
use tool_largefiles\event\file_downloaded;
use tool_largefiles\event\owners_notified;

/**
 * Finds large files and acts on them.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var int Default size threshold: 100 MB. */
    public const DEFAULT_THRESHOLD = 104857600;

    /** @var int Default number of files listed in the monthly report. */
    public const DEFAULT_REPORT_LIMIT = 25;

    /**
     * Size from which a file is considered large, in bytes.
     *
     * @return int
     */
    public static function get_threshold(): int {
        $threshold = (int) get_config('tool_largefiles', 'threshold');
        return $threshold > 0 ? $threshold : self::DEFAULT_THRESHOLD;
    }

    /**
     * Number of files listed in the monthly report.
     *
     * @return int
     */
    public static function get_report_limit(): int {
        $limit = (int) get_config('tool_largefiles', 'reportlimit');
        return $limit > 0 ? $limit : self::DEFAULT_REPORT_LIMIT;
    }

    /**
     * Load a file by its id. Directories are refused.
     *
     * @param int $fileid
     * @return stored_file
     */
    public static function get_file(int $fileid): stored_file {
        global $DB;

        $record = $DB->get_record('files', ['id' => $fileid], '*', MUST_EXIST);
        if ($record->filename === '.') {
            throw new moodle_exception('errornotafile', 'tool_largefiles');
        }
        return get_file_storage()->get_file_instance($record);
    }

    /**
     * Context of the file, or null when it no longer exists (orphaned file).
     *
     * @param stored_file $file
     * @return context|null
     */
    public static function get_file_context(stored_file $file): ?context {
        return context::instance_by_id($file->get_contextid(), IGNORE_MISSING) ?: null;
    }

    /**
     * Human readable location of the file.
     *
     * @param stored_file $file
     * @return string
     */
    public static function get_location(stored_file $file): string {
        $context = self::get_file_context($file);
        $name = $context
            ? $context->get_context_name()
            : get_string('contextmissing', 'tool_largefiles', $file->get_contextid());
        return $name . ' (' . $file->get_component() . ' / ' . $file->get_filearea() . ')';
    }

    /**
     * Details of a file, as label => value, for display.
     *
     * @param stored_file $file
     * @return string[]
     */
    public static function get_file_details(stored_file $file): array {
        $uploader = $file->get_userid() ? core_user::get_user($file->get_userid()) : null;
        return [
            get_string('filename', 'core_repository') => s($file->get_filename()),
            get_string('size', 'tool_largefiles') => display_size($file->get_filesize()),
            get_string('location', 'tool_largefiles') => s(self::get_location($file)),
            get_string('uploader', 'tool_largefiles') => $uploader ? s(fullname($uploader)) : '-',
            get_string('timecreated', 'core_reportbuilder') => userdate($file->get_timecreated()),
        ];
    }

    /**
     * HTML table of the details of a file.
     *
     * @param stored_file $file
     * @return string
     */
    public static function render_file_details(stored_file $file): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable';
        foreach (self::get_file_details($file) as $label => $value) {
            $header = new \html_table_cell($label);
            $header->header = true;
            $table->data[] = [$header, $value];
        }
        return \html_writer::table($table);
    }

    /**
     * People who should be told about a file: its uploader, the owner of the user context it is in,
     * and the users who can update the course it belongs to.
     *
     * @param stored_file $file
     * @return stdClass[] Active users, indexed by id
     */
    public static function get_recipients(stored_file $file): array {
        $candidates = [];

        if ($file->get_userid()) {
            $candidates[] = core_user::get_user($file->get_userid());
        }

        $context = self::get_file_context($file);
        if ($context && $context->contextlevel == CONTEXT_USER) {
            $candidates[] = core_user::get_user($context->instanceid);
        }

        if ($context && ($coursecontext = $context->get_course_context(false))) {
            if ($coursecontext->instanceid != SITEID) {
                $teachers = get_users_by_capability($coursecontext, 'moodle/course:update', 'u.*');
                $candidates = array_merge($candidates, array_values($teachers));
            }
        }

        $recipients = [];
        foreach ($candidates as $user) {
            if ($user && !$user->deleted && !$user->suspended && !isguestuser($user)) {
                $recipients[$user->id] = $user;
            }
        }
        return $recipients;
    }

    /**
     * Send a notification about a file to the people returned by {@see get_recipients}.
     *
     * @param stored_file $file
     * @param string $custommessage Plain text added to the notification
     * @param stdClass $sender
     * @return int Number of people notified
     */
    public static function notify_owners(stored_file $file, string $custommessage, stdClass $sender): int {
        $recipients = self::get_recipients($file);
        if (!$recipients) {
            return 0;
        }

        $a = (object) [
            'sitename' => format_string(get_site()->fullname),
            'sender' => fullname($sender),
            'filename' => $file->get_filename(),
            'size' => display_size($file->get_filesize()),
            'location' => self::get_location($file),
            'message' => trim($custommessage),
        ];
        $subject = get_string('notifysubject', 'tool_largefiles', $a);
        $body = get_string('notifybody', 'tool_largefiles', $a);

        $context = self::get_file_context($file);
        $coursecontext = $context ? $context->get_course_context(false) : null;
        $courseid = $coursecontext ? (int) $coursecontext->instanceid : SITEID;

        $sent = 0;
        foreach ($recipients as $user) {
            $message = new \core\message\message();
            $message->component = 'tool_largefiles';
            $message->name = 'filenotification';
            $message->userfrom = $sender;
            $message->userto = $user;
            $message->subject = $subject;
            $message->fullmessage = $body;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html(s($body), false, false, true);
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->courseid = $courseid;
            if ($courseid != SITEID) {
                $message->contexturl = new moodle_url('/course/view.php', ['id' => $courseid]);
                $message->contexturlname = $coursecontext->get_context_name(false);
            }
            if (message_send($message)) {
                $sent++;
            }
        }

        owners_notified::create_from_file($file, ['recipients' => $sent])->trigger();
        return $sent;
    }

    /**
     * Record that a file was downloaded through this tool.
     *
     * @param stored_file $file
     */
    public static function log_download(stored_file $file): void {
        file_downloaded::create_from_file($file)->trigger();
    }

    /**
     * Permanently delete a file. References to it are converted to copies by the file API.
     *
     * @param stored_file $file
     */
    public static function delete_file(stored_file $file): void {
        global $DB;

        $event = file_deleted::create_from_file($file);
        $event->add_record_snapshot('files', $DB->get_record('files', ['id' => $file->get_id()], '*', MUST_EXIST));
        $file->delete();
        $event->trigger();
    }

    /**
     * Summary of the large files of the site, used by the monthly report.
     *
     * @param int $threshold Minimum size, in bytes
     * @param int $since Files created from this time are counted as new
     * @param int $limit Number of largest files to return
     * @return stdClass
     */
    public static function get_summary(int $threshold, int $since, int $limit): stdClass {
        global $DB;

        $where = "filename <> '.' AND filesize >= :threshold";
        $params = ['threshold' => $threshold];

        $totals = $DB->get_record_sql(
            "SELECT COUNT(1) AS files, COALESCE(SUM(filesize), 0) AS total
               FROM {files}
              WHERE {$where}",
            $params
        );

        // The same content is stored once on disk, whatever the number of file records pointing to it.
        $unique = $DB->get_field_sql(
            "SELECT COALESCE(SUM(u.filesize), 0)
               FROM (SELECT contenthash, MAX(filesize) AS filesize
                       FROM {files}
                      WHERE {$where}
                   GROUP BY contenthash) u",
            $params
        );

        $new = $DB->get_record_sql(
            "SELECT COUNT(1) AS files, COALESCE(SUM(filesize), 0) AS total
               FROM {files}
              WHERE {$where} AND timecreated >= :since",
            $params + ['since' => $since]
        );

        $bycomponent = $DB->get_records_sql(
            "SELECT component, COUNT(1) AS files, SUM(filesize) AS total
               FROM {files}
              WHERE {$where}
           GROUP BY component
           ORDER BY total DESC",
            $params
        );

        $top = $DB->get_records_sql(
            "SELECT id, contextid, component, filearea, itemid, filepath, filename, filesize, userid, timecreated
               FROM {files}
              WHERE {$where}
           ORDER BY filesize DESC, id ASC",
            $params,
            0,
            $limit
        );

        return (object) [
            'threshold' => $threshold,
            'files' => (int) $totals->files,
            'total' => (int) $totals->total,
            'unique' => (int) $unique,
            'newfiles' => (int) $new->files,
            'newtotal' => (int) $new->total,
            'bycomponent' => array_values($bycomponent),
            'top' => array_values($top),
        ];
    }

    /**
     * Users who receive the monthly report.
     *
     * @return stdClass[] Active users, indexed by id
     */
    public static function get_report_recipients(): array {
        $users = get_users_by_capability(context_system::instance(), 'tool/largefiles:receivereport', 'u.*');
        if (get_config('tool_largefiles', 'reporttoadmins') !== '0') {
            $users += get_admins();
        }
        return array_filter($users, static fn(stdClass $user): bool => !$user->deleted && !$user->suspended);
    }
}
