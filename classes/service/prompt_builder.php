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

namespace local_rubricgenerator\service;

use stdClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Service class for constructing structured AI prompts.
 *
 * @package    local_rubricgenerator
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt_builder {

    /**
     * Build the generation prompt for a new Rubric or Marking Guide.
     *
     * @param array $assignmentcontext Context data (title, desc, maxgrade, competencies).
     * @param stdClass $data Form options (numcriteria, numlevels, framework, tone, method).
     * @return string The structured prompt.
     */
    public static function build_generation_prompt(array $assignmentcontext, stdClass $data): string {
        $method = $data->method ?? 'rubric';
        $isguide = ($method === 'guide');
        $title = $assignmentcontext['name'] ?? ($assignmentcontext['title'] ?? 'Assignment');

        $prompt = "You are an expert pedagogical assessment specialist and curriculum designer.
Your task is to generate a professional, fair, and pedagogically sound grading " . ($isguide ? "marking guide" : "rubric") . " for the following assignment:

ASSIGNMENT DETAILS:
Title: {$title}
";


        if (!empty($assignmentcontext['description'])) {
            $prompt .= "Description: " . strip_tags($assignmentcontext['description']) . "\n";
        }

        if (!empty($assignmentcontext['activity'])) {
            $prompt .= "Activity Instructions: " . strip_tags($assignmentcontext['activity']) . "\n";
        }

        $prompt .= "Maximum Grade: {$assignmentcontext['maxgrade']} points\n";

        // Include official Moodle competencies if available.
        if (!empty($assignmentcontext['competencies'])) {
            $prompt .= "\nOFFICIAL COURSE LEARNING COMPETENCIES:\n";
            foreach ($assignmentcontext['competencies'] as $comp) {
                $prompt .= "- {$comp['shortname']} ({$comp['idnumber']})" .
                    (!empty($comp['description']) ? ": {$comp['description']}" : '') . "\n";
            }
            $prompt .= "Ensure the grading criteria constructively evaluate and align with these official competencies.\n";
        }

        // Framework and tone.
        if (!empty($data->framework) && $data->framework !== 'none') {
            $frameworks = get_config('local_rubricgenerator', 'frameworks');
            if ($frameworks) {
                $frameworksdata = json_decode($frameworks, true);
                if (is_array($frameworksdata)) {
                    foreach ($frameworksdata as $f) {
                        if ($f['key'] === $data->framework && !empty($f['prompt'])) {
                            $prompt .= "\nPEDAGOGICAL FRAMEWORK:\n{$f['prompt']}\n";
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($data->tone) && $data->tone !== 'none') {
            $tones = get_config('local_rubricgenerator', 'tones');
            if ($tones) {
                $tonesdata = json_decode($tones, true);
                if (is_array($tonesdata)) {
                    foreach ($tonesdata as $t) {
                        if ($t['key'] === $data->tone && !empty($t['prompt'])) {
                            $prompt .= "\nWRITING TONE:\n{$t['prompt']}\n";
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($data->additionalnotes)) {
            $prompt .= "\nADDITIONAL INSTRUCTOR INSTRUCTIONS:\n" . s($data->additionalnotes) . "\n";
        }

        $prompt .= "\nCRITICAL SCORING AND STRUCTURE REQUIREMENTS:\n";
        $prompt .= "1. Exactly {$data->numcriteria} distinct criteria must be created.\n";

        if ($isguide) {
            $prompt .= "2. Method: MARKING GUIDE.\n";
            $prompt .= "3. Each criterion must have a 'shortname', a 'maxscore' (positive number), a 'description' (clear expectations for students), and 'markers' (rigorous, objective guidance for examiners with explicit scoring thresholds).\n";
            $prompt .= "4. The sum of all criterion maxscore values MUST EQUAL EXACTLY {$assignmentcontext['maxgrade']} points.\n";
            $prompt .= "\nRESPONSE FORMAT:\nYou MUST respond with ONLY a valid JSON object. Do not include markdown code fences or conversational text.\n";
            $prompt .= "{\n    \"method\": \"guide\",\n    \"criteria\": [\n        {\n            \"shortname\": \"Criterion Name\",\n            \"maxscore\": 25,\n            \"description\": \"Detailed description of requirements for students.\",\n            \"markers\": \"Objective indicators and threshold evidence for markers.\"\n        }\n    ]\n}";
        } else {
            $prompt .= "2. Method: RUBRIC MATRIX.\n";
            $prompt .= "3. Exactly {$data->numlevels} achievement levels per criterion.\n";
            $prompt .= "4. The sum of the highest level score for each criterion MUST EQUAL EXACTLY {$assignmentcontext['maxgrade']} points.\n";
            $prompt .= "5. The lowest level for each criterion must be 0 points.\n";
            $prompt .= "\nRESPONSE FORMAT:\nYou MUST respond with ONLY a valid JSON object. Do not include markdown code fences or conversational text.\n";
            $prompt .= "{\n    \"Criterion Name\": [\n        {\"definition\": \"Detailed performance descriptor\", \"score\": 25},\n        {\"definition\": \"Developing performance descriptor\", \"score\": 15},\n        {\"definition\": \"Unsatisfactory descriptor\", \"score\": 0}\n    ]\n}";
        }

        return $prompt;
    }

    /**
     * Build refinement prompt for an existing rubric or marking guide.
     *
     * @param array $rubric The current rubric or marking guide data.
     * @param string $request The teacher's refinement request.
     * @param array $assignmentcontext Context data.
     * @return string
     */
    public static function build_refine_prompt(array $rubric, string $request, array $assignmentcontext): string {
        $maxgrade = $assignmentcontext['maxgrade'];

        $isguide = (isset($rubric['method']) && $rubric['method'] === 'guide')
            || isset($rubric['criteria'][0]['shortname'])
            || isset($rubric[0]['shortname']);

        if ($isguide) {
            $criteria = $rubric['criteria'] ?? (isset($rubric[0]['shortname']) ? $rubric : []);
            $currentguide = "CURRENT MARKING GUIDE:\n";
            foreach ($criteria as $crit) {
                $currentguide .= "\nCriterion: {$crit['shortname']} (Max Score: {$crit['maxscore']} points)\n";
                $currentguide .= "  - Description for Students: {$crit['description']}\n";
                $currentguide .= "  - Guidance for Markers: {$crit['markers']}\n";
            }

            return "You are an educational assessment expert helping to refine a marking guide.

{$currentguide}

TEACHER'S REQUESTED CHANGES:
{$request}

IMPORTANT REQUIREMENTS:
1. The total maximum points across all criteria must still equal exactly {$maxgrade} points.
2. Apply the teacher's requested changes as accurately as possible.
3. Keep criteria that were not mentioned in the change request.
4. Maintain the same JSON structure.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include markdown code fences or explanation.
{
    \"method\": \"guide\",
    \"criteria\": [
        {
            \"shortname\": \"Criterion Name\",
            \"maxscore\": 25,
            \"description\": \"Description of expectations for students\",
            \"markers\": \"Actionable guidance for markers\"
        }
    ]
}

Generate the refined marking guide now:";
        }

        $rubricdata = $rubric['rubric'] ?? $rubric;
        $currentrubric = "CURRENT RUBRIC:\n";
        foreach ($rubricdata as $criterionname => $levels) {
            $currentrubric .= "\nCriterion: {$criterionname}\n";
            foreach ($levels as $level) {
                $currentrubric .= "  - {$level['score']} points: {$level['definition']}\n";
            }
        }

        return "You are an educational assessment expert helping to refine a grading rubric.

{$currentrubric}

TEACHER'S REQUESTED CHANGES:
{$request}

IMPORTANT REQUIREMENTS:
1. The total maximum points across all criteria must still equal exactly {$maxgrade} points.
2. Apply the teacher's requested changes as accurately as possible.
3. Keep criteria and levels that were not mentioned in the change request.
4. Maintain the same JSON structure as before.
5. Lowest level within a criterion must always be 0 points.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include markdown code fences or other text.
{
    \"Criterion Name\": [
        {\"definition\": \"Description of highest level\", \"score\": 25},
        {\"definition\": \"Description of next level\", \"score\": 15},
        {\"definition\": \"Description of lowest level\", \"score\": 0}
    ]
}

Generate the refined rubric now:";
    }

    /**
     * Build pre-pilot grading prompt, ensuring submission text is scrubbed of PII.
     *
     * @param array $data Rubric or Marking Guide.
     * @param string $submissiontext Student submission text.
     * @return string
     */
    public static function build_prepilot_prompt(array $data, string $submissiontext): string {
        // Enforce server-side PII scrubbing for GDPR and FERPA compliance.
        $cleansubmission = pii_scrubber::clean($submissiontext);

        $isguide = (isset($data['method']) && $data['method'] === 'guide')
            || isset($data['criteria'][0]['shortname'])
            || isset($data[0]['shortname']);

        if ($isguide) {
            $criteria = $data['criteria'] ?? $data;
            $guidetext = "";
            foreach ($criteria as $crit) {
                $guidetext .= "\nCriterion: {$crit['shortname']} (Max Score: {$crit['maxscore']} pts)\n";
                $guidetext .= "  Description for Students: {$crit['description']}\n";
                $guidetext .= "  Guidance for Markers: {$crit['markers']}\n";
            }

            return "You are an objective academic evaluator running a pre-pilot test of a Marking Guide.
Grade the student submission below using the provided Marking Guide.

MARKING GUIDE:
{$guidetext}

STUDENT SUBMISSION (ANONYMIZED):
{$cleansubmission}

Evaluate each criterion thoroughly. Provide:
1. Score awarded for each criterion.
2. Specific academic reasoning grounded in the text.
3. Any potential issues with the marking guide (e.g. ambiguity, missing guidance).

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include markdown code fences or conversational text.
{
    \"total_score\": 85,
    \"total_possible\": 100,
    \"criteria\": [
        {
            \"name\": \"Criterion Name\",
            \"score\": 20,
            \"max_score\": 25,
            \"level_selected\": \"Competent analysis meeting marker threshold\",
            \"reasoning\": \"Explanation grounded in the submission text and marker guidance.\"
        }
    ],
    \"overall_feedback\": \"Summary of student performance...\",
    \"issues\": []
}";
        }

        $rubric = $data['rubric'] ?? $data;
        $rubrictext = "";
        foreach ($rubric as $criterionname => $levels) {
            $rubrictext .= "\nCriterion: {$criterionname}\n";
            foreach ($levels as $lvl) {
                $rubrictext .= "  - {$lvl['score']} pts: {$lvl['definition']}\n";
            }
        }

        return "You are an objective academic evaluator running a pre-pilot test of a Rubric.
Grade the student submission below using the provided Rubric.

RUBRIC:
{$rubrictext}

STUDENT SUBMISSION (ANONYMIZED):
{$cleansubmission}

Evaluate each criterion thoroughly. Provide:
1. Level selected and score awarded.
2. Specific academic reasoning grounded in the text.
3. Any potential issues with the rubric.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object. Do not include markdown code fences or conversational text.
{
    \"total_score\": 85,
    \"total_possible\": 100,
    \"criteria\": [
        {
            \"name\": \"Criterion Name\",
            \"score\": 20,
            \"max_score\": 25,
            \"level_selected\": \"Descriptor of selected level\",
            \"reasoning\": \"Explanation grounded in the submission text and rubric descriptor.\"
        }
    ],
    \"overall_feedback\": \"Summary of student performance...\",
    \"issues\": []
}";
    }

    /**
     * Build prompt for conducting a Quality Audit on an existing rubric or guide.
     *
     * @param array $existingform Existing form snapshot.
     * @param array $assignmentcontext Assignment context with competencies.
     * @return string
     */
    public static function build_audit_prompt(array $existingform, array $assignmentcontext): string {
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
Conduct a comprehensive, rigorous Quality Audit on an existing grading " . ($isguide ? "marking guide" : "rubric") . ".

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
AUDIT CHECKLIST:
1. VAGUE OR SUBJECTIVE WORDING: Flag descriptors relying on unanchored terms ('good', 'appropriate').
2. OVERLAPPING CRITERIA: Identify criteria measuring redundant skills.
3. PROGRESSION & GRADING CLARITY: Ensure score bands reflect clear developmental milestones.
4. UNASSESSED REQUIREMENTS & COMPETENCIES: Flag missing deliverables or unassessed learning competencies.
5. POINT WEIGHTING & BALANCE: Assess point distribution balance.

RESPONSE FORMAT:
You MUST respond with ONLY a valid JSON object without markdown fences.
";

        if ($isguide) {
            $prompt .= "{
    \"quality_score\": 78,
    \"summary\": \"Concise 2-3 sentence overview.\",
    \"findings\": [
        {
            \"type\": \"vague|overlap|progression|alignment|weight\",
            \"severity\": \"warning|info\",
            \"criterion\": \"Criterion Name or 'Overall'\",
            \"message\": \"Diagnostic explanation\",
            \"recommendation\": \"Actionable fix\"
        }
    ],
    \"improved_guide\": [
        {
            \"shortname\": \"Criterion Name\",
            \"maxscore\": 25,
            \"description\": \"Improved description for students\",
            \"markers\": \"Actionable guidance for markers with clear threshold indicators\"
        }
    ]
}";
        } else {
            $prompt .= "{
    \"quality_score\": 78,
    \"summary\": \"Concise 2-3 sentence overview.\",
    \"findings\": [
        {
            \"type\": \"vague|overlap|progression|alignment|weight\",
            \"severity\": \"warning|info\",
            \"criterion\": \"Criterion Name or 'Overall'\",
            \"message\": \"Diagnostic explanation\",
            \"recommendation\": \"Actionable fix\"
        }
    ],
    \"improved_rubric\": {
        \"Criterion Name\": [
            {\"score\": 25, \"definition\": \"Improved, concrete descriptor\"},
            {\"score\": 15, \"definition\": \"Clear developmental progression\"},
            {\"score\": 0, \"definition\": \"Not demonstrated\"}
        ]
    }
}";
        }

        return $prompt;
    }

    /**
     * Build prompt for generating a synthetic benchmark student submission.
     *
     * @param array $assignmentcontext Assignment context.
     * @param array $data Rubric or marking guide data.
     * @param string $benchmarktype 'exemplary', 'competent', or 'marginal'.
     * @return string
     */
    public static function build_synthetic_benchmark_prompt(array $assignmentcontext, array $data, string $benchmarktype): string {
        $benchlabel = match ($benchmarktype) {
            'exemplary' => 'EXEMPLARY / HIGH DISTINCTION (~90-95%)',
            'competent' => 'COMPETENT / AVERAGE PASS (~70-75%)',
            'marginal' => 'MARGINAL / STRUGGLING / FAILING (~40-45%)',
            default => 'COMPETENT / AVERAGE PASS (~70%)',
        };

        $instructions = match ($benchmarktype) {
            'exemplary' => 'Write a mock student submission demonstrating deep critical insight, thorough methodology, impeccable academic evidence, and sophisticated structure addressing all top-tier rubric criteria.',
            'competent' => 'Write a mock student submission that is generally solid and meets basic assignment requirements, but shows minor weaknesses such as surface-level analysis in one section, minor citation gaps, or mechanical flaws.',
            'marginal' => 'Write a mock student submission that struggles significantly: misses one major assignment deliverable, relies on vague generalizations without supporting evidence, and has structural or conceptual misunderstandings.',
            default => 'Write a realistic student submission meeting basic expectations.',
        };

        $title = $assignmentcontext['name'] ?? ($assignmentcontext['title'] ?? 'Assignment');
        return "You are an academic simulation specialist.
Your task is to generate a realistic, synthetic student submission for testing an assessment rubric.
DO NOT use real student names or personal data. Use 'Student Participant' or anonymous formatting.

TARGET PERFORMANCE TIER: {$benchlabel}
TASK: {$instructions}

ASSIGNMENT DETAILS:
Title: {$title}
Description: " . strip_tags($assignmentcontext['description'] ?? '') . "
Instructions: " . strip_tags($assignmentcontext['activity'] ?? '') . "

REQUIREMENTS:
- Length: Approximately 300 to 500 words.
- Format: Plain text essay/report format appropriate for higher education.
- Authenticity: Sound like genuine student writing representing the {$benchlabel} performance band.
- Output ONLY the synthetic submission text directly. Do not include introductory conversational text or markdown code fences.";
    }
}
