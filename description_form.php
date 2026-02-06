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
 * Form definition for description generation options.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for configuring AI description generation options.
 */
class description_form extends moodleform
{
    /**
     * Define form elements.
     */
    public function definition()
    {
        $mform = $this->_form;
        $sections = $this->_customdata['sections'] ?? [];

        // ===== Generation Mode =====
        $mform->addElement('header', 'modeheader', get_string('descgen_modeheader', 'local_rubricgenerator'));
        $mform->setExpanded('modeheader', true);

        $modeoptions = [
            'fullcourse' => get_string('descgen_mode_fullcourse', 'local_rubricgenerator'),
            'selected' => get_string('descgen_mode_selected', 'local_rubricgenerator'),
        ];

        $mform->addElement(
            'select',
            'generationmode',
            get_string('descgen_mode', 'local_rubricgenerator'),
            $modeoptions
        );
        $mform->setDefault('generationmode', 'fullcourse');
        $mform->addHelpButton('generationmode', 'descgen_mode', 'local_rubricgenerator');

        // ===== Section Selection (shown only when 'selected' mode) =====
        $mform->addElement('header', 'sectionsheader', get_string('descgen_sectionsheader', 'local_rubricgenerator'));
        $mform->setExpanded('sectionsheader', true);

        if (!empty($sections)) {
            foreach ($sections as $sectionnum => $sectiondata) {
                $sectionname = $sectiondata['name'];
                $activitycount = count($sectiondata['activities']);
                $label = $sectionname . ' (' . get_string('descgen_activities_count', 'local_rubricgenerator', $activitycount) . ')';

                $mform->addElement(
                    'advcheckbox',
                    'section_' . $sectionnum,
                    '',
                    $label,
                    ['group' => 1],
                    [0, 1]
                );
                $mform->setDefault('section_' . $sectionnum, 0);
                $mform->hideIf('section_' . $sectionnum, 'generationmode', 'eq', 'fullcourse');
            }
        } else {
            $mform->addElement('static', 'nosections', '', get_string('descgen_nosections', 'local_rubricgenerator'));
        }

        // ===== Assignment Type Template =====
        $mform->addElement('header', 'templateheader', get_string('descgen_templateheader', 'local_rubricgenerator'));
        $mform->setExpanded('templateheader', true);

        $templateoptions = [
            'final_project' => get_string('descgen_template_finalproject', 'local_rubricgenerator'),
            'midterm' => get_string('descgen_template_midterm', 'local_rubricgenerator'),
            'chapter_assignment' => get_string('descgen_template_chapter', 'local_rubricgenerator'),
            'practical_exercise' => get_string('descgen_template_practical', 'local_rubricgenerator'),
            'research_paper' => get_string('descgen_template_research', 'local_rubricgenerator'),
            'presentation' => get_string('descgen_template_presentation', 'local_rubricgenerator'),
            'group_project' => get_string('descgen_template_group', 'local_rubricgenerator'),
            'case_study' => get_string('descgen_template_casestudy', 'local_rubricgenerator'),
            'custom' => get_string('descgen_template_custom', 'local_rubricgenerator'),
        ];

        $mform->addElement(
            'select',
            'assignmenttype',
            get_string('descgen_assignmenttype', 'local_rubricgenerator'),
            $templateoptions
        );
        $mform->setDefault('assignmenttype', 'final_project');
        $mform->addHelpButton('assignmenttype', 'descgen_assignmenttype', 'local_rubricgenerator');

        // ===== Additional Options =====
        $mform->addElement('header', 'optionsheader', get_string('descgen_optionsheader', 'local_rubricgenerator'));
        $mform->setExpanded('optionsheader', true);

        // Tone selection (reuse existing tones from rubric generator).
        $toneoptions = local_rubricgenerator_get_tone_options();
        $mform->addElement(
            'select',
            'descriptiontone',
            get_string('descgen_tone', 'local_rubricgenerator'),
            $toneoptions
        );
        $tonekeys = array_keys($toneoptions);
        $mform->setDefault('descriptiontone', $tonekeys[0] ?? 'none');
        $mform->addHelpButton('descriptiontone', 'descgen_tone', 'local_rubricgenerator');

        // Include learning objectives.
        $mform->addElement(
            'advcheckbox',
            'includelobjectives',
            get_string('descgen_includelobjectives', 'local_rubricgenerator'),
            '',
            [],
            [0, 1]
        );
        $mform->setDefault('includelobjectives', 1);
        $mform->addHelpButton('includelobjectives', 'descgen_includelobjectives', 'local_rubricgenerator');

        // Include submission requirements.
        $mform->addElement(
            'advcheckbox',
            'includesubmissionreqs',
            get_string('descgen_includesubmissionreqs', 'local_rubricgenerator'),
            '',
            [],
            [0, 1]
        );
        $mform->setDefault('includesubmissionreqs', 1);
        $mform->addHelpButton('includesubmissionreqs', 'descgen_includesubmissionreqs', 'local_rubricgenerator');

        // Additional teacher notes.
        $mform->addElement(
            'textarea',
            'teachernotes',
            get_string('descgen_teachernotes', 'local_rubricgenerator'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('teachernotes', PARAM_TEXT);
        $mform->addHelpButton('teachernotes', 'descgen_teachernotes', 'local_rubricgenerator');

        // Hidden fields.
        $mform->addElement('hidden', 'cmid');
        $mform->setType('cmid', PARAM_INT);

        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);

        // Submit buttons.
        $this->add_action_buttons(true, get_string('descgen_generate', 'local_rubricgenerator'));
    }

    /**
     * Validate form data.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Validation errors.
     */
    public function validation($data, $files)
    {
        $errors = parent::validation($data, $files);

        // If selected mode, ensure at least one section is selected.
        if ($data['generationmode'] === 'selected') {
            $hasselection = false;
            foreach ($data as $key => $value) {
                if (strpos($key, 'section_') === 0 && $value == 1) {
                    $hasselection = true;
                    break;
                }
            }
            if (!$hasselection) {
                $errors['generationmode'] = get_string('descgen_error_nosections', 'local_rubricgenerator');
            }
        }

        return $errors;
    }
}
