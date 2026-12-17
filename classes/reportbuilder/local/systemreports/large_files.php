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

declare(strict_types=1);

namespace tool_largefiles\reportbuilder\local\systemreports;

use core\reportbuilder\local\entities\context;
use core_files\reportbuilder\local\entities\file;
use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\report\action;
use core_reportbuilder\system_report;
use lang_string;
use moodle_url;
use pix_icon;
use tool_largefiles\local\manager;

/**
 * List of the files above the size threshold, with actions on each of them.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class large_files extends system_report {
    /**
     * Set up the report: main table, entities, columns, filters and actions.
     */
    protected function initialise(): void {
        $fileentity = new file();
        $filesalias = $fileentity->get_table_alias('files');
        $this->set_main_table('files', $filesalias);
        $this->add_entity($fileentity);

        $contextentity = new context();
        $contextalias = $contextentity->get_table_alias('context');
        $this->add_entity($contextentity
            ->add_join("LEFT JOIN {context} {$contextalias} ON {$contextalias}.id = {$filesalias}.contextid"));

        $userentity = new user();
        $useralias = $userentity->get_table_alias('user');
        $this->add_entity($userentity
            ->add_join("LEFT JOIN {user} {$useralias} ON {$useralias}.id = {$filesalias}.userid"));

        $this->add_base_fields("{$filesalias}.id");

        $param = database::generate_param_name();
        $this->add_base_condition_sql(
            "{$filesalias}.filename <> '.' AND {$filesalias}.filesize >= :{$param}",
            [$param => manager::get_threshold()]
        );

        $this->add_columns_from_entities([
            'file:name',
            'file:size',
            'file:type',
            'context:link',
            'file:component',
            'file:area',
            'user:fullnamewithlink',
            'file:timecreated',
        ]);
        $this->set_initial_sort_column('file:size', SORT_DESC);

        $this->add_filters_from_entities([
            'file:name',
            'file:size',
            'file:type',
            'file:component',
            'file:area',
            'file:draft',
            'context:level',
            'user:fullname',
            'file:timecreated',
        ]);

        $this->add_actions();
        $this->set_downloadable(true, get_string('pluginname', 'tool_largefiles'));
    }

    /**
     * Only users with the view capability may see the report.
     *
     * @return bool
     */
    protected function can_view(): bool {
        return has_capability('tool/largefiles:view', $this->get_context());
    }

    /**
     * Download, notify and delete actions, shown according to the user's capabilities.
     */
    protected function add_actions(): void {
        $context = $this->get_context();
        $candownload = has_capability('tool/largefiles:download', $context);
        $cannotify = has_capability('tool/largefiles:notify', $context);
        $candelete = has_capability('tool/largefiles:delete', $context);

        $this->add_action((new action(
            new moodle_url('/admin/tool/largefiles/download.php', ['id' => ':id', 'sesskey' => sesskey()]),
            new pix_icon('t/download', ''),
            [],
            false,
            new lang_string('download', 'tool_largefiles')
        ))->add_callback(static fn(): bool => $candownload));

        $this->add_action((new action(
            new moodle_url('/admin/tool/largefiles/notify.php', ['id' => ':id']),
            new pix_icon('t/email', ''),
            [],
            false,
            new lang_string('notify', 'tool_largefiles')
        ))->add_callback(static fn(): bool => $cannotify));

        $this->add_action((new action(
            new moodle_url('/admin/tool/largefiles/delete.php', ['id' => ':id']),
            new pix_icon('t/delete', ''),
            ['class' => 'text-danger'],
            false,
            new lang_string('delete')
        ))->add_callback(static fn(): bool => $candelete));
    }
}
