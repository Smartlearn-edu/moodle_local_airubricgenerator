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
use local_rubricgenerator\service\pii_scrubber;

/**
 * Unit tests for PII Scrubber service (GDPR and FERPA compliance).
 *
 * @package    local_rubricgenerator
 * @category   test
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_rubricgenerator\service\pii_scrubber
 */
class pii_scrubber_test extends advanced_testcase {

    public function test_scrub_emails() {
        $input = "This submission was prepared by student.name@university.edu.uk regarding climate change.";
        $result = pii_scrubber::scrub($input);

        $this->assertStringNotContainsString("student.name@university.edu.uk", $result['text']);
        $this->assertStringContainsString("[STUDENT_EMAIL_REDACTED]", $result['text']);
        $this->assertEquals(1, $result['count']);
        $this->assertContains('email', $result['types']);
    }

    public function test_scrub_student_ids() {
        $input = "Student ID: S12345678\nMatriculation No: 98765432\nThe study investigates renewable energy.";
        $result = pii_scrubber::scrub($input);

        $this->assertStringNotContainsString("S12345678", $result['text']);
        $this->assertStringNotContainsString("98765432", $result['text']);
        $this->assertStringContainsString("[STUDENT_ID_REDACTED]", $result['text']);
        $this->assertGreaterThanOrEqual(2, $result['count']);
    }

    public function test_scrub_student_names() {
        $input = "Author: John Doe\nSubmitted by: Alice Smith\nCandidate Name: Robert O'Connor\nAbstract: Literature review.";
        $result = pii_scrubber::scrub($input);

        $this->assertStringNotContainsString("John Doe", $result['text']);
        $this->assertStringNotContainsString("Alice Smith", $result['text']);
        $this->assertStringNotContainsString("Robert O'Connor", $result['text']);
        $this->assertStringContainsString("[STUDENT_NAME_REDACTED]", $result['text']);
    }

    public function test_scrub_phone_numbers() {
        $input = "Contact phone: +1 (555) 123-4567 for any questions regarding this project.";
        $result = pii_scrubber::scrub($input);

        $this->assertStringNotContainsString("555", $result['text']);
        $this->assertStringContainsString("[PHONE_REDACTED]", $result['text']);
    }

    public function test_clean_convenience_method() {
        $input = "Name: Jane Doe, Email: jane@school.org, Text: My essay.";
        $clean = pii_scrubber::clean($input);

        $this->assertIsString($clean);
        $this->assertStringNotContainsString("Jane Doe", $clean);
        $this->assertStringNotContainsString("jane@school.org", $clean);
        $this->assertStringContainsString("My essay", $clean);
    }
}
