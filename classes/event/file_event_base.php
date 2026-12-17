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

use context;
use context_system;
use moodle_url;
use stored_file;

/**
 * Base class of the events about an action on a large file.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class file_event_base extends \core\event\base {
    /**
     * Initialise the event data.
     */
    protected function init() {
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'files';
    }

    /**
     * Create an event for a file. Orphaned files are logged in the system context.
     *
     * @param stored_file $file
     * @param array $other Extra data to store with the file details
     * @return static
     */
    public static function create_from_file(stored_file $file, array $other = []) {
        $context = context::instance_by_id($file->get_contextid(), IGNORE_MISSING) ?: context_system::instance();
        return static::create([
            'objectid' => $file->get_id(),
            'context' => $context,
            'relateduserid' => $file->get_userid() ?: null,
            'other' => $other + [
                'filename' => $file->get_filename(),
                'filesize' => $file->get_filesize(),
                'component' => $file->get_component(),
                'filearea' => $file->get_filearea(),
                'contenthash' => $file->get_contenthash(),
            ],
        ]);
    }

    /**
     * Link to the report.
     *
     * @return moodle_url
     */
    public function get_url() {
        return new moodle_url('/admin/tool/largefiles/index.php');
    }

    /**
     * Check the event data.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['filename', 'filesize', 'component', 'filearea', 'contenthash'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Files are not restored with the logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'files', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * No value of other needs mapping.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * Short description of the file, for the event descriptions.
     *
     * @return string
     */
    protected function describe_file(): string {
        return "the file '{$this->other['filename']}' with id '{$this->objectid}' ({$this->other['filesize']} bytes, " .
            "component '{$this->other['component']}', file area '{$this->other['filearea']}')";
    }
}
