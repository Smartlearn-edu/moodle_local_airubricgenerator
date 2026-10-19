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
 * Service for parsing, validating, and sanitizing AI JSON responses.
 *
 * @package    local_rubricgenerator
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class response_parser {

    /**
     * Extract and decode JSON from AI response text.
     *
     * @param string $responsetext Raw response.
     * @return array|null Decoded JSON or null.
     */
    public static function extract_json(string $responsetext): ?array {
        $jsontext = $responsetext;

        // Remove markdown code fences if present.
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $responsetext, $matches)) {
            $jsontext = $matches[1];
        }

        // Try to match JSON object or array.
        if (preg_match('/\{[\s\S]*\}/', $jsontext, $matches)) {
            $jsontext = $matches[0];
        } else if (preg_match('/\[[\s\S]*\]/', $jsontext, $matches)) {
            $jsontext = $matches[0];
        }

        $data = json_decode($jsontext, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            debugging('Failed to decode AI response as JSON: ' . json_last_error_msg(), DEBUG_DEVELOPER);
            return null;
        }

        return $data;
    }

    /**
     * Parse AI response for Rubric or Marking Guide.
     *
     * @param string $responsetext Raw text from AI.
     * @return array|null Formatted array with 'method' => 'guide'|'rubric' or null.
     */
    public static function parse_rubric_or_guide(string $responsetext): ?array {
        $data = self::extract_json($responsetext);
        if (!$data) {
            return null;
        }

        // 1. Check if it is a Marking Guide structure.
        $isguide = (isset($data['method']) && $data['method'] === 'guide')
            || isset($data['criteria'][0]['shortname'])
            || isset($data[0]['shortname'])
            || isset($data[0]['name']);

        if ($isguide) {
            $criteria = $data['criteria'] ?? $data;
            $validcriteria = [];
            foreach ($criteria as $crit) {
                $name = $crit['shortname'] ?? ($crit['name'] ?? '');
                if (empty($name) || !isset($crit['maxscore'])) {
                    continue;
                }
                $validcriteria[] = [
                    'shortname' => trim((string)$name),
                    'maxscore' => (float)$crit['maxscore'],
                    'description' => trim((string)($crit['description'] ?? '')),
                    'markers' => trim((string)($crit['markers'] ?? ($crit['descriptionmarkers'] ?? ''))),
                ];
            }
            if (!empty($validcriteria)) {
                return [
                    'method' => 'guide',
                    'criteria' => $validcriteria,
                ];
            }
        }

        // 2. Otherwise validate as Rubric matrix structure.
        $rubriccriteria = $data['rubric'] ?? $data;
        if (is_array($rubriccriteria)) {
            $validrubric = [];
            foreach ($rubriccriteria as $criterionname => $levels) {
                if (!is_string($criterionname) || !is_array($levels) || empty($levels)) {
                    continue;
                }
                $validlevels = [];
                foreach ($levels as $level) {
                    if (!isset($level['definition']) || !isset($level['score']) || !is_numeric($level['score'])) {
                        continue;
                    }
                    $validlevels[] = [
                        'definition' => (string)$level['definition'],
                        'score' => (float)$level['score'],
                    ];
                }
                if (!empty($validlevels)) {
                    $validrubric[$criterionname] = $validlevels;
                }
            }
            if (!empty($validrubric)) {
                return [
                    'method' => 'rubric',
                    'rubric' => $validrubric,
                ];
            }
        }

        return null;
    }

    /**
     * Parse AI response for Rubric/Guide Quality Audit.
     *
     * @param string $responsetext Raw text from AI.
     * @return array|null Parsed audit data or null.
     */
    public static function parse_audit_result(string $responsetext): ?array {
        $data = self::extract_json($responsetext);
        if (!$data || !isset($data['quality_score']) || !isset($data['findings'])) {
            return null;
        }

        return $data;
    }

    /**
     * Parse AI response for Pre-Pilot grading test.
     *
     * @param string $responsetext Raw text from AI.
     * @return array|null Parsed grading results or null.
     */
    public static function parse_prepilot_result(string $responsetext): ?array {
        $data = self::extract_json($responsetext);
        if (!$data || !isset($data['total_score']) || !isset($data['criteria_grades'])) {
            return null;
        }

        return $data;
    }
}
