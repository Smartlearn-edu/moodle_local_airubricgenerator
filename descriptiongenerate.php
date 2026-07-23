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
 * Main page for AI-powered assignment description generation.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->dirroot . '/local/rubricgenerator/description_form.php');
require_once($CFG->dirroot . '/local/rubricgenerator/lib.php');

$cmid       = required_param('cmid', PARAM_INT);
$returnurl  = required_param('returnurl', PARAM_LOCALURL);

$cm      = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
$context = context_module::instance($cm->id);
$course  = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

require_login($course, true, $cm);
require_capability('mod/assign:addinstance', $context);

$PAGE->set_cm($cm);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/rubricgenerator/descriptiongenerate.php', [
    'cmid' => $cmid,
    'returnurl' => $returnurl,
]));
$PAGE->set_title(get_string('descgen_pagetitle', 'local_rubricgenerator'));
$PAGE->set_heading($course->fullname);

// Get course sections and activities.
$sections = local_rubricgenerator_get_course_sections($course->id);

// Get assignment data.
$assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('descgen_heading', 'local_rubricgenerator'));

// Display current assignment info.
echo html_writer::start_div('assignment-info', ['style' => 'margin:20px 0;padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #dee2e6;']);
echo html_writer::tag('h4', get_string('descgen_currentassignment', 'local_rubricgenerator'), ['style' => 'margin:0 0 10px 0;color:#495057;']);
echo html_writer::tag('p', '<strong>' . get_string('descgen_assignmentname', 'local_rubricgenerator') . ':</strong> ' . format_string($assign->name), ['style' => 'margin:5px 0;']);
echo html_writer::tag('p', '<strong>' . get_string('descgen_coursename', 'local_rubricgenerator') . ':</strong> ' . format_string($course->fullname), ['style' => 'margin:5px 0;']);
echo html_writer::tag('p', '<strong>' . get_string('descgen_sectioncount', 'local_rubricgenerator') . ':</strong> ' . count($sections), ['style' => 'margin:5px 0;']);
echo html_writer::end_div();

// Display course structure preview.
echo html_writer::start_div('course-structure-preview', ['style' => 'margin:20px 0;padding:15px;background:#e3f2fd;border-radius:8px;border:1px solid #90caf9;']);
echo html_writer::tag('h4', get_string('descgen_coursestructure', 'local_rubricgenerator'), ['style' => 'margin:0 0 10px 0;color:#1565c0;']);
echo html_writer::tag('p', get_string('descgen_coursestructure_desc', 'local_rubricgenerator'), ['style' => 'margin:0 0 10px 0;color:#1976d2;font-size:0.9em;']);

if (!empty($sections)) {
    echo html_writer::start_tag('ul', ['style' => 'list-style:none;padding:0;margin:0;max-height:300px;overflow-y:auto;']);
    foreach ($sections as $sectionnum => $sectiondata) {
        $icon = '📁';
        $activitycount = count($sectiondata['activities']);
        echo html_writer::start_tag('li', ['style' => 'padding:8px 10px;background:#fff;margin:5px 0;border-radius:4px;border-left:3px solid #1976d2;']);
        echo html_writer::tag('strong', $icon . ' ' . $sectiondata['name']);
        echo html_writer::tag('span', ' (' . $activitycount . ' ' . get_string('descgen_activities', 'local_rubricgenerator') . ')', ['style' => 'color:#666;']);

        if ($activitycount > 0 && $activitycount <= 5) {
            echo html_writer::start_tag('ul', ['style' => 'list-style:disc;margin:5px 0 0 20px;padding:0;']);
            foreach ($sectiondata['activities'] as $activity) {
                echo html_writer::tag('li', format_string($activity['name']), ['style' => 'font-size:0.9em;color:#555;']);
            }
            echo html_writer::end_tag('ul');
        } else if ($activitycount > 5) {
            echo html_writer::start_tag('ul', ['style' => 'list-style:disc;margin:5px 0 0 20px;padding:0;']);
            $shown = 0;
            foreach ($sectiondata['activities'] as $activity) {
                if ($shown >= 3) {
                    echo html_writer::tag('li', '... ' . get_string('descgen_andmore', 'local_rubricgenerator', ($activitycount - 3)), ['style' => 'font-size:0.9em;color:#999;font-style:italic;']);
                    break;
                }
                echo html_writer::tag('li', format_string($activity['name']), ['style' => 'font-size:0.9em;color:#555;']);
                $shown++;
            }
            echo html_writer::end_tag('ul');
        }
        echo html_writer::end_tag('li');
    }
    echo html_writer::end_tag('ul');
} else {
    echo html_writer::tag('p', get_string('descgen_nosections', 'local_rubricgenerator'), ['style' => 'color:#666;font-style:italic;']);
}
echo html_writer::end_div();

// Handle actions.
$action = optional_param('action', '', PARAM_ALPHA);
$generateddesc = optional_param('generateddesc', '', PARAM_RAW);

// Initialize form.
$mform = new description_form(null, ['sections' => $sections]);
$mform->set_data([
    'cmid' => $cmid,
    'returnurl' => $returnurl,
]);

// Handle "Apply to Assignment" action.
if ($action === 'apply' && !empty($generateddesc)) {
    require_sesskey();

    // Update the assignment's intro field.
    $assign->intro = clean_param($generateddesc, PARAM_CLEANHTML);
    $assign->introformat = FORMAT_HTML;
    $assign->timemodified = time();
    $DB->update_record('assign', $assign);

    // Trigger event or notification if needed.
    echo $OUTPUT->notification(get_string('descgen_applied_success', 'local_rubricgenerator'), 'success');
    echo html_writer::script(
        "setTimeout(function(){ window.location.href = '" . $returnurl . "'; }, 2000);"
    );
    echo $OUTPUT->footer();
    exit;
}

// Handle form submission (Generate).
if ($formdata = $mform->get_data()) {
    // Build course content based on mode.
    $coursecontent = local_rubricgenerator_build_course_content($course, $sections, $formdata);

    // Build the AI prompt.
    $prompt = local_rubricgenerator_build_description_prompt($coursecontent, $assign, $formdata);

    // Generate with AI.
    $description = local_rubricgenerator_generate_description_with_ai($context->id, $prompt);

    if ($description) {
        // Show the generated description.
        echo html_writer::start_div('generated-description', ['style' => 'margin:20px 0;padding:20px;background:#e8f5e9;border-radius:8px;border:1px solid #81c784;']);
        echo html_writer::tag('h3', get_string('descgen_result_heading', 'local_rubricgenerator'), ['style' => 'margin:0 0 15px 0;color:#2e7d32;']);

        // Description preview.
        echo html_writer::start_div('description-preview', ['style' => 'background:#fff;padding:15px;border-radius:6px;border:1px solid #c8e6c9;margin-bottom:15px;']);
        echo format_text($description, FORMAT_HTML);
        echo html_writer::end_div();

        // Action buttons.
        echo html_writer::start_div('action-buttons', ['style' => 'display:flex;gap:10px;flex-wrap:wrap;']);

        // Apply to Assignment button.
        $applyurl = new moodle_url('/local/rubricgenerator/descriptiongenerate.php', [
            'cmid' => $cmid,
            'returnurl' => $returnurl,
            'action' => 'apply',
            'generateddesc' => $description,
            'sesskey' => sesskey(),
        ]);
        echo html_writer::link($applyurl, get_string('descgen_apply', 'local_rubricgenerator'), [
            'class' => 'btn btn-primary',
            'style' => 'background:#2e7d32;border-color:#2e7d32;',
        ]);

        // Copy to clipboard button using Moodle's core AMD module.
        echo html_writer::tag('textarea', htmlspecialchars($description, ENT_QUOTES, 'UTF-8'), [
            'id' => 'raw-description-content',
            'class' => 'd-none hidden',
            'style' => 'display:none;',
        ]);

        echo html_writer::tag('button', get_string('descgen_copy', 'local_rubricgenerator'), [
            'class' => 'btn btn-secondary',
            'id' => 'copy-desc-btn',
            'data-action' => 'copytoclipboard',
            'data-clipboard-target' => '#raw-description-content',
            'data-clipboard-success-message' => get_string('descgen_copied', 'local_rubricgenerator'),
        ]);
        $PAGE->requires->js_call_amd('core/copy_to_clipboard', 'init', ['#copy-desc-btn']);

        // Generate again button.
        echo html_writer::link(
            new moodle_url('/local/rubricgenerator/descriptiongenerate.php', ['cmid' => $cmid, 'returnurl' => $returnurl]),
            get_string('descgen_regenerate', 'local_rubricgenerator'),
            ['class' => 'btn btn-outline-secondary']
        );

        // Cancel button.
        echo html_writer::link($returnurl, get_string('cancel'), ['class' => 'btn btn-outline-danger']);

        echo html_writer::end_div();
        echo html_writer::end_div();
    } else {
        echo $OUTPUT->notification(get_string('descgen_error', 'local_rubricgenerator'), 'error');
        $mform->display();
    }
} else if ($mform->is_cancelled()) {
    redirect($returnurl);
} else {
    // Display the form.
    $mform->display();
}

echo $OUTPUT->footer();

// ============================================================================
// HELPER FUNCTIONS
// ============================================================================

/**
 * Get course sections with their activities.
 *
 * @param int $courseid Course ID.
 * @return array Sections with activities.
 */
function local_rubricgenerator_get_course_sections($courseid) {
    global $DB;

    $sections = [];
    $modinfo = get_fast_modinfo($courseid);

    // Preload all module intros by module type.
    $modinstances = [];
    foreach ($modinfo->get_section_info_all() as $sectioninfo) {
        $sectionnum = $sectioninfo->section;
        if (isset($modinfo->sections[$sectionnum])) {
            foreach ($modinfo->sections[$sectionnum] as $cmid) {
                $cm = $modinfo->cms[$cmid];
                if ($cm->visible && !$cm->deletioninprogress) {
                    $modinstances[$cm->modname][] = $cm->instance;
                }
            }
        }
    }
    
    $modintros = [];
    foreach ($modinstances as $modname => $instanceids) {
        try {
            $records = $DB->get_records_list($modname, 'id', $instanceids, '', 'id, intro');
            foreach ($records as $rec) {
                $modintros[$modname][$rec->id] = $rec->intro;
            }
        } catch (dml_exception $e) {
            // Module might not have intro.
        }
    }

    foreach ($modinfo->get_section_info_all() as $sectioninfo) {
        $sectionnum = $sectioninfo->section;

        // Get section name.
        $sectionname = get_section_name($courseid, $sectionnum);
        if (empty($sectionname) || $sectionname === (string)$sectionnum) {
            $sectionname = get_string('section') . ' ' . $sectionnum;
        }

        // Get section summary from sectioninfo (no DB query needed).
        $sectionsummary = '';
        if (!empty($sectioninfo->summary)) {
            $sectionsummary = strip_tags($sectioninfo->summary);
        }

        // Get activities in this section.
        $activities = [];
        if (isset($modinfo->sections[$sectionnum])) {
            foreach ($modinfo->sections[$sectionnum] as $cmid) {
                $cm = $modinfo->cms[$cmid];
                if ($cm->visible && !$cm->deletioninprogress) {
                    $activitydesc = '';
                    if (!empty($modintros[$cm->modname][$cm->instance])) {
                        $activitydesc = strip_tags($modintros[$cm->modname][$cm->instance]);
                        // Truncate if too long.
                        if (strlen($activitydesc) > 300) {
                            $activitydesc = substr($activitydesc, 0, 300) . '...';
                        }
                    }

                    $activities[] = [
                        'name' => $cm->name,
                        'type' => $cm->modname,
                        'description' => $activitydesc,
                    ];
                }
            }
        }

        $sections[$sectionnum] = [
            'name' => $sectionname,
            'summary' => $sectionsummary,
            'activities' => $activities,
        ];
    }

    return $sections;
}

/**
 * Build course content string based on selected mode.
 *
 * @param stdClass $course Course object.
 * @param array $sections All sections data.
 * @param stdClass $formdata Form data.
 * @return string Course content for AI prompt.
 */
function local_rubricgenerator_build_course_content($course, $sections, $formdata) {
    $content = "COURSE: " . format_string($course->fullname) . "\n";

    if (!empty($course->summary)) {
        $content .= "Course Summary: " . strip_tags($course->summary) . "\n\n";
    }

    $content .= "COURSE STRUCTURE:\n";
    $content .= str_repeat("=", 50) . "\n\n";

    $selectedsections = [];

    if ($formdata->generationmode === 'fullcourse') {
        // Use all sections.
        $selectedsections = array_keys($sections);
    } else {
        // Use only selected sections.
        foreach ($formdata as $key => $value) {
            if (strpos($key, 'section_') === 0 && $value == 1) {
                $sectionnum = (int) str_replace('section_', '', $key);
                $selectedsections[] = $sectionnum;
            }
        }
    }

    foreach ($selectedsections as $sectionnum) {
        if (!isset($sections[$sectionnum])) {
            continue;
        }

        $section = $sections[$sectionnum];
        $content .= "SECTION {$sectionnum}: {$section['name']}\n";

        if (!empty($section['summary'])) {
            $content .= "  Description: {$section['summary']}\n";
        }

        if (!empty($section['activities'])) {
            $content .= "  Activities:\n";
            foreach ($section['activities'] as $activity) {
                $content .= "    - {$activity['name']} ({$activity['type']})\n";
                if (!empty($activity['description'])) {
                    $content .= "      Description: {$activity['description']}\n";
                }
            }
        }

        $content .= "\n";
    }

    return $content;
}

/**
 * Build the AI prompt for description generation.
 *
 * @param string $coursecontent Course content string.
 * @param stdClass $assign Assignment record.
 * @param stdClass $formdata Form data.
 * @return string The prompt to send to AI.
 */
function local_rubricgenerator_build_description_prompt($coursecontent, $assign, $formdata) {
    // Get assignment type template.
    $templateprompts = [
        'final_project' => 'This is a FINAL PROJECT that should demonstrate comprehensive understanding and integration of all course concepts. Emphasize synthesis, critical thinking, and real-world application.',
        'midterm' => 'This is a MIDTERM ASSESSMENT that covers specific topics from the course. Focus on evaluating understanding of covered material up to this point.',
        'chapter_assignment' => 'This is a CHAPTER-SPECIFIC ASSIGNMENT focusing on particular course sections. Reference the specific topics and learning objectives from those sections.',
        'practical_exercise' => 'This is a PRACTICAL EXERCISE emphasizing hands-on application. Focus on skill demonstration and practical problem-solving.',
        'research_paper' => 'This is a RESEARCH PAPER requiring academic writing, citations, and deep exploration of a topic. Emphasize research methodology and scholarly writing.',
        'presentation' => 'This is a PRESENTATION assignment. Focus on communication skills, visual design, and ability to explain concepts clearly.',
        'group_project' => 'This is a GROUP PROJECT emphasizing collaboration. Include expectations for teamwork, individual contributions, and collective outcome.',
        'case_study' => 'This is a CASE STUDY analysis. Focus on analytical thinking, problem identification, and solution recommendations.',
        'custom' => 'Generate a general assignment description based on the provided context.',
    ];

    $assignmenttype = $formdata->assignmenttype ?? 'custom';
    $templateprompt = $templateprompts[$assignmenttype] ?? $templateprompts['custom'];

    $prompt = "You are an educational content expert. Generate a comprehensive, well-structured assignment description for a Moodle assignment.

ASSIGNMENT CONTEXT:
- Assignment Name: " . format_string($assign->name) . "
- Assignment Type: " . ucfirst(str_replace('_', ' ', $assignmenttype)) . "

ASSIGNMENT TYPE INSTRUCTIONS:
{$templateprompt}

{$coursecontent}

";

    // Add tone instructions.
    $tone = $formdata->descriptiontone ?? 'none';
    $toneprompt = local_rubricgenerator_get_tone_prompt($tone);
    if (!empty($toneprompt)) {
        $prompt .= "WRITING TONE:\n{$toneprompt}\n\n";
    }

    // Include learning objectives.
    if (!empty($formdata->includelobjectives)) {
        $prompt .= "INCLUDE: Clear learning objectives or outcomes that students should achieve.\n\n";
    }

    // Include submission requirements.
    if (!empty($formdata->includesubmissionreqs)) {
        $prompt .= "INCLUDE: Specific submission requirements (format, length, etc.).\n\n";
    }

    // Teacher's additional notes.
    if (!empty($formdata->teachernotes)) {
        $prompt .= "ADDITIONAL TEACHER INSTRUCTIONS:\n{$formdata->teachernotes}\n\n";
    }

    $prompt .= "REQUIREMENTS FOR THE DESCRIPTION:
1. Write a clear, engaging, and professional assignment description.
2. Reference relevant course content, topics, and activities covered.
3. Structure the description with clear sections (Overview, Objectives, Requirements, etc.).
4. Make it specific to the course content provided.
5. Use appropriate HTML formatting (paragraphs, lists, headers).
6. Keep it concise but comprehensive (300-600 words).

RESPONSE FORMAT:
Respond with ONLY the HTML-formatted assignment description. Do not include any explanation or wrapper text.
Start directly with the content (e.g., <h3>Overview</h3> or <p>...).

Generate the assignment description now:";

    return $prompt;
}

/**
 * Generate description using Moodle Core AI.
 *
 * @param int $contextid The context ID.
 * @param string $prompt The prompt to send to AI.
 * @return string|null The generated description or null on failure.
 */
function local_rubricgenerator_generate_description_with_ai($contextid, $prompt) {
    global $USER;

    try {
        if (class_exists('\\local_aihub\\ai') && method_exists('\\local_aihub\\ai', 'generate_text')) {
            $aihub_result = \local_aihub\ai::generate_text('', $prompt, false, 'local_rubricgenerator', 'Generate Description');
            if (empty($aihub_result['success'])) {
                $error = $aihub_result['message'] ?? 'Unknown error';
                debugging("AI Hub generation failed: {$error}", DEBUG_DEVELOPER);
                return null;
            }
            $responsetext = $aihub_result['data'] ?? '';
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

            // Get the AI manager via dependency injection and process the action.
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
            $responsetext = $responsedata['generatedcontent'] ?? '';
        }

        if (empty($responsetext)) {
            debugging('AI returned empty response.', DEBUG_DEVELOPER);
            return null;
        }

        // Clean up any markdown or extra formatting.
        $responsetext = trim($responsetext);

        // Remove markdown code block wrappers if present.
        if (preg_match('/^```(?:html)?\s*([\s\S]*?)\s*```$/i', $responsetext, $matches)) {
            $responsetext = trim($matches[1]);
        }

        return $responsetext;
    } catch (Exception $e) {
        debugging('AI generation exception: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return null;
    }
}
