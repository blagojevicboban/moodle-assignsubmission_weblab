<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings for assignsubmission_weblab.
 *
 * @package    assignsubmission_weblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['default'] = 'Enabled by default';
$string['default_help'] = 'If set, this submission method will be enabled by default for all new assignments.';
$string['enabled'] = 'WebLab web project';
$string['enabled_help'] = 'If enabled, students can write HTML, CSS and JavaScript with live preview directly as their assignment submission.';
$string['error_badjson'] = 'Custom configuration must be valid JSON with "schema": "weblab-v1".';
$string['error_toolarge'] = 'The submitted project is too large (maximum {$a} KB).';
$string['libs'] = 'Allowed library packs';
$string['libs_help'] = 'Select optional offline library packs available to students in this assignment.';
$string['pluginname'] = 'WebLab web project';
$string['preset'] = 'Starter preset';
$string['preset_help'] = 'Optional built-in WebLab exercise to use as starting files.';
$string['preset_none'] = 'None (blank starter files)';
$string['privacy:metadata:assignmentid'] = 'Assignment ID.';
$string['privacy:metadata:payloadpurpose'] = 'The WebLab web project data submitted by the student.';
$string['privacy:metadata:submissionpurpose'] = 'The submission ID that links to submissions for the user.';
$string['privacy:metadata:summarycountpurpose'] = 'Number of items in the submitted work.';
$string['privacy:metadata:tablepurpose'] = 'Stores the WebLab web project work submitted for each assignment attempt.';
$string['starterconfig'] = 'Custom weblab-v1 JSON';
$string['starterconfig_help'] = 'Optional custom weblab-v1 JSON configuration with starter files or multi-file site layout.';
$string['submissionlabel'] = 'WebLab web project';
$string['summarycount'] = '{$a} files';
$string['viewport'] = 'Default viewport';
$string['viewport_desktop'] = 'Desktop';
$string['viewport_help'] = 'Default preview viewport width for the sandboxed web page.';
$string['viewport_mobile'] = 'Mobile (375 px)';
$string['viewport_tablet'] = 'Tablet (768 px)';
