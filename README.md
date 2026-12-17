# Large files (tool_largefiles)

An admin tool to find the largest files of a Moodle site, such as uploaded videos and course backups, and act on them from the web interface.

## Features

- **Report**: every file above a size threshold (100 MB by default), sorted by size, with filters on name, size, type, component, file area, context level, uploader and creation date. You can download the report as CSV, Excel and other formats.
- **Download** any listed file, wherever it is stored.
- **Notify owners**: send a message to the uploader of the file and to the teachers of its course, with an optional custom text.
- **Delete** a file after confirmation, with a warning when the file is used by an activity or is a backup. Aliases pointing to the file are converted to copies by the file API.
- **Monthly report** sent on the first day of each month to site administrators and to users with the `tool/largefiles:receivereport` capability. It covers total size, size on disk with duplicates counted once, files added in the last month, a breakdown by component and the largest files.
- Downloads, deletions and notifications are recorded in the logs.

## Requirements

Moodle 5.3.

## Installation

Copy this folder to `admin/tool/largefiles` (inside `public/` for Moodle 5.1 and later), then visit *Site administration > Notifications*.

## Usage

- Report: *Site administration > Reports > Large files*
- Settings: *Site administration > Plugins > Admin tools > Large files settings*
- Schedule of the monthly report: *Site administration > Server > Tasks > Scheduled tasks*

## Capabilities

All capabilities are at system level and given to no role by default. Site administrators have them all.

| Capability | Allows |
| --- | --- |
| `tool/largefiles:view` | Viewing the report |
| `tool/largefiles:download` | Downloading files |
| `tool/largefiles:notify` | Notifying owners |
| `tool/largefiles:delete` | Deleting files |
| `tool/largefiles:receivereport` | Receiving the monthly report |

## License

2026 Ulysseus European University

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with this program. If not, see <https://www.gnu.org/licenses/>.
