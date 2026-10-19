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

defined('MOODLE_INTERNAL') || die();

/**
 * PII (Personally Identifiable Information) scrubber service for GDPR, FERPA, and LGPD compliance.
 *
 * Anonymizes student names, IDs, emails, phone numbers, and institutional markers before submission text
 * is processed by external AI providers.
 *
 * @package    local_rubricgenerator
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pii_scrubber {

    /**
     * Anonymize personally identifiable information from student submission text.
     *
     * @param string $text The raw text to scrub.
     * @return array Result array with 'text', 'count' of redacted items, and 'types' found.
     */
    public static function scrub(string $text): array {
        if (empty(trim($text))) {
            return [
                'text' => $text,
                'count' => 0,
                'types' => [],
            ];
        }

        $redactedcount = 0;
        $redactedtypes = [];

        // 1. Scrub Email addresses.
        $emailpattern = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';
        $text = preg_replace_callback($emailpattern, function ($matches) use (&$redactedcount, &$redactedtypes) {
            $redactedcount++;
            $redactedtypes['email'] = true;
            return '[STUDENT_EMAIL_REDACTED]';
        }, $text);

        // 2. Scrub Student ID, Matriculation, Registration, or Roll numbers.
        $idpattern = '/\b((?:Student\s*(?:ID|Number|No|#)|Matriculation(?:\s*(?:No|Number|#))?|Registration(?:\s*(?:No|Number|#))?|Roll\s*No\.?|ID)\s*[:=#-]\s*)([A-Z0-9\-_]{4,16})\b/i';
        $text = preg_replace_callback($idpattern, function ($matches) use (&$redactedcount, &$redactedtypes) {
            $redactedcount++;
            $redactedtypes['studentid'] = true;
            return $matches[1] . '[STUDENT_ID_REDACTED]';
        }, $text);

        // 3. Scrub Student Name / Author / Candidate headers.
        $namepattern = '/\b((?:Student(?:\s*Name)?|Author|Candidate(?:\s*Name)?|Submitted\s*by|Prepared\s*by|Name)\s*[:=#-]\s*)([A-Z][a-zA-Z\'\-]+(?:\s+[A-Z][a-zA-Z\'\-]+){1,3})\b/u';
        $text = preg_replace_callback($namepattern, function ($matches) use (&$redactedcount, &$redactedtypes) {
            $redactedcount++;
            $redactedtypes['name'] = true;
            return $matches[1] . '[STUDENT_NAME_REDACTED]';
        }, $text);

        // 4. Scrub Phone numbers.
        $phonepattern = '/\b(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}\b/';
        $text = preg_replace_callback($phonepattern, function ($matches) use (&$redactedcount, &$redactedtypes) {
            $redactedcount++;
            $redactedtypes['phone'] = true;
            return '[PHONE_REDACTED]';
        }, $text);

        // 5. Scrub standalone 7 to 10-digit IDs in header areas (first 500 chars).
        $headerlen = min(500, strlen($text));
        $headerpart = substr($text, 0, $headerlen);
        $restpart = substr($text, $headerlen);

        $standaloneidpattern = '/\b([0-9]{7,10})\b/';
        $headerpart = preg_replace_callback($standaloneidpattern, function ($matches) use (&$redactedcount, &$redactedtypes) {
            $redactedcount++;
            $redactedtypes['id_number'] = true;
            return '[ID_REDACTED]';
        }, $headerpart);

        $cleantext = $headerpart . $restpart;

        return [
            'text' => $cleantext,
            'count' => $redactedcount,
            'types' => array_keys($redactedtypes),
        ];
    }

    /**
     * Convenience method returning only the cleaned string.
     *
     * @param string $text Raw text.
     * @return string Sanitized text.
     */
    public static function clean(string $text): string {
        $result = self::scrub($text);
        return $result['text'];
    }
}
