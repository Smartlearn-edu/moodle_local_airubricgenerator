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
 * Form definition for rubric generation options.
 *
 * @package   local_rubricgenerator
 * @copyright 2025 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
    public function definition()
    {
        $mform = $this->_form;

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

        // Rubric Tone options.
        $toneoptions = [
            'academic'     => get_string('tone_academic', 'local_rubricgenerator'),
            'professional' => get_string('tone_professional', 'local_rubricgenerator'),
            'encouraging'  => get_string('tone_encouraging', 'local_rubricgenerator'),
            'strict'       => get_string('tone_strict', 'local_rubricgenerator'),
        ];

        $mform->addElement(
            'select',
            'rubrictone',
            get_string('rubrictone', 'local_rubricgenerator'),
            $toneoptions
        );
        $mform->setDefault('rubrictone', 'academic');
        $mform->addHelpButton('rubrictone', 'rubrictone', 'local_rubricgenerator');

        // Educational Framework options.
        $frameworkoptions = [
            'none'    => get_string('framework_none', 'local_rubricgenerator'),
            'blooms'  => get_string('framework_blooms', 'local_rubricgenerator'),
            'solo'    => get_string('framework_solo', 'local_rubricgenerator'),
            'aacu'    => get_string('framework_aacu', 'local_rubricgenerator'),
            'ib'      => get_string('framework_ib', 'local_rubricgenerator'),
            'webb'    => get_string('framework_webb', 'local_rubricgenerator'),
            'marzano' => get_string('framework_marzano', 'local_rubricgenerator'),
        ];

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
