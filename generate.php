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
 * AI Rubric Generator - Main generation page.
 *
 * @package   local_rubricgenerator
 * @copyright 2025 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once(__DIR__ . '/generate_form.php');

$areaid     = required_param('areaid', PARAM_INT);
$contextid  = required_param('contextid', PARAM_INT);
$returnurl  = required_param('returnurl', PARAM_LOCALURL);

$context = context::instance_by_id($contextid, MUST_EXIST);
list($context, $course, $cm) = get_context_info_array($contextid);

require_login($course, true, $cm);
require_capability('moodle/grade:managegradingforms', $context);

$PAGE->set_cm($cm);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/rubricgenerator/generate.php', [
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
]));
$PAGE->set_title(get_string('generaterubric', 'local_rubricgenerator'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('generaterubric', 'local_rubricgenerator'));

// Check if a rubric already exists.
$exists = $DB->record_exists('grading_definitions', [
    'areaid' => $areaid,
    'method' => 'rubric',
]);

if ($exists) {
    echo $OUTPUT->notification(get_string('errorrubricexists', 'local_rubricgenerator'), 'notifyproblem');
    echo $OUTPUT->footer();
    exit;
}

// Display debug info in developer mode.
if (debugging('', DEBUG_DEVELOPER)) {
    $debughtml = html_writer::div(
        "🧪 <strong>areaid</strong> = {$areaid},\n" .
            "<strong>contextid</strong> = {$contextid},\n" .
            "<strong>cmid</strong> = {$cm->id},\n" .
            "<strong>modname</strong> = {$cm->modname}",
        'debug',
        ['style' => 'margin:10px 0;padding:10px;border-left:4px solid #0073aa;']
    );
    echo $debughtml;
}

// Fetch assignment context data for AI.
$assignmentcontext = local_rubricgenerator_get_assignment_context($cm, $context);

// Display assignment context info.
echo html_writer::start_div('assignment-context', ['style' => 'margin:20px 0;padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #dee2e6;']);
echo html_writer::tag('h4', get_string('assignmentcontext', 'local_rubricgenerator'), ['style' => 'margin-top:0;']);

// Max Grade.
echo html_writer::tag('p', '<strong>' . get_string('maxgrade', 'local_rubricgenerator') . ':</strong> ' .
    $assignmentcontext['maxgrade']);

// Description.
echo html_writer::tag('p', '<strong>' . get_string('description') . ':</strong>');
if (!empty($assignmentcontext['description'])) {
    echo html_writer::div(
        $assignmentcontext['description'],
        'description-content',
        ['style' => 'margin-left:15px;padding:10px;background:#fff;border-left:3px solid #0073aa;max-height:150px;overflow-y:auto;']
    );
} else {
    echo html_writer::div('<em>' . get_string('nodescription', 'local_rubricgenerator') . '</em>', '', ['style' => 'margin-left:15px;color:#6c757d;']);
}

// Activity Instructions.
echo html_writer::tag('p', '<strong>' . get_string('activityinstructions', 'local_rubricgenerator') . ':</strong>', ['style' => 'margin-top:15px;']);
if (!empty($assignmentcontext['activity'])) {
    echo html_writer::div(
        $assignmentcontext['activity'],
        'activity-content',
        ['style' => 'margin-left:15px;padding:10px;background:#fff;border-left:3px solid #28a745;max-height:150px;overflow-y:auto;']
    );
} else {
    echo html_writer::div('<em>' . get_string('noinstructions', 'local_rubricgenerator') . '</em>', '', ['style' => 'margin-left:15px;color:#6c757d;']);
}

// Submission Types.
echo html_writer::tag('p', '<strong>' . get_string('submissiontypes', 'local_rubricgenerator') . ':</strong>', ['style' => 'margin-top:15px;']);
if (!empty($assignmentcontext['submissiontypes'])) {
    echo html_writer::alist($assignmentcontext['submissiontypes'], ['style' => 'margin-left:15px;']);
} else {
    echo html_writer::div('<em>' . get_string('nosubmissiontypes', 'local_rubricgenerator') . '</em>', '', ['style' => 'margin-left:15px;color:#6c757d;']);
}

// Additional Files.
echo html_writer::tag('p', '<strong>' . get_string('additionalfiles', 'local_rubricgenerator') . ':</strong>', ['style' => 'margin-top:15px;']);
if (!empty($assignmentcontext['files'])) {
    echo html_writer::alist($assignmentcontext['files'], ['style' => 'margin-left:15px;']);
} else {
    echo html_writer::div('<em>' . get_string('nofiles', 'local_rubricgenerator') . '</em>', '', ['style' => 'margin-left:15px;color:#6c757d;']);
}

echo html_writer::end_div();

/**
 * Get assignment context data for AI generation.
 *
 * @param stdClass $cm Course module object.
 * @param context $context The context object.
 * @return array Assignment context data.
 */
function local_rubricgenerator_get_assignment_context($cm, $context)
{
    global $DB;

    $data = [
        'description' => '',
        'activity' => '',
        'maxgrade' => 0,
        'files' => [],
        'submissiontypes' => [],
    ];

    // Only for assign module.
    if ($cm->modname !== 'assign') {
        return $data;
    }

    // Get assignment record.
    $assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);

    // Description (intro field).
    if (!empty($assign->intro)) {
        $data['description'] = format_text($assign->intro, $assign->introformat, ['context' => $context]);
    }

    // Activity instructions.
    if (!empty($assign->activity)) {
        $data['activity'] = format_text($assign->activity, $assign->activityformat ?? FORMAT_HTML, ['context' => $context]);
    }

    // Max grade from grade_items table.
    $gradeitem = $DB->get_record('grade_items', [
        'iteminstance' => $cm->instance,
        'itemmodule' => $cm->modname,
        'itemnumber' => 0,
    ], 'grademax', IGNORE_MULTIPLE);

    if ($gradeitem) {
        $data['maxgrade'] = (float) $gradeitem->grademax;
    } else {
        // Fallback to assign.grade if grade_items not found.
        $data['maxgrade'] = (float) $assign->grade;
    }

    // Submission types from assign_plugin_config.
    $submissionplugins = $DB->get_records('assign_plugin_config', [
        'assignment' => $assign->id,
        'subtype' => 'assignsubmission',
        'name' => 'enabled',
        'value' => '1',
    ]);

    foreach ($submissionplugins as $plugin) {
        $pluginname = $plugin->plugin;
        // Get human-readable name.
        $stringname = 'pluginname';
        $component = 'assignsubmission_' . $pluginname;
        if (get_string_manager()->string_exists($stringname, $component)) {
            $data['submissiontypes'][] = get_string($stringname, $component);
        } else {
            $data['submissiontypes'][] = ucfirst($pluginname);
        }
    }

    // Get introductory files attached to the assignment.
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'mod_assign', 'introattachment', 0, 'filename', false);

    foreach ($files as $file) {
        $data['files'][] = $file->get_filename();
    }

    return $data;
}

// Create and display form.
$mform = new generate_form(null, [
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
]);

// Set default hidden values.
$mform->set_data([
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
]);

if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $mform->get_data()) {
    // Process form submission - generate rubric using AI.

    // Build the prompt for AI.
    $prompt = local_rubricgenerator_build_prompt($assignmentcontext, $data);

    // Call the AI manager.
    $rubric = local_rubricgenerator_generate_with_ai($contextid, $prompt);

    if ($rubric === null) {
        // AI generation failed, show error.
        echo $OUTPUT->notification(get_string('errorgeneration', 'local_rubricgenerator'), 'notifyproblem');
        $mform->display();
    } else {
        // Create the grading definition.
        $definition = new stdClass();
        $definition->areaid = $areaid;
        $definition->method = 'rubric';
        $definition->name = get_string(
            'generatedrubricname',
            'local_rubricgenerator',
            date('d/m/Y H:i:s')
        );
        $definition->status = 0; // Draft.
        $definition->timecreated = time();
        $definition->timemodified = time();
        $definition->usercreated = $USER->id;
        $definition->usermodified = $USER->id;
        $definition->options = json_encode([
            'sortlevelsasc' => '0',
            'lockzeropoints' => '1',
            'alwaysshowdefinition' => '1',
            'showdescriptionteacher' => null,
            'showdescriptionstudent' => '1',
            'showscoreteacher' => '1',
            'showscorestudent' => '1',
            'enableremarks' => '1',
            'showremarksstudent' => '1',
        ]);
        $definitionid = $DB->insert_record('grading_definitions', $definition);

        // Create criteria and levels from AI response.
        $criteriaorder = 0;
        foreach ($rubric as $criteriontext => $levels) {
            $criterion = new stdClass();
            $criterion->definitionid = $definitionid;
            $criterion->description = $criteriontext;
            $criterion->descriptionformat = FORMAT_HTML;
            $criterion->sortorder = $criteriaorder++;
            $criterionid = $DB->insert_record('gradingform_rubric_criteria', $criterion);

            $levelsorder = 0;
            foreach ($levels as $level) {
                $levelobj = new stdClass();
                $levelobj->criterionid = $criterionid;
                $levelobj->definition = $level['definition'];
                $levelobj->definitionformat = FORMAT_HTML;
                $levelobj->score = $level['score'];
                $levelobj->sortorder = $levelsorder++;
                $DB->insert_record('gradingform_rubric_levels', $levelobj);
            }
        }

        // Success message and redirect.
        echo $OUTPUT->notification(
            get_string('generatesuccess', 'local_rubricgenerator'),
            'notifysuccess'
        );

        $manageurl = new moodle_url('/grade/grading/manage.php', ['areaid' => $areaid]);
        echo html_writer::script(
            "setTimeout(function(){ window.location.href = '" . $manageurl->out(false) . "'; }, 3000);"
        );
    }
} else {
    // Display form.
    $mform->display();
}

echo $OUTPUT->footer();
