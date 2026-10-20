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
        if (!$data || !is_array($data)) {
            return null;
        }

        // Unwrap if wrapped under a root key like 'data', 'result', 'response', or 'grading'.
        foreach (['data', 'result', 'response', 'grading', 'grading_result'] as $wrapper) {
            if (isset($data[$wrapper]) && is_array($data[$wrapper]) &&
                (isset($data[$wrapper]['criteria']) || isset($data[$wrapper]['criteria_grades']))) {
                $data = $data[$wrapper];
                break;
            }
        }

        // Locate criteria list across various potential keys.
        $rawcriteria = null;
        if (isset($data['criteria']) && is_array($data['criteria'])) {
            $rawcriteria = $data['criteria'];
        } else if (isset($data['criteria_grades']) && is_array($data['criteria_grades'])) {
            $rawcriteria = $data['criteria_grades'];
        } else if (isset($data['criterion_grades']) && is_array($data['criterion_grades'])) {
            $rawcriteria = $data['criterion_grades'];
        } else if (isset($data['scores']) && is_array($data['scores'])) {
            $rawcriteria = $data['scores'];
        }

        if ($rawcriteria === null) {
            debugging('Invalid grading result: missing criteria list in response keys: ' . implode(', ', array_keys($data)), DEBUG_DEVELOPER);
            return null;
        }

        $normalizedcriteria = [];
        $calculatedtotal = 0.0;
        $calculatedpossible = 0.0;

        foreach ($rawcriteria as $crit) {
            if (!is_array($crit)) {
                continue;
            }
            $name = $crit['name'] ?? ($crit['criterion'] ?? ($crit['criterion_name'] ?? ($crit['title'] ?? 'Criterion')));
            $score = isset($crit['score']) && is_numeric($crit['score']) ? (float)$crit['score'] : 0.0;
            $maxscore = isset($crit['max_score']) && is_numeric($crit['max_score'])
                ? (float)$crit['max_score']
                : (isset($crit['maxscore']) && is_numeric($crit['maxscore']) ? (float)$crit['maxscore'] : 0.0);
            $level = $crit['level_selected'] ?? ($crit['level'] ?? ($crit['selected_level'] ?? ''));
            $reasoning = $crit['reasoning'] ?? ($crit['justification'] ?? ($crit['explanation'] ?? ($crit['feedback'] ?? '')));

            $calculatedtotal += $score;
            $calculatedpossible += $maxscore;

            $normalizedcriteria[] = [
                'name' => (string)$name,
                'criterion' => (string)$name,
                'score' => $score,
                'max_score' => $maxscore,
                'level_selected' => (string)$level,
                'reasoning' => (string)$reasoning,
            ];
        }

        $totalscore = isset($data['total_score']) && is_numeric($data['total_score'])
            ? (float)$data['total_score']
            : (isset($data['score']) && is_numeric($data['score']) ? (float)$data['score'] : $calculatedtotal);

        $totalpossible = isset($data['total_possible']) && is_numeric($data['total_possible'])
            ? (float)$data['total_possible']
            : (isset($data['max_possible']) && is_numeric($data['max_possible'])
                ? (float)$data['max_possible']
                : ($calculatedpossible > 0 ? $calculatedpossible : 100.0));

        $issues = [];
        if (isset($data['issues']) && is_array($data['issues'])) {
            $issues = $data['issues'];
        } else if (isset($data['rubric_clarity_issues']) && is_array($data['rubric_clarity_issues'])) {
            $issues = $data['rubric_clarity_issues'];
        }

        $overallfeedback = $data['overall_feedback'] ?? ($data['feedback'] ?? ($data['summary'] ?? ''));

        return [
            'total_score' => $totalscore,
            'total_possible' => $totalpossible,
            'max_possible' => $totalpossible,
            'criteria' => $normalizedcriteria,
            'criteria_grades' => $normalizedcriteria,
            'issues' => $issues,
            'overall_feedback' => (string)$overallfeedback,
        ];
    }
}
