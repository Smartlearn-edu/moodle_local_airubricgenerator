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
 * CSV Rubric Parser supporting Weighted Matrix (Option A) and Explicit Points (Option B).
 *
 * @package     local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_rubricgenerator;

defined('MOODLE_INTERNAL') || die();

/**
 * Class csv_parser
 *
 * Parses CSV files containing rubric definitions into Moodle-compatible rubric arrays.
 */
class csv_parser {

    /**
     * Parse CSV content into a standard rubric array.
     *
     * @param string $content Raw CSV text content.
     * @param string $format 'auto', 'weighted', or 'explicit'.
     * @return array Result array with 'success', 'rubric', 'detected_format', 'warnings', or 'error'.
     */
    public static function parse(string $content, string $format = 'auto'): array {
        // 1. Remove UTF-8 BOM if present.
        $content = self::strip_bom($content);

        if (empty(trim($content))) {
            return [
                'success' => false,
                'error' => get_string('error_emptycsv', 'local_rubricgenerator'),
            ];
        }

        // 2. Parse lines and auto-detect delimiter (, or ; or \t).
        $delimiter = self::detect_delimiter($content);
        $rows = self::parse_csv_lines($content, $delimiter);

        if (empty($rows)) {
            return [
                'success' => false,
                'error' => get_string('error_nocsvrows', 'local_rubricgenerator'),
            ];
        }

        // 3. Find the header row (skips metadata/title rows at top of file).
        $headerindex = self::find_header_row_index($rows);
        if ($headerindex === -1) {
            return [
                'success' => false,
                'error' => get_string('error_noheaderfound', 'local_rubricgenerator'),
            ];
        }

        $headers = array_map('trim', $rows[$headerindex]);
        $datarows = array_slice($rows, $headerindex + 1);

        // 4. Auto-detect format if requested.
        $detectedformat = $format;
        if ($format === 'auto') {
            $detectedformat = self::detect_format($headers, $datarows);
        }

        if ($detectedformat === 'explicit') {
            return self::parse_explicit($headers, $datarows);
        } else if ($detectedformat === 'guide') {
            return self::parse_guide($headers, $datarows);
        } else {
            return self::parse_weighted($headers, $datarows);
        }
    }

    /**
     * Auto-detect whether the CSV is Weighted Matrix (Option A) or Explicit Points (Option B).
     *
     * @param array $headers Header columns.
     * @param array $datarows Data rows.
     * @return string 'weighted', 'explicit', or 'guide'.
     */
    public static function detect_format(array $headers, array $datarows): string {
        $allheaders = strtolower(implode(' ', $headers));

        // 1. Check for Marking Guide format (marker/examiner guidance or student description).
        if (str_contains($allheaders, 'marker') || str_contains($allheaders, 'examiner') || str_contains($allheaders, 'guidance')) {
            return 'guide';
        }

        // If only 3-4 columns and has both student/description and max/score.
        if (count($headers) <= 4 && (str_contains($allheaders, 'student') || str_contains($allheaders, 'description'))
            && (str_contains($allheaders, 'max') || str_contains($allheaders, 'score'))) {
            return 'guide';
        }

        $secondcol = strtolower($headers[1] ?? '');

        // If second column indicates weight or max points.
        if (str_contains($secondcol, 'weight') || str_contains($secondcol, '%')) {
            return 'weighted';
        }

        // Check if headers follow Score 1, Level 1 or Level 1 Score...
        if (str_contains($secondcol, 'score') || str_contains($secondcol, 'point')) {
            return 'explicit';
        }

        // Check data row: if column 1 is a single number (weight e.g. 10 or 5) and remaining columns are long text descriptors.
        if (!empty($datarows)) {
            $firstrow = $datarows[0];
            $col1 = trim($firstrow[1] ?? '');
            $col2 = trim($firstrow[2] ?? '');

            // In Explicit format, col1 is a score (number) and col2 is a descriptor (text),
            // but col3 is also a score (number).
            $col3 = trim($firstrow[3] ?? '');
            if (is_numeric($col1) && !is_numeric($col2) && is_numeric($col3)) {
                return 'explicit';
            }

            // In Weighted format, col1 is weight (number), and all subsequent columns are descriptors (text).
            if (is_numeric($col1) && !is_numeric($col2) && !is_numeric($col3)) {
                return 'weighted';
            }
        }

        // Default to weighted as it's the most common grid format.
        return 'weighted';
    }

    /**
     * Parse Option A: Weighted Matrix format.
     *
     * Header: Criterion, Weight (%), Level 1 [factor%], Level 2 [factor%], ...
     *
     * @param array $headers Header columns.
     * @param array $datarows Data rows.
     * @return array Result array.
     */
    protected static function parse_weighted(array $headers, array $datarows): array {
        $rubric = [];
        $warnings = [];

        // Determine band factors from headers (columns index 2 to N).
        $bands = [];
        $numcols = count($headers);

        for ($c = 2; $c < $numcols; $c++) {
            $headertext = $headers[$c];
            if (empty(trim($headertext))) {
                continue;
            }

            $factor = self::extract_band_factor($headertext, $c - 2, $numcols - 2);
            $bandname = self::clean_band_name($headertext);

            $bands[$c] = [
                'factor' => $factor,
                'name' => $bandname,
            ];
        }

        if (empty($bands)) {
            return [
                'success' => false,
                'error' => get_string('error_nobandheaders', 'local_rubricgenerator'),
            ];
        }

        foreach ($datarows as $rowindex => $row) {
            $criterionname = trim($row[0] ?? '');

            // Skip empty rows or summary rows (e.g. Total, Rubric Total, Band factor).
            if (empty($criterionname) || self::is_summary_row($criterionname)) {
                continue;
            }

            $weightraw = trim($row[1] ?? '');
            // Strip any % or extra characters.
            $weightclean = preg_replace('/[^0-9.]/', '', $weightraw);
            $weight = is_numeric($weightclean) ? (float) $weightclean : 10.0;

            if ($weight <= 0) {
                $weight = 10.0;
                $warnings[] = get_string('warning_defaultweight', 'local_rubricgenerator', s($criterionname));
            }

            $levels = [];
            foreach ($bands as $colidx => $bandinfo) {
                $descriptor = trim($row[$colidx] ?? '');
                if (empty($descriptor)) {
                    $descriptor = '-';
                }

                // Calculate level score: weight * factor.
                $score = round($weight * $bandinfo['factor'], 2);

                // Format definition with band name if useful.
                $definition = $descriptor;
                if (!empty($bandinfo['name']) && !str_starts_with($descriptor, $bandinfo['name'])) {
                    // Prepend band name for clarity in Moodle (e.g. "60–69 Good Pass: Well-focused...").
                    $definition = $bandinfo['name'] . ': ' . $descriptor;
                }

                $levels[] = [
                    'definition' => $definition,
                    'score' => $score,
                ];
            }

            // Ensure levels are sorted by score descending (highest points first).
            usort($levels, function ($a, $b) {
                return $b['score'] <=> $a['score'];
            });

            // Ensure lowest level is strictly 0.0 points (Moodle convention).
            $lastidx = count($levels) - 1;
            if ($levels[$lastidx]['score'] > 0) {
                $levels[] = [
                    'definition' => get_string('notdemonstrated', 'local_rubricgenerator'),
                    'score' => 0.0,
                ];
            }

            $rubric[$criterionname] = $levels;
        }

        if (empty($rubric)) {
            return [
                'success' => false,
                'error' => get_string('error_nocriteriafound', 'local_rubricgenerator'),
            ];
        }

        return [
            'success' => true,
            'method' => 'rubric',
            'rubric' => $rubric,
            'detected_format' => 'weighted',
            'warnings' => $warnings,
            'total_points' => self::calculate_total_points($rubric),
            'criteria_count' => count($rubric),
        ];
    }

    /**
     * Parse Option B: Explicit Points format.
     *
     * Header: Criterion, Score 1, Level 1, Score 2, Level 2, ...
     *
     * @param array $headers Header columns.
     * @param array $datarows Data rows.
     * @return array Result array.
     */
    protected static function parse_explicit(array $headers, array $datarows): array {
        $rubric = [];
        $warnings = [];

        foreach ($datarows as $rowindex => $row) {
            $criterionname = trim($row[0] ?? '');

            if (empty($criterionname) || self::is_summary_row($criterionname)) {
                continue;
            }

            $levels = [];
            $colcount = count($row);

            // Read alternating pairs: Score, Definition starting at column 1.
            for ($c = 1; $c < $colcount; $c += 2) {
                $scoreraw = trim($row[$c] ?? '');
                $definition = trim($row[$c + 1] ?? '');

                if ($scoreraw === '' && empty($definition)) {
                    continue;
                }

                $scoreclean = preg_replace('/[^0-9.]/', '', $scoreraw);
                $score = is_numeric($scoreclean) ? (float) $scoreclean : 0.0;

                if (empty($definition)) {
                    $definition = get_string('levelscorelabel', 'local_rubricgenerator', $score);
                }

                $levels[] = [
                    'definition' => $definition,
                    'score' => $score,
                ];
            }

            if (empty($levels)) {
                continue;
            }

            // Sort levels by score descending.
            usort($levels, function ($a, $b) {
                return $b['score'] <=> $a['score'];
            });

            // Ensure lowest level is 0.0 points.
            $lastidx = count($levels) - 1;
            if ($levels[$lastidx]['score'] > 0) {
                $levels[] = [
                    'definition' => get_string('notdemonstrated', 'local_rubricgenerator'),
                    'score' => 0.0,
                ];
            }

            $rubric[$criterionname] = $levels;
        }

        if (empty($rubric)) {
            return [
                'success' => false,
                'error' => get_string('error_nocriteriafound', 'local_rubricgenerator'),
            ];
        }

        return [
            'success' => true,
            'method' => 'rubric',
            'rubric' => $rubric,
            'detected_format' => 'explicit',
            'warnings' => $warnings,
            'total_points' => self::calculate_total_points($rubric),
            'criteria_count' => count($rubric),
        ];
    }

    /**
     * Parse Option C: Marking Guide format.
     *
     * Header: Criterion, Max Score, Student Description, Marker Guidance
     *
     * @param array $headers Header columns.
     * @param array $datarows Data rows.
     * @return array Result array.
     */
    protected static function parse_guide(array $headers, array $datarows): array {
        $guide = [];
        $warnings = [];
        $total = 0.0;

        // Detect column positions.
        $colcriterion = 0;
        $colmaxscore = 1;
        $coldesc = 2;
        $colmarkers = 3;

        foreach ($headers as $idx => $h) {
            $hl = strtolower(trim($h));
            if (str_contains($hl, 'criterion') || str_contains($hl, 'name') || str_contains($hl, 'title')) {
                $colcriterion = $idx;
            } else if (str_contains($hl, 'max') || str_contains($hl, 'score') || str_contains($hl, 'point')) {
                $colmaxscore = $idx;
            } else if (str_contains($hl, 'student') || str_contains($hl, 'desc')) {
                $coldesc = $idx;
            } else if (str_contains($hl, 'marker') || str_contains($hl, 'guidance') || str_contains($hl, 'examiner')) {
                $colmarkers = $idx;
            }
        }

        foreach ($datarows as $rowidx => $row) {
            $name = trim($row[$colcriterion] ?? '');
            if (empty($name)) {
                continue;
            }

            $namelower = strtolower($name);
            if (str_starts_with($namelower, 'total') || str_starts_with($namelower, 'sum') || str_starts_with($namelower, 'note')) {
                continue;
            }

            $rawscore = trim($row[$colmaxscore] ?? '');
            $rawscore = str_replace(['%', 'pts', 'pt', 'points'], '', $rawscore);
            $maxscore = is_numeric($rawscore) ? (float)$rawscore : 10.0;

            $description = trim($row[$coldesc] ?? '');
            $markers = trim($row[$colmarkers] ?? '');

            $guide[] = [
                'shortname' => $name,
                'maxscore' => $maxscore,
                'description' => $description,
                'markers' => $markers,
            ];

            $total += $maxscore;
        }

        if (empty($guide)) {
            return [
                'success' => false,
                'error' => get_string('error_nocriteriafound', 'local_rubricgenerator'),
            ];
        }

        return [
            'success' => true,
            'method' => 'guide',
            'guide' => $guide,
            'detected_format' => 'guide',
            'warnings' => $warnings,
            'total_points' => round($total, 2),
            'criteria_count' => count($guide),
        ];
    }

    /**
     * Extract band factor multiplier (between 0.0 and 1.0) from a column header.
     *
     * @param string $header Header text, e.g. "40–49 Marginal [45%]" or "60-69".
     * @param int $levelindex Index of level (0-based).
     * @param int $totallevels Total count of level columns.
     * @return float Factor multiplier (0.0 to 1.0).
     */
    protected static function extract_band_factor(string $header, int $levelindex, int $totallevels): float {
        // 1. Check for explicit percentage in brackets/parentheses e.g. [45%] or (45%).
        if (preg_match('/[\[\(]\s*([0-9]+(?:\.[0-9]+)?)\s*%\s*[\]\)]/', $header, $matches)) {
            return (float) $matches[1] / 100.0;
        }

        // 2. Check for percentage anywhere in header e.g. "45%".
        if (preg_match('/([0-9]+(?:\.[0-9]+)?)\s*%/', $header, $matches)) {
            return (float) $matches[1] / 100.0;
        }

        // 3. Check for decimal factor in brackets e.g. [0.45] or (0.45).
        if (preg_match('/[\[\(]\s*(0\.[0-9]+|1(?:\.0+)?)\s*[\]\)]/', $header, $matches)) {
            return (float) $matches[1];
        }

        // 4. Check for range e.g. "40-49" or "40–49" or "0-39".
        if (preg_match('/([0-9]+)\s*[\-–—]\s*([0-9]+)/u', $header, $matches)) {
            $min = (int) $matches[1];
            $max = (int) $matches[2];

            // If range is 0-39 or starts with 0, factor is 0.0 (Fail).
            if ($min === 0) {
                return 0.0;
            }
            // If range reaches 100 (e.g. 90-100), factor is 1.0.
            if ($max >= 95) {
                return 1.0;
            }
            // Midpoint of range as percentage.
            $mid = ($min + $max) / 2.0;
            return round($mid / 100.0, 2);
        }

        // 5. Fallback: distribute evenly from 0.0 to 1.0 based on position.
        if ($totallevels <= 1) {
            return 1.0;
        }

        return round($levelindex / ($totallevels - 1), 2);
    }

    /**
     * Clean header text into a neat band name (e.g. "40–49 Marginal").
     *
     * @param string $header
     * @return string
     */
    protected static function clean_band_name(string $header): string {
        // Replace newlines with space.
        $clean = preg_replace('/\s+/', ' ', $header);
        // Remove trailing bracketed percentage e.g. "[45%]".
        $clean = preg_replace('/\s*[\[\(]\s*[0-9]+(?:\.[0-9]+)?%?\s*[\]\)]\s*$/', '', $clean);
        return trim($clean);
    }

    /**
     * Check if a criterion name indicates a summary/metadata row.
     *
     * @param string $name
     * @return bool
     */
    protected static function is_summary_row(string $name): bool {
        $lower = strtolower(trim($name));
        $keywords = ['total', 'rubric total', 'band factor', 'moodle level points', 'setting this up'];
        foreach ($keywords as $kw) {
            if (str_starts_with($lower, $kw)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Find header row index in CSV.
     *
     * @param array $rows
     * @return int Index or -1 if not found.
     */
    protected static function find_header_row_index(array $rows): int {
        foreach ($rows as $index => $row) {
            if (empty($row)) {
                continue;
            }
            $firstcol = strtolower(trim($row[0] ?? ''));
            if ($firstcol === 'criterion' || $firstcol === 'criteria' || str_contains($firstcol, 'criterion')) {
                return $index;
            }
        }

        // If no row explicitly starts with "criterion", use the first row with >= 3 columns.
        foreach ($rows as $index => $row) {
            if (count(array_filter($row, fn($c) => !empty(trim($c)))) >= 3) {
                return $index;
            }
        }

        return -1;
    }

    /**
     * Strip UTF-8 Byte Order Mark (BOM).
     *
     * @param string $str
     * @return string
     */
    public static function strip_bom(string $str): string {
        if (str_starts_with($str, "\xEF\xBB\xBF")) {
            return substr($str, 3);
        }
        return $str;
    }

    /**
     * Detect CSV delimiter (, or ; or \t).
     *
     * @param string $content
     * @return string
     */
    public static function detect_delimiter(string $content): string {
        $firstline = strtok($content, "\r\n");
        if (!$firstline) {
            return ',';
        }

        $commas = substr_count($firstline, ',');
        $semicolons = substr_count($firstline, ';');
        $tabs = substr_count($firstline, "\t");

        if ($semicolons > $commas && $semicolons > $tabs) {
            return ';';
        }
        if ($tabs > $commas && $tabs > $semicolons) {
            return "\t";
        }
        return ',';
    }

    /**
     * Parse CSV lines into rows with delimiter.
     *
     * @param string $content
     * @param string $delimiter
     * @return array
     */
    protected static function parse_csv_lines(string $content, string $delimiter): array {
        $rows = [];
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            // Skip fully blank rows.
            if (count($row) === 1 && $row[0] === null) {
                continue;
            }
            $rows[] = $row;
        }

        fclose($stream);
        return $rows;
    }

    /**
     * Calculate total maximum points across all criteria.
     *
     * @param array $rubric
     * @return float
     */
    protected static function calculate_total_points(array $rubric): float {
        $total = 0.0;
        foreach ($rubric as $levels) {
            $maxscore = 0.0;
            foreach ($levels as $lvl) {
                if ($lvl['score'] > $maxscore) {
                    $maxscore = (float) $lvl['score'];
                }
            }
            $total += $maxscore;
        }
        return round($total, 2);
    }

    /**
     * Generate sample CSV template for downloading.
     *
     * @param string $format 'weighted' or 'explicit'.
     * @return string CSV text.
     */
    public static function get_sample_csv(string $format = 'weighted'): string {
        if ($format === 'guide') {
            $lines = [
                'Criterion,Max Score,Student Description,Marker Guidance',
                '"Critical Analysis & Synthesis",30,"Demonstrate rigorous critical evaluation of peer-reviewed sources and theoretical methodologies. Synthesize contrasting perspectives.","Award 25-30 for exceptional synthesis across contrasting viewpoints with rigorous epistemological critique. Award 18-24 for sound analysis. Award below 12 for descriptive summaries without critical engagement."',
                '"Research Methodology",40,"Sound application and justification of qualitative or quantitative research methods, ethical considerations, and data analysis.","Verify sampling justification, validity threats, and ethical approval compliance. Deduct marks for unjustified assertions or flawed data interpretation."',
                '"Structure & Academic Writing",30,"Logical narrative flow, scholarly style, and accurate Harvard referencing throughout.","Deduct marks for frequent typographical errors, colloquial language, or referencing inaccuracies."',
            ];
        } else if ($format === 'explicit') {
            $lines = [
                'Criterion,Score 1,Level 1,Score 2,Level 2,Score 3,Level 3,Score 4,Level 4,Score 5,Level 5,Score 6,Level 6,Score 7,Level 7',
                'Content knowledge,10,"90–100 Distinction: Exceptional; publishable standard",8.5,"80–89 Distinction: Outstanding grasp of key issues and ethics",7.5,"70–79 Merit: Authoritative, in-depth, specialised",6.5,"60–69 Good Pass: Well-focused; some originality from forefront",5.5,"50–59 Pass: Systematic knowledge informed by current field",4.5,"40–49 Marginal: Superficial; gaps in key areas",0,"0–39 Fail: Weak knowledge; reproduces without understanding"',
                'Evidence & sources,5,"90–100 Distinction: Exceptional evaluation and argument",4.25,"80–89 Distinction: Outstanding evaluation; highly persuasive",3.75,"70–79 Merit: Comprehensive evaluation; substantiated arguments",3.25,"60–69 Good Pass: Autonomous selection and critical evaluation",2.75,"50–59 Pass: Selects and critiques current research",2.25,"40–49 Marginal: Limited sources; no critical evaluation",0,"0–39 Fail: Inappropriate sources"',
                'Communication,10,"90–100 Distinction: Persuasive; recommends application",8.5,"80–89 Distinction: Engaging and professional",7.5,"70–79 Merit: Clear, well-adapted, consistently effective",6.5,"60–69 Good Pass: Effective across audiences and media",5.5,"50–59 Pass: Some audience adaptation",4.5,"40–49 Marginal: Limited audience awareness",0,"0–39 Fail: Very limited audience awareness"',
            ];
        } else {
            // Weighted grid (Option A).
            $lines = [
                'Criterion,Weight,0-39 Fail [0%],40-49 Marginal [45%],50-59 Pass [55%],60-69 Good Pass [65%],70-79 Merit [75%],80-89 Distinction [85%],90-100 Distinction [100%]',
                'Content knowledge,10,"Weak knowledge; reproduces without understanding","Superficial; gaps in key areas","Systematic knowledge informed by current field","Well-focused; some originality from forefront","Authoritative, in-depth, specialised","Outstanding grasp of key issues and ethics","Exceptional; publishable standard"',
                'Evidence & sources,5,"Inappropriate sources","Limited sources; no critical evaluation","Selects and critiques current research","Autonomous selection and critical evaluation","Comprehensive evaluation; substantiated arguments","Outstanding evaluation; highly persuasive","Exceptional evaluation and argument"',
                'Communication,10,"Very limited audience awareness","Limited audience awareness","Some audience adaptation","Effective across audiences and media","Clear, well-adapted, consistently effective","Engaging and professional","Persuasive; recommends application"',
            ];
        }

        return implode("\r\n", $lines) . "\r\n";
    }
}
