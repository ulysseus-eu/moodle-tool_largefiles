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
 * Download a large file, wherever it is stored.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use tool_largefiles\local\manager;

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

$id = required_param('id', PARAM_INT);

require_login(null, false);
require_sesskey();
require_capability('tool/largefiles:download', context_system::instance());

$file = manager::get_file($id);
manager::log_download($file);

// Large files take time to send: do not keep the session locked meanwhile.
\core\session\manager::write_close();
send_stored_file($file, 0, 0, true);
