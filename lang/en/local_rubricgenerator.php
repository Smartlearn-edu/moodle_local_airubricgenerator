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
 * Language strings for AI Rubric Generator.
 *
 * @package   local_rubricgenerator
 * @copyright 2025 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'AI Rubric Generator';
$string['privacy:metadata'] = 'This plugin does not store any personal user data.';

// Form labels.
$string['generaterubric'] = 'Generate Rubric with AI';
$string['numcriteria'] = 'Number of criteria';
$string['numcriteria_help'] = 'Select the number of criteria for your rubric, or let AI decide based on the context.';
$string['numlevels'] = 'Number of levels per criterion';
$string['numlevels_help'] = 'Select the number of levels (performance descriptors) for each criterion.';
$string['letaidecide'] = 'Let AI decide';
$string['additionalcontext'] = 'Additional context for AI';
$string['additionalcontext_help'] = 'Provide any additional information or instructions for the AI to consider when generating the rubric.';
$string['useactivitydesc'] = 'Use activity description as context';
$string['useactivitydesc_help'] = 'If enabled, the AI will use the activity description to generate a more relevant rubric.';
$string['rubrictone'] = 'Rubric Tone / Flavor';
$string['rubrictone_help'] = 'Select the tone or "flavor" of the rubric definitions to match your teaching style or context.';
$string['tone_academic'] = 'Academic (Formal & Rigorous)';
$string['tone_professional'] = 'Professional (Industry-focused & Practical)';
$string['tone_encouraging'] = 'Encouraging (Supportive & Growth-oriented)';
$string['tone_strict'] = 'Strict (High Standards & Precise)';
$string['framework'] = 'Educational Framework';
$string['framework_help'] = 'Optionally align your rubric with established educational standards. This helps with accreditation requirements and pedagogical consistency.';
$string['framework_none'] = 'None (General Purpose)';
$string['framework_blooms'] = 'Bloom\'s Taxonomy (Cognitive Levels)';
$string['framework_solo'] = 'SOLO Taxonomy (Structure of Learning)';
$string['framework_aacu'] = 'AAC&U VALUE Rubrics (Higher Ed)';
$string['framework_ib'] = 'IB Assessment Criteria';
$string['framework_webb'] = 'Webb\'s Depth of Knowledge (DOK)';
$string['framework_marzano'] = 'Marzano\'s Taxonomy';


// Actions.
$string['generate'] = 'Generate Rubric';
$string['cancel'] = 'Cancel';

// Messages.
$string['generatesuccess'] = 'Rubric generated successfully! Redirecting to grading management...';
$string['errorrubricexists'] = 'A rubric is already defined for this activity. You cannot generate another one.';
$string['rubricalreadydefined'] = 'A rubric is already defined for this activity. Generating a new one is not allowed.';
$string['generatedrubricname'] = 'AI Generated Rubric ({$a})';
$string['errorgeneration'] = 'An error occurred while generating the rubric.';

// Capability.
$string['rubricgenerator:generate'] = 'Generate rubrics using AI';

// Assignment context display.
$string['assignmentcontext'] = 'Assignment Context (will be sent to AI)';
$string['maxgrade'] = 'Maximum Grade';
$string['activityinstructions'] = 'Activity Instructions';
$string['submissiontypes'] = 'Submission Types';
$string['additionalfiles'] = 'Additional Files';
$string['nodescription'] = 'No description provided';
$string['noinstructions'] = 'No activity instructions provided';
$string['nosubmissiontypes'] = 'No submission types configured';
$string['nofiles'] = 'No additional files attached';

// Preview and Refinement.
$string['rubricpreview'] = 'Generated Rubric Preview';
$string['rubricpreview_desc'] = 'Review the AI-generated rubric below. You can refine it by describing changes, or save it directly to your assignment.';
$string['refineprompt'] = 'Describe changes you\'d like';
$string['refineprompt_help'] = 'Tell the AI what to change. For example: "Make the grammar criterion worth less points" or "Add a criterion for creativity".';
$string['refinerubric'] = 'Refine with AI';
$string['saverubric'] = 'Save to Moodle';
$string['startover'] = 'Start Over';
$string['criterion'] = 'Criterion';
$string['levels'] = 'Levels';
$string['points'] = 'points';
$string['refining'] = 'Refining rubric...';
$string['totalpoints'] = 'Total Points';
$string['refinementsuccess'] = 'Rubric refined successfully! Review the changes below.';
$string['refineerror'] = 'Failed to refine the rubric. Please try a different request.';
