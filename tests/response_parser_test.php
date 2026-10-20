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
use local_rubricgenerator\service\response_parser;

/**
 * Unit tests for Response Parser service.
 *
 * @package    local_rubricgenerator
 * @category   test
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_rubricgenerator\service\response_parser
 */
class response_parser_test extends advanced_testcase {

    public function test_parse_rubric_with_markdown_fences() {
        $raw = "```json
{
    \"Content\": [
        {\"definition\": \"Excellent\", \"score\": 25},
        {\"definition\": \"Poor\", \"score\": 0}
    ]
}
```";
        $result = response_parser::parse_rubric_or_guide($raw);

        $this->assertNotNull($result);
        $this->assertEquals('rubric', $result['method']);
        $this->assertArrayHasKey('Content', $result['rubric']);
        $this->assertCount(2, $result['rubric']['Content']);
    }

    public function test_parse_guide_with_surrounding_text() {
        $raw = "Here is the requested guide:
{
    \"method\": \"guide\",
    \"criteria\": [
        {
            \"shortname\": \"Methodology\",
            \"maxscore\": 30,
            \"description\": \"Research methods explained\",
            \"markers\": \"Look for sampling plan\"
        }
    ]
}
Hope this helps!";
        $result = response_parser::parse_rubric_or_guide($raw);

        $this->assertNotNull($result);
        $this->assertEquals('guide', $result['method']);
        $this->assertCount(1, $result['criteria']);
        $this->assertEquals('Methodology', $result['criteria'][0]['shortname']);
        $this->assertEquals(30.0, $result['criteria'][0]['maxscore']);
    }

    public function test_parse_audit_result() {
        $raw = "{
    \"quality_score\": 82,
    \"summary\": \"Strong rubric with minor overlap.\",
    \"findings\": [
        {
            \"type\": \"vague\",
            \"severity\": \"info\",
            \"criterion\": \"Grammar\",
            \"message\": \"Terms are slightly subjective.\",
            \"recommendation\": \"Specify exact error counts.\"
        }
    ]
}";
        $result = response_parser::parse_audit_result($raw);

        $this->assertNotNull($result);
        $this->assertEquals(82, $result['quality_score']);
        $this->assertCount(1, $result['findings']);
    }

    public function test_parse_prepilot_result_standard() {
        $raw = "{
    \"total_score\": 85,
    \"total_possible\": 100,
    \"criteria\": [
        {
            \"name\": \"Argument & Logic\",
            \"score\": 22,
            \"max_score\": 25,
            \"level_selected\": \"Accomplished\",
            \"reasoning\": \"Logical deductions are sound.\"
        }
    ],
    \"overall_feedback\": \"Well structured paper.\",
    \"issues\": []
}";
        $result = response_parser::parse_prepilot_result($raw);

        $this->assertNotNull($result);
        $this->assertEquals(85.0, $result['total_score']);
        $this->assertEquals(100.0, $result['total_possible']);
        $this->assertCount(1, $result['criteria']);
        $this->assertEquals('Argument & Logic', $result['criteria'][0]['name']);
        $this->assertEquals(22.0, $result['criteria'][0]['score']);
    }

    public function test_parse_prepilot_result_with_criteria_grades_and_criterion_key() {
        $raw = "{
    \"total_score\": 70,
    \"max_possible\": 100,
    \"criteria_grades\": [
        {
            \"criterion\": \"Research Depth\",
            \"score\": 18,
            \"max_score\": 25,
            \"level_selected\": \"Competent\",
            \"reasoning\": \"Good sources cited.\"
        }
    ],
    \"rubric_clarity_issues\": [\"Level 2 overlaps with Level 3\"]
}";
        $result = response_parser::parse_prepilot_result($raw);

        $this->assertNotNull($result);
        $this->assertEquals(70.0, $result['total_score']);
        $this->assertEquals(100.0, $result['total_possible']);
        $this->assertCount(1, $result['criteria']);
        $this->assertEquals('Research Depth', $result['criteria'][0]['name']);
        $this->assertCount(1, $result['issues']);
        $this->assertEquals('Level 2 overlaps with Level 3', $result['issues'][0]);
    }

    public function test_invalid_json_returns_null() {
        $result = response_parser::parse_rubric_or_guide("Not a JSON string at all.");
        $this->assertNull($result);
    }
}
