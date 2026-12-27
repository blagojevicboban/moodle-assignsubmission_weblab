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
 * WebLab submission plugin for Moodle Assignments.
 *
 * @package    assignsubmission_weblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Library class for the WebLab submission plugin.
 *
 * @package    assignsubmission_weblab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_weblab extends assign_submission_plugin {
    /** @var string Name of the form field holding the serialized submission payload. */
    const FIELD = 'assignsubmission_weblab_data';

    /** @var int Maximum serialized submission size in bytes (1 MB, matching filter_weblab). */
    const MAX_BYTES = 1048576;

    /**
     * Get the name of the submission plugin.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_weblab');
    }

    /**
     * Fetch the submission record from assignsubmission_weblab.
     *
     * @param int $submissionid
     * @return stdClass|false
     */
    private function get_record(int $submissionid) {
        global $DB;
        return $DB->get_record('assignsubmission_weblab', ['submission' => $submissionid]);
    }

    /**
     * Validate and count items in the submitted payload.
     *
     * @param string $raw
     * @return array [string $cleanpayload, int $count]
     */
    protected function parse_payload(string $raw): array {
        $trimmed = trim($raw);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_BYTES) {
            return ['', 0];
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded) || empty($decoded)) {
            return ['', 0];
        }
        $count = 0;
        foreach ($decoded as $content) {
            if (is_string($content) && trim($content) !== '') {
                $count++;
            }
        }
        return $count > 0 ? [$trimmed, $count] : ['', 0];
    }

    /**
     * Validate an optional custom weblab-v1 starter JSON configuration.
     *
     * @param mixed $value
     * @return bool
     */
    public static function is_valid_starterconfig($value): bool {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return true;
        }
        $decoded = json_decode($trimmed, true);
        return is_array($decoded) && (($decoded['schema'] ?? '') === 'weblab-v1');
    }

    /**
     * Settings for this submission plugin in the assignment form.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function get_settings(MoodleQuickForm $mform) {
        global $PAGE;
        $mform->addElement(
            'text',
            'assignsubmission_weblab_preset',
            get_string('preset', 'assignsubmission_weblab'),
            ['size' => 30]
        );
        $mform->setType('assignsubmission_weblab_preset', PARAM_ALPHANUMEXT);
        $mform->addHelpButton('assignsubmission_weblab_preset', 'preset', 'assignsubmission_weblab');
        $mform->setDefault('assignsubmission_weblab_preset', (string) $this->get_config('preset'));
        $mform->hideIf('assignsubmission_weblab_preset', 'assignsubmission_weblab_enabled', 'notchecked');
        $PAGE->requires->js_call_amd(
            'assignsubmission_weblab/editor',
            'initPresetPicker',
            ['id_assignsubmission_weblab_preset']
        );

        $viewports = [
            'desktop' => get_string('viewport_desktop', 'assignsubmission_weblab'),
            'tablet' => get_string('viewport_tablet', 'assignsubmission_weblab'),
            'mobile' => get_string('viewport_mobile', 'assignsubmission_weblab'),
        ];
        $mform->addElement(
            'select',
            'assignsubmission_weblab_viewport',
            get_string('viewport', 'assignsubmission_weblab'),
            $viewports
        );
        $mform->addHelpButton('assignsubmission_weblab_viewport', 'viewport', 'assignsubmission_weblab');
        $mform->setDefault('assignsubmission_weblab_viewport', (string) ($this->get_config('viewport') ?: 'desktop'));
        $mform->hideIf('assignsubmission_weblab_viewport', 'assignsubmission_weblab_enabled', 'notchecked');

        $savedlibs = array_values(array_filter(array_map('trim', explode(',', (string) $this->get_config('libs')))));
        $allowed = \filter_weblab\text_filter::allowed_libs();
        $libboxes = [];
        foreach (\filter_weblab\text_filter::LIBS as $id => $label) {
            if (!empty($allowed) && !in_array($id, $allowed, true)) {
                continue;
            }
            $name = 'assignsubmission_weblab_lib_' . $id;
            $libboxes[] = $mform->createElement('advcheckbox', $name, '', $label);
            $mform->setDefault($name, in_array($id, $savedlibs, true) ? 1 : 0);
        }
        if (!empty($libboxes)) {
            $mform->addGroup(
                $libboxes,
                'assignsubmission_weblab_libsgroup',
                get_string('libs', 'assignsubmission_weblab'),
                ' ',
                false
            );
            $mform->addHelpButton('assignsubmission_weblab_libsgroup', 'libs', 'assignsubmission_weblab');
            $mform->hideIf('assignsubmission_weblab_libsgroup', 'assignsubmission_weblab_enabled', 'notchecked');
        }

        $mform->addElement(
            'textarea',
            'assignsubmission_weblab_starterconfig',
            get_string('starterconfig', 'assignsubmission_weblab'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('assignsubmission_weblab_starterconfig', PARAM_RAW);
        $mform->addHelpButton('assignsubmission_weblab_starterconfig', 'starterconfig', 'assignsubmission_weblab');
        $mform->setDefault('assignsubmission_weblab_starterconfig', (string) $this->get_config('starterconfig'));
        $mform->addRule(
            'assignsubmission_weblab_starterconfig',
            get_string('error_badjson', 'assignsubmission_weblab'),
            'callback',
            [self::class, 'is_valid_starterconfig'],
            'server'
        );
        $mform->hideIf('assignsubmission_weblab_starterconfig', 'assignsubmission_weblab_enabled', 'notchecked');
    }

    /**
     * Save the settings for the WebLab submission plugin.
     *
     * @param stdClass $data
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $this->set_config('preset', trim((string) ($data->assignsubmission_weblab_preset ?? '')));
        $this->set_config('viewport', (string) ($data->assignsubmission_weblab_viewport ?? 'desktop'));
        $selectedlibs = [];
        foreach (array_keys(\filter_weblab\text_filter::LIBS) as $id) {
            $field = 'assignsubmission_weblab_lib_' . $id;
            if (!empty($data->{$field})) {
                $selectedlibs[] = $id;
            }
        }
        if (empty($selectedlibs) && isset($data->assignsubmission_weblab_libs)) {
            $libs = trim((string) $data->assignsubmission_weblab_libs);
        } else {
            $libs = implode(',', $selectedlibs);
        }
        $this->set_config('libs', $libs);
        $this->set_config('starterconfig', trim((string) ($data->assignsubmission_weblab_starterconfig ?? '')));
        return true;
    }

    /**
     * Add form elements for the student submission editor.
     *
     * @param mixed $submission
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        global $PAGE;
        $stored = '';
        if ($submission) {
            $rec = $this->get_record((int) $submission->id);
            if ($rec && !empty($rec->payload)) {
                $stored = (string) $rec->payload;
            }
        }
        $mform->addElement('hidden', self::FIELD, $stored);
        $mform->setType(self::FIELD, PARAM_RAW);
        $hostid = 'assignsubmission_weblab_editor_' . ($submission ? (int) $submission->id : 0);
        $mform->addElement(
            'static',
            'assignsubmission_weblab_host',
            get_string('submissionlabel', 'assignsubmission_weblab'),
            html_writer::div('', 'assignsubmission_weblab_container', ['id' => $hostid])
        );
        $libs = array_values(array_filter(array_map('trim', explode(',', (string) $this->get_config('libs')))));
        $args = [
            $hostid,
            self::FIELD,
            [
                'preset' => (string) $this->get_config('preset'),
                'viewport' => (string) ($this->get_config('viewport') ?: 'desktop'),
                'libs' => $libs,
                'starterConfig' => (string) $this->get_config('starterconfig'),
                'allowedLibs' => \filter_weblab\text_filter::allowed_libs(),
                'allowedHosts' => \filter_weblab\text_filter::allowed_hosts(),
            ],
        ];
        $PAGE->requires->js_call_amd('assignsubmission_weblab/editor', 'initEditor', $args);
        return true;
    }

    /**
     * Save the student's submission.
     *
     * @param stdClass $submission
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        global $DB;
        $raw = (string) ($data->{self::FIELD} ?? '');
        if (strlen(trim($raw)) > self::MAX_BYTES) {
            $this->set_error(get_string('error_toolarge', 'assignsubmission_weblab', (int) round(self::MAX_BYTES / 1024)));
            return false;
        }
        [$payload, $count] = $this->parse_payload($raw);
        $existing = $this->get_record((int) $submission->id);
        if ($existing) {
            $existing->payload = $payload;
            $existing->summarycount = $count;
            return $DB->update_record('assignsubmission_weblab', $existing);
        }
        $rec = (object) [
            'assignment' => (int) $this->assignment->get_instance()->id,
            'submission' => (int) $submission->id,
            'payload' => $payload,
            'summarycount' => $count,
        ];
        return $DB->insert_record('assignsubmission_weblab', $rec) > 0;
    }

    /**
     * Short summary in the grading table (links to the full interactive view).
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload) || (int) $rec->summarycount === 0) {
            return '';
        }
        $showviewlink = true;
        return get_string('summarycount', 'assignsubmission_weblab', (int) $rec->summarycount);
    }

    /**
     * Full interactive view for the teacher (in Grader) and the student.
     *
     * @param stdClass $submission
     * @return string
     */
    public function view(stdClass $submission) {
        global $PAGE;
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload)) {
            return '';
        }
        $hostid = 'assignsubmission_weblab_view_' . (int) $submission->id;
        $libs = array_values(array_filter(array_map('trim', explode(',', (string) $this->get_config('libs')))));
        $args = [
            $hostid,
            (string) $rec->payload,
            [
                'preset' => (string) $this->get_config('preset'),
                'viewport' => (string) ($this->get_config('viewport') ?: 'desktop'),
                'libs' => $libs,
                'starterConfig' => (string) $this->get_config('starterconfig'),
                'allowedLibs' => \filter_weblab\text_filter::allowed_libs(),
                'allowedHosts' => \filter_weblab\text_filter::allowed_hosts(),
            ],
        ];
        $PAGE->requires->js_call_amd('assignsubmission_weblab/editor', 'initViewer', $args);
        return html_writer::div('', 'assignsubmission_weblab_container', ['id' => $hostid]);
    }

    /**
     * Whether the submission is empty.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        $rec = $this->get_record((int) $submission->id);
        return !$rec || empty($rec->payload) || (int) $rec->summarycount === 0;
    }

    /**
     * Copy submission data to a new attempt.
     *
     * @param stdClass $sourcesubmission
     * @param stdClass $destsubmission
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        global $DB;
        $rec = $this->get_record((int) $sourcesubmission->id);
        if ($rec) {
            unset($rec->id);
            $rec->submission = (int) $destsubmission->id;
            $DB->insert_record('assignsubmission_weblab', $rec);
        }
        return true;
    }

    /**
     * Remove a single submission record.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function remove(stdClass $submission) {
        global $DB;
        $DB->delete_records('assignsubmission_weblab', ['submission' => (int) $submission->id]);
        return true;
    }

    /**
     * Delete all records when the assignment instance is deleted.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignsubmission_weblab', ['assignment' => (int) $this->assignment->get_instance()->id]);
        return true;
    }
}
