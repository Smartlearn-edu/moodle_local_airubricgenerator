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
 * Language strings for AI Rubric Generator.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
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
$string['errorsavingrubric'] = 'Failed to save rubric through Moodle grading manager';
$string['linkedcompetencies'] = 'Linked Competencies';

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

// Export.
$string['exportrubric'] = 'Export Rubric';
$string['exporttitle'] = 'Rubric Export';
$string['printorpdf'] = 'Print / Save as PDF';
$string['downloadword'] = 'Download as Word';
$string['exportinstructions'] = 'Use your browser\'s Print function (Ctrl+P / Cmd+P) to save as PDF, or click "Download as Word" for an editable document.';
$string['generatedby'] = 'Generated by AI Rubric Generator';
$string['generatedon'] = 'Generated on {$a}';

// Admin settings.
$string['settings_tones_heading'] = 'Rubric Tones';
$string['settings_tones_desc'] = 'Configure the available rubric tones. Each tone defines the writing style and language used in the generated rubric.';
$string['settings_tones'] = 'Available Tones';
$string['settings_tones_format'] = 'JSON array of tones. Each item must have: key (unique identifier), name (display label), prompt (instructions for AI). Leave prompt empty for "None" option.';
$string['settings_frameworks_heading'] = 'Educational Frameworks';
$string['settings_frameworks_desc'] = 'Configure the available educational frameworks. Each framework provides specific instructions for aligning rubrics with pedagogical standards.';
$string['settings_frameworks'] = 'Available Frameworks';
$string['settings_frameworks_format'] = 'JSON array of frameworks. Each item must have: key (unique identifier), name (display label), prompt (detailed instructions for AI). Leave prompt empty for "None" option.';

// Pre-pilot grading test.
$string['prepilot_heading'] = 'Test Your Rubric';
$string['prepilot_desc'] = 'Upload a sample student submission to see how this rubric would grade it. This helps you identify any issues before using the rubric for real grading.';
$string['prepilot_upload'] = 'Upload sample submission';
$string['prepilot_paste'] = 'Or paste submission text';
$string['prepilot_paste_placeholder'] = 'Paste the student\'s submission text here...';
$string['prepilot_run'] = 'Run Pre-Pilot Test';
$string['prepilot_results'] = 'Pre-Pilot Results';
$string['prepilot_predicted_grade'] = 'Predicted Grade';
$string['prepilot_criterion_score'] = 'Score';
$string['prepilot_reasoning'] = 'AI Reasoning';
$string['prepilot_issues'] = 'Potential Issues Detected';
$string['prepilot_no_issues'] = 'No issues detected. The rubric appears to be clear and applicable.';
$string['prepilot_test_another'] = 'Test Another Sample';
$string['prepilot_refine_based'] = 'Refine Rubric Based on This';
$string['prepilot_error'] = 'Failed to run pre-pilot test. Please try again.';
$string['prepilot_no_submission'] = 'Please upload a file or paste submission text to test.';
$string['prepilot_level_selected'] = 'Level';
$string['prepilot_overall_summary'] = 'Evaluator Summary';

$string['invalidrubricdata'] = 'Invalid rubric data provided.';
$string['refineprompt_placeholder'] = 'E.g., "Make the grammar criterion worth only 10 points" or "Add a new criterion for Creativity"';
$string['extractingtext'] = 'Extracting text from file... please wait...';
$string['errorextractingtext'] = 'Error extracting text from file. Please copy and paste the text manually.';

// ============================================================================
// CSV Import Strings.
// ============================================================================
$string['importrubric'] = 'Import Rubric (CSV)';
$string['importheading'] = 'Import Rubric from CSV';
$string['importdesc'] = 'Upload a pre-made rubric in CSV format. Supports both Weighted Grid matrices (e.g. 10% weight with grade band percentages) and Explicit Point tables.';
$string['csvformat'] = 'CSV Format';
$string['formatautodetect'] = 'Auto-Detect Format (Recommended)';
$string['formatweighted'] = 'Option A: Weighted Grid (Weights & Band %)';
$string['formatexplicit'] = 'Option B: Explicit Points (Exact scores per level)';
$string['uploadcsv'] = 'Upload CSV file';
$string['pastecsv'] = 'Or paste CSV text';
$string['pastecsv_placeholder'] = 'Paste your raw CSV text here...';
$string['downloadtemplate_weighted'] = 'Download Template A (Weighted %)';
$string['downloadtemplate_explicit'] = 'Download Template B (Explicit Points)';
$string['downloadtemplate_help'] = 'Use these templates in Microsoft Excel or Google Sheets, then export as CSV.';
$string['importbutton'] = 'Import Rubric';
$string['tab_generate'] = 'Generate with AI';
$string['tab_import'] = 'Import Pre-made Rubric (CSV)';
$string['ready_to_generate'] = 'Ready to Generate with AI?';
$string['ready_to_generate_desc'] = 'Click Generate below to craft your rubric using your assignment prompt and learning outcomes, or customize options below.';
$string['generating_indicator'] = 'Generating rubric with AI... Please wait, this takes about 5-10 seconds.';
$string['importsuccess'] = 'Rubric imported successfully! Loaded {$a->criteria} criteria totaling {$a->points} points.';
$string['error_emptycsv'] = 'The provided CSV file or text is empty.';
$string['error_nocsvrows'] = 'No valid rows found in the CSV.';
$string['error_noheaderfound'] = 'Could not find a valid header row starting with "Criterion". Please check your CSV column names.';
$string['error_nobandheaders'] = 'No valid level or band columns found in the header row.';
$string['error_nocriteriafound'] = 'No valid criteria rows found in the CSV.';
$string['warning_defaultweight'] = 'Criterion "{$a}" had an invalid or missing weight. Defaulted to 10 points.';
$string['notdemonstrated'] = 'Not demonstrated / Unsatisfactory';
$string['levelscorelabel'] = 'Score: {$a}';
$string['detectedformat_info'] = 'Detected CSV format: {$a}';
$string['orseparator'] = 'OR';

// ============================================================================
// Rubric Audit & Quality Review Strings.
// ============================================================================
$string['tab_audit'] = 'Audit Existing Rubric';
$string['auditheading'] = 'Rubric Quality Audit & Pedagogical Diagnostics';
$string['auditdesc'] = 'Analyze your existing grading rubric with AI to detect vague or subjective wording, overlapping criteria, level progression gaps, and unassessed institutional competencies.';
$string['currentactive_rubric'] = 'Currently Active Assignment Rubric';
$string['runaudit_btn'] = 'Run AI Quality Audit';
$string['auditing'] = 'Performing pedagogical quality audit...';
$string['quality_score'] = 'Quality Score';
$string['findings_heading'] = 'Diagnostic Findings & Pedagogical Insights';
$string['nofindings'] = 'No major pedagogical issues detected! Your rubric criteria are distinct, progressive, and well-aligned.';
$string['apply_improvements'] = 'Review & Apply Improved Rubric';
$string['keep_current'] = 'Keep Current Rubric As-Is';
$string['finding_vague'] = 'Vague / Subjective Language';
$string['finding_overlap'] = 'Overlapping Criteria';
$string['finding_progression'] = 'Level Progression Gap';
$string['finding_alignment'] = 'Competency / Requirement Mismatch';
$string['finding_weight'] = 'Score Weighting Issue';
$string['severity_warning'] = 'Needs Improvement';
$string['severity_info'] = 'Pedagogical Suggestion';
$string['recommendation'] = 'Actionable Recommendation';
$string['criteria_count_label'] = '{$a} criteria defined';
$string['audit_error'] = 'An error occurred while auditing the rubric. Please try again.';

// ============================================================================
// Description Generator Strings.
// ============================================================================

// Navigation and page titles.
$string['generatedescription'] = 'Generate Description with AI';
$string['descgen_pagetitle'] = 'AI Description Generator';
$string['descgen_heading'] = 'Generate Assignment Description';
$string['descgen_onlyassign'] = 'Description generator is only available for assignments.';

// Current assignment info display.
$string['descgen_currentassignment'] = 'Current Assignment';
$string['descgen_assignmentname'] = 'Assignment Name';
$string['descgen_coursename'] = 'Course';
$string['descgen_sectioncount'] = 'Course Sections';

// Course structure preview.
$string['descgen_coursestructure'] = 'Course Structure Preview';
$string['descgen_coursestructure_desc'] = 'The following sections and activities are available in your course. This content will be used to generate the assignment description.';
$string['descgen_activities'] = 'activities';
$string['descgen_activities_count'] = '{$a} activities';
$string['descgen_andmore'] = 'and {$a} more...';
$string['descgen_nosections'] = 'No sections found in this course.';

// Mode selection.
$string['descgen_modeheader'] = 'Generation Mode';
$string['descgen_mode'] = 'Content Scope';
$string['descgen_mode_help'] = 'Choose whether to use all course content or only selected sections for generating the description.';
$string['descgen_mode_fullcourse'] = 'Full Course (recommended for final projects)';
$string['descgen_mode_selected'] = 'Selected Sections Only (for midterms, chapter assignments)';

// Section selection.
$string['descgen_sectionsheader'] = 'Select Sections';
$string['descgen_error_nosections'] = 'Please select at least one section when using "Selected Sections" mode.';

// Assignment type templates.
$string['descgen_templateheader'] = 'Assignment Type';
$string['descgen_assignmenttype'] = 'Assignment Type Template';
$string['descgen_assignmenttype_help'] = 'Select the type of assignment to help AI generate appropriate content. Each type has specific characteristics and expectations.';
$string['descgen_template_finalproject'] = 'Final Project (comprehensive, integration of all concepts)';
$string['descgen_template_midterm'] = 'Midterm Exam/Assessment (evaluating covered material)';
$string['descgen_template_chapter'] = 'Chapter Assignment (specific topics/sections)';
$string['descgen_template_practical'] = 'Practical Exercise (hands-on, skill demonstration)';
$string['descgen_template_research'] = 'Research Paper (academic writing, citations)';
$string['descgen_template_presentation'] = 'Presentation (communication, visual design)';
$string['descgen_template_group'] = 'Group Project (collaboration, teamwork)';
$string['descgen_template_casestudy'] = 'Case Study (analysis, problem-solving)';
$string['descgen_template_custom'] = 'Custom (general purpose)';

// Additional options.
$string['descgen_optionsheader'] = 'Additional Options';
$string['descgen_tone'] = 'Writing Tone';
$string['descgen_tone_help'] = 'Select the tone or writing style for the generated description.';
$string['descgen_includelobjectives'] = 'Include Learning Objectives';
$string['descgen_includelobjectives_help'] = 'If enabled, the AI will include clear learning objectives or outcomes in the description.';
$string['descgen_includesubmissionreqs'] = 'Include Submission Requirements';
$string['descgen_includesubmissionreqs_help'] = 'If enabled, the AI will include specific submission requirements (format, length, etc.) in the description.';
$string['descgen_teachernotes'] = 'Additional Notes for AI';
$string['descgen_teachernotes_help'] = 'Provide any additional instructions or context for the AI to consider when generating the description.';

// Actions and buttons.
$string['descgen_generate'] = 'Generate Description';
$string['descgen_apply'] = 'Apply to Assignment';
$string['descgen_copy'] = 'Copy to Clipboard';
$string['descgen_copied'] = 'Description copied to clipboard!';
$string['descgen_regenerate'] = 'Generate Again';

// Results.
$string['descgen_result_heading'] = 'Generated Description';
$string['descgen_applied_success'] = 'Description successfully applied to assignment! Redirecting...';
$string['descgen_error'] = 'An error occurred while generating the description. Please try again.';

// ============================================================================
// Marking Guide & Dual Method Strings (Milestone 3).
// ============================================================================
$string['gradingmethod'] = 'Grading Method';
$string['gradingmethod_help'] = 'Choose whether to generate an advanced Rubric (matrix of criteria with progressive levels and fixed points) or a Marking Guide (criteria with maximum scores and qualitative guidance for markers).';
$string['method_rubric'] = 'Rubric (Criteria Matrix with Performance Levels)';
$string['method_guide'] = 'Marking Guide (Criteria with Max Score & Marker Guidance)';
$string['generatedguidename'] = 'AI Generated Marking Guide ({$a})';
$string['marker_guidance'] = 'Guidance for Markers / Examiners';
$string['student_description'] = 'Description for Students';
$string['maxscore'] = 'Max Score';
$string['guidepreview'] = 'Marking Guide Preview';
$string['guidepreview_desc'] = 'Review the generated marking guide below. You can refine the criteria with AI, run a pre-pilot test, or save directly to Moodle.';
$string['downloadtemplate_guide'] = 'Download Template C (Marking Guide CSV)';
$string['formatguide'] = 'Option C: Marking Guide (Max Score & Marker Guidance)';
$string['guideimportsuccess'] = 'Marking Guide imported successfully! Loaded {$a->criteria} criteria totaling {$a->points} points.';
$string['save_guide_to_moodle'] = 'Save Marking Guide to Moodle';
$string['save_rubric_to_moodle'] = 'Save Rubric to Moodle';
$string['tab_audit_guide'] = 'Audit Existing Marking Guide';
$string['currentactive_guide'] = 'Currently Active Assignment Marking Guide';

// ============================================================================
// Granular Diff & Merge Strings (Milestone 4).
// ============================================================================
$string['apply_selected'] = 'Apply Selected Improvements';
$string['select_all'] = 'Select All';
$string['deselect_all'] = 'Deselect All';
$string['diff_current'] = 'Current in Moodle';
$string['diff_proposed'] = 'Proposed AI Improvement';
$string['diff_unchanged'] = 'Unchanged';
$string['diff_modified'] = 'Enhanced / Modified';
$string['diff_added'] = 'New Criterion';
$string['nothingselected'] = 'No criteria were selected to apply.';
$string['applied_selected_success'] = 'Selected criteria successfully updated in Moodle!';

// ============================================================================
// Privacy Shield & Synthetic Benchmark Strings (Phase 2).
// ============================================================================
$string['privacy_shield'] = 'Anonymize Student Data (GDPR / FERPA Safe)';
$string['privacy_shield_desc'] = 'Automatically redacts student names, IDs, emails, and phone numbers in the browser before sending to AI.';
$string['privacy_shield_active'] = 'Privacy Shield: {$a} identifiers redacted';
$string['synthetic_heading'] = 'Synthetic Student Benchmark Generator (Zero Privacy Risk)';
$string['synthetic_desc'] = 'Calibrate your rubric without using any real student files. Generate synthetic mock student submissions directly from your assignment prompt and criteria.';
$string['synthetic_btn_exemplary'] = '✨ Generate Exemplary Sample (~90%)';
$string['synthetic_btn_competent'] = '⚖️ Generate Average / Pass Sample (~70%)';
$string['synthetic_btn_marginal'] = '⚠️ Generate Struggling / Fail Sample (~45%)';
$string['synthetic_generating'] = 'Generating synthetic benchmark submission... please wait...';
$string['synthetic_success'] = 'Synthetic benchmark submission generated! Review it below and click "Run Pre-Pilot Test".';
$string['synthetic_error'] = 'Failed to generate synthetic benchmark submission.';

