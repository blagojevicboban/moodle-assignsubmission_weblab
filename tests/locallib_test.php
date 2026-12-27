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

namespace assignsubmission_weblab;

use assign;
use assign_submission_weblab;
use context_module;
use core_privacy\local\metadata\collection;
use assignsubmission_weblab\privacy\provider;

/**
 * Unit tests for the WebLab assignment submission plugin.
 *
 * @package    assignsubmission_weblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assign_submission_weblab
 */
final class locallib_test extends \advanced_testcase {
    /**
     * Create an assignment with WebLab submission enabled and an enrolled student.
     *
     * @return array{assign: assign, plugin: assign_submission_weblab, student: \stdClass}
     */
    private function create_assign_with_weblab(): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'assignsubmission_weblab_enabled' => 1,
        ]);
        $cm = get_coursemodule_from_instance('assign', $instance->id);
        $context = context_module::instance($cm->id);
        $assign = new assign($context, $cm, $course);
        $plugin = $assign->get_submission_plugin_by_type('weblab');

        return ['assign' => $assign, 'plugin' => $plugin, 'student' => $student];
    }

    /**
     * Saving a valid payload stores it, reports non-empty and formats the summary.
     */
    public function test_save_and_view_summary(): void {
        ['assign' => $assign, 'plugin' => $plugin, 'student' => $student] = $this->create_assign_with_weblab();
        $submission = $assign->get_user_submission($student->id, true);

        $data = (object) [
            assign_submission_weblab::FIELD => json_encode([
                'html' => '<h1>Hello</h1>',
                'css' => 'h1 { color: teal; }',
                'js' => '',
            ]),
        ];
        $this->assertTrue($plugin->save($submission, $data));
        $this->assertFalse($plugin->is_empty($submission));

        $showviewlink = false;
        $summary = $plugin->view_summary($submission, $showviewlink);
        $this->assertTrue($showviewlink);
        $this->assertSame(get_string('summarycount', 'assignsubmission_weblab', 2), $summary);

        // Updating the submission replaces the stored payload and file count.
        $updated = (object) [
            assign_submission_weblab::FIELD => json_encode([
                'index.html' => '<p>Site</p>',
                'about.html' => '<p>About</p>',
                'style.css' => 'body { margin: 0; }',
            ]),
        ];
        $this->assertTrue($plugin->save($submission, $updated));
        $this->assertSame(
            get_string('summarycount', 'assignsubmission_weblab', 3),
            $plugin->view_summary($submission, $showviewlink)
        );
    }

    /**
     * Empty, whitespace-only or malformed payloads are treated as empty submissions.
     */
    public function test_empty_and_invalid_payload(): void {
        ['assign' => $assign, 'plugin' => $plugin, 'student' => $student] = $this->create_assign_with_weblab();
        $submission = $assign->get_user_submission($student->id, true);

        $this->assertTrue($plugin->is_empty($submission));

        $plugin->save($submission, (object) [assign_submission_weblab::FIELD => 'not-json']);
        $this->assertTrue($plugin->is_empty($submission));

        $plugin->save($submission, (object) [
            assign_submission_weblab::FIELD => json_encode(['html' => '   ', 'css' => "\n"]),
        ]);
        $this->assertTrue($plugin->is_empty($submission));
    }

    /**
     * Payloads exceeding MAX_BYTES are rejected with an error instead of saving an empty record.
     */
    public function test_oversize_payload_rejected(): void {
        ['assign' => $assign, 'plugin' => $plugin, 'student' => $student] = $this->create_assign_with_weblab();
        $submission = $assign->get_user_submission($student->id, true);

        $huge = json_encode(['html' => str_repeat('a', assign_submission_weblab::MAX_BYTES + 100)]);
        $result = $plugin->save($submission, (object) [assign_submission_weblab::FIELD => $huge]);

        $this->assertFalse($result);
        $maxkb = (int) round(assign_submission_weblab::MAX_BYTES / 1024);
        $expected = get_string('error_toolarge', 'assignsubmission_weblab', $maxkb);
        $this->assertSame($expected, $plugin->get_error());
    }

    /**
     * Copying, removing and deleting an assignment instance manage records cleanly.
     */
    public function test_copy_remove_and_delete_instance(): void {
        global $DB;
        ['assign' => $assign, 'plugin' => $plugin, 'student' => $student] = $this->create_assign_with_weblab();
        $first = $assign->get_user_submission($student->id, true, 0);
        $second = $assign->get_user_submission($student->id, true, 1);

        $plugin->save($first, (object) [
            assign_submission_weblab::FIELD => json_encode(['html' => '<main>OK</main>']),
        ]);

        $this->assertTrue($plugin->copy_submission($first, $second));
        $this->assertFalse($plugin->is_empty($second));

        $this->assertTrue($plugin->remove($first));
        $this->assertTrue($plugin->is_empty($first));
        $this->assertFalse($plugin->is_empty($second));

        $this->assertTrue($plugin->delete_instance());
        $this->assertSame(0, $DB->count_records('assignsubmission_weblab', [
            'assignment' => $assign->get_instance()->id,
        ]));
    }

    /**
     * Starter config validation accepts empty strings and valid weblab-v1 JSON, and rejects invalid JSON.
     */
    public function test_starterconfig_validation(): void {
        $this->assertTrue(assign_submission_weblab::is_valid_starterconfig(''));
        $this->assertTrue(assign_submission_weblab::is_valid_starterconfig('   '));
        $this->assertTrue(assign_submission_weblab::is_valid_starterconfig('{"schema":"weblab-v1","files":{}}'));
        $this->assertFalse(assign_submission_weblab::is_valid_starterconfig('{bad json'));
        $this->assertFalse(assign_submission_weblab::is_valid_starterconfig('{"schema":"other"}'));
    }

    /**
     * The privacy provider declares the assignsubmission_weblab table.
     *
     * @covers \assignsubmission_weblab\privacy\provider
     */
    public function test_privacy_metadata(): void {
        $collection = new collection('assignsubmission_weblab');
        $result = provider::get_metadata($collection);
        $items = $result->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame('assignsubmission_weblab', $items[0]->get_name());
    }
}
