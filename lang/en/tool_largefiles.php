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
 * English language strings for tool_largefiles.
 *
 * @package    tool_largefiles
 * @copyright  2026 Ulysseus European University
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['component'] = 'Component';
$string['contextmissing'] = 'Missing context (id {$a})';
$string['custommessage'] = 'Message';
$string['custommessage_help'] = 'Optional text added to the notification, for example asking to move the video to a streaming platform.';
$string['deleteconfirm'] = 'Are you sure you want to permanently delete the file "{$a}"? This cannot be undone.';
$string['deletewarning'] = 'This file belongs to the "{$a}" component. Deleting it may break the activity, resource or record that uses it.';
$string['deletewarningbackup'] = 'This file is a backup. Make sure you do not need it to restore a course before deleting it.';
$string['download'] = 'Download';
$string['errornotafile'] = 'The requested record is a directory, not a file.';
$string['eventfiledeleted'] = 'Large file deleted';
$string['eventfiledownloaded'] = 'Large file downloaded';
$string['eventownersnotified'] = 'Large file owners notified';
$string['filedeleted'] = 'The file "{$a}" has been deleted.';
$string['largefiles:delete'] = 'Delete large files';
$string['largefiles:download'] = 'Download large files';
$string['largefiles:notify'] = 'Notify owners of large files';
$string['largefiles:receivereport'] = 'Receive the monthly large files report';
$string['largefiles:view'] = 'View the large files report';
$string['location'] = 'Location';
$string['messageprovider:filenotification'] = 'Notification about one of your large files';
$string['messageprovider:monthlyreport'] = 'Monthly large files report';
$string['monthlyreportbycomponent'] = 'By component';
$string['monthlyreportsubject'] = '{$a}: monthly large files report';
$string['monthlyreportsummary'] = '{$a->files} files of {$a->threshold} or more use {$a->total} ({$a->unique} on disk once duplicates are counted once). {$a->newfiles} of them ({$a->newtotal}) were added in the last month.';
$string['monthlyreporttop'] = 'Largest files';
$string['nofiles'] = 'No file is above the threshold.';
$string['norecipients'] = 'Nobody can be notified about this file: it has no active uploader and no course teacher.';
$string['notify'] = 'Notify owners';
$string['notifybody'] = 'Hello,

{$a->sender} would like to draw your attention to a large file on {$a->sitename}:

File: {$a->filename}
Size: {$a->size}
Location: {$a->location}

{$a->message}

Please consider removing it if it is no longer needed, or hosting it on a more suitable platform.';
$string['notifyintro'] = 'The following people will receive a notification about this file:';
$string['notifysent'] = 'Notification sent to {$a} people.';
$string['notifysubject'] = '{$a->sitename}: your file "{$a->filename}" ({$a->size}) is very large';
$string['pluginname'] = 'Large files';
$string['privacy:metadata'] = 'The Large files plugin does not store any personal data. It only reads the file records of the site, and its actions are recorded in the standard logs and messages.';
$string['reportintro'] = 'Files of {$a} or more. Change the threshold in the plugin settings.';
$string['reportlimit'] = 'Files in the monthly report';
$string['reportlimit_desc'] = 'Number of largest files listed in the monthly report.';
$string['reporttoadmins'] = 'Send the monthly report to site administrators';
$string['reporttoadmins_desc'] = 'In addition to users who have the capability to receive the report.';
$string['sendnotification'] = 'Send notification';
$string['settings'] = 'Large files settings';
$string['size'] = 'Size';
$string['taskmonthlyreport'] = 'Send the monthly large files report';
$string['threshold'] = 'Size threshold';
$string['threshold_desc'] = 'Files of this size or more are listed in the report.';
$string['uploader'] = 'Uploaded by';
