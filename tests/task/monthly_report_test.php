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

use context_system;

/**
 * Tests for the monthly report task.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tool_largefiles\task\monthly_report
 */
final class monthly_report_test extends \advanced_testcase {
    /**
     * The report goes to admins and to users with the capability.
     */
    public function test_report_sent_to_admins_and_capable_users(): void {
        $this->resetAfterTest();

        set_config('threshold', 1048576, 'tool_largefiles');
        get_file_storage()->create_file_from_string([
            'contextid' => context_system::instance()->id,
            'component' => 'tool_largefiles',
            'filearea' => 'test',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'lecture.mp4',
        ], str_repeat('a', 2097152));

        $manager = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('tool/largefiles:receivereport', CAP_ALLOW, $roleid, context_system::instance()->id);
        role_assign($roleid, $manager->id, context_system::instance()->id);

        $messages = $this->redirectMessages();
        $this->expectOutputRegex('/sent to 2 users/');
        (new monthly_report())->execute();

        $received = $messages->get_messages();
        $this->assertCount(2, $received);
        $this->assertEqualsCanonicalizing([get_admin()->id, $manager->id], array_column($received, 'useridto'));
        $this->assertStringContainsString('lecture.mp4', $received[0]->fullmessage);
        $this->assertStringContainsString('lecture.mp4', $received[0]->fullmessagehtml);
    }

    /**
     * Nothing is sent when admins are excluded and nobody has the capability.
     */
    public function test_admins_can_be_excluded(): void {
        $this->resetAfterTest();

        set_config('reporttoadmins', 0, 'tool_largefiles');
        $messages = $this->redirectMessages();
        $this->expectOutputRegex('/No recipient/');
        (new monthly_report())->execute();

        $this->assertCount(0, $messages->get_messages());
    }
}
