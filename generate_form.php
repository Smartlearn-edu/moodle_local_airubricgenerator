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
 * Form definition for rubric generation options.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for configuring AI rubric generation options.
 */
class generate_form extends moodleform
{
    /**
     * Define form elements.
     */
    public function definition() {
        $mform = $this->_form;

        // Top Quick Generate Action Banner.
        $mform->addElement('html', '
<div class="quick-generate-banner p-3 mb-4 rounded border d-flex justify-content-between align-items-center flex-wrap gap-3" style="background: linear-gradient(135deg, rgba(0, 115, 170, 0.08) 0%, rgba(0, 115, 170, 0.02) 100%); border-color: #0073aa !important; border-width: 2px !important;">
    <div>
        <h5 class="mb-1 font-weight-bold text-primary">✨ ' . get_string('ready_to_generate', 'local_rubricgenerator') . '</h5>
        <p class="text-muted small mb-0">' . get_string('ready_to_generate_desc', 'local_rubricgenerator') . '</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="submit" name="submitbutton" class="btn btn-primary btn-lg font-weight-bold shadow-sm" id="btn_generate_top">
            ✨ ' . get_string('generate', 'local_rubricgenerator') . '
        </button>
    </div>
</div>
');

        // Grading Method (Rubric vs Marking Guide).
        $methodoptions = [
            'rubric' => get_string('method_rubric', 'local_rubricgenerator'),
            'guide' => get_string('method_guide', 'local_rubricgenerator'),
        ];
        $mform->addElement(
            'select',
            'method',
            get_string('gradingmethod', 'local_rubricgenerator'),
            $methodoptions
        );
        $defaultmethod = $this->_customdata['defaultmethod'] ?? 'rubric';
        $mform->setDefault('method', $defaultmethod);
        $mform->addHelpButton('method', 'gradingmethod', 'local_rubricgenerator');

        // Number of criteria options.
        $criteriaoptions = [
            0 => get_string('letaidecide', 'local_rubricgenerator'),
            2 => '2',
            3 => '3',
            4 => '4',
            5 => '5',
            6 => '6',
            7 => '7',
            8 => '8',
            9 => '9',
            10 => '10',
        ];

        $mform->addElement(
            'select',
            'numcriteria',
            get_string('numcriteria', 'local_rubricgenerator'),
            $criteriaoptions
        );
        $mform->setDefault('numcriteria', 0);
        $mform->addHelpButton('numcriteria', 'numcriteria', 'local_rubricgenerator');

        // Number of levels options.
        $leveloptions = [
            0 => get_string('letaidecide', 'local_rubricgenerator'),
            2 => '2',
            3 => '3',
            4 => '4',
            5 => '5',
            6 => '6',
        ];

        $mform->addElement(
            'select',
            'numlevels',
            get_string('numlevels', 'local_rubricgenerator'),
            $leveloptions
        );
        $mform->setDefault('numlevels', 0);
        $mform->addHelpButton('numlevels', 'numlevels', 'local_rubricgenerator');
        $mform->hideIf('numlevels', 'method', 'eq', 'guide');

        // Additional context text area.
        $mform->addElement(
            'textarea',
            'additionalcontext',
            get_string('additionalcontext', 'local_rubricgenerator'),
            ['rows' => 5, 'cols' => 60]
        );
        $mform->setType('additionalcontext', PARAM_TEXT);
        $mform->addHelpButton('additionalcontext', 'additionalcontext', 'local_rubricgenerator');

        // Use activity description checkbox.
        $mform->addElement(
            'advcheckbox',
            'useactivitydesc',
            get_string('useactivitydesc', 'local_rubricgenerator'),
            '',
            [],
            [0, 1]
        );
        $mform->setDefault('useactivitydesc', 1);
        $mform->addHelpButton('useactivitydesc', 'useactivitydesc', 'local_rubricgenerator');

        // Rubric Tone options (loaded from admin settings).
        $toneoptions = local_rubricgenerator_get_tone_options();

        $mform->addElement(
            'select',
            'rubrictone',
            get_string('rubrictone', 'local_rubricgenerator'),
            $toneoptions
        );
        // Default to first option (should be 'none' or 'academic').
        $tonekeys = array_keys($toneoptions);
        $mform->setDefault('rubrictone', $tonekeys[0] ?? 'none');
        $mform->addHelpButton('rubrictone', 'rubrictone', 'local_rubricgenerator');

        // Educational Framework options (loaded from admin settings).
        $frameworkoptions = local_rubricgenerator_get_framework_options();

        $mform->addElement(
            'select',
            'framework',
            get_string('framework', 'local_rubricgenerator'),
            $frameworkoptions
        );
        $mform->setDefault('framework', 'none');
        $mform->addHelpButton('framework', 'framework', 'local_rubricgenerator');

        // Hidden fields.
        $mform->addElement('hidden', 'areaid');
        $mform->setType('areaid', PARAM_INT);

        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);

        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);

        // Submit buttons.
        $this->add_action_buttons(true, get_string('generate', 'local_rubricgenerator'));
    }
}
