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
 * Admin settings for AI Rubric Generator.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_rubricgenerator',
        get_string('pluginname', 'local_rubricgenerator')
    );

    // Rubric Tones configuration.
    $settings->add(new admin_setting_heading(
        'local_rubricgenerator/tonesheading',
        get_string('settings_tones_heading', 'local_rubricgenerator'),
        get_string('settings_tones_desc', 'local_rubricgenerator')
    ));

    // Default tones configuration (JSON format).
    $defaulttones = json_encode([
        [
            'key' => 'none',
            'name' => 'None (Default)',
            'prompt' => '',
        ],
        [
            'key' => 'academic',
            'name' => 'Academic (Formal & Rigorous)',
            'prompt' => 'Use formal, scholarly language with precise terminology. Emphasize critical thinking, evidence-based analysis, and intellectual rigor. The tone should be objective and analytical.',
        ],
        [
            'key' => 'professional',
            'name' => 'Professional (Industry-focused & Practical)',
            'prompt' => 'Use professional, industry-standard language focusing on practical application and real-world relevance. Emphasize workplace skills, deliverables, and professional standards.',
        ],
        [
            'key' => 'encouraging',
            'name' => 'Encouraging (Supportive & Growth-oriented)',
            'prompt' => 'Use supportive, encouraging language that emphasizes growth and learning. Focus on constructive feedback, improvement opportunities, and celebrating progress. The tone should be warm and motivating.',
        ],
        [
            'key' => 'strict',
            'name' => 'Strict (High Standards & Precise)',
            'prompt' => 'Use precise, exacting language with high standards. Emphasize accuracy, attention to detail, and meeting exact requirements. The tone should be demanding but fair.',
        ],
    ], JSON_PRETTY_PRINT);

    $settings->add(new admin_setting_configtextarea(
        'local_rubricgenerator/tones',
        get_string('settings_tones', 'local_rubricgenerator'),
        get_string('settings_tones_format', 'local_rubricgenerator'),
        $defaulttones,
        PARAM_RAW,
        60,
        15
    ));

    // Educational Frameworks configuration.
    $settings->add(new admin_setting_heading(
        'local_rubricgenerator/frameworksheading',
        get_string('settings_frameworks_heading', 'local_rubricgenerator'),
        get_string('settings_frameworks_desc', 'local_rubricgenerator')
    ));

    // Default frameworks configuration (JSON format).
    $defaultframeworks = json_encode([
        [
            'key' => 'none',
            'name' => 'None (General Purpose)',
            'prompt' => '',
        ],
        [
            'key' => 'blooms',
            'name' => "Bloom's Taxonomy (Cognitive Levels)",
            'prompt' => "EDUCATIONAL FRAMEWORK: Bloom's Taxonomy
Structure the rubric criteria to assess different cognitive levels:
- Remember (recall facts and basic concepts)
- Understand (explain ideas or concepts)
- Apply (use information in new situations)
- Analyze (draw connections among ideas)
- Evaluate (justify a decision or course of action)
- Create (produce new or original work)
Include at least 2-3 criteria that explicitly target higher-order thinking (Analyze, Evaluate, Create).",
        ],
        [
            'key' => 'solo',
            'name' => 'SOLO Taxonomy (Structure of Learning)',
            'prompt' => "EDUCATIONAL FRAMEWORK: SOLO Taxonomy (Structure of Observed Learning Outcomes)
Structure the rubric levels to reflect increasing complexity of understanding:
- Prestructural (no understanding, missed the point)
- Unistructural (one relevant aspect)
- Multistructural (several relevant aspects, but not integrated)
- Relational (integrated understanding, connections made)
- Extended Abstract (generalizes to new domains, creates new ideas)
Each criterion's levels should progress through these stages.",
        ],
        [
            'key' => 'aacu',
            'name' => 'AAC&U VALUE Rubrics (Higher Ed)',
            'prompt' => "EDUCATIONAL FRAMEWORK: AAC&U VALUE Rubrics (Valid Assessment of Learning in Undergraduate Education)
Follow the VALUE rubric structure used in higher education accreditation:
- Use 4 performance levels: Capstone (4), Milestones (3, 2), and Benchmark (1)
- Criteria should be comprehensive and assess multiple dimensions
- Language should be appropriate for undergraduate assessment
- Focus on transferable skills and integrative learning",
        ],
        [
            'key' => 'ib',
            'name' => 'IB Assessment Criteria',
            'prompt' => "EDUCATIONAL FRAMEWORK: IB (International Baccalaureate) Assessment Criteria
Follow IB assessment principles:
- Use clear command terms (analyze, evaluate, discuss, explain)
- Criteria should assess both knowledge and skills
- Include criterion for critical thinking and inquiry
- Levels should show clear progression with specific expectations
- Consider including reflection and self-management where appropriate",
        ],
        [
            'key' => 'webb',
            'name' => "Webb's Depth of Knowledge (DOK)",
            'prompt' => "EDUCATIONAL FRAMEWORK: Webb's Depth of Knowledge (DOK)
Structure criteria to assess different cognitive complexity levels:
- Level 1: Recall and Reproduction (basic facts, simple procedures)
- Level 2: Skills and Concepts (classify, organize, compare)
- Level 3: Strategic Thinking (reasoning, planning, complex thinking)
- Level 4: Extended Thinking (synthesis across disciplines, complex reasoning)
Ensure the rubric includes criteria that assess DOK Levels 3 and 4.",
        ],
        [
            'key' => 'marzano',
            'name' => "Marzano's Taxonomy",
            'prompt' => "EDUCATIONAL FRAMEWORK: Marzano's Taxonomy
Structure criteria around Marzano's levels of processing:
- Retrieval (recognizing, recalling, executing)
- Comprehension (integrating, symbolizing)
- Analysis (matching, classifying, analyzing errors, generalizing, specifying)
- Knowledge Utilization (decision making, problem solving, experimenting, investigating)
Include criteria that assess meta-cognitive and self-system thinking where appropriate.",
        ],
    ], JSON_PRETTY_PRINT);

    $settings->add(new admin_setting_configtextarea(
        'local_rubricgenerator/frameworks',
        get_string('settings_frameworks', 'local_rubricgenerator'),
        get_string('settings_frameworks_format', 'local_rubricgenerator'),
        $defaultframeworks,
        PARAM_RAW,
        60,
        20
    ));

    $ADMIN->add('localplugins', $settings);
}
