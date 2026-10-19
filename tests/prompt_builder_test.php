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

namespace local_rubricgenerator;

use advanced_testcase;
use stdClass;
use local_rubricgenerator\service\prompt_builder;

/**
 * Unit tests for Prompt Builder service.
 *
 * @package    local_rubricgenerator
 * @category   test
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_rubricgenerator\service\prompt_builder
 */
class prompt_builder_test extends advanced_testcase {

    public function test_build_generation_prompt_rubric() {
        $context = [
            'name' => 'Essay Assignment',
            'description' => '<p>Write an essay.</p>',
            'activity' => '',
            'maxgrade' => 100,
            'competencies' => [
                ['shortname' => 'Critical Thinking', 'idnumber' => 'CT101', 'description' => 'Analyze arguments'],
            ],
        ];

        $formdata = new stdClass();
        $formdata->method = 'rubric';
        $formdata->numcriteria = 4;
        $formdata->numlevels = 4;
        $formdata->framework = 'none';
        $formdata->tone = 'none';
        $formdata->additionalnotes = '';

        $prompt = prompt_builder::build_generation_prompt($context, $formdata);

        $this->assertStringContainsString('Essay Assignment', $prompt);
        $this->assertStringContainsString('RUBRIC MATRIX', $prompt);
        $this->assertStringContainsString('Critical Thinking', $prompt);
        $this->assertStringContainsString('100 points', $prompt);
    }

    public function test_build_generation_prompt_guide() {
        $context = [
            'name' => 'Lab Report',
            'description' => 'Submit report.',
            'activity' => '',
            'maxgrade' => 50,
            'competencies' => [],
        ];

        $formdata = new stdClass();
        $formdata->method = 'guide';
        $formdata->numcriteria = 3;
        $formdata->numlevels = 0;
        $formdata->framework = 'none';
        $formdata->tone = 'none';
        $formdata->additionalnotes = '';

        $prompt = prompt_builder::build_generation_prompt($context, $formdata);

        $this->assertStringContainsString('Lab Report', $prompt);
        $this->assertStringContainsString('MARKING GUIDE', $prompt);
        $this->assertStringContainsString('"method": "guide"', $prompt);
        $this->assertStringContainsString('50 points', $prompt);
    }

    public function test_build_synthetic_benchmark_prompt() {
        $context = [
            'name' => 'Research Proposal',
            'description' => 'Draft a 10-page proposal.',
            'activity' => '',
            'maxgrade' => 100,
        ];
        $rubric = ['Criterion 1' => [['score' => 25, 'definition' => 'Top level']]];

        $promptExemplary = prompt_builder::build_synthetic_benchmark_prompt($context, $rubric, 'exemplary');
        $this->assertStringContainsString('EXEMPLARY', $promptExemplary);
        $this->assertStringContainsString('Research Proposal', $promptExemplary);

        $promptMarginal = prompt_builder::build_synthetic_benchmark_prompt($context, $rubric, 'marginal');
        $this->assertStringContainsString('MARGINAL', $promptMarginal);
    }
}
