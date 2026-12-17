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

namespace tool_largefiles\event;

/**
 * The owners of a large file were notified.
 *
 * @property-read array $other {
 *      - string filename
 *      - int filesize
 *      - string component
 *      - string filearea
 *      - string contenthash
 *      - int recipients: number of people notified
 * }
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class owners_notified extends file_event_base {
    /**
     * Initialise the event data.
     */
    protected function init() {
        parent::init();
        $this->data['crud'] = 'c';
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventownersnotified', 'tool_largefiles');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        $recipients = (int) ($this->other['recipients'] ?? 0);
        return "The user with id '{$this->userid}' notified {$recipients} people about " . $this->describe_file() . '.';
    }
}
