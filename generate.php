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
 * AI Rubric Generator - Main generation page.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once($CFG->dirroot . '/grade/grading/form/rubric/lib.php');
require_once(__DIR__ . '/generate_form.php');

$areaid     = required_param('areaid', PARAM_INT);
$contextid  = required_param('contextid', PARAM_INT);
$returnurl  = required_param('returnurl', PARAM_LOCALURL);
$mode       = optional_param('mode', 'ai', PARAM_ALPHA);

$context = context::instance_by_id($contextid, MUST_EXIST);
[$context, $course, $cm] = get_context_info_array($contextid);

require_login($course, true, $cm);
require_capability('moodle/grade:managegradingforms', $context);

$PAGE->set_cm($cm);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/rubricgenerator/generate.php', [
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
    'mode' => $mode,
]));
$PAGE->set_title(get_string('generaterubric', 'local_rubricgenerator'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('generaterubric', 'local_rubricgenerator'));

// Check if a grading form (rubric or guide) already exists.
$existingformdata = local_rubricgenerator_extract_existing_gradingform($areaid);
$hasexisting = !empty($existingformdata['criteria']);
$existingmethod = $existingformdata['method'] ?? 'rubric';

// If a grading form exists and no specific mode was chosen, default to 'audit' mode.
if ($hasexisting && $mode === 'ai' && empty($_POST['action'])) {
    $mode = 'audit';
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

// Linked Competencies.
if (!empty($assignmentcontext['competencies'])) {
    echo html_writer::tag('p', '<strong>' . get_string('linkedcompetencies', 'local_rubricgenerator') . ':</strong>', ['style' => 'margin-top:15px;']);
    $complist = [];
    foreach ($assignmentcontext['competencies'] as $comp) {
        $complist[] = '<strong>' . s($comp['shortname']) . '</strong> (' . s($comp['idnumber']) . ')' .
            (!empty($comp['description']) ? ' — ' . s($comp['description']) : '');
    }
    echo html_writer::alist($complist, ['style' => 'margin-left:15px;']);
}

echo html_writer::end_div();

/**
 * Get assignment context data for AI generation.
 *
 * @param stdClass $cm Course module object.
 * @param context $context The context object.
 * @return array Assignment context data.
 */
function local_rubricgenerator_get_assignment_context($cm, $context) {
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
    // Note: value is a TEXT column, so we must use sql_compare_text().
    $sql = "SELECT * FROM {assign_plugin_config}
             WHERE assignment = :assignment
               AND subtype = :subtype
               AND name = :name
               AND " . $DB->sql_compare_text('value') . " = :value";
    $params = [
        'assignment' => $assign->id,
        'subtype' => 'assignsubmission',
        'name' => 'enabled',
        'value' => '1',
    ];
    $submissionplugins = $DB->get_records_sql($sql, $params);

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

    // Extract competencies linked to the course module when available.
    $data['competencies'] = [];
    if (class_exists('\\core_competency\\api')) {
        try {
            $cmcompetencies = \core_competency\api::list_course_module_competencies_in_course_module($cm);
            foreach ($cmcompetencies as $cmcomp) {
                $comp = $cmcomp->get('competency');
                if ($comp) {
                    $description = content_to_text(
                        (string)$comp->get('description'),
                        (int)$comp->get('descriptionformat'),
                        ['filter' => false]
                    );
                    $data['competencies'][] = [
                        'id' => (int)$comp->get('id'),
                        'idnumber' => clean_param($comp->get('idnumber'), PARAM_TEXT),
                        'shortname' => clean_param($comp->get('shortname'), PARAM_TEXT),
                        'description' => clean_param($description, PARAM_TEXT),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Competency framework not enabled or not used for this course module.
        }
    }

    return $data;
}

/**
 * Build the AI prompt from assignment context and form data.
 *
 * @param array $assignmentcontext Assignment context data.
 * @param stdClass $formdata Form submission data.
 * @return string The prompt to send to AI.
 */
function local_rubricgenerator_build_prompt($assignmentcontext, $formdata) {
    $maxgrade = $assignmentcontext['maxgrade'];
    $method = $formdata->method ?? 'rubric';

    // Determine criteria and levels count.
    $numcriteria = (int) ($formdata->numcriteria ?? 0);
    $numlevels = (int) ($formdata->numlevels ?? 0);

    $criteriainstruction = $numcriteria > 0
        ? "Create exactly {$numcriteria} criteria."
        : "Decide the appropriate number of criteria based on the assignment (typically 3-6).";

    $levelsinstruction = $numlevels > 0
        ? "Each criterion should have exactly {$numlevels} levels."
        : "Decide the appropriate number of levels for each criterion (typically 4-5).";

    // Build the prompt.
    if ($method === 'guide') {
        $prompt = "You are an educational assessment expert. Generate a Moodle Marking Guide for the following assignment.

A Marking Guide consists of criteria, where each criterion has:
1. Criterion Name / Shortname: clear, concise title.
2. Max Score: the maximum points possible for this criterion.
3. Description for Students: clear explanation of what students must demonstrate to earn marks.
4. Guidance for Markers: explicit, rigorous instructions for graders/examiners outlining scoring thresholds, common pitfalls, evidence of sound vs exceptional performance, ensuring inter-marker reliability.

IMPORTANT REQUIREMENTS:
1. The sum of the max scores across all criteria MUST equal exactly {$maxgrade} points.
2. {$criteriainstruction}
3. The guidance for markers must be rigorous, constructive, and actionable.

ASSIGNMENT DETAILS:
";
    } else {
        $prompt = "You are an educational assessment expert. Generate a grading rubric for the following assignment.

IMPORTANT REQUIREMENTS:
1. The total maximum points across all criteria must equal exactly {$maxgrade} points.
2. {$criteriainstruction}
3. {$levelsinstruction}
4. Each level within a criterion must have a unique score.
5. The highest level in each criterion should have the maximum score for that criterion.
6. The lowest level should always be 0 points.
7. Scores should be distributed evenly between levels.

ASSIGNMENT DETAILS:
";
    }

    // Add description if available.
    if (!empty($assignmentcontext['description'])) {
        $description = strip_tags($assignmentcontext['description']);
        $prompt .= "Description: {$description}\n\n";
    }

    // Add activity instructions if available.
    if (!empty($assignmentcontext['activity'])) {
        $activity = strip_tags($assignmentcontext['activity']);
        $prompt .= "Activity Instructions: {$activity}\n\n";
    }

    // Add submission types.
    if (!empty($assignmentcontext['submissiontypes'])) {
        $types = implode(', ', $assignmentcontext['submissiontypes']);
        $prompt .= "Submission Types: {$types}\n\n";
    }

    // Add files if any.
    if (!empty($assignmentcontext['files'])) {
        $files = implode(', ', $assignmentcontext['files']);
        $prompt .= "Attached Files: {$files}\n\n";
    }

    // Add Institutional Competencies alignment if available.
    if (!empty($assignmentcontext['competencies'])) {
        $prompt .= "INSTITUTIONAL COMPETENCIES TO ALIGN WITH:\n";
        $prompt .= "The generated criteria must constructively align with and evaluate the following official competencies:\n";
        foreach ($assignmentcontext['competencies'] as $comp) {
            $prompt .= "- {$comp['shortname']} ({$comp['idnumber']})" .
                (!empty($comp['description']) ? ": {$comp['description']}" : '') . "\n";
        }
        $prompt .= "Ensure at least one criterion directly assesses each linked competency where applicable.\n\n";
    }

    // Add teacher's additional context.
    if (!empty($formdata->additionalcontext)) {
        $prompt .= "Additional Instructions from Teacher: {$formdata->additionalcontext}\n\n";
    }

    // Add Rubric Tone (from admin settings).
    $tone = $formdata->rubrictone ?? 'none';
    $toneprompt = local_rubricgenerator_get_tone_prompt($tone);
    if (!empty($toneprompt)) {
        $prompt .= "TONE:\n{$toneprompt}\nUse language and descriptors consistent with this tone throughout.\n\n";
    }

    // Add Educational Framework alignment (from admin settings).
    $framework = $formdata->framework ?? 'none';
    $frameworkprompt = local_rubricgenerator_get_framework_prompt($framework);
    if (!empty($frameworkprompt)) {
        $prompt .= $frameworkprompt . "\n\n";
    }

    // Add the response format instruction.
    if ($method === 'guide') {
        $prompt .= "
RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation, markdown, or other text.
The JSON must follow this exact structure:
{
    \"method\": \"guide\",
    \"criteria\": [
        {
            \"shortname\": \"Criterion Name 1\",
            \"maxscore\": 25,
            \"description\": \"Clear description for students of what is expected for this criterion.\",
            \"markers\": \"Detailed guidance for markers: what demonstrates excellence, sound competency, or deficiency; specific evidence to look for.\"
        },
        {
            \"shortname\": \"Criterion Name 2\",
            \"maxscore\": 25,
            \"description\": \"Clear description for students of what is expected for this criterion.\",
            \"markers\": \"Detailed guidance for markers: what demonstrates excellence, sound competency, or deficiency; specific evidence to look for.\"
        }
    ]
}

Remember: The sum of maxscore from all criteria MUST equal exactly {$maxgrade} points.
Generate the marking guide now:";
    } else {
        $prompt .= "
RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation, markdown, or other text.
The JSON must follow this exact structure:
{
    \"Criterion Name 1\": [
        {\"definition\": \"Description of highest level\", \"score\": 25},
        {\"definition\": \"Description of next level\", \"score\": 20},
        {\"definition\": \"Description of lower level\", \"score\": 15},
        {\"definition\": \"Description of lowest level\", \"score\": 0}
    ],
    \"Criterion Name 2\": [
        {\"definition\": \"Description of highest level\", \"score\": 25},
        {\"definition\": \"Description of next level\", \"score\": 20},
        {\"definition\": \"Description of lower level\", \"score\": 15},
        {\"definition\": \"Description of lowest level\", \"score\": 0}
    ]
}

Remember: The sum of the highest scores from each criterion MUST equal exactly {$maxgrade} points.
Generate the rubric now:";
    }

    return $prompt;
}

/**
 * Generate rubric using Moodle Core AI.
 *
 * @param int $contextid The context ID.
 * @param string $prompt The prompt to send to AI.
 * @return array|null The rubric array or null on failure.
 */
function local_rubricgenerator_generate_with_ai($contextid, $prompt) {
    global $USER;

    try {
        if (class_exists('\\local_aihub\\ai') && method_exists('\\local_aihub\\ai', 'generate_text')) {
            $aihub_result = \local_aihub\ai::generate_text('', $prompt, true, 'local_rubricgenerator', 'Generate Rubric');
            if (empty($aihub_result['success'])) {
                $error = $aihub_result['message'] ?? 'Unknown error';
                debugging("AI Hub generation failed: {$error}", DEBUG_DEVELOPER);
                return null;
            }
            $generatedtext = $aihub_result['data'] ?? '';
        } else {
            // Check if the AI subsystem classes exist (Moodle 4.5+).
            if (!class_exists('\\core_ai\\manager')) {
                debugging('Moodle Core AI subsystem not available. Requires Moodle 4.5+.', DEBUG_DEVELOPER);
                return null;
            }

            // Create the generate_text action.
            $action = new \core_ai\aiactions\generate_text(
                contextid: $contextid,
                userid: $USER->id,
                prompttext: $prompt
            );

            // Get the AI manager and process the action.
            $manager = \core\di::get(\core_ai\manager::class);
            $response = $manager->process_action($action);

            // Check if the response was successful.
            if (!$response->get_success()) {
                $errorcode = $response->get_errorcode();
                $errormessage = $response->get_errormessage();
                debugging("AI generation failed: [{$errorcode}] {$errormessage}", DEBUG_DEVELOPER);
                return null;
            }

            // Get the response data.
            $responsedata = $response->get_response_data();
            $generatedtext = $responsedata['generatedcontent'] ?? '';
        }

        if (empty($generatedtext)) {
            debugging('AI returned empty response.', DEBUG_DEVELOPER);
            return null;
        }

        // Parse the JSON response.
        $rubric = local_rubricgenerator_parse_ai_response($generatedtext);

        return $rubric;
    } catch (Exception $e) {
        debugging('AI generation exception: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return null;
    }
}

/**
 * Parse the AI response text to extract the rubric JSON.
 *
 * @param string $responsetext The raw response from AI.
 * @return array|null The parsed rubric array or null on failure.
 */
function local_rubricgenerator_parse_ai_response($responsetext) {
    // Try to extract JSON from the response.
    $jsontext = $responsetext;

    // Remove markdown code block if present.
    if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $responsetext, $matches)) {
        $jsontext = $matches[1];
    }

    // Try to find JSON object or array in the text.
    if (preg_match('/\{[\s\S]*\}/', $jsontext, $matches)) {
        $jsontext = $matches[0];
    } else if (preg_match('/\[[\s\S]*\]/', $jsontext, $matches)) {
        $jsontext = $matches[0];
    }

    // Decode the JSON.
    $data = json_decode($jsontext, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        debugging('Failed to parse AI response as JSON: ' . json_last_error_msg(), DEBUG_DEVELOPER);
        debugging('Raw response: ' . substr($responsetext, 0, 500), DEBUG_DEVELOPER);
        return null;
    }

    // Validate structure.
    if (!is_array($data) || empty($data)) {
        debugging('Invalid AI response structure: not an array or empty.', DEBUG_DEVELOPER);
        return null;
    }

    // 1. Check if it is a Marking Guide structure.
    $isguide = (isset($data['method']) && $data['method'] === 'guide')
        || isset($data['criteria'])
        || (isset($data[0]['shortname']) || isset($data[0]['name']));

    if ($isguide) {
        $criteria = $data['criteria'] ?? $data;
        $validcriteria = [];
        foreach ($criteria as $crit) {
            $name = $crit['shortname'] ?? ($crit['name'] ?? '');
            if (empty($name) || !isset($crit['maxscore'])) {
                continue;
            }
            $validcriteria[] = [
                'shortname' => trim((string)$name),
                'maxscore' => (float)$crit['maxscore'],
                'description' => trim((string)($crit['description'] ?? '')),
                'markers' => trim((string)($crit['markers'] ?? ($crit['descriptionmarkers'] ?? ''))),
            ];
        }
        if (!empty($validcriteria)) {
            return [
                'method' => 'guide',
                'criteria' => $validcriteria,
            ];
        }
    }

    // 2. Otherwise validate as Rubric structure.
    $rubriccriteria = $data['rubric'] ?? $data;
    if (is_array($rubriccriteria)) {
        $validrubric = [];
        foreach ($rubriccriteria as $criterionname => $levels) {
            if (!is_string($criterionname) || !is_array($levels) || empty($levels)) {
                continue;
            }
            $validlevels = [];
            foreach ($levels as $level) {
                if (!isset($level['definition']) || !isset($level['score']) || !is_numeric($level['score'])) {
                    continue;
                }
                $validlevels[] = [
                    'definition' => (string)$level['definition'],
                    'score' => (float)$level['score'],
                ];
            }
            if (!empty($validlevels)) {
                $validrubric[$criterionname] = $validlevels;
            }
        }
        if (!empty($validrubric)) {
            return [
                'method' => 'rubric',
                'rubric' => $validrubric,
            ];
        }
    }

    debugging('Invalid structure: neither valid guide nor rubric.', DEBUG_DEVELOPER);
    return null;
}

/**
 * Build prompt for pre-pilot grading test.
 *
 * @param array $data The rubric or marking guide data to test.
 * @param string $submissiontext The student submission text.
 * @return string The prompt for AI grading.
 */
function local_rubricgenerator_build_prepilot_prompt($data, $submissiontext) {
    $isguide = (isset($data['method']) && $data['method'] === 'guide')
        || isset($data['criteria'][0]['shortname'])
        || isset($data[0]['shortname']);

    if ($isguide) {
        $criteria = $data['criteria'] ?? $data;
        $guidetext = "";
        foreach ($criteria as $crit) {
            $guidetext .= "\nCriterion: {$crit['shortname']} (Max Score: {$crit['maxscore']} pts)\n";
            $guidetext .= "  - Description for Students: {$crit['description']}\n";
            $guidetext .= "  - Guidance for Markers: {$crit['markers']}\n";
        }

        $prompt = "You are an expert grader. Your task is to grade a student submission using the provided Marking Guide.

MARKING GUIDE:
{$guidetext}

STUDENT SUBMISSION:
{$submissiontext}

GRADING INSTRUCTIONS:
1. For each criterion in the marking guide, evaluate the submission based on the student description and marker guidance.
2. Award a realistic score between 0 and max score.
3. Provide a brief 1-2 sentence justification for each score referencing the marker guidance.
4. Identify any issues or ambiguity in the marking guide.
5. Calculate the total score.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation, markdown, or other text.
The JSON must follow this exact structure:
{
    \"total_score\": 75,
    \"total_possible\": 100,
    \"criteria\": [
        {
            \"name\": \"Criterion Name\",
            \"score\": 20,
            \"max_score\": 25,
            \"level_selected\": \"Competent analysis satisfying marker thresholds\",
            \"reasoning\": \"Brief explanation based on marker guidance\"
        }
    ],
    \"issues\": [\"Any issues detected with applying the marking guide, or empty array if none\"]
}

Grade the submission now:";
        return $prompt;
    }

    $rubric = $data['rubric'] ?? $data;

    // Convert rubric to readable format for AI.
    $rubrictext = "";
    foreach ($rubric as $criterionname => $levels) {
        $rubrictext .= "\nCriterion: {$criterionname}\n";
        foreach ($levels as $level) {
            $rubrictext .= "  - {$level['score']} points: {$level['definition']}\n";
        }
    }

    $prompt = "You are an expert grader. Your task is to grade a student submission using the provided rubric.

RUBRIC:
{$rubrictext}

STUDENT SUBMISSION:
{$submissiontext}

GRADING INSTRUCTIONS:
1. For each criterion in the rubric, select the most appropriate level based on the submission.
2. Provide a brief 1-2 sentence justification for each score.
3. Identify any issues where the rubric criteria are ambiguous or difficult to apply.
4. Calculate the total score.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation, markdown, or other text.
The JSON must follow this exact structure:
{
    \"total_score\": 72,
    \"total_possible\": 100,
    \"criteria\": [
        {
            \"name\": \"Criterion Name\",
            \"score\": 18,
            \"max_score\": 25,
            \"level_selected\": \"Description of selected level\",
            \"reasoning\": \"Brief explanation of why this level was selected\"
        }
    ],
    \"issues\": [\"Any issues with applying the rubric, or empty array if none\"]
}

Grade the submission now:";

    return $prompt;
}

/**
 * Generate pre-pilot grading result using Moodle Core AI.
 *
 * This is separate from local_rubricgenerator_generate_with_ai() because
 * the grading response has a different JSON structure (not rubric format).
 *
 * @param int $contextid The context ID.
 * @param string $prompt The prompt to send to AI.
 * @return array|null The grading result array or null on failure.
 */
function local_rubricgenerator_prepilot_grade_with_ai($contextid, $prompt) {
    global $USER;

    try {
        if (class_exists('\\local_aihub\\ai') && method_exists('\\local_aihub\\ai', 'generate_text')) {
            $aihub_result = \local_aihub\ai::generate_text('', $prompt, true, 'local_rubricgenerator', 'Prepilot Grading');
            if (empty($aihub_result['success'])) {
                $error = $aihub_result['message'] ?? 'Unknown error';
                debugging("AI Hub grading failed: {$error}", DEBUG_DEVELOPER);
                return null;
            }
            $generatedtext = $aihub_result['data'] ?? '';
        } else {
            // Check if the AI subsystem classes exist (Moodle 4.5+).
            if (!class_exists('\\core_ai\\manager')) {
                debugging('Moodle Core AI subsystem not available. Requires Moodle 4.5+.', DEBUG_DEVELOPER);
                return null;
            }

            // Create the generate_text action.
            $action = new \core_ai\aiactions\generate_text(
                contextid: $contextid,
                userid: $USER->id,
                prompttext: $prompt
            );

            // Get the AI manager and process the action.
            $manager = \core\di::get(\core_ai\manager::class);
            $response = $manager->process_action($action);

            // Check if the response was successful.
            if (!$response->get_success()) {
                $errorcode = $response->get_errorcode();
                $errormessage = $response->get_errormessage();
                debugging("AI grading failed: [{$errorcode}] {$errormessage}", DEBUG_DEVELOPER);
                return null;
            }

            // Get the response data.
            $responsedata = $response->get_response_data();
            $generatedtext = $responsedata['generatedcontent'] ?? '';
        }

        if (empty($generatedtext)) {
            debugging('AI returned empty grading response.', DEBUG_DEVELOPER);
            return null;
        }

        // Parse the JSON grading response.
        $result = local_rubricgenerator_parse_prepilot_response($generatedtext);

        return $result;
    } catch (Exception $e) {
        debugging('AI grading exception: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return null;
    }
}

/**
 * Parse the AI pre-pilot grading response.
 *
 * @param string $responsetext The raw response from AI.
 * @return array|null The parsed grading result or null on failure.
 */
function local_rubricgenerator_parse_prepilot_response($responsetext) {
    // Try to extract JSON from the response.
    $jsontext = $responsetext;

    // Remove markdown code block if present.
    if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $responsetext, $matches)) {
        $jsontext = $matches[1];
    }

    // Try to find JSON object in the text.
    if (preg_match('/\{[\s\S]*\}/', $jsontext, $matches)) {
        $jsontext = $matches[0];
    }

    // Decode the JSON.
    $result = json_decode($jsontext, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        debugging('Failed to parse AI grading response as JSON: ' . json_last_error_msg(), DEBUG_DEVELOPER);
        debugging('Raw response: ' . substr($responsetext, 0, 500), DEBUG_DEVELOPER);
        return null;
    }

    // Validate the grading result structure.
    if (!is_array($result) || empty($result)) {
        debugging('Invalid grading result structure: not an array or empty.', DEBUG_DEVELOPER);
        return null;
    }

    // Check for required fields.
    if (!isset($result['total_score']) || !isset($result['criteria'])) {
        debugging('Invalid grading result: missing total_score or criteria.', DEBUG_DEVELOPER);
        return null;
    }

    // Validate criteria is an array.
    if (!is_array($result['criteria'])) {
        debugging('Invalid grading result: criteria is not an array.', DEBUG_DEVELOPER);
        return null;
    }

    return $result;
}

/**
 * Display pre-pilot grading results.
 *
 * @param array $results The grading results from AI.
 * @param array $rubric The original rubric (for reference).
 */
function local_rubricgenerator_display_prepilot_results($results, $rubric) {
    // Validate results structure.
    if (!isset($results['total_score']) || !isset($results['criteria'])) {
        echo html_writer::tag('div', get_string('prepilot_error', 'local_rubricgenerator'), [
            'class' => 'alert alert-danger',
        ]);
        return;
    }

    // Results container.
    echo html_writer::start_tag('div', [
        'class' => 'prepilot-results',
        'style' => 'margin: 20px 0; padding: 20px; background: #d4edda; border-radius: 8px; border: 1px solid #28a745;',
    ]);

    echo html_writer::tag('h4', '📊 ' . get_string('prepilot_results', 'local_rubricgenerator'), [
        'style' => 'margin-top: 0; color: #155724;',
    ]);

    // Overall score.
    $totalscore = $results['total_score'] ?? 0;
    $totalpossible = $results['total_possible'] ?? 100;
    $percentage = $totalpossible > 0 ? round(($totalscore / $totalpossible) * 100) : 0;

    $gradecolor = '#28a745'; // Green.
    if ($percentage < 50) {
        $gradecolor = '#dc3545'; // Red.
    } else if ($percentage < 70) {
        $gradecolor = '#ffc107'; // Yellow.
    }

    echo html_writer::tag(
        'div',
        html_writer::tag('strong', get_string('prepilot_predicted_grade', 'local_rubricgenerator') . ': ') .
            html_writer::tag('span', "{$totalscore}/{$totalpossible} ({$percentage}%)", [
                'style' => "font-size: 1.5em; color: {$gradecolor};",
            ]),
        ['style' => 'margin-bottom: 20px;']
    );

    // Individual criteria.
    if (!empty($results['criteria'])) {
        foreach ($results['criteria'] as $criterion) {
            $name = $criterion['name'] ?? 'Unknown';
            $score = $criterion['score'] ?? 0;
            $maxscore = $criterion['max_score'] ?? 0;
            $level = $criterion['level_selected'] ?? '';
            $reasoning = $criterion['reasoning'] ?? '';

            echo html_writer::start_div('criterion-result', [
                'style' => 'margin-bottom: 15px; padding: 10px; background: white; border-radius: 4px; border-left: 4px solid #28a745;',
            ]);

            echo html_writer::tag(
                'div',
                html_writer::tag('strong', s($name)) . ' — ' .
                    html_writer::tag('span', "{$score}/{$maxscore}", ['style' => 'color: #0073aa;']),
                ['style' => 'margin-bottom: 5px;']
            );

            if (!empty($level)) {
                echo html_writer::tag(
                    'div',
                    html_writer::tag('em', get_string('prepilot_level_selected', 'local_rubricgenerator') . ': ') . s($level),
                    ['style' => 'font-size: 0.9em; color: #666;']
                );
            }

            if (!empty($reasoning)) {
                echo html_writer::tag(
                    'div',
                    html_writer::tag('em', get_string('prepilot_reasoning', 'local_rubricgenerator') . ': ') . s($reasoning),
                    ['style' => 'font-size: 0.9em; color: #555; margin-top: 5px;']
                );
            }

            echo html_writer::end_div();
        }
    }

    // Issues section.
    if (!empty($results['issues']) && is_array($results['issues']) && count($results['issues']) > 0) {
        echo html_writer::start_div('issues-section', [
            'style' => 'margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 4px; border-left: 4px solid #ffc107;',
        ]);

        echo html_writer::tag('strong', '⚠️ ' . get_string('prepilot_issues', 'local_rubricgenerator'), [
            'style' => 'color: #856404;',
        ]);

        echo html_writer::start_tag('ul', ['style' => 'margin: 10px 0 0 20px;']);
        foreach ($results['issues'] as $issue) {
            if (!empty(trim($issue))) {
                echo html_writer::tag('li', s($issue), ['style' => 'color: #856404;']);
            }
        }
        echo html_writer::end_tag('ul');

        echo html_writer::end_div();
    } else {
        echo html_writer::tag(
            'div',
            '✅ ' . get_string('prepilot_no_issues', 'local_rubricgenerator'),
            ['style' => 'margin-top: 15px; color: #155724; font-style: italic;']
        );
    }

    echo html_writer::end_tag('div'); // prepilot-results.
}

// Handle different actions based on submitted data.
$action = optional_param('action', '', PARAM_ALPHA);
$rubricjson = optional_param('rubricjson', '', PARAM_RAW);
$guidejson = optional_param('guidejson', '', PARAM_RAW);
$method = optional_param('method', '', PARAM_ALPHA);
$refinerequest = optional_param('refinerequest', '', PARAM_TEXT);

$parammethod = optional_param('method', '', PARAM_ALPHA);
$defaultmethod = !empty($parammethod) ? $parammethod : ($existingmethod ?? 'rubric');

// Create and display form.
$mform = new generate_form(null, [
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
    'defaultmethod' => $defaultmethod,
]);

// Set default hidden values.
$mform->set_data([
    'areaid' => $areaid,
    'contextid' => $contextid,
    'returnurl' => $returnurl,
    'method' => $defaultmethod,
]);

// Handle "Save to Moodle" action.
if ($action === 'save' && (!empty($rubricjson) || !empty($guidejson))) {
    require_sesskey();

    $rawjson = !empty($guidejson) ? $guidejson : $rubricjson;
    $decoded = json_decode($rawjson, true);

    $ismarkingguide = ($method === 'guide')
        || (isset($decoded['method']) && $decoded['method'] === 'guide')
        || (isset($decoded[0]['shortname']) || isset($decoded['criteria'][0]['shortname']));

    if ($ismarkingguide) {
        $guidecriteria = $decoded['criteria'] ?? $decoded;
        if (!is_array($guidecriteria) || empty($guidecriteria)) {
            throw new moodle_exception('invalidrubricdata', 'local_rubricgenerator');
        }

        try {
            $manager = get_grading_manager($areaid);
            $controller = $manager->get_controller('guide');

            $data = new stdClass();
            $data->name = get_string(
                'generatedguidename',
                'local_rubricgenerator',
                date('d/m/Y H:i:s')
            );
            $data->description = '';
            $data->description_editor = [
                'text' => '',
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ];
            $data->status = gradingform_controller::DEFINITION_STATUS_READY;

            $criteria = [];
            $cidx = 1;
            foreach ($guidecriteria as $crit) {
                $criteria['NEWID' . $cidx] = [
                    'sortorder' => $cidx,
                    'shortname' => $crit['shortname'],
                    'description' => $crit['description'] ?? '',
                    'descriptionformat' => FORMAT_HTML,
                    'descriptionmarkers' => $crit['markers'] ?? '',
                    'descriptionmarkersformat' => FORMAT_HTML,
                    'maxscore' => (float)$crit['maxscore'],
                ];
                $cidx++;
            }

            $data->guide = [
                'criteria' => $criteria,
                'comments' => [],
                'options' => gradingform_guide_controller::get_default_options(),
                'regrade' => 0,
            ];

            if ($controller->is_form_defined()) {
                $currentdef = $controller->get_definition();
                $data->id = $currentdef->id;
                if ($controller->has_active_instances()) {
                    $data->guide['regrade'] = 1;
                }
            }

            $controller->update_definition($data);
            $manager->set_active_method('guide');

            echo $OUTPUT->notification(
                get_string('generatesuccess', 'local_rubricgenerator'),
                'notifysuccess'
            );

            $manageurl = new moodle_url('/grade/grading/manage.php', ['areaid' => $areaid]);
            echo html_writer::script(
                "setTimeout(function(){ window.location.href = '" . $manageurl->out(false) . "'; }, 2000);"
            );
            echo $OUTPUT->footer();
            exit;
        } catch (\Throwable $e) {
            debugging('Error saving guide with grading controller: ' . $e->getMessage(), DEBUG_DEVELOPER);
            echo $OUTPUT->notification(
                get_string('errorsavingrubric', 'local_rubricgenerator') . ': ' . s($e->getMessage()),
                'notifyproblem'
            );
            local_rubricgenerator_display_guide_preview($guidecriteria, $areaid, $contextid, $returnurl);
            echo $OUTPUT->footer();
            exit;
        }
    } else {
        $rubric = $decoded['rubric'] ?? $decoded;
        if (!is_array($rubric) || empty($rubric)) {
            throw new moodle_exception('invalidrubricdata', 'local_rubricgenerator');
        }

        // Validate rubric structure to prevent malformed data.
        $isvalid = true;
        foreach ($rubric as $criteriontext => $levels) {
            if (!is_string($criteriontext) || empty(trim($criteriontext)) || !is_array($levels)) {
                $isvalid = false;
                break;
            }
            foreach ($levels as $level) {
                if (!isset($level['definition']) || !isset($level['score']) || !is_numeric($level['score'])) {
                    $isvalid = false;
                    break;
                }
            }
        }

        if (!$isvalid) {
            throw new moodle_exception('invalidrubricdata', 'local_rubricgenerator');
        }
        try {
            $manager = get_grading_manager($areaid);
            $controller = $manager->get_controller('rubric');

            $data = new stdClass();
            $data->name = get_string(
                'generatedrubricname',
                'local_rubricgenerator',
                date('d/m/Y H:i:s')
            );
            $data->description = '';
            $data->description_editor = [
                'text' => '',
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ];
            $data->status = gradingform_controller::DEFINITION_STATUS_READY;

            $criteria = [];
            $cidx = 1;
            $lidx = 1;

            foreach ($rubric as $criteriontext => $levels) {
                $clevels = [];
                foreach ($levels as $level) {
                    $clevels['NEWID' . $lidx++] = [
                        'score' => (float)$level['score'],
                        'definition' => $level['definition'],
                        'definitionformat' => FORMAT_HTML,
                    ];
                }
                $criteria['NEWID' . $cidx++] = [
                    'sortorder' => $cidx - 1,
                    'description' => $criteriontext,
                    'descriptionformat' => FORMAT_HTML,
                    'levels' => $clevels,
                ];
            }

            $data->rubric = [
                'criteria' => $criteria,
                'options' => [
                    'sortlevelsasc' => 0,
                    'lockzeropoints' => 1,
                    'alwaysshowdefinition' => 1,
                    'showdescriptionteacher' => 0,
                    'showdescriptionstudent' => 1,
                    'showscoreteacher' => 1,
                    'showscorestudent' => 1,
                    'enableremarks' => 1,
                    'showremarksstudent' => 1,
                ],
                'regrade' => 0,
            ];

            // If updating an existing form with active instances, set regrade flag.
            if ($controller->is_form_defined()) {
                $currentdef = $controller->get_definition();
                $data->id = $currentdef->id;
                if ($controller->has_active_instances()) {
                    $data->rubric['regrade'] = 1;
                }
            }

            $controller->update_definition($data);
            $manager->set_active_method('rubric');

            // Success message and redirect.
            echo $OUTPUT->notification(
                get_string('generatesuccess', 'local_rubricgenerator'),
                'notifysuccess'
            );

            $manageurl = new moodle_url('/grade/grading/manage.php', ['areaid' => $areaid]);
            echo html_writer::script(
                "setTimeout(function(){ window.location.href = '" . $manageurl->out(false) . "'; }, 2000);"
            );
            echo $OUTPUT->footer();
            exit;
        } catch (\Throwable $e) {
            debugging('Error saving rubric with grading controller: ' . $e->getMessage(), DEBUG_DEVELOPER);
            echo $OUTPUT->notification(
                get_string('errorsavingrubric', 'local_rubricgenerator') . ': ' . s($e->getMessage()),
                'notifyproblem'
            );
            local_rubricgenerator_display_preview($rubric, $areaid, $contextid, $returnurl);
            echo $OUTPUT->footer();
            exit;
        }
    }
}

// Handle "Refine" action.
if ($action === 'refine' && (!empty($rubricjson) || !empty($guidejson)) && !empty($refinerequest)) {
    require_sesskey();

    $rawjson = !empty($guidejson) ? $guidejson : $rubricjson;
    $olddata = json_decode($rawjson, true);
    if ($olddata && is_array($olddata)) {
        // Build refinement prompt.
        $refineprompt = local_rubricgenerator_build_refine_prompt($olddata, $refinerequest, $assignmentcontext);
        $refined = local_rubricgenerator_generate_with_ai($contextid, $refineprompt);

        if ($refined === null) {
            echo $OUTPUT->notification(get_string('refineerror', 'local_rubricgenerator'), 'notifyproblem');
            $refined = $olddata;
        } else {
            echo $OUTPUT->notification(get_string('refinementsuccess', 'local_rubricgenerator'), 'notifysuccess');
        }

        local_rubricgenerator_display_preview($refined, $areaid, $contextid, $returnurl);
        echo $OUTPUT->footer();
        exit;
    }
}

// Handle "Pre-Pilot Test" action.
if ($action === 'prepilot' && (!empty($rubricjson) || !empty($guidejson))) {
    require_sesskey();

    $rawjson = !empty($guidejson) ? $guidejson : $rubricjson;
    $testdata = json_decode($rawjson, true);
    if ($testdata && is_array($testdata)) {
        $submissiontext = optional_param('prepilot_text', '', PARAM_RAW);

        if (empty(trim($submissiontext))) {
            echo $OUTPUT->notification(get_string('prepilot_no_submission', 'local_rubricgenerator'), 'notifyproblem');
            local_rubricgenerator_display_preview($testdata, $areaid, $contextid, $returnurl);
            echo $OUTPUT->footer();
            exit;
        }

        $gradingprompt = local_rubricgenerator_build_prepilot_prompt($testdata, $submissiontext);
        $gradingresult = local_rubricgenerator_prepilot_grade_with_ai($contextid, $gradingprompt);

        if ($gradingresult === null) {
            echo $OUTPUT->notification(get_string('prepilot_error', 'local_rubricgenerator'), 'notifyproblem');
        } else {
            local_rubricgenerator_display_prepilot_results($gradingresult, $testdata);
        }

        local_rubricgenerator_display_preview($testdata, $areaid, $contextid, $returnurl);
        echo $OUTPUT->footer();
        exit;
    }
}

// Handle "Import CSV" action.
if ($action === 'import') {
    require_sesskey();

    $csvcontent = '';
    if (!empty($_FILES['csvfile']['tmp_name']) && is_uploaded_file($_FILES['csvfile']['tmp_name'])) {
        $csvcontent = file_get_contents($_FILES['csvfile']['tmp_name']);
    } else {
        $csvcontent = optional_param('csvtext', '', PARAM_RAW);
    }

    $csvformat = optional_param('csvformat', 'auto', PARAM_ALPHA);

    if (empty(trim($csvcontent))) {
        echo $OUTPUT->notification(get_string('error_emptycsv', 'local_rubricgenerator'), 'notifyproblem');
        $mode = 'import';
    } else {
        $importresult = \local_rubricgenerator\csv_parser::parse($csvcontent, $csvformat);

        if (!$importresult['success']) {
            echo $OUTPUT->notification($importresult['error'], 'notifyproblem');
            $mode = 'import';
        } else {
            if (!empty($importresult['warnings'])) {
                foreach ($importresult['warnings'] as $warning) {
                    echo $OUTPUT->notification($warning, 'notifywarning');
                }
            }

            $importmethod = $importresult['method'] ?? 'rubric';
            if ($importmethod === 'guide') {
                $guide = $importresult['guide'];
                echo $OUTPUT->notification(
                    get_string('guideimportsuccess', 'local_rubricgenerator', (object)[
                        'criteria' => $importresult['criteria_count'],
                        'points' => $importresult['total_points'],
                    ]),
                    'notifysuccess'
                );
                local_rubricgenerator_display_guide_preview($guide, $areaid, $contextid, $returnurl);
                echo $OUTPUT->footer();
                exit;
            } else {
                $rubric = $importresult['rubric'];
                echo $OUTPUT->notification(
                    get_string('importsuccess', 'local_rubricgenerator', (object)[
                        'criteria' => $importresult['criteria_count'],
                        'points' => $importresult['total_points'],
                    ]),
                    'notifysuccess'
                );
                local_rubricgenerator_display_preview($rubric, $areaid, $contextid, $returnurl);
                echo $OUTPUT->footer();
                exit;
            }
        }
    }
}

// Handle "Apply Audit Improvements" action with Granular Selection (Milestone 4).
if ($action === 'applyaudit' && (!empty($rubricjson) || !empty($guidejson))) {
    require_sesskey();

    $selected_criteria = optional_param_array('selected_criteria', [], PARAM_TEXT);
    if (empty($selected_criteria)) {
        echo $OUTPUT->notification(get_string('nothingselected', 'local_rubricgenerator'), 'notifywarning');
        $mode = 'audit';
    } else {
        $rawjson = !empty($guidejson) ? $guidejson : $rubricjson;
        $improveddata = json_decode($rawjson, true);

        // Fetch current active form to merge unselected criteria.
        $existing = local_rubricgenerator_extract_existing_gradingform($areaid);
        $method = $existing['method'] ?? 'rubric';

        if ($method === 'guide') {
            $improvedguide = $improveddata['criteria'] ?? $improveddata;
            $existingguide = $existing['guide'] ?? [];
            $mergedguide = [];

            // Index existing criteria by shortname.
            $existingbyname = [];
            foreach ($existingguide as $ecrit) {
                $existingbyname[$ecrit['shortname']] = $ecrit;
            }

            foreach ($improvedguide as $icrit) {
                $cname = $icrit['shortname'];
                if (in_array($cname, $selected_criteria, true)) {
                    // Accepted improvement.
                    $mergedguide[] = $icrit;
                } else if (isset($existingbyname[$cname])) {
                    // Rejected improvement: retain original.
                    $mergedguide[] = $existingbyname[$cname];
                }
            }

            // Also keep any existing criteria that were not in improved at all.
            $improvednames = array_column($improvedguide, 'shortname');
            foreach ($existingguide as $ecrit) {
                if (!in_array($ecrit['shortname'], $improvednames, true)) {
                    $mergedguide[] = $ecrit;
                }
            }

            echo $OUTPUT->notification(get_string('applied_selected_success', 'local_rubricgenerator'), 'notifysuccess');
            local_rubricgenerator_display_guide_preview($mergedguide, $areaid, $contextid, $returnurl);
            echo $OUTPUT->footer();
            exit;
        } else {
            // Rubric merge.
            $improvedrubric = $improveddata['rubric'] ?? $improveddata;
            $existingrubric = $existing['rubric'] ?? [];
            $mergedrubric = [];

            foreach ($improvedrubric as $cname => $levels) {
                if (in_array($cname, $selected_criteria, true)) {
                    // Accepted improvement.
                    $mergedrubric[$cname] = $levels;
                } else if (isset($existingrubric[$cname])) {
                    // Rejected improvement: retain original.
                    $mergedrubric[$cname] = $existingrubric[$cname];
                }
            }

            // Also retain any original criteria that were not touched in improved rubric.
            foreach ($existingrubric as $cname => $levels) {
                if (!isset($improvedrubric[$cname])) {
                    $mergedrubric[$cname] = $levels;
                }
            }

            echo $OUTPUT->notification(get_string('applied_selected_success', 'local_rubricgenerator'), 'notifysuccess');
            local_rubricgenerator_display_preview($mergedrubric, $areaid, $contextid, $returnurl);
            echo $OUTPUT->footer();
            exit;
        }
    }
}

// Handle "Run Audit" action.
$auditresult = null;
if ($action === 'runaudit') {
    require_sesskey();

    if ($hasexisting && !empty($existingformdata['criteria'])) {
        $auditprompt = local_rubricgenerator_build_audit_prompt($existingformdata, $assignmentcontext);
        $auditresult = local_rubricgenerator_run_audit_with_ai($contextid, $auditprompt);

        if (!$auditresult) {
            echo $OUTPUT->notification(get_string('audit_error', 'local_rubricgenerator'), 'notifyproblem');
        }
    }
    $mode = 'audit';
}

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
        local_rubricgenerator_display_tabs($areaid, $contextid, $returnurl, 'ai', $hasexisting, $existingmethod);
        $mform->display();
    } else {
        // Show preview instead of saving immediately.
        local_rubricgenerator_display_preview($rubric, $areaid, $contextid, $returnurl);
    }
} else {
    // Display mode tabs (Audit vs Generate with AI vs Import from CSV).
    local_rubricgenerator_display_tabs($areaid, $contextid, $returnurl, $mode, $hasexisting, $existingmethod);

    if ($mode === 'audit' && $hasexisting) {
        local_rubricgenerator_display_audit_dashboard(
            $existingformdata,
            $assignmentcontext,
            $areaid,
            $contextid,
            $returnurl,
            $auditresult
        );
    } else if ($mode === 'import') {
        local_rubricgenerator_display_import_form($areaid, $contextid, $returnurl);
    } else {
        $mform->display();
    }
}

echo $OUTPUT->footer();

/**
 * Build the AI prompt for refining an existing rubric or marking guide.
 *
 * @param array $rubric The current rubric or marking guide data.
 * @param string $request The teacher's refinement request.
 * @param array $assignmentcontext The assignment context data.
 * @return string The refinement prompt.
 */
function local_rubricgenerator_build_refine_prompt($rubric, $request, $assignmentcontext) {
    $maxgrade = $assignmentcontext['maxgrade'];

    $isguide = (is_array($rubric) && (
        (isset($rubric['method']) && $rubric['method'] === 'guide') ||
        isset($rubric['criteria'][0]['shortname']) ||
        isset($rubric[0]['shortname'])
    ));

    if ($isguide) {
        $criteria = $rubric['criteria'] ?? (isset($rubric[0]['shortname']) ? $rubric : []);
        $currentguide = "CURRENT MARKING GUIDE:\n";
        foreach ($criteria as $crit) {
            $currentguide .= "\nCriterion: {$crit['shortname']} (Max Score: {$crit['maxscore']} points)\n";
            $currentguide .= "  - Description for Students: {$crit['description']}\n";
            $currentguide .= "  - Guidance for Markers: {$crit['markers']}\n";
        }

        $prompt = "You are an educational assessment expert helping to refine a marking guide.

{$currentguide}

TEACHER'S REQUESTED CHANGES:
{$request}

IMPORTANT REQUIREMENTS:
1. The total maximum points across all criteria must still equal exactly {$maxgrade} points.
2. Apply the teacher's requested changes as accurately as possible.
3. Keep criteria that were not mentioned in the change request.
4. Maintain the same JSON structure.
5. Provide clear, concrete student descriptions and objective marker guidance.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation or markdown fences.
The JSON must follow this exact structure:
{
    \"method\": \"guide\",
    \"criteria\": [
        {
            \"shortname\": \"Criterion Name\",
            \"maxscore\": 25,
            \"description\": \"Description of expectations for students\",
            \"markers\": \"Actionable guidance for markers including key evidence to look for\"
        }
    ]
}

Generate the refined marking guide now:";

        return $prompt;
    }

    // Convert current rubric to readable format.
    $rubricdata = $rubric['rubric'] ?? $rubric;
    $currentrubric = "CURRENT RUBRIC:\n";
    foreach ($rubricdata as $criterionname => $levels) {
        $currentrubric .= "\nCriterion: {$criterionname}\n";
        foreach ($levels as $level) {
            $currentrubric .= "  - {$level['score']} points: {$level['definition']}\n";
        }
    }

    $prompt = "You are an educational assessment expert helping to refine a grading rubric.

{$currentrubric}

TEACHER'S REQUESTED CHANGES:
{$request}

IMPORTANT REQUIREMENTS:
1. The total maximum points across all criteria must still equal exactly {$maxgrade} points.
2. Apply the teacher's requested changes as accurately as possible.
3. Keep criteria and levels that were not mentioned in the change request.
4. Maintain the same JSON structure as before.
5. Each level within a criterion must have a unique score.
6. The lowest level should always be 0 points.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include any explanation, markdown, or other text.
The JSON must follow this exact structure:
{
    \"Criterion Name 1\": [
        {\"definition\": \"Description of highest level\", \"score\": 25},
        {\"definition\": \"Description of next level\", \"score\": 20},
        {\"definition\": \"Description of lower level\", \"score\": 15},
        {\"definition\": \"Description of lowest level\", \"score\": 0}
    ]
}

Generate the refined rubric now:";

    return $prompt;
}

/**
 * Display the rubric preview with refinement options.
 *
 * @param array $rubric The rubric data.
 * @param int $areaid The grading area ID.
 * @param int $contextid The context ID.
 * @param string $returnurl The return URL.
 */
function local_rubricgenerator_display_preview($rubric, $areaid, $contextid, $returnurl) {
    global $OUTPUT, $PAGE;

    // Check if marking guide.
    $isguide = (is_array($rubric) && (
        (isset($rubric['method']) && $rubric['method'] === 'guide') ||
        isset($rubric['criteria'][0]['shortname']) ||
        isset($rubric[0]['shortname'])
    ));

    if ($isguide) {
        $guidecriteria = $rubric['criteria'] ?? (isset($rubric[0]['shortname']) ? $rubric : []);
        local_rubricgenerator_display_guide_preview($guidecriteria, $areaid, $contextid, $returnurl);
        return;
    }

    $rubric = $rubric['rubric'] ?? $rubric;

    // Header.
    echo html_writer::tag('h3', get_string('rubricpreview', 'local_rubricgenerator'));
    echo html_writer::tag(
        'p',
        get_string('rubricpreview_desc', 'local_rubricgenerator'),
        ['class' => 'text-muted']
    );

    // Calculate total points.
    $totalpoints = 0;
    foreach ($rubric as $levels) {
        $maxscore = 0;
        foreach ($levels as $level) {
            if ($level['score'] > $maxscore) {
                $maxscore = $level['score'];
            }
        }
        $totalpoints += $maxscore;
    }

    // Display total points.
    echo html_writer::tag(
        'p',
        html_writer::tag('strong', get_string('totalpoints', 'local_rubricgenerator') . ': ') . $totalpoints,
        ['style' => 'font-size: 1.1em; margin-bottom: 15px;']
    );

    // Display rubric as styled cards.
    echo html_writer::start_tag('div', ['class' => 'rubric-preview', 'style' => 'margin: 20px 0;']);

    foreach ($rubric as $criterionname => $levels) {
        // Criterion header.
        echo html_writer::start_div('criterion-card', [
            'style' => 'margin-bottom: 20px; border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden;',
        ]);

        echo html_writer::tag('div', s($criterionname), [
            'style' => 'background: #0073aa; color: white; padding: 12px 15px; font-weight: bold; font-size: 1.1em;',
        ]);

        // Levels container.
        echo html_writer::start_div('levels-container', [
            'style' => 'display: flex; flex-wrap: wrap;',
        ]);

        // Sort levels by score descending.
        usort($levels, function ($a, $b) {
            return $b['score'] - $a['score'];
        });

        foreach ($levels as $level) {
            $bgcolor = $level['score'] == 0 ? '#f8d7da' : '#f8f9fa';
            echo html_writer::start_div('level-item', [
                'style' => "flex: 1; min-width: 200px; padding: 12px; border-right: 1px solid #dee2e6; background: {$bgcolor};",
            ]);

            echo html_writer::tag(
                'div',
                html_writer::tag('strong', $level['score'] . ' ' . get_string('points', 'local_rubricgenerator')),
                ['style' => 'margin-bottom: 8px; color: #0073aa;']
            );

            echo html_writer::tag('div', s($level['definition']), [
                'style' => 'font-size: 0.9em; line-height: 1.4;',
            ]);

            echo html_writer::end_div();
        }

        echo html_writer::end_div(); // levels-container.
        echo html_writer::end_div(); // criterion-card.
    }

    echo html_writer::end_tag('div'); // rubric-preview.

    // Pre-Pilot Test Section.
    echo html_writer::start_tag('div', [
        'class' => 'prepilot-section',
        'style' => 'margin: 30px 0; padding: 20px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffc107;',
    ]);

    echo html_writer::tag('h4', '🧪 ' . get_string('prepilot_heading', 'local_rubricgenerator'), [
        'style' => 'margin-top: 0; color: #856404;',
    ]);

    echo html_writer::tag('p', get_string('prepilot_desc', 'local_rubricgenerator'), [
        'style' => 'color: #856404; margin-bottom: 15px;',
    ]);

    // Pre-pilot form.
    $pageurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
    ]);

    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'enctype' => 'multipart/form-data',
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'rubricjson', 'value' => json_encode($rubric)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

    // File upload.
    echo html_writer::start_div('mb-3');
    echo html_writer::tag('label', get_string('prepilot_upload', 'local_rubricgenerator'), [
        'for' => 'prepilot_file',
        'style' => 'display: block; font-weight: bold; margin-bottom: 5px;',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'file',
        'name' => 'prepilot_file',
        'id' => 'prepilot_file',
        'accept' => '.txt,.pdf,.doc,.docx',
        'style' => 'display: block; padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 100%; max-width: 400px;',
    ]);
    echo html_writer::end_div();

    // Or paste text.
    echo html_writer::start_div('mb-3');
    echo html_writer::tag('label', get_string('prepilot_paste', 'local_rubricgenerator'), [
        'for' => 'prepilot_text',
        'style' => 'display: block; font-weight: bold; margin-bottom: 5px;',
    ]);
    echo html_writer::tag('textarea', '', [
        'name' => 'prepilot_text',
        'id' => 'prepilot_text',
        'rows' => 6,
        'placeholder' => get_string('prepilot_paste_placeholder', 'local_rubricgenerator'),
        'style' => 'width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; resize: vertical;',
    ]);
    echo html_writer::end_div();

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'prepilot',
        'class' => 'btn btn-warning',
        'style' => 'background: #ffc107; color: #212529; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold;',
    ]);

    echo html_writer::end_tag('form');

    // Add Client-Side PDF Text Extraction
    // We use local PDF.js to extract text immediately in the browser so the user can verify it.
    $pdfjsurl = new moodle_url('/local/rubricgenerator/js/pdf.min.js');
    $pdfworkerurl = new moodle_url('/local/rubricgenerator/js/pdf.worker.min.js');

    echo html_writer::script('', $pdfjsurl);

    $PAGE->requires->js_call_amd('local_rubricgenerator/prepilot', 'init', [$pdfworkerurl->out(false)]);

    echo html_writer::end_tag('div'); // prepilot-section.

    // Refinement form.
    echo html_writer::start_tag('div', [
        'class' => 'refine-section',
        'style' => 'margin: 30px 0; padding: 20px; background: #e7f3ff; border-radius: 8px; border: 1px solid #b3d7ff;',
    ]);

    echo html_writer::tag('h4', '💬 ' . get_string('refineprompt', 'local_rubricgenerator'), [
        'style' => 'margin-top: 0;',
    ]);

    $pageurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
    ]);

    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'sesskey',
        'value' => sesskey(),
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'rubricjson',
        'value' => json_encode($rubric),
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'areaid',
        'value' => $areaid,
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'contextid',
        'value' => $contextid,
    ]);

    echo html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'returnurl',
        'value' => $returnurl,
    ]);

    // Refinement text area.
    echo html_writer::tag('textarea', '', [
        'name' => 'refinerequest',
        'rows' => 3,
        'style' => 'width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 15px;',
        'placeholder' => get_string('refineprompt_placeholder', 'local_rubricgenerator'),
    ]);

    // Buttons container.
    echo html_writer::start_div('button-group', ['style' => 'display: flex; gap: 10px; flex-wrap: wrap;']);

    // Refine button.
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'refine',
        'class' => 'btn btn-secondary',
        'style' => 'background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;',
    ]);

    echo html_writer::end_tag('form');

    // Save form (separate to have different action).
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'style' => 'display: inline;',
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'rubricjson', 'value' => json_encode($rubric)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'save',
        'class' => 'btn btn-primary',
        'style' => 'background: #0073aa; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;',
    ]);

    echo html_writer::end_tag('form');

    // Start over link.
    $startoverurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
    ]);

    echo html_writer::link($startoverurl, get_string('startover', 'local_rubricgenerator'), [
        'class' => 'btn btn-link',
        'style' => 'color: #dc3545; padding: 10px 20px;',
    ]);

    // Export button.
    $exporturl = new moodle_url('/local/rubricgenerator/export.php', [
        'rubricjson' => json_encode($rubric),
        'contextid' => $contextid,
    ]);

    echo html_writer::link($exporturl, '📥 ' . get_string('exportrubric', 'local_rubricgenerator'), [
        'class' => 'btn btn-info',
        'style' => 'background: #17a2b8; color: white; border: none; padding: 10px 20px; border-radius: 4px; text-decoration: none; margin-left: 10px;',
        'target' => '_blank',
    ]);

    echo html_writer::end_div(); // button-group.
    echo html_writer::end_tag('div'); // refine-section.
}

/**
 * Display the marking guide preview with refinement and save options.
 *
 * @param array $guidecriteria Array of guide criteria items.
 * @param int $areaid The grading area ID.
 * @param int $contextid The context ID.
 * @param string $returnurl The return URL.
 */
function local_rubricgenerator_display_guide_preview($guidecriteria, $areaid, $contextid, $returnurl) {
    global $OUTPUT, $PAGE;

    // Header.
    echo html_writer::tag('h3', get_string('guidepreview', 'local_rubricgenerator'));
    echo html_writer::tag(
        'p',
        get_string('guidepreview_desc', 'local_rubricgenerator'),
        ['class' => 'text-muted']
    );

    // Calculate total points.
    $totalpoints = 0;
    foreach ($guidecriteria as $crit) {
        $totalpoints += (float)($crit['maxscore'] ?? 0);
    }

    // Display total points.
    echo html_writer::tag(
        'p',
        html_writer::tag('strong', get_string('totalpoints', 'local_rubricgenerator') . ': ') . $totalpoints,
        ['style' => 'font-size: 1.1em; margin-bottom: 15px;']
    );

    // Display guide as styled cards.
    echo html_writer::start_tag('div', ['class' => 'guide-preview', 'style' => 'margin: 20px 0; display: flex; flex-direction: column; gap: 15px;']);

    foreach ($guidecriteria as $crit) {
        echo html_writer::start_div('criterion-card', [
            'style' => 'border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden; background: #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.05);',
        ]);

        // Header with title and score pill.
        echo html_writer::start_div('criterion-header', [
            'style' => 'background: #0073aa; color: white; padding: 12px 18px; font-weight: bold; font-size: 1.05em; display: flex; justify-content: space-between; align-items: center;',
        ]);
        echo html_writer::tag('span', s($crit['shortname']));
        echo html_writer::tag('span', ((float)$crit['maxscore']) . ' ' . get_string('points', 'local_rubricgenerator'), [
            'style' => 'background: rgba(255,255,255,0.25); padding: 3px 12px; border-radius: 12px; font-size: 0.9em;',
        ]);
        echo html_writer::end_div();

        // Body with student description and marker guidance.
        echo html_writer::start_div('criterion-body', ['style' => 'padding: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;']);

        // Student description.
        echo html_writer::start_div('student-desc', [
            'style' => 'background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 12px;',
        ]);
        echo html_writer::tag('strong', '🎓 ' . get_string('student_description', 'local_rubricgenerator'), [
            'style' => 'display: block; margin-bottom: 6px; color: #495057;',
        ]);
        echo html_writer::tag('div', s($crit['description']), ['style' => 'font-size: 0.95em; color: #212529; line-height: 1.4;']);
        echo html_writer::end_div();

        // Marker guidance.
        echo html_writer::start_div('marker-guidance', [
            'style' => 'background: #fdfdfe; border: 1px solid #d1ecf1; border-left: 4px solid #17a2b8; border-radius: 6px; padding: 12px;',
        ]);
        echo html_writer::tag('strong', '📋 ' . get_string('marker_guidance', 'local_rubricgenerator'), [
            'style' => 'display: block; margin-bottom: 6px; color: #0c5460;',
        ]);
        echo html_writer::tag('div', s($crit['markers']), ['style' => 'font-size: 0.95em; color: #212529; line-height: 1.4;']);
        echo html_writer::end_div();

        echo html_writer::end_div(); // criterion-body.
        echo html_writer::end_div(); // criterion-card.
    }

    echo html_writer::end_tag('div'); // guide-preview.

    // Pre-Pilot Test Section.
    echo html_writer::start_tag('div', [
        'class' => 'prepilot-section',
        'style' => 'margin: 30px 0; padding: 20px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffc107;',
    ]);

    echo html_writer::tag('h4', '🧪 ' . get_string('prepilot_heading', 'local_rubricgenerator'), [
        'style' => 'margin-top: 0; color: #856404;',
    ]);

    echo html_writer::tag('p', get_string('prepilot_desc', 'local_rubricgenerator'), [
        'style' => 'color: #856404; margin-bottom: 15px;',
    ]);

    $pageurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
    ]);

    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'enctype' => 'multipart/form-data',
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'guidejson', 'value' => json_encode(['method' => 'guide', 'criteria' => $guidecriteria])]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

    // File upload.
    echo html_writer::start_div('mb-3');
    echo html_writer::tag('label', get_string('prepilot_upload', 'local_rubricgenerator'), [
        'for' => 'prepilot_guide_file',
        'style' => 'display: block; font-weight: bold; margin-bottom: 5px;',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'file',
        'name' => 'prepilot_file',
        'id' => 'prepilot_guide_file',
        'accept' => '.txt,.pdf,.doc,.docx',
        'style' => 'display: block; padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 100%; max-width: 400px;',
    ]);
    echo html_writer::end_div();

    // Or paste text.
    echo html_writer::start_div('mb-3');
    echo html_writer::tag('label', get_string('prepilot_paste', 'local_rubricgenerator'), [
        'for' => 'prepilot_guide_text',
        'style' => 'display: block; font-weight: bold; margin-bottom: 5px;',
    ]);
    echo html_writer::tag('textarea', '', [
        'name' => 'prepilot_text',
        'id' => 'prepilot_guide_text',
        'rows' => 6,
        'placeholder' => get_string('prepilot_paste_placeholder', 'local_rubricgenerator'),
        'style' => 'width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; resize: vertical;',
    ]);
    echo html_writer::end_div();

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'prepilot',
        'class' => 'btn btn-warning',
        'style' => 'background: #ffc107; color: #212529; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold;',
    ]);

    echo html_writer::end_tag('form');

    $pdfworkerurl = new moodle_url('/local/rubricgenerator/js/pdf.worker.min.js');
    $PAGE->requires->js_call_amd('local_rubricgenerator/prepilot', 'init', [$pdfworkerurl->out(false)]);

    echo html_writer::end_tag('div'); // prepilot-section.

    // Refinement form.
    echo html_writer::start_tag('div', [
        'class' => 'refine-section',
        'style' => 'margin: 30px 0; padding: 20px; background: #e7f3ff; border-radius: 8px; border: 1px solid #b3d7ff;',
    ]);

    echo html_writer::tag('h4', '💬 ' . get_string('refineprompt', 'local_rubricgenerator'), [
        'style' => 'margin-top: 0;',
    ]);

    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'guidejson', 'value' => json_encode(['method' => 'guide', 'criteria' => $guidecriteria])]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

    // Refinement text area.
    echo html_writer::tag('textarea', '', [
        'name' => 'refinerequest',
        'rows' => 3,
        'style' => 'width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 15px;',
        'placeholder' => get_string('refineprompt_placeholder', 'local_rubricgenerator'),
    ]);

    // Buttons container.
    echo html_writer::start_div('button-group', ['style' => 'display: flex; gap: 10px; flex-wrap: wrap;']);

    // Refine button.
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'refine',
        'class' => 'btn btn-secondary',
        'style' => 'background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;',
    ]);

    echo html_writer::end_tag('form');

    // Save form.
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'style' => 'display: inline;',
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'guidejson', 'value' => json_encode(['method' => 'guide', 'criteria' => $guidecriteria])]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'method', 'value' => 'guide']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'name' => 'action',
        'value' => 'save',
        'class' => 'btn btn-primary',
        'style' => 'background: #0073aa; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer;',
    ]);

    echo html_writer::end_tag('form');

    // Start over link.
    $startoverurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
    ]);

    echo html_writer::link($startoverurl, get_string('startover', 'local_rubricgenerator'), [
        'class' => 'btn btn-link',
        'style' => 'color: #dc3545; padding: 10px 20px;',
    ]);

    // Export button.
    $exporturl = new moodle_url('/local/rubricgenerator/export.php', [
        'rubricjson' => json_encode(['method' => 'guide', 'criteria' => $guidecriteria]),
        'contextid' => $contextid,
    ]);

    echo html_writer::link($exporturl, '📥 ' . get_string('exportrubric', 'local_rubricgenerator'), [
        'class' => 'btn btn-info',
        'style' => 'background: #17a2b8; color: white; border: none; padding: 10px 20px; border-radius: 4px; text-decoration: none; margin-left: 10px;',
        'target' => '_blank',
    ]);

    echo html_writer::end_div(); // button-group.
    echo html_writer::end_tag('div'); // refine-section.
}

/**
 * Display top navigation tabs to toggle between Audit, AI Generation, and CSV Import.
 *
 * @param int $areaid
 * @param int $contextid
 * @param string $returnurl
 * @param string $currentmode 'audit', 'ai', or 'import'
 * @param bool $hasexisting Whether a rubric is already defined.
 */
function local_rubricgenerator_display_tabs($areaid, $contextid, $returnurl, $currentmode, $hasexisting = false, $existingmethod = 'rubric') {
    $tabs = [];

    if ($hasexisting) {
        $auditurl = new moodle_url('/local/rubricgenerator/generate.php', [
            'areaid' => $areaid,
            'contextid' => $contextid,
            'returnurl' => $returnurl,
            'mode' => 'audit',
        ]);
        $auditlabel = ($existingmethod === 'guide')
            ? ('🔍 ' . get_string('tab_audit_guide', 'local_rubricgenerator'))
            : ('🔍 ' . get_string('tab_audit', 'local_rubricgenerator'));

        $tabs['audit'] = [
            'url' => $auditurl,
            'label' => $auditlabel,
        ];
    }

    $aiurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
        'mode' => 'ai',
    ]);
    $tabs['ai'] = [
        'url' => $aiurl,
        'label' => '✨ ' . get_string('tab_generate', 'local_rubricgenerator'),
    ];

    $importurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
        'mode' => 'import',
    ]);
    $tabs['import'] = [
        'url' => $importurl,
        'label' => '📁 ' . get_string('tab_import', 'local_rubricgenerator'),
    ];

    echo html_writer::start_div('nav nav-tabs rubric-mode-tabs', [
        'style' => 'display: flex; gap: 5px; margin-bottom: 25px; border-bottom: 2px solid #dee2e6; padding-bottom: 0;',
    ]);

    foreach ($tabs as $tkey => $tab) {
        $isactive = ($currentmode === $tkey);
        $tabstyle = $isactive
            ? 'background: #0073aa; color: white; font-weight: bold; border-color: #0073aa;'
            : 'background: #f8f9fa; color: #495057; border-color: #dee2e6;';

        echo html_writer::link($tab['url'], $tab['label'], [
            'class' => 'nav-link' . ($isactive ? ' active' : ''),
            'style' => "padding: 10px 22px; font-size: 1.05em; border-radius: 6px 6px 0 0; text-decoration: none; border: 1px solid; border-bottom: none; margin-bottom: -2px; {$tabstyle}",
        ]);
    }

    echo html_writer::end_div();
}

/**
 * Display the CSV Import form.
 *
 * @param int $areaid
 * @param int $contextid
 * @param string $returnurl
 */
function local_rubricgenerator_display_import_form($areaid, $contextid, $returnurl) {
    global $OUTPUT;

    $pageurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
        'mode' => 'import',
    ]);

    $templateurl_weighted = new moodle_url('/local/rubricgenerator/download_template.php', [
        'format' => 'weighted',
        'contextid' => $contextid,
    ]);
    $templateurl_explicit = new moodle_url('/local/rubricgenerator/download_template.php', [
        'format' => 'explicit',
        'contextid' => $contextid,
    ]);
    $templateurl_guide = new moodle_url('/local/rubricgenerator/download_template.php', [
        'format' => 'guide',
        'contextid' => $contextid,
    ]);

    echo html_writer::start_div('import-rubric-card', [
        'style' => 'background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; padding: 25px; margin-top: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);',
    ]);

    echo html_writer::tag('h3', '📁 ' . get_string('importheading', 'local_rubricgenerator'), ['style' => 'margin-top: 0; color: #0073aa;']);
    echo html_writer::tag('p', get_string('importdesc', 'local_rubricgenerator'), ['class' => 'text-muted', 'style' => 'font-size: 1.05em; margin-bottom: 20px;']);

    // Template Download Info Box.
    echo html_writer::start_div('template-info-box', [
        'style' => 'background: #e7f3ff; border: 1px solid #b3d7ff; border-radius: 6px; padding: 15px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;',
    ]);
    echo html_writer::start_div();
    echo html_writer::tag('strong', '💡 ' . get_string('downloadtemplate_help', 'local_rubricgenerator'), ['style' => 'color: #0056b3; display: block; margin-bottom: 5px;']);
    echo html_writer::tag('span', '• <strong>Option A (Weighted Grid):</strong> Criteria weights with grade band percentages (e.g. Fail 0%, Marginal 45%, Pass 55%, Distinction 100%).<br>• <strong>Option B (Explicit Points):</strong> Columns with exact point values per level.<br>• <strong>Option C (Marking Guide):</strong> Criteria with max scores, student descriptions, and marker guidance.', ['style' => 'font-size: 0.9em; color: #495057;']);
    echo html_writer::end_div();

    echo html_writer::start_div('template-buttons', ['style' => 'display: flex; gap: 10px; flex-wrap: wrap;']);
    echo html_writer::link($templateurl_weighted, '📥 ' . get_string('downloadtemplate_weighted', 'local_rubricgenerator'), [
        'class' => 'btn btn-outline-primary',
        'style' => 'font-size: 0.9em; font-weight: 500;',
    ]);
    echo html_writer::link($templateurl_explicit, '📥 ' . get_string('downloadtemplate_explicit', 'local_rubricgenerator'), [
        'class' => 'btn btn-outline-secondary',
        'style' => 'font-size: 0.9em; font-weight: 500;',
    ]);
    echo html_writer::link($templateurl_guide, '📥 ' . get_string('downloadtemplate_guide', 'local_rubricgenerator'), [
        'class' => 'btn btn-outline-success',
        'style' => 'font-size: 0.9em; font-weight: 500;',
    ]);
    echo html_writer::end_div();
    echo html_writer::end_div();

    // Import Form.
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'enctype' => 'multipart/form-data',
    ]);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'import']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'mode', 'value' => 'import']);

    // Format selection.
    echo html_writer::start_div('form-group mb-3');
    echo html_writer::tag('label', '<strong>' . get_string('csvformat', 'local_rubricgenerator') . '</strong>', [
        'for' => 'csvformat',
        'style' => 'display: block; margin-bottom: 6px;',
    ]);
    echo html_writer::select([
        'auto' => get_string('formatautodetect', 'local_rubricgenerator'),
        'weighted' => get_string('formatweighted', 'local_rubricgenerator'),
        'explicit' => get_string('formatexplicit', 'local_rubricgenerator'),
        'guide' => get_string('formatguide', 'local_rubricgenerator'),
    ], 'csvformat', 'auto', false, ['id' => 'csvformat', 'class' => 'custom-select form-control', 'style' => 'max-width: 450px;']);
    echo html_writer::end_div();

    // File Upload.
    echo html_writer::start_div('form-group mb-3');
    echo html_writer::tag('label', '<strong>' . get_string('uploadcsv', 'local_rubricgenerator') . '</strong>', [
        'for' => 'csvfile',
        'style' => 'display: block; margin-bottom: 6px;',
    ]);
    echo html_writer::empty_tag('input', [
        'type' => 'file',
        'name' => 'csvfile',
        'id' => 'csvfile',
        'accept' => '.csv,.txt',
        'class' => 'form-control-file',
        'style' => 'padding: 8px; border: 1px solid #ced4da; border-radius: 4px; width: 100%; max-width: 450px;',
    ]);
    echo html_writer::end_div();

    // OR Separator.
    echo html_writer::div(
        '<span style="background: #fff; padding: 0 10px; color: #6c757d; font-weight: bold; font-size: 0.85em;">' . get_string('orseparator', 'local_rubricgenerator') . '</span>',
        'text-center my-3',
        ['style' => 'text-align: center; position: relative; margin: 25px 0; border-top: 1px solid #dee2e6; line-height: 0.1em;']
    );

    // Paste Textarea.
    echo html_writer::start_div('form-group mb-4');
    echo html_writer::tag('label', '<strong>' . get_string('pastecsv', 'local_rubricgenerator') . '</strong>', [
        'for' => 'csvtext',
        'style' => 'display: block; margin-bottom: 6px;',
    ]);
    echo html_writer::tag('textarea', '', [
        'name' => 'csvtext',
        'id' => 'csvtext',
        'rows' => 7,
        'class' => 'form-control',
        'placeholder' => get_string('pastecsv_placeholder', 'local_rubricgenerator'),
        'style' => 'width: 100%; font-family: monospace; font-size: 0.9em; padding: 12px; border: 1px solid #ced4da; border-radius: 4px;',
    ]);
    echo html_writer::end_div();

    // Submit button.
    echo html_writer::start_div('form-group', ['style' => 'display: flex; gap: 10px; align-items: center;']);
    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => '📥 ' . get_string('importbutton', 'local_rubricgenerator'),
        'class' => 'btn btn-primary',
        'style' => 'background: #0073aa; color: white; padding: 10px 24px; font-weight: bold; font-size: 1.05em; border-radius: 4px; border: none; cursor: pointer;',
    ]);

    $cancelurl = new moodle_url($returnurl);
    echo html_writer::link($cancelurl, get_string('cancel'), ['class' => 'btn btn-secondary', 'style' => 'padding: 10px 20px;']);
    echo html_writer::end_div();

    echo html_writer::end_tag('form');
    echo html_writer::end_div(); // import-rubric-card.
}

/**
 * Extract an existing active grading definition (rubric or marking guide) from a grading area.
 *
 * @param int $areaid The grading area ID.
 * @return array|null Array with 'id', 'name', 'method', 'criteria', or null if none defined.
 */
function local_rubricgenerator_extract_existing_gradingform($areaid) {
    global $DB;

    $manager = get_grading_manager($areaid);
    $activemethod = $manager->get_active_method();

    $method = $activemethod;
    if ($method !== 'rubric' && $method !== 'guide') {
        if ($DB->record_exists('grading_definitions', ['areaid' => $areaid, 'method' => 'guide'])) {
            $method = 'guide';
        } else if ($DB->record_exists('grading_definitions', ['areaid' => $areaid, 'method' => 'rubric'])) {
            $method = 'rubric';
        } else {
            return null;
        }
    }

    $controller = $manager->get_controller($method);
    if (!$controller->is_form_defined()) {
        return null;
    }

    $definition = $controller->get_definition();
    if (!$definition) {
        return null;
    }

    if ($method === 'guide') {
        $guide = [];
        $criteria = $DB->get_records('gradingform_guide_criteria', ['definitionid' => $definition->id], 'sortorder ASC');
        foreach ($criteria as $criterion) {
            $guide[] = [
                'id' => (int)$criterion->id,
                'shortname' => $criterion->shortname,
                'description' => $criterion->description,
                'markers' => $criterion->descriptionmarkers,
                'maxscore' => (float)$criterion->maxscore,
            ];
        }

        return [
            'id' => $definition->id,
            'name' => $definition->name,
            'method' => 'guide',
            'guide' => $guide,
            'criteria' => $guide,
            'hasactiveinstances' => $controller->has_active_instances(),
        ];
    } else {
        $rubric = [];
        $criteria = $DB->get_records('gradingform_rubric_criteria', ['definitionid' => $definition->id], 'sortorder ASC');

        foreach ($criteria as $criterion) {
            $levels = $DB->get_records('gradingform_rubric_levels', ['criterionid' => $criterion->id], 'score DESC');
            $leveldata = [];
            foreach ($levels as $level) {
                $leveldata[] = [
                    'id' => (int)$level->id,
                    'score' => (float)$level->score,
                    'definition' => $level->definition,
                ];
            }
            $rubric[$criterion->description] = $leveldata;
        }

        return [
            'id' => $definition->id,
            'name' => $definition->name,
            'method' => 'rubric',
            'rubric' => $rubric,
            'criteria' => $rubric,
            'hasactiveinstances' => $controller->has_active_instances(),
        ];
    }
}

/**
 * Backward compatibility alias for extract_existing_rubric.
 *
 * @param int $areaid
 * @return array|null
 */
function local_rubricgenerator_extract_existing_rubric($areaid) {
    return local_rubricgenerator_extract_existing_gradingform($areaid);
}

/**
 * Build the AI prompt for conducting a Quality Audit on an existing rubric.
 *
 * @param array $existingrubric The existing rubric criteria.
 * @param array $assignmentcontext Context data including competencies.
 * @return string The prompt to send to AI.
 */
function local_rubricgenerator_build_audit_prompt($existingform, $assignmentcontext) {
    $method = $existingform['method'] ?? 'rubric';
    $isguide = ($method === 'guide');

    if ($isguide) {
        $criteria = $existingform['guide'] ?? ($existingform['criteria'] ?? []);
        $formtext = "CURRENT MARKING GUIDE TO AUDIT:\n";
        foreach ($criteria as $crit) {
            $formtext .= "\nCriterion: {$crit['shortname']} (Max Score: {$crit['maxscore']} pts)\n";
            $formtext .= "  - Description for Students: {$crit['description']}\n";
            $formtext .= "  - Guidance for Markers: {$crit['markers']}\n";
        }
    } else {
        $rubric = $existingform['rubric'] ?? ($existingform['criteria'] ?? $existingform);
        $formtext = "CURRENT RUBRIC TO AUDIT:\n";
        foreach ($rubric as $criterionname => $levels) {
            $formtext .= "\nCriterion: {$criterionname}\n";
            foreach ($levels as $lvl) {
                $formtext .= "  - Score {$lvl['score']}: {$lvl['definition']}\n";
            }
        }
    }

    $prompt = "You are a senior pedagogical assessment specialist and academic curriculum reviewer.
Your task is to conduct a comprehensive, rigorous Quality Audit on an existing grading " . ($isguide ? "marking guide" : "rubric") . " for an assignment.

ASSIGNMENT CONTEXT:
";
    if (!empty($assignmentcontext['description'])) {
        $prompt .= "Description: " . strip_tags($assignmentcontext['description']) . "\n\n";
    }
    if (!empty($assignmentcontext['activity'])) {
        $prompt .= "Instructions: " . strip_tags($assignmentcontext['activity']) . "\n\n";
    }
    $prompt .= "Max Grade: " . $assignmentcontext['maxgrade'] . " points\n\n";

    if (!empty($assignmentcontext['competencies'])) {
        $prompt .= "OFFICIAL LEARNING COMPETENCIES:\n";
        foreach ($assignmentcontext['competencies'] as $comp) {
            $prompt .= "- {$comp['shortname']} ({$comp['idnumber']})" .
                (!empty($comp['description']) ? ": {$comp['description']}" : '') . "\n";
        }
        $prompt .= "\n";
    }

    $prompt .= $formtext . "\n
AUDIT CHECKLIST & INSTRUCTIONS:
Analyze for:
1. VAGUE OR SUBJECTIVE WORDING: Flag descriptors or marker instructions relying on vague terms ('good', 'appropriate') without concrete, observable thresholds.
2. OVERLAPPING CRITERIA: Identify criteria that evaluate the same underlying skills or redundant requirements under different names.
3. PROGRESSION & GRADING CLARITY: Check whether differences between score bands or criteria boundaries represent qualitative developmental milestones.
4. UNASSESSED REQUIREMENTS & COMPETENCIES: Highlight key assignment deliverables or institutional competencies that lack corresponding evaluation.
5. POINT WEIGHTING & BALANCE: Assess whether point weights realistically reflect academic importance.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include markdown fences or explanation outside JSON.
";

    if ($isguide) {
        $prompt .= "Exact structure:
{
    \"quality_score\": 78,
    \"summary\": \"Concise 2-3 sentence overview of the marking guide's strengths and areas needing improvement.\",
    \"findings\": [
        {
            \"type\": \"vague|overlap|progression|alignment|weight\",
            \"severity\": \"warning|info\",
            \"criterion\": \"Criterion Name or 'Overall'\",
            \"message\": \"Detailed diagnostic explanation\",
            \"recommendation\": \"Specific actionable fix\"
        }
    ],
    \"improved_guide\": [
        {
            \"shortname\": \"Criterion Name\",
            \"maxscore\": 25,
            \"description\": \"Improved, concrete description for students\",
            \"markers\": \"Rigorous, actionable guidance for markers with clear threshold indicators\"
        }
    ]
}

Conduct the quality audit now:";
    } else {
        $prompt .= "Exact structure:
{
    \"quality_score\": 78,
    \"summary\": \"Concise 2-3 sentence overview of the rubric's strengths and areas needing improvement.\",
    \"findings\": [
        {
            \"type\": \"vague|overlap|progression|alignment|weight\",
            \"severity\": \"warning|info\",
            \"criterion\": \"Criterion Name or 'Overall'\",
            \"message\": \"Detailed diagnostic explanation\",
            \"recommendation\": \"Specific actionable fix\"
        }
    ],
    \"improved_rubric\": {
        \"Criterion Name\": [
            {\"score\": 25, \"definition\": \"Improved, concrete, observable descriptor\"},
            {\"score\": 18, \"definition\": \"Clear developmental progression\"},
            {\"score\": 0, \"definition\": \"Not demonstrated / Unsatisfactory\"}
        ]
    }
}

Conduct the quality audit now:";
    }

    return $prompt;
}

/**
 * Parse the AI audit JSON response.
 *
 * @param string $responsetext Raw response from AI.
 * @return array|null Parsed audit data or null on error.
 */
function local_rubricgenerator_parse_audit_response($responsetext) {
    $jsontext = $responsetext;
    if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $responsetext, $matches)) {
        $jsontext = $matches[1];
    }
    if (preg_match('/\{[\s\S]*\}/', $jsontext, $matches)) {
        $jsontext = $matches[0];
    }

    $data = json_decode($jsontext, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        debugging('Failed to parse AI audit response as JSON: ' . json_last_error_msg(), DEBUG_DEVELOPER);
        return null;
    }

    if (!isset($data['quality_score']) || !isset($data['findings'])) {
        debugging('Invalid audit response: missing quality_score or findings.', DEBUG_DEVELOPER);
        return null;
    }

    return $data;
}

/**
 * Run Quality Audit using Moodle Core AI.
 *
 * @param int $contextid Context ID.
 * @param string $prompt Audit prompt.
 * @return array|null Parsed audit results.
 */
function local_rubricgenerator_run_audit_with_ai($contextid, $prompt) {
    global $USER;

    try {
        if (class_exists('\\local_aihub\\ai') && method_exists('\\local_aihub\\ai', 'generate_text')) {
            $aihub_result = \local_aihub\ai::generate_text('', $prompt, true, 'local_rubricgenerator', 'Audit Rubric');
            if (empty($aihub_result['success'])) {
                $error = $aihub_result['message'] ?? 'Unknown error';
                debugging("AI Hub audit failed: {$error}", DEBUG_DEVELOPER);
                return null;
            }
            $generatedtext = $aihub_result['data'] ?? '';
        } else {
            if (!class_exists('\\core_ai\\manager')) {
                debugging('Moodle Core AI subsystem not available. Requires Moodle 4.5+.', DEBUG_DEVELOPER);
                return null;
            }

            $action = new \core_ai\aiactions\generate_text(
                contextid: $contextid,
                userid: $USER->id,
                prompttext: $prompt
            );

            $manager = \core\di::get(\core_ai\manager::class);
            $response = $manager->process_action($action);

            if (!$response->get_success()) {
                $errorcode = $response->get_errorcode();
                $errormessage = $response->get_errormessage();
                debugging("AI audit failed: [{$errorcode}] {$errormessage}", DEBUG_DEVELOPER);
                return null;
            }

            $responsedata = $response->get_response_data();
            $generatedtext = $responsedata['generatedcontent'] ?? '';
        }

        if (empty($generatedtext)) {
            debugging('AI returned empty audit response.', DEBUG_DEVELOPER);
            return null;
        }

        return local_rubricgenerator_parse_audit_response($generatedtext);
    } catch (\Throwable $e) {
        debugging('AI audit exception: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return null;
    }
}

/**
 * Display the Rubric Quality Audit Dashboard.
 *
 * @param array $existingdata Existing rubric data.
 * @param array $assignmentcontext Assignment context data.
 * @param int $areaid Grading area ID.
 * @param int $contextid Context ID.
 * @param string $returnurl Return URL.
 * @param array|null $auditresult Audit results from AI.
 */
function local_rubricgenerator_display_audit_dashboard($existingdata, $assignmentcontext, $areaid, $contextid, $returnurl, $auditresult = null) {
    $pageurl = new moodle_url('/local/rubricgenerator/generate.php', [
        'areaid' => $areaid,
        'contextid' => $contextid,
        'returnurl' => $returnurl,
        'mode' => 'audit',
    ]);

    $ismarkingguide = (($existingdata['method'] ?? '') === 'guide');
    if ($ismarkingguide) {
        $guide = $existingdata['guide'] ?? [];
        $numcriteria = count($guide);
        $totalpoints = 0;
        foreach ($guide as $crit) {
            $totalpoints += (float)($crit['maxscore'] ?? 0);
        }
        $activeheading = '📋 ' . get_string('currentactive_guide', 'local_rubricgenerator');
    } else {
        $rubric = $existingdata['rubric'] ?? [];
        $numcriteria = count($rubric);
        $totalpoints = 0;
        foreach ($rubric as $levels) {
            $maxscore = 0;
            foreach ($levels as $lvl) {
                if ($lvl['score'] > $maxscore) {
                    $maxscore = $lvl['score'];
                }
            }
            $totalpoints += $maxscore;
        }
        $activeheading = '📋 ' . get_string('currentactive_rubric', 'local_rubricgenerator');
    }

    echo html_writer::start_div('audit-dashboard-card', [
        'style' => 'background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px; padding: 25px; margin-top: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);',
    ]);

    echo html_writer::tag('h3', '🔍 ' . get_string('auditheading', 'local_rubricgenerator'), ['style' => 'margin-top: 0; color: #0073aa;']);
    echo html_writer::tag('p', get_string('auditdesc', 'local_rubricgenerator'), ['class' => 'text-muted', 'style' => 'font-size: 1.05em; margin-bottom: 20px;']);

    // Active Rubric/Guide Summary Box.
    echo html_writer::start_div('active-rubric-summary', [
        'style' => 'background: #f8f9fa; border: 1px solid #e9ecef; border-left: 4px solid #0073aa; border-radius: 6px; padding: 15px 20px; margin-bottom: 25px;',
    ]);
    echo html_writer::tag('h4', $activeheading, ['style' => 'margin: 0 0 10px 0; font-size: 1.15em;']);
    echo html_writer::start_div('', ['style' => 'display: flex; gap: 20px; flex-wrap: wrap; color: #495057; font-size: 0.95em;']);
    echo html_writer::tag('span', '<strong>' . get_string('criterion', 'local_rubricgenerator') . ':</strong> ' . $numcriteria);
    echo html_writer::tag('span', '<strong>' . get_string('totalpoints', 'local_rubricgenerator') . ':</strong> ' . $totalpoints . ' ' . get_string('points', 'local_rubricgenerator'));
    echo html_writer::tag('span', '<strong>' . get_string('maxgrade', 'local_rubricgenerator') . ':</strong> ' . $assignmentcontext['maxgrade'] . ' ' . get_string('points', 'local_rubricgenerator'));
    echo html_writer::end_div();

    // Trigger Audit Form.
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => $pageurl->out(false),
        'style' => 'margin-top: 15px;',
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'runaudit']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'mode', 'value' => 'audit']);

    echo html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => '🚀 ' . get_string('runaudit_btn', 'local_rubricgenerator'),
        'class' => 'btn btn-primary',
        'style' => 'background: #0073aa; color: white; padding: 10px 24px; font-weight: bold; font-size: 1.05em; border-radius: 4px; border: none; cursor: pointer;',
    ]);
    echo html_writer::end_tag('form');
    echo html_writer::end_div(); // active-rubric-summary.

    // If Audit Results are available, display them!
    if (!empty($auditresult)) {
        $score = (int)($auditresult['quality_score'] ?? 75);
        $scorecolor = ($score >= 80) ? '#28a745' : (($score >= 60) ? '#ffc107' : '#dc3545');
        $scorebg = ($score >= 80) ? '#d4edda' : (($score >= 60) ? '#fff3cd' : '#f8d7da');

        echo html_writer::start_div('audit-results-card', [
            'style' => "border: 1px solid {$scorecolor}; border-radius: 8px; padding: 25px; margin-top: 25px; background: #ffffff; box-shadow: 0 4px 6px rgba(0,0,0,0.05);",
        ]);

        // Score header.
        echo html_writer::start_div('', ['style' => 'display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;']);
        echo html_writer::start_div();
        echo html_writer::tag('h4', '📊 ' . get_string('findings_heading', 'local_rubricgenerator'), ['style' => 'margin: 0 0 5px 0; color: #212529;']);
        if (!empty($auditresult['summary'])) {
            echo html_writer::tag('p', s($auditresult['summary']), ['style' => 'color: #555; margin: 0; font-size: 1em; max-width: 800px;']);
        }
        echo html_writer::end_div();

        // Score pill.
        echo html_writer::start_div('', [
            'style' => "background: {$scorebg}; border: 1px solid {$scorecolor}; border-radius: 8px; padding: 12px 20px; text-align: center; min-width: 140px;",
        ]);
        echo html_writer::tag('div', get_string('quality_score', 'local_rubricgenerator'), ['style' => 'font-size: 0.85em; font-weight: bold; text-transform: uppercase; color: #495057;']);
        echo html_writer::tag('div', "{$score} / 100", ['style' => "font-size: 1.8em; font-weight: bold; color: {$scorecolor}; line-height: 1.2;"]);
        echo html_writer::end_div();
        echo html_writer::end_div();

        // Findings list.
        $findings = $auditresult['findings'] ?? [];
        if (!empty($findings)) {
            echo html_writer::start_div('findings-container', ['style' => 'display: flex; flex-direction: column; gap: 15px; margin-bottom: 25px;']);

            foreach ($findings as $finding) {
                $sev = strtolower($finding['severity'] ?? 'warning');
                $iswarn = ($sev === 'warning' || $sev === 'danger');
                $bordercolor = $iswarn ? '#ffc107' : '#17a2b8';
                $badgecolor = $iswarn ? '#856404' : '#0c5460';
                $badgebg = $iswarn ? '#fff3cd' : '#d1ecf1';
                $badgelabel = $iswarn ? get_string('severity_warning', 'local_rubricgenerator') : get_string('severity_info', 'local_rubricgenerator');

                $ftype = strtolower($finding['type'] ?? 'other');
                $typelabel = match($ftype) {
                    'vague', 'subjective' => get_string('finding_vague', 'local_rubricgenerator'),
                    'overlap' => get_string('finding_overlap', 'local_rubricgenerator'),
                    'progression' => get_string('finding_progression', 'local_rubricgenerator'),
                    'alignment' => get_string('finding_alignment', 'local_rubricgenerator'),
                    'weight' => get_string('finding_weight', 'local_rubricgenerator'),
                    default => ucfirst($ftype),
                };

                echo html_writer::start_div('finding-card', [
                    'style' => "background: #fdfdfe; border: 1px solid #dee2e6; border-left: 5px solid {$bordercolor}; border-radius: 6px; padding: 15px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);",
                ]);

                // Header row of finding.
                echo html_writer::start_div('', ['style' => 'display: flex; gap: 10px; align-items: center; margin-bottom: 8px; flex-wrap: wrap;']);
                echo html_writer::tag('span', $badgelabel, [
                    'style' => "background: {$badgebg}; color: {$badgecolor}; font-size: 0.8em; font-weight: bold; padding: 3px 10px; border-radius: 12px;",
                ]);
                echo html_writer::tag('span', '• ' . $typelabel, [
                    'style' => 'font-weight: 600; color: #495057; font-size: 0.9em;',
                ]);
                if (!empty($finding['criterion'])) {
                    echo html_writer::tag('span', '— <em>' . s($finding['criterion']) . '</em>', ['style' => 'color: #6c757d; font-size: 0.9em;']);
                }
                echo html_writer::end_div();

                // Message.
                if (!empty($finding['message'])) {
                    echo html_writer::tag('p', s($finding['message']), ['style' => 'margin: 0 0 10px 0; color: #333; line-height: 1.4; font-size: 0.95em;']);
                }

                // Recommendation box.
                if (!empty($finding['recommendation'])) {
                    echo html_writer::start_div('recommendation-box', [
                        'style' => 'background: #f8f9fa; border: 1px dashed #ced4da; border-radius: 4px; padding: 10px 12px; font-size: 0.9em; color: #212529;',
                    ]);
                    echo html_writer::tag('strong', '💡 ' . get_string('recommendation', 'local_rubricgenerator') . ': ');
                    echo html_writer::tag('span', s($finding['recommendation']));
                    echo html_writer::end_div();
                }

                echo html_writer::end_div(); // finding-card.
            }

            echo html_writer::end_div(); // findings-container.
        } else {
            echo html_writer::div('✅ ' . get_string('nofindings', 'local_rubricgenerator'), 'alert alert-success');
        }

        // Granular Criterion Diff View & Selection (Milestone 4).
        $hasimprovedguide = !empty($auditresult['improved_guide']);
        $hasimprovedrubric = !empty($auditresult['improved_rubric']);

        if ($hasimprovedguide || $hasimprovedrubric) {
            echo html_writer::start_div('diff-section', [
                'style' => 'background: #fdfdfe; border: 2px solid #0073aa; border-radius: 8px; padding: 25px; margin-top: 30px; box-shadow: 0 4px 8px rgba(0,0,0,0.06);',
            ]);

            echo html_writer::tag('h4', '✨ ' . get_string('apply_improvements', 'local_rubricgenerator'), [
                'style' => 'color: #0073aa; margin-top: 0; margin-bottom: 8px; font-size: 1.25em;',
            ]);
            echo html_writer::tag('p', 'Review the AI-proposed enhancements below. Select which criteria you want to accept and merge into your assignment.', [
                'style' => 'color: #495057; font-size: 0.95em; margin-bottom: 20px;',
            ]);

            // Toolbar with Select All / Deselect All.
            echo html_writer::start_div('diff-toolbar', [
                'style' => 'display: flex; gap: 10px; margin-bottom: 20px; align-items: center;',
            ]);
            echo html_writer::tag('button', '✓ ' . get_string('select_all', 'local_rubricgenerator'), [
                'type' => 'button',
                'class' => 'btn btn-sm btn-outline-primary',
                'onclick' => "document.querySelectorAll('.criterion-select-checkbox').forEach(function(c){c.checked=true;});",
                'style' => 'font-weight: 500;',
            ]);
            echo html_writer::tag('button', '✗ ' . get_string('deselect_all', 'local_rubricgenerator'), [
                'type' => 'button',
                'class' => 'btn btn-sm btn-outline-secondary',
                'onclick' => "document.querySelectorAll('.criterion-select-checkbox').forEach(function(c){c.checked=false;});",
                'style' => 'font-weight: 500;',
            ]);
            echo html_writer::end_div();

            // Form submitting to applyaudit.
            echo html_writer::start_tag('form', [
                'method' => 'post',
                'action' => $pageurl->out(false),
            ]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'applyaudit']);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'areaid', 'value' => $areaid]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'contextid', 'value' => $contextid]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'returnurl', 'value' => $returnurl]);

            if ($hasimprovedguide) {
                echo html_writer::empty_tag('input', [
                    'type' => 'hidden',
                    'name' => 'guidejson',
                    'value' => json_encode(['method' => 'guide', 'criteria' => $auditresult['improved_guide']]),
                ]);

                // Render Marking Guide Diff Cards.
                $existingguide = $existingdata['guide'] ?? [];
                $existingbyname = [];
                foreach ($existingguide as $ecrit) {
                    $existingbyname[$ecrit['shortname']] = $ecrit;
                }

                echo html_writer::start_div('diff-cards-container', ['style' => 'display: flex; flex-direction: column; gap: 18px; margin-bottom: 25px;']);

                foreach ($auditresult['improved_guide'] as $icrit) {
                    $cname = $icrit['shortname'];
                    $curcrit = $existingbyname[$cname] ?? null;

                    $statusbadge = '';
                    if (!$curcrit) {
                        $statusbadge = '<span class="badge bg-success" style="background:#28a745; color:#fff; padding:4px 10px; border-radius:12px; font-size:0.8em; font-weight:600;">' . get_string('diff_added', 'local_rubricgenerator') . '</span>';
                    } else {
                        $isdiff = ($curcrit['maxscore'] != $icrit['maxscore'] || trim($curcrit['description']) !== trim($icrit['description']) || trim($curcrit['markers']) !== trim($icrit['markers']));
                        if ($isdiff) {
                            $statusbadge = '<span class="badge bg-primary" style="background:#0073aa; color:#fff; padding:4px 10px; border-radius:12px; font-size:0.8em; font-weight:600;">' . get_string('diff_modified', 'local_rubricgenerator') . '</span>';
                        } else {
                            $statusbadge = '<span class="badge bg-secondary" style="background:#6c757d; color:#fff; padding:4px 10px; border-radius:12px; font-size:0.8em; font-weight:600;">' . get_string('diff_unchanged', 'local_rubricgenerator') . '</span>';
                        }
                    }

                    echo html_writer::start_div('diff-card', [
                        'style' => 'background: #fff; border: 1px solid #ced4da; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04);',
                    ]);

                    // Card header with checkbox.
                    echo html_writer::start_div('diff-card-header', [
                        'style' => 'background: #f8f9fa; border-bottom: 1px solid #dee2e6; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;',
                    ]);
                    echo html_writer::start_tag('label', ['style' => 'display: flex; align-items: center; gap: 10px; margin: 0; cursor: pointer; font-size: 1.05em; font-weight: bold; color: #212529;']);
                    echo html_writer::empty_tag('input', [
                        'type' => 'checkbox',
                        'name' => 'selected_criteria[]',
                        'value' => $cname,
                        'class' => 'criterion-select-checkbox',
                        'checked' => 'checked',
                        'style' => 'width: 18px; height: 18px; cursor: pointer;',
                    ]);
                    echo html_writer::tag('span', s($cname));
                    echo html_writer::end_tag('label');
                    echo html_writer::tag('div', $statusbadge);
                    echo html_writer::end_div();

                    // Two columns comparison.
                    echo html_writer::start_div('diff-card-body', [
                        'style' => 'display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding: 16px;',
                    ]);

                    // Left: Current in Moodle.
                    echo html_writer::start_div('diff-col-current', [
                        'style' => 'background: #fcfcfc; border: 1px solid #e9ecef; border-radius: 6px; padding: 14px;',
                    ]);
                    echo html_writer::tag('h6', '⬅️ ' . get_string('diff_current', 'local_rubricgenerator'), [
                        'style' => 'color: #6c757d; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #dee2e6; padding-bottom: 6px;',
                    ]);
                    if ($curcrit) {
                        echo html_writer::tag('div', '<strong>' . get_string('maxscore', 'local_rubricgenerator') . ':</strong> ' . $curcrit['maxscore'] . ' pts', ['style' => 'margin-bottom: 8px; color: #495057; font-size: 0.9em;']);
                        echo html_writer::tag('div', '<strong>' . get_string('student_description', 'local_rubricgenerator') . ':</strong> ' . s($curcrit['description']), ['style' => 'margin-bottom: 8px; color: #333; font-size: 0.9em; line-height: 1.4;']);
                        echo html_writer::tag('div', '<strong>' . get_string('marker_guidance', 'local_rubricgenerator') . ':</strong> ' . s($curcrit['markers']), ['style' => 'color: #495057; font-size: 0.9em; line-height: 1.4;']);
                    } else {
                        echo html_writer::tag('em', '(' . get_string('diff_added', 'local_rubricgenerator') . ')', ['style' => 'color: #999; font-size: 0.9em;']);
                    }
                    echo html_writer::end_div();

                    // Right: Proposed AI Improvement.
                    echo html_writer::start_div('diff-col-proposed', [
                        'style' => 'background: #eef7ff; border: 1px solid #b6d4fe; border-radius: 6px; padding: 14px;',
                    ]);
                    echo html_writer::tag('h6', '✨ ' . get_string('diff_proposed', 'local_rubricgenerator'), [
                        'style' => 'color: #0056b3; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #b6d4fe; padding-bottom: 6px;',
                    ]);
                    echo html_writer::tag('div', '<strong>' . get_string('maxscore', 'local_rubricgenerator') . ':</strong> ' . $icrit['maxscore'] . ' pts', ['style' => 'margin-bottom: 8px; color: #0056b3; font-size: 0.9em;']);
                    echo html_writer::tag('div', '<strong>' . get_string('student_description', 'local_rubricgenerator') . ':</strong> ' . s($icrit['description']), ['style' => 'margin-bottom: 8px; color: #212529; font-size: 0.9em; line-height: 1.4;']);
                    echo html_writer::tag('div', '<strong>' . get_string('marker_guidance', 'local_rubricgenerator') . ':</strong> ' . s($icrit['markers']), ['style' => 'color: #212529; font-size: 0.9em; line-height: 1.4;']);
                    echo html_writer::end_div();

                    echo html_writer::end_div(); // diff-card-body.
                    echo html_writer::end_div(); // diff-card.
                }

                echo html_writer::end_div(); // diff-cards-container.
            } else {
                echo html_writer::empty_tag('input', [
                    'type' => 'hidden',
                    'name' => 'rubricjson',
                    'value' => json_encode($auditresult['improved_rubric']),
                ]);

                // Render Rubric Diff Cards.
                $existingrubric = $existingdata['rubric'] ?? [];

                echo html_writer::start_div('diff-cards-container', ['style' => 'display: flex; flex-direction: column; gap: 18px; margin-bottom: 25px;']);

                foreach ($auditresult['improved_rubric'] as $cname => $levels) {
                    $curlevels = $existingrubric[$cname] ?? null;

                    $statusbadge = '';
                    if (!$curlevels) {
                        $statusbadge = '<span class="badge bg-success" style="background:#28a745; color:#fff; padding:4px 10px; border-radius:12px; font-size:0.8em; font-weight:600;">' . get_string('diff_added', 'local_rubricgenerator') . '</span>';
                    } else {
                        $statusbadge = '<span class="badge bg-primary" style="background:#0073aa; color:#fff; padding:4px 10px; border-radius:12px; font-size:0.8em; font-weight:600;">' . get_string('diff_modified', 'local_rubricgenerator') . '</span>';
                    }

                    echo html_writer::start_div('diff-card', [
                        'style' => 'background: #fff; border: 1px solid #ced4da; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04);',
                    ]);

                    // Card header with checkbox.
                    echo html_writer::start_div('diff-card-header', [
                        'style' => 'background: #f8f9fa; border-bottom: 1px solid #dee2e6; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;',
                    ]);
                    echo html_writer::start_tag('label', ['style' => 'display: flex; align-items: center; gap: 10px; margin: 0; cursor: pointer; font-size: 1.05em; font-weight: bold; color: #212529;']);
                    echo html_writer::empty_tag('input', [
                        'type' => 'checkbox',
                        'name' => 'selected_criteria[]',
                        'value' => $cname,
                        'class' => 'criterion-select-checkbox',
                        'checked' => 'checked',
                        'style' => 'width: 18px; height: 18px; cursor: pointer;',
                    ]);
                    echo html_writer::tag('span', s($cname));
                    echo html_writer::end_tag('label');
                    echo html_writer::tag('div', $statusbadge);
                    echo html_writer::end_div();

                    // Two columns comparison.
                    echo html_writer::start_div('diff-card-body', [
                        'style' => 'display: grid; grid-template-columns: 1fr 1fr; gap: 16px; padding: 16px;',
                    ]);

                    // Left: Current in Moodle.
                    echo html_writer::start_div('diff-col-current', [
                        'style' => 'background: #fcfcfc; border: 1px solid #e9ecef; border-radius: 6px; padding: 14px;',
                    ]);
                    echo html_writer::tag('h6', '⬅️ ' . get_string('diff_current', 'local_rubricgenerator'), [
                        'style' => 'color: #6c757d; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #dee2e6; padding-bottom: 6px;',
                    ]);
                    if ($curlevels) {
                        foreach ($curlevels as $lvl) {
                            echo html_writer::start_div('', ['style' => 'margin-bottom: 8px; font-size: 0.9em;']);
                            echo html_writer::tag('strong', $lvl['score'] . ' ' . get_string('points', 'local_rubricgenerator') . ': ', ['style' => 'color: #495057;']);
                            echo html_writer::tag('span', s($lvl['definition']), ['style' => 'color: #333; line-height: 1.3;']);
                            echo html_writer::end_div();
                        }
                    } else {
                        echo html_writer::tag('em', '(' . get_string('diff_added', 'local_rubricgenerator') . ')', ['style' => 'color: #999; font-size: 0.9em;']);
                    }
                    echo html_writer::end_div();

                    // Right: Proposed AI Improvement.
                    echo html_writer::start_div('diff-col-proposed', [
                        'style' => 'background: #eef7ff; border: 1px solid #b6d4fe; border-radius: 6px; padding: 14px;',
                    ]);
                    echo html_writer::tag('h6', '✨ ' . get_string('diff_proposed', 'local_rubricgenerator'), [
                        'style' => 'color: #0056b3; font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #b6d4fe; padding-bottom: 6px;',
                    ]);
                    foreach ($levels as $lvl) {
                        echo html_writer::start_div('', ['style' => 'margin-bottom: 8px; font-size: 0.9em;']);
                        echo html_writer::tag('strong', $lvl['score'] . ' ' . get_string('points', 'local_rubricgenerator') . ': ', ['style' => 'color: #0056b3;']);
                        echo html_writer::tag('span', s($lvl['definition']), ['style' => 'color: #212529; line-height: 1.3;']);
                        echo html_writer::end_div();
                    }
                    echo html_writer::end_div();

                    echo html_writer::end_div(); // diff-card-body.
                    echo html_writer::end_div(); // diff-card.
                }

                echo html_writer::end_div(); // diff-cards-container.
            }

            // Submit Button.
            echo html_writer::empty_tag('input', [
                'type' => 'submit',
                'value' => '✨ ' . get_string('apply_selected', 'local_rubricgenerator'),
                'class' => 'btn btn-success',
                'style' => 'background: #28a745; color: white; padding: 12px 28px; font-weight: bold; border-radius: 4px; font-size: 1.05em; border: none; cursor: pointer; box-shadow: 0 2px 4px rgba(40,167,69,0.3);',
            ]);

            echo html_writer::end_tag('form');
            echo html_writer::end_div(); // diff-section.
        }

        echo html_writer::end_div(); // audit-results-card.
    }

    echo html_writer::end_div(); // audit-dashboard-card.
}

