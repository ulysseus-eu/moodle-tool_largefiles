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

use context_course;
use context_system;
use stored_file;
use tool_largefiles\event\file_deleted;
use tool_largefiles\event\owners_notified;

/**
 * Tests for the large files manager.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tool_largefiles\local\manager
 */
final class manager_test extends \advanced_testcase {
    /**
     * Create a file of a given content.
     *
     * @param int $contextid
     * @param string $filename
     * @param string $content
     * @param int $userid
     * @param string $component
     * @param string $filearea
     * @return stored_file
     */
    private function create_file(
        int $contextid,
        string $filename,
        string $content,
        int $userid = 0,
        string $component = 'course',
        string $filearea = 'overviewfiles'
    ): stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => $contextid,
            'component' => $component,
            'filearea' => $filearea,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => $userid ?: null,
        ], $content);
    }

    /**
     * The threshold defaults to 100 MB and follows the setting.
     */
    public function test_get_threshold(): void {
        $this->resetAfterTest();

        $this->assertSame(manager::DEFAULT_THRESHOLD, manager::get_threshold());
        set_config('threshold', 2048, 'tool_largefiles');
        $this->assertSame(2048, manager::get_threshold());
    }

    /**
     * Files are loaded, directories are refused.
     */
    public function test_get_file_refuses_directories(): void {
        $this->resetAfterTest();

        $file = $this->create_file(context_system::instance()->id, 'a.txt', 'content', 0, 'tool_largefiles', 'test');
        $this->assertEquals($file->get_id(), manager::get_file((int) $file->get_id())->get_id());

        $directory = get_file_storage()->get_file(context_system::instance()->id, 'tool_largefiles', 'test', 0, '/', '.');
        $this->expectException(\moodle_exception::class);
        manager::get_file((int) $directory->get_id());
    }

    /**
     * Recipients are the uploader and the active course teachers, not students.
     */
    public function test_get_recipients(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $uploader = $this->getDataGenerator()->create_user();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $suspendedteacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->getDataGenerator()->create_and_enrol($course, 'student');
        $DB->set_field('user', 'suspended', 1, ['id' => $suspendedteacher->id]);

        $file = $this->create_file(context_course::instance($course->id)->id, 'video.mp4', 'x', $uploader->id);

        $recipients = manager::get_recipients($file);
        $this->assertEqualsCanonicalizing([$uploader->id, $teacher->id], array_keys($recipients));
    }

    /**
     * Notifications reach the recipients and are logged.
     */
    public function test_notify_owners(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $file = $this->create_file(context_course::instance($course->id)->id, 'video.mp4', 'x');

        $this->setAdminUser();
        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();

        $sent = manager::notify_owners($file, 'Please move it to the video platform.', get_admin());

        $this->assertSame(1, $sent);
        $received = $messages->get_messages();
        $this->assertCount(1, $received);
        $this->assertEquals($teacher->id, $received[0]->useridto);
        $this->assertStringContainsString('video.mp4', $received[0]->subject);
        $this->assertStringContainsString('Please move it to the video platform.', $received[0]->fullmessage);

        $notified = array_filter($events->get_events(), static fn($event) => $event instanceof owners_notified);
        $this->assertCount(1, $notified);
    }

    /**
     * Deleting removes the file and logs it.
     */
    public function test_delete_file(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $file = $this->create_file(context_system::instance()->id, 'backup.mbz', 'content', 0, 'tool_largefiles', 'test');
        $events = $this->redirectEvents();

        manager::delete_file($file);

        $this->assertFalse(get_file_storage()->get_file_by_id($file->get_id()));
        $deleted = array_values(array_filter($events->get_events(), static fn($event) => $event instanceof file_deleted));
        $this->assertCount(1, $deleted);
        $this->assertSame('backup.mbz', $deleted[0]->other['filename']);
    }

    /**
     * Totals count duplicates once on disk and spot new files.
     */
    public function test_get_summary(): void {
        global $DB;
        $this->resetAfterTest();

        $contextid = context_system::instance()->id;
        $big = str_repeat('a', 200000);
        $old = $this->create_file($contextid, 'old.bin', $big, 0, 'tool_largefiles', 'test');
        $this->create_file($contextid, 'copy.bin', $big, 0, 'tool_largefiles', 'other');
        $this->create_file($contextid, 'bigger.bin', str_repeat('b', 300000), 0, 'tool_largefiles', 'test');
        $this->create_file($contextid, 'small.bin', 'c', 0, 'tool_largefiles', 'test');
        $DB->set_field('files', 'timecreated', 1000, ['id' => $old->get_id()]);

        $summary = manager::get_summary(100000, 2000, 2);

        $this->assertSame(3, $summary->files);
        $this->assertSame(700000, $summary->total);
        $this->assertSame(500000, $summary->unique);
        $this->assertSame(2, $summary->newfiles);
        $this->assertSame(500000, $summary->newtotal);
        $this->assertCount(2, $summary->top);
        $this->assertSame('bigger.bin', $summary->top[0]->filename);
    }
}
