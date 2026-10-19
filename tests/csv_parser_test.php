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
use local_rubricgenerator\csv_parser;

/**
 * Unit tests for CSV parser service.
 *
 * @package    local_rubricgenerator
 * @category   test
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_rubricgenerator\csv_parser
 */
class csv_parser_test extends advanced_testcase {

    public function test_parse_weighted_csv() {
        $sample = csv_parser::get_sample_csv('weighted');
        $result = csv_parser::parse($sample, 'weighted');

        $this->assertTrue($result['success']);
        $this->assertEquals('rubric', $result['method']);
        $this->assertGreaterThan(0, $result['criteria_count']);
        $this->assertGreaterThan(0, $result['total_points']);
        $this->assertArrayHasKey('rubric', $result);
    }

    public function test_parse_explicit_csv() {
        $sample = csv_parser::get_sample_csv('explicit');
        $result = csv_parser::parse($sample, 'explicit');

        $this->assertTrue($result['success']);
        $this->assertEquals('rubric', $result['method']);
        $this->assertGreaterThan(0, $result['criteria_count']);
        $this->assertGreaterThan(0, $result['total_points']);
    }

    public function test_parse_guide_csv() {
        $sample = csv_parser::get_sample_csv('guide');
        $result = csv_parser::parse($sample, 'guide');

        $this->assertTrue($result['success']);
        $this->assertEquals('guide', $result['method']);
        $this->assertEquals(3, $result['criteria_count']);
        $this->assertEquals(100.0, $result['total_points']);
        $this->assertArrayHasKey('guide', $result);

        $firstcrit = $result['guide'][0];
        $this->assertArrayHasKey('shortname', $firstcrit);
        $this->assertArrayHasKey('maxscore', $firstcrit);
        $this->assertArrayHasKey('description', $firstcrit);
        $this->assertArrayHasKey('markers', $firstcrit);
    }

    public function test_autodetect_guide_csv() {
        $sample = csv_parser::get_sample_csv('guide');
        $result = csv_parser::parse($sample, 'auto');

        $this->assertTrue($result['success']);
        $this->assertEquals('guide', $result['method']);
    }

    public function test_empty_csv_error() {
        $result = csv_parser::parse('');
        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['error']);
    }
}
